<?php

/**
 * /includes/external/api/v1/Auth/RefreshToken.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Auth;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use api\v1\Utility\LoggerHandler;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/v1/oauth/refresh',
    tags: ['Auth'],
    summary: 'Exchange a refresh token for a new access token',
    description: 'Exchange a valid refresh token for a new access token without re-sending the '
        . 'user credentials. The refresh token can be sent either as a request header (refresh_token) '
        . 'or as a form field (refresh_token). On success a brand new access token and a new refresh '
        . 'token are returned; the presented refresh token is rotated (invalidated) in the process. '
        . 'Of several concurrent calls with the same token only one succeeds. Changing the account '
        . 'password invalidates all refresh tokens issued before. '
        . 'If the token was issued with a device_id, the same device_id must be presented again here; '
        . 'a mismatch is treated the same as refresh token reuse (all sessions of the account are revoked).',
    operationId: 'oauthRefresh',
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'application/x-www-form-urlencoded',
            schema: new OA\Schema(
                required: ['refresh_token'],
                properties: [
                    new OA\Property(
                        property: 'refresh_token',
                        type: 'string',
                        description: 'A refresh token previously returned by /api/v1/oauth'
                    ),
                    new OA\Property(
                        property: 'device_id',
                        type: 'string',
                        description: 'Must match the device_id the refresh token was issued with, if any'
                    )
                ]
            )
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'A new JWT access token and a rotated refresh token'
        ),
        new OA\Response(
            response: 401,
            description: 'Missing, unknown, expired or revoked refresh token'
        )
    ]
)]

final class RefreshToken
{
    /**
     * @var LoggerHandler
     */
    private $loggerHandler;

    /**
     * @var TokenIssuer
     */
    private $tokenIssuer;

    /**
     * The constructor.
     *
     * @param LoggerHandler $loggerHandler The logger factory
     * @param TokenIssuer $tokenIssuer The access/refresh token issuer
     */
    public function __construct(LoggerHandler $loggerHandler, TokenIssuer $tokenIssuer)
    {
        $this->loggerHandler = $loggerHandler;
        $this->tokenIssuer = $tokenIssuer;
    }

    /**
     * Invoke.
     *
     * @param ServerRequestInterface $request The request
     * @param ResponseInterface $response The response
     * @param array<mixed> $args The route arguments
     *
     * @return ResponseInterface The response
     */
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $args = []
    ): ResponseInterface {
        /* Ensures the module is installed (throws otherwise). */
        TokenIssuer::secret();

        $refresh = RequestField::read($request, 'refresh_token');
        $deviceId = RequestField::read($request, 'device_id');

        $repository = new RefreshTokenRepository();

        /* Look the token up in any state so we can tell an unknown token apart */
        /* from a known-but-already-rotated one (refresh token reuse). */
        $row = ($refresh === "") ? null : $repository->findByToken($refresh);

        if ($row === null) {
            /* Token was never issued (or already purged): nothing to act on. */
            return $this->unauthorized($response, "Invalid refresh token");
        }

        $now = time();
        $customersId = (int)$row['customers_id'];

        /* Expired token: reject, but this is not reuse. */
        if ((int)$row['expires_at'] <= $now) {
            return $this->unauthorized($response, "Invalid refresh token");
        }

        /* Revoked token presented again. */
        if ((int)$row['revoked'] === 1) {
            $revokedAt = isset($row['revoked_at']) ? (int)$row['revoked_at'] : 0;

            /* Within the grace window this is a benign concurrent double-submit */
            /* (client raced two refreshes); reject softly and keep the family. */
            /* The newer token the client already received stays valid. */
            if ($revokedAt > 0 && ($now - $revokedAt) <= TokenIssuer::REUSE_GRACE) {
                return $this->unauthorized($response, "Invalid refresh token");
            }

            /* Otherwise a rotated token is being replayed: treat as theft, */
            /* revoke every session of the account and log it for the merchant. */
            $repository->revokeAllForCustomer($customersId);
            $this->loggerHandler->createLogger()->warning(
                'Refresh token reuse detected; revoked all sessions',
                [
                    'customers_id' => $customersId,
                    'revoked_seconds_ago' => $revokedAt > 0 ? ($now - $revokedAt) : null,
                ]
            );

            return $this->unauthorized($response, "Invalid refresh token");
        }

        /* Device binding: a token issued with a device_id must be refreshed with */
        /* the same one. An unbound token (no device_id at issuance) skips this */
        /* check, keeping clients that never send device_id unaffected. A mismatch */
        /* is treated like reuse: whoever presented it is not the original device. */
        $boundDeviceId = isset($row['device_id']) ? (string)$row['device_id'] : '';
        if ($boundDeviceId !== '' && $boundDeviceId !== $deviceId) {
            $repository->revokeAllForCustomer($customersId);
            $this->loggerHandler->createLogger()->warning(
                'Refresh token device mismatch; revoked all sessions',
                [
                    'customers_id' => $customersId,
                ]
            );

            return $this->unauthorized($response, "Invalid refresh token");
        }

        /* Re-check that the account still exists and still has API access; */
        /* the subject (email) is resolved fresh so it stays current. */
        $customer_query = xtc_db_query("SELECT c.customers_email_address,
                                               c.customers_password,
                                               c.customers_password_time
                                          FROM " . TABLE_CUSTOMERS . " c
                                          JOIN `api_access` aa
                                               ON aa.customers_id = c.customers_id
                                         WHERE c.customers_id = '" . $customersId . "'
                                         LIMIT 1");
        if ($customer_query === false) {
            throw new \RuntimeException('Account not available');
        }
        $customer = xtc_db_fetch_array($customer_query);

        /* Account gone, access removed or password changed since the login: */
        /* burn the token and reject. Tokens of older API versions carry no */
        /* password mark, for them only the time of the change is known. */
        $passwordMark = TokenIssuer::passwordMark((string)($customer['customers_password'] ?? ''));
        $presentedMark = substr((string)strrchr($refresh, '.'), 1);
        if (
            !isset($customer['customers_email_address'])
            || ($presentedMark !== '' && !hash_equals($passwordMark, $presentedMark))
            || ($presentedMark === '' && (int)$customer['customers_password_time'] > (int)$row['created_at'])
        ) {
            $repository->revoke($refresh);
            return $this->unauthorized($response, "Invalid refresh token");
        }

        /* Rotate. The successor is stored before the presented token is revoked, */
        /* so a full logout running in between catches at least one of the two, and */
        /* it is only handed out by the one request that did revoke the old token. */
        $data = $this->tokenIssuer->issue(
            (string)$customer['customers_email_address'],
            $customersId,
            $passwordMark,
            $deviceId
        );
        if (!$repository->revoke($refresh)) {
            $repository->revoke($data['refresh_token']);
            return $this->unauthorized($response, "Invalid refresh token");
        }

        $response->getBody()->write((string)json_encode($data));

        return TokenIssuer::withTokenHeaders($response)->withStatus(200);
    }

    /**
     * Build a 401 JSON error response matching the API error format.
     *
     * @param ResponseInterface $response The response
     * @param string $message The error message
     *
     * @return ResponseInterface The response
     */
    private function unauthorized(ResponseInterface $response, string $message): ResponseInterface
    {
        $data = [
            'error' => [
                'message' => $message,
            ],
        ];

        $response->getBody()->write((string)json_encode($data));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
    }
}

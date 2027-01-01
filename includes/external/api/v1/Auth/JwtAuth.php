<?php

/**
 * /includes/external/api/v1/Auth/JwtAuth.php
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
use Slim\Exception\HttpUnauthorizedException;
use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/v1/oauth',
    tags: ['Auth'],
    summary: 'Obtain a JWT access token',
    description: 'Obtain a JWT access token. Credentials can be sent either as request headers '
        . '(username, password) or as form fields (username, password). The returned access token is '
        . 'valid for 10 minutes and must be sent as a Bearer token on all protected endpoints. '
        . 'The response also contains a longer-lived refresh_token which can be exchanged for a new '
        . 'access token at /api/v1/oauth/refresh without re-sending the credentials. '
        . 'An optional device_id (header or form field) binds the refresh token to the calling device: '
        . 'once set, /api/v1/oauth/refresh will only accept that same device_id on later refreshes.',
    operationId: 'oauth',
    security: [],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'application/x-www-form-urlencoded',
            schema: new OA\Schema(
                required: ['username', 'password'],
                properties: [
                    new OA\Property(
                        property: 'username',
                        type: 'string',
                        description: 'Email address of a customer with API access, spelled exactly as in the shop'
                    ),
                    new OA\Property(
                        property: 'password',
                        type: 'string',
                        description: 'Customer password'
                    ),
                    new OA\Property(
                        property: 'device_id',
                        type: 'string',
                        description: 'Optional opaque device identifier to bind the refresh token to'
                    )
                ]
            )
        )
    ),
    responses: [
        new OA\Response(
            response: 200,
            description: 'JWT access token'
        ),
        new OA\Response(
            response: 401,
            description: 'Authentication failed'
        ),
        new OA\Response(
            response: 429,
            description: 'Too many failed attempts'
        )
    ]
)]

final class JwtAuth
{
    /**
     * @var TokenIssuer
     */
    private $tokenIssuer;

    /**
     * The constructor.
     *
     * @param TokenIssuer $tokenIssuer The access/refresh token issuer
     */
    public function __construct(TokenIssuer $tokenIssuer)
    {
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

        /* Set by the Authentication middleware, which verified the credentials. */
        $customersId = (int)$request->getAttribute(Authentication::ATTRIBUTE_ID);
        $data = $this->tokenIssuer->issue(
            (string)$request->getAttribute(Authentication::ATTRIBUTE_EMAIL),
            $customersId,
            (string)$request->getAttribute(Authentication::ATTRIBUTE_PASSWORD_MARK),
            RequestField::read($request, 'device_id')
        );

        /* If the access was withdrawn in the meantime, this session was stored */
        /* too late to be ended with the others. */
        if (ApiAccount::byId($customersId) === null) {
            (new RefreshTokenRepository())->delete($data['refresh_token']);
            throw new HttpUnauthorizedException($request, 'Authentication failed');
        }

        // Build the HTTP response
        $response->getBody()->write((string)json_encode($data));

        return TokenIssuer::withTokenHeaders($response)->withStatus(200);
    }
}

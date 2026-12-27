<?php

/**
 * /includes/external/api/v1/Auth/Authentication.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace api\v1\Auth;

use api\v1\Utility\LoggerHandler;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

require_once(DIR_FS_INC . 'xtc_validate_password.inc.php');

/**
 * Verifies the login credentials against the shop accounts with API access.
 *
 * On success the authenticated customers_id and email address are passed on as
 * request attributes, so everything that follows is bound to this account.
 */
final class Authentication implements MiddlewareInterface
{
    public const ATTRIBUTE_ID = 'api_customers_id';
    public const ATTRIBUTE_EMAIL = 'api_customers_email';
    public const ATTRIBUTE_PASSWORD_MARK = 'api_password_mark';

    /**
     * @var ResponseFactoryInterface
     */
    private $responseFactory;

    /**
     * @var LoggerHandler
     */
    private $loggerHandler;

    /**
     * The constructor.
     *
     * @param ResponseFactoryInterface $responseFactory The response factory
     * @param LoggerHandler $loggerHandler The logger factory
     */
    public function __construct(ResponseFactoryInterface $responseFactory, LoggerHandler $loggerHandler)
    {
        $this->responseFactory = $responseFactory;
        $this->loggerHandler = $loggerHandler;
    }

    /**
     * Process a request in PSR-15 style and return a response.
     *
     * @param ServerRequestInterface $request The request
     * @param RequestHandlerInterface $handler The handler
     *
     * @return ResponseInterface The response
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $account = $this->findAccount(RequestField::username($request));
        $password = RequestField::read($request, 'password');

        if (
            $account === null
            || $password === ''
            || xtc_validate_password($password, $account['customers_password'], (int)$account['customers_id']) !== true
        ) {
            $response = $this->responseFactory->createResponse(401);
            $response->getBody()->write((string)json_encode(['error' => ['message' => 'Authentication failed']]));

            return $response->withHeader('Content-Type', 'application/json');
        }

        /* The shop may have replaced an outdated hash during the validation. */
        $account = $this->findAccount($account['customers_email_address']) ?? $account;

        return $handler->handle(
            $request
                ->withAttribute(self::ATTRIBUTE_ID, (int)$account['customers_id'])
                ->withAttribute(self::ATTRIBUTE_EMAIL, (string)$account['customers_email_address'])
                ->withAttribute(self::ATTRIBUTE_PASSWORD_MARK, TokenIssuer::passwordMark((string)$account['customers_password']))
        );
    }

    /**
     * Find the single account with API access for an email address.
     *
     * @param string $email The submitted email address
     *
     * @throws \RuntimeException When the accounts cannot be read
     *
     * @return array<string,mixed>|null The account, or null when unknown or ambiguous
     */
    private function findAccount(string $email): ?array
    {
        if ($email === '') {
            return null;
        }

        $query = xtc_db_query("SELECT c.customers_id,
                                       c.customers_email_address,
                                       c.customers_password
                                  FROM " . TABLE_CUSTOMERS . " c
                                  JOIN `api_access` aa
                                       ON aa.customers_id = c.customers_id
                                 WHERE c.customers_email_address = '" . xtc_db_input($email) . "'");
        if ($query === false) {
            throw new \RuntimeException('Accounts not available');
        }

        $accounts = [];
        while ($row = xtc_db_fetch_array($query)) {
            /* The column collation also matches variants (case, accents) that */
            /* would each get a rate limit counter of their own. */
            if ($row['customers_email_address'] === $email) {
                $accounts[] = $row;
            }
        }

        if (count($accounts) > 1) {
            $this->loggerHandler->createLogger()->warning(
                'Login rejected: several accounts with API access share one email address',
                ['customers_id' => array_column($accounts, 'customers_id')]
            );
        }

        return count($accounts) === 1 ? $accounts[0] : null;
    }
}

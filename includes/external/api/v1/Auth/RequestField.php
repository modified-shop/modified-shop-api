<?php

/**
 * /includes/external/api/v1/Auth/RequestField.php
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

use Psr\Http\Message\ServerRequestInterface;

/**
 * Reads credential fields sent as request header or parsed body field.
 *
 * Login, rate limiting and token handling must resolve a field identically,
 * otherwise a request could be throttled for one account and authenticated
 * as another.
 */
final class RequestField
{
    /**
     * First non-empty value of the given field names, headers before body.
     *
     * @param ServerRequestInterface $request The request
     * @param string ...$names The accepted field names by precedence
     *
     * @return string The value, or an empty string when none was sent
     */
    public static function read(ServerRequestInterface $request, string ...$names): string
    {
        foreach ($names as $name) {
            $value = $request->getHeaderLine($name);
            if ($value !== '') {
                return $value;
            }
        }

        $body = (array)$request->getParsedBody();
        foreach ($names as $name) {
            if (isset($body[$name]) && is_scalar($body[$name]) && (string)$body[$name] !== '') {
                return (string)$body[$name];
            }
        }

        return '';
    }

    /**
     * The submitted account name (email address).
     *
     * @param ServerRequestInterface $request The request
     *
     * @return string The account name
     */
    public static function username(ServerRequestInterface $request): string
    {
        return self::read($request, 'username', 'user');
    }
}

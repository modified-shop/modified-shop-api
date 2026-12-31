<?php

/**
 * /includes/external/api/v1/Auth/ApiAccount.php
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

/**
 * The shop accounts with API access, i.e. with at least one permission.
 *
 * Login, refresh and logout have to agree on which account that is.
 */
final class ApiAccount
{
    private const COLUMNS = [
        'customers_id',
        'customers_email_address',
        'customers_password',
        'customers_password_time',
    ];

    /**
     * Find the accounts with an email address.
     *
     * @param string $email The email address in the exact spelling
     *
     * @throws \RuntimeException When the accounts cannot be read
     *
     * @return array<int,array<string,mixed>> The accounts
     */
    public static function byEmail(string $email): array
    {
        if ($email === '') {
            return [];
        }

        // The collation also matches variants (case, accents) that would each
        // get a rate limit counter of their own.
        return array_values(array_filter(
            self::find("c.customers_email_address = '" . xtc_db_input($email) . "'"),
            static fn (array $account): bool => $account['customers_email_address'] === $email
        ));
    }

    /**
     * Find an account.
     *
     * @param int $customersId The account
     *
     * @throws \RuntimeException When the account cannot be read
     *
     * @return array<string,mixed>|null The account, or null without API access
     */
    public static function byId(int $customersId): ?array
    {
        return self::find("c.customers_id = '" . $customersId . "'")[0] ?? null;
    }

    /**
     * Find the account of a refresh token whose password has not changed since.
     *
     * @param array<string,mixed> $row The stored row of the token
     * @param string $token The plain refresh token
     *
     * @throws \RuntimeException When the account cannot be read
     *
     * @return array<string,mixed>|null The account, or null when the token has ended
     */
    public static function byRefreshToken(array $row, string $token): ?array
    {
        $account = self::byId((int)$row['customers_id']);
        if ($account === null) {
            return null;
        }

        /* Tokens of older API versions carry no password mark, for them only */
        /* the time of the change is known. */
        $mark = substr((string)strrchr($token, '.'), 1);
        $valid = $mark !== ''
            ? hash_equals(TokenIssuer::passwordMark((string)$account['customers_password']), $mark)
            : (int)$account['customers_password_time'] <= (int)$row['created_at'];

        return $valid ? $account : null;
    }

    /**
     * Read the accounts that match a condition and hold a permission.
     *
     * @param string $where The SQL condition
     *
     * @throws \RuntimeException When the accounts cannot be read
     *
     * @return array<int,array<string,mixed>> The accounts
     */
    private static function find(string $where): array
    {
        $accounts_query = xtc_db_query("SELECT aa.*,
                                               c.customers_email_address,
                                               c.customers_password,
                                               c.customers_password_time
                                          FROM " . TABLE_CUSTOMERS . " c
                                          JOIN `api_access` aa
                                               ON aa.customers_id = c.customers_id
                                         WHERE " . $where);
        if ($accounts_query === false) {
            throw new \RuntimeException('Accounts not available');
        }

        $accounts = [];
        while ($row = xtc_db_fetch_array($accounts_query)) {
            $account = array_intersect_key($row, array_flip(self::COLUMNS));
            // Everything else is a permission column.
            if (array_filter(array_diff_key($row, $account)) !== []) {
                $accounts[] = $account;
            }
        }

        return $accounts;
    }
}

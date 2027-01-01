<?php

/**
 * /includes/external/api/v1/Auth/RefreshTokenRepository.php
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
 * Persistence for opaque refresh tokens.
 *
 * Only a SHA-256 hash of each refresh token is stored, so a database leak does
 * not expose usable tokens. Rows are revoked by a rotation, deleted by a logout and expire.
 */
final class RefreshTokenRepository
{
    /**
     * Hash a plain refresh token for storage / lookup.
     *
     * @param string $token The plain refresh token
     *
     * @return string The SHA-256 hex hash
     */
    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Run a query and turn the core's error return value into an exception.
     *
     * @param string $sql The SQL statement
     *
     * @throws \RuntimeException When the statement failed
     *
     * @return mixed The query result
     */
    private static function query(string $sql)
    {
        $result = xtc_db_query($sql);
        if ($result === false) {
            throw new \RuntimeException('Refresh token storage not available');
        }

        return $result;
    }

    /**
     * Persist a new refresh token (stored hashed).
     *
     * @param int $customersId The owning customer id
     * @param string $token The plain refresh token
     * @param int $expiresAt Absolute expiry as a unix timestamp
     * @param int $createdAt Creation time as a unix timestamp
     * @param string $deviceId Opaque client-supplied device identifier; empty
     *                         when the client did not send one, which leaves
     *                         the token unbound (no device check on refresh)
     *
     * @throws \RuntimeException When the token could not be stored
     *
     * @return void
     */
    public function store(
        int $customersId,
        string $token,
        int $expiresAt,
        int $createdAt,
        string $deviceId = ''
    ): void {
        $sql_data_array = [
            'customers_id' => $customersId,
            'token_hash' => self::hash($token),
            'expires_at' => $expiresAt,
            'created_at' => $createdAt,
            'revoked' => 0,
            'device_id' => $deviceId,
        ];

        if (xtc_db_perform('api_refresh_tokens', $sql_data_array) === false) {
            throw new \RuntimeException('Refresh token storage not available');
        }
    }

    /**
     * Look up a refresh token regardless of its revoked / expired state.
     *
     * @param string $token The plain refresh token
     *
     * @throws \RuntimeException When the lookup failed
     *
     * @return array<string,mixed>|null The row when it exists, otherwise null
     */
    public function findByToken(string $token): ?array
    {
        $query = self::query("SELECT *
                                FROM `api_refresh_tokens`
                               WHERE token_hash = '" . xtc_db_input(self::hash($token)) . "'
                               LIMIT 1");
        $row = xtc_db_fetch_array($query);

        return is_array($row) ? $row : null;
    }

    /**
     * Revoke a refresh token that is replaced by a new one.
     *
     * The conditional update is what makes a rotation single-use: of several
     * concurrent callers only one is told that it revoked the token.
     *
     * The row is kept, as the token being presented again means that it was
     * copied. Sessions that end in any other way are deleted instead, because
     * their clients may not know about it yet.
     *
     * @param string $token The plain refresh token
     *
     * @throws \RuntimeException When the update failed
     *
     * @return bool Whether this call revoked the token
     */
    public function revoke(string $token): bool
    {
        self::query("UPDATE `api_refresh_tokens`
                        SET revoked = 1,
                            revoked_at = '" . time() . "'
                      WHERE token_hash = '" . xtc_db_input(self::hash($token)) . "'
                        AND revoked = 0");

        return (int)xtc_db_affected_rows() === 1;
    }

    /**
     * Delete a refresh token that can still be used.
     *
     * @param string $token The plain refresh token
     *
     * @throws \RuntimeException When the token could not be deleted
     *
     * @return void
     */
    public function delete(string $token): void
    {
        self::query("DELETE FROM `api_refresh_tokens`
                      WHERE token_hash = '" . xtc_db_input(self::hash($token)) . "'
                        AND revoked = 0");
    }

    /**
     * Delete every refresh token belonging to a customer (e.g. full logout).
     *
     * @param int $customersId The customer id
     *
     * @throws \RuntimeException When the tokens could not be deleted
     *
     * @return void
     */
    public function deleteAllForCustomer(int $customersId): void
    {
        self::query("DELETE FROM `api_refresh_tokens`
                      WHERE customers_id = '" . (int)$customersId . "'");
    }

    /**
     * Delete refresh tokens whose lifetime has ended.
     *
     * Only rows past their expiry are removed. Revoked-but-not-yet-expired
     * tokens are intentionally kept until they expire, so the row remains
     * available for refresh-token reuse detection.
     *
     * @return void
     */
    public function purgeExpired(): void
    {
        xtc_db_query("DELETE FROM `api_refresh_tokens`
                       WHERE expires_at < '" . time() . "'");
    }
}

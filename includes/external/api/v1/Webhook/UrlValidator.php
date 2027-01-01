<?php

/**
 * /includes/external/api/v1/Webhook/UrlValidator.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Webhook;

final class UrlValidator
{
    /**
     * Validate a webhook target URL at subscription time.
     *
     * https is required. Obvious internal targets (localhost, .local/
     * .internal hosts, non-public IP literals) are rejected right away. Where
     * a hostname points to can change at any time and is therefore checked by
     * publicAddresses() before each delivery.
     *
     * @param string $url The URL to validate
     *
     * @return string Empty string when valid, otherwise the error message
     */
    public static function validate(string $url): string
    {
        if ($url === '' || strlen($url) > 2048) {
            return 'url must be between 1 and 2048 characters';
        }

        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return 'url is not a valid absolute URL';
        }

        if (strtolower((string)$parts['scheme']) !== 'https') {
            return 'url must use https';
        }

        $host = self::host($url);
        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            return 'url host is not allowed';
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublic($host) ? '' : 'url host must not be a private or reserved IP address';
        }

        // A numeric last label would be read as an IPv4 address in another notation.
        if (preg_match('/^(?:[a-z0-9_-]+\.)*[a-z][a-z0-9-]*$/', $host) !== 1) {
            return 'url host is not a valid host name (use the punycode form for international names)';
        }

        return '';
    }

    /**
     * Resolve the host of a webhook URL for a delivery.
     *
     * The caller has to connect to one of the returned addresses and must not
     * resolve the name a second time, as the answer could be different then.
     *
     * @param string $url The webhook URL
     *
     * @return string[] The public IPv4 and IPv6 addresses of the host in turn
     */
    public static function publicAddresses(string $url): array
    {
        $host = self::host($url);
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return array_filter([$host], [self::class, 'isPublic']);
        }

        return self::inTurn(
            array_filter(gethostbynamel($host) ?: [], [self::class, 'isPublic']),
            array_filter(array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'), [self::class, 'isPublic'])
        );
    }

    /**
     * Mix the addresses of both families, so that one without a connection
     * leaves time for the other.
     *
     * @param string[] $ipv4 The IPv4 addresses
     * @param string[] $ipv6 The IPv6 addresses
     *
     * @return string[] The addresses in turn, each family in random order
     */
    private static function inTurn(array $ipv4, array $ipv6): array
    {
        shuffle($ipv4);
        shuffle($ipv6);

        $addresses = [];
        while ($ipv4 !== [] || $ipv6 !== []) {
            array_push($addresses, ...array_splice($ipv4, 0, 1), ...array_splice($ipv6, 0, 1));
        }

        return $addresses;
    }

    /**
     * The normalized host of a URL.
     *
     * @param string $url The URL
     *
     * @return string The host in lower case, without brackets and trailing dot
     */
    private static function host(string $url): string
    {
        return rtrim(strtolower(trim((string)parse_url($url, PHP_URL_HOST), '[]')), '.');
    }

    /**
     * Whether an IP address is a public unicast address.
     *
     * @param string $address The IP address
     *
     * @return bool
     */
    private static function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        $firstByte = ord((string)inet_pton($address)[0]);

        // The filter lets multicast and NAT64 (which embeds IPv4) addresses pass.
        return strpos($address, ':') === false
            ? $firstByte < 224
            : ($firstByte & 0xE0) === 0x20;
    }
}

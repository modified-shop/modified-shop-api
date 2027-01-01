# modified eCommerce REST API

A REST API for the modified eCommerce Shopsoftware - giving external applications and integrations programmatic access to shop data and operations.

## What is the modified API?

The **modified API** exposes the core entities of a modified shop (customers, products, orders, categories, …) as a versioned REST interface built on top of the existing shop core.

The project focuses on:

- Secure, token-based access to shop data
- Full CRUD coverage for the most relevant shop resources
- Per-customer access control, managed directly in the shop backend
- Self-documenting endpoints via an auto-generated OpenAPI specification

The API lets merchants and developers connect modified to external systems - ERPs, marketplaces, apps, custom storefronts - without touching the shop's admin UI.

## Key Features

- 🔐 JWT-based authentication with short-lived access tokens
- 🧩 Resource-oriented endpoints for customers, products, categories, orders, manufacturers, attributes, tags, coupons, campaigns, shipping, countries, contents, newsletters, currencies, languages, configurations and DHL
- 🔔 Signed webhooks that push shop events (e.g. new orders) to external systems, with automatic retries
- 📜 Auto-generated OpenAPI/Swagger documentation with an interactive Swagger UI (`/api/v1/docs/`)
- 🧱 Built on Slim 4 (PSR-7/PSR-15) with dependency injection
- 👤 Per-customer, per-endpoint access management via the shop backend
- 📦 JSON request/response format throughout

## Technology Stack

- PHP
- Slim 4 (PSR-7 / PSR-15) + PHP-DI
- MySQL / MariaDB
- JWT (Firebase JWT / Tuupola middleware), HS256
- OpenAPI 3 (zircote/swagger-php)

## Requirements

- modified eCommerce Shopsoftware **3.2.0** or higher
- PHP **8.2** or higher
- For [webhooks](#webhooks): the PHP extension curl with libcurl **7.49** or higher
- For [uploading SVG files](#file-uploads): the PHP extension XMLReader

The minimum shop version is enforced at runtime and reported by the [`/v1/version`](#version) endpoint. Both the API version and the minimum shop version are defined in one place in the API (`version` / `min_shop_version` in `config/settings.php`).

## Quick Start

Enable API access for a customer in the shop backend (**Customers → API Access**), then pick either way:

**In the browser (Swagger UI)**

1. Open `/api/v1/docs/` in your browser.
2. Click **Authorize**, enter the customer's username (email) and password.
3. Try any endpoint directly from the UI - the token is attached automatically.

**From the command line (cURL)**

```bash
# 1. Get a token (valid for 10 minutes)
curl -X POST https://your-shop.tld/api/v1/oauth \
  -H "username: api@example.com" \
  -H "password: your-password"
# → {"access_token":"<JWT>","token_type":"Bearer","expires":1735000000}

# 2. Call an endpoint with the token
curl https://your-shop.tld/api/v1/manufacturers \
  -H "Authorization: Bearer <JWT>"
```

> Replace `https://your-shop.tld` with your shop URL. If the shop runs in a subdirectory, prefix the paths accordingly (e.g. `https://your-shop.tld/shop/api/v1/...`).

### Apache rewrite setup

The API uses `api/v1/.htaccess` to route endpoint paths such as
`/api/v1/version` through its `index.php` front controller. On hosting setups
where Apache cannot derive the public URL path from the physical directory
(for example, some IONOS configurations), requests may reach the shop's main
404 page instead of the API.

In that case, uncomment `RewriteBase` in `api/v1/.htaccess` and set it to the
public URL path of the API:

```apache
# Shop installed at the domain root
RewriteBase /api/v1/
```

For a shop installed in a subdirectory, include that directory as well:

```apache
# Shop available below https://your-shop.tld/shop/
RewriteBase /shop/api/v1/
```

This setting is hosting- and installation-specific and should remain commented
out when Apache resolves the relative rewrite target correctly without it.

## Authentication

Access is granted per customer account in the shop backend (**Customers → API Access**), then used in two steps:

1. **Get a token** - `POST /v1/oauth` with the credentials of a customer that has API access enabled, i.e. holds at least one permission. The email address has to be spelled exactly as in the shop, including upper and lower case. Credentials may be sent either as request headers (`user`/`username` + `password`) or as form fields (`username` + `password`, e.g. an OAuth2 *password* grant). Returns a short-lived JWT access token (10 minutes) plus a long-lived refresh token (30 days):
   ```json
   {
     "access_token": "<JWT>",
     "token_type": "Bearer",
     "expires": 1735000000,
     "refresh_token": "<opaque-token>",
     "refresh_expires": 1737592000
   }
   ```
2. **Call the API** - send the access token on every subsequent request:
   ```
   Authorization: Bearer <JWT>
   ```
3. **Refresh the token** - when the access token is about to expire, exchange the refresh token for a new pair via `POST /v1/oauth/refresh` (no credentials needed). The refresh token may be sent as a request header (`refresh_token`) or as a form field (`refresh_token`):
   ```bash
   curl -X POST https://your-shop.tld/api/v1/oauth/refresh \
     -H "refresh_token: <opaque-token>"
   ```
   The response has the same shape as `/v1/oauth`. Refresh tokens are **rotated**: each refresh invalidates the presented token and returns a new one, so always store the latest `refresh_token`. Tokens are stored only as a hash in the shop database and can be revoked; a refresh is rejected if the account no longer exists, its last permission was removed or its password was changed after the token was issued. Removing the last permission in the shop ends all sessions of the account: their refresh tokens are deleted, so a new login is needed after permissions are granted again. An access token that is already issued is refused while the permission is missing, but accepted again if the permission returns before it expires (at most 10 minutes). Presenting a token again more than 15 seconds after it was exchanged counts as theft and ends all sessions of the account. A token issued with a `device_id` also has to be refreshed with the same `device_id`. Of several parallel refreshes with the same token only one succeeds, so refresh from one place at a time.
4. **Log out** - revoke a refresh token via `POST /v1/oauth/logout` (the token itself is the proof of possession, so no credentials are needed). Add the `all` flag to revoke every refresh token of the account (log out on all devices); this requires a valid refresh token of an account that still has API access and the same password. The `device_id` is not needed:
   ```bash
   # revoke this session
   curl -X POST https://your-shop.tld/api/v1/oauth/logout \
     -H "refresh_token: <opaque-token>"

   # revoke all sessions of the account
   curl -X POST https://your-shop.tld/api/v1/oauth/logout \
     -H "refresh_token: <opaque-token>" -H "all: true"
   ```
   Without `all` the call is idempotent and returns `{"success": true}` whenever a token is supplied; with `all` a token that is expired, already used or older than the current password is answered with `401`. The access token is stateless and simply expires on its own after 10 minutes.

In the interactive docs you can skip the manual steps: click **Authorize**, enter the customer's username and password, and Swagger UI fetches the token and attaches it to every request automatically.

Switching the module off (**Modules → System → API Access**) locks the API immediately: the login, the refresh, all data endpoints and the webhook dispatcher answer with `503`, all refresh tokens are revoked and the signing key is renewed. Only the logout (`/v1/oauth/logout`), `/v1/version` and the documentation stay available. After switching it on again, every client has to log in again. Uninstalling the module also removes all permissions and deactivates the webhook subscriptions.

### Updating clients

Access tokens of the previous API version do not name the account and are answered with `401` (`Invalid access token`). Clients then have to refresh once with `POST /v1/oauth/refresh`; refresh tokens of the previous version are still accepted. A client without a usable refresh token has to log in again with `POST /v1/oauth`.

The previous version stored a logout in the same way as an exchanged refresh token. If a client still presents a refresh token that was logged out before the update, this counts as theft and ends all sessions of the account, including new ones. Log in again in this case. It can happen until these tokens expire, by default up to 30 days after the update.

### HTTPS and reverse proxies

HTTPS is required for every endpoint. Plain HTTP is answered with `403` (`HTTPS required`), except for a development shop that is configured as `localhost`/`127.0.0.1` (`HTTP_SERVER` in the shop configuration) and called on the machine itself. A cron job on the server of a live shop therefore has to use the `https` URL or `bin/dispatch.php` as well.

If a reverse proxy or load balancer terminates TLS and talks plain HTTP to the shop, add its IP address in a file of your own below `/includes/extra/configure/`, which updates leave untouched. The headers `X-Forwarded-Proto` and `X-Forwarded-For` are only read from these addresses. List single IP addresses separated by commas; address ranges are not supported:

```php
<?php
// /includes/extra/configure/api_proxies.php
define('API_TRUSTED_PROXIES', '10.0.0.1,10.0.0.2');
```

## Permissions

Every endpoint has its own permission, set per account in **Customers → API Access**. After an update of the API, press **Update** in the module settings (**Modules → System → API Access**) to add the permissions of new endpoints, then grant them where needed.

- **`with` option:** each part requires the permission of the endpoint that returns the same data. `GET /v1/customers/1?with=memo`, for example, requires *CustomerGetCustomerMemos*. Parts without permission are left out of the response.
- **Shop administrators** cannot be changed or deleted through the API, including their addresses, memos and other data, and no account can be turned into one.
- **Accounts with API access** keep their email address and password; both can only be changed in the shop.

## Data Rules

- **Customers:** responses contain a fixed list of columns. Password hashes, reset and verification keys and columns added by other modules are not returned, and are ignored when sent. The OpenAPI document lists the accepted columns.
- **Passwords:** send `customers_password` when creating a customer (plain text, or a hash created by PHP's `password_hash()`); the shop stores a hash. Use `PUT /v1/customers/{id}/password` to change it. A password of exactly 32 hexadecimal digits (`0-9`, `a-f`) is rejected, as it cannot be told apart from an MD5 hash, which the customer could not log in with; add a character to use a generated password of that form.
- **Several parts in one request**, such as `products` and `products_description`, are all checked before the first of them is saved, so a request answered with `400` changes nothing. If the database fails while saving, nothing is kept either, including uploaded files; only tables without transactions (MyISAM) may keep the parts saved until then. Repeat a `PUT` in this case, and look for an incomplete entry before repeating a `POST`.
- **Errors while saving:** a create or update the database could not carry out is answered with `500`.
- **Length and type:** a value that is too long for its column, or no number where one is expected, is answered with `400`. The message names the column.
- **Texts** for a language that is not installed in the shop are ignored.
- **HTML** is only accepted in columns meant for it, such as descriptions and content texts. Other columns accept plain text and simple formatting tags without attributes (e.g. `<b>`), `<span>` with `class` and `style`, and email addresses in angle brackets; anything else is answered with `400`. This includes a `<` directly followed by a letter, so write `a < b` instead of `a<b`.
- **Scripts** (script tags, event attributes such as `onclick`, `javascript:` links) are rejected in HTML columns too, unless the shop allows them by defining `ADMIN_ALLOW_SCRIPT_CONTENT` as `true` in a file below `/includes/extra/configure/`.
- **Links and tracking numbers** must not contain quotation marks, apostrophes, backslashes or angle brackets (in links use the encoded form, e.g. `%27`), and links must not use `javascript:`, `data:` or `vbscript:`.
- **Unchanged values:** a value sent back as it was read is always accepted and stays as stored.
- **File names** (images, downloads, content files) must not contain a path or start with a dot. The same applies to names of payment, shipping and order total modules.
- **Configuration:** values that are or may be confidential are returned as `"configuration_value": null` together with `"configuration_value_hidden": true`. Module settings are hidden by default, as every module names its credentials differently; readable are choices from a list and common entries such as the status, sort order, zone and tax class.
- **DHL labels** are created with `POST /v1/dhl/{id}`.

## Endpoints Overview

All routes are served under `/api/v1/` (Slim group `/v1`). Resources cover full CRUD where applicable:

| Resource | Base path |
|---|---|
| Customers | `/customers` (incl. address book, basket, wishlist, memos, status history) |
| Categories | `/categories` |
| Products | `/products` (incl. images, attributes, tags, xsell, specials, reviews, content) |
| Manufacturers | `/manufacturers` |
| Attributes | `/attributes` (options & values) |
| Tags | `/tags` (options & values) |
| Orders | `/orders` (incl. products, totals, status history, tracking) |
| Countries | `/countries` (incl. geo zones, tax classes, tax rates) |
| Shipping | `/shipping` (carriers & status) |
| Contents | `/contents` |
| Campaigns | `/campaigns` |
| Currencies | `/currencies` |
| Languages | `/languages` |
| Newsletters | `/newsletters` |
| Configurations | `/configurations` |
| Coupons | `/coupons` |
| DHL | `/dhl` |
| Schema | `/schema/{table}` |
| Webhooks | `/webhooks` (subscriptions, event types, delivery log) |

### File uploads

Images and files are sent as `multipart/form-data`, always with `POST`, as PHP does not read files from a `PUT` request. Content files are sent per language, together with at least one other column:

```bash
curl -X POST https://your-shop.tld/api/v1/products/1/image \
  -H "Authorization: Bearer <token>" -F "products_image=@image.jpg"

curl -X POST https://your-shop.tld/api/v1/products/1/content \
  -H "Authorization: Bearer <token>" -F "de[content_name]=Manual" -F "de[content_file]=@manual.pdf"
```

A file that is not accepted is answered with `400` and nothing is changed:

- The file type has to be one the shop accepts in its admin.
- Images may have up to 50 megapixels.
- SVG files must be well-formed and must not contain scripts, event attributes, `javascript:` links, embedded HTML or entity declarations. Without the PHP extension XMLReader on the server, no SVG file is accepted.
- The size is limited by `upload_max_filesize` and `post_max_size` in the PHP configuration.

If the name is already in use, a number is added to it, so the response may contain another name than the one sent. This also applies to several uploads at the same time.

If an accepted file or its data cannot be saved, the request is answered with `500` and neither is kept. Tables without transactions (MyISAM) may keep entries saved before the failure; the files of the request then stay as well, so that no entry refers to a missing file.

## Webhooks

Instead of polling, external systems (ERPs, apps) can subscribe to shop events and get notified by a signed HTTP POST. Currently available event type: `order.created` (fired when an order is placed in the checkout).

### Setup (shop side)

1. Enable webhooks in the module settings (**Modules → System → API Access → Webhooks: true**). Events are only recorded while this is enabled.
2. **Set up a cron job** - this is required, without it nothing is ever delivered. The dispatcher endpoint is protected by a static secret, stored as `MODULE_API_ACCESS_WEBHOOKS_CRON_SECRET` in the shop's `configuration` table:
   ```
   */5 * * * * curl -fsS -H "X-Dispatch-Secret: <cron-secret>" https://your-shop.tld/api/v1/events/dispatch >/dev/null
   ```
   Passing the secret as `?secret=` query parameter still works for cron panels that cannot set headers, but is deprecated: query strings end up in server access logs. Hosts that can run PHP directly can use `includes/external/api/v1/bin/dispatch.php` instead. Concurrent runs are safe (a database lock makes extra calls no-ops).
3. Grant the `Webhook*` permissions to the API account (**Customers → API Access**). Subscribing to an event additionally requires the matching read permission (e.g. `order.created` requires *OrderGetOrders*), and events are only delivered while the account still has it - `GET /v1/webhooks/event_types` shows all event types and whether the account may subscribe.

### Subscribing (consumer side)

```bash
curl -X POST https://your-shop.tld/api/v1/webhooks \
  -H "Authorization: Bearer <JWT>" -H "Content-Type: application/json" \
  -d '{"url": "https://erp.example.com/hooks/shop", "event_types": ["order.created"]}'
```

The URL must be `https` and publicly reachable; international host names have to be given in their punycode form. If the host has several public addresses (IPv4 and IPv6), the next one is tried when no connection to one can be established, alternating between IPv4 and IPv6. All tries together may take up to 10 seconds per delivery, not counting the name resolution. An outgoing proxy is asked to connect to the checked address, not to the host name. Redirects are not followed. The response contains the signing `secret` **exactly once** - store it immediately, it cannot be retrieved again (create a new subscription if it is lost). Manage subscriptions via `GET/PUT/DELETE /v1/webhooks/{id}`; `GET /v1/webhooks/{id}/deliveries` shows the recent delivery attempts with status and errors for debugging.

### Receiving and verifying deliveries

Each delivery is a JSON POST with these headers:

```
X-Modified-Event: order.created
X-Modified-Delivery: <unique id, stable across retries - use it to deduplicate>
X-Modified-Timestamp: <unix time of this attempt>
X-Modified-Signature: sha256=<hex digest>
```

```json
{
  "id": 123,
  "event": "order.created",
  "created": 1766999940,
  "attempt": 1,
  "data": { "orders_id": 4711 },
  "links": { "order": "/api/v1/orders/4711" }
}
```

Payloads are deliberately thin (ids only) - fetch the full entity through the regular REST API using the `links`. Verify every delivery before processing it:

```php
$expected = 'sha256=' . hash_hmac(
    'sha256',
    $_SERVER['HTTP_X_MODIFIED_TIMESTAMP'] . '.' . file_get_contents('php://input'),
    $secret
);
$valid = hash_equals($expected, $_SERVER['HTTP_X_MODIFIED_SIGNATURE'] ?? '')
    && abs(time() - (int)$_SERVER['HTTP_X_MODIFIED_TIMESTAMP']) < 300;
```

Respond with any `2xx` status within 10 seconds to acknowledge.

### Retries and cleanup

A delivery is attempted up to 6 times: once right away and then up to 5 times with increasing backoff (2 min → 10 min → 1 h → 6 h → 24 h). After 10 consecutively failed deliveries a subscription is disabled automatically (`disabled_reason` says so); fix the receiver and re-enable it via `PUT /v1/webhooks/{id}` with `{"active": true}`. Processed events and delivery records are cleaned up automatically after ~30 days.

## Documentation

An interactive **Swagger UI** is available in the browser:

```
/api/v1/docs/
```

It is generated from the codebase and lets you browse every endpoint, inspect the schemas and call the API directly - including the built-in **Authorize** login (see *Authentication*). The docs resolve their paths relative to the current install, so they also work when the shop runs in a subdirectory.

The raw OpenAPI 3 specification is served at:

```
GET /v1/swagger.json
```

## Version

The currently running API version can be checked without authentication:

```
GET /v1/version
```
```json
{
  "version": "1.0.0",
  "requires": "3.2.0"
}
```

`requires` is the minimum shop version the API needs. The actually running shop version is not exposed.

## Contributing

Contributions are welcome!

If you want to help improve the modified API:

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Open a pull request

Please keep changes clean, well documented and compatible with existing installations.

## Reporting Issues

Found a bug or have a feature request?

Please use the GitHub Issues section: [Open an Issue](../../issues)

## Community

- Official Website: https://www.modified-shop.org
- Community Forum: https://www.modified-shop.org/forum

## License

This project is open-source.
See the LICENSE file for details.

## Philosophy

The modified API is built for real integrations.

The goal is not to chase short-lived API trends, but to provide a stable, well-documented and secure interface that developers and merchants can rely on long-term.

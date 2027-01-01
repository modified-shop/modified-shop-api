<?php

/**
 * /includes/external/api/v1/Middleware/HttpsMiddleware.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Rejects every API request that did not reach the shop over HTTPS.
 *
 * Plain HTTP is only accepted for a development shop that is configured and
 * called as localhost. The Host header alone proves nothing, clients choose it.
 */
final class HttpsMiddleware implements MiddlewareInterface
{
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '::1', '[::1]'];
    private const LOCAL_ADDRESSES = ['127.0.0.1', '::1'];
    private const PROXY_HEADERS = ['Forwarded', 'Via', 'X-Forwarded-For', 'X-Forwarded-Host', 'X-Forwarded-Proto', 'X-Real-IP'];

    /**
     * @var ResponseFactoryInterface
     */
    private $responseFactory;

    /**
     * @var string[]
     */
    private $trustedProxies;

    /**
     * @var string
     */
    private $shopUrl;

    /**
     * The constructor.
     *
     * @param ResponseFactoryInterface $responseFactory The response factory
     * @param string[] $trustedProxies IPs of proxies whose X-Forwarded-Proto is trusted
     * @param string $shopUrl The configured URL of the shop
     */
    public function __construct(ResponseFactoryInterface $responseFactory, array $trustedProxies = [], string $shopUrl = '')
    {
        $this->responseFactory = $responseFactory;
        $this->trustedProxies = $trustedProxies;
        $this->shopUrl = $shopUrl;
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
        if ($request->getUri()->getScheme() === 'https' || $this->isForwardedHttps($request) || $this->isLocal($request)) {
            return $handler->handle($request);
        }

        $response = $this->responseFactory->createResponse(403);
        $response->getBody()->write((string)json_encode(['error' => ['message' => 'HTTPS required']]));

        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Whether a trusted proxy terminated TLS for this request.
     *
     * @param ServerRequestInterface $request The request
     *
     * @return bool
     */
    private function isForwardedHttps(ServerRequestInterface $request): bool
    {
        return in_array($this->peer($request), $this->trustedProxies, true)
            && strtolower($request->getHeaderLine('X-Forwarded-Proto')) === 'https';
    }

    /**
     * Whether the request was made on this machine, without a proxy in between.
     *
     * @param ServerRequestInterface $request The request
     *
     * @return bool
     */
    private function isLocal(ServerRequestInterface $request): bool
    {
        foreach (self::PROXY_HEADERS as $header) {
            if ($request->hasHeader($header)) {
                return false;
            }
        }

        return in_array((string)parse_url($this->shopUrl, PHP_URL_HOST), self::LOCAL_HOSTS, true)
            && in_array($this->peer($request), self::LOCAL_ADDRESSES, true)
            && in_array($request->getUri()->getHost(), self::LOCAL_HOSTS, true);
    }

    /**
     * The address of the directly connected peer.
     *
     * @param ServerRequestInterface $request The request
     *
     * @return string
     */
    private function peer(ServerRequestInterface $request): string
    {
        return (string)($request->getServerParams()['REMOTE_ADDR'] ?? '');
    }
}

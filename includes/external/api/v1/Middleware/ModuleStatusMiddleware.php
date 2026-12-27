<?php

/**
 * /includes/external/api/v1/Middleware/ModuleStatusMiddleware.php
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
 * Stops requests while the API module is disabled or not installed, so tokens
 * issued earlier are useless for as long as the merchant keeps the API off.
 */
final class ModuleStatusMiddleware implements MiddlewareInterface
{
    /**
     * @var ResponseFactoryInterface
     */
    private $responseFactory;

    /**
     * The constructor.
     *
     * @param ResponseFactoryInterface $responseFactory The response factory
     */
    public function __construct(ResponseFactoryInterface $responseFactory)
    {
        $this->responseFactory = $responseFactory;
    }

    /**
     * Whether the API module is installed and enabled.
     *
     * @return bool
     */
    public static function isEnabled(): bool
    {
        return defined('MODULE_API_ACCESS_STATUS') && MODULE_API_ACCESS_STATUS == 'true';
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
        if (self::isEnabled()) {
            return $handler->handle($request);
        }

        $response = $this->responseFactory->createResponse(503);
        $response->getBody()->write((string)json_encode(['error' => ['message' => 'modified API is disabled or not installed']]));

        return $response->withHeader('Content-Type', 'application/json');
    }
}

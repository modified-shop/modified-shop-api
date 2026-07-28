<?php

/**
 * /includes/external/api/v1/Middleware/PositiveIntegerPathMiddleware.php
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

namespace api\v1\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

/**
 * Rejects invalid route IDs before service handlers cast them to integers.
 */
final class PositiveIntegerPathMiddleware implements MiddlewareInterface
{
    /**
     * Non-ID route arguments which must not be validated as integers.
     */
    private const NON_INTEGER_ARGUMENTS = ['table'];

    /**
     * @var ResponseFactoryInterface
     */
    private $responseFactory;

    /**
     * @param ResponseFactoryInterface $responseFactory The response factory
     */
    public function __construct(ResponseFactoryInterface $responseFactory)
    {
        $this->responseFactory = $responseFactory;
    }

    /**
     * Validate all ID-like path arguments as positive integers.
     *
     * @param ServerRequestInterface $request The request
     * @param RequestHandlerInterface $handler The request handler
     *
     * @return ResponseInterface The response
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = RouteContext::fromRequest($request)->getRoute();
        if ($route === null) {
            return $handler->handle($request);
        }

        $routePattern = $route->getPattern();
        foreach ($route->getArguments() as $name => $value) {
            if (in_array($name, self::NON_INTEGER_ARGUMENTS, true)) {
                continue;
            }

            $minimum = $this->minimumValue($routePattern, (string)$name);
            $integer = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => $minimum]]
            );
            if ($integer === false) {
                return $this->invalidArgument((string)$name, $minimum);
            }
        }

        return $handler->handle($request);
    }

    /**
     * Create the API error response for an invalid path argument.
     *
     * Customer status 0 is a real status used by customer groups and the
     * personal-offer tables. All other route IDs refer to database records
     * whose IDs start at 1.
     *
     * @param string $routePattern The resolved route pattern
     * @param string $name The argument name
     *
     * @return int The lowest accepted value
     */
    private function minimumValue(string $routePattern, string $name): int
    {
        if (
            (
                $name === 'cid'
                && strpos($routePattern, '/offer/{cid:') !== false
            )
            || (
                $name === 'id'
                && strpos($routePattern, '/customers/status/{id:') !== false
            )
        ) {
            return 0;
        }

        return 1;
    }

    /**
     * Create the API error response for an invalid path argument.
     *
     * @param string $name The argument name
     * @param int $minimum The lowest accepted value
     *
     * @return ResponseInterface The response
     */
    private function invalidArgument(string $name, int $minimum): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(400)
            ->withHeader('Content-Type', 'application/json');
        $response->getBody()->write((string)json_encode([
            'error' => [
                'message' => sprintf(
                    'Path parameter "%s" must be an integer greater than or equal to %d',
                    $name,
                    $minimum
                ),
            ],
        ]));

        return $response;
    }
}

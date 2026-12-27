<?php

/**
 * /includes/external/api/v1/config/container.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Middleware\ErrorMiddleware;
use Slim\Psr7\Factory\StreamFactory;
use Slim\Interfaces\RouteParserInterface;
use Selective\BasePath\BasePathMiddleware;
use Selective\Validation\Encoder\JsonEncoder;
use Selective\Validation\Middleware\ValidationExceptionMiddleware;
use Selective\Validation\Transformer\ErrorDetailsResultTransformer;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Tuupola\Middleware\JwtAuthentication;
use api\v1\Auth\Authentication;
use api\v1\Auth\RateLimitMiddleware;
use api\v1\Auth\TokenIssuer;
use api\v1\Middleware\HttpsMiddleware;
use api\v1\Middleware\ModuleStatusMiddleware;
use api\v1\Middleware\PositiveIntegerPathMiddleware;
use api\v1\Utility\LoggerHandler;
use api\v1\Utility\ErrorHandler;

return [
    'settings' => function () {
        return require __DIR__ . '/settings.php';
    },

    App::class => function (ContainerInterface $container) {
        AppFactory::setContainer($container);

        return AppFactory::create();
    },

    ResponseFactoryInterface::class => function (ContainerInterface $container) {
        return $container->get(App::class)->getResponseFactory();
    },

    StreamFactoryInterface::class => function () {
        return new StreamFactory();
    },

    RateLimitMiddleware::class => function (ContainerInterface $container) {
        $trustedProxies = (array)($container->get('settings')['trusted_proxies'] ?? []);

        return new RateLimitMiddleware($container->get(ResponseFactoryInterface::class), $trustedProxies);
    },

    'login_rate_limit' => function (ContainerInterface $container) {
        $trustedProxies = (array)($container->get('settings')['trusted_proxies'] ?? []);

        return new RateLimitMiddleware($container->get(ResponseFactoryInterface::class), $trustedProxies, true);
    },

    PositiveIntegerPathMiddleware::class => function (ContainerInterface $container) {
        return new PositiveIntegerPathMiddleware($container->get(ResponseFactoryInterface::class));
    },

    TokenIssuer::class => function (ContainerInterface $container) {
        $jwt = $container->get('settings')['jwt'];

        return new TokenIssuer((int)$jwt['access_ttl'], (int)$jwt['refresh_ttl']);
    },

    RouteParserInterface::class => function (ContainerInterface $container) {
        return $container->get(App::class)->getRouteCollector()->getRouteParser();
    },

    LoggerHandler::class => function (ContainerInterface $container) {
        return new LoggerHandler($container->get('settings')['logger']);
    },

    ValidationExceptionMiddleware::class => function (ContainerInterface $container) {
        $factory = $container->get(ResponseFactoryInterface::class);

        return new ValidationExceptionMiddleware(
            $factory,
            new ErrorDetailsResultTransformer(),
            new JsonEncoder()
        );
    },

    ErrorMiddleware::class => function (ContainerInterface $container) {
        $settings = $container->get('settings')['error'];
        $app = $container->get(App::class);

        $logger = $container->get(LoggerHandler::class)->createLogger();

        $errorMiddleware = new ErrorMiddleware(
            $app->getCallableResolver(),
            $app->getResponseFactory(),
            (bool)$settings['display_error_details'],
            (bool)$settings['log_errors'],
            (bool)$settings['log_error_details'],
            $logger
        );

        $errorMiddleware->setDefaultErrorHandler($container->get(ErrorHandler::class));

        return $errorMiddleware;
    },

    BasePathMiddleware::class => function (ContainerInterface $container) {
        return new BasePathMiddleware($container->get(App::class));
    },

    HttpsMiddleware::class => function (ContainerInterface $container) {
        $trustedProxies = (array)($container->get('settings')['trusted_proxies'] ?? []);

        return new HttpsMiddleware($container->get(ResponseFactoryInterface::class), $trustedProxies, HTTP_SERVER);
    },

    ModuleStatusMiddleware::class => function (ContainerInterface $container) {
        return new ModuleStatusMiddleware($container->get(ResponseFactoryInterface::class));
    },

    Authentication::class => function (ContainerInterface $container) {
        return new Authentication(
            $container->get(ResponseFactoryInterface::class),
            $container->get(LoggerHandler::class)
        );
    },

    JwtAuthentication::class => function (ContainerInterface $container) {
        if (
            !defined('MODULE_API_ACCESS_SECRET')
            || empty(MODULE_API_ACCESS_SECRET)
        ) {
            throw new \RuntimeException("modified API not installed");
        }

        return new JwtAuthentication([
            'secret' => MODULE_API_ACCESS_SECRET,
            // HttpsMiddleware enforces HTTPS for all routes and also knows the
            // trusted proxies; the check here would only see the Host header.
            'secure' => false,
            'error' => function ($response, $arguments) {
                $data = [
                    'error' => [
                        'message' => $arguments['message']
                    ]
                ];

                $response->getBody()->write((string)json_encode($data));
                return $response->withHeader('Content-Type', 'application/json');
            }
        ]);
    },
];

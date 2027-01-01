<?php

/**
 * /includes/external/api/v1/config/middleware.php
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
use Slim\Middleware\ErrorMiddleware;
use Selective\BasePath\BasePathMiddleware;
use Selective\Validation\Middleware\ValidationExceptionMiddleware;
use api\v1\Middleware\HttpsMiddleware;
use api\v1\Middleware\PositiveIntegerPathMiddleware;

return function (App $app) {
    $app->addBodyParsingMiddleware();
    $app->add(ValidationExceptionMiddleware::class);
    // This middleware must run after Slim has resolved the route arguments.
    $app->add(PositiveIntegerPathMiddleware::class);
    $app->addRoutingMiddleware();
    $app->add(BasePathMiddleware::class);
    $app->add(HttpsMiddleware::class);
    $app->add(ErrorMiddleware::class);
};

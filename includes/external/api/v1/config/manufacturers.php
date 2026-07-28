<?php

/**
 * /includes/external/api/v1/config/manufacturers.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// manufacturers
$app->get('/manufacturers', \api\v1\Service\Manufacturer\GetManufacturers::class);
$app->get('/manufacturers/{id:[1-9][0-9]*}', \api\v1\Service\Manufacturer\GetSingleManufacturer::class);
$app->get('/manufacturers/{id:[1-9][0-9]*}/description', \api\v1\Service\Manufacturer\GetManufacturerDescription::class);
$app->get('/manufacturers/{id:[1-9][0-9]*}/products', \api\v1\Service\Manufacturer\GetManufacturerProducts::class);

// insert manufacturers
$app->post('/manufacturers', \api\v1\Service\Manufacturer\InsertManufacturer::class);
$app->post('/manufacturers/manufacturers', \api\v1\Service\Manufacturer\InsertUpdateManufacturer::class);
$app->post('/manufacturers/{id:[1-9][0-9]*}/description', \api\v1\Service\Manufacturer\InsertUpdateDescription::class);
$app->post('/manufacturers/{id:[1-9][0-9]*}/products', \api\v1\Service\Manufacturer\InsertUpdateProducts::class);
$app->post('/manufacturers/{id:[1-9][0-9]*}/image', \api\v1\Service\Manufacturer\InsertUpdateImage::class);

// update manufacturers
$app->put('/manufacturers/{id:[1-9][0-9]*}', \api\v1\Service\Manufacturer\UpdateManufacturer::class);
$app->put('/manufacturers/{id:[1-9][0-9]*}/manufacturers', \api\v1\Service\Manufacturer\InsertUpdateManufacturer::class);
$app->put('/manufacturers/{id:[1-9][0-9]*}/description', \api\v1\Service\Manufacturer\InsertUpdateDescription::class);
$app->put('/manufacturers/{id:[1-9][0-9]*}/products', \api\v1\Service\Manufacturer\InsertUpdateProducts::class);

// delete manufacturers
$app->delete('/manufacturers/{id:[1-9][0-9]*}', \api\v1\Service\Manufacturer\DeleteManufacturer::class);
$app->delete('/manufacturers/{id:[1-9][0-9]*}/products', \api\v1\Service\Manufacturer\DeleteAllProducts::class);
$app->delete('/manufacturers/{id:[1-9][0-9]*}/products/{pid:[1-9][0-9]*}', \api\v1\Service\Manufacturer\DeleteProduct::class);
$app->delete('/manufacturers/{id:[1-9][0-9]*}/image', \api\v1\Service\Manufacturer\DeleteImage::class);

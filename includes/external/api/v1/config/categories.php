<?php

/**
 * /includes/external/api/v1/config/categories.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// categories
$app->get('/categories', \api\v1\Service\Category\GetCategories::class);
$app->get('/categories/{id:[1-9][0-9]*}', \api\v1\Service\Category\GetSingleCategory::class);
$app->get('/categories/{id:[1-9][0-9]*}/categories', \api\v1\Service\Category\GetCategory::class);
$app->get('/categories/{id:[1-9][0-9]*}/description', \api\v1\Service\Category\GetCategoryDescription::class);
$app->get('/categories/{id:[1-9][0-9]*}/products', \api\v1\Service\Category\GetCategoryProducts::class);

// insert categories
$app->post('/categories', \api\v1\Service\Category\InsertCategory::class);
$app->post('/categories/{id:[1-9][0-9]*}/categories', \api\v1\Service\Category\InsertUpdateCategory::class);
$app->post('/categories/{id:[1-9][0-9]*}/description', \api\v1\Service\Category\InsertUpdateDescription::class);
$app->post('/categories/{id:[1-9][0-9]*}/products', \api\v1\Service\Category\InsertUpdateProducts::class);
$app->post('/categories/{id:[1-9][0-9]*}/images', \api\v1\Service\Category\InsertUpdateImages::class);

// update categories
$app->put('/categories/{id:[1-9][0-9]*}', \api\v1\Service\Category\UpdateCategory::class);
$app->put('/categories/{id:[1-9][0-9]*}/categories', \api\v1\Service\Category\InsertUpdateCategory::class);
$app->put('/categories/{id:[1-9][0-9]*}/description', \api\v1\Service\Category\InsertUpdateDescription::class);
$app->put('/categories/{id:[1-9][0-9]*}/products', \api\v1\Service\Category\InsertUpdateProducts::class);

// delete categories
$app->delete('/categories/{id:[1-9][0-9]*}', \api\v1\Service\Category\DeleteCategory::class);
$app->delete('/categories/{id:[1-9][0-9]*}/products', \api\v1\Service\Category\DeleteAllProducts::class);
$app->delete('/categories/{id:[1-9][0-9]*}/products/{pid:[1-9][0-9]*}', \api\v1\Service\Category\DeleteProduct::class);
$app->delete('/categories/{id:[1-9][0-9]*}/images', \api\v1\Service\Category\DeleteImages::class);

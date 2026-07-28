<?php

/**
 * /includes/external/api/v1/config/products.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// products
$app->get('/products', \api\v1\Service\Product\GetProducts::class);
$app->get('/products/{id:[1-9][0-9]*}', \api\v1\Service\Product\GetSingleProduct::class);
$app->get('/products/{id:[1-9][0-9]*}/description', \api\v1\Service\Product\GetProductDescription::class);
$app->get('/products/{id:[1-9][0-9]*}/categories', \api\v1\Service\Product\GetProductCategories::class);
$app->get('/products/{id:[1-9][0-9]*}/images', \api\v1\Service\Product\GetProductImages::class);
$app->get('/products/{id:[1-9][0-9]*}/images/description', \api\v1\Service\Product\GetProductImagesDescription::class);
$app->get('/products/{id:[1-9][0-9]*}/xsell', \api\v1\Service\Product\GetProductXsell::class);
$app->get('/products/{id:[1-9][0-9]*}/attributes', \api\v1\Service\Product\GetProductAttributes::class);
$app->get('/products/{id:[1-9][0-9]*}/tags', \api\v1\Service\Product\GetProductTags::class);
$app->get('/products/{id:[1-9][0-9]*}/content', \api\v1\Service\Product\GetProductContent::class);
$app->get('/products/{id:[1-9][0-9]*}/specials', \api\v1\Service\Product\GetProductSpecials::class);
$app->get('/products/{id:[1-9][0-9]*}/reviews', \api\v1\Service\Product\GetProductReviews::class);
$app->get('/products/{id:[1-9][0-9]*}/offer', \api\v1\Service\Product\GetProductPersonalOffer::class);

// insert products
$app->post('/products', \api\v1\Service\Product\InsertProduct::class);
$app->post('/products/products', \api\v1\Service\Product\InsertUpdateProduct::class);
$app->post('/products/{id:[1-9][0-9]*}/description', \api\v1\Service\Product\InsertUpdateDescription::class);
$app->post('/products/{id:[1-9][0-9]*}/categories', \api\v1\Service\Product\InsertUpdateCategories::class);
$app->post('/products/{id:[1-9][0-9]*}/image', \api\v1\Service\Product\InsertUpdateImage::class);
$app->post('/products/{id:[1-9][0-9]*}/images', \api\v1\Service\Product\InsertUpdateImages::class);
$app->post('/products/{id:[1-9][0-9]*}/images/{iid:[1-9][0-9]*}/description', \api\v1\Service\Product\InsertUpdateImagesDescription::class);
$app->post('/products/{id:[1-9][0-9]*}/xsell', \api\v1\Service\Product\InsertUpdateXsell::class);
$app->post('/products/{id:[1-9][0-9]*}/attributes', \api\v1\Service\Product\InsertUpdateAttributes::class);
$app->post('/products/{id:[1-9][0-9]*}/tags', \api\v1\Service\Product\InsertUpdateTags::class);
$app->post('/products/{id:[1-9][0-9]*}/content', \api\v1\Service\Product\InsertUpdateContent::class);
$app->post('/products/{id:[1-9][0-9]*}/specials', \api\v1\Service\Product\InsertUpdateSpecials::class);
$app->post('/products/{id:[1-9][0-9]*}/offer', \api\v1\Service\Product\InsertUpdatePersonalOffer::class);

// update products
$app->put('/products/{id:[1-9][0-9]*}', \api\v1\Service\Product\UpdateProduct::class);
$app->put('/products/{id:[1-9][0-9]*}/products', \api\v1\Service\Product\InsertUpdateProduct::class);
$app->put('/products/{id:[1-9][0-9]*}/description', \api\v1\Service\Product\InsertUpdateDescription::class);
$app->put('/products/{id:[1-9][0-9]*}/categories', \api\v1\Service\Product\InsertUpdateCategories::class);
$app->put('/products/{id:[1-9][0-9]*}/images/{iid:[1-9][0-9]*}/description', \api\v1\Service\Product\InsertUpdateImagesDescription::class);
$app->put('/products/{id:[1-9][0-9]*}/xsell', \api\v1\Service\Product\InsertUpdateXsell::class);
$app->put('/products/{id:[1-9][0-9]*}/attributes', \api\v1\Service\Product\InsertUpdateAttributes::class);
$app->put('/products/{id:[1-9][0-9]*}/tags', \api\v1\Service\Product\InsertUpdateTags::class);
$app->put('/products/{id:[1-9][0-9]*}/specials', \api\v1\Service\Product\InsertUpdateSpecials::class);
$app->put('/products/{id:[1-9][0-9]*}/offer', \api\v1\Service\Product\InsertUpdatePersonalOffer::class);

// delete products
$app->delete('/products/{id:[1-9][0-9]*}', \api\v1\Service\Product\DeleteProduct::class);
$app->delete('/products/{id:[1-9][0-9]*}/categories', \api\v1\Service\Product\DeleteAllCategory::class);
$app->delete('/products/{id:[1-9][0-9]*}/categories/{cid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteCategory::class);
$app->delete('/products/{id:[1-9][0-9]*}/image', \api\v1\Service\Product\DeleteImage::class);
$app->delete('/products/{id:[1-9][0-9]*}/images', \api\v1\Service\Product\DeleteAllImages::class);
$app->delete('/products/{id:[1-9][0-9]*}/images/{iid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteImages::class);
$app->delete('/products/{id:[1-9][0-9]*}/images/{iid:[1-9][0-9]*}/description', \api\v1\Service\Product\DeleteImagesDescription::class);
$app->delete('/products/{id:[1-9][0-9]*}/xsell', \api\v1\Service\Product\DeleteAllXsell::class);
$app->delete('/products/{id:[1-9][0-9]*}/xsell/{xid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteXsell::class);
$app->delete('/products/{id:[1-9][0-9]*}/attributes', \api\v1\Service\Product\DeleteAllAttributes::class);
$app->delete('/products/{id:[1-9][0-9]*}/attributes/{aid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteAttributes::class);
$app->delete('/products/{id:[1-9][0-9]*}/tags', \api\v1\Service\Product\DeleteAllTags::class);
$app->delete('/products/{id:[1-9][0-9]*}/tags/{tid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteTags::class);
$app->delete('/products/{id:[1-9][0-9]*}/content', \api\v1\Service\Product\DeleteAllContents::class);
$app->delete('/products/{id:[1-9][0-9]*}/content/{cid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteContents::class);
$app->delete('/products/{id:[1-9][0-9]*}/specials', \api\v1\Service\Product\DeleteAllSpecials::class);
$app->delete('/products/{id:[1-9][0-9]*}/specials/{sid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteSpecials::class);
$app->delete('/products/{id:[1-9][0-9]*}/reviews', \api\v1\Service\Product\DeleteAllReviews::class);
$app->delete('/products/{id:[1-9][0-9]*}/reviews/{rid:[1-9][0-9]*}', \api\v1\Service\Product\DeleteReviews::class);
$app->delete('/products/{id:[1-9][0-9]*}/offer', \api\v1\Service\Product\DeleteAllPersonalOffers::class);
$app->delete('/products/{id:[1-9][0-9]*}/offer/{cid:[0-9]+}', \api\v1\Service\Product\DeleteAllPersonalOffer::class);
$app->delete('/products/{id:[1-9][0-9]*}/offer/{cid:[0-9]+}/{pid:[1-9][0-9]*}', \api\v1\Service\Product\DeletePersonalOffer::class);

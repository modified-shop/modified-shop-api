<?php

/**
 * /includes/external/api/v1/config/orders.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// orders
$app->get('/orders', \api\v1\Service\Order\GetOrders::class);
$app->get('/orders/status', \api\v1\Service\Order\GetOrderStatus::class);
$app->get('/orders/status/{id:[1-9][0-9]*}', \api\v1\Service\Order\GetSingleOrderStatus::class);
$app->get('/orders/{id:[1-9][0-9]*}', \api\v1\Service\Order\GetSingleOrder::class);
$app->get('/orders/{id:[1-9][0-9]*}/products', \api\v1\Service\Order\GetOrderProducts::class);
$app->get('/orders/{id:[1-9][0-9]*}/status_history', \api\v1\Service\Order\GetOrderStatusHistory::class);
$app->get('/orders/{id:[1-9][0-9]*}/total', \api\v1\Service\Order\GetOrderTotal::class);
$app->get('/orders/{id:[1-9][0-9]*}/tracking', \api\v1\Service\Order\GetOrderTracking::class);

// insert orders
$app->post('/orders', \api\v1\Service\Order\InsertOrder::class);
$app->post('/orders/status', \api\v1\Service\Order\InsertOrderStatus::class);
$app->post('/orders/status/{id:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderStatus::class);
$app->post('/orders/{id:[1-9][0-9]*}/products', \api\v1\Service\Order\InsertOrderProduct::class);
$app->post('/orders/{id:[1-9][0-9]*}/products/{pid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProduct::class);
$app->post('/orders/{id:[1-9][0-9]*}/products_attributes', \api\v1\Service\Order\InsertOrderProductAttributes::class);
$app->post('/orders/{id:[1-9][0-9]*}/products_attributes/{aid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProductAttributes::class);
$app->post('/orders/{id:[1-9][0-9]*}/products_download', \api\v1\Service\Order\InsertOrderProductDownload::class);
$app->post('/orders/{id:[1-9][0-9]*}/products_download/{did:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProductDownload::class);
$app->post('/orders/{id:[1-9][0-9]*}/status_history', \api\v1\Service\Order\InsertOrderStatusHistory::class);
$app->post('/orders/{id:[1-9][0-9]*}/status_history/{hid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderStatusHistory::class);
$app->post('/orders/{id:[1-9][0-9]*}/total', \api\v1\Service\Order\InsertOrderTotal::class);
$app->post('/orders/{id:[1-9][0-9]*}/total/{tid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderTotal::class);
$app->post('/orders/{id:[1-9][0-9]*}/tracking', \api\v1\Service\Order\InsertOrderTracking::class);
$app->post('/orders/{id:[1-9][0-9]*}/tracking/{tid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderTracking::class);

// update orders
$app->put('/orders/status/{id:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderStatus::class);
$app->put('/orders/{id:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrder::class);
$app->put('/orders/{id:[1-9][0-9]*}/products/{pid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProduct::class);
$app->put('/orders/{id:[1-9][0-9]*}/products_attributes/{aid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProductAttributes::class);
$app->put('/orders/{id:[1-9][0-9]*}/products_download/{did:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderProductDownload::class);
$app->put('/orders/{id:[1-9][0-9]*}/status_history/{hid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderStatusHistory::class);
$app->put('/orders/{id:[1-9][0-9]*}/total/{tid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderTotal::class);
$app->put('/orders/{id:[1-9][0-9]*}/tracking/{tid:[1-9][0-9]*}', \api\v1\Service\Order\InsertUpdateOrderTracking::class);

// delete orders
$app->delete('/orders/status/{id:[1-9][0-9]*}', \api\v1\Service\Order\DeleteOrderStatus::class);
$app->delete('/orders/{id:[1-9][0-9]*}', \api\v1\Service\Order\DeleteOrder::class);
$app->delete('/orders/{id:[1-9][0-9]*}/products', \api\v1\Service\Order\DeleteAllProduct::class);
$app->delete('/orders/{id:[1-9][0-9]*}/products/{pid:[1-9][0-9]*}', \api\v1\Service\Order\DeleteProduct::class);
$app->delete('/orders/{id:[1-9][0-9]*}/products_attributes/{aid:[1-9][0-9]*}', \api\v1\Service\Order\DeleteProductAttributes::class);
$app->delete('/orders/{id:[1-9][0-9]*}/products_download/{did:[1-9][0-9]*}', \api\v1\Service\Order\DeleteProductDownload::class);
$app->delete('/orders/{id:[1-9][0-9]*}/status_history', \api\v1\Service\Order\DeleteAllStatusHistory::class);
$app->delete('/orders/{id:[1-9][0-9]*}/status_history/{hid:[1-9][0-9]*}', \api\v1\Service\Order\DeleteStatusHistory::class);
$app->delete('/orders/{id:[1-9][0-9]*}/total', \api\v1\Service\Order\DeleteAllTotal::class);
$app->delete('/orders/{id:[1-9][0-9]*}/total/{tid:[1-9][0-9]*}', \api\v1\Service\Order\DeleteTotal::class);
$app->delete('/orders/{id:[1-9][0-9]*}/tracking', \api\v1\Service\Order\DeleteAllTracking::class);
$app->delete('/orders/{id:[1-9][0-9]*}/tracking/{tid:[1-9][0-9]*}', \api\v1\Service\Order\DeleteTracking::class);

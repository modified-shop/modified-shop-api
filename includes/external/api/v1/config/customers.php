<?php

/**
 * /includes/external/api/v1/config/customers.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// customers
$app->get('/customers', \api\v1\Service\Customer\GetCustomers::class);
$app->get('/customers/whos_online', \api\v1\Service\Customer\GetWhosOnline::class);
$app->get('/customers/status', \api\v1\Service\Customer\GetCustomerStatuses::class);
$app->get('/customers/status/{id:[0-9]+}', \api\v1\Service\Customer\GetSingleCustomerStatus::class);
$app->get('/customers/{id:[1-9][0-9]*}', \api\v1\Service\Customer\GetSingleCustomer::class);
$app->get('/customers/{id:[1-9][0-9]*}/info', \api\v1\Service\Customer\GetCustomerInfo::class);
$app->get('/customers/{id:[1-9][0-9]*}/ip', \api\v1\Service\Customer\GetCustomerIp::class);
$app->get('/customers/{id:[1-9][0-9]*}/memo', \api\v1\Service\Customer\GetCustomerMemos::class);
$app->get('/customers/{id:[1-9][0-9]*}/status_history', \api\v1\Service\Customer\GetCustomerStatusHistory::class);
$app->get('/customers/{id:[1-9][0-9]*}/address_book', \api\v1\Service\Customer\GetCustomerAddressBooks::class);
$app->get('/customers/{id:[1-9][0-9]*}/address_book/{aid:[1-9][0-9]*}', \api\v1\Service\Customer\GetSingleCustomerAddressBook::class);
$app->get('/customers/{id:[1-9][0-9]*}/basket', \api\v1\Service\Customer\GetCustomerBasket::class);
$app->get('/customers/{id:[1-9][0-9]*}/wishlist', \api\v1\Service\Customer\GetCustomerWishlist::class);

// insert customers
$app->post('/customers', \api\v1\Service\Customer\InsertCustomer::class);
$app->post('/customers/customers', \api\v1\Service\Customer\InsertUpdateCustomer::class);
$app->post('/customers/{id:[1-9][0-9]*}/info', \api\v1\Service\Customer\InsertUpdateInfo::class);
$app->post('/customers/{id:[1-9][0-9]*}/memo', \api\v1\Service\Customer\InsertMemo::class);
$app->post('/customers/{id:[1-9][0-9]*}/memo/{mid:[1-9][0-9]*}', \api\v1\Service\Customer\InsertUpdateMemo::class);
$app->post('/customers/{id:[1-9][0-9]*}/address_book', \api\v1\Service\Customer\InsertAddressBook::class);
$app->post('/customers/{id:[1-9][0-9]*}/address_book/{aid:[1-9][0-9]*}', \api\v1\Service\Customer\InsertUpdateAddressBook::class);

// update customers
$app->put('/customers', \api\v1\Service\Customer\InsertCustomer::class);
$app->put('/customers/status/{id:[0-9]+}', \api\v1\Service\Customer\InsertUpdateCustomerStatus::class);
$app->put('/customers/{id:[1-9][0-9]*}', \api\v1\Service\Customer\InsertUpdateCustomer::class);
$app->put('/customers/{id:[1-9][0-9]*}/password', \api\v1\Service\Customer\UpdateCustomerPassword::class);
$app->put('/customers/{id:[1-9][0-9]*}/info', \api\v1\Service\Customer\InsertUpdateInfo::class);
$app->put('/customers/{id:[1-9][0-9]*}/memo/{mid:[1-9][0-9]*}', \api\v1\Service\Customer\InsertUpdateMemo::class);
$app->put('/customers/{id:[1-9][0-9]*}/address_book/{aid:[1-9][0-9]*}', \api\v1\Service\Customer\InsertUpdateAddressBook::class);

// delete customers
$app->delete('/customers/{id:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteCustomer::class);
$app->delete('/customers/{id:[1-9][0-9]*}/info', \api\v1\Service\Customer\DeleteInfo::class);
$app->delete('/customers/{id:[1-9][0-9]*}/ip', \api\v1\Service\Customer\DeleteAllIp::class);
$app->delete('/customers/{id:[1-9][0-9]*}/ip/{iid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteIp::class);
$app->delete('/customers/{id:[1-9][0-9]*}/memo', \api\v1\Service\Customer\DeleteAllMemo::class);
$app->delete('/customers/{id:[1-9][0-9]*}/memo/{mid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteMemo::class);
$app->delete('/customers/{id:[1-9][0-9]*}/status_history', \api\v1\Service\Customer\DeleteAllStatusHistory::class);
$app->delete('/customers/{id:[1-9][0-9]*}/status_history/{sid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteStatusHistory::class);
$app->delete('/customers/{id:[1-9][0-9]*}/address_book', \api\v1\Service\Customer\DeleteAllAddressBook::class);
$app->delete('/customers/{id:[1-9][0-9]*}/address_book/{aid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteAddressBook::class);
$app->delete('/customers/{id:[1-9][0-9]*}/basket', \api\v1\Service\Customer\DeleteAllBasket::class);
$app->delete('/customers/{id:[1-9][0-9]*}/basket/{bid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteBasket::class);
$app->delete('/customers/{id:[1-9][0-9]*}/wishlist', \api\v1\Service\Customer\DeleteAllWishlist::class);
$app->delete('/customers/{id:[1-9][0-9]*}/wishlist/{bid:[1-9][0-9]*}', \api\v1\Service\Customer\DeleteWishlist::class);

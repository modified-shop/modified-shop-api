<?php

/**
 * /includes/external/api/v1/config/dhl.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

// create dhl
$app->post('/dhl/{id:[1-9][0-9]*}', \api\v1\Service\Dhl\GetDhl::class);

// delete dhl
$app->delete('/dhl/{id:[1-9][0-9]*}', \api\v1\Service\Dhl\DeleteDhl::class);

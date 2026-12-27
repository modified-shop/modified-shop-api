<?php

/**
 * /includes/external/api/v1/Action/Country/CountryAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Country;

use api\v1\Action\BaseAction;

/**
 * Service.
 */
final class CountryAction extends BaseAction
{
    use CountryGetAction;
    use CountryDeleteAction;

    /**
     * Parts of the "with" option and the permission each of them requires.
     */
    public const WITH_PERMISSIONS = [
        'zones' => 'CountryGetZones',
        'countries' => true, // no endpoint of its own
    ];
}

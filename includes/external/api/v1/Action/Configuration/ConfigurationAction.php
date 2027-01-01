<?php

/**
 * /includes/external/api/v1/Action/Configuration/ConfigurationAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Configuration;

use api\v1\Action\BaseAction;

/**
 * Service.
 */
final class ConfigurationAction extends BaseAction
{
    use ConfigurationGetAction;
    use ConfigurationDeleteAction;

    /**
     * Parts of the "with" option and the permission each of them requires.
     */
    public const WITH_PERMISSIONS = [
        'configuration' => 'ConfigurationGetConfiguration',
    ];
}

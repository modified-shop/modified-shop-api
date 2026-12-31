<?php

/**
 * /includes/external/api/v1/Action/Coupon/CouponAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Coupon;

use api\v1\Action\BaseAction;
use Exception;

/**
 * Service.
 */
final class CouponAction extends BaseAction
{
    use CouponGetAction;
    use CouponDeleteAction;

    /**
     * Insert a coupon by the given options.
     *
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The coupon data
     */
    public function InsertCoupon(array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if (isset($this->options[TABLE_COUPONS])) {
            $this->checkLanguageRows(TABLE_COUPONS_DESCRIPTION);

            $this->writeTogether(function () use ($options, &$couponId): void {
                $couponId = $this->InsertUpdateCoupon(0, $options[TABLE_COUPONS])['coupon_id'];
                if (isset($options[TABLE_COUPONS_DESCRIPTION])) {
                    $this->InsertUpdateDescription($couponId, $options[TABLE_COUPONS_DESCRIPTION]);
                }
            });
        }

        if (!isset($couponId)) {
            throw new Exception('Coupon ID required');
        }

        return $this->GetCouponDetails($couponId);
    }

    /**
     * Insert a coupon by the given coupon id and options.
     *
     * @param mixed[] $options
     *
     * @return array The coupon data
     */
    public function UpdateCoupon(int $couponId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $coupon_query = xtc_db_query("SELECT *
                                          FROM " . TABLE_COUPONS . "
                                         WHERE coupon_id = '" . (int)$couponId . "'");
        if (xtc_db_num_rows($coupon_query) < 1) {
            return $this->errormessage(sprintf('Coupon not found: %s', $couponId));
        }

        $coupon_query = xtc_db_query("SELECT *
                                          FROM " . TABLE_COUPONS_DESCRIPTION . "
                                         WHERE coupon_id = '" . (int)$couponId . "'");
        if (xtc_db_num_rows($coupon_query) < 1) {
            return $this->errormessage(sprintf('Coupon description not found: %s', $couponId));
        }

        $this->checkLanguageRows(TABLE_COUPONS_DESCRIPTION, "coupon_id = '" . (int)$couponId . "'");

        $this->writeTogether(function () use ($options, $couponId): void {
            if (isset($options[TABLE_COUPONS])) {
                $this->InsertUpdateCoupon($couponId, $options[TABLE_COUPONS]);
            }
            if (isset($options[TABLE_COUPONS_DESCRIPTION])) {
                $this->InsertUpdateDescription($couponId, $options[TABLE_COUPONS_DESCRIPTION]);
            }
        });

        return $this->GetCouponDetails($couponId);
    }

    /**
     * Insert or Update a coupon by the given coupon id.
     *
     * @param int $couponId The coupon id
     * @param mixed[] $options
     *
     * @return array The coupon data
     */
    public function InsertUpdateCoupon(int $couponId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if ($couponId > 0) {
            $action = 'update';
            $coupon_query = xtc_db_query("SELECT *
                                              FROM " . TABLE_COUPONS . "
                                             WHERE coupon_id = '" . (int)$couponId . "'");
            if (xtc_db_num_rows($coupon_query) < 1) {
                return $this->errormessage(sprintf('Coupon not found: %s', $couponId));
            } else {
                $coupon = xtc_db_fetch_array($coupon_query);
                $coupon['date_modified'] = 'now()';
            }
        } else {
            $action = 'insert';
            $coupon = $this->getDefaultTableValues(TABLE_COUPONS);
            $coupon['date_created'] = 'now()';
        }

        $coupon = $this->applyInput($coupon, $options);

        // Input validation
        $this->checkTableData(TABLE_COUPONS, $coupon);
        unset($coupon['coupon_id']);

        $this->writeRow(TABLE_COUPONS, $coupon, $action, "coupon_id = '" . (int)$couponId . "'");
        if ($action == 'insert') {
            $couponId = xtc_db_insert_id();
        }

        return $this->GetCoupon($couponId);
    }

    /**
     * Insert or Update a coupon by the given coupon id.
     *
     * @param int $couponId The coupon id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The coupon data
     */
    public function InsertUpdateDescription(int $couponId, array $options): array
    {
        // Input validation
        if (empty($couponId)) {
            throw new Exception('Coupon ID required');
        }

        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $coupon_query = xtc_db_query("SELECT *
                                          FROM " . TABLE_COUPONS . "
                                         WHERE coupon_id = '" . (int)$couponId . "'");
        if (xtc_db_num_rows($coupon_query) < 1) {
            return $this->errormessage(sprintf('Coupon not found: %s', $couponId));
        } else {
            $operations = [];
            $languages_query = xtc_db_query("SELECT *
                                                 FROM " . TABLE_LANGUAGES);
            while ($languages = xtc_db_fetch_array($languages_query)) {
                if (!$this->hasLanguageOptions($languages['code'])) {
                    continue;
                }

                $coupon_description_query = xtc_db_query("SELECT *
                                                              FROM " . TABLE_COUPONS_DESCRIPTION . "
                                                             WHERE coupon_id = '" . (int)$couponId . "'
                                                               AND language_id = '" . (int)$languages['languages_id'] . "'");
                if (xtc_db_num_rows($coupon_description_query) > 0) {
                    $coupon_description = xtc_db_fetch_array($coupon_description_query);

                    $coupon_description = $this->applyInput($coupon_description, $this->options[$languages['code']]);

                    $this->prepareTableOperation(
                        $operations,
                        TABLE_COUPONS_DESCRIPTION,
                        $coupon_description,
                        'update',
                        "coupon_id = '" . (int)$couponId . "' AND language_id = '" . (int)$languages['languages_id'] . "'"
                    );
                } elseif (isset($this->options[$languages['code']])) {
                    $coupon_description = $this->getDefaultTableValues(TABLE_COUPONS_DESCRIPTION);
                    $coupon_description['coupon_id'] = (int)$couponId;
                    $coupon_description['language_id'] = (int)$languages['languages_id'];

                    $coupon_description = $this->applyInput($coupon_description, $this->options[$languages['code']]);

                    $this->prepareTableOperation(
                        $operations,
                        TABLE_COUPONS_DESCRIPTION,
                        $coupon_description,
                        'insert'
                    );
                }
            }
            $this->executeTableOperations($operations);
        }

        return $this->GetCouponDescription($couponId);
    }
}

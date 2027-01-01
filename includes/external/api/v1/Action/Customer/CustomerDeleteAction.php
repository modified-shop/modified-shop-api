<?php

/**
 * /includes/external/api/v1/Action/Customer/CustomerDeleteAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Customer;

use Exception;

/**
 * Service.
 */
trait CustomerDeleteAction
{
    /**
     * Delete a customer by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteCustomer(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS . "
                                           WHERE customers_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1) {
            return $this->errormessage(sprintf('Customer not found: %s', $customerId));
        } elseif ($this->isAdmin(xtc_db_fetch_array($customer_query))) {
            return $this->errormessage('Admin accounts cannot be deleted by the API', 403);
        } else {
            // disable Exception
            $this->throw_exception = false;

            $this->deleteApiData($customerId);

            $this->DeleteInfo($customerId);
            $this->DeleteAllIp($customerId);
            $this->DeleteAllMemo($customerId);
            $this->DeleteAllStatusHistory($customerId);
            $this->DeleteAllAddressBook($customerId);
            $this->DeleteAllBasket($customerId);
            $this->DeleteAllWishlist($customerId);

            xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS . " WHERE customers_id = '" . (int)$customerId . "'");
        }

        $this->logger->info(sprintf('Customer deleted successfully: %s', $customerId));
        return null;
    }

    /**
     * Delete the API permissions, tokens and webhooks of an account.
     *
     * @param int $customerId The customer id
     *
     * @return void
     */
    private function deleteApiData(int $customerId): void
    {
        xtc_db_query("DELETE FROM `api_access` WHERE customers_id = '" . (int)$customerId . "'");
        xtc_db_query("DELETE FROM `api_refresh_tokens` WHERE customers_id = '" . (int)$customerId . "'");
        xtc_db_query("DELETE d FROM `api_event_deliveries` d
                        JOIN `api_subscriptions` s
                             ON s.subscription_id = d.subscription_id
                       WHERE s.customers_id = '" . (int)$customerId . "'");
        xtc_db_query("DELETE FROM `api_subscriptions` WHERE customers_id = '" . (int)$customerId . "'");
    }

    /**
     * Delete a customer info by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteInfo(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_INFO . "
                                           WHERE customers_info_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer info not found: %s', $customerId));
        } else {
            xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_INFO . "
                                  WHERE customers_info_id = '" . (int)$customerId . "'");
        }
        return null;
    }

    /**
     * Delete a customer address book by the given customer id and customer ip id.
     *
     * @param int $customerId The customer id
     * @param int $customerIpId The customer ip id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteIp(int $customerId, int $customerIpId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($customerIpId > 0) {
            $where = "AND customers_ip_id = '" . (int)$customerIpId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_IP . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer ip not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_IP . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND customers_ip_id = '" . (int)$customer['customers_ip_id'] . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer address book by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllIp(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteIp($customerId, 0);
    }

    /**
     * Delete a customer memo by the given customer id and memo id.
     *
     * @param int $customerId The customer id
     * @param int $memoId The memo id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteMemo(int $customerId, int $memoId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($memoId > 0) {
            $where = "AND memo_id = '" . (int)$memoId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_MEMO . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer memo not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_MEMO . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND memo_id = '" . (int)$customer['memo_id'] . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer memo by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllMemo(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteMemo($customerId, 0);
    }

    /**
     * Delete a customer history by the given customer id and status history id.
     *
     * @param int $customerId The customer id
     * @param int $customerStatusHistoryId The status history id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteStatusHistory(int $customerId, int $customerStatusHistoryId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($customerStatusHistoryId > 0) {
            $where = "AND customers_status_history_id = '" . (int)$customerStatusHistoryId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_STATUS_HISTORY . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer status history not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_STATUS_HISTORY . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND customers_status_history_id = '" . (int)$customer['customers_status_history_id'] . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer history by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllStatusHistory(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteStatusHistory($customerId, 0);
    }

    /**
     * Delete a customer address book by the given customer id and address book id.
     *
     * @param int $customerId The customer id
     * @param int $addressBookId The address book id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAddressBook(int $customerId, int $addressBookId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($addressBookId > 0) {
            $where = "AND address_book_id = '" . (int)$addressBookId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_ADDRESS_BOOK . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer address book not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_ADDRESS_BOOK . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND address_book_id = '" . (int)$customer['address_book_id'] . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer address book by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllAddressBook(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteAddressBook($customerId, 0);
    }

    /**
     * Delete a customer basket by the given customer id and customer basket id.
     *
     * @param int $customerId The customer id
     * @param int $customersBasketId The customer basket id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteBasket(int $customerId, int $customersBasketId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($customersBasketId > 0) {
            $where = "AND customers_basket_id = '" . (int)$customersBasketId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_BASKET . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer basket not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_BASKET . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND customers_basket_id = '" . (int)$customer['customers_basket_id'] . "'");

                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_BASKET_ATTRIBUTES . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND products_id = '" . xtc_db_input($customer['products_id']) . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer basket by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllBasket(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteBasket($customerId, 0);
    }

    /**
     * Delete a customer wishlist by the given customer id and customer basket id.
     *
     * @param int $customerId The customer id
     * @param int $customersBasketId The customer basket id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteWishlist(int $customerId, int $customersBasketId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        $where = '';
        if ($customersBasketId > 0) {
            $where = "AND customers_basket_id = '" . (int)$customersBasketId . "'";
        }

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS_WISHLIST . "
                                           WHERE customers_id = '" . (int)$customerId . "'
                                                 " . $where);
        if (xtc_db_num_rows($customer_query) < 1 && $this->throw_exception === true) {
            return $this->errormessage(sprintf('Customer wishlist not found: %s', $customerId));
        } else {
            while ($customer = xtc_db_fetch_array($customer_query)) {
                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_WISHLIST . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND customers_basket_id = '" . (int)$customer['customers_basket_id'] . "'");

                xtc_db_query("DELETE FROM " . TABLE_CUSTOMERS_WISHLIST_ATTRIBUTES . "
                                      WHERE customers_id = '" . (int)$customerId . "'
                                        AND products_id = '" . xtc_db_input($customer['products_id']) . "'");
            }
        }
        return null;
    }

    /**
     * Delete all customer wishlist by the given customer id.
     *
     * @param int $customerId The customer id
     *
     * @throws Exception
     *
     * @return array<mixed>|null
     */
    public function DeleteAllWishlist(int $customerId): ?array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }

        return $this->DeleteWishlist($customerId, 0);
    }
}

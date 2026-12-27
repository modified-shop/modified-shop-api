<?php

/**
 * /includes/external/api/v1/Action/Customer/CustomerAction.php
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

use api\v1\Action\BaseAction;
use api\v1\Auth\RefreshTokenRepository;
use Exception;
use InvalidArgumentException;

require_once(DIR_FS_INC . 'xtc_encrypt_password.inc.php');

/**
 * Service.
 */
final class CustomerAction extends BaseAction
{
    use CustomerGetAction;
    use CustomerDeleteAction;

    /**
     * Parts of the "with" option and the permission each of them requires.
     */
    public const WITH_PERMISSIONS = [
        'info' => 'CustomerGetCustomerInfo',
        'ip' => 'CustomerGetCustomerIp',
        'memo' => 'CustomerGetCustomerMemos',
        'history' => 'CustomerGetCustomerStatusHistory',
        'address' => 'CustomerGetCustomerAddressBooks',
        'basket' => 'CustomerGetCustomerBasket',
        'wishlist' => 'CustomerGetCustomerWishlist',
    ];

    /**
     * Columns of the customers table that are exchanged with clients. The rest
     * controls the login and the verification of the account.
     */
    private const CUSTOMER_FIELDS = [
        'customers_id',
        'customers_cid',
        'customers_vat_id',
        'customers_vat_id_status',
        'customers_warning',
        'customers_status',
        'customers_gender',
        'customers_firstname',
        'customers_lastname',
        'customers_dob',
        'customers_email_address',
        'customers_default_address_id',
        'customers_telephone',
        'customers_fax',
        'customers_newsletter',
        'member_flag',
        'delete_user',
        'account_type',
        'payment_unallowed',
        'shipping_unallowed',
        'refferers_id',
        'customers_date_added',
        'customers_last_modified',
    ];

    /**
     * Insert a customer by the given options.
     *
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The customer data
     */
    public function InsertCustomer(array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if (isset($this->options[TABLE_CUSTOMERS])) {
            $this->checkNewRows(TABLE_CUSTOMERS_INFO, false);
            $this->checkNewRows(TABLE_ADDRESS_BOOK, false);

            $customers = $this->InsertUpdateCustomer(0, (array)$this->options[TABLE_CUSTOMERS]);
            if (isset($customers['errormessage'])) {
                return $customers;
            }
            $customerId = $customers['customers_id'];
        }

        if (!isset($customerId)) {
            throw new Exception('Customer ID required');
        } else {
            if (isset($this->options[TABLE_CUSTOMERS_INFO])) {
                $customers_info = $this->InsertUpdateInfo($customerId, $this->options[TABLE_CUSTOMERS_INFO]);
            }
            if (isset($this->options[TABLE_ADDRESS_BOOK])) {
                $address_book = $this->InsertUpdateAddressBook($customerId, 0, (array)$this->options[TABLE_ADDRESS_BOOK]);
            }
        }

        return $this->GetCustomerDetails($customerId);
    }

    /**
     * Insert or Update a customer by the given customer id.
     *
     * @param int $customerId The customer id
     * @param mixed[] $options
     *
     * @throws InvalidArgumentException When a value is not allowed
     *
     * @return array The customer data
     */
    public function InsertUpdateCustomer(int $customerId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $input = array_intersect_key($options, array_flip(self::CUSTOMER_FIELDS));
        unset($input['customers_id'], $input['customers_last_modified']);

        if ($customerId > 0) {
            $action = 'update';
            $customer_query = xtc_db_query("SELECT *
                                                FROM " . TABLE_CUSTOMERS . "
                                               WHERE customers_id = '" . (int)$customerId . "'");
            if (xtc_db_num_rows($customer_query) < 1) {
                return $this->errormessage(sprintf('Customer not found: %s', $customerId));
            }
            $stored = xtc_db_fetch_array($customer_query);
            if ($this->isAdmin($stored)) {
                return $this->errormessage('Admin accounts cannot be changed by the API', 403);
            }
            if (isset($options['customers_password'])) {
                return $this->errormessage('customers_password: use PUT /customers/{id}/password', 400);
            }
            $customer = $this->applyInput($stored, $input);
        } else {
            $action = 'insert';
            $stored = [];
            $defaults = $this->getDefaultTableValues(TABLE_CUSTOMERS);
            $defaults['customers_date_added'] = 'now()';
            $customer = $this->applyInput($defaults, $input);
            if (isset($options['customers_password']) && $options['customers_password'] !== '') {
                $customer['customers_password'] = $this->hashPassword($options['customers_password']);
                $customer['customers_password_time'] = time();
            }
        }

        if (filter_var($customer['customers_status'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return $this->errormessage('customers_status: ID of a customer group other than admin expected', 403);
        }

        $emailChanged = $customer['customers_email_address'] !== ($stored['customers_email_address'] ?? null);
        if ($action == 'update' && $emailChanged && $this->hasApiAccess($customerId)) {
            return $this->errormessage('The email address of an account with API access can only be changed in the shop', 403);
        }

        // As in the shop, only guest accounts may share an email address.
        if (
            (int)$customer['account_type'] === 0
            && ($emailChanged || (int)$stored['account_type'] !== 0)
            && $this->emailExists((string)$customer['customers_email_address'], $customerId)
        ) {
            return $this->errormessage('Customer email address already exists', 409);
        }

        // Input validation
        $this->checkTableData(TABLE_CUSTOMERS, $customer);

        if ($action == 'insert') {
            unset($customer['customers_id']);
            $sql_data_array = $customer;
        } else {
            // Writing the other columns back would undo changes made in the meantime.
            $sql_data_array = array_intersect_key($customer, $input);
            $sql_data_array['customers_last_modified'] = 'now()';
        }

        xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, $action, "customers_id = '" . (int)$customerId . "'");
        if ($action == 'insert') {
            $customerId = xtc_db_insert_id();
        }

        return $this->GetCustomer($customerId);
    }

    /**
     * Set a new password for a customer and end the API sessions of the account.
     *
     * @param int $customerId The customer id
     * @param mixed[] $options
     *
     * @throws InvalidArgumentException When the password is not allowed
     *
     * @return array The customer data
     */
    public function UpdateCustomerPassword(int $customerId, array $options): array
    {
        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS . "
                                           WHERE customers_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1) {
            return $this->errormessage(sprintf('Customer not found: %s', $customerId));
        }
        // Whoever knows the password can act with the permissions of the account.
        if ($this->isAdmin(xtc_db_fetch_array($customer_query)) || $this->hasApiAccess($customerId)) {
            return $this->errormessage('The password of an account with admin or API access can only be changed in the shop', 403);
        }

        $sql_data_array = [
            'customers_password' => $this->hashPassword($options['customers_password'] ?? ''),
            'customers_password_time' => time(),
            'password_request_key' => '',
            'customers_last_modified' => 'now()',
        ];
        if (xtc_db_perform(TABLE_CUSTOMERS, $sql_data_array, 'update', "customers_id = '" . (int)$customerId . "'") === false) {
            return $this->errormessage('Password could not be changed', 500);
        }
        (new RefreshTokenRepository())->revokeAllForCustomer($customerId);

        return $this->GetCustomer($customerId);
    }

    /**
     * Whether a customer is an administrator of the shop.
     *
     * @param mixed[] $customer The customer row
     *
     * @return bool
     */
    private function isAdmin(array $customer): bool
    {
        return (int)$customer['customers_id'] === 1 || (int)$customer['customers_status'] === 0;
    }

    /**
     * The error for a request that would change the data of an administrator.
     *
     * @param int $customerId The customer id
     *
     * @return mixed[]|null The error, or null when the data may be changed
     */
    private function adminError(int $customerId): ?array
    {
        $customer_query = xtc_db_query("SELECT customers_id,
                                               customers_status
                                          FROM " . TABLE_CUSTOMERS . "
                                         WHERE customers_id = '" . (int)$customerId . "'");
        $customer = xtc_db_fetch_array($customer_query);

        return is_array($customer) && $this->isAdmin($customer)
            ? $this->errormessage('Admin accounts cannot be changed by the API', 403)
            : null;
    }

    /**
     * Whether an account holds at least one API permission.
     *
     * @param int $customerId The customer id
     *
     * @return bool
     */
    private function hasApiAccess(int $customerId): bool
    {
        $access_query = xtc_db_query("SELECT *
                                          FROM `api_access`
                                         WHERE customers_id = '" . (int)$customerId . "'");
        $access = (array)xtc_db_fetch_array($access_query);
        unset($access['customers_id']);

        return array_filter($access) !== [];
    }

    /**
     * Whether another regular (non-guest) account uses an email address.
     *
     * @param string $email The email address
     * @param int $customerId The customer id to ignore
     *
     * @return bool
     */
    private function emailExists(string $email, int $customerId): bool
    {
        if ($email === '') {
            return false;
        }

        $email_query = xtc_db_query("SELECT customers_id
                                         FROM " . TABLE_CUSTOMERS . "
                                        WHERE customers_email_address = '" . xtc_db_input($email) . "'
                                          AND account_type = '0'
                                          AND customers_id != '" . (int)$customerId . "'
                                        LIMIT 1");

        return xtc_db_num_rows($email_query) > 0;
    }

    /**
     * Hash a submitted password the way the shop does.
     *
     * @param mixed $password The plain password, or a hash of password_hash()
     *                        for accounts taken over from another system
     *
     * @throws InvalidArgumentException When the password is not allowed
     *
     * @return string The hash
     */
    private function hashPassword($password): string
    {
        $password = is_scalar($password) ? (string)$password : '';
        // PHP itself only looks at the beginning and the length.
        if (
            password_get_info($password)['algo'] !== null
            && preg_match('/^\$2y\$\d\d\$[.\/a-z0-9]{53}$|^\$argon2id?\$v=\d+\$m=\d+,t=\d+,p=\d+\$[^$]+\$[^$]+$/iD', $password) === 1
        ) {
            return $password;
        }

        $minLength = defined('ENTRY_PASSWORD_MIN_LENGTH') ? max(1, (int)ENTRY_PASSWORD_MIN_LENGTH) : 8;
        if (mb_strlen($password) < $minLength) {
            throw new InvalidArgumentException(sprintf('customers_password: at least %s characters expected', $minLength));
        }
        if (preg_match('/^[a-f0-9]{32}$/i', $password) === 1) {
            throw new InvalidArgumentException('customers_password: MD5 hashes are not accepted');
        }

        return xtc_encrypt_password($password);
    }

    /**
     * Insert or Update a customer info by the given customer id.
     *
     * @param int $customerId The customer id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The customer data
     */
    public function InsertUpdateInfo(int $customerId, array $options): array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS . "
                                           WHERE customers_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1) {
            return $this->errormessage(sprintf('Customer not found: %s', $customerId));
        } else {
            $customers_info_query = xtc_db_query("SELECT *
                                                      FROM " . TABLE_CUSTOMERS_INFO . "
                                                     WHERE customers_info_id = '" . (int)$customerId . "'");
            if (xtc_db_num_rows($customers_info_query) > 0) {
                $action = 'update';
                $customers_info = xtc_db_fetch_array($customers_info_query);
            } else {
                $action = 'insert';
                $customers_info = $this->getDefaultTableValues(TABLE_CUSTOMERS_INFO);
                $customers_info['customers_info_id'] = (int)$customerId;
            }

            $customers_info = $this->applyInput($customers_info, $options);
            $customers_info['customers_info_id'] = (int)$customerId;

            // Input validation
            $this->checkTableData(TABLE_CUSTOMERS_INFO, $customers_info);
            xtc_db_perform(TABLE_CUSTOMERS_INFO, $customers_info, $action, "customers_info_id = '" . (int)$customerId . "'");
        }

        return $this->GetCustomerInfo($customerId);
    }

    /**
     * Insert an customer memo by given customer id.
     *
     * @param int $customerId The customer id
     * @param mixed[] $options
     *
     * @return array The order tracking data
     */
    public function InsertMemo(int $customerId, array $options): array
    {
        $customers_memo = $this->InsertUpdateMemo($customerId, 0, $options);

        return $customers_memo;
    }

    /**
     * Insert or Update a customer memo by the given customer id.
     *
     * @param int $customerId The customer id
     * @param int $memoId The memo id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The customer data
     */
    public function InsertUpdateMemo(int $customerId, int $memoId, array $options): array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS . "
                                           WHERE customers_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1) {
            return $this->errormessage(sprintf('Customer not found: %s', $customerId));
        } else {
            if ($memoId > 0) {
                $action = 'update';
                $customers_memo_query = xtc_db_query("SELECT *
                                                          FROM " . TABLE_CUSTOMERS_MEMO . "
                                                         WHERE customers_id = '" . (int)$customerId . "'
                                                           AND memo_id = '" . (int)$memoId . "'");
                if (xtc_db_num_rows($customers_memo_query) < 1) {
                    return $this->errormessage(sprintf('Customer Memo Id not found: %s', $memoId));
                } else {
                    $customers_memo = xtc_db_fetch_array($customers_memo_query);
                }
            } else {
                $action = 'insert';
                $customers_memo = $this->getDefaultTableValues(TABLE_CUSTOMERS_MEMO);
                $customers_memo['customers_id'] = (int)$customerId;
                $customers_memo['memo_date'] = 'now()';
            }

            $customers_memo = $this->applyInput($customers_memo, $options);
            $customers_memo['memo_id'] = (int)$memoId;
            $customers_memo['customers_id'] = (int)$customerId;

            // Input validation
            $this->checkTableData(TABLE_CUSTOMERS_MEMO, $customers_memo);
            xtc_db_perform(TABLE_CUSTOMERS_MEMO, $customers_memo, $action, "memo_id = '" . (int)$memoId . "'");
        }

        return $this->GetCustomerMemos($customerId);
    }

    /**
     * Insert an customer address book by given customer id.
     *
     * @param int $customerId The customer id
     * @param mixed[] $options
     *
     * @return array The order tracking data
     */
    public function InsertAddressBook(int $customerId, array $options): array
    {
        $address_book = $this->InsertUpdateAddressBook($customerId, 0, $options);

        return $address_book;
    }

    /**
     * Insert or Update a customer address book by the given customer id.
     *
     * @param int $customerId The customer id
     * @param int $addressBookId The customer id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The address book data
     */
    public function InsertUpdateAddressBook(int $customerId, int $addressBookId, array $options): array
    {
        // Input validation
        if (empty($customerId)) {
            throw new Exception('Customer ID required');
        }
        if (($error = $this->adminError($customerId)) !== null) {
            return $error;
        }

        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $customer_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CUSTOMERS . "
                                           WHERE customers_id = '" . (int)$customerId . "'");
        if (xtc_db_num_rows($customer_query) < 1) {
            return $this->errormessage(sprintf('Customer not found: %s', $customerId));
        } else {
            if ($addressBookId > 0) {
                $address_book_query = xtc_db_query("SELECT *
                                                        FROM " . TABLE_ADDRESS_BOOK . "
                                                       WHERE customers_id = '" . (int)$customerId . "'
                                                         AND address_book_id = '" . (int)$addressBookId . "'");
                if (xtc_db_num_rows($address_book_query) < 1) {
                    return $this->errormessage(sprintf('Address book Id not found: %s', $addressBookId));
                } else {
                    $action = 'update';
                    $address_book = xtc_db_fetch_array($address_book_query);
                    $address_book['address_last_modified'] = 'now()';
                }
            } else {
                $action = 'insert';
                $address_book = $this->getDefaultTableValues(TABLE_ADDRESS_BOOK);
                $address_book['customers_id'] = (int)$customerId;
                $address_book['address_date_added'] = 'now()';
            }

            $address_book = $this->applyInput($address_book, $options);
            $address_book['address_book_id'] = (int)$addressBookId;
            $address_book['customers_id'] = (int)$customerId;

            // Input validation
            $this->checkTableData(TABLE_ADDRESS_BOOK, $address_book);
            xtc_db_perform(TABLE_ADDRESS_BOOK, $address_book, $action, "address_book_id = '" . (int)$addressBookId . "'");
        }

        return $this->GetCustomerAddressBooks($customerId);
    }

    /**
     * Update a customer status (customer group) by the given status id.
     *
     * @param int $statusId The customer status id
     * @param mixed[] $options Per-language customer status data, keyed by language code
     *
     * @return array The customer status data
     */
    public function InsertUpdateCustomerStatus(int $statusId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $status_query = xtc_db_query("SELECT DISTINCT customers_status_id
                                          FROM " . TABLE_CUSTOMERS_STATUS . "
                                         WHERE customers_status_id = '" . (int)$statusId . "'");
        if (xtc_db_num_rows($status_query) < 1) {
            return $this->errormessage(sprintf('Customer status not found: %s', $statusId));
        }

        $operations = [];
        $languages_query = xtc_db_query("SELECT * FROM " . TABLE_LANGUAGES);
        while ($languages = xtc_db_fetch_array($languages_query)) {
            if (!$this->hasLanguageOptions($languages['code'])) {
                continue;
            }

            $customers_status_query = xtc_db_query("SELECT *
                                                        FROM " . TABLE_CUSTOMERS_STATUS . "
                                                       WHERE customers_status_id = '" . (int)$statusId . "'
                                                         AND language_id = '" . (int)$languages['languages_id'] . "'");
            if (xtc_db_num_rows($customers_status_query) > 0) {
                $action = 'update';
                $customers_status = xtc_db_fetch_array($customers_status_query);
            } else {
                $action = 'insert';
                $customers_status = $this->getDefaultTableValues(TABLE_CUSTOMERS_STATUS);
                $customers_status['customers_status_id'] = (int)$statusId;
                $customers_status['language_id'] = (int)$languages['languages_id'];
            }

            $customers_status = $this->applyInput($customers_status, $this->options[$languages['code']]);

            // Composite primary key
            $customers_status['customers_status_id'] = (int)$statusId;
            $customers_status['language_id'] = (int)$languages['languages_id'];

            $this->prepareTableOperation(
                $operations,
                TABLE_CUSTOMERS_STATUS,
                $customers_status,
                $action,
                "customers_status_id = '" . (int)$statusId . "' AND language_id = '" . (int)$languages['languages_id'] . "'"
            );
        }

        $this->executeTableOperations($operations);

        return $this->GetSingleCustomerStatus($statusId);
    }
}

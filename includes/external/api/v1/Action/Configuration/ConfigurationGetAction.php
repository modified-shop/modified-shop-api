<?php

/**
 * /includes/external/api/v1/Action/Configuration/ConfigurationGetAction.php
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

use Exception;

/**
 * Service.
 */
trait ConfigurationGetAction
{
    /**
     * Read a configuration by the given configuration group id.
     *
     * @param int $configurationGroupId The configuration group id
     *
     * @throws Exception
     *
     * @return array The configuration data
     */
    public function GetConfiguration(int $configurationGroupId): array
    {
        // Input validation
        if (empty($configurationGroupId)) {
            throw new Exception('Configuration Group ID required');
        }

        $configuration_query = xtc_db_query("SELECT *
                                                 FROM " . TABLE_CONFIGURATION . "
                                                WHERE configuration_group_id = '" . (int)$configurationGroupId . "'");
        if (xtc_db_num_rows($configuration_query) < 1) {
            return $this->errormessage(sprintf('Configuration Group not found: %s', $configurationGroupId));
        } else {
            $data = [];
            while ($configuration = xtc_db_fetch_array($configuration_query)) {
                if ($configuration['configuration_value'] != '' && $this->isConfidential($configuration)) {
                    $configuration['configuration_value'] = null;
                    $configuration['configuration_value_hidden'] = true;
                }
                unset($configuration['use_function']);
                unset($configuration['set_function']);

                $data[] = $configuration;
            }
        }

        $result = $this->encode_request($data);
        return $result;
    }

    /**
     * Whether a configuration entry may hold a credential.
     *
     * Modules store passwords, API keys and signing secrets under names of their
     * own, so for modules only entries known to be harmless count as public.
     *
     * @param mixed[] $configuration The configuration row
     *
     * @return bool
     */
    private function isConfidential(array $configuration): bool
    {
        $key = (string)$configuration['configuration_key'];
        $function = (string)$configuration['set_function'];

        if (strpos($function, 'xtc_cfg_password_field') !== false) {
            return true;
        }
        // One of several given choices.
        if (preg_match('/^xtc_cfg_(select|pull_down|multi_checkbox|checkbox)/', $function) === 1) {
            return false;
        }
        if ((int)$configuration['configuration_group_id'] === 6 || strpos($key, 'MODULE_') === 0) {
            return preg_match('/^DEFAULT_|_(STATUS|SORT_ORDER|ALLOWED|ZONE|TAX_CLASS|INSTALLED)$/', $key) !== 1;
        }

        return preg_match('/_LENGTH$/', $key) !== 1
            && preg_match(
                '/SECRET|PASS|PWD|TOKEN|KEY(?!WORD)|HMAC|SALT|PRIVATE|SIGNATURE|CREDENTIAL|CERT|LICEN[CS]E|WEBHOOK'
                . '|KENNWORT|(^|_)(PIN|PW|AUTH|API)(_|$)/i',
                $key
            ) === 1;
    }

    /**
     * Read a configuration group by the given configuration group id.
     *
     * @param int $configurationGroupId The configuration group id
     *
     * @throws Exception
     *
     * @return array The configuration group data
     */
    public function GetConfigurationGroupsDetails(int $configurationGroupId): array
    {
        // Input validation
        if (empty($configurationGroupId)) {
            throw new Exception('Configuration Group ID required');
        }

        $configuration_query = xtc_db_query("SELECT *
                                                 FROM " . TABLE_CONFIGURATION_GROUP . "
                                                WHERE configuration_group_id = '" . (int)$configurationGroupId . "'");
        if (xtc_db_num_rows($configuration_query) < 1) {
            return $this->errormessage(sprintf('Configuration Group not found: %s', $configurationGroupId));
        } else {
            $configuration = xtc_db_fetch_array($configuration_query);

            if ($this->includes('configuration')) {
                $configuration['configuration'] = $this->GetConfiguration($configurationGroupId);
            }
        }

        $result = $this->encode_request($configuration);
        return $result;
    }

    /**
     * Read a configuration group by the given configuration group id.
     *
     * @param int $configurationGroupId The configuration group id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The configuration group data
     */
    public function GetSingleConfigurationGroup(int $configurationGroupId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        // Input validation
        if (empty($configurationGroupId)) {
            throw new Exception('Configuration Group ID required');
        }

        $result = $this->GetConfigurationGroupsDetails($configurationGroupId);
        return $result;
    }

    /**
     * Read configuration by given conditions
     *
     * @param mixed[] $options
     *
     * @return array The configuration data
     */
    public function GetConfigurationGroups(array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $count_query = xtc_db_query("SELECT count(*) as total
                                         FROM " . TABLE_CONFIGURATION_GROUP);
        $count = xtc_db_fetch_array($count_query);

        if ($count['total'] < 1) {
            return $this->errormessage('no Configuration found');
        }

        $data = [];
        $configuration_query = xtc_db_query("SELECT configuration_group_id
                                                 FROM " . TABLE_CONFIGURATION_GROUP . "
                                             ORDER BY configuration_group_id ASC
                                                LIMIT " . (($this->options['page'] - 1) * $this->options['limit']) . ", " . $this->options['limit']);
        while ($configuration = xtc_db_fetch_array($configuration_query)) {
            $data[] = $this->GetConfigurationGroupsDetails($configuration['configuration_group_id']);
        }

        $result = [
            'paging' => [
                'total' => $count['total']
            ],
            'data' => $data
        ];

        if ($count['total'] > count($data)) {
            if ($this->options['page'] > 1) {
                $result['paging']['prev'] = HTTPS_SERVER . DIR_WS_CATALOG . ltrim($this->options['path'], '/') . '?' . xtc_get_all_get_params(array('page')) . 'page=' . ($this->options['page'] - 1);
            }
            if (((($this->options['page'] - 1) * $this->options['limit']) + $this->options['limit']) < $count['total']) {
                $result['paging']['next'] = HTTPS_SERVER . DIR_WS_CATALOG . ltrim($this->options['path'], '/') . '?' . xtc_get_all_get_params(array('page')) . 'page=' . ($this->options['page'] + 1);
            }
        }

        return $result;
    }
}

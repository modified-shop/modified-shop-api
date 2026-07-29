<?php

/**
 * /includes/external/api/v1/Action/BaseAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action;

use api\v1\Utility\Hydrator;
use api\v1\Utility\LoggerHandler;
use Psr\Log\LoggerInterface;
use Exception;

// include needed functions
//require_once(DIR_FS_INC.'get_products_status_by_id.inc.php');
require_once(DIR_FS_INC . 'xtc_date_long.inc.php');
require_once(DIR_FS_INC . 'xtc_get_customers_statuses.inc.php');
require_once(DIR_FS_INC . 'xtc_try_upload.inc.php');

// include needed classes
require_once(DIR_WS_CLASSES . 'upload.php');

/**
 * BaseAction
 */
class BaseAction
{
    use Hydrator {
        hydrate as private hydrateOptions;
    }

    /**
     * @var mixed[]
     */
    protected $options = [
        "status" => null,
        "parent" => null,
        "from" => null,
        "to" => null,
        "with" => null,
        "page" => 1,
        "limit" => 50,
    ];

    /**
     * @var bool
     */
    protected $throw_exception = true;

    /**
     * @var string[]
     */
    protected $accepted_image_extensions = ["jpg","jpeg","jpe","gif","png","tiff","tif","bmp","svg"];
    protected $accepted_image_mime_types = ["image/jpeg","image/gif","image/png","image/bmp","image/svg","image/svg+xml"];

    protected $accepted_file_extensions = ["txt","csv","tsv"];
    protected $accepted_file_mime_types = ["text/plain","text/csv","text/comma-separated-values","text/tab-separated-values"];

    protected $accepted_extfile_extensions = ["xls","xla","hlp","chm","ppt","ppz","pps","pot","doc","dot","pdf","rtf"];
    protected $accepted_extfile_mime_types = ["application/msexcel","application/mshelp","application/mspowerpoint","application/msword","application/pdf","application/rtf"];

    protected $accepted_audio_extensions = ["au","snd","mp2","rpm","stream","wav"];
    protected $accepted_audio_mime_types = ["audio/basic","audio/x-mpeg","audio/x-pn-realaudio-plugin","audio/x-qt-stream","audio/x-wav"];

    protected $accepted_movie_extensions = ["mpeg","mpg","mpe","qt","mov","avi","movie"];
    protected $accepted_movie_mime_types = ["video/mpeg","video/quicktime","video/x-msvideo","video/x-sgi-movie"];

    protected $accepted_compressed_extensions = ["tar","zip","rar","7z","cab"];
    protected $accepted_compressed_mime_types = ["application/x-tar","application/zip","application/x-rar-compressed","application/x-7z-compressed","application/vnd.ms-cab-compressed"];

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * The constructor.
     *
     * @param LoggerHandler $LoggerHandler The logger factory
     */
    public function __construct(
        LoggerHandler $LoggerHandler
    ) {
        $this->logger = $LoggerHandler->createLogger();
    }

    /**
     * encoding given array or string.
     *
     * @param mixed[] $string
     *
     * @return mixed
     */
    protected function encode_request($string)
    {
        if (is_array($string)) {
            foreach ($string as $key => $value) {
                $string[$key] = $this->encode_request($value);
            }
        } else {
            if (!is_bool($string) && xtc_not_null($string)) {
                $string = decode_htmlentities($string);
                $cur_encoding = mb_detect_encoding($string);
                if ($cur_encoding == "UTF-8" && mb_check_encoding($string, "UTF-8")) {
                    return $string;
                } else {
                    return mb_convert_encoding($string, "UTF-8", $_SESSION['language_charset']);
                }
            }
        }

        return $string;
    }

    /**
     * error handling
     *
     * @param string $message
     * @param int $code
     *
     * @return mixed
     */
    protected function errormessage($message, $code = 404)
    {
        return [
            'errormessage' => [
                'error' => [
                    'message' => $message,
                ],
            ],
            'code' => (int)$code,
        ];
    }

    /**
     * Hydrate options from given array and clamp the pagination options.
     *
     * @param mixed[] $data
     *
     * @return void
     */
    protected function hydrate(array $data = []): void
    {
        $this->hydrateOptions($data);

        $limit = filter_var(
            $this->options['limit'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 50]]
        );
        $page = filter_var(
            $this->options['page'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $this->options['limit'] = $limit !== false ? $limit : 50;
        $this->options['page'] = $page !== false ? $page : 1;
    }

    /**
     * get default table data
     *
     * @param string $table
     *
     * @return array
     */
    protected function getDefaultTableValues($table): array
    {
        $default_array = [];
        $default_query = xtc_db_query("SHOW COLUMNS FROM `" . $table . "`");
        while ($default = xtc_db_fetch_array($default_query)) {
            $value = '';
            if ($default['Default'] != '') {
                $value = $default['Default'];
            } elseif (strtolower($default['Null']) == 'yes') {
                $value = 'null';
            } elseif (
                strtolower($default['Null']) == 'no'
                      && (
                          strpos(strtolower($default['Type']), 'int') !== false
                          || strpos(strtolower($default['Type']), 'decimal') !== false
                      )
            ) {
                $value = 0;
            }
            $default_array[$default['Field']] = $value;
        }

        return $default_array;
    }

    /**
     * get default table data
     *
     * @param string $table
     *
     * @return array
     */
    protected function getDefaultTableInfo($table): array
    {
        $default_array = [];
        $default_query = xtc_db_query("SHOW COLUMNS FROM `" . $table . "`");
        while ($default = xtc_db_fetch_array($default_query)) {
            $default_array[$default['Field']] = [
                'type' => ((strpos($default['Type'], '(') !== false) ? substr($default['Type'], 0, strpos($default['Type'], '(')) : $default['Type']),
                'length' => (int)preg_replace('/[^\d]/', '', $default['Type']),
                'null' => strtolower($default['Null']),
            ];
        }

        return $default_array;
    }

    /**
     * get default table data
     *
     * @param string $table
     * @param array $data
     *
     * @throws Exception
     *
     * @return void
     */
    protected function checkTableData($table, array $data): void
    {
        $error = [];
        $default_array = $this->getDefaultTableInfo($table);
        foreach ($default_array as $key => $info) {
            if (
                strpos($info['type'], 'int') !== false
                && is_numeric($data[$key]) === false
                && $info['null'] == 'no'
            ) {
                $error[$key][] = sprintf('Not expected format: %s', $info['type']);
            } elseif (
                strpos($info['type'], 'int') === false
                      && $info['length'] > 0
                      && $data[$key] != ''
                      && strlen($data[$key]) > $info['length']
            ) {
                $error[$key][] = sprintf('Value length greater then allowed: %s', $info['length']);
            }
        }

        if (count($error) > 0) {
            throw new Exception(json_encode($error));
        }
    }

    /**
     * Validate and queue a database write without executing it.
     *
     * @param mixed[] $operations Prepared database writes
     * @param string $table Database table
     * @param mixed[] $data Table data
     * @param string $action Insert or update action
     * @param string $where Update condition
     *
     * @return void
     */
    protected function prepareTableOperation(
        array &$operations,
        string $table,
        array $data,
        string $action,
        string $where = ''
    ): void {
        $this->checkTableData($table, $data);
        $operations[] = [
            'table' => $table,
            'data' => $data,
            'action' => $action,
            'where' => $where,
        ];
    }

    /**
     * Execute previously validated database writes.
     *
     * @param mixed[] $operations Prepared database writes
     *
     * @return void
     */
    protected function executeTableOperations(array $operations): void
    {
        foreach ($operations as $operation) {
            xtc_db_perform(
                $operation['table'],
                $operation['data'],
                $operation['action'],
                $operation['where']
            );
        }
    }

    /**
     * Check whether a request contains changes for a language.
     *
     * Missing and empty language objects must not create or update rows.
     *
     * @param string $languageCode Language code
     *
     * @return bool Whether non-empty language data was provided
     */
    protected function hasLanguageOptions(string $languageCode): bool
    {
        return isset($this->options[$languageCode])
            && is_array($this->options[$languageCode])
            && $this->options[$languageCode] !== [];
    }

    /**
     * Check whether a request contains changes for an installed language.
     *
     * @return bool Whether non-empty data for an installed language was provided
     */
    protected function hasInstalledLanguageOptions(): bool
    {
        $languagesQuery = xtc_db_query("SELECT code
                                             FROM " . TABLE_LANGUAGES);
        while ($language = xtc_db_fetch_array($languagesQuery)) {
            if ($this->hasLanguageOptions($language['code'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate that a create request contains data for an installed language.
     *
     * @return mixed[]|null Validation error or null
     */
    protected function validateMultilanguageCreate(): ?array
    {
        if (!$this->hasInstalledLanguageOptions()) {
            return $this->errormessage(
                'At least one non-empty installed language object is required',
                400
            );
        }

        return null;
    }

    /**
     * get language data
     *
     * @param string $text
     *
     * @return array
     */
    protected function parse_multi_language_value($text): array
    {
        $lang_array = [];
        $text_array = explode("||", $text);
        foreach ($text_array as $val) {
            $val_array = explode("::", $val);
            if (count($val_array) == 2) {
                $lang_array[strtolower($val_array[0])] = $val_array[1];
            }
        }

        return $lang_array;
    }
}

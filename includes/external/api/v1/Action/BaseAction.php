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

use api\v1\Utility\FileUpload;
use api\v1\Utility\LoggerHandler;
use Psr\Log\LoggerInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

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
    /**
     * Columns holding the name of a file or directory the shop includes, reads or
     * deletes, with the subdirectory the shop itself puts in front of the name.
     */
    private const FILE_COLUMNS = [
        'categories_image' => '',
        'categories_image_list' => '',
        'categories_image_mobile' => '',
        'categories_template' => '',
        'class' => '',
        'content_file' => '',
        'customers_status_image' => '',
        'directory' => '',
        'image_name' => '',
        'language' => '',
        'listing_template' => '',
        'manufacturers_image' => 'manufacturers/',
        'options_template' => '',
        'orders_products_filename' => '',
        'payment_class' => '',
        'payment_method' => '',
        'product_template' => '',
        'products_attributes_filename' => '',
        'products_image' => '',
        'shipping_class' => '',
        'shipping_status_image' => '',
        'values_image' => 'tags/',
    ];

    /**
     * Columns the shop puts into a query or a file path, with the only values it
     * expects there.
     */
    private const VALUE_PATTERNS = [
        'image' => '#^(?!(?:.*/)?\.\.(?:/|$))[^"<>\#?\\\\\x00-\x1F\x7F]+$#D',
        'products_sorting' => '/^(?:[a-z0-9_]+\.)?[a-z0-9_]+$/iD',
        'products_sorting2' => '/^(?:ASC|DESC)$/iD',
    ];

    /**
     * Columns that hold HTML. All others are plain text, which the shop partly
     * prints without encoding it.
     */
    private const HTML_COLUMNS = [
        'categories_description',
        'categories_short_description',
        'content_text',
        'coupon_description',
        'file_comment',
        'manufacturers_add_description',
        'manufacturers_description',
        'manufacturers_short_description',
        'options_description',
        'products_description',
        'products_order_description',
        'products_short_description',
        'values_description',
    ];

    /**
     * Matches everything a browser takes for markup, except simple text
     * formatting, the span of the shop for prices and labels, and an email
     * address in angle brackets.
     */
    private const MARKUP_PATTERN = '#<(?!/?(?:br|b|strong|i|em|u|small|sub|sup)\s*/?>'
        . '|/?span>|span(?:\s+(?:class|style)="[\w\s:;.,\#%-]*")+\s*>'
        . '|[^\s<>@/="\'`]+@[^\s<>@/="\'`]+>)[a-z/!?]#i';

    /**
     * An attribute as the HTML standard reads it: name, then the value in one of
     * the three notations. A missing closing quote takes everything that follows.
     */
    private const ATTRIBUTE_PATTERN = '([^\t\n\f\r />][^\t\n\f\r />=]*+)'
        . '(?:[\t\n\f\r ]*+=[\t\n\f\r ]*+(?|"([^"]*+)(?:"|\z)|\'([^\']*+)(?:\'|\z)|([^\t\n\f\r >"\'][^\t\n\f\r >]*+))?+)?+';

    /**
     * Attributes that hold a single URL. In others, such as the values of an
     * animation, a URL may also follow after other text.
     */
    private const URL_ATTRIBUTE = '/^(?:action|background|cite|formaction|href|longdesc|poster|src|xlink:href)$/i';

    /**
     * Code of the database warning that a table without transactions kept its rows.
     */
    private const WARNING_NOT_ROLLED_BACK = 1196;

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
    private $allowedParts = [];

    /**
     * @var bool
     */
    private $inTransaction = false;

    /**
     * Files created within writeTogether().
     *
     * @var string[]
     */
    private $newFiles = [];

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
     * Set the parts of the "with" option the calling account may read.
     *
     * @param string[] $parts The part names
     *
     * @return void
     */
    public function allowWith(array $parts): void
    {
        $this->allowedParts = $parts;
    }

    /**
     * Whether a part was requested by the "with" option and may be read.
     *
     * @param string $part The part name
     *
     * @return bool
     */
    protected function includes(string $part): bool
    {
        return is_string($this->options['with'])
            && in_array($part, explode(',', $this->options['with']), true)
            && in_array($part, $this->allowedParts, true);
    }

    /**
     * Take over the submitted values for the columns of a table row.
     *
     * @param mixed[] $row The current or default column values
     * @param mixed[] $input The submitted values; other keys are ignored
     *
     * @throws InvalidArgumentException When a value is not allowed
     *
     * @return mixed[] The updated row
     */
    protected function applyInput(array $row, array $input): array
    {
        foreach ($row as $column => $value) {
            if (!isset($input[$column])) {
                continue;
            }
            if (!is_scalar($input[$column])) {
                throw new InvalidArgumentException(sprintf('%s: single value expected', $column));
            }

            // Clients send back what they have read, which is the decoded value.
            // Storing that would turn encoded characters into markup.
            if (in_array((string)$input[$column], [(string)$value, (string)$this->encode_request($value)], true)) {
                continue;
            }
            $this->checkInputValue((string)$column, (string)$input[$column]);
            $row[$column] = $input[$column];
        }

        return $row;
    }

    /**
     * Check a row that a create request will add after its main row.
     *
     * Otherwise a value that is not allowed would leave an incomplete entry.
     *
     * @param string $table Database table, also the name of the submitted part
     *
     * @throws InvalidArgumentException When a value is not allowed
     *
     * @return void
     */
    protected function checkNewRow(string $table): void
    {
        $this->checkTableData($table, $this->applyInput($this->getDefaultTableValues($table), $this->submittedPart($table)));
    }

    /**
     * Check the texts that a request will write after the main row.
     *
     * Covers the same languages as the write, so texts for a language that is
     * not installed are ignored here as well.
     *
     * @param string $table Database table, also the name of the submitted part
     * @param string $where Condition for the stored rows, empty for a new entry
     * @param mixed[]|null $part The texts by language, if they are not in a part of their own
     *
     * @throws InvalidArgumentException When a value is not allowed
     *
     * @return void
     */
    protected function checkLanguageRows(string $table, string $where = '', ?array $part = null): void
    {
        $texts = array_filter($part ?? $this->submittedPart($table), 'is_array');
        if ($texts === []) {
            return;
        }

        $rows = [];
        if ($where !== '') {
            $rows_query = xtc_db_query("SELECT *
                                            FROM " . $table . "
                                           WHERE " . $where);
            while ($row = xtc_db_fetch_array($rows_query)) {
                $rows[(int)($row['language_id'] ?? $row['languages_id'])] = $row;
            }
        }

        $languages_query = xtc_db_query("SELECT languages_id,
                                                code
                                           FROM " . TABLE_LANGUAGES);
        while ($languages = xtc_db_fetch_array($languages_query)) {
            if (!empty($texts[$languages['code']])) {
                $row = $rows[(int)$languages['languages_id']] ?? $this->getDefaultTableValues($table);
                $this->checkTableData($table, $this->applyInput($row, $texts[$languages['code']]));
            }
        }
    }

    /**
     * The submitted values for a table that is written after the main row.
     *
     * @param string $table Database table, also the name of the submitted part
     *
     * @throws InvalidArgumentException When the part is not an object
     *
     * @return mixed[] The values
     */
    private function submittedPart(string $table): array
    {
        $part = $this->options[$table] ?? [];
        if (!is_array($part)) {
            throw new InvalidArgumentException(sprintf('%s: object expected', $table));
        }

        return $part;
    }

    /**
     * Reject values that would act as a path or as active markup in the shop.
     *
     * @param string $column The column name
     * @param string $value The submitted value
     *
     * @throws InvalidArgumentException When the value is not allowed
     *
     * @return void
     */
    private function checkInputValue(string $column, string $value): void
    {
        if (isset(self::FILE_COLUMNS[$column])) {
            $prefix = self::FILE_COLUMNS[$column];
            $name = $prefix !== '' && strpos($value, $prefix) === 0 ? substr($value, strlen($prefix)) : $value;
            if ($value !== '' && !$this->isFileName($name)) {
                throw new InvalidArgumentException(sprintf('%s: name without path expected', $column));
            }
        }

        if (isset(self::VALUE_PATTERNS[$column]) && $value !== '' && preg_match(self::VALUE_PATTERNS[$column], $value) !== 1) {
            throw new InvalidArgumentException(sprintf('%s: value is not allowed', $column));
        }

        if (in_array($column, self::HTML_COLUMNS, true)) {
            if ($this->hasActiveContent($value)) {
                throw new InvalidArgumentException(sprintf('%s: scripts are not allowed', $column));
            }
        } elseif (preg_match(self::MARKUP_PATTERN, $value) === 1) {
            throw new InvalidArgumentException(sprintf('%s: HTML is not allowed', $column));
        }

        // The shop prints these into links and scripts without encoding them.
        if (preg_match('/_(url|link)$|^parcel_id$/', $column) === 1) {
            if (preg_match('/["\'<>\\\\\x00-\x1F]/', $value . $this->decodeReferences($value)) === 1) {
                throw new InvalidArgumentException(sprintf('%s: character is not allowed', $column));
            }
            if (preg_match('/^(javascript|data|vbscript):/i', $this->flattenUrls($value)) === 1) {
                throw new InvalidArgumentException(sprintf('%s: URL scheme is not allowed', $column));
            }
        }
    }

    /**
     * Whether an HTML text contains anything that runs as a script.
     *
     * @param string $html The HTML text
     *
     * @return bool
     */
    private function hasActiveContent(string $html): bool
    {
        // The setting by which a shop allows scripts in its texts.
        if (defined('ADMIN_ALLOW_SCRIPT_CONTENT') && in_array(ADMIN_ALLOW_SCRIPT_CONTENT, [true, 'true', 1, '1'], true)) {
            return false;
        }
        if (preg_match('/<(?:script|object|embed|applet|base)(?![a-z0-9-])/i', $html) === 1) {
            return true;
        }

        // Most texts are done here, whatever part of them a browser takes for a tag.
        if (
            preg_match('/[\s"\'\/](?:on[a-z]{3,}|srcdoc)\s*=/i', $html) !== 1
            && preg_match('/["\'=;](?:javascript:|vbscript:|data:text\/html)/i', $this->flattenUrls($html)) !== 1
        ) {
            return false;
        }

        // The rest may only be text such as "online = 3", so look at the attributes.
        $tag = '~<[a-z][^\t\n\f\r />]*+((?:[\t\n\f\r /]++|' . self::ATTRIBUTE_PATTERN . ')*+)~i';
        if (preg_match_all($tag, $html, $tags) === false) {
            return true;
        }
        foreach ($tags[1] as $attributes) {
            // After a comment or a style sheet this could be the start of the real tag.
            if (preg_match('/<[a-z]/i', $attributes) === 1 || $this->hasActiveAttribute($attributes)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether one of the attributes of a tag runs as a script.
     *
     * @param string $attributes The part of the tag after its name
     *
     * @return bool
     */
    private function hasActiveAttribute(string $attributes): bool
    {
        if (preg_match_all('~' . self::ATTRIBUTE_PATTERN . '~', $attributes, $matches, PREG_SET_ORDER) === false) {
            return true;
        }
        foreach ($matches as $match) {
            if (preg_match('/^(?:on[a-z]{3,}|srcdoc)$/i', $match[1]) === 1) {
                return true;
            }
            $start = preg_match(self::URL_ATTRIBUTE, $match[1]) === 1 ? '^' : '(?:^|["\'=;])';
            if (
                preg_match('/^(?:alt|title)$/i', $match[1]) !== 1
                && preg_match('/' . $start . '(?:javascript:|vbscript:|data:text\/html)/i', $this->flattenUrls($match[2] ?? '')) === 1
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve what browsers ignore or decode within the scheme of a URL.
     *
     * @param string $value The value
     *
     * @return string The value without character references, blanks and control characters
     */
    private function flattenUrls(string $value): string
    {
        return (string)preg_replace('/[\x00-\x20]+/', '', $this->decodeReferences($value));
    }

    /**
     * Decode character references the way browsers do.
     *
     * PHP leaves out numeric ones without a semicolon and those for control characters.
     *
     * @param string $value The value
     *
     * @return string The decoded value
     */
    private function decodeReferences(string $value): string
    {
        $decoded = preg_replace_callback('/&#(?:x([0-9a-f]+)|([0-9]+));?/i', static function (array $match): string {
            $code = $match[1] !== '' ? hexdec($match[1]) : (int)$match[2];

            return is_int($code) ? (string)mb_chr($code, 'UTF-8') : '';
        }, $value);

        return html_entity_decode($decoded ?? $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Whether a value is a plain file name, neither a path nor a hidden file.
     *
     * @param string $name The value
     *
     * @return bool
     */
    private function isFileName(string $name): bool
    {
        return $name !== '' && $name[0] !== '.' && strpbrk($name, "/\\\0") === false;
    }

    /**
     * Delete a file whose name is stored in the database.
     *
     * The name is checked again, as the row may be older than the check on input.
     *
     * @param string $directory The directory the file has to be in
     * @param string $name The stored file name
     *
     * @return void
     */
    protected function deleteFile(string $directory, string $name): void
    {
        $directory = realpath($directory);
        if ($directory === false || !$this->isFileName($name)) {
            return;
        }

        // Not resolved, as the target of a symbolic link may belong to another entry.
        $file = $directory . '/' . $name;
        if (is_file($file)) {
            unlink($file);
        }
    }

    /**
     * Store the given options and clamp the pagination options.
     *
     * @param mixed[] $data
     *
     * @return void
     */
    protected function hydrate(array $data = []): void
    {
        $this->options = array_replace($this->options, $data);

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
     * @throws InvalidArgumentException When a value does not fit into its column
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
            throw new InvalidArgumentException((string)json_encode($error));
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
     * @throws RuntimeException When a write failed
     *
     * @return void
     */
    protected function executeTableOperations(array $operations): void
    {
        $this->writeTogether(function () use ($operations): void {
            foreach ($operations as $operation) {
                $this->writeRow(
                    $operation['table'],
                    $operation['data'],
                    $operation['action'],
                    $operation['where']
                );
            }
        });
    }

    /**
     * Write a table row.
     *
     * @param string $table Database table
     * @param mixed[] $data Table data
     * @param string $action Insert or update action
     * @param string $where Update condition
     *
     * @throws RuntimeException When the write failed
     *
     * @return void
     */
    protected function writeRow(string $table, array $data, string $action, string $where = ''): void
    {
        if (xtc_db_perform($table, $data, $action, $where) === false) {
            throw new RuntimeException(sprintf('%s: data could not be saved', $table));
        }
    }

    /**
     * Run several database writes as one: if one fails, none is kept.
     *
     * The same applies to the files stored by storeFile() and storeImage().
     * Tables without transactions (MyISAM) keep the writes before the failure.
     *
     * @param callable $write Does the writes, throws an exception on failure
     *
     * @throws Throwable When a write failed
     *
     * @return void
     */
    protected function writeTogether(callable $write): void
    {
        if ($this->inTransaction) {
            $write();

            return;
        }

        $this->inTransaction = true;
        try {
            if (xtc_db_query('START TRANSACTION') === false) {
                throw new RuntimeException('Data could not be saved');
            }
            $write();
            if (xtc_db_query('COMMIT') === false) {
                throw new RuntimeException('Data could not be saved');
            }
        } catch (Throwable $e) {
            try {
                if ($this->rollBack()) {
                    array_map('unlink', array_filter($this->newFiles, 'is_file'));
                }
            } catch (Throwable $ignored) {
                // The first error is the one to report.
            }
            throw $e;
        } finally {
            $this->inTransaction = false;
            $this->newFiles = [];
        }
    }

    /**
     * Roll back the current transaction.
     *
     * @return bool Whether none of its writes is left
     */
    private function rollBack(): bool
    {
        if (xtc_db_query('ROLLBACK') === false) {
            return false;
        }

        $warnings_query = xtc_db_query('SHOW WARNINGS');
        if ($warnings_query === false) {
            return false;
        }

        while ($warning = xtc_db_fetch_array($warnings_query)) {
            if ((int)$warning['Code'] === self::WARNING_NOT_ROLLED_BACK) {
                return false;
            }
        }

        return true;
    }

    /**
     * Store an uploaded file and a copy of it, to be called within writeTogether().
     *
     * @param FileUpload $upload The file
     * @param string $directory The directory with a trailing slash
     * @param string $backupDirectory The directory for a copy, with a trailing slash
     *
     * @throws RuntimeException When the file could not be stored
     *
     * @return string The file name
     */
    protected function storeFile(FileUpload $upload, string $directory, string $backupDirectory): string
    {
        $name = $this->storeNewFile($upload, $directory, [$backupDirectory]);
        if (!copy($directory . $name, $backupDirectory . $name)) {
            throw new RuntimeException('File could not be stored');
        }

        return $name;
    }

    /**
     * Store an uploaded image with its scaled versions, to be called within writeTogether().
     *
     * @param FileUpload $upload The image
     * @param string $directory The directory of the original with a trailing slash
     * @param array<string,array{0: int|string, 1: int|string}> $sizes Width and height for each directory
     *                                                                 of a scaled version
     *
     * @throws RuntimeException When the image could not be stored
     *
     * @return string The file name
     */
    protected function storeImage(FileUpload $upload, string $directory, array $sizes): string
    {
        // The image class of the admin does not load without it.
        if (!defined('_VALID_XTC')) {
            define('_VALID_XTC', true);
        }
        require_once(DIR_FS_CATALOG . DIR_ADMIN . 'includes/classes/' . IMAGE_MANIPULATOR);

        $name = $this->storeNewFile($upload, $directory, array_keys($sizes));
        foreach ($sizes as $target => [$width, $height]) {
            $image = new \image_manipulation($directory . $name, $width, $height, $target . $name, IMAGE_QUALITY, '');
            $image->create();
            if (!is_file($target . $name)) {
                throw new RuntimeException('Image could not be stored');
            }
        }

        return $name;
    }

    /**
     * Store an uploaded file and note it for the case that the data is not saved.
     *
     * @param FileUpload $upload The file
     * @param string $directory The directory with a trailing slash
     * @param string[] $copies The directories that get a file of the same name
     *
     * @throws RuntimeException When the file could not be stored
     *
     * @return string The file name
     */
    private function storeNewFile(FileUpload $upload, string $directory, array $copies): string
    {
        $name = $upload->store($directory, $copies);
        foreach ([$directory, ...$copies] as $path) {
            $this->newFiles[] = $path . $name;
        }

        return $name;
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

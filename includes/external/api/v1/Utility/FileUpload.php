<?php

/**
 * /includes/external/api/v1/Utility/FileUpload.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Utility;

use InvalidArgumentException;
use RuntimeException;
use XMLReader;

/**
 * A file sent with a request.
 *
 * accept() checks the file before anything is written to the database, store()
 * moves it to its directory.
 */
final class FileUpload
{
    /**
     * The shop loads an image completely to scale it, whatever its file size.
     */
    private const MAX_IMAGE_PIXELS = 50000000;

    /**
     * A name can become free in the moment it is checked, so one failure says nothing.
     */
    private const MAX_FAILURES = 5;

    private const SVG_MIME_TYPES = ['image/svg', 'image/svg+xml'];

    /**
     * @var array<string,mixed>
     */
    private $file;

    /**
     * The constructor.
     *
     * @param array<string,mixed> $file The entry of $_FILES
     */
    private function __construct(array $file)
    {
        $this->file = $file;
    }

    /**
     * Check the file of a form field.
     *
     * @param string $field The name of the form field
     * @param string[] $extensions The accepted file extensions
     * @param string[] $mimeTypes The accepted MIME types
     * @param string|null $language The language code for a field sent per language, e.g. de[content_file]
     *
     * @throws InvalidArgumentException When the file is not accepted
     * @throws RuntimeException When the server could not receive the file
     *
     * @return self|null The file, or null when none was sent
     */
    public static function accept(string $field, array $extensions, array $mimeTypes, ?string $language = null): ?self
    {
        $file = self::find($field, $language);
        if ($file === null) {
            return null;
        }

        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new InvalidArgumentException(sprintf('%s: file is larger than the server allows (%s)', $field, ini_get('upload_max_filesize')));
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException(sprintf('%s: file could not be received', $field));
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mimeType = strtolower((string)(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']));
        if (!in_array($extension, $extensions, true) || !in_array($mimeType, $mimeTypes, true)) {
            throw new InvalidArgumentException(sprintf('%s: file type is not allowed', $field));
        }

        if ($extension === 'svg' || in_array($mimeType, self::SVG_MIME_TYPES, true)) {
            if (!class_exists(XMLReader::class)) {
                throw new InvalidArgumentException(sprintf('%s: SVG cannot be checked, the server lacks the PHP extension XMLReader', $field));
            }
            if (!self::isPassiveSvg($file['tmp_name'])) {
                throw new InvalidArgumentException(sprintf('%s: SVG has to be well-formed and without scripts or entities', $field));
            }
        } elseif (strpos($mimeType, 'image/') === 0) {
            $size = @getimagesize($file['tmp_name']);
            if ($size === false) {
                throw new InvalidArgumentException(sprintf('%s: image cannot be read', $field));
            }
            if ($size[0] * $size[1] > self::MAX_IMAGE_PIXELS) {
                throw new InvalidArgumentException(sprintf('%s: image has more than %d megapixels', $field, self::MAX_IMAGE_PIXELS / 1000000));
            }
        }

        return new self($file);
    }

    /**
     * Store the file under a free name.
     *
     * @param string $directory The directory with a trailing slash
     * @param string[] $others Directories for copies, which get an empty file of the same name
     *
     * @throws RuntimeException When the file could not be stored
     *
     * @return string The file name
     */
    public function store(string $directory, array $others = []): string
    {
        include_once DIR_FS_INC . 'seo_url_href_mask.php';

        $name = (string)seo_url_href_mask(pathinfo($this->file['name'], PATHINFO_FILENAME));
        $name = trim((string)preg_replace('/[^a-z0-9_-]+/i', '-', $name), '-');
        $name = $name !== '' ? $name : 'file';
        $extension = '.' . pathinfo($this->file['name'], PATHINFO_EXTENSION);
        $directories = [$directory, ...$others];

        $failed = 0;
        $file = $name . $extension;
        for ($number = 1; !self::reserve($file, $directories); $number++) {
            // A name that is free but cannot be used, e.g. because the disk is full.
            if (!self::exists($file, $directories) && ++$failed === self::MAX_FAILURES) {
                throw new RuntimeException('File could not be stored');
            }
            $file = $name . '-' . $number . $extension;
        }

        if (!move_uploaded_file($this->file['tmp_name'], $directory . $file)) {
            self::release($file, $directories);
            throw new RuntimeException('File could not be stored');
        }
        chmod($directory . $file, 0644);

        return $file;
    }

    /**
     * Reserve a file name in all directories by creating empty files.
     *
     * Of several parallel requests only one can create a file, so the files
     * belong to this request and it may delete them if it fails.
     *
     * @param string $name The file name
     * @param string[] $directories The directories with a trailing slash
     *
     * @return bool Whether the name was free in all directories
     */
    private static function reserve(string $name, array $directories): bool
    {
        $reserved = [];
        foreach ($directories as $directory) {
            $handle = @fopen($directory . $name, 'x');
            if ($handle === false) {
                self::release($name, $reserved);

                return false;
            }
            fclose($handle);
            $reserved[] = $directory;
        }

        return true;
    }

    /**
     * Delete the files created by reserve().
     *
     * @param string $name The file name
     * @param string[] $directories The directories with a trailing slash
     *
     * @return void
     */
    private static function release(string $name, array $directories): void
    {
        foreach ($directories as $directory) {
            unlink($directory . $name);
        }
    }

    /**
     * Whether one of the directories contains a file.
     *
     * @param string $name The file name
     * @param string[] $directories The directories with a trailing slash
     *
     * @return bool
     */
    private static function exists(string $name, array $directories): bool
    {
        foreach ($directories as $directory) {
            if (file_exists($directory . $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find the file of a form field.
     *
     * @param string $field The name of the form field
     * @param string|null $language The language code for a field sent per language
     *
     * @throws InvalidArgumentException When the field holds several files or the request is too large
     *
     * @return array<string,mixed>|null The file, or null when none was sent
     */
    private static function find(string $field, ?string $language): ?array
    {
        $file = [];
        foreach ($_FILES[$language ?? $field] ?? [] as $key => $value) {
            $file[$key] = $language === null ? $value : (is_array($value) ? ($value[$field] ?? null) : null);
        }

        if (!isset($file['error'])) {
            // PHP drops the whole body of a request that exceeds post_max_size.
            $limit = ini_parse_quantity((string)ini_get('post_max_size'));
            if ($limit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
                throw new InvalidArgumentException(sprintf('%s: request is larger than the server allows (%s)', $field, ini_get('post_max_size')));
            }

            return null;
        }
        if (!is_int($file['error'])) {
            throw new InvalidArgumentException(sprintf('%s: single file expected', $field));
        }

        return $file['error'] === UPLOAD_ERR_NO_FILE ? null : $file;
    }

    /**
     * Whether an SVG contains nothing that a browser would run.
     *
     * @param string $path The path of the file
     *
     * @return bool
     */
    private static function isPassiveSvg(string $path): bool
    {
        $content = (string)file_get_contents($path);

        // The search for declarations below needs an encoding that extends ASCII. Entities
        // and default attributes would hide from the parser what the browser adds.
        if (
            strpos($content, "\0") !== false
            || (preg_match('/<\?xml[^>]*\sencoding\s*=\s*["\']([^"\']*)/', $content, $match) === 1
                && preg_match('/^(?:utf-8|us-ascii|iso-8859-\d+|windows-125\d)$/i', $match[1]) !== 1)
            || preg_match('/<!(?:ENTITY|ATTLIST)/i', $content) === 1
        ) {
            return false;
        }

        $useErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $reader = new XMLReader();
        $passive = $reader->XML($content, null, LIBXML_NONET) && self::hasOnlyPassiveNodes($reader);
        foreach (libxml_get_errors() as $error) {
            $passive = $passive && $error->level < LIBXML_ERR_ERROR;
        }

        $reader->close();
        libxml_clear_errors();
        libxml_use_internal_errors($useErrors);

        return $passive;
    }

    /**
     * Whether an XML document is an SVG without scripts.
     *
     * @param XMLReader $reader The reader at the start of the document
     *
     * @return bool
     */
    private static function hasOnlyPassiveNodes(XMLReader $reader): bool
    {
        $root = null;
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::PI && strtolower($reader->name) === 'xml-stylesheet') {
                return false;
            }
            if ($reader->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            $root = $root ?? $reader->localName;
            if (strtolower($reader->localName) === 'script' || $reader->namespaceURI === 'http://www.w3.org/1999/xhtml') {
                return false;
            }
            while ($reader->moveToNextAttribute()) {
                // Browsers ignore blanks and control characters within the scheme.
                $value = (string)preg_replace('/[\x00-\x20]+/', '', $reader->value);
                if (
                    preg_match('/^on[a-z]/i', $reader->localName) === 1
                    || preg_match('/(?:^|;)(?:javascript|vbscript):/i', $value) === 1
                    || preg_match('/^data:(?!image\/(?:png|jpe?g|gif|webp|avif|bmp)[;,])/i', $value) === 1
                ) {
                    return false;
                }
            }
        }

        return $root === 'svg';
    }
}

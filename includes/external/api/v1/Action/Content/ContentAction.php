<?php

/**
 * /includes/external/api/v1/Action/Content/ContentAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Content;

use api\v1\Action\BaseAction;
use api\v1\Utility\FileUpload;
use Exception;

/**
 * Service.
 */
final class ContentAction extends BaseAction
{
    use ContentGetAction;
    use ContentDeleteAction;

    /**
     * Parts of the "with" option and the permission each of them requires.
     */
    public const WITH_PERMISSIONS = [
        'content' => 'ContentGetContentContent',
    ];

    /**
     * Insert an content by the given options.
     *
     * @param mixed[] $options
     *
     * @return array The content data
     */
    public function InsertContent(array $options): array
    {
        $content = $this->InsertUpdateContent(0, $options);

        return $content;
    }

    /**
     * Insert or Update an content by the given content group id.
     *
     * @param int $contentGroupId The content group id
     * @param mixed[] $options
     *
     * @return array The content data
     */
    public function InsertUpdateContent(int $contentGroupId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if ($contentGroupId === 0) {
            $validationError = $this->validateMultilanguageCreate();
            if ($validationError !== null) {
                return $validationError;
            }

            $content_query = xtc_db_query("SELECT MAX(content_group) AS content_group 
                                               FROM " . TABLE_CONTENT_MANAGER);
            $content_data = xtc_db_fetch_row($content_query);
            $contentGroupId = $content_data[0] + 1;
        }

        $operations = [];
        $languages_query = xtc_db_query("SELECT *
                                             FROM " . TABLE_LANGUAGES);
        while ($languages = xtc_db_fetch_array($languages_query)) {
            if (!$this->hasLanguageOptions($languages['code'])) {
                continue;
            }

            $content_query = xtc_db_query("SELECT *
                                                FROM " . TABLE_CONTENT_MANAGER . "
                                               WHERE content_group = '" . (int)$contentGroupId . "'
                                                 AND languages_id = '" . (int)$languages['languages_id'] . "'");
            if (xtc_db_num_rows($content_query) > 0) {
                $content = xtc_db_fetch_array($content_query);

                $content = $this->applyInput($content, $this->options[$languages['code']]);

                $this->prepareTableOperation(
                    $operations,
                    TABLE_CONTENT_MANAGER,
                    $content,
                    'update',
                    "content_group = '" . (int)$contentGroupId . "' AND languages_id = '" . (int)$languages['languages_id'] . "'"
                );
            } elseif (isset($this->options[$languages['code']])) {
                $content = $this->getDefaultTableValues(TABLE_CONTENT_MANAGER);
                $content['content_group'] = (int)$contentGroupId;
                $content['languages_id'] = (int)$languages['languages_id'];

                $content = $this->applyInput($content, $this->options[$languages['code']]);

                $this->prepareTableOperation(
                    $operations,
                    TABLE_CONTENT_MANAGER,
                    $content,
                    'insert'
                );
            }
        }
        $this->executeTableOperations($operations);

        return $this->GetContent($contentGroupId);
    }

    /**
     * Insert or Update a content content by the given content group id.
     *
     * @param int $contentGroupId The content group id
     * @param mixed[] $options
     *
     * @throws Exception
     *
     * @return array The content data
     */
    public function InsertUpdateContentContent(int $contentGroupId, array $options): array
    {
        // Input validation
        if (empty($contentGroupId)) {
            throw new Exception('Content Group ID required');
        }

        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        $products_query = xtc_db_query("SELECT *
                                            FROM " . TABLE_CONTENT_MANAGER . "
                                           WHERE content_group = '" . (int)$contentGroupId . "'");
        if (xtc_db_num_rows($products_query) < 1) {
            return $this->errormessage(sprintf('Content not found: %s', $contentGroupId));
        } else {
            $operations = [];
            $languages_query = xtc_db_query("SELECT *
                                                 FROM " . TABLE_LANGUAGES);
            while ($languages = xtc_db_fetch_array($languages_query)) {
                $upload = FileUpload::accept(
                    'content_file',
                    array_merge(
                        $this->accepted_image_extensions,
                        $this->accepted_file_extensions,
                        $this->accepted_extfile_extensions,
                        $this->accepted_audio_extensions,
                        $this->accepted_movie_extensions,
                        $this->accepted_compressed_extensions
                    ),
                    array_merge(
                        $this->accepted_image_mime_types,
                        $this->accepted_file_mime_types,
                        $this->accepted_extfile_mime_types,
                        $this->accepted_audio_mime_types,
                        $this->accepted_movie_mime_types,
                        $this->accepted_compressed_mime_types
                    ),
                    $languages['code']
                );

                if (!$this->hasLanguageOptions($languages['code'])) {
                    if ($upload !== null) {
                        return $this->errormessage(sprintf('%s: content_file needs another column', $languages['code']), 400);
                    }
                    continue;
                }

                $where = '';
                if (isset($this->options[$languages['code']]['content_id'])) {
                    $contentId = (int)$this->options[$languages['code']]['content_id'];
                    $where = "AND content_id = '" . (int)$contentId . "'";
                    $content_query = xtc_db_query("SELECT *
                                                       FROM " . TABLE_CONTENT_MANAGER_CONTENT . "
                                                      WHERE content_manager_id = '" . (int)$contentGroupId . "'
                                                            " . $where);
                    if (xtc_db_num_rows($content_query) < 1) {
                        return $this->errormessage(sprintf('Content ID invalid'), 400);
                    } else {
                        $action = 'update';
                        $content = xtc_db_fetch_array($content_query);
                    }
                } else {
                    $action = 'insert';
                    $content = $this->getDefaultTableValues(TABLE_CONTENT_MANAGER_CONTENT);
                    $content['content_manager_id'] = (int)$contentGroupId;
                    $content['languages_id'] = (int)$languages['languages_id'];
                }

                $content = $this->applyInput($content, $this->options[$languages['code']]);

                $this->prepareTableOperation(
                    $operations,
                    TABLE_CONTENT_MANAGER_CONTENT,
                    $content,
                    $action,
                    "content_manager_id = '" . (int)$contentGroupId . "' " . $where
                );
                $operations[array_key_last($operations)]['upload'] = $upload;
            }

            $this->writeTogether(function () use ($operations): void {
                foreach ($operations as $index => $operation) {
                    if ($operation['upload'] !== null) {
                        $operations[$index]['data']['content_file'] = $this->storeFile(
                            $operation['upload'],
                            DIR_FS_CATALOG . 'media/content/',
                            DIR_FS_CATALOG . 'media/content/backup/'
                        );
                    }
                }
                $this->executeTableOperations($operations);
            });
        }

        return $this->GetContentContent($contentGroupId);
    }
}

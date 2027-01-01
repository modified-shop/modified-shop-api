<?php

/**
 * /includes/external/api/v1/Action/Language/LanguageAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Language;

use api\v1\Action\BaseAction;

/**
 * Service.
 */
final class LanguageAction extends BaseAction
{
    use LanguageGetAction;
    use LanguageDeleteAction;

    /**
     * Insert an language by the given options.
     *
     * @param mixed[] $options
     *
     * @return array The language data
     */
    public function InsertLanguage(array $options): array
    {
        $language = $this->InsertUpdateLanguage(0, $options);

        return $language;
    }

    /**
     * Insert or Update an language by the given language id.
     *
     * @param int $languageId The language id
     * @param mixed[] $options
     *
     * @return array The language data
     */
    public function InsertUpdateLanguage(int $languageId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if ($languageId > 0) {
            $action = 'update';
            $language_query = xtc_db_query("SELECT *
                                                FROM " . TABLE_LANGUAGES . "
                                               WHERE languages_id = '" . (int)$languageId . "'");
            if (xtc_db_num_rows($language_query) < 1) {
                return $this->errormessage(sprintf('Language not found: %s', $languageId));
            } else {
                $language = xtc_db_fetch_array($language_query);
            }
        } else {
            $action = 'insert';
            $language = $this->getDefaultTableValues(TABLE_LANGUAGES);
        }

        $storedCode = $action == 'update' ? (string)$language['code'] : null;
        $language = $this->applyInput($language, $options);

        // The shop builds file names from the code, so its admin accepts nothing else.
        if ((string)$language['code'] !== $storedCode && preg_match('/^[a-z_-]+$/iD', (string)$language['code']) !== 1) {
            return $this->errormessage('code: only letters, hyphens and underscores are allowed', 400);
        }

        if ($action == 'insert') {
            $check_query = xtc_db_query("SELECT *
                                             FROM " . TABLE_LANGUAGES . "
                                            WHERE code = '" . xtc_db_input($language['code']) . "'");
            if (xtc_db_num_rows($check_query) > 0) {
                return $this->errormessage('Language Code already exists', 400);
            }
        }

        // Input validation
        $this->checkTableData(TABLE_LANGUAGES, $language);
        unset($language['languages_id']);

        $this->writeRow(TABLE_LANGUAGES, $language, $action, "languages_id = '" . (int)$languageId . "'");
        if ($action == 'insert') {
            $languageId = xtc_db_insert_id();
        }

        return $this->GetSingleLanguage($languageId);
    }
}

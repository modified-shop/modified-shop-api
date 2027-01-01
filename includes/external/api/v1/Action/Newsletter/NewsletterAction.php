<?php

/**
 * /includes/external/api/v1/Action/Newsletter/NewsletterAction.php
 *
 * @package   modified-shop
 * @link      https://www.modified-shop.org
 *
 * Copyright (c) modified eCommerce Shopsoftware
 *
 * Released under the GNU General Public License (GPL)
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace api\v1\Action\Newsletter;

use api\v1\Action\BaseAction;

/**
 * Service.
 */
final class NewsletterAction extends BaseAction
{
    use NewsletterGetAction;
    use NewsletterDeleteAction;

    /**
     * Parts of the "with" option and the permission each of them requires.
     */
    public const WITH_PERMISSIONS = [
        'history' => 'NewsletterGetSingleNewsletterRecipientsHistory',
    ];

    /**
     * Insert an newsletter by the given options.
     *
     * @param mixed[] $options
     *
     * @return array The newsletter data
     */
    public function InsertNewsletterRecipients(array $options): array
    {
        $newsletter = $this->InsertUpdateNewsletterRecipients(0, $options);

        return $newsletter;
    }

    /**
     * Insert or Update an newsletter by the given newsletter id.
     *
     * @param int $newsletterId The newsletter id
     * @param mixed[] $options
     *
     * @return array The newsletter data
     */
    public function InsertUpdateNewsletterRecipients(int $newsletterId, array $options): array
    {
        /* Store passed in options overwriting any defaults */
        $this->hydrate($options);

        if ($newsletterId > 0) {
            $action = 'update';
            $newsletter_query = xtc_db_query("SELECT *
                                                  FROM " . TABLE_NEWSLETTER_RECIPIENTS . "
                                                 WHERE mail_id = '" . (int)$newsletterId . "'");
            if (xtc_db_num_rows($newsletter_query) < 1) {
                return $this->errormessage(sprintf('Newsletter not found: %s', $newsletterId));
            } else {
                $newsletter = xtc_db_fetch_array($newsletter_query);
            }
        } else {
            $action = 'insert';
            $newsletter = $this->getDefaultTableValues(TABLE_NEWSLETTER_RECIPIENTS);
            $newsletter['date_added'] = 'now()';
        }

        $newsletter = $this->applyInput($newsletter, $options);

        if ($action == 'insert') {
            $check_query = xtc_db_query("SELECT *
                                             FROM " . TABLE_NEWSLETTER_RECIPIENTS . "
                                            WHERE customers_email_address = '" . xtc_db_input($newsletter['customers_email_address']) . "'");
            if (xtc_db_num_rows($check_query) > 0) {
                return $this->errormessage('Newsletter Email Address already exists', 400);
            }
        }

        // Input validation
        $this->checkTableData(TABLE_NEWSLETTER_RECIPIENTS, $newsletter);
        unset($newsletter['mail_id']);

        $this->writeRow(TABLE_NEWSLETTER_RECIPIENTS, $newsletter, $action, "mail_id = '" . (int)$newsletterId . "'");
        if ($action == 'insert') {
            $newsletterId = xtc_db_insert_id();
        }

        return $this->GetSingleNewsletterRecipients($newsletterId);
    }
}

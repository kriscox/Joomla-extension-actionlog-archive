<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \CoCoCo\Component\Actionlogarchive\Administrator\View\Status\HtmlView $this */
$status = $this->status;
$lastExportAt = $status->last_export_at
    ? htmlspecialchars((string) $status->last_export_at, ENT_QUOTES, 'UTF-8')
    : Text::_('COM_ACTIONLOGARCHIVE_STATUS_NEVER');
?>
<div class="com-actionlogarchive-status">
    <p><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_INTRO'); ?></p>

    <table class="table table-striped">
        <tbody>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_LAST_EXPORT_AT'); ?></th>
                <td><?php echo $lastExportAt; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_LAST_EXPORTED_ID'); ?></th>
                <td><?php echo (int) $status->last_exported_id; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_LAST_EXPORT_COUNT'); ?></th>
                <td><?php echo (int) $status->last_export_count; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_LAST_PURGED_COUNT'); ?></th>
                <td><?php echo (int) $status->last_purged_count; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_PENDING_COUNT'); ?></th>
                <td><?php echo (int) $status->pending_count; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_RETENTION_DAYS'); ?></th>
                <td><?php echo (int) $status->retention_days; ?></td>
            </tr>
            <tr>
                <th scope="row"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_CSV_DELIMITER'); ?></th>
                <td><?php echo htmlspecialchars((string) $status->csv_delimiter, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        </tbody>
    </table>

    <p class="text-muted"><?php echo Text::_('COM_ACTIONLOGARCHIVE_STATUS_API_HINT'); ?></p>
    <code>POST /api/index.php/v1/actionlogarchive/export</code>
</div>

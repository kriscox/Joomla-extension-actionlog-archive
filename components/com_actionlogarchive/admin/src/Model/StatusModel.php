<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

namespace CoCoCo\Component\Actionlogarchive\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseInterface;

/**
 * Admin status model.
 */
class StatusModel extends BaseDatabaseModel
{
    /**
     * Load export/purge state and configuration summary.
     *
     * @return  object
     */
    public function getStatus(): object
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__actionlogarchive_state'))
            ->where($db->quoteName('id') . ' = 1');
        $db->setQuery($query);
        $state = $db->loadObject() ?: (object) [
            'last_exported_id' => 0,
            'last_export_at' => null,
            'last_export_count' => 0,
            'last_purged_count' => 0,
        ];

        $params = ComponentHelper::getParams('com_actionlogarchive');
        $pendingQuery = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__action_logs'))
            ->where($db->quoteName('id') . ' > ' . (int) $state->last_exported_id);
        $db->setQuery($pendingQuery);

        return (object) [
            'last_exported_id' => (int) ($state->last_exported_id ?? 0),
            'last_export_at' => $state->last_export_at ?? null,
            'last_export_count' => (int) ($state->last_export_count ?? 0),
            'last_purged_count' => (int) ($state->last_purged_count ?? 0),
            'pending_count' => (int) $db->loadResult(),
            'retention_days' => (int) $params->get('retention_days', 90),
            'csv_delimiter' => (string) $params->get('csv_delimiter', ';'),
        ];
    }
}

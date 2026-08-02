<?php

/**
 * @package     Joomla.Package
 * @subpackage  Actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Database\DatabaseInterface;

/**
 * Installer script for the Action Log Archive package.
 */
class Pkg_ActionlogarchiveInstallerScript extends InstallerScript
{
    /**
     * Minimum Joomla version.
     *
     * @var string
     */
    protected $minimumJoomla = '4.0';

    /**
     * Minimum PHP version.
     *
     * @var string
     */
    protected $minimumPhp = '8.1.0';

    /**
     * Called after any type of installation/update/discovery.
     *
     * @param   string            $type    Install type (install, update, discover_install).
     * @param   InstallerAdapter  $parent  Caller.
     *
     * @return  boolean
     */
    public function postflight($type, $parent)
    {
        if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        $this->enableWebservicesPlugin();

        return true;
    }

    /**
     * Ensure the webservices plugin is enabled so the export route is registered.
     *
     * Without this, Joomla API returns HTTP 406 for Accept: application/zip
     * when the route is missing (negotiation runs before the 404 is thrown).
     *
     * @return  void
     */
    private function enableWebservicesPlugin(): void
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
        } catch (\Throwable $e) {
            $db = Factory::getDbo();
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('webservices'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('actionlogarchive'));

        $db->setQuery($query)->execute();
    }
}

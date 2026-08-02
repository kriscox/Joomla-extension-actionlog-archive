<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Webservices.actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Router\Route;

/**
 * Web services routing for Action Log Archive.
 */
class PlgWebservicesActionlogarchive extends CMSPlugin
{
    /**
     * Load plugin language automatically.
     *
     * @var boolean
     */
    protected $autoloadLanguage = true;

    /**
     * Register API routes.
     *
     * @param   mixed  $router  API router.
     *
     * @return  void
     */
    public function onBeforeApiRoute(&$router): void
    {
        $defaults = [
            'public' => false,
            'component' => 'com_actionlogarchive',
        ];

        $router->addRoutes([
            new Route(
                ['POST'],
                'v1/actionlogarchive/export',
                'export.run',
                [],
                $defaults
            ),
        ]);
    }
}

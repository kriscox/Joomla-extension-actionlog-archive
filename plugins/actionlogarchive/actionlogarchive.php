<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Webservices.actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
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
     * Second argument is required for Joomla 5 / PHP 8: the legacy listener unpacks
     * both router and application from BeforeApiRouteEvent.
     *
     * @param   mixed  $router  API router.
     * @param   mixed  $app     Application instance (optional on older call styles).
     *
     * @return  void
     */
    public function onBeforeApiRoute(&$router, $app = null): void
    {
        if ($app === null) {
            $app = Factory::getApplication();
        }

        // Allow Accept: application/zip for binary export downloads.
        // Joomla's API negotiator defaults to application/vnd.api+json only.
        if (\is_object($app) && \method_exists($app, 'addFormatMap')) {
            $app->addFormatMap('application/zip', 'raw');
        }

        // Keep default JSON-API negotiation. Clients should send
        // Accept: application/vnd.api+json. The response body is still a ZIP.
        // application/zip is also accepted when addFormatMap() succeeded above.
        $defaults = [
            'public' => false,
            'component' => 'com_actionlogarchive',
        ];

        if (\is_object($app) && \method_exists($app, 'addFormatMap')) {
            $defaults['format'] = [
                'application/vnd.api+json',
                'application/json',
                'application/zip',
            ];
        }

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

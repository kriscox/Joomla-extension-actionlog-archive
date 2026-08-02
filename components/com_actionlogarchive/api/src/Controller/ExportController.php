<?php

/**
 * @package     Joomla.API
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

namespace CoCoCo\Component\Actionlogarchive\Api\Controller;

\defined('_JEXEC') or die;

use CoCoCo\Component\Actionlogarchive\Administrator\Model\ExportModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\ApiController;
use Joomla\CMS\Response\JsonResponse;

/**
 * API controller for incremental action log export.
 */
class ExportController extends ApiController
{
    /**
     * The content type of the item.
     *
     * @var string
     */
    protected $contentType = 'export';

    /**
     * The default view for the display method.
     *
     * @var string
     */
    protected $default_view = 'export';

    /**
     * Export action logs since the last successful export and purge expired rows.
     *
     * @return  void
     */
    public function run(): void
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();

        if (
            $user === null
            || $user->guest
            || (
                !$user->authorise('actionlogarchive.export', 'com_actionlogarchive')
                && !$user->authorise('core.admin', 'com_actionlogarchive')
            )
        ) {
            $this->sendJsonError(403, Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'));
        }

        try {
            /** @var ExportModel|null $model */
            $model = $this->getModel('Export', 'Administrator', ['ignore_request' => true]);

            if (!$model instanceof ExportModel) {
                $model = $app->bootComponent('com_actionlogarchive')
                    ->getMVCFactory()
                    ->createModel('Export', 'Administrator', ['ignore_request' => true]);
            }

            if (!$model instanceof ExportModel) {
                throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_MODEL_CREATE'));
            }

            $result = $model->exportAndPurge();
        } catch (\Throwable $e) {
            $this->sendJsonError(500, $e->getMessage());
        }

        $app->setHeader('Content-Type', 'application/zip', true);
        $app->setHeader(
            'Content-Disposition',
            'attachment; filename="' . $result['filename'] . '"',
            true
        );
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate', true);
        $app->setHeader('X-Export-From-Id', (string) $result['fromId'], true);
        $app->setHeader('X-Export-To-Id', (string) $result['toId'], true);
        $app->setHeader('X-Export-Count', (string) $result['exportCount'], true);
        $app->setHeader('X-Purged-Count', (string) $result['purgedCount'], true);
        $app->setHeader('Content-Length', (string) \strlen($result['zipBinary']), true);
        $app->sendHeaders();

        echo $result['zipBinary'];
        $app->close();
    }

    /**
     * Send a JSON error payload and stop the application.
     *
     * @param   int     $status   HTTP status code.
     * @param   string  $message  Error message.
     *
     * @return  void
     */
    private function sendJsonError(int $status, string $message): void
    {
        $app = Factory::getApplication();
        $app->setHeader('Status', (string) $status, true);
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->sendHeaders();
        echo new JsonResponse(null, $message, true);
        $app->close();
    }
}

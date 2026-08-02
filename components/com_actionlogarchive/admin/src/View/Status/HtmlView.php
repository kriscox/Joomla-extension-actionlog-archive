<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

namespace CoCoCo\Component\Actionlogarchive\Administrator\View\Status;

\defined('_JEXEC') or die;

use CoCoCo\Component\Actionlogarchive\Administrator\Model\StatusModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Status HTML view.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * Status payload.
     *
     * @var object
     */
    protected $status;

    /**
     * Display the view.
     *
     * @param   string|null  $tpl  Template name.
     *
     * @return  void
     */
    public function display($tpl = null): void
    {
        /** @var StatusModel $model */
        $model = $this->getModel();
        $this->status = $model->getStatus();

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Configure the toolbar.
     *
     * @return  void
     */
    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_ACTIONLOGARCHIVE_STATUS_TITLE'), 'lock');
        ToolbarHelper::preferences('com_actionlogarchive');
    }
}

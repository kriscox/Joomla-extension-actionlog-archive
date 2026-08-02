<?php

/**
 * @package     Joomla.Site
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

namespace CoCoCo\Component\Actionlogarchive\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Minimal site display controller (API/admin focused component).
 */
class DisplayController extends BaseController
{
    /**
     * The default view.
     *
     * @var string
     */
    protected $default_view = 'status';
}

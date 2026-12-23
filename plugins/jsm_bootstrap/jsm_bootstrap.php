<?php
/**
 * SportsManagement ein Programm zur Verwaltung für alle Sportarten
 * @version    1.0.05
 * @package    Sportsmanagement
 * @subpackage plugins
 * @file       jsm_bootstrap.php
 * @author     diddipoeler, stony, svdoldie und donclumsy (diddipoeler@gmx.de)
 * @copyright  Copyright: © 2013-2023 Fussball in Europa http://fussballineuropa.de/ All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die();

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Factory;

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

class PlgSystemjsm_bootstrap extends CMSPlugin
{
    private $config;

    public function __construct(object $subject, array $params)
    {
        parent::__construct($subject, $params);

        $this->loadLanguage();
        $this->config = $params;
    }

    private function getAssetPath($relative)
    {
        $path = __DIR__ . '/' . $relative;
        $hash = md5_file($path);

        return JURI::root() . '/plugins/system/jsm_bootstrap/' . $relative . '?' . $hash;
    }

    /**
     * Adds DataTables-related assets (CSS + JS) based on the bootstrap version parameter.
     *
     * @param  string $basePath  CDN base path (e.g. "https://cdn.datatables.net/buttons/1.6.2")
     * @param  string $name      Plugin name used in filenames (e.g. "buttons", "dataTables")
     * @param  string $jsPrefix  JS filename prefix (e.g. "dataTables" for dataTables.buttons.min.js)
     */
    private function addDataTablesAssets($document, $basePath, $name, $jsPrefix)
    {
        $bootstrapVersion = $this->params->def('load_for_which_bootstrap', 0);

        switch ($bootstrapVersion) {
            case 0:
                $document->addStyleSheet($basePath . '/css/' . $name . '.dataTables.min.css');
                $document->addScript($basePath . '/js/' . $jsPrefix . '.' . $name . '.min.js');
                break;
            case 3:
                $document->addScript($basePath . '/js/' . $jsPrefix . '.' . $name . '.min.js');
                $document->addScript($basePath . '/js/' . $name . '.bootstrap.min.js');
                $document->addStyleSheet($basePath . '/css/' . $name . '.bootstrap.min.css');
                break;
            case 4:
                $document->addStyleSheet($basePath . '/css/' . $name . '.bootstrap4.min.css');
                $document->addScript($basePath . '/js/' . $jsPrefix . '.' . $name . '.min.js');
                $document->addScript($basePath . '/js/' . $name . '.bootstrap4.min.js');
                break;
        }
    }

    public function onAfterRoute()
    {
        $document = Factory::getDocument();
        $option = Factory::getApplication()->input->getCmd('option');

        if ($option !== 'com_sportsmanagement') {
            return;
        }

        $dontInclude = array(
            '/media/jui/js/jquery.js',
            '/media/jui/js/jquery.min.js',
            '/media/jui/js/jquery-migrate.js',
            '/media/jui/js/jquery-migrate.min.js',
            '/media/jui/js/bootstrap.js',
            '/media/jui/js/bootstrap.min.js',
            '/media/system/js/core-uncompressed.js',
            '/media/system/js/tabs-state.js',
            '/media/system/js/core.js',
        );

        foreach ($document->_scripts as $key => $script) {
            if (in_array($key, $dontInclude)) {
                unset($document->_scripts[$key]);
            }
        }
    }

    /**
     * jQuery von Joomla statt eines zweiten, alten jQuery, das dessen Plugins (z. B. jchosen) verdrängt.
     * Erst hier möglich: In onAfterRoute hat die Anwendung noch kein Dokument.
     */
    private function addJQuery()
    {
        $document = Factory::getApplication()->getDocument();

        // Viele JSM-Skripte verwenden „$“, das Joomla im noConflict-Modus freigibt: wieder auf jQuery setzen.
        if (method_exists($document, 'getWebAssetManager')) {
            \Joomla\CMS\HTML\HTMLHelper::_('jquery.framework');
            $document->getWebAssetManager()->addInlineScript(
                'window.$ = window.jQuery;',
                ['name' => 'plg_system_jsm_bootstrap.dollar', 'position' => 'after'],
                [],
                ['jquery-noconflict']
            );
        } else {
            \Joomla\CMS\HTML\HTMLHelper::_('jquery.framework', false);
        }
    }

    public function onAfterDispatch()
    {
        $app = Factory::getApplication();

        if ($app->input->getCmd('option') === 'com_sportsmanagement'
            && $app->getDocument()->getType() === 'html') {
            $this->addJQuery();
        }

        if ($app->isClient('administrator')) {
            return;
        }

        $document = Factory::getDocument();
        $load_bootstrap_version = $this->params->def('load_bootstrap_version', '3.3.6');

        if ($this->params->def('load_bootstrap', 1)) {
            $document->addScript(
                'https://maxcdn.bootstrapcdn.com/bootstrap/' .
                $load_bootstrap_version . '/js/bootstrap.min.js'
            );
        }

        if ($this->params->def('load_datatables', 0)) {
            $this->addDataTablesAssets(
                $document,
                'https://cdn.datatables.net/1.10.21',
                'dataTables',
                'jquery'
            );
        }

        if ($this->params->def('load_responsive', 0)) {
            $this->addDataTablesAssets(
                $document,
                'https://cdn.datatables.net/responsive/2.2.5',
                'responsive',
                'dataTables'
            );
        }

        if ($this->params->def('load_fixedcolumns', 0)) {
            $this->addDataTablesAssets(
                $document,
                'https://cdn.datatables.net/fixedcolumns/3.3.1',
                'fixedColumns',
                'dataTables'
            );
        }

        if ($this->params->def('load_fixedheader', 0)) {
            $this->addDataTablesAssets(
                $document,
                'https://cdn.datatables.net/fixedheader/3.1.7',
                'fixedHeader',
                'dataTables'
            );
        }

        if ($this->params->def('load_buttons', 0)) {
            $this->addDataTablesAssets(
                $document,
                'https://cdn.datatables.net/buttons/1.6.2',
                'buttons',
                'dataTables'
            );

            $document->addScript('https://cdn.datatables.net/buttons/1.6.2/js/buttons.colVis.min.js');
            $document->addScript('https://cdn.datatables.net/buttons/1.6.2/js/buttons.flash.min.js');
            $document->addScript('https://cdn.datatables.net/buttons/1.6.2/js/buttons.html5.min.js');
            $document->addScript('https://cdn.datatables.net/buttons/1.6.2/js/buttons.print.min.js');
            $document->addScript('https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js');
            $document->addScript('https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.67/pdfmake.min.js');
            $document->addScript('https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.67/vfs_fonts.js');
        }

        if ($this->params->def('load_bootstrap_carousel', 1)) {
            $document->addScript('https://netdna.bootstrapcdn.com/twitter-bootstrap/2.0.4/js/bootstrap-carousel.js');
        }

        if ($this->params->def('load_bootstrap_modal', 1)) {
            $document->addScript($this->getAssetPath('js/bootstrap-modal.js'));
        }

        if ($this->params->def('load_bootstrap_tab', 1)) {
            $document->addScript($this->getAssetPath('js/bootstrap-tab.js'));
        }

        if ($this->params->def('load_bootstrap_css', 1)) {
            $document->addStyleSheet(
                'https://maxcdn.bootstrapcdn.com/bootstrap/' .
                $load_bootstrap_version . '/css/bootstrap.min.css'
            );
            $document->addStyleSheet(
                'https://maxcdn.bootstrapcdn.com/bootstrap/' .
                $load_bootstrap_version . '/css/bootstrap-theme.min.css'
            );
        }

        if ($this->params->def('load_k2css', 1)) {
            $db = Factory::getDbo();
            $db->setQuery("SELECT enabled FROM #__extensions WHERE name = 'com_k2'");
            $is_enabled = $db->loadResult();

            if ($is_enabled) {
                $css = Uri::base() . 'plugins' . DIRECTORY_SEPARATOR . $this->config['type']
                    . DIRECTORY_SEPARATOR . $this->config['name'] . DIRECTORY_SEPARATOR . 'css/customk2.css';
                $document->addStyleSheet($css);
            }
        }
    }
}

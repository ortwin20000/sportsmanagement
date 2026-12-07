<?php
/**
 *
 * SportsManagement ein Programm zur Verwaltung für Sportarten
 *
 * @version    1.0.05
 * @package    Sportsmanagement
 * @subpackage fields
 * @file       gcalendar.php
 * @author     diddipoeler, stony, svdoldie und donclumsy (diddipoeler@gmx.de)
 * @copyright  Copyright: © 2013-2023 Fussball in Europa http://fussballineuropa.de/ All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;

FormHelper::loadFieldClass('list');

/**
 * FormFieldGCalendar
 *
 * @package
 * @author    Dieter Plöger
 * @copyright 2017
 * @version   $Id$
 * @access    public
 */
class JFormFieldGCalendar extends \JFormFieldList
{
	protected $type = 'GCalendar';

	/**
	 * FormFieldGCalendar::getOptions()
	 *
	 * @return
	 */
	protected function getOptions()
	{
		$options = array();
		$db      = Factory::getDbo();
		$query   = $db->getQuery(true);
		$query->select('id AS value, name AS text');
		$query->from('#__sportsmanagement_gcalendar');
		$query->order('name');
		$db->setQuery($query);
		$options = $db->loadObjectList();

		$options = array_merge(parent::getOptions(), $options);

		return $options;
	}

	protected function getInput()
	{
    // Setup variables for display.
		$options = $this->getOptions();
		$html = array();

		if (version_compare( substr(JVERSION, 0, 3), '5.0', 'ge'))
		{
			$html[] = HTMLHelper::_('formbehavior.chosen', '.'.$this->fieldname);
		}
		else
		{
			$html[] = HTMLHelper::_('formbehavior2.select2', '.'.$this->fieldname);
		}

	    $html[] = HTMLHelper::_(
			'select.genericlist', $options, $this->name,
			'style="width:225px;" class="'.$this->fieldname.' form-select " size="1"', 'value', 'text', $this->value
		);



    return implode("\n", $html);






    }
}

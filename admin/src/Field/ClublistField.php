<?php
/**
 * Joomla 5/6 club list form field.
 *
 * @version    5.6.0
 * @author     diddipoeler
 * @copyright  Copyright (C) diddipoeler
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Diddipoeler\Component\SportsManagement\Administrator\Field;

\defined('_JEXEC') or die;

use Diddipoeler\Component\SportsManagement\Administrator\Helper\FaustballHelper;
use Diddipoeler\Component\SportsManagement\Administrator\Service\SportsManagementAdministratorApplicationResolver;
use Joomla\Database\ParameterType;

final class ClublistField extends SportsManagementListField
{
    protected $type = 'clublist';

    /** Native Joomla searchable list layout; retains the original option values. */
    protected $layout = 'joomla.form.field.list-fancy-select';

    /**
     * Query selectable clubs with the optional sport filter from the form XML.
     *
     * NÖ Faustballverband: Beim Faustball werden immer alle Vereine angeboten. Der
     * gemerkte Verein (club_id) wird auch beim Speichern anderer Datensätze gesetzt
     * und darf die Auswahl deshalb nicht einschränken. Invalid nested or control-character
     * values fail closed.
     *
     * @return array<int,object> Filtered club choices and inherited options.
     */
    protected function getOptions(): array
    {
        $rawSport = $this->element['target'] ?? '';
        $sportType = is_string($rawSport) || $rawSport instanceof \Stringable
            ? (string) $rawSport : '';

        if (strlen($sportType) > 100
            || preg_match('/[\x00-\x1F\x7F]/', $sportType) === 1
            || ($sportType === '' && $rawSport !== '')) {
            return parent::getOptions();
        }

        $sportType = trim($sportType);
        $db = $this->getSportsManagementDatabase();
        $clubId = FaustballHelper::isInstalled($db) ? 0 : $this->selectedClubId();
        $query = $db->createQuery()
            ->select([
                $db->quoteName('c.id', 'value'),
                $db->quoteName('c.name', 'text'),
            ])
            ->from($db->quoteName('#__sportsmanagement_club', 'c'))
            ->join(
                'LEFT',
                $db->quoteName('#__sportsmanagement_team', 't')
                . ' ON ' . $db->quoteName('t.club_id') . ' = ' . $db->quoteName('c.id')
            );

        if ($clubId > 0) {
            $query->where($db->quoteName('c.id') . ' = :clubId')
                ->bind(':clubId', $clubId, ParameterType::INTEGER);
        }

        if ($sportType !== '') {
            $query->join(
                'INNER',
                $db->quoteName('#__sportsmanagement_sports_type', 'st')
                . ' ON ' . $db->quoteName('st.id') . ' = ' . $db->quoteName('t.sports_type_id')
            );
            $query->where($db->quoteName('st.name') . ' = :sportType')
                ->bind(':sportType', $sportType, ParameterType::STRING);
        }

        $query->group([
            $db->quoteName('c.id'),
            $db->quoteName('c.name'),
        ])->order($db->quoteName('c.name'));
        $db->setQuery($query);

        $options = [];

        $rows = $db->loadObjectList();
        foreach (is_array($rows) ? $rows : [] as $item) {
            if (!is_object($item)
                || (!is_int($item->value ?? null) && !is_string($item->value ?? null))
                || !is_string($item->text ?? null)) {
                continue;
            }

            $options[] = (object) [
                'value' => (string) $item->value,
                'text' => (string) $item->text,
            ];
        }

        return array_merge(parent::getOptions(), $options);
    }

    /** Verein aus dem Request oder dem gemerkten Zustand, sonst 0. */
    private function selectedClubId(): int
    {
        $app = SportsManagementAdministratorApplicationResolver::resolve();
        $clubId = $app->getInput()->getInt('club_id', 0);

        if ($clubId <= 0) {
            $clubId = (int) filter_var(
                $app->getUserState('com_sportsmanagement.club_id', 0),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
        }

        return max(0, $clubId);
    }
}

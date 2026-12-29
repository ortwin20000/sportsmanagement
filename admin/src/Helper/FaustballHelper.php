<?php
/**
 * Erkennung der Sportart Faustball (NÖ Faustballverband).
 *
 * Alle Faustball-Anpassungen der Komponente fragen hier nach. Andere Sportarten
 * verhalten sich wie im Original.
 *
 * @version    5.6.0
 * @author     SportsManagement contributors
 * @copyright  Copyright (C) 2026 SportsManagement contributors
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Diddipoeler\Component\SportsManagement\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** Sportart eines Projekts und der Installation. */
final class FaustballHelper
{
    public const SPORT = 'COM_SPORTSMANAGEMENT_ST_FAUSTBALL';

    /** Ist der Name einer Sportart (#__sportsmanagement_sports_type.name) Faustball? */
    public static function isSportsType(mixed $name): bool
    {
        return $name === self::SPORT;
    }

    /**
     * Gehört das Projekt zur Sportart Faustball?
     *
     * @param   int                     $projectId  Projekt-ID.
     * @param   DatabaseInterface|null  $database   Sportdatenbank, sonst die gewählte.
     */
    public static function isProject(int $projectId, ?DatabaseInterface $database = null): bool
    {
        if ($projectId <= 0) {
            return false;
        }

        $database ??= LegacyModelDatabaseHelper::resolve();
        $sport = self::SPORT;
        $query = $database->createQuery()
            ->select('COUNT(*)')
            ->from($database->quoteName('#__sportsmanagement_project', 'p'))
            ->join(
                'INNER',
                $database->quoteName('#__sportsmanagement_sports_type', 'st')
                . ' ON ' . $database->quoteName('st.id') . ' = ' . $database->quoteName('p.sports_type_id')
            )
            ->where($database->quoteName('p.id') . ' = :faustballProjectId')
            ->where($database->quoteName('st.name') . ' = :faustballSport')
            ->bind(':faustballProjectId', $projectId, ParameterType::INTEGER)
            ->bind(':faustballSport', $sport, ParameterType::STRING);

        return (int) $database->setQuery($query)->loadResult() > 0;
    }

    /**
     * IDs der Sportart Faustball, für Personen mit eigener Sportart.
     *
     * @param   DatabaseInterface|null  $database  Sportdatenbank, sonst die gewählte.
     *
     * @return  int[]
     */
    public static function sportsTypeIds(?DatabaseInterface $database = null): array
    {
        $database ??= LegacyModelDatabaseHelper::resolve();
        $sport = self::SPORT;
        $query = $database->createQuery()
            ->select($database->quoteName('id'))
            ->from($database->quoteName('#__sportsmanagement_sports_type'))
            ->where($database->quoteName('name') . ' = :faustballSport')
            ->bind(':faustballSport', $sport, ParameterType::STRING);

        return array_map('intval', $database->setQuery($query)->loadColumn() ?: []);
    }

    /**
     * Ist in der Installation die Sportart Faustball angelegt? Für Daten ohne
     * eigene Sportart (Spielgemeinschaften).
     *
     * @param   DatabaseInterface|null  $database  Sportdatenbank, sonst die gewählte.
     */
    public static function isInstalled(?DatabaseInterface $database = null): bool
    {
        return self::sportsTypeIds($database) !== [];
    }
}

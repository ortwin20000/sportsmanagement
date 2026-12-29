<?php
/**
 * Beglaubigung von Spielergebnissen (NÖ Faustballverband).
 *
 * Spalte #__sportsmanagement_match.certified: 0 = in Arbeit, 1 = beglaubigt, 2 = straf-beglaubigt.
 *
 * @version    5.6.0
 * @author     SportsManagement contributors
 * @copyright  Copyright (C) 2026 SportsManagement contributors
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Diddipoeler\Component\SportsManagement\Administrator\Service;

\defined('_JEXEC') or die;

use Diddipoeler\Component\SportsManagement\Administrator\Helper\FaustballHelper;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/** Berechtigung und Schreibzugriff der Beglaubigung. */
final class MatchCertificationService
{
    public const OPEN = 0;
    public const CERTIFIED = 1;
    public const PENALTY = 2;

    /**
     * Prüft die direkte Mitgliedschaft in einer berechtigten Gruppe.
     *
     * @param   User|null          $user            Angemeldeter Benutzer.
     * @param   DatabaseInterface  $joomlaDatabase  Joomla-Datenbank (nicht die Sportdatenbank).
     */
    public static function isCertifier(?User $user, DatabaseInterface $joomlaDatabase): bool
    {
        if ($user === null || (int) $user->id <= 0) {
            return false;
        }

        return array_intersect(
            self::certifierGroups(),
            array_map('intval', Access::getGroupsByUser((int) $user->id, false))
        ) !== [];
    }

    /**
     * Gruppen aus den Optionen der Komponente. Ohne Auswahl darf niemand beglaubigen.
     *
     * @return  int[]
     */
    private static function certifierGroups(): array
    {
        $selected = (array) ComponentHelper::getParams('com_sportsmanagement')->get('certification_groups', []);

        return array_values(array_filter(array_map('intval', $selected)));
    }

    /**
     * Setzt den Beglaubigungsstatus der ausgewählten Spiele.
     *
     * @param   DatabaseInterface  $database  Sportdatenbank.
     * @param   array              $rawIds    Ausgewählte Spiel-IDs aus dem Formular.
     * @param   int                $value     Einer der Werte OPEN, CERTIFIED, PENALTY.
     *
     * @return  int  Anzahl der gespeicherten Spiele.
     */
    public static function setStatus(DatabaseInterface $database, array $rawIds, int $value): int
    {
        if (!\in_array($value, [self::OPEN, self::CERTIFIED, self::PENALTY], true)) {
            throw new \InvalidArgumentException('Invalid certification status.', 400);
        }

        $ids = [];

        foreach (\array_slice($rawIds, 0, 500) as $raw) {
            if ((\is_int($raw) || \is_string($raw)) && preg_match('/^[1-9][0-9]{0,9}$/D', (string) $raw) === 1) {
                $ids[(int) $raw] = (int) $raw;
            }
        }

        // Nur Spiele in Faustball-Projekten werden beglaubigt.
        $ids = self::faustballMatches($database, $ids);

        foreach ($ids as $id) {
            $row = (object) ['id' => $id, 'certified' => $value];
            $database->updateObject('#__sportsmanagement_match', $row, 'id');
        }

        return \count($ids);
    }

    /** Die Spiele aus der Liste, deren Projekt zur Sportart Faustball gehört. */
    private static function faustballMatches(DatabaseInterface $database, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $sport = FaustballHelper::SPORT;
        $query = $database->createQuery()
            ->select($database->quoteName('m.id'))
            ->from($database->quoteName('#__sportsmanagement_match', 'm'))
            ->join('INNER', $database->quoteName('#__sportsmanagement_round', 'r')
                . ' ON ' . $database->quoteName('r.id') . ' = ' . $database->quoteName('m.round_id'))
            ->join('INNER', $database->quoteName('#__sportsmanagement_project', 'p')
                . ' ON ' . $database->quoteName('p.id') . ' = ' . $database->quoteName('r.project_id'))
            ->join('INNER', $database->quoteName('#__sportsmanagement_sports_type', 'st')
                . ' ON ' . $database->quoteName('st.id') . ' = ' . $database->quoteName('p.sports_type_id'))
            ->whereIn($database->quoteName('m.id'), array_values($ids))
            ->where($database->quoteName('st.name') . ' = :faustballSport')
            ->bind(':faustballSport', $sport, ParameterType::STRING);

        return array_map('intval', $database->setQuery($query)->loadColumn() ?: []);
    }
}

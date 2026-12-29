<?php
/**
 * Beglaubigungssymbol der Website (NÖ Faustballverband).
 *
 * @version    5.6.0
 * @author     SportsManagement contributors
 * @copyright  Copyright (C) 2026 SportsManagement contributors
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Diddipoeler\Component\SportsManagement\Site\Helper;

\defined('_JEXEC') or die;

/** Darstellung von #__sportsmanagement_match.certified. */
final class CertificationHelper
{
    /**
     * Symbol zu einem Status; die Seite muss Font Awesome laden.
     *
     * @param   int  $status  0 = in Arbeit, 1 = beglaubigt, 2 = straf-beglaubigt.
     *
     * @return  string  HTML.
     */
    public static function icon(int $status): string
    {
        [$icon, $color, $title] = match ($status) {
            1 => ['fa-thumbs-up', 'green', 'Beglaubigt'],
            2 => ['fa-triangle-exclamation', '#e0a800', 'Straf-Beglaubigt'],
            default => ['fa-thumbs-down', 'grey', 'In Arbeit'],
        };

        return '<span class="fa-stack fa-xs" style="color:' . $color . '" title="' . $title . '">'
            . '<span class="fa-solid fa-square fa-stack-2x" aria-hidden="true"></span>'
            . '<span class="fa-solid ' . $icon . ' fa-stack-1x fa-inverse" aria-hidden="true"></span>'
            . '<span class="visually-hidden">' . $title . '</span>'
            . '</span>';
    }
}

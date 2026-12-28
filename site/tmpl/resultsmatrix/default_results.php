<?php
/**
 * Native Joomla 5/6 match results list embedded in the matrix page.
 *
 * @version    5.6.0
 * @author     SportsManagement contributors
 * @copyright  Copyright (C) 2026 SportsManagement contributors
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
\defined('_JEXEC') or die;

use Diddipoeler\Component\SportsManagement\Site\Helper\CertificationHelper;
use Diddipoeler\Component\SportsManagement\Site\Helper\SiteRouteHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$escapeFixture = static fn (string $text): string =>
    htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$showCertified = isset($this->fixtures[0]['certified']);
$showScoresheet = isset($this->fixtures[0]['matchid']);
if ($showCertified) {
    $this->getDocument()->getWebAssetManager()->useStyle('fontawesome');
}
?>
<?php if ($this->fixtures === []) : ?>
    <p class="text-muted"><?= $escapeFixture(Text::_('JGLOBAL_NO_MATCHING_RESULTS')) ?></p>
<?php else : ?>
    <div class="table-responsive">
        <table class="table table-striped table-sm">
            <thead>
            <tr>
                <th scope="col"><?= $escapeFixture(Text::_('COM_SPORTSMANAGEMENT_ROUND')) ?></th>
                <th scope="col"><?= $escapeFixture(Text::_('COM_SPORTSMANAGEMENT_HOME_TEAM')) ?></th>
                <th scope="col"><?= $escapeFixture(Text::_('COM_SPORTSMANAGEMENT_RESULTS')) ?></th>
                <th scope="col"><?= $escapeFixture(Text::_('COM_SPORTSMANAGEMENT_AWAY_TEAM')) ?></th>
                <?php if ($showScoresheet) : ?>
                    <th scope="col">Spielbericht</th>
                <?php endif; ?>
                <?php if ($showCertified) : ?>
                    <th scope="col">Beglaubigt</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($this->fixtures as $match) : ?>
                <tr>
                    <td><?= $escapeFixture($match['round']) ?></td>
                    <td><?= $escapeFixture($match['home']) ?></td>
                    <td><?= $escapeFixture($match['score']) ?></td>
                    <td><?= $escapeFixture($match['away']) ?></td>
                    <?php if ($showScoresheet) : ?>
                        <td class="text-center">
                            <?php
                            $scoresheetTitle = Text::_('COM_SPORTSMANAGEMENT_SCORESHEET_EXPORT');
                            echo HTMLHelper::link(
                                SiteRouteHelper::view('scoresheet', [
                                    'cfg_which_database' => (int) ($this->rankingPresentation['cfg_which_database'] ?? 0),
                                    'p' => (int) $this->project->id,
                                    'mid' => (int) ($match['matchid'] ?? 0),
                                ]),
                                HTMLHelper::image('media/com_sportsmanagement/jl_images/pdf_button.png', $scoresheetTitle),
                                ['title' => $scoresheetTitle]
                            );
                            ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($showCertified) : ?>
                        <td><?= CertificationHelper::icon((int) ($match['certified'] ?? 0)) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

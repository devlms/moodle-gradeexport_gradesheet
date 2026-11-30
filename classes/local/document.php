<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace gradeexport_gradesheet\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/pdflib.php');

/**
 * Moodle's PDF with a quiet footer: what the sheet is on the left, page x of y on the right.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document extends \pdf {
    /** @var string Course (and group) shown in the footer. */
    public string $footertext = '';

    // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
    #[\Override]
    public function Footer() {
        $this->SetY(-12);
        $this->SetTextColor(95, 95, 95);
        $margins = $this->getMargins();
        $half = ($this->getPageWidth() - $margins['left'] - $margins['right']) / 2;
        $font = sheet::needs_arabic_font($this->footertext) ? 'freeserif' : 'freesans';
        $this->SetFont($font, '', 7.5);
        $this->Cell($half, 5, $this->footertext, 0, 0, $this->getRTL() ? 'R' : 'L');
        $page = get_string('page', 'gradeexport_gradesheet', (object)['page' => $this->getAliasNumPage(),
            'pages' => $this->getAliasNbPages()]);
        $this->SetFont(sheet::needs_arabic_font($page) ? 'freeserif' : 'freesans', '', 7.5);
        $this->Cell($half, 5, $page, 0, 0, $this->getRTL() ? 'L' : 'R');
    }
}

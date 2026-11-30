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

/**
 * Grade sheet export.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/grade/export/lib.php');

/**
 * A printable class grade sheet (PDF) with summary rows and signature lines.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grade_export_gradesheet extends grade_export {
    /** @var string Format name for core. */
    public $plugin = 'gradesheet';

    /** @var string Title printed at the top of the sheet. */
    public $sheettitle = '';

    /** @var string Signature labels, one per line. */
    public $signatures = '';

    #[\Override]
    public function process_form($formdata) {
        parent::process_form($formdata);
        $this->sheettitle = trim((string)($formdata->sheettitle ?? ''));
        $this->signatures = (string)($formdata->signatures ?? '');
    }

    #[\Override]
    public function get_export_params() {
        return parent::get_export_params() + ['sheettitle' => $this->sheettitle, 'signatures' => $this->signatures];
    }

    #[\Override]
    public function print_grades() {
        $sheet = \gradeexport_gradesheet\local\sheet::build($this);
        $this->track_exports();
        $context = context_course::instance($this->course->id);
        $name = format_string($this->course->shortname, true, ['context' => $context]);
        if ($sheet['group'] !== '') {
            $name .= ' ' . $sheet['group'];
        }
        \gradeexport_gradesheet\event\grade_exported::create(['context' => $context])->trigger();
        \gradeexport_gradesheet\local\writer::send($sheet, clean_filename($name . ' ' . $sheet['title'] . '.pdf'));
        exit;
    }
}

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

namespace gradeexport_gradesheet\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/grade/export/grade_export_form.php');

/**
 * Core's export form plus what goes on the printed sheet: its title and who signs it.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_form extends \grade_export_form {
    #[\Override]
    public function definition() {
        parent::definition();
        $mform = $this->_form;
        // Feedback text does not fit in a printed grid.
        if ($mform->elementExists('export_feedback')) {
            $mform->removeElement('export_feedback');
        }

        $before = $mform->elementExists('buttonar') ? 'buttonar' : null;
        $fields = [
            $mform->createElement('header', 'sheet', get_string('sheetoptions', 'gradeexport_gradesheet')),
            $mform->createElement('text', 'sheettitle', get_string('sheettitle', 'gradeexport_gradesheet'), ['size' => 50]),
            $mform->createElement(
                'textarea',
                'signatures',
                get_string('signatures', 'gradeexport_gradesheet'),
                ['rows' => 3, 'cols' => 50]
            ),
        ];
        foreach ($fields as $field) {
            if ($before) {
                $mform->insertElementBefore($field, $before);
            } else {
                $mform->addElement($field);
            }
        }
        $mform->setType('sheettitle', PARAM_TEXT);
        $mform->setDefault('sheettitle', get_string('defaulttitle', 'gradeexport_gradesheet'));
        $mform->addHelpButton('signatures', 'signatures', 'gradeexport_gradesheet');
        $mform->setType('signatures', PARAM_TEXT);
        $mform->setDefault('signatures', (string)get_config('gradeexport_gradesheet', 'signatures'));
        $mform->setExpanded('sheet', true);
    }
}

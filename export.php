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
 * Grade sheet export: send the PDF.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/grade/export/lib.php');
require_once(__DIR__ . '/grade_export_gradesheet.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
$PAGE->set_url('/grade/export/gradesheet/export.php', ['id' => $id]);

require_login($course);
$context = context_course::instance($id);
require_capability('moodle/grade:export', $context);
require_capability('gradeexport/gradesheet:view', $context);

$groupid = groups_get_course_group($course, true);
if (groups_get_course_groupmode($course) == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context)) {
    if (!groups_is_member($groupid, $USER->id)) {
        throw new \moodle_exception('cannotaccessgroup', 'grades');
    }
}

$form = new \gradeexport_gradesheet\form\export_form(
    null,
    ['publishing' => false, 'simpleui' => true, 'multipledisplaytypes' => true]
);
$data = $form->get_data();
if (!$data) {
    redirect(new moodle_url('/grade/export/gradesheet/index.php', ['id' => $id]));
}
\core\session\manager::write_close();
(new grade_export_gradesheet($course, $groupid, $data))->print_grades();

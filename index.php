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
 * Grade sheet export: choose what goes on the sheet.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/grade/export/lib.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
$PAGE->set_url('/grade/export/gradesheet/index.php', ['id' => $id]);

require_login($course);
$context = context_course::instance($id);
require_capability('moodle/grade:export', $context);
require_capability('gradeexport/gradesheet:view', $context);

$actionbar = new \core_grades\output\export_action_bar($context, null, 'gradesheet');
print_grade_page_head(
    $course->id,
    'export',
    'gradesheet',
    get_string('exportto', 'grades') . ' ' . get_string('pluginname', 'gradeexport_gradesheet'),
    false,
    false,
    true,
    null,
    null,
    null,
    $actionbar
);
export_verify_grades($course->id);

$groupmode = groups_get_course_groupmode($course);
$currentgroup = groups_get_course_group($course, true);
if ($groupmode == SEPARATEGROUPS && !$currentgroup && !has_capability('moodle/site:accessallgroups', $context)) {
    echo $OUTPUT->heading(get_string('notingroup'));
    echo $OUTPUT->footer();
    die;
}

echo html_writer::tag('p', get_string('intro', 'gradeexport_gradesheet'));
groups_print_course_menu($course, 'index.php?id=' . $id);

$form = new \gradeexport_gradesheet\form\export_form(
    new moodle_url('/grade/export/gradesheet/export.php'),
    ['publishing' => false, 'simpleui' => true, 'multipledisplaytypes' => true]
);
$form->display();

echo $OUTPUT->footer();

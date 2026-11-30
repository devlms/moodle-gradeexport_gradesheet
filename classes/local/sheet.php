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

use grade_export_gradesheet;

/**
 * What goes on a grade sheet, worked out from the export settings. Kept apart from the PDF so it can be tested.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sheet {
    /** @var string Shown for a missing mark. */
    public const NONE = '-';

    /**
     * Build the sheet.
     *
     * @param grade_export_gradesheet $export
     * @return array title, course, group, printed, columns, rows, showidnumber, summary, signatures
     */
    public static function build(grade_export_gradesheet $export): array {
        global $CFG;
        require_once($CFG->dirroot . '/grade/lib.php');
        $context = \context_course::instance($export->course->id);
        $multiple = count($export->displaytype) > 1;

        $columns = [];
        foreach ($export->columns as $item) {
            foreach ($export->displaytype as $displayname => $display) {
                $name = $item->is_course_item() ? get_string('coursetotal', 'grades') : $item->get_name();
                $columns[] = [
                    'item' => $item,
                    'display' => (int)$display,
                    'name' => $name,
                    'label' => $multiple ? $name . ' (' . get_string($displayname, 'grades') . ')' : $name,
                    // The maximum only means something for points.
                    'max' => $display == GRADE_DISPLAY_TYPE_REAL
                        ? format_float($item->grademax, $export->decimalpoints) : '',
                    'summable' => in_array((int)$display, [GRADE_DISPLAY_TYPE_REAL, GRADE_DISPLAY_TYPE_PERCENTAGE], true),
                    'values' => [],
                ];
            }
        }

        $rows = [];
        $gui = new \graded_users_iterator($export->course, $export->columns, $export->groupid);
        $gui->require_active_enrolment($export->onlyactive);
        $gui->init();
        while ($userdata = $gui->next_user()) {
            $user = $userdata->user;
            $cells = [];
            $c = 0;
            foreach ($export->columns as $itemid => $item) {
                $grade = $userdata->grades[$itemid];
                foreach ($export->displaytype as $display) {
                    if ($grade->finalgrade === null) {
                        $cells[] = self::NONE;
                    } else {
                        $cells[] = $export->format_grade($grade, $display);
                        $columns[$c]['values'][] = (float)$grade->finalgrade;
                    }
                    $c++;
                }
            }
            $rows[] = [
                'number' => count($rows) + 1,
                // Last name first, so the alphabetical order the sheet uses is visible on paper.
                'name' => get_string('sortname', 'gradeexport_gradesheet', (object)['last' => $user->lastname,
                    'first' => $user->firstname]),
                'idnumber' => (string)$user->idnumber,
                'cells' => $cells,
                'suspended' => !empty($user->suspendedenrolment),
            ];
        }
        $gui->close();

        $summary = ['average' => [], 'highest' => [], 'lowest' => [], 'graded' => []];
        foreach ($columns as $i => $column) {
            $values = $column['values'];
            $summary['graded'][] = get_string(
                'gradedcount',
                'gradeexport_gradesheet',
                (object)['graded' => count($values), 'total' => count($rows)]
            );
            $show = $column['summable'] && $values;
            $format = fn(float $value) => grade_format_gradevalue(
                $value,
                $column['item'],
                true,
                $column['display'],
                $export->decimalpoints
            );
            $summary['average'][] = $show ? $format(array_sum($values) / count($values)) : '';
            $summary['highest'][] = $show ? $format(max($values)) : '';
            $summary['lowest'][] = $show ? $format(min($values)) : '';
            unset($columns[$i]['values'], $columns[$i]['item']);
        }

        $group = '';
        if ($export->groupid) {
            $group = format_string(groups_get_group_name($export->groupid), true, ['context' => $context]);
        }
        return [
            'title' => $export->sheettitle !== '' ? $export->sheettitle : get_string('defaulttitle', 'gradeexport_gradesheet'),
            'site' => format_string(get_site()->fullname, true, ['context' => \context_system::instance()]),
            'course' => format_string($export->course->fullname, true, ['context' => $context]),
            'group' => $group,
            'printed' => userdate(time(), get_string('strftimedatetime', 'langconfig')),
            'columns' => array_values($columns),
            'rows' => $rows,
            'showidnumber' => (bool)array_filter(array_column($rows, 'idnumber'), fn($v) => $v !== ''),
            'summary' => $summary,
            'signatures' => array_values(array_filter(
                array_map('trim', explode("\n", $export->signatures)),
                fn($line) => $line !== ''
            )),
            'rtl' => right_to_left(),
        ];
    }

    /**
     * Whether text needs the Arabic-capable font: Moodle's freesans has no Arabic glyphs.
     *
     * @param string $text
     * @return bool
     */
    public static function needs_arabic_font(string $text): bool {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }
}

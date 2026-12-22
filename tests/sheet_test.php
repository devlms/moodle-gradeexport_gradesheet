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

namespace gradeexport_gradesheet;

use gradeexport_gradesheet\local\sheet;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/grade/export/gradesheet/grade_export_gradesheet.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\gradeexport_gradesheet\local\sheet::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\grade_export_gradesheet::class)]
/**
 * Tests for the grade sheet: what goes on the page.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \gradeexport_gradesheet\local\sheet
 * @covers     \grade_export_gradesheet
 */
final class sheet_test extends \advanced_testcase {
    /** @var \stdClass */
    private \stdClass $course;

    /** @var \grade_item[] by name */
    private array $items = [];

    /** @var \stdClass[] by first name */
    private array $students = [];

    /**
     * A course with two graded assignments and four students, one never graded.
     */
    private function course_with_marks(): void {
        $gen = $this->getDataGenerator();
        $this->course = $gen->create_course(['fullname' => 'Linear Algebra', 'shortname' => 'MATH201']);
        $people = [
            ['Amina', 'Odhiambo', 'S1001'],
            ['Lucas', 'Ferreira', 'S1002'],
            ['Mei', 'Tanaka', ''],
            ['Youssef', 'Benali', 'S1004'],
        ];
        foreach ($people as [$first, $last, $idnumber]) {
            $user = $gen->create_user(['firstname' => $first, 'lastname' => $last, 'idnumber' => $idnumber]);
            $gen->enrol_user($user->id, $this->course->id, 'student');
            $this->students[$first] = $user;
        }
        foreach (['Essay 1' => 20, 'Final exam' => 100] as $name => $max) {
            $this->items[$name] = new \grade_item($gen->create_grade_item([
                'courseid' => $this->course->id, 'itemname' => $name, 'grademax' => $max,
            ]), false);
        }
        $marks = [
            'Essay 1' => ['Amina' => 14.5, 'Lucas' => 18, 'Youssef' => 9],
            'Final exam' => ['Amina' => 71, 'Lucas' => 88, 'Youssef' => 40],
        ];
        foreach ($marks as $item => $byname) {
            foreach ($byname as $first => $mark) {
                $this->items[$item]->update_final_grade($this->students[$first]->id, $mark, 'test');
            }
        }
        // The export page runs export_verify_grades(), which regrades the course first.
        \grade_regrade_final_grades($this->course->id);
    }

    /**
     * Build the sheet the way the export page does.
     *
     * @param array $form extra form values
     * @param int $groupid
     * @return array
     */
    private function sheet(array $form = [], int $groupid = 0): array {
        $itemids = [];
        foreach ($this->items as $item) {
            $itemids[$item->id] = 1;
        }
        $data = (object)($form + [
            'itemids' => $itemids,
            'display' => ['real' => GRADE_DISPLAY_TYPE_REAL],
            'decimals' => 2,
            'export_feedback' => 0,
            'export_onlyactive' => 1,
            'sheettitle' => 'Results sheet',
            'signatures' => "Teacher\nHead of department",
        ]);
        return sheet::build(new \grade_export_gradesheet($this->course, $groupid, $data));
    }

    public function test_one_row_per_student_in_name_order_with_marks(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $sheet = $this->sheet();

        $this->assertSame('Results sheet', $sheet['title']);
        $this->assertSame('Linear Algebra', $sheet['course']);
        $this->assertSame(['Essay 1', 'Final exam'], array_column($sheet['columns'], 'name'));
        $this->assertSame(['20.00', '100.00'], array_column($sheet['columns'], 'max'));
        $this->assertSame(
            ['Benali, Youssef', 'Ferreira, Lucas', 'Odhiambo, Amina', 'Tanaka, Mei'],
            array_column($sheet['rows'], 'name')
        );
        $this->assertSame([1, 2, 3, 4], array_column($sheet['rows'], 'number'));
        $amina = $sheet['rows'][2];
        $this->assertSame('S1001', $amina['idnumber']);
        $this->assertSame(['14.50', '71.00'], $amina['cells']);
    }

    public function test_a_missing_mark_is_a_dash_and_does_not_count_in_the_summary(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $sheet = $this->sheet();

        $mei = $sheet['rows'][3];
        $this->assertSame(['-', '-'], $mei['cells']);
        // Essay 1: 14.5, 18, 9.
        $this->assertSame('13.83', $sheet['summary']['average'][0]);
        $this->assertSame('18.00', $sheet['summary']['highest'][0]);
        $this->assertSame('9.00', $sheet['summary']['lowest'][0]);
        $this->assertSame('3 of 4', $sheet['summary']['graded'][0]);
    }

    public function test_id_number_column_only_when_someone_has_one(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $this->assertTrue($this->sheet()['showidnumber']);
        global $DB;
        $DB->set_field('user', 'idnumber', '', []);
        $this->assertFalse($this->sheet()['showidnumber']);
    }

    public function test_letters_have_no_averages(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $sheet = $this->sheet(['display' => ['real' => GRADE_DISPLAY_TYPE_REAL, 'letter' => GRADE_DISPLAY_TYPE_LETTER]]);

        $this->assertCount(4, $sheet['columns'], 'Two items, two display types');
        $this->assertSame('Essay 1 (Letter)', $sheet['columns'][1]['label']);
        $this->assertSame('', $sheet['columns'][1]['max']);
        $this->assertSame('C-', $sheet['rows'][2]['cells'][1], 'Amina, 14.5/20 = 72.5%, C- starts at 70');
        $this->assertSame('', $sheet['summary']['average'][1]);
        $this->assertSame('3 of 4', $sheet['summary']['graded'][1]);
    }

    public function test_signature_lines_come_from_the_form_one_per_line(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $this->assertSame(['Teacher', 'Head of department'], $this->sheet()['signatures']);
        $this->assertSame([], $this->sheet(['signatures' => "  \n "])['signatures']);
        $this->assertSame(['Exam board'], $this->sheet(['signatures' => "\nExam board\n\n"])['signatures']);
    }

    public function test_a_group_sheet_names_the_group_and_lists_only_its_members(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id, 'name' => 'Section B']);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $this->students['Lucas']->id]);
        $sheet = $this->sheet([], $group->id);
        $this->assertSame('Section B', $sheet['group']);
        $this->assertSame(['Ferreira, Lucas'], array_column($sheet['rows'], 'name'));
        $this->assertSame('1 of 1', $sheet['summary']['graded'][0]);
    }

    public function test_suspended_students_are_marked_when_included(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        global $DB;
        $enrol = $DB->get_record('enrol', ['courseid' => $this->course->id, 'enrol' => 'manual']);
        $DB->set_field(
            'user_enrolments',
            'status',
            ENROL_USER_SUSPENDED,
            ['enrolid' => $enrol->id, 'userid' => $this->students['Youssef']->id]
        );

        $this->assertNotContains('Benali, Youssef', array_column($this->sheet()['rows'], 'name'));
        $rows = $this->sheet(['export_onlyactive' => 0])['rows'];
        $this->assertTrue($rows[0]['suspended']);
        $this->assertFalse($rows[1]['suspended']);
    }

    public function test_the_course_total_can_be_on_the_sheet(): void {
        $this->resetAfterTest();
        $this->course_with_marks();
        $total = \grade_item::fetch_course_item($this->course->id);
        \grade_regrade_final_grades($this->course->id);
        $this->items['Total'] = $total;
        $sheet = $this->sheet();
        $this->assertSame('Course total', $sheet['columns'][2]['name']);
        $this->assertSame('85.50', $sheet['rows'][2]['cells'][2], 'Amina 14.5 + 71');
    }

    public function test_arabic_names_are_flagged_for_the_arabic_font(): void {
        $this->resetAfterTest();
        $this->assertTrue(sheet::needs_arabic_font('أمينة أوديامبو'));
        $this->assertFalse(sheet::needs_arabic_font('Amina Odhiambo'));
        $this->assertFalse(sheet::needs_arabic_font('Zoë Müller-Łukasz'));
    }
}

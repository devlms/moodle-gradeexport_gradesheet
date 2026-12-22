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

use gradeexport_gradesheet\local\writer;

#[\PHPUnit\Framework\Attributes\CoversClass(\gradeexport_gradesheet\local\writer::class)]
/**
 * Tests for the PDF layout.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \gradeexport_gradesheet\local\writer
 */
final class writer_test extends \advanced_testcase {
    /**
     * A sheet as sheet::build returns it.
     *
     * @param int $students
     * @param int $items
     * @return array
     */
    private function sheet(int $students = 3, int $items = 2): array {
        $columns = [];
        for ($i = 1; $i <= $items; $i++) {
            $columns[] = ['name' => "Quiz $i", 'label' => "Quiz $i", 'display' => GRADE_DISPLAY_TYPE_REAL, 'max' => '20.00',
                'summable' => true];
        }
        $rows = [];
        for ($s = 1; $s <= $students; $s++) {
            $rows[] = ['number' => $s, 'name' => "Student $s", 'idnumber' => "S$s",
                'cells' => array_fill(0, $items, '12.00'), 'suspended' => $s === 2];
        }
        return [
            'title' => 'Results sheet', 'site' => 'Example University', 'course' => 'Linear Algebra', 'group' => 'Section B',
            'printed' => '30 November 2026, 11:05', 'columns' => $columns, 'rows' => $rows, 'showidnumber' => true,
            'summary' => ['average' => array_fill(0, $items, '12.00'), 'highest' => array_fill(0, $items, '12.00'),
                'lowest' => array_fill(0, $items, '12.00'), 'graded' => array_fill(0, $items, "$students of $students")],
            'signatures' => ['Teacher', 'Head of department'], 'rtl' => false,
        ];
    }

    public function test_the_table_says_out_of_what_and_repeats_its_header(): void {
        $html = writer::table_html($this->sheet());
        $this->assertStringContainsString('<thead>', $html);
        $this->assertStringContainsString('out of 20.00', $html);
        $this->assertStringContainsString('Student 2', $html);
        $this->assertStringContainsString('(suspended)', $html);
        $this->assertStringContainsString('Average', $html);
        $this->assertStringContainsString('3 of 3', $html);
        $this->assertStringContainsString('S1', $html);
    }

    public function test_names_are_escaped(): void {
        $sheet = $this->sheet(1);
        $sheet['rows'][0]['name'] = '<b>Ann</b> & Co';
        $html = writer::table_html($sheet);
        $this->assertStringContainsString('&lt;b&gt;Ann&lt;/b&gt; &amp; Co', $html);
    }

    public function test_arabic_text_gets_the_arabic_font(): void {
        $sheet = $this->sheet(1);
        $sheet['rows'][0]['name'] = 'أمينة أوديامبو';
        $this->assertStringContainsString('<span style="font-family:freeserif">أمينة أوديامبو</span>', writer::table_html($sheet));
    }

    public function test_no_id_column_when_nobody_has_one(): void {
        $sheet = $this->sheet();
        $sheet['showidnumber'] = false;
        $this->assertStringNotContainsString('ID number', writer::table_html($sheet));
    }

    public function test_wide_sheets_turn_landscape_and_shrink(): void {
        $this->assertSame('P', writer::orientation($this->sheet(3, 4)));
        $this->assertSame('L', writer::orientation($this->sheet(3, 5)));
        $this->assertSame(9.0, writer::font_size($this->sheet(3, 6)));
        $this->assertSame(8.0, writer::font_size($this->sheet(3, 9)));
        $this->assertSame(7.0, writer::font_size($this->sheet(3, 14)));
    }

    public function test_a_long_class_makes_a_real_multi_page_pdf(): void {
        $this->resetAfterTest();
        $pdf = writer::render($this->sheet(80, 3));
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThanOrEqual(3, preg_match_all('~/Type\s*/Page[^s]~', $pdf));
    }

    public function test_an_empty_class_still_prints_a_sheet(): void {
        $this->resetAfterTest();
        $sheet = $this->sheet(0);
        $this->assertStringContainsString('No students', writer::table_html($sheet));
        $this->assertStringStartsWith('%PDF-', writer::render($sheet));
    }
}

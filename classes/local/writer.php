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

/**
 * Lays a grade sheet out as a printable PDF with Moodle's TCPDF.
 *
 * @package    gradeexport_gradesheet
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class writer {
    /** @var int Grade columns that still fit on portrait A4. */
    private const PORTRAIT_COLUMNS = 4;

    /**
     * Portrait for narrow sheets, landscape when there are more marks per row.
     *
     * @param array $sheet
     * @return string P or L
     */
    public static function orientation(array $sheet): string {
        return count($sheet['columns']) > self::PORTRAIT_COLUMNS ? 'L' : 'P';
    }

    /**
     * Body text size in points: smaller for very wide sheets so every column stays on the page.
     *
     * @param array $sheet
     * @return float
     */
    public static function font_size(array $sheet): float {
        $count = count($sheet['columns']);
        return $count > 12 ? 7.0 : ($count > 8 ? 8.0 : 9.0);
    }

    /**
     * Escape text for TCPDF's HTML and use the Arabic-capable font where needed.
     *
     * @param string $text
     * @return string
     */
    public static function text(string $text): string {
        $safe = s($text);
        return sheet::needs_arabic_font($text) ? '<span style="font-family:freeserif">' . $safe . '</span>' : $safe;
    }

    /**
     * The grade table, with a header row TCPDF repeats on each page and the summary rows at the end.
     *
     * @param array $sheet
     * @return string
     */
    public static function table_html(array $sheet): string {
        $grey = '#5f5f5f';
        $rule = 'border-bottom:0.2pt solid #b5b5b5;';
        $count = count($sheet['columns']);
        $fixed = 6 + 30 + ($sheet['showidnumber'] ? 12 : 0);
        $each = $count ? floor((100 - $fixed) * 10 / $count) / 10 : 0;
        $num = 'text-align:right;';
        $start = $sheet['rtl'] ? 'text-align:right;' : 'text-align:left;';

        $line = 'border-bottom:0.8pt solid #000;';
        $head = '<tr>'
            . '<th width="6%" style="' . $num . $line . '"><b>' .
            self::text(get_string('number', 'gradeexport_gradesheet')) . '</b></th>'
            . '<th width="30%" style="' . $start . $line . '"><b>' . self::text(get_string('name')) . '</b></th>';
        if ($sheet['showidnumber']) {
            $head .= '<th width="12%" style="' . $start . 'border-bottom:0.8pt solid #000;"><b>' .
                self::text(get_string('idnumber')) . '</b></th>';
        }
        foreach ($sheet['columns'] as $column) {
            $out = $column['max'] !== ''
                ? '<br><span style="color:' . $grey . '">' .
                    self::text(get_string('outof', 'gradeexport_gradesheet', $column['max'])) . '</span>'
                : '';
            $head .= '<th width="' . $each . '%" style="' . $num . 'border-bottom:0.8pt solid #000;"><b>' .
                self::text($column['label']) . '</b>' . $out . '</th>';
        }
        $head .= '</tr>';

        $body = '';
        foreach ($sheet['rows'] as $row) {
            $name = self::text($row['name']);
            if ($row['suspended']) {
                $name .= ' <span style="color:' . $grey . '">(' .
                    self::text(get_string('suspended', 'gradeexport_gradesheet')) . ')</span>';
            }
            $body .= '<tr nobr="true">'
                . '<td width="6%" style="' . $num . $rule . 'color:' . $grey . '">' . $row['number'] . '</td>'
                . '<td width="30%" style="' . $start . $rule . '">' . $name . '</td>';
            if ($sheet['showidnumber']) {
                $body .= '<td width="12%" style="' . $start . $rule . '">' . self::text($row['idnumber']) . '</td>';
            }
            foreach ($row['cells'] as $cell) {
                $body .= '<td width="' . $each . '%" style="' . $num . $rule . '">' . self::text($cell) . '</td>';
            }
            $body .= '</tr>';
        }
        if (!$sheet['rows']) {
            $span = 2 + ($sheet['showidnumber'] ? 1 : 0) + $count;
            $body .= '<tr><td colspan="' . $span . '" style="' . $start . 'color:' . $grey . '">' .
                self::text(get_string('nostudents', 'gradeexport_gradesheet')) . '</td></tr>';
        }

        $labels = [
            'average' => self::text(get_string('average', 'gradeexport_gradesheet')),
            'highest' => self::text(get_string('highest', 'gradeexport_gradesheet')),
            'lowest' => self::text(get_string('lowest', 'gradeexport_gradesheet')),
            'graded' => self::text(get_string('graded', 'gradeexport_gradesheet')),
        ];
        $first = true;
        foreach ($labels as $key => $label) {
            $top = $first ? 'border-top:0.8pt solid #000;' : '';
            $first = false;
            $body .= '<tr nobr="true"><td width="6%" style="' . $top . '"></td>'
                . '<td width="' . (30 + ($sheet['showidnumber'] ? 12 : 0)) . '%" style="' . $start . $top . '"><b>' .
                $label . '</b></td>';
            foreach ($sheet['summary'][$key] as $value) {
                $body .= '<td width="' . $each . '%" style="' . $num . $top . '">' . self::text($value) . '</td>';
            }
            $body .= '</tr>';
        }

        return '<table cellpadding="3" cellspacing="0"><thead>' . $head . '</thead><tbody>' . $body . '</tbody></table>';
    }

    /**
     * Signature boxes: who signs, with lines for name, signature and date.
     *
     * @param array $sheet
     * @return string
     */
    public static function signatures_html(array $sheet): string {
        if (!$sheet['signatures']) {
            return '';
        }
        // One flat table: for each signer a label column and a line column, so every line starts and ends in
        // the same place and each label sits on its line. Up to three signers side by side.
        $html = '';
        foreach (array_chunk($sheet['signatures'], 3) as $group) {
            $label = floor(100 / 3 * 0.3);
            $line = floor(100 / 3 * 0.6);
            $gap = floor(100 / 3) - $label - $line;
            $rows = '<tr>';
            foreach ($group as $signer) {
                $rows .= '<td colspan="2" width="' . ($label + $line) . '%"><b>' . self::text($signer) . '</b></td>' .
                    '<td width="' . $gap . '%"></td>';
            }
            $rows .= '</tr>';
            $fields = ['signername' => 'gradeexport_gradesheet', 'signature' => 'gradeexport_gradesheet', 'date' => ''];
            foreach ($fields as $key => $component) {
                $rows .= '<tr>';
                foreach ($group as $signer) {
                    $rows .= '<td width="' . $label . '%" style="color:#5f5f5f"><br>' .
                        self::text(get_string($key, $component)) . '</td>' .
                        '<td width="' . $line . '%" style="border-bottom:0.3pt solid #000"><br></td>' .
                        '<td width="' . $gap . '%"></td>';
                }
                $rows .= '</tr>';
            }
            $html .= '<table cellpadding="3.5" cellspacing="0" nobr="true">' . $rows . '</table><br>';
        }
        return $html;
    }

    /**
     * The whole PDF.
     *
     * @param array $sheet
     * @return string PDF bytes
     */
    public static function render(array $sheet): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $pdf = new document(self::orientation($sheet), 'mm', 'A4');
        $pdf->footertext = $sheet['course'] . ($sheet['group'] !== '' ? ', ' . $sheet['group'] : '');
        $pdf->SetCreator('Moodle');
        $pdf->SetTitle($sheet['title']);
        $pdf->setPrintHeader(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->setRTL(!empty($sheet['rtl']));
        $pdf->SetFont('freesans', '', self::font_size($sheet));
        $pdf->AddPage();

        $grey = '#5f5f5f';
        $where = self::text($sheet['course']) . ($sheet['group'] !== '' ? '<br>' . self::text($sheet['group']) : '');
        $pdf->writeHTML(
            '<span style="color:' . $grey . '">' . self::text($sheet['site']) . '</span><br>' .
            '<span style="font-size:16pt"><b>' . self::text($sheet['title']) . '</b></span><br>' .
            $where . '<br><span style="color:' . $grey . '">' .
            self::text(get_string('printed', 'gradeexport_gradesheet', $sheet['printed'])) . '</span><br>',
            true,
            false,
            false,
            false,
            ''
        );
        $pdf->writeHTML(self::table_html($sheet), true, false, false, false, '');
        if ($sheet['signatures']) {
            // Keep the signature boxes together: start a page when they would split.
            $needed = 8 + 30 * (int)ceil(count($sheet['signatures']) / 3);
            if ($pdf->GetY() + $needed > $pdf->getPageHeight() - 18) {
                $pdf->AddPage();
            }
            $pdf->Ln(6);
            $pdf->writeHTML(self::signatures_html($sheet), true, false, false, false, '');
        }
        return $pdf->Output('', 'S');
    }

    /**
     * Send the PDF to the browser as a download.
     *
     * @param array $sheet
     * @param string $filename
     */
    public static function send(array $sheet, string $filename): void {
        $bytes = self::render($sheet);
        send_file($bytes, $filename, 0, 0, true, true, 'application/pdf');
    }
}

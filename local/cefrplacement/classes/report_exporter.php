<?php
namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

class report_exporter {
    /**
     * Download the main CEFR placement report.
     *
     * @param array $rows
     * @param string $format
     */
    public static function download_report(array $rows, string $format): void {
        $filename = clean_filename('cefr-placement-report-' . date('Y-m-d-His'));
        $headers = [
            get_string('col_user', 'local_cefrplacement'),
            get_string('col_email', 'local_cefrplacement'),
            get_string('col_listening', 'local_cefrplacement'),
            get_string('col_speaking', 'local_cefrplacement'),
            get_string('col_total', 'local_cefrplacement'),
            get_string('col_cefr', 'local_cefrplacement'),
            get_string('col_previouscefr', 'local_cefrplacement'),
            get_string('col_improvement', 'local_cefrplacement'),
            get_string('col_certificateeligible', 'local_cefrplacement'),
            get_string('col_status', 'local_cefrplacement'),
            get_string('col_gap', 'local_cefrplacement'),
        ];

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                $row->fullname,
                $row->email,
                self::format_score($row->listening),
                self::format_score($row->speaking),
                self::format_score($row->total),
                $row->cefr,
                $row->previouscefr ?? '-',
                !empty($row->levelup) ? get_string('levelup_yes', 'local_cefrplacement') : get_string('levelup_no', 'local_cefrplacement'),
                !empty($row->certificateeligible) ? get_string('yes') : get_string('no'),
                $row->status,
                $row->gap,
            ];
        }

        self::download_table($filename, get_string('report', 'local_cefrplacement'), $headers, $data, $format);
    }

    /**
     * Download one learner's question-level breakdown.
     *
     * @param object $breakdown
     * @param string $format
     */
    public static function download_user_breakdown(object $breakdown, string $format): void {
        $filename = clean_filename('cefr-placement-' . fullname($breakdown->user) . '-' . date('Y-m-d-His'));
        $row = $breakdown->row;

        $summaryheaders = [
            get_string('col_user', 'local_cefrplacement'),
            get_string('col_email', 'local_cefrplacement'),
            get_string('col_listening', 'local_cefrplacement'),
            get_string('col_speaking', 'local_cefrplacement'),
            get_string('col_total', 'local_cefrplacement'),
            get_string('col_cefr', 'local_cefrplacement'),
            get_string('col_previouscefr', 'local_cefrplacement'),
            get_string('col_improvement', 'local_cefrplacement'),
            get_string('col_certificateeligible', 'local_cefrplacement'),
            get_string('col_status', 'local_cefrplacement'),
            get_string('col_gap', 'local_cefrplacement'),
        ];
        $summarydata = [[
            fullname($breakdown->user),
            $breakdown->user->email,
            $row ? self::format_score($row->listening) : '-',
            $row ? self::format_score($row->speaking) : '-',
            $row ? self::format_score($row->total) : '-',
            $row ? $row->cefr : get_string('cefr_pending', 'local_cefrplacement'),
            $row ? ($row->previouscefr ?? '-') : '-',
            $row && !empty($row->levelup) ? get_string('levelup_yes', 'local_cefrplacement') : get_string('levelup_no', 'local_cefrplacement'),
            $row && !empty($row->certificateeligible) ? get_string('yes') : get_string('no'),
            $row ? $row->status : get_string('status_notstarted', 'local_cefrplacement'),
            $row ? $row->gap : get_string('gap_both', 'local_cefrplacement'),
        ]];

        $resultheaders = self::attempt_result_headers();
        $resultdata = [];
        foreach (($breakdown->results ?? []) as $result) {
            $resultdata[] = self::attempt_result_row($result);
        }

        $detailheaders = self::breakdown_headers();
        $detaildata = [];
        foreach ($breakdown->attempts as $attempt) {
            $detaildata[] = self::breakdown_row($attempt);
        }

        if ($format === 'xlsx') {
            self::download_user_excel($filename, $summaryheaders, $summarydata, $resultheaders, $resultdata, $detailheaders, $detaildata);
        } else {
            self::download_user_pdf($filename, fullname($breakdown->user), $summaryheaders, $summarydata, $resultheaders, $resultdata, $detailheaders, $detaildata);
        }
    }

    /**
     * Shared score formatting.
     *
     * @param float|null $score
     * @return string
     */
    public static function format_score(?float $score): string {
        return $score === null ? '-' : sprintf('%.2f', $score);
    }

    /**
     * Build headers for the attempt diagnosis history table.
     *
     * @return array
     */
    public static function attempt_result_headers(): array {
        return [
            get_string('col_attempt', 'local_cefrplacement'),
            get_string('col_attempttype', 'local_cefrplacement'),
            get_string('col_resultstatus', 'local_cefrplacement'),
            get_string('col_listening', 'local_cefrplacement'),
            get_string('col_speaking', 'local_cefrplacement'),
            get_string('col_total', 'local_cefrplacement'),
            get_string('col_cefr', 'local_cefrplacement'),
            get_string('col_previouscefr', 'local_cefrplacement'),
            get_string('col_improvement', 'local_cefrplacement'),
            get_string('col_certificateeligible', 'local_cefrplacement'),
            get_string('col_gap', 'local_cefrplacement'),
        ];
    }

    /**
     * Build one attempt diagnosis export row.
     *
     * @param object $result
     * @return array
     */
    public static function attempt_result_row(object $result): array {
        $statuslabels = [
            'pending' => get_string('resultstatus_pending', 'local_cefrplacement'),
            'partial' => get_string('resultstatus_partial', 'local_cefrplacement'),
            'complete' => get_string('resultstatus_complete', 'local_cefrplacement'),
            'failed' => get_string('resultstatus_failed', 'local_cefrplacement'),
        ];
        $attempttype = (string)$result->attempttype === 'baseline'
            ? get_string('attempttype_baseline', 'local_cefrplacement')
            : get_string('attempttype_retest', 'local_cefrplacement');
        if (!empty($result->isbaseline)) {
            $attempttype .= ' ' . get_string('currentbaselinebadge', 'local_cefrplacement');
        }

        return [
            (string)$result->attemptnumber,
            $attempttype,
            $statuslabels[(string)$result->status] ?? (string)$result->status,
            self::format_score($result->listening),
            self::format_score($result->speaking),
            self::format_score($result->total),
            $result->cefr ?: get_string('pending', 'local_cefrplacement'),
            $result->previouscefr ?: '-',
            !empty($result->levelup) ? get_string('levelup_yes', 'local_cefrplacement') : get_string('levelup_no', 'local_cefrplacement'),
            !empty($result->certificateeligible) ? get_string('yes') : get_string('no'),
            $result->diagnosticcomment ?: $result->errormessage ?: '-',
        ];
    }

    /**
     * Build headers for the user breakdown table.
     *
     * @return array
     */
    public static function breakdown_headers(): array {
        return [
            get_string('col_attempt', 'local_cefrplacement'),
            get_string('col_slot', 'local_cefrplacement'),
            get_string('col_section', 'local_cefrplacement'),
            get_string('col_question', 'local_cefrplacement'),
            get_string('col_questiontype', 'local_cefrplacement'),
            get_string('col_questionstate', 'local_cefrplacement'),
            get_string('col_mark', 'local_cefrplacement'),
            get_string('col_ai_status', 'local_cefrplacement'),
            get_string('col_rubric_scores', 'local_cefrplacement'),
            get_string('col_transcript_error', 'local_cefrplacement'),
        ];
    }

    /**
     * Build one export/display row for a question attempt.
     *
     * @param object $attempt
     * @return array
     */
    public static function breakdown_row(object $attempt): array {
        $scores = '-';
        $criteria = json_decode((string)($attempt->criteriajson ?? ''), true);
        if (is_array($criteria) && !empty($criteria)) {
            $parts = [];
            foreach ($criteria as $name => $criterion) {
                if (!isset($criterion['score'], $criterion['max'])) {
                    continue;
                }
                $parts[] = sprintf(
                    '%s %.1f/%.1f',
                    ucwords(str_replace('_', ' ', (string)$name)),
                    (float)$criterion['score'],
                    (float)$criterion['max']
                );
            }
            if (!empty($parts)) {
                $scores = implode(', ', $parts);
            }
        } else if (($attempt->rawscore ?? null) !== null) {
            if (isset($attempt->grammarscore, $attempt->comprehensionscore, $attempt->clarityscore, $attempt->vocabularyscore)) {
                $scores = sprintf(
                    'G %.1f, C %.1f, Cl %.1f, V %.1f, Total %.1f/%.1f',
                    $attempt->grammarscore,
                    $attempt->comprehensionscore,
                    $attempt->clarityscore,
                    $attempt->vocabularyscore,
                    $attempt->rawscore,
                    $attempt->maxscore
                );
            } else {
                $scores = sprintf('Total %.1f/%.1f', $attempt->rawscore, $attempt->maxscore);
            }
        }

        $detail = trim((string)($attempt->errormessage ?? ''));
        if ($detail === '') {
            $detail = trim((string)($attempt->transcript ?? ''));
        }
        if ($detail === '') {
            $detail = trim((string)($attempt->inputtext ?? ''));
        }

        $questiontype = (string)$attempt->qtype;
        if (!empty($attempt->skilltype)) {
            $questiontype .= ' / ' . $attempt->skilltype;
        }

        return [
            (string)$attempt->attempt,
            (string)$attempt->slot,
            (string)$attempt->section,
            (string)$attempt->questionname,
            $questiontype,
            (string)($attempt->questionstate ?: $attempt->attemptstate),
            $attempt->mark === null ? '-' : sprintf('%.2f / %.2f', $attempt->mark, $attempt->maxmark),
            $attempt->evalstatus ?: '-',
            $scores,
            $detail === '' ? '-' : $detail,
        ];
    }

    /**
     * Download a single table.
     *
     * @param string $filename
     * @param string $title
     * @param array $headers
     * @param array $data
     * @param string $format
     */
    protected static function download_table(string $filename, string $title, array $headers, array $data, string $format): void {
        if ($format === 'xlsx') {
            self::download_excel($filename, $title, $headers, $data);
        } else {
            self::download_pdf($filename, $title, $headers, $data);
        }
    }

    /**
     * Download an Excel file.
     *
     * @param string $filename
     * @param string $sheetname
     * @param array $headers
     * @param array $data
     */
    protected static function download_excel(string $filename, string $sheetname, array $headers, array $data): void {
        global $CFG;

        require_once($CFG->libdir . '/excellib.class.php');

        $workbook = new \MoodleExcelWorkbook('-');
        $sheet = $workbook->add_worksheet($sheetname);
        $headerformat = $workbook->add_format(['bold' => 1]);

        foreach ($headers as $col => $header) {
            $sheet->write_string(0, $col, $header, $headerformat);
            $sheet->set_column($col, $col, 22);
        }

        foreach ($data as $rownum => $row) {
            foreach ($row as $col => $value) {
                $sheet->write_string($rownum + 1, $col, (string)$value);
            }
        }

        $workbook->send($filename);
        $workbook->close();
        exit;
    }

    /**
     * Download a PDF file.
     *
     * @param string $filename
     * @param string $title
     * @param array $headers
     * @param array $data
     */
    protected static function download_pdf(string $filename, string $title, array $headers, array $data): void {
        global $CFG;

        require_once($CFG->libdir . '/pdflib.php');

        $pdf = new \pdf('L', 'mm', 'A4');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetTitle($title);
        $pdf->AddPage();
        $pdf->writeHTML(self::html_table($title, $headers, $data), true, false, false, false, '');
        $pdf->Output($filename . '.pdf', 'D');
        exit;
    }

    /**
     * Download user breakdown Excel.
     *
     * @param string $filename
     * @param array $summaryheaders
     * @param array $summarydata
     * @param array $detailheaders
     * @param array $detaildata
     */
    protected static function download_user_excel(
        string $filename,
        array $summaryheaders,
        array $summarydata,
        array $resultheaders,
        array $resultdata,
        array $detailheaders,
        array $detaildata
    ): void {
        global $CFG;

        require_once($CFG->libdir . '/excellib.class.php');

        $workbook = new \MoodleExcelWorkbook('-');
        $sheet = $workbook->add_worksheet(get_string('userbreakdown', 'local_cefrplacement'));
        $headerformat = $workbook->add_format(['bold' => 1]);

        foreach ($summaryheaders as $col => $header) {
            $sheet->write_string(0, $col, $header, $headerformat);
            $sheet->set_column($col, $col, 22);
        }
        foreach ($summarydata[0] as $col => $value) {
            $sheet->write_string(1, $col, (string)$value);
        }

        $startrow = 4;
        $sheet->write_string($startrow - 1, 0, get_string('attemptdiagnosishistory', 'local_cefrplacement'), $headerformat);
        foreach ($resultheaders as $col => $header) {
            $sheet->write_string($startrow, $col, $header, $headerformat);
            $sheet->set_column($col, $col, $col === 10 ? 70 : 22);
        }
        foreach ($resultdata as $rownum => $row) {
            foreach ($row as $col => $value) {
                $sheet->write_string($startrow + $rownum + 1, $col, (string)$value);
            }
        }

        $startrow = $startrow + max(1, count($resultdata)) + 4;
        $sheet->write_string($startrow - 1, 0, get_string('questionbreakdown', 'local_cefrplacement'), $headerformat);
        foreach ($detailheaders as $col => $header) {
            $sheet->write_string($startrow, $col, $header, $headerformat);
            $sheet->set_column($col, $col, $col === 9 ? 60 : 22);
        }
        foreach ($detaildata as $rownum => $row) {
            foreach ($row as $col => $value) {
                $sheet->write_string($startrow + $rownum + 1, $col, (string)$value);
            }
        }

        $workbook->send($filename);
        $workbook->close();
        exit;
    }

    /**
     * Download user breakdown PDF.
     *
     * @param string $filename
     * @param string $title
     * @param array $summaryheaders
     * @param array $summarydata
     * @param array $detailheaders
     * @param array $detaildata
     */
    protected static function download_user_pdf(
        string $filename,
        string $title,
        array $summaryheaders,
        array $summarydata,
        array $resultheaders,
        array $resultdata,
        array $detailheaders,
        array $detaildata
    ): void {
        global $CFG;

        require_once($CFG->libdir . '/pdflib.php');

        $pdf = new \pdf('L', 'mm', 'A4');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetTitle($title);
        $pdf->AddPage();
        $html = self::html_table(get_string('reportsummary', 'local_cefrplacement'), $summaryheaders, $summarydata);
        $html .= '<br>' . self::html_table(get_string('attemptdiagnosishistory', 'local_cefrplacement'), $resultheaders, $resultdata);
        $html .= '<br>' . self::html_table(get_string('questionbreakdown', 'local_cefrplacement'), $detailheaders, $detaildata);
        $pdf->writeHTML($html, true, false, false, false, '');
        $pdf->Output($filename . '.pdf', 'D');
        exit;
    }

    /**
     * Build simple PDF HTML table.
     *
     * @param string $title
     * @param array $headers
     * @param array $data
     * @return string
     */
    protected static function html_table(string $title, array $headers, array $data): string {
        $html = '<h2>' . s($title) . '</h2>';
        $html .= '<table border="1" cellpadding="4">';
        $html .= '<thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th><strong>' . s($header) . '</strong></th>';
        }
        $html .= '</tr></thead><tbody>';

        if (empty($data)) {
            $html .= '<tr><td colspan="' . count($headers) . '">' . s(get_string('norecords', 'local_cefrplacement')) . '</td></tr>';
        } else {
            foreach ($data as $row) {
                $html .= '<tr>';
                foreach ($row as $value) {
                    $html .= '<td>' . nl2br(s((string)$value)) . '</td>';
                }
                $html .= '</tr>';
            }
        }

        $html .= '</tbody></table>';
        return $html;
    }
}

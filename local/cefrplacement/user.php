<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$userid = required_param('id', PARAM_INT);
$assessmentid = optional_param('assessmentid', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$baselineattemptid = optional_param('baselineattemptid', 0, PARAM_INT);

$context = context_system::instance();
require_capability('local/cefrplacement:viewreport', $context);

$breakdown = \local_cefrplacement\placement_service::get_user_breakdown($userid, $assessmentid);
if ($breakdown === null) {
    throw new moodle_exception('invaliduser', 'error');
}

$activeassessmentid = !empty($breakdown->assessment) ? (int)$breakdown->assessment->id : 0;
$pageparams = ['id' => $userid];
if ($activeassessmentid > 0) {
    $pageparams['assessmentid'] = $activeassessmentid;
}
$pageurl = new moodle_url('/local/cefrplacement/user.php', $pageparams);

if ($action === 'resetbaseline' && $baselineattemptid > 0) {
    require_sesskey();
    require_capability('local/cefrplacement:manageassessments', $context);
    \local_cefrplacement\placement_service::reset_user_baseline($userid, $activeassessmentid, $baselineattemptid);
    redirect($pageurl, get_string('baselineupdated', 'local_cefrplacement'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if (in_array($download, ['xlsx', 'pdf'], true)) {
    \local_cefrplacement\report_exporter::download_user_breakdown($breakdown, $download);
}

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('userbreakdown', 'local_cefrplacement') . ': ' . fullname($breakdown->user));
$PAGE->set_heading(get_string('userbreakdown', 'local_cefrplacement'));
$reportparams = [];
if ($activeassessmentid > 0) {
    $reportparams['assessmentid'] = $activeassessmentid;
}
$PAGE->navbar->add(get_string('report', 'local_cefrplacement'), new moodle_url('/local/cefrplacement/index.php', $reportparams));
$PAGE->navbar->add(fullname($breakdown->user));

echo $OUTPUT->header();
echo $OUTPUT->heading(fullname($breakdown->user));

$back = html_writer::link(
    new moodle_url('/local/cefrplacement/index.php', $reportparams),
    get_string('backtoreport', 'local_cefrplacement'),
    ['class' => 'btn btn-link pl-0 mr-3']
);
$exports = html_writer::link(
    new moodle_url('/local/cefrplacement/user.php', $pageparams + ['download' => 'xlsx']),
    get_string('exportxlsx', 'local_cefrplacement'),
    ['class' => 'btn btn-secondary mr-2']
) . html_writer::link(
    new moodle_url('/local/cefrplacement/user.php', $pageparams + ['download' => 'pdf']),
    get_string('exportpdf', 'local_cefrplacement'),
    ['class' => 'btn btn-secondary']
);
echo html_writer::div($back . $exports, 'mb-3');

$row = $breakdown->row;
$summarytable = new html_table();
$summarytable->head = [
    get_string('col_email', 'local_cefrplacement'),
    get_string('col_listening', 'local_cefrplacement'),
    get_string('col_speaking', 'local_cefrplacement'),
    get_string('col_total', 'local_cefrplacement'),
    get_string('col_cefr', 'local_cefrplacement'),
    get_string('col_status', 'local_cefrplacement'),
    get_string('col_gap', 'local_cefrplacement'),
];
$summarytable->data = [[
    s($breakdown->user->email),
    $row ? \local_cefrplacement\report_exporter::format_score($row->listening) : '-',
    $row ? \local_cefrplacement\report_exporter::format_score($row->speaking) : '-',
    $row ? \local_cefrplacement\report_exporter::format_score($row->total) : '-',
    $row ? s($row->cefr) : s(get_string('cefr_pending', 'local_cefrplacement')),
    $row ? s($row->status) : s(get_string('status_notstarted', 'local_cefrplacement')),
    $row ? s($row->gap) : s(get_string('gap_both', 'local_cefrplacement')),
]];
echo html_writer::div(html_writer::table($summarytable), 'table-responsive mb-4');

echo $OUTPUT->heading(get_string('attemptdiagnosishistory', 'local_cefrplacement'), 3);
$canmanagebaseline = has_capability('local/cefrplacement:manageassessments', $context) && $activeassessmentid > 0;
$statuslabels = [
    'pending' => get_string('resultstatus_pending', 'local_cefrplacement'),
    'partial' => get_string('resultstatus_partial', 'local_cefrplacement'),
    'complete' => get_string('resultstatus_complete', 'local_cefrplacement'),
    'failed' => get_string('resultstatus_failed', 'local_cefrplacement'),
];
$resulttable = new html_table();
$resulttable->head = [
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
if ($canmanagebaseline) {
    $resulttable->head[] = get_string('col_actions', 'local_cefrplacement');
}
$resulttable->data = [];

foreach (($breakdown->results ?? []) as $result) {
    $attempttype = (string)$result->attempttype === 'baseline'
        ? get_string('attempttype_baseline', 'local_cefrplacement')
        : get_string('attempttype_retest', 'local_cefrplacement');
    if (!empty($result->isbaseline)) {
        $attempttype .= ' ' . get_string('currentbaselinebadge', 'local_cefrplacement');
    }

    $cells = [
        (int)$result->attemptnumber,
        s($attempttype),
        s($statuslabels[(string)$result->status] ?? (string)$result->status),
        \local_cefrplacement\report_exporter::format_score($result->listening),
        \local_cefrplacement\report_exporter::format_score($result->speaking),
        \local_cefrplacement\report_exporter::format_score($result->total),
        s($result->cefr ?: get_string('pending', 'local_cefrplacement')),
        s($result->previouscefr ?: '-'),
        !empty($result->levelup) ? get_string('levelup_yes', 'local_cefrplacement') : get_string('levelup_no', 'local_cefrplacement'),
        !empty($result->certificateeligible) ? get_string('yes') : get_string('no'),
        s($result->diagnosticcomment ?: $result->errormessage ?: '-'),
    ];

    if ($canmanagebaseline) {
        if (empty($result->isbaseline)) {
            $url = new moodle_url('/local/cefrplacement/user.php', $pageparams + [
                'action' => 'resetbaseline',
                'baselineattemptid' => (int)$result->attemptid,
                'sesskey' => sesskey(),
            ]);
            $cells[] = html_writer::link($url, get_string('resetbaseline', 'local_cefrplacement'), [
                'class' => 'btn btn-sm btn-outline-primary',
            ]);
        } else {
            $cells[] = '-';
        }
    }
    $resulttable->data[] = $cells;
}

if (empty($resulttable->data)) {
    $cell = new html_table_cell(get_string('noattemptdiagnosis', 'local_cefrplacement'));
    $cell->colspan = count($resulttable->head);
    $resulttable->data[] = [$cell];
}

echo html_writer::div(html_writer::table($resulttable), 'table-responsive mb-4');

echo $OUTPUT->heading(get_string('questionbreakdown', 'local_cefrplacement'), 3);

$detailtable = new html_table();
$detailtable->head = \local_cefrplacement\report_exporter::breakdown_headers();
$detailtable->data = [];

foreach ($breakdown->attempts as $attempt) {
    $cells = \local_cefrplacement\report_exporter::breakdown_row($attempt);
    $detailtable->data[] = array_map(static function($value) {
        return s((string)$value);
    }, $cells);
}

if (empty($detailtable->data)) {
    $cell = new html_table_cell(get_string('norecords', 'local_cefrplacement'));
    $cell->colspan = count($detailtable->head);
    $detailtable->data[] = [$cell];
}

echo html_writer::div(html_writer::table($detailtable), 'table-responsive');
echo $OUTPUT->footer();
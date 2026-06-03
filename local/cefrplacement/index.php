<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/cefrplacement:viewreport', $context);

$assessmentid = optional_param('assessmentid', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$search = trim(optional_param('q', '', PARAM_TEXT));
$statusfilter = optional_param('status', '', PARAM_ALPHANUMEXT);
$levelupfilter = optional_param('levelup', -1, PARAM_INT);
$sort = optional_param('sort', 'fullname', PARAM_ALPHANUMEXT);
$dir = strtolower(optional_param('dir', 'asc', PARAM_ALPHA)) === 'desc' ? 'desc' : 'asc';
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = min(100, max(10, optional_param('perpage', 20, PARAM_INT)));

$pageparams = [];
if ($assessmentid > 0) {
    $pageparams['assessmentid'] = $assessmentid;
}
if ($search !== '') {
    $pageparams['q'] = $search;
}
if ($statusfilter !== '') {
    $pageparams['status'] = $statusfilter;
}
if ($levelupfilter >= 0) {
    $pageparams['levelup'] = $levelupfilter;
}
$pageparams['sort'] = $sort;
$pageparams['dir'] = $dir;
$pageparams['perpage'] = $perpage;
$pageurl = new moodle_url('/local/cefrplacement/index.php', $pageparams);

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('report', 'local_cefrplacement'));
$PAGE->set_heading(get_string('report', 'local_cefrplacement'));

$quizzes = \local_cefrplacement\placement_service::get_configured_quizzes($assessmentid);
$activeassessment = $quizzes['assessment'] ?? null;
$activeassessmentid = $activeassessment ? (int)$activeassessment->id : 0;
$rows = \local_cefrplacement\placement_service::get_report_rows($activeassessmentid);
$summary = \local_cefrplacement\placement_service::get_summary($rows);
$filteredrows = local_cefrplacement_filter_report_rows($rows, $search, $statusfilter, $levelupfilter);
local_cefrplacement_sort_report_rows($filteredrows, $sort, $dir);
$totalfiltered = count($filteredrows);
$pagedrows = array_slice($filteredrows, $page * $perpage, $perpage);

if (in_array($download, ['xlsx', 'pdf'], true) && !empty($quizzes['placementquiz'])) {
    \local_cefrplacement\report_exporter::download_report($filteredrows, $download);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'local_cefrplacement'));
echo html_writer::div(get_string('integrationnote', 'local_cefrplacement'), 'alert alert-info');

$reportableassessments = \local_cefrplacement\assessment_repository::get_reportable_assessments();
if (!empty($reportableassessments)) {
    $options = [];
    foreach ($reportableassessments as $assessment) {
        $options[(int)$assessment->id] = format_string($assessment->displayname);
    }

    echo html_writer::start_tag('form', ['method' => 'get', 'action' => new moodle_url('/local/cefrplacement/index.php'), 'class' => 'mb-3']);
    echo html_writer::start_div('form-inline');
    echo html_writer::label(get_string('selectassessment', 'local_cefrplacement'), 'id_assessmentid', false, ['class' => 'mr-2']);
    echo html_writer::select($options, 'assessmentid', $activeassessmentid, false, ['id' => 'id_assessmentid', 'class' => 'custom-select mr-2', 'onchange' => 'this.form.submit()']);
    echo html_writer::tag('button', get_string('go'), ['type' => 'submit', 'class' => 'btn btn-secondary']);
    echo html_writer::end_div();
    echo html_writer::end_tag('form');
}

if (has_capability('local/cefrplacement:manageassessments', $context)) {
    $adminlinks = html_writer::link(
        new moodle_url('/local/cefrplacement/manage.php'),
        get_string('manageassessments', 'local_cefrplacement'),
        ['class' => 'btn btn-link pl-0 mr-2']
    );
    if ($activeassessmentid > 0) {
        $adminlinks .= html_writer::link(
            new moodle_url('/local/cefrspeakingeval/diagnostics.php', ['assessmentid' => $activeassessmentid]),
            get_string('diagnostics', 'local_cefrspeakingeval'),
            ['class' => 'btn btn-link pl-0']
        );
    }
    echo html_writer::div($adminlinks, 'mb-2');
}

if (empty($quizzes['placementid'])) {
    echo $OUTPUT->notification(get_string('notconfigured', 'local_cefrplacement'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

if (empty($quizzes['placementquiz'])) {
    echo $OUTPUT->notification(get_string('quiznotfound', 'local_cefrplacement', $quizzes['placementid']), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$cards = [];
$cards[] = html_writer::div(
    html_writer::tag('strong', get_string('summarytotal', 'local_cefrplacement')) .
    html_writer::div((string)$summary['total'], 'h3 mb-0'),
    'border rounded p-3 mb-3'
);
$cards[] = html_writer::div(
    html_writer::tag('strong', get_string('summarycomplete', 'local_cefrplacement')) .
    html_writer::div((string)$summary['complete'], 'h3 mb-0 text-success'),
    'border rounded p-3 mb-3'
);
$cards[] = html_writer::div(
    html_writer::tag('strong', get_string('summarypartial', 'local_cefrplacement')) .
    html_writer::div((string)$summary['partial'], 'h3 mb-0 text-warning'),
    'border rounded p-3 mb-3'
);
$cards[] = html_writer::div(
    html_writer::tag('strong', get_string('summaryfailed', 'local_cefrplacement')) .
    html_writer::div((string)$summary['failed'], 'h3 mb-0 text-danger'),
    'border rounded p-3 mb-3'
);
$cards[] = html_writer::div(
    html_writer::tag('strong', get_string('summarynotstarted', 'local_cefrplacement')) .
    html_writer::div((string)$summary['notstarted'], 'h3 mb-0 text-muted'),
    'border rounded p-3 mb-3'
);

echo html_writer::start_div('row');
foreach ($cards as $card) {
    echo html_writer::div($card, 'col-xl col-md-4');
}
echo html_writer::end_div();

$filterparams = ['assessmentid' => $activeassessmentid];
echo html_writer::start_tag('form', ['method' => 'get', 'action' => new moodle_url('/local/cefrplacement/index.php'), 'class' => 'mb-3 border rounded p-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assessmentid', 'value' => $activeassessmentid]);
echo html_writer::start_div('row align-items-end');
echo html_writer::start_div('col-md-3 mb-2');
echo html_writer::label(get_string('searchlearner', 'local_cefrplacement'), 'id_q');
echo html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'id' => 'id_q', 'value' => s($search), 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filterstatus', 'local_cefrplacement'), 'id_status');
echo html_writer::select([
    '' => get_string('all'),
    'complete' => get_string('status_complete', 'local_cefrplacement'),
    'partial' => get_string('status_partial', 'local_cefrplacement'),
    'failed' => get_string('status_failed', 'local_cefrplacement'),
    'pending' => get_string('status_pending', 'local_cefrplacement'),
    'notstarted' => get_string('status_notstarted', 'local_cefrplacement'),
], 'status', $statusfilter, false, ['id' => 'id_status', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filterlevelup', 'local_cefrplacement'), 'id_levelup');
echo html_writer::select([
    -1 => get_string('all'),
    1 => get_string('levelup_yes', 'local_cefrplacement'),
    0 => get_string('levelup_no', 'local_cefrplacement'),
], 'levelup', $levelupfilter, false, ['id' => 'id_levelup', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filtersort', 'local_cefrplacement'), 'id_sort');
echo html_writer::select([
    'fullname' => get_string('col_user', 'local_cefrplacement'),
    'email' => get_string('col_email', 'local_cefrplacement'),
    'listening' => get_string('col_listening', 'local_cefrplacement'),
    'speaking' => get_string('col_speaking', 'local_cefrplacement'),
    'total' => get_string('col_total', 'local_cefrplacement'),
    'cefr' => get_string('col_cefr', 'local_cefrplacement'),
    'status' => get_string('col_status', 'local_cefrplacement'),
    'levelup' => get_string('col_improvement', 'local_cefrplacement'),
], 'sort', $sort, false, ['id' => 'id_sort', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('sortdirection', 'local_cefrplacement'), 'id_dir');
echo html_writer::select(['asc' => get_string('ascending', 'local_cefrplacement'), 'desc' => get_string('descending', 'local_cefrplacement')], 'dir', $dir, false, ['id' => 'id_dir', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-1 mb-2');
echo html_writer::label(get_string('perpage', 'local_cefrplacement'), 'id_perpage');
echo html_writer::select([10 => '10', 20 => '20', 50 => '50', 100 => '100'], 'perpage', $perpage, false, ['id' => 'id_perpage', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-12 mb-2');
echo html_writer::tag('button', get_string('applyfilters', 'local_cefrplacement'), ['type' => 'submit', 'class' => 'btn btn-primary mr-2']);
echo html_writer::link(new moodle_url('/local/cefrplacement/index.php', $filterparams), get_string('clearfilters', 'local_cefrplacement'), ['class' => 'btn btn-link']);
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_tag('form');

$exportparams = $pageparams;
unset($exportparams['page']);
$exportbuttons = html_writer::link(
    new moodle_url('/local/cefrplacement/index.php', $exportparams + ['download' => 'xlsx']),
    get_string('exportxlsx', 'local_cefrplacement'),
    ['class' => 'btn btn-secondary mr-2 mb-3']
) . html_writer::link(
    new moodle_url('/local/cefrplacement/index.php', $exportparams + ['download' => 'pdf']),
    get_string('exportpdf', 'local_cefrplacement'),
    ['class' => 'btn btn-secondary mb-3']
);
echo html_writer::div($exportbuttons);

$table = new html_table();
$table->head = [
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
$table->data = [];

foreach ($pagedrows as $row) {
    $userparams = ['id' => $row->userid];
    if ($activeassessmentid > 0) {
        $userparams['assessmentid'] = $activeassessmentid;
    }
    $userurl = new moodle_url('/local/cefrplacement/user.php', $userparams);
    $table->data[] = [
        html_writer::link($userurl, s($row->fullname)),
        s($row->email),
        $row->listening === null ? '-' : sprintf('%.2f', $row->listening),
        $row->speaking === null ? '-' : sprintf('%.2f', $row->speaking),
        $row->total === null ? '-' : sprintf('%.2f', $row->total),
        s($row->cefr),
        s($row->previouscefr ?: '-'),
        !empty($row->levelup) ? get_string('levelup_yes', 'local_cefrplacement') : get_string('levelup_no', 'local_cefrplacement'),
        !empty($row->certificateeligible) ? get_string('yes') : get_string('no'),
        s($row->status),
        s($row->gap),
    ];
}

if (empty($table->data)) {
    $cell = new html_table_cell(get_string('norecords', 'local_cefrplacement'));
    $cell->colspan = count($table->head);
    $table->data[] = [$cell];
}

echo html_writer::div(get_string('filteredresultcount', 'local_cefrplacement', (object)['shown' => count($pagedrows), 'total' => $totalfiltered]), 'small text-muted mb-2');
echo html_writer::div(html_writer::table($table), 'table-responsive');
echo $OUTPUT->paging_bar($totalfiltered, $page, $perpage, new moodle_url('/local/cefrplacement/index.php', $pageparams));
echo $OUTPUT->footer();

/**
 * Filter report rows in memory for the server-rendered report view.
 *
 * @param array $rows
 * @param string $search
 * @param string $statusfilter
 * @param int $levelupfilter
 * @return array
 */
function local_cefrplacement_filter_report_rows(array $rows, string $search, string $statusfilter, int $levelupfilter): array {
    return array_values(array_filter($rows, static function($row) use ($search, $statusfilter, $levelupfilter): bool {
        if ($search !== '') {
            $haystack = \core_text::strtolower($row->fullname . ' ' . $row->email);
            if (strpos($haystack, \core_text::strtolower($search)) === false) {
                return false;
            }
        }

        if ($statusfilter !== '' && local_cefrplacement_row_status_key($row) !== $statusfilter) {
            return false;
        }

        if ($levelupfilter >= 0 && (int)($row->levelup ?? 0) !== $levelupfilter) {
            return false;
        }

        return true;
    }));
}

/**
 * Resolve a report row to the canonical status key used by the status filter.
 *
 * Rows backed by attempt diagnosis records already have resultstatus. Fallback rows
 * built from Moodle quiz grades only have the translated display label, so normalize
 * both sources here.
 *
 * @param object $row
 * @return string
 */
function local_cefrplacement_row_status_key(object $row): string {
    $resultstatus = (string)($row->resultstatus ?? '');
    if ($resultstatus !== '') {
        return $resultstatus;
    }

    $status = (string)($row->status ?? '');
    $map = [
        get_string('status_complete', 'local_cefrplacement') => 'complete',
        get_string('status_partial', 'local_cefrplacement') => 'partial',
        get_string('status_failed', 'local_cefrplacement') => 'failed',
        get_string('status_pending', 'local_cefrplacement') => 'pending',
        get_string('status_notstarted', 'local_cefrplacement') => 'notstarted',
    ];

    return $map[$status] ?? '';
}

/**
 * Sort report rows in memory.
 *
 * @param array $rows
 * @param string $sort
 * @param string $dir
 * @return void
 */
function local_cefrplacement_sort_report_rows(array &$rows, string $sort, string $dir): void {
    $allowed = ['fullname', 'email', 'listening', 'speaking', 'total', 'cefr', 'status', 'levelup'];
    if (!in_array($sort, $allowed, true)) {
        $sort = 'fullname';
    }

    usort($rows, static function($a, $b) use ($sort, $dir): int {
        $avalue = $a->{$sort} ?? null;
        $bvalue = $b->{$sort} ?? null;
        if (is_numeric($avalue) || is_numeric($bvalue)) {
            $cmp = ((float)($avalue ?? -INF)) <=> ((float)($bvalue ?? -INF));
        } else {
            $cmp = strcasecmp((string)$avalue, (string)$bvalue);
        }
        return $dir === 'desc' ? -$cmp : $cmp;
    });
}
<?php
require_once(__DIR__ . '/../../config.php');

require_login();
require_once($CFG->libdir . '/ddllib.php');

$context = context_system::instance();
require_capability('local/cefrspeakingeval:manage', $context);

$assessmentid = optional_param('assessmentid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$attemptid = optional_param('attemptid', 0, PARAM_INT);
$attemptsearch = trim(optional_param('attemptq', '', PARAM_TEXT));
$attemptstatus = optional_param('attemptstatus', '', PARAM_ALPHANUMEXT);
$attemptsort = optional_param('attemptsort', 'attemptid', PARAM_ALPHANUMEXT);
$attemptdir = strtolower(optional_param('attemptdir', 'desc', PARAM_ALPHA)) === 'asc' ? 'asc' : 'desc';
$attemptpage = max(0, optional_param('attemptpage', 0, PARAM_INT));
$attemptperpage = min(100, max(10, optional_param('attemptperpage', 20, PARAM_INT)));
$recordsearch = trim(optional_param('recordq', '', PARAM_TEXT));
$recordstatus = optional_param('recordstatus', '', PARAM_ALPHANUMEXT);
$recordsort = optional_param('recordsort', 'timemodified', PARAM_ALPHANUMEXT);
$recorddir = strtolower(optional_param('recorddir', 'desc', PARAM_ALPHA)) === 'asc' ? 'asc' : 'desc';
$recordpage = max(0, optional_param('recordpage', 0, PARAM_INT));
$recordperpage = min(100, max(10, optional_param('recordperpage', 20, PARAM_INT)));

$assessments = class_exists('\\local_cefrplacement\\assessment_repository')
    ? \local_cefrplacement\assessment_repository::get_all_assessments()
    : [];

$assessment = null;
if ($assessmentid > 0) {
    $assessment = \local_cefrplacement\assessment_repository::get_by_id($assessmentid);
} else if (class_exists('\\local_cefrplacement\\assessment_repository')) {
    $assessment = \local_cefrplacement\assessment_repository::get_first_autograde_assessment();
    if (!$assessment && !empty($assessments)) {
        $assessment = reset($assessments);
    }
}

$assessmentid = $assessment ? (int)$assessment->id : 0;
$pageparams = [];
if ($assessmentid > 0) {
    $pageparams['assessmentid'] = $assessmentid;
}
foreach ([
    'attemptq' => $attemptsearch,
    'attemptstatus' => $attemptstatus,
    'attemptsort' => $attemptsort,
    'attemptdir' => $attemptdir,
    'attemptperpage' => $attemptperpage,
    'attemptpage' => $attemptpage,
    'recordq' => $recordsearch,
    'recordstatus' => $recordstatus,
    'recordsort' => $recordsort,
    'recorddir' => $recorddir,
    'recordperpage' => $recordperpage,
    'recordpage' => $recordpage,
] as $key => $value) {
    if ($value !== '' && $value !== 0 && $value !== null) {
        $pageparams[$key] = $value;
    }
}
$pageurl = new moodle_url('/local/cefrspeakingeval/diagnostics.php', $pageparams);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('diagnostics', 'local_cefrspeakingeval'));
$PAGE->set_heading(get_string('diagnostics', 'local_cefrspeakingeval'));

$queue_attempt = static function(int $id): void {
    if ($id <= 0) {
        return;
    }
    $task = new \local_cefrspeakingeval\task\evaluate_attempt();
    $task->set_custom_data(['attemptid' => $id]);
    \core\task\manager::queue_adhoc_task($task, true);
};

$reset_attempt_records = static function(int $targetassessmentid, int $targetattemptid, bool $failedonly = false): void {
    global $DB;

    if ($targetassessmentid <= 0 || $targetattemptid <= 0 || !$DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_eval'))) {
        return;
    }

    $params = [
        'assessmentid' => $targetassessmentid,
        'attemptid' => $targetattemptid,
        'pending' => 'pending',
        'failed' => 'failed',
    ];
    $where = 'assessmentid = :assessmentid AND attemptid = :attemptid';
    if ($failedonly) {
        $where .= ' AND status = :failed';
    }
    $DB->execute("UPDATE {local_cefrplacement_eval}
                     SET status = :pending,
                         errormessage = NULL,
                         timemodified = " . time() . "
                   WHERE {$where}", $params);

    if ($DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_result'))) {
        $resultwhere = 'assessmentid = :assessmentid AND attemptid = :attemptid';
        if ($failedonly) {
            $resultwhere .= ' AND status = :failed';
        }
        $DB->execute("UPDATE {local_cefrplacement_result}
                         SET status = :pending,
                             errormessage = NULL,
                             timemodified = " . time() . "
                       WHERE {$resultwhere}", $params);
    }
};

$reset_assessment_records = static function(int $targetassessmentid, bool $failedonly = false): void {
    global $DB;

    if ($targetassessmentid <= 0 || !$DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_eval'))) {
        return;
    }

    $params = [
        'assessmentid' => $targetassessmentid,
        'pending' => 'pending',
        'failed' => 'failed',
    ];
    $where = 'assessmentid = :assessmentid';
    if ($failedonly) {
        $where .= ' AND status = :failed';
    }
    $DB->execute("UPDATE {local_cefrplacement_eval}
                     SET status = :pending,
                         errormessage = NULL,
                         timemodified = " . time() . "
                   WHERE {$where}", $params);

    if ($DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_result'))) {
        $resultwhere = 'assessmentid = :assessmentid';
        if ($failedonly) {
            $resultwhere .= ' AND status = :failed';
        }
        $DB->execute("UPDATE {local_cefrplacement_result}
                         SET status = :pending,
                             errormessage = NULL,
                             timemodified = " . time() . "
                       WHERE {$resultwhere}", $params);
    }
};
$finished_attempt_ids = static function(?object $activeassessment): array {
    global $DB;

    if (!$activeassessment) {
        return [];
    }

    return array_map('intval', array_keys($DB->get_records('quiz_attempts', [
        'quiz' => (int)$activeassessment->quizid,
        'state' => 'finished',
        'preview' => 0,
    ], 'id ASC', 'id')));
};

if ($action !== '' && confirm_sesskey()) {
    if (!$assessment) {
        redirect($pageurl, get_string('quiznotresolved', 'local_cefrspeakingeval'), null, \core\output\notification::NOTIFY_ERROR);
    }

    if ($action === 'queueattempt' && $attemptid > 0) {
        $queue_attempt($attemptid);
        redirect($pageurl, get_string('queuedattempt', 'local_cefrspeakingeval', $attemptid), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'retryattempt' && $attemptid > 0) {
        $reset_attempt_records($assessmentid, $attemptid, true);
        $queue_attempt($attemptid);
        redirect($pageurl, get_string('retriedattempt', 'local_cefrspeakingeval', $attemptid), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'reevaluateattempt' && $attemptid > 0) {
        $reset_attempt_records($assessmentid, $attemptid, false);
        $queue_attempt($attemptid);
        redirect($pageurl, get_string('reevaluatedattempt', 'local_cefrspeakingeval', $attemptid), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'queueassessment') {
        $attemptids = $finished_attempt_ids($assessment);
        foreach ($attemptids as $id) {
            $queue_attempt($id);
        }
        redirect($pageurl, get_string('queuedassessment', 'local_cefrspeakingeval', count($attemptids)), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'retryfailed') {
        $reset_assessment_records($assessmentid, true);
        $attemptids = $finished_attempt_ids($assessment);
        foreach ($attemptids as $id) {
            $queue_attempt($id);
        }
        redirect($pageurl, get_string('retriedfailed', 'local_cefrspeakingeval'), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'reevaluateassessment') {
        $reset_assessment_records($assessmentid, false);
        $attemptids = $finished_attempt_ids($assessment);
        foreach ($attemptids as $id) {
            $queue_attempt($id);
        }
        redirect($pageurl, get_string('reevaluatedassessment', 'local_cefrspeakingeval', count($attemptids)), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }
}

$actionlink = static function(string $label, string $action, array $params = [], string $class = 'btn btn-secondary btn-sm', string $confirm = '') use ($pageurl): string {
    $url = new moodle_url($pageurl, $params + [
        'action' => $action,
        'sesskey' => sesskey(),
    ]);
    $attrs = ['class' => $class];
    if ($confirm !== '') {
        $attrs['onclick'] = "return confirm('" . addslashes_js($confirm) . "');";
    }
    return html_writer::link($url, $label, $attrs);
};

$format_scores = static function(?string $criteriajson, $rawscore = null, $maxscore = null): string {
    $criteria = json_decode((string)$criteriajson, true);
    if (is_array($criteria) && !empty($criteria)) {
        $parts = [];
        foreach ($criteria as $name => $criterion) {
            if (!isset($criterion['score'], $criterion['max'])) {
                continue;
            }
            $parts[] = sprintf('%s %.1f/%.1f', ucwords(str_replace('_', ' ', (string)$name)),
                (float)$criterion['score'], (float)$criterion['max']);
        }
        return empty($parts) ? '-' : implode(', ', $parts);
    }

    if ($rawscore !== null && $maxscore !== null) {
        return sprintf('Total %.1f/%.1f', (float)$rawscore, (float)$maxscore);
    }

    return '-';
};

$detail_text = static function(object $record): string {
    $detail = trim((string)($record->errormessage ?? ''));
    if ($detail === '') {
        $detail = trim((string)($record->transcript ?? ''));
    }
    if ($detail === '') {
        $detail = trim((string)($record->inputtext ?? ''));
    }
    return $detail === '' ? '-' : shorten_text($detail, 260);
};
$health_badge = static function(string $status): string {
    $classes = [
        'ok' => 'badge badge-success',
        'warning' => 'badge badge-warning',
        'danger' => 'badge badge-danger',
        'info' => 'badge badge-info',
    ];
    $label = [
        'ok' => get_string('healthok', 'local_cefrspeakingeval'),
        'warning' => get_string('healthwarning', 'local_cefrspeakingeval'),
        'danger' => get_string('healthdanger', 'local_cefrspeakingeval'),
        'info' => get_string('healthinfo', 'local_cefrspeakingeval'),
    ][$status] ?? $status;
    return html_writer::span($label, $classes[$status] ?? 'badge badge-secondary');
};

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('diagnostics', 'local_cefrspeakingeval'));
echo html_writer::div(get_string('diagnosticsphase2help', 'local_cefrspeakingeval'), 'alert alert-info');

if (empty($assessments)) {
    echo $OUTPUT->notification(get_string('noassessmentsavailable', 'local_cefrspeakingeval'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$options = [];
foreach ($assessments as $item) {
    $options[(int)$item->id] = format_string(($item->name ?: $item->quizname) . ' (' . ($item->coursename ?? '') . ')');
}

echo html_writer::start_tag('form', ['method' => 'get', 'action' => new moodle_url('/local/cefrspeakingeval/diagnostics.php'), 'class' => 'mb-3']);
echo html_writer::start_div('form-inline');
echo html_writer::label(get_string('selectassessment', 'local_cefrspeakingeval'), 'id_assessmentid', false, ['class' => 'mr-2']);
echo html_writer::select($options, 'assessmentid', $assessmentid, false, ['id' => 'id_assessmentid', 'class' => 'custom-select mr-2', 'onchange' => 'this.form.submit()']);
echo html_writer::tag('button', get_string('go'), ['type' => 'submit', 'class' => 'btn btn-secondary']);
echo html_writer::end_div();
echo html_writer::end_tag('form');

$quiz = $assessment ? $DB->get_record('quiz', ['id' => (int)$assessment->quizid]) : null;
$configitems = [
    get_string('assessment', 'local_cefrspeakingeval') => $assessment ? format_string($assessment->name) : '-',
    get_string('quizname', 'local_cefrspeakingeval') => $quiz ? format_string($quiz->name) : '-',
    get_string('resolvedquizid', 'local_cefrspeakingeval') => $assessment ? (int)$assessment->quizid : '-',
    get_string('autograde', 'local_cefrspeakingeval') => !empty($assessment->autograde) ? 'Yes' : 'No',
    get_string('sttbackend', 'local_cefrspeakingeval') => get_config('local_cefrspeakingeval', 'sttbackend') ?: 'huggingfaceapi',
    get_string('huggingfaceapitoken', 'local_cefrspeakingeval') => get_config('local_cefrspeakingeval', 'huggingfaceapitoken') ? 'Set' : 'Not set',
    get_string('sttmodel', 'local_cefrspeakingeval') => preg_match('/^gpt-/i', (string)get_config('local_cefrspeakingeval', 'sttmodel'))
        ? 'openai/whisper-large-v3'
        : (get_config('local_cefrspeakingeval', 'sttmodel') ?: 'openai/whisper-large-v3'),
    get_string('pythonpath', 'local_cefrspeakingeval') => get_config('local_cefrspeakingeval', 'pythonpath') ?: '/usr/bin/python3',
];

$configtable = new html_table();
$configtable->head = [get_string('setting', 'local_cefrspeakingeval'), get_string('value', 'local_cefrspeakingeval')];
$configtable->data = [];
foreach ($configitems as $label => $value) {
    $configtable->data[] = [s($label), s((string)$value)];
}
echo html_writer::div(html_writer::table($configtable), 'table-responsive');

if (!$assessment || !$quiz) {
    echo $OUTPUT->notification(get_string('quiznotresolved', 'local_cefrspeakingeval'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$hasevaltable = $DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_eval'));
$hasmaptable = $DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_qmap'));
if (!$hasevaltable || !$hasmaptable) {
    echo $OUTPUT->notification(get_string('phase2tablesmissing', 'local_cefrspeakingeval'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

$healthchecks = [];
$requiredmarkeritems = [];
$recordrtccount = 0;
$mappingcount = 0;
$markerrequiredskills = ['shortanswer', 'longanswer', 'recordrtc_listening'];
$recordrtcskills = ['recordrtc_listening', 'recordrtc_speaking', 'fixed_text_speaking'];
$mappings = class_exists('\\local_cefrplacement\\question_map_repository')
    ? \local_cefrplacement\question_map_repository::get_mappings($assessmentid)
    : [];
foreach ($mappings as $mapping) {
    if (empty($mapping->enabled)) {
        continue;
    }
    $mappingcount++;
    if (in_array((string)$mapping->skilltype, $recordrtcskills, true)) {
        $recordrtccount++;
    }
    if (in_array((string)$mapping->skilltype, $markerrequiredskills, true) &&
            trim((string)$mapping->expectedanswerjson) === '' && trim((string)$mapping->contentmarkersjson) === '') {
        $requiredmarkeritems[] = 'slot ' . (int)$mapping->slot . ' (' . $mapping->section . ' / ' . $mapping->skilltype . ')';
    }
}

$healthchecks[] = (object)[
    'item' => get_string('healthmappedquestions', 'local_cefrspeakingeval'),
    'status' => $mappingcount > 0 ? 'ok' : 'danger',
    'detail' => $mappingcount > 0 ? get_string('healthmappedquestions_detail', 'local_cefrspeakingeval', $mappingcount) : get_string('healthmappedquestions_missing', 'local_cefrspeakingeval'),
];

$healthchecks[] = (object)[
    'item' => get_string('healthmarkers', 'local_cefrspeakingeval'),
    'status' => empty($requiredmarkeritems) ? 'ok' : 'warning',
    'detail' => empty($requiredmarkeritems)
        ? get_string('healthmarkers_ok', 'local_cefrspeakingeval')
        : get_string('healthmarkers_missing', 'local_cefrspeakingeval', implode(', ', $requiredmarkeritems)),
];

$backend = trim((string)get_config('local_cefrspeakingeval', 'sttbackend')) ?: 'huggingfaceapi';
if ($recordrtccount === 0) {
    $healthchecks[] = (object)[
        'item' => get_string('healthstt', 'local_cefrspeakingeval'),
        'status' => 'info',
        'detail' => get_string('healthstt_notrequired', 'local_cefrspeakingeval'),
    ];
} else if ($backend === 'localwhisper') {
    $python = trim((string)get_config('local_cefrspeakingeval', 'pythonpath')) ?: '/usr/bin/python3';
    $script = trim((string)get_config('local_cefrspeakingeval', 'whisperscriptpath')) ?: $CFG->dirroot . '/local/cefrspeakingeval/scripts/transcribe_whisper.py';
    $ok = is_readable($python) && is_executable($python) && is_readable($script);
    $healthchecks[] = (object)[
        'item' => get_string('healthstt', 'local_cefrspeakingeval'),
        'status' => $ok ? 'ok' : 'danger',
        'detail' => get_string('healthstt_local', 'local_cefrspeakingeval', (object)[
            'count' => $recordrtccount,
            'python' => $python,
            'script' => $script,
            'pythonstatus' => is_readable($python) && is_executable($python) ? 'OK' : 'NOT READY',
            'scriptstatus' => is_readable($script) ? 'OK' : 'NOT READY',
        ]),
    ];
} else {
    $token = trim((string)get_config('local_cefrspeakingeval', 'huggingfaceapitoken'));
    $healthchecks[] = (object)[
        'item' => get_string('healthstt', 'local_cefrspeakingeval'),
        'status' => $token !== '' ? 'ok' : 'warning',
        'detail' => $token !== ''
            ? get_string('healthstt_hf_ok', 'local_cefrspeakingeval', $recordrtccount)
            : get_string('healthstt_hf_missingtoken', 'local_cefrspeakingeval', $recordrtccount),
    ];
}

$failedcount = (int)$DB->count_records('local_cefrplacement_eval', ['assessmentid' => $assessmentid, 'status' => 'failed']);
$pendingcount = (int)$DB->count_records('local_cefrplacement_eval', ['assessmentid' => $assessmentid, 'status' => 'pending']);
$queuedcount = (int)$DB->count_records('task_adhoc', ['classname' => '\\local_cefrspeakingeval\\task\\evaluate_attempt']);
$healthchecks[] = (object)[
    'item' => get_string('healthrecords', 'local_cefrspeakingeval'),
    'status' => $failedcount > 0 ? 'warning' : 'ok',
    'detail' => get_string('healthrecords_detail', 'local_cefrspeakingeval', (object)['failed' => $failedcount, 'pending' => $pendingcount, 'queued' => $queuedcount]),
];

$healthtable = new html_table();
$healthtable->head = [get_string('healthitem', 'local_cefrspeakingeval'), get_string('healthstatus', 'local_cefrspeakingeval'), get_string('healthdetail', 'local_cefrspeakingeval')];
$healthtable->data = [];
foreach ($healthchecks as $check) {
    $healthtable->data[] = [s($check->item), $health_badge($check->status), s($check->detail)];
}
echo $OUTPUT->heading(get_string('healthchecks', 'local_cefrspeakingeval'), 3);
echo html_writer::div(html_writer::table($healthtable), 'table-responsive');

$buttons = [];
$buttons[] = $actionlink(get_string('queueassessmentbutton', 'local_cefrspeakingeval'), 'queueassessment', [], 'btn btn-primary btn-sm');
$buttons[] = $actionlink(get_string('retryfailedbutton', 'local_cefrspeakingeval'), 'retryfailed', [], 'btn btn-warning btn-sm');
$buttons[] = $actionlink(get_string('reevaluateassessmentbutton', 'local_cefrspeakingeval'), 'reevaluateassessment', [], 'btn btn-danger btn-sm', get_string('confirmreevaluateassessment', 'local_cefrspeakingeval'));
$buttons[] = html_writer::link(new moodle_url('/local/cefrplacement/index.php', ['assessmentid' => $assessmentid]), get_string('viewreport', 'local_cefrspeakingeval'), ['class' => 'btn btn-outline-secondary btn-sm']);
$buttons[] = html_writer::link(new moodle_url('/local/cefrplacement/configure.php', ['assessmentid' => $assessmentid]), get_string('configurequestions', 'local_cefrspeakingeval'), ['class' => 'btn btn-outline-secondary btn-sm']);
echo html_writer::div(implode(' ', $buttons), 'mb-3');

$hasresulttable = $DB->get_manager()->table_exists(new xmldb_table('local_cefrplacement_result'));
$resultselect = $hasresulttable ? "r.status AS resultstatus,
           r.attempttype,
           r.cefr,
           r.previouscefr,
           r.levelup,
           r.certificateeligible" : "NULL AS resultstatus,
           NULL AS attempttype,
           NULL AS cefr,
           NULL AS previouscefr,
           0 AS levelup,
           0 AS certificateeligible";
$resultjoin = $hasresulttable ? " LEFT JOIN {local_cefrplacement_result} r
        ON r.assessmentid = :resultassessmentid
       AND r.attemptid = qa.id" : '';
$resultgroup = $hasresulttable ? ", r.status, r.attempttype, r.cefr, r.previouscefr,
           r.levelup, r.certificateeligible" : '';
$attemptparams = [
    'mapassessmentid' => $assessmentid,
    'evalassessmentid' => $assessmentid,
    'quizid' => (int)$assessment->quizid,
];
if ($hasresulttable) {
    $attemptparams['resultassessmentid'] = $assessmentid;
}

$attempts = $DB->get_records_sql("SELECT qa.id,
           qa.userid,
           qa.attempt,
           qa.state,
           qa.preview,
           qa.sumgrades,
           qa.timefinish,
           u.firstname,
           u.lastname,
           u.email,
           COUNT(m.id) AS mappedquestions,
           SUM(CASE WHEN m.skilltype IN ('shortanswer', 'longanswer', 'recordrtc_listening', 'recordrtc_speaking', 'fixed_text_speaking') THEN 1 ELSE 0 END) AS aiquestions,
           COUNT(e.id) AS evaluationrecords,
           SUM(CASE WHEN e.status = 'graded' THEN 1 ELSE 0 END) AS gradedrecords,
           SUM(CASE WHEN e.status = 'failed' THEN 1 ELSE 0 END) AS failedrecords,
           SUM(CASE WHEN e.status IS NULL OR e.status NOT IN ('graded', 'failed') THEN 1 ELSE 0 END) AS pendingrecords,
           {$resultselect}
      FROM {quiz_attempts} qa
      JOIN {user} u ON u.id = qa.userid
 LEFT JOIN {question_attempts} qatt ON qatt.questionusageid = qa.uniqueid
 LEFT JOIN {local_cefrplacement_qmap} m
        ON m.assessmentid = :mapassessmentid
       AND m.slot = qatt.slot
       AND m.enabled = 1
 LEFT JOIN {local_cefrplacement_eval} e
        ON e.assessmentid = :evalassessmentid
       AND e.attemptid = qa.id
       AND e.slot = qatt.slot
{$resultjoin}
     WHERE qa.quiz = :quizid
       AND qa.preview = 0
  GROUP BY qa.id, qa.userid, qa.attempt, qa.state, qa.preview, qa.sumgrades, qa.timefinish,
           u.firstname, u.lastname, u.email{$resultgroup}
  ORDER BY qa.id DESC", $attemptparams);
$attempts = array_values($attempts);
$attempts = local_cefrspeakingeval_filter_attempt_rows($attempts, $attemptsearch, $attemptstatus);
local_cefrspeakingeval_sort_attempt_rows($attempts, $attemptsort, $attemptdir);
$totalattempts = count($attempts);
$pagedattempts = array_slice($attempts, $attemptpage * $attemptperpage, $attemptperpage);

echo $OUTPUT->heading(get_string('attempts', 'local_cefrspeakingeval'), 3);
echo html_writer::start_tag('form', ['method' => 'get', 'action' => new moodle_url('/local/cefrspeakingeval/diagnostics.php'), 'class' => 'mb-3 border rounded p-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assessmentid', 'value' => $assessmentid]);
echo html_writer::start_div('row align-items-end');
echo html_writer::start_div('col-md-3 mb-2');
echo html_writer::label(get_string('searchattempts', 'local_cefrspeakingeval'), 'id_attemptq');
echo html_writer::empty_tag('input', ['type' => 'search', 'name' => 'attemptq', 'id' => 'id_attemptq', 'value' => s($attemptsearch), 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filterattemptstatus', 'local_cefrspeakingeval'), 'id_attemptstatus');
echo html_writer::select(local_cefrspeakingeval_attempt_status_options(), 'attemptstatus', $attemptstatus, false, ['id' => 'id_attemptstatus', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filtersort', 'local_cefrspeakingeval'), 'id_attemptsort');
echo html_writer::select(local_cefrspeakingeval_attempt_sort_options(), 'attemptsort', $attemptsort, false, ['id' => 'id_attemptsort', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('sortdirection', 'local_cefrspeakingeval'), 'id_attemptdir');
echo html_writer::select(['asc' => get_string('ascending', 'local_cefrspeakingeval'), 'desc' => get_string('descending', 'local_cefrspeakingeval')], 'attemptdir', $attemptdir, false, ['id' => 'id_attemptdir', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('perpage', 'local_cefrspeakingeval'), 'id_attemptperpage');
echo html_writer::select([10 => '10', 20 => '20', 50 => '50', 100 => '100'], 'attemptperpage', $attemptperpage, false, ['id' => 'id_attemptperpage', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-1 mb-2');
echo html_writer::tag('button', get_string('applyfilters', 'local_cefrspeakingeval'), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::link(new moodle_url('/local/cefrspeakingeval/diagnostics.php', ['assessmentid' => $assessmentid]), get_string('clearfilters', 'local_cefrspeakingeval'), ['class' => 'btn btn-link pl-0']);
echo html_writer::end_tag('form');

$attempttable = new html_table();
$attempttable->head = ['Attempt', 'User', 'State', 'Mapped Qs', 'AI Qs', 'Eval records', 'Graded', 'Failed', 'Pending', 'Result status', 'CEFR', 'Previous CEFR', 'Level up', 'Certificate', 'Actions'];
$attempttable->data = [];
foreach ($pagedattempts as $attempt) {
    $attempturl = new moodle_url('/mod/quiz/review.php', ['attempt' => $attempt->id]);
    $actions = '-';
    if ($attempt->state === 'finished') {
        $links = [];
        $links[] = $actionlink(get_string('queueattemptbutton', 'local_cefrspeakingeval'), 'queueattempt', ['attemptid' => (int)$attempt->id], 'btn btn-outline-primary btn-sm');
        if ((int)$attempt->failedrecords > 0) {
            $links[] = $actionlink(get_string('retryfailedshort', 'local_cefrspeakingeval'), 'retryattempt', ['attemptid' => (int)$attempt->id], 'btn btn-outline-warning btn-sm');
        }
        $links[] = $actionlink(get_string('reevaluateshort', 'local_cefrspeakingeval'), 'reevaluateattempt', ['attemptid' => (int)$attempt->id], 'btn btn-outline-danger btn-sm', get_string('confirmreevaluateattempt', 'local_cefrspeakingeval'));
        $links[] = html_writer::link(new moodle_url('/local/cefrplacement/user.php', ['id' => (int)$attempt->userid, 'assessmentid' => $assessmentid]), get_string('learnerreport', 'local_cefrspeakingeval'), ['class' => 'btn btn-link btn-sm']);
        $actions = html_writer::div(implode(' ', $links), 'd-flex flex-wrap align-items-center', ['style' => 'gap: .25rem;']);
    }

    $attempttable->data[] = [
        html_writer::link($attempturl, '#' . (int)$attempt->id),
        s(fullname($attempt) . ' (' . $attempt->email . ')'),
        s($attempt->state),
        (int)$attempt->mappedquestions,
        (int)$attempt->aiquestions,
        (int)$attempt->evaluationrecords,
        (int)$attempt->gradedrecords,
        (int)$attempt->failedrecords,
        (int)$attempt->pendingrecords,
        s($attempt->resultstatus ?: '-'),
        s($attempt->cefr ?: '-'),
        s($attempt->previouscefr ?: '-'),
        !empty($attempt->levelup) ? get_string('yes') : get_string('no'),
        !empty($attempt->certificateeligible) ? get_string('yes') : get_string('no'),
        $actions,
    ];
}
if (empty($attempttable->data)) {
    $cell = new html_table_cell(get_string('norecords', 'local_cefrspeakingeval'));
    $cell->colspan = count($attempttable->head);
    $attempttable->data[] = [$cell];
}
echo html_writer::div(get_string('filteredattemptcount', 'local_cefrspeakingeval', (object)['shown' => count($pagedattempts), 'total' => $totalattempts]), 'small text-muted mb-2');
echo html_writer::div(html_writer::table($attempttable), 'table-responsive');
$attemptpagingparams = $pageparams;
unset($attemptpagingparams['attemptpage']);
$attemptpagingurl = new moodle_url('/local/cefrspeakingeval/diagnostics.php', $attemptpagingparams);
echo $OUTPUT->paging_bar($totalattempts, $attemptpage, $attemptperpage, $attemptpagingurl, 'attemptpage');

$records = $DB->get_records_sql("SELECT e.*, u.firstname, u.lastname, u.email, q.name AS questionname,
           COALESCE(m.section, e.section) AS mappedsection,
           COALESCE(m.skilltype, e.skilltype) AS mappedskilltype
      FROM {local_cefrplacement_eval} e
      JOIN {user} u ON u.id = e.userid
 LEFT JOIN {question} q ON q.id = e.questionid
 LEFT JOIN {local_cefrplacement_qmap} m
        ON m.assessmentid = e.assessmentid
       AND m.slot = e.slot
     WHERE e.assessmentid = :assessmentid
  ORDER BY e.timemodified DESC, e.id DESC", ['assessmentid' => $assessmentid]);
$records = array_values($records);
$records = local_cefrspeakingeval_filter_evaluation_rows($records, $recordsearch, $recordstatus);
local_cefrspeakingeval_sort_evaluation_rows($records, $recordsort, $recorddir);
$totalrecords = count($records);
$pagedrecords = array_slice($records, $recordpage * $recordperpage, $recordperpage);

echo $OUTPUT->heading(get_string('phase2records', 'local_cefrspeakingeval'), 3);
echo html_writer::start_tag('form', ['method' => 'get', 'action' => new moodle_url('/local/cefrspeakingeval/diagnostics.php'), 'class' => 'mb-3 border rounded p-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assessmentid', 'value' => $assessmentid]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'attemptq', 'value' => s($attemptsearch)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'attemptstatus', 'value' => s($attemptstatus)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'attemptsort', 'value' => s($attemptsort)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'attemptdir', 'value' => s($attemptdir)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'attemptperpage', 'value' => $attemptperpage]);
echo html_writer::start_div('row align-items-end');
echo html_writer::start_div('col-md-3 mb-2');
echo html_writer::label(get_string('searchevaluations', 'local_cefrspeakingeval'), 'id_recordq');
echo html_writer::empty_tag('input', ['type' => 'search', 'name' => 'recordq', 'id' => 'id_recordq', 'value' => s($recordsearch), 'class' => 'form-control']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filterrecordstatus', 'local_cefrspeakingeval'), 'id_recordstatus');
echo html_writer::select(local_cefrspeakingeval_record_status_options(), 'recordstatus', $recordstatus, false, ['id' => 'id_recordstatus', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('filtersort', 'local_cefrspeakingeval'), 'id_recordsort');
echo html_writer::select(local_cefrspeakingeval_record_sort_options(), 'recordsort', $recordsort, false, ['id' => 'id_recordsort', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('sortdirection', 'local_cefrspeakingeval'), 'id_recorddir');
echo html_writer::select(['asc' => get_string('ascending', 'local_cefrspeakingeval'), 'desc' => get_string('descending', 'local_cefrspeakingeval')], 'recorddir', $recorddir, false, ['id' => 'id_recorddir', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-2 mb-2');
echo html_writer::label(get_string('perpage', 'local_cefrspeakingeval'), 'id_recordperpage');
echo html_writer::select([10 => '10', 20 => '20', 50 => '50', 100 => '100'], 'recordperpage', $recordperpage, false, ['id' => 'id_recordperpage', 'class' => 'custom-select']);
echo html_writer::end_div();
echo html_writer::start_div('col-md-1 mb-2');
echo html_writer::tag('button', get_string('applyfilters', 'local_cefrspeakingeval'), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::link(new moodle_url('/local/cefrspeakingeval/diagnostics.php', ['assessmentid' => $assessmentid]), get_string('clearfilters', 'local_cefrspeakingeval'), ['class' => 'btn btn-link pl-0']);
echo html_writer::end_tag('form');

if (!$pagedrecords) {
    echo $OUTPUT->notification(get_string('noevaluationrecords', 'local_cefrspeakingeval'), 'notifymessage');
} else {
    $recordtable = new html_table();
    $recordtable->head = ['Attempt', 'Slot', 'User', 'Question', 'Section / Skill', 'Status', 'Mark', 'Scores', 'Transcript / Error'];
    $recordtable->data = [];
    foreach ($pagedrecords as $record) {
        $statusclass = $record->status === 'failed' ? 'badge badge-danger' : ($record->status === 'graded' ? 'badge badge-success' : 'badge badge-secondary');
        $recordtable->data[] = [
            (int)$record->attemptid,
            (int)$record->slot,
            s(fullname($record) . ' (' . $record->email . ')'),
            s((string)$record->questionname),
            s((string)$record->mappedsection . ' / ' . (string)$record->mappedskilltype),
            html_writer::span(s($record->status), $statusclass),
            $record->normalizedmark === null ? '-' : sprintf('%.2f', $record->normalizedmark),
            s($format_scores($record->criteriajson, $record->score, $record->maxscore)),
            s($detail_text($record)),
        ];
    }
    echo html_writer::div(get_string('filteredevaluationcount', 'local_cefrspeakingeval', (object)['shown' => count($pagedrecords), 'total' => $totalrecords]), 'small text-muted mb-2');
    echo html_writer::div(html_writer::table($recordtable), 'table-responsive');
}
$recordpagingparams = $pageparams;
unset($recordpagingparams['recordpage']);
$recordpagingurl = new moodle_url('/local/cefrspeakingeval/diagnostics.php', $recordpagingparams);
echo $OUTPUT->paging_bar($totalrecords, $recordpage, $recordperpage, $recordpagingurl, 'recordpage');

$tasks = $DB->get_records_sql("SELECT id, classname, nextruntime, faildelay, customdata
      FROM {task_adhoc}
     WHERE classname = :classname
  ORDER BY id DESC", ['classname' => '\\local_cefrspeakingeval\\task\\evaluate_attempt']);

echo $OUTPUT->heading(get_string('queuedtasks', 'local_cefrspeakingeval'), 3);
if (!$tasks) {
    echo html_writer::div(get_string('noqueuedtasks', 'local_cefrspeakingeval'), 'alert alert-info');
} else {
    $tasktable = new html_table();
    $tasktable->head = ['Task ID', 'Next run', 'Fail delay', 'Custom data'];
    $tasktable->data = [];
    foreach ($tasks as $task) {
        $tasktable->data[] = [(int)$task->id, userdate($task->nextruntime), (int)$task->faildelay, s($task->customdata)];
    }
    echo html_writer::div(html_writer::table($tasktable), 'table-responsive');
}


echo $OUTPUT->footer();

/**
 * Attempt status filter options for the diagnostics page.
 *
 * @return array
 */
function local_cefrspeakingeval_attempt_status_options(): array {
    return [
        '' => get_string('allstatuses', 'local_cefrspeakingeval'),
        'finished' => get_string('attemptstate_finished', 'local_cefrspeakingeval'),
        'inprogress' => get_string('attemptstate_inprogress', 'local_cefrspeakingeval'),
        'complete' => get_string('resultstatus_complete', 'local_cefrplacement'),
        'partial' => get_string('resultstatus_partial', 'local_cefrplacement'),
        'failed' => get_string('resultstatus_failed', 'local_cefrplacement'),
        'pending' => get_string('resultstatus_pending', 'local_cefrplacement'),
        'levelup' => get_string('levelup_yes', 'local_cefrplacement'),
        'certificate' => get_string('certificateeligible', 'local_cefrspeakingeval'),
    ];
}

/**
 * Attempt sort options for the diagnostics page.
 *
 * @return array
 */
function local_cefrspeakingeval_attempt_sort_options(): array {
    return [
        'attemptid' => get_string('attemptid', 'local_cefrspeakingeval'),
        'user' => get_string('user'),
        'state' => get_string('state', 'local_cefrspeakingeval'),
        'mappedquestions' => get_string('mappedquestions', 'local_cefrspeakingeval'),
        'aiquestions' => get_string('aiquestions', 'local_cefrspeakingeval'),
        'evaluationrecords' => get_string('evaluationrecords', 'local_cefrspeakingeval'),
        'gradedrecords' => get_string('gradedrecords', 'local_cefrspeakingeval'),
        'failedrecords' => get_string('failedrecords', 'local_cefrspeakingeval'),
        'pendingrecords' => get_string('pendingrecords', 'local_cefrspeakingeval'),
        'resultstatus' => get_string('col_resultstatus', 'local_cefrplacement'),
        'cefr' => get_string('col_cefr', 'local_cefrplacement'),
        'levelup' => get_string('col_improvement', 'local_cefrplacement'),
    ];
}

/**
 * Evaluation record status filter options.
 *
 * @return array
 */
function local_cefrspeakingeval_record_status_options(): array {
    return [
        '' => get_string('allstatuses', 'local_cefrspeakingeval'),
        'pending' => get_string('status_pending', 'local_cefrplacement'),
        'processing' => get_string('status_processing', 'local_cefrspeakingeval'),
        'transcribed' => get_string('status_transcribed', 'local_cefrspeakingeval'),
        'evaluated' => get_string('status_evaluated', 'local_cefrspeakingeval'),
        'graded' => get_string('status_graded', 'local_cefrspeakingeval'),
        'failed' => get_string('status_failed', 'local_cefrplacement'),
    ];
}

/**
 * Evaluation record sort options.
 *
 * @return array
 */
function local_cefrspeakingeval_record_sort_options(): array {
    return [
        'timemodified' => get_string('lastmodified'),
        'attemptid' => get_string('attemptid', 'local_cefrspeakingeval'),
        'slot' => get_string('slot', 'local_cefrspeakingeval'),
        'user' => get_string('user'),
        'question' => get_string('question'),
        'section' => get_string('section', 'local_cefrspeakingeval'),
        'status' => get_string('status'),
        'mark' => get_string('mark', 'local_cefrspeakingeval'),
    ];
}

/**
 * Filter attempt rows by learner text and status/result flags.
 *
 * @param array $attempts
 * @param string $search
 * @param string $status
 * @return array
 */
function local_cefrspeakingeval_filter_attempt_rows(array $attempts, string $search, string $status): array {
    $search = core_text::strtolower(trim($search));
    return array_values(array_filter($attempts, static function($attempt) use ($search, $status): bool {
        if ($search !== '') {
            $haystack = core_text::strtolower((string)$attempt->id . ' ' . fullname($attempt) . ' ' . $attempt->email);
            if (strpos($haystack, $search) === false) {
                return false;
            }
        }

        if ($status === '') {
            return true;
        }
        if (in_array($status, ['finished', 'inprogress', 'overdue', 'abandoned'], true)) {
            return (string)$attempt->state === $status;
        }
        if ($status === 'levelup') {
            return !empty($attempt->levelup);
        }
        if ($status === 'certificate') {
            return !empty($attempt->certificateeligible);
        }
        return (string)($attempt->resultstatus ?? '') === $status;
    }));
}

/**
 * Sort attempt rows in memory.
 *
 * @param array $attempts
 * @param string $sort
 * @param string $dir
 * @return void
 */
function local_cefrspeakingeval_sort_attempt_rows(array &$attempts, string $sort, string $dir): void {
    $allowed = array_keys(local_cefrspeakingeval_attempt_sort_options());
    if (!in_array($sort, $allowed, true)) {
        $sort = 'attemptid';
    }
    usort($attempts, static function($a, $b) use ($sort, $dir): int {
        switch ($sort) {
            case 'attemptid':
                $cmp = (int)$a->id <=> (int)$b->id;
                break;
            case 'user':
                $cmp = strcasecmp(fullname($a), fullname($b));
                break;
            case 'levelup':
                $cmp = (int)$a->levelup <=> (int)$b->levelup;
                break;
            default:
                $avalue = $a->{$sort} ?? '';
                $bvalue = $b->{$sort} ?? '';
                $cmp = (is_numeric($avalue) || is_numeric($bvalue))
                    ? ((float)$avalue <=> (float)$bvalue)
                    : strcasecmp((string)$avalue, (string)$bvalue);
        }
        return $dir === 'asc' ? $cmp : -$cmp;
    });
}

/**
 * Filter evaluation records by text and status.
 *
 * @param array $records
 * @param string $search
 * @param string $status
 * @return array
 */
function local_cefrspeakingeval_filter_evaluation_rows(array $records, string $search, string $status): array {
    $search = core_text::strtolower(trim($search));
    return array_values(array_filter($records, static function($record) use ($search, $status): bool {
        if ($status !== '' && (string)$record->status !== $status) {
            return false;
        }
        if ($search === '') {
            return true;
        }
        $detail = implode(' ', [
            (string)$record->attemptid,
            (string)$record->slot,
            fullname($record),
            (string)$record->email,
            (string)$record->questionname,
            (string)$record->mappedsection,
            (string)$record->mappedskilltype,
            (string)$record->transcript,
            (string)$record->inputtext,
            (string)$record->errormessage,
        ]);
        return strpos(core_text::strtolower($detail), $search) !== false;
    }));
}

/**
 * Sort evaluation rows in memory.
 *
 * @param array $records
 * @param string $sort
 * @param string $dir
 * @return void
 */
function local_cefrspeakingeval_sort_evaluation_rows(array &$records, string $sort, string $dir): void {
    $allowed = array_keys(local_cefrspeakingeval_record_sort_options());
    if (!in_array($sort, $allowed, true)) {
        $sort = 'timemodified';
    }
    usort($records, static function($a, $b) use ($sort, $dir): int {
        switch ($sort) {
            case 'attemptid':
                $cmp = (int)$a->attemptid <=> (int)$b->attemptid;
                break;
            case 'slot':
                $cmp = (int)$a->slot <=> (int)$b->slot;
                break;
            case 'user':
                $cmp = strcasecmp(fullname($a), fullname($b));
                break;
            case 'question':
                $cmp = strcasecmp((string)$a->questionname, (string)$b->questionname);
                break;
            case 'section':
                $cmp = strcasecmp((string)$a->mappedsection . ' ' . (string)$a->mappedskilltype,
                    (string)$b->mappedsection . ' ' . (string)$b->mappedskilltype);
                break;
            case 'status':
                $cmp = strcasecmp((string)$a->status, (string)$b->status);
                break;
            case 'mark':
                $cmp = (float)($a->normalizedmark ?? -1) <=> (float)($b->normalizedmark ?? -1);
                break;
            case 'timemodified':
            default:
                $cmp = (int)$a->timemodified <=> (int)$b->timemodified;
                break;
        }
        return $dir === 'asc' ? $cmp : -$cmp;
    });
}

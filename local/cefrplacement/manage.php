<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/cefrplacement:manageassessments', $context);

$categoryid = optional_param('categoryid', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$selectedquizid = optional_param('quizid', 0, PARAM_INT);
$pageurl = new moodle_url('/local/cefrplacement/manage.php');
$PAGE->set_url($pageurl, [
    'categoryid' => $categoryid,
    'courseid' => $courseid,
    'quizid' => $selectedquizid,
]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('manageassessments', 'local_cefrplacement'));
$PAGE->set_heading(get_string('manageassessments', 'local_cefrplacement'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);

    if ($action === 'enable') {
        $quizid = required_param('quizid', PARAM_INT);
        $assessment = \local_cefrplacement\assessment_repository::create_or_enable_for_quiz($quizid);
        if (class_exists('\\local_cefrplacement\\question_map_repository')) {
            \local_cefrplacement\question_map_repository::ensure_defaults((int)$assessment->id);
        }

        $redirectparams = [];
        $postcategoryid = optional_param('categoryid', 0, PARAM_INT);
        $postcourseid = optional_param('courseid', 0, PARAM_INT);
        if ($postcategoryid > 0) {
            $redirectparams['categoryid'] = $postcategoryid;
        }
        if ($postcourseid > 0) {
            $redirectparams['courseid'] = $postcourseid;
        }

        redirect(new moodle_url('/local/cefrplacement/manage.php', $redirectparams),
            get_string('assessmentenabled', 'local_cefrplacement'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    if ($action === 'disable') {
        $assessmentid = required_param('assessmentid', PARAM_INT);
        \local_cefrplacement\assessment_repository::disable_assessment($assessmentid);
        redirect($pageurl, get_string('assessmentdisabled', 'local_cefrplacement'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($action === 'update') {
        $assessmentid = required_param('assessmentid', PARAM_INT);
        \local_cefrplacement\assessment_repository::update_assessment($assessmentid, [
            'name' => optional_param('name', '', PARAM_TEXT),
            'enabled' => optional_param('enabled', 0, PARAM_BOOL),
            'autograde' => optional_param('autograde', 0, PARAM_BOOL),
            'reportenabled' => optional_param('reportenabled', 0, PARAM_BOOL),
            'sectionmaxlistening' => optional_param('sectionmaxlistening', 25, PARAM_FLOAT),
            'sectionmaxspeaking' => optional_param('sectionmaxspeaking', 25, PARAM_FLOAT),
        ]);
        redirect($pageurl, get_string('assessmentupdated', 'local_cefrplacement'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manageassessments', 'local_cefrplacement'));
echo html_writer::div(get_string('manageassessments_help', 'local_cefrplacement'), 'alert alert-info');

$categories = \local_cefrplacement\assessment_repository::get_categories_with_quizzes();
$categoryoptions = [0 => get_string('choosecategory', 'local_cefrplacement')];
foreach ($categories as $category) {
    $categoryoptions[(int)$category->id] = format_string($category->name);
}

$courses = $categoryid > 0
    ? \local_cefrplacement\assessment_repository::get_courses_with_quizzes_by_category($categoryid)
    : [];
if ($courseid > 0 && empty($courses[$courseid])) {
    $courseid = 0;
    $selectedquizid = 0;
}
$courseoptions = [0 => get_string('choosecourse', 'local_cefrplacement')];
foreach ($courses as $course) {
    $courseoptions[(int)$course->id] = format_string($course->fullname);
}

$quizzes = $courseid > 0 ? \local_cefrplacement\assessment_repository::get_quizzes_by_course($courseid) : [];
if ($selectedquizid > 0 && empty($quizzes[$selectedquizid])) {
    $selectedquizid = 0;
}
$quizoptions = [0 => get_string('choosequiz', 'local_cefrplacement')];
foreach ($quizzes as $quiz) {
    $label = format_string($quiz->quizname) . ' (quiz ' . $quiz->id . ', activity ' . $quiz->cmid . ')';
    if (!empty($quiz->registered)) {
        $label .= ' - ' . get_string('alreadyenabled', 'local_cefrplacement');
    }
    $quizoptions[(int)$quiz->id] = $label;
}

if (count($categoryoptions) === 1) {
    echo $OUTPUT->notification(get_string('noavailablequizzes', 'local_cefrplacement'), 'notifymessage');
} else {
    echo html_writer::start_div('border rounded p-3 mb-4');
    echo $OUTPUT->heading(get_string('enableassessment', 'local_cefrplacement'), 3);

    echo html_writer::start_tag('form', ['method' => 'get', 'action' => $pageurl, 'class' => 'mb-3']);
    echo html_writer::start_div('form-row align-items-end');

    echo html_writer::start_div('form-group col-md-4');
    echo html_writer::label(get_string('selectcategory', 'local_cefrplacement'), 'id_categoryid');
    echo html_writer::select($categoryoptions, 'categoryid', $categoryid, false, [
        'id' => 'id_categoryid',
        'class' => 'custom-select',
        'onchange' => 'this.form.courseid.value=0; this.form.quizid.value=0; this.form.submit();',
    ]);
    echo html_writer::end_div();

    echo html_writer::start_div('form-group col-md-4');
    echo html_writer::label(get_string('selectcourse', 'local_cefrplacement'), 'id_courseid');
    $courseattrs = [
        'id' => 'id_courseid',
        'class' => 'custom-select',
        'onchange' => 'this.form.quizid.value=0; this.form.submit();',
    ];
    if ($categoryid <= 0 || count($courseoptions) === 1) {
        $courseattrs['disabled'] = 'disabled';
    }
    echo html_writer::select($courseoptions, 'courseid', $courseid, false, $courseattrs);
    echo html_writer::end_div();

    echo html_writer::start_div('form-group col-md-4');
    echo html_writer::label(get_string('selectquiz', 'local_cefrplacement'), 'id_quizid');
    $quizattrs = [
        'id' => 'id_quizid',
        'class' => 'custom-select',
        'onchange' => 'this.form.submit();',
    ];
    if ($courseid <= 0 || count($quizoptions) === 1) {
        $quizattrs['disabled'] = 'disabled';
    }
    echo html_writer::select($quizoptions, 'quizid', $selectedquizid, false, $quizattrs);
    echo html_writer::end_div();

    echo html_writer::end_div();
    echo html_writer::end_tag('form');

    if ($categoryid > 0 && count($courseoptions) === 1) {
        echo html_writer::div(get_string('nocoursesincategory', 'local_cefrplacement'), 'alert alert-warning mb-3');
    } else if ($courseid > 0 && count($quizoptions) === 1) {
        echo html_writer::div(get_string('noquizzesincourse', 'local_cefrplacement'), 'alert alert-warning mb-3');
    }

    if ($selectedquizid > 0 && !empty($quizzes[$selectedquizid])) {
        echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl, 'class' => 'mb-0']);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'enable']);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'categoryid', 'value' => $categoryid]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);
        echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'quizid', 'value' => $selectedquizid]);
        echo html_writer::tag('button', get_string('enableassessment', 'local_cefrplacement'), [
            'type' => 'submit',
            'class' => 'btn btn-primary',
        ]);
        echo html_writer::end_tag('form');
    }

    echo html_writer::end_div();
}

$assessments = \local_cefrplacement\assessment_repository::get_all_assessments();
if (empty($assessments)) {
    echo $OUTPUT->notification(get_string('noassessments', 'local_cefrplacement'), 'notifymessage');
    echo $OUTPUT->footer();
    exit;
}

$checkbox = static function(string $name, bool $checked, string $formid): string {
    $attrs = [
        'type' => 'checkbox',
        'name' => $name,
        'value' => 1,
        'form' => $formid,
    ];
    if ($checked) {
        $attrs['checked'] = 'checked';
    }
    return html_writer::empty_tag('input', $attrs);
};

$table = new html_table();
$table->head = [
    get_string('assessment', 'local_cefrplacement'),
    get_string('assessmentcourse', 'local_cefrplacement'),
    get_string('assessmentquiz', 'local_cefrplacement'),
    get_string('enabled', 'local_cefrplacement'),
    get_string('autogradeassessment', 'local_cefrplacement'),
    get_string('reportenabled', 'local_cefrplacement'),
    get_string('sectionmaxlistening', 'local_cefrplacement'),
    get_string('sectionmaxspeaking', 'local_cefrplacement'),
    get_string('actions', 'local_cefrplacement'),
];
$table->data = [];

foreach ($assessments as $assessment) {
    $formid = 'assessment-' . $assessment->id;
    $nameinput = html_writer::empty_tag('input', [
        'type' => 'text',
        'name' => 'name',
        'value' => s($assessment->name),
        'class' => 'form-control',
        'size' => 24,
        'form' => $formid,
    ]);

    $listeningmax = html_writer::empty_tag('input', [
        'type' => 'number',
        'name' => 'sectionmaxlistening',
        'value' => (float)$assessment->sectionmaxlistening,
        'min' => 0,
        'step' => '0.01',
        'class' => 'form-control',
        'style' => 'width: 7rem;',
        'form' => $formid,
    ]);
    $speakingmax = html_writer::empty_tag('input', [
        'type' => 'number',
        'name' => 'sectionmaxspeaking',
        'value' => (float)$assessment->sectionmaxspeaking,
        'min' => 0,
        'step' => '0.01',
        'class' => 'form-control',
        'style' => 'width: 7rem;',
        'form' => $formid,
    ]);

    $reportlink = '';
    if (!empty($assessment->reportenabled)) {
        $reportlink = html_writer::link(
            new moodle_url('/local/cefrplacement/index.php', ['assessmentid' => $assessment->id]),
            get_string('viewassessmentreport', 'local_cefrplacement'),
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    }

    $configurelink = html_writer::link(
        new moodle_url('/local/cefrplacement/configure.php', ['assessmentid' => $assessment->id]),
        get_string('configurequestions', 'local_cefrplacement'),
        ['class' => 'btn btn-outline-primary btn-sm']
    );
    $diagnosticslink = html_writer::link(
        new moodle_url('/local/cefrspeakingeval/diagnostics.php', ['assessmentid' => $assessment->id]),
        get_string('diagnostics', 'local_cefrspeakingeval'),
        ['class' => 'btn btn-outline-secondary btn-sm']
    );
    $disableform = '';
    if (!empty($assessment->enabled) || !empty($assessment->autograde) || !empty($assessment->reportenabled)) {
        $disableform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => $pageurl,
            'class' => 'm-0',
            'onsubmit' => "return confirm('" . addslashes_js(get_string('confirmdisableassessment', 'local_cefrplacement')) . "');",
        ]) .
            html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]) .
            html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'disable']) .
            html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assessmentid', 'value' => (int)$assessment->id]) .
            html_writer::tag('button', get_string('disableassessment', 'local_cefrplacement'), [
                'type' => 'submit',
                'class' => 'btn btn-outline-danger btn-sm',
            ]) .
            html_writer::end_tag('form');
    }

    $updateform = html_writer::start_tag('form', [
            'method' => 'post',
            'action' => $pageurl,
            'id' => $formid,
            'class' => 'm-0',
        ]) .
        html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]) .
        html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'update']) .
        html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assessmentid', 'value' => (int)$assessment->id]) .
        html_writer::tag('button', get_string('updateassessment', 'local_cefrplacement'), [
            'type' => 'submit',
            'class' => 'btn btn-primary btn-sm',
        ]) .
        html_writer::end_tag('form');

    $actions = html_writer::div(
        $updateform . $configurelink . $diagnosticslink . $reportlink . $disableform,
        '',
        ['style' => 'display:flex; flex-wrap:wrap; align-items:center; gap:0.4rem; min-width:18rem;']
    );

    $table->data[] = [
        $nameinput,
        s($assessment->coursename ?? ''),
        s(($assessment->quizname ?? '') . ' (quiz ' . $assessment->quizid . ', activity ' . $assessment->cmid . ')'),
        $checkbox('enabled', !empty($assessment->enabled), $formid),
        $checkbox('autograde', !empty($assessment->autograde), $formid),
        $checkbox('reportenabled', !empty($assessment->reportenabled), $formid),
        $listeningmax,
        $speakingmax,
        $actions,
    ];
}

echo html_writer::div(html_writer::table($table), 'table-responsive');
echo $OUTPUT->footer();
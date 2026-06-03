<?php
require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/cefrplacement:manageassessments', $context);

$assessmentid = required_param('assessmentid', PARAM_INT);
$assessment = \local_cefrplacement\assessment_repository::get_by_id($assessmentid);
if (!$assessment) {
    throw new moodle_exception('invalidrecord', 'error');
}

\local_cefrplacement\question_map_repository::ensure_defaults($assessmentid);

$pageurl = new moodle_url('/local/cefrplacement/configure.php', ['assessmentid' => $assessmentid]);
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('configurequestions', 'local_cefrplacement'));
$PAGE->set_heading(get_string('configurequestions', 'local_cefrplacement'));
$PAGE->navbar->add(get_string('manageassessments', 'local_cefrplacement'), new moodle_url('/local/cefrplacement/manage.php'));
$PAGE->navbar->add(get_string('configurequestions', 'local_cefrplacement'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    if ($action === 'updatemap') {
        $sections = optional_param_array('section', [], PARAM_ALPHANUMEXT);
        $skilltypes = optional_param_array('skilltype', [], PARAM_ALPHANUMEXT);
        $cefrbands = optional_param_array('cefrband', [], PARAM_ALPHANUMEXT);
        $descriptorids = optional_param_array('descriptorid', [], PARAM_INT);
        $itemids = optional_param_array('itemid', [], PARAM_TEXT);
        $expectedanswers = optional_param_array('expectedanswerjson', [], PARAM_RAW_TRIMMED);
        $contentmarkers = optional_param_array('contentmarkersjson', [], PARAM_RAW_TRIMMED);
        $maxscores = optional_param_array('maxscore', [], PARAM_FLOAT);
        $enabled = optional_param_array('enabled', [], PARAM_BOOL);

        foreach (\local_cefrplacement\question_map_repository::get_mappings($assessmentid) as $mapping) {
            $id = (int)$mapping->id;
            \local_cefrplacement\question_map_repository::update_mapping($id, [
                'section' => $sections[$id] ?? $mapping->section,
                'skilltype' => $skilltypes[$id] ?? $mapping->skilltype,
                'cefrband' => $cefrbands[$id] ?? $mapping->cefrband,
                'descriptorid' => $descriptorids[$id] ?? $mapping->descriptorid,
                'itemid' => $itemids[$id] ?? $mapping->itemid,
                'expectedanswerjson' => $expectedanswers[$id] ?? $mapping->expectedanswerjson,
                'contentmarkersjson' => $contentmarkers[$id] ?? $mapping->contentmarkersjson,
                'maxscore' => $maxscores[$id] ?? $mapping->maxscore,
                'enabled' => !empty($enabled[$id]) ? 1 : 0,
            ]);
        }

        redirect($pageurl, get_string('questionmappingupdated', 'local_cefrplacement'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$slots = \local_cefrplacement\question_map_repository::get_slots($assessment);
$mappings = \local_cefrplacement\question_map_repository::get_mappings($assessmentid);
$sections = \local_cefrplacement\question_map_repository::section_options();
$skilltypes = \local_cefrplacement\question_map_repository::skilltype_options();
$cefrbands = \local_cefrplacement\question_map_repository::cefr_options();
$descriptors = [0 => get_string('notset', 'local_cefrplacement')] + \local_cefrplacement\descriptor_repository::get_options();

$slotsbymap = [];
foreach ($slots as $slot) {
    $slotsbymap[(int)$slot->slot] = $slot;
}

$markerrequiredskills = ['shortanswer', 'longanswer', 'recordrtc_listening'];
$missingmarkeritems = [];
foreach ($mappings as $mapping) {
    if (empty($mapping->enabled) || !in_array((string)$mapping->skilltype, $markerrequiredskills, true)) {
        continue;
    }
    if (trim((string)$mapping->expectedanswerjson) !== '' || trim((string)$mapping->contentmarkersjson) !== '') {
        continue;
    }
    $slot = $slotsbymap[(int)$mapping->slot] ?? null;
    $label = get_string('col_slot', 'local_cefrplacement') . ' ' . (int)$mapping->slot;
    if ($slot) {
        $label .= ' - ' . format_string($slot->questionname);
    }
    $missingmarkeritems[] = $label;
}

$cellstyle = 'vertical-align:top; min-width:9rem;';

$checkbox = static function(string $name, bool $checked): string {
    $attrs = ['type' => 'checkbox', 'name' => $name, 'value' => 1];
    if ($checked) {
        $attrs['checked'] = 'checked';
    }
    return html_writer::empty_tag('input', $attrs);
};

$shorttext = static function(string $text, int $limit = 180): string {
    $text = trim(strip_tags($text));
    if (core_text::strlen($text) <= $limit) {
        return $text;
    }
    return core_text::substr($text, 0, $limit - 3) . '...';
};

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('configurequestions', 'local_cefrplacement'));
echo html_writer::div(
    get_string('questionmapping_help', 'local_cefrplacement', format_string($assessment->name)),
    'alert alert-info'
);

echo html_writer::div(html_writer::link(
    new moodle_url('/local/cefrplacement/manage.php'),
    get_string('backtomanageassessments', 'local_cefrplacement'),
    ['class' => 'btn btn-link pl-0']
), 'mb-2');

if (!empty($missingmarkeritems)) {
    echo $OUTPUT->notification(
        get_string('questionmappingwarnings', 'local_cefrplacement', implode(', ', $missingmarkeritems)),
        \core\output\notification::NOTIFY_WARNING
    );
}

echo html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'updatemap']);

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->head = [
    get_string('col_enabled', 'local_cefrplacement'),
    get_string('col_slot', 'local_cefrplacement'),
    get_string('col_question', 'local_cefrplacement'),
    get_string('col_section', 'local_cefrplacement'),
    get_string('col_skilltype', 'local_cefrplacement'),
    get_string('col_cefrband', 'local_cefrplacement'),
    get_string('col_descriptor', 'local_cefrplacement'),
    get_string('col_itemid', 'local_cefrplacement'),
    get_string('col_maxscore', 'local_cefrplacement'),
    get_string('col_expectedanswer', 'local_cefrplacement'),
    get_string('col_contentmarkers', 'local_cefrplacement'),
];
$table->data = [];

foreach ($mappings as $mapping) {
    $id = (int)$mapping->id;
    $slot = $slotsbymap[(int)$mapping->slot] ?? null;
    $questionlabel = $slot
        ? html_writer::tag('strong', s($slot->questionname)) . html_writer::div(s($slot->qtype), 'text-muted small') . html_writer::div(s($shorttext($slot->questiontext)), 'small mt-1')
        : s(get_string('missingquestion', 'local_cefrplacement'));
    $needsmarkers = !empty($mapping->enabled)
        && in_array((string)$mapping->skilltype, $markerrequiredskills, true)
        && trim((string)$mapping->expectedanswerjson) === ''
        && trim((string)$mapping->contentmarkersjson) === '';
    if ($needsmarkers) {
        $questionlabel .= html_writer::div(get_string('markersmissingwarning', 'local_cefrplacement'), 'text-danger small mt-1');
    }

    $table->data[] = [
        $checkbox('enabled[' . $id . ']', !empty($mapping->enabled)),
        (string)$mapping->slot,
        $questionlabel,
        html_writer::select($sections, 'section[' . $id . ']', $mapping->section, false, ['class' => 'custom-select custom-select-sm']),
        html_writer::select($skilltypes, 'skilltype[' . $id . ']', $mapping->skilltype, false, ['class' => 'custom-select custom-select-sm']),
        html_writer::select($cefrbands, 'cefrband[' . $id . ']', $mapping->cefrband, false, ['class' => 'custom-select custom-select-sm']),
        html_writer::select($descriptors, 'descriptorid[' . $id . ']', (int)$mapping->descriptorid, false, ['class' => 'custom-select custom-select-sm']),
        html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => 'itemid[' . $id . ']',
            'value' => s((string)$mapping->itemid),
            'class' => 'form-control form-control-sm',
            'style' => 'min-width:5rem;',
        ]),
        html_writer::empty_tag('input', [
            'type' => 'number',
            'name' => 'maxscore[' . $id . ']',
            'value' => (float)$mapping->maxscore,
            'min' => 0,
            'step' => '0.01',
            'class' => 'form-control form-control-sm',
            'style' => 'width:6rem;',
        ]),
        html_writer::tag('textarea', s((string)$mapping->expectedanswerjson), [
            'name' => 'expectedanswerjson[' . $id . ']',
            'class' => 'form-control form-control-sm',
            'rows' => 3,
            'style' => 'min-width:14rem;',
        ]),
        html_writer::tag('textarea', s((string)$mapping->contentmarkersjson), [
            'name' => 'contentmarkersjson[' . $id . ']',
            'class' => 'form-control form-control-sm',
            'rows' => 3,
            'style' => 'min-width:14rem;',
        ]),
    ];
}

if (empty($table->data)) {
    $cell = new html_table_cell(get_string('norecords', 'local_cefrplacement'));
    $cell->colspan = count($table->head);
    $table->data[] = [$cell];
}

echo html_writer::div(html_writer::table($table), 'table-responsive');
echo html_writer::tag('button', get_string('savechanges'), ['type' => 'submit', 'class' => 'btn btn-primary mt-3']);
echo html_writer::end_tag('form');

echo $OUTPUT->footer();
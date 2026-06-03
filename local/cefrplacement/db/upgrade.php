<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_cefrplacement.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_cefrplacement_upgrade($oldversion): bool {
    global $DB, $CFG;

    require_once($CFG->libdir . '/ddllib.php');

    $dbman = $DB->get_manager();

    if ($oldversion < 2026051500) {
        $table = new xmldb_table('local_cefrplacement_asmt');

        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('quizid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('autograde', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('reportenabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('sectionmaxlistening', XMLDB_TYPE_NUMBER, '10, 5', null, XMLDB_NOTNULL, null, '25');
            $table->add_field('sectionmaxspeaking', XMLDB_TYPE_NUMBER, '10, 5', null, XMLDB_NOTNULL, null, '25');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('createdby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('modifiedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('courseid', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $table->add_key('quizid', XMLDB_KEY_FOREIGN_UNIQUE, ['quizid'], 'quiz', ['id']);

            $table->add_index('enabled_report', XMLDB_INDEX_NOTUNIQUE, ['enabled', 'reportenabled']);
            $table->add_index('autograde', XMLDB_INDEX_NOTUNIQUE, ['autograde']);

            $dbman->create_table($table);
        }

        local_cefrplacement_migrate_legacy_assessment_ids();

        upgrade_plugin_savepoint(true, 2026051500, 'local', 'cefrplacement');
    }

    if ($oldversion < 2026051800) {
        local_cefrplacement_create_phase2_tables($dbman);

        require_once($CFG->dirroot . '/local/cefrplacement/classes/descriptor_repository.php');
        \local_cefrplacement\descriptor_repository::seed_defaults();

        upgrade_plugin_savepoint(true, 2026051800, 'local', 'cefrplacement');
    }

    if ($oldversion < 2026060300) {
        local_cefrplacement_create_attempt_result_table($dbman);

        upgrade_plugin_savepoint(true, 2026060300, 'local', 'cefrplacement');
    }

    return true;
}

/**
 * Create Phase 2 descriptor, question mapping, and generalized evaluation tables.
 *
 * @param database_manager $dbman
 */
function local_cefrplacement_create_phase2_tables(database_manager $dbman): void {
    $table = new xmldb_table('local_cefrplacement_desc');
    if (!$dbman->table_exists($table)) {
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('section', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('skilltype', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('cefrband', XMLDB_TYPE_CHAR, '3', null, null, null, null);
        $table->add_field('criteriajson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('scoringrulesjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('prompttemplate', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('sectionskill', XMLDB_INDEX_NOTUNIQUE, ['section', 'skilltype', 'cefrband']);
        $table->add_index('enabled', XMLDB_INDEX_NOTUNIQUE, ['enabled']);
        $dbman->create_table($table);
    }

    $table = new xmldb_table('local_cefrplacement_qmap');
    if (!$dbman->table_exists($table)) {
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('quizid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slot', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('questionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('section', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'listening');
        $table->add_field('skilltype', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, 'mcq');
        $table->add_field('itemid', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('cefrband', XMLDB_TYPE_CHAR, '3', null, null, null, null);
        $table->add_field('descriptorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('expectedanswerjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('contentmarkersjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('maxscore', XMLDB_TYPE_NUMBER, '10, 5', null, XMLDB_NOTNULL, null, '5');
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'local_cefrplacement_asmt', ['id']);
        $table->add_key('quizid', XMLDB_KEY_FOREIGN, ['quizid'], 'quiz', ['id']);
        $table->add_key('questionid', XMLDB_KEY_FOREIGN, ['questionid'], 'question', ['id']);
        $table->add_key('assessslot', XMLDB_KEY_UNIQUE, ['assessmentid', 'slot']);
        $table->add_index('sectionskill', XMLDB_INDEX_NOTUNIQUE, ['section', 'skilltype']);
        $table->add_index('enabled', XMLDB_INDEX_NOTUNIQUE, ['enabled']);
        $dbman->create_table($table);
    }

    $table = new xmldb_table('local_cefrplacement_eval');
    if (!$dbman->table_exists($table)) {
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('quizid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('attemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slot', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('questionattemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('questionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('section', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'listening');
        $table->add_field('skilltype', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, 'mcq');
        $table->add_field('itemid', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('cefrband', XMLDB_TYPE_CHAR, '3', null, null, null, null);
        $table->add_field('descriptorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('inputtext', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('transcript', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('rawresponsejson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('criteriajson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('score', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
        $table->add_field('maxscore', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
        $table->add_field('normalizedmark', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
        $table->add_field('feedbackjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('confidence', XMLDB_TYPE_CHAR, '10', null, null, null, null);
        $table->add_field('flagsjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('errormessage', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'local_cefrplacement_asmt', ['id']);
        $table->add_key('assessattemptslot', XMLDB_KEY_UNIQUE, ['assessmentid', 'attemptid', 'slot']);
        $table->add_index('quizuserid', XMLDB_INDEX_NOTUNIQUE, ['quizid', 'userid']);
        $table->add_index('status', XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('sectionskill', XMLDB_INDEX_NOTUNIQUE, ['section', 'skilltype']);
        $dbman->create_table($table);
    }
}

/**
 * Create the attempt-level CEFR diagnosis and improvement history table.
 *
 * @param database_manager $dbman
 */
function local_cefrplacement_create_attempt_result_table(database_manager $dbman): void {
    $table = new xmldb_table('local_cefrplacement_result');
    if ($dbman->table_exists($table)) {
        return;
    }

    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $table->add_field('assessmentid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('quizid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('attemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('attemptnumber', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('attempttype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'retest');
    $table->add_field('baselineattemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('previousattemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('listening', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
    $table->add_field('speaking', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
    $table->add_field('total', XMLDB_TYPE_NUMBER, '10, 5', null, null, null, null);
    $table->add_field('cefr', XMLDB_TYPE_CHAR, '10', null, null, null, null);
    $table->add_field('previouscefr', XMLDB_TYPE_CHAR, '10', null, null, null, null);
    $table->add_field('levelup', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('certificateeligible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('weakareasjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
    $table->add_field('diagnosticcomment', XMLDB_TYPE_TEXT, null, null, null, null, null);
    $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pending');
    $table->add_field('errormessage', XMLDB_TYPE_TEXT, null, null, null, null, null);
    $table->add_field('isbaseline', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('baselineoverride', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('modifiedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_key('assessmentid', XMLDB_KEY_FOREIGN, ['assessmentid'], 'local_cefrplacement_asmt', ['id']);
    $table->add_key('assessmentattempt', XMLDB_KEY_UNIQUE, ['assessmentid', 'attemptid']);

    $table->add_index('assessmentuser', XMLDB_INDEX_NOTUNIQUE, ['assessmentid', 'userid']);
    $table->add_index('quizuserid', XMLDB_INDEX_NOTUNIQUE, ['quizid', 'userid']);
    $table->add_index('status', XMLDB_INDEX_NOTUNIQUE, ['status']);
    $table->add_index('baseline', XMLDB_INDEX_NOTUNIQUE, ['assessmentid', 'userid', 'isbaseline']);
    $table->add_index('levelup', XMLDB_INDEX_NOTUNIQUE, ['assessmentid', 'levelup']);

    $dbman->create_table($table);
}

/**
 * Migrate older single-quiz settings into the assessment registry.
 */
function local_cefrplacement_migrate_legacy_assessment_ids(): void {
    $ids = [
        (int)get_config('local_cefrplacement', 'placementquizid'),
        (int)get_config('local_cefrplacement', 'speakingquizid'),
        (int)get_config('local_cefrplacement', 'listeningquizid'),
        (int)get_config('local_cefrspeakingeval', 'speakingquizid'),
    ];

    foreach ($ids as $id) {
        if ($id > 0 && local_cefrplacement_create_assessment_from_identifier($id)) {
            return;
        }
    }
}

/**
 * Create one assessment row from either quiz.id or course_modules.id.
 *
 * @param int $id
 * @return bool
 */
function local_cefrplacement_create_assessment_from_identifier(int $id): bool {
    global $DB, $USER;

    $quiz = $DB->get_record('quiz', ['id' => $id]);
    $cmid = 0;

    if (!$quiz) {
        $sql = "SELECT q.*, cm.id AS cmid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {quiz} q ON q.id = cm.instance
                 WHERE cm.id = :cmid";
        $quiz = $DB->get_record_sql($sql, ['modname' => 'quiz', 'cmid' => $id]);
        if ($quiz) {
            $cmid = (int)$quiz->cmid;
            unset($quiz->cmid);
        }
    }

    if (!$quiz || $DB->record_exists('local_cefrplacement_asmt', ['quizid' => $quiz->id])) {
        return false;
    }

    if ($cmid === 0) {
        $sql = "SELECT cm.id
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.course = :courseid
                   AND cm.instance = :quizid";
        $cmid = (int)$DB->get_field_sql($sql, [
            'modname' => 'quiz',
            'courseid' => $quiz->course,
            'quizid' => $quiz->id,
        ]);
    }

    $now = time();
    $userid = isset($USER->id) ? (int)$USER->id : 0;
    $record = (object)[
        'courseid' => (int)$quiz->course,
        'quizid' => (int)$quiz->id,
        'cmid' => $cmid,
        'name' => $quiz->name,
        'enabled' => 1,
        'autograde' => 1,
        'reportenabled' => 1,
        'sectionmaxlistening' => 25,
        'sectionmaxspeaking' => 25,
        'timecreated' => $now,
        'timemodified' => $now,
        'createdby' => $userid,
        'modifiedby' => $userid,
    ];
    $DB->insert_record('local_cefrplacement_asmt', $record);

    if ($oldversion < 2026060300) {
        local_cefrplacement_create_attempt_result_table($dbman);

        upgrade_plugin_savepoint(true, 2026060300, 'local', 'cefrplacement');
    }

    return true;
}
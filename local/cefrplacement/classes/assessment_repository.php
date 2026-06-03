<?php
namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

class assessment_repository {
    /** @var string */
    public const TABLE = 'local_cefrplacement_asmt';

    /**
     * Check whether the registry table is available.
     *
     * @return bool
     */
    public static function table_exists(): bool {
        global $DB, $CFG;

        require_once($CFG->libdir . '/ddllib.php');

        return $DB->get_manager()->table_exists(new \xmldb_table(self::TABLE));
    }

    /**
     * Return true once at least one CEFR assessment has been registered.
     *
     * @return bool
     */
    public static function has_assessments(): bool {
        global $DB;

        return self::table_exists() && $DB->record_exists(self::TABLE, []);
    }

    /**
     * Resolve either a quiz.id or the course module id used in /mod/quiz/view.php?id=...
     *
     * @param int $id
     * @return array
     */
    public static function resolve_quiz_identifier(int $id): array {
        global $DB;

        $result = [
            'quizid' => 0,
            'cmid' => 0,
            'quiz' => null,
        ];

        if ($id <= 0) {
            return $result;
        }

        if ($quiz = $DB->get_record('quiz', ['id' => $id])) {
            $result['quizid'] = (int)$quiz->id;
            $result['cmid'] = self::get_cmid_for_quiz((int)$quiz->id, (int)$quiz->course);
            $result['quiz'] = $quiz;
            return $result;
        }

        $sql = "SELECT q.*
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {quiz} q ON q.id = cm.instance
                 WHERE cm.id = :cmid";
        if ($quiz = $DB->get_record_sql($sql, ['modname' => 'quiz', 'cmid' => $id])) {
            $result['quizid'] = (int)$quiz->id;
            $result['cmid'] = $id;
            $result['quiz'] = $quiz;
        }

        return $result;
    }

    /**
     * Get one assessment by id.
     *
     * @param int $id
     * @return object|null
     */
    public static function get_by_id(int $id): ?object {
        global $DB;

        if ($id <= 0 || !self::table_exists()) {
            return null;
        }

        $assessment = $DB->get_record(self::TABLE, ['id' => $id]);
        return $assessment ? self::enrich($assessment) : null;
    }

    /**
     * Get an enabled assessment by quiz id.
     *
     * @param int $quizid
     * @return object|null
     */
    public static function get_enabled_by_quiz(int $quizid): ?object {
        global $DB;

        if ($quizid <= 0 || !self::table_exists()) {
            return null;
        }

        $assessment = $DB->get_record(self::TABLE, [
            'quizid' => $quizid,
            'enabled' => 1,
        ]);

        return $assessment ? self::enrich($assessment) : null;
    }

    /**
     * Return the first enabled assessment that should be auto-graded.
     *
     * @return object|null
     */
    public static function get_first_autograde_assessment(): ?object {
        global $DB;

        if (!self::table_exists()) {
            return null;
        }

        $records = $DB->get_records(self::TABLE, [
            'enabled' => 1,
            'autograde' => 1,
        ], 'id ASC', '*', 0, 1);

        $assessment = reset($records);
        return $assessment ? self::enrich($assessment) : null;
    }

    /**
     * Return assessments available in the CEFR report.
     *
     * @return array
     */
    public static function get_reportable_assessments(): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        $records = $DB->get_records(self::TABLE, [
            'enabled' => 1,
            'reportenabled' => 1,
        ], 'name ASC, id ASC');

        return array_map([self::class, 'enrich'], $records);
    }

    /**
     * Return the selected reportable assessment, or the first reportable one.
     *
     * @param int $requestedid
     * @return object|null
     */
    public static function get_default_reportable_assessment(int $requestedid = 0): ?object {
        if ($requestedid > 0) {
            $assessment = self::get_by_id($requestedid);
            if ($assessment && (int)$assessment->enabled === 1 && (int)$assessment->reportenabled === 1) {
                return $assessment;
            }
        }

        $assessments = self::get_reportable_assessments();
        return empty($assessments) ? null : reset($assessments);
    }

    /**
     * Create or re-enable an assessment row for a quiz.
     *
     * @param int $quizid
     * @return object
     */
    public static function create_or_enable_for_quiz(int $quizid): object {
        global $DB, $USER;

        $resolved = self::resolve_quiz_identifier($quizid);
        if (empty($resolved['quiz'])) {
            throw new \moodle_exception('quiznotfound', 'local_cefrplacement', '', $quizid);
        }

        $quiz = $resolved['quiz'];
        $existing = self::table_exists() ? $DB->get_record(self::TABLE, ['quizid' => $quiz->id]) : false;
        $now = time();
        $userid = isset($USER->id) ? (int)$USER->id : 0;

        if ($existing) {
            $existing->courseid = (int)$quiz->course;
            $existing->cmid = (int)$resolved['cmid'];
            $existing->name = $existing->name ?: $quiz->name;
            $existing->enabled = 1;
            $existing->reportenabled = 1;
            $existing->timemodified = $now;
            $existing->modifiedby = $userid;
            $DB->update_record(self::TABLE, $existing);
            return self::enrich($existing);
        }

        $record = (object)[
            'courseid' => (int)$quiz->course,
            'quizid' => (int)$quiz->id,
            'cmid' => (int)$resolved['cmid'],
            'name' => $quiz->name,
            'enabled' => 1,
            'autograde' => 1,
            'reportenabled' => 1,
            'sectionmaxlistening' => placement_service::SECTION_MAX_SCORE,
            'sectionmaxspeaking' => placement_service::SECTION_MAX_SCORE,
            'timecreated' => $now,
            'timemodified' => $now,
            'createdby' => $userid,
            'modifiedby' => $userid,
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);

        return self::enrich($record);
    }

    /**
     * Update configurable flags and display values for an assessment.
     *
     * @param int $id
     * @param array $data
     * @return object
     */
    public static function update_assessment(int $id, array $data): object {
        global $DB, $USER;

        $assessment = self::get_by_id($id);
        if (!$assessment) {
            throw new \moodle_exception('invalidrecord', 'error');
        }

        $assessment->name = trim((string)($data['name'] ?? $assessment->name));
        if ($assessment->name === '') {
            $assessment->name = $assessment->quizname ?: get_string('assessment', 'local_cefrplacement');
        }

        $assessment->enabled = !empty($data['enabled']) ? 1 : 0;
        $assessment->autograde = !empty($data['autograde']) ? 1 : 0;
        $assessment->reportenabled = !empty($data['reportenabled']) ? 1 : 0;
        $assessment->sectionmaxlistening = max(0.0, (float)($data['sectionmaxlistening'] ?? $assessment->sectionmaxlistening));
        $assessment->sectionmaxspeaking = max(0.0, (float)($data['sectionmaxspeaking'] ?? $assessment->sectionmaxspeaking));
        $assessment->timemodified = time();
        $assessment->modifiedby = isset($USER->id) ? (int)$USER->id : 0;

        $DB->update_record(self::TABLE, self::to_record($assessment));
        return self::enrich($assessment);
    }

    /**
     * Disable one assessment without deleting historical records.
     *
     * @param int $id
     * @return object
     */
    public static function disable_assessment(int $id): object {
        global $DB, $USER;

        $assessment = self::get_by_id($id);
        if (!$assessment) {
            throw new \moodle_exception('invalidrecord', 'error');
        }

        $assessment->enabled = 0;
        $assessment->autograde = 0;
        $assessment->reportenabled = 0;
        $assessment->timemodified = time();
        $assessment->modifiedby = isset($USER->id) ? (int)$USER->id : 0;

        $DB->update_record(self::TABLE, self::to_record($assessment));
        return self::enrich($assessment);
    }
    /**
     * Return all registered assessments for the management page.
     *
     * @return array
     */
    public static function get_all_assessments(): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        $records = $DB->get_records(self::TABLE, null, 'name ASC, id ASC');
        return array_map([self::class, 'enrich'], $records);
    }

    /**
     * List course categories that contain at least one quiz activity.
     *
     * @return array
     */
    public static function get_categories_with_quizzes(): array {
        global $DB;

        $sql = "SELECT DISTINCT cc.id, cc.name, cc.path, cc.depth, cc.sortorder
                  FROM {course_categories} cc
                  JOIN {course} c ON c.category = cc.id
                  JOIN {quiz} q ON q.course = c.id
              ORDER BY cc.sortorder, cc.name";

        return $DB->get_records_sql($sql);
    }

    /**
     * List courses in one category that contain at least one quiz activity.
     *
     * @param int $categoryid
     * @return array
     */
    public static function get_courses_with_quizzes_by_category(int $categoryid): array {
        global $DB;

        if ($categoryid <= 0) {
            return [];
        }

        $sql = "SELECT DISTINCT c.id, c.fullname, c.shortname, c.category
                  FROM {course} c
                  JOIN {quiz} q ON q.course = c.id
                 WHERE c.category = :categoryid
              ORDER BY c.fullname";

        return $DB->get_records_sql($sql, ['categoryid' => $categoryid]);
    }

    /**
     * List quizzes in one course with registry metadata.
     *
     * @param int $courseid
     * @return array
     */
    public static function get_quizzes_by_course(int $courseid): array {
        global $DB;

        if ($courseid <= 0) {
            return [];
        }

        $registered = [];
        if (self::table_exists()) {
            $registered = $DB->get_records_menu(self::TABLE, null, '', 'quizid, id');
        }

        $sql = "SELECT q.id,
                       q.name AS quizname,
                       c.fullname AS coursename,
                       c.id AS courseid,
                       cm.id AS cmid
                  FROM {quiz} q
                  JOIN {course} c ON c.id = q.course
                  JOIN {course_modules} cm ON cm.course = q.course AND cm.instance = q.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE q.course = :courseid
              ORDER BY q.name";
        $records = $DB->get_records_sql($sql, [
            'modname' => 'quiz',
            'courseid' => $courseid,
        ]);

        foreach ($records as $id => $record) {
            $record->registered = !empty($registered[$id]);
            $record->assessmentid = $registered[$id] ?? 0;
            $records[$id] = $record;
        }

        return $records;
    }

    /**
     * List available quiz modules that can be CEFR-enabled.
     *
     * @return array
     */
    public static function get_available_quizzes(): array {
        global $DB;

        $registered = [];
        if (self::table_exists()) {
            $registered = $DB->get_records_menu(self::TABLE, null, '', 'quizid, id');
        }

        $sql = "SELECT q.id,
                       q.name AS quizname,
                       c.fullname AS coursename,
                       c.id AS courseid,
                       cm.id AS cmid
                  FROM {quiz} q
                  JOIN {course} c ON c.id = q.course
                  JOIN {course_modules} cm ON cm.course = q.course AND cm.instance = q.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
              ORDER BY c.fullname, q.name";
        $records = $DB->get_records_sql($sql, ['modname' => 'quiz']);

        foreach ($records as $id => $record) {
            $record->registered = !empty($registered[$id]);
            $record->assessmentid = $registered[$id] ?? 0;
            $records[$id] = $record;
        }

        return $records;
    }

    /**
     * Get course module id for a quiz.
     * @param int $quizid
     * @param int $courseid
     * @return int
     */
    protected static function get_cmid_for_quiz(int $quizid, int $courseid): int {
        global $DB;

        $sql = "SELECT cm.id
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.course = :courseid
                   AND cm.instance = :quizid";

        return (int)$DB->get_field_sql($sql, [
            'modname' => 'quiz',
            'courseid' => $courseid,
            'quizid' => $quizid,
        ]);
    }

    /**
     * Keep only physical table columns before saving an enriched record.
     * @param object $assessment
     * @return object
     */
    protected static function to_record(object $assessment): object {
        $fields = [
            'id',
            'courseid',
            'quizid',
            'cmid',
            'name',
            'enabled',
            'autograde',
            'reportenabled',
            'sectionmaxlistening',
            'sectionmaxspeaking',
            'timecreated',
            'timemodified',
            'createdby',
            'modifiedby',
        ];
        $record = new \stdClass();
        foreach ($fields as $field) {
            if (property_exists($assessment, $field)) {
                $record->$field = $assessment->$field;
            }
        }
        return $record;
    }

    /**
     * Add quiz and course labels to an assessment record.
     * @param object $assessment
     * @return object
     */
    protected static function enrich(object $assessment): object {
        global $DB;

        if (!empty($assessment->quizid)) {
            $sql = "SELECT q.name AS quizname,
                           c.fullname AS coursename,
                           cm.id AS livecmid
                      FROM {quiz} q
                      JOIN {course} c ON c.id = q.course
                      JOIN {course_modules} cm ON cm.course = q.course AND cm.instance = q.id
                      JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                     WHERE q.id = :quizid";
            $details = $DB->get_record_sql($sql, [
                'modname' => 'quiz',
                'quizid' => (int)$assessment->quizid,
            ]);

            if ($details) {
                $assessment->quizname = $details->quizname;
                $assessment->coursename = $details->coursename;
                if (empty($assessment->cmid) && !empty($details->livecmid)) {
                    $assessment->cmid = (int)$details->livecmid;
                }
            }
        }

        $assessment->displayname = $assessment->name;
        if (!empty($assessment->coursename)) {
            $assessment->displayname .= ' (' . $assessment->coursename . ')';
        }

        return $assessment;
    }
}
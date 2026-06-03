<?php
// This file is part of Moodle - http://moodle.org/

namespace local_cefrplacement;

defined('MOODLE_INTERNAL') || die();

/**
 * Repository for CEFR attempt-level diagnosis results.
 */
class attempt_result_repository {
    /** @var string Database table name without prefix. */
    public const TABLE = 'local_cefrplacement_result';

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETE = 'complete';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FAILED = 'failed';

    public const TYPE_BASELINE = 'baseline';
    public const TYPE_RETEST = 'retest';

    /**
     * Check whether the result table exists. This keeps old sites safe until upgrade runs.
     *
     * @return bool
     */
    public static function table_exists(): bool {
        global $DB, $CFG;

        require_once($CFG->libdir . '/ddllib.php');
        $dbman = $DB->get_manager();
        return $dbman->table_exists(new \xmldb_table(self::TABLE));
    }

    /**
     * Fetch one result by assessment and quiz attempt.
     *
     * @param int $assessmentid
     * @param int $attemptid
     * @return object|null
     */
    public static function get_by_attempt(int $assessmentid, int $attemptid): ?object {
        global $DB;

        if (!self::table_exists()) {
            return null;
        }

        $record = $DB->get_record(self::TABLE, [
            'assessmentid' => $assessmentid,
            'attemptid' => $attemptid,
        ]);

        return $record ?: null;
    }

    /**
     * Fetch one result by id.
     *
     * @param int $id
     * @return object|null
     */
    public static function get_by_id(int $id): ?object {
        global $DB;

        if (!self::table_exists()) {
            return null;
        }

        $record = $DB->get_record(self::TABLE, ['id' => $id]);
        return $record ?: null;
    }

    /**
     * Fetch all attempt-level results for a learner in chronological attempt order.
     *
     * @param int $assessmentid
     * @param int $userid
     * @return object[]
     */
    public static function get_user_results(int $assessmentid, int $userid): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        return array_values($DB->get_records(self::TABLE, [
            'assessmentid' => $assessmentid,
            'userid' => $userid,
        ], 'attemptnumber ASC, timecreated ASC, id ASC'));
    }

    /**
     * Fetch all result records for an assessment keyed by attempt id.
     *
     * @param int $assessmentid
     * @return object[]
     */
    public static function get_assessment_results_by_attempt(int $assessmentid): array {
        global $DB;

        if (!self::table_exists()) {
            return [];
        }

        $records = $DB->get_records(self::TABLE, ['assessmentid' => $assessmentid], 'attemptnumber ASC, id ASC');
        $indexed = [];
        foreach ($records as $record) {
            $indexed[(int)$record->attemptid] = $record;
        }
        return $indexed;
    }

    /**
     * Fetch the latest result per learner for the assessment.
     *
     * @param int $assessmentid
     * @return object[] keyed by user id
     */
    public static function get_latest_results_by_user(int $assessmentid): array {
        $records = self::get_assessment_results_by_attempt($assessmentid);
        $latest = [];
        foreach ($records as $record) {
            $userid = (int)$record->userid;
            if (!isset($latest[$userid]) || (int)$record->attemptnumber >= (int)$latest[$userid]->attemptnumber) {
                $latest[$userid] = $record;
            }
        }
        return $latest;
    }

    /**
     * Insert or update an attempt result.
     *
     * @param object $data
     * @return object
     */
    public static function upsert(object $data): object {
        global $DB, $USER;

        if (!self::table_exists()) {
            return $data;
        }

        $now = time();
        $existing = self::get_by_attempt((int)$data->assessmentid, (int)$data->attemptid);

        if ($existing) {
            $record = clone $existing;
            foreach (get_object_vars($data) as $field => $value) {
                if ($field !== 'id') {
                    $record->{$field} = $value;
                }
            }
            $record->id = $existing->id;
            $record->timecreated = $existing->timecreated ?: $now;
            $record->timemodified = $now;
            $record->modifiedby = $USER->id ?? 0;
            if (!property_exists($data, 'baselineoverride')) {
                $record->baselineoverride = $existing->baselineoverride ?? 0;
            }
            $DB->update_record(self::TABLE, $record);
            return $DB->get_record(self::TABLE, ['id' => $record->id], '*', MUST_EXIST);
        }

        $record = clone $data;
        $record->attempttype = $record->attempttype ?? self::TYPE_RETEST;
        $record->baselineattemptid = $record->baselineattemptid ?? 0;
        $record->previousattemptid = $record->previousattemptid ?? 0;
        $record->levelup = $record->levelup ?? 0;
        $record->certificateeligible = $record->certificateeligible ?? 0;
        $record->isbaseline = $record->isbaseline ?? 0;
        $record->baselineoverride = $record->baselineoverride ?? 0;
        $record->status = $record->status ?? self::STATUS_PENDING;
        $record->timecreated = $now;
        $record->timemodified = $now;
        $record->modifiedby = $USER->id ?? 0;
        $record->id = $DB->insert_record(self::TABLE, $record);

        return $DB->get_record(self::TABLE, ['id' => $record->id], '*', MUST_EXIST);
    }

    /**
     * Update a stored result without changing untouched fields.
     *
     * @param int $id
     * @param array $fields
     * @return void
     */
    public static function update_fields(int $id, array $fields): void {
        global $DB, $USER;

        if (!self::table_exists()) {
            return;
        }

        $record = (object)array_merge($fields, [
            'id' => $id,
            'timemodified' => time(),
            'modifiedby' => $USER->id ?? 0,
        ]);
        $DB->update_record(self::TABLE, $record);
    }

    /**
     * Mark a learner attempt as the comparison baseline.
     *
     * @param int $assessmentid
     * @param int $userid
     * @param int $attemptid
     * @return void
     */
    public static function set_baseline_override(int $assessmentid, int $userid, int $attemptid): void {
        global $DB, $USER;

        if (!self::table_exists()) {
            return;
        }

        $result = self::get_by_attempt($assessmentid, $attemptid);
        if (!$result || (int)$result->userid !== $userid) {
            throw new \moodle_exception('invalidattemptid', 'local_cefrplacement');
        }

        $now = time();
        $records = self::get_user_results($assessmentid, $userid);
        foreach ($records as $record) {
            $DB->update_record(self::TABLE, (object)[
                'id' => $record->id,
                'isbaseline' => 0,
                'baselineoverride' => 0,
                'timemodified' => $now,
                'modifiedby' => $USER->id ?? 0,
            ]);
        }

        $DB->update_record(self::TABLE, (object)[
            'id' => $result->id,
            'isbaseline' => 1,
            'baselineoverride' => 1,
            'attempttype' => self::TYPE_BASELINE,
            'baselineattemptid' => $attemptid,
            'previousattemptid' => 0,
            'previouscefr' => null,
            'levelup' => 0,
            'certificateeligible' => 0,
            'timemodified' => $now,
            'modifiedby' => $USER->id ?? 0,
        ]);
    }
}
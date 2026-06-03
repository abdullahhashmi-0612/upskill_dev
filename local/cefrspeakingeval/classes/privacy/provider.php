<?php
namespace local_cefrspeakingeval\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\writer;

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_cefrspeakingeval_eval', [
            'userid' => 'privacy:metadata:evaluation:userid',
            'quizid' => 'privacy:metadata:evaluation:quizid',
            'attemptid' => 'privacy:metadata:evaluation:attemptid',
            'slot' => 'privacy:metadata:evaluation:slot',
            'questionattemptid' => 'privacy:metadata:evaluation:questionattemptid',
            'audiofilename' => 'privacy:metadata:evaluation:audiofilename',
            'audiofilehash' => 'privacy:metadata:evaluation:audiofilehash',
            'transcript' => 'privacy:metadata:evaluation:transcript',
            'aifeedbackjson' => 'privacy:metadata:evaluation:aifeedbackjson',
        ], 'privacy:metadata:evaluation');

        $collection->add_external_location_link('huggingface', [
            'audio' => 'privacy:metadata:localmodels:audio',
            'transcript' => 'privacy:metadata:localmodels:transcript',
        ], 'privacy:metadata:localmodels');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT DISTINCT ctx.id
                  FROM {local_cefrspeakingeval_eval} e
                  JOIN {quiz} q ON q.id = e.quizid
                  JOIN {modules} m ON m.name = :quizmodule
                  JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = m.id
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextmodule
                 WHERE e.userid = :userid";
        $contextlist->add_from_sql($sql, [
            'quizmodule' => 'quiz',
            'contextmodule' => CONTEXT_MODULE,
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $records = $DB->get_records_sql(
                "SELECT e.*
                   FROM {local_cefrspeakingeval_eval} e
                   JOIN {quiz} q ON q.id = e.quizid
                   JOIN {modules} m ON m.name = :quizmodule
                   JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = m.id
                  WHERE e.userid = :userid
                    AND cm.id = :cmid
               ORDER BY e.attemptid, e.slot",
                [
                    'quizmodule' => 'quiz',
                    'userid' => $userid,
                    'cmid' => $context->instanceid,
                ]
            );

            if (!empty($records)) {
                writer::with_context($context)->export_data([], (object)['evaluations' => array_values($records)]);
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        $DB->delete_records_select('local_cefrspeakingeval_eval',
            "quizid IN (
                SELECT q.id
                  FROM {quiz} q
                  JOIN {modules} m ON m.name = :quizmodule
                  JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = m.id
                 WHERE cm.id = :cmid
            )",
            ['quizmodule' => 'quiz', 'cmid' => $context->instanceid]
        );
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_MODULE) {
                continue;
            }

            $DB->delete_records_select('local_cefrspeakingeval_eval',
                "userid = :userid AND quizid IN (
                    SELECT q.id
                      FROM {quiz} q
                      JOIN {modules} m ON m.name = :quizmodule
                      JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = m.id
                     WHERE cm.id = :cmid
                )",
                ['userid' => $userid, 'quizmodule' => 'quiz', 'cmid' => $context->instanceid]
            );
        }
    }
}

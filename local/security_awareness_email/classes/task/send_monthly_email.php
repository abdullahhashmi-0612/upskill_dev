<?php
namespace local_security_awareness_email\task;

defined('MOODLE_INTERNAL') || die();

use core\task\scheduled_task;

class send_monthly_email extends scheduled_task {

    public function get_name() {
        return get_string('taskname', 'local_security_awareness_email');
    }

    public function execute() {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/security_awareness_email/classes/util.php');

        if (!get_config('local_security_awareness_email', 'enable')) {
            return;
        }

        $subjecttemplate = get_config('local_security_awareness_email', 'subject');
        $bodytemplate    = get_config('local_security_awareness_email', 'body');
        error_log("body text: " . $bodytemplate);
        
        $banner       = get_config('local_security_awareness_email', 'banner');
        $pre = 'https://drive.google.com/uc?export=view&id=';
        $bannerurl = $pre.$banner;
      
        $excluded        = \local_security_awareness_email\util::get_excluded_emails();

        $sql = "SELECT id, firstname, lastname, email
                  FROM {user}
                 WHERE deleted = 0 AND confirmed = 1 AND suspended = 0 AND email <> ''";

        $users = $DB->get_records_sql($sql);

        $sent = 0;
        $skipped = 0;

        foreach ($users as $u) {

            if (in_array(strtolower($u->email), $excluded)) {
                $skipped++;
                continue;
            }

            $fullname = fullname($u);
            $siteurl  = $CFG->wwwroot;
            $sitename = get_site()->fullname;

            $subject = str_replace(
                ['{fullname}', '{siteurl}', '{sitename}'],
                [$fullname, $siteurl, $sitename],
                $subjecttemplate
            );

            $body = '';
            if (!empty($bannerurl)) {
                $body .= '<div style="text-align:center;margin-bottom:20px;">
                            <img src="' . $bannerurl . '" style="max-width:100%;height:auto;" />
                        </div>';
            }

            $body .= str_replace(
                ['{fullname}', '{siteurl}', '{sitename}'],
                [$fullname, $siteurl, $sitename],
                $bodytemplate
            );

            $recipient = clone $u;
            $recipient->mailformat = 1;
            // Keep plain text fallback
            // $emailhtml = $body;               
            // $emailtext = strip_tags($body);  

            $from = \core_user::get_noreply_user();
            try {
                // \email_to_user($u, $from, $subject, $emailtext, $emailhtml);
                \email_to_user($recipient, $from, $subject, strip_tags($body), $body);
                $sent++;
            } catch (\Exception $e) {
                $skipped++;
            }
        }

        \debugging(
            sprintf(get_string('logsent', 'local_security_awareness_email'), $sent, $skipped),
            DEBUG_NORMAL
        );
    }
}

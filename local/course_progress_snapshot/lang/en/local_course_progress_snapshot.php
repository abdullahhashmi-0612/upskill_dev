<?php
$string['pluginname'] = 'Course Progress Snapshot';
$string['enable'] = 'Enable course progress emails';
$string['frequency'] = 'Email sending frequency';
$string['targetcourse'] = 'Target course for snapshot emails';

$string['sendemail'] = 'Send Email Notification';
$string['settings'] = 'Settings';

$string['enableplugin'] = 'Enable Course Progress Snapshot';
$string['emailfrequency'] = 'Email Frequency';
$string['daily'] = 'Daily';
$string['weekly'] = 'Weekly';
$string['biweekly'] = 'Every 2 weeks';
$string['monthly'] = 'Monthly';

$string['send_progress_snapshot_task'] = 'Send Course Progress Snapshot Emails';

$string['body_under_50'] = 
'<img src="{$a->imageurl}" alt="Course Banner" style="max-width:1200px; width:100%; height:auto; display:block; margin:auto;"><br><br><br>
Hi <strong>{$a->firstname}</strong>,<br><br>
You enrolled in "<a href="{$a->courseurl}">{$a->coursename}</a>" on {$a->enrolmentdate}. We\'re excited to have you join us!<br><br>
<a href="{$a->courseurl}">CLICK HERE</a> to begin your learning journey.<br><br>
We\'ll keep you posted on your progress along the way. You\'ve got this!<br><br><br>
Best Regards,<br>
L&D Team';

$string['body_above_50'] = 
'<img src="{$a->imageurl}" alt="Course Banner" style="max-width:1200px; width:100%; height:auto; display:block; margin:auto;"><br><br><br>
Hi <strong>{$a->firstname}</strong>,<br><br>
You’re making great strides in "<a href="{$a->courseurl}">{$a->coursename}</a>". {$a->progress}% complete!<br><br>
Progress: {$a->bar} {$a->progress}%<br><br>
Almost there, keep the momentum going!<br>
<a href="{$a->courseurl}">CLICK HERE</a> to jump back in!<br><br><br>
Best Regards,<br>
L&D Team';

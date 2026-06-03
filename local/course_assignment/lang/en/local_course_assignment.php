<?php
$string['pluginname'] = 'Assign Course';
$string['assign_heading'] = 'Assign Due Date to Learners';
$string['assign_intro'] = 'Select a course, learners, and a due date.';
$string['category'] = 'Select course category.';
$string['selectcourse'] = 'Select Course';
$string['selectusers'] = 'Select Learners';
$string['duedate'] = 'Due date';
$string['submit'] = 'Assign Course';
$string['assignmentadded'] = 'Course was successfully assigned to the selected users.';
$string['sendduereport'] = 'Send overdue course report';
$string['overduereport'] = 'Overdue Course Report';
$string['overduereportmsg'] = 'Attached is the overdue course report for your team.';
$string['pluginname_help'] = 'Allows users to assign per-learner due dates and receive overdue reports.';
$string['reportfromname'] = 'Report sender name';
$string['enable'] = 'Enable plugin';
$string['enable_desc'] = 'If disabled, no reports will be sent.';
$string['nocourseselected'] = 'Please select a course before submitting the form.';
$string['duemustbefuture'] = 'Due date must be in the future.';
$string['selectcoursefirst'] = 'Please select a course first.';
$string['viewdetails'] = 'View details';
$string['coursename'] = 'Course name';
$string['categoryname'] = 'Category';
$string['assigneddate'] = 'Assigned date';
$string['assignedby'] = 'Assigned by';
$string['completionstatus'] = 'Completion status';
$string['complete'] = 'Complete';
$string['incomplete'] = 'Incomplete';
$string['completedbeforedue'] = 'Completed before due date';
$string['completedoverdue'] = 'Completed (Overdue {$a} days)';
$string['overduedaysincomplete'] = 'Overdue {$a} days - Incomplete';
$string['myassigned'] = 'My Assigned';
$string['nopermission'] = 'You do not have permission to view this page.';
$string['myassignedcourses'] = 'My Assigned Courses';
$string['noassignedcourses'] = 'You have no courses assigned to you.';
$string['employeeid'] = 'Employee ID';
$string['fullname'] = 'Fullname';
$string['department'] = 'Department';
$string['designation'] = 'Designation';
$string['assignedcourses'] = 'Assigned Courses';
$string['download'] = 'Download';
$string['downloadxlsx'] = 'XLSX';
$string['downloadpdf'] = 'PDF';
$string['email_subject'] = 'Course assigned: {$a}';
$string['email_body'] = 'Dear {$a->firstname},

{$a->assignerfullname} has assigned you the course <strong>{$a->coursename}</strong>.

The due date for this course is <strong>{$a->duedate}</strong>. Please complete the course as soon as possible.

<a href="{$a->courseurl}">Access the course</a>

Regards,
{$a->sitename}';
$string['email_body_plain'] = 'Dear {$a->firstname},

{$a->assignerfullname} has assigned you the course {$a->coursename}.

The due date for this course is {$a->duedate}. Please complete the course as soon as possible.

Access the course: {$a->courseurl}

Regards,
{$a->sitename}';
$string['email_copy_subject'] = 'Copy: Course assigned to {$a}';
$string['email_copy_body'] = 'This is a copy of the notification sent to {$a->assigneename} regarding the course assignment.

{$a->assignerfullname} assigned {$a->assigneename} the course <strong>{$a->coursename}</strong>.

Due date: <strong>{$a->duedate}</strong>

<a href="{$a->courseurl}">View course</a>';
$string['email_copy_body_plain'] = 'This is a copy of the notification sent to {$a->assigneename} regarding the course assignment.

{$a->assignerfullname} assigned {$a->assigneename} the course {$a->coursename}.

Due date: {$a->duedate}

View course: {$a->courseurl}';
$string['delete'] = 'Remove';
$string['deleteconfirm'] = 'Remove this course assignment? The learner will be unenrolled from the course.';
$string['assignmentremoved'] = 'Course assignment removed successfully.';

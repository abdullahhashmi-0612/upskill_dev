# CEFR Placement Plugin

## Purpose

`local_cefrplacement` is a Moodle local plugin that provides the Moodle-side foundation for the CEFR placement assessment.

Right now, it does **not** run the test itself and it does **not** perform AI scoring.

Its current responsibility is to:

- connect one mixed Listening/Speaking placement quiz
- read finished quiz attempt question marks from Moodle
- split section scores by question type and normalize both sections to `/25`
- calculate total score out of `/50`
- map the total score to a CEFR level
- show a simple admin report for employee progress and results

Speaking questions are expected to use `qtype_recordrtc`. Once the separate AI evaluation plugin writes manual grades into those RecordRTC questions, this plugin automatically includes them in the combined report.

---

## Current Workflow

## 1. Moodle installs the plugin

When Moodle detects the plugin, it reads:

- `version.php`

This tells Moodle:

- the plugin component name
- plugin version
- required Moodle version
- maturity and release information

---

## 2. Admin configures the plugin

The admin opens the plugin settings page defined in:

- `settings.php`

The plugin currently asks for:

### `Placement quiz ID`

- the Moodle `quiz.id` of the mixed placement quiz
- non-RecordRTC questions are treated as Listening
- RecordRTC questions are treated as Speaking

Also in `settings.php`, the plugin adds an admin report link:

- `CEFR Placement report`

---

## 3. Admin opens the CEFR report

The report page is:

- `index.php`

This file:

- checks that the user is logged in
- checks the required capability
- loads plugin configuration
- validates the configured Placement quiz ID
- loads placement rows and summary data from the service layer
- renders the page

---

## 4. Plugin reads quiz results

The main logic lives in:

- `classes/placement_service.php`

This class is responsible for:

- reading configured quiz ID
- loading the associated quiz records from Moodle
- loading the learner list
- reading question marks from finished quiz attempts
- converting Listening and Speaking raw marks to normalized scores out of `25`
- building report rows
- calculating summary statistics

### Important behavior

The plugin does **not** assume each section is already `/25`.

Instead, it uses the max marks of the questions actually selected in the random attempt:

`normalized section score = (section raw marks / section max marks) * 25`

That means:

- if five Listening questions worth five marks each are selected, Listening stays `/25`
- if five Speaking questions worth five marks each are selected, Speaking stays `/25`
- if section max marks change later, the report still normalizes to `/25`

---

## 5. Plugin calculates CEFR and likely gap

This logic lives in:

- `classes/cefr_mapper.php`

### CEFR mapping

It converts total score `/50` into:

- `A1` = `0–10`
- `A2` = `11–20`
- `B1` = `21–30`
- `B2` = `31–40`
- `C1` = `41–45`
- `C2` = `46–50`

If both scores are not yet available, the plugin returns:

- `Pending`

### Likely gap

The plugin also generates a simple current gap label:

- `Balanced profile`
- `Listening needs attention`
- `Speaking needs attention`
- `Listening and Speaking need attention`

This is a simple first-pass rule based on:

- whether one section is significantly lower than the other
- whether both are weak

This can later be replaced with a richer skills model when AI feedback is added.

---

## 6. Report output

The report page currently shows:

### Summary cards

- total learners
- completed both sections
- partial progress
- not started

### Table columns

- user
- email
- Listening score `/25`
- Speaking score `/25`
- total `/50`
- CEFR
- status
- likely gap

Status values are:

- `Complete`
- `Partial`
- `Not started`

---

## File-by-File Responsibility

## `version.php`

Responsible for:

- plugin metadata
- Moodle compatibility
- version tracking

## `lang/en/local_cefrplacement.php`

Responsible for:

- all user-facing strings
- labels for settings
- labels for report columns
- CEFR and status text

## `db/access.php`

Responsible for:

- declaring plugin capability:
  - `local/cefrplacement:viewreport`

Currently allowed for:

- manager
- editingteacher
- teacher

This capability controls access to the report page.

## `settings.php`

Responsible for:

- admin settings page
- Placement quiz ID setting
- admin report menu entry

## `classes/cefr_mapper.php`

Responsible for:

- total-score-to-CEFR mapping
- simple “likely gap” logic

## `classes/placement_service.php`

Responsible for:

- loading configured quizzes
- finding active enrolled learners in the placement quiz course
- reading quiz grades
- normalizing scores
- building report rows
- building summary statistics
- building per-user question breakdown rows

This is the main business-logic file.

## `index.php`

Responsible for:

- page access control
- loading configuration
- calling the service layer
- rendering summary cards, export buttons, and the report table

---

## How Learners Are Selected

The learner list is built in `placement_service.php`.

The plugin currently includes users who:

- are active
- are confirmed
- are not deleted
- are not suspended
- are actively enrolled in the course that contains the configured placement quiz

This keeps the report aligned with the course roster instead of all system users.

---

## How This Connects To Future AI Work

Right now the plugin assumes the Speaking result comes from the Speaking quiz grade in Moodle.

That means Aqib can later help in one of these ways:

### Option 1. AI writes final Speaking grade back into the Speaking quiz

Best fit for the current plugin.

If the AI pipeline updates the Speaking quiz grade, this plugin will automatically read it and include it in the CEFR report.

### Option 2. AI stores results in a custom table

If you later want richer speaking diagnostics independent of Moodle grades, we can extend this plugin to:

- read AI scores from a custom table
- combine Moodle Listening grades with AI Speaking scores
- show pronunciation, fluency, grammar, and vocabulary breakdowns

---

## Current Limitations

At the moment, this plugin does **not**:

- create quizzes automatically
- manage attempts
- control quiz navigation
- capture audio
- perform AI scoring

It is currently a **Moodle-side reporting and aggregation foundation**.

---

## Suggested Next Steps

Recommended next Moodle-side tasks:

1. create and configure the Listening placement quiz
2. create and configure the Speaking placement quiz
3. confirm the quiz IDs and save them in plugin settings
4. add export/report filters
5. add richer per-user result view
6. later integrate AI speaking score flow

---

## Demo Value

This plugin is useful to show management because it proves:

- the Moodle-side CEFR result structure is started
- the two-section model is in place conceptually
- the overall score aggregation is working
- the CEFR classification layer is already defined
- AI scoring can be plugged in later without redesigning the whole flow



diff --git a//tmp/moodle-local-ssl.conf b//tmp/moodle-local-ssl.conf
new file mode 100644
--- /dev/null
+++ b//tmp/moodle-local-ssl.conf
@@ -0,0 +1,40 @@
+<VirtualHost *:80>
+    ServerName 172.26.100.234
+    ServerAlias lms.local staging.upskill.com www.staging.upskill.com
+    ServerAdmin webmaster@localhost
+    DocumentRoot /var/www/html
+
+    <Directory /var/www/html>
+        Options Indexes FollowSymLinks
+        AllowOverride All
+        Require all granted
+    </Directory>
+
+    RewriteEngine On
+    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=302,L]
+
+    ErrorLog ${APACHE_LOG_DIR}/moodle-http-error.log
+    CustomLog ${APACHE_LOG_DIR}/moodle-http-access.log combined
+</VirtualHost>
+
+<IfModule mod_ssl.c>
+<VirtualHost *:443>
+    ServerName 172.26.100.234
+    ServerAlias lms.local staging.upskill.com www.staging.upskill.com
+    ServerAdmin webmaster@localhost
+    DocumentRoot /var/www/html
+
+    <Directory /var/www/html>
+        Options Indexes FollowSymLinks
+        AllowOverride All
+        Require all granted
+    </Directory>
+
+    SSLEngine on
+    SSLCertificateFile /etc/ssl/certs/moodle-local.crt
+    SSLCertificateKeyFile /etc/ssl/private/moodle-local.key
+
+    ErrorLog ${APACHE_LOG_DIR}/moodle-ssl-error.log
+    CustomLog ${APACHE_LOG_DIR}/moodle-ssl-access.log combined
+</VirtualHost>
+</IfModule>

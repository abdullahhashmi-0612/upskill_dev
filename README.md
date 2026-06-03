# Upskill Dev Moodle LMS

This repository contains the Upskill development Moodle codebase, including the CEFR Placement and AI speaking/listening evaluation work.

## Main Components

- Moodle LMS codebase.
- `local/cefrplacement`: CEFR assessment management, question mapping, reports, exports, attempt diagnosis history, baseline/re-test comparison, and roadmap specs.
- `local/cefrspeakingeval`: AI/local evaluator integration, RecordRTC transcription flow, diagnostics, retry/re-evaluation tooling, and descriptor evaluation services.
- `question/type/recordrtc`: RecordRTC question type customizations used for speaking/listening recordings.

## Requirements

- PHP compatible with the Moodle version in this repository.
- MySQL or MariaDB.
- Web server such as Apache or Nginx.
- Composer.
- Node.js and npm if frontend asset rebuilding is required.
- Python 3 if using the local Whisper transcription backend.
- `ffmpeg` if audio conversion/transcription support requires it.

## Local Setup

1. Clone the repository:

   ```bash
   git clone git@github.com:abdullahhashmi-0612/upskill_dev.git
   cd upskill_dev
   ```

2. Install PHP dependencies if the `vendor` directory is not present:

   ```bash
   composer install
   ```

3. Install Node dependencies only if you need to rebuild Moodle frontend assets:

   ```bash
   npm install
   ```

4. Create Moodle data directory outside the web root:

   ```bash
   sudo mkdir -p /var/moodledata
   sudo chown -R www-data:www-data /var/moodledata
   sudo chmod -R 770 /var/moodledata
   ```

5. Create a database and user:

   ```sql
   CREATE DATABASE upskill_dev DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'upskill_dev'@'localhost' IDENTIFIED BY 'change_me';
   GRANT ALL PRIVILEGES ON upskill_dev.* TO 'upskill_dev'@'localhost';
   FLUSH PRIVILEGES;
   ```

6. Create `config.php` from Moodle's `config-dist.php` or from a local environment template. Do not commit `config.php`.

   Minimum values to set:

   ```php
   $CFG->dbtype = 'mysqli';
   $CFG->dblibrary = 'native';
   $CFG->dbhost = 'localhost';
   $CFG->dbname = 'upskill_dev';
   $CFG->dbuser = 'upskill_dev';
   $CFG->dbpass = 'change_me';
   $CFG->wwwroot = 'https://your-local-host';
   $CFG->dataroot = '/var/moodledata';
   ```

7. Run Moodle installation or upgrade:

   ```bash
   php admin/cli/install.php
   ```

   or, when restoring an existing database:

   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```

8. Purge Moodle caches after plugin changes:

   ```bash
   php admin/cli/purge_caches.php
   ```

## CEFR Plugin Setup

1. Log in as a Moodle administrator.
2. Go to `Site administration`.
3. Open the CEFR Placement management page:

   ```text
   /local/cefrplacement/manage.php
   ```

4. Select category, course, and quiz, then enable CEFR assessment.
5. Configure question mapping:

   ```text
   /local/cefrplacement/configure.php?assessmentid=<assessment_id>
   ```

6. For MCQ and multi-select listening questions, Moodle marks are used.
7. For short answer, long answer, and RecordRTC questions, configure descriptors, expected answers, and content markers where required.
8. View reports:

   ```text
   /local/cefrplacement/index.php
   ```

9. View AI/evaluation diagnostics:

   ```text
   /local/cefrspeakingeval/diagnostics.php
   ```

## Local Whisper Setup

If OpenAI or Hugging Face credits are not available, use the local Whisper backend.

1. Install Python dependencies required by:

   ```text
   local/cefrspeakingeval/scripts/transcribe_whisper.py
   ```

2. Confirm Python and the script are executable/readable by the web server.
3. Configure the CEFR Speaking Evaluation plugin settings to use the local Whisper backend.
4. Test using the diagnostics page.

## Git And Secrets

The repository intentionally ignores:

- `config.php`
- `config.php.bak.*`
- `.env`
- `node_modules`
- `vendor`
- Moodle runtime/cache directories
- database dumps and archives

Never commit production credentials, database dumps, uploaded user files, Moodle data directory contents, or API tokens.

## Useful Commands

```bash
php admin/cli/purge_caches.php
php admin/cli/upgrade.php --non-interactive
php -l local/cefrplacement/index.php
php -l local/cefrspeakingeval/diagnostics.php
```

## Branches

- `main`: stable integrated development code.
- `dev`: ongoing development branch.

## Notes

For a fresh local setup, you need a database export separately. This repository contains code only, not Moodle runtime data or uploaded course files.
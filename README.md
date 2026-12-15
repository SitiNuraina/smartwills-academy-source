# SmartWills Academy

A PHP and MySQL learning platform for browsing courses, enrolling, completing lessons, taking assessments, and earning certificates. PHP renders the pages and enforces account, enrolment, progress, assessment, and certificate rules. JavaScript adds interactive behavior to the learning dashboard, course player, and checkout.

## Features

- Published course catalog with modules, lessons, instructors, and prerequisites
- Student sign-in and session-based access
- Local, Google, and Facebook account sign-in
- Free and paid course enrolment, including a **demo-only** checkout
- Ordered lesson completion and saved learner progress
- Server-graded assessments with answer explanations shown after submission, and certification records
- CSPS assessments randomly select 50 questions from a 60-question pool and require 80% to pass
- Downloadable PDF certificates

## Requirements

- PHP 8.1 or later
- MySQL or MariaDB with PDO MySQL enabled
- Apache, such as the version bundled with XAMPP
- Node.js for the JavaScript dashboard test

## Local setup (XAMPP)

1. Start Apache and MySQL from the XAMPP Control Panel.
2. Create an empty database named `smartwills_academy` in phpMyAdmin.
3. Copy `backend/config.example.php` to `backend/config.local.php`. Set the host, port, database name, username, and password to match your local MySQL installation. Do not commit `config.local.php`.
   To enable Google or Facebook sign-in, create OAuth apps with each provider and set the matching client/app ID, secret, and exact callback URL in `backend/config.local.php`. For this XAMPP project the callback URL is `http://localhost/smartwills%20academy/oauth-callback.php`; use the HTTPS URL for production and register that exact URL with each provider. The OAuth buttons appear only for providers with credentials configured.
4. From the project root, generate the complete SQL handoff:

   ```sh
   php backend/bin/build-complete-sql.php
   ```

   The script checks the bundled schema and data, then writes `backend/database/smartwills-academy-complete.sql`.
5. In phpMyAdmin, select the **empty** `smartwills_academy` database and import `backend/database/smartwills-academy-complete.sql`.
6. Open the project in your browser. With the default XAMPP `htdocs` folder and this project directory name, the URL is:

   ```text
   http://localhost/smartwills%20academy/
   ```

The complete SQL handoff creates the tables and imports the bundled course and demo data. Import it only once into an empty database. It includes demo-user records; create a separate account for your own testing rather than relying on shared demo credentials.

For an existing local database, run `php backend/bin/setup.php` after updating the project to apply schema updates, seed CSPS benefits and CSPM content cards, refresh the CSPS 60-question assessment pool with its 80% pass rate, and map the CSPS course to its 12 lesson videos in `assets/video/csps/`.

The setup also migrates `class_sessions` to support multiple entries per month and refreshes the CSPS 2027 workshop schedule from `data/class-sessions.sql`. For a development or staging database, the schedule can be refreshed alone with `php backend/bin/update-csps-workshop-schedule.php`.

To apply only the workshop session/registration migrations and idempotently seed the 2027 CSPS schedule, run `php backend/bin/setup-workshops.php`. Admins manage sessions and registrations at `admin/workshops.php`; the public monthly schedule is at `workshops.php`.

To create a student account from the project root, run:

```sh
php backend/bin/create-user.php
```

Choose the `student` role. The script prompts for a name, email, and unique password. Password input is visible in the terminal.

## Admin course management

Course management starts at `admin/course-management.php`; selecting **Edit course** opens the separate `admin/course-editor.php` page. The editor manages course details, modules, lessons, and lesson text. Normally, only accounts with the `admin` role can open these pages. After signing in, admin accounts are redirected to the course list automatically; other account roles keep their existing learner redirect.

Lessons accept MP4 uploads in place of video URLs. Files are stored under `uploads/course-videos/`; the database stores each file's path. The limit is 4 GB per file. In XAMPP's active `php.ini`, set `upload_max_filesize=4G`, `post_max_size=4200M`, `max_execution_time=3600`, and `max_input_time=3600`, then restart Apache. Make sure the temporary upload directory and `uploads/course-videos/` have enough disk space.

For a local XAMPP demo only, the course list, editor, and workshop management page support a temporary login-free mode. In the local `backend/config.local.php` only, set `'environment' => 'development'` and `'admin_demo_access' => true`. The mode is accepted only for requests from the same machine (`127.0.0.1` or `::1`) and only on these admin pages. It allows course edits, video uploads, workshop updates, and deletions against that configured local database, so use a disposable/demo database if appropriate. Sending workshop emails still requires an authenticated admin account. It does not enable the separate CSPS demo-access feature. Turn it off by setting `admin_demo_access` to `false` when the demo is over. Never enable this setting on a server or production database.

Workshop administration at `admin/workshops.php` manages CSPS sessions stored in `class_sessions` and participants in `workshop_registrations`. Instructors can be selected from existing names or entered as text, capacity `0` means unlimited, and workshops with registrations cannot be deleted (cancel them to retain the registration history). Email updates go only to confirmed participants and include the session date, instructor, and Zoom link when present. Configure the `mail_*` SMTP settings in the environment's private `backend/config.local.php`; only a signed-in admin can send email, including during local demo mode.

Create a separate admin account on the database configured for the environment:

```sh
php backend/bin/create-user.php
```

Enter the admin's name, email, a unique password of at least 12 characters, and choose the `admin` role. Use that email/password on the normal sign-in page. Do not reuse a learner password.

The application uses the same PDO MySQL integration for local XAMPP and the deployed server. Keep each environment's `backend/config.local.php` private and set its host, port, database, username, and password to that environment's database. Run the account-creation command once per database where an admin account is needed. A course/module/lesson deletion is refused when learner progress or related records depend on it; change the course to draft when it should no longer be publicly available but its records must remain.

## Learner flow

1. Browse published courses and review course details and prerequisites.
2. Select a paid course. New learners create an account and complete the demo checkout on the same page; existing learners sign in before checkout. Free courses enrol directly after sign-in.
3. After a successful demo checkout, new learners sign in and open **My Learning** to view their enrolments and saved progress.
4. Complete lessons in order, then submit the course assessment.
5. Passing a certification course makes its certificate available to view or download.

The backend remains authoritative: it validates CSRF tokens, checks enrolment and prerequisites, saves progress, grades assessments, and issues certificates.

New accounts store their original registration method in `users.signup_method` (`local`, `google`, or `facebook`). OAuth identities are matched by the provider's stable account ID, stored in `users.oauth_subject`; an OAuth login will not silently attach itself to an existing account with the same email. Existing databases are migrated automatically by the application/setup command.

## Tests

PHP tests require a working database connection in `backend/config.local.php`. Use a local development or disposable test database; tests may create and remove fixture records.

```sh
php tests/assessment-rules.php
node tests/assessment-feedback.mjs
php tests/database-catalog.php
php tests/learning-storage.php
php tests/demo-payments.php
php tests/csps-entry.php
php tests/intakes.php
node tests/my-learning-state.mjs
```

`tests/http-flow.php` additionally requires Apache to be running with the project available at `http://127.0.0.1/smartwills%20academy/`.

## Important: demo checkout

Checkout simulation for non-CSPS courses records a demo payment and enrols the learner; it does **not** contact a payment provider or charge a card. CSPS uses the configured MySmartWills gateway path below. Do not enter real payment details into the non-CSPS simulation or present it as production payment processing.

Before deploying for real learners, configure production database credentials outside version control, remove or replace demo-user records, use HTTPS, and integrate a payment provider with server-side transaction verification.
# CSPS demo access

CSPS remains on the configured MySmartWills checkout for ordinary accounts. Its
pending checkout grants no learning access; `backend/bin/confirm-external-payment.php`
must be run by an operator only after verifying the actual gateway payment.

Demo access is off by default. It can only run when `backend/config.local.php`
sets both `'environment' => 'development'` (or `'staging'`) and `'demo_mode' => true`.
The production environment explicitly rejects the bypass even if `demo_mode` is
mistakenly enabled. Never configure the production database with the demo flag.

Create/verify the `demo@smartwills.com` student account through the normal
operator account process, then run `php backend/bin/grant-csps-demo.php` from
the project root. The privilege is stored in `users.demo_privileged`; it cannot
be claimed by registering the same email. CSPS demo enrolments are stored with
`enrollments.access_type='demo'`, do not create payment rows or gateway refs,
and only refer to CSPS. Demo certificates use `DEMO-TEST-` references and are
marked in the certificate page and PDF. Schema changes are additive and retain
existing enrollments and payment data.

The CSPS demo enrollment receives an automatic 24-hour learning session. The
backend stores UTC start, expiry, and last-reset timestamps in
`academy_demo_course_sessions`. On the next CSPS access after expiry, only that
demo enrollment's lesson progress, assessment attempts, and marked demo
certificates are cleared atomically. The account and enrollment remain.

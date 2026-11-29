# ERMIS system audit report

Date: 2026-10-02; warning-review and live validation: 2026-10-03; validation report finalized: 2026-10-04. Workspace: `C:\xampp\htdocs\rmis`.

## Status and scope

**Current result: TRANSFER VERIFIED for the local copied-folder and clean-database restore rehearsal.** The final **CROSS-PC TRANSFER VALIDATION** section records the successful live backup, restore, schema comparison, 58 HTTP checks and five browser role logins. No second physical PC was tested. The earlier sections below retain the historical audit evidence; their service-unavailable and untested statements describe the earlier runs and are superseded only where the final section supplies new evidence.

The October 3 follow-up adds runtime warning regressions and targeted class fixes. Read the **PHP WARNINGS / NOTICES / DEPRECATIONS** section below for the new evidence and remaining limitations; the earlier PHPStan and lint counts are historical snapshots.

**Targeted portability repairs applied; full transfer readiness is NOT AUTOMATICALLY VERIFIED.** All available read-only/static checks were performed, but the database refused connections (2002/10061), and no accessible Apache/MySQL listener was found on the checked local ports. Apache processes were visible, but HTTP on localhost:80 and the configured DB connection still failed when retried outside the restricted sandbox. Consequently there is no live schema comparison, authenticated end-to-end result, successful actual database dump/restore, or certified final installation SQL.

The existing working tree contained many modified/untracked files before this audit. Those changes, all existing records/uploads, role numbers, section/course-year workflow, prerequisites, grade/approval calculations and school settings were preserved. No source tables or records were changed; no migration was executed; no historical script was run to initialize or repair the database. Apache/PHP/MariaDB installation files were inspected but not edited.

The project inventory covered approximately 16,000 files, including nested development worktrees, libraries, uploads, generated material and vendor code. Focused source scanning covered 568 first-party/nonvendor source candidates at the recorded scan point. All PHP files, including vendor and nested copies, were linted. These counts include generated audit artifacts and are not counts of unique live application modules.

### Architecture traced

`initialize.php` provides constants; `config.php` starts the session, loads helpers/classes/settings and opens database connections. It also writes presence/deadline state during ordinary requests. `admin/index.php` and `student/index.php` dispatch role-specific pages; direct classes/AJAX endpoints load shared dependencies. `SystemSettings` loads database-backed identity/configuration into the session. `Master`, `Ajax`, `Login`, `Users`, prerequisite, assignment and evaluation services implement existing workflows. Composer supplies spreadsheet/Word support; shared JavaScript defines loaders and AJAX base URLs. The backup endpoint invokes a database dump utility. No application restore endpoint was found.

The diagnostic and schema exporter deliberately load only `initialize.php`, avoiding the routine database writes in `config.php`.

## A. Problems discovered and disposition

| File / approximate location | Problem and portability impact | Action |
| --- | --- | --- |
| `initialize.php`, initial constants | Forced HTTP, `/rmis/`, and assumed `HTTP_HOST`; HTTPS, renamed folders, aliases and CLI could fail. | Detect scheme/host/document-root-relative path, retain normal `http://localhost/rmis/`, allow explicit base URL; CLI-safe fallback. |
| `initialize.php`, DB constants | No centralized nondefault port or machine-local override mechanism. | Preserve credentials/defaults; add local/environment overrides and `DB_PORT`. |
| `config.php`, bootstrap lines 5-12, 31; `classes/DBConnection.php`, first lines | Includes relied on working directory; repeat session start could warn. | Anchor shared includes with `__DIR__`; guard session start. |
| `classes/SystemSettings.php`, first lines | Direct settings AJAX entry recursed through `config.php` before its own declaration/initialization was complete. | Load DBConnection directly and guard session startup, retaining normal settings loading/dispatch. |
| `classes/DBConnection.php`, constructor/destructor | Connection inherited server charset/timezone; failed/partial connection could affect teardown. | Use configured port, `utf8mb4`, connection-local `+08:00`; guard destructor. No server-global setting changed. |
| `admin/report/report_export.php:39`, `excel_profile.php` connection, `db.php`; `admin/emergency_add_subject.php` connection | Duplicate fixed credentials/host values meant reports or the legacy utility could target the wrong server after a move. | Read centralized constants and port, charset/timezone. Legacy emergency utility was not executed. |
| `backup_db.php`, original whole small endpoint | Fixed `C:\xampp\mysql\bin\mysqldump.exe`, duplicate credentials, shell interpolation and file-exists-only success check could return an empty/partial dump. | Shared dump helper discovers/configures binary, passes arguments without a shell, uses temporary client options, checks process status/size and cleans temporary files. Endpoint enforces existing Registrar-only backup access indicated by navigation. |
| Root/admin `.htaccess`, rewrite rule | Target `/index.php` escaped the application/admin folder; Header directive assumed mod_headers whenever mod_rewrite was present. | Directory-relative targets with query preservation; independently guard mod_headers. Apache route execution remains unverified. |
| `admin/evaluate/eval_student.php`, export form; `admin/report/student_profile.php`, export form | Absolute `/rmis/` paths failed under another application folder. | Build form actions from the same base URL. |
| `admin/report/excel_profile.php`, template load | Workbook template relied on current working directory. | Anchor existing template with `__DIR__`. |
| Root `index.php`, `admin/index.php`, `admin/login.php`, shared header auth includes, `classes/Users.php` | Shared/entrypoint includes depended on current working directory. | Anchor these verified dependencies; do not mass-rewrite page-relative routes/includes. |
| `config.php`, `isMobileDevice()` | Missing user-agent produced undefined-key warnings for nonbrowser clients. | Treat absent header as empty string. |
| `classes/EvaluationFormData.php`, admission fallback around line 53 | Queried optional `student_registrations`, which has no bundled table definition; a transferred installation could crash when admission history is absent. | Check exact table existence before using the legacy source; retain existing behavior when present and leave unknown admission blank when absent. No fabricated table/date or changed grade projection. |
| `phpstan-bootstrap.php`, constants; `phpstan.neon` | Analysis bootstrap used wrong application root and did not describe new port/helpers. | Correct root/port and scan `config.php` for helper declarations without executing it. |
| PHP runtime configuration | GD and ZIP disabled; export/image workflows can fail despite PHP syntax being valid. | Diagnosed/documented. Enabled only for isolated export test; did not silently edit the installation's php.ini. |
| Live database / service | Connection refused before authentication; not the previously reported host-grant error. | Recorded exact limitation; no credential fallback, grant changes, data resets or service reconfiguration. |
| Bundled database SQL | Old dumps plus divergent migrations do not establish a complete current installer. | Inventory declarations/SQL dependencies; provide safe optional known-table DDL and read-only schema export utility. Final current schema requires source database access. |

## B. Database issues

- Inventoried **39 distinct bundled table definitions**, CREATE variants, named indexes/foreign keys and source callers in `docs/portability/DATABASE_DEPENDENCIES.md` and `database/schema_manifest.json`. `schema-alterations.json` preserves historical ALTER candidates; `sql-inventory.json` records 974 application SQL source lines at scan time. Dynamic column lists/aliases are not fully resolved by the lexical inventory.
- The bundled main dump lacks tables needed by later features. Examples include `faculty_student_subject`, `student_section_assignments`, `grade_submission_deadlines`, `user_notifications`, `student_notifications` and personnel/position support supplied separately. A fresh current full backup is the preferred transfer source.
- Startup itself depends on `users.last_activity`, `grade_submission_deadlines.closed_notified`, announcement columns and activity-log columns. A partially imported schema can fail before a user reaches the requested page. The checker flags known tables and critical bootstrap columns; it never creates them.
- `price_list` and `category_list` are referenced in legacy `admin/prices` files but no CREATE definition was found. Those files remain intact. Do not invent their schema. Confirm live schema/reachability before treating that legacy module as supported on a fresh install.
- `student_registrations` is a legacy optional admission source with no bundled definition. Its evaluation lookup is guarded; historical registration data is still used when present.
- No CREATE VIEW/TRIGGER/PROCEDURE/FUNCTION declarations were identified in bundled SQL. Live views/triggers/routines/events are **NOT AUTOMATICALLY VERIFIED**.
- Actual column types/defaults, AUTO_INCREMENT, index/foreign-key presence, SQL mode, server charset, host grants and existing data consistency are **NOT AUTOMATICALLY VERIFIED**. Static declarations are historical evidence, not proof of the current database.
- MariaDB-specific conditional ALTER syntax and old zero-date/default assumptions can behave differently under another engine/SQL mode. No global SQL mode was weakened and no stored dates were rewritten.
- Existing SQL includes personal/account records and data-changing historical migrations. `migration_sections.sql` contains deletes/old section definitions. None was executed. The current course/year assignment system was not replaced with historical section logic.

## C. Missing dependencies / environment

PHP CLI: **8.2.12**, `C:\xampp\php\php.ini`. Installed Composer platform minimum: PHP 8.0. PHP 7.x is not a supported target for this installed vendor tree. PHP 8.0/8.1/newer runtimes were not executed by this audit.

GD and ZIP are disabled in the audited CLI. Other required extensions checked by `tools/system_check.php` were present. The system checker derives library requirements from `composer.lock` and adds application DB/session/cURL/OpenSSL requirements. `mysqlnd` matters for `mysqli_stmt::get_result`.

Optional faculty SMTP integration checks for PHPMailer, but PHPMailer is not declared/installed in the inspected Composer dependency set. Actual email delivery is **NOT AUTOMATICALLY VERIFIED**; no unsolicited mail was sent and no mail dependency was added.

The configured external session directory was reported unwritable from the restricted audit process, but **passed** when checked outside that sandbox. This was an audit-access limitation; confirm permissions under the actual Apache account on the destination. Uploads, requirements, workspace tmp, operating-system temporary storage, local JS and workbook templates passed the checker. The source Apache config contains rewrite/headers modules and htdocs overrides, but runtime startup was unavailable.

## D. Hard-coded paths found

The active backup executable path was removed. Active report template/shared bootstrap paths were anchored. Old machine paths remain in development tools/tests, screenshot automation and a nested `.kilo/worktrees` copy; these are not loaded by the application entrypoints. They were inventoried and left intact rather than rewriting independent developer tools.

`docs/portability/scan.json` records source path/include/upload candidates. `library-local-references.json` records library files containing loopback/example references; third-party internals were not mass-edited. PHP's own session path still needs destination configuration as described above.

## E. Hard-coded URLs/IPs and online dependencies

Active DB connections and the two fixed-root export forms were centralized. The normal localhost URL still works by default, and LAN/HTTPS/custom-port requests derive their host/scheme. An explicit base URL supports aliases/proxies. A commented legacy export link remains; captured HTML and developer scripts still contain source-machine URLs. No active first-party specific LAN IP was identified in the focused scan.

Online dependencies retained as requested:

- QRCode.js via cdnjs in `admin/evaluate/eval_student_new.php`.
- JSZip/docxtemplater in the legacy evaluation page.
- XLSX client libraries in student-profile/example/backup report pages.
- Google Fonts on the enrollment application page; some shared-header font/CDN lines are comments only.

Offline rendering of these enhancements is **NOT AUTOMATICALLY VERIFIED**. Local Bootstrap/jQuery/DataTables assets remain in place. No UI redesign was made.

## F. PHP compatibility and static analysis

The final full PHP syntax pass checked **2,693 PHP files** (including generated analysis-cache PHP) and found no syntax errors. The few files adjusted afterward also passed individual lint. New configuration tests passed with missing HTTP headers, HTTPS/custom port, application at document root, environment overrides and an unrelated process working directory.

PHPStan was run with the existing level-8 configuration/baseline. It remains nonclean (**372 findings** in the final recorded run): see `docs/portability/phpstan.json` for the exact final findings. Most are missing legacy type annotations; others include unchecked mysqli results, `extract($_POST)`-related variables, date/nullable argument warnings, and intentionally unreachable retired workflow branches. The baseline already suppresses other legacy findings; this is not proof of warning-free runtime behavior.

No `error_reporting(0)` or blanket warning suppression was introduced. PHP 8's mysqli exception behavior was not globally disabled to conceal schema problems. Shared helpers `validate_image`, `redirect`, loader functions and direct class loading were traced; the static-analysis helper declarations were corrected. Browser execution and every dynamic variable/SQL branch remain **NOT AUTOMATICALLY VERIFIED**.

## G. Missing files/assets

`path-check.json` found no capitalization mismatch among the statically resolved references. Existing default/demo navigation files reference absent `index3.html`, `dist/img/AdminLTELogo.png`, and sample avatars (`user1`, `user3`, `user8`). No active include of those demo navigation files was found; they were neither deleted nor replaced.

The optional absent `config.local.php` is an expected conditional include, not an installation error. Dynamic DB-backed logo/cover/upload paths cannot be checked without the database. The real profile workbook template and shared loader script exist. JavaScript-generated URLs and browser layout still need runtime verification.

## H. Fixes applied / behavior preserved

Central configuration and port handling, detected/overridable base URL, anchored shared includes/template, connection charset/timezone, portable validated backup, contained rewrite targets, portable form actions, guarded optional admission lookup, CLI-only diagnostics and deployment guidance.

No grade formula, deadline rule, approval rule, prerequisite algorithm, faculty ownership uniqueness, role ID, school identity record, current section assignment or upload was changed. PHP/DB session time alignment can expose pre-existing timezone differences; stored timestamp interpretation and existing accented/non-ASCII text should be checked on the restored copy.

## I. Existing files modified by this audit

`.htaccess`, `admin/.htaccess`, `initialize.php`, `config.php`, `index.php`, `backup_db.php`, `classes/DBConnection.php`, `classes/SystemSettings.php`, `classes/Users.php`, `classes/EvaluationFormData.php`, `admin/index.php`, `admin/login.php`, `admin/inc/header.php`, `inc/header.php`, `admin/emergency_add_subject.php`, `admin/report/db.php`, `admin/report/report_export.php`, `admin/report/excel_profile.php`, `admin/report/student_profile.php`, `admin/evaluate/eval_student.php`, `phpstan-bootstrap.php`, `phpstan.neon`.

Existing unrelated edits were not reverted. In particular, `admin/evaluate/eval_student_new.php` was inspected but not redesigned or edited by this audit.

## J. Files created

- `.gitignore` (only excludes local credential overrides), `config.local.example.php`.
- `classes/DatabaseDump.php`.
- `tools/system_check.php`, `tools/export_install_schema.php` (both CLI-only).
- `database/schema_manifest.json`, the optional migration below.
- `tests/PortabilityTest.php`, `tests/PortabilityExportTest.php`, `tests/PortabilityDumpFailureTest.php`.
- `PORTABILITY_CHECKLIST.md`, `SYSTEM_AUDIT_REPORT.md`.
- Audit evidence under `docs/portability/`: database inventory, source/SQL/path/library-reference scans, ALTER inventory, environment check, lint and PHPStan output, and functional test output.

## K. Database migrations created

`database/migrations/ermis_portability_fix.sql`: copies the established `student_section_assignments` CREATE definition with `IF NOT EXISTS`; no backfill, ALTER, DELETE, DROP, TRUNCATE, or assignment/status rewrite. Parent tables/compatible indexed IDs must exist. Existing tables are not repaired by `IF NOT EXISTS` and must be compared separately.

**NOT APPLIED. NOT AUTOMATICALLY VERIFIED against a live MariaDB/MySQL server.** No speculative additional tables were created. A final schema-install SQL is not claimed: the new schema export utility must be run against the online working source, reviewed and imported into an empty test database first.

## L. Remaining warnings and next blockers

1. Start source/destination Apache and MariaDB, verify credentials and rerun the checker; complete live schema comparison and a protected backup/restore rehearsal.
2. Enable GD/ZIP for Apache; confirm session-directory permissions under the Apache account.
3. Resolve missing schema from the working source, including altered columns/indexes; do not replay historical section/data migrations indiscriminately.
4. Complete all role workflows below on a restored test copy. Tests that load `config.php` may perform normal presence/deadline writes even when individual fixtures use transactions/temporary tables.
5. Review legacy PHPStan findings in bounded follow-up changes after reproducing them; this audit did not replace working business modules to silence type warnings.
6. Confirm dynamic assets, offline CDN behavior, SMTP dependency/setup, and report/print visual layout.
7. The legacy Word export fetches a posted URL with cURL; authenticated/local-network URL behavior needs browser testing. No PDF rendering engine is configured by this audit; PDF-like print output uses existing browser/report behavior.
8. Existing diagnostics, logs, SQL dumps and cookie files may be sensitive when the web root is copied. Keep deployment artifacts private and restrict direct access; no existing files were deleted.

## M. Testing performed

| Check | Result |
| --- | --- |
| Recursive PHP syntax validation, including vendor/nested worktree | PASS; exact final count in `php-lint.json`. |
| Existing `AcademicGwaTest.php` | PASS: seven weighted/missing/pending/decimal-unit cases. |
| Existing `EnrollmentWorkflowTest.php` | PASS: role and stage guards. |
| Existing `EvaluatorViewOnlyTest.php` | PASS: unauthorized direct evaluation edit denied. |
| New `PortabilityTest.php` | PASS: CLI default, HTTPS/custom port, document-root deployment, environment settings, unrelated cwd and dump discovery. |
| New `PortabilityExportTest.php` | PASS with process-only GD/ZIP: synthetic XLSX write/reopen and existing profile template load. This does not verify browser download/layout or live report SQL. |
| New `PortabilityDumpFailureTest.php` | PASS: intentionally closed port produces failure and leaves no dump/client-options temporary files. No live data read or changed. |
| `tools/system_check.php` | Ran; flags disabled GD/ZIP and DB connection refusal. Follow-up outside the sandbox confirmed writable session storage but HTTP/DB were still unreachable. |
| Schema export utility failure path | Correctly fails when source database is unavailable; no misleading install SQL file produced. Successful export/import NOT AUTOMATICALLY VERIFIED. |
| PHPStan | Ran; nonzero findings retained in evidence, not declared a pass. |
| SQL/path/include/URL/CDN/upload/reference scans | Performed; findings and limitations above. Lexical scans are not execution proofs. |
| Registrar / Coordinator / Evaluator / Faculty / Student login | NOT AUTOMATICALLY VERIFIED: services/database unavailable. |
| Registrar dashboard/student/profile/grades/reports/requirements/academic-year/deadline workflows | NOT AUTOMATICALLY VERIFIED. |
| Enrollment request/approval/report/statistics/progression | NOT AUTOMATICALLY VERIFIED. |
| Evaluation form/data editing/admission/NSTP with live records | NOT AUTOMATICALLY VERIFIED. |
| Faculty assignment uniqueness/grade encoding/approval/deadlines/prerequisites | NOT AUTOMATICALLY VERIFIED. |
| Student subjects/grades/profile/enrollment/requirements | NOT AUTOMATICALLY VERIFIED. |
| Actual upload/download, print layout, email, successful backup and restore | NOT AUTOMATICALLY VERIFIED. |

`git diff --check` also reported whitespace in pre-existing edited portions of `admin/login.php` and `classes/Users.php`; those unrelated areas were not reformatted.

No claim is made that every page is fatal-error-free merely because lint passed.

## N. Installation instructions for another PC

Follow `PORTABILITY_CHECKLIST.md`. It covers XAMPP/PHP/extensions, copying files/uploads, starting services, importing the current actual backup, centralized credentials/ports, writable directories, URL detection/aliases, initial login, CLI diagnostics, schema-template distinction, common errors and the full role regression checklist.

The remaining blockers are environment/schema access and functional verification, not permission to destroy or reset the existing database.

## PHP WARNINGS / NOTICES / DEPRECATIONS

### Evidence and test conditions (October 3)

Read the available Apache error log without modifying it. Historical entries confirmed undefined `$subjectGroupWidth` in `admin/report/enrollment_report.php`, undefined row key `id` in both student batch views, and the earlier `HTTP_USER_AGENT` bootstrap warning. The expected PHP log at `C:\xampp\php\logs\php_error_log` was not available. No student records or authentication-log contents were copied into this report.

`tests/WarningRegressionTest.php` enables `E_ALL` and `display_errors=1` **inside the test only**, and converts PHP warnings/notices/deprecations into test-failing exceptions. It loads actual class declarations while excluding application bootstrap/endpoint statements: normal `config.php` inclusion writes presence/deadline state. Therefore these are isolated method tests, not successful live CRUD tests. `tests/EndpointFailureTest.php` exercises the real exception-response boundary in a subprocess, checking clean JSON and retained server diagnostics. No global error-reporting suppression or new `@` was added.

### Applied fixes

“Before” below records the faulty code pattern; method names are stable locations even as line numbers change. Every row distinguishes the source fix from its verification.

| File / location | Warning type; before | Reason and possible effect on another PC | Fix applied / verification |
|---|---|---|---|
| `classes/DBConnection.php`, destructor | Already-closed mysqli error; unconditional `$this->conn->close()` | Explicit closure followed by destruction could raise another error during cleanup. | Detach the connection before closing; tolerate only the exact already-closed error, rethrow other cleanup errors. E_ALL regression exercises preclosed connection and repeated destructor calls. |
| `classes/DBConnection.php`, constructor and direct endpoint boundary | mysqli warning/exception differences; reliance on runtime default report mode | Failed queries could return false on one runtime and throw on another; uncaught exceptions could corrupt JSON. | Explicit error + strict mysqli reporting. Direct class endpoints log exceptions and return generic failed JSON/HTTP 500; included classes retain the caller's handler. Synthetic failure-response test passes. Real schema/query success remains unverified. |
| `classes/SystemSettings.php`, `flashdata()` | Undefined array key; direct `$_SESSION['flashdata'][$flash]` | Reading an absent/already-consumed message emits a warning. | Check presence before consuming; retain `false` for no message. E_ALL tests missing, present and consumed flash messages. |
| `classes/SystemSettings.php`, bottom dispatch | Invalid `strtolower()` argument and unintended include dispatch | `f[]=...` causes TypeError; an included class could execute an action and create a duplicate connection. | Dispatch only for the direct script, validate action as string, reuse loaded settings instance. Source review/lint; authenticated endpoint use still requires the server. |
| `classes/SystemSettings.php`, `update_settings_info()` | Invalid foreach/string arguments, missing upload keys, missing GD, relative write path | Scalar `content`, nested form values, failed uploads, disabled GD or a different working directory can break saving. Unescaped newly inserted values can also break SQL. | Validate flat content fields, upload metadata/dependencies/destination permissions before writes; anchor content files to `base_app`, validate filenames, check write result and escape SQL values. Source review/lint; no live settings/logo change performed. |
| `classes/Login.php`, three login methods | Undefined credentials, null passed to `md5()`, array TypeError | Missing or array-shaped credentials previously reached hashing and SQL binding. | Validate required string credentials and assign explicit variables. Empty/null/array request tests return valid failure JSON under E_ALL. Removed ineffective `display_error` setting. |
| `classes/Login.php`, registration/application/form submission | Array-to-string / trim TypeError; unreleased advisory locks | Malformed fields reached string operations. Duplicate/early-return enrollment branches retained acquired locks until connection teardown. | Validate scalar fields and flat subject lists; release acquired locks in `finally` on early returns, exceptions and success. Request rejection is isolated-testable; concurrent live enrollment/lock behavior is NOT AUTOMATICALLY VERIFIED. |
| `classes/Login.php`, bottom dispatch | Unexpected HTML during inclusion; nonstring action | Including the class previously instantiated Login and emitted its default Access Denied HTML. | Direct-script-only dispatch and string action guard. Source review and lint; declaration-only regression tests do not claim to test the full inclusion bootstrap. |
| `classes/Master.php`, CRUD entry points | Undefined extracted variables, null/string argument and malformed request warnings | `extract($_POST)` does not guarantee required fields; supplied arrays can reach escaping/interpolation. | Shared request-shape validation plus explicit required fields in maintenance/student/academic/subject/status/announcement/personnel/requirement actions. Optional create IDs initialized where used in comparisons. Empty-request E_ALL regressions cover affected entry points. Successful database CRUD is unverified. |
| `classes/Master.php`, `save_faculty_subject()` | Undefined `$id` and `$section_id` in duplicate check/logging | The current subject assignment form does not require a section. Saving could succeed and then warn while logging. | Validate Faculty/subject IDs, initialize optional ID, describe the Faculty assignment without reading a section variable. Malformed/empty rejection tested; live successful assignment/log insertion unverified. Course/year grouping preserved. |
| `classes/Master.php`, `save_deadline()` | Undefined academic-year/semester; invalid `array_filter(..., 'strlen')`; bad date comparisons | Missing fields, a string instead of a list, or nested/null periods could fail before JSON or yield invalid saved dates. | Validate required strings, optional ID, parsable ordered dates, and allowed flat period list before SQL; deduplicate valid periods. E_ALL tests cover malformed dates, missing/null/array fields and invalid/nested period lists. |
| `classes/Master.php`, `compute_deadline_status()` | Null passed to `strtotime()` / false timestamp used as a date | Invalid stored dates could be treated as elapsed deadlines and drive automatic period changes. | Reject invalid date types/intervals explicitly. E_ALL invalid-input tests and valid historical Closed classification pass. Live stored dates still require inspection. |
| `classes/Master.php`, grade helpers and `save_grade()` | Array-to-string conversion | Malformed grade or period values reached trim/string conversion. | Reject nonscalar grades/periods and malformed grade form fields. Invalid inputs rejected; unchanged 75/80/85 average returns 80.00. Existing GWA suite passes. |
| `classes/Master.php`, student/subject/academic/section reference checks | Suppressed SQL failure; `@$this->conn->query(...)` | Under a nonthrowing driver, a failed reference check could be mistaken for no references before deletion. `@` does not make missing schema safe. | Remove query suppression; failed checks block deletion. Only the known optional `add_drop_requests` table uses an explicit metadata existence check. Required tables are not silently skipped or created. Source review; real reference counts/deletions were not exercised. |
| `classes/Master.php`, requirement uploads | Suppressed mkdir/MIME/chmod/unlink failure and missing metadata | Missing directories/fileinfo or malformed uploads could warn or permit an unreliable type check; cleanup failure was hidden. | Check metadata and upload status, directory writability/creation, and fileinfo availability; remove suppression. Skip Unix permission modes on Windows; check permission/cleanup outcomes and log cleanup failures. No real student document upload or deletion performed. |
| `classes/Users.php`, save/status/reset/delete actions | Undefined `$id`/`$status`, null escaping/hashing | Missing fields previously reached SQL/logging; omitted create ID was read in a comparison. | Validate required fields and scalars, initialize optional create ID and explicitly assign status variables. Empty/malformed E_ALL regression requests pass. |
| `classes/Users.php`, `save_employee()` | Invalid `UPDATE ... SET WHERE ...`; missing upload keys | A password/image-only update can contain no employee columns; malformed upload structure was read directly. | Skip empty employee-column update; validate upload before writes. Invalid-upload regression passes; password/image-only successful persistence needs live DB verification. |
| `classes/Ajax.php`, include/dispatch and enrollment/report actions | CWD-sensitive include, missing script key/nonstring action, nested subject coercion | Direct scripts/CLI inclusion and crafted arrays could warn or throw. | Anchor Master include, direct-script guard, string action guard, scalar/flat-list validation in enrollment/evaluation/report mutations. Nested subject-list rejection tested under E_ALL. |
| `classes/EnrollmentWorkflow.php`, `normalizeStudentType()` | Array-to-string conversion | Malformed request can supply a list instead of a type. | Reject nonscalars with the existing invalid-type result; valid normalization and role/stage suite pass. |
| `classes/EnrollmentStatisticsReport.php`, filters/year grouping | Array-to-string conversion; `trim(null)` deprecation | Query arrays and nullable legacy student year can reach string handling. | Reject nonscalar supplied filters; retain the existing Unassigned year level category for null year values consistently across report/tally. Invalid filter regression passes; live report totals unverified. |
| `classes/FacultySubjectStudents.php`, `change()` | Invalid foreach argument | Nonarray students could reach iteration before validation. | Require a list and validate its elements before assignment lookup/transaction. Null list rejected under E_ALL before touching the DB. |
| `classes/StudentRequirements.php`, `records()` | Invalid `array_map()` argument / malformed IDs | Nonarray or nested IDs could fail or select unintended IDs. | Validate list and positive integer IDs before query. Invalid lists and empty list covered under E_ALL. |
| `classes/StudentAddress.php`, `data()` | File read warning / missing JSON collection keys | Missing, unreadable or structurally invalid local geography data breaks address validation. | Check file/read result and required hierarchy collections/record fields before caching; fail explicitly, do not invent addresses. Actual local hierarchy loads under E_ALL. No geography records edited. |
| `classes/invalidate_session.php` | Duplicate session start; invalid timestamp arithmetic; root-only redirect | Inclusion with an active session or malformed activity value could warn; moved folder could redirect incorrectly. | Guard session start, invalidate malformed timestamps, use configured base URL. Source review/lint; no active session expired by this audit. No active application include reference found. |
| `admin/report/enrollment_report.php`, CSS width expressions | Undefined `$subjectGroupWidth` | Confirmed Apache log warning; incomplete rendered CSS. | Calculate remaining 46.8% width divided by the already-clamped subject-slot count. Lint/source review; browser print layout unverified. |
| `admin/students/studentpercourse.php` and `studentperyear.php`, commented delete buttons | Undefined row key `id` | HTML comments still execute PHP, although these SELECT projections do not contain `id`. Confirmed in Apache log. | Remove unused commented buttons; add missing/unknown course guard to the course view. Lint/source review; live batch rendering unverified. |

### Manual class review and dependency tracing

All 17 PHP files in `classes/` were opened for manual source review. This is source coverage, not certification that every runtime path was executed. SQL/table/column inventory remains in `docs/portability/DATABASE_DEPENDENCIES.md` and `database/schema_manifest.json`.

| File | Loading/call context and state/dependency review |
|---|---|
| AcademicGwa.php | Evaluation/report helpers and isolated GWA tests; stateless, initialized weighted/units accumulator at traced callers. No grade formula change. |
| Ajax.php | Direct AJAX endpoint extending Master; declared settings/connection, role-checked enrollment/report mutations, notification/dashboard queries. Reviewed transaction and result paths. |
| DatabaseDump.php | Backup endpoint and CLI tools; static helper with initialize constants, proc_open, mysqldump, private temporary files. Failed-dump cleanup test passes; successful live dump is blocked. |
| DBConnection.php | Bootstrap and inherited endpoint classes; formally declared connection/configuration fields. Charset/timezone and connection lifecycle checked. Host override retained; no grants changed. |
| EnrollmentStatisticsReport.php | Statistics/report pages and exports; injected connection, options/filter/student-year/personnel queries. No dynamic properties added. |
| EnrollmentWorkflow.php | Login/Ajax enrollment decisions; stateless role/stage and ID-format helpers. Workflow tests pass. |
| EvaluationFormData.php | Evaluation screen/print projection; injected mysqli and AcademicGwa. Subject/history/approval fields and optional registration fallback reviewed. No stored grades recomputed. |
| FacultyEmailNotifier.php | Master grade notifications; environment-based SMTP, optional Composer/PHPMailer bridge. Missing configuration/library reports failure rather than calling an absent class. No email sent. |
| FacultySubjectStudents.php | Master/Faculty assignment workflows; declared injected mysqli; assignment/ownership/period/prerequisite checks and transaction rollback reviewed. |
| invalidate_session.php | Legacy session script; no active include reference found. Session arithmetic and relocation behavior corrected. |
| Login.php | Direct authentication/public enrollment endpoint; declared settings, DB parent initialization, request parsing, address helper and advisory locks traced. |
| Master.php | Direct endpoint and Ajax/Users parent; declared settings/prerequisite checker. CRUD, prerequisite calls, grades, progression, deadlines, notifications, logs and requirement paths read in chunks. Retired section routines were not reactivated. |
| PrerequisiteService.php | Master, Login, Ajax and Faculty assignment service; declared connection/cache fields. Subject/history/standing and approved-grade handling reviewed. No prerequisite policy changed. |
| StudentAddress.php | Config/enrollment helpers; static validated geography cache; JSON file remains a deployment dependency. |
| StudentRequirements.php | Requirement views/checklist actions; declared connection; requirement types, student submissions and batch membership reviewed. |
| SystemSettings.php | Bootstrap-backed session settings plus direct settings endpoint; parent DB initialization, flash/user/settings helpers and image/content paths reviewed. No database-backed identity values replaced by fallback settings. |
| Users.php | Direct account/profile endpoint extending Master; its settings property and inherited parent state are both declared; request, profile and upload paths reviewed. |

`$next_label` is assigned from `_year_label_from_alt()` or the computed progression result before use, and the inspected progression paths check null. No demonstrated undefined-variable defect was found for this IDE selection; no artificial default was introduced.

### Remaining findings and verification limits

- **Static analysis is not clean: 368 file findings, zero analysis-level errors in the final follow-up run.** See the new `docs/portability/warning-phpstan.json`, not just the earlier baseline snapshot. The existing baseline suppresses legacy findings; passing syntax and passing targeted tests do not establish warning-free operation. Missing iterable annotations and mysqli `result|false` typing must be distinguished from actual runtime failures. The baseline was not expanded to hide findings. The final returned findings contained no undefined-variable or undeclared-property messages, but baseline exclusions prevent interpreting that as exhaustive proof.
- **SQL/schema:** chained `query()->fetch_*()` and `prepare()->bind_*()` remain dependent on a valid schema and mysqlnd. Explicit strict reporting now stops failures rather than treating them as empty data; direct endpoints retain error details in server logs and return failed JSON. Missing required tables/columns, host-specific grants, existing invalid dates, and SQL-mode compatibility require the actual database. A “host localhost is not allowed” error must be resolved against MariaDB account grants for the configured host; changing localhost to 127.0.0.1 blindly is not a verified fix.
- **Filesystem integration:** SystemSettings image decoder/write/unlink behavior and real employee/requirement uploads still require valid/invalid image and filesystem-permission integration tests. Suppression was removed from requirement cleanup; source preflight checks cannot eliminate every filesystem race or corrupt-image decoder warning.
- **Other request paths:** the class GET filter/progression/subject-list endpoints now reject nonscalar query inputs, with E_ALL regressions. Unmodified view templates still contain scalar/schema assumptions and have not all been exercised with malformed inputs. The supplied request audit is therefore not a blanket “all warnings removed” certification.
- **Environment:** the October 3 read-only check still reports DB error 2002; localhost HTTP also refused connection. GD/ZIP remain disabled in installed CLI configuration and were enabled only for export-test subprocesses. Apache's active PHP settings are not established by CLI tests. No php.ini, XAMPP log, schema, student record or uploaded document was changed.
- **Versions:** runtime tests used PHP 8.2.12. Installed Composer dependencies establish PHP 8.0+ as the deployment floor; PHP 7.x is not a supported deployment target for this dependency set. PHP 8.0, 8.1 and 8.3 were not available for execution. Do not advertise those versions as tested.

### Verification artifacts

- `docs/portability/warning-lint.json`: class-folder and changed template/test syntax results.
- `docs/portability/warning-tests.json`: eight isolated suites with full output/exit codes, including warning regression, endpoint failure, GWA, role/stage guards, portability, XLSX and dump-failure cleanup.
- `docs/portability/warning-environment.txt`: current read-only extension/filesystem/database check.
- `docs/portability/warning-phpstan.json`: follow-up analysis with the existing baseline unchanged.

Final follow-up results: **22 files linted, zero syntax failures; all eight isolated suites passed**. `git diff --check` also reported mixed indentation/trailing whitespace in the already heavily modified legacy files; no broad formatting rewrite was applied during this targeted audit.

Live login, create/edit/delete, enrollment approval, grade release, real uploads, print layout and cross-PC restore remain **NOT AUTOMATICALLY VERIFIED**. The changes are substantive warning fixes, but further runtime validation is required before calling the entire installation warning-free.

Additional success-branch evidence: the warning suite uses a query spy to execute department/user creates with omitted optional IDs and a sectionless Faculty assignment through their normal success/logging branches. These pass under E_ALL, including the formerly undefined section variable. The spy records SQL without executing it; this does not establish database persistence or schema correctness.

## CROSS-PC TRANSFER VALIDATION

**Final status: TRANSFER VERIFIED**

This status applies to the October 3 local application-folder copy and clean logical database restore rehearsal, documented on October 4. It meets the six requested acceptance conditions below. It does not certify a second physical computer: the source and test application used the same Windows machine and MariaDB installation. Destination installation, permissions, network access and browser acceptance must still be checked on the actual destination.

### Source and test environments

| Component | Working source | Isolated test |
| --- | --- | --- |
| Windows | Windows 11 Pro 25H2, build 26200.9457 | Same computer |
| XAMPP | 8.2.12 | Same installed binaries |
| Apache | 2.4.58 Win64 | Separate instance, loopback port 18080 |
| PHP | 8.2.12 | 8.2.12, Apache `apache2handler` |
| MariaDB | 10.4.32-MariaDB | Same server, separate restored database |
| Database | `sis_db` | `sis_db_portability_test` |
| Application | `C:\xampp\htdocs\rmis` | Private temporary copy under `web\ermis-test` |
| URL | Existing normal configuration retained | `http://127.0.0.1:18080/ermis-test/` |

MariaDB was started after confirming no existing database process/listener. A separate Apache configuration served the copied application; this does not establish that the original port-80 Apache instance works. The test copy used its own `config.local.php`, sessions, logs and PHP ini. Installed XAMPP configuration and the original application database configuration were not changed.

Apache's actual runtime, first using `C:\xampp\php\php.ini`, confirmed mysqli, mysqlnd, mbstring, fileinfo, OpenSSL and cURL loaded, but GD and ZIP disabled. Both extensions were then enabled only in the private test ini. All eight extensions were verified through HTTP before the final tests. The destination must enable GD and ZIP in the ini actually loaded by Apache and restart Apache. PHP 8.2.12 is tested; no other PHP version is certified here.

### Authoritative backup and clean restore

The live source contained **41 base tables, 431 columns, 95 indexes and 36 nonempty tables**. Live metadata reported **zero views, triggers, routines and events**. Inventory included column types/defaults/nullability, primary and other indexes, foreign keys, table engines/collations, AUTO_INCREMENT state, complete CREATE definitions and exact row counts for every table.

Verified source backup: `C:\Users\drexd\Documents\ERMIS Transfer\2026-10-03_181108\sis_db.sql`.

- Size: **213,395 bytes**.
- SHA-256: `a0208f1c6811c31df164230021720750aabd9c2d802792d53cf5b91c0536c93f`.
- Generated from actual `sis_db`, with schema/data and executable-object dump options; no executable objects existed to export.
- Checked CREATE statements for every source table and INSERT statements for every nonempty table.
- Imported into newly created `sis_db_portability_test`: **exit code 0, zero import-error bytes**.
- Before application tests, source/restored CREATE definitions, columns, indexes, foreign keys, AUTO_INCREMENT state and all table row counts matched: **zero differences**.
- A subsequent source-only comparison found its schema and row counts unchanged. This is not a row-by-row content checksum assertion.

The source was accessed for metadata, counts and export; test credentials, synthetic records, permitted evaluation changes and normal application presence/deadline/logging writes were confined to the restored database. No historical migration or source repair was run. The test database now contains test mutations and must not replace the authoritative source backup. The durable backup directory also contains private schema/restore evidence. Do not publish its contents or copy it into the web root.

### SQL reference review

The recorded 974 SQL source sites were compared with live table names, with manual review of missing-name candidates and the system checker's historical-column warnings. This is a lexical inventory plus targeted source review, not a proof resolving every dynamically assembled SQL expression.

The live schema includes the later faculty/student assignment, section assignment, deadline, notification and personnel support used by tested pages. Historical manifest expectations for `enrollment_request_subjects.academic_year`, `enrollment_request_subjects.semester` and `requirement_types.archived` do not establish required missing migrations: current period fields are read from the parent enrollment request, while requirement code uses its existing deletion/submission fields. No speculative columns were added.

`price_list` and `category_list` references remain in legacy `admin/prices` files, and `packages` in a legacy `inc/packages.php` fragment; those tables are absent in the live source. No active current navigation/include was identified for these fragments. They are outside the verified ERMIS workflows and would require separate support review before use. A `courses` candidate was a commented query; `information_schema` is the server metadata catalog, and several UPDATE-field candidates were lexical false positives. These were not treated as restore drift or grounds to alter business logic.

### Live HTTP and browser results

**58 of 58 HTTP checks passed** against the relocated application and restored database. The checks rejected PHP error output, unexpected authentication redirects and missing pages; mutation tests checked their expected success/failure JSON. Three XLSX downloads also contained a valid workbook archive. This verifies the exercised requests, not every visual detail or every action available on each page.

| Role / area | Exercised successfully |
| --- | --- |
| Public | Login, entry page, enrollment page, malformed-login rejection |
| Registrar | Login/dashboard, students/batch list/profile, evaluation form, grades, requirements, academic year, deadlines, report selection/enrollment report, settings, database backup |
| Enrollment Coordinator | Login/dashboard, students, enrollment requests, statistics, report statistics, enrollment report and tally |
| Evaluator | Login/dashboard, students, Evaluation Form, enrollment evaluation, permitted edit form and successful permitted grade save in the test DB |
| Faculty | Login/dashboard, subjects, grades, assigned students and assigned-grade views |
| Student | Login/dashboard, My Subjects, My Grades and Profile |
| Direct endpoints | Login success/failure, Master department create and malformed rejection, Users account create and malformed rejection, SystemSettings same-value save, Ajax dashboard success for all five roles; DBConnection exercised through normal bootstrap |
| Exports | Enrollment, promotion and statistics XLSX downloads; Registrar SQL backup |

Actual browser form logins also succeeded for all five roles, reaching their respective dashboards. Student subject/grade pages were opened in the browser; snapshots and a grade-page screenshot were retained privately. The final browser console/error inspection returned no messages. HTTP coverage is broader than browser interaction coverage; no claim is made that every workflow was completed through browser clicks.

The private Apache test environment used `E_ALL`, error logging and displayed errors. No PHP Warning, Notice, Deprecated, Fatal error, TypeError or schema-mismatch exception was found in the final exercised requests/log review. One earlier backup failure logged that mysqldump could not be discovered after relocating the test ini. Setting the supported `RMIS_MYSQLDUMP` override in the test copy resolved it, and the backup request passed. An initial student fixture lacked a linked active student record; the test selected an existing correctly linked account without changing source records. Neither issue was concealed by error suppression.

Apache also logged a stale PID-file warning when the private instance was restarted to load the test ini; it then started normally and served the successful tests. This was a test-server restart warning, not a PHP/schema failure. On October 4, the backup hash was rechecked and the two Apache processes identified by the exact private configuration path were stopped. Normal Apache and MariaDB were not stopped by this cleanup. The private files and restored test database were retained for review.

### Acceptance and remaining limits

| Required condition | Result |
| --- | --- |
| Actual source database backup succeeded | PASS; retained private logical export and hash |
| Clean restore succeeded | PASS; zero import errors and matching inventory/counts |
| Application connected to restored database | PASS; HTTP runtime probe and real database-backed requests |
| Important pages opened successfully | PASS; role-specific pages listed above |
| Role logins tested | PASS; five HTTP logins and five actual browser form logins |
| No unresolved fatal portability error remained | PASS within the tested current workflows and documented GD/ZIP/dump configuration |

No application business logic was changed in this validation pass. New CLI helpers are `tools/validate_transfer.php` and `tools/transfer_http_test.php`; both passed PHP syntax validation. The restore helper refuses to overwrite an existing test database. The HTTP helper deliberately mutates only the verified test database. Sanitized results are in `docs/portability/transfer-validation.json`; source checks and SQL candidates are in `live-system-check.txt` and `live-sql-reference-candidates.json`. Raw HTML, browser captures, cookies and test credentials remain in the private temporary evidence directory, outside the web root.

The earlier 368 PHPStan findings have not been declared resolved. Exhaustive grade release, enrollment approval/progression, concurrent changes, uploads/permissions failure cases, print layout, SMTP and offline CDN behavior remain outside this pass. A fresh physical-PC install remains an acceptance step; use the updated `PORTABILITY_CHECKLIST.md`, copy application files/uploads plus the current logical source export, and never copy MariaDB's data directory, system tables, ibdata/ib_logfile or Aria files between installations.

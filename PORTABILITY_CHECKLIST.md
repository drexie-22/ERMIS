# ERMIS portability checklist

The current working installation is the source of truth. These instructions preserve its records, uploads, roles and configuration. The audit did not modify the source database or run historical migrations; live test mutations were confined to the restored test database.

**A transfer requires BOTH the application files (including uploads) AND a current full `sis_db` export. Copying only `C:\xampp\htdocs\rmis` is not sufficient.**

October 3 live validation completed a local copied-folder/clean-database rehearsal: 58 HTTP checks and five browser role logins passed. The source database was not edited. Test records/accounts were changed only in `sis_db_portability_test`. A separate physical destination PC has not been tested.

Verified source export: `C:\Users\drexd\Documents\ERMIS Transfer\2026-10-03_181108\sis_db.sql` (213,395 bytes). SHA-256: `a0208f1c6811c31df164230021720750aabd9c2d802792d53cf5b91c0536c93f`. This backup contains private records; keep it outside the web root and shared source repository. Create another fresh backup if source records change after this snapshot. Never deploy the modified test database or test credentials as the authoritative source.

Known tested environment: **Windows 11 Pro 25H2, build 26200.9457; XAMPP 8.2.12; Apache 2.4.58 Win64; PHP 8.2.12; MariaDB 10.4.32**. Recommended PHP is **8.2.x matching the working XAMPP environment**, preferably the tested 8.2.12 package initially. Other PHP versions are not certified by this validation.

## 1. Prepare the source computer

- Obtain a **fresh actual database backup** from the working installation, together with the complete `uploads/` folder. Keep backups outside the web-accessible folder and protect them as student records.
- Do not substitute the old `database/sis_db.sql`, `sis_db1.sql`, `sis_db_registrars.sql`, or dated backup for the current database. They contain historical records and are not complete current installation templates.
- Keep the existing working folder and database intact until the destination has passed the regression checklist below.
- Copy application code, `vendor/`, `plugins/`, `assets/`, `dist/`, `libs/`, Excel templates, and all uploads. Preserve filename capitalization. Do not copy a machine-specific `config.local.php` without reviewing it.
- `.git`, `.kilo/worktrees`, screenshots, `node_modules` used for screenshots, debug/test scripts, cookies, logs and temporary audit output are development artifacts, not application runtime requirements. Retain your originals; do not publish their sensitive contents to other users.

## 2. Install XAMPP and required extensions

1. Install XAMPP on the destination, matching the versions above. PHP **8.2.12** has now been exercised through Apache and real HTTP/browser workflows. Composer's PHP 8.0 package floor is not an application compatibility certification: PHP 7.x, 8.0, 8.1 and 8.3 were not tested.
2. Use XAMPP's bundled **MariaDB** for the least migration-language mismatch. Historical SQL includes MariaDB-specific `ADD COLUMN/INDEX IF NOT EXISTS`; do not assume those scripts run unchanged on Oracle MySQL.
3. Enable the extensions used by the app and installed libraries: `mysqli`, `mysqlnd` (prepared statement `get_result`), `pdo_mysql`, `session`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `SimpleXML`, `xml`, `xmlreader`, `xmlwriter`, `zip`, and `zlib`.
4. Use XAMPP Control Panel → Apache → Config → PHP (php.ini), and confirm this is the file actually loaded by Apache. Uncomment `extension=gd` and `extension=zip`, save and restart Apache. The original Apache runtime probe confirmed both were disabled; mysqli/mysqlnd/mbstring/fileinfo/openssl/curl were loaded. A private test-only ini with GD/ZIP enabled successfully generated enrollment, promotion and statistics XLSX files. The installed `C:\xampp\php\php.ini` was not changed. CLI `-d extension=...` does not enable extensions for Apache.
5. Confirm Apache loads PHP, `mod_rewrite` and `mod_headers`, and allows `.htaccess` overrides for htdocs. The isolated Apache rehearsal loaded these modules and served the relocated app on loopback port 18080. Do not copy that temporary test server configuration to a destination; use the destination XAMPP configuration and documented app overrides.

## 3. Copy the application and start services

1. Copy the project to `<XAMPP>/htdocs/rmis` (another folder name is supported by detected URLs).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel. Resolve service/port conflicts before troubleshooting PHP.
3. Confirm the document root and PHP module point at this XAMPP installation, not a second installed PHP.
4. Browse to `http://localhost/rmis/`, or include Apache's nondefault port, e.g. `http://localhost:8080/rmis/`.
5. For an Apache Alias/reverse proxy whose public path differs from the filesystem path, configure `base_url` explicitly as below. HTTPS requests are detected without trusting forwarded headers.

## 4. Import the actual database

1. On a new destination, create/select `sis_db` with `utf8mb4`, then import the **fresh full source backup** using phpMyAdmin or the matching MariaDB client. Do not import into a destination database that already contains records without a reviewed merge/restore plan.
2. Check the import result for errors, not just the progress bar. Large dumps may need the command-line client or higher phpMyAdmin/PHP limits.
3. Verify table counts, indexes, foreign keys, AUTO_INCREMENT properties, views/triggers/routines/events and representative record counts against the source. Retain a protected pre-import backup when restoring an existing destination.
4. Do not run every SQL file alphabetically. `migration_sections.sql` deletes/renames old sections; `migrate_section_naming.sql`, ownership backfills and other historical migrations can change records. They are **not** part of this portability fix.
5. Run the diagnostic below. If `student_section_assignments` alone is missing, review `database/migrations/ermis_portability_fix.sql` against the destination's parent table definitions, then apply only if needed. It uses the existing established definition, adds no assignments, and does not modify an existing table. It was not executed by this audit.
6. Other missing tables/columns need comparison with the working source. Consult `docs/portability/DATABASE_DEPENDENCIES.md`, `schema-alterations.json` and the original migrations; do not manufacture fields or disable constraints to hide import errors.

## 5. Configure database and URLs once

Defaults remain `localhost`, user `root`, empty password, database `sis_db`, port `3306`. No password or account was silently changed.

Copy `config.local.example.php` to `config.local.php` only if overrides are necessary, uncomment and set the appropriate constants:

```php
<?php
// Use credentials authorized for this computer's database.
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'sis_db');
define('DB_PORT', 3306);
// Optional for aliases/proxies; always include the trailing slash.
// define('base_url', 'http://localhost/rmis/');
// Optional when executable discovery cannot locate the destination's binary.
// define('RMIS_MYSQLDUMP', 'D:/xampp/mysql/bin/mysqldump.exe');
```

Alternatively set `RMIS_DB_HOST`, `RMIS_DB_USER`, `RMIS_DB_PASSWORD`, `RMIS_DB_NAME`, `RMIS_DB_PORT`, `RMIS_BASE_URL`, and `RMIS_MYSQLDUMP` in the server environment. Defined constants take precedence over environment variables. Restart Apache after changing its environment. Keep real credentials private.

The backup and active report connections now share these values. Historical debug scripts/tests may still contain their original local credentials; do not use them as application connection configuration.

## 6. Writable paths, sessions, uploads and time

- Ensure `uploads/`, `uploads/requirements/` and `tmp/` exist. Preserve their existing contents. The requirements uploader can create its child directory, but the Apache account needs permission on the parent.
- Give the Apache account write access to the upload directories, PHP temporary directory and `session.save_path`. Avoid granting broad permissions to unrelated folders.
- Review `session.save_path` in the destination `php.ini`; a copied `C:\xampp\tmp` value will fail if XAMPP is installed on another drive. Do not copy old browser sessions/cookies as a login mechanism.
- Review `upload_max_filesize`, `post_max_size`, `upload_tmp_dir`, `memory_limit` and `max_execution_time` for the existing uploads/export workload. `post_max_size` must allow multipart overhead as well as the file. Audited CLI limits were 40M/40M.
- PHP timezone is `Asia/Manila`; application database connections use session offset `+08:00`, which does not require MySQL timezone tables. No database global timezone or stored timestamps were changed.
- Windows clock/timezone and database server startup settings must also be correct. Review historical timestamps before importing backups made with a different timezone.
- Include `assets/geography/philippines.json`; address selection/validation requires that local hierarchy. Preserve the existing report workbook templates as well as uploads.

## 7. Run read-only diagnostics

From the project directory in PowerShell:

```powershell
& '<XAMPP>\php\php.exe' tools/system_check.php
```

Substitute the real XAMPP path. The checker is **CLI only**, not linked in navigation, never loads `config.php`, and uses connection/session settings plus SELECT/SHOW metadata queries without changing stored data. It reports PHP/extensions, files, writable paths, connection/database, known table/column candidates, timezone and dump discovery. Exit status 1 means at least one failed check. Historical schema variants are warnings requiring review, not automatic migration instructions.

Run as an account with equivalent filesystem access to Apache. The initial restricted audit process reported the external session directory as unwritable; a follow-up outside that sandbox passed. Check using the destination Apache account. CLI and Apache can load different php.ini files; confirm the Apache configuration separately.

## 8. Schema-only template versus actual backup

Live follow-up: the authoritative source has **41 tables / 431 columns / 95 indexes**. The verified export restored into a newly created `sis_db_portability_test` with equal DDL, columns, indexes, foreign keys, AUTO_INCREMENT values and all table row counts. It contained data in 36 tables. Import exit status was 0 with zero error bytes. There were no source views, triggers, routines or events to restore. See `docs/portability/transfer-validation.json` and the final audit section; earlier unavailable-server statements below describe the initial audit only.

- **Actual backup:** Registrar's existing Back Up Database action exports all current database records. It requires `proc_open`, a matching dump binary and database privileges for tables/triggers/routines/events. It validates exit status and file size and does not return partial dumps as successful downloads. Include uploads separately. Stop concurrent schema changes during a backup; single-transaction consistency depends on transactional tables.
- **Schema/install template:** once the working database is online, run `php tools/export_install_schema.php <new-output.sql>`. This developer-only utility refuses to overwrite a file and exports table definitions plus an explicit configuration/reference seed allowlist. It excludes student/account/grade rows and passwords; existing school settings are retained. No default administrator password is introduced. Review current academic period, reference rows and asset paths before using it.
- The generator stops if known required tables are absent or if views/triggers/routines/events need manual review. Its metadata account must be able to see all objects. It cannot certify every dynamically constructed SQL column.
- A verified final installation SQL **could not be produced in this audit**, because the live server refused connections and bundled SQL has conflicting/incomplete historical definitions. Do not treat the schema manifest or optional migration as a full install database.
- Import a generated schema only into a new empty database. A blank installation still needs authorized accounts, programs, curriculum, prerequisites and personnel setup; transfer those through an approved setup process. For moving the current working system, use the full fresh backup instead.

If PHP uses an ini outside its normal XAMPP location, executable discovery may need `RMIS_MYSQLDUMP` in `config.local.php`. This was reproduced in the rehearsal and resolved by pointing that override at the installed `mysqldump.exe`. Set the destination's own executable path; do not copy the source path blindly.

### Clean restore rehearsal and destination acceptance

1. Install a fresh, matching XAMPP normally. **Do not copy the source MySQL data directory, `mysql` internal system tables, `ibdata*`, `ib_logfile*`, or Aria internal files.** Transfer application/runtime assets and the verified logical SQL export only.
2. Import into a new empty database using the destination's MariaDB client. Never rehearse over the working `sis_db`. Check import errors and compare the source snapshot's table definitions, indexes, foreign keys, auto increments and row counts before logging in (normal application use updates presence/log/deadline state).
3. Point only the copied test app's `config.local.php` at the test database. Confirm the resolved database name before making requests. Use private test credentials only on the restored copy; never reset source passwords for a rehearsal.
4. Verify extensions via the Apache PHP runtime, not only CLI. Keep any diagnostic endpoint local/private and remove it afterward. Run with E_ALL in the test server and inspect PHP/Apache logs. Do not publish PHP diagnostics in production.
5. Run all five role workflows below, test valid saves and invalid inputs, verify report XLSX files and the Registrar backup download, then repeat the source schema/count comparison to confirm source isolation.
6. Only switch destination users to the copied installation after its own acceptance run passes. The October 3 result proves a local relocated-folder/clean-DB restore on the same PC; a different physical PC must still repeat these checks.

The CLI helper `tools/validate_transfer.php --restore-test` refuses an existing `sis_db_portability_test`; it never overwrites it. It reads the source, saves a private export, creates the separate DB, imports and compares. It requires permission to create the test database and is not a production-page action. The test DB from this rehearsal remains for inspection, so rerunning that command will intentionally stop. `--compare-source <private-evidence-directory>` performs the final read-only source comparison. Do not run the HTTP fixture harness against production: it asserts the restored DB name and changes only test-copy accounts/records.

## 9. Initial login and regression checklist

Use the existing active accounts carried by the current backup. Roles remain: 1 Registrar, 2 Enrollment Coordinator, 3 Evaluator/Records, 4 Faculty, 5 Student. No login credentials were reset or created.

On a restored **test copy**, verify:

- Each role can log in/out, retains the correct navigation, and cannot access another role's restricted pages.
- Registrar: dashboard; student list/profile; grades; promotional/enrollment reports; requirements; academic year; grade deadlines; activity logs; announcements; school identity.
- Enrollment Coordinator: student list/new student; requests; review/approval; enrollment report; statistics/province statistics/tally sheet; progression.
- Evaluator: student list; evaluation form; permitted editing; NSTP/admission data; prerequisites and approved history.
- Faculty: own assigned subjects/students; no duplicate ownership for the same student/subject/period; grade encoding; submission deadlines; approvals; email if configured.
- Student: login; subjects; grades; profile; announcements/requirements; approved subject rendering.
- A final grade appears only with all three period grades; check `(Prelim + Midterm + Final) / 3`, weighted semester GWA and unit-weighted overall GWA using known records.
- Upload/download an allowed sample attachment; confirm its path survives folder relocation; test intended upload limits and denied types on a test copy.
- Open every report/print view and download/reopen XLSX/Word outputs. Confirm logos, fonts and page layout.
- Create a fresh backup, then restore it into a separate test database and compare schema/record counts. Do not restore over the working database for this check.
- Watch PHP/Apache/MariaDB logs and browser console/network requests for warnings, fatal errors, missing assets, failed AJAX and malformed responses.

## 10. Common errors

| Symptom | Check |
| --- | --- |
| Connection refused / error 2002 | Start MariaDB; verify host/port and conflicting service. PHP cannot repair a stopped server. |
| Host 'localhost' not allowed / 1130, or access denied / 1045 | Have the database administrator check the destination account's host-specific grants and password. `localhost` and `127.0.0.1` may resolve to different account/transport rules. Do not switch hosts blindly, enable skip-grant-tables, or copy mysql system tables between versions. |
| Unknown database / table / column | Import the current full backup; compare schema and import errors with source. Do not apply all old migrations. |
| GD/ZIP function/class missing | Enable those extensions in the PHP configuration actually serving the app; restart Apache. |
| `start_loader` undefined | Check `dist/js/script.js` exists and loads, jQuery/script order, base URL and browser console. Do not mask all JavaScript errors. |
| Master/class/include missing | Copy the complete case-correct class tree; verify `config.php`, `initialize.php`, `DBConnection.php`, `Master.php` and helpers. |
| Broken assets/AJAX after renaming folder | Check detected base URL; configure it for aliases/proxies; clear browser cache. |
| Login does not persist | Verify writable session directory, cookie hostname/path, HTTP/HTTPS consistency and that headers are not preceded by PHP errors. |
| Backup failure | Check dump executable, `proc_open`, temporary directory, database privileges and PHP error log. Credentials are not put in command arguments. |
| Blank QR/font/client-side export offline | Some pages still use cdnjs/Google Fonts. These were documented, not replaced. |
| Email skipped | `PHPMailer` is not in the installed dependency set. Review/install the intended mail dependency and configure the existing `RMIS_SMTP_*` settings before expecting delivery. |

There is no audited in-app restore endpoint; use an appropriately controlled database restore process. Full destination workflows and restore correctness remain **NOT AUTOMATICALLY VERIFIED** until these checks run against an online test installation.

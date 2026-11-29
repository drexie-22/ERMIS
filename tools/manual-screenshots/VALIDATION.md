# Authenticated screenshot library

All five supplied accounts authenticated successfully. Public and authenticated role
captures have run. Read user_manual_screenshots/missing_coverage_report.txt for current
coverage and quality_summary.json for application errors; do not infer completeness
from the number of images.

The latest source integrity check found the production users table changed since the
copy baseline. The other 40 table checksums matched. This comparison does not identify
who changed that table. The documentation principal remains restricted to sis_db_manual.

Validation performed:

- Login smoke test passed and both login tabs were visually reviewed.
- Localhost, documentation mode, database identity, instance, target-only grants and denied production access are checked before authentication/capture.
- All five role sessions authenticated; no credentials are printed or photographed.
- Seven Node safety tests pass, including blocked business writes and grade-creating GET requests.
- Captures use a 1440 x 900 CSS viewport at 2x scale, with full pages and overlapping readable sections.
- Representative evaluator workflow, registrar settings, student details and faculty grade images were visually checked. This is a sample review, not a claim that every image was manually inspected.
- Source and runtime inventories, per-role failures and consolidated artifact verification are retained.
- Original application files were not edited. Production users checksum differs from the initial baseline as described above.

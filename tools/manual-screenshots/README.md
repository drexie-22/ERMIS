# Authenticated screenshot library

All five supplied accounts authenticated successfully. Public and authenticated role
captures have run. Read user_manual_screenshots/missing_coverage_report.txt for current
coverage and quality_summary.json for application errors; do not infer completeness
from the number of images.

The latest source integrity check found the production users table changed since the
copy baseline. The other 40 table checksums matched. This comparison does not identify
who changed that table. The documentation principal remains restricted to sis_db_manual.

# ERMIS isolated screenshot environment

The screenshot server uses **sis_db_manual** at **http://localhost:8765/rmis/**.
Normal ERMIS at http://localhost/rmis/ retains its original files and sis_db configuration.

## Completed

- Copied all 41 InnoDB tables with a consistent, non-locking mysqldump snapshot.
- Verified matching source/copy checksums for all 41 tables immediately after import.
- Created a randomly named database account with privileges only on sis_db_manual.
- Created a separate application tree in .runtime/app and separate PHP sessions.
- Redirected three hard-coded report connections only in that copied tree; excluded the emergency mutation script and root diagnostic/backup scripts.
- Pseudonymized personal details in the copy. Original IDs, relationships, grades, workflow statuses, years, semesters, settings, and login credentials are retained. Public student identifiers and names are now clearly marked demo values.
- Captured and visually checked Personnel and Student login tabs, with no authentication.
- Verified all original sis_db table checksums remain unchanged after setup and capture.

## Protection

router.php binds the documentation application to a separate localhost PHP server.
Every request requires an unpredictable local token. A request without it returns 403.
The health endpoint queries SELECT DATABASE() using the actual application principal,
verifies its grants, and verifies that a SELECT against sis_db is denied.

Before authenticated work, environment.mjs checks localhost, the instance identifier,
documentation mode, database exactly sis_db_manual, target-only privileges, denied
production access, local credentials file, Git exclusion, existing output directory,
privacy preparation, and populated role credentials. Authentication and full capture
also require a successful, visually reviewed login test for the same instance.

The server disables PHP email and process-execution functions. Browser requests are
same-origin and allowlisted; unknown GET/POST requests are blocked. No destructive
business actions are enabled. The application can perform normal automatic maintenance
and login writes inside the copy. This is not the obsolete SELECT-only approach.

Private credentials, tokens, SQL snapshot, copied source/data, sessions, browser binaries,
and npm cache are ignored by Git. Apache access to the tooling and output directories
is denied. Open the gallery as a local file. Do not publish .runtime or .auth.

## Authenticated capture

credentials.local.json is populated and Git-ignored. Each role uses the keys
`username` and `password`, with credentials as values. Never publish this file.
Four disposable workflow samples were added only to the copy; see workflow_sample_audit.json.
Existing assignments and linked student records supply faculty and student screens.

## Run from this directory

    npm test
    npm run capture:login
    node batch.mjs public registrar enrollment_coordinator evaluator faculty student
    node aggregate.mjs

The login command needs no account credentials, but requires the local file to exist
and be ignored by Git. It uses the installed Chromium under .browsers. Authenticated
commands abort while any required credential entry is empty. Browser runs never use
the ordinary localhost/rmis URL.

start-server.ps1 starts the private server in a hidden window. If local PowerShell
policy disallows script files, run its reviewed commands interactively; do not change
machine execution policy. The running server PID is recorded in .runtime/server.pid.
To stop it, inspect that PID and verify it is this documentation PHP server first.

Provisioning commands (already run; **do not rerun against the existing target**):

    C:/xampp/php/php.exe database.php inspect
    C:/xampp/php/php.exe database.php clone
    node prepare-environment.mjs
    C:/xampp/php/php.exe anonymize-copy.php

clone refuses any existing sis_db_manual rather than overwriting it. Preparation also
refuses to overwrite an existing application snapshot. No reset/drop command is provided.

Read-only production integrity check:

    C:/xampp/php/php.exe database.php verify-source

The baseline is the checksum taken at copy time. If normal ERMIS users later change
sis_db, this check will report the changed tables; investigate rather than resetting it.

## Discovery and complete capture

policy.mjs permits reviewed routes, read-only AJAX, and session-only view filters.
Business submissions and unknown requests remain blocked. Exact public CDN URLs are
fulfilled from a local cache, without sending credentials or the tooling header remotely.

Steps support click, select, fill, scroll, and client-side validation. Nested recipes
can open a parent tab, sub-tab, then a modal. The crawler retains query parameters and
role-specific contexts. Unknown actions, popups, native dialogs, missing states, failed
assets, page caps, and unreviewed routes remain explicit coverage gaps.

navigation_inventory.txt contains source candidates and a LIVE BROWSER DISCOVERY section.
The initial 1,612 references include non-UI/legacy source; they are not 1,612 proven screens.
A source inventory cannot establish complete role access. Runtime discovery has run for every role. Native JS dialogs are dismissed and flagged because
page screenshots do not include browser chrome; DOM modals can be captured normally.

Full-page PNGs and overlapping sections keep text at native size. Credentials are never
photographed. Empty password fields remain readable; populated ones are masked. Review
virtualized tables, horizontal/internal scrolling, report filters, and print layouts with
explicit steps. A default page screenshot does not establish action-state coverage.

## Output

../../user_manual_screenshots contains the gallery, text/JSON manifest, source/runtime
inventories, missing_coverage_report.txt, and these audit artifacts:

- database_copy_audit.json: source snapshot and initial matching checksums.
- environment_audit.json: isolated file changes and deployment identity.
- production_integrity.json: latest source checksum comparison.
- privacy_audit.json: copy-only anonymization changes.
- login_test_report.json: PNG dimensions/bytes, database proof, assets, errors, visual QA.
- coverage.json: unresolved source/runtime coverage and capture failures.

Status LOGIN SMOKE TEST PASSED means only that both login tabs passed. It is not complete
manual coverage. Read the consolidated reports for the latest coverage and limitations.

## Resuming and repairing

Only run one capture at a time; all roles share a manifest. batch.mjs refreshes each
role session before capture. aggregate.mjs consolidates per-role inventories and verifies
PNG hashes and dimensions; run it after all captures finish.

For targeted repairs, supply a JSON array of URLs:

    node auth.mjs registrar
    node capture.mjs --role registrar --scenes --resume --targeted --seeds repair-registrar.json

An integrity mismatch is reported, never reset or repaired. Existing application PHP
errors are left visible in quality reports; production application files are unchanged.

# Coordinator Dashboard: current academic-year population

## Root cause

The active period is `2026-2027 / First Semester`. The database has **31 distinct
students in academic_history for 2026-2027**, all with processed progression
records, and **zero enrollment requests for that year**.

Previously, `admin/home.php` joined enrollment_requests to student_list and
required an Approved request for the active year and semester. The Full Statistics
page (`admin/enrollment/statistics.php`) repeated that restriction for population,
sex, type, course, year level, course/year groups, province and trend counts.
Progression creates an academic snapshot without requiring a new request, so all
those students were excluded.

## Corrected source

Both pages now use the read-only `CoordinatorAcademicPopulation` aggregation.
Academic-year membership comes from `academic_history`, using the existing
normalized-year snapshot retrieval. It also retains valid legacy subject-ledger
evidence and approved legacy requests that predate snapshot creation. A current
master record alone, an older-year record alone, or a pending/rejected request
alone does not establish membership. Archived student identities are excluded.

The source returns one row per internal student ID for the selected year. It
selects one deterministic year snapshot even when multiple semesters/history
rows exist, and merges legacy evidence by the same identity. No subject or request
JOIN can multiply a student. Every population statistic uses that unique roster.

Course and year level come from the selected-year snapshot, rather than today's
master fields. Missing legacy academic fields remain unassigned rather than
inventing historical course/year values. Sex and present address use the existing
personal-data columns. Province matching retains the existing explicit Region I
province-name convention and unclassified count.

Regular and Transferee still mean **admission type**, not Regular/Irregular
academic standing. Type uses the selected year's approved request when present,
otherwise the progressed student's existing admission type. The existing blank
type fallback is retained. Historical academic statuses are not changed.

Population totals cover the selected **academic year**, including snapshots from
any semester. The existing semester selector continues to scope request activity.
Pending Requests, Rejected and Approved This Semester remain request-specific;
they correctly remain zero when no such requests exist. Progression is not
misrepresented as a newly approved request. Trend counts use each student's first
recorded year-entry date and count each student once.

## Actual before / after: 2026-2027

| Population statistic | Before | After |
|---|---:|---:|
| Total Enrolled, existing card label | 0 | 31 |
| Male | 0 | 16 |
| Female | 0 | 15 |
| Regular admission type | 0 | 24 |
| Transferee admission type | 0 | 7 |
| Computer Science | 0 | 11 |
| Criminology | 0 | 10 |
| Hospitality Management | 0 | 10 |
| Ilocos Norte | 0 | 5 |
| Ilocos Sur | 0 | 5 |
| La Union | 0 | 11 |
| Pangasinan | 0 | 10 |

Year-level totals are 30 students in 3rd Year and 1 in 2nd Year, exactly matching
the 2026-2027 snapshots. These values were read from the real database; no real
student was added or progressed during testing.

The machine-readable read-only before/after audit is
[`COORDINATOR_DASHBOARD_POPULATION_COUNTS.json`](COORDINATOR_DASHBOARD_POPULATION_COUNTS.json).

## Files changed

Production:

- `admin/home.php`: replaces Coordinator request-only population counts with the
  shared academic-year roster. Registrar and other role sections are unchanged.
- `admin/enrollment/statistics.php`: reuses that roster for existing cards and
  sex/course/year/type/province/group/trend sections and their existing filters.
  Academic-year/semester options include academic-history records.
- `classes/CoordinatorAcademicPopulation.php`: new read-only aggregation shared
  by the two pages; no duplicated progression or enrollment-writing logic.

Tests: `CoordinatorAcademicPopulationTest.php`,
`CoordinatorDashboardPopulationPagesTest.php`, and the Dashboard population
expectation in `AcademicStatusViewsTest.php`. Documentation includes this report,
the count audit, and a later-revision note in the prior status investigation.

No change to Student Lists, Student Profile, academic-history retrieval, academic
standing logic, progression writers, report exports, or database schema.

## Verification

- **101 fixture checks:** use the actual Student Progression service to progress
  30 students into 2026-2027. The old query returns 0 and the corrected roster
  returns 30. Approve five new applicants through the real approval handler:
  counts rise individually to 35, preserving all progressed students. Verify sex,
  admission type, courses, provinces, historical fields, filters, archived and
  previous-year exclusions, pending/rejected counts, and duplicate semesters,
  snapshots, subjects and requests. All writes use connection-local temporary
  tables; the previous year's original rows remain byte-for-byte unchanged.
- **148 live HTTP checks:** Dashboard cards and Full Statistics sections match
  the real 31-student roster, including course/year/type/sex filters and provinces.
  Same six Dashboard cards and same eight Full Statistics cards. Literal HTML and
  CSS match captured pre-change source exactly; no layout, button, column or
  stylesheet change. Protected Student List/Profile/progression source hashes
  and real student/academic/enrollment/subject/grade/progression data hashes remain
  unchanged.
- Existing checks passed: 189 live academic-status/batch comparisons, 966
  historical profile/list checks, 296 historical list/report/export/ID checks,
  806 enrollment validation/persistence checks, 141 layout regression checks and
  63 course/year/approval workflow checks.
- PHP syntax checks passed for both page changes and the shared aggregation.

No migration or historical-data correction was needed. The historical academic
standing question from the earlier investigation remains separate from Dashboard
population membership and admission-type counts.

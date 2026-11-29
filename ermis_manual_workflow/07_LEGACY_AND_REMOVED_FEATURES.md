# Removed, legacy and unreachable candidates

| Candidate | Classification | Current evidence / manual treatment |
|---|---|---|
| General Class / classroom / classes | REMOVED; LEGACY / NOT USER-REACHABLE | admin/index.php returns 403 for class/classes/classroom pattern; Master rejects save_student_classroom/delete_student_classroom/delete_classroom. Excluded from both manuals. |
| General Section creation/student section entry | LEGACY / NOT USER-REACHABLE through normal menus | No current sidebar. Evaluator section blocked; section/enter_students maps to students. Existing Section selector in Faculty Add Subject remains current and must be described as assignment metadata. |
| Residual Class table heading in faculty/view_faculty | CURRENT residual label / conflict | A heading survives in Registrar Faculty details. It is not a Class-management module and receives no manual Class chapter. |
| Student enrollment.php, enrollment/apply actions, add_drop.php, academic_status.php | LEGACY / NOT USER-REACHABLE through Portal allowlist | student/index.php permits only seven current pages. Do not teach returning applications/add-drop/status pages. Direct-source endpoints are not proof of normal reachability. |
| Student registration via register_student | LEGACY / NOT USER-REACHABLE | Current login entry is ENROLL NOW and submit_enrollment_form. Commented Create Student Account in Student Details is not a current function. |
| Evaluator eval_student / view_student | LEGACY destination for Evaluator | Front-controller redirects to eval_student_new. Registrar Evaluate link still targets eval_student and is current for Registrar: do not declare that entire file unreachable. |
| Generic evaluation/credited/transfer history maintenance | BROKEN current controls | Existing record View/Print reachable; six save/delete actions absent. Separate current save_transferee_grade is documented. |
| Old report backups/inline status/remarks editors | LEGACY / NOT USER-REACHABLE from current register | Current reports use register_context/shared Excel. Source backup pages and old Ajax mutation functions are not final manual procedures. |
| Scholarship/TVET/price/department/year/system-info maintenance | LEGACY / NOT USER-REACHABLE from normal current navigation | Old files/columns/dependencies persist. Course modal Department selector and year-level database values are dependencies, not separate manual chapters. |
| Student evaluation_print endpoint | CONDITIONAL endpoint, no current student link | Staff Print Assessment current. Owner/token permission does not establish a student menu/button. Public success only CLOSE. |
| Student notification endpoints/table | NOT USER-FACING currently | Stored notification data exists; no current student bell/history page. Personnel Notifications is current and separate. |
| Root diagnostic/test/emergency scripts | NOT USER-FACING | Not manual procedures; never execute emergency mutation scripts to verify features. |
| Old screenshot/doc directories | SECONDARY evidence only | Refreshed current source/UI wins. No screenshot was certified solely by its archive presence. |

Source evidence: admin/index.php, admin/inc/navigation.php, student/index.php, classes/Master.php dispatcher; full file hashes and action references in evidence/.

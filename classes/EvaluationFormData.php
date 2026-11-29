<?php
require_once __DIR__.'/AcademicGwa.php';

/** Read-only projection of the existing curriculum and official academic record. */
class EvaluationFormData
{
    public static function load(mysqli $conn, $studentId)
    {
        $studentId = (int)$studentId;
        $student = $conn->query("SELECT st.*, cl.id AS course_id
            FROM student_list st LEFT JOIN course_list cl
              ON TRIM(cl.name)=TRIM(st.course) AND cl.delete_flag=0
            WHERE st.id={$studentId} AND st.delete_flag=0
            ORDER BY cl.status DESC, cl.id LIMIT 1")->fetch_assoc();
        if (!$student) return null;
        $student['fullname'] = strtoupper(trim($student['lastname'].', '.$student['firstname'].' '.($student['middlename'] ?? '')));

        $ranks = array();
        foreach ($conn->query('SELECT year, alt FROM year_level')->fetch_all(MYSQLI_ASSOC) as $year) {
            $ranks[$year['year']] = (int)$year['alt'];
        }
        $rank = function ($year) use ($ranks) {
            if (isset($ranks[$year])) return $ranks[$year];
            return preg_match('/\d+/', (string)$year, $m) ? (int)$m[0] : 0;
        };
        $courseId = (int)($student['course_id'] ?? 0);
        // Retain inactive/historical subjects already taken, without creating any records.
        $subjects = $conn->query("SELECT sl.* FROM subject_list sl
            WHERE (sl.course_id={$courseId} AND sl.status=1)
               OR EXISTS (SELECT 1 FROM subjects_history sh WHERE sh.student_id={$studentId} AND sh.subject_code=CAST(sl.id AS CHAR))
            ORDER BY sl.id")->fetch_all(MYSQLI_ASSOC);
        $history = $conn->query("SELECT * FROM subjects_history WHERE student_id={$studentId}
            ORDER BY academic_year, FIELD(semester,'First Semester','Second Semester','Summer'), id")->fetch_all(MYSQLI_ASSOC);
        $academic = $conn->query("SELECT * FROM academic_history WHERE student_id={$studentId}
            ORDER BY dor, id")->fetch_all(MYSQLI_ASSOC);
        $bySubject = array();
        foreach ($history as $attempt) $bySubject[(int)$attempt['subject_code']][] = $attempt;

        $admission = '';
        $anchor = null;
        foreach ($academic as $record) {
            $ay = self::academicYear($record['school_year']);
            if ($admission === '') {
                $admission = self::period($record['semester'], $ay);
                if ($admission === '' && !empty($record['dor']) && $record['dor'] !== '0000-00-00') {
                    $admission = date('F j, Y', strtotime($record['dor']));
                }
            }
            if ($anchor === null && $ay !== '' && $rank($record['year']) > 0) {
                $anchor = (int)$ay - $rank($record['year']) + 1;
            }
        }
        // A registration can provide admission information before grades exist.
        if ($admission === '') {
            // Older installations do not contain this optional legacy source.
            // Keep admission blank when no historical source exists; do not invent a date.
            $legacyTable = $conn->query("SELECT 1 FROM information_schema.tables
                WHERE table_schema = DATABASE() AND table_name = 'student_registrations'");
            if ($legacyTable && $legacyTable->num_rows > 0) {
                $registration = $conn->query("SELECT semester,academic_year FROM student_registrations
                    WHERE student_list_id={$studentId} AND status='Approved' ORDER BY date_created,id LIMIT 1")->fetch_assoc();
                if ($registration) $admission = self::period($registration['semester'], self::academicYear($registration['academic_year']));
            }
        }

        $blocks = array();
        $knownPeriods = array();
        $overall = AcademicGwa::emptyAccumulator();
        $add = function ($subject, $attempt, $semester, $ay) use (&$blocks, &$overall, $rank) {
            $year = (string)$subject['year_level'];
            $key = json_encode(array($year, $semester, $ay));
            if (!isset($blocks[$key])) {
                $shortSemester = array('First Semester'=>'1st Semester', 'Second Semester'=>'2nd Semester')[$semester] ?? $semester;
                $blocks[$key] = array('year_level'=>$year, 'rank'=>$rank($year), 'semester'=>$semester,
                    'academic_year'=>$ay, 'label'=>$shortSemester.($ay !== '' ? ', AY: '.$ay : ', '.$year),
                    'rows'=>array(), 'units'=>0, 'accumulator'=>AcademicGwa::emptyAccumulator());
            }
            $grade = self::approvedFinal($attempt ?? array());
            $actualSemester = trim((string)($attempt['input_semester'] ?? ''));
            $actualAy = trim((string)($attempt['input_academic_year'] ?? ''));
            if ($actualSemester === '') $actualSemester = trim((string)($attempt['semester'] ?? ''));
            if ($actualAy === '') $actualAy = trim((string)($attempt['academic_year'] ?? ''));
            $row = array('subject_id'=>(int)$subject['id'], 'history_id'=>(int)($attempt['id'] ?? 0),
                'code'=>$subject['code'], 'title'=>$subject['title'] ?? '', 'unit'=>$subject['unit'],
                'prerequisite'=>$subject['prerequisite'] ?? '', 'final_grade'=>$grade,
                'reenroll_1'=>$attempt['reenroll_1'] ?? '', 'reenroll_2'=>$attempt['reenroll_2'] ?? '',
                'actual_semester'=>$actualSemester, 'actual_academic_year'=>$actualAy,
                'completion'=>trim((string)($attempt['completion_1'] ?? '').' '.(string)($attempt['completion_2'] ?? '')));
            $blocks[$key]['rows'][] = $row;
            $blocks[$key]['units'] += is_numeric($subject['unit']) ? (float)$subject['unit'] : 0;
            // Same approved, positive-grade / positive-unit weighted calculation as the old form.
            AcademicGwa::add($blocks[$key]['accumulator'], $grade, $subject['unit']);
            AcademicGwa::add($overall, $grade, $subject['unit']);
        };
        foreach ($subjects as $subject) {
            foreach ($bySubject[(int)$subject['id']] ?? array() as $attempt) {
                $semester = trim((string)$attempt['semester']) ?: trim((string)$subject['semester']);
                $ay = self::academicYear($attempt['academic_year']);
                $add($subject, $attempt, $semester, $ay);
                $periodKey = json_encode(array($subject['year_level'], $semester));
                if ($ay !== '' && (!isset($knownPeriods[$periodKey]) || strcmp($ay, $knownPeriods[$periodKey]) < 0)) {
                    $knownPeriods[$periodKey] = $ay;
                }
                if ($anchor === null && $ay !== '' && $rank($subject['year_level']) > 0) {
                    $anchor = (int)$ay - $rank($subject['year_level']) + 1;
                }
            }
        }
        if ($anchor === null) {
            // The current enrollment request provides a cohort anchor, never a completed-subject period.
            $request = $conn->query("SELECT academic_year FROM enrollment_requests
                WHERE student_id={$studentId} AND status<>'Rejected' ORDER BY id DESC LIMIT 1")->fetch_assoc();
            $ay = self::academicYear($request['academic_year'] ?? '');
            if ($ay !== '' && $rank($student['year']) > 0) $anchor = (int)$ay - $rank($student['year']) + 1;
        }
        foreach ($subjects as $subject) {
            if (!empty($bySubject[(int)$subject['id']])) continue;
            $semester = trim((string)$subject['semester']);
            $periodKey = json_encode(array($subject['year_level'], $semester));
            $ay = $knownPeriods[$periodKey] ?? '';
            if ($ay === '' && $anchor !== null && $rank($subject['year_level']) > 0) {
                $start = $anchor + $rank($subject['year_level']) - 1;
                $ay = $start.'-'.($start + 1);
            }
            $add($subject, null, $semester, $ay);
        }
        $blocks = array_values($blocks);
        usort($blocks, function ($a, $b) {
            return ($a['rank'] <=> $b['rank']) ?: strcmp($a['academic_year'], $b['academic_year'])
                ?: (self::semesterRank($a['semester']) <=> self::semesterRank($b['semester']));
        });
        foreach ($blocks as &$block) {
            usort($block['rows'], function ($a, $b) { return ($a['subject_id'] <=> $b['subject_id']) ?: ($a['history_id'] <=> $b['history_id']); });
            $block['gwa'] = AcademicGwa::format($block['accumulator']);
            unset($block['accumulator'], $block['rank']);
        }
        unset($block);
        return array('student'=>$student, 'admission'=>$admission, 'blocks'=>$blocks, 'overall_gwa'=>AcademicGwa::format($overall));
    }

    public static function approvedFinal(array $attempt)
    {
        if (($attempt['final_approval_status'] ?? '') !== 'approved') return '';
        foreach (array('prelim_grade','midterm_grade','initial_grade') as $period) {
            if (!isset($attempt[$period]) || trim((string)$attempt[$period]) === '') return '';
        }
        // Never recompute a stored approved grade in this view.
        return (string)($attempt['final_grade_1'] ?? '');
    }

    private static function academicYear($value)
    {
        $value = trim((string)$value);
        if (preg_match('/^(\d{4})\s*-\s*(\d{4})$/D', $value, $m)) return $m[1].'-'.$m[2];
        return $value;
    }

    private static function period($semester, $ay)
    {
        return trim((string)$semester).($ay !== '' ? (trim((string)$semester) !== '' ? ', ' : '').'AY '.$ay : '');
    }

    private static function semesterRank($semester)
    {
        return array('First Semester'=>1,'Second Semester'=>2,'Summer'=>3)[$semester] ?? 4;
    }
}

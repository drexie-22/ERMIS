<?php

/**
 * Derives subject eligibility from the student's current official academic
 * record. Nothing is persisted here, so a later approved passing retake takes
 * effect automatically.
 */
class PrerequisiteService
{
    private const PASSING_GRADE = 75.0;

    private $conn;
    private $subjectCache = array();
    private $studentCache = array();
    private $historyCache = array();
    private $institutionalHistoryCache = array();
    private $yearRankCache = null;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function check($studentId, $subjectId, array $context = array())
    {
        $studentId = (int)$studentId;
        $subjectId = (int)$subjectId;
        $subject = $this->subject($subjectId);
        $student = $this->student($studentId);

        if (!$student || !$subject) {
            return $this->result(false, 'invalid', 'Student or subject record was not found.', array());
        }

        // Trusted server-resolved historical context may differ from the master.
        if (isset($context['course_id'])) $student['course_id']=(int)$context['course_id'];
        if (!empty($context['year_level'])) $student['year']=$context['year_level'];
        if (!empty($context['student_year_level'])) $student['year']=$context['student_year_level'];
        if (isset($context['student_status'])) $student['status']=$context['student_status'];

        $studentCourseId = (int)($student['course_id'] ?? 0);
        if ($studentCourseId <= 0 || $studentCourseId !== (int)$subject['course_id']) {
            return $this->result(false, 'curriculum_mismatch', 'Subject does not belong to the student\'s curriculum.', array());
        }

        if ((int)($subject['status'] ?? 0) !== 1) {
            return $this->result(false, 'inactive_subject', 'Subject is not active in the curriculum.', array());
        }

        $expectedYear = trim((string)($context['year_level'] ?? ''));
        if ($expectedYear !== '' && strcasecmp(trim((string)$subject['year_level']), $expectedYear) !== 0) {
            return $this->result(false, 'year_level_mismatch', 'Subject does not belong to the requested year level.', array());
        }

        $expectedSemester = trim((string)($context['semester'] ?? ''));
        $semesterAlias = static function ($value) { return strtr(trim((string)$value), ['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']); };
        if ($expectedSemester !== '' && strcasecmp($semesterAlias($subject['semester']), $semesterAlias($expectedSemester)) !== 0) {
            return $this->result(false, 'semester_mismatch', 'Subject does not belong to the requested semester.', array());
        }

        $raw = trim((string)($subject['prerequisite'] ?? ''));
        if ($raw === '' || strcasecmp($raw, 'None') === 0 || strcasecmp($raw, 'N/A') === 0) {
            return $this->result(true, 'not_required', 'No prerequisite required.', array());
        }

        $requirements = $this->resolveRequirements($subject, $raw);
        if (empty($requirements)) {
            return $this->result(false, 'unresolved', 'Prerequisite configuration could not be verified: '.$raw.'.', array());
        }

        // A genuine first-time freshman has no institutional grade with which
        // to satisfy a prerequisite. Only active first-year curriculum
        // subjects whose requirements are institutional subjects receive this
        // narrow exception.
        // Returnees, transferees, higher-year subjects, and students with any
        // prior institutional record continue through the strict grade check.
        if ($this->isIncomingEntrySubject($student, $subject, $requirements, $context)) {
            return $this->result(true, 'incoming_entry', 'Entry-level subject for a new incoming student.', $requirements);
        }

        $history = $this->history($studentId);
        if (!empty($context['historical_context']) && !empty($context['academic_year'])) {
            $period=preg_replace('/\s+/', '', $context['academic_year']);
            $rank=['First Semester'=>1,'Second Semester'=>2,'Third Semester'=>3,'Summer'=>4];
            $targetRank=$rank[$semesterAlias($context['semester'] ?? '')] ?? 4;
            foreach ($history as $key=>$attempts) $history[$key]=array_values(array_filter($attempts, static function ($attempt) use ($period,$targetRank,$rank,$semesterAlias) {
                $ay=preg_replace('/\s+/', '', (string)$attempt['academic_year']);
                return $ay!=='' && ($ay<$period || ($ay===$period && ($rank[$semesterAlias($attempt['semester'])] ?? 4)<=$targetRank));
            }));
        }
        $failed = array();
        foreach ($requirements as $requirement) {
            if (($requirement['type'] ?? '') === 'standing') {
                $currentRank = $this->yearRank($student['year'] ?? '');
                if ($currentRank < (int)$requirement['rank']) {
                    $failed[] = array('label' => $requirement['label'], 'status' => 'not_satisfied');
                }
                continue;
            }

            $attempts = array();
            foreach ($requirement['subject_ids'] as $requiredId) {
                if (isset($history[$requiredId])) {
                    $attempts = array_merge($attempts, $history[$requiredId]);
                }
            }

            $state = $this->attemptState($attempts);
            if (($student['student_type'] ?? '') === 'transferee' && $state !== 'passed') {
                $requiredIds = implode(',', array_map('intval', $requirement['subject_ids']));
                if ($requiredIds !== '') {
                    $credit = $this->conn->query("SELECT id FROM credited_units WHERE student_id=".(int)$studentId.
                        " AND subject_id IN ({$requiredIds}) AND credit_status='Credited'
                        AND final_grade REGEXP '^[0-9]+([.][0-9]{1,2})?$'
                        AND CAST(final_grade AS DECIMAL(6,2)) BETWEEN 75 AND 100 LIMIT 1");
                    if ($credit->num_rows) $state = 'passed';
                }
            }
            if ($state !== 'passed') {
                $failed[] = array('label' => $requirement['label'], 'status' => $state);
            }
        }

        if (empty($failed)) {
            return $this->result(true, 'satisfied', 'Prerequisite satisfied.', $requirements);
        }

        return $this->result(false, $failed[0]['status'], $this->failureMessage($failed), $requirements, $failed);
    }

    public function validateSubjects($studentId, array $subjectIds, array $context = array())
    {
        $violations = array();
        foreach (array_values(array_unique(array_map('intval', $subjectIds))) as $subjectId) {
            if ($subjectId <= 0) {
                continue;
            }
            $eligibility = $this->check($studentId, $subjectId, $context);
            if (!$eligibility['eligible']) {
                $subject = $this->subject($subjectId);
                $violations[] = array(
                    'subject_id' => $subjectId,
                    'subject' => $subject ? trim($subject['code'].' - '.$subject['title']) : 'Unknown subject',
                    'status' => $eligibility['status'],
                    'message' => $eligibility['message']
                );
            }
        }
        return $violations;
    }

    private function result($eligible, $status, $message, $requirements, $failed = array())
    {
        return array(
            'eligible' => (bool)$eligible,
            'status' => $status,
            'message' => $message,
            'requirements' => $requirements,
            'failed_requirements' => $failed
        );
    }

    private function subject($subjectId)
    {
        if (!array_key_exists($subjectId, $this->subjectCache)) {
            $qry = $this->conn->query("SELECT id, code, title, prerequisite, course_id, year_level, semester, status FROM `subject_list` WHERE id = '".(int)$subjectId."' LIMIT 1");
            $this->subjectCache[$subjectId] = $qry ? ($qry->fetch_assoc() ?: null) : null;
        }
        return $this->subjectCache[$subjectId];
    }

    private function student($studentId)
    {
        if (!array_key_exists($studentId, $this->studentCache)) {
            $qry = $this->conn->query("SELECT st.id, st.course, st.year, st.status, st.student_type, cl.id AS course_id
                FROM `student_list` st
                LEFT JOIN `course_list` cl ON TRIM(cl.name) = TRIM(st.course) AND cl.delete_flag = 0
                WHERE st.id = '".(int)$studentId."' AND st.delete_flag = 0
                ORDER BY cl.status DESC, cl.id
                LIMIT 1");
            $this->studentCache[$studentId] = $qry ? ($qry->fetch_assoc() ?: null) : null;
        }
        return $this->studentCache[$studentId];
    }

    private function isIncomingEntrySubject(array $student, array $subject, array $requirements, array $context)
    {
        if ((int)($student['status'] ?? -1) !== 0
            || $this->yearRank($student['year'] ?? '') !== 1
            || $this->yearRank($subject['year_level'] ?? '') !== 1) {
            return false;
        }

        foreach ($requirements as $requirement) {
            if (($requirement['type'] ?? '') !== 'subject') return false;
        }

        $requestId = (int)($context['enrollment_request_id'] ?? 0);
        return !$this->hasInstitutionalHistory((int)$student['id'], $requestId);
    }

    private function hasInstitutionalHistory($studentId, $excludedRequestId = 0)
    {
        $studentId = (int)$studentId;
        $excludedRequestId = (int)$excludedRequestId;
        $cacheKey = $studentId.':'.$excludedRequestId;
        if (!array_key_exists($cacheKey, $this->institutionalHistoryCache)) {
            $requestExclusion = $excludedRequestId > 0 ? " AND er.id <> '{$excludedRequestId}'" : '';
            $qry = $this->conn->query("SELECT
                EXISTS(SELECT 1 FROM `academic_history` ah WHERE ah.student_id = '{$studentId}' LIMIT 1)
                OR EXISTS(SELECT 1 FROM `subjects_history` sh WHERE sh.student_id = '{$studentId}' LIMIT 1)
                OR EXISTS(SELECT 1 FROM `subject_for_report` sfr WHERE sfr.student_id = '{$studentId}' LIMIT 1)
                OR EXISTS(SELECT 1 FROM `enrollment_requests` er
                    WHERE er.student_id = '{$studentId}' AND er.status = 'Approved'{$requestExclusion} LIMIT 1)
                AS has_history");
            $row = $qry ? $qry->fetch_assoc() : null;
            // A failed history check must fail closed; it must never grant the
            // freshman exception because a table/query could not be inspected.
            $this->institutionalHistoryCache[$cacheKey] = !$row || (int)$row['has_history'] === 1;
        }
        return $this->institutionalHistoryCache[$cacheKey];
    }

    private function history($studentId)
    {
        if (!array_key_exists($studentId, $this->historyCache)) {
            $this->historyCache[$studentId] = array();
            $qry = $this->conn->query("SELECT subject_code, prelim_grade, midterm_grade, initial_grade,
                    final_grade_1, remarks, final_approval_status, academic_year, semester, id
                FROM `subjects_history`
                WHERE student_id = '".(int)$studentId."'
                ORDER BY id DESC");
            if ($qry) {
                while ($row = $qry->fetch_assoc()) {
                    if (!ctype_digit(trim((string)$row['subject_code']))) {
                        continue;
                    }
                    $subjectId = (int)$row['subject_code'];
                    if (!isset($this->historyCache[$studentId][$subjectId])) {
                        $this->historyCache[$studentId][$subjectId] = array();
                    }
                    $this->historyCache[$studentId][$subjectId][] = $row;
                }
            }
        }
        return $this->historyCache[$studentId];
    }

    private function attemptState(array $attempts)
    {
        if (empty($attempts)) {
            return 'missing';
        }

        $hasApprovedGrade = false;
        $hasUnapprovedFinal = false;
        foreach ($attempts as $attempt) {
            $grade = trim((string)($attempt['final_grade_1'] ?? ''));
            $approved = (($attempt['final_approval_status'] ?? 'pending') === 'approved');
            if ($approved && is_numeric($grade)) {
                $hasApprovedGrade = true;
                if ((float)$grade >= self::PASSING_GRADE) {
                    return 'passed';
                }
            } elseif (!$approved && $grade !== '' && is_numeric($grade)) {
                $hasUnapprovedFinal = true;
            }
        }

        if ($hasApprovedGrade) {
            return 'failed';
        }
        if ($hasUnapprovedFinal) {
            return 'pending_approval';
        }
        return 'incomplete';
    }

    private function failureMessage(array $failed)
    {
        $first = $failed[0];
        $label = $first['label'];
        if (count($failed) > 1) {
            $labels = array_map(function ($item) { return $item['label']; }, $failed);
            return 'Required prerequisites are not satisfied: '.implode(', ', array_slice($labels, 0, 4)).(count($labels) > 4 ? ', and others' : '').'.';
        }

        switch ($first['status']) {
            case 'pending_approval':
                return 'Prerequisite grade is not yet officially approved: '.$label.'.';
            case 'incomplete':
                return 'Required prerequisite is incomplete: '.$label.'.';
            case 'missing':
                return 'Prerequisite is missing from the academic record: '.$label.'.';
            case 'not_satisfied':
                return 'Required standing is not satisfied: '.$label.'.';
            default:
                return 'Prerequisite not passed: '.$label.'.';
        }
    }

    private function resolveRequirements(array $subject, $raw)
    {
        if (preg_match('/^\s*All\s+Course\s*$/i', $raw)) {
            return $this->priorSubjectRequirements($subject, array());
        }

        if (preg_match('/^\s*All\s+(.+?)\s+subjects?/i', $raw, $match)) {
            $prefixText = preg_replace('/\s+and\s+/i', ',', $match[1]);
            $prefixes = array_values(array_filter(array_map('trim', preg_split('/[,;&]+/', $prefixText))));
            $maxRank = null;
            if (preg_match('/(\d+)(?:st|nd|rd|th)\s+Year\s+Standing/i', $raw, $standing)) {
                $maxRank = (int)$standing[1];
            }
            return $this->priorSubjectRequirements($subject, $prefixes, $maxRank);
        }

        if (preg_match('/^\s*(\d+)(?:st|nd|rd|th)\s+Year\s+Standing\s*$/i', $raw, $standing)) {
            return array(array(
                'type' => 'standing',
                'label' => $standing[1].$this->ordinalSuffix((int)$standing[1]).' Year Standing',
                'rank' => (int)$standing[1]
            ));
        }

        $exact = $this->subjectsForCode((int)$subject['course_id'], $raw);
        if (!empty($exact)) {
            return array($this->codeRequirement($raw, $exact));
        }

        $requirements = array();
        $parts = preg_split('/\s*(?:,|;|\&|\band\b)\s*/i', $raw);
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $matches = $this->subjectsForCode((int)$subject['course_id'], $part);
            if (empty($matches)) {
                return array();
            }
            $requirements[] = $this->codeRequirement($part, $matches);
        }
        return $requirements;
    }

    private function subjectsForCode($courseId, $code)
    {
        $courseId = (int)$courseId;
        $escaped = $this->conn->real_escape_string(trim($code));
        $ids = array();
        $qry = $this->conn->query("SELECT id FROM `subject_list` WHERE course_id = '{$courseId}' AND LOWER(TRIM(code)) = LOWER('{$escaped}') ORDER BY status DESC, id DESC");
        if ($qry) {
            while ($row = $qry->fetch_assoc()) {
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }

    private function codeRequirement($label, array $subjectIds)
    {
        return array('type' => 'subject', 'label' => trim($label), 'subject_ids' => array_values(array_unique($subjectIds)));
    }

    private function priorSubjectRequirements(array $subject, array $prefixes, $maxRank = null)
    {
        $courseId = (int)$subject['course_id'];
        $subjectRank = $this->yearRank($subject['year_level']);
        $subjectSemester = $this->semesterRank($subject['semester']);
        $byCode = array();
        $qry = $this->conn->query("SELECT id, code, year_level, semester FROM `subject_list` WHERE course_id = '{$courseId}' AND id <> '".(int)$subject['id']."' ORDER BY id");
        if (!$qry) {
            return array();
        }

        while ($row = $qry->fetch_assoc()) {
            $rank = $this->yearRank($row['year_level']);
            $semesterRank = $this->semesterRank($row['semester']);
            $isPrior = $rank < $subjectRank || ($rank === $subjectRank && $semesterRank < $subjectSemester);
            if (!$isPrior || ($maxRank !== null && $rank > $maxRank)) {
                continue;
            }
            if (!empty($prefixes)) {
                $matched = false;
                foreach ($prefixes as $prefix) {
                    if (stripos(trim($row['code']), trim($prefix).' ') === 0 || strcasecmp(trim($row['code']), trim($prefix)) === 0) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    continue;
                }
            }
            $key = strtolower(trim($row['code']));
            if (!isset($byCode[$key])) {
                $byCode[$key] = array('type' => 'subject', 'label' => trim($row['code']), 'subject_ids' => array());
            }
            $byCode[$key]['subject_ids'][] = (int)$row['id'];
        }
        return array_values($byCode);
    }

    private function yearRank($year)
    {
        if ($this->yearRankCache === null) {
            $this->yearRankCache = array();
            $qry = $this->conn->query("SELECT year, alt FROM `year_level`");
            if ($qry) {
                while ($row = $qry->fetch_assoc()) {
                    $this->yearRankCache[strtolower(trim($row['year']))] = (int)$row['alt'];
                }
            }
        }
        $key = strtolower(trim((string)$year));
        if (isset($this->yearRankCache[$key])) {
            return $this->yearRankCache[$key];
        }
        return preg_match('/\d+/', $key, $match) ? (int)$match[0] : 0;
    }

    private function semesterRank($semester)
    {
        $semester = strtolower(trim((string)$semester));
        if (strpos($semester, 'first') !== false) return 1;
        if (strpos($semester, 'second') !== false) return 2;
        if (strpos($semester, 'summer') !== false || strpos($semester, 'third') !== false) return 3;
        return 9;
    }

    private function ordinalSuffix($number)
    {
        if ($number % 100 >= 11 && $number % 100 <= 13) return 'th';
        return array(1 => 'st', 2 => 'nd', 3 => 'rd')[$number % 10] ?? 'th';
    }
}

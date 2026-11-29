
<?php
/** Registrar view over the existing requirement types and student submissions. */
class StudentRequirements
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public static function documents($studentType)
    {
        return $studentType === 'transferee'
            ? array(
                'FORM 138',
                'FORM 137',
                'HONORABLE DISMISSAL',
                'OTR'
            )
            : array(
                'FORM 138',
                'FORM 137',
                'PSA BIRTH CERTIFICATE',
                'DIPLOMA',
                'GOOD MORAL / BRGY. CLEARANCE'
            );
    }

    /**
     * Returns the SQL used to identify a student's academic-year membership.
     */
    private function membershipSql()
    {
        return "
            SELECT student_id,
                   REPLACE(TRIM(school_year), ' ', '') AS batch
            FROM academic_history

            UNION

            SELECT student_id,
                   REPLACE(TRIM(academic_year), ' ', '') AS batch
            FROM enrollment_requests
        ";
    }

    /**
     * Returns available academic-year batches.
     */
    public function batches()
    {
        $sql = "
            SELECT DISTINCT m.batch
            FROM (" . $this->membershipSql() . ") AS m
            INNER JOIN student_list AS s
                ON s.id = m.student_id
            WHERE s.delete_flag = 0
              AND m.batch <> ''
            ORDER BY m.batch DESC
        ";

        $result = $this->conn->query($sql);

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Retrieves students.
     *
     * An empty batch means all academic years.
     * An empty course means all courses.
     * A positive student ID restricts the result to that student.
     */
    public function students($batch = '', $studentId = 0, $course = '')
    {
        $batch = trim((string) $batch);
        $course = trim((string) $course);
        $studentId = (int) $studentId;

        $sql = "
            SELECT s.*
            FROM student_list AS s
            WHERE s.delete_flag = 0
              AND (? = 0 OR s.id = ?)
        ";

        if ($batch !== '') {
            $sql .= "
                AND EXISTS (
                    SELECT 1
                    FROM (" . $this->membershipSql() . ") AS m
                    WHERE m.student_id = s.id
                      AND m.batch = ?
                )
            ";
        }

        if ($course !== '') {
            $sql .= " AND TRIM(s.course) = TRIM(?) ";
        }

        $sql .= " ORDER BY s.lastname, s.firstname, s.id ";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            throw new RuntimeException(
                'Unable to prepare student requirements query: '
                . $this->conn->error
            );
        }

        if ($batch !== '' && $course !== '') {
            $stmt->bind_param(
                'iiss',
                $studentId,
                $studentId,
                $batch,
                $course
            );
        } elseif ($batch !== '') {
            $stmt->bind_param(
                'iis',
                $studentId,
                $studentId,
                $batch
            );
        } elseif ($course !== '') {
            $stmt->bind_param(
                'iis',
                $studentId,
                $studentId,
                $course
            );
        } else {
            $stmt->bind_param(
                'ii',
                $studentId,
                $studentId
            );
        }

        $stmt->execute();

        $result = $stmt->get_result();
        $students = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $students;
    }

    /**
     * Returns active courses.
     */
    public function courses()
    {
        $sql = "
            SELECT DISTINCT name
            FROM course_list
            WHERE status = 1
              AND delete_flag = 0
            ORDER BY name
        ";

        $result = $this->conn->query($sql);

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Returns requirement types, indexed by normalized name.
     */
    public function types()
    {
        $types = array();

        $result = $this->conn->query("
            SELECT id, name, status, delete_flag
            FROM requirement_types
            ORDER BY delete_flag, status DESC, id
        ");

        while ($row = $result->fetch_assoc()) {
            $name = strtoupper(trim($row['name']));

            if (!isset($types[$name])) {
                $types[$name] = $row;
            }
        }

        return $types;
    }

    /**
     * Returns requirement records indexed by student ID and requirement type ID.
     */
    public function records($studentIds)
    {
        if (!is_array($studentIds)) {
            throw new InvalidArgumentException(
                'Student IDs must be a list.'
            );
        }

        foreach ($studentIds as $id) {
            if (
                (!is_int($id) && !is_string($id))
                || !ctype_digit((string) $id)
                || (int) $id < 1
            ) {
                throw new InvalidArgumentException(
                    'Invalid student ID.'
                );
            }
        }

        if (!$studentIds) {
            return array();
        }

        $ids = implode(',', array_map('intval', $studentIds));

        $result = $this->conn->query("
            SELECT *
            FROM student_requirements
            WHERE archived = 0
              AND student_id IN ($ids)
        ");

        $records = array();

        while ($row = $result->fetch_assoc()) {
            $records[(int) $row['student_id']]
                    [(int) $row['requirement_type_id']] = $row;
        }

        return $records;
    }

    /**
     * Maps requirement status to its summary category.
     */
    public static function category($status)
    {
        if (in_array($status, array('Submitted', 'Verified'), true)) {
            return 'Submitted';
        }

        if (
            in_array(
                $status,
                array('Not Submitted', 'Rejected', 'Needs Resubmission'),
                true
            )
        ) {
            return 'Missing';
        }

        // Under Review and Not Applicable still require resolution.
        return 'Pending';
    }

    /**
     * Builds the checklist for a student.
     */
    public function checklist($student, $types, $records)
    {
        $list = array();

        foreach (self::documents($student['student_type']) as $name) {
            $type = $types[$name] ?? null;

            $record = $type
                ? ($records[(int) $student['id']][(int) $type['id']] ?? null)
                : null;

            $list[] = array(
                'name' => $name,
                'type' => $type,
                'record' => $record,
                'category' => self::category(
                    $record['status'] ?? 'Not Submitted'
                )
            );
        }

        return $list;
    }

    /**
     * Calculates a student's requirement summary.
     */
    public static function summary($list)
    {
        $counts = array(
            'Total Requirements' => count($list),
            'Submitted' => 0,
            'Pending' => 0,
            'Missing' => 0
        );

        foreach ($list as $item) {
            $counts[$item['category']]++;
        }

        $counts['status'] =
            $counts['Submitted'] === count($list)
                ? 'Complete'
                : 'Incomplete';

        return $counts;
    }

    /**
     * Validates a student's requirement submission.
     */
    public function validate($batch, $studentId, $typeId)
    {
        $studentId = (int) $studentId;
        $typeId = (int) $typeId;

        if ($studentId <= 0) {
            throw new InvalidArgumentException('Invalid student ID.');
        }

        $students = $this->students($batch, $studentId);

        if (!$students) {
            throw new InvalidArgumentException(
                'Student not found in the selected academic year.'
            );
        }

        $types = $this->types();

        foreach (self::documents($students[0]['student_type']) as $name) {
            $type = $types[$name] ?? null;

            if (
                $type
                && (int) $type['id'] === $typeId
                && (int) $type['status'] === 1
                && (int) $type['delete_flag'] === 0
            ) {
                return $students[0];
            }
        }

        throw new InvalidArgumentException(
            'This requirement is unavailable or does not apply to this student.'
        );
    }
}

<?php
require_once __DIR__.'/AcademicHistory.php';
/** Read-only reporting over selected-period academic and enrollment records. */
class EnrollmentStatisticsReport {
    private $conn;
    public function __construct($conn) { $this->conn = $conn; }

    public function options() {
        $options = array(
            'current'=>$this->conn->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: array(),
            'years'=>$this->conn->query("SELECT DISTINCT academic_year value FROM enrollment_requests WHERE academic_year<>'' UNION SELECT academic_year FROM subject_for_report WHERE academic_year<>'' UNION SELECT school_year FROM academic_history WHERE school_year<>'' UNION SELECT school_year FROM acad_info WHERE school_year<>'' UNION SELECT academic_year FROM academic_year_personnel WHERE academic_year<>'' ORDER BY value DESC")->fetch_all(MYSQLI_ASSOC),
            'semesters'=>$this->conn->query("SELECT DISTINCT semester value FROM enrollment_requests WHERE semester<>'' UNION SELECT semester FROM academic_history WHERE semester<>'' UNION SELECT semester FROM subject_for_report WHERE semester<>'' UNION SELECT semester FROM acad_info WHERE semester<>'' UNION SELECT semester FROM academic_year_personnel WHERE semester<>'' ORDER BY value")->fetch_all(MYSQLI_ASSOC),
            'courses'=>$this->conn->query('SELECT id,name FROM course_list WHERE status=1 AND delete_flag=0 ORDER BY name')->fetch_all(MYSQLI_ASSOC)
        );
        foreach (['years','semesters'] as $list) {
            $values=[];
            foreach ($options[$list] as $row) {
                $value=$list==='years' ? preg_replace('/\s+/', '', $row['value']) : self::semester($row['value']);
                if ($value!=='') $values[$value]=['value'=>$value];
            }
            ksort($values, SORT_NATURAL);
            $options[$list]=array_values($list==='years' ? array_reverse($values) : $values);
        }
        return $options;
    }

    private static function semester($value) {
        $value=trim((string)$value);
        return ['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester'][$value] ?? $value;
    }

    public function filters($query, $options) {
        foreach (array('academic_year', 'semester', 'course') as $field) {
            if (array_key_exists($field, $query) && !is_scalar($query[$field])) throw new InvalidArgumentException('Invalid report filter.');
        }
        $filters = array(
            'academic_year'=>preg_replace('/\s+/', '', (string)($query['academic_year'] ?? $options['current']['school_year'] ?? '')),
            'semester'=>self::semester($query['semester'] ?? $options['current']['semester'] ?? ''),
            'course'=>(int)($query['course'] ?? $options['courses'][0]['id'] ?? 0)
        );
        foreach (array('academic_year'=>'years','semester'=>'semesters') as $key=>$list) {
            if (!in_array($filters[$key],array_column($options[$list],'value'),true)) throw new InvalidArgumentException('Select an available academic year and semester.');
        }
        if (!in_array($filters['course'],array_map('intval',array_column($options['courses'],'id')),true)) throw new InvalidArgumentException('Select an available course.');
        return $filters;
    }

    public function enrollees($academicYear, $semester) {
        $academicYear=preg_replace('/\s+/', '', (string)$academicYear);
        $semester=self::semester($semester);
        if ($academicYear==='' || $semester==='') return [];
        // Academic history is authoritative for course/year in this exact period.
        // AcademicHistory also provides subject snapshots for older enrollments.
        $snapshots=array_column(AcademicHistory::students($this->conn,$academicYear,$semester),null,'id');
        $requestAY=AcademicHistory::ay('er.academic_year');
        $requestSemester=AcademicHistory::semesterSql('er.semester');
        $stmt=$this->conn->prepare("SELECT er.student_id,DATE(er.date_reviewed) enrollment_date
            FROM enrollment_requests er WHERE $requestAY=? AND $requestSemester=? AND er.status='Approved'
            ORDER BY er.id");
        $stmt->bind_param('ss',$academicYear,$semester);$stmt->execute();$approved=[];
        foreach ($stmt->get_result() as $row) {
            $id=(int)$row['student_id'];
            if (!array_key_exists($id,$approved)) $approved[$id]=$row['enrollment_date'];
        }
        $stmt->close();
        $historyAY=AcademicHistory::ay('school_year');
        $historySemester=AcademicHistory::semesterSql('semester');
        $stmt=$this->conn->prepare("SELECT student_id,MIN(COALESCE(NULLIF(dor,'0000-00-00'),DATE(date_created))) entry_date
            FROM academic_history WHERE $historyAY=? AND $historySemester=? GROUP BY student_id");
        $stmt->bind_param('ss',$academicYear,$semester);$stmt->execute();
        $dates=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'entry_date','student_id');$stmt->close();
        $ids=array_unique(array_merge(array_keys($snapshots),array_keys($approved)));
        if (!$ids) return [];
        $sexColumn=$this->conn->query("SHOW COLUMNS FROM student_list LIKE 'sex'")->num_rows ? 'sex' : 'gender';
        $students=$this->conn->query("SELECT id,course,year,LOWER(TRIM(`$sexColumn`)) sex
            FROM student_list WHERE delete_flag=0 AND id IN (".implode(',',array_map('intval',$ids)).")");
        $rows=[];
        foreach ($students as $student) {
            $id=(int)$student['id'];$snapshot=$snapshots[$id] ?? null;
            $rows[]=['student_id'=>$id,'enrollment_date'=>$approved[$id] ?? $dates[$id] ?? null,
                'course'=>$snapshot ? ($snapshot['course'] ?? 'Unassigned course') : $student['course'],
                'year_level'=>$snapshot ? ($snapshot['year'] ?? 'Unassigned year level') : $student['year'],
                'sex'=>$student['sex']];
        }
        // One row per identity, regardless of subjects, snapshots or requests.
        usort($rows,static function($a,$b) {
            return strcmp((string)$a['enrollment_date'],(string)$b['enrollment_date']) ?: $a['student_id']<=>$b['student_id'];
        });
        return $rows;
    }

    public function yearLevels($course, $enrollees) {
        $id=(int)$course['id'];
        $result=$this->conn->query("SELECT DISTINCT year_level label FROM subject_list WHERE course_id={$id} AND TRIM(year_level)<>''
            UNION SELECT yl.year FROM year_level yl WHERE yl.delete_flag=0");
        $levels=array_column($result->fetch_all(MYSQLI_ASSOC),'label');
        foreach ($enrollees as $row) if ($row['course']===$course['name']) $levels[]=trim((string)($row['year_level'] ?? '')) ?: 'Unassigned year level';
        $levels=array_values(array_unique($levels));
        usort($levels,'strnatcasecmp');
        return $levels;
    }

    public function personnel($academicYear,$semester) {
        $stmt=$this->conn->prepare("SELECT u.firstname,u.middlename,u.lastname FROM academic_year_personnel p
            JOIN users u ON u.id=p.enrollment_coordinator_id AND u.type=2
            WHERE p.academic_year=? AND p.semester=? ORDER BY p.id DESC LIMIT 1");
        $stmt->bind_param('ss',$academicYear,$semester);$stmt->execute();
        $coordinator=$stmt->get_result()->fetch_assoc();
        if (!$coordinator) $coordinator=$this->conn->query('SELECT firstname,middlename,lastname FROM users WHERE type=2 AND status=1 ORDER BY id LIMIT 1')->fetch_assoc();
        $registrar=$this->conn->query('SELECT firstname,middlename,lastname FROM users WHERE type=1 AND status=1 ORDER BY id LIMIT 1')->fetch_assoc();
        $name=function($row) {
            if (!$row) return 'Not configured';
            $middle=trim((string)($row['middlename'] ?? ''));
            return strtoupper(trim($row['firstname'].' '.($middle!=='' ? mb_substr($middle,0,1).'. ' : '').$row['lastname']));
        };
        return array('prepared_by'=>$name($coordinator),'noted_by'=>$name($registrar));
    }

    public function report($filters, $course, $enrollees) {
        $levels=$this->yearLevels($course,$enrollees);
        $counts=array_fill_keys($levels,array('male'=>0,'female'=>0,'total'=>0));
        $totals=array('male'=>0,'female'=>0,'total'=>0,'unclassified'=>0);
        foreach ($enrollees as $row) {
            if ($row['course']!==$course['name']) continue;
            $year=trim((string)($row['year_level'] ?? '')) ?: 'Unassigned year level';
            $counts[$year]['total']++;$totals['total']++;
            if (in_array($row['sex'],array('male','female'),true)) {
                $counts[$year][$row['sex']]++;$totals[$row['sex']]++;
            } else $totals['unclassified']++;
        }
        return array('filters'=>$filters,'course'=>$course,'counts'=>$counts,'totals'=>$totals,
            'personnel'=>$this->personnel($filters['academic_year'],$filters['semester']));
    }

    public function tally($courses, $enrollees) {
        $columns=array();$dates=array();$undated=0;$unmapped=0;
        foreach ($courses as $course) $columns[$course['name']]=$this->yearLevels($course,$enrollees);
        foreach ($enrollees as $row) {
            if (!isset($columns[$row['course']])) { $unmapped++;continue; }
            if (!$row['enrollment_date'] || $row['enrollment_date']==='0000-00-00') { $undated++;continue; }
            $date=$row['enrollment_date'];$course=$row['course'];$level=trim((string)($row['year_level'] ?? '')) ?: 'Unassigned year level';
            if (!isset($dates[$date][$course][$level])) $dates[$date][$course][$level]=0;
            $dates[$date][$course][$level]++;
        }
        ksort($dates);
        return array('columns'=>$columns,'dates'=>$dates,'undated'=>$undated,'unmapped'=>$unmapped);
    }

    public static function province($address) {
        $matches=array();
        foreach (array('Ilocos Norte','Ilocos Sur','La Union','Pangasinan') as $province) {
            $pattern=str_replace(' ', '\\s+', preg_quote($province,'/'));
            if (preg_match('/(?<![\\pL])'.$pattern.'(?![\\pL])/iu',(string)$address)) $matches[]=$province;
        }
        return count($matches)===1 ? $matches[0] : null;
    }
}

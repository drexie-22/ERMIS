<?php
require_once __DIR__.'/PrerequisiteService.php';
require_once __DIR__.'/AcademicHistory.php';

/** Explicit subject ownership from academic snapshots/enrollments, independent of student section. */
class FacultySubjectStudents {
    private $conn;
    public function __construct(mysqli $conn) { $this->conn=$conn; }
    public function period($assignment=0,$faculty=0) {
        if($assignment){$fs=$this->assignment((int)$assignment,(int)$faculty);if(!$fs)throw new RuntimeException('You are not assigned to this subject.');return $this->context($fs);}
        return $this->conn->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
    }
    public function assignment($id, $faculty) {
        $stmt=$this->conn->prepare('SELECT fs.*,s.code,s.title,s.course_id,s.year_level,s.semester,s.status subject_status FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id WHERE fs.id=? AND fs.faculty_id=?');
        $stmt->bind_param('ii',$id,$faculty);$stmt->execute();return $stmt->get_result()->fetch_assoc();
    }
    private function context(array $fs): array {
        $p=$this->period();
        $subjectSemester=strtr(trim((string)$fs['semester']),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        $activeSemester=strtr(trim((string)($p['semester'] ?? '')),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        // Keep the active semester spelling for existing grade writers; match aliases in reads.
        return ['school_year'=>preg_replace('/\s+/', '', (string)($p['school_year'] ?? '')),
            'semester'=>$subjectSemester===$activeSemester ? $p['semester'] : trim((string)$fs['semester'])];
    }
    private function claimed($student,$subject,$ay,$semester,$locking=false): bool {
        $semester=strtr(trim((string)$semester),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        $sql='SELECT id FROM faculty_student_subject a WHERE a.student_id=? AND a.subject_id=? AND '.AcademicHistory::ay('a.academic_year').'=? AND '.AcademicHistory::semesterSql('a.semester').'=? LIMIT 1';
        if($locking)$sql.=' FOR UPDATE';
        $stmt=$this->conn->prepare($sql);$stmt->bind_param('iiss',$student,$subject,$ay,$semester);$stmt->execute();return $stmt->get_result()->num_rows>0;
    }
    public function owns($faculty, $student, $subject, $ay, $semester) {
        $ay=preg_replace('/\s+/', '', (string)$ay);
        $semester=strtr(trim((string)$semester),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        $stmt=$this->conn->prepare('SELECT a.id FROM faculty_student_subject a JOIN faculty_subject fs ON fs.id=a.faculty_subject_id AND fs.faculty_id=a.faculty_id AND fs.subject_id=a.subject_id WHERE a.faculty_id=? AND a.student_id=? AND a.subject_id=? AND '.AcademicHistory::ay('a.academic_year').'=? AND '.AcademicHistory::semesterSql('a.semester').'=?');
        $stmt->bind_param('iiiss',$faculty,$student,$subject,$ay,$semester);$stmt->execute();return $stmt->get_result()->num_rows>0;
    }
    private function eligible($student,array $fs,$ay,$semester,array $roster,PrerequisiteService $prerequisites): bool {
        $semester=strtr(trim((string)$semester),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        $snapshot=$roster[$student] ?? null;
        if(!$snapshot || (int)$snapshot['delete_flag']!==0) return false;
        $status=$snapshot['sl_status']===null ? $snapshot['master_status'] : $snapshot['sl_status'];
        if((int)$status<1 || (int)$status>5 || (int)$fs['subject_status']!==1) return false;
        $stmt=$this->conn->prepare('SELECT id FROM course_list WHERE TRIM(name)=TRIM(?) AND id=? LIMIT 1');
        $course=$snapshot['course'];$courseId=(int)$fs['course_id'];$stmt->bind_param('si',$course,$courseId);$stmt->execute();
        if(!$stmt->get_result()->num_rows) return false;
        $subject=(int)$fs['subject_id'];
        $stmt=$this->conn->prepare('SELECT id FROM subject_for_report e WHERE student_id=? AND subject_code=? AND '.AcademicHistory::ay('e.academic_year').'=? AND '.AcademicHistory::semesterSql('e.semester').'=? LIMIT 1');
        $stmt->bind_param('iiss',$student,$subject,$ay,$semester);$stmt->execute();$enrolled=$stmt->get_result()->num_rows>0;
        if(!$enrolled){
            $stmt=$this->conn->prepare("SELECT er.id FROM enrollment_requests er JOIN enrollment_request_subjects ers ON ers.request_id=er.id WHERE er.student_id=? AND ers.subject_code=? AND er.status='Approved' AND ers.selection_status='confirmed' AND ".AcademicHistory::ay('er.academic_year').'=? AND '.AcademicHistory::semesterSql('er.semester').'=? LIMIT 1');
            $stmt->bind_param('iiss',$student,$subject,$ay,$semester);$stmt->execute();$enrolled=$stmt->get_result()->num_rows>0;
        }
        // Explicit enrollment covers irregular students legitimately taking a different year.
        // Without that evidence, curriculum candidates must match the snapshot year exactly.
        if(!$enrolled && strcasecmp(trim((string)$snapshot['year']),trim((string)$fs['year_level']))!==0) return false;
        return $prerequisites->check($student,$subject,['course_id'=>$courseId,'student_year_level'=>$snapshot['year'],
            'student_status'=>$status,'academic_year'=>$ay,'semester'=>$semester,'historical_context'=>true])['eligible'];
    }
    private function roster($ay,$semester,$subject): array {
        $semester=strtr(trim((string)$semester),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
        $rows=AcademicHistory::students($this->conn,$ay,$semester);
        $identity=[];
        foreach($this->conn->query('SELECT id,student_id,firstname,lastname,delete_flag,status master_status FROM student_list') as $st)$identity[(int)$st['id']]=$st;
        $roster=[];
        foreach($rows as $row){$id=(int)$row['id'];if(isset($identity[$id]))$roster[$id]=array_merge($row,$identity[$id]);}
        // Approved confirmed subject selections also cover legacy records whose
        // ledger/history has not been populated. Derive curriculum from the ID.
        $stmt=$this->conn->prepare("SELECT er.student_id id,c.name course,s.year_level year FROM enrollment_requests er JOIN enrollment_request_subjects ers ON ers.request_id=er.id JOIN subject_list s ON s.id=ers.subject_code JOIN course_list c ON c.id=s.course_id WHERE er.status='Approved' AND ers.selection_status='confirmed' AND s.id=? AND ".AcademicHistory::ay('er.academic_year').'=? AND '.AcademicHistory::semesterSql('er.semester').'=?');
        $stmt->bind_param('iss',$subject,$ay,$semester);$stmt->execute();
        foreach($stmt->get_result() as $row){$id=(int)$row['id'];if(!isset($roster[$id]) && isset($identity[$id]))$roster[$id]=array_merge($row,['sl_status'=>null,'source'=>'approved_subject'],$identity[$id]);}
        return $roster;
    }
    public function students($assignment, $faculty, $available=false) {
        $fs=$this->assignment($assignment,$faculty);
        if (!$fs) throw new RuntimeException('You are not assigned to this subject.');
        $p=$this->context($fs);$ay=$p['school_year'] ?? '';$sem=$p['semester'] ?? '';$subject=(int)$fs['subject_id'];
        if (!$ay || !$sem) return [];
        if ($available) {
            $roster=$this->roster($ay,$sem,$subject);$prerequisites=new PrerequisiteService($this->conn);$rows=[];
            foreach($roster as $student=>$snapshot){
                if(!$this->claimed($student,$subject,$ay,$sem) && $this->eligible($student,$fs,$ay,$sem,$roster,$prerequisites))$rows[]=$snapshot;
            }
            usort($rows,static fn($a,$b)=>strcasecmp($a['lastname'].','.$a['firstname'],$b['lastname'].','.$b['firstname']));
            return $rows;
        } else {
            $sem=strtr(trim((string)$sem),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
            $stmt=$this->conn->prepare('SELECT st.id,st.student_id,st.firstname,st.lastname,st.course,st.year FROM faculty_student_subject a JOIN student_list st ON st.id=a.student_id WHERE a.faculty_id=? AND a.subject_id=? AND '.AcademicHistory::ay('a.academic_year').'=? AND '.AcademicHistory::semesterSql('a.semester').'=? ORDER BY st.lastname,st.firstname');
            $stmt->bind_param('iiss',$faculty,$subject,$ay,$sem);
        }
        $stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $roster=$this->roster($ay,$sem,$subject);
        foreach($rows as &$row)if(isset($roster[(int)$row['id']])){$row['course']=$roster[(int)$row['id']]['course'];$row['year']=$roster[(int)$row['id']]['year'];}unset($row);
        return $rows;
    }
    public function change($assignment,$faculty,$students,$remove=false) {
        if (!is_array($students)) throw new InvalidArgumentException('Select valid student records.');
        foreach ($students as $student) {
            if ((!is_string($student) && !is_int($student)) || !ctype_digit((string)$student) || (int)$student<=0) throw new RuntimeException('Select valid student records.');
        }
        $fs=$this->assignment($assignment,$faculty);
        if (!$fs) throw new RuntimeException('You are not assigned to this subject.');
        $p=$this->context($fs);$ay=$p['school_year'] ?? '';$sem=$p['semester'] ?? '';$subject=(int)$fs['subject_id'];
        if (!$ay || !$sem || !$students) throw new RuntimeException('Select students in the current academic period.');
        $this->conn->begin_transaction();
        try {
            $roster=$this->roster($ay,$sem,$subject);$prerequisites=new PrerequisiteService($this->conn);
            $students=array_unique(array_map('intval',$students));sort($students,SORT_NUMERIC);
            foreach ($students as $student) {
                // Serialize add/remove for this student; the unique index also
                // enforces ownership against concurrent direct requests.
                $this->conn->query('SELECT id FROM student_list WHERE id='.(int)$student.' FOR UPDATE');
                if ($remove) {
                    $removeSemester=strtr(trim((string)$sem),['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester']);
                    $stmt=$this->conn->prepare('DELETE FROM faculty_student_subject WHERE faculty_id=? AND student_id=? AND subject_id=? AND '.AcademicHistory::ay('academic_year').'=? AND '.AcademicHistory::semesterSql('semester').'=?');
                    $stmt->bind_param('iiiss',$faculty,$student,$subject,$ay,$removeSemester);
                } else {
                    if (!$this->eligible($student,$fs,$ay,$sem,$roster,$prerequisites)) throw new RuntimeException('The student is not eligible for this subject in the selected academic period.');
                    if($this->claimed($student,$subject,$ay,$sem,true)) throw new RuntimeException('A selected student already has a Faculty assignment for this subject and academic period.');
                    $stmt=$this->conn->prepare('INSERT INTO faculty_student_subject (faculty_subject_id,faculty_id,student_id,subject_id,academic_year,semester) VALUES (?,?,?,?,?,?)');
                    $stmt->bind_param('iiiiss',$assignment,$faculty,$student,$subject,$ay,$sem);
                }
                $stmt->execute();
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            if ((int)$e->getCode()===1062) throw new RuntimeException('A selected student already has a Faculty assignment for this subject and academic period.');
            throw $e;
        }
    }
}

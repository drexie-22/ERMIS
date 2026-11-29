<?php
require_once __DIR__.'/StudentSubjectContext.php';

/** Read-only curriculum/prerequisite planning for a new progression snapshot. */
final class ProgressionSubjectEnrollment
{
    private $conn;
    public function __construct(mysqli $conn){$this->conn=$conn;}

    public function plan(array $student,string $yearLevel,string $academicYear,string $semester): array
    {
        $plan=['eligible'=>[],'existing'=>[],'blocked'=>[]];
        $course=$this->conn->prepare('SELECT id FROM course_list WHERE TRIM(name)=TRIM(?) LIMIT 1');
        $course->bind_param('s',$student['course']);$course->execute();$courseId=(int)($course->get_result()->fetch_assoc()['id'] ?? 0);
        if(!$courseId)throw new RuntimeException('The progression curriculum could not be verified.');
        $semester=StudentSubjectContext::semester($semester);
        $academicYear=preg_replace('/\s+/', '', $academicYear);
        $studentId=(int)$student['id'];
        $context=['course_id'=>$courseId,'year_level'=>$yearLevel,'student_status'=>$student['status'],
            'academic_year'=>$academicYear,'semester'=>$semester,'historical_context'=>true];
        $stmt=$this->conn->prepare('SELECT * FROM subject_list WHERE course_id=? AND TRIM(year_level)=TRIM(?) AND '.StudentSubjectContext::semesterSql('semester').'=? AND status=1 ORDER BY id');
        $stmt->bind_param('iss',$courseId,$yearLevel,$semester);$stmt->execute();
        $checker=new PrerequisiteService($this->conn);
        foreach($stmt->get_result() as $subject){
            $subjectId=(int)$subject['id'];
            $duplicate=false;
            foreach(['subject_for_report','subjects_history'] as $table){
                $existing=$this->conn->prepare("SELECT id FROM `$table` WHERE student_id=? AND subject_code=? AND ".AcademicHistory::ay('academic_year').'=? AND '.StudentSubjectContext::semesterSql('semester').'=? LIMIT 1');
                $existing->bind_param('iiss',$studentId,$subjectId,$academicYear,$semester);$existing->execute();
                if($existing->get_result()->num_rows){$duplicate=true;break;}
            }
            if($duplicate){$plan['existing'][]=$subject;continue;}
            $result=$checker->check($studentId,$subjectId,$context);
            if($result['eligible'])$plan['eligible'][]=$subject;
            else $plan['blocked'][]=['id'=>$subjectId,'subject'=>$subject['code'].' - '.$subject['title'],
                'prerequisite'=>$subject['prerequisite'],'status'=>$result['status'],'message'=>$result['message'],
                'requirements'=>$result['requirements'] ?? [],'failed_requirements'=>$result['failed_requirements'] ?? []];
        }
        return $plan;
    }
}

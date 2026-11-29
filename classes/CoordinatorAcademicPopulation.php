<?php
require_once __DIR__.'/AcademicHistory.php';
require_once __DIR__.'/EnrollmentStatisticsReport.php';
/** Read-only, distinct academic-year population for Coordinator dashboard statistics. */
final class CoordinatorAcademicPopulation {
    public static function summary(mysqli $db, string $academicYear, array $filters = []): array {
        $academicYear=preg_replace('/\s+/', '', $academicYear);
        $sexColumn=$db->query("SHOW COLUMNS FROM student_list LIKE 'sex'")->num_rows ? 'sex' : 'gender';
        $identities=array_column($db->query("SELECT id,student_type,LOWER(TRIM(`$sexColumn`)) AS sex,present_address,course,year FROM student_list WHERE delete_flag=0")->fetch_all(MYSQLI_ASSOC),null,'id');
        $requests=[];$snapshots=[];$dates=[];
        if ($academicYear!=='') {
            $stmt=$db->prepare('SELECT id,student_id,student_type,status,semester,date_reviewed,date_updated,date_created FROM enrollment_requests WHERE '.AcademicHistory::ay('academic_year').'=? ORDER BY id DESC');
            $stmt->bind_param('s',$academicYear);$stmt->execute();$requests=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
            $snapshots=array_column(AcademicHistory::students($db,$academicYear),null,'id');
            $stmt=$db->prepare('SELECT student_id,MIN(COALESCE(NULLIF(dor,\'0000-00-00\'),DATE(date_created))) AS entry_date FROM academic_history WHERE '.AcademicHistory::ay('school_year').'=? GROUP BY student_id');
            $stmt->bind_param('s',$academicYear);$stmt->execute();$dates=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'entry_date','student_id');$stmt->close();
        }
        $approved=[];
        foreach($requests as $request) {
            $id=(int)$request['student_id'];
            if($request['status']!=='Approved' || !isset($identities[$id]))continue;
            if(!isset($approved[$id]))$approved[$id]=$request;
            // Approved legacy enrollments are valid evidence even if they predate
            // academic-history/subject snapshots. No master-only student is added.
            if(!isset($snapshots[$id]))$snapshots[$id]=['id'=>$id,'course'=>null,'year'=>null];
        }
        $matches=static function($row)use($filters){
            foreach(['course','year_level','student_type','sex'] as $field)if(($filters[$field]??'')!=='' && $row[$field]!==$filters[$field])return false;
            return true;
        };
        $result=['rows'=>[],'total'=>0,'male'=>0,'female'=>0,'regular'=>0,'transferee'=>0,'pending'=>0,'rejected'=>0,'approved_semester'=>0,
            'courseRows'=>[],'yearRows'=>[],'typeRows'=>[],'statusRows'=>[],'groupRows'=>[],'trendRows'=>[],
            'provinceCounts'=>array_fill_keys(['Ilocos Norte','Ilocos Sur','La Union','Pangasinan'],0),'provinceUnclassified'=>0];
        $groups=['course'=>[],'year_level'=>[],'student_type'=>[],'group'=>[]];$trend=[];
        $courses=array_column($db->query('SELECT name,description FROM course_list ORDER BY id')->fetch_all(MYSQLI_ASSOC),'description','name');
        $levels=array_column($db->query('SELECT year,alt FROM year_level ORDER BY id')->fetch_all(MYSQLI_ASSOC),'alt','year');
        foreach($snapshots as $id=>$snapshot){
            if(!isset($identities[$id]))continue;
            $student=$identities[$id];
            $row=['id'=>$id,'course'=>$snapshot['course']??'Unassigned course','year_level'=>$snapshot['year']??'Unassigned year level',
                'student_type'=>trim((string)($approved[$id]['student_type']??'')) ?: (trim((string)$student['student_type']) ?: 'regular'),'sex'=>$student['sex'],'present_address'=>$student['present_address']];
            if(!$matches($row))continue;
            $result['rows'][$id]=$row;$result['total']++;
            foreach(['male','female'] as $sex)if($row['sex']===$sex)$result[$sex]++;
            foreach(['regular','transferee'] as $type)if($row['student_type']===$type)$result[$type]++;
            $row['group']=trim((($courses[$row['course']]??'')?:$row['course']).' '.($levels[$row['year_level']]??$row['year_level']));
            foreach($groups as $field=>&$counts)$counts[$row[$field]]=($counts[$row[$field]]??0)+1;unset($counts);
            $province=EnrollmentStatisticsReport::province($row['present_address']);
            if($province!==null)$result['provinceCounts'][$province]++;else $result['provinceUnclassified']++;
            $date=$dates[$id]??($approved[$id]['date_reviewed']??null);
            if($date && ($time=strtotime($date))!==false){$month=date('Y-m',$time);$trend[$month]=($trend[$month]??0)+1;}
        }
        $requestStatuses=[];$pendingIds=[];$rejectedIds=[];$approvedSemester=[];
        foreach($requests as $request){
            $id=(int)$request['student_id'];if(!isset($identities[$id]))continue;
            if(($filters['semester']??'')!=='' && $request['semester']!==$filters['semester'])continue;
            $student=$identities[$id];$snapshot=$snapshots[$id]??null;
            $row=['course'=>$snapshot['course']??$student['course'],'year_level'=>$snapshot['year']??$student['year'],
                'student_type'=>trim((string)$request['student_type']) ?: (trim((string)$student['student_type']) ?: 'regular'),'sex'=>$student['sex']];
            if(!$matches($row))continue;
            if($request['status']==='Approved')$approvedSemester[$id]=true;
            elseif($request['status']==='Rejected')$rejectedIds[$id]=true;
            else $requestStatuses[$request['status']][$id]=true;
            if(($row['student_type']==='regular' && in_array($request['status'],['Pending Review','Submitted','Under Review'],true)) ||
               ($row['student_type']==='transferee' && in_array($request['status'],['Forwarded to Enrollment Coordinator','Pending Approval'],true)))$pendingIds[$id]=true;
        }
        $result['pending']=count($pendingIds);$result['rejected']=count($rejectedIds);$result['approved_semester']=count($approvedSemester);
        foreach(['course'=>'courseRows','year_level'=>'yearRows','student_type'=>'typeRows','group'=>'groupRows'] as $field=>$target){
            ksort($groups[$field],SORT_NATURAL|SORT_FLAG_CASE);foreach($groups[$field] as $label=>$count)$result[$target][]=['label'=>$label,'total'=>$count];
        }
        if($result['total'])$result['statusRows'][]=['label'=>'Approved / Enrolled','total'=>$result['total']];
        foreach($requestStatuses as $status=>$ids)$result['statusRows'][]=['label'=>$status,'total'=>count($ids)];
        if($result['rejected'])$result['statusRows'][]=['label'=>'Rejected','total'=>$result['rejected']];
        ksort($trend);foreach($trend as $month=>$count)$result['trendRows'][]=['label'=>date('M Y',strtotime($month.'-01')),'period'=>$month,'total'=>$count];
        return $result;
    }
}

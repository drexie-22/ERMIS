import {localUrl} from './common.mjs';

// Reviewed against the current application: frontend mutations are POST-driven.
// One GET grade editor can create a missing record; permit its existing-id path only.
const ajaxReads=new Set(['get_dashboard_stats','get_notifications','get_student_status','get_deadlines','get_current_deadline','get_enrollment_requests','get_data_versions','get_student_notifications','get_student_enrollment_status','get_sections_for_enrollment','evaluate_grading_status']);
const masterReads=new Set(['get_progression_config','get_progression_details','progress_preview','get_section_students','get_semesters_for_enrollment','get_new_student_subjects']);
export function capturePolicy(raw,method,cfg,body=''){
  if(!localUrl(raw,cfg.baseURL))return false;
  const u=new URL(raw), rel=u.pathname.slice(new URL(cfg.baseURL).pathname.length);
  if(/(?:backup|logout|emergency_add|export|excel|download\.php|invalidate_session)/i.test(rel))return false;
  if([...u.searchParams.keys()].some(k=>/^(?:delete|save|approve|reject|process|submit|action)$/i.test(k)&&!(k==='action'&&method==='GET'&&['admin/','admin/index.php'].includes(rel)&&u.searchParams.get('page')==='activity_logs')))return false;
  if(rel==='classes/Ajax.php')return ['GET','POST'].includes(method)&&ajaxReads.has(u.searchParams.get('f'));
  if(rel==='classes/Master.php')return ['GET','POST'].includes(method)&&masterReads.has(u.searchParams.get('f'));
  // studentperyear.php:34-47 only stores these view filters in the session.
  if(method==='POST'&&['admin/','admin/index.php'].includes(rel)&&['students/studentperyear','report/student_profile'].includes(u.searchParams.get('page'))){
    const data=new URLSearchParams(body);
    return [...data.keys()].length>0&&[...data.keys()].every(k=>['dropdownValue','ddYearValue'].includes(k));
  }
  if(method!=='GET')return false;
  if(/^(assets|dist|plugins|build|uploads)\/.+\.(css|js|json|png|jpg|jpeg|gif|svg|ico|woff2?|ttf|map)$/i.test(rel)&&!rel.includes('.php'))return true;
  if(rel==='ajax/student_notifications.php')return true;
  if(!/^(?:(?:admin|student|user)\/(?:[\w/-]+\.php)?|index\.php)?$/.test(rel))return false;
  const route=u.searchParams.get('page')||'';
  if(route && (!/^[\w/-]+$/.test(route)||/(?:backup|logout|emergency|export|excel_)/i.test(route)))return false;
  if(rel.endsWith('grade/update_grade.php')||route==='grade/update_grade')return /^\d+$/.test(u.searchParams.get('id')||'')&&!u.searchParams.has('student_id');
  return true;
}

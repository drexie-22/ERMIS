<?php
require_once(__DIR__ . '/../../config.php');
if($_settings->userdata('type') != 1 && $_settings->userdata('type') != 2){
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied. Only Registrar or Enrollment Coordinator can access this page.</div>';
    exit;
}
?>

<div class="card card-outline card-primary rounded-0 shadow" id="progression-page">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-graduate"></i> Student Promotion</h3>
    </div>
    <div class="card-body">
        <div id="prog-alerts"></div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="prog-course" class="control-label">Course</label>
                    <select id="prog-course" class="form-control form-control-sm form-control-border select2">
                        <option value="">-- All Courses --</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="prog-ay" class="control-label">Academic Year</label>
                    <select id="prog-ay" class="form-control form-control-sm form-control-border select2">
                        <option value="">-- Select --</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="prog-sem" class="control-label">Semester</label>
                    <select id="prog-sem" class="form-control form-control-sm form-control-border select2">
                        <option value="First Semester">First Semester</option>
                        <option value="Second Semester">Second Semester</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <button id="btn-preview" class="btn btn-sm btn-primary btn-flat"><i class="fas fa-eye"></i> Preview Promotion</button>
            <button id="btn-apply" class="btn btn-sm btn-success btn-flat" style="display:none;"><i class="fas fa-check-double"></i> Apply Promotion</button>
        </div>

        <hr>

        <div id="prog-summary" class="mb-3" style="display:none;">
            <div class="stat-grid" id="prog-counts">
            </div>
        </div>

        <ul class="nav nav-tabs" id="prog-tabs">
            <li class="nav-item"><a class="nav-link active" data-tab="eligible">Eligible (<span id="cnt-eligible">0</span>)</a></li>
            <li class="nav-item"><a class="nav-link" data-tab="cannot">Cannot Progress (<span id="cnt-cannot">0</span>)</a></li>
            <li class="nav-item"><a class="nav-link" data-tab="already">Already Processed (<span id="cnt-already">0</span>)</a></li>
            <li class="nav-item"><a class="nav-link" data-tab="excluded">Excluded (<span id="cnt-excluded">0</span>)</a></li>
            <li class="nav-item"><a class="nav-link" data-tab="final_year">Final Year (<span id="cnt-final_year">0</span>)</a></li>
        </ul>

        <div class="tab-content">
            <div id="tab-eligible" class="tab-pane fade show active pt-3"></div>
            <div id="tab-cannot" class="tab-pane fade pt-3"></div>
            <div id="tab-already" class="tab-pane fade pt-3"></div>
            <div id="tab-excluded" class="tab-pane fade pt-3"></div>
            <div id="tab-final_year" class="tab-pane fade pt-3"></div>
        </div>
    </div>
</div>

<?php include 'progression_detail.php'; ?>

<script>
$(function(){
    var previewData = null;

    function loadConfig(){
        $.ajax({
            url: _base_url_ + 'classes/Master.php?f=get_progression_config',
            method: 'GET',
            dataType: 'json',
            success: function(resp){
                if(resp.status == 'success'){
                    var coursesHtml = '<option value="">-- All Courses --</option>';
                    $.each(resp.courses, function(i, c){
                        coursesHtml += '<option value="' + c.name + '">' + c.name + '</option>';
                    });
                    $('#prog-course').html(coursesHtml);

                     var ayHtml = '';
                     $.each(resp.academic_years, function(i, y){
                         ayHtml += '<option value="' + y + '">' + y + '</option>';
                     });
                     $('#prog-ay').html(ayHtml).prop('disabled', true);

                     if(resp.target_default){
                         $('#prog-ay').val(resp.target_default);
                     }
                     if(resp.current_semester){
                         $('#prog-sem').val(resp.current_semester);
                     }
                    $('#prog-course, #prog-ay, #prog-sem').trigger('change.select2');
                } else {
                    $('#prog-alerts').html('<div class="alert alert-danger">' + resp.msg + '</div>');
                }
            }
        });
    }

    function renderStudentTable(list, tabId){
        var el = $('#' + tabId);
        if(!list || list.length === 0){
            el.html('<p class="text-muted">No students in this category.</p>');
            return;
        }
        var html = '<table class="table table-bordered table-hover table-striped">';
        html += '<thead><tr class="bg-gradient-dark text-light">';
        html += '<th>#</th><th>Student ID</th><th>Name</th><th>Current Year</th><th>Promotion To</th><th>Details</th>';
        html += '</tr></thead><tbody>';
        for(var i = 0; i < list.length; i++){
            var s = list[i];
            html += '<tr>';
            html += '<td class="text-center">' + (i + 1) + '</td>';
            html += '<td class="student-id-cell">' + (s.student_id || '') + '</td>';
            html += '<td>' + (s.name || '') + '</td>';
            html += '<td>' + (s.from_year_level || '') + '</td>';
            html += '<td>' + (s.to_year_level || '-') + '</td>';
            html += '<td class="text-center">';
            if(s.skip_category === 'already_processed' || s.eligibility === 'already_processed' || s.eligibility === 'excluded' || s.eligibility === 'final_year'){
                html += '<button class="btn btn-xs btn-default view-details" data-student-id="' + s.id + '"><i class="fa fa-eye"></i> Details</button>';
            } else {
                html += '<button class="btn btn-xs btn-info view-details" data-student-id="' + s.id + '"><i class="fa fa-eye"></i> Details</button>';
            }
            html += '</td>';
            html += '</tr>';
        }
        html += '</tbody></table>';
        el.html(html);
    }

    $('#btn-preview').click(function(){
        var ay = $('#prog-ay').val();
        var sem = $('#prog-sem').val();
        var course = $('#prog-course').val();

        if(!ay){
            $('#prog-alerts').html('<div class="alert alert-warning">Please select an academic year.</div>');
            return;
        }

        $('#prog-alerts').html('<div class="alert alert-info">Evaluating student eligibility, please wait...</div>');
        $(this).prop('disabled', true);

        $.ajax({
            url: _base_url_ + 'classes/Master.php?f=progress_preview',
            method: 'POST',
            data: {
                academic_year: ay,
                semester: sem,
                course: course
            },
            dataType: 'json',
            success: function(resp){
                $('#btn-preview').prop('disabled', false);
                if(resp.status == 'success'){
                    previewData = resp;
                    renderResults(resp);
                    var msg = 'Preview complete. Eligible: ' + resp.counts.eligible + ' student(s). Cannot: ' + resp.counts.not_eligible + ' student(s).';
                    if(resp.source_academic_year){
                        msg += ' | Source AY: ' + resp.source_academic_year + ' → Target AY: ' + resp.academic_year;
                    }
                    $('#prog-alerts').html('<div class="alert alert-success">' + msg + '</div>');
                    $('#btn-apply').show();
                } else {
                    $('#prog-alerts').html('<div class="alert alert-danger">' + resp.msg + '</div>');
                    $('#btn-apply').hide();
                }
            },
            error: function(){
                $('#btn-preview').prop('disabled', false);
                $('#prog-alerts').html('<div class="alert alert-danger">An error occurred.</div>');
            }
        });
    });

    function renderResults(resp){
        $('#cnt-eligible').text(resp.counts.eligible);
        $('#cnt-cannot').text(resp.counts.not_eligible);
        $('#cnt-already').text(resp.counts.already_processed);
        $('#cnt-excluded').text(resp.counts.excluded);
        $('#cnt-final_year').text(resp.counts.final_year);
        $('#prog-summary').show();

        renderStudentTable(resp.eligible, 'tab-eligible');
        renderStudentTable(resp.cannot, 'tab-cannot');
        renderStudentTable(resp.already, 'tab-already');
        renderStudentTable(resp.excluded, 'tab-excluded');
        renderStudentTable(resp.final_year, 'tab-final_year');

        attachDetailHandlers(resp);
    }

    function attachDetailHandlers(resp){
        $('.view-details').off('click').on('click', function(){
            var sid = $(this).data('student-id');
            viewStudentDetails(sid, resp.academic_year, resp.semester);
        });
    }

    function viewStudentDetails(studentId, ay, sem){
        $.get(_base_url_ + 'classes/Master.php?f=get_progression_details', {
            student_id: studentId,
            academic_year: ay,
            semester: sem
        }, function(resp){
            if(resp.status == 'success'){
                var d = resp.data;
                var html = '<div class="table-responsive">';
                html += '<table class="table table-sm">';
                html += '<tr><td><b>Student:</b></td><td>' + d.name + ' (' + d.student_id + ')</td></tr>';
                html += '<tr><td><b>Course:</b></td><td>' + d.course + '</td></tr>';
                html += '<tr><td><b>Current Year:</b></td><td>' + d.from_year_level + '</td></tr>';
                html += '<tr><td><b>Promotion To:</b></td><td>' + (d.to_year_level || '-') + '</td></tr>';
                html += '<tr><td><b>Eligibility:</b></td><td>' + d.eligibility + '</td></tr>';
                html += '<tr><td><b>Reason Labels:</b></td><td>' + (d.reason_labels && d.reason_labels.length ? d.reason_labels.join(', ') : 'None') + '</td></tr>';
                if(d.failed_subjects && d.failed_subjects.length){
                    html += '<tr><td><b>Failed Subjects:</b></td><td>';
                    $.each(d.failed_subjects, function(i, fs){
                        html += fs.code + ' - ' + fs.title + ' (' + (fs.grade || 'N/A') + ')<br>';
                    });
                    html += '</td></tr>';
                }
                if(d.prereq_violations && d.prereq_violations.length){
                    html += '<tr><td><b>Prerequisite Violations:</b></td><td>';
                    $.each(d.prereq_violations, function(i, pv){
                        html += pv.subject + ' requires ' + pv.prerequisite + '<br>';
                    });
                    html += '</td></tr>';
                }
                html += '</table>';
                html += '</div>';
				<?php if((int)$_settings->userdata('type') === 1): ?>
				if(d.progression_id && !d.progression_processed){ html += '<div class="text-right"><button class="btn btn-sm btn-danger" id="delete-progression-record" data-id="' + d.progression_id + '" data-name="' + (d.name || 'this student') + '"><i class="fa fa-trash"></i> Delete Progression Record</button></div>'; }
				<?php endif; ?>
                $('#progression-detail-body').html(html);
                $('#progression_detail_modal').modal('show');
				$('#delete-progression-record').off('click').on('click', function(){ var id=$(this).data('id'), name=$(this).data('name'); _conf('Delete the unprocessed progression record for <b>'+name+'</b>? This does not delete the student, grades, enrollment, or academic history.', 'deleteProgressionRecord', [id]); });
            } else {
                $('#prog-alerts').html('<div class="alert alert-danger">' + resp.msg + '</div>');
            }
        }, 'json');
    }

    $('#btn-apply').click(function(){
        if(!previewData){
            return;
        }
        var ay = $('#prog-ay').val();
        var sem = $('#prog-sem').val();
        var course = $('#prog-course').val();

        _conf("Apply progression for " + previewData.counts.eligible + " eligible student(s) in AY " + (previewData.source_academic_year || '') + " → " + ay + "?", "applyProgression", [ay, sem, course]);
    });

    $('.nav-tabs .nav-link').click(function(){
        $('.nav-tabs .nav-link').removeClass('active');
        $(this).addClass('active');
        $('.tab-pane').removeClass('show active');
        $('#tab-' + $(this).data('tab')).addClass('show active');
    });

    loadConfig();
});

function applyProgression(ay, sem, course){
    start_loader();
    $.ajax({
        url: _base_url_ + 'classes/Master.php?f=update_student_progression',
        method: 'POST',
        data: {
            academic_year: ay,
            semester: sem,
            course: course
        },
        dataType: 'json',
            success: function(resp){
            end_loader();
            if(resp.status == 'success'){
                alert_toast(resp.msg, 'success');
                $('#btn-apply').hide();
                var c = resp.counts || {};
                var summary = 'Target Academic Year: ' + ay + '<br>' +
                    'Successfully Updated: ' + c.eligible + '<br>' +
                    'Cannot Enroll: ' + c.not_eligible + '<br>' +
                    'Already Updated: ' + c.already_processed + '<br>' +
                    'Final Year: ' + c.final_year + '<br>' +
                    'Excluded: ' + c.excluded + '<br>' +
                    'Total: ' + c.total;
                $('#prog-alerts').html('<div class="alert alert-success">' + resp.msg + '<br>' + summary + '</div>');
                location.reload();
            } else {
                alert_toast(resp.msg, 'error');
                $('#prog-alerts').html('<div class="alert alert-danger">' + resp.msg + '</div>');
            }
        },
        error: function(){
            end_loader();
            alert_toast('An error occurred.', 'error');
        }
    });
}

function deleteProgressionRecord(id){
    $.post(_base_url_+'classes/Master.php?f=delete_student_progression',{id:id},function(resp){
        if(resp.status === 'success'){ alert_toast(resp.msg,'success'); $('#progression_detail_modal').modal('hide'); $('#btn-preview').trigger('click'); }
        else alert_toast(resp.msg || 'Unable to delete progression record.','error');
    },'json').fail(function(){ alert_toast('Unable to delete progression record.','error'); });
}
</script>

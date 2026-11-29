<?php echo '<div class="alert alert-info">Student grouping uses Course and Year Level. <a href="./?page=students">Open Student Lists</a></div>'; return; ?>
<?php
require_once(__DIR__ . '/../../config.php');

$section_id = (int)($_GET['id'] ?? 0);
$can_manage = in_array((int)$_settings->userdata('type'), array(1, 2), true);
$section = null;
$period_qry = $conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1");
$period = $period_qry ? $period_qry->fetch_assoc() : null;

if ($section_id > 0) {
    $sec_qry = $conn->query("SELECT sl.id, sl.section_name, cl.name AS course_name, yl.year AS year_level,
        CONCAT(cl.description, ' ', yl.alt, IF(TRIM(sl.section_name) <> '', CONCAT(' - ', sl.section_name), '')) AS class_name
        FROM `section_list` sl
        INNER JOIN `course_list` cl ON cl.id = sl.course_id
        INNER JOIN `year_level` yl ON yl.id = sl.year_id
        WHERE sl.id = '{$section_id}' LIMIT 1");
    $section = $sec_qry ? $sec_qry->fetch_assoc() : null;
}

if (!$section) {
    echo '<div class="alert alert-danger mb-0">Section not found.</div>';
    exit;
}

$academic_year = trim((string)($period['school_year'] ?? ''));
$semester = trim((string)($period['semester'] ?? ''));
?>
<style>
    #section-student-table .badge { font-size: .72rem; }
</style>
<div class="container-fluid">
    <div class="mb-3">
        <h5 class="mb-1"><b><?= htmlspecialchars($section['class_name']) ?></b></h5>
        <div class="text-muted small">
            <?= htmlspecialchars($section['course_name']) ?> &middot;
            <?= htmlspecialchars($section['year_level']) ?> &middot;
            AY <?= htmlspecialchars($academic_year ?: 'Not configured') ?> &middot;
            <?= htmlspecialchars($semester ?: 'Not configured') ?>
        </div>
    </div>

    <?php if (!$can_manage): ?>
        <div class="alert alert-info">Section assignments are view-only for your role.</div>
    <?php elseif ($academic_year === '' || $semester === ''): ?>
        <div class="alert alert-warning">Configure the active Academic Year and Semester before assigning students.</div>
    <?php endif; ?>

    <div class="row align-items-center mb-2">
        <div class="col-md-7">
            <div class="input-group input-group-sm">
                <input type="search" id="section-student-search" class="form-control rounded-0" placeholder="Search by Student ID or name">
                <div class="input-group-append">
                    <button class="btn btn-primary rounded-0" type="button" id="section-student-search-btn"><i class="fas fa-search"></i> Search</button>
                </div>
            </div>
        </div>
        <?php if ($can_manage): ?>
        <div class="col-md-5 text-md-right mt-2 mt-md-0">
            <div class="custom-control custom-switch d-inline-block mr-2">
                <input type="checkbox" class="custom-control-input" id="allow_reassign">
                <label class="custom-control-label small" for="allow_reassign">Allow reassignment</label>
            </div>
            <button class="btn btn-success btn-sm rounded-0" type="button" id="save_section_students" <?= ($academic_year === '' || $semester === '') ? 'disabled' : '' ?>>
                <i class="fas fa-check"></i> Save Assignments
            </button>
        </div>
        <?php endif; ?>
    </div>

    <div id="section-student-loader" class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Loading students...</div>
    <div class="table-responsive" id="section-student-wrap" style="display:none;max-height:48vh;overflow-y:auto">
        <table class="table table-bordered table-hover table-sm mb-0" id="section-student-table">
            <thead>
                <tr class="bg-gradient-dark text-light">
                    <th class="text-center" style="width:5%"><?php if ($can_manage): ?><input type="checkbox" id="chk_all_students" title="Select all unassigned students"><?php endif; ?></th>
                    <th style="width:18%">Student ID</th>
                    <th style="width:32%">Student Name</th>
                    <th style="width:23%">Course / Year</th>
                    <th style="width:22%">Current Section</th>
                </tr>
            </thead>
            <tbody id="section-student-tbody"></tbody>
        </table>
    </div>
    <div class="alert alert-info py-2 mt-2 mb-0 small">
        Only existing students whose Course/Program and Year Level match this section are shown. Unassigned students appear first.
    </div>
</div>
<script>
(function(){
    var sectionId = <?= (int)$section['id'] ?>;
    var canManage = <?= $can_manage ? 'true' : 'false' ?>;
    var academicYear = <?= json_encode($academic_year) ?>;
    var semester = <?= json_encode($semester) ?>;

    function escapeHtml(value){ return $('<div>').text(value == null ? '' : String(value)).html(); }

    function loadStudents(){
        $('#section-student-loader').show().html('<i class="fas fa-spinner fa-spin"></i> Loading students...');
        $('#section-student-wrap').hide();
        $.ajax({
            url: _base_url_ + 'classes/Master.php?f=get_section_students',
            method: 'POST',
            dataType: 'json',
            data: {section_id: sectionId, academic_year: academicYear, semester: semester, search: $('#section-student-search').val()},
            success: function(resp){
                if (resp.status !== 'success') {
                    $('#section-student-loader').html('<div class="alert alert-danger mb-0">' + escapeHtml(resp.msg || 'Failed to load students.') + '</div>');
                    return;
                }
                $('#section-student-loader').hide();
                var tbody = $('#section-student-tbody').empty();
                if (!resp.students.length) tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">No eligible students found.</td></tr>');
                $.each(resp.students, function(_, student){
                    var assigned = !!student.assigned;
                    var inOther = !!student.in_other_section;
                    var checkbox = canManage ? '<input type="checkbox" class="student-chk" value="' + Number(student.id) + '"' + (assigned ? ' checked disabled' : '') + '>' : '';
                    var badge = assigned ? '<span class="badge badge-success">This Section</span>'
                        : (inOther ? '<span class="badge badge-warning">' + escapeHtml(student.section_name || 'Other Section') + '</span>' : '<span class="badge badge-secondary">UNASSIGNED</span>');
                    tbody.append('<tr class="' + (inOther ? 'table-warning' : '') + '">' +
                        '<td class="text-center">' + checkbox + '</td>' +
                        '<td>' + escapeHtml(student.student_id || 'Pending') + '</td>' +
                        '<td>' + escapeHtml(student.fullname) + '</td>' +
                        '<td>' + escapeHtml(student.course + ' - ' + student.year) + '</td>' +
                        '<td>' + badge + '</td></tr>');
                });
                $('#section-student-wrap').show();
            },
            error: function(){ $('#section-student-loader').html('<div class="alert alert-danger mb-0">Failed to load students.</div>'); }
        });
    }

    $('#section-student-search-btn').on('click', loadStudents);
    $('#section-student-search').on('keydown', function(event){ if (event.key === 'Enter') loadStudents(); });
    $('#chk_all_students').on('change', function(){ $('.student-chk:not(:disabled)').prop('checked', this.checked); });
    $('#save_section_students').on('click', function(){
        var ids = $('.student-chk:checked:not(:disabled)').map(function(){ return this.value; }).get();
        if (!ids.length) { alert_toast('Please select at least one student.', 'warning'); return; }
        start_loader();
        $.ajax({
            url: _base_url_ + 'classes/Master.php?f=assign_section_students',
            method: 'POST',
            dataType: 'json',
            data: {section_id: sectionId, academic_year: academicYear, semester: semester, student_ids: ids, allow_reassign: $('#allow_reassign').is(':checked') ? 1 : 0},
            success: function(resp){
                end_loader();
                alert_toast(resp.msg || 'Unable to save assignments.', resp.status === 'success' ? 'success' : 'error');
                if (resp.status === 'success') loadStudents();
            },
            error: function(){ end_loader(); alert_toast('An error occurred while saving assignments.', 'error'); }
        });
    });

    loadStudents();
})();
</script>

```php
<?php
require_once(__DIR__ . '/../../config.php');

$userType = (int) $_settings->userdata('type');
$loginType = (int) $_settings->userdata('login_type');

if (
    !in_array($userType, [1, 2], true) ||
    $loginType !== $userType
) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    return;
}

require_once(__DIR__ . '/../../classes/StudentRequirements.php');

$requirements = new StudentRequirements($conn);

$course = trim((string) ($_GET['course'] ?? ''));
$studentId = (int) ($_GET['student_id'] ?? 0);

$e = function ($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$pageUrl = '?page=requirements/students';

$students = $requirements->students('', $studentId, $course);

if ($studentId && !$students) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Student not found.</div>';
    return;
}

$types = $requirements->types();
$records = $requirements->records(
    array_column($students, 'id')
);

$courses = $requirements->courses();
?>

<div class="card card-outline card-primary rounded-0 shadow-sm">

    <div class="card-header">
        <h3 class="card-title">
            Student Requirements<?= $course !== '' ? ' — ' . $e($course) : '' ?>
        </h3>

        <?php if ($course !== '' || $studentId): ?>
            <div class="card-tools">
                <a
                    class="btn btn-flat btn-sm btn-default border"
                    href="<?= $e($pageUrl) ?>"
                >
                    Back to All Students
                </a>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <form method="get" action="">
            <input
                type="hidden"
                name="page"
                value="requirements/students"
            >

            <?php if ($studentId): ?>
                <input
                    type="hidden"
                    name="student_id"
                    value="<?= $studentId ?>"
                >
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="course-filter">Course</label>

                        <select
                            id="course-filter"
                            name="course"
                            class="custom-select custom-select-sm"
                            onchange="this.form.submit()"
                        >
                            <option value="">All Students</option>

                            <?php foreach ($courses as $item): ?>
                                <?php
                                $courseName = trim(
                                    (string) ($item['name'] ?? '')
                                );
                                ?>

                                <?php if ($courseName !== ''): ?>
                                    <option
                                        value="<?= $e($courseName) ?>"
                                        <?= $course === $courseName ? 'selected' : '' ?>
                                    >
                                        <?= $e($courseName) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </form>

        <?php if (!$studentId): ?>

            <div class="table-responsive">
                <table
                    id="student-requirements-table"
                    class="table table-bordered table-hover table-striped"
                >
                    <thead>
                        <tr class="bg-gradient-dark text-light">
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Student Type</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Requirements Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php
                            $checklist = $requirements->checklist(
                                $student,
                                $types,
                                $records
                            );

                            $summary = StudentRequirements::summary(
                                $checklist
                            );

                            $studentName = trim(
                                ($student['lastname'] ?? '') . ', ' .
                                ($student['firstname'] ?? '') . ' ' .
                                ($student['middlename'] ?? '')
                            );
                            ?>

                            <tr>
                                <td>
                                    <?= $e($student['student_id'] ?: 'Not assigned') ?>
                                </td>

                                <td><?= $e($studentName) ?></td>

                                <td>
                                    <?= $e(ucfirst($student['student_type'] ?? '')) ?>
                                </td>

                                <td><?= $e($student['course'] ?? '') ?></td>

                                <td><?= $e($student['year'] ?? '') ?></td>

                                <td>
                                    <span class="badge badge-<?= $summary['status'] === 'Complete' ? 'success' : 'warning' ?>">
                                        <?= $e($summary['status']) ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        class="btn btn-flat btn-default btn-sm border"
                                        href="<?= $e($pageUrl . '&course=' . urlencode($course) . '&student_id=' . (int) $student['id']) ?>"
                                    >
                                        <i class="fa fa-eye"></i>
                                        View Requirements
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <?php
            $student = $students[0];

            $list = $requirements->checklist(
                $student,
                $types,
                $records
            );

            $summary = StudentRequirements::summary($list);

            $studentName = trim(
                ($student['lastname'] ?? '') . ', ' .
                ($student['firstname'] ?? '') . ' ' .
                ($student['middlename'] ?? '')
            );
            ?>

            <dl class="row">
                <?php
                $details = [
                    'Student ID' => $student['student_id'] ?: 'Not assigned',
                    'Student Name' => $studentName,
                    'Student Type' => ucfirst($student['student_type'] ?? ''),
                    'Course' => $student['course'] ?? '',
                    'Year Level' => $student['year'] ?? '',
                ];
                ?>

                <?php foreach ($details as $label => $value): ?>
                    <dt class="col-sm-3"><?= $e($label) ?></dt>
                    <dd class="col-sm-9"><?= $e($value) ?></dd>
                <?php endforeach; ?>
            </dl>

            <div class="alert alert-light border">
                <?php foreach ($summary as $label => $value): ?>
                    <?php if ($label === 'status') continue; ?>

                    <span class="mr-3">
                        <?= $e(ucfirst((string) $label)) ?>:
                        <strong><?= (int) $value ?></strong>
                    </span>
                <?php endforeach; ?>

                <span class="badge badge-<?= $summary['status'] === 'Complete' ? 'success' : 'warning' ?>">
                    <?= $e($summary['status']) ?>
                </span>
            </div>

            <p class="text-muted small">
                Submitted includes Verified. Pending includes Under Review
                and Not Applicable. Missing includes Not Submitted, Rejected
                and Needs Resubmission. All required documents must be
                submitted or verified for completion.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <thead>
                        <tr class="bg-gradient-dark text-light">
                            <th>Requirement</th>
                            <th>Status</th>
                            <th>File</th>
                            <th>Remarks</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($list as $item): ?>
                            <?php
                            $record = $item['record'];
                            $type = $item['type'];
                            ?>

                            <tr>
                                <td>
                                    <?= $e($item['name']) ?>

                                    <?php if ($item['name'] === 'OTR'): ?>
                                        <small class="d-block text-muted">
                                            Official Transcript of Records
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= $e($item['category']) ?>

                                    <small class="d-block text-muted">
                                        <?= $e($record['status'] ?? 'Not Submitted') ?>
                                    </small>
                                </td>

                                <td>
                                    <?php if (!empty($record['file_path'])): ?>
                                        <a
                                            href="<?= base_url ?>admin/requirements/download.php?id=<?= (int) $record['id'] ?>"
                                        >
                                            <?= $e($record['original_filename'] ?? 'Download file') ?>
                                        </a>
                                    <?php else: ?>
                                        &mdash;
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= nl2br($e($record['remarks'] ?? '')) ?>
                                </td>

                                <td>
                                    <?php if (
                                        $type &&
                                        (int) $type['status'] === 1 &&
                                        (int) $type['delete_flag'] === 0
                                    ): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary manage-student-requirement"
                                            data-type="<?= (int) $type['id'] ?>"
                                        >
                                            Manage / Upload
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            Requirement type unavailable.
                                            Configure it in Requirements.
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </div>
</div>

<script>
$(function () {
    if ($('#student-requirements-table').length) {
        $('#student-requirements-table').DataTable({
            columnDefs: [
                {
                    orderable: false,
                    targets: -1
                }
            ]
        });
    }

    $('.manage-student-requirement').on('click', function () {
        var studentId = <?= (int) $studentId ?>;
        var requirementTypeId = $(this).data('type');

        var url =
            'requirements/manage_student_requirement.php' +
            '?student_id=' + encodeURIComponent(studentId) +
            '&batch=' +
            '&requirement_type_id=' +
            encodeURIComponent(requirementTypeId);

        uni_modal('Student Requirement', url, 'large');
    });
});
</script>
```
<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/../initialize.php');
$acad = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
$current_academic_year = $acad['school_year'] ?? date('Y') . '-' . (date('Y') + 1);
$current_semester = $acad['semester'] ?? '';

// Pre-fill from the logged-in student's existing record when they are already
// approved by the Registrar / Enrollment Coordinator.
if (isset($_settings) && $_settings->userdata('id') && $_settings->userdata('login_type') == 5) {
    $prefill_id = (int)$_settings->userdata('student_list_id');
    $prefill_row = $conn->query("SELECT * FROM `student_list` WHERE id = '{$prefill_id}' LIMIT 1")->fetch_assoc();
    if ($prefill_row) {
        $has_approved = $conn->query("SELECT id FROM `enrollment_requests` WHERE student_id = '{$prefill_id}' AND status = 'Approved' LIMIT 1")->fetch_assoc();
        if ($has_approved) {
            $firstname       = $prefill_row['firstname'] ?? '';
            $middlename      = $prefill_row['middlename'] ?? '';
            $lastname        = $prefill_row['lastname'] ?? '';
            $course          = $prefill_row['course'] ?? '';
            $year            = $prefill_row['year'] ?? '';
            $gender          = $prefill_row['gender'] ?? '';
            $dob             = $prefill_row['dob'] ?? '';
            $civil_status    = $prefill_row['civil_status'] ?? '';
            $nationality     = $prefill_row['nationality'] ?? '';
            $email           = $prefill_row['email'] ?? '';
            $fb_name         = $prefill_row['fb_name'] ?? '';
            $contact         = $prefill_row['contact'] ?? '';
            $birthplace      = $prefill_row['birthplace'] ?? '';
            $religion        = $prefill_row['religion'] ?? '';
            $present_address = $prefill_row['present_address'] ?? '';
            $permanent_address = $prefill_row['permanent_address'] ?? $prefill_row['present_address'] ?? '';
            $shs_name        = $prefill_row['shs_name'] ?? '';
            $shs_address     = $prefill_row['shs_address'] ?? '';
            $shs_year        = $prefill_row['shs_year'] ?? '';
            $strand_name     = $prefill_row['strand_name'] ?? '';
            $college_name    = $prefill_row['college_name'] ?? '';
            $college_address = $prefill_row['college_address'] ?? '';
            $college_year    = $prefill_row['college_year'] ?? '';
            $course_name     = $prefill_row['course_name'] ?? '';
            $father_name        = $prefill_row['father_name'] ?? '';
            $father_occupation  = $prefill_row['father_occupation'] ?? '';
            $father_number      = $prefill_row['father_number'] ?? '';
            $mother_name        = $prefill_row['mother_name'] ?? '';
            $mother_occupation  = $prefill_row['mother_occupation'] ?? '';
            $mother_number      = $prefill_row['mother_number'] ?? '';
            $guardian_name      = $prefill_row['guardian_name'] ?? '';
            $guardian_occupation= $prefill_row['guardian_occupation'] ?? '';
            $guardian_number    = $prefill_row['guardian_number'] ?? '';
            $preferred_contact  = (string)($prefill_row['preferred_contact'] ?? '1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Enrollment Application - <?= $_settings->info('name') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url ?>plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url ?>dist/css/adminlte.min.css">
    <link rel="stylesheet" href="<?= base_url ?>dist/css/custom.css">
    <link rel="stylesheet" href="<?= base_url ?>plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        .enroll-container {
            max-width: 900px;
            margin: 2rem auto;
        }
        .enroll-card {
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: none;
            overflow: hidden;
        }
        .enroll-header {
            background: #fff;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e9ecef;
        }
        .enroll-header h4 {
            color: #495057;
            font-weight: 600;
            margin-bottom: 0;
        }
        .enroll-header .enroll-logo {
            height: 50px;
            width: auto;
        }
        .enroll-body {
            background: #f8f9fa;
            padding: 2rem;
        }
        .form-section-title {
            color: #495057;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #dee2e6;
        }
        .form-control {
            border-radius: 0;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #667eea;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0;
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
        .btn-success {
            background: #28a745;
            border: none;
            border-radius: 0;
        }
        .btn-success:hover {
            opacity: 0.9;
        }
        .subject-checkbox {
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            border-radius: 0;
            margin-bottom: 0.25rem;
            background: #fff;
            transition: background-color 0.2s;
        }
        .subject-checkbox:hover {
            background-color: #f1f7ff;
        }
        .subject-checkbox input[type="checkbox"] {
            transform: scale(1.2);
            margin-right: 0.75rem;
        }
        .subject-checkbox .subject-code {
            font-weight: 600;
            color: #495057;
        }
        .subject-checkbox .subject-title {
            color: #6c757d;
            font-size: 0.85rem;
        }
        .subject-checkbox .subject-units {
            color: #6c757d;
            font-size: 0.8rem;
        }
        .required-star::after {
            content: " *";
            color: #dc3545;
        }
        .portal-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .subjects-badge {
            background: #17a2b8;
            color: white;
        }
        .curriculum-subjects { background: #fff; border: 1px solid #dee2e6; }
        .curriculum-subjects table { margin-bottom: 0; }
        .curriculum-subjects th { font-size: .82rem; background: #e9ecef; }
        .curriculum-subjects td { font-size: .86rem; vertical-align: middle; }
    </style>
</head>
<body>
    <div class="enroll-container">
        <div class="enroll-card">
            <div class="enroll-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4><i class="fas fa-user-plus mr-2"></i>Student Enrollment Application</h4>
                    <img src="<?= $_settings->info('logo') ? validate_image($_settings->info('logo')) : base_url . 'dist/img/logo.png' ?>" alt="Logo" class="enroll-logo">
                </div>
            </div>
            <div class="enroll-body">
                <form action="" id="enroll_form">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" required name="academic_year" id="academic_year" value="<?= $current_academic_year ?>">

                    <div class="form-section-title">
                        <i class="fas fa-id-card mr-2"></i>Student Information
                    </div>

                     <div class="row">
                         <div class="form-group col-md-8">
                             <p class="text-muted"><small><i class="fa fa-info-circle"></i> Your Student ID will be automatically generated and assigned after your enrollment is approved by the Registrar.</small></p>
                         </div>
                     </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="student_type" class="control-label required-star">Student Type</label>
                            <select required name="student_type" id="student_type" class="form-control form-control-sm rounded-0" required>
                                <option value="" disabled selected>Select student type</option>
                                <option value="regular">Regular</option>
                                <option value="transferee">Transferee</option>
                            </select>
                            <small class="form-text text-muted">Transferee applications are routed to an evaluator first.</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="firstname" class="control-label required-star">First Name</label>
                            <input type="text" required name="firstname" id="firstname" autocomplete="given-name" value="<?= isset($firstname) ? $firstname : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="middlename" class="control-label">Middle Name</label>
                            <input type="text" required name="middlename" id="middlename" autocomplete="additional-name" value="<?= isset($middlename) ? $middlename : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="middle" data-req="0">
                                <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="middle" id="middle_na" name="middle_na" value="1">
                                <label class="form-check-label" for="middle_na" style="font-size:0.7rem;">Middle Name N/A</label>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="lastname" class="control-label required-star">Last Name</label>
                            <input type="text" required name="lastname" id="lastname" autocomplete="family-name" value="<?= isset($lastname) ? $lastname : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="course" class="control-label required-star">Course</label>
                            <select required name="course" id="course" class="form-control form-control-sm rounded-0" required>
                                <option value="" disabled selected></option>
                                <?php
                                $course_query = $conn->query("SELECT * FROM `course_list` where delete_flag = 0 and `status` = 1 order by `name` asc");
                                while($row = $course_query->fetch_assoc()):
                                ?>
                                <option value="<?= $row['name'] ?>" <?= isset($course) && $course == $row['name'] ? 'selected' : '' ?>><?= $row['name'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="year" class="control-label required-star">Year Level</label>
                            <select required name="year" id="year" class="form-control form-control-sm rounded-0" required>
                                <?php
                                $year_query = $conn->query("SELECT * FROM `year_level` order by `id` asc");
                                while($row = $year_query->fetch_assoc()):
                                    $selected = isset($year) && $year == $row['year'] ? 'selected' : '';
                                ?>
                                <option value="<?= $row['year'] ?>" <?= $selected ?>><?= $row['year'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="semester" class="control-label required-star">Semester</label>
                            <select required name="semester" id="semester" class="form-control form-control-sm rounded-0" required>
                                <option value="" disabled selected>Select Course & Year First</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="gender" class="control-label required-star">Sex</label>
                            <select required name="gender" id="gender" class="form-control form-control-sm rounded-0" required>
                                <option value="" disabled selected>Select</option>
                                <option value="Male" <?= (isset($gender) && $gender == 'Male') ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= (isset($gender) && $gender == 'Female') ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="dob" class="control-label required-star">Date of Birth</label>
                            <input type="date" required name="dob" id="dob" autocomplete="bday-day" value="<?= isset($dob) ? $dob : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="civil_status" class="control-label required-star">Civil Status</label>
                            <select required name="civil_status" id="civil_status" class="form-control form-control-sm rounded-0" required>
                                <option value="" disabled selected>Select</option>
                                <option value="Single" <?= (isset($civil_status) && $civil_status == 'Single') ? 'selected' : '' ?>>Single</option>
                                <option value="Married" <?= (isset($civil_status) && $civil_status == 'Married') ? 'selected' : '' ?>>Married</option>
                                <option value="Widowed" <?= (isset($civil_status) && $civil_status == 'Widowed') ? 'selected' : '' ?>>Widowed</option>
                                <option value="Common-in-law" <?= (isset($civil_status) && $civil_status == 'Common-in-law') ? 'selected' : '' ?>>Common-in-law</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="nationality" class="control-label required-star">Nationality</label>
                            <input type="text" required name="nationality" id="nationality" value="<?= isset($nationality) ? $nationality : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="email" class="control-label">Email</label>
                            <input type="email" required name="email" id="email" autocomplete="email" value="<?= isset($email) ? $email : "" ?>" class="form-control form-control-sm rounded-0" >
                        </div>
                        <div class="form-group col-md-4">
                            <label for="fb_name" class="control-label">Facebook Name</label>
                            <input type="text" required name="fb_name" id="fb_name" value="<?= isset($fb_name) ? $fb_name : "" ?>" class="form-control form-control-sm rounded-0" >
                        </div>
                        <div class="form-group col-md-4">
                            <label for="contact" class="control-label required-star">Mobile #</label>
                            <input type="text" required name="contact" id="contact" inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="Enter exactly 11 digits starting with 09 (e.g. 09171234567)." autocomplete="tel" value="<?= isset($contact) ? $contact : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="birthplace" class="control-label required-star">Place of Birth</label>
                            <textarea rows="2" required name="birthplace" id="birthplace" class="form-control form-control-sm rounded-0" required><?= isset($birthplace) ? $birthplace : "" ?></textarea>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="religion" class="control-label required-star">Religion</label>
                            <input type="text" required name="religion" id="religion" value="<?= isset($religion) ? $religion : "" ?>" class="form-control form-control-sm rounded-0" required>
                        </div>
                    </div>

                    <?php $addressStudent=$prefill_row ?? get_defined_vars(); include __DIR__.'/../inc/enrollment_address.php'; ?>

                    <div class="form-section-title">
                        <i class="fas fa-landmark mr-2"></i>Educational Background
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="shs_name" class="control-label">Senior High School</label>
                            <input type="text" required name="shs_name" id="shs_name" class="form-control form-control-sm rounded-0" value="<?= isset($shs_name) ? $shs_name : "" ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="shs_address" class="control-label">Senior High School Address</label>
                            <input type="text" required name="shs_address" id="shs_address" class="form-control form-control-sm rounded-0" value="<?= isset($shs_address) ? $shs_address : "" ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="shs_year" class="control-label">Senior High Academic Year</label>
                            <input type="text" required name="shs_year" id="shs_year" class="form-control form-control-sm rounded-0" value="<?= isset($shs_year) ? $shs_year : "" ?>" placeholder="e.g. 2022-2023">
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="strand_name" class="control-label">Strand</label>
                            <input type="text" required name="strand_name" id="strand_name" class="form-control form-control-sm rounded-0" value="<?= isset($strand_name) ? $strand_name : "" ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="college_name" class="control-label">Previous College</label>
                            <input type="text" required name="college_name" id="college_name" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0" value="<?= isset($college_name) ? $college_name : "" ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="college_address" class="control-label">College Address</label>
                            <input type="text" required name="college_address" id="college_address" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0" value="<?= isset($college_address) ? $college_address : "" ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="college_year" class="control-label">College Academic Year</label>
                            <input type="text" required name="college_year" id="college_year" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0" value="<?= isset($college_year) ? $college_year : "" ?>" placeholder="e.g. 2022-2023">
</div>
                        <div class="form-group col-md-1 text-center">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="college" id="college_na" name="college_na" value="1">
                                <label class="form-check-label" for="college_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        </div>
                    </div>

                    <div class="row">
</div>
                        <div class="form-group col-md-1 text-center">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="course" id="course_na" name="course_na" value="1">
                                <label class="form-check-label" for="course_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        <div class="form-group col-md-5">
                            <label for="course_name" class="control-label">Previous Course</label>
                            <input type="text" required name="course_name" id="course_name" class="form-control form-control-sm rounded-0 na-field" data-na="course" data-req="1" value="<?= isset($course_name) ? $course_name : "" ?>" placeholder="Previous Course Taken">
                        </div>
                    </div>

                    <div class="form-section-title">
                        <i class="fas fa-users mr-2"></i>Parents / Guardian Information
                    </div>

                    <div class="row">
                        <div class="col-12 d-flex align-items-center justify-content-between"><strong>Father</strong>
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input na-chk" id="father_na" name="father_na" value="1" data-na="father">
                                <label class="form-check-label" for="father_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="father_name" class="control-label required-star">Father Name</label><input type="text" required name="father_name" id="father_name" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="father_address" class="control-label required-star">Father Address</label><input type="text" required name="father_address" id="father_address" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="father_number" class="control-label required-star">Father Number</label><input type="text" required name="father_number" id="father_number" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 d-flex align-items-center justify-content-between"><strong>Mother</strong>
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input na-chk" id="mother_na" name="mother_na" value="1" data-na="mother">
                                <label class="form-check-label" for="mother_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="mother_name" class="control-label required-star">Mother Name</label><input type="text" required name="mother_name" id="mother_name" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="mother_address" class="control-label required-star">Mother Address</label><input type="text" required name="mother_address" id="mother_address" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="mother_number" class="control-label required-star">Mother Number</label><input type="text" required name="mother_number" id="mother_number" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 d-flex align-items-center justify-content-between"><strong>Guardian</strong>
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" id="guardian_na" name="guardian_na" value="1" data-na="guardian">
                                <label class="form-check-label" for="guardian_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="guardian_name" class="control-label">Guardian Name</label><input type="text" required name="guardian_name" id="guardian_name" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="guardian_address" class="control-label">Guardian Address</label><input type="text" required name="guardian_address" id="guardian_address" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="guardian_relationship" class="control-label">Guardian Relationship</label><select required name="guardian_relationship" id="guardian_relationship" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0">
                                <option value="">Relationship</option>
                                <?php foreach(array('Father','Mother','Grandfather','Grandmother','Brother','Sister','Uncle','Aunt','Other') as $relationship): ?>
                                <option value="<?= $relationship ?>"><?= $relationship ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
<div class="row"><div class="form-group col-md-4"><label for="guardian_number">Guardian Contact Number</label><input type="text" name="guardian_number" id="guardian_number" required inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="Enter exactly 11 digits starting with 09." value="<?= htmlspecialchars((string)($guardian_number ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm rounded-0"></div></div>
                    <div class="row" id="guardian-other-row" style="display:none">
                        <div class="form-group offset-md-1 col-md-11">
                            <label for="guardian_relationship_other" class="control-label">Other Relationship</label>
                            <input type="text" name="guardian_relationship_other" id="guardian_relationship_other" class="form-control form-control-sm rounded-0" maxlength="100">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <label for="preferred_contact" class="control-label">Preferred Contact:</label>
                            <select id="preferred_contact" required name="preferred_contact" class="form-control form-control-sm rounded-0" required>
                                <option value="1">Father</option>
                                <option value="2">Mother</option>
                                <option value="3">Guardian</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-section-title portal-badge py-2 px-3 rounded-0">
                        <i class="fas fa-user-lock mr-2"></i>Student Portal Account
                    </div>

                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="username" class="control-label required-star">Portal Username</label>
                            <input type="text" required name="username" id="username" class="form-control form-control-sm rounded-0" placeholder="Your login username" required>
                            <small class="form-text text-muted">This will be used for portal login.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="new_password" class="control-label required-star">Password</label>
                            <input type="password" required name="new_password" id="new_password" class="form-control form-control-sm rounded-0" placeholder="Minimum 6 characters" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="confirm_password" class="control-label required-star">Confirm Password</label>
                            <input type="password" required name="confirm_password" id="confirm_password" class="form-control form-control-sm rounded-0" required>
                        </div>
                    </div>

                    </form>
            </div>
            <div class="card-footer text-right" style="background: #fff; border-top: 1px solid #e9ecef;">
                <button class="btn btn-flat btn-primary btn-lg" type="submit" form="enroll_form" id="submit_btn">
                    <i class="fas fa-paper-plane mr-2"></i>Submit Enrollment Application
                </button>
                <a href="<?= base_url ?>admin/login.php" class="btn btn-flat btn-default border btn-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Back to Login

                </a>
            </div>
        </div>
    </div>
    <script src="<?= base_url ?>plugins/jquery/jquery.min.js"></script>
    <script src="<?= base_url ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url ?>plugins/sweetalert2/sweetalert2.min.js"></script>
    <script src="<?= base_url ?>dist/js/script.js?v=2"></script>
    <script src="<?= base_url ?>dist/js/enrollment-form.js"></script>
    <script>
    var _base_url_ = '<?php echo base_url ?>';
    $(function(){
        var enrollmentForm = EnrollmentForm.attach(document.getElementById('enroll_form'), <?= json_encode(enrollment_text_fields()) ?>);

     // Keep the existing N/A option compatible with browser-side required
     // validation while still posting the standardized N/A values.
     $('.na-chk').not('[data-na="guardian"]').on('change', function(){
        var group = $(this).data('na');
        var checked = this.checked;
        $('.na-field[data-na="' + group + '"]').each(function(){
            var $field = $(this);
            var req = $field.data('req');
            if(checked){
                var currentVal = $field.val().trim();
                $field.data('original-value', currentVal).val('N/A').prop('disabled', true).prop('required', false);
            }else{
                var orig = $field.data('original-value');
                $field.val(orig || '').prop('disabled', false).prop('required', req == 1);
            }
        });
     }).trigger('change');

     // Load semester options when course + year change
     $('#course, #year').on('change', function(){
        var course = $('#course').val();
        var year = $('#year').val();
        $('#semester').empty().append('<option value="" disabled selected>Select Semester</option>');

        if(course && year){
            loadSemesters();
        }
     });

     // On page load: if course and year are pre-filled (approved student),
     // automatically load available semesters.
     (function prefillAcademicFields(){
        var course = $('#course').val();
        var year = $('#year').val();
        if(course && year){
            loadSemesters();
        }
     })();

     function loadSemesters(){
        $.ajax({
            url: _base_url_ + 'classes/Master.php?f=get_semesters_for_enrollment',
            method: 'GET',
            dataType: 'json',
            success: function(resp){
                if(resp.status == 'success'){
                    var html = '<option value="" disabled selected>Select Semester</option>';
                    resp.data.forEach(function(s){
                        html += '<option value="' + s.semester + '">' + s.semester + '</option>';
                    });
                    $('#semester').html(html);
                    var currentSemester = <?= json_encode($current_semester) ?>;
                    if(currentSemester && $('#semester option[value="' + currentSemester.replace(/"/g, '\\"') + '"]').length){
                        $('#semester').val(currentSemester);
                    }
                }
            },
            error: function(){
                $('#semester').html('<option value="">Error loading semesters</option>');
            }
        });
     }

     $('#guardian_relationship').on('change', function(){
        var other = this.value === 'Other';
        $('#guardian-other-row').toggle(other);
        $('#guardian_relationship_other').prop('required', other);
     });

     // Form submission
     $('#enroll_form').submit(function(e){
        e.preventDefault();
        if (!enrollmentForm.validate()) return;
        $('.pop-msg').remove();
        var _this = $(this);
        var el = $('<div>');
        el.addClass("pop-msg alert");
        el.hide();

        var course = $('#course').val();
        var year = $('#year').val();
        var semester = $('#semester').val();

        if(!course || !year || !semester){
            el.addClass("alert-danger");
            el.text('Please complete all academic fields (Course, Year Level, Semester).');
            _this.prepend(el);
            el.show('slow');
            $('html,body').animate({scrollTop:0},'fast');
            return;
        }

        var username = $('#username').val().trim();
        if(!username){
            el.addClass("alert-danger");
            el.text('Portal username is required.');
            _this.prepend(el);
            el.show('slow');
            $('html,body').animate({scrollTop:0},'fast');
            return;
        }

        start_loader();
        var btn = $('#submit_btn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Submitting...');

        $.ajax({
            url: _base_url_ + 'classes/Login.php?f=submit_enrollment_form',
            data: new FormData($(this)[0]),
            cache: false,
            contentType: false,
            processData: false,
            method: 'POST',
            type: 'POST',
            dataType: 'json',
            error: function(err){
                end_loader();
                console.log(err);
                el.addClass("alert-danger");
                el.text('An error occurred while submitting your application.');
                _this.prepend(el);
                el.show('slow');
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-2"></i>Submit Enrollment Application');
            },
            success: function(resp){
                end_loader();
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-2"></i>Submit Enrollment Application');

                if(resp.status == 'success'){
                    Swal.fire({
                        icon: 'success',
                        title: 'Enrollment submitted successfully.',
                        text: 'Please wait for approval from the Registrar or Enrollment Coordinator.',
                        confirmButtonText: 'CLOSE',
                        confirmButtonColor: '#28a745',
                        allowOutsideClick: false
                    }).then(function(result){
                        location.href = _base_url_ + 'admin/login.php';
                    });
                } else {
                    el.addClass("alert-danger");
                    el.text(resp.msg || 'Unable to submit your enrollment. Please try again.');
                    _this.prepend(el);
                    el.show('slow');
                    $('html,body').animate({scrollTop:0},'fast');
                }
            }
        });
     });
    });
    </script>
</body>
</html>

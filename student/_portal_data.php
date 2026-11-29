<?php
/**
 * ============================================================
 * ERMIS - STUDENT PORTAL SHARED DATA
 * File: student/_portal_data.php
 * ============================================================
 *
 * This file provides shared Student Portal data:
 *
 * $student
 * $student_list_id
 * $current_ay
 * $current_sem
 * $section_name
 * $latest_enrollment
 * $enrollment_status
 *
 * IMPORTANT:
 * This version does NOT assume that
 * student_section_assignments exists.
 * ============================================================
 */

if (!defined('base_url')) {
    require_once __DIR__ . '/../config.php';
}

global $conn, $_settings;


/**
 * ============================================================
 * HELPER FUNCTIONS
 * ============================================================
 */

/**
 * Check if a database table exists.
 */
if (!function_exists('portal_table_exists')) {
    function portal_table_exists($conn, $table_name)
    {
        $table_name = $conn->real_escape_string($table_name);

        $query = $conn->query("
            SHOW TABLES LIKE '{$table_name}'
        ");

        return ($query && $query->num_rows > 0);
    }
}


/**
 * Check if a database column exists.
 */
if (!function_exists('portal_column_exists')) {
    function portal_column_exists($conn, $table_name, $column_name)
    {
        $table_name = $conn->real_escape_string($table_name);
        $column_name = $conn->real_escape_string($column_name);

        $query = $conn->query("
            SHOW COLUMNS FROM `{$table_name}`
            LIKE '{$column_name}'
        ");

        return ($query && $query->num_rows > 0);
    }
}


/**
 * ============================================================
 * VALIDATE STUDENT LOGIN
 * ============================================================
 */

$user_id = $_settings->userdata('id');
$login_type = $_settings->userdata('login_type');

if (!$user_id || (int)$login_type !== 5) {

    echo '<script>
        window.location.href = "' . base_url . 'admin/login.php";
    </script>';

    exit;
}


/**
 * ============================================================
 * GET STUDENT LIST ID
 * ============================================================
 */

$student_list_id = (int)$_settings->userdata('student_list_id');

if ($student_list_id <= 0) {

    echo '<script>
        window.location.href = "' . base_url . 'admin/login.php";
    </script>';

    exit;
}


/**
 * ============================================================
 * GET STUDENT INFORMATION
 * ============================================================
 */

$student = null;

$student_query = $conn->query("
    SELECT
        st.*,
        CONCAT(
            COALESCE(st.lastname, ''),
            ', ',
            COALESCE(st.firstname, '')
        ) AS student_name,

        CONCAT(
            COALESCE(st.firstname, ''),
            ' ',
            COALESCE(st.lastname, '')
        ) AS display_name

    FROM `student_list` st

    WHERE st.id = '{$student_list_id}'

    LIMIT 1
");


if ($student_query && $student_query->num_rows > 0) {

    $student = $student_query->fetch_assoc();
}


if (!$student) {

    echo '<script>
        window.location.href = "' . base_url . 'admin/login.php";
    </script>';

    exit;
}


/**
 * ============================================================
 * GET CURRENT ACADEMIC YEAR AND SEMESTER
 * ============================================================
 */

$current_ay = '';
$current_sem = '';

if (portal_table_exists($conn, 'acad_info')) {

    $acad_query = $conn->query("
        SELECT *
        FROM `acad_info`
        ORDER BY id DESC
        LIMIT 1
    ");

    if ($acad_query && $acad_query->num_rows > 0) {

        $acad = $acad_query->fetch_assoc();

        $current_ay = trim(
            (string)($acad['school_year'] ?? '')
        );

        $current_sem = trim(
            (string)($acad['semester'] ?? '')
        );
    }
}


/**
 * ============================================================
 * GET LATEST ENROLLMENT REQUEST
 * ============================================================
 */

$latest_enrollment = null;
$enrollment_status = 'No enrollment yet';

if (portal_table_exists($conn, 'enrollment_requests')) {

    /*
     * First attempt:
     * Get enrollment matching the current academic year
     * and semester IF those columns exist.
     */

    $has_academic_year =
        portal_column_exists(
            $conn,
            'enrollment_requests',
            'academic_year'
        );

    $has_school_year =
        portal_column_exists(
            $conn,
            'enrollment_requests',
            'school_year'
        );

    $has_semester =
        portal_column_exists(
            $conn,
            'enrollment_requests',
            'semester'
        );


    $conditions = [];

    $conditions[] = "student_id = '{$student_list_id}'";


    /*
     * Match current academic year if available.
     */
    if ($current_ay !== '') {

        $ay_escaped =
            $conn->real_escape_string($current_ay);

        if ($has_academic_year) {

            $conditions[] =
                "academic_year = '{$ay_escaped}'";

        } elseif ($has_school_year) {

            $conditions[] =
                "school_year = '{$ay_escaped}'";
        }
    }


    /*
     * Match current semester if available.
     */
    if ($current_sem !== '' && $has_semester) {

        $sem_escaped =
            $conn->real_escape_string($current_sem);

        $conditions[] =
            "semester = '{$sem_escaped}'";
    }


    $where_clause =
        implode(' AND ', $conditions);


    $latest_query = $conn->query("
        SELECT *
        FROM `enrollment_requests`
        WHERE {$where_clause}
        ORDER BY id DESC
        LIMIT 1
    ");


    /*
     * If there is no matching enrollment for the
     * current AY/semester, get the student's latest
     * enrollment record instead.
     */
    if (
        !$latest_query ||
        $latest_query->num_rows <= 0
    ) {

        $latest_query = $conn->query("
            SELECT *
            FROM `enrollment_requests`
            WHERE student_id = '{$student_list_id}'
            ORDER BY id DESC
            LIMIT 1
        ");
    }


    if (
        $latest_query &&
        $latest_query->num_rows > 0
    ) {

        $latest_enrollment =
            $latest_query->fetch_assoc();

        if (
            isset($latest_enrollment['status']) &&
            trim(
                (string)$latest_enrollment['status']
            ) !== ''
        ) {

            $enrollment_status =
                $latest_enrollment['status'];
        }
    }
}


/**
 * ============================================================
 * NORMALIZE ENROLLMENT STATUS
 * ============================================================
 */

if (
    $enrollment_status === null ||
    trim((string)$enrollment_status) === ''
) {

    $enrollment_status =
        'No enrollment yet';
}


/**
 * ============================================================
 * END OF STUDENT PORTAL SHARED DATA
 * ============================================================
 */
?>
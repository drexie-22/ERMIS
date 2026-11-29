<?php
// Step 1: Connect to the database
require_once __DIR__ . '/../initialize.php';
$servername = DB_SERVER;
$username = DB_USERNAME;
$password = DB_PASSWORD;
$dbname = DB_NAME;

$conn = new mysqli($servername, $username, $password, $dbname, DB_PORT);
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+08:00'");

// Check for connection error
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Step 2: Fetch students who are not in subjects_history
$check_table_sql = "SELECT sl.id as student_id, cl.id as course_id
                    FROM student_list sl
                    LEFT JOIN course_list cl ON sl.course = cl.name
                    WHERE sl.id NOT IN (SELECT student_id FROM subjects_history)";
$check_table_course = $conn->query($check_table_sql);

// can be changed depending on the situation

if ($check_table_course->num_rows > 0) {
    $i = 1;
    // Step 3: Fetch subjects for each student
    while ($row = $check_table_course->fetch_assoc()) {
        $student_id = $row['student_id'];
        $student_course = $row['course_id'];
     

        // Fetch subjects for the specific course
        $table1_sql = "SELECT sl.id as subject_list_id, sl.semester as subject_semester, sl.year_level as subject_year_level, sl.unit
                       FROM subject_list sl
                       INNER JOIN course_list cl ON sl.course_id = cl.id
                       WHERE sl.course_id = ?
                       ORDER BY sl.year_level ASC, sl.semester ASC, sl.id ASC";
        $stmt = $conn->prepare($table1_sql);
        $stmt->bind_param("i", $student_course); // Assuming $student_course is an integer (course_id)
        $stmt->execute();
        $table1_result = $stmt->get_result();

        if ($table1_result->num_rows > 0) {
            // Prepare the insert statement for subjects_history
            $insert_sql = "INSERT INTO subjects_history 
                (student_id, subject_code, semester, year_level, academic_year, 
                final_grade_1, final_grade_2, reenroll_1, reenroll_2, reenroll_3, reenroll_4,
                input_semester, input_academic_year, completion_1, completion_2, remarks, verification_status) 
                VALUES (?, ?, ?, ?, ?, '', '', '', '', '', '', ?, ?, '', '', '', 'pending')";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("iisssssss", $student_id, $subject_code, $semester, $year_level, $academic_school_year, $academic_school_year, $academic_school_year);
        
            $academicYear = 2024;
            $yrA;
            $yrB = "1st Year";

            // Loop through subjects and insert for each student
            while ($subject_row = $table1_result->fetch_assoc()) {

                $yrA = $subject_row['subject_year_level'];
                if($yrA != $yrB){
                    $academicYear++;
                    $yrB = $yrA;
                }

                $subject_code = $subject_row['subject_list_id'];  // Assuming subject code is the subject ID
                $semester = $subject_row['subject_semester'];
                $year_level = $subject_row['subject_year_level'];
                $academic_school_year = $academicYear . "-" . ($academicYear + 1);


                // Execute the insert statement for each subject
                if ($insert_stmt->execute()) {
                    echo $i++ . ". New record created successfully for student ID $student_id in subjects_history.<br>";
                } else {
                    echo "Error: " . $insert_stmt->error . "<br>";
                }
            }

            // Close the insert statement
            $insert_stmt->close();
        } else {
            echo "No subjects found for the course with ID $student_course to insert into subjects_history.<br>";
        }

        // Close the table1 statement
        $stmt->close();
    }
} else {
    echo "No students found in the student_list table.<br>";
}

echo "DONE!.<br>";

// Step 5: Close the connection
$conn->close();
?>

<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

include 'connect.php';

// Check database connection
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'insert') {
    // ✅ Auto-generate student ID (e.g., S25101400)
    $date = date('ymd'); // 25(year)10(month)14(day)
    $result = $conn->query("SELECT COUNT(*) AS total FROM student");
    $row = $result->fetch_assoc();
    $count = str_pad($row['total'] + 1, 2, '0', STR_PAD_LEFT); // 00, 01, 02...
    $student_id = "S" . $date . $count;

    $fname = trim($_POST['fname_student']);
    $lname = trim($_POST['lname_student']);
    $gender = trim($_POST['gender']);
    $age = (int) $_POST['age'];
    $course = trim($_POST['course']);
    $weeks = (int) $_POST['weeks'];
    $mode = isset($_POST['mode']) ? trim($_POST['mode']) : 'online';

    // Ensure `mode` column exists on `student` table
    try {
        $conn->query("ALTER TABLE student ADD COLUMN mode ENUM('online','offline') DEFAULT 'online'");
    } catch (mysqli_sql_exception $e) {
        // Column already exists, ignore
    }

    // Use escaping instead of prepared statements to avoid bind_param issues
    $student_id_esc = $conn->real_escape_string($student_id);
    $fname_esc = $conn->real_escape_string($fname);
    $lname_esc = $conn->real_escape_string($lname);
    $gender_esc = $conn->real_escape_string($gender);
    $course_esc = $conn->real_escape_string($course);
    $mode_esc = $conn->real_escape_string($mode);

    $sql = "INSERT INTO student (student_id, fname_student, lname_student, gender, age, course, weeks, mode)
            VALUES ('$student_id_esc', '$fname_esc', '$lname_esc', '$gender_esc', $age, '$course_esc', $weeks, '$mode_esc')";

    try {
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success", "message" => "✅ Student added successfully!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Failed to add student: " . $conn->error]);
        }
    } catch (mysqli_sql_exception $e) {
        error_log("INSERT error - gender: '" . $gender . "', age: " . $age . ", weeks: " . $weeks);
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }

    $stmt = null; // No need to close since not using prepared stmt
}

elseif ($action === 'update') {
    $student_id = $_POST['student_id'];
    $fname = $_POST['fname_student'];
    $lname = $_POST['lname_student'];
    $gender = $_POST['gender'];
    $age = (int) $_POST['age'];
    $course = $_POST['course'];
    $weeks = (int) $_POST['weeks'];
    $mode = isset($_POST['mode']) ? $_POST['mode'] : 'online';

    // Ensure `mode` column exists
    try {
        $conn->query("ALTER TABLE student ADD COLUMN mode ENUM('online','offline') DEFAULT 'online'");
    } catch (mysqli_sql_exception $e) {
        // Column already exists, ignore
    }

    // Use escaping instead of prepared statements to avoid bind_param issues
    $fname_esc = $conn->real_escape_string($fname);
    $lname_esc = $conn->real_escape_string($lname);
    $gender_esc = $conn->real_escape_string($gender);
    $course_esc = $conn->real_escape_string($course);
    $mode_esc = $conn->real_escape_string($mode);
    $student_id_esc = $conn->real_escape_string($student_id);

    $sql = "UPDATE student 
            SET fname_student='$fname_esc', lname_student='$lname_esc', gender='$gender_esc', age=$age, course='$course_esc', weeks=$weeks, mode='$mode_esc' 
            WHERE student_id='$student_id_esc'";

    try {
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success", "message" => "✅ Student updated successfully!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Update failed: " . $conn->error]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }
}

elseif ($action === 'delete') {
    $student_id = $_POST['student_id'];

    $student_id_esc = $conn->real_escape_string($student_id);
    $sql = "DELETE FROM student WHERE student_id = '$student_id_esc'";

    try {
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success", "message" => "🗑️ Student deleted successfully!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Failed to delete student."]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }
}

else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}

$conn->close();
?>

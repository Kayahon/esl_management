<?php
include 'connect.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'insert') {
    // ✅ Auto-generate student ID (e.g., S25101400)
    $date = date('ymd'); // 25(year)10(month)14(day)
    $result = $conn->query("SELECT COUNT(*) AS total FROM student");
    $row = $result->fetch_assoc();
    $count = str_pad($row['total'] + 1, 2, '0', STR_PAD_LEFT); // 00, 01, 02...
    $student_id = "S" . $date . $count;

    $fname = $_POST['fname_student'];
    $lname = $_POST['lname_student'];
    $gender = $_POST['gender'];
    $age = (int) $_POST['age'];
    $course = $_POST['course'];
    $weeks = (int) $_POST['weeks'];
    $mode = isset($_POST['mode']) ? $_POST['mode'] : 'online';

    // Ensure `mode` column exists on `student` table
    $conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS mode ENUM('online','offline') DEFAULT 'online'");

    $stmt = $conn->prepare("INSERT INTO student (student_id, fname_student, lname_student, gender, age, course, weeks, mode)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisiss", $student_id, $fname, $lname, $gender, $age, $course, $weeks, $mode);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student added successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Failed to add student: " . $stmt->error]);
    }

    $stmt->close();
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
    $conn->query("ALTER TABLE student ADD COLUMN IF NOT EXISTS mode ENUM('online','offline') DEFAULT 'online'");

    $stmt = $conn->prepare("UPDATE student 
        SET fname_student=?, lname_student=?, gender=?, age=?, course=?, weeks=?, mode=? 
        WHERE student_id=?");
    $stmt->bind_param("sssissss", $fname, $lname, $gender, $age, $course, $weeks, $mode, $student_id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Update failed: " . $stmt->error]);
    }

    $stmt->close();
}

elseif ($action === 'delete') {
    $student_id = $_POST['student_id'];

    $stmt = $conn->prepare("DELETE FROM student WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "🗑️ Student deleted successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Failed to delete student."]);
    }

    $stmt->close();
}

$conn->close();
?>

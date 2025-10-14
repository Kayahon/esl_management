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

    $stmt = $conn->prepare("INSERT INTO student (student_id, fname_student, lname_student, gender, age, course, weeks)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisis", $student_id, $fname, $lname, $gender, $age, $course, $weeks);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student added successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Failed to add student."]);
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

    $stmt = $conn->prepare("UPDATE student 
        SET fname_student=?, lname_student=?, gender=?, age=?, course=?, weeks=? 
        WHERE student_id=?");
    $stmt->bind_param("sssisss", $fname, $lname, $gender, $age, $course, $weeks, $student_id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Update failed."]);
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

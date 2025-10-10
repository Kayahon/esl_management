<?php
include 'connect.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'delete') {
    $student_id = (int) $_POST['student_id'];
    $conn->query("DELETE FROM student WHERE student_id = $student_id");
    echo json_encode(["status" => "success", "message" => "🗑️ Student deleted successfully!"]);
}

elseif ($action === 'update') {
    $student_id = (int) $_POST['student_id'];
    $fname = $_POST['fname_student'];
    $lname = $_POST['lname_student'];
    $gender = $_POST['gender'];
    $age = (int) $_POST['age'];
    $course = $_POST['course'];
    $weeks = (int) $_POST['weeks'];

    $stmt = $conn->prepare("UPDATE student SET fname_student=?, lname_student=?, gender=?, age=?, course=?, weeks=? WHERE student_id=?");
    $stmt->bind_param("sssissi", $fname, $lname, $gender, $age, $course, $weeks, $student_id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Update failed."]);
    }

    $stmt->close();
}
$conn->close();
?>

<?php
include 'connect.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'insert') {
    include 'form-student.php';
    exit;
}

if ($action === 'update') {
    $id = $_POST['student_id'];
    $fname = $_POST['fname_student'];
    $lname = $_POST['lname_student'];
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $course = $_POST['course'];
    $weeks = $_POST['weeks'];

    $stmt = $conn->prepare("UPDATE student SET fname_student=?, lname_student=?, gender=?, age=?, course=?, weeks=? WHERE student_id=?");
    $stmt->bind_param("sssissi", $fname, $lname, $gender, $age, $course, $weeks, $id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Student updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Update failed."]);
    }
    $stmt->close();

} elseif ($action === 'delete') {
    $id = $_POST['student_id'];
    $stmt = $conn->prepare("DELETE FROM student WHERE student_id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "🗑️ Student deleted successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Delete failed."]);
    }
    $stmt->close();
}

$conn->close();
?>

<?php
include 'connect.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? 'insert';

if ($action === 'insert') {
    $stmt = $conn->prepare("INSERT INTO student (fname_student, lname_student, gender, age, course, weeks) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisi", $_POST['fname_student'], $_POST['lname_student'], $_POST['gender'], $_POST['age'], $_POST['course'], $_POST['weeks']);
    $stmt->execute();
    echo json_encode(["status" => "success", "message" => "Student added successfully"]);
}

elseif ($action === 'update') {
    $stmt = $conn->prepare("UPDATE student SET fname_student=?, lname_student=?, gender=?, age=?, course=?, weeks=? WHERE student_id=?");
    $stmt->bind_param("sssisii", $_POST['fname_student'], $_POST['lname_student'], $_POST['gender'], $_POST['age'], $_POST['course'], $_POST['weeks'], $_POST['student_id']);
    $stmt->execute();
    echo json_encode(["status" => "success", "message" => "Student updated successfully"]);
}

elseif ($action === 'delete') {
    $stmt = $conn->prepare("DELETE FROM student WHERE student_id=?");
    $stmt->bind_param("i", $_POST['student_id']);
    $stmt->execute();
    echo json_encode(["status" => "success", "message" => "Student deleted successfully"]);
}

$conn->close();
?>

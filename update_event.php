<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');
include 'connect.php';

// Check if database connection failed
if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => mysqli_connect_error()
    ]);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data || empty($data['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit;
}

$id = (int)$data['id'];
$studentId = isset($data['studentId']) ? $conn->real_escape_string($data['studentId']) : '';
$startTime = isset($data['startTime']) ? $data['startTime'] : '';
$endTime = isset($data['endTime']) ? $data['endTime'] : '';
$classType = isset($data['classType']) ? $conn->real_escape_string($data['classType']) : '';
$subject = isset($data['subject']) ? $conn->real_escape_string($data['subject']) : '';
$teacherId = isset($data['teacherId']) ? $conn->real_escape_string($data['teacherId']) : '';
$notes = isset($data['notes']) ? $conn->real_escape_string($data['notes']) : '';

if (!$startTime || !$endTime) {
    echo json_encode(['success' => false, 'message' => 'Missing time']);
    exit;
}

// Get the existing row to know what date to use
$existing = $conn->query("SELECT `start` FROM schedules WHERE id = $id LIMIT 1");
if (!$existing || $existing->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Schedule not found']);
    exit;
}
$row = $existing->fetch_assoc();
$existingDate = date('Y-m-d', strtotime($row['start']));

// Create new start and end times using the existing date
$startDt = DateTime::createFromFormat('Y-m-d H:i', $existingDate . ' ' . $startTime);
$endDt = DateTime::createFromFormat('Y-m-d H:i', $existingDate . ' ' . $endTime);
if (!$startDt || !$endDt) {
    echo json_encode(['success' => false, 'message' => 'Invalid time format']);
    exit;
}

$s = $startDt->format('Y-m-d H:i:s');
$e = $endDt->format('Y-m-d H:i:s');

// lookup student and teacher names
$studentName = '';
if ($studentId) {
    $res = $conn->query("SELECT CONCAT(fname_student,' ',lname_student) AS name FROM student WHERE student_id = '" . $conn->real_escape_string($studentId) . "' LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) $studentName = $conn->real_escape_string($row['name']);
}
$teacherName = '';
if ($teacherId) {
    $res = $conn->query("SELECT CONCAT(fname_teacher,' ',lname_teacher) AS name FROM teacher WHERE teacher_id = '" . $conn->real_escape_string($teacherId) . "' LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) $teacherName = $conn->real_escape_string($row['name']);
}

$sql = "UPDATE schedules SET student_id = ?, student_name = ?, class_type = ?, subject = ?, teacher_id = ?, teacher = ?, notes = ?, `start` = ?, `end` = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB prepare failed: ' . $conn->error]);
    exit;
}
$stmt->bind_param('sssssssssi', $studentId, $studentName, $classType, $subject, $teacherId, $teacherName, $notes, $s, $e, $id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . $conn->error]);
}
exit;

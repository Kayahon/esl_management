<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');
include 'connect.php';

$student_id = isset($_GET['student_id']) ? $conn->real_escape_string($_GET['student_id']) : '';
if (!$student_id) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT id, subject, class_type, teacher, `start`, `end`, notes FROM schedules WHERE student_id = '" . $student_id . "' ORDER BY `start` ASC";
$res = $conn->query($sql);
$out = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $out[] = $row;
    }
}

echo json_encode($out);
exit;

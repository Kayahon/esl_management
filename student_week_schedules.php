<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');
include 'connect.php';

$start = isset($_GET['start']) ? $_GET['start'] : '';
$end = isset($_GET['end']) ? $_GET['end'] : '';

if (!$start || !$end) {
    echo json_encode([]);
    exit;
}

// Query schedules within date range, ordered by student and date
$sql = "SELECT s.id, s.student_id, s.student_name, s.subject, s.class_type, s.teacher, s.notes, s.start, s.end
FROM schedules s
WHERE DATE(s.start) >= '" . $conn->real_escape_string($start) . "' 
  AND DATE(s.start) <= '" . $conn->real_escape_string($end) . "'
ORDER BY s.student_name ASC, s.start ASC";

$res = $conn->query($sql);
$out = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $out[] = $row;
    }
}

echo json_encode($out);
exit;

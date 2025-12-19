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

$id = $data['id'];
// Only allow numeric ids for safety; group ids should not be deletable here
if (!is_numeric($id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid id']);
    exit;
}

$id = (int)$id;
// Support optional scope: 'single' (default) or 'week'
$scope = isset($data['scope']) ? $data['scope'] : 'single';

// Fetch the row to inspect is_regular and start date
$q = $conn->prepare("SELECT student_id, `start`, is_regular FROM schedules WHERE id = ? LIMIT 1");
if (!$q) { echo json_encode(['success'=>false,'message'=>'DB prepare failed']); exit; }
$q->bind_param('i', $id);
$q->execute();
$res = $q->get_result();
if (!$res || $res->num_rows === 0) { echo json_encode(['success'=>false,'message'=>'Schedule not found']); exit; }
$row = $res->fetch_assoc();
$q->close();

if ($scope === 'week' && (int)$row['is_regular'] === 1) {
    // delete all entries for this student in the same week and same time
    $dt = new DateTime($row['start']);
    $dow = (int)$dt->format('N');
    $monday = clone $dt; $monday->modify('-' . ($dow - 1) . ' days');
    $sMon = $monday->format('Y-m-d');
    $sSun = $monday->modify('+6 days')->format('Y-m-d');
    $timeOnly = (new DateTime($row['start']))->format('H:i:s');

    $del = $conn->prepare("DELETE FROM schedules WHERE student_id = ? AND DATE(`start`) BETWEEN ? AND ? AND TIME(`start`) = ? AND is_regular = 1");
    if (!$del) { echo json_encode(['success'=>false,'message'=>'DB prepare failed']); exit; }
    $del->bind_param('ssss', $row['student_id'], $sMon, $sSun, $timeOnly);
    $ok = $del->execute();
    $del->close();
    if ($ok) echo json_encode(['success'=>true, 'deleted_scope'=>'week']);
    else echo json_encode(['success'=>false,'message'=>$conn->error]);
    exit;
} else {
    // single delete
    $stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
    if (!$stmt) { echo json_encode(['success' => false, 'message' => 'DB prepare failed']); exit; }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) echo json_encode(['success' => true, 'deleted_scope'=>'single']);
    else echo json_encode(['success' => false, 'message' => $conn->error]);
    exit;
}

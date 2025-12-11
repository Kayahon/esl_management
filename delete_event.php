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
$stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB prepare failed']);
    exit;
}
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => $conn->error]);
exit;

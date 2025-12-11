<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Test payload
$payload = [
    'studentId' => 'STU001',
    'classType' => '1:1',
    'startTime' => '07:00',
    'endTime' => '08:00',
    'subject' => 'Test Subject',
    'teacherId' => 'TCH001',
    'notes' => 'Test notes',
    'scheduleType' => 'regular',
    'days' => ['1', '2', '3', '4', '5']
];

// Simulate the save_event.php request
$_REQUEST = $payload;
$_SERVER['REQUEST_METHOD'] = 'POST';

// Set up php://input for json_decode
$GLOBALS['HTTP_RAW_POST_DATA'] = json_encode($payload);

// Include and run the save logic
include 'connect.php';

$raw = file_get_contents('php://input');
if (!$raw) {
    $raw = json_encode($payload);
}

$data = json_decode($raw, true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Test payload received', 'payload' => $data]);
?>

<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);  // Don't display errors to output - they'll corrupt JSON
ini_set('log_errors', 1);  // Log to php_errors.log instead
header('Content-Type: application/json');

// Capture fatal errors before they corrupt the response
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_end_clean();
        $fn = __DIR__ . DIRECTORY_SEPARATOR . 'save_event_debug.log';
        $entry = "--- " . date('Y-m-d H:i:s') . " --- FATAL ERROR\n" . print_r($error, true) . "\n\n";
        @file_put_contents($fn, $entry, FILE_APPEND);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Fatal error: ' . $error['message'],
            'type' => $error['type'],
            'file' => $error['file'],
            'line' => $error['line']
        ]);
    }
});

include 'connect.php';

// Check if database connection failed
if (!$conn) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed',
        'error' => mysqli_connect_error()
    ]);
    exit;
}

// Start output buffering to prevent accidental HTML/whitespace breaking JSON
ob_start();

// Simple debug logger for local troubleshooting
function save_event_log($label, $data) {
    $fn = __DIR__ . DIRECTORY_SEPARATOR . 'save_event_debug.log';
    $entry = "--- " . date('Y-m-d H:i:s') . " --- " . $label . "\n" . print_r($data, true) . "\n\n";
    @file_put_contents($fn, $entry, FILE_APPEND);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) {
    $buf = ob_get_clean();
    save_event_log('Invalid JSON request', ['raw' => $raw, 'json_error' => json_last_error_msg(), 'buffer' => $buf]);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON',
        'error' => json_last_error_msg(),
        'raw' => $raw,
        'buffer' => substr($buf, 0, 2000)
    ]);
    exit;
}

$studentId = isset($data['studentId']) ? $conn->real_escape_string($data['studentId']) : '';
$classType = isset($data['classType']) ? $conn->real_escape_string($data['classType']) : '';
$startTime = isset($data['startTime']) ? $data['startTime'] : '';
$endTime = isset($data['endTime']) ? $data['endTime'] : '';
$subject = isset($data['subject']) ? $conn->real_escape_string($data['subject']) : '';
$teacherId = isset($data['teacherId']) ? $conn->real_escape_string($data['teacherId']) : '';
$notes = isset($data['notes']) ? $conn->real_escape_string($data['notes']) : '';
$scheduleType = isset($data['scheduleType']) ? $data['scheduleType'] : 'regular';
$days = isset($data['days']) && is_array($data['days']) ? $data['days'] : [];

if (!$studentId || !$startTime || !$endTime) {
    $buf = ob_get_clean();
    save_event_log('Missing required fields', ['payload' => $data, 'buffer' => $buf]);
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields',
        'studentId' => $studentId,
        'startTime' => $startTime,
        'endTime' => $endTime,
        'data' => $data,
        'buffer' => substr($buf, 0, 2000)
    ]);
    exit;
}

// Lookup student name for storing
$studentName = '';
// Lookup student name and mode from student table
$res = $conn->query("SELECT CONCAT(fname_student,' ',lname_student) AS name, IFNULL(mode,'online') AS mode FROM student WHERE student_id = '" . $conn->real_escape_string($studentId) . "' LIMIT 1");
if ($res && $row = $res->fetch_assoc()) $studentName = $conn->real_escape_string($row['name']);

// Optionally lookup teacher name
$teacherName = '';
if ($teacherId) {
    $res = $conn->query("SELECT CONCAT(fname_teacher,' ',lname_teacher) AS name FROM teacher WHERE teacher_id = '" . $conn->real_escape_string($teacherId) . "' LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) $teacherName = $conn->real_escape_string($row['name']);
}

// Ensure schedules table exists (student_id and teacher_id stored as strings to match student/teacher tables)
$createSql = "CREATE TABLE IF NOT EXISTS schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(32) DEFAULT NULL,
    student_name VARCHAR(255) DEFAULT NULL,
    teacher_id VARCHAR(32) DEFAULT NULL,
    teacher VARCHAR(255) DEFAULT NULL,
    subject VARCHAR(255) DEFAULT NULL,
    class_type VARCHAR(64) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_regular TINYINT(1) NOT NULL DEFAULT 1,
    day_of_week TINYINT UNSIGNED DEFAULT NULL,
    `start` DATETIME DEFAULT NULL,
    `end` DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if (!$conn->query($createSql)) {
    $buf = ob_get_clean();
    save_event_log('Create table failed', ['sql' => $createSql, 'error' => $conn->error, 'buffer' => $buf]);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create schedules table',
        'sql' => $createSql,
        'error' => $conn->error,
        'buffer' => substr($buf, 0, 2000)
    ]);
    exit;
}

// Attempt schema migration: ensure student_id and teacher_id are string types
@$conn->query("ALTER TABLE schedules MODIFY COLUMN student_id VARCHAR(32) NULL");
@$conn->query("ALTER TABLE schedules MODIFY COLUMN teacher_id VARCHAR(32) NULL");
@$conn->query("ALTER TABLE schedules DROP COLUMN IF EXISTS student_mode");

$stmt = $conn->prepare("INSERT INTO schedules (student_id, student_name, teacher_id, teacher, subject, class_type, notes, is_regular, day_of_week, `start`, `end`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
if (!$stmt) {
    $buf = ob_get_clean();
    save_event_log('Prepare failed', ['error' => $conn->error, 'buffer' => $buf]);
    echo json_encode([
        'success' => false,
        'message' => 'DB prepare failed',
        'error' => $conn->error,
        'sql' => "INSERT INTO schedules (student_id, student_name, teacher_id, teacher, subject, class_type, notes, is_regular, day_of_week, `start`, `end`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        'buffer' => substr($buf,0,2000)
    ]);
    exit;
}

// Determine which weekdays to insert: regular => Mon-Fri (1..5), irregular => use provided days
$weekdays = [];
if ($scheduleType === 'regular') {
    $weekdays = [1,2,3,4,5];
} else {
    // ensure ints between 1..5
    foreach ($days as $dval) {
        $iv = intval($dval);
        if ($iv >=1 && $iv <=5) $weekdays[] = $iv;
    }
    if (empty($weekdays)) {
        $buf = ob_get_clean();
        save_event_log('No valid days selected', ['payload' => $data, 'buffer' => $buf]);
        echo json_encode(['success' => false, 'message' => 'No valid days selected for irregular schedule', 'buffer' => substr($buf,0,2000)]);
        exit;
    }
}

// Calculate Monday of the current week
$today = new DateTime();
$dow = (int)$today->format('N'); // 1 (Mon) - 7 (Sun)
$monday = clone $today;
$monday->modify('-' . ($dow - 1) . ' days');

foreach ($weekdays as $dayOfWeek) {
    $d = clone $monday;
    $d->modify('+' . ($dayOfWeek - 1) . ' days');
    
    // Parse startTime and endTime (format: HH:MM)
    $startDt = DateTime::createFromFormat('Y-m-d H:i', $d->format('Y-m-d') . ' ' . $startTime);
    $endDt = DateTime::createFromFormat('Y-m-d H:i', $d->format('Y-m-d') . ' ' . $endTime);
    
    if (!$startDt || !$endDt) {
        $buf = ob_get_clean();
        save_event_log('Invalid time format', ['startTime'=>$startTime,'endTime'=>$endTime,'date'=>$d->format('Y-m-d'),'buffer'=>$buf]);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid time format. Expected HH:MM (e.g., 07:00)',
            'startDt' => $startDt,
            'endDt' => $endDt,
            'startTime' => $startTime,
            'endTime' => $endTime,
            'date' => $d->format('Y-m-d'),
            'buffer' => substr($buf,0,2000)
        ]);
        $stmt->close();
        exit;
    }
    
    $s = $startDt->format('Y-m-d H:i:s');
    $e = $endDt->format('Y-m-d H:i:s');
    $dayNum = $dayOfWeek; // day_of_week (1-5)
    $isReg = ($scheduleType === 'regular') ? 1 : 0;
    
    // Reset statement binding before rebinding with new variable values
    $stmt->reset();
    $stmt->bind_param('sssssssiiss', $studentId, $studentName, $teacherId, $teacherName, $subject, $classType, $notes, $isReg, $dayNum, $s, $e);
    $ok = $stmt->execute();
    if (!$ok) {
        $buf = ob_get_clean();
        save_event_log('Execute failed', ['error'=>$stmt->error,'params'=>[$studentId,$studentName,$teacherId,$teacherName,$subject,$classType,$notes,$isReg,$dayNum,$s,$e],'buffer'=>$buf]);
        echo json_encode([
            'success' => false,
            'message' => 'Execute failed',
            'error' => $stmt->error,
            'params' => [
                $studentId, $studentName, $teacherId, $teacherName, $subject, $classType, $notes, $isReg, $dayNum, $s, $e
            ],
            'buffer' => substr($buf,0,2000)
        ]);
        $stmt->close();
        exit;
    }
}

$stmt->close();

$buf = ob_get_clean();
save_event_log('Save success', ['payload'=>$data, 'buffer'=>$buf]);
echo json_encode(['success' => true]);
exit;

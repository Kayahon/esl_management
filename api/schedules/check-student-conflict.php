<?php
// API endpoint to check for student scheduling conflicts
// Returns conflict status for a specific student, date, and time

// Set JSON headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validate required parameters
$student_id = isset($_GET['student_id']) ? trim($_GET['student_id']) : '';
$date = isset($_GET['date']) ? trim($_GET['date']) : '';
$time = isset($_GET['time']) ? trim($_GET['time']) : '';
$current_event_id = isset($_GET['event_id']) ? trim($_GET['event_id']) : '';

if (empty($student_id) || empty($date) || empty($time)) {
    echo json_encode(['error' => 'Missing required parameters: student_id, date, time']);
    http_response_code(400);
    exit;
}

// Include database connection
include_once '../../connect.php';

try {
    // Check for existing schedules at the same time for the student
    // Format: date is YYYY-MM-DD, time is HH:00 (e.g., "09:00")

    $sql = "SELECT s.id,
                   CONCAT(t.fname_teacher, ' ', t.lname_teacher) AS teacher_name,
                   s.start
            FROM schedules s
            INNER JOIN teacher t ON s.teacher_id = t.teacher_id
            WHERE s.student_id = ?
              AND DATE(s.start) = ?
              AND HOUR(s.start) = HOUR(?)";

    // Add exclusion for current event if editing
    if (!empty($current_event_id)) {
        $sql .= " AND s.id != ?";
    }

    $sql .= " LIMIT 1"; // Only need to know if conflict exists

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    // Create datetime for hour comparison
    $checkDatetime = $date . ' ' . $time . ':00';

    if (!empty($current_event_id)) {
        $stmt->bind_param('sisi', $student_id, $date, $checkDatetime, $current_event_id);
    } else {
        $stmt->bind_param('sis', $student_id, $date, $checkDatetime);
    }

    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Conflict found
        $conflict = $result->fetch_assoc();
        echo json_encode([
            'conflict' => true,
            'teacher_name' => $conflict['teacher_name']
        ]);
    } else {
        // No conflict
        echo json_encode([
            'conflict' => false
        ]);
    }

    $stmt->close();
    $conn->close();
    http_response_code(200);

} catch (Exception $e) {
    error_log('Student conflict check error: ' . $e->getMessage());
    echo json_encode(['error' => 'Student conflict check failed']);
    http_response_code(500);
}
?></content>
<parameter name="filePath">/Applications/XAMPP/xamppfiles/htdocs/esl_management/api/schedules/check-student-conflict.php
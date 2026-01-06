<?php
// API endpoint to check for teacher scheduling conflicts
// Returns conflict status for a specific teacher, date, and time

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
$teacher_id = isset($_GET['teacher_id']) ? trim($_GET['teacher_id']) : '';
$date = isset($_GET['date']) ? trim($_GET['date']) : '';
$time = isset($_GET['time']) ? trim($_GET['time']) : '';
$current_event_id = isset($_GET['event_id']) ? trim($_GET['event_id']) : '';

if (empty($teacher_id) || empty($date) || empty($time)) {
    echo json_encode(['error' => 'Missing required parameters: teacher_id, date, time']);
    http_response_code(400);
    exit;
}

// Include database connection
include_once '../../connect.php';

try {
    // Check for existing schedules at the same time for the teacher
    // Format: date is YYYY-MM-DD, time is HH:00 (e.g., "09:00")
    $searchDate = $date . '%'; // Will match all times on this date
    
    $sql = "SELECT s.schedule_id, 
                   CONCAT(st.fname_student, ' ', st.lname_student) AS student_name,
                   s.start_time
            FROM schedules s
            INNER JOIN student st ON s.student_id = st.student_id
            WHERE s.teacher_id = ?
              AND s.start_time LIKE ?
              AND HOUR(s.start_time) = HOUR(?)";
    
    // Add exclusion for current event if editing
    if (!empty($current_event_id)) {
        $sql .= " AND s.schedule_id != ?";
    }
    
    $sql .= " LIMIT 1"; // Only need to know if conflict exists
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    // Create datetime for hour comparison
    $checkDatetime = $date . ' ' . $time . ':00';
    
    if (!empty($current_event_id)) {
        $stmt->bind_param('issi', $teacher_id, $searchDate, $checkDatetime, $current_event_id);
    } else {
        $stmt->bind_param('iss', $teacher_id, $searchDate, $checkDatetime);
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
            'student_name' => $conflict['student_name']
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
    error_log('Conflict check error: ' . $e->getMessage());
    echo json_encode(['error' => 'Conflict check failed']);
    http_response_code(500);
}
?>

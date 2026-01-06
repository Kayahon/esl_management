<?php
// API endpoint for student autocomplete search
// GET /api/students/search?q=search_query
// Returns: [{ id: student_id, full_name: "First Last" }, ...]

header('Content-Type: application/json');

// Enable CORS for local development
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Require at least 2 characters in query
if (!isset($_GET['q']) || strlen(trim($_GET['q'])) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Query must be at least 2 characters']);
    exit;
}

try {
    include_once '../../connect.php';
    
    $query = trim($_GET['q']);
    $query = '%' . $query . '%'; // For LIKE search
    
    // Search students by first name, last name, or combination
    $sql = "SELECT student_id AS id, 
                   CONCAT(fname_student, ' ', lname_student) AS full_name
            FROM student
            WHERE fname_student LIKE ? 
               OR lname_student LIKE ?
               OR CONCAT(fname_student, ' ', lname_student) LIKE ?
            ORDER BY fname_student, lname_student
            LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    // Bind parameters (3 times for each LIKE clause)
    $stmt->bind_param('sss', $query, $query, $query);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $students = [];
    
    while ($row = $result->fetch_assoc()) {
        $students[] = [
            'id' => $row['id'],
            'full_name' => $row['full_name']
        ];
    }
    
    $stmt->close();
    
    // Return results as JSON
    echo json_encode($students);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>

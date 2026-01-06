<?php
// API endpoint for teacher autocomplete search
// Returns max 10 teachers matching the search query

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

// Validate query parameter
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['error' => 'Query must be at least 2 characters']);
    http_response_code(400);
    exit;
}

// Include database connection
include_once '../../connect.php';

try {
    // Search teachers by first name, last name, or full name (partial match)
    $searchTerm = '%' . $query . '%';
    
    $sql = "SELECT teacher_id, 
                   CONCAT(fname_teacher, ' ', lname_teacher) AS full_name 
            FROM teacher 
            WHERE fname_teacher LIKE ? 
               OR lname_teacher LIKE ? 
               OR CONCAT(fname_teacher, ' ', lname_teacher) LIKE ?
            ORDER BY fname_teacher, lname_teacher
            LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param('sss', $searchTerm, $searchTerm, $searchTerm);
    
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $teachers = [];
    
    while ($row = $result->fetch_assoc()) {
        $teachers[] = [
            'id' => $row['teacher_id'],
            'full_name' => $row['full_name']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode($teachers);
    http_response_code(200);
    
} catch (Exception $e) {
    error_log('Teacher search error: ' . $e->getMessage());
    echo json_encode(['error' => 'Search failed']);
    http_response_code(500);
}
?>

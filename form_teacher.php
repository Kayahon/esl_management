<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

include 'connect.php';

// Check database connection
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Ensure teacher table exists with all required columns
$createTableSQL = "CREATE TABLE IF NOT EXISTS teacher (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_id VARCHAR(32) NOT NULL UNIQUE,
    fname_teacher VARCHAR(100) NOT NULL,
    lname_teacher VARCHAR(100) NOT NULL,
    gender ENUM('Male','Female','Other') DEFAULT NULL,
    educational_level VARCHAR(150) DEFAULT NULL,
    age TINYINT UNSIGNED DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    contact_number VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!$conn->query($createTableSQL)) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to create teacher table: ' . $conn->error]);
    exit;
}

// Add missing columns if they don't exist (for existing tables)
$columns = [
    "gender ENUM('Male','Female','Other') DEFAULT NULL",
    "educational_level VARCHAR(150) DEFAULT NULL",
    "age TINYINT UNSIGNED DEFAULT NULL",
    "email VARCHAR(150) DEFAULT NULL",
    "contact_number VARCHAR(20) DEFAULT NULL"
];

foreach ($columns as $column) {
    try {
        $conn->query("ALTER TABLE teacher ADD COLUMN $column");
    } catch (mysqli_sql_exception $e) {
        // Column already exists, ignore
    }
}

$action = $_POST['action'] ?? '';

if ($action === 'insert') {
    // Generate teacher_id = T + YYMMDD + random(100-999)
    $prefix = "T";
    $datePart = date("ymd"); // e.g. 251214 for 2025-12-14
    $unique = false;

    // Keep generating until we get a unique ID
    do {
        $randomNum = rand(100, 999);
        $teacher_id = $prefix . $datePart . $randomNum;

        $check = $conn->prepare("SELECT teacher_id FROM teacher WHERE teacher_id = ?");
        $check->bind_param("s", $teacher_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            $unique = true;
        }
        $check->close();
    } while (!$unique);

    // Insert teacher using escaping to avoid prepared statement bind_param issues
    $fname = $conn->real_escape_string($_POST['fname_teacher']);
    $lname = $conn->real_escape_string($_POST['lname_teacher']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $educational_level = $conn->real_escape_string($_POST['educational_level']);
    $age = (int) $_POST['age'];
    $email = $conn->real_escape_string($_POST['email']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);

    $sql = "INSERT INTO teacher 
        (teacher_id, fname_teacher, lname_teacher, gender, educational_level, age, email, contact_number, created_at)
        VALUES ('$teacher_id', '$fname', '$lname', '$gender', '$educational_level', $age, '$email', '$contact_number', NOW())";

    try {
        if ($conn->query($sql)) {
            echo json_encode([
                "status" => "success",
                "message" => "✅ Teacher added successfully!",
                "teacher_id" => $teacher_id
            ]);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "❌ Failed to add teacher: " . $conn->error
            ]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }
}

elseif ($action === 'update') {
    // Update teacher using escaping to avoid prepared statement bind_param issues
    $fname = $conn->real_escape_string($_POST['fname_teacher']);
    $lname = $conn->real_escape_string($_POST['lname_teacher']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $educational_level = $conn->real_escape_string($_POST['educational_level']);
    $age = (int) $_POST['age'];
    $email = $conn->real_escape_string($_POST['email']);
    $contact_number = $conn->real_escape_string($_POST['contact_number']);
    $teacher_id = $conn->real_escape_string($_POST['teacher_id']);

    $sql = "UPDATE teacher 
        SET fname_teacher='$fname', lname_teacher='$lname', gender='$gender', educational_level='$educational_level', age=$age, email='$email', contact_number='$contact_number' 
        WHERE teacher_id='$teacher_id'";

    try {
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success", "message" => "✅ Teacher updated successfully!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Failed to update teacher: " . $conn->error]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }
}

elseif ($action === 'delete') {
    $teacher_id = $conn->real_escape_string($_POST['teacher_id']);
    $sql = "DELETE FROM teacher WHERE teacher_id='$teacher_id'";

    try {
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success", "message" => "🗑️ Teacher deleted successfully!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "❌ Failed to delete teacher: " . $conn->error]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode(["status" => "error", "message" => "❌ Database error: " . $e->getMessage()]);
    }
}

else {
    echo json_encode(["status" => "error", "message" => "Invalid action"]);
}

$conn->close();
?>

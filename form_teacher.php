<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'connect.php';
header('Content-Type: application/json');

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
@$conn->query("ALTER TABLE teacher ADD COLUMN gender ENUM('Male','Female','Other') DEFAULT NULL");
@$conn->query("ALTER TABLE teacher ADD COLUMN educational_level VARCHAR(150) DEFAULT NULL");
@$conn->query("ALTER TABLE teacher ADD COLUMN age TINYINT UNSIGNED DEFAULT NULL");
@$conn->query("ALTER TABLE teacher ADD COLUMN email VARCHAR(150) DEFAULT NULL");
@$conn->query("ALTER TABLE teacher ADD COLUMN contact_number VARCHAR(20) DEFAULT NULL");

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

    // Insert teacher
    $stmt = $conn->prepare("INSERT INTO teacher 
        (teacher_id, fname_teacher, lname_teacher, gender, educational_level, age, email, contact_number, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param(
        "ssssisss",
        $teacher_id,
        $_POST['fname_teacher'],
        $_POST['lname_teacher'],
        $_POST['gender'],
        $_POST['educational_level'],
        $_POST['age'],
        $_POST['email'],
        $_POST['contact_number']
    );

    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "✅ Teacher added successfully!",
            "teacher_id" => $teacher_id
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "❌ Failed to add teacher: " . $stmt->error
        ]);
    }

    $stmt->close();
}

elseif ($action === 'update') {
    $stmt = $conn->prepare("UPDATE teacher 
        SET fname_teacher=?, lname_teacher=?, gender=?, educational_level=?, age=?, email=?, contact_number=? 
        WHERE teacher_id=?");

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }

    $stmt->bind_param(
        "ssssisss",
        $_POST['fname_teacher'],
        $_POST['lname_teacher'],
        $_POST['gender'],
        $_POST['educational_level'],
        $_POST['age'],
        $_POST['email'],
        $_POST['contact_number'],
        $_POST['teacher_id']
    );

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "✅ Teacher updated successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Failed to update teacher: " . $stmt->error]);
    }

    $stmt->close();
}

elseif ($action === 'delete') {
    $stmt = $conn->prepare("DELETE FROM teacher WHERE teacher_id=?");
    $stmt->bind_param("s", $_POST['teacher_id']);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "🗑️ Teacher deleted successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "❌ Failed to delete teacher: " . $stmt->error]);
    }

    $stmt->close();
}

$conn->close();
?>

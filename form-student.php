<?php
include 'connect.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fname_student = $_POST['fname_student'];
    $lname_student = $_POST['lname_student'];
    $gender = $_POST['gender'];
    $age = (int) $_POST['age'];
    $course = $_POST['course'];
    $weeks = (int) $_POST['weeks'];

    $stmt = $conn->prepare("INSERT INTO student (fname_student, lname_student, gender, age, course, weeks) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisi", $fname_student, $lname_student, $gender, $age, $course, $weeks);

    if ($stmt->execute()) {
        echo "<script>
                alert('✅ Student added successfully!');
                window.location.href = 'inc.student.php';
              </script>";
    } else {
        echo "<p style='color:red;'>❌ Error: " . $stmt->error . "</p>";
    }

    $stmt->close();
    $conn->close();
}
?>

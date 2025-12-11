<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "esl_management";

$conn = @mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    // For AJAX endpoints, log error and return JSON; for HTML pages, die with message
    $error_msg = "Connection failed: " . mysqli_connect_error();
    if (defined('STDIN') || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') || strpos($_SERVER['REQUEST_URI'] ?? '', '.php') !== false) {
        // Likely an AJAX or API request - don't die, let the endpoint handle it
        $conn = null;
    } else {
        die($error_msg);
    }
}
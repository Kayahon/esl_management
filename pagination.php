<?php
// pagination.php

include 'connect.php'; // database connection

// 🔹 How many rows per page
$limit = 10;

// 🔹 Get current page from URL (?page=2, ?page=3, etc.)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

// 🔹 Calculate the starting record
$start = ($page - 1) * $limit;

// 🔹 Count total rows in student table
$countResult = $conn->query("SELECT COUNT(*) AS total FROM student");
$totalRows = $countResult->fetch_assoc()['total'];

// 🔹 Calculate total number of pages
$totalPages = ceil($totalRows / $limit);

// 🔹 Fetch only limited data for the current page — newest first
$result = $conn->query("SELECT * FROM student ORDER BY student_id DESC LIMIT $start, $limit");
?>

<?php
// pagination.php

include 'connect.php';

// how many rows per page
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

// handle search query
$search = "";
if (isset($_GET['search']) && $_GET['search'] !== "") {
    $search = $conn->real_escape_string($_GET['search']);
}

$where = "";
if (!empty($search)) {
    $where = "WHERE student_id LIKE '%$search%' 
              OR fname_student LIKE '%$search%' 
              OR lname_student LIKE '%$search%'";
}

// count total matching rows
$countSql = "SELECT COUNT(*) AS total FROM student $where";
$countResult = $conn->query($countSql);
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// fetch data for current page
$dataSql = "SELECT * FROM student $where ORDER BY student_id DESC LIMIT $start, $limit";
$result = $conn->query($dataSql);
?>

<?php
include 'connect.php';

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$start = ($page - 1) * $limit;

$search = "";
if (isset($_GET['search']) && $_GET['search'] !== "") {
    $search = $conn->real_escape_string($_GET['search']);
}

$where = "";
if (!empty($search)) {
    $where = "WHERE teacher_id LIKE '%$search%' 
              OR fname_teacher LIKE '%$search%' 
              OR lname_teacher LIKE '%$search%'";
}

// count total
$countSql = "SELECT COUNT(*) AS total FROM teacher $where";
$countResult = $conn->query($countSql);
$totalRows = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// fetch current page data
$dataSql = "SELECT * FROM teacher $where ORDER BY teacher_id DESC LIMIT $start, $limit";
$result = $conn->query($dataSql);
?>

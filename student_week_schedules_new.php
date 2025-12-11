<?php
include 'connect.php';
include 'inc.sidebar.php';

// Get current week's Monday and Sunday
$today = new DateTime();
$dow = (int)$today->format('N');
$monday = clone $today;
$monday->modify('-' . ($dow - 1) . ' days');
$sunday = clone $monday;
$sunday->modify('+6 days');

$mondayStr = $monday->format('Y-m-d');
$sundayStr = $sunday->format('Y-m-d');

// Fetch all schedules for this week, grouped by student
$sql = "SELECT st.student_id, CONCAT(st.fname_student, ' ', st.lname_student) AS name, IFNULL(st.mode,'online') AS mode,
        s.id, s.subject, s.class_type, s.teacher, s.`start`, s.`end`
        FROM student st
        LEFT JOIN schedules s ON st.student_id = s.student_id AND DATE(s.`start`) BETWEEN '" . $conn->real_escape_string($mondayStr) . "' AND '" . $conn->real_escape_string($sundayStr) . "'
        ORDER BY st.student_id, s.`start` ASC";

$res = $conn->query($sql);
$students = [];

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $stu_id = $row['student_id'];
        if (!isset($students[$stu_id])) {
            $students[$stu_id] = [
                'name' => $row['name'],
                'mode' => $row['mode'],
                'schedules' => []
            ];
        }
        if ($row['id']) {
            $students[$stu_id]['schedules'][] = [
                'id' => $row['id'],
                'subject' => $row['subject'],
                'class_type' => $row['class_type'],
                'teacher' => $row['teacher'],
                'start' => $row['start'],
                'end' => $row['end']
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student Schedule - This Week</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .main {
            margin-left: 250px;
            padding: 20px;
        }
        .header-with-back {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        .back-btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 1em;
        }
        .back-btn:hover {
            background: #0056b3;
        }
        .student-card {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .student-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .student-name {
            font-size: 1.2em;
            font-weight: bold;
        }
        .student-mode {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
            color: white;
        }
        .student-mode.online {
            background: #28a745;
        }
        .student-mode.offline {
            background: #007bff;
        }
        .schedules-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95em;
        }
        .schedules-table th,
        .schedules-table td {
            padding: 8px;
            border: 1px solid #ddd;
            text-align: left;
        }
        .schedules-table th {
            background: #e9ecef;
            font-weight: bold;
        }
        .no-schedules {
            color: #999;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="main">
        <div class="header-with-back">
            <a href="inc.schedule.php" class="back-btn">← Back to Schedule</a>
            <h2>Student Schedule - Week of <?php echo $monday->format('M d, Y'); ?> to <?php echo $sunday->format('M d, Y'); ?></h2>
        </div>

        <?php if (empty($students)): ?>
            <p>No students found.</p>
        <?php else: ?>
            <?php foreach ($students as $stu_id => $stu_data): ?>
                <div class="student-card">
                    <div class="student-header">
                        <div>
                            <div class="student-name"><?php echo htmlspecialchars($stu_data['name']); ?></div>
                            <small style="color: #666;">ID: <?php echo htmlspecialchars($stu_id); ?></small>
                        </div>
                        <span class="student-mode <?php echo htmlspecialchars($stu_data['mode']); ?>">
                            <?php echo strtoupper($stu_data['mode']); ?>
                        </span>
                    </div>

                    <?php if (empty($stu_data['schedules'])): ?>
                        <p class="no-schedules">No classes scheduled this week</p>
                    <?php else: ?>
                        <table class="schedules-table">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Class Type</th>
                                    <th>Teacher</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stu_data['schedules'] as $sched): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sched['subject'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($sched['class_type'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($sched['teacher'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($sched['start'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($sched['end'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>

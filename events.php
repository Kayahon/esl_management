<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
header('Content-Type: application/json');
include 'connect.php';

$events = [];

// Expect a table `schedules` with columns: id, title, student_name, class_type, subject, teacher, notes, start, end
try {
    // Join with student table to get the student's mode (online/offline)
    $res = $conn->query("SELECT s.id, s.subject, s.student_id, s.student_name, IFNULL(st.mode,'online') AS student_mode, s.class_type, s.teacher_id, s.teacher, s.notes, s.`start`, s.`end`, s.is_regular FROM schedules s LEFT JOIN student st ON s.student_id = st.student_id ORDER BY s.`start` ASC");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $color = ($r['student_mode'] === 'offline') ? '#007bff' : '#28a745';
            $ctype = ($r['class_type'] === 'one_to_one') ? '1:1' : ($r['class_type'] ?: 'Class');
            $title = $r['student_name'] . ' — ' . $ctype;
            if (!empty($r['teacher'])) $title .= ' — ' . $r['teacher'];
            $events[] = [
                'id' => $r['id'],
                'title' => $title,
                'start' => $r['start'],
                'end' => $r['end'],
                'color' => $color,
                'extendedProps' => [
                    'studentId' => $r['student_id'],
                    'studentName' => $r['student_name'],
                    'studentMode' => $r['student_mode'],
                    'classType' => $r['class_type'],
                    'subject' => $r['subject'],
                    'teacherId' => $r['teacher_id'],
                    'teacher' => $r['teacher'],
                    'notes' => $r['notes'],
                    'isRegular' => (int)$r['is_regular']
                ]
            ];
        }
    }
} catch (Exception $e) {
    // return empty array on error
}

echo json_encode($events);
exit;

?>

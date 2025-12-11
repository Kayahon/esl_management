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
    $res = $conn->query("SELECT s.id, s.subject, s.student_id, s.student_name, IFNULL(st.mode,'online') AS student_mode, s.class_type, s.teacher_id, s.teacher, s.notes, s.`start`, s.`end` FROM schedules s LEFT JOIN student st ON s.student_id = st.student_id ORDER BY s.`start` ASC");
    $groups = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $key = $row['start'] . '|' . $row['end'];
            if (!isset($groups[$key])) $groups[$key] = [];
            $groups[$key][] = $row;
        }
        // Build events, aggregating multiple students in same slot
        foreach ($groups as $key => $rows) {
            if (count($rows) === 1) {
                $r = $rows[0];
                $color = ($r['student_mode'] === 'offline') ? '#007bff' : '#28a745';
                $events[] = [
                    'id' => $r['id'],
                    'title' => ($r['subject'] ? $r['subject'] : $r['student_name']),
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
                        'notes' => $r['notes']
                    ]
                ];
            } else {
                // group
                $children = [];
                $online = 0; $offline = 0;
                foreach ($rows as $r) {
                    $children[] = [
                        'id' => $r['id'],
                        'studentId' => $r['student_id'],
                        'studentName' => $r['student_name'],
                        'studentMode' => $r['student_mode'],
                        'classType' => $r['class_type'],
                        'subject' => $r['subject'],
                        'teacherId' => $r['teacher_id'],
                        'teacher' => $r['teacher'],
                        'notes' => $r['notes'],
                        'start' => $r['start'],
                        'end' => $r['end']
                    ];
                    if ($r['student_mode'] === 'offline') $offline++; else $online++;
                }
                // decide color: majority online -> green, majority offline -> blue, mixed -> purple
                if ($online > $offline) $gcolor = '#28a745';
                elseif ($offline > $online) $gcolor = '#007bff';
                else $gcolor = '#6f42c1';
                $events[] = [
                    'id' => 'group-' . md5($key),
                    'title' => count($rows) . ' students',
                    'start' => $rows[0]['start'],
                    'end' => $rows[0]['end'],
                    'color' => $gcolor,
                    'extendedProps' => [
                        'isGroup' => true,
                        'children' => $children
                    ]
                ];
            }
        }
    }
} catch (Exception $e) {
    // return empty array on error
}

echo json_encode($events);
exit;

?>

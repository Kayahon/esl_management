<?php
include 'connect.php';
include 'inc.sidebar.php';
// Simple admin page: list students with schedule summary

$sql = "SELECT st.student_id, CONCAT(st.fname_student, ' ', st.lname_student) AS name, IFNULL(st.mode,'online') AS mode, COUNT(s.id) AS classes, MIN(s.start) AS next_start
FROM student st
LEFT JOIN schedules s ON st.student_id = s.student_id
GROUP BY st.student_id
ORDER BY name ASC";

$res = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student Schedules</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 8px 10px; border: 1px solid #ddd; }
        .btn { padding:6px 10px; border-radius:4px; cursor:pointer; }
        .btn-view { background:#007bff; color:#fff; border:none; }
        .modal { display:none; position:fixed; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.4); z-index:1000; }
        .modal-content { background:#fff; margin:5% auto; padding:20px; width:800px; border-radius:6px; }
    </style>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    <div class="main">
        <h2>Students Schedule Summary</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Mode</th>
                    <th>Classes</th>
                    <th>Next Class</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['student_id']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['name']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['mode']) . '</td>';
                        echo '<td>' . (int)$row['classes'] . '</td>';
                        echo '<td>' . ($row['next_start'] ? htmlspecialchars($row['next_start']) : '—') . '</td>';
                        echo '<td><button class="btn btn-view" data-stu="' . htmlspecialchars($row['student_id']) . '">View</button></td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr><td colspan="6">No students found</td></tr>';
                } ?>
            </tbody>
        </table>
    </div>

    <div id="detailModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Schedules</h3>
            <div id="modalBody">Loading...</div>
            <div style="text-align:right; margin-top:10px;"><button id="closeModal" class="btn">Close</button></div>
        </div>
    </div>

    <script>
    $(function(){
        $('.btn-view').on('click', function(){
            const sid = $(this).data('stu');
            $('#modalTitle').text('Schedules for ' + sid);
            $('#modalBody').html('Loading...');
            $('#detailModal').show();
            $.ajax({
                url: 'student_schedules_data.php',
                method: 'GET',
                data: { student_id: sid },
                dataType: 'json'
            }).done(function(data){
                if (!data || !data.length) { $('#modalBody').html('<p>No schedules</p>'); return; }
                let out = '<table class="table"><thead><tr><th>Subject</th><th>Type</th><th>Teacher</th><th>Start</th><th>End</th></tr></thead><tbody>';
                data.forEach(function(r){
                    out += '<tr>' +
                        '<td>'+ (r.subject? r.subject : '') +'</td>' +
                        '<td>'+ (r.class_type? r.class_type : '') +'</td>' +
                        '<td>'+ (r.teacher? r.teacher : '') +'</td>' +
                        '<td>'+ (r.start? r.start : '') +'</td>' +
                        '<td>'+ (r.end? r.end : '') +'</td>' +
                        '</tr>';
                });
                out += '</tbody></table>';
                $('#modalBody').html(out);
            }).fail(function(xhr){
                $('#modalBody').html('<pre>' + xhr.responseText + '</pre>');
            });
        });
        $('#closeModal').on('click', function(){ $('#detailModal').hide(); });
    });
    </script>
</body>
</html>

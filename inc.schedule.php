<?php
include 'connect.php';
include 'inc.sidebar.php';
// Fetch students and teachers for form dropdowns (use IDs and include student mode)
$students_options = '';
$teachers_options = '';
try {
    // Use existing `student` table (student_id, fname_student, lname_student)
    $res = $conn->query("SELECT student_id, CONCAT(fname_student, ' ', lname_student) AS name, IFNULL(mode,'online') AS mode FROM student ORDER BY name");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $students_options .= "<option value=\"" . htmlspecialchars($row['student_id']) . "\" data-mode=\"" . htmlspecialchars($row['mode']) . "\">" . htmlspecialchars($row['name']) . "</option>";
        }
    }
} catch (Exception $e) {
    // ignore if table doesn't exist; frontend will still work
}
try {
    // Use existing `teacher` table (teacher_id, fname_teacher, lname_teacher)
    $res = $conn->query("SELECT teacher_id, CONCAT(fname_teacher, ' ', lname_teacher) AS name FROM teacher ORDER BY name");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $teachers_options .= "<option value=\"" . htmlspecialchars($row['teacher_id']) . "\">" . htmlspecialchars($row['name']) . "</option>";
        }
    }
} catch (Exception $e) {
    // ignore if table doesn't exist
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ESL Scheduling</title>
    
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src='https://unpkg.com/@fullcalendar/core@6.1.11/index.global.js'></script>
    <script src='https://unpkg.com/@fullcalendar/daygrid@6.1.11/index.global.js'></script>
    <script src='https://unpkg.com/@fullcalendar/timegrid@6.1.11/index.global.js'></script>
    <script src='https://unpkg.com/@fullcalendar/interaction@6.1.11/index.global.js'></script>
    <script src='https://unpkg.com/@fullcalendar/list@6.1.11/index.global.js'></script>
    <link href="https://unpkg.com/@fullcalendar/core@6.1.11/main.min.css" rel="stylesheet">
    <link href="https://unpkg.com/@fullcalendar/daygrid@6.1.11/main.min.css" rel="stylesheet">
    <link href="https://unpkg.com/@fullcalendar/timegrid@6.1.11/main.min.css" rel="stylesheet">
    <link href="https://unpkg.com/@fullcalendar/list@6.1.11/main.min.css" rel="stylesheet">


    <style>
        /* CSS to center the calendar container */
        .main {
            /* Adjust padding or width based on your sidebar */
            margin-left: 250px; /* Example adjustment if sidebar is 250px wide */
            padding: 20px;
        }
        .main h2 {
            margin-bottom: 30px; /* Adjust spacing between h2 and calendar */
        }
        #calendar {
            max-width: 1100px;
        }
        
        /* Modal Styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 30px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .modal-header h2 {
            margin: 0;
            font-size: 1.5em;
        }
        .close {
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        .close:hover {
            color: #000;
        }
        .form-group {
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1em;
            font-family: Arial, sans-serif;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .form-row {
            display: flex;
            gap: 15px;
        }
        .form-row .form-group {
            flex: 1;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            font-weight: bold;
        }
        .btn-save {
            background-color: #28a745;
            color: white;
        }
        .btn-save:hover {
            background-color: #218838;
        }
        .btn-cancel {
            background-color: #6c757d;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #5a6268;
        }
        /* Increase whitespace for time slots (controlled via CSS variable) */
        :root { --slot-min-height: 80px; }
        .fc .fc-timegrid-slot {
            min-height: unset;
            height: auto;
        }
        .fc .fc-timegrid-slot-label {
            padding-bottom: 8px;
        }
        /* event content formatting */
        .fc-event .fc-title { font-weight: 700; font-size: 0.95em; }
        .fc-event .fc-sub { font-size: 0.85em; color: #fff; opacity: 0.9; }
        /* Highlighted student preview */
        .fc-event.student-highlight {
            box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.6);
            z-index: 9999;
        }
        /* Force vertical stacking for timeGrid events (one-per-row full width)
           Works with FullCalendar's slotEventOverlap: false setting.
        */
        .fc .fc-timegrid-event-harness {
            display: block;
            position: relative;
        }
        .fc .fc-timegrid-event {
            position: relative !important;
            display: block !important;
            left: 0 !important;
            width: 100% !important;
            box-sizing: border-box;
            margin-bottom: 6px;
        }
        .fc .fc-timegrid-event .fc-event-main {
            display: block;
            padding: 6px 8px;
        }

        /* Force events to stay inside their slot */
        .fc .fc-timegrid-event-harness {
    position: relative !important;
    inset: auto !important;
        transform: none !important;
    }

    /* Stack vertically, full width */
    .fc .fc-timegrid-event {
        position: relative !important;
        width: 100% !important;
        left: 0 !important;
        right: 0 !important;
        margin-bottom: 6px;
        box-sizing: border-box;
        height: auto !important;
        min-height: 32px;
        max-height: none;
        overflow: visible;
    }

    /* Prevent height overflow to next slot */
    .fc .fc-timegrid-col-frame {
        overflow: visible !important;
        height: auto !important;
    }



    </style>
    
    <link rel="stylesheet" href="style.css">
    
</head>
<body>

<div class="main">
    <h2>Schedule</h2>
    
    <div id='calendar'></div>
</div>

<!-- Schedule Modal -->
<div id="scheduleModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add Schedule</h2>
            <span class="close">&times;</span>
        </div>
        
        <form id="scheduleForm">
            <input type="hidden" id="eventId" name="eventId" value="">
            <input type="hidden" id="isRegular" name="isRegular" value="0">
            <div class="form-group">
                <label for="studentSelect">Student:</label>
                <input type="text" id="studentSearch" placeholder="Search student..." style="margin-bottom:6px;">
                <select id="studentSelect" name="studentId" required>
                    <option value="">-- Select Student --</option>
                    <?php echo $students_options; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="classType">Class Type:</label>
                    <select id="classType" name="classType" required>
                        <option value="">-- Select --</option>
                        <option value="one_to_one">1:1</option>
                        <option value="group">Group Class</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Schedule Type:</label>
                <div>
                    <label><input type="radio" name="scheduleType" value="regular" checked> Regular (Monday–Friday every week)</label>
                    &nbsp;&nbsp;
                    <label><input type="radio" name="scheduleType" value="irregular"> Irregular (select specific days)</label>
                </div>
            </div>
            <div class="form-group" id="irregularDays" style="display:none;">
                <label>Apply on days:</label>
                <div>
                    <label><input type="checkbox" name="days[]" value="1"> Mon</label>
                    <label><input type="checkbox" name="days[]" value="2"> Tue</label>
                    <label><input type="checkbox" name="days[]" value="3"> Wed</label>
                    <label><input type="checkbox" name="days[]" value="4"> Thu</label>
                    <label><input type="checkbox" name="days[]" value="5"> Fri</label>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="timeSlot">Time Slot (50 min class + 10 min break):</label>
                    <select id="timeSlot" name="timeSlot" required>
                        <option value="">-- Select Time Slot --</option>
                        <option value="07:00-08:00">07:00 - 08:00</option>
                        <option value="08:00-09:00">08:00 - 09:00</option>
                        <option value="09:00-10:00">09:00 - 10:00</option>
                        <option value="10:00-11:00">10:00 - 11:00</option>
                        <option value="11:00-12:00">11:00 - 12:00</option>
                        <option value="13:00-14:00">13:00 - 14:00 (after lunch)</option>
                        <option value="14:00-15:00">14:00 - 15:00</option>
                        <option value="15:00-16:00">15:00 - 16:00</option>
                        <option value="16:00-17:00">16:00 - 17:00</option>
                    </select>
                </div>
            </div>
            <div id="timeFixedDisplay" style="display:none; margin-bottom:10px; font-weight:600;"></div>
            
            <div class="form-group">
                <label for="subject">Subject:</label>
                <input type="text" id="subject" name="subject" required>
            </div>
            
            <div class="form-group">
                <label for="teacher">Teacher:</label>
                <select id="teacher" name="teacherId" required>
                    <option value="">-- Select Teacher --</option>
                    <?php echo $teachers_options; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes:</label>
                <textarea id="notes" name="notes"></textarea>
            </div>
            
            <div class="modal-buttons">
                <button type="button" class="btn btn-delete" id="deleteBtn" style="display:none; background:#dc3545; color:white;">Delete</button>
                <button type="button" class="btn btn-cancel" id="cancelBtn">Cancel</button>
                <button type="submit" class="btn btn-save">Save Schedule</button>
            </div>
        </form>
    </div>
</div>

<!-- Group Modal (shows students if multiple scheduled at same time) -->
<div id="groupModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="groupModalTitle">Students</h2>
            <span class="close" id="groupClose">&times;</span>
        </div>
        <div id="groupList" style="padding:10px"></div>
        <div style="text-align:right; margin-top:10px;">
            <button class="btn btn-cancel" id="groupCloseBtn">Close</button>
        </div>
    </div>
</div>

<!-- Students Week Modal -->
<div id="studentsWeekModal" class="modal">
    <div class="modal-content" style="width: 90%; max-width: 1200px;">
        <div class="modal-header">
            <h2 id="studentsWeekTitle">Students Schedule - This Week</h2>
            <span class="close" id="studentsWeekClose">&times;</span>
        </div>
        <div id="studentsWeekBody" style="padding: 10px; overflow-x: auto;">Loading...</div>
        <div style="text-align:right; margin-top:10px;">
            <button class="btn btn-cancel" id="studentsWeekCloseBtn">Close</button>
        </div>
    </div>
</div>

<script>
let calendar; 

// --- 1. MODAL AND UTILITY FUNCTIONS ---

// Get modal elements
const modal = document.getElementById('scheduleModal');
const closeBtn = document.querySelector('.close');
const cancelBtn = document.getElementById('cancelBtn');
const scheduleForm = document.getElementById('scheduleForm');
const studentSearch = document.getElementById('studentSearch');
const studentSelect = document.getElementById('studentSelect');
const irregularDaysEl = document.getElementById('irregularDays');

// Function to open modal
function openScheduleModal(data) {
    modal.style.display = 'block';

    // Reset form and time display
    scheduleForm.reset();
    document.getElementById('timeFixedDisplay').style.display = 'none';
    document.getElementById('timeSlot').style.display = '';
    document.getElementById('timeSlot').disabled = false;
    document.querySelector('input[name="scheduleType"][value="regular"]').checked = true;
    irregularDaysEl.style.display = 'none';

    if (data.isNew) {
        document.getElementById('modalTitle').textContent = 'Add Schedule';
        document.getElementById('eventId').value = '';
        document.getElementById('deleteBtn').style.display = 'none';

        // If slot was selected from calendar, populate time slot
        if (data.start) {
            const startDateTime = new Date(data.start);
            const startStr = startDateTime.toTimeString().slice(0, 5);
            const endDateTime = data.end ? new Date(data.end) : new Date(startDateTime.getTime() + 50 * 60 * 1000);
            const endStr = endDateTime.toTimeString().slice(0, 5);
            const timeSlotValue = startStr + '-' + endStr;

            // Try to match and select the time slot
            let found = false;
            for (let opt of document.getElementById('timeSlot').options) {
                if (opt.value === timeSlotValue) {
                    document.getElementById('timeSlot').value = timeSlotValue;
                    found = true;
                    break;
                }
            }

            if (data.fromSlot) {
                // when user selected a calendar row, time is fixed; hide input and show readonly display
                document.getElementById('timeSlot').style.display = 'none';
                document.getElementById('timeSlot').disabled = true;
                const tf = document.getElementById('timeFixedDisplay');
                tf.textContent = 'Time: ' + startStr + ' — ' + endStr + ' (1 hour: 50min class + 10min break)';
                tf.style.display = 'block';
            }
        }
    } else {
        document.getElementById('modalTitle').textContent = 'Edit Schedule';
        // show delete button and set event id if available
        if (data.event && data.event.id) {
            document.getElementById('eventId').value = data.event.id;
            // Hide delete for group container events
            if (String(data.event.id).startsWith('group-')) {
                document.getElementById('deleteBtn').style.display = 'none';
            } else {
                document.getElementById('deleteBtn').style.display = 'inline-block';
            }
        } else {
            document.getElementById('eventId').value = '';
            document.getElementById('deleteBtn').style.display = 'none';
        }
        // Populate form with event data
        if (data.event) {
            // set student select by id if provided
            if (data.event.extendedProps && data.event.extendedProps.studentId) {
                studentSelect.value = data.event.extendedProps.studentId;
            }
            // event.start and event.end are Date objects or strings
            const sDate = (data.event.start instanceof Date) ? data.event.start : new Date(String(data.event.start));
            const startStr = sDate.toTimeString().slice(0, 5);
            let endStr = '';
            if (data.event.end) {
                const eDate = (data.event.end instanceof Date) ? data.event.end : new Date(String(data.event.end));
                endStr = eDate.toTimeString().slice(0, 5);
            }
            
            // Set time slot
            if (startStr && endStr) {
                const timeSlotValue = startStr + '-' + endStr;
                document.getElementById('timeSlot').value = timeSlotValue;
            }
            
            document.getElementById('classType').value = data.event.extendedProps.classType || '';
            document.getElementById('subject').value = data.event.extendedProps.subject || '';
            if (data.event.extendedProps && data.event.extendedProps.teacherId) document.getElementById('teacher').value = data.event.extendedProps.teacherId;
            document.getElementById('notes').value = data.event.extendedProps.notes || '';
            // set regular flag for delete behavior
            if (data.event.extendedProps && typeof data.event.extendedProps.isRegular !== 'undefined') {
                document.getElementById('isRegular').value = data.event.extendedProps.isRegular ? '1' : '0';
            } else {
                document.getElementById('isRegular').value = '0';
            }
        }
    }
}

// Function to close modal
function closeScheduleModal() {
    modal.style.display = 'none';
    // clear any preview/highlight when modal closes
    clearStudentHighlights();
}

// Close modal on X button
closeBtn.addEventListener('click', closeScheduleModal);

// Close modal on Cancel button
cancelBtn.addEventListener('click', closeScheduleModal);

// Close modal on outside click
window.addEventListener('click', function(event) {
    if (event.target === modal) {
        closeScheduleModal();
    }
});

// Filter student select based on search input
studentSearch.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    for (let i=0;i<studentSelect.options.length;i++){
        const opt = studentSelect.options[i];
        if (!opt.value) { opt.style.display = ''; continue; }
        const txt = opt.text.toLowerCase();
        opt.style.display = txt.indexOf(q) === -1 ? 'none' : '';
    }
});

// When a student is selected, no mode selection on the modal (mode is stored in student record)
studentSelect.addEventListener('change', function() {
    // When a student is selected in the form, preview their schedules on the calendar
    const sid = this.value;
    if (!sid) {
        clearStudentHighlights();
        return;
    }
    // highlight student's schedules (preview)
    highlightStudentEvents(sid);
});

// Toggle irregular days UI
document.querySelectorAll('input[name="scheduleType"]').forEach(function(r){
    r.addEventListener('change', function(){
        if (this.value === 'irregular') irregularDaysEl.style.display = '';
        else irregularDaysEl.style.display = 'none';
    });
});

// Handle form submission
scheduleForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const scheduleType = document.querySelector('input[name="scheduleType"]:checked').value;
    let days = [];
    
    if (scheduleType === 'regular') {
        // Regular: Mon-Fri (1-5)
        days = ['1', '2', '3', '4', '5'];
    } else {
        // Irregular: user-selected days
        days = Array.from(document.querySelectorAll('input[name="days[]"]:checked')).map(x => x.value);
        if (days.length === 0) {
            alert('Please select at least one day for irregular schedule');
            return;
        }
    }
    
    // Parse time slot (e.g., "07:00-08:00")
    const timeSlotValue = document.getElementById('timeSlot').value;
    if (!timeSlotValue) {
        alert('Please select a time slot');
        return;
    }
    const [startTime, endTime] = timeSlotValue.split('-');
    
    const payload = {
        studentId: document.getElementById('studentSelect').value,
        classType: document.getElementById('classType').value,
        startTime: startTime,
        endTime: endTime,
        subject: document.getElementById('subject').value,
        teacherId: document.getElementById('teacher').value,
        notes: document.getElementById('notes').value,
        scheduleType: scheduleType,
        days: days
    };
    const eventId = document.getElementById('eventId').value;
    const url = eventId ? 'update_event.php' : 'save_event.php';
    if (eventId) payload.id = eventId;
    // Basic client-side validation
    if (!payload.studentId) {
        alert('Please select a student before saving.');
        return;
    }
    if (!payload.classType) {
        alert('Please select a class type.');
        return;
    }

    // Disable save button to prevent duplicate submits
    const saveBtn = scheduleForm.querySelector('.btn-save');
    if (saveBtn) saveBtn.disabled = true;

    console.log('Saving schedule payload:', payload, 'to', url);

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(async r => {
        const text = await r.text();
        let resp = null;
        try { resp = JSON.parse(text); } catch(e) { resp = { success: false, message: 'Invalid JSON response', raw: text }; }
        if (!resp.success) {
            console.error('Save failed response:', resp);
            alert('Error saving schedule: ' + (resp.message || JSON.stringify(resp)));
            throw new Error('Save failed');
        }
        return resp;
    })
    .then(resp => {
        closeScheduleModal();
        if (calendar) {
            // Refetch events and then highlight the student's events
            calendar.refetchEvents();
            setTimeout(function(){ if (payload && payload.studentId) highlightStudentEvents(payload.studentId); }, 600);
        }
        alert('Schedule saved');
    })
    .catch(err => {
        if (err && err.message !== 'Save failed') console.error('Network/error saving schedule:', err);
    })
    .finally(() => { if (saveBtn) saveBtn.disabled = false; });
});

// Delete handler
const deleteBtnEl = document.getElementById('deleteBtn');
deleteBtnEl.addEventListener('click', function() {
    const id = document.getElementById('eventId').value;
    if (!id) return;
    // If this is a regular schedule, ask whether to delete single day or entire week
    const isReg = document.getElementById('isRegular') ? document.getElementById('isRegular').value === '1' : false;
    let scope = 'single';
    if (isReg) {
        const delWeek = confirm('This is a regular schedule. Press OK to delete the entire week for this student/time, or Cancel to delete only this day.');
        scope = delWeek ? 'week' : 'single';
    } else {
        if (!confirm('Delete this schedule?')) return;
    }

    fetch('delete_event.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, scope: scope })
    }).then(r => r.json()).then(resp => {
        if (resp.success) {
            closeScheduleModal();
            if (calendar) calendar.refetchEvents();
            alert('Deleted (' + (resp.deleted_scope || scope) + ')');
        } else {
            alert('Delete failed: ' + (resp.message || 'unknown'));
        }
    }).catch(err => {
        console.error(err);
        alert('Network error deleting schedule');
    });
});

// Group modal elements
const groupModal = document.getElementById('groupModal');
const groupClose = document.getElementById('groupClose');
const groupCloseBtn = document.getElementById('groupCloseBtn');
const groupList = document.getElementById('groupList');

function openGroupModal(children) {
    groupList.innerHTML = '';
    if (!children || !children.length) {
        groupList.textContent = 'No students';
    } else {
        children.forEach(ch => {
            const btn = document.createElement('button');
            btn.className = 'btn';
            btn.style.display = 'block';
            btn.style.width = '100%';
            btn.style.marginBottom = '6px';
            btn.textContent = ch.studentName + (ch.subject ? (' — ' + ch.subject) : '');
            btn.addEventListener('click', function() {
                // open schedule modal for this student's event
                // construct a fake event-like object
                const fakeEvent = {
                    id: ch.id,
                    start: new Date(ch.start.replace(' ', 'T')),
                    end: ch.end ? new Date(ch.end.replace(' ', 'T')) : null,
                    extendedProps: {
                        studentName: ch.studentName,
                        classType: ch.classType,
                        subject: ch.subject,
                        teacher: ch.teacher,
                        notes: ch.notes
                    }
                };
                closeGroupModal();
                openScheduleModal({ event: fakeEvent, isNew: false });
            });
            groupList.appendChild(btn);
        });
    }
    groupModal.style.display = 'block';
}

function closeGroupModal() { groupModal.style.display = 'none'; }
groupClose.addEventListener('click', closeGroupModal);
groupCloseBtn.addEventListener('click', closeGroupModal);
window.addEventListener('click', function(ev) { if (ev.target === groupModal) closeGroupModal(); });

// Students Week Modal handlers
const studentsWeekModal = document.getElementById('studentsWeekModal');
const studentsWeekClose = document.getElementById('studentsWeekClose');
const studentsWeekCloseBtn = document.getElementById('studentsWeekCloseBtn');
const studentsWeekBody = document.getElementById('studentsWeekBody');

function openStudentsWeekModal() {
    // Redirect to standalone student week schedules page
    window.location.href = 'student_week_schedules_new.php';
}

function htmlEscape(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

studentsWeekClose.addEventListener('click', function() { studentsWeekModal.style.display = 'none'; });
studentsWeekCloseBtn.addEventListener('click', function() { studentsWeekModal.style.display = 'none'; });
window.addEventListener('click', function(ev) { if (ev.target === studentsWeekModal) studentsWeekModal.style.display = 'none'; });


document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');


    function adjustSlotHeights() {
    const slotMap = {};

    calendar.getEvents().forEach(ev => {
        if (!ev.start) return;

        const d = ev.start;
        const day = d.toISOString().split('T')[0];
        const time = d.toTimeString().slice(0, 5);

        const key = `${day}T${time}`;
        slotMap[key] = (slotMap[key] || 0) + 1;
    });

    document.querySelectorAll('.fc-timegrid-slot').forEach(slot => {
        const time = slot.dataset.time?.slice(0, 5);
        if (!time) return;

        const col = slot.closest('.fc-timegrid-col');
        if (!col) return;

        const day = col.dataset.date;
        const key = `${day}T${time}`;
        const count = slotMap[key] || 1;

        // 42px per card = safe value
        slot.style.minHeight = `${Math.max(80, count * 42)}px`;
    });
}


    // --- 2. FULLCALENDAR INITIALIZATION ---
    calendar = new FullCalendar.Calendar(calendarEl, {
        
        // --- CORE VIEW & TIME CONSTRAINTS (Your Requirements) ---
        initialView: 'timeGridWeek', 
        weekends: false, 
        firstDay: 1, 

        slotDuration: '01:00:00', // 60-minute grid
        snapDuration: '01:00:00',
        slotMinTime: '07:00:00', 
        slotMaxTime: '17:00:00',
        businessHours: [
            { daysOfWeek: [1, 2, 3, 4, 5], startTime: '07:00', endTime: '12:00' }, 
            { daysOfWeek: [1, 2, 3, 4, 5], startTime: '13:00', endTime: '17:00' } // Lunch break excluded
        ],

        // --- INTERACTIVITY ---
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,listWeek addScheduleBtn viewStudentsBtn'
        },
        customButtons: {
            addScheduleBtn: {
                text: 'Add Schedule',
                click: function() {
                    openScheduleModal({ isNew: true, isManual: true });
                }
            },
            viewStudentsBtn: {
                text: 'View Student Schedule',
                click: function() {
                    openStudentsWeekModal();
                }
            },
            slotIncreaseBtn: {
                text: 'Slot +',
                click: function() { changeSlotHeight(20); }
            },
            slotDecreaseBtn: {
                text: 'Slot -',
                click: function() { changeSlotHeight(-20); }
            }
        },
        editable: true, 
        selectable: true,
        // Stack overlapping events vertically instead of side-by-side
        slotEventOverlap: false,
        eventOverlap: false,
        eventMinHeight: 36,
        // Use list view plugin
        views: {
            listWeek: { buttonText: 'List Week' }
        },

        // Events endpoint (returns JSON)
        events: 'events.php', 
        
        // Custom rendering: show name, class and teacher stacked in event box
        eventContent: function(arg) {
            const props = arg.event.extendedProps || {};
            const title = arg.event.title || '';
            // Attempt to show subject/class/teacher in two lines
            let line1 = title;
            let line2 = '';
            if (props.subject) line2 += props.subject;
            if (props.classType) line2 += (line2 ? ' — ' : '') + (props.classType === 'one_to_one' ? '1:1' : props.classType);
            if (props.teacher) line2 += (line2 ? ' — ' : '') + props.teacher;
            const inner = '<div class="fc-title">' + line1 + '</div>' + (line2 ? '<div class="fc-sub">' + line2 + '</div>' : '');
            return { html: inner };
        },

        // --- FLOW CALLBACKS ---

        // A. Slot Selection (full 60-minute slot)
        select: function(info) {
            // Use the full 60-minute slot duration that user selected
            // The slot is already 1 hour due to slotDuration: '01:00:00'
            openScheduleModal({
                isNew: true,
                start: info.startStr,
                end: info.endStr,  // Use the full slot end time (60 minutes)
                defaultClassType: 'one_to_one',
                fromSlot: true
            });
            calendar.unselect();
        },
        // Prevent selection that starts during lunch (12:00-13:00)
        selectAllow: function(selectInfo) {
            const s = selectInfo.start;
            const hour = s.getHours();
            // disallow starting at 12:00..12:59
            if (hour >= 12 && hour < 13) return false;
            return true;
        },

        // B. Event Click (Editing or group view)
        eventClick: function(info) {
            const ev = info.event;
            if (ev.extendedProps && ev.extendedProps.isGroup) {
                // open group modal showing students
                openGroupModal(ev.extendedProps.children || []);
            } else {
                openScheduleModal({ event: ev, isNew: false });
            }
        },

        // C. Drag & Drop (Needs AJAX for backend check)
        eventDrop: function(info) {
            // **ACTION NEEDED:** Implement AJAX call here
            console.log('Event moved. Implement AJAX update and resource check.');
        }
        ,
        // When events are set/changed, adjust slot heights to fit stacked cards
        eventsSet: function(events) {
            setTimeout(adjustSlotHeights, 0);
        },
        datesSet: function() {
            setTimeout(adjustSlotHeights, 0);
        }
    });

    calendar.render();

    // Initialize CSS variable for slot height and provide runtime changer
    if (!getComputedStyle(document.documentElement).getPropertyValue('--slot-min-height')) {
        document.documentElement.style.setProperty('--slot-min-height', '80px');
    }

    // Provide function to change slot height (positive or negative px)
    window.changeSlotHeight = function(delta) {
        const cur = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--slot-min-height')) || 80;
        let next = cur + parseInt(delta, 10);
        if (next < 40) next = 40; // minimum
        if (next > 400) next = 400; // maximum
        document.documentElement.style.setProperty('--slot-min-height', next + 'px');
        // Adjust event minimum height proportionally so stacked events have breathing room
        try {
            if (calendar) calendar.setOption('eventMinHeight', Math.max(24, Math.round(next * 0.35)));
        } catch (e) { console.warn('Could not set eventMinHeight', e); }
    };


    // --- Student schedule preview/highlight utilities ---
    let highlightedEventIds = [];
    let tempEvents = [];

    window.clearStudentHighlights = function() {
        // remove highlight class from any existing events
        highlightedEventIds.forEach(id => {
            const ev = calendar.getEventById(String(id));
            if (ev) {
                // remove the highlight class (reset classNames)
                ev.setProp('classNames', []);
            }
        });
        highlightedEventIds = [];

        // remove any temporary events added as fallback
        tempEvents.forEach(ev => {
            try { ev.remove(); } catch(e) {}
        });
        tempEvents = [];
    };

    window.highlightStudentEvents = function(studentId) {
        if (!calendar || !studentId) return;
        clearStudentHighlights();

        // Fetch student's schedules via existing endpoint
        fetch('student_schedules_data.php?student_id=' + encodeURIComponent(studentId))
            .then(r => r.json())
            .then(data => {
                if (!data || !data.length) return;

                data.forEach(row => {
                    // Try to find event already loaded in calendar by schedule id
                    const existing = calendar.getEvents().find(e => String(e.id) === String(row.id));
                    if (existing) {
                        // add highlight class
                        const classes = (existing.extendedProps && existing.extendedProps.classNames) ? existing.extendedProps.classNames.slice() : [];
                        // Ensure we include the highlight class
                        existing.setProp('classNames', [].concat(classes.filter(c => c !== 'student-highlight'), ['student-highlight']));
                        highlightedEventIds.push(existing.id);
                    } else {
                        // Add temporary event as fallback (will be removed when clearing)
                        const temp = calendar.addEvent({
                            id: 'temp-stu-' + row.id,
                            title: (row.subject ? row.subject + ' — ' : '') + (row.class_type || ''),
                            start: row.start.replace(' ', 'T'),
                            end: row.end ? row.end.replace(' ', 'T') : null,
                            allDay: false,
                            classNames: ['student-highlight']
                        });
                        tempEvents.push(temp);
                    }
                });
            }).catch(err => {
                console.error('Failed to fetch student schedules for preview', err);
            });
    }
});
</script>
</body>
</html>

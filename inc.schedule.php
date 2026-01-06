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
    <script src='js/fullcalendar-core.js'></script>
    <script src='js/fullcalendar-daygrid.js'></script>
    <script src='js/fullcalendar-timegrid.js'></script>
    <script src='js/fullcalendar-interaction.js'></script>
    <script src='js/fullcalendar-list.js'></script>
    <link href="css/fullcalendar-core.min.css" rel="stylesheet">
    <link href="css/fullcalendar-daygrid.min.css" rel="stylesheet">
    <link href="css/fullcalendar-timegrid.min.css" rel="stylesheet">
    <link href="css/fullcalendar-list.min.css" rel="stylesheet">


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
        /* Reduce whitespace for empty time slots (controlled via CSS variable) */
        :root { --slot-min-height: 50px; --slot-empty-height: 35px; }
        .fc .fc-timegrid-slot {
            min-height: var(--slot-empty-height);
            height: auto;
            transition: min-height 0.2s ease;
        }
        .fc .fc-timegrid-slot.has-events {
            min-height: var(--slot-min-height);
        }
        .fc .fc-timegrid-slot-label {
            padding-bottom: 6px;
            font-size: 0.85em;
        }
        
        /* Toggle button styling */
        .fc-button.active {
            background-color: #0056b3 !important;
            border-color: #004085 !important;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);
        }
        
        /* Button hierarchy - Primary (filled) */
        .fc-addScheduleBtn-button {
            background-color: #007bff !important;
            border-color: #007bff !important;
            color: white !important;
            font-weight: 600 !important;
            padding: 0.4em 1em !important;
        }
        .fc-addScheduleBtn-button:hover {
            background-color: #0056b3 !important;
            border-color: #004085 !important;
        }
        
        /* Button hierarchy - Secondary (outline) */
        .fc-viewStudentsBtn-button {
            background-color: transparent !important;
            border: 2px solid #007bff !important;
            color: #007bff !important;
            font-weight: 500 !important;
            padding: 0.4em 1em !important;
        }
        .fc-viewStudentsBtn-button:hover {
            background-color: #e7f3ff !important;
            border-color: #0056b3 !important;
            color: #0056b3 !important;
        }
        
        /* Segmented control for view switcher */
        .fc-timeGridWeek-button,
        .fc-listWeek-button {
            border-radius: 0 !important;
            margin-left: 0 !important;
        }
        .fc-timeGridWeek-button {
            border-top-left-radius: 4px !important;
            border-bottom-left-radius: 4px !important;
            border-right: none !important;
        }
        .fc-listWeek-button {
            border-top-right-radius: 4px !important;
            border-bottom-right-radius: 4px !important;
        }
        .fc-timeGridWeek-button.fc-button-active,
        .fc-listWeek-button.fc-button-active {
            background-color: #007bff !important;
            border-color: #007bff !important;
            z-index: 1;
        }
        
        /* event content formatting - 2 line compact display */
        .fc-event .fc-event-main-frame {
            padding: 4px 6px;
            line-height: 1.3;
        }
        .fc-event .fc-event-title {
            font-weight: 600;
            font-size: 0.85em;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 2px;
        }
        .fc-event .fc-event-time {
            font-size: 0.75em;
            color: rgba(255, 255, 255, 0.9);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Custom tooltip styling */
        .event-tooltip {
            position: absolute;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.9em;
            line-height: 1.6;
            z-index: 10000;
            pointer-events: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            max-width: 300px;
            white-space: pre-line;
        }
        .event-tooltip::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 20px;
            width: 0;
            height: 0;
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-bottom: 6px solid rgba(0, 0, 0, 0.9);
        }
        
        .fc-event .fc-title { font-weight: 700; font-size: 0.95em; }
        .fc-event .fc-sub { font-size: 0.85em; color: #fff; opacity: 0.9; }
        /* Highlighted student preview */
        .fc-event.student-highlight {
            box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.6);
            z-index: 9999;
        }
        
        /* ============================================================
           TIME SLOT SEMANTICS (BUCKET MODEL)
           ============================================================
           - Each hour is a CONTAINER (bucket) that holds schedules
           - Multiple schedules can coexist in one hour slot
           - Visual stacking does NOT imply temporal ordering
           - Duration/timing is NOT represented by card position
           - Cards are displayed for organizational purposes only
           ============================================================ */
        
        /* Time slot containers - each hour is a bucket */
        .fc .fc-timegrid-slot {
            position: relative;
            display: flex;
            flex-direction: column;
            height: auto !important;
            min-height: var(--slot-empty-height);
            overflow: visible;
        }
        
        .fc .fc-timegrid-slot.has-events {
            min-height: 60px;
        }
        
        /* Slot lane: contains multiple schedules (bucket contents) */
        .fc .fc-timegrid-slot-lane {
            display: flex;
            flex-direction: column;
            gap: 6px; /* Visual spacing only - no temporal meaning */
            padding: 4px;
            height: auto !important;
            flex: 1;
            align-items: stretch;
        }
        
        /* Event harnesses: schedule containers in the bucket */
        .fc .fc-timegrid-event-harness {
            position: relative !important;
            display: block !important;
            inset: auto !important;
            top: auto !important;
            left: auto !important;
            right: auto !important;
            bottom: auto !important;
            transform: none !important;
            height: auto !important;
            margin: 0 !important;
            flex-shrink: 0; /* Prevent compression */
        }
        
        /* Schedule cards: items in the bucket (no positional ordering) */
        .fc .fc-timegrid-event {
            position: relative !important;
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 50px;
            max-height: none;
            left: auto !important;
            right: auto !important;
            top: auto !important;
            bottom: auto !important;
            box-sizing: border-box;
            overflow: visible;
            margin: 0 !important;
            flex-shrink: 0;
            /* Note: Vertical position in stack has NO temporal meaning */
        }
        
        /* Event content expands naturally */
        .fc .fc-timegrid-event .fc-event-main {
            display: block;
            padding: 8px;
            height: auto !important;
            min-height: 46px;
        }
        
        /* Column frame allows natural content flow */
        .fc .fc-timegrid-col-frame {
            position: relative !important;
            overflow: visible !important;
            height: auto !important;
        }
        
        /* Time column should flow naturally */
        .fc .fc-timegrid-col {
            position: relative;
            height: auto !important;
        }

        /* ============================================================
           CUSTOM GRID - STRICT TIME-SLOT OWNERSHIP
           ============================================================ */
        #customCalendar {
            max-width: 1100px;
            border: 1px solid #ddd;
            background: white;
        }
        
        #customHeader {
            display: grid;
            grid-template-columns: 80px repeat(5, 1fr);
            border-bottom: 2px solid #333;
            background: #f8f9fa;
            font-weight: 600;
        }
        
        #customHeader > div {
            padding: 15px 10px;
            text-align: center;
            border-right: 1px solid #ddd;
        }
        
        #customHeader > div:first-child {
            text-align: left;
            padding-left: 15px;
        }
        
        #customGrid {
            display: grid;
            grid-template-columns: 80px repeat(5, 1fr);
        }
        
        /* Time row container - pre-generated for each hour */
        .time-row {
            display: contents; /* Direct children become grid items */
        }
        
        /* Alternating row backgrounds for better visual separation */
        .time-row:nth-child(even) .time-label {
            background: #f1f3f5;
        }
        
        .time-row:nth-child(even) .day-slot {
            background: #fafbfc;
        }
        
        .time-row:nth-child(even) .day-slot.empty {
            background: #fafbfc;
        }
        
        .time-row:nth-child(even) .day-slot:hover {
            background: #e8f3ff;
        }
        
        /* Time label cell */
        .time-label {
            grid-column: 1;
            padding: 12px 10px;
            background: #f8f9fa;
            border-right: 1px solid #ddd; /* Vertical separator */
            border-bottom: 1px solid #e0e0e0; /* Subtle horizontal grid line */
            font-size: 0.85em;
            font-weight: 600;
            color: #666;
            text-align: left;
            padding-left: 15px;
            align-self: stretch; /* Expand to match tallest cell in row */
            min-height: 52px; /* Match day-slot base height */
            display: flex;
            align-items: center; /* Vertically center time text */
        }
        
        /* Day slot - container for schedule cards */
        .day-slot {
            border-right: 1px solid #ddd; /* Vertical separator */
            border-bottom: 1px solid #e0e0e0; /* Subtle horizontal grid line */
            padding: 4px; /* Reduced padding for density */
            min-height: 52px; /* Base row height for empty slots */
            display: flex;
            flex-direction: column;
            gap: 6px; /* Vertical gap between stacked cards */
            background: white;
            position: relative;
            overflow: visible; /* Allow vertical expansion */
            box-sizing: border-box; /* Prevent width overflow */
        }
        
        .day-slot.empty {
            min-height: 52px; /* Maintain base row height */
            background: white; /* Clean appearance, no placeholder content */
        }
        
        .day-slot:hover {
            background: #f0f7ff;
            cursor: pointer;
        }
        
        .day-slot.empty:hover {
            background: #f8fbff; /* Subtle hover for empty slots */
        }
        
        /* Schedule card inside day-slot */
        .schedule-card {
            background: #3788d8;
            color: white;
            padding: 6px 8px; /* Reduced vertical padding for density */
            border-radius: 4px;
            font-size: 0.85em;
            line-height: 1.35; /* Tighter line height */
            cursor: pointer;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: transform 0.1s, box-shadow 0.1s;
            min-height: 36px; /* Consistent height for single-line names */
            max-width: 100%; /* Prevent horizontal overflow */
            box-sizing: border-box;
            flex-shrink: 0; /* Prevent compression */
        }
        
        .schedule-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 6px rgba(0,0,0,0.15);
        }
        
        .schedule-card-title {
            font-weight: 600;
            margin-bottom: 1px; /* Reduced gap for density */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.3;
        }
        
        .schedule-card-subtitle {
            font-size: 0.88em;
            opacity: 0.92;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.3;
        }
        
        /* Enhanced tooltip for schedule details */
        .schedule-tooltip {
            position: fixed;
            background: rgba(0, 0, 0, 0.92);
            color: white;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 0.85em;
            line-height: 1.5;
            z-index: 10000;
            pointer-events: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
            max-width: 280px;
            white-space: pre-line;
            display: none;
        }
        
        .schedule-tooltip.show {
            display: block;
        }
        
        .schedule-tooltip::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 20px;
            width: 0;
            height: 0;
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-bottom: 6px solid rgba(0, 0, 0, 0.92);
        }
        
        /* Control panel */
        .custom-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
        }
        
        .custom-controls button {
            padding: 8px 16px;
            border: 1px solid #007bff;
            background: white;
            color: #007bff;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .custom-controls button:hover {
            background: #007bff;
            color: white;
        }
        
        .custom-controls button.primary {
            background: #007bff;
            color: white;
        }
        
        .custom-controls button.primary:hover {
            background: #0056b3;
        }
        
        /* Week context label */
        .week-label {
            font-size: 1.1em;
            font-weight: 600;
            color: #333;
            margin: 0 15px;
        }
        
        .week-label.current-week {
            color: #007bff;
        }
        
        .week-label.current-week::before {
            content: '● ';
            color: #28a745;
        }
        
        /* Current day column highlight */
        .day-slot.current-day {
            box-shadow: inset 0 0 0 2px #007bff;
        }
        
        /* Current time row highlight */
        .time-row.current-time .time-label {
            background: #e3f2fd;
            color: #1565c0;
            font-weight: 700;
        }
        
        .time-row.current-time .day-slot {
            background: #f0f7ff;
        }
        
        /* Selected student pill */
        .student-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e3f2fd;
            border: 1px solid #007bff;
            border-radius: 20px;
            padding: 8px 12px;
            margin-bottom: 10px;
            font-size: 0.95em;
            color: #1565c0;
        }
        
        .student-pill .student-name {
            font-weight: 600;
        }
        
        .student-pill .clear-student {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            line-height: 1;
            padding: 0;
        }
        
        .student-pill .clear-student:hover {
            background: #0056b3;
        }
        
        .student-search-container {
            position: relative;
        }
        
        .student-search-container.has-selection .student-pill {
            display: inline-flex;
        }
        
        .student-search-container.has-selection #studentSearch,
        .student-search-container.has-selection #studentSelect {
            display: none;
        }
        
        /* Autocomplete styling */
        .student-autocomplete-container {
            position: relative;
            width: 100%;
        }
        
        .autocomplete-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 4px 4px;
            max-height: 250px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .autocomplete-item {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.95em;
            color: #333;
            transition: background-color 0.15s;
        }
        
        .autocomplete-item:last-child {
            border-bottom: none;
        }
        
        .autocomplete-item:hover {
            background-color: #f0f7ff;
            color: #007bff;
        }
        
        .autocomplete-item.active {
            background-color: #e3f2fd;
            color: #007bff;
            font-weight: 500;
        }
        
        .autocomplete-loading {
            padding: 12px 15px;
            color: #666;
            font-size: 0.9em;
            text-align: center;
        }
        
        .autocomplete-empty {
            padding: 12px 15px;
            color: #999;
            font-size: 0.9em;
            text-align: center;
        }
        
        /* Teacher conflict warning */
        .conflict-warning {
            display: none;
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 6px;
            padding: 12px 16px;
            margin: 15px 0;
            color: #856404;
        }
        
        .conflict-warning.show {
            display: block;
        }
        
        .conflict-warning-title {
            font-weight: 700;
            font-size: 1.05em;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .conflict-warning-title::before {
            content: '⚠️';
            font-size: 1.2em;
        }
        
        .conflict-warning-details {
            font-size: 0.95em;
            line-height: 1.5;
            margin-left: 28px;
        }


    </style>
    
    <link rel="stylesheet" href="style.css">
    
</head>
<body>

<div class="main">
    <h2>Schedule</h2>
    
    <!-- Control Panel -->
    <div class="custom-controls">
        <div style="display: flex; align-items: center;">
            <button onclick="navigateWeek(-1)">◀ Previous</button>
            <button onclick="navigateWeek(0)">Today</button>
            <button onclick="navigateWeek(1)">Next ▶</button>
            <span id="weekLabel" class="week-label"></span>
        </div>
        <div>
            <button class="primary" onclick="openScheduleModal({ isNew: true, isManual: true })">+ Add Schedule</button>
            <button onclick="openStudentsWeekModal()">📅 View Students</button>
        </div>
    </div>
    
    <!-- Active Student Banner -->
    <div id="activeStudentBanner" class="active-student-banner" style="display: none;">
        <div class="banner-content">
            <span class="banner-text">
                Scheduling for: <span id="activeStudentName"></span>
            </span>
            <button id="changeActiveStudentBtn" class="btn-change">Change</button>
        </div>
    </div>
    
    <div id='calendar'></div>
    
    <!-- Custom grid-based calendar (strict time-slot ownership) -->
    <div id="customCalendar" style="display:none;">
        <div id="customHeader"></div>
        <div id="customGrid"></div>
    </div>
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
            
            <!-- Inline validation messages -->
            <div id="formValidationError" style="display:none; background:#f8d7da; border:1px solid #f5c6cb; border-radius:4px; padding:12px; margin-bottom:15px; color:#721c24;"></div>
            
            <div class="form-group">
                <label for="studentAutocomplete">Student:</label>
                <div class="student-autocomplete-container" style="position:relative;">
                    <input type="text" id="studentAutocomplete" placeholder="Search student (type at least 2 characters)..." autocomplete="off" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 1em;">
                    <div id="studentDropdown" class="autocomplete-dropdown" style="display: none; position: absolute; width: 100%; background: white; border: 1px solid #ddd; border-top: none; border-radius: 0 0 4px 4px; max-height: 250px; overflow-y: auto; z-index: 1000; box-shadow: 0 4px 6px rgba(0,0,0,0.1);"></div>
                    <button type="button" id="changeStudentBtn" style="display:none; position:absolute; right:8px; top:10px; padding:4px 8px; font-size:0.8em; background:#007bff; color:white; border:none; border-radius:3px; cursor:pointer;">Change</button>
                </div>
                <input type="hidden" id="studentId" name="studentId">
                <div id="studentSelectedDisplay" style="display:none; margin-top:8px; padding:8px; background:#e3f2fd; border-left:3px solid #007bff; border-radius:3px;">
                    <span id="studentSelectedName" style="font-weight:600; color:#1565c0;"></span>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="classType">Class Type:</label>
                    <select id="classType" name="classType" required>
                        <option value="">-- Select --</option>
                        <option value="one_to_one" selected>1:1</option>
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
                    <div id="timeFixedDisplay" style="display:none; padding: 10px; background: #f0f7ff; border: 1px solid #007bff; border-radius: 4px; margin-bottom: 10px;">
                        <strong>Selected Time:</strong> <span id="timeFixedText"></span>
                        <button type="button" id="changeTimeBtn" style="margin-left: 10px; padding: 4px 8px; font-size: 0.85em;">Change Time</button>
                    </div>
                    <select id="timeSlot" name="timeSlot" required>
                        <option value="">-- Select Time Slot --</option>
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
            
            <div class="form-group">
                <label for="subject">Subject:</label>
                <input type="text" id="subject" name="subject" required>
            </div>
            
            <div class="form-group">
                <label for="teacherAutocomplete">Teacher:</label>
                <div class="teacher-autocomplete-container" style="position:relative;">
                    <input type="text" id="teacherAutocomplete" placeholder="Search teacher (type at least 2 characters)..." autocomplete="off" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 1em;">
                    <div id="teacherDropdown" class="autocomplete-dropdown" style="display: none;"></div>
                    <button type="button" id="changeTeacherBtn" style="display:none; position:absolute; right:8px; top:10px; padding:4px 8px; font-size:0.8em; background:#007bff; color:white; border:none; border-radius:3px; cursor:pointer;">Change</button>
                </div>
                <input type="hidden" id="teacher_id" name="teacher_id">
                <div id="teacherSelectedDisplay" style="display:none; margin-top:8px; padding:8px; background:#e3f2fd; border-left:3px solid #007bff; border-radius:3px;">
                    <span id="teacherSelectedName" style="font-weight:600; color:#1565c0;"></span>
                </div>
            </div>
            
            <!-- Teacher conflict warning -->
            <div class="conflict-warning" id="conflictWarning">
                <div class="conflict-warning-title">Teacher Scheduling Conflict</div>
                <div class="conflict-warning-details" id="conflictDetails"></div>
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
let useCustomCalendar = true; // Toggle between FullCalendar and custom grid
let currentWeekStart = null; // Track current week
let allEvents = []; // Store fetched events

// --- GLOBAL ACTIVE STUDENT STATE ---
let activeStudent = null; // { id: string, name: string }

// Load active student from localStorage on page load
function loadActiveStudent() {
    try {
        const stored = localStorage.getItem('activeStudent');
        if (stored) {
            const parsed = JSON.parse(stored);
            if (parsed && parsed.id && parsed.name) {
                activeStudent = parsed;
                console.log('Active student loaded from localStorage:', activeStudent);
                updateActiveStudentBanner();
            }
        }
    } catch (e) {
        console.warn('Failed to load active student from localStorage:', e);
    }
}

// Save active student to localStorage
function saveActiveStudent() {
    try {
        if (activeStudent) {
            localStorage.setItem('activeStudent', JSON.stringify(activeStudent));
        } else {
            localStorage.removeItem('activeStudent');
        }
    } catch (e) {
        console.warn('Failed to save active student to localStorage:', e);
    }
}

/**
 * Set the active student
 * @param {Object} student - { id: string, name: string }
 */
function setActiveStudent(student) {
    if (student && typeof student === 'object' && student.id && student.name) {
        activeStudent = {
            id: student.id,
            name: student.name
        };
        console.log('Active student set:', activeStudent);
        
        // Save to localStorage
        saveActiveStudent();
        
        // Update and show banner
        updateActiveStudentBanner();
    } else {
        console.warn('Invalid student object provided to setActiveStudent:', student);
    }
}

/**
 * Clear the active student
 */
function clearActiveStudent() {
    activeStudent = null;
    console.log('Active student cleared');
    
    // Remove from localStorage
    saveActiveStudent();
    
    // Hide banner and re-enable student field
    hideActiveStudentBanner();
    enableStudentField();
}

/**
 * Get the current active student
 * @returns {Object|null} - { id: string, name: string } or null
 */
function getActiveStudent() {
    return activeStudent;
}

/**
 * Update the active student banner display
 */
function updateActiveStudentBanner() {
    const banner = document.getElementById('activeStudentBanner');
    const nameEl = document.getElementById('activeStudentName');
    
    if (activeStudent && banner && nameEl) {
        nameEl.textContent = activeStudent.name;
        banner.style.display = 'block';
    }
}

/**
 * Hide the active student banner
 */
function hideActiveStudentBanner() {
    const banner = document.getElementById('activeStudentBanner');
    if (banner) {
        banner.style.display = 'none';
    }
}

/**
 * Re-enable the student field in the form
 */
function enableStudentField() {
    const studentAutocomplete = document.getElementById('studentAutocomplete');
    const changeBtn = document.getElementById('changeStudentBtn');
    
    if (studentAutocomplete) {
        studentAutocomplete.style.display = '';
        studentAutocomplete.disabled = false;
        studentAutocomplete.value = '';
        studentAutocomplete.focus();
    }
    
    if (changeBtn) {
        changeBtn.style.display = 'none';
    }
    
    // Clear selected student display
    const selectedDisplay = document.getElementById('studentSelectedDisplay');
    const selectedName = document.getElementById('studentSelectedName');
    const studentIdInput = document.getElementById('studentId');
    
    if (selectedDisplay) selectedDisplay.style.display = 'none';
    if (selectedName) selectedName.textContent = '';
    if (studentIdInput) studentIdInput.value = '';
}

// --- CUSTOM CALENDAR IMPLEMENTATION ---

// Initialize custom calendar structure
function initCustomCalendar() {
    const customCal = document.getElementById('customCalendar');
    const fullCal = document.getElementById('calendar');
    
    console.log('initCustomCalendar called, useCustomCalendar:', useCustomCalendar);
    console.log('customCalendar element:', customCal);
    console.log('calendar element:', fullCal);
    
    if (useCustomCalendar) {
        customCal.style.display = 'block';
        fullCal.style.display = 'none';
        renderCustomCalendar();
    } else {
        customCal.style.display = 'none';
        fullCal.style.display = 'block';
    }
}

// Get Monday of current week
function getWeekStart(date = new Date()) {
    const d = new Date(date);
    const day = d.getDay();
    const diff = d.getDate() - day + (day === 0 ? -6 : 1); // Adjust for Monday
    return new Date(d.setDate(diff));
}

// Format date as YYYY-MM-DD
function formatDate(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

// Get date + time string for event matching
function getEventKey(date, time) {
    return `${formatDate(date)}T${time}`;
}

// Render custom calendar with strict time-slot ownership
function renderCustomCalendar() {
    if (!currentWeekStart) {
        currentWeekStart = getWeekStart();
    }
    
    const header = document.getElementById('customHeader');
    const grid = document.getElementById('customGrid');
    
    if (!header || !grid) {
        console.error('Calendar elements not found');
        return;
    }
    
    // Update week label (safe to fail)
    try {
        updateWeekLabel();
    } catch (e) {
        console.warn('Week label update failed:', e);
    }
    
    // Generate header row (Time | Mon | Tue | Wed | Thu | Fri)
    const weekDays = [];
    for (let i = 0; i < 5; i++) {
        const d = new Date(currentWeekStart);
        d.setDate(d.getDate() + i);
        weekDays.push(d);
    }
    
    // Get today's date for highlighting
    const today = new Date();
    const todayStr = formatDate(today);
    const currentHour = today.getHours();
    const currentTimeSlot = String(currentHour).padStart(2, '0') + ':00';
    
    const dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
    header.innerHTML = `
        <div>Time</div>
        ${weekDays.map((d, i) => `
            <div>${dayNames[i]}<br><span style="font-weight:400; font-size:0.9em;">${d.getMonth()+1}/${d.getDate()}</span></div>
        `).join('')}
    `;
    
    // Generate time rows (8am - 6pm = 10 hours)
    const timeSlots = [
        '08:00', '09:00', '10:00', '11:00', '12:00',
        '13:00', '14:00', '15:00', '16:00', '17:00'
    ];
    
    grid.innerHTML = ''; // Clear existing
    
    timeSlots.forEach(time => {
        // Create time row container
        const timeRow = document.createElement('div');
        timeRow.className = 'time-row';
        timeRow.dataset.time = time;
        
        // Highlight current time row
        if (time === currentTimeSlot) {
            timeRow.classList.add('current-time');
        }
        
        // Time label
        const timeLabel = document.createElement('div');
        timeLabel.className = 'time-label';
        timeLabel.textContent = formatTime(time);
        timeRow.appendChild(timeLabel);
        
        // Day slots (Mon - Fri)
        weekDays.forEach((date, dayIndex) => {
            const daySlot = document.createElement('div');
            daySlot.className = 'day-slot';
            daySlot.dataset.date = formatDate(date);
            daySlot.dataset.time = time;
            daySlot.dataset.day = dayIndex;
            
            // Highlight today's column
            if (formatDate(date) === todayStr) {
                daySlot.classList.add('current-day');
            }
            
            // Find events matching this time-slot
            const matchingEvents = findEventsForSlot(date, time);
            
            if (matchingEvents.length === 0) {
                daySlot.classList.add('empty');
            } else {
                // Render schedule cards ONLY inside their matching slot
                matchingEvents.forEach(event => {
                    const card = createScheduleCard(event);
                    daySlot.appendChild(card);
                });
            }
            
            // Click handler for empty slot
                daySlot.addEventListener('click', (e) => {
                    // Only open modal if clicking on empty slot or the slot itself
                    if (e.target === daySlot || daySlot.classList.contains('empty')) {
                        openScheduleModal({
                            isNew: true,
                            start: `${formatDate(date)}T${time}`,
                            fromSlot: true
                        });
                    }
                });
            
            timeRow.appendChild(daySlot);
        });
        
        grid.appendChild(timeRow);
    });
}

// Format time (07:00 -> 7:00 AM)
function formatTime(time24) {
    const [h, m] = time24.split(':');
    const hour = parseInt(h);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour === 0 ? 12 : hour > 12 ? hour - 12 : hour;
    return `${hour12}:${m} ${ampm}`;
}

// Find events for specific time slot
function findEventsForSlot(date, time) {
    const dateStr = formatDate(date);
    
    return allEvents.filter(event => {
        if (!event.start) return false;
        
        // Parse event start time (format: "2025-01-06 07:00:00" or "2025-01-06T07:00:00")
        const eventStart = new Date(event.start.replace(' ', 'T'));
        const eventDate = formatDate(eventStart);
        const eventHour = String(eventStart.getHours()).padStart(2, '0') + ':00';
        
        // Match if same date and hour
        return eventDate === dateStr && eventHour === time;
    });
}

// Create schedule card element
function createScheduleCard(event) {
    const card = document.createElement('div');
    card.className = 'schedule-card';
    card.dataset.eventId = event.id;
    
    // Extract event details from extendedProps
    const props = event.extendedProps || {};
    const teacher = props.teacher || 'Teacher';
    const student = props.studentName || event.title;
    const program = props.subject || 'Subject';
    const sessionType = props.classType === 'one_to_one' ? '1:1' : (props.classType || 'Session');
    
    // Set background color based on student mode
    if (props.studentMode === 'offline') {
        card.style.backgroundColor = '#007bff';
    } else {
        card.style.backgroundColor = '#28a745';
    }
    
    // Simplified 2-line format: student name and subject only
    const title = document.createElement('div');
    title.className = 'schedule-card-title';
    title.textContent = student;
    
    const subtitle = document.createElement('div');
    subtitle.className = 'schedule-card-subtitle';
    subtitle.textContent = program;
    
    card.appendChild(title);
    card.appendChild(subtitle);
    
    // Enhanced hover tooltip with full details
    let tooltipEl = null;
    card.addEventListener('mouseenter', (e) => {
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'schedule-tooltip show';
        
        const startTime = new Date(event.start.replace(' ', 'T'));
        const endTime = event.end ? new Date(event.end.replace(' ', 'T')) : null;
        const timeStr = formatTime(String(startTime.getHours()).padStart(2, '0') + ':00');
        const endStr = endTime ? formatTime(String(endTime.getHours()).padStart(2, '0') + ':00') : '';
        
        tooltipEl.innerHTML = `<strong>📚 ${student}</strong><br>` +
                             `👤 Teacher: ${teacher}<br>` +
                             `📖 Program: ${program}<br>` +
                             `🎯 Type: ${sessionType}<br>` +
                             `⏰ Time: ${timeStr}${endStr ? ' - ' + endStr : ''}<br>` +
                             (props.notes ? `📝 ${props.notes}` : '');
        
        document.body.appendChild(tooltipEl);
        
        const rect = card.getBoundingClientRect();
        tooltipEl.style.left = rect.left + 'px';
        tooltipEl.style.top = (rect.bottom + 8) + 'px';
    });
    
    card.addEventListener('mouseleave', () => {
        if (tooltipEl && tooltipEl.parentNode) {
            tooltipEl.parentNode.removeChild(tooltipEl);
            tooltipEl = null;
        }
    });
    
    // Click handler to edit - full details in modal
    card.addEventListener('click', (e) => {
        e.stopPropagation();
        // Remove tooltip on click
        if (tooltipEl && tooltipEl.parentNode) {
            tooltipEl.parentNode.removeChild(tooltipEl);
            tooltipEl = null;
        }
        openScheduleModal({
            isNew: false,
            event: event
        });
    });
    
    return card;
}

// Fetch events from server
function fetchEvents() {
    fetch('events.php')
        .then(r => r.json())
        .then(events => {
            allEvents = events;
            if (useCustomCalendar) {
                renderCustomCalendar();
            } else if (calendar) {
                calendar.refetchEvents();
            }
        })
        .catch(err => {
            console.error('Failed to fetch events:', err);
        });
}

// Navigation controls
function navigateWeek(direction) {
    if (!currentWeekStart) currentWeekStart = getWeekStart();
    
    if (direction === 0) {
        // Today button - navigate to current week
        currentWeekStart = getWeekStart(new Date());
    } else {
        currentWeekStart.setDate(currentWeekStart.getDate() + (direction * 7));
    }
    
    if (useCustomCalendar) {
        renderCustomCalendar();
        
        // Auto-scroll to current time slot if navigating to today
        if (direction === 0) {
            setTimeout(() => {
                const currentTimeRow = document.querySelector('.time-row.current-time');
                if (currentTimeRow) {
                    currentTimeRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        }
    } else if (calendar) {
        if (direction > 0) calendar.next();
        else if (direction < 0) calendar.prev();
        else calendar.today();
    }
}

// Update week label with date range and current week indicator
function updateWeekLabel() {
    const weekLabel = document.getElementById('weekLabel');
    if (!weekLabel || !currentWeekStart) return;
    
    const weekEnd = new Date(currentWeekStart);
    weekEnd.setDate(weekEnd.getDate() + 4); // Friday
    
    const today = new Date();
    const todayWeekStart = getWeekStart(today);
    const isCurrentWeek = formatDate(currentWeekStart) === formatDate(todayWeekStart);
    
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const startMonth = monthNames[currentWeekStart.getMonth()];
    const endMonth = monthNames[weekEnd.getMonth()];
    const startDay = currentWeekStart.getDate();
    const endDay = weekEnd.getDate();
    const year = currentWeekStart.getFullYear();
    
    let labelText = `Week of ${startMonth} ${startDay}`;
    if (startMonth !== endMonth) {
        labelText += ` – ${endMonth} ${endDay}`;
    } else {
        labelText += ` – ${endDay}`;
    }
    labelText += `, ${year}`;
    
    weekLabel.textContent = labelText;
    weekLabel.className = 'week-label';
    if (isCurrentWeek) {
        weekLabel.classList.add('current-week');
    }
}

// Toggle between custom and FullCalendar
function toggleCalendarMode() {
    useCustomCalendar = !useCustomCalendar;
    initCustomCalendar();
    fetchEvents();
}

// --- FIELD LOCKING MECHANISM ---

function resetFieldLocking() {
    // Hide "Change" buttons
    document.getElementById('changeStudentBtn').style.display = 'none';
    document.getElementById('changeTeacherBtn').style.display = 'none';
    
    // Show input fields, hide selected displays
    document.getElementById('studentAutocomplete').style.display = '';
    document.getElementById('teacherAutocomplete').style.display = '';
    document.getElementById('studentSelectedDisplay').style.display = 'none';
    document.getElementById('teacherSelectedDisplay').style.display = 'none';
    
    // Enable inputs
    document.getElementById('studentAutocomplete').disabled = false;
    document.getElementById('teacherAutocomplete').disabled = false;
}

function lockStudentField(studentName) {
    document.getElementById('studentAutocomplete').style.display = 'none';
    document.getElementById('studentSelectedDisplay').style.display = 'block';
    document.getElementById('studentSelectedName').textContent = studentName;
    document.getElementById('changeStudentBtn').style.display = 'inline-block';
}

function unlockStudentField() {
    document.getElementById('studentAutocomplete').style.display = '';
    document.getElementById('studentAutocomplete').value = '';
    document.getElementById('studentAutocomplete').focus();
    document.getElementById('studentSelectedDisplay').style.display = 'none';
    document.getElementById('changeStudentBtn').style.display = 'none';
    document.getElementById('studentId').value = '';
    studentActiveIndex = -1;
}

function lockTeacherField(teacherName) {
    document.getElementById('teacherAutocomplete').style.display = 'none';
    document.getElementById('teacherSelectedDisplay').style.display = 'block';
    document.getElementById('teacherSelectedName').textContent = teacherName;
    document.getElementById('changeTeacherBtn').style.display = 'inline-block';
}

function unlockTeacherField() {
    document.getElementById('teacherAutocomplete').style.display = '';
    document.getElementById('teacherAutocomplete').value = '';
    document.getElementById('teacherAutocomplete').focus();
    document.getElementById('teacherSelectedDisplay').style.display = 'none';
    document.getElementById('changeTeacherBtn').style.display = 'none';
    document.getElementById('teacher_id').value = '';
    teacherActiveIndex = -1;
    
    // Clear conflict warning when changing teacher
    const conflictWarning = document.getElementById('conflictWarning');
    conflictWarning.classList.remove('show');
}

function showValidationError(message) {
    const errorEl = document.getElementById('formValidationError');
    errorEl.textContent = message;
    errorEl.style.display = 'block';
    errorEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function clearValidationError() {
    const errorEl = document.getElementById('formValidationError');
    errorEl.style.display = 'none';
    errorEl.textContent = '';
}

// --- MODAL FUNCTIONS ---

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
    const timeFixedDisplay = document.getElementById('timeFixedDisplay');
    const timeSlot = document.getElementById('timeSlot');
    const timeFixedText = document.getElementById('timeFixedText');
    const formValidationError = document.getElementById('formValidationError');
    
    // Clear validation message
    formValidationError.style.display = 'none';
    formValidationError.textContent = '';
    
    timeFixedDisplay.style.display = 'none';
    timeSlot.style.display = '';
    timeSlot.disabled = false;
    timeSlot.removeAttribute('data-preselected');
    
    document.querySelector('input[name="scheduleType"][value="regular"]').checked = true;
    irregularDaysEl.style.display = 'none';
    
    // Reset field locking UI
    resetFieldLocking();

    if (data.isNew) {
        document.getElementById('modalTitle').textContent = 'Add Schedule';
        document.getElementById('eventId').value = '';
        document.getElementById('deleteBtn').style.display = 'none';
        document.getElementById('studentAutocomplete').value = '';
        document.getElementById('studentId').value = '';
        document.getElementById('teacherAutocomplete').value = '';
        document.getElementById('teacher_id').value = '';
        document.getElementById('subject').value = '';
        
        // Check if there's an active student
        const activeStudent = getActiveStudent();
        if (activeStudent && data.fromSlot) {
            // Pre-populate student field with active student and hide it
            document.getElementById('studentAutocomplete').value = activeStudent.full_name;
            document.getElementById('studentId').value = activeStudent.id;
            document.getElementById('studentAutocomplete').style.display = 'none';
            document.getElementById('studentAutocomplete').disabled = true;
            
            // Focus on teacher field instead
            setTimeout(() => {
                document.getElementById('teacherAutocomplete').focus();
            }, 100);
        } else {
            // Auto-focus student autocomplete after short delay
            setTimeout(() => {
                document.getElementById('studentAutocomplete').focus();
            }, 100);
        }

        // If slot was selected from calendar, populate time slot
        if (data.start) {
            const startDateTime = new Date(data.start);
            const startStr = startDateTime.toTimeString().slice(0, 5);
            const endDateTime = data.end ? new Date(data.end) : new Date(startDateTime.getTime() + 60 * 60 * 1000);
            const endStr = endDateTime.toTimeString().slice(0, 5);
            const timeSlotValue = startStr + '-' + endStr;

            // Set the time slot value
            timeSlot.value = timeSlotValue;

            if (data.fromSlot) {
                // Time was selected from calendar - show as read-only with option to change
                timeSlot.style.display = 'none';
                timeSlot.disabled = true;
                timeSlot.setAttribute('data-preselected', 'true');
                
                const dayOfWeek = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][startDateTime.getDay()];
                const dateStr = `${startDateTime.getMonth() + 1}/${startDateTime.getDate()}/${startDateTime.getFullYear()}`;
                
                timeFixedText.textContent = `${dayOfWeek}, ${dateStr} at ${startStr} – ${endStr}`;
                timeFixedDisplay.style.display = 'block';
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
            // Set autocomplete field and hidden ID on edit
            if (data.event.extendedProps) {
                if (data.event.extendedProps.studentName) {
                    document.getElementById('studentAutocomplete').value = data.event.extendedProps.studentName;
                }
                if (data.event.extendedProps.studentId) {
                    document.getElementById('studentId').value = data.event.extendedProps.studentId;
                }
            }
            // event.start and event.end are Date objects or strings (handle SQL datetime format)
            const startStr = data.event.start || '';
            const sDate = (data.event.start instanceof Date) ? data.event.start : new Date(String(startStr).replace(' ', 'T'));
            const startTime = sDate.toTimeString().slice(0, 5);
            let endTime = '';
            if (data.event.end) {
                const endStr = data.event.end || '';
                const eDate = (data.event.end instanceof Date) ? data.event.end : new Date(String(endStr).replace(' ', 'T'));
                endTime = eDate.toTimeString().slice(0, 5);
            }
            
            // Set time slot
            if (startTime && endTime) {
                const timeSlotValue = startTime + '-' + endTime;
                document.getElementById('timeSlot').value = timeSlotValue;
            }
            
            document.getElementById('classType').value = data.event.extendedProps.classType || '';
            document.getElementById('subject').value = data.event.extendedProps.subject || '';
            if (data.event.extendedProps && data.event.extendedProps.teacherId) {
                document.getElementById('teacher_id').value = data.event.extendedProps.teacherId;
                // Set teacher name in autocomplete input
                if (data.event.extendedProps.teacher) {
                    document.getElementById('teacherAutocomplete').value = data.event.extendedProps.teacher;
                }
            }
            // set regular flag for delete behavior
            if (data.event.extendedProps && typeof data.event.extendedProps.isRegular !== 'undefined') {
                document.getElementById('isRegular').value = data.event.extendedProps.isRegular ? '1' : '0';
            } else {
                document.getElementById('isRegular').value = '0';
            }
        }
    }
}

// Stub for clearStudentHighlights - will be fully defined in DOMContentLoaded
let clearStudentHighlights = () => {};
// Function to close modal
function closeScheduleModal() {
    modal.style.display = 'none';
    // clear any preview/highlight when modal closes
    clearStudentHighlights();
    // Re-enable student field in case it was disabled for active student
    enableStudentField();
}

// Close modal on X button
closeBtn.addEventListener('click', closeScheduleModal);

// Close modal on Cancel button
cancelBtn.addEventListener('click', closeScheduleModal);

// "Change Time" button handler
document.getElementById('changeTimeBtn').addEventListener('click', function() {
    const timeSlot = document.getElementById('timeSlot');
    const timeFixedDisplay = document.getElementById('timeFixedDisplay');
    
    timeSlot.style.display = '';
    timeSlot.disabled = false;
    timeSlot.removeAttribute('data-preselected');
    timeFixedDisplay.style.display = 'none';
});

// Close modal on outside click
window.addEventListener('click', function(event) {
    if (event.target === modal) {
        closeScheduleModal();
    }
});

// Student autocomplete with API search
let studentSearchDebounceTimer;
let studentActiveIndex = -1;
const studentAutocompleteInput = document.getElementById('studentAutocomplete');
const studentDropdown = document.getElementById('studentDropdown');
const studentIdInput = document.getElementById('studentId');

if (studentAutocompleteInput) {
    studentAutocompleteInput.addEventListener('input', function() {
        clearTimeout(studentSearchDebounceTimer);
        const query = this.value.trim();
        
        // Clear student ID when user types new query
        if (query.length > 0) {
            studentIdInput.value = '';
        }
        
        // Reset active index
        studentActiveIndex = -1;
        
        // Close dropdown and clear if empty
        if (query.length < 2) {
            studentDropdown.style.display = 'none';
            return;
        }
        
        // Show loading state
        studentDropdown.innerHTML = '<div class="autocomplete-loading">Searching...</div>';
        studentDropdown.style.display = 'block';
        
        // Debounce API call by 300ms
        studentSearchDebounceTimer = setTimeout(() => {
            fetch(`./api/students/search.php?q=${encodeURIComponent(query)}`)
                .then(r => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then(students => {
                    if (!students || students.length === 0) {
                        studentDropdown.innerHTML = '<div class="autocomplete-empty">No students found</div>';
                        return;
                    }
                    
                    // Render max 10 students
                    const html = students.slice(0, 10).map(student => 
                        `<div class="autocomplete-item" data-id="${student.id}" data-name="${student.full_name}">${student.full_name}</div>`
                    ).join('');
                    
                    studentDropdown.innerHTML = html;
                    studentActiveIndex = -1;
                    
                    // Attach click handlers to each item
                    studentDropdown.querySelectorAll('.autocomplete-item').forEach(item => {
                        item.addEventListener('click', function() {
                            const id = this.getAttribute('data-id');
                            const name = this.getAttribute('data-name');
                            
                            // Fill input and hidden field
                            studentAutocompleteInput.value = name;
                            studentIdInput.value = id;
                            
                            // Close dropdown
                            studentDropdown.style.display = 'none';
                            studentActiveIndex = -1;
                            
                            // Lock field after selection
                            lockStudentField(name);
                            
                            // Clear validation error
                            clearValidationError();
                        });
                    });
                })
                .catch(err => {
                    console.error('Student search failed:', err);
                    studentDropdown.innerHTML = '<div class="autocomplete-empty">Search error. Please try again.</div>';
                });
        }, 300);
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target !== studentAutocompleteInput && !studentDropdown.contains(e.target)) {
            studentDropdown.style.display = 'none';
        }
    });
    
    // Keyboard navigation
    studentAutocompleteInput.addEventListener('keydown', function(e) {
        const items = studentDropdown.querySelectorAll('.autocomplete-item');
        const isDropdownOpen = studentDropdown.style.display === 'block' && items.length > 0;
        
        if (e.key === 'Escape') {
            studentDropdown.style.display = 'none';
            studentActiveIndex = -1;
            return;
        }
        
        if (!isDropdownOpen) return;
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            studentActiveIndex = (studentActiveIndex + 1) % items.length;
            updateStudentActiveItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            studentActiveIndex = studentActiveIndex <= 0 ? items.length - 1 : studentActiveIndex - 1;
            updateStudentActiveItem(items);
        } else if (e.key === 'Enter') {
            if (studentActiveIndex >= 0 && studentActiveIndex < items.length) {
                e.preventDefault();
                items[studentActiveIndex].click();
            }
        }
    });
}

function updateStudentActiveItem(items) {
    items.forEach((item, index) => {
        if (index === studentActiveIndex) {
            item.classList.add('active');
            item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } else {
            item.classList.remove('active');
        }
    });
}

document.getElementById('changeStudentBtn').addEventListener('click', function(e) {
    e.preventDefault();
    unlockStudentField();
});

// Teacher autocomplete with API search
let teacherSearchDebounceTimer;
let teacherActiveIndex = -1;
const teacherAutocompleteInput = document.getElementById('teacherAutocomplete');
const teacherDropdown = document.getElementById('teacherDropdown');
const teacherIdInput = document.getElementById('teacher_id');

if (teacherAutocompleteInput) {
    teacherAutocompleteInput.addEventListener('input', function() {
        clearTimeout(teacherSearchDebounceTimer);
        const query = this.value.trim();
        
        // Clear teacher ID when user types new query
        if (query.length > 0) {
            teacherIdInput.value = '';
        }
        
        // Reset active index
        teacherActiveIndex = -1;
        
        // Close dropdown and clear if empty
        if (query.length < 2) {
            teacherDropdown.style.display = 'none';
            return;
        }
        
        // Show loading state
        teacherDropdown.innerHTML = '<div class="autocomplete-loading">Searching...</div>';
        teacherDropdown.style.display = 'block';
        
        // Debounce API call by 300ms
        teacherSearchDebounceTimer = setTimeout(() => {
            fetch(`./api/teachers/search.php?q=${encodeURIComponent(query)}`)
                .then(r => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then(teachers => {
                    if (!teachers || teachers.length === 0) {
                        teacherDropdown.innerHTML = '<div class="autocomplete-empty">No teachers found</div>';
                        return;
                    }
                    
                    // Render max 10 teachers
                    const html = teachers.slice(0, 10).map(teacher => 
                        `<div class="autocomplete-item" data-id="${teacher.id}" data-name="${teacher.full_name}">${teacher.full_name}</div>`
                    ).join('');
                    
                    teacherDropdown.innerHTML = html;
                    teacherActiveIndex = -1;
                    
                    // Attach click handlers to each item
                    teacherDropdown.querySelectorAll('.autocomplete-item').forEach(item => {
                        item.addEventListener('click', function() {
                            const teacherId = this.getAttribute('data-id');
                            const teacherName = this.getAttribute('data-name');
                            
                            teacherAutocompleteInput.value = teacherName;
                            teacherIdInput.value = teacherId;
                            teacherDropdown.style.display = 'none';
                            teacherActiveIndex = -1;
                            
                            // Lock field after selection
                            lockTeacherField(teacherName);
                            
                            // Trigger conflict check after teacher selection
                            checkTeacherConflict();
                        });
                    });
                })
                .catch(err => {
                    console.error('Teacher search failed:', err);
                    teacherDropdown.innerHTML = '<div class="autocomplete-empty">Search error. Please try again.</div>';
                });
        }, 300);
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (e.target !== teacherAutocompleteInput && !teacherDropdown.contains(e.target)) {
            teacherDropdown.style.display = 'none';
        }
    });
    
    // Keyboard navigation
    teacherAutocompleteInput.addEventListener('keydown', function(e) {
        const items = teacherDropdown.querySelectorAll('.autocomplete-item');
        const isDropdownOpen = teacherDropdown.style.display === 'block' && items.length > 0;
        
        if (e.key === 'Escape') {
            teacherDropdown.style.display = 'none';
            teacherActiveIndex = -1;
            return;
        }
        
        if (!isDropdownOpen) return;
        
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            teacherActiveIndex = (teacherActiveIndex + 1) % items.length;
            updateTeacherActiveItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            teacherActiveIndex = teacherActiveIndex <= 0 ? items.length - 1 : teacherActiveIndex - 1;
            updateTeacherActiveItem(items);
        } else if (e.key === 'Enter') {
            if (teacherActiveIndex >= 0 && teacherActiveIndex < items.length) {
                e.preventDefault();
                items[teacherActiveIndex].click();
            }
        }
    });
}

function updateTeacherActiveItem(items) {
    items.forEach((item, index) => {
        if (index === teacherActiveIndex) {
            item.classList.add('active');
            item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } else {
            item.classList.remove('active');
        }
    });
}

document.getElementById('changeTeacherBtn').addEventListener('click', function(e) {
    e.preventDefault();
    unlockTeacherField();
});

// Toggle irregular days UI
document.querySelectorAll('input[name="scheduleType"]').forEach(function(r){
    r.addEventListener('change', function(){
        if (this.value === 'irregular') irregularDaysEl.style.display = '';
        else irregularDaysEl.style.display = 'none';
    });
});

// Teacher conflict detection
let hasTeacherConflict = false;
let conflictCheckInProgress = false;

function checkTeacherConflict() {
    const teacherId = document.getElementById('teacher_id').value;
    const timeSlotValue = document.getElementById('timeSlot').value;
    const conflictWarning = document.getElementById('conflictWarning');
    const conflictDetails = document.getElementById('conflictDetails');
    const saveBtn = document.querySelector('.btn-save');
    const currentEventId = document.getElementById('eventId').value;
    
    // Reset conflict state
    hasTeacherConflict = false;
    conflictWarning.classList.remove('show');
    if (saveBtn) saveBtn.disabled = false;
    
    // Only check if both teacher and time are selected
    if (!teacherId || !timeSlotValue) return;
    
    // Parse selected time slot
    const [startTime] = timeSlotValue.split('-');
    
    // Check schedule type and days
    const scheduleType = document.querySelector('input[name="scheduleType"]:checked').value;
    let daysToCheck = [];
    
    if (scheduleType === 'regular') {
        daysToCheck = [1, 2, 3, 4, 5]; // Mon-Fri
    } else {
        // Get selected irregular days
        daysToCheck = Array.from(document.querySelectorAll('input[name="days[]"]:checked')).map(x => parseInt(x.value));
        if (daysToCheck.length === 0) return; // No days selected yet
    }
    
    // Get current week start date to build actual dates
    const weekStart = currentWeekStart || getWeekStart();
    
    // Check each day via API
    conflictCheckInProgress = true;
    let conflictFound = false;
    let checksCompleted = 0;
    const teacherName = document.getElementById('teacherAutocomplete').value;
    const timeDisplay = formatTime(startTime);
    
    daysToCheck.forEach(dayOffset => {
        const checkDate = new Date(weekStart);
        checkDate.setDate(checkDate.getDate() + (dayOffset - 1));
        const dateStr = formatDate(checkDate);
        
        // Build API URL
        let apiUrl = `./api/schedules/check-conflict.php?teacher_id=${encodeURIComponent(teacherId)}&date=${dateStr}&time=${startTime}`;
        if (currentEventId) {
            apiUrl += `&event_id=${encodeURIComponent(currentEventId)}`;
        }
        
        fetch(apiUrl)
            .then(r => {
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                return r.json();
            })
            .then(data => {
                checksCompleted++;
                if (data.conflict && !conflictFound) {
                    conflictFound = true;
                    hasTeacherConflict = true;
                    // Show conflict message
                    conflictDetails.textContent = `${teacherName} is already scheduled at ${timeDisplay} this week.`;
                    conflictWarning.classList.add('show');
                    if (saveBtn) saveBtn.disabled = true;
                }
                // If all checks completed and no conflict found, ensure warning is hidden
                if (checksCompleted === daysToCheck.length && !conflictFound) {
                    conflictCheckInProgress = false;
                }
            })
            .catch(err => {
                console.error('Conflict check failed:', err);
                checksCompleted++;
                if (checksCompleted === daysToCheck.length) {
                    conflictCheckInProgress = false;
                }
            });
    });
}

// Add event listeners for conflict checking
// Note: Teacher conflict is checked in autocomplete click handler
document.getElementById('timeSlot').addEventListener('change', checkTeacherConflict);

// Check conflicts when irregular days change
document.querySelectorAll('input[name="days[]"]').forEach(function(checkbox) {
    checkbox.addEventListener('change', checkTeacherConflict);
});

// Check conflicts when schedule type changes
document.querySelectorAll('input[name="scheduleType"]').forEach(function(radio) {
    radio.addEventListener('change', checkTeacherConflict);
});

// Handle form submission
scheduleForm.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    clearValidationError();
    
    // Validate required fields
    const studentId = document.getElementById('studentId').value;
    const teacherId = document.getElementById('teacher_id').value;
    const classType = document.getElementById('classType').value;
    const subject = document.getElementById('subject').value;
    const timeSlotEl = document.getElementById('timeSlot');
    const timeSlotValue = timeSlotEl.value;
    const isPreselected = timeSlotEl.hasAttribute('data-preselected');
    const scheduleType = document.querySelector('input[name="scheduleType"]:checked').value;
    
    // Validation checks with inline error messages
    if (!studentId) {
        showValidationError('Please select a student before saving.');
        return;
    }
    
    let days = [];
    
    if (scheduleType === 'regular') {
        days = ['1', '2', '3', '4', '5'];
    } else {
        days = Array.from(document.querySelectorAll('input[name="days[]"]:checked')).map(x => x.value);
        if (days.length === 0) {
            showValidationError('Please select at least one day for irregular schedule.');
            return;
        }
    }
    
    if (!timeSlotValue) {
        showValidationError('Time slot value is missing.');
        return;
    }
    
    const [startTime, endTime] = timeSlotValue.split('-');
    
    // Check for student conflict if we have an active student
    const activeStudent = getActiveStudent();
    if (activeStudent && activeStudent.id === studentId) {
        // Get the date for conflict checking (use current week start for regular schedules)
        let conflictCheckDate = null;
        if (scheduleType === 'regular') {
            // For regular schedules, check Monday of current week
            const today = new Date();
            const monday = new Date(today);
            monday.setDate(today.getDate() - today.getDay() + 1);
            conflictCheckDate = monday;
        } else {
            // For irregular schedules, check the first selected day
            if (days.length > 0) {
                const today = new Date();
                const firstDay = parseInt(days[0]);
                const checkDate = new Date(today);
                checkDate.setDate(today.getDate() - today.getDay() + firstDay);
                conflictCheckDate = checkDate;
            }
        }
        
        if (conflictCheckDate) {
            const dateStr = conflictCheckDate.toISOString().split('T')[0];
            const apiUrl = `./api/schedules/check-student-conflict.php?student_id=${encodeURIComponent(studentId)}&date=${dateStr}&time=${startTime}`;
            
            // Synchronous check - wait for response before proceeding
            const conflictCheck = fetch(apiUrl)
                .then(r => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    return r.json();
                })
                .then(data => {
                    if (data.conflict) {
                        showValidationError('Student already scheduled at this time');
                        return false;
                    }
                    return true;
                })
                .catch(err => {
                    console.error('Student conflict check failed:', err);
                    // Allow submission to continue if conflict check fails
                    return true;
                });
            
            // Wait for conflict check to complete
            const canProceed = await conflictCheck;
            if (!canProceed) {
                return;
            }
        }
    }
    
    const payload = {
        studentId: studentId,
        classType: classType,
        startTime: startTime,
        endTime: endTime,
        subject: subject,
        teacherId: teacherId,
        scheduleType: scheduleType,
        days: days
    };
    const eventId = document.getElementById('eventId').value;
    const url = eventId ? 'update_event.php' : 'save_event.php';
    if (eventId) payload.id = eventId;

    // --- ACTIVE STUDENT STATE MANAGEMENT ---
    if (!getActiveStudent()) {
        // Get student name from the selected display
        const studentNameEl = document.getElementById('studentSelectedName');
        const studentName = studentNameEl ? studentNameEl.textContent.trim() : '';
        
        if (studentId && studentName) {
            setActiveStudent({ id: studentId, name: studentName });
        }
    }
    // If activeStudent already exists, do nothing (do NOT overwrite)

    // Disable save button to prevent duplicate submits and show loading state
    const saveBtn = scheduleForm.querySelector('.btn-save');
    const originalText = saveBtn.textContent;
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';
    }

    console.log('Form submission started');
    console.log('studentId:', studentId);
    console.log('teacherId:', teacherId);
    console.log('classType:', classType);
    console.log('subject:', subject);
    console.log('timeSlotValue:', timeSlotValue);
    console.log('scheduleType:', scheduleType);
    console.log('days:', days);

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
            showValidationError('Error saving schedule: ' + (resp.message || JSON.stringify(resp)));
            throw new Error('Save failed');
        }
        return resp;
    })
    .then(resp => {
        closeScheduleModal();
        // Refresh calendar (custom or FullCalendar)
        if (useCustomCalendar) {
            fetchEvents();
        } else if (calendar) {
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
            // Refresh calendar (custom or FullCalendar)
            if (useCustomCalendar) {
                fetchEvents();
            } else if (calendar) {
                calendar.refetchEvents();
            }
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
        // Load active student from localStorage
        loadActiveStudent();
        
        // --- CALENDAR DEBUG INIT ---
        const customCalEl = document.getElementById('customCalendar');
        if (!document.getElementById('calendar')) {
            console.error('Calendar container #calendar not found in DOM');
        }
        if (!customCalEl) {
            console.error('Custom calendar container #customCalendar not found in DOM');
        }
        // Ensure custom calendar is visible and has height
        if (customCalEl) {
            customCalEl.style.display = 'block';
            customCalEl.style.minHeight = '600px';
        }

        // Prevent multiple initializations
        if (window._calendarInitialized) {
            console.warn('Calendar already initialized');
            return;
        }
        window._calendarInitialized = true;

        // Guard event data
        if (!Array.isArray(allEvents)) {
            console.error('allEvents is not an array:', allEvents);
            allEvents = [];
        }

        // Add error logging to custom calendar rendering
        try {
            initCustomCalendar();
            fetchEvents();
        } catch (e) {
            console.error('Error during calendar initialization:', e);
        }
    
    // FullCalendar initialization (fallback - not used when useCustomCalendar = true)
    if (!useCustomCalendar) {
        var calendarEl = document.getElementById('calendar');


        // Adjust slot heights based on content
        // BUCKET MODEL: Each hour slot is a container that holds multiple schedules
        // - Schedules are grouped by hour only
        // - Visual stacking order does NOT represent temporal order
        // - Duration/timing information is stored in event data, not layout
        function adjustSlotHeights() {
            const slotMap = {};

            // Build map of slots with events (count schedules per hour bucket)
            calendar.getEvents().forEach(ev => {
                if (!ev.start) return;

            const d = ev.start;
            const day = d.toISOString().split('T')[0];
            const time = d.toTimeString().slice(0, 5);

            const key = `${day}T${time}`;
            slotMap[key] = (slotMap[key] || 0) + 1;
        });

        // Apply class for slots with events - layout expands automatically
        document.querySelectorAll('.fc-timegrid-slot').forEach(slot => {
            const time = slot.dataset.time?.slice(0, 5);
            if (!time) return;

            const col = slot.closest('.fc-timegrid-col');
            if (!col) return;

            const day = col.dataset.date;
            const key = `${day}T${time}`;
            const count = slotMap[key] || 0;

            // Mark slots with events - flexbox will stack them naturally
            if (count > 0) {
                slot.classList.add('has-events');
                slot.style.minHeight = '';
            } else {
                // Empty slot: use compact height
                slot.classList.remove('has-events');
                slot.style.minHeight = 'var(--slot-empty-height)';
            }
            
            const slotLane = slot.querySelector('.fc-timegrid-slot-lane');
            if (slotLane && count > 0) {
                slotLane.style.minHeight = 'auto';
            }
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
        slotMinTime: '07:00:00', // Start at 7am
        slotMaxTime: '18:00:00', // End at 6pm
        slotMinHeight: 35, // Compact empty slots
        businessHours: [
            { daysOfWeek: [1, 2, 3, 4, 5], startTime: '07:00', endTime: '12:00' }, 
            { daysOfWeek: [1, 2, 3, 4, 5], startTime: '13:00', endTime: '18:00' } // Lunch break excluded
        ],

        // --- INTERACTIVITY ---
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,listWeek addScheduleBtn viewStudentsBtn collapseEmptyBtn'
        },
        customButtons: {
            addScheduleBtn: {
                text: '+ Schedule',
                click: function() {
                    openScheduleModal({ isNew: true, isManual: true });
                }
            },
            viewStudentsBtn: {
                text: '📅 Students',
                click: function() {
                    openStudentsWeekModal();
                }
            },
            collapseEmptyBtn: {
                text: '⬆️ Collapse Empty',
                click: function() {
                    const btn = document.querySelector('.fc-collapseEmptyBtn-button');
                    if (btn.classList.contains('active')) {
                        btn.classList.remove('active');
                        btn.textContent = '⬆️ Collapse Empty';
                        document.documentElement.style.setProperty('--slot-empty-height', '50px');
                    } else {
                        btn.classList.add('active');
                        btn.textContent = '⬇️ Expand All';
                        document.documentElement.style.setProperty('--slot-empty-height', '35px');
                    }
                    adjustSlotHeights();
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
        
        // Custom rendering: show minimal 2-line format
        eventContent: function(arg) {
            const props = arg.event.extendedProps || {};
            const studentName = arg.event.title || 'Student';
            const teacher = props.teacher || 'Teacher';
            const subject = props.subject || 'Program';
            const classType = props.classType === 'one_to_one' ? '1:1' : (props.classType || 'Session');
            
            // Line 1: Teacher → Student
            const line1 = `${teacher} → ${studentName}`;
            // Line 2: Program • Session Type
            const line2 = `${subject} • ${classType}`;
            
            const inner = '<div class="fc-event-main-frame">' +
                         '<div class="fc-event-title-container">' +
                         '<div class="fc-event-title fc-sticky">' + line1 + '</div>' +
                         '</div>' +
                         '<div class="fc-event-time">' + line2 + '</div>' +
                         '</div>';
            return { html: inner };
        },
        
        // Add tooltip on hover with full details
        eventDidMount: function(info) {
            const props = info.event.extendedProps || {};
            const studentName = info.event.title || 'Student';
            const start = info.event.start;
            const end = info.event.end;
            
            // Format time
            const timeStr = start ? start.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }) : '';
            const endStr = end ? end.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }) : '';
            
            // Build tooltip content
            let tooltipText = `📅 ${studentName}\n`;
            tooltipText += `👤 Teacher: ${props.teacher || 'N/A'}\n`;
            tooltipText += `📚 Program: ${props.subject || 'N/A'}\n`;
            tooltipText += `🎯 Type: ${props.classType === 'one_to_one' ? 'One-to-One' : (props.classType || 'N/A')}\n`;
            tooltipText += `⏰ Time: ${timeStr}${endStr ? ' - ' + endStr : ''}`;
            if (props.notes) tooltipText += `\n📝 Notes: ${props.notes}`;
            
            // Use native title for simple tooltip
            info.el.setAttribute('title', tooltipText);
            info.el.style.cursor = 'pointer';
            
            // Enhanced tooltip on hover
            let tooltipEl = null;
            info.el.addEventListener('mouseenter', function(e) {
                tooltipEl = document.createElement('div');
                tooltipEl.className = 'event-tooltip';
                tooltipEl.textContent = tooltipText;
                document.body.appendChild(tooltipEl);
                
                const rect = info.el.getBoundingClientRect();
                tooltipEl.style.left = rect.left + 'px';
                tooltipEl.style.top = (rect.bottom + 8) + 'px';
            });
            
            info.el.addEventListener('mouseleave', function() {
                if (tooltipEl && tooltipEl.parentNode) {
                    tooltipEl.parentNode.removeChild(tooltipEl);
                    tooltipEl = null;
                }
            });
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

    // Initialize collapse empty slots by default
    setTimeout(() => {
        const collapseBtn = document.querySelector('.fc-collapseEmptyBtn-button');
        if (collapseBtn) {
            collapseBtn.classList.add('active');
            collapseBtn.textContent = '⬇️ Expand All';
        }
        adjustSlotHeights();
    }, 100);
    
    } // End of if (!useCustomCalendar)

    // Initialize CSS variable for slot height and provide runtime changer
    if (!getComputedStyle(document.documentElement).getPropertyValue('--slot-min-height')) {
        document.documentElement.style.setProperty('--slot-min-height', '50px');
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

    // Add event handler for active student banner change button
    const changeStudentBtn = document.getElementById('changeActiveStudentBtn');
    if (changeStudentBtn) {
        changeStudentBtn.addEventListener('click', function() {
            clearActiveStudent();
            hideActiveStudentBanner();
            enableStudentField();
        });
    }
});
</script>
</body>
</html>

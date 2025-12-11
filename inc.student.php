<?php
include 'connect.php';
include 'inc.sidebar.php';
?>

<link rel="stylesheet" href="style.css">

<div class="main">
    <h2>Student</h2>
    <div style="display: flex; justify-content: space-between; align-items: center; height: 40px; padding-top: 20px;">
        <!-- ✅ Use GET method so pagination.php can read it -->
        <form action="inc.student.php" method="get" style="display: flex; gap: 5px; margin: 0px;">
            <div class="horizontal" style="gap: 8px">
            <input type="text" name="search" placeholder="Search by ID, First name, Last name"
                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="width: 300px;">
            <button class="btn-secondary" type="submit">Search</button>
            </div>
        </form>
        <button class="btn-primary" id="openBtn">Add student</button>
    </div>

    <!-- Popup form -->
    <div class="modal-container" id="popupForm">
        <div class="modal-content">
            <span class="closeBtn" id="closeBtn">&times;</span>
            <h2>Student Information</h2>
            <form id="studentForm" method="post" action="form-student.php">
                <input type="hidden" id="student_id" name="student_id">

                <label for="fname_student">First Name</label>
                <input type="text" id="fname_student" name="fname_student" required>

                <label for="lname_student">Last Name</label>
                <input type="text" id="lname_student" name="lname_student" required>

                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="" disabled selected>Select gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>

                <label for="age">Age</label>
                <input type="number" id="age" name="age" required>

                <label for="course">Course</label>
                <input type="text" id="course" name="course" required>

                <label for="weeks">Weeks</label>
                <input type="number" id="weeks" name="weeks" required>

                <label for="mode">Mode</label>
                <select id="mode" name="mode" required>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                </select>

                <button class="btn-primary" type="submit">Submit</button>
            </form>
        </div>
    </div>

    <div class="table-container" style="display:flex; justify-content: space-between;">
        <!-- Student Table -->
        <table>
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>First name</th>
                    <th>Last name</th>
                    <th>Mode</th>
                    <th>Gender</th>
                    <th>Age</th>
                    <th>Course</th>
                    <th>Weeks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                include 'student_pagination.php';
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $mode = isset($row['mode']) ? $row['mode'] : 'online';
                        echo "<tr>
                                <td>{$row['student_id']}</td>
                                <td>{$row['fname_student']}</td>
                                <td>{$row['lname_student']}</td>
                                <td>" . htmlspecialchars(strtoupper($mode)) . "</td>
                                <td>{$row['gender']}</td>
                                <td>{$row['age']}</td>
                                <td>{$row['course']}</td>
                                <td>{$row['weeks']}</td>
                                <td>
                                    <button class='editBtn' 
                                            data-id='{$row['student_id']}' 
                                            data-fname='{$row['fname_student']}'
                                            data-lname='{$row['lname_student']}'
                                            data-mode='{$mode}'
                                            data-gender='{$row['gender']}'
                                            data-age='{$row['age']}'
                                            data-course='{$row['course']}'
                                            data-weeks='{$row['weeks']}'>Edit</button>
                                    <button class='deleteBtn' data-id='{$row['student_id']}'>Delete</button>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='9' style='text-align:center;'>No data found</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="horizontal pagination">
            <div>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                       class="btn <?php if ($page == $i) echo 'active'; ?>">
                       <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <div>
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" class="btn-tertiary">Previous</a>
                <?php endif; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" class="btn-tertiary">Next</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="student_form.js"></script>

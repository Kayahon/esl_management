<?php
include 'connect.php';
include 'inc.sidebar.php';
?>

<link rel="stylesheet" href="style.css">

<div class="main">
    <h2>TeacherA</h2>

    <div style="display: flex; justify-content: space-between; align-items: center; height: 40px; padding-top: 20px;">
        <!-- ✅ Use GET method so teacher_pagination.php can read it -->
        <form action="inc.teacher.php" method="get" style="display: flex; gap: 5px; margin: 0px;">
            <div class="horizontal" style="gap: 8px">
                <input type="text" name="search" placeholder="Search by ID, First name, Last name"
                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                    style="width: 300px;">
                <button class="btn-secondary" type="submit">Search</button>
            </div>
        </form>
        <button class="btn-primary" id="openBtn">Add teacher</button>
    </div>


    <!-- ✅ Popup Form -->
    <div class="modal-container" id="popupForm">
        <div class="modal-content">
            <span class="closeBtn" id="closeBtn">&times;</span>
            <h2>Teacher Information</h2>
            <form id="teacherForm" method="post">
                <input type="hidden" id="teacher_id" name="teacher_id">

                <label for="fname_teacher">First Name</label>
                <input type="text" id="fname_teacher" name="fname_teacher" required>

                <label for="lname_teacher">Last Name</label>
                <input type="text" id="lname_teacher" name="lname_teacher" required>

                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="" disabled selected>Select gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>

                <label for="educational_level">Education Level</label>
                <input type="text" id="educational_level" name="educational_level" required>

                <label for="age">Age</label>
                <input type="number" id="age" name="age" required>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>

                <label for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number" required>

                <button class="btn-primary" type="submit">Submit</button>
            </form>
        </div>
    </div>

    <!-- ✅ Teacher Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Teacher ID</th>
                    <th>First name</th>
                    <th>Last name</th>
                    <th>Gender</th>
                    <th>Education level</th>
                    <th>Age</th>
                    <th>Contact</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                include 'teacher_pagination.php';
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                            <td>{$row['teacher_id']}</td>
                            <td>{$row['fname_teacher']}</td>
                            <td>{$row['lname_teacher']}</td>
                            <td>{$row['gender']}</td>
                            <td>{$row['educational_level']}</td>
                            <td>{$row['age']}</td>
                            <td>{$row['contact_number']}</td>
                            <td>
                                <button class='editBtn'
                                    data-id='{$row['teacher_id']}'
                                    data-fname='{$row['fname_teacher']}'
                                    data-lname='{$row['lname_teacher']}'
                                    data-gender='{$row['gender']}'
                                    data-educational_level='{$row['educational_level']}'
                                    data-age='{$row['age']}'
                                    data-email='{$row['email']}'
                                    data-contact_number='{$row['contact_number']}'>Edit</button>
                                <button class='deleteBtn' data-id='{$row['teacher_id']}'>Delete</button>
                            </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' style='text-align:center;'>No data found</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- ✅ Pagination -->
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

<script src="teacher_form.js"></script>

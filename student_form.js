// Modal controls
const openBtn = document.getElementById("openBtn");
const closeBtn = document.getElementById("closeBtn");
const popupForm = document.getElementById("popupForm");
const studentForm = document.getElementById("studentForm");
const studentIdField = document.getElementById("student_id");

openBtn.addEventListener("click", () => {
  studentForm.reset();
  studentIdField.value = "";
  studentForm.dataset.action = "insert";
  // default mode
  const modeField = document.getElementById('mode');
  if (modeField) modeField.value = 'online';
  popupForm.style.display = "flex";
});

closeBtn.addEventListener("click", () => (popupForm.style.display = "none"));

// Close when clicking outside or pressing Escape
window.addEventListener(
  "click",
  (e) => e.target === popupForm && (popupForm.style.display = "none")
);
document.addEventListener(
  "keydown",
  (e) => e.key === "Escape" && (popupForm.style.display = "none")
);

// ✅ Submit (Insert or Update)
studentForm.addEventListener("submit", async (e) => {
  e.preventDefault();

  const formData = new FormData(studentForm);
  formData.append("action", studentForm.dataset.action || "insert");

  const res = await fetch("form-student.php", {
    method: "POST",
    body: formData,
  });
  const data = await res.json();

  alert(data.message);
  popupForm.style.display = "none";
  location.reload(); // refresh table
});

// ✅ Edit Button
document.querySelectorAll(".editBtn").forEach((btn) => {
  btn.addEventListener("click", () => {
    studentForm.dataset.action = "update";
    studentIdField.value = btn.dataset.id;
    document.getElementById("fname_student").value = btn.dataset.fname;
    document.getElementById("lname_student").value = btn.dataset.lname;
    const modeField = document.getElementById('mode');
    if (modeField) modeField.value = btn.dataset.mode || 'online';
    document.getElementById("gender").value = btn.dataset.gender;
    document.getElementById("age").value = btn.dataset.age;
    document.getElementById("course").value = btn.dataset.course;
    document.getElementById("weeks").value = btn.dataset.weeks;
    popupForm.style.display = "flex";
  });
});

// ✅ Delete Button
document.querySelectorAll(".deleteBtn").forEach((btn) => {
  btn.addEventListener("click", async () => {
    if (!confirm("Are you sure you want to delete this student?")) return;

    const formData = new FormData();
    formData.append("student_id", btn.dataset.id);
    formData.append("action", "delete");

    const res = await fetch("form-student.php", {
      method: "POST",
      body: formData,
    });
    const data = await res.json();

    alert(data.message);
    location.reload(); // refresh table
  });
});

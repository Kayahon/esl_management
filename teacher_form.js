const popup = document.getElementById("popupForm");
const openBtn = document.getElementById("openBtn");
const closeBtn = document.getElementById("closeBtn");
const form = document.getElementById("teacherForm");

openBtn.onclick = () => {
  popup.style.display = "flex";
  form.reset();
  form.teacher_id.value = "";
};

closeBtn.onclick = () => (popup.style.display = "none");

window.onclick = (e) => {
  if (e.target === popup) popup.style.display = "none";
};

// ✅ Submit form (Add or Update)
form.addEventListener("submit", (e) => {
  e.preventDefault();
  const formData = new FormData(form);
  formData.append("action", form.teacher_id.value ? "update" : "insert");

  fetch("form_teacher.php", { method: "POST", body: formData })
    .then((res) => res.json())
    .then((data) => {
      alert(data.message);
      if (data.status === "success") location.reload();
    })
    .catch((err) => console.error("Error:", err));
});

// ✅ Edit
document.querySelectorAll(".editBtn").forEach((btn) => {
  btn.onclick = () => {
    popup.style.display = "flex";
    form.teacher_id.value = btn.dataset.id;
    form.fname_teacher.value = btn.dataset.fname;
    form.lname_teacher.value = btn.dataset.lname;
    form.gender.value = btn.dataset.gender;
    form.educational_level.value = btn.dataset.educational_level;
    form.age.value = btn.dataset.age;
    form.email.value = btn.dataset.email;
    form.contact_number.value = btn.dataset.contact_number;
  };
});

// ✅ Delete
document.querySelectorAll(".deleteBtn").forEach((btn) => {
  btn.onclick = () => {
    if (confirm("Are you sure you want to delete this teacher?")) {
      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("teacher_id", btn.dataset.id);

      fetch("form_teacher.php", { method: "POST", body: formData })
        .then((res) => res.json())
        .then((data) => {
          alert(data.message);
          if (data.status === "success") location.reload();
        });
    }
  };
});

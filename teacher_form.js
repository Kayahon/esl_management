const popup = document.getElementById("popupForm");
const openBtn = document.getElementById("openBtn");
const closeBtn = document.getElementById("closeBtn");
const form = document.getElementById("teacherForm");

openBtn.onclick = () => {
  popup.style.display = "flex";
  form.reset();
  document.getElementById("teacher_id").value = "";
};

closeBtn.onclick = () => (popup.style.display = "none");

window.onclick = (e) => {
  if (e.target === popup) popup.style.display = "none";
};

// ✅ Submit form (Add or Update)
form.addEventListener("submit", (e) => {
  e.preventDefault();
  const formData = new FormData(form);
  formData.append("action", document.getElementById("teacher_id").value ? "update" : "insert");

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
    document.getElementById("teacher_id").value = btn.dataset.id;
    document.getElementById("fname_teacher").value = btn.dataset.fname;
    document.getElementById("lname_teacher").value = btn.dataset.lname;
    document.getElementById("gender").value = btn.dataset.gender;
    document.getElementById("educational_level").value = btn.dataset.educational_level;
    document.getElementById("age").value = btn.dataset.age;
    document.getElementById("email").value = btn.dataset.email;
    document.getElementById("contact_number").value = btn.dataset.contact_number;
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

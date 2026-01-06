const popup = document.getElementById("popupForm");
const openBtn = document.getElementById("openBtn");
const closeBtn = document.getElementById("closeBtn");
const form = document.getElementById("teacherForm");

// OPEN MODAL (ADD)
openBtn.addEventListener("click", () => {
  popup.style.display = "flex";
  form.reset();
  document.getElementById("teacher_id").value = "";
});

// CLOSE MODAL
closeBtn.addEventListener("click", () => {
  popup.style.display = "none";
});

// CLOSE ON OUTSIDE CLICK
window.addEventListener("click", (e) => {
  if (e.target === popup) popup.style.display = "none";
});

// SUBMIT FORM (INSERT / UPDATE)
form.addEventListener("submit", (e) => {
  e.preventDefault();

  const formData = new FormData(form);
  const teacherId = document.getElementById("teacher_id").value;

  formData.append("action", teacherId ? "update" : "insert");

  fetch("form_teacher.php", {
    method: "POST",
    body: formData
  })
    .then(async (res) => {
      const ct = res.headers.get("content-type") || "";
      const body = ct.includes("application/json") ? await res.json() : await res.text();
      if (!res.ok) throw new Error(typeof body === "string" ? body : body.message || "Server error");
      return body;
    })
    .then((data) => {
      alert(data.message);
      if (data.status === "success") location.reload();
    })
    .catch((err) => {
      console.error("Error:", err);
      alert("Something went wrong. Check console.");
    });
});

// EDIT
document.querySelectorAll(".editBtn").forEach((btn) => {
  btn.addEventListener("click", () => {
    popup.style.display = "flex";

    document.getElementById("teacher_id").value = btn.dataset.id;
    document.getElementById("fname_teacher").value = btn.dataset.fname;
    document.getElementById("lname_teacher").value = btn.dataset.lname;
    document.getElementById("gender").value = btn.dataset.gender;
    document.getElementById("educational_level").value = btn.dataset.educational_level;
    document.getElementById("age").value = btn.dataset.age;
    document.getElementById("email").value = btn.dataset.email;
    document.getElementById("contact_number").value = btn.dataset.contact_number;
  });
});

// DELETE
document.querySelectorAll(".deleteBtn").forEach((btn) => {
  btn.addEventListener("click", () => {
    if (!confirm("Are you sure you want to delete this teacher?")) return;

    const formData = new FormData();
    formData.append("action", "delete");
    formData.append("teacher_id", btn.dataset.id);

    fetch("form_teacher.php", {
      method: "POST",
      body: formData
    })
      .then(async (res) => {
        const ct = res.headers.get("content-type") || "";
        const body = ct.includes("application/json") ? await res.json() : await res.text();
        if (!res.ok) throw new Error(typeof body === "string" ? body : body.message || "Server error");
        return body;
      })
      .then((data) => {
        alert(data.message);
        if (data.status === "success") location.reload();
      })
      .catch((err) => {
        console.error("Error:", err);
        alert("Delete failed. Check console.");
      });
  });
});

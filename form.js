// Select elements
const openBtn = document.getElementById("openBtn");
const closeBtn = document.getElementById("closeBtn");
const popupForm = document.getElementById("popupForm");
const studentForm = document.getElementById("studentForm");

// Open modal
openBtn.addEventListener("click", () => {
  popupForm.style.display = "flex";
});

// Close modal
closeBtn.addEventListener("click", () => {
  popupForm.style.display = "none";
});

// Close when clicking outside
window.addEventListener("click", (event) => {
  if (event.target === popupForm) {
    popupForm.style.display = "none";
  }
});

// Close when pressing Escape key
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && popupForm.style.display === "flex") {
    popupForm.style.display = "none";
  }
});

// Hide form after submission
studentForm.addEventListener("submit", () => {
  popupForm.style.display = "none";
});

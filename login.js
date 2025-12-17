// FILE: login.js (Cleaned - For Password Toggle Only)

// 1. Show/Hide Password Logic
const toggleBtn = document.getElementById("togglePasswordBtn");
const passwordInput = document.getElementById("passwordInput");
const icon = toggleBtn ? toggleBtn.querySelector("i") : null;

// Tiyakin na may elements bago mag-add ng event listener
if (toggleBtn && passwordInput && icon) {
    toggleBtn.addEventListener("click", function () {
        // I-toggle ang type ng input field (password <-> text)
        const type = passwordInput.getAttribute("type") === "password" ? "text" : "password";
        passwordInput.setAttribute("type", type);
        
        // I-toggle ang icon (eye <-> eye-slash)
        icon.classList.toggle("fa-eye");
        icon.classList.toggle("fa-eye-slash");
    });
}

// NOTE: Tinanggal na ang lahat ng JavaScript Login Logic. 
// Ang form submit ngayon ay direkta nang magpo-post sa login.php.
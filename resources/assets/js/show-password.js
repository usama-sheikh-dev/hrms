
"use strict"

// for show password 
let createpassword = (type, ele) => {
    const passwordInput = document.getElementById(type);
    if (!passwordInput) return;
    
    // Toggle password visibility
    passwordInput.type = passwordInput.type === "password" ? "text" : "password";
    
    // Find the icon element more reliably
    const icon = ele.querySelector('i');
    if (!icon) return;
    
    // Toggle icon classes based on current state
    if (passwordInput.type === "text") {
        // Password is visible, show eye icon (click to hide)
        icon.classList.remove("ri-eye-off-line");
        icon.classList.add("ri-eye-line");
    } else {
        // Password is hidden, show eye-off icon (click to show)
        icon.classList.remove("ri-eye-line");
        icon.classList.add("ri-eye-off-line");
    }
}
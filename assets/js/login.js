
"use strict";

document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.getElementById("mat_khau");
    const togglePassword = document.getElementById("togglePassword");
    const togglePasswordIcon = document.getElementById("togglePasswordIcon");

    if (!passwordInput || !togglePassword || !togglePasswordIcon) {
        return;
    }

    togglePassword.addEventListener("click", function () {
        const isPassword = passwordInput.type === "password";

        passwordInput.type = isPassword ? "text" : "password";

        togglePasswordIcon.classList.toggle("fa-eye", !isPassword);
        togglePasswordIcon.classList.toggle("fa-eye-slash", isPassword);

        togglePassword.setAttribute(
            "aria-label",
            isPassword ? "Ẩn mật khẩu" : "Hiện mật khẩu"
        );
    });
});

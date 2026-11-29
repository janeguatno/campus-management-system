document.addEventListener("DOMContentLoaded", function () {

    const form    = document.getElementById("loginForm");
    const overlay = document.getElementById("loadingOverlay");

    if (!form || !overlay) {
        return;
    }

    form.addEventListener("submit", function () {
        if (form.checkValidity()) {
            overlay.classList.add("active");
        }
    });

});
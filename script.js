document.addEventListener("DOMContentLoaded", function () {
    const forms = document.querySelectorAll("form.validate-form");

    forms.forEach(function (form) {
        form.addEventListener("submit", function (e) {

            let isValid = true;
            let message = "";

            const requiredInputs = form.querySelectorAll("[required]");
            requiredInputs.forEach(function (input) {
                if (input.value.trim() === "") {
                    isValid = false;
                    message = "Please fill in all required fields.";
                    input.style.borderColor = "#b3261e";
                } else {
                    input.style.borderColor = "#ccc";
                }
            });

            const emailInput = form.querySelector('input[type="email"]');
            if (isValid && emailInput && emailInput.value.trim() !== "") {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailPattern.test(emailInput.value.trim())) {
                    isValid = false;
                    message = "Invalid email. It must contain \"@\" and valid name ex.name@gmail.com.";
                    emailInput.style.borderColor = "#b3261e";
                }
            }

            const contactInput = form.querySelector('input[name="contact_number"]');
            if (isValid && contactInput && !/^[0-9]{11}$/.test(contactInput.value.trim())) {
                isValid = false;
                message = "Contact number must be exactly 11 digits.";
                contactInput.style.borderColor = "#b3261e";
            }

            const passwordInput = form.querySelector('input[name="password"]');
            if (isValid && passwordInput && passwordInput.value.length > 0 && passwordInput.value.length < 6) {
                isValid = false;
                message = "Password must be at least 6 characters.";
                passwordInput.style.borderColor = "#b3261e";
            }

            if (!isValid) {
                e.preventDefault();
                showFormMessage(form, message);
            } else {
                
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = "Please wait...";
                }
            }
        });
    });
    function showFormMessage(form, message) {
        if (typeof Swal !== "undefined") {
            Swal.fire({ icon: "error", title: "Please check your information", text: message, confirmButtonColor: "#14203a" });
            return;
        }
        const existingMsg = form.parentElement.querySelector(".js-error");
        if (existingMsg) existingMsg.remove();
        const msgDiv = document.createElement("div");
        msgDiv.className = "error js-error";
        msgDiv.textContent = message;
        form.parentElement.insertBefore(msgDiv, form);
    }

    const EYE_OPEN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const EYE_OFF  = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-7 0-11-7-11-7a19.8 19.8 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 4c7 0 11 7 11 7a19.9 19.9 0 0 1-3.17 4.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>';

    document.querySelectorAll("input.toggle-password").forEach(function (field) {
        const wrap = document.createElement("div");
        wrap.className = "pw-wrap";
        field.parentNode.insertBefore(wrap, field);
        wrap.appendChild(field);

        const eye = document.createElement("button");
        eye.type = "button";
        eye.className = "pw-eye";
        eye.setAttribute("aria-label", "Show password");
        eye.innerHTML = EYE_OPEN;
        wrap.appendChild(eye);

        eye.addEventListener("click", function () {
            const hidden = field.type === "password";
            field.type = hidden ? "text" : "password";
            eye.innerHTML = hidden ? EYE_OFF : EYE_OPEN;   
            eye.setAttribute("aria-label", hidden ? "Hide password" : "Show password");
        });
    });

});

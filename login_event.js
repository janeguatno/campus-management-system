document.addEventListener("DOMContentLoaded", function () {

    const form    = document.getElementById("loginForm");
    const overlay = document.getElementById("loadingOverlay");
    const loginBtn = form ? form.querySelector("button[type='submit']") : null;

    if (!form) {
        return;
    }
    //HANDLER 1: logs the login attempt to the console
    function handlerLogAttempt(e) {
        console.log("Handler 1: Login attempt logged ->", e.detail);
    }

    //HANDLER 2: shows the loading spinner
    function handlerShowOverlay(e) {
        console.log("Handler 2: Loading overlay displayed.");
        if (overlay) {
            overlay.classList.add("active");
        }
    }

    //HANDLER 3: disables the button so it can't be double-clicked
    function handlerDisableButton(e) {
        console.log("Handler 3: Login button disabled to prevent double-submit.");
        if (loginBtn) {
            loginBtn.disabled = true;
            loginBtn.textContent = "Logging in...";
        }
    }
    document.addEventListener("login:attempted", (e) => {
        console.log(
            "Lambda: Login attempt recorded for '" + e.detail.identifier +
            "' at " + e.detail.timestamp
        );
    });

    document.addEventListener("login:attempted", handlerLogAttempt);
    document.addEventListener("login:attempted", handlerShowOverlay);
    document.addEventListener("login:attempted", handlerDisableButton);

    form.addEventListener("submit", function (e) {
        if (!form.checkValidity()) {
            return;
        }

        console.log("Event: User submitted the login form.");
        const identifierField = form.querySelector('[name="identifier"], [name="username"], [name="email"]');

        const eventData = {
            identifier: identifierField ? identifierField.value : "unknown", 
            timestamp: new Date().toLocaleString()                            
        };

        const loginEvent = new CustomEvent("login:attempted", { detail: eventData });
        document.dispatchEvent(loginEvent);
    });

});
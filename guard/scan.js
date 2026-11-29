document.addEventListener("DOMContentLoaded", function () {

    const resultBox = document.getElementById("scanResult");
    let isProcessing = false; 

    const scanner = new Html5Qrcode("qr-reader");

    const config = {
        fps: 10,
        qrbox: { width: 220, height: 220 }
    };

    function onScanSuccess(decodedText) {
        if (isProcessing) {
            return;
        }
        isProcessing = true;
        resultBox.textContent = "Verifying QR code...";

        fetch("scan_handler.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "qr_code=" + encodeURIComponent(decodedText)
        })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            if (data.success) {
                Swal.fire({
                    icon: "success",
                    title: data.title,
                    text: data.message,
                    confirmButtonColor: "#14203a"
                });
                resultBox.textContent = data.message;
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Scan Failed",
                    text: data.message,
                    confirmButtonColor: "#14203a"
                });
                resultBox.textContent = data.message;
            }
        })
        .catch(function () {
            Swal.fire({
                icon: "error",
                title: "Connection Error",
                text: "Could not reach the server.",
                confirmButtonColor: "#14203a"
            });
        })
        .finally(function () {
            setTimeout(function () {
                isProcessing = false;
                resultBox.textContent = "Ready to scan next visitor...";
            }, 2500);
        });
    }

    scanner.start(
        { facingMode: "environment" }, 
        config,
        onScanSuccess
    ).catch(function (err) {
        resultBox.textContent = "Camera could not start. Please allow camera access.";
    });

});
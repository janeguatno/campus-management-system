document.addEventListener("DOMContentLoaded", function () {

    function qrUrl(code, size) {
        return "https://api.qrserver.com/v1/create-qr-code/?size=" + size + "x" + size +
               "&data=" + encodeURIComponent(code);
    }

    const overlay = document.createElement("div");
    overlay.className = "modal-overlay";
    overlay.innerHTML =
        '<div class="modal-box" style="text-align:center;">' +
            '<button class="modal-close" type="button" aria-label="Close">&times;</button>' +
            '<h2 id="qrModalTitle">Visit QR Code</h2>' +
            '<p class="modal-sub" id="qrModalSub"></p>' +
            '<img id="qrModalImg" alt="QR Code" style="width:260px;height:260px;border:1px solid #d9d2bf;">' +
            '<div class="modal-actions">' +
                '<button type="button" id="qrModalPrint" class="btn-small">Print QR</button>' +
                '<button type="button" id="qrModalClose" class="btn-small btn-secondary">Close</button>' +
            '</div>' +
        '</div>';
    document.body.appendChild(overlay);

    const titleEl = overlay.querySelector("#qrModalTitle");
    const subEl   = overlay.querySelector("#qrModalSub");
    const imgEl   = overlay.querySelector("#qrModalImg");
    let currentCode = "";

    function close() { overlay.classList.remove("active"); }

    overlay.querySelector(".modal-close").addEventListener("click", close);
    overlay.querySelector("#qrModalClose").addEventListener("click", close);
    overlay.addEventListener("click", function (e) { if (e.target === overlay) close(); });

    overlay.querySelector("#qrModalPrint").addEventListener("click", function () {
        const w = window.open("", "_blank", "width=480,height=640");
        if (!w) { alert("Please allow pop-ups to print the QR code."); return; }
        const safeTitle = titleEl.textContent.replace(/</g, "&lt;");
        const safeSub = subEl.textContent.replace(/</g, "&lt;");
        w.document.write(
            '<html><head><title>Print QR</title><style>' +
            'body{font-family:Arial,sans-serif;text-align:center;padding:40px;}' +
            'h2{margin-bottom:4px;}p{color:#555;margin-top:0;}img{width:300px;height:300px;margin-top:20px;}' +
            '</style></head><body>' +
            '<h2>' + safeTitle + '</h2><p>' + safeSub + '</p>' +
            '<img id="q" src="' + qrUrl(currentCode, 300) + '" alt="QR Code">' +
            '<p>SLSU Campus Visitors Log System</p>' +
            '<script>document.getElementById("q").onload=function(){window.focus();window.print();};<\/script>' +
            '</body></html>'
        );
        w.document.close();
    });

    document.addEventListener("click", function (e) {
        const img = e.target.closest(".view-qr");
        if (!img) { return; }
        currentCode = img.dataset.qr;
        titleEl.textContent = img.dataset.title || "Visit QR Code";
        subEl.textContent = img.dataset.sub || "";
        imgEl.src = qrUrl(currentCode, 260);
        overlay.classList.add("active");
    });
});

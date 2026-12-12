document.addEventListener("DOMContentLoaded", function () {
    const searchBox = document.getElementById("searchBox");
    const table = document.getElementById("logsTable");

    if (searchBox && table) {
        searchBox.addEventListener("keyup", function () {
            const keyword = this.value.toLowerCase();
            const rows = table.querySelectorAll("tr[data-id]");

            rows.forEach(function (row) {
                const visitorName = row.children[0].textContent.toLowerCase();
                row.style.display = visitorName.includes(keyword) ? "" : "none";
            });
        });
    }

    function handlerRemoveRow(e) {
        console.log("Handler 1: Visitor row removed from the table.");
        const rowElement = e.detail.rowElement;
        if (rowElement) {
            rowElement.remove();
        }
    }
    function handlerUpdateCounter(e) {
        console.log("Handler 2: Total visitor count updated.");
        const counter = document.getElementById("totalVisitsCount");
        if (counter) {
            const current = parseInt(counter.textContent, 10) || 0;
            counter.textContent = Math.max(0, current - 1);
        }
    }

    function handlerShowConfirmation(e) {
        console.log("Handler 3: Confirmation message displayed to admin.");
        Swal.fire({
            icon: "success",
            title: "Record Archived",
            text: e.detail.visitorName + "'s visit record has been archived.",
            confirmButtonColor: "#14203a",
            timer: 1800,
            showConfirmButton: false
        });
    }

    document.addEventListener("visit:deleted", (e) => {
        console.log(
            "Lambda: Deletion detected -> Visit ID: " + e.detail.visitId +
            " | Visitor: " + e.detail.visitorName +
            " | Deleted At: " + e.detail.deletedAt
        );
    });

    document.addEventListener("visit:deleted", handlerRemoveRow);
    document.addEventListener("visit:deleted", handlerUpdateCounter);
    document.addEventListener("visit:deleted", handlerShowConfirmation);
    document.querySelectorAll(".btn-delete").forEach(function (button) {
        button.addEventListener("click", function () {

            const visitId = this.dataset.id;
            const row = this.closest("tr");
            const visitorName = row.children[0].textContent.trim();
            const purpose = row.children[2].textContent.trim();

            Swal.fire({
                icon: "warning",
                title: "Archive this record?",
                text: "It will be hidden from the logs and dashboard. You can restore it from \"View archived\".",
                showCancelButton: true,
                confirmButtonText: "Yes, archive it",
                cancelButtonText: "Cancel",
                confirmButtonColor: "#7a2b31",
                cancelButtonColor: "#14203a"
            }).then(function (result) {
                if (!result.isConfirmed) {
                    return;
                }

                fetch("archive_visit.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "action=archive&visit_id=" + encodeURIComponent(visitId) + "&csrf_token=" + encodeURIComponent(CSRF_TOKEN)
                })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {

                    if (data.success) {

                        console.log("Event: Admin deleted a visitor record (ID: " + visitId + ")");
                        const eventData = {
                            visitId: visitId,          
                            visitorName: visitorName,  
                            purpose: purpose,           
                            deletedAt: new Date().toLocaleString(), 
                            rowElement: row
                        };

                        const deleteEvent = new CustomEvent("visit:deleted", {
                            detail: eventData
                        });

                        document.dispatchEvent(deleteEvent);

                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: data.message || "Could not archive this record.",
                            confirmButtonColor: "#14203a"
                        });
                    }
                })
                .catch(function () {
                    Swal.fire({
                        icon: "error",
                        title: "Connection Error",
                        text: "Something went wrong while contacting the server.",
                        confirmButtonColor: "#14203a"
                    });
                });

            });
        });
    });
    document.querySelectorAll(".btn-restore").forEach(function (button) {
        button.addEventListener("click", function () {
            const visitId = this.dataset.id;
            const row = this.closest("tr");
            fetch("archive_visit.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "action=restore&visit_id=" + encodeURIComponent(visitId)
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    row.remove();
                    const counter = document.getElementById("totalVisitsCount");
                    if (counter) { counter.textContent = Math.max(0, (parseInt(counter.textContent, 10) || 0) - 1); }
                    Swal.fire({ icon: "success", title: "Record Restored", timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: "error", title: "Error", text: data.message, confirmButtonColor: "#14203a" });
                }
            });
        });
    });

});

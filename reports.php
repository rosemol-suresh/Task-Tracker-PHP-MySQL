<?php
require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$page_title = "Reports";
require_once 'includes/header.php';
?>

<main>
    <div class="wrapper d-flex">
        <?php require_once 'includes/sidebar.php'; ?>
        <div class="main-content flex-grow-1">
            <?php require_once 'includes/navbar.php'; ?>
            <div class="content py-4 px-4">
                <h1 class="fs-3 fw-light">Daily Work Report</h1>

                <div class="card shadow-none p-3 mt-4">
                    <h2 class="fs-5">Generate Report</h2>
                    <div class="row align-items-end g-3">
                        <div class="col-md-4">
                            <label for="report-date" class="form-label">Select Date:</label>
                            <input type="date" id="report-date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-4">
                            <button id="generate-report-btn" class="btn btn-primary">Generate</button>
                        </div>
                    </div>
                </div>

                <div id="report-output" class="mt-4" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                         <h2 class="fs-5 mb-0">Report for <span id="report-date-display"></span></h2>
                         <div class="btn-group">
                            <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#emailModal">Send to Mail</button>
                         </div>
                    </div>
                    <div id="report-table-container" class="commonTable"></div>
                </div>
                 <div id="loading-spinner" class="text-center mt-5" style="display: none;">
                    <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="emailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Email Report</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="email-form">
                    <div class="mb-3">
                        <label for="recipient-email" class="form-label">Recipient's Email Address</label>
                        <input type="email" class="form-control" id="recipient-email" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Send Email</button>
                </form>
            </div>
        </div>
    </div>
</div>


<?php require_once 'includes/footer.php'; ?>
<script>
    let currentReportData = null;

    document.addEventListener('DOMContentLoaded', function() {
        const generateBtn = document.getElementById('generate-report-btn');
        const reportOutput = document.getElementById('report-output');
        const loadingSpinner = document.getElementById('loading-spinner');
        
        generateBtn.addEventListener('click', async function() {
            const reportDate = document.getElementById('report-date').value;
            if (!reportDate) { alert('Please select a date.'); return; }

            loadingSpinner.style.display = 'block';
            reportOutput.style.display = 'none';

            const response = await fetch(`api/generate_report.php?date=${reportDate}`);
            const data = await response.json();
            
            loadingSpinner.style.display = 'none';
            if (data.error) { alert(data.error); return; }
            
            currentReportData = data;
            displayReport(data, reportDate);
            reportOutput.style.display = 'block';
        });
        
        function displayReport(data, reportDate) {
            document.getElementById('report-date-display').textContent = reportDate;
            const container = document.getElementById('report-table-container');
            let tableHTML = '<table class="table table-borderless"><thead><tr><th>Project</th><th>Task</th><th>Duration</th><th>Project Total</th></tr></thead><tbody>';
            
            if (Object.keys(data.projects).length === 0) {
                 tableHTML += '<tr><td colspan="4" class="text-center">No time entries found for this date.</td></tr>';
            } else {
                for (const projectName in data.projects) {
                    const project = data.projects[projectName];
                    let firstRow = true;
                    let lastRow = true;
                    for (const taskName in project.tasks) {
                        tableHTML += `<tr>`;
                        if (firstRow) {
                            tableHTML += `<td rowspan="${Object.keys(project.tasks).length }" style="border-right: 1px solid rgba(229, 231, 235, 0.2);">${projectName}</td>`;
                        }
                        tableHTML += `<td>${taskName}</td><td>${project.tasks[taskName]}</td>`;
                        if (lastRow) {
                            tableHTML += `<td rowspan="${Object.keys(project.tasks).length }" style="border-left: 1px solid rgba(229, 231, 235, 0.2);">${project.total_project_hours}</td></tr>`;
                        }
                        firstRow = false;
                        lastRow = false;
                    }
                }
            }
            
            tableHTML += `<tr class="fw-bold fs-5" style="border-top: 1px solid rgba(229, 231, 235, 0.2);"><td colspan="3" class="text-end" style="border-right: 1px solid rgba(229, 231, 235, 0.2);">Grand Total</td><td>${data.grand_total}</td></tr>`;
            tableHTML += '</tbody></table>';
            container.innerHTML = tableHTML;
        }

        // --- THE FIX IS HERE ---
        // We attach the event listener to the forms, not the buttons.
        document.getElementById('email-form').addEventListener('submit', handleExport);

        async function handleExport(event) {
            event.preventDefault();
            if (!currentReportData) { alert('Please generate a report first.'); return; }

            const targetId = event.target.id;
            let url = '';
            const formData = new FormData();
            formData.append('reportData', JSON.stringify(currentReportData));

            if (targetId.includes('email')) {
                url = 'api/email_report.php';
                formData.append('recipient', document.getElementById('recipient-email').value);
            }

            if (!url) return;

            // Hide modals after submission
            const emailModal = bootstrap.Modal.getInstance(document.getElementById('emailModal'));
            if (emailModal) emailModal.hide();

            loadingSpinner.style.display = 'block';
            try {
                const response = await fetch(url, { method: 'POST', body: formData });
                const result = await response.json();
                console.log(result);
                
                if (result.success) {
                    alert(result.message);
                    if (result.url) { window.open(result.url, '_blank'); }
                } else {
                    alert(`Error: ${result.message}`);
                }
            } catch (e) {
                alert('An unexpected error occurred.');
            } finally {
                loadingSpinner.style.display = 'none';
            }
        }
    });
</script>
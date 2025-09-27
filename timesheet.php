<?php
// timesheet.php

require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'config/db.php';
require_once 'includes/functions.php';

$user_id = $_SESSION['id'];

// --- FORM PROCESSING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('CSRF token validation failed.');
    }

    if (isset($_POST['save_time_entry'])) {
        $project_id = $_POST['project_id'];
        $todo_id = !empty($_POST['todo_id']) ? $_POST['todo_id'] : NULL;
        $date = $_POST['date'];
        $start_time_str = $_POST['start_time'];
        $end_time_str = $_POST['end_time'];

        $date_formatted = date('Y-m-d', strtotime($date));
        $start_time = date('Y-m-d H:i:s', strtotime("$date_formatted $start_time_str"));
        $end_time = date('Y-m-d H:i:s', strtotime("$date_formatted $end_time_str"));

        $reason = trim($_POST['reason']);
        $notes = trim($_POST['notes']);
        $edit_id = $_POST['edit_id'];

        // *** THE FIX IS HERE ***
        // Set percentages correctly for a manual entry. 
        // Activity is 0%, Idle is 0%, and Manual is 100%.
        $activity_percent = 0;
        $idle_percent = 0;
        $manual_percent = 100;

        if ($edit_id > 0) {
            // Updated the UPDATE query to also set the percentages for manual edits.
            $sql = "UPDATE time_entries SET project_id = ?, todo_id = ?, start_time = ?, end_time = ?, reason = ?, notes = ?, activity_percent = ?, idle_percent = ?, manual_percent = ? WHERE id = ? AND user_id = ?";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("iissssiiiii", $project_id, $todo_id, $start_time, $end_time, $reason, $notes, $activity_percent, $idle_percent, $manual_percent, $edit_id, $user_id);
                $stmt->execute();
            }
        } else {
            // The INSERT query now uses the corrected percentage values.
            $sql = "INSERT INTO time_entries (user_id, project_id, todo_id, start_time, end_time, reason, notes, activity_percent, idle_percent, manual_percent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("iiisssiiii", $user_id, $project_id, $todo_id, $start_time, $end_time, $reason, $notes, $activity_percent, $idle_percent, $manual_percent);
                $stmt->execute();
            }
        }
        // Redirect back to the same date view after saving.
        $start_date_on_page = isset($_GET['start']) ? $_GET['start'] : $date_formatted;
        $end_date_on_page = isset($_GET['end']) ? $_GET['end'] : $date_formatted;
        header("location: timesheet.php?start=" . $start_date_on_page . "&end=" . $end_date_on_page);
        exit();
    }

    if (isset($_POST['delete_time_entry'])) {
        $entry_id = $_POST['entry_id'];
        $sql = "DELETE FROM time_entries WHERE id = ? AND user_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ii", $entry_id, $user_id);
            $stmt->execute();
        }
        // Preserve the current date range on redirect after deletion.
        $start_date_on_page = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d');
        $end_date_on_page = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');
        header("location: timesheet.php?start=" . $start_date_on_page . "&end=" . $end_date_on_page);
        exit();
    }
}

// --- DATA FETCHING ---
$start_date_daily = isset($_GET['start']) ? $_GET['start'] : date('Y-m-d');
$end_date_daily = isset($_GET['end']) ? $_GET['end'] : date('Y-m-d');
$grouped_entries = [];
$sql_daily = "SELECT te.*, p.name as project_name, t.description as todo_description FROM time_entries te JOIN projects p ON te.project_id = p.id LEFT JOIN todos t ON te.todo_id = t.id WHERE te.user_id = ? AND DATE(te.start_time) BETWEEN ? AND ? ORDER BY te.start_time ASC";
if ($stmt_daily = $conn->prepare($sql_daily)) {
    $stmt_daily->bind_param("iss", $user_id, $start_date_daily, $end_date_daily);
    $stmt_daily->execute();
    $result_daily = $stmt_daily->get_result();
    while ($row = $result_daily->fetch_assoc()) {
        $date = date('Y-m-d', strtotime($row['start_time']));
        $grouped_entries[$date][] = $row;
    }
    $stmt_daily->close();
}

$projects = [];
$sql_projects = "SELECT id, name FROM projects WHERE user_id = ? ORDER BY name ASC";
if ($stmt_projects = $conn->prepare($sql_projects)) {
    $stmt_projects->bind_param("i", $user_id);
    $stmt_projects->execute();
    $result_projects = $stmt_projects->get_result();
    while ($row = $result_projects->fetch_assoc()) {
        $projects[] = $row;
    }
    $stmt_projects->close();
}
$conn->close();

$page_title = "Timesheet";
require_once 'includes/header.php';
?>

<main>
    <div class="wrapper d-flex">
        <?php require_once 'includes/sidebar.php'; ?>
        <div class="main-content flex-grow-1">
            <?php require_once 'includes/navbar.php'; ?>
            <div class="content py-4 px-4">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <h1 class="fs-3 fw-light m-0">View & edit timesheets</h1>
                    </div>
                    <div class="col-md-4">
                        <div class="tab-section d-flex justify-content-center">
                            <ul class="nav nav-pills" id="pills-tab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link active"
                                        id="pills-daily-tab"
                                        data-bs-toggle="pill"
                                        data-bs-target="#pills-daily"
                                        type="button"
                                        role="tab"
                                        aria-controls="pills-daily"
                                        aria-selected="true">
                                        Daily
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link"
                                        id="pills-weekly-tab"
                                        data-bs-toggle="pill"
                                        data-bs-target="#pills-weekly"
                                        type="button"
                                        role="tab"
                                        aria-controls="pills-weekly"
                                        aria-selected="false">
                                        Weekly
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="tab-content mt-1" id="pills-tabContent">
                    <div
                        class="tab-pane fade show active"
                        id="pills-daily"
                        role="tabpanel"
                        aria-labelledby="pills-daily-tab"
                        tabindex="0">
                        <div class="d-flex justify-content-between align-items-center mt-3 daily-header">
                            <div id="daterange" class="datepicker">
                                <input
                                    name="daterange"
                                    class="form-control"
                                    readonly="readonly" />
                                <i class="fa-solid fa-calendar"></i>
                            </div>
                            <div class="add-time-btn">
                                <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#timeEntryModal">Add Time</button>
                            </div>
                        </div>
                        <?php if (empty($grouped_entries)): ?>
                            <div class="text-center py-5">No time entries found for the selected date(s).</div>
                        <?php else: ?>
                            <?php foreach ($grouped_entries as $date => $entries): ?>
                                <div class="daily-timesheet mt-5">
                                    <h2 class="fs-5 mb-4"><?php echo date("l, F j, Y", strtotime($date)); ?>: <?php echo format_total_duration($entries); ?></h2>
                                    <div class="commonTable time-entries-table">
                                        <table class="table table-borderless">
                                            <thead>
                                                <tr>
                                                    <th class="project-header">Project</th>
                                                    <th>Reason</th>
                                                    <th>Activity</th>
                                                    <th>Idle</th>
                                                    <th>Manual</th>
                                                    <th>Duration</th>
                                                    <th>Time</th>
                                                    <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($entries as $entry): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="project-info d-flex align-items-center">
                                                                <div class="project-color" style="background-color: <?php echo getColorForString($entry['project_name']); ?>;">
                                                                    <?php echo strtoupper(substr($entry['project_name'], 0, 1)); ?>
                                                                </div>
                                                                <div class="project-name">
                                                                    <h2 class="fs-6 fw-medium mb-0"><?php echo htmlspecialchars($entry['project_name']); ?></h2>
                                                                    <?php if (!empty($entry['todo_description'])): ?>
                                                                        <span><?php echo htmlspecialchars($entry['todo_description']); ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div class="reason-text">
                                                                <p><?php echo !empty($entry['reason']) ? htmlspecialchars($entry['reason']) : '<span class="text-muted">-</span>'; ?></p>
                                                                <?php if (!empty($entry['notes'])): ?><p><span>Note: <?php echo htmlspecialchars($entry['notes']); ?></span></p><?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td class="activitiy-status">
                                                            <div
                                                                title=""
                                                                class="inline-block"
                                                                data-original-title="3:57:57">
                                                                <div><?php echo $entry['activity_percent']; ?>%
                                                                </div>
                                                        </td>
                                                        <td class="idle-status">
                                                            <div
                                                                title=""
                                                                class="inline-block"
                                                                data-original-title="0:00:00">
                                                                <?php echo $entry['idle_percent']; ?>%
                                                            </div>
                                                        </td>
                                                        <td class="manual-status">
                                                            <div
                                                                title=""
                                                                class="inline-block"
                                                                data-original-title="0:00:00">
                                                                <div><?php echo $entry['manual_percent']; ?>%
                                                                </div>
                                                        </td>
                                                        <td class="duration-status">
                                                            <span class=""><?php
                                                                            $startTime = new DateTime($entry['start_time']);
                                                                            $endTime = new DateTime($entry['end_time']);
                                                                            $durationInSeconds = $endTime->getTimestamp() - $startTime->getTimestamp();
                                                                            echo format_duration($durationInSeconds);
                                                                            ?></span>
                                                        </td>
                                                        <td>
                                                            <span class="">
                                                                <?php
                                                                $timezone = new DateTimeZone('Asia/Kolkata');

                                                                $startTime = new DateTime($entry['start_time'], new DateTimeZone('UTC'));
                                                                $startTime->setTimezone($timezone);

                                                                $endTime = new DateTime($entry['end_time'], new DateTimeZone('UTC'));
                                                                $endTime->setTimezone($timezone);

                                                                echo $startTime->format('g:i A') . ' - ' . $endTime->format('g:i A');
                                                                ?>
                                                            </span>
                                                        </td>
                                                        <td class="actions">
                                                            <div class="dropdown table-actions-dropdown">
                                                                <a
                                                                    data-bs-toggle="dropdown"
                                                                    role="button"
                                                                    aria-expanded="false"
                                                                    class="btn dropdown-toggle">Actions</a>
                                                                <ul
                                                                    class="dropdown-menu dropdown-menu-right dropdown-type_A">
                                                                    <li>
                                                                        <button class="dropdown-item edit-entry-btn" data-bs-toggle="modal" data-bs-target="#timeEntryModal" data-entry='<?php echo json_encode($entry, JSON_HEX_APOS); ?>'>Edit time entry</button>
                                                                    </li>
                                                                    <li>
                                                                        <button type="button" class="dropdown-item delete-entry-btn"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#deleteTimeEntryModal"
                                                                            data-entry-id="<?php echo $entry['id']; ?>">
                                                                            Delete time entry
                                                                        </button>
                                                                    </li>
                                                                </ul>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                    </div>
                    <div
                        class="tab-pane fade"
                        id="pills-weekly"
                        role="tabpanel"
                        aria-labelledby="pills-weekly-tab"
                        tabindex="0">
                        <div class="d-flex justify-content-between align-items-center mt-3 weekly-header">
                            <div class="d-flex align-items-center gap-2 flex-shrink-1 flex-grow-1">
                                <button
                                    id="prev-week-btn"
                                    class="btn btn-secondary btn-arrow"
                                    title="Previous Week">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button
                                    id="next-week-btn"
                                    class="btn btn-secondary btn-arrow"
                                    title="Next Week">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                                <div id="weekly-daterange" class="datepicker">
                                    <input
                                        name="weekly-daterange"
                                        class="form-control"
                                        readonly="readonly" />
                                    <i class="fa-solid fa-calendar"></i>
                                </div>
                            </div>
                            <div class="add-time-btn">
                                <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#timeEntryModal">Add Time</button>
                            </div>
                        </div>

                        <div class="weekly-timesheet mt-4">
                            <div class="commonTable">
                                <table class="w-100" id="weekly-time-grid">
                                    <thead></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="timeEntryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="timeEntryModalLabel">Add Time</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id" value="0">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="form-input mb-3">
                        <label for="project_id" class="form-label">PROJECT*</label>
                        <select name="project_id" id="project_id" class="select2">
                            <option value="">Select a project</option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?php echo $project['id']; ?>">
                                    <?php echo htmlspecialchars($project['name']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>
                    <div class="form-input mb-3">
                        <label for="todo_id" class="form-label">TO-DO</label>
                        <select class="select2" name="todo_id" id="todo_id">
                            <option value="">Select a to-do</option>
                        </select>
                    </div>
                    <div class="form-input mb-3">
                        <label class="form-label">TIME SPAN*</label>
                        <div class="d-flex align-items-center gap-2">
                            <div id="current-daterange" class="datepicker">
                                <input
                                    name="date"
                                    class="form-control"
                                    readonly="readonly"
                                    id="modal_date_input" />
                                <i class="fa-solid fa-calendar"></i>
                            </div>
                            <span>FROM</span>
                            <input type="time" class="form-control" name="start_time" id="start_time" required>
                            <span>TO</span>
                            <input type="time" class="form-control" name="end_time" id="end_time" required>
                        </div>
                    </div>
                    <div class="form-input mb-3">
                        <label for="reason" class="form-label">REASON</label>
                        <select class="select2" name="reason" id="reason">
                            <option value="">Why are you adding this time entry?</option>
                            <option value="Forgot to start/stop timer">Forgot to start/stop timer</option>
                            <option value="Working on-site">Working on-site</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <a href="#" id="add-note-link" class="text-decoration-none">
                            <i class="fa-solid fa-plus me-1"></i>
                            Add note
                        </a>
                    </div>
                    <div class="mb-3 d-none" id="notes-container">
                        <label for="notes" class="form-label">NOTE</label>
                        <textarea class="form-control" name="notes" id="notes" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_time_entry" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteTimeEntryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this time entry? This action cannot be undone.</p>
                    <input type="hidden" name="entry_id" id="delete_entry_id">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" name="delete_time_entry" class="btn btn-danger">Delete</button></div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
    $(document).ready(function() {
        // --- Daily View Daterangepicker ---
        const dailyPickerInput = $('#daterange input');
        const urlParams = new URLSearchParams(window.location.search);
        const startDateParam = urlParams.get('start') || moment().format('YYYY-MM-DD');
        const endDateParam = urlParams.get('end') || moment().format('YYYY-MM-DD');

        function dailyCallback(start, end) {
            dailyPickerInput.val(start.format('ddd, MMM D, YYYY') + ' - ' + end.format('ddd, MMM D, YYYY'));
        }

        dailyPickerInput.daterangepicker({
            startDate: moment(startDateParam),
            endDate: moment(endDateParam),
            locale: {
                format: 'ddd, MMM D, YYYY'
            },
            ranges: {
                Today: [moment(), moment()],
                Yesterday: [moment().subtract(1, "days"), moment().subtract(1, "days")],
                "Last 7 Days": [moment().subtract(6, "days"), moment()],
                "Last Week": [
                    moment().subtract(1, "weeks").startOf("week"),
                    moment().subtract(1, "weeks").endOf("week"),
                ],
                "Last 2 Weeks": [
                    moment().subtract(2, "weeks").startOf("week"),
                    moment().subtract(1, "weeks").endOf("week"),
                ],
                "This Month": [moment().startOf("month"), moment().endOf("month")],
                "Last Month": [
                    moment().subtract(1, "month").startOf("month"),
                    moment().subtract(1, "month").endOf("month"),
                ],
            },
            linkedCalendars: false,
            autoUpdateInput: false,
            showCustomRangeLabel: false,
            alwaysShowCalendars: true,
            cancelClass: "btn-secondary",
        }, dailyCallback);

        dailyCallback(moment(startDateParam), moment(endDateParam));

        dailyPickerInput.on('show.daterangepicker', function(ev, picker) {
            var $container = picker.container;
            var $ranges = $container.find(".ranges");
            var $buttons = $container.find(".drp-buttons");
            if ($ranges.length && $buttons.length) {
                $buttons.appendTo($ranges);
            }
        });

        dailyPickerInput.on('apply.daterangepicker', function(ev, picker) {
            const startDate = picker.startDate.format('YYYY-MM-DD');
            const endDate = picker.endDate.format('YYYY-MM-DD');
            window.location.href = `timesheet.php?start=${startDate}&end=${endDate}`;
        });

        // --- Weekly View Logic ---
        moment.updateLocale("en", {
            week: {
                dow: 1
            }
        });
        let currentWeeklyStart;
        let currentWeeklyEnd;
        const colorPalette = ["#4A90E2", "#50E3C2", "#F5A623", "#9013FE", "#7ED321", "#D0021B", "#BD10E0"];

        // *** CHANGE IS HERE: Added a standard CRC32 function ***
        function crc32(str) {
            let crcTable = window.crcTable || (window.crcTable = []);
            let c;
            for (let n = 0; n < 256; n++) {
                c = n;
                for (let k = 0; k < 8; k++) {
                    c = ((c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1));
                }
                crcTable[n] = c;
            }
            let crc = 0 ^ (-1);
            for (let i = 0; i < str.length; i++) {
                crc = (crc >>> 8) ^ crcTable[(crc ^ str.charCodeAt(i)) & 0xFF];
            }
            return (crc ^ (-1)) >>> 0;
        }

        // *** CHANGE IS HERE: Updated getColorForString to use CRC32 ***
        function getColorForString(str) {
            const hash = crc32(str);
            const index = Math.abs(hash) % colorPalette.length;
            return colorPalette[index];
        }

        function updateArrowButtonsState() {
            if (currentWeeklyEnd && currentWeeklyEnd.isSameOrAfter(moment(), 'day')) {
                $('#next-week-btn').prop('disabled', true);
            } else {
                $('#next-week-btn').prop('disabled', false);
            }
        }

        async function renderWeeklyGrid(startDate, endDate) {
            const tableHead = $("#weekly-time-grid thead"),
                tableBody = $("#weekly-time-grid tbody");
            tableBody.html('<tr><td colspan="9" class="text-center">Loading...</td></tr>');

            try {
                const response = await fetch(`api/api_get_weekly_data.php?start=${startDate.format('YYYY-MM-DD')}&end=${endDate.format('YYYY-MM-DD')}`);
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                const projectData = await response.json();

                const days = ["MON", "TUE", "WED", "THU", "FRI", "SAT", "SUN"];
                let headerHTML = '<tr><th>Project</th>';
                const dateHeaders = [];
                for (let dt = startDate.clone(); dt.isSameOrBefore(endDate); dt.add(1, 'day')) {
                    dateHeaders.push(dt.clone());
                    const dayName = days[dt.isoWeekday() - 1];
                    headerHTML += `<th><div class="date-header-container"><div class="date-number-left">${dt.date()}</div><div class="date-details-right"><div class="day-name-top">${dayName}</div><div class="month-name-bottom">${dt.format("MMM").toUpperCase()}</div></div></div></th>`;
                }
                headerHTML += `<th class="total-col">Total</th></tr>`;
                tableHead.html(headerHTML);
                tableBody.html("");

                if (Object.keys(projectData).length === 0) {
                    tableBody.html('<tr><td colspan="9" class="text-center">No time entries for this week.</td></tr>');
                    return;
                }

                for (const projectName in projectData) {
                    let rowHTML = `<tr><td><div class="project-cell-content"><div class="project-initial-circle" style="background-color: ${getColorForString(projectName)};">${projectName.charAt(0).toUpperCase()}</div><span>${projectName}</span></div></td>`;
                    let totalSeconds = 0;
                    dateHeaders.forEach(date => {
                        const dateKey = date.format("YYYY-MM-DD");
                        const time = projectData[projectName][dateKey] || "-";
                        rowHTML += `<td>${time}</td>`;
                        if (time !== "-") {
                            const parts = time.split(":").map(Number);
                            totalSeconds += parts[0] * 3600 + parts[1] * 60 + parts[2];
                        }
                    });
                    const h = Math.floor(totalSeconds / 3600);
                    const m = Math.floor((totalSeconds % 3600) / 60);
                    rowHTML += `<td class="total-col">${h}h ${m.toString().padStart(2, '0')}m</td></tr>`;
                    tableBody.append(rowHTML);
                }
            } catch (error) {
                console.error("Failed to render weekly grid:", error);
                tableBody.html('<tr><td colspan="9" class="text-center text-danger">Error loading weekly data.</td></tr>');
            }
        }

        function updateWeekDisplay(start) {
            currentWeeklyStart = start.clone().startOf('isoWeek');
            currentWeeklyEnd = start.clone().endOf('isoWeek');
            $("#weekly-daterange input").val(currentWeeklyStart.format("MMM D, YYYY") + " - " + currentWeeklyEnd.format("MMM D, YYYY"));
            renderWeeklyGrid(currentWeeklyStart, currentWeeklyEnd);
            updateArrowButtonsState();
        }

        const weeklyPicker = $("#weekly-daterange input").daterangepicker({
            singleDatePicker: true,
            autoUpdateInput: false,
            startDate: moment(),
            maxDate: moment(),
            locale: {
                format: "MMM D, YYYY"
            },
        });
        weeklyPicker.on('apply.daterangepicker', function(ev, picker) {
            updateWeekDisplay(picker.startDate);
        });

        $("#prev-week-btn").on("click", () => updateWeekDisplay(currentWeeklyStart.clone().subtract(1, 'week')));
        $("#next-week-btn").on("click", () => updateWeekDisplay(currentWeeklyStart.clone().add(1, 'week')));

        $('#pills-weekly-tab').one('shown.bs.tab', () => updateWeekDisplay(moment()));

        // --- Modal and Select2 Logic ---
        $('.select2').each(function() {
            var placeholderText = $(this).find('option:first').text();
            $(this).select2({
                placeholder: placeholderText,
                allowClear: true,
                dropdownParent: $('#timeEntryModal')
            });
        });

        $('#current-daterange input').daterangepicker({
            singleDatePicker: true,
            autoUpdateInput: false,
            locale: {
                format: 'ddd, MMM D, YYYY'
            },
            cancelClass: "btn-secondary",
        });

        $('#current-daterange input').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('ddd, MMM D, YYYY'));
        });
        const projectSelect = document.getElementById('project_id');
        const todoSelect = document.getElementById('todo_id');

        function fetchTodos(projectId, selectedTodoId = null) {
            todoSelect.innerHTML = '<option value="">Loading...</option>';
            if (!projectId) {
                todoSelect.innerHTML = '<option value="">Select a to-do</option>';
                $(todoSelect).trigger('change');
                return;
            }
            fetch(`api/api_get_todos.php?project_id=${projectId}`).then(response => response.json()).then(todos => {
                todoSelect.innerHTML = '<option value="">Select a to-do</option>';
                todos.forEach(todo => {
                    const option = new Option(todo.description, todo.id);
                    if (selectedTodoId && todo.id == selectedTodoId) {
                        option.selected = true;
                    }
                    todoSelect.add(option);
                });
                $(todoSelect).trigger('change');
            });
        }

        $(projectSelect).on('change', () => fetchTodos(projectSelect.value));

        const addNoteLink = document.getElementById('add-note-link');
        const notesContainer = document.getElementById('notes-container');
        addNoteLink.addEventListener('click', function(e) {
            e.preventDefault();
            notesContainer.classList.remove('d-none');
            this.classList.add('d-none');
        });
        const timeEntryModal = document.getElementById('timeEntryModal');
        timeEntryModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const modalTitle = timeEntryModal.querySelector('.modal-title');
            const form = timeEntryModal.querySelector('form');
            form.reset();
            $('.select2').val(null).trigger('change');
            notesContainer.classList.add('d-none');
            addNoteLink.classList.remove('d-none');
            document.getElementById('edit_id').value = 0;
            modalTitle.textContent = 'Add Time';

            const defaultDate = moment();
            $('#modal_date_input').data('daterangepicker').setStartDate(defaultDate);
            $('#modal_date_input').data('daterangepicker').setEndDate(defaultDate);
            $('#modal_date_input').val(defaultDate.format('ddd, MMM D, YYYY'));
            document.getElementById('start_time').value = new Date().toTimeString().slice(0, 5);
            document.getElementById('end_time').value = new Date().toTimeString().slice(0, 5);
            if (button && button.classList.contains('edit-entry-btn')) {
                modalTitle.textContent = 'Edit Time';
                const entryData = JSON.parse(button.dataset.entry);
                document.getElementById('edit_id').value = entryData.id;

                fetchTodos(entryData.project_id, entryData.todo_id);

                $('#project_id').val(entryData.project_id).trigger('change.select2');
                $('#reason').val(entryData.reason).trigger('change');

                const entryDate = moment(entryData.start_time);
                $('#modal_date_input').data('daterangepicker').setStartDate(entryDate);
                $('#modal_date_input').data('daterangepicker').setEndDate(entryDate);
                $('#modal_date_input').val(entryDate.format('ddd, MMM D, YYYY'));

                document.getElementById('start_time').value = entryData.start_time.slice(11, 16);
                document.getElementById('end_time').value = entryData.end_time.slice(11, 16);
                if (entryData.notes) {
                    notesContainer.classList.remove('d-none');
                    addNoteLink.classList.add('d-none');
                    document.getElementById('notes').value = entryData.notes;
                }
            }
        });

        const deleteTimeEntryModal = document.getElementById('deleteTimeEntryModal');
        deleteTimeEntryModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const entryId = button.getAttribute('data-entry-id');
            const deleteInput = deleteTimeEntryModal.querySelector('#delete_entry_id');
            deleteInput.value = entryId;
        });
    });
</script>
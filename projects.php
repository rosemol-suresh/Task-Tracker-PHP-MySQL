<?php
// projects.php

// 1. Initialize session and check for logged-in user
require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// 2. Include database connection
require_once 'config/db.php';

$user_id = $_SESSION['id'];
$project_name_err = "";
$project_name = "";
$edit_id = 0;

// Check for flash messages
$flash_message = ["type" => "", "message" => ""];
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// --- FORM PROCESSING for Add/Edit/Delete ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['save_project'])) {
        $edit_id = $_POST['edit_id'];
        if (empty(trim($_POST["project_name"]))) {
            $project_name_err = "Project name cannot be empty.";
        } else {
            $project_name = trim($_POST["project_name"]);
        }
        if (empty($project_name_err)) {
            if ($edit_id > 0) {
                $sql = "UPDATE projects SET name = ? WHERE id = ? AND user_id = ?";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("sii", $project_name, $edit_id, $user_id);
                    $stmt->execute();
                }
            } else {
                $sql = "INSERT INTO projects (user_id, name) VALUES (?, ?)";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("is", $user_id, $project_name);
                    $stmt->execute();
                }
            }
            header("location: projects.php");
            exit();
        }
    }
    if (isset($_POST['delete_project'])) {
        $project_id_to_delete = $_POST['project_id'];

        // Start a transaction to ensure all or nothing is deleted
        $conn->begin_transaction();

        try {
            // 1. Delete associated time entries
            $sql_time_entries = "DELETE FROM time_entries WHERE project_id = ? AND user_id = ?";
            $stmt_time_entries = $conn->prepare($sql_time_entries);
            $stmt_time_entries->bind_param("ii", $project_id_to_delete, $user_id);
            $stmt_time_entries->execute();
            $stmt_time_entries->close();

            // 2. Delete associated todos
            $sql_todos = "DELETE FROM todos WHERE project_id = ? AND user_id = ?";
            $stmt_todos = $conn->prepare($sql_todos);
            $stmt_todos->bind_param("ii", $project_id_to_delete, $user_id);
            $stmt_todos->execute();
            $stmt_todos->close();

            // 3. Delete the project itself
            $sql_project = "DELETE FROM projects WHERE id = ? AND user_id = ?";
            $stmt_project = $conn->prepare($sql_project);
            $stmt_project->bind_param("ii", $project_id_to_delete, $user_id);
            $stmt_project->execute();
            $stmt_project->close();

            // If all queries were successful, commit the transaction
            $conn->commit();
            $_SESSION['flash_message'] = ["type" => "success", "message" => "Project and all associated data have been deleted."];
        } catch (mysqli_sql_exception $exception) {
            // If any query fails, roll back the transaction
            $conn->rollback();
            $_SESSION['flash_message'] = ["type" => "danger", "message" => "Error deleting project. Please try again."];
        }

        header("location: projects.php");
        exit();
    }
}

// --- INITIAL DATA FETCHING (for page load) ---
$initial_projects = [];
$sql = "SELECT p.id, p.name, COUNT(t.id) AS todo_count 
        FROM projects p 
        LEFT JOIN todos t ON p.id = t.project_id
        WHERE p.user_id = ? 
        GROUP BY p.id, p.name 
        ORDER BY p.created_at ASC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $initial_projects[] = $row;
        }
    }
    $stmt->close();
}
$conn->close();

// 3. Set page title and include header
$page_title = "Projects";
require_once 'includes/header.php';
?>

<!-- Toast Notification Container -->
<div aria-live="polite" aria-atomic="true" class="position-relative">
    <div class="toast-container top-0 end-0 p-3" style="z-index: 1100;">
        <?php if (!empty($flash_message['message'])) : ?>
            <div class="toast show align-items-center text-bg-<?php echo htmlspecialchars($flash_message['type']); ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <?php echo htmlspecialchars($flash_message['message']); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<main>
    <div class="wrapper d-flex">
        <?php require_once 'includes/sidebar.php'; ?>
        <div class="main-content flex-grow-1">
            <!-- Navbar -->
            <?php require_once 'includes/navbar.php'; ?>
            <div class="content py-4 px-4">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <h1 class="fs-3 fw-light m-0">Projects</h1>
                    </div>
                </div>
                <div class="row align-items-center mt-5">
                    <div class="col-md-6">
                        <div class="search">
                            <input
                                type="search"
                                class="form-control"
                                id="project-search-input"
                                placeholder="Search Projects" />
                            <i class="fa fa-search"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#projectModal">Add Project</button>
                        </div>
                    </div>
                </div>
                <div class="project-table commonTable mt-4 p-2">
                    <table class="table table-borderless rounded-0 overflow-auto">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">To-dos</th>
                                <th scope="col"></th>
                            </tr>
                        </thead>
                        <tbody id="project-table-body">
                            <?php if (empty($initial_projects)): ?>
                                <tr>
                                    <td colspan="3" class="text-center">No projects found. Click "Add Project" to get started.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($initial_projects as $project): ?>

                                    <tr>
                                        <td><?php echo htmlspecialchars($project['name']); ?></td>
                                        <td><?php echo $project['todo_count']; ?></td>
                                        <td>
                                            <div class="dropdown table-actions-dropdown">
                                                <button
                                                    data-bs-toggle="dropdown"
                                                    role="button"
                                                    aria-expanded="false"
                                                    class="btn dropdown-toggle">Actions
                                                </button>
                                                <ul
                                                    class="dropdown-menu dropdown-menu-right dropdown-type_A">
                                                    <li>
                                                        <button class="dropdown-item edit-project-btn"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#projectModal"
                                                            data-project-id="<?php echo $project['id']; ?>"
                                                            data-project-name="<?php echo htmlspecialchars($project['name']); ?>">
                                                            Edit Project
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button class="dropdown-item delete-project-btn"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#deleteProjectModal"
                                                            data-project-id="<?php echo $project['id']; ?>">
                                                            Delete project
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>


<div class="modal fade" id="projectModal" tabindex="-1" aria-labelledby="projectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="projectModalLabel">Add Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id" value="0">
                    <div class="mb-3">
                        <label for="project_name" class="form-label">Project Name</label>
                        <input type="text" class="form-control <?php echo (!empty($project_name_err)) ? 'is-invalid' : ''; ?>" id="project_name" name="project_name" required>
                        <div class="invalid-feedback"><?php echo $project_name_err; ?></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="save_project" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteProjectModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this project? All associated to-dos and time entries will also be deleted. This action cannot be undone.
                    <input type="hidden" name="project_id" id="delete_project_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_project" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const projectModal = document.getElementById('projectModal');
        const deleteProjectModal = document.getElementById('deleteProjectModal');

        // Handle data for the Add/Edit modal
        projectModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const modalTitle = projectModal.querySelector('.modal-title');
            const editIdInput = projectModal.querySelector('#edit_id');
            const projectNameInput = projectModal.querySelector('#project_name');

            if (button.classList.contains('edit-project-btn')) {
                // It's an Edit action
                const projectId = button.getAttribute('data-project-id');
                const projectName = button.getAttribute('data-project-name');

                modalTitle.textContent = 'Edit Project';
                editIdInput.value = projectId;
                projectNameInput.value = projectName;
            } else {
                // It's an Add action
                modalTitle.textContent = 'Add Project';
                editIdInput.value = '0';
                projectNameInput.value = '';
            }
        });

        // Handle data for the Delete modal
        deleteProjectModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const projectId = button.getAttribute('data-project-id');
            const deleteInput = deleteProjectModal.querySelector('#delete_project_id');
            deleteInput.value = projectId;
        });

        // --- Live Search Logic ---
        const searchInput = document.getElementById('project-search-input');
        const tableBody = document.getElementById('project-table-body');

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value;
            fetch(`api/api_search_projects.php?search=${encodeURIComponent(searchTerm)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(projects => {
                    tableBody.innerHTML = '';
                    if (projects.length > 0) {
                        projects.forEach(project => {
                            const row = `<tr><td>${project.name}</td><td>${project.todo_count}</td><td class="text-end"><div class="dropdown table-actions-dropdown"><button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button><ul class="dropdown-menu dropdown-menu-end dropdown-type_A"><li><button class="dropdown-item edit-project-btn" data-bs-toggle="modal" data-bs-target="#projectModal" data-project-id="${project.id}" data-project-name="${project.name}">Edit Project</button></li><li><button class="dropdown-item text-danger delete-project-btn" data-bs-toggle="modal" data-bs-target="#deleteProjectModal" data-project-id="${project.id}">Delete project</button></li></ul></div></td></tr>`;
                            tableBody.innerHTML += row;
                        });
                    } else {
                        const emptyRow = `<tr><td colspan="3" class="text-center">No projects found matching your search.</td></tr>`;
                        tableBody.innerHTML = emptyRow;
                    }
                })
                .catch(error => {
                    console.error('There was a problem with the fetch operation:', error);
                    const errorRow = `<tr><td colspan="3" class="text-center text-danger">Error loading data.</td></tr>`;
                    tableBody.innerHTML = errorRow;
                });
        });

        // JavaScript to show toast notifications
        const toastEl = document.querySelector('.toast');
        if (toastEl) {
            const toast = new bootstrap.Toast(toastEl, {
                autohide: true,
                delay: 5000
            });
            toast.show();
        }
    });
</script>
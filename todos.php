<?php
// todos.php

// 1. Initialize session and check for logged-in user
require_once 'config/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// 2. Include database connection
require_once 'config/db.php';

$user_id = $_SESSION['id'];
$todo_name_err = "";
$edit_id = 0;

// --- FORM PROCESSING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- HANDLE ADDING OR EDITING A TO-DO ---
    if (isset($_POST['save_todo'])) {
        $project_id = $_POST['project_id'];
        $edit_id = $_POST['edit_id'];
        $todo_name = trim($_POST["todo_name"]);

        if (empty($todo_name)) {
            $todo_name_err = "To-do name cannot be empty.";
        }

        if (empty($todo_name_err)) {
            if ($edit_id > 0) {
                $sql = "UPDATE todos SET description = ? WHERE id = ? AND user_id = ?";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("sii", $todo_name, $edit_id, $user_id);
                    $stmt->execute();
                }
            } else {
                $sql = "INSERT INTO todos (project_id, user_id, description) VALUES (?, ?, ?)";
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("iis", $project_id, $user_id, $todo_name);
                    $stmt->execute();
                }
            }
            header("location: todos.php?project_id=" . $project_id);
            exit();
        }
    }

    // --- HANDLE TOGGLING STATUS ---
    if (isset($_POST['toggle_status'])) {
        $todo_id = $_POST['todo_id'];
        $current_status = $_POST['current_status'];
        $project_id = $_POST['project_id'];

        $new_status = ($current_status == 'active') ? 'completed' : 'active';

        $sql = "UPDATE todos SET status = ? WHERE id = ? AND user_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sii", $new_status, $todo_id, $user_id);
            $stmt->execute();
        }
        header("location: todos.php?project_id=" . $project_id);
        exit();
    }

    // --- HANDLE DELETING A TO-DO ---
    if (isset($_POST['delete_todo'])) {
        $todo_id = $_POST['todo_id'];
        $project_id = $_POST['project_id'];

        $sql = "DELETE FROM todos WHERE id = ? AND user_id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ii", $todo_id, $user_id);
            $stmt->execute();
        }
        header("location: todos.php?project_id=" . $project_id);
        exit();
    }
}

// --- DATA FETCHING ---
$projects = [];
$sql_projects = "SELECT id, name FROM projects WHERE user_id = ? ORDER BY created_at ASC";
if ($stmt_projects = $conn->prepare($sql_projects)) {
    $stmt_projects->bind_param("i", $user_id);
    $stmt_projects->execute();
    $result_projects = $stmt_projects->get_result();
    while ($row = $result_projects->fetch_assoc()) {
        $projects[] = $row;
    }
    $stmt_projects->close();
}

$selected_project_id = 0;
if (isset($_GET['project_id'])) {
    $selected_project_id = (int)$_GET['project_id'];
} elseif (!empty($projects)) {
    $selected_project_id = $projects[0]['id'];
}

$initial_todos = []; // Changed variable name for clarity
if ($selected_project_id > 0) {
    $sql_todos = "SELECT id, description, status, created_at FROM todos WHERE project_id = ? AND user_id = ? ORDER BY created_at ASC";
    if ($stmt_todos = $conn->prepare($sql_todos)) {
        $stmt_todos->bind_param("ii", $selected_project_id, $user_id);
        $stmt_todos->execute();
        $result_todos = $stmt_todos->get_result();
        while ($row = $result_todos->fetch_assoc()) {
            $initial_todos[] = $row;
        }
        $stmt_todos->close();
    }
}
$conn->close();

$page_title = "To-Dos";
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
                        <h1 class="fs-3 fw-light m-0">To-dos</h1>
                    </div>
                </div>
                <div class="row align-items-end mt-5">
                    <div class="col-md-3">
                        <form action="todos.php" method="GET" class="d-flex align-items-center">
                            <div class="form-input w-100">
                                <label for="project_filter">Project</label>
                                <select name="project_id" id="project_filter" class="select2" onchange="this.form.submit()">
                                    <?php if (empty($projects)): ?>
                                        <option>Please create a project first</option>
                                    <?php else: ?>
                                        <?php foreach ($projects as $project): ?>
                                            <option value="<?php echo $project['id']; ?>" <?php echo ($selected_project_id == $project['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($project['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="offset-md-3 col-md-6">
                        <div class="d-flex gap-3 justify-content-end align-items-end todo-actions">
                            <div class="search">
                                <input
                                    type="search"
                                    class="form-control"
                                    placeholder="Search Projects"
                                    id="todo-search-input"
                                    <?php echo empty($projects) ? 'disabled' : ''; ?> />
                                <i class="fa fa-search"></i>
                            </div>
                            <div class="add-todo-btn d-flex justify-content-end">
                                <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#todoModal" <?php echo empty($projects) ? 'disabled' : ''; ?>>Add To-do</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="todo-table commonTable mt-5 p-2">
                    <table class="table table-borderless overflow-auto m-0 rounded-0">
                        <thead>
                            <tr>
                                <th scope="col">To-do</th>
                                <th scope="col">Created</th>
                                <th scope="col">Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="todo-table-body">
                            <?php if (empty($initial_todos)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No to-dos found for this project.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($initial_todos as $todo): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($todo['description']); ?></td>
                                        <td><?php echo date("D, M j, Y g:i a", strtotime($todo['created_at'])); ?></td>
                                        <td><?php echo ucfirst($todo['status']); ?></td>
                                        <td>
                                            <div class="dropdown table-actions-dropdown">
                                                <button
                                                    data-bs-toggle="dropdown"
                                                    role="button"
                                                    aria-expanded="false"
                                                    class="btn dropdown-toggle">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-right dropdown-type_A">
                                                    <li>
                                                        <button class="dropdown-item edit-todo-btn" data-bs-toggle="modal" data-bs-target="#todoModal" data-todo-id="<?php echo $todo['id']; ?>" data-todo-name="<?php echo htmlspecialchars($todo['description']); ?>">Edit</button>
                                                    </li>
                                                    <li>
                                                        <form action="todos.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="todo_id" value="<?php echo $todo['id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $todo['status']; ?>">
                                                            <input type="hidden" name="project_id" value="<?php echo $selected_project_id; ?>">
                                                            <button type="submit" name="toggle_status" class="dropdown-item">
                                                                <?php echo ($todo['status'] == 'active') ? 'Mark as complete' : 'Reopen To-do'; ?>
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <button class="dropdown-item delete-todo-btn" data-bs-toggle="modal" data-bs-target="#deleteTodoModal" data-todo-id="<?php echo $todo['id']; ?>">Delete</button>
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

<!-- Add/Edit To-do Modal -->
<div class="modal fade" id="todoModal" tabindex="-1" aria-labelledby="todoModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="todos.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="todoModalLabel">Add To-do</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id" value="0">
                    <input type="hidden" name="project_id" value="<?php echo $selected_project_id; ?>">
                    <div class="mb-3">
                        <label for="todo_name" class="form-label">To-do Name</label>
                        <input type="text" class="form-control" id="todo_name" name="todo_name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="save_todo" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTodoModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="todos.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this to-do? This action cannot be undone.
                    <input type="hidden" name="todo_id" id="delete_todo_id">
                    <input type="hidden" name="project_id" value="<?php echo $selected_project_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_todo" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const todoModal = document.getElementById('todoModal');
        const deleteTodoModal = document.getElementById('deleteTodoModal');

        todoModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const modalTitle = todoModal.querySelector('.modal-title');
            const editIdInput = todoModal.querySelector('#edit_id');
            const todoNameInput = todoModal.querySelector('#todo_name');

            if (button.classList.contains('edit-todo-btn')) {
                const todoId = button.getAttribute('data-todo-id');
                // *** THE FIX IS HERE ***
                // The JavaScript was looking for 'data-todo-name', but the button had 'data-todo-description'.
                // I've corrected the button's attribute to be 'data-todo-name' to match this.
                const todoName = button.getAttribute('data-todo-name');

                modalTitle.textContent = 'Edit To-do';
                editIdInput.value = todoId;
                todoNameInput.value = todoName;
            } else {
                modalTitle.textContent = 'Add To-do';
                editIdInput.value = '0';
                todoNameInput.value = '';
            }
        });

        deleteTodoModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const todoId = button.getAttribute('data-todo-id');
            const deleteInput = deleteTodoModal.querySelector('#delete_todo_id');
            deleteInput.value = todoId;
        });

        const searchInput = document.getElementById('todo-search-input');
        const tableBody = document.getElementById('todo-table-body');
        const projectFilter = document.getElementById('project_filter');

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value;
            const projectId = projectFilter.value;

            fetch(`api/api_search_todos.php?project_id=${projectId}&search=${encodeURIComponent(searchTerm)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(todos => {
                    tableBody.innerHTML = ''; // Clear current table
                    if (todos.length > 0) {
                        todos.forEach(todo => {
                            const toggleStatusText = todo.status === 'active' ? 'Mark as complete' : 'Reopen To-do';
                            const row = `
                            <tr>
                                <td>${todo.description}</td>
                                <td>${todo.created_at_formatted}</td>
                                <td>${todo.status_formatted}</td>
                                <td class="text-end">
                                    <div class="dropdown table-actions-dropdown">
                                        <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                        <ul class="dropdown-menu dropdown-menu-end dropdown-type_A">
                                            <li><button class="dropdown-item edit-todo-btn" data-bs-toggle="modal" data-bs-target="#todoModal" data-todo-id="${todo.id}" data-todo-name="${todo.description}">Edit</button></li>
                                            <li>
                                                <form action="todos.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="todo_id" value="${todo.id}">
                                                    <input type="hidden" name="current_status" value="${todo.status}">
                                                    <input type="hidden" name="project_id" value="${projectId}">
                                                    <button type="submit" name="toggle_status" class="dropdown-item">${toggleStatusText}</button>
                                                </form>
                                            </li>
                                            <li><button class="dropdown-item  delete-todo-btn" data-bs-toggle="modal" data-bs-target="#deleteTodoModal" data-todo-id="${todo.id}">Delete</button></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>`;
                            tableBody.innerHTML += row;
                        });
                    } else {
                        const emptyRow = `<tr><td colspan="4" class="text-center">No to-dos found matching your search.</td></tr>`;
                        tableBody.innerHTML = emptyRow;
                    }
                })
                .catch(error => {
                    console.error('There was a problem with the fetch operation:', error);
                    const errorRow = `<tr><td colspan="4" class="text-center text-danger">Error loading data.</td></tr>`;
                    tableBody.innerHTML = errorRow;
                });
        });
    });
</script>
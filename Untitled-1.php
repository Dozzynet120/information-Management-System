<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

$user = $_SESSION['user'];
$user_id = $user['id'];
$is_admin = ($user['role'] === 'admin');

// Add Task (Admin only)
if ($is_admin && isset($_POST['add_task'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $assigned_to = $_POST['assigned_to'];
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'];

    if ($title && $assigned_to && $due_date) {
        $stmt = $conn->prepare("INSERT INTO tasks (title, description, assigned_to, priority, due_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssiss", $title, $description, $assigned_to, $priority, $due_date);
        $stmt->execute();
        $success = "Task assigned successfully!";
    } else {
        $error = "All fields are required.";
    }
}

// Update Task Status (Any user)
if (isset($_POST['update_status'])) {
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ? AND assigned_to = ?");
    $stmt->bind_param("sii", $status, $task_id, $user_id);
    $stmt->execute();
    $success = "Task status updated.";
}

// Fetch Users (for admin to assign)
$users = [];
if ($is_admin) {
    $usersRes = $conn->query("SELECT id, name FROM users");
    while ($u = $usersRes->fetch_assoc()) {
        $users[] = $u;
    }
}

// Fetch Tasks
if ($is_admin) {
    $tasks = $conn->query("SELECT tasks.*, users.name AS assigned_name 
                           FROM tasks 
                           LEFT JOIN users ON tasks.assigned_to = users.id 
                           ORDER BY due_date ASC");
} else {
    $tasks = $conn->query("SELECT * FROM tasks WHERE assigned_to = $user_id ORDER BY due_date ASC");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Task Tracker</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container mt-4">
    <h2>Task Tracker</h2>
    <a href="dashboard.php" class="btn btn-secondary mb-3">← Dashboard</a>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php elseif (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($is_admin): ?>
    <!-- Add Task Form -->
    <form method="POST" class="row g-3 mb-4">
        <div class="col-md-3">
            <input type="text" name="title" class="form-control" placeholder="Task Title" required>
        </div>
        <div class="col-md-3">
            <select name="assigned_to" class="form-control" required>
                <option value="">Assign to</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-control" required>
                <option>Low</option>
                <option selected>Medium</option>
                <option>High</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="due_date" class="form-control" required>
        </div>
        <div class="col-md-10">
            <input type="text" name="description" class="form-control" placeholder="Description (optional)">
        </div>
        <div class="col-md-2">
            <button type="submit" name="add_task" class="btn btn-primary w-100">Add Task</button>
        </div>
    </form>
    <?php endif; ?>

    <!-- Task Table -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Title</th>
                <th>Description</th>
                <?php if ($is_admin): ?><th>Assigned To</th><?php endif; ?>
                <th>Status</th>
                <th>Priority</th>
                <th>Due Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($tasks->num_rows > 0): ?>
                <?php while ($row = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <?php if ($is_admin): ?>
                            <td><?= htmlspecialchars($row['assigned_name']) ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if (!$is_admin && $row['status'] !== 'Completed'): ?>
                                <form method="POST" class="d-flex">
                                    <input type="hidden" name="task_id" value="<?= $row['id'] ?>">
                                    <select name="status" class="form-select me-1">
                                        <option <?= $row['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option <?= $row['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option <?= $row['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-success">✔</button>
                                </form>
                            <?php else: ?>
                                <?= $row['status'] ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['priority'] ?></td>
                        <td><?= $row['due_date'] ?></td>
                        <td>
                            <?php if ($is_admin): ?>
                                <a href="edit_task.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" class="text-center text-muted">No tasks found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>

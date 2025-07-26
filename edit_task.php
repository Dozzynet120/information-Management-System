<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$task_id = $_GET['id'] ?? null;
if (!$task_id) {
    die("Task ID is missing.");
}

// Fetch task
$stmt = $conn->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->bind_param("i", $task_id);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();
if (!$task) {
    die("Task not found.");
}

// Fetch users for reassignment
$users = $conn->query("SELECT id, name FROM users");

// Update task
if (isset($_POST['update_task'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $assigned_to = $_POST['assigned_to'];
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, assigned_to = ?, priority = ?, due_date = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssisssi", $title, $description, $assigned_to, $priority, $due_date, $status, $task_id);
    $stmt->execute();
    $success = "Task updated successfully!";
    // Refresh the task data
    $task = [
        'title' => $title,
        'description' => $description,
        'assigned_to' => $assigned_to,
        'priority' => $priority,
        'due_date' => $due_date,
        'status' => $status
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Task</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container mt-4">
    <h3>Edit Task</h3>
    <a href="tasks.php" class="btn btn-secondary mb-3">← Back to Tasks</a>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" class="row g-3">
        <div class="col-md-6">
            <label>Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($task['title']) ?>" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label>Assigned To</label>
            <select name="assigned_to" class="form-control" required>
                <?php while ($user = $users->fetch_assoc()): ?>
                    <option value="<?= $user['id'] ?>" <?= $user['id'] == $task['assigned_to'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label>Priority</label>
            <select name="priority" class="form-control">
                <option <?= $task['priority'] == 'Low' ? 'selected' : '' ?>>Low</option>
                <option <?= $task['priority'] == 'Medium' ? 'selected' : '' ?>>Medium</option>
                <option <?= $task['priority'] == 'High' ? 'selected' : '' ?>>High</option>
            </select>
        </div>
        <div class="col-md-4">
            <label>Status</label>
            <select name="status" class="form-control">
                <option <?= $task['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option <?= $task['status'] == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                <option <?= $task['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>
        <div class="col-md-4">
            <label>Due Date</label>
            <input type="date" name="due_date" value="<?= $task['due_date'] ?>" class="form-control" required>
        </div>
        <div class="col-12">
            <label>Description</label>
            <textarea name="description" class="form-control"><?= htmlspecialchars($task['description']) ?></textarea>
        </div>
        <div class="col-12">
            <button type="submit" name="update_task" class="btn btn-primary">Update Task</button>
        </div>
    </form>
</body>
</html>

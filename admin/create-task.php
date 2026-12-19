<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$employees = $pdo->query("SELECT id, name, email FROM users WHERE role = 'employee' ORDER BY name")->fetchAll();
$errors = [];
$title = $description = $dueDate = '';
$assignedTo = '';
$priority = 'medium';
$status = 'pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $titleInput = $_POST['title'] ?? '';
    $descriptionInput = $_POST['description'] ?? '';
    $assignedToInput = $_POST['assigned_to'] ?? '';
    $priorityInput = $_POST['priority'] ?? '';
    $statusInput = $_POST['status'] ?? '';
    $dueDateInput = $_POST['due_date'] ?? '';
    $title = is_string($titleInput) ? trim($titleInput) : '';
    $description = is_string($descriptionInput) ? trim($descriptionInput) : '';
    $assignedTo = is_string($assignedToInput) ? $assignedToInput : '';
    $priority = is_string($priorityInput) ? $priorityInput : '';
    $status = is_string($statusInput) ? $statusInput : '';
    $dueDate = is_string($dueDateInput) ? $dueDateInput : '';

    if ($title === '') $errors[] = 'Title is required.';
    if (mb_strlen($title) > 150) $errors[] = 'Title cannot exceed 150 characters.';
    if (!in_array($priority, ['low','medium','high'], true)) $errors[] = 'Invalid priority.';
    if (!in_array($status, ['pending','in_progress','completed'], true)) $errors[] = 'Invalid status.';
    $assigneeCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'employee'");
    $assigneeCheck->execute([$assignedTo]);
    if (!$assigneeCheck->fetch()) $errors[] = 'Select a valid employee.';
    if ($dueDate !== '') {
        $date = DateTime::createFromFormat('Y-m-d', $dueDate);
        if (!$date || $date->format('Y-m-d') !== $dueDate) $errors[] = 'Enter a valid due date.';
        elseif ($dueDate < date('Y-m-d')) $errors[] = 'A new task due date cannot be in the past.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO tasks (title, description, assigned_to, priority, status, due_date) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, (int)$assignedTo, $priority, $status, $dueDate ?: null]);
        redirectTo('/admin/dashboard.php?message=' . urlencode('Task created successfully.'));
    }
}

$pageTitle = 'Create Task';
require __DIR__ . '/../includes/header.php';
?>
<div class="surface-card mx-auto max-w-2xl p-6 sm:p-8">
    <h1 class="page-title mb-6">Create task</h1>
    <?php if ($errors): ?><div class="notice notice-error mb-5" role="alert"><ul class="list-inside list-disc"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div><label class="field-label" for="title">Title <span class="text-red-700">*</span></label><input id="title" name="title" maxlength="150" required value="<?= e($title) ?>" class="form-control"></div>
        <div><label class="field-label" for="description">Description</label><textarea id="description" name="description" rows="4" class="form-control"><?= e($description) ?></textarea></div>
        <div><label class="field-label" for="assigned_to">Assign to <span class="text-red-700">*</span></label><select id="assigned_to" name="assigned_to" required class="form-control"><option value="">Choose employee</option><?php foreach ($employees as $employee): ?><option value="<?= (int)$employee['id'] ?>" <?= $assignedTo == $employee['id'] ? 'selected' : '' ?>><?= e($employee['name']) ?> (<?= e($employee['email']) ?>)</option><?php endforeach; ?></select></div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="field-label" for="priority">Priority</label><select id="priority" name="priority" class="form-control"><?php foreach (['low','medium','high'] as $v): ?><option value="<?= $v ?>" <?= $priority === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
            <div><label class="field-label" for="status">Status</label><select id="status" name="status" class="form-control"><?php foreach (['pending','in_progress','completed'] as $v): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$v)) ?></option><?php endforeach; ?></select></div>
            <div><label class="field-label" for="due_date">Due date</label><input id="due_date" type="date" name="due_date" min="<?= date('Y-m-d') ?>" value="<?= e($dueDate) ?>" class="form-control"></div>
        </div>
        <div class="flex flex-wrap gap-3 pt-2"><button class="btn btn-primary" type="submit">Save task</button><a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-secondary">Cancel</a></div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

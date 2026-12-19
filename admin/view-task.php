<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid task ID.');
}

$stmt = $pdo->prepare(
    'SELECT t.*, u.name AS employee_name, u.email AS employee_email
     FROM tasks t
     JOIN users u ON u.id = t.assigned_to
     WHERE t.id = ?'
);
$stmt->execute([$id]);
$task = $stmt->fetch();
if (!$task) {
    http_response_code(404);
    exit('Task not found.');
}

$pageTitle = 'Task details';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="page-title">Task details</h1>
        <p class="page-subtitle">Review the task and its assignment.</p>
    </div>
    <div class="flex gap-2">
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Back to tasks</a>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/edit-task.php?id=<?= (int)$task['id'] ?>">Edit task</a>
    </div>
</div>
<section class="surface-card p-6 sm:p-8">
    <h2 class="mb-2 text-xl font-semibold text-slate-900"><?= e($task['title']) ?></h2>
    <div class="mb-6 whitespace-pre-wrap text-sm leading-6 text-slate-600"><?= e($task['description'] ?: 'No description provided.') ?></div>
    <dl class="grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
        <div>
            <dt class="field-label">Assigned employee</dt>
            <dd class="text-sm text-slate-700"><?= e($task['employee_name']) ?> <span class="text-slate-500">(<?= e($task['employee_email']) ?>)</span></dd>
        </div>
        <div>
            <dt class="field-label">Priority</dt>
            <dd class="text-sm text-slate-700"><?= e(ucfirst($task['priority'])) ?></dd>
        </div>
        <div>
            <dt class="field-label">Status</dt>
            <dd class="text-sm text-slate-700"><?= e(ucfirst(str_replace('_', ' ', $task['status']))) ?></dd>
        </div>
        <div>
            <dt class="field-label">Due date</dt>
            <dd class="text-sm text-slate-700"><?= e($task['due_date'] ?? 'Not set') ?></dd>
        </div>
        <div>
            <dt class="field-label">Created</dt>
            <dd class="text-sm text-slate-700"><?= e($task['created_at']) ?></dd>
        </div>
        <div>
            <dt class="field-label">Last updated</dt>
            <dd class="text-sm text-slate-700"><?= e($task['updated_at']) ?></dd>
        </div>
    </dl>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>

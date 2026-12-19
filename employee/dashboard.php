<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireEmployee();

$user = currentUser();
$status = $_GET['status'] ?? '';
$status = is_string($status) ? $status : '';
$priority = $_GET['priority'] ?? '';
$priority = is_string($priority) ? $priority : '';
$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$pageInput = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, $pageInput === false || $pageInput === null ? 1 : $pageInput);
$perPage = 5;
$allowedStatuses = ['pending','in_progress','completed'];
$allowedPriorities = ['low','medium','high'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) $status = '';
if ($priority !== '' && !in_array($priority, $allowedPriorities, true)) $priority = '';

$where = ['assigned_to = ?'];
$params = [(int)$user['id']];
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($priority !== '') { $where[] = 'priority = ?'; $params[] = $priority; }
if ($search !== '') { $where[] = 'title LIKE ?'; $params[] = '%' . $search . '%'; }
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("SELECT * FROM tasks $whereSql ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

function employeePageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return BASE_URL . '/employee/dashboard.php?' . http_build_query($query);
}

$pageTitle = 'My Tasks';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6"><h1 class="page-title">My Tasks</h1><p class="page-subtitle">Review your assignments and update their progress.</p></div>
<div id="notice" class="notice mb-4 hidden" role="status" aria-live="polite"></div>
<form method="get" class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div><label class="field-label" for="search">Search title</label><input id="search" name="search" value="<?= e($search) ?>" placeholder="Search tasks..." class="form-control"></div>
    <div><label class="field-label" for="status">Status</label><select id="status" name="status" class="form-control"><option value="">All statuses</option><?php foreach ($allowedStatuses as $v): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$v)) ?></option><?php endforeach; ?></select></div>
    <div><label class="field-label" for="priority">Priority</label><select id="priority" name="priority" class="form-control"><option value="">All priorities</option><?php foreach ($allowedPriorities as $v): ?><option value="<?= $v ?>" <?= $priority === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
    <div class="flex items-end gap-2"><button class="btn btn-primary flex-1" type="submit">Apply filters</button><a class="btn btn-secondary" href="<?= BASE_URL ?>/employee/dashboard.php">Reset</a></div>
</form>
<div class="surface-card overflow-x-auto">
<table class="min-w-full text-left text-sm">
<thead class="bg-indigo-50 text-xs uppercase tracking-wide text-indigo-950"><tr><th class="p-3">Task</th><th class="p-3">Priority</th><th class="p-3">Due date</th><th class="p-3">Update status</th></tr></thead>
<tbody>
<?php if (!$tasks): ?><tr><td colspan="4" class="p-8 text-center text-slate-500">No tasks match these filters.</td></tr><?php endif; ?>
<?php foreach ($tasks as $task): ?>
<tr class="border-t border-slate-100 hover:bg-slate-50/70">
    <td class="p-3"><div class="font-semibold text-slate-900"><?= e($task['title']) ?></div><div class="mt-1 max-w-xs text-xs leading-5 text-slate-500"><?= e($task['description'] ?? '') ?></div></td>
    <td class="p-3"><?= e(ucfirst($task['priority'])) ?></td>
    <td class="p-3"><?= e($task['due_date'] ?? '—') ?></td>
    <td class="p-3">
        <select class="task-status form-control min-w-36" aria-label="Update status for <?= e($task['title']) ?>" data-task-id="<?= (int)$task['id'] ?>">
            <?php foreach ($allowedStatuses as $v): ?><option value="<?= $v ?>" <?= $task['status'] === $v ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$v)) ?></option><?php endforeach; ?>
        </select>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<div class="mt-4 flex items-center justify-between text-sm">
    <span class="text-slate-600">Showing <?= $total ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?></span>
    <div class="flex gap-2">
        <?php if ($page > 1): ?><a class="btn btn-secondary" href="<?= e(employeePageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
        <span class="px-2 py-2 text-slate-600">Page <?= $page ?> / <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?><a class="btn btn-secondary" href="<?= e(employeePageUrl($page + 1)) ?>">Next</a><?php endif; ?>
    </div>
</div>
<script>
window.TASK_MANAGER = {
    updateUrl: <?= json_encode(BASE_URL . '/api/update-status.php') ?>,
    csrfToken: <?= json_encode(csrfToken()) ?>
};
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

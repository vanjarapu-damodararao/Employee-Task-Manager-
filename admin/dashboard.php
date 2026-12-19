<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$status = $_GET['status'] ?? '';
$status = is_string($status) ? $status : '';
$priority = $_GET['priority'] ?? '';
$priority = is_string($priority) ? $priority : '';
$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$messageInput = $_GET['message'] ?? '';
$message = is_string($messageInput) ? $messageInput : '';
$pageInput = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = max(1, $pageInput === false || $pageInput === null ? 1 : $pageInput);
$perPage = 5;
$allowedStatuses = ['pending','in_progress','completed'];
$allowedPriorities = ['low','medium','high'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) $status = '';
if ($priority !== '' && !in_array($priority, $allowedPriorities, true)) $priority = '';

$where = [];
$params = [];
if ($status !== '') { $where[] = 't.status = ?'; $params[] = $status; }
if ($priority !== '') { $where[] = 't.priority = ?'; $params[] = $priority; }
if ($search !== '') { $where[] = 't.title LIKE ?'; $params[] = '%' . $search . '%'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks t $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT t.*, u.name AS employee_name FROM tasks t JOIN users u ON u.id=t.assigned_to $whereSql ORDER BY t.created_at DESC, t.id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

function pageUrl(int $page): string {
    $query = $_GET;
    $query['page'] = $page;
    return BASE_URL . '/admin/dashboard.php?' . http_build_query($query);
}

$pageTitle = 'Admin - All Tasks';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="page-title">All Tasks</h1><p class="page-subtitle">Manage and assign work across your team.</p></div>
    <a href="<?= BASE_URL ?>/admin/create-task.php" class="btn btn-primary">+ Create task</a>
</div>
<?php if ($message !== ''): ?><div class="notice notice-success mb-4" role="status"><?= e($message) ?></div><?php endif; ?>
<form method="get" class="surface-card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div><label class="field-label" for="search">Search title</label><input id="search" name="search" value="<?= e($search) ?>" placeholder="Search tasks..." class="form-control"></div>
    <div><label class="field-label" for="status">Status</label><select id="status" name="status" class="form-control"><option value="">All statuses</option><?php foreach ($allowedStatuses as $v): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$v)) ?></option><?php endforeach; ?></select></div>
    <div><label class="field-label" for="priority">Priority</label><select id="priority" name="priority" class="form-control"><option value="">All priorities</option><?php foreach ($allowedPriorities as $v): ?><option value="<?= $v ?>" <?= $priority === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
    <div class="flex items-end gap-2"><button class="btn btn-primary flex-1" type="submit">Apply filters</button><a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/dashboard.php">Reset</a></div>
</form>
<div class="surface-card overflow-x-auto">
<table class="min-w-full text-left text-sm">
    <thead class="bg-indigo-50 text-xs uppercase tracking-wide text-indigo-950"><tr><th class="p-3">Task</th><th class="p-3">Employee</th><th class="p-3">Priority</th><th class="p-3">Status</th><th class="p-3">Due date</th><th class="p-3">Actions</th></tr></thead>
    <tbody>
    <?php if (!$tasks): ?><tr><td colspan="6" class="p-8 text-center text-slate-500">No tasks match these filters.</td></tr><?php endif; ?>
    <?php foreach ($tasks as $task): ?>
        <tr class="border-t border-slate-100 hover:bg-slate-50/70">
            <td class="p-3"><div class="font-semibold text-slate-900"><?= e($task['title']) ?></div><div class="mt-1 max-w-xs text-xs leading-5 text-slate-500"><?= e($task['description'] ?? '') ?></div></td>
            <td class="p-3 text-slate-700"><?= e($task['employee_name']) ?></td>
            <td class="p-3 text-slate-700"><?= e(ucfirst($task['priority'])) ?></td>
            <td class="p-3 text-slate-700"><?= e(ucfirst(str_replace('_',' ',$task['status']))) ?></td>
            <td class="p-3"><?= e($task['due_date'] ?? '—') ?></td>
            <td class="p-3"><div class="flex flex-wrap items-center gap-2"><a class="font-medium text-indigo-700 hover:text-indigo-950 hover:underline" href="<?= BASE_URL ?>/admin/view-task.php?id=<?= (int)$task['id'] ?>">View</a><a class="font-medium text-indigo-700 hover:text-indigo-950 hover:underline" href="<?= BASE_URL ?>/admin/edit-task.php?id=<?= (int)$task['id'] ?>">Edit</a>
            <form method="post" action="<?= BASE_URL ?>/admin/delete-task.php" onsubmit="return confirm('Delete this task?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
                <button class="font-medium text-red-700 hover:text-red-900 hover:underline" type="submit">Delete</button>
            </form></div></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<div class="mt-4 flex items-center justify-between text-sm">
    <span class="text-slate-600">Showing <?= $total ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $total) ?> of <?= $total ?></span>
    <div class="flex gap-2">
        <?php if ($page > 1): ?><a class="btn btn-secondary" href="<?= e(pageUrl($page - 1)) ?>">Previous</a><?php endif; ?>
        <span class="px-2 py-2 text-slate-600">Page <?= $page ?> / <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?><a class="btn btn-secondary" href="<?= e(pageUrl($page + 1)) ?>">Next</a><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

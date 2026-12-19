<?php
define('JSON_RESPONSE', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}
if (!currentUser()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in.']);
    exit;
}
verifyCsrf(true);

$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';
if (!$taskId || !in_array($status, ['pending','in_progress','completed'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid task ID or status.']);
    exit;
}

$user = currentUser();
if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ?');
    $stmt->execute([$status, $taskId]);
} elseif ($user['role'] === 'employee') {
    $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND assigned_to = ?');
    $stmt->execute([$status, $taskId, $user['id']]);
} else {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit;
}

$checkSql = $user['role'] === 'admin'
    ? 'SELECT id FROM tasks WHERE id = ?'
    : 'SELECT id FROM tasks WHERE id = ? AND assigned_to = ?';
$check = $pdo->prepare($checkSql);
$user['role'] === 'admin' ? $check->execute([$taskId]) : $check->execute([$taskId, $user['id']]);
if (!$check->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Task not found or not assigned to you.']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Task status updated successfully.', 'status' => $status]);

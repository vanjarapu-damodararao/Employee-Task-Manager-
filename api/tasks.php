<?php
define('JSON_RESPONSE', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

function sendTasksResponse(int $statusCode, bool $success, array $data, string $message): never {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendTasksResponse(400, false, [], 'Only GET requests are supported.');
}
if (!currentUser()) {
    sendTasksResponse(401, false, [], 'Authentication required.');
}

$status = $_GET['status'] ?? '';
$status = is_string($status) ? $status : null;
$allowed = ['pending','in_progress','completed'];
if ($status === null || ($status !== '' && !in_array($status, $allowed, true))) {
    sendTasksResponse(400, false, [], 'Invalid status.');
}

$user = currentUser();
$where = [];
$params = [];
if ($status !== '') { $where[] = 't.status = ?'; $params[] = $status; }
if ($user['role'] === 'employee') { $where[] = 't.assigned_to = ?'; $params[] = $user['id']; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT t.id, t.title, t.description, t.assigned_to, u.name AS assigned_employee, t.priority, t.status, t.due_date, t.created_at, t.updated_at FROM tasks t JOIN users u ON u.id = t.assigned_to $whereSql ORDER BY t.created_at DESC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    sendTasksResponse(200, true, $stmt->fetchAll(), 'Tasks retrieved successfully.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    sendTasksResponse(500, false, [], 'Unable to retrieve tasks.');
}


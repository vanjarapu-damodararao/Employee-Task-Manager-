<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const BASE_URL = '/employee-task-manager';

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void {
    if (!currentUser()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (currentUser()['role'] !== 'admin') {
        http_response_code(403);
        exit('403 Forbidden: Admin access required.');
    }
}

function requireEmployee(): void {
    requireLogin();
    if (currentUser()['role'] !== 'employee') {
        http_response_code(403);
        exit('403 Forbidden: Employee access required.');
    }
}

function isAdmin(): bool {
    return currentUser() !== null && currentUser()['role'] === 'admin';
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(bool $json = false): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        $message = 'Invalid or expired CSRF token. Refresh the page and try again.';
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['success' => false, 'message' => $message]));
        }
        exit($message);
    }
}

function redirectTo(string $path): never {
    header('Location: ' . BASE_URL . $path);
    exit;
}

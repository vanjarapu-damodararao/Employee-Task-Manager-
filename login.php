<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (currentUser()) {
    redirectTo('/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email and password.';
    } else {
        $emailHash = hash('sha256', strtolower($email));
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $ipHash = hash('sha256', is_string($remoteAddress) ? $remoteAddress : '');
        $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");

        $emailAttemptStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE email_hash = ? AND ip_hash = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $emailAttemptStmt->execute([$emailHash, $ipHash]);
        $ipAttemptStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $ipAttemptStmt->execute([$ipHash]);

        if ((int)$emailAttemptStmt->fetchColumn() >= 5 || (int)$ipAttemptStmt->fetchColumn() >= 30) {
            $error = 'Too many sign-in attempts. Please try again in 15 minutes.';
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                unset($user['password']);
                $_SESSION['user'] = $user;
                $clearAttempts = $pdo->prepare('DELETE FROM login_attempts WHERE email_hash = ? AND ip_hash = ?');
                $clearAttempts->execute([$emailHash, $ipHash]);
                redirectTo('/index.php');
            }

            $recordAttempt = $pdo->prepare('INSERT INTO login_attempts (email_hash, ip_hash) VALUES (?, ?)');
            $recordAttempt->execute([$emailHash, $ipHash]);
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Employee Task Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-4">
<main class="w-full max-w-md">
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Employee Task Manager</h1>
        <p class="mt-2 text-sm text-slate-600">Sign in to manage your work.</p>
    </div>
    <section class="surface-card p-6 sm:p-8">
        <h2 class="mb-5 text-lg font-semibold text-slate-900">Welcome back</h2>
        <?php if ($error): ?><div class="notice notice-error mb-5" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div>
                <label class="field-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="username" required value="<?= e($email ?? '') ?>">
            </div>
            <div>
                <label class="field-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-full" type="submit">Sign in</button>
        </form>
    </section>
    <p class="mt-5 text-center text-xs text-slate-500">Use your assigned account to sign in.</p>
</main>
</body>
</html>

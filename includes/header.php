<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$user = currentUser();
$pageTitle = $pageTitle ?? 'Employee Task Manager';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
<nav class="border-b border-indigo-950/20 bg-indigo-950 text-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
        <a class="text-base font-bold tracking-tight" href="<?= BASE_URL ?>/index.php">
            Employee Task Manager
        </a>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span class="text-indigo-100"><?= e($user['name']) ?> <span class="text-indigo-300">· <?= e(ucfirst($user['role'])) ?></span></span>
            <?php if (isAdmin()): ?>
                <a class="rounded-md px-2 py-1 text-indigo-100 hover:bg-white/10 hover:text-white" href="<?= BASE_URL ?>/admin/dashboard.php">All Tasks</a>
                <a class="rounded-md px-2 py-1 text-indigo-100 hover:bg-white/10 hover:text-white" href="<?= BASE_URL ?>/admin/create-task.php">Create Task</a>
            <?php else: ?>
                <a class="rounded-md px-2 py-1 text-indigo-100 hover:bg-white/10 hover:text-white" href="<?= BASE_URL ?>/employee/dashboard.php">My Tasks</a>
            <?php endif; ?>
            <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button class="btn border-white/15 bg-white/10 text-white hover:bg-white/20" type="submit">Log out</button>
            </form>
        </div>
    </div>
</nav>
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">

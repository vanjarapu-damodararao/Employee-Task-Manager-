<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found. Run the seeder from the command line.');
}

require_once __DIR__ . '/config/database.php';

try {
    $pdo->beginTransaction();

    $users = [
        ['Admin', 'admin@example.com', 'Admin@123', 'admin'],
        ['Employee One', 'employee1@example.com', 'Employee@123', 'employee'],
        ['Employee Two', 'employee2@example.com', 'Employee@123', 'employee'],
    ];

    $findUser = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
    $insertUser = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $updatePassword = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');

    foreach ($users as $user) {
        $findUser->execute([$user[1]]);
        $existingUser = $findUser->fetch();
        if (!$existingUser) {
            $insertUser->execute([$user[0], $user[1], password_hash($user[2], PASSWORD_DEFAULT), $user[3]]);
        } elseif (!password_verify($user[2], $existingUser['password'])) {
            $updatePassword->execute([password_hash($user[2], PASSWORD_DEFAULT), $existingUser['id']]);
        }
    }

    $findEmployee = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'employee'");
    $findEmployee->execute(['employee1@example.com']);
    $employee1 = (int)$findEmployee->fetchColumn();
    $findEmployee->execute(['employee2@example.com']);
    $employee2 = (int)$findEmployee->fetchColumn();

    $taskCount = (int)$pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn();
    if ($taskCount === 0) {
        $tasks = [
            ['Create login page', 'Develop secure login and logout.', $employee1, 'high', 'pending', 3],
            ['Design dashboard', 'Build a responsive employee dashboard.', $employee1, 'medium', 'in_progress', 5],
            ['Develop user module', 'Implement employee management.', $employee2, 'high', 'pending', 7],
            ['Test application', 'Test task workflows and permissions.', $employee2, 'low', 'completed', 2],
            ['Prepare documentation', 'Write project setup documentation.', $employee1, 'medium', 'pending', 10],
        ];
        $insertTask = $pdo->prepare('INSERT INTO tasks (title, description, assigned_to, priority, status, due_date) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($tasks as $task) {
            $dueDate = date('Y-m-d', strtotime('+' . $task[5] . ' days'));
            $insertTask->execute([$task[0], $task[1], $task[2], $task[3], $task[4], $dueDate]);
        }
    }

    $pdo->commit();
    echo 'Seed completed. Sample account passwords were added or repaired; existing names and roles were preserved. Sample tasks are inserted only if tasks was empty.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo 'Seeding failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}

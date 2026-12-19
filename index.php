<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

if (currentUser()['role'] === 'admin') {
    redirectTo('/admin/dashboard.php');
}
if (currentUser()['role'] === 'employee') {
    redirectTo('/employee/dashboard.php');
}
http_response_code(403);
exit('Invalid role.');

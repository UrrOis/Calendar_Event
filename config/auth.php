<?php
// common authentication helpers
session_start();

define('ROLE_USER', 0);
define('ROLE_OPERATOR', 1);
define('ROLE_ADMIN', 2);

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUserRole() {
    return isset($_SESSION['role']) ? (int)$_SESSION['role'] : ROLE_USER;
}

function requireRole($roles) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    $role = currentUserRole();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($role, $allowed, true)) {
        header('HTTP/1.1 403 Forbidden');
        echo "<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>";
        exit;
    }
}

function roleName($role) {
    switch ($role) {
        case ROLE_ADMIN: return 'admin';
        case ROLE_OPERATOR: return 'operator';
        default: return 'user';
    }
}
?>
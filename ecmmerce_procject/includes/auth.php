<?php
require_once __DIR__ . '/../config/config.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function login_user($userId, $email) {
    session_regenerate_id(true);
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_email'] = $email;
}

function login_admin($adminId, $email) {
    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_email'] = $email;
}

function logout_user() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function logout_admin() {
    unset($_SESSION['admin_logged_in'], $_SESSION['admin_id'], $_SESSION['admin_email']);
}

function is_user_logged_in() {
    return !empty($_SESSION['user_logged_in']) && !empty($_SESSION['user_id']);
}

function is_admin_logged_in() {
    return !empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_id']);
}

function require_login() {
    if (!is_user_logged_in()) {
        redirect('/login.php');
    }
}

function require_admin() {
    if (!is_admin_logged_in()) {
        redirect('/admin/login.php');
    }
}

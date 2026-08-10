<?php
/**
 * 退出登录
 */
session_start();
$uname = $_SESSION['username'] ?? '';
require_once __DIR__ . '/../includes/functions.php';
if ($uname !== '') {
    log_action('登出', $uname);
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: /admin/');
exit;

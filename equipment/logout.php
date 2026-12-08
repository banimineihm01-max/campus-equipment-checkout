<?php
require __DIR__ . '/staff-only.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
csrf_check();
$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', array_replace($cookie, ['expires' => time() - 3600]));
session_destroy();
go('login.php');

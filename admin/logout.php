<?php
require_once __DIR__ . '/../config/auth.php';
if (!empty($_SESSION['user_id'])) log_aktivitas(uid(), 'Logout', '');
$_SESSION = [];
session_destroy();
redirect(BASE_URL . 'admin/login.php');

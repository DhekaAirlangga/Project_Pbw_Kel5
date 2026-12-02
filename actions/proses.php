<?php
session_start();
$_SESSION['error'] = ['Kendaraan harus direservasi melalui dashboard pengguna, lalu divalidasi Admin Parkir Fakultas.'];

$role = $_SESSION['auth_role'] ?? '';
$target = $role === 'manager'
    ? '../dashboard/dashboard_manager.php'
    : ($role === 'faculty_admin' ? '../dashboard/dashboard_admin.php' : '../index.php');

header('Location: ' . $target);
exit;

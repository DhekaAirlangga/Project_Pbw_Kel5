<?php
session_start();
$_SESSION['error'] = ['Kendaraan keluar harus dikonfirmasi oleh Admin Parkir Fakultas melalui daftar reservasi aktif.'];

$role = $_SESSION['auth_role'] ?? '';
$target = $role === 'manager'
    ? '../dashboard/dashboard_manager.php'
    : ($role === 'faculty_admin' ? '../dashboard/dashboard_admin.php' : '../index.php');

header('Location: ' . $target);
exit;

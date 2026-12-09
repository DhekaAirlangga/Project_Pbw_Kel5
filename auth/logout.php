<?php
require_once __DIR__ . '/../tools/session.php';
startParkirSession();

$role = $_GET['role'] ?? $_SESSION['_active_auth_role'] ?? $_SESSION['auth_role'] ?? '';
if (in_array($role, ['manager', 'faculty_admin', 'civitas', 'mitra'], true)) {
    clearParkirAuthContext($role);
}
$_SESSION['sukses'] = 'Anda telah berhasil keluar (logout) dari sistem parkir.';
header('Location: ../index.php?beranda=1');
exit;

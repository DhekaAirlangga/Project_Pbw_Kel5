<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('index.php', 'Home::index');

$routes->match(['get', 'post'], 'auth/civitas', 'Auth::civitas');
$routes->match(['get', 'post'], 'auth/mitra', 'Auth::mitra');
$routes->match(['get', 'post'], 'auth/admin', 'Auth::admin');
$routes->post('auth/logout', 'Auth::logout');
$routes->get('auth/logout', 'Auth::legacyLogout');

$routes->match(['get', 'post'], 'dashboard/civitas', 'MemberDashboard::civitas');
$routes->match(['get', 'post'], 'dashboard/mitra', 'MemberDashboard::mitra');
$routes->get('dashboard/faculty-admin', 'FacultyAdmin::index');
$routes->match(['get', 'post'], 'dashboard/manager', 'Manager::index');
$routes->get('reports', 'Reports::index');
$routes->post('parking/operations', 'ParkingOperations::operate');

// Keep original PHP URLs routable through CI4's front controller. They are
// aliases only; legacy PHP endpoint files are never included or executed.
$routes->match(['get', 'post'], 'auth/login_civitas.php', 'Auth::civitas');
$routes->match(['get', 'post'], 'auth/login_mitra.php', 'Auth::mitra');
$routes->match(['get', 'post'], 'auth/login_admin.php', 'Auth::admin');
$routes->post('auth/logout.php', 'Auth::logout');
$routes->get('auth/logout.php', 'Auth::legacyLogout');
$routes->match(['get', 'post'], 'dashboard/dashboard_civitas.php', 'MemberDashboard::civitas');
$routes->match(['get', 'post'], 'dashboard/dashboard_mitra.php', 'MemberDashboard::mitra');
$routes->get('dashboard/dashboard_admin.php', 'FacultyAdmin::index');
$routes->match(['get', 'post'], 'dashboard/dashboard_manager.php', 'Manager::index');
$routes->get('dashboard/laporan.php', 'Reports::index');
$routes->get('laporan.php', 'Reports::index');
$routes->match(['get', 'post'], 'actions/parking_operations.php', 'ParkingOperations::operate');
$routes->match(['get', 'post'], 'actions/proses.php', 'Legacy::entry');
$routes->match(['get', 'post'], 'actions/keluar.php', 'Legacy::exit');
$routes->get('tools/tes_functions.php', 'Legacy::functionDemo');
$routes->get('tools/reset_session2.php', 'Legacy::resetSession');

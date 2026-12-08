<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Landing::index');
// Halaman autentikasi
$routes->get('/login/admin', 'Auth::loginAdmin');
$routes->post('/login/admin', 'Auth::loginAdmin');

$routes->get('/login/civitas', 'Auth::loginCivitas');
$routes->post('/login/civitas', 'Auth::loginCivitas');

$routes->get('/login/mitra', 'Auth::loginMitra');
$routes->post('/login/mitra', 'Auth::loginMitra');

$routes->get('/admin/dashboard', 'Admin::dashboard');
$routes->get('admin/logout', 'Admin::logout');

$routes->post('/admin/kendaraan/masuk', 'Admin::kendaraanMasuk');
$routes->post('/admin/kendaraan/keluar', 'Admin::kendaraanKeluar');
$routes->get('/admin/laporan', 'Admin::laporan');
$routes->get('civitas/dashboard', 'Civitas::dashboard');
$routes->post('civitas/profile', 'Civitas::updateProfile');
$routes->get('civitas/logout', 'Civitas::logout');
// Pengajuan kendaraan Civitas
$routes->post('pengajuan-kendaraan/simpan', 'PengajuanKendaraan::simpan');
$routes->post('admin/pengajuan/proses', 'Admin::prosesPengajuan');
$routes->post('admin/kendaraan/keluar', 'Admin::kendaraanKeluar');
$routes->post('admin/pengajuan/hapus', 'Admin::deletePengajuan');
// Dashboard Mitra
$routes->get('mitra/dashboard', 'Mitra::dashboard');
$routes->get('mitra/logout', 'Mitra::logout');
$routes->post('mitra/profil/update', 'Mitra::updateProfile');
$routes->post('admin/profil/update', 'Admin::updateProfile');

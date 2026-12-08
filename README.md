# PARKIRKU UP — Sistem Informasi Parkir Universitas Pancasila

PARKIRKU UP adalah aplikasi web untuk pengelolaan layanan parkir di lingkungan Universitas Pancasila. Aplikasi menyediakan portal bagi **Admin/Petugas**, **Civitas Akademika**, dan **Mitra Kampus** untuk mengelola aktivitas parkir, keanggotaan, pengajuan kendaraan, serta riwayat parkir.

## Fitur Utama

### 1. Portal dan Informasi Parkir
- Halaman beranda berisi informasi layanan parkir Universitas Pancasila.
- Menampilkan peraturan parkir, tahapan pendaftaran member, pilihan paket, tarif, dan FAQ.
- Menyediakan akses menuju halaman login sesuai jenis pengguna.

### 2. Admin / Petugas Parkir
- Login Admin/Petugas.
- Dashboard operasional yang menampilkan jumlah kendaraan, kendaraan yang sedang parkir, kendaraan yang sudah keluar, pendapatan, dan kapasitas parkir.
- Mencatat kendaraan masuk dengan nomor polisi, jenis kendaraan, dan kategori pengendara.
- Mencatat kendaraan keluar serta menghitung durasi dan biaya parkir.
- Mencegah nomor polisi yang sama dicatat kembali selama kendaraan tersebut masih berstatus `Parkir`.
- Memeriksa kapasitas kendaraan: maksimal 75 mobil dan 150 motor berdasarkan konfigurasi aplikasi.
- Melihat laporan parkir dan memfilter data berdasarkan status `Semua`, `Parkir`, atau `Keluar`.
- Memproses pengajuan kendaraan Civitas dengan menyetujui atau menolak pengajuan.
- Memperbarui profil Admin.

### 3. Civitas Akademika
- Pendaftaran dan login untuk Mahasiswa, Dosen, dan Tenaga Kependidikan.
- Data pendaftaran mencakup identitas, email, NPM/NIP, fakultas/unit kerja, data kendaraan, serta password.
- Mahasiswa juga mengisi jenjang pendidikan dan program studi.
- Menampilkan E-Parking Pass digital dengan informasi member dan kode barcode.
- Melihat riwayat parkir kendaraan yang terdaftar.
- Mengajukan kendaraan tambahan untuk diperiksa dan diproses oleh Admin.
- Memperbarui profil dan foto profil.

### 4. Mitra Kampus
- Pendaftaran dan login untuk vendor, tenant, atau mitra kampus.
- Data pendaftaran mencakup nama usaha, penanggung jawab (PIC), email, data kendaraan, dan password.
- Sistem membuat ID Mitra secara otomatis dengan format `MTR-UP-xxxxxx`.
- Menampilkan E-Parking Pass digital.
- Melihat riwayat parkir kendaraan mitra.
- Memperbarui informasi profil.

## Tarif dan Ketentuan Parkir

Tarif kendaraan umum yang digunakan pada proses pencatatan parkir oleh Admin:

| Jenis Kendaraan | Tarif |
|---|---:|
| Motor | Rp2.000 per jam |
| Mobil | Rp5.000 per jam |

Ketentuan perhitungan biaya pada aplikasi:
- Durasi dihitung dari waktu masuk sampai waktu keluar.
- Setiap bagian jam yang sudah dimulai dibulatkan ke atas menjadi satu jam.
- Durasi minimum perhitungan adalah 1 jam.
- Diskon 10% diberikan untuk durasi parkir minimal 10 jam.

Halaman informasi juga menampilkan skema keanggotaan Civitas dan Mitra. Informasi paket yang ditampilkan bukan berarti aplikasi telah terintegrasi dengan payment gateway.

## Teknologi yang Digunakan

- **PHP 8.2 atau lebih baru**
- **CodeIgniter 4.7**
- **MySQL / MariaDB**
- **Composer** untuk manajemen dependensi PHP
- HTML, CSS, dan JavaScript
- Bootstrap 5.3 pada beberapa tampilan

Aplikasi CodeIgniter menggunakan pola **Model-View-Controller (MVC)**:
- **Model** mengelola akses dan operasi data pada database.
- **View** menampilkan halaman dan antarmuka pengguna.
- **Controller** menangani request, validasi, autentikasi, dan alur proses aplikasi.

## Persyaratan Menjalankan Aplikasi

Pastikan perangkat sudah memiliki:
1. PHP versi 8.2 atau lebih baru.
2. Composer.
3. MySQL atau MariaDB, misalnya melalui XAMPP.
4. Browser modern seperti Google Chrome, Firefox, atau Microsoft Edge.

## Instalasi dan Menjalankan Proyek

Panduan berikut menjalankan implementasi CodeIgniter 4 pada branch `main`.

### 1. Clone repository

```bash
git clone --branch parkirku_up --single-branch https://github.com/DhekaAirlangga/Project_Pbw_Kel5.git
cd Project_Pbw_Kel5
```

### 2. Install dependensi

```bash
composer install
```

### 3. Siapkan file konfigurasi environment

Salin file `env` menjadi `.env` di direktori utama proyek.

macOS / Linux:

```bash
cp env .env
```

Windows PowerShell:

```powershell
Copy-Item env .env
```

Buka file `.env`, lalu sesuaikan konfigurasi aplikasi dan database. Contoh konfigurasi lokal:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = parkirku_up
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Ganti username dan password database sesuai konfigurasi MySQL/MariaDB yang digunakan.

### 4. Buat dan impor database

1. Jalankan MySQL melalui XAMPP atau layanan database lokal.
2. Buka phpMyAdmin.
3. Pilih menu **Import**.
4. Pilih file `database/schema.sql` dari folder proyek.
5. Jalankan proses import.

File tersebut membuat database `parkirku_up` beserta tabel dasar dan data akun Admin awal.

**Akun Admin awal untuk pengujian:**

| Username | Password |
|---|---|
| `admin` | `admin123` |

Segera ganti password awal apabila aplikasi akan digunakan bersama atau dipublikasikan. Jangan menggunakan kredensial bawaan untuk lingkungan produksi.

> **Perhatian pada skema database:** `database/schema.sql` pada branch yang diperiksa belum mendefinisikan tabel `kendaraan_civitas` dan `pengajuan_kendaraan`, sedangkan controller aplikasi sudah mengakses kedua tabel tersebut. Karena, database hasil import belum mencakup seluruh kebutuhan fitur pengajuan kendaraan tambahan dan pengelolaan pengajuan Admin. Definisi tabel perlu dilengkapi sebelum seluruh fitur terkait dapat dijalankan dengan database baru.

Folder `database/migrations/` berisi skrip `ALTER TABLE` untuk penyesuaian database versi sebelumnya. Pada database baru yang dibuat dari `database/schema.sql`, beberapa kolom hasil penyesuaian tersebut sudah tersedia. Jangan menjalankan skrip migrasi secara berulang karena dapat menyebabkan error kolom duplikat.

### 5. Jalankan server lokal

Dari direktori utama proyek, jalankan:

```bash
php spark serve --host 127.0.0.1 --port 8080
```

Kemudian buka browser dan akses:

```text
http://localhost:8080
```

Untuk menghentikan server, tekan `Ctrl + C` pada Terminal.

## Alur Penggunaan Singkat

1. Pengguna membuka halaman beranda PARKIRKU UP.
2. Pengguna memilih portal sesuai perannya: Admin/Petugas, Civitas, atau Mitra.
3. Civitas dan Mitra dapat mendaftar terlebih dahulu apabila belum memiliki akun.
4. Setelah login, pengguna diarahkan ke dashboard masing-masing.
5. Civitas dapat melihat E-Parking Pass, riwayat parkir, dan mengirim pengajuan kendaraan tambahan.
6. Mitra dapat melihat E-Parking Pass dan riwayat parkir kendaraan.
7. Admin mengelola pencatatan kendaraan masuk/keluar, memproses pengajuan, serta melihat laporan operasional.

## Rute Aplikasi

Beberapa rute utama yang didefinisikan dalam `app/Config/Routes.php`:

| Method | Rute | Keterangan |
|---|---|---|
| GET | `/` | Halaman beranda |
| GET / POST | `/login/admin` | Login Admin/Petugas |
| GET / POST | `/login/civitas` | Login dan pendaftaran Civitas |
| GET / POST | `/login/mitra` | Login dan pendaftaran Mitra |
| GET | `/admin/dashboard` | Dashboard operasional Admin |
| POST | `/admin/kendaraan/masuk` | Mencatat kendaraan masuk |
| POST | `/admin/kendaraan/keluar` | Mencatat kendaraan keluar |
| GET | `/admin/laporan` | Melihat laporan parkir |
| GET | `/civitas/dashboard` | Dashboard Civitas |
| POST | `/pengajuan-kendaraan/simpan` | Mengirim pengajuan kendaraan tambahan |
| GET | `/mitra/dashboard` | Dashboard Mitra |

## Struktur Direktori Utama

```text
Project_Pbw_Kel5/
├── app/
│   ├── Config/              # Konfigurasi aplikasi, database, dan routes
│   ├── Controllers/         # Controller Admin, Auth, Civitas, Mitra, dll.
│   ├── Models/              # Model untuk akun, kendaraan, dan riwayat parkir
│   ├── Views/               # Tampilan halaman aplikasi
│   └── Database/            # Folder migrasi dan seed
├── database/
│   ├── migrations/          # Skrip penyesuaian struktur database
│   └── schema.sql           # Skema database awal
├── public/
│   ├── assets/              # Asset publik aplikasi
│   └── index.php            # Entry point web CodeIgniter
├── writable/                # Cache, log, session, dan file sementara
├── composer.json            # Dependensi proyek
├── env                      # Contoh konfigurasi environment
└── spark                    # CLI CodeIgniter
```

Repository juga masih menyimpan sejumlah file dari prototipe PHP Native terdahulu pada direktori root. Panduan instalasi di atas secara khusus menjalankan aplikasi CodeIgniter 4 melalui `spark` dan `public/index.php`.

## Catatan Pengembangan dan Keamanan

- Password akun disimpan menggunakan `password_hash()` dan diperiksa saat login menggunakan `password_verify()`.
- Akses dashboard diperiksa berdasarkan role yang tersimpan di session.
- Data profil dan kendaraan divalidasi sebelum diproses oleh controller.
- Filter CSRF tersedia sebagai alias di konfigurasi CodeIgniter, tetapi belum diaktifkan pada konfigurasi filter global yang diperiksa. Aktifkan dan uji perlindungan CSRF sebelum aplikasi digunakan di lingkungan produksi.
- Integrasi perangkat RFID/barrier gate dan payment gateway fisik tidak diklaim sebagai fitur yang telah teruji pada source code ini.

## Skenario Pengujian

| No. | Skenario | Hasil yang Diharapkan |
|---:|---|---|
| 1 | Login Admin dengan kredensial valid | Admin diarahkan ke dashboard operasional |
| 2 | Login dengan password salah | Sistem menolak login dan menampilkan pesan kesalahan |
| 3 | Registrasi Civitas dengan data valid | Akun Civitas berhasil dibuat |
| 4 | Registrasi Mitra dengan data valid | Akun Mitra dan ID Mitra berhasil dibuat |
| 5 | Input kendaraan dengan format plat tidak valid | Sistem menolak data kendaraan |
| 6 | Mencatat plat yang masih berstatus Parkir | Sistem menolak pencatatan duplikat |
| 7 | Mencatat kendaraan keluar | Status, waktu keluar, durasi, dan biaya diperbarui |
| 8 | Civitas mengajukan kendaraan tambahan | Pengajuan tersimpan dan menunggu proses Admin |
| 9 | Admin menyetujui atau menolak pengajuan | Status pengajuan diperbarui |
| 10 | Membuka laporan dan mengganti filter status | Data laporan mengikuti filter yang dipilih |

Hasil pengujian perlu dicatat berdasarkan percobaan langsung pada aplikasi. Tabel ini berisi skenario dan hasil yang diharapkan, bukan klaim bahwa seluruh pengujian telah lulus.

## Anggota Kelompok

1. **Bryan Ananda Saputra Hulu** — 4524210020
2. **Dheka Airlangga** — 4524210027
3. **Farhan Ridwan Badhawi** — 4524210037
4. **Muhamad Bachtiar** — 4524210141

## Repository

[GitHub — Project_Pbw_Kel5](https://github.com/DhekaAirlangga/Project_Pbw_Kel5)

---

Proyek ini dikembangkan untuk memenuhi tugas mata kuliah **Pemrograman Berbasis Web (PBW) - B**.
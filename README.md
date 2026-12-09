# Sistem Parkir Kendaraan (PARKIRKU)

> Tugas Mata Kuliah Pemrograman Berbasis Web (PBW) — Kelompok 5

PARKIRKU adalah aplikasi web PHP dengan CodeIgniter 4 untuk pengelolaan kendaraan masuk dan keluar, validasi nomor polisi, perhitungan biaya parkir, reservasi, dan laporan.

Aplikasi ini dibuat sebagai penerapan materi Pemrograman Berbasis Web, meliputi variabel, operator, fungsi, percabangan, perulangan, array, pengolahan string, session, dan Object-Oriented Programming (OOP).

---

## 👥 Anggota Kelompok

1. **Bryan Ananda Saputra Hulu** (4524210020)
2. **Dheka Airlangga** (4524210027)
3. **Farhan Ridwan Badhawi** (4524210037)
4. **Muhamad Bachtiar** (4524210141)

---

## 🚀 Panduan Menjalankan Proyek

### 1. Prasyarat

- PHP 8.2 atau lebih baru dengan ekstensi `intl`, `mbstring`, dan `mysqli`.
- Composer 2.x.
- MySQL/MariaDB dan database PARKIRKU yang sudah disiapkan.
- Web browser, seperti Google Chrome, Microsoft Edge, atau Mozilla Firefox.
- XAMPP (opsional) jika ingin menjalankan aplikasi melalui Apache.

### 2. Instalasi dan konfigurasi

1. Clone/unduh proyek dan, dari direktori repositori, pasang dependency PHP:

   ```bash
   composer install
   ```

   `composer.lock` mengunci versi dependency yang telah diverifikasi.
2. Bila `.env` belum ada, salin `.env.example` menjadi `.env`. Jika `.env` sudah berisi kredensial lokal, jangan timpa; tambahkan atau sesuaikan `CI_ENVIRONMENT`, `app.baseURL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.
3. Hubungkan aplikasi ke database MySQL PARKIRKU yang sudah ada. Konfigurasi aplikasi tidak menjalankan migrasi atau mengubah schema/data.

**Penting untuk database:** Aplikasi CI4 memakai database PARKIRKU yang sudah memiliki tabel dan kolom yang dibutuhkan; instalasi atau startup aplikasi tidak membuat maupun mengubah schema/data. Jangan impor `database/schema.sql`, menjalankan file di `database/migrations/`, `php spark migrate`, seeder, atau perintah reset/drop/truncate pada database yang ada. File SQL tersebut hanya referensi historis, bukan langkah setup. Jika schema database yang tersedia belum mendukung fitur tertentu, hentikan setup dan minta keputusan serta prosedur terpisah yang disetujui sebelum ada perubahan database.

**Setup baru dari nol (khusus mesin baru yang belum punya database `parkirku_up`):** Bila Anda meng-clone repositori di perangkat baru yang belum memiliki database sama sekali, impor satu kali file `database/setup_fresh.sql` ke MySQL (misalnya melalui phpMyAdmin atau CLI `mysql -u root < database/setup_fresh.sql`). File ini menyiapkan 6 tabel yang dibutuhkan, 6 lokasi parkir awal, dan akun manager default (`admin` / `admin123`). Jangan jalankan file ini pada database yang sudah berisi data.

### 3. Menjalankan melalui Terminal

Dari direktori repositori:

```bash
php spark serve --host 127.0.0.1 --port 8080
```

Buka <http://127.0.0.1:8080/>. CI4 melayani aplikasi melalui `public/index.php`; jangan menjalankan server dengan document root repositori atau folder legacy.

### 4. Menjalankan melalui Apache/XAMPP

Atur document root/vhost Apache ke folder `public/` di dalam repositori, aktifkan rewrite module dan izinkan `.htaccess`, lalu akses alamat lokal vhost tersebut. Jangan jadikan direktori repositori sebagai web root.

**Catatan:** Akun, reservasi, lokasi parkir, dan riwayat parkir tetap menggunakan MySQL; session hanya menyimpan konteks autentikasi dan pesan sementara.

### Struktur aplikasi CI4

- `app/Controllers/`, `app/Models/`, `app/Services/`, `app/Views/`: kode aplikasi CI4.
- `app/Config/Routes.php`: definisi rute aplikasi dan kompatibilitas URL.
- `public/index.php` dan `public/.htaccess`: front controller dan rewrite web.
- `public/assets/`: aset yang disajikan web.
- `writable/`: session, cache, log, dan file sementara runtime.
- `composer.json` / `composer.lock`: manifest dan dependency PHP terkunci.

---

## 📋 Fitur Aplikasi

### 1. Tiga Dashboard dan Reservasi

- **Dashboard Pengguna:** Civitas dan Mitra melihat slot tersedia per fakultas, memilih lokasi dan mereservasi slot dengan kendaraan yang terdaftar. Reservasi menahan satu slot selama 30 menit.
- **Dashboard Admin Parkir Fakultas:** Petugas hanya melihat reservasi, kendaraan, kapasitas, dan laporan lokasi tugasnya. Petugas mencocokkan plat dan tipe lalu menekan **Mulai Parkir**; saat kendaraan keluar, petugas menyelesaikan transaksi.
- **Dashboard Manager Parkir:** Manager memantau data gabungan, mengatur lokasi dan kapasitas, serta membuat, memindahkan, atau menonaktifkan akun Admin Parkir Fakultas.

Reservasi yang kedaluwarsa dilepas dari kapasitas berdasarkan waktu database. Slot kendaraan yang selesai parkir kembali tersedia.

Status login disimpan terpisah untuk Civitas, Mitra, Admin Parkir Fakultas, dan Manager Parkir. Dashboard dari beberapa peran dapat dibuka di tab berbeda; memuat ulang tab akan memulihkan sesi peran tersebut, dan logout hanya mengakhiri sesi peran yang dipilih. Logout menggunakan POST dengan token CSRF; URL GET lama hanya mengarahkan kembali ke beranda tanpa mengubah sesi.

### 2. Normalisasi dan Validasi Nomor Polisi

Sistem merapikan nomor polisi dengan mengubah huruf menjadi kapital, menghapus spasi atau tanda baca yang tidak diperlukan, serta membentuk format nomor polisi yang konsisten.

Contoh:

```text
Input  : b1234abc
Output : B 1234 ABC
```

Sistem juga memvalidasi format nomor polisi dan jenis kendaraan sebelum data diterima.

### 3. Perhitungan Biaya Parkir

Tarif parkir ditentukan berdasarkan jenis kendaraan dan durasi aktual.

| Jenis Kendaraan | Tarif per Jam |
|---|---:|
| Motor | Rp2.000 |
| Mobil | Rp5.000 |

Durasi dibulatkan ke atas per jam yang mulai digunakan, dengan minimal 1 jam. Diskon sebesar 10% diberikan untuk durasi minimal 10 jam; durasi tidak dibatasi 24 jam.

Contoh perhitungan:

- Motor selama 2 jam: Rp4.000.
- Mobil selama 2 jam: Rp10.000.
- Motor selama 10 jam: Rp18.000 setelah diskon 10%.

Perhitungan tersebut menggunakan durasi aktual sejak kendaraan masuk hingga keluar.

### 4. Validasi Masuk dan Keluar Kendaraan

Reservasi pengguna muncul pada dashboard Admin Parkir Fakultas terkait. Petugas memeriksa nomor polisi dan jenis kendaraan di lokasi, lalu menekan **Mulai Parkir**. Sistem mencatat waktu masuk dari server. Saat kendaraan keluar, petugas mengonfirmasi melalui dashboard; sistem menghitung durasi dan biaya berdasarkan waktu server, lalu slot tersedia kembali.


### 5. Laporan Parkir

Halaman `laporan.php` menampilkan reservasi dan transaksi. Admin fakultas hanya dapat melihat laporan lokasinya; Manager dapat melihat laporan gabungan atau memilih fakultas.

Fitur laporan meliputi:

- Filter data berdasarkan fakultas dan status transaksi.
- Informasi jumlah kendaraan.
- Ringkasan pendapatan.
- Tombol untuk mencetak laporan melalui browser.

---

## 🎭 Diagram Use Case

Diagram use case berikut menggambarkan interaksi antara pengunjung, Civitas/Mitra, dan Administrator/Petugas dengan sistem PARKIRKU.

```mermaid
flowchart LR
    Pengunjung["👤 Pengunjung"]
    Civitas["🎓 Civitas Akademika"]
    Mitra["🏢 Mitra Resmi UP"]
    Admin["🛡️ Admin Parkir Fakultas"]
    Manager["👔 Manager Parkir"]

    subgraph Sistem["Sistem PARKIRKU"]
        UC01(["Melihat beranda dan informasi layanan"])
        UC02(["Melihat peraturan, tarif, dan FAQ"])
        UC03(["Melihat halaman login"])

        UC04(["Mendaftar sebagai Civitas"])
        UC05(["Login sebagai Civitas"])
        UC06(["Melihat dan memperbarui profil"])
        UC07(["Melihat kartu parkir digital"])
        UC08(["Melihat riwayat parkir"])
        UC09(["Melihat daftar kendaraan"])
        UC25(["Melihat slot dan reservasi parkir"])
        UC10(["Logout"])

        UC11(["Mendaftar sebagai Mitra"])
        UC12(["Login sebagai Mitra"])

        UC13(["Login sebagai Administrator"])
        UC14(["Melihat dashboard operasional"])
        UC15(["Melihat statistik parkir"])
        UC16(["Mencatat kendaraan masuk"])
        UC17(["Memvalidasi plat dan tipe kendaraan"])
        UC18(["Memeriksa duplikasi kendaraan"])
        UC19(["Memeriksa kapasitas parkir"])
        UC20(["Mencatat kendaraan keluar"])
        UC21(["Menghitung durasi dan biaya"])
        UC22(["Melihat laporan parkir"])
        UC23(["Memfilter laporan"])
        UC24(["Mencetak laporan"])
        UC26(["Memantau semua fakultas"])
        UC27(["Mengelola lokasi dan kapasitas"])
        UC28(["Mengelola akun admin fakultas"])
    end

    Pengunjung --> UC01
    Pengunjung --> UC02
    Pengunjung --> UC03

    UC03 -.-> UC04
    UC03 -.-> UC05
    UC03 -.-> UC11
    UC03 -.-> UC12
    UC03 -.-> UC13

    Civitas --> UC04
    Civitas --> UC05
    Civitas --> UC06
    Civitas --> UC07
    Civitas --> UC08
    Civitas --> UC09
    Civitas --> UC25
    Civitas --> UC10

    Mitra --> UC11
    Mitra --> UC12
    Mitra --> UC06
    Mitra --> UC07
    Mitra --> UC08
    Mitra --> UC09
    Mitra --> UC25
    Mitra --> UC10

    Admin --> UC13
    Admin --> UC14
    Admin --> UC15
    Admin --> UC16
    Admin --> UC20
    Admin --> UC22
    Admin --> UC23
    Admin --> UC24
    Admin --> UC17
    Admin --> UC10

    Manager --> UC13
    Manager --> UC14
    Manager --> UC15
    Manager --> UC22
    Manager --> UC23
    Manager --> UC24
    Manager --> UC26
    Manager --> UC27
    Manager --> UC28
    Manager --> UC10

    UC16 --> UC17
    UC16 --> UC18
    UC16 --> UC19
    UC20 --> UC21
    UC22 -.-> UC23
    UC22 -.-> UC24
```

---

## 🧩 Struktur File dan Logika PHP

| File | Fungsi |
|---|---|
| `index.php` | Menampilkan dashboard, formulir input, statistik, dan tabel kendaraan. |
| `functions.php` | Menyediakan fungsi normalisasi, validasi, perhitungan biaya, format rupiah, dan statistik. |
| `actions/proses.php` | Mengarahkan pengguna ke alur reservasi dan validasi yang baru. |
| `actions/keluar.php` | Mengarahkan petugas ke konfirmasi keluar parkir yang baru. |
| `laporan.php` | Menampilkan laporan kendaraan, filter status, dan ringkasan pendapatan. |
| `tools/parking.php` | Query lokasi, kapasitas, reservasi aktif, dan hak akses admin. |
| `actions/parking_operations.php` | Validasi mulai dan selesai parkir oleh admin fakultas. |
| `dashboard/dashboard_manager.php` | Dashboard gabungan, manajemen lokasi, kapasitas, dan akun admin fakultas. |
| `database/migrations/20261203_add_reservations_and_admin_scopes.sql` | Referensi SQL historis untuk perubahan schema; bukan langkah instalasi CI4 dan jangan dijalankan pada database yang ada. |
| `classes/Kendaraan.php` | Mendefinisikan class `Kendaraan` untuk merepresentasikan data kendaraan menggunakan OOP. |
| `tes_functions.php` | Menampilkan pengujian fungsi, simulasi perulangan, dan demonstrasi object `Kendaraan`. |
| `assets/css/style.css` | Mengatur tampilan dan desain halaman aplikasi. |

### Fungsi Utama

| Fungsi | Penjelasan |
|---|---|
| `ambilTarif($tipe)` | Mengambil tarif sesuai jenis kendaraan. |
| `hitungBiayaParkir($tipe, $durasi)` | Menghitung biaya parkir dan diskon jika memenuhi ketentuan. |
| `normalisasiPlat($plat)` | Membersihkan dan menyeragamkan format nomor polisi. |
| `validasiPlat($plat)` | Memeriksa format nomor polisi menggunakan regular expression. |
| `validasiDurasi($durasi)` | Memeriksa durasi berupa bilangan bulat antara 1 dan 24 jam. |
| `validasiTipe($tipe)` | Memeriksa apakah jenis kendaraan adalah Motor atau Mobil. |
| `formatRupiah($angka)` | Mengubah angka menjadi format mata uang rupiah. |
| `formatDurasi($jam)` | Menampilkan durasi dalam format jam. |
| `hitungStatistik($data)` | Menghitung total kendaraan, kendaraan yang sedang parkir, kendaraan keluar, dan pendapatan. |
| `dataContoh()` | Menyediakan data contoh untuk tampilan awal aplikasi. |

### Penerapan Materi PBW

- **Variabel dan operator:** digunakan untuk mengolah data kendaraan dan menghitung biaya.
- **Fungsi:** digunakan untuk memisahkan proses validasi, perhitungan, dan pengolahan data.
- **String:** digunakan untuk membersihkan dan memformat nomor polisi.
- **Array:** digunakan untuk menyimpan serta mengolah daftar kendaraan.
- **Percabangan:** digunakan untuk validasi dan menentukan hasil proses.
- **Perulangan `while`:** digunakan untuk memeriksa nomor polisi yang masih berstatus parkir di `proses.php`.
- **Perulangan `for`:** digunakan untuk menampilkan atau menelusuri data kendaraan.
- **Perulangan `do-while`:** digunakan untuk menampilkan data pada tabel laporan.
- **OOP:** class `Kendaraan` digunakan untuk memvalidasi data dan membentuk object kendaraan.
- **Database:** menyimpan akun, lokasi, reservasi, transaksi, kapasitas, dan status admin.
- **Session:** mempertahankan status login dan token formulir.

---

## 🧪 Skenario Pengujian

Pengujian berikut dapat dilakukan melalui browser setelah aplikasi dijalankan.

| No. | Fitur | Skenario Pengujian | Hasil yang Diharapkan |
|---:|---|---|---|
| 1 | Reservasi slot | Civitas/Mitra memilih fakultas dan mengirim reservasi. | Slot tersedia berkurang dan reservasi muncul pada dashboard Admin Fakultas yang dipilih. |
| 2 | Validasi form | Mengosongkan nomor polisi lalu mengirim formulir. | Formulir menolak input kosong. |
| 3 | Validasi nomor polisi | Memasukkan nomor polisi dengan format yang tidak sesuai. | Sistem menampilkan pesan kesalahan validasi. |
| 4 | Perhitungan biaya | Memasukkan jenis kendaraan dan durasi tertentu. | Biaya sesuai tarif dan ketentuan diskon. |
| 5 | Validasi kendaraan | Admin memasukkan validasi plat atau tipe yang tidak cocok dengan reservasi. | Sistem menolak proses mulai parkir. |
| 6 | Kedaluwarsa reservasi | Tidak memvalidasi reservasi selama 30 menit. | Status reservasi kedaluwarsa dan slot kembali tersedia. |
| 7 | Proses keluar | Admin menekan `Selesaikan Parkir` pada kendaraan yang sedang parkir. | Durasi dan biaya dihitung, status selesai, slot kembali tersedia. |
| 8 | Pembatasan admin | Admin fakultas mencoba membuka data fakultas lain. | Akses ditolak atau hanya data lokasi tugas yang ditampilkan. |
| 9 | Laporan | Manager memfilter laporan berdasarkan lokasi. | Data laporan tampil sesuai lokasi dan status yang dipilih. |
| 10 | Pengujian fungsi | Membuka `tes_functions.php`. | Hasil pengujian validasi, perhitungan, perulangan, dan class dapat diamati. |

**Status pengujian:** Isi hasil pengujian berdasarkan percobaan langsung pada aplikasi. Tandai setiap skenario lulus atau gagal sesuai hasil yang benar-benar diperoleh.

---

## ⚠️ Catatan dan Batasan Aplikasi

1. Akun, lokasi, reservasi, dan transaksi tersimpan di MySQL; PHP Session hanya menyimpan status login dan pesan sementara.
2. Durasi parkir dihitung otomatis dari waktu masuk hingga waktu keluar, dengan pembulatan ke atas untuk setiap jam yang mulai digunakan.
3. Waktu masuk dan keluar dicatat berdasarkan waktu server MySQL.
4. Biaya akhir dihitung menggunakan durasi aktual berdasarkan selisih waktu masuk dan keluar.
5. Kapasitas awal fakultas adalah angka simulasi dan perlu disesuaikan Manager Parkir dengan kondisi lapangan.
6. Ketersediaan diperbarui saat halaman dimuat; aplikasi belum terhubung ke sensor parkir atau pembaruan live.
7. Reservasi berlaku 30 menit, setelah itu statusnya kedaluwarsa dan slot dapat dipilih pengguna lain.
8. Fitur reservasi memerlukan tabel dan kolom reservasi serta scope admin yang sudah tersedia pada database yang digunakan. Aplikasi tidak menjalankan migration atau menyiapkan struktur tersebut secara otomatis.

---

## 📸 Dokumentasi dan Bukti Hasil

Tambahkan screenshot asli dari aplikasi ke folder `screenshots/`, lalu gunakan nama file berikut agar dokumentasi mudah diatur.

1. `dashboard.png` — tampilan dashboard dan formulir input.
<img src="screenshots/01-dashboard.jpeg" alt="Screenshot Sebelum" width="600">
2. `input-berhasil.png` — hasil penambahan kendaraan.
<img src="screenshots/02-input-berhasil.jpeg" alt="Screenshot Sebelum" width="600">
3. `validasi-error.png` — pesan kesalahan input.
<img src="screenshots/03-validasi-error.jpeg" alt="Screenshot Sebelum" width="600">
4. `kendaraan-keluar.png` — hasil proses kendaraan keluar.
<img src="screenshots/04-kendaraan-keluar.png" alt="Screenshot Sebelum" width="600">
5. `laporan.png` — tampilan laporan parkir.
<img src="screenshots/06-laporan.jpeg" alt="Screenshot Sebelum" width="600">
6. `testing-fungsi.png` — hasil pengujian fungsi pada `tes_functions.php`.
<img src="screenshots/05-output-loop.png" alt="Screenshot Sebelum" width="600">

Screenshot harus diambil dari aplikasi yang benar-benar dijalankan, bukan gambar ilustrasi.

---

## 🔗 Repository

Source code proyek tersedia di GitHub:

https://github.com/DhekaAirlangga/Project_Pbw_Kel5.git

---

## 📌 Kesimpulan

PARKIRKU merupakan aplikasi simulasi pengelolaan parkir berbasis PHP Native yang menerapkan konsep dasar Pemrograman Berbasis Web. Aplikasi menyediakan fitur input kendaraan, validasi nomor polisi, perhitungan biaya parkir, pencatatan kendaraan keluar, statistik, dan laporan.

Melalui proyek ini, anggota kelompok dapat mempraktikkan penggunaan fungsi, array, string, perulangan, session, dan OOP dalam sebuah aplikasi web sederhana.
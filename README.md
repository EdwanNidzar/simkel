# SIMKEL — Sistem Informasi Potensi Wilayah & Pelayanan Kelurahan

Aplikasi berbasis web untuk pengelolaan data kependudukan, mutasi warga, pelayanan administrasi kelurahan, kepegawaian ASN/PTT, potensi wilayah, serta pelaporan bulanan RT & Kelurahan sesuai **Peraturan Wali Kota Banjarmasin No. 85 Tahun 2025** (Kecamatan Banjarmasin Selatan).

> 📖 **Panduan Lengkap Pengguna (Ramah untuk Semua Peran):**
> Silakan baca **[MANUAL_BOOK.md](./MANUAL_BOOK.md)** untuk panduan lengkap langkah demi langkah (bahasa humanis untuk Ketua RT, Ketua RW, Operator Kelurahan, Admin Kecamatan, plus panduan pengisian CRUD kolom per kolom).
>
> 🚀 **Panduan Deploy ke Hosting (Hostinger hPanel Subdomain):**
> Lihat **[DEPLOY_HOSTINGER.md](./DEPLOY_HOSTINGER.md)** untuk langkah upload via File Manager, pengaturan `.env`, `.htaccess`, dan import database.

---

## Fitur Utama

- **Arsitektur Native PHP 8.2+ MVC Murni** dengan PSR-4 autoloading (`App\` → `app/`), PDO Prepared Statements, dan proteksi CSRF.
- **Multi-Role Access Control (RBAC 4 Peran):**
  - `admin_kecamatan`: Pemantauan gabungan 12 Kelurahan, status setoran laporan, dan export rekap kecamatan.
  - `operator_kelurahan`: Pelayanan surat, aparat & absensi ASN/PTT, kegiatan kelurahan, kelembagaan/sarpras, serta verifikasi laporan RT (`disetujui` / `revisi`).
  - `ketua_rw`: Pemantauan wilayah RW dan status setoran RT di bawahnya.
  - `ketua_rt`: Pengelolaan KK, penduduk, mutasi, warga miskin, sampah, fasilitas/UMKM RT, pengisian kriminalitas, serta pengiriman Blangko Laporan Bulanan RT.
- **Auto-Generated Statistik Demografi:** Kelompok umur (`0-4` s/d `75+`), pendidikan terakhir, agama, pekerjaan, status perkawinan, dan pemilih Pemilu dihitung otomatis melalui SQL `GROUP BY` + grafik **Chart.js** + pencarian **DataTables**.
- **Mutasi Penduduk Otomatis:** Pencatatan lahir, mati, datang, pindah, nikah, talaq, rujuk, dan cerai (otomatis memperbarui status hidup penduduk).
- **Pelayanan Administrasi & Cetak PDF:** 32 jenis layanan (SKTM, SKCK, Kelahiran, Sporadik, dll.), penomoran surat otomatis, preview cetak browser, dan unduh PDF A4 via **Dompdf**.
- **Kepegawaian & Rekap Kehadiran:** Manajemen ASN & PTT serta input batch JHK, JH, TK, Izin, Sakit, DL, dan CT.
- **Blangko RT & Export Excel Resmi:** Tampilan blangko siap cetak (`@media print`) dan export **6 sheet Excel (`.xlsx`)** via **PhpSpreadsheet**.

---

## Kebutuhan Sistem

- **PHP** `>= 8.2` (ekstensi aktif: `pdo_mysql`, `mbstring`, `xml`, `zip`, `gd`)
- **MySQL 8.0+** atau **MariaDB 10.4+**
- **Composer**
- Web Server (Laravel Herd, Laragon, XAMPP, Apache/Nginx, atau PHP Built-in Server)

---

## Cara Instalasi

### 1. Clone Repository & Install Dependency
```powershell
git clone https://github.com/USERNAME/simkel-banjarmasin-selatan.git
cd simkel-banjarmasin-selatan
composer install
```

### 2. Siapkan Database MySQL
1. Nyalakan layanan **MySQL** (Laragon / XAMPP / MySQL80).
2. Buat database baru bernama **`simkel_banjarmasin`**.
3. Impor file SQL secara berurutan:
   - Pertama: [`database/schema.sql`](./database/schema.sql) *(membuat 22 tabel)*
   - Kedua: [`database/seeder.sql`](./database/seeder.sql) *(mengisi 12 kelurahan, RT 015 / RW 002 Kelayan Timur, 4 akun login, 32 jenis layanan, 28 jenis kriminalitas, aparat, dan sampel warga)*

### 3. Konfigurasi Koneksi Database
Buka [`app/Config/Database.php`](./app/Config/Database.php) dan sesuaikan kredensial MySQL lokal Anda (default Laragon/XAMPP adalah `user = root`, `pass = ''`):

```php
private const DEFAULT_HOST = 'localhost';
private const DEFAULT_PORT = '3306';
private const DEFAULT_DBNAME = 'simkel_banjarmasin';
private const DEFAULT_USER = 'root';
private const DEFAULT_PASS = '';
```

*(Aplikasi juga mendukung environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.)*

---

## Cara Menjalankan Aplikasi

Pilih salah satu cara berikut:

- **PHP Built-in Server (paling cepat):**
  ```powershell
  php -S localhost:8000 -t public
  ```
  Buka browser ke `http://localhost:8000`

- **Laravel Herd:**
  Simpan proyek di folder Herd (misal `C:\Users\ADVAN\Herd\gina`), lalu buka `http://gina.test`

- **Laragon / XAMPP:**
  Simpan di `htdocs/gina` atau `www/gina`, lalu buka `http://localhost/gina/public`

---

## Cara Pemakaian Singkat

### 1. Akun Login Awal
Semua akun awal menggunakan password **`password123`**:

| Peran | Username | Password | Lingkup Wilayah |
|---|---|---|---|
| **Admin Kecamatan** | `admin_kec` | `password123` | Kecamatan Banjarmasin Selatan |
| **Operator Kelurahan** | `op_kelayantimur` | `password123` | Kel. Kelayan Timur |
| **Ketua RW** | `rw002_kt` | `password123` | RW 002 • Kel. Kelayan Timur |
| **Ketua RT** | `rt015_kt` | `password123` | RT 015 / RW 002 • Kel. Kelayan Timur |

### 2. Alur Penggunaan Inti
1. **Ketua RT** mengisi **Kartu Keluarga → Penduduk → Mutasi / Warga Miskin / Retribusi Sampah / Fasilitas & UMKM**, lalu membuka **Blangko Laporan RT** untuk mengisi gangguan keamanan (28 jenis), mencetak/export `.xlsx`, dan klik **Kirim Laporan ke Kelurahan**.
2. **Operator Kelurahan** mengelola **Pelayanan Surat (Cetak & PDF)**, **Data Aparat & Rekap Kehadiran ASN/PTT**, **Kegiatan Kelurahan**, **Kelembagaan & Sarpras**, serta membuka **Status Setoran Laporan** untuk memverifikasi laporan RT (**Setujui** atau **Kembalikan untuk Revisi**).
3. **Ketua RW** & **Admin Kecamatan** memantau grafik, rekap wilayah, kepatuhan setoran laporan, serta mengunduh Excel rekapitulasi.

> 👉 **Panduan detail kolom per kolom, contoh isian CRUD, dan penyelesaian masalah sehari-hari tersedia lengkap di [MANUAL_BOOK.md](./MANUAL_BOOK.md).**

---

## Struktur Direktori

```text
├── app/
│   ├── Config/         # App.php & Database.php (PDO)
│   ├── Core/           # Router, Controller, Model, AuthMiddleware (RBAC)
│   ├── Controllers/    # Auth, Dashboard, Penduduk, Mutasi, Pelayanan, Kepegawaian, Potensi, LaporanRt, ExportExcel
│   ├── Models/         # User, Wilayah, Penduduk, Mutasi, Pelayanan, Pegawai, Fasilitas, Usaha, Laporan
│   └── Views/          # Tampilan Bootstrap 5, DataTables, Chart.js, Cetak Surat & Blangko
├── database/
│   ├── schema.sql      # Skema 22 tabel MySQL
│   └── seeder.sql      # Data awal siap pakai
├── public/
│   ├── index.php       # Front Controller & daftar route
│   └── assets/         # CSS & JS kustom
├── MANUAL_BOOK.md      # Buku panduan lengkap pengguna
├── PLAN.MD             # Spesifikasi arsitektur sistem
└── composer.json       # PSR-4 autoloading, PhpSpreadsheet, Dompdf
```

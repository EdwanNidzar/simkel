# Panduan Deploy Subdomain di Hostinger (hPanel) — Tanpa SSH/Composer

Panduan ini disusun khusus untuk meng-online-kan aplikasi **SIMKEL Banjarmasin Selatan** ke **subdomain** di **Hostinger hPanel** menggunakan **File Manager / FTP**.

---

## Ringkasan Persiapan Sebelum Mulai

Yang perlu disiapkan dari komputer lokal Anda:
1. Folder proyek lengkap termasuk **`vendor/`** *(wajib diikutsertakan karena tidak menjalankan `composer install` di server)*.
2. File SQL: **`database/schema.sql`** dan **`database/seeder.sql`**.
3. Konfigurasi produksi melalui file **`.env`** (dibuat dari contoh [`.env.example`](./.env.example)).

---

## Langkah 1 — Atur Versi PHP di hPanel (Wajib PHP 8.3 atau 8.4)

> ⚠️ **Penting:** Library `phpoffice/phpspreadsheet` yang terpasang di `vendor/` mewajibkan **PHP minimal 8.3.0**. Jika hPanel masih di PHP 8.1/8.2, halaman akan muncul error *HTTP 500*.

1. Login ke **Hostinger hPanel** → pilih **Websites** → klik **Manage** pada domain Anda.
2. Di menu kiri, buka **Advanced → PHP Configuration**.
3. Pilih **PHP 8.3** atau **PHP 8.4**, lalu klik **Update**.
4. Buka tab **PHP Extensions** di halaman yang sama, pastikan ekstensi ini aktif (tercentang):
   - `pdo_mysql`
   - `zip`
   - `gd`
   - `mbstring`
   - `xml`

---

## Langkah 2 — Buat Subdomain di hPanel

1. Di hPanel, buka menu **Domains → Subdomains**.
2. Isi nama subdomain yang diinginkan, misalnya: **`simkel`** (sehingga alamatnya menjadi `simkel.domainanda.com`).
3. **Pengaturan Folder Subdomain (Pilih salah satu):**
   - **Cara Paling Aman (Disarankan):** Centang **Custom folder for subdomain**, lalu arahkan ke:
     `public_html/simkel/public`
     *(Dengan cara ini, folder `app/`, `vendor/`, dan `.env` berada di luar jangkauan publik web).*
   - **Cara Default:** Jika dibiarkan ke `public_html/simkel`, aplikasi **tetap berjalan aman** karena file root [`.htaccess`](./.htaccess) sudah memblokir akses langsung ke `.env`, `app/`, `vendor/`, dan meneruskan traffic ke `public/`.
4. Klik **Create**.

---

## Langkah 3 — Buat Database & Import SQL di hPanel

1. Di hPanel, buka **Databases → Management**.
2. Pada bagian **Create a New MySQL Database and Database User**, isi:
   - **Database Name:** misalnya `simkel` *(Hostinger otomatis memberi prefix, misal `u123456789_simkel`)*.
   - **Username:** misalnya `simkel_user` *(menjadi `u123456789_simkel_user`)*.
   - **Password:** buat password yang kuat dan catat!
3. Klik **Create**, lalu catat **Nama Database**, **Username**, dan **Password** yang baru dibuat.
4. Masih di hPanel, buka **Databases → phpMyAdmin** → klik **Enter phpMyAdmin** di sebelah database yang baru dibuat.
5. Di dalam phpMyAdmin:
   - Klik tab **Import** → pilih file **`database/schema.sql`** dari komputer Anda → klik **Import / Go** (tunggu sampai 22 tabel terbuat).
   - Klik tab **Import** lagi → pilih file **`database/seeder.sql`** → klik **Import / Go** (mengisi data 12 kelurahan, RT 015, dan 4 akun login).

---

## Langkah 4 — Siapkan File ZIP di Komputer Lokal

Di komputer Windows Anda (`C:\Users\ADVAN\Herd\gina`), pilih **hanya** file dan folder berikut untuk di-zip:

- `app/` *(folder)*
- `public/` *(folder)*
- `vendor/` *(folder — **wajib ikut!**)*
- `composer.json`
- `.htaccess` *(pastikan file bertitik terlihat di Explorer dengan mencentang View → Show → Hidden items)*
- `.env.example`

> 💡 **Tidak perlu ikut di-ZIP:** folder `.git/`, `database/` (karena sudah di-import lewat phpMyAdmin), `README.md`, `MANUAL_BOOK.md`.

Klik kanan file-file terpilih tersebut → **Compress to ZIP file** (beri nama misalnya `simkel-deploy.zip`).

---

## Langkah 5 — Upload, Extract, & Buat File `.env` di File Manager Hostinger

1. Di hPanel, buka **Files → File Manager**.
2. Masuk ke folder **`public_html/simkel`** *(sesuai Langkah 2)*.
   - *(Jika di dalamnya ada file bawaan Hostinger seperti `default.php` di dalam folder `public` atau `simkel`, hapus saja).*
3. Klik ikon **Upload** (kanan atas) → pilih **`simkel-deploy.zip`**.
4. Setelah selesai ter-upload, klik kanan `simkel-deploy.zip` → pilih **Extract** → ekstrak ke folder saat ini (`.` atau `simkel`).
   - Pastikan setelah diekstrak, susunannya di `public_html/simkel/` adalah:
     ```text
     public_html/simkel/
     ├── app/
     ├── public/
     │   ├── assets/
     │   ├── .htaccess
     │   └── index.php
     ├── vendor/
     ├── .env.example
     ├── .htaccess
     └── composer.json
     ```
   - Setelah rapi, hapus file `simkel-deploy.zip` agar hemat ruang.
5. **Buat file `.env` untuk kredensial produksi:**
   - Di File Manager (folder `public_html/simkel/`), klik kanan `.env.example` → **Rename** menjadi **`.env`** (atau klik **New File** bernama `.env` lalu salin isinya).
   - Klik dua kali `.env` dan isi sesuai database Hostinger dari Langkah 3:
     ```env
     APP_ENV=production
     APP_DEBUG=false
     APP_BASE_PATH=

     DB_HOST=localhost
     DB_PORT=3306
     DB_NAME=u123456789_simkel
     DB_USER=u123456789_simkel_user
     DB_PASS=password_database_hostinger_anda
     DB_CHARSET=utf8mb4
     ```
   - Klik **Save**.

---

## Langkah 6 — Aktifkan SSL (HTTPS) & Uji Aplikasi

1. Di hPanel, buka **Security → SSL** → pastikan subdomain `simkel.domainanda.com` statusnya **Active** (jika belum, klik **Install SSL** gratis Let's Encrypt dan aktifkan **Force HTTPS**).
2. Buka browser ke: `https://simkel.domainanda.com`.
3. Halaman Login SIMKEL akan tampil. Uji fitur utama:
   - Login sebagai **`rt015_kt`** / **`password123`** → cek **Dashboard**, **KK & Penduduk**, **Blangko RT**, dan klik **Export Excel (.xlsx)**.
   - Login sebagai **`op_kelayantimur`** / **`password123`** → cek **Pelayanan Surat** dan klik ikon **PDF**.
4. **Sangat Disarankan untuk Produksi:** Setelah berhasil login, segera ubah password ke-4 akun bawaan di tabel `users` (melalui phpMyAdmin dengan hash bcrypt baru) agar tidak menggunakan `password123` di internet publik.

---

## Deploy Otomatis via GitHub Actions (SSH `rsync` — Direkomendasikan)

Jika kode proyek Anda sudah berada di GitHub, Anda **tidak perlu lagi repot ZIP dan upload manual** setiap kali ada pembaruan. File workflow [`.github/workflows/deploy.yml`](./.github/workflows/deploy.yml) sudah disiapkan agar setiap `git push` ke branch `main` otomatis:
1. Mengecek sintaks semua file PHP di versi **PHP 8.3**.
2. Menjalankan `composer install --no-dev` (membuat folder `vendor/` di server GitHub).
3. Mengirimkan `app/`, `public/`, `vendor/`, `.htaccess`, dan `composer.json` ke folder subdomain Hostinger via **SSH `rsync`** dalam hitungan detik, **tanpa menimpa file `.env`** yang sudah ada di server.

### Persiapan Sekali Saja di Hostinger & GitHub

1. **Selesaikan Langkah 1, 2, dan 3 di atas** (PHP 8.3/8.4, buat Subdomain, buat Database & import `schema.sql` + `seeder.sql`).
2. **Buat file `.env` sekali saja di Hostinger** di dalam folder subdomain (`/home/uXXXX/domains/subdomain/public_html/.env`) dengan kredensial database Hostinger.
3. **Buat & pasang SSH Key:**
   - Buat key di PowerShell: `ssh-keygen -t ed25519 -C "github-actions-simkel" -f "$HOME\.ssh\hostinger_simkel" -N '""'`
   - Pasang isi file `.pub` di *Hostinger hPanel → Tingkat Lanjut → SSH Access → Tambahkan SSH key*.
4. **Simpan 5 Secrets di GitHub Repository:**
   - Buka repository GitHub Anda → **Settings → Secrets and variables → Actions → New repository secret**.
   - Tambahkan 5 secret berikut:

| Name | Contoh Nilai | Keterangan |
|---|---|---|
| `SSH_HOST` | `145.223.108.235` | IP SSH dari *hPanel → SSH Access* |
| `SSH_PORT` | `65002` | Port SSH Hostinger |
| `SSH_USER` | `u210626478` | Username SSH Hostinger |
| `SSH_PRIVATE_KEY` | Isi file `$HOME\.ssh\hostinger_simkel` | Dari `-----BEGIN OPENSSH PRIVATE KEY-----` sampai `-----END OPENSSH PRIVATE KEY-----` |
| `SSH_TARGET_DIR` | `/home/u210626478/domains/simkel.nidzaredwan.com/public_html/` | Hasil perintah `pwd` di folder `public_html` subdomain Anda |

5. **Jalankan Deploy:**
   - Commit dan `git push origin main` dari komputer Anda (atau buka tab **Actions** di GitHub → pilih *Deploy SIMKEL ke Hostinger* → klik **Run workflow**).
   - Pantau progresnya di tab **Actions** hingga berstatus hijau (✓).

---

## Troubleshooting Cepat di Hostinger

| Masalah | Penyebab Umum | Cara Mengatasi |
|---|---|---|
| **Halaman putih / HTTP 500 langsung** | Versi PHP masih 8.1 atau 8.2 | Ubah PHP ke **8.3** atau **8.4** di *hPanel → PHP Configuration*. |
| **Gagal terhubung ke database** | `DB_NAME` / `DB_USER` kurang prefix `uXXXX_` atau salah `DB_PASS` | Cek ulang nama DB & user persis seperti di *Databases → Management*, pastikan `.env` berada di `public_html/simkel/.env`. |
| **CSS/JS tidak rapi atau URL 404 saat klik menu** | File `.htaccess` tidak ikut ter-zip (tersembunyi di Windows) | Pastikan `.htaccess` di `public_html/simkel/` dan `public_html/simkel/public/` ada, dan di `.env` tertulis `APP_BASE_PATH=`. |
| **Export Excel gagal** | Ekstensi PHP `zip` atau `gd` belum aktif | Centang `zip` dan `gd` di *hPanel → PHP Configuration → PHP Extensions*. |

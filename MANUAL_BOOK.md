# BUKU PANDUAN PENGGUNA (MANUAL BOOK)
## Sistem Informasi Potensi Wilayah & Pelayanan Kelurahan (SIMKEL)
### Kecamatan Banjarmasin Selatan — Sesuai Perwali Banjarmasin No. 85 Tahun 2025

---

## Kata Pengantar

Assalamu'alaikum warahmatullahi wabarakatuh / Salam sejahtera untuk kita semua.

Buku panduan ini disusun khusus agar **Bapak dan Ibu**—baik sebagai **Ketua RT**, **Ketua RW**, **Operator Kelurahan**, maupun **Admin Kecamatan**—dapat menggunakan aplikasi **SIMKEL** dengan mudah, nyaman, dan tanpa rasa khawatir.

Selama ini, penyusunan laporan bulanan RT dan kelurahan sering terasa melelahkan karena harus menghitung ulang jumlah warga berdasarkan umur, pendidikan, agama, pekerjaan, hingga menyalin angka ke banyak lembar Excel satu per satu. Melalui **SIMKEL**, pekerjaan tersebut dibuat jauh lebih ringan:

- Bapak/Ibu cukup **mencatat data warga (KK & Penduduk) satu kali**.
- Hitungan **kelompok umur (0 s/d 75+ tahun), pendidikan, agama, pekerjaan, status perkawinan, hingga jumlah pemilih Pemilu** akan **dihitung otomatis oleh sistem**.
- Saat akhir bulan tiba, **Blangko Laporan Bulanan RT** langsung siap dilihat, dicetak ke kertas, diunduh menjadi **file Excel (`.xlsx`)**, dan dikirim ke Kelurahan hanya dengan satu kali klik.
- Surat pelayanan warga di Kelurahan juga bisa **langsung dicetak atau diunduh sebagai file PDF resmi**.

Silakan baca panduan ini secara berurutan, atau langsung lompat ke bab sesuai peran Bapak/Ibu di Daftar Isi di bawah ini.

---

## Daftar Isi

1. [Bab 1 — Persiapan & Cara Membuka Aplikasi](#bab-1--persiapan--cara-membuka-aplikasi)
2. [Bab 2 — Mengenal 4 Peran Pengguna (Siapa Mengerjakan Apa?)](#bab-2--mengenal-4-peran-pengguna-siapa-mengerjakan-apa)
3. [Bab 3 — Cara Masuk (Login), Mengenal Tampilan Layar, & Keluar (Logout)](#bab-3--cara-masuk-login-mengenal-tampilan-layar--keluar-logout)
4. [Bab 4 — Panduan Lengkap untuk Ketua RT](#bab-4--panduan-lengkap-untuk-ketua-rt)
5. [Bab 5 — Panduan Lengkap untuk Ketua RW](#bab-5--panduan-lengkap-untuk-ketua-rw)
6. [Bab 6 — Panduan Lengkap untuk Operator Kelurahan](#bab-6--panduan-lengkap-untuk-operator-kelurahan)
7. [Bab 7 — Panduan Lengkap untuk Admin Kecamatan](#bab-7--panduan-lengkap-untuk-admin-kecamatan)
8. [Bab 8 — Panduan Praktis Mengisi CRUD (Kolom per Kolom & Contoh Isian Nyata)](#bab-8--panduan-praktis-mengisi-crud-kolom-per-kolom--contoh-isian-nyata)
9. [Bab 9 — Tanya Jawab & Solusi Masalah Sehari-hari (FAQ)](#bab-9--tanya-jawab--solusi-masalah-sehari-hari-faq)
10. [Lampiran — Kamus Singkatan & Istilah Sehari-hari](#lampiran--kamus-singkatan--istilah-sehari-hari)

---

## Bab 1 — Persiapan & Cara Membuka Aplikasi

Sebelum membuka aplikasi SIMKEL di browser (Google Chrome, Microsoft Edge, atau Mozilla Firefox), pastikan dua hal ini sudah aktif di komputer atau server:

1. **Mesin Database (MySQL)** dalam keadaan menyala (`Running`).
2. **Server Web PHP** sudah berjalan (bisa menggunakan **Laravel Herd**, **Laragon**, **XAMPP**, atau server bawaan PHP).

### 1.1 Cara Membuka di Browser

Pilih sesuai program yang Bapak/Ibu gunakan di komputer:

- **Jika memakai Laravel Herd (di folder `Herd\gina`):**
  Buka browser, lalu ketik alamat:
  `http://gina.test`
- **Jika memakai Laragon / XAMPP:**
  Pastikan Apache & MySQL menyala, lalu buka alamat:
  `http://localhost/gina/public`
- **Jika dijalankan manual lewat terminal/CMD:**
  Masuk ke folder proyek `gina`, ketik perintah:
  `php -S localhost:8000 -t public`
  Lalu buka browser ke alamat:
  `http://localhost:8000`

### 1.2 Persiapan Database (Hanya Dilakukan Sekali di Awal Pemasangan)

Jika aplikasi baru dipasang di komputer baru:
1. Buat database kosong di MySQL bernama **`simkel_banjarmasin`**.
2. Impor file **`database/schema.sql`** terlebih dahulu untuk membuat semua tabel.
3. Impor file **`database/seeder.sql`** untuk mengisi data awal (12 Kelurahan, RT 015 / RW 002 Kelayan Timur, 4 akun login, 32 jenis layanan, 28 jenis kriminalitas, serta data awal warga).
4. Jika MySQL di komputer memakai password (misalnya `root`), pastikan password tersebut sudah diisikan di file **`app/Config/Database.php`** pada baris `DEFAULT_PASS`.

---

## Bab 2 — Mengenal 4 Peran Pengguna (Siapa Mengerjakan Apa?)

Agar data warga tetap rapi dan aman, setiap pengguna hanya melihat wilayah kerjanya masing-masing. Pembagian tugasnya dibuat persis seperti struktur pemerintahan di lapangan:

| Peran (Role) | Lingkup Wilayah yang Terlihat | Tugas Utama di Aplikasi |
|---|---|---|
| **Ketua RT** | Hanya **RT miliknya sendiri** | Mengisi & memperbarui data **KK, Penduduk, Mutasi, Warga Miskin, Retribusi Sampah, Fasilitas & UMKM RT**, mengisi data **Keamanan (Kriminalitas)**, lalu **mengirim Blangko Laporan Bulanan RT** ke Kelurahan. |
| **Ketua RW** | Seluruh **RT di bawah RW miliknya** | **Memantau (melihat)** data kependudukan, mutasi, potensi wilayah, serta memantau **Status Setoran Laporan** dari RT-RT di wilayah RW-nya. *(Mode baca/pantau, tidak mengubah data RT).* |
| **Operator Kelurahan** | Seluruh **RW & RT di Kelurahannya** | Mengelola **Pelayanan Surat & Cetak PDF**, **Data Aparat (ASN/PTT)**, **Rekap Kehadiran**, **Kegiatan Kelurahan**, **Kelembagaan & Sarpras Kantor**, serta **memverifikasi (Setujui / Kembalikan Revisi)** laporan RT yang masuk dan mengunduh **Rekapitulasi Kelurahan**. |
| **Admin Kecamatan** | Seluruh **12 Kelurahan** di Banjarmasin Selatan | **Memantau** grafik dan data gabungan seluruh kecamatan, memfilter laporan per kelurahan, memantau kepatuhan **Status Setoran Laporan**, serta mengunduh **Excel Rekapitulasi Kecamatan/Kelurahan**. *(Mode pantau/read-only).* |

### Daftar Akun Awal yang Siap Digunakan

Untuk mencoba atau mulai menggunakan sistem dengan data awal, gunakan akun berikut (**password untuk semua akun sama: `password123`**):

| Peran | Username | Password | Wilayah |
|---|---|---|---|
| **Admin Kecamatan** | `admin_kec` | `password123` | Kecamatan Banjarmasin Selatan |
| **Operator Kelurahan** | `op_kelayantimur` | `password123` | Kelurahan Kelayan Timur |
| **Ketua RW** | `rw002_kt` | `password123` | RW 002 • Kel. Kelayan Timur |
| **Ketua RT** | `rt015_kt` | `password123` | RT 015 / RW 002 • Kel. Kelayan Timur |

> 💡 **Tips Penting:** Perhatikan huruf besar dan huruf kecil saat mengetik username dan password. Semua huruf pada akun di atas menggunakan **huruf kecil semua**.

---

## Bab 3 — Cara Masuk (Login), Mengenal Tampilan Layar, & Keluar (Logout)

### 3.1 Cara Masuk (Login)

1. Buka alamat aplikasi SIMKEL di browser. Bapak/Ibu akan otomatis diarahkan ke halaman **Masuk (Login)** berwarna biru.
2. Pada kotak **Username**, ketik nama pengguna Bapak/Ibu (contoh: `rt015_kt`).
3. Pada kotak **Password**, ketik kata sandi (`password123`).
   - 💡 **Tips untuk Bapak/Ibu:** Di sebelah kanan kotak Password ada **ikon gambar mata**. Klik ikon mata tersebut bila ingin melihat huruf password yang sedang diketik, agar yakin tidak salah ketik atau tidak tertekan tombol *Caps Lock*.
4. Klik tombol biru **Masuk ke Sistem**.
5. Jika benar, layar akan berpindah ke halaman **Dashboard** dan muncul pesan hijau *"Selamat datang, ..."*.

> ⚠️ **Jika muncul kotak merah "Username atau password tidak sesuai":**
> Cek kembali ejaan username dan pastikan tombol *Caps Lock* di keyboard tidak menyala.
>
> ⚠️ **Jika muncul kotak merah "Gagal terhubung ke database simkel_banjarmasin":**
> Artinya program MySQL di komputer belum dinyalakan atau password MySQL di `app/Config/Database.php` belum cocok.

---

### 3.2 Mengenal 3 Bagian Utama Layar

Setelah berhasil masuk, tampilan SIMKEL selalu terdiri dari 3 bagian yang konsisten agar Bapak/Ibu tidak bingung berpindah halaman:

```text
+-----------------------------------------------------------------------+
| [☰] SIMKEL  Kecamatan Banjarmasin Selatan    [📍 Wilayah] [👤 Profil] | <-- 1. Baris Atas
+------------------+----------------------------------------------------+
| Lingkup Kerja    |                                                    |
| RT 015 / RW 002  |   HALAMAN UTAMA (Dashboard / Tabel / Formulir)     |
|                  |                                                    |
| - Dashboard      |   - Kartu Ringkasan Angka (Total KK, Penduduk, dll)|
| - KK & Penduduk  |   - Grafik Demografi (Umur, Agama, Pendidikan)     |
| - Statistik      |   - Tabel Pencarian Data & Tombol Aksi             |
| - Mutasi         |                                                    |
| - ...            |                                                    |
|                  |                                                    |
| [Keluar Sistem]  |                                                    |
+------------------+----------------------------------------------------+
   2. Menu Kiri                     3. Area Kerja Utama
```

1. **Baris Atas (Header):**
   - Di kanan atas ada **wilayah kerja aktif** Bapak/Ibu dan **nama akun**.
   - Jika Bapak/Ibu membuka dari **HP atau layar kecil**, muncul tombol garis tiga **`☰`** di kiri atas untuk membuka dan menutup menu samping.
2. **Menu Samping Kiri (Sidebar):**
   - Menu ini **otomatis menyesuaikan peran Bapak/Ibu**. Menu yang bukan tugas Bapak/Ibu tidak akan muncul sehingga layar tetap bersih dan tidak membingungkan.
3. **Area Kerja Utama (Dashboard):**
   - Menampilkan kartu ringkasan angka (**Kelurahan, RW Aktif, RT Aktif, Kartu Keluarga, Penduduk Hidup, Laporan Bulanan**).
   - Menampilkan **Komposisi Gender & Pemilih Pemilu**, **Warga Miskin & Lingkungan**, **Mutasi Bulan Berjalan**, serta **3 Grafik Demografi** (Kelompok Umur, Agama, dan Pendidikan Terakhir).

---

### 3.3 Cara Keluar (Logout) dengan Aman

Setiap selesai bekerja—terutama jika memakai komputer bersama di kantor kelurahan atau warnet:
1. Klik tombol **Keluar Sistem** di bagian paling bawah menu kiri, **atau** klik nama profil di pojok kanan atas lalu pilih **Keluar (Logout)**.
2. Layar akan kembali ke halaman Login dengan pesan *"Anda telah berhasil keluar dari sistem."*

---

## Bab 4 — Panduan Lengkap untuk Ketua RT

Selamat bertugas, Bapak/Ibu Ketua RT! Berikut urutan kerja yang paling rapi dan mudah diikuti setiap bulan:

```text
Alur Kerja Bulanan Ketua RT:
[1. Data KK & Penduduk] -> [2. Catat Mutasi (jika ada)] -> [3. Warga Miskin & Sampah]
          |
          v
[4. Fasilitas & UMKM RT] -> [5. Buka Blangko RT & Isi Keamanan] -> [6. Klik "Kirim Laporan ke Kelurahan"]
```

---

### 4.1 Mengelola Kartu Keluarga (KK)

> ⚠️ **Aturan Penting:** Sebelum memasukkan nama warga baru ke dalam sistem, **Nomor Kartu Keluarga (KK)-nya harus ada lebih dulu**. Ibarat di dunia nyata, kita siapkan map KK-nya dulu baru memasukkan anggota keluarganya.

1. Klik menu **KK & Penduduk** di sebelah kiri.
2. Klik tab **Kartu Keluarga** di bagian atas tabel.
3. **Untuk menambah KK baru:**
   - Klik tombol **Tambah KK**.
   - Isi **Nomor KK** (16 digit angka tanpa spasi).
   - Kolom **Wilayah RT** sudah terkunci otomatis ke RT milik Bapak/Ibu.
   - Pilih **Status Domisili KK**:
     - `KK Setempat`: warga yang memang ber-KK di wilayah ini.
     - `Non-KK Setempat`: warga pendatang/kontrak yang KK aslinya dari daerah lain.
   - Isi **Alamat Lengkap** (contoh: `Jl. Kelayan B Gg. Amilin 1 RT 015`).
   - Centang kotak **Indikator Pengelolaan Sampah** jika keluarga tersebut:
     - *Memiliki Kompos*
     - *Memilah Sampah*
     - *Anggota Bank Sampah*
   - Klik tombol biru **Simpan Kartu Keluarga**.
4. **Untuk mengubah KK:** Klik tombol ikon **Pensil (Edit)** di baris KK tersebut, ubah datanya, lalu klik **Simpan Perubahan**.
5. **Untuk menghapus KK:** Klik tombol ikon **Tempat Sampah (Merah)**.
   > ⚠️ **Perhatian:** Menghapus KK akan **otomatis menghapus semua anggota penduduk di dalam KK tersebut**. Pastikan hanya menghapus KK yang memang salah input ganda.

---

### 4.2 Mengelola Data Penduduk

1. Klik menu **KK & Penduduk** (otomatis berada di tab **Data Penduduk**).
2. **Mencari warga dengan cepat:**
   - Gunakan kotak **Cari:** di kanan atas tabel. Ketik sebagian **Nama**, **NIK**, **Nomor KK**, atau **Pekerjaan** — tabel langsung menyaring seketika.
   - Bisa juga memakai **Filter Server-Side** di atas tabel untuk menyaring berdasarkan **Status Hidup** (`Hidup`, `Meninggal`, `Pindah`) atau **Jenis Kelamin** (`L` / `P`).
3. **Menambah Penduduk baru:**
   - Klik tombol biru **Tambah Penduduk**.
   - Pilih **Kartu Keluarga (KK)** tempat warga ini bernaung.
   - Isi **NIK** (harus unik, tidak boleh sama dengan warga lain), **Nama Lengkap**, **Jenis Kelamin**, dan **Tanggal Lahir**.
     > 💡 **Tips:** Usia warga dan pengelompokan umur (`0-4`, `5-9`, ..., `75+`) akan dihitung otomatis dari **Tanggal Lahir**.
   - Pilih **Kewarganegaraan** (`WNI` / `WNA`), **Agama**, **Pendidikan Terakhir**, **Pekerjaan** (bisa pilih dari saran atau ketik sendiri), dan **Status Perkawinan**.
   - Isi **No. HP / WhatsApp** bila ada (opsional).
   - Centang **Terdaftar sebagai Pemilih dalam Pemilu** jika warga tersebut memenuhi syarat pemilih (untuk rekap Sheet 5 poin i).
   - Klik **Simpan Penduduk**.
4. **Melihat Detail, Mengedit, atau Menghapus:**
   - Klik nama warga atau ikon **Mata** untuk melihat profil lengkap, anggota keluarga dalam 1 KK yang sama, serta riwayat mutasinya.
   - Klik ikon **Pensil** untuk memperbaiki data (misalnya ada perubahan pendidikan atau pekerjaan).
   - Klik ikon **Tempat Sampah** untuk menghapus data yang salah entri.

---

### 4.3 Melihat Statistik Demografi Otomatis

1. Klik menu **Statistik Demografi** di sebelah kiri.
2. Bapak/Ibu akan langsung melihat angka rekap otomatis dari seluruh warga berstatus **Hidup** di RT Bapak/Ibu:
   - Piramida/Grafik **Kelompok Umur (`0-4` s/d `75+` tahun)** dan tabel L/P lengkap.
   - Tabel **Pendidikan Terakhir**, **Agama**, **Status Perkawinan**, dan **Pekerjaan**.
   - Ringkasan **Total Pemilih Pemilu** dan **WNI/WNA**.
3. Bapak/Ibu tidak perlu mengetik angka rekap ini secara manual—setiap kali ada warga ditambah/diubah, statistik ini otomatis ikut berubah.

---

### 4.4 Mencatat Mutasi Penduduk (Lahir, Mati, Datang, Pindah, Nikah/Talaq/Rujuk/Cerai)

Jika di bulan berjalan ada warga yang **melahirkan, meninggal dunia, pindah keluar, pendatang baru, atau peristiwa nikah/cerai**:

1. Klik menu **Mutasi Penduduk**.
2. Di bagian atas tersedia **Filter Bulan & Tahun** serta **Rekap Mutasi Penduduk Otomatis** (Penduduk Awal Bulan, `+ Lahir`, `- Mati`, `+ Datang`, `- Pindah`, Penduduk Akhir Bulan, serta Nikah/Talaq/Rujuk/Cerai).
3. **Untuk mencatat mutasi baru:**
   - Klik tombol **Catat Mutasi Baru**.
   - Pilih **Penduduk** yang mengalami peristiwa.
     > 💡 *Catatan:* Jika ada bayi baru lahir atau pendatang baru, masukkan dulu biodatanya di menu **KK & Penduduk** (ke dalam KK keluarganya), lalu catat peristiwa **Kelahiran / Pendatang Masuk** di sini agar tercatat sebagai mutasi bulan tersebut.
   - Pilih **Jenis Mutasi**:
     - `Kelahiran` (`lahir`)
     - `Kematian` (`mati`) → **otomatis mengubah status warga menjadi `Meninggal`** sehingga tidak lagi dihitung sebagai penduduk hidup!
     - `Pendatang Masuk` (`datang`)
     - `Pindah Keluar` (`pindah`) → **otomatis mengubah status warga menjadi `Pindah`**.
     - `Nikah`, `Talaq`, `Rujuk`, atau `Cerai`.
   - Pilih **Tanggal Peristiwa** dan isi **Keterangan** (misalnya alamat tujuan pindah).
   - Klik **Simpan Mutasi**.
4. Jika salah mencatat mutasi `Mati` atau `Pindah`, cukup klik tombol **Hapus (Tempat Sampah)** di daftar peristiwa mutasi—status hidup warga tersebut akan otomatis dipulihkan kembali menjadi `Hidup`.

---

### 4.5 Mendata Warga Miskin (Kurang Mampu)

1. Klik menu **Warga Miskin**.
2. Klik **Tambah Warga Miskin**.
3. Pilih nama warga dari daftar **Penduduk**, isi **Tahun Pendataan**, **Status Bantuan** (contoh: `PKH`, `BPNT`, `Terdaftar DTKS/Usulan`), dan **Keterangan Kondisi**.
4. Klik **Simpan**.
5. Gunakan ikon **Pensil** untuk memperbarui status bantuan atau ikon **Tempat Sampah** untuk menghapus data.

---

### 4.6 Mendata Retribusi Angkut Sampah

1. Klik menu **Retribusi Sampah**.
2. Di bagian atas langsung tampil ringkasan jumlah KK berlangganan gerobak dan total iuran bulanan.
3. Klik **Tambah Data Retribusi**:
   - Pilih **Kartu Keluarga** (sistem hanya menampilkan KK yang belum didata di retribusi sampah agar tidak ganda).
   - Centang **Berlangganan Gerobak Sampah** jika ikut layanan gerobak.
   - Isi **Nama Petugas Gerobak** (contoh: `ACHMADI`) dan **Nominal Iuran Bulanan** (contoh: `5000` atau `10000`).
   - Klik **Simpan**.
4. Gunakan ikon **Pensil** bila keluarga berhenti/mulai berlangganan atau ada perubahan iuran.

---

### 4.7 Mendata Fasilitas Wilayah & UMKM / Warung di RT

1. **Fasilitas Wilayah (`/potensi/fasilitas`):**
   - Catat sekolah (PAUD, TK, SD, dll.), sarana kesehatan (Posyandu, Puskesmas), tempat ibadah (Langgar, Mesjid), BPK/Damkar, dan fasilitas umum di wilayah RT.
   - Klik **Tambah Fasilitas**, pilih **Kategori**, ketik **Sub-Kategori**, **Nama Fasilitas**, dan **Alamat**, lalu **Simpan**.
2. **UMKM & Industri (`/potensi/umkm`):**
   - Catat toko kelontong, warung makan, bengkel, ruko, atau industri rumah tangga di wilayah RT.
   - Klik **Tambah Pelaku Usaha**, pilih **Skala Usaha** (`UMKM / Mikro Kecil` atau `Industri`), isi **Jenis Usaha**, **Nama Usaha**, **Alamat**, **Perkiraan Modal (Rp)**, dan **Jumlah Karyawan**, lalu **Simpan**.

---

### 4.8 Mengisi, Mencetak, Export Excel, & Mengirim Blangko Laporan Bulanan RT

Ini adalah puncak pekerjaan bulanan Ketua RT:

1. Klik menu **Blangko Laporan RT** di sebelah kiri.
2. Pilih **Bulan** dan **Tahun** laporan yang ingin disiapkan (lalu klik **Muat Blangko**).
3. Periksa seluruh 6 bagian blangko yang sudah terisi otomatis oleh sistem:
   - **Bagian 1:** Demografi Umur (0 s/d 75+), Pendidikan, Agama, Status Perkawinan.
   - **Bagian 2:** Mutasi Penduduk & Nikah/Talaq/Rujuk/Cerai.
   - **Bagian 3:** Data Angkut & Retribusi Sampah serta indikator Kompos/Pilah/Bank Sampah.
   - **Bagian 4:** **Laporan Gangguan Keamanan & Kriminalitas (28 Jenis)** — Bapak/Ibu cukup mengisi angka `Dilaporkan` dan `Diselesaikan` pada jenis kejadian yang terjadi bulan tersebut (bila aman/tidak ada kejadian, biarkan `0`), lalu klik **Simpan Data Kriminalitas**.
   - **Bagian 5:** Potensi Wilayah, Pemilih Pemilu, Total Rumah, Fasilitas, dan UMKM RT.
   - **Bagian 6:** Daftar Warga Miskin RT.
4. **Jika ingin mencetak atau menyimpan file Excel untuk arsip RT:**
   - Klik **Cetak Blangko** untuk mencetak langsung lewat printer (menu samping otomatis disembunyikan agar hasil cetakan rapi).
   - Klik **Export Excel (.xlsx)** untuk mengunduh workbook Excel **6 sheet** sesuai format blangko.
5. **Jika semua data sudah yakin benar, kirim ke Kelurahan:**
   - Klik tombol biru **Kirim Laporan ke Kelurahan**.
   - Isi catatan pengiriman jika perlu (default: `Dikirim melalui sistem SIMKEL`), lalu klik **Ya, Kirim Sekarang**.
   - Status laporan berubah menjadi **Menunggu Verifikasi**. Selama menunggu verifikasi atau setelah **Disetujui**, data kriminalitas dan pengiriman dikunci agar tidak berubah mendadak.
6. **Bagaimana jika Operator Kelurahan mengembalikan dengan status "Perlu Revisi"?**
   - Di bagian atas Blangko akan muncul kotak kuning berisi **catatan perbaikan dari Kelurahan**.
   - Kunci edit otomatis terbuka kembali. Bapak/Ibu tinggal memperbaiki data yang diminta (warga, kriminalitas, dll.), lalu klik kembali **Kirim Laporan ke Kelurahan**.

---

## Bab 5 — Panduan Lengkap untuk Ketua RW

Bapak/Ibu **Ketua RW** berperan sebagai pengawas dan koordinator untuk seluruh RT di dalam wilayah RW miliknya (misalnya **RW 002 Kelayan Timur**). Akun Ketua RW menggunakan **mode pantau (read-only)** sehingga aman dari risiko terhapusnya data milik RT secara tidak sengaja.

Berikut menu yang bisa digunakan Ketua RW:

1. **Dashboard:**
   - Melihat total KK, total penduduk hidup, komposisi gender, warga miskin, mutasi bulan berjalan, dan grafik demografi khusus gabungan RT-RT di bawah RW Bapak/Ibu.
2. **KK & Penduduk, Statistik Demografi, Mutasi Penduduk, Warga Miskin, Retribusi Sampah, Fasilitas, UMKM:**
   - Klik menu mana saja untuk melihat daftar data lengkap di wilayah RW, menggunakan kotak pencarian **Cari:**, atau melihat detail satu warga.
3. **Blangko Laporan RT (`/laporan/blangko-rt`):**
   - Jika RW membawahi beberapa RT, Bapak/Ibu bisa memilih **Pilih RT** di filter atas, menentukan **Bulan & Tahun**, melihat isi blangko RT tersebut, mencetak, atau mengunduh **Export Excel (.xlsx)**.
4. **Status Setoran Laporan (`/laporan/status-setoran`):**
   - Memantau RT mana saja yang statusnya masih **Belum Dibuat**, **Draft**, **Menunggu Verifikasi**, **Perlu Revisi**, atau sudah **Disetujui** oleh Kelurahan pada bulan berjalan.

---

## Bab 6 — Panduan Lengkap untuk Operator Kelurahan

Bapak/Ibu **Operator Kelurahan** bertanggung jawab atas pelayanan masyarakat di kantor kelurahan, administrasi kepegawaian, potensi tingkat kelurahan, serta memeriksa laporan bulanan dari seluruh RT di kelurahannya.

```text
Alur Kerja Rutin Operator Kelurahan:
- Harian   : Catat Pelayanan Surat & Cetak / Unduh PDF untuk warga
- Mingguan : Catat Kegiatan Kelurahan & perbarui Fasilitas/Lembaga/Sarpras
- Bulanan  : 1) Isi Rekap Kehadiran ASN & PTT (JHK, JH, TK, I, S, DL, CT)
             2) Verifikasi Laporan RT masuk (Setujui atau Kembalikan Revisi)
             3) Buka & Export Excel Rekapitulasi Kelurahan
```

---

### 6.1 Pelayanan Administrasi & Pertanahan (Cetak & Unduh PDF Surat)

1. Klik menu **Pelayanan Surat** di sebelah kiri.
2. Di halaman utama terdapat:
   - Ringkasan jumlah transaksi (Total, Selesai, Dalam Proses, Layanan Pertanahan).
   - Filter berdasarkan **Bulan, Tahun, Kategori** (`Kependudukan`, `Pertanahan`, `Perizinan`, `Umum`), dan **Status**.
   - Tab **Daftar Transaksi** dan Tab **Rekap 32 Jenis Layanan** (terhitung otomatis).
3. **Untuk mencatat layanan surat baru:**
   - Klik tombol biru **Catat Pelayanan Baru**.
   - Pilih **Jenis Layanan / Surat** (tersedia 32 jenis layanan standar kelurahan, mulai dari Surat Ket. Kelahiran, SKTM, SKCK, hingga Sporadik dan Sengketa Tanah).
   - Pada kolom **Tautkan Penduduk Terdaftar**:
     - Jika pemohon adalah warga kelurahan sendiri, pilih namanya dari daftar → **Nama Pemohon** dan **Wilayah RT** akan terisi otomatis (dan saat dicetak, NIK, No. KK, pekerjaan, serta alamatnya ikut terisi otomatis di surat!).
     - Jika pemohon warga luar, biarkan pilihan `-- Pemohon Luar / Input Manual --` lalu ketik **Nama Pemohon** secara manual.
   - Kolom **Nomor Surat**: boleh dikosongkan agar sistem membuatkan nomor urut otomatis (format: `SRV-003/001/KT/XII/2026`), atau ketik manual sesuai buku agenda surat kelurahan.
   - Pilih **Tanggal Pengajuan**, **Status Pengajuan** (`Proses` / `Selesai` / `Ditolak`), dan isi **Keperluan / Keterangan Tambahan**.
   - Klik **Simpan Transaksi**.
4. **Untuk mencetak atau mengunduh PDF surat resmi:**
   - Pada baris transaksi di tabel, klik tombol ikon **Printer** untuk membuka halaman preview surat berkop Pemerintah Kota Banjarmasin, lalu klik **Cetak Surat**.
   - Atau klik ikon **PDF merah** untuk langsung membuka/mengunduh file **PDF ukuran A4** (yang dibuat oleh Dompdf lengkap dengan kop surat dan tanda tangan Lurah).

---

### 6.2 Mengelola Data Aparat Kelurahan (ASN & PTT)

1. Klik menu **Data Aparat (ASN/PTT)**.
2. Ringkasan di atas langsung menampilkan jumlah **Pegawai Aktif, ASN Aktif, PTT/Honorer Aktif, dan Non-Aktif**.
3. Klik **Tambah Pegawai** untuk mendaftarkan aparat baru:
   - Isi **Nama Pegawai** dan **NIP** (boleh dikosongkan untuk PTT).
   - Pilih **Jabatan** (`Lurah`, `Sekretaris Lurah`, `Kasi Pemkes`, `Kasi Ekobang`, `Kasi Trantib`, `Staf`, `TK`, `Pramubakti`, `Keamanan`) dan **Status** (`ASN` atau `PTT`).
   - Pastikan kotak **Pegawai Aktif** tercentang agar nama pegawai muncul pada lembar absensi bulanan.
   - Klik **Simpan**.
4. Gunakan ikon **Pensil** untuk memperbarui jabatan/status atau menonaktifkan pegawai yang mutasi/pensiun.

---

### 6.3 Mengisi Rekap Kehadiran Bulanan (ASN & PTT)

1. Klik menu **Rekap Kehadiran** (atau tombol **Rekap Kehadiran** di halaman Data Aparat).
2. Pilih **Bulan**, **Tahun**, dan (bila perlu) filter **Status** (`ASN` / `PTT`), lalu klik **Tampilkan**.
3. Isi angka kehadiran langsung pada tabel untuk setiap pegawai:
   - **JHK:** Jumlah Hari Kerja dalam bulan tersebut (default: `22`).
   - **JH:** Jumlah Hadir.
   - **TK:** Tanpa Kabar / Alpa.
   - **Izin:** Jumlah hari Izin (`I`).
   - **Sakit:** Jumlah hari Sakit (`S`).
   - **DL:** Dinas Luar.
   - **CT:** Cuti Tahunan / Cuti.
   - 💡 Kolom **`% Hadir`** di ujung kanan langsung menghitung persentase secara otomatis saat angka **JHK** atau **JH** diketik!
4. Setelah seluruh baris diisi, klik satu tombol **Simpan Rekap Kehadiran Bulan Ini** di bagian bawah tabel. Semua data pegawai tersimpan sekaligus.

---

### 6.4 Mencatat Kegiatan Kelurahan

1. Klik menu **Kegiatan Kelurahan**.
2. Klik **Tambah Kegiatan**, isi **Nama Kegiatan**, **Tanggal Kegiatan**, **Lokasi**, dan **Keterangan**, lalu klik **Simpan**.
3. Seluruh kegiatan pada bulan & tahun tertentu akan otomatis masuk ke halaman **Rekapitulasi Kelurahan**.

---

### 6.5 Mengelola Kelembagaan/Parpol & Sarpras Kantor

1. **Kelembagaan & Parpol (`/potensi/lembaga`):**
   - Catat organisasi tingkat kelurahan berdasarkan kategori **PKK** (Pokja I–IV), **Lembaga Kemasyarakatan** (LPMK, Karang Taruna, dll.), dan **Partai Politik (Parpol)** beserta jumlah pengurus/anggotanya.
2. **Sarpras Kantor (`/potensi/sarpras`):**
   - Catat inventaris barang kantor kelurahan (meja, kursi, komputer, printer, dll.) beserta jumlah unit yang kondisinya **Baik**, **Kurang Baik**, dan **Rusak** per tahun pendataan.

---

### 6.6 Memeriksa & Memverifikasi Laporan Bulanan RT

Setiap awal bulan setelah Ketua RT mengirimkan laporannya:

1. Klik menu **Status Setoran Laporan**.
2. Pilih **Bulan** dan **Tahun** laporan, lalu klik **Tampilkan**.
3. Perhatikan kartu status di atas:
   - **Disetujui** (Hijau): sudah diverifikasi dan diterima.
   - **Dikirim / Menunggu Verifikasi** (Biru): sudah dikirim oleh Ketua RT dan menunggu pemeriksaan Kelurahan.
   - **Perlu Revisi** (Kuning): dikembalikan ke Ketua RT untuk diperbaiki.
   - **Draft** (Abu-abu): baru dibuat RT, belum dikirim.
   - **Belum Dibuat** (Merah): RT belum membuka/mengisi laporan periode tersebut.
4. **Langkah Verifikasi:**
   - Pada baris RT yang berstatus **Menunggu Verifikasi**, klik tombol **Blangko** untuk memeriksa isi angkanya terlebih dahulu (atau klik ikon **Excel** untuk mengunduhnya).
   - Jika sudah sesuai, klik tombol **Verifikasi** (baik langsung dari tabel Status Setoran maupun dari dalam halaman Blangko RT):
     - Pilih **Setujui Laporan (Disetujui)** jika semua data benar → tanggal diterima otomatis tercatat hari ini.
     - Atau pilih **Kembalikan untuk Revisi** jika ada kekeliruan, lalu tuliskan **Catatan** yang jelas (contoh: *"Mohon lengkapi data Warga Miskin atau cek ulang jumlah mutasi pindah"*) → Ketua RT bisa mengedit dan mengirim ulang.

---

### 6.7 Melihat & Export Excel Rekapitulasi Kelurahan

1. Klik menu **Rekapitulasi Kelurahan**.
2. Pilih **Bulan** dan **Tahun**, lalu klik **Tampilkan Rekap**.
3. Dalam satu halaman, sistem menggabungkan seluruh data kelurahan:
   - Ringkasan Eksekutif (KK/Penduduk, Pelayanan, Aparat, Setoran RT Disetujui).
   - Demografi & Agama, Mutasi Penduduk, Potensi Fasilitas/UMKM/Lembaga/Sarpras.
   - Status Setoran Laporan RT, Rekap 32 Layanan Pelayanan, Rekap Kehadiran ASN/PTT, Rekap Kriminalitas, dan Kegiatan Kelurahan.
4. Klik **Cetak Rekap** untuk mencetak laporan atau **Export Excel (.xlsx)** untuk mengunduh workbook Excel gabungan **6 sheet** siap kirim ke Kecamatan.

---

## Bab 7 — Panduan Lengkap untuk Admin Kecamatan

Bapak/Ibu **Admin Kecamatan** bertugas memantau kondisi seluruh **12 Kelurahan** di Kecamatan Banjarmasin Selatan. Akun ini memiliki akses **pantau menyeluruh (read-only)** ke semua kelurahan, RW, dan RT.

1. **Dashboard Kecamatan:**
   - Menampilkan total gabungan seluruh 12 kelurahan, jumlah RW/RT aktif, total KK, penduduk hidup, grafik demografi kecamatan, serta mutasi bulan berjalan.
2. **Memantau Kepatuhan Laporan Bulanan (`/laporan/status-setoran`):**
   - Di filter atas tersedia dropdown **Kelurahan**. Pilih `-- Semua Kelurahan --` untuk melihat rekap seluruh RT se-kecamatan, atau pilih satu kelurahan tertentu (misalnya `KELAYAN TIMUR`) untuk mengecek status pengiriman laporan di kelurahan tersebut.
3. **Rekapitulasi Gabungan & Per Kelurahan (`/laporan/rekap-kelurahan`):**
   - Pilih `-- Gabungan 12 Kelurahan (Kecamatan) --` untuk melihat angka gabungan se-kecamatan, atau pilih salah satu kelurahan untuk melihat rekap khusus kelurahan tersebut.
   - Klik **Export Excel (.xlsx)** untuk mengunduh laporan gabungan kecamatan/kelurahan dalam format Excel 6 sheet.
4. **Inspeksi Data Mendalam:**
   - Admin Kecamatan juga dapat membuka **KK & Penduduk**, **Statistik Demografi**, **Mutasi**, **Warga Miskin**, **Retribusi Sampah**, **Pelayanan Surat** (termasuk cetak/unduh PDF), **Data Aparat & Rekap Kehadiran**, **Kegiatan Kelurahan**, **Potensi Wilayah**, serta **Blangko Laporan RT** untuk mengecek detail data hingga tingkat RT.

---

## Bab 8 — Panduan Praktis Mengisi CRUD (Kolom per Kolom & Contoh Isian Nyata)

Di aplikasi SIMKEL, istilah **CRUD** cukup diingat sebagai **4 tombol utama** ini:

- **C — Tambah (*Create*):** Tombol biru **Tambah ...** atau **Catat ...** di kanan atas halaman.
- **R — Lihat & Cari (*Read*):** Kotak **Filter** di atas tabel, kotak **Cari:** di kanan atas tabel, dan tombol ikon **Mata** untuk melihat detail lengkap.
- **U — Ubah (*Update*):** Tombol ikon **Pensil** di baris data yang ingin diperbaiki.
- **D — Hapus (*Delete*):** Tombol ikon **Tempat Sampah (Merah)** di baris data, lalu klik **OK** saat muncul kotak konfirmasi.

---

### 8.1 Aturan Emas Urutan Pengisian Data

Supaya Bapak/Ibu tidak menemukan pilihan kosong saat mengisi formulir, ikuti urutan berikut:

1. **Isi Kartu Keluarga (KK) terlebih dahulu** — karena setiap penduduk wajib terhubung ke satu Nomor KK.
2. **Isi Data Penduduk** — pilih Nomor KK yang sudah dibuat pada langkah 1.
3. **Setelah KK dan Penduduk tersedia**, barulah dapat mengisi:
   - **Mutasi Penduduk** (memilih nama dari Data Penduduk)
   - **Warga Miskin** (memilih nama dari Data Penduduk)
   - **Retribusi Sampah** (memilih Nomor KK dari Kartu Keluarga)
   - **Pelayanan Surat** (opsional menautkan Data Penduduk agar isi surat terisi otomatis)
4. **Modul yang berdiri sendiri (boleh diisi kapan saja):**
   - **Fasilitas Wilayah**, **UMKM & Industri**, **Data Aparat (ASN/PTT)**, **Kegiatan Kelurahan**, **Kelembagaan & Parpol**, serta **Sarpras Kantor**.
   - **Rekap Kehadiran** diisi setelah **Data Aparat** tersedia.

---

### 8.2 Contoh Pengisian Kolom per Kolom Setiap Formulir

#### A. Tambah / Edit Kartu Keluarga (`/penduduk?tab=kk` → Tambah KK)

| Kolom | Wajib? | Contoh Isian | Keterangan / Aturan |
|---|---|---|---|
| **Nomor KK** | Ya | `6371010101000120` | 16 digit angka tanpa spasi, tidak boleh sama dengan KK lain. |
| **Wilayah RT** | Ya | `RT 015 / RW 002` | Terkunci otomatis jika login sebagai Ketua RT. |
| **Status Domisili KK** | Ya | `KK Setempat` | Pilih `Non-KK Setempat` jika warga pendatang/kontrak ber-KK luar. |
| **Alamat Lengkap** | Ya | `Jl. Kelayan B Gg. Amilin 1 RT 015` | Alamat tempat tinggal keluarga. |
| **Indikator Sampah** | Tidak | Centang sesuai kondisi | `Memiliki Kompos`, `Memilah Sampah`, `Anggota Bank Sampah`. |

#### B. Tambah / Edit Penduduk (`/penduduk` → Tambah Penduduk)

| Kolom | Wajib? | Contoh Isian | Keterangan / Aturan |
|---|---|---|---|
| **Kartu Keluarga (KK)** | Ya | Pilih dari daftar | Harus sudah dibuat pada langkah A. |
| **NIK (16 Digit)** | Ya | `6371011505850001` | Tidak boleh sama dengan NIK penduduk lain. |
| **Nama Lengkap** | Ya | `AHMAD FAUZI` | Sesuai KTP / KK. |
| **Jenis Kelamin** | Ya | `Laki-laki (L)` | Dipakai otomatis untuk rekap L/P. |
| **Tanggal Lahir** | Ya | `1985-05-15` | Umur & kelompok umur (`0-4` s/d `75+`) dihitung otomatis dari kolom ini. |
| **Kewarganegaraan** | Ya | `WNI` | Pilih `WNI` atau `WNA`. |
| **Agama** | Ya | `Islam` | Pilih dari 7 pilihan standar sistem. |
| **Pendidikan Terakhir** | Ya | `SLTA Umum/SMU` | Pilih dari 12 tingkat pendidikan standar blangko. |
| **Pekerjaan** | Ya | `Wiraswasta` | Bisa pilih dari daftar saran atau ketik manual. |
| **Status Perkawinan** | Ya | `Kawin Tercatat` | `Belum Kawin`, `Kawin Tercatat`, `Kawin Tidak Tercatat`, `Cerai Hidup`, `Cerai Mati`. |
| **Status Kependudukan** | Ya | `Hidup` | Hanya status `Hidup` yang dihitung pada statistik demografi. |
| **No. HP / WhatsApp** | Tidak | `081234567890` | Opsional. |
| **Pemilih Pemilu** | Tidak | Centang bila memenuhi syarat | Masuk hitungan Sheet 5 poin i. |

#### C. Catat Mutasi Penduduk (`/mutasi` → Catat Mutasi Baru)

| Kolom | Wajib? | Contoh Isian | Keterangan / Aturan |
|---|---|---|---|
| **Penduduk** | Ya | Pilih dari daftar warga | Untuk bayi lahir / pendatang, input dulu biodatanya di **KK & Penduduk**. |
| **Jenis Mutasi** | Ya | `Pindah Keluar` | `Mati` & `Pindah` otomatis mengubah status penduduk menjadi `Meninggal` / `Pindah`. |
| **Tanggal Peristiwa** | Ya | `2026-12-10` | Menentukan masuk ke rekap bulan & tahun mana. |
| **Keterangan** | Tidak | `Pindah ke Kel. Murung Raya` | Catatan tambahan peristiwa. |

#### D. Warga Miskin & Retribusi Sampah

- **Warga Miskin (`/penduduk/warga-miskin` → Tambah Warga Miskin):**
  - **Pilih Penduduk** (wajib) → **Tahun Pendataan** (`2026`, wajib) → **Status Bantuan** (`PKH` / `BPNT` / `Terdaftar DTKS`, opsional) → **Keterangan Kondisi** (`Pekerja harian tidak tetap`, opsional) → **Simpan**.
- **Retribusi Sampah (`/penduduk/retribusi-sampah` → Tambah Data Retribusi):**
  - **Pilih Kartu Keluarga** (wajib, hanya KK yang belum terdata) → centang **Berlangganan Gerobak Sampah** → **Nama Petugas Gerobak** (`ACHMADI`) → **Nominal Iuran Bulanan** (`5000` atau `10000`) → **Simpan**.

#### E. Pelayanan Administrasi Surat (`/pelayanan` → Catat Pelayanan Baru)

| Kolom | Wajib? | Contoh Isian | Keterangan / Aturan |
|---|---|---|---|
| **Jenis Layanan / Surat** | Ya | `[SRV-003] SKTM` | Tersedia 32 jenis layanan standar kelurahan. |
| **Tautkan Penduduk Terdaftar** | Tidak | Pilih warga atau biarkan kosong | Jika dipilih, **Nama Pemohon** & **RT** otomatis terisi. |
| **Nama Pemohon** | Ya | `ARBAINAH` | Terisi otomatis atau ketik manual untuk warga luar. |
| **Wilayah RT Pemohon** | Tidak | `RT 015 / RW 002` | Opsional untuk warga luar. |
| **Nomor Surat** | Tidak | Kosongkan atau isi manual | Jika dikosongkan, sistem membuat nomor otomatis (`SRV-003/001/KT/XII/2026`). |
| **Tanggal Pengajuan** | Ya | `2026-12-14` | Tanggal surat dibuat. |
| **Status Pengajuan** | Ya | `Selesai` | `Proses`, `Selesai`, atau `Ditolak`. |
| **Keperluan / Keterangan** | Tidak | `Persyaratan pengajuan KIP` | Ditampilkan langsung pada surat cetak & PDF. |

#### F. Aparat, Rekap Kehadiran, Kegiatan, Fasilitas, UMKM, Lembaga, & Sarpras

- **Data Aparat (`/pegawai`):** Isi **Nama Pegawai** (wajib), **NIP** (opsional untuk PTT), **Jabatan**, **Status** (`ASN`/`PTT`), centang **Pegawai Aktif**.
- **Rekap Kehadiran (`/pegawai/absensi`):** Pilih **Bulan & Tahun**, ketik angka **JHK, JH, TK, Izin, Sakit, DL, CT** langsung di baris tiap pegawai, lalu klik **Simpan Rekap Kehadiran Bulan Ini** (tersimpan sekaligus dalam satu klik).
- **Kegiatan Kelurahan (`/kegiatan`):** Isi **Nama Kegiatan** (wajib), **Tanggal Kegiatan** (wajib), **Lokasi**, dan **Keterangan**.
- **Fasilitas Wilayah (`/potensi/fasilitas`):** Pilih **Kategori** (`Pendidikan`, `Kesehatan`, `Rumah Ibadah`, `BPK/Damkar`, `Fasilitas Umum`), isi **Sub-Kategori** (`TK`, `SD`, `Langgar`, dll.), **Nama Fasilitas**, **RT** (opsional untuk Operator Kelurahan), dan **Alamat**.
- **UMKM & Industri (`/potensi/umkm`):** Pilih **Skala Usaha** (`UMKM / Mikro Kecil` atau `Industri`), isi **Jenis Usaha** (`Warung`, `Toko`, `Bengkel`), **Nama Usaha**, **Alamat**, **Perkiraan Modal (Rp)**, dan **Jumlah Karyawan**.
- **Kelembagaan & Parpol (`/potensi/lembaga`):** Pilih **Kategori** (`PKK`, `Lembaga Kemasyarakatan`, `Partai Politik`), isi **Nama Lembaga**, **Jumlah Pengurus/Anggota**, dan **Keterangan**.
- **Sarpras Kantor (`/potensi/sarpras`):** Isi **Nama Barang**, jumlah kondisi **Baik**, **Kurang Baik**, **Rusak**, serta **Tahun Pendataan**.

---

### 8.3 Ringkasan Hak Akses CRUD per Peran

| Modul | Ketua RT | Operator Kelurahan | Ketua RW | Admin Kecamatan |
|---|---|---|---|---|
| **KK, Penduduk, Mutasi, Warga Miskin, Sampah, Fasilitas, UMKM** | Tambah / Ubah / Hapus (RT sendiri) | Tambah / Ubah / Hapus (se-Kelurahan) | Hanya Lihat | Hanya Lihat |
| **Pelayanan Surat, Aparat, Absensi, Kegiatan, Lembaga, Sarpras** | Tidak Ada Akses (`403`) | Tambah / Ubah / Hapus (Kelurahannya) | Tidak Ada Akses (`403`) | Hanya Lihat |
| **Blangko RT (Kriminalitas & Kirim) / Verifikasi** | Isi Kriminalitas & Kirim | Verifikasi (`Setujui` / `Revisi`) | Hanya Lihat | Hanya Lihat |

---

## Bab 9 — Tanya Jawab & Solusi Masalah Sehari-hari (FAQ)

### 1. Kenapa muncul pesan *"Gagal terhubung ke database simkel_banjarmasin"* saat login?
- **Penyebab:** Layanan MySQL belum menyala, database belum dibuat, atau password MySQL di komputer berbeda dengan yang tertulis di aplikasi.
- **Solusi:** Pastikan MySQL aktif, database `simkel_banjarmasin` sudah diimpor, dan cek `DEFAULT_HOST`, `DEFAULT_PORT`, `DEFAULT_USER`, `DEFAULT_PASS` di file `app/Config/Database.php`.

### 2. Saya yakin password benar (`password123`), tapi tetap ditolak sistem?
- **Solusi:** Klik **ikon gambar mata** di sebelah kanan kotak password saat mengetik untuk memastikan huruf tidak berubah menjadi huruf kapital karena tombol **Caps Lock** menyala, dan pastikan tidak ada spasi di belakang username.

### 3. Kenapa muncul halaman *"403 — Akses Ditolak"*?
- **Penyebab:** Bapak/Ibu mencoba membuka menu atau tombol yang bukan wewenang peran Bapak/Ibu (contoh: akun **Ketua RT** membuka halaman **Pelayanan Surat Kelurahan**, atau akun **Admin Kecamatan** mencoba mengakses halaman tambah/edit data).
- **Solusi:** Klik tombol **Kembali ke Dashboard** dan gunakan menu yang tampil di menu samping kiri.

### 4. Kenapa saat mau "Tambah Penduduk", sistem menyuruh saya "Tambah KK" terlebih dahulu?
- **Penjelasan:** Setiap penduduk di database wajib terhubung ke satu **Kartu Keluarga (KK)** agar sistem bisa menghitung jumlah KK, kepala keluarga, dan indikator sampah rumah tangga dengan akurat. Buat KK-nya sekali saja di tab **Kartu Keluarga**, setelah itu semua anggota keluarga (suami, istri, anak) tinggal dimasukkan ke KK tersebut.

### 5. Saya Ketua RT, kenapa kotak input Kriminalitas & tombol "Kirim Laporan ke Kelurahan" tidak bisa diklik?
- **Penjelasan:** Laporan pada bulan/tahun tersebut berstatus **Menunggu Verifikasi (`dikirim`)** atau sudah **Disetujui (`disetujui`)**. Jika memang ada perbaikan yang perlu dilakukan setelah dikirim, minta **Operator Kelurahan** mengklik **Verifikasi → Kembalikan untuk Revisi**, maka laporan akan terbuka kembali untuk diedit.

### 6. Saat saya cetak Blangko RT atau Rekap Kelurahan lewat browser, apakah menu samping ikut tercetak?
- **Jawaban:** Tidak. Gunakan tombol **Cetak Blangko** atau **Cetak Rekap** (atau tekan `Ctrl + P`). Aplikasi sudah mengatur agar menu samping kiri, baris atas, dan tombol-tombol filter **hilang otomatis** saat dicetak ke kertas atau disimpan sebagai PDF.

---

## Lampiran — Kamus Singkatan & Istilah Sehari-hari

| Singkatan / Istilah | Kepanjangan / Arti Sederhana |
|---|---|
| **SIMKEL** | Sistem Informasi Potensi Wilayah & Pelayanan Kelurahan |
| **Perwali 85/2025** | Peraturan Wali Kota Banjarmasin Nomor 85 Tahun 2025 sebagai acuan format laporan bulanan RT & Kelurahan |
| **KK** | Kartu Keluarga |
| **NIK** | Nomor Induk Kependudukan (16 digit angka di KTP/KK) |
| **WNI / WNA** | Warga Negara Indonesia / Warga Negara Asing |
| **DTKS** | Data Terpadu Kesejahteraan Sosial (data acuan warga kurang mampu penerima bantuan) |
| **SKTM / SKCK** | Surat Keterangan Tidak Mampu / Surat Keterangan Catatan Kepolisian |
| **Sporadik** | Surat pernyataan penguasaan fisik bidang tanah (layanan pertanahan kelurahan) |
| **ASN / PTT** | Aparatur Sipil Negara (PNS/PPPK) / Pegawai Tidak Tetap (Honorer/TK/Pramubakti/Keamanan) |
| **JHK / JH** | Jumlah Hari Kerja (misal 22 hari sebulan) / Jumlah Hadir pegawai |
| **TK / I / S / DL / CT** | Tanpa Kabar (Alpa) / Izin / Sakit / Dinas Luar / Cuti |
| **PKK / LPMK** | Pemberdayaan Kesejahteraan Keluarga / Lembaga Pemberdayaan Masyarakat Kelurahan |
| **BPK / Damkar** | Barisan Pemadam Kebakaran |
| **`.xlsx`** | Format file Microsoft Excel yang bisa langsung dibuka dengan Excel atau LibreOffice Calc |
| **`.pdf`** | Format dokumen siap cetak yang tampilannya rapi dan tidak berubah-ubah saat dibuka di HP atau komputer lain |
| **RBAC** | *Role-Based Access Control* — sistem pengatur hak akses agar tiap peran (RT, RW, Kelurahan, Kecamatan) hanya mengakses data dan menu sesuai tugasnya |

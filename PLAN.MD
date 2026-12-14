# PROJECT SPECIFICATION: SISTEM INFORMASI POTENSI WILAYAH & PELAYANAN KELURAHAN (SIMKEL)

## 1. Tech Stack & Arsitektur
- **Backend:** Native PHP 8.2+ dengan arsitektur **MVC (Model-View-Controller)** murni (tanpa framework berat, menggunakan PSR-4 autoloading via Composer dan PDO Prepared Statements untuk keamanan SQL Injection).
- **Database:** MySQL / MariaDB (menggunakan skema 6 klaster tabel yang telah dirancang).
- **Frontend:** Bootstrap 5 + Chart.js (untuk grafik demografi) + DataTables (untuk pencarian data warga & surat).
- **Export Engine:** PhpSpreadsheet (untuk export laporan bulanan ke format Excel resmi sesuai Perwali Banjarmasin No. 85 Tahun 2025) & Dompdf (untuk cetak surat pelayanan).

## 2. Struktur Direktori PHP MVC
Bangun struktur folder sebagai berikut:
/app
  /Config       -> Database.php, App.php
  /Core         -> Router.php, Controller.php, Model.php, AuthMiddleware.php
  /Controllers  -> AuthController.php, DashboardController.php, PendudukController.php, MutasiController.php, PelayananController.php, LaporanRtController.php, PotensiWilayahController.php, KepegawaianController.php, ExportExcelController.php
  /Models       -> WilayahModel.php, PendudukModel.php, MutasiModel.php, PelayananModel.php, LaporanModel.php, FasilitasModel.php, UsahaModel.php, PegawaiModel.php
  /Views
    /layouts    -> header.php, sidebar.php, footer.php
    /auth       -> login.php
    /dashboard  -> index.php
    /penduduk   -> index.php, form.php, warga_miskin.php, retribusi_sampah.php
    /pelayanan  -> index.php, form.php, cetak_surat.php
    /laporan    -> blangko_rt.php, rekap_kelurahan.php, status_setoran.php
    /potensi    -> fasilitas.php, umkm_industri.php, lembaga.php, sarpras.php
    /pegawai    -> index.php, absensi.php
/public
  index.php     -> Front Controller
  /assets       -> css, js, img
/database
  schema.sql    -> DDL Tabel Lengkap
  seeder.sql    -> Data awal (12 Kelurahan Banjarmasin Selatan, RT 015 RW 002 Kelayan Timur, Master Layanan & Kriminalitas)

## 3. Aturan Bisnis & Query Agregasi Utama
1. **Multi-Role Access Control (RBAC):**
   - `ketua_rt`: Hanya bisa melihat dan mengelola data KK, Penduduk, Warga Miskin, Retribusi Sampah, dan Laporan Bulanan di `rt_id` miliknya.
   - `operator_kelurahan`: Mengelola Pelayanan Surat, Kepegawaian/Absensi ASN, Kegiatan Kelurahan, dan memverifikasi laporan masuk dari seluruh RT di kelurahannya.
   - `admin_kecamatan`: Melihat dashboard rekapitulasi gabungan 12 kelurahan dan memantau status pengiriman laporan bulanan (`laporan_bulanan`).
2. **Auto-Generated Statistik Blangko RT:**
   - Demografi Umur (0 s/d 75+ tahun), Pendidikan, Agama, Pekerjaan, dan Status Perkawinan TIDAK diinput manual sebagai angka rekap, melainkan dihitung otomatis melalui SQL `GROUP BY` dari tabel `penduduk` yang berstatus `'hidup'` berdasarkan `rt_id`.
   - Mutasi Penduduk (Awal bulan, Lahir, Mati, Datang, Pindah, Akhir bulan) dihitung otomatis dari tabel `mutasi_penduduk` berdasarkan rentang `bulan` dan `tahun`.
3. **Alur Approval Laporan Bulanan:**
   - Ketua RT klik tombol "Kirim Laporan ke Kelurahan" -> mengubah `status_laporan` menjadi `'dikirim'`.
   - Operator Kelurahan dapat menyetujui (`'disetujui'`) atau mengembalikan (`'revisi'`) dengan catatan.

## 4. Instruksi Eksekusi Step-by-Step untuk Agent
1. Buat struktur folder MVC dan file konfigurasi `Database.php` serta core routing (`Router.php`, `Controller.php`, `Model.php`).
2. Generate `database/schema.sql` dan `database/seeder.sql` berisi data master dari blangko Excel.
3. Implementasikan modul Autentikasi & RBAC session guard.
4. Implementasikan CRUD Kependudukan (`kartu_keluarga`, `penduduk`, `warga_miskin`, `retribusi_sampah`) beserta query statistik agregat otomatis.
5. Implementasikan modul Pelayanan Administrasi (`transaksi_pelayanan`) dan Kepegawaian (`rekap_kehadiran`).
6. Buat halaman `blangko_rt.php` yang menampilkan seluruh rekap dalam satu tampilan siap cetak / export ke Excel.
<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Config\App;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ExportExcelController;
use App\Controllers\KepegawaianController;
use App\Controllers\LaporanRtController;
use App\Controllers\MutasiController;
use App\Controllers\PelayananController;
use App\Controllers\PendudukController;
use App\Controllers\PotensiWilayahController;
use App\Core\AuthMiddleware;
use App\Core\Router;

App::init();

$router = new Router();

$writeRoles = [App::ROLE_KETUA_RT, App::ROLE_OPERATOR_KELURAHAN];
$kelurahanReadRoles = [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN];
$kelurahanWriteRoles = [App::ROLE_OPERATOR_KELURAHAN];

// Root redirect sesuai status login
$router->get('/', static function (): void {
    $target = AuthMiddleware::check() ? '/dashboard' : '/login';
    header('Location: ' . App::url($target));
    exit;
});

// Autentikasi
$router->get('/login', [AuthController::class, 'showLogin'], [AuthMiddleware::guest()]);
$router->post('/login', [AuthController::class, 'login'], [AuthMiddleware::guest()]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::auth()]);

// Dashboard utama (semua role terautentikasi)
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::auth()]);

// =========================================================================
// TAHAP 4: KEPENDUDUKAN, WARGA MISKIN, RETRIBUSI SAMPAH, STATISTIK & MUTASI
// Catatan: seluruh route statis wajib didaftarkan sebelum /penduduk/{id}
// =========================================================================

$router->get('/penduduk', [PendudukController::class, 'index'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->get('/penduduk/statistik', [PendudukController::class, 'statistik'], [AuthMiddleware::roles(App::ALL_ROLES)]);

$router->get('/penduduk/tambah', [PendudukController::class, 'createForm'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/simpan', [PendudukController::class, 'store'], [AuthMiddleware::roles($writeRoles)]);

// Kartu Keluarga (KK)
$router->get('/penduduk/kk/tambah', [PendudukController::class, 'createKkForm'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/kk/simpan', [PendudukController::class, 'storeKk'], [AuthMiddleware::roles($writeRoles)]);
$router->get('/penduduk/kk/{id}/edit', [PendudukController::class, 'editKkForm'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/kk/{id}/update', [PendudukController::class, 'updateKk'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/kk/{id}/hapus', [PendudukController::class, 'deleteKk'], [AuthMiddleware::roles($writeRoles)]);

// Warga Miskin
$router->get('/penduduk/warga-miskin', [PendudukController::class, 'wargaMiskin'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/penduduk/warga-miskin/simpan', [PendudukController::class, 'storeWargaMiskin'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/warga-miskin/{id}/update', [PendudukController::class, 'updateWargaMiskin'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/warga-miskin/{id}/hapus', [PendudukController::class, 'deleteWargaMiskin'], [AuthMiddleware::roles($writeRoles)]);

// Retribusi Sampah
$router->get('/penduduk/retribusi-sampah', [PendudukController::class, 'retribusiSampah'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/penduduk/retribusi-sampah/simpan', [PendudukController::class, 'storeRetribusi'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/retribusi-sampah/{id}/update', [PendudukController::class, 'updateRetribusi'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/retribusi-sampah/{id}/hapus', [PendudukController::class, 'deleteRetribusi'], [AuthMiddleware::roles($writeRoles)]);

// Penduduk berparameter {id}
$router->get('/penduduk/{id}/edit', [PendudukController::class, 'editForm'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/{id}/update', [PendudukController::class, 'update'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/penduduk/{id}/hapus', [PendudukController::class, 'delete'], [AuthMiddleware::roles($writeRoles)]);
$router->get('/penduduk/{id}', [PendudukController::class, 'show'], [AuthMiddleware::roles(App::ALL_ROLES)]);

// Mutasi Penduduk
$router->get('/mutasi', [MutasiController::class, 'index'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/mutasi/simpan', [MutasiController::class, 'store'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/mutasi/{id}/hapus', [MutasiController::class, 'delete'], [AuthMiddleware::roles($writeRoles)]);

// =========================================================================
// TAHAP 5: PELAYANAN ADMINISTRASI, KEPEGAWAIAN, ABSENSI & KEGIATAN
// =========================================================================

// Pelayanan Administrasi & Pertanahan
$router->get('/pelayanan', [PelayananController::class, 'index'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->get('/pelayanan/tambah', [PelayananController::class, 'createForm'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pelayanan/simpan', [PelayananController::class, 'store'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->get('/pelayanan/{id}/cetak', [PelayananController::class, 'cetakSurat'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->get('/pelayanan/{id}/edit', [PelayananController::class, 'editForm'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pelayanan/{id}/update', [PelayananController::class, 'update'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pelayanan/{id}/hapus', [PelayananController::class, 'delete'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

// Kepegawaian & Rekap Kehadiran (ASN & PTT)
$router->get('/pegawai', [KepegawaianController::class, 'index'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->get('/pegawai/absensi', [KepegawaianController::class, 'absensi'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->post('/pegawai/absensi/simpan', [KepegawaianController::class, 'saveAbsensi'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pegawai/simpan', [KepegawaianController::class, 'storePegawai'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pegawai/{id}/update', [KepegawaianController::class, 'updatePegawai'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/pegawai/{id}/hapus', [KepegawaianController::class, 'deletePegawai'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

// Kegiatan Kelurahan
$router->get('/kegiatan', [KepegawaianController::class, 'kegiatan'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->post('/kegiatan/simpan', [KepegawaianController::class, 'storeKegiatan'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/kegiatan/{id}/update', [KepegawaianController::class, 'updateKegiatan'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/kegiatan/{id}/hapus', [KepegawaianController::class, 'deleteKegiatan'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

// =========================================================================
// TAHAP 6: POTENSI WILAYAH, BLANGKO RT, APPROVAL KELURAHAN & EXPORT EXCEL
// =========================================================================

// Potensi Wilayah - Fasilitas & UMKM/Industri (RT & Operator Kelurahan dapat menulis)
$router->get('/potensi/fasilitas', [PotensiWilayahController::class, 'fasilitas'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/potensi/fasilitas/simpan', [PotensiWilayahController::class, 'storeFasilitas'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/potensi/fasilitas/{id}/update', [PotensiWilayahController::class, 'updateFasilitas'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/potensi/fasilitas/{id}/hapus', [PotensiWilayahController::class, 'deleteFasilitas'], [AuthMiddleware::roles($writeRoles)]);

$router->get('/potensi/umkm', [PotensiWilayahController::class, 'umkm'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/potensi/umkm/simpan', [PotensiWilayahController::class, 'storeUsaha'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/potensi/umkm/{id}/update', [PotensiWilayahController::class, 'updateUsaha'], [AuthMiddleware::roles($writeRoles)]);
$router->post('/potensi/umkm/{id}/hapus', [PotensiWilayahController::class, 'deleteUsaha'], [AuthMiddleware::roles($writeRoles)]);

// Potensi Wilayah - Kelembagaan & Sarpras Kantor (Operator Kelurahan menulis, Admin Kecamatan memantau)
$router->get('/potensi/lembaga', [PotensiWilayahController::class, 'lembaga'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->post('/potensi/lembaga/simpan', [PotensiWilayahController::class, 'storeLembaga'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/potensi/lembaga/{id}/update', [PotensiWilayahController::class, 'updateLembaga'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/potensi/lembaga/{id}/hapus', [PotensiWilayahController::class, 'deleteLembaga'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

$router->get('/potensi/sarpras', [PotensiWilayahController::class, 'sarpras'], [AuthMiddleware::roles($kelurahanReadRoles)]);
$router->post('/potensi/sarpras/simpan', [PotensiWilayahController::class, 'storeInventaris'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/potensi/sarpras/{id}/update', [PotensiWilayahController::class, 'updateInventaris'], [AuthMiddleware::roles($kelurahanWriteRoles)]);
$router->post('/potensi/sarpras/{id}/hapus', [PotensiWilayahController::class, 'deleteInventaris'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

// Blangko Laporan Bulanan RT & Workflow Approval
$router->get('/laporan/blangko-rt', [LaporanRtController::class, 'blangkoRt'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/laporan/blangko-rt/kriminalitas', [LaporanRtController::class, 'saveKriminalitas'], [AuthMiddleware::roles([App::ROLE_KETUA_RT])]);
$router->get('/laporan/blangko-rt/{tahun}/{bulan}', [LaporanRtController::class, 'blangkoRt'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->post('/laporan/kirim', [LaporanRtController::class, 'kirimLaporan'], [AuthMiddleware::roles([App::ROLE_KETUA_RT])]);
$router->post('/laporan/{id}/verifikasi', [LaporanRtController::class, 'verifikasiLaporan'], [AuthMiddleware::roles($kelurahanWriteRoles)]);

$router->get('/laporan/status-setoran', [LaporanRtController::class, 'statusSetoran'], [
    AuthMiddleware::roles([App::ROLE_KETUA_RW, App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN]),
]);
$router->get('/laporan/rekap-kelurahan', [LaporanRtController::class, 'rekapKelurahan'], [
    AuthMiddleware::roles($kelurahanReadRoles),
]);

// Export Excel (PhpSpreadsheet .xlsx)
$router->get('/export/blangko-rt', [ExportExcelController::class, 'exportBlangkoRt'], [AuthMiddleware::roles(App::ALL_ROLES)]);
$router->get('/export/rekap-kelurahan', [ExportExcelController::class, 'exportRekapKelurahan'], [AuthMiddleware::roles($kelurahanReadRoles)]);

$router->dispatch();

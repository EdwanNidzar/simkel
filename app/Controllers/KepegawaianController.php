<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\PegawaiModel;
use App\Models\WilayahModel;
use DateTimeImmutable;
use Throwable;

class KepegawaianController extends Controller
{
    private function canWrite(): bool
    {
        return AuthMiddleware::hasRole(App::ROLE_OPERATOR_KELURAHAN);
    }

    // =========================================================================
    // DATA APARAT KELURAHAN (ASN & PTT)
    // =========================================================================

    public function index(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $filterKelId = (int) $this->input('kelurahan_id', 0);
        $statusKep = (string) $this->input('status_kepegawaian', '');
        $isActive = (string) $this->input('is_active', '');

        $pegawaiModel = new PegawaiModel();
        $wilayahModel = new WilayahModel();

        $filters = [
            'kelurahan_id' => $filterKelId > 0 ? $filterKelId : null,
            'status_kepegawaian' => $statusKep !== '' ? $statusKep : null,
            'is_active' => $isActive !== '' ? $isActive : null,
        ];

        $this->view('pegawai/index', [
            'pageTitle' => 'Data Aparat Kelurahan (ASN & PTT) - ' . App::APP_NAME,
            'pegawaiList' => $pegawaiModel->getAllPegawai($scope, $filters),
            'summary' => $pegawaiModel->getSummaryPegawai($scope, $filters['kelurahan_id']),
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'jabatanOptions' => PegawaiModel::JABATAN_OPTIONS,
            'statusKepOptions' => PegawaiModel::STATUS_KEPEGAWAIAN_OPTIONS,
            'filters' => [
                'kelurahan_id' => $filterKelId,
                'status_kepegawaian' => $statusKep,
                'is_active' => $isActive,
            ],
            'canWrite' => $this->canWrite(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storePegawai(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pegawai');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pegawai', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/pegawai', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $nama = (string) $this->input('nama_pegawai', '');
        $nip = (string) $this->input('nip', '');
        $jabatan = (string) $this->input('jabatan', '');
        $statusKep = (string) $this->input('status_kepegawaian', '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (
            $nama === ''
            || !in_array($jabatan, PegawaiModel::JABATAN_OPTIONS, true)
            || !in_array($statusKep, PegawaiModel::STATUS_KEPEGAWAIAN_OPTIONS, true)
        ) {
            $this->redirect('/pegawai', 'warning', 'Nama pegawai, jabatan, dan status kepegawaian wajib diisi dengan valid.');
        }

        try {
            (new PegawaiModel())->createPegawai([
                'kelurahan_id' => $kelurahanId,
                'nip' => $nip,
                'nama_pegawai' => $nama,
                'jabatan' => $jabatan,
                'status_kepegawaian' => $statusKep,
                'is_active' => $isActive,
            ]);
            $this->redirect('/pegawai', 'success', 'Data pegawai kelurahan berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/pegawai', 'danger', 'Gagal menyimpan data pegawai.');
        }
    }

    public function updatePegawai(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pegawai');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pegawai', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pegawaiModel = new PegawaiModel();

        if ($pegawaiModel->findPegawaiById((int) $id, $scope) === null) {
            $this->redirect('/pegawai', 'danger', 'Data pegawai tidak ditemukan atau di luar wilayah Anda.');
        }

        $nama = (string) $this->input('nama_pegawai', '');
        $nip = (string) $this->input('nip', '');
        $jabatan = (string) $this->input('jabatan', '');
        $statusKep = (string) $this->input('status_kepegawaian', '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (
            $nama === ''
            || !in_array($jabatan, PegawaiModel::JABATAN_OPTIONS, true)
            || !in_array($statusKep, PegawaiModel::STATUS_KEPEGAWAIAN_OPTIONS, true)
        ) {
            $this->redirect('/pegawai', 'warning', 'Nama pegawai, jabatan, dan status kepegawaian wajib diisi dengan valid.');
        }

        try {
            $pegawaiModel->updatePegawai((int) $id, [
                'nip' => $nip,
                'nama_pegawai' => $nama,
                'jabatan' => $jabatan,
                'status_kepegawaian' => $statusKep,
                'is_active' => $isActive,
            ]);
            $this->redirect('/pegawai', 'success', 'Data pegawai kelurahan berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/pegawai', 'danger', 'Gagal memperbarui data pegawai.');
        }
    }

    public function deletePegawai(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pegawai');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pegawai', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pegawaiModel = new PegawaiModel();

        if ($pegawaiModel->findPegawaiById((int) $id, $scope) === null) {
            $this->redirect('/pegawai', 'danger', 'Data pegawai tidak ditemukan.');
        }

        try {
            $pegawaiModel->deletePegawai((int) $id);
            $this->redirect('/pegawai', 'success', 'Data pegawai kelurahan berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/pegawai', 'danger', 'Gagal menghapus data pegawai.');
        }
    }

    // =========================================================================
    // REKAP KEHADIRAN BULANAN (ASN & PTT)
    // =========================================================================

    public function absensi(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $filterKelId = (int) $this->input('kelurahan_id', 0);
        $statusKep = (string) $this->input('status_kepegawaian', '');

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $pegawaiModel = new PegawaiModel();
        $wilayahModel = new WilayahModel();

        $absensiList = $pegawaiModel->getRekapKehadiranBulanan(
            $scope,
            $bulan,
            $tahun,
            $filterKelId > 0 ? $filterKelId : null,
            $statusKep !== '' ? $statusKep : null
        );

        $totalJh = 0;
        $totalJhk = 0;
        $totalTk = 0;
        foreach ($absensiList as $row) {
            $totalJh += (int) $row['jh'];
            $totalJhk += (int) $row['jhk'];
            $totalTk += (int) $row['tk'];
        }
        $avgPersen = $totalJhk > 0 ? round(($totalJh / $totalJhk) * 100, 1) : 0.0;

        $this->view('pegawai/absensi', [
            'pageTitle' => 'Rekap Kehadiran ASN & PTT - ' . App::APP_NAME,
            'absensiList' => $absensiList,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'filterKelId' => $filterKelId,
            'statusKep' => $statusKep,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'statusKepOptions' => PegawaiModel::STATUS_KEPEGAWAIAN_OPTIONS,
            'summary' => [
                'jumlah_pegawai' => count($absensiList),
                'total_jh' => $totalJh,
                'total_tk' => $totalTk,
                'rata_persen' => $avgPersen,
            ],
            'canWrite' => $this->canWrite(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function saveAbsensi(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pegawai/absensi');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pegawai/absensi', 'danger', 'Token keamanan tidak valid.');
        }

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $statusKep = (string) $this->input('status_kepegawaian', '');

        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            $this->redirect('/pegawai/absensi', 'warning', 'Periode bulan/tahun tidak valid.');
        }

        $rows = $_POST['absensi'] ?? [];
        if (!is_array($rows) || $rows === []) {
            $this->redirect("/pegawai/absensi?bulan={$bulan}&tahun={$tahun}", 'warning', 'Tidak ada data absensi untuk disimpan.');
        }

        $scope = AuthMiddleware::scope();
        $redirectQuery = "bulan={$bulan}&tahun={$tahun}" . ($statusKep !== '' ? '&status_kepegawaian=' . urlencode($statusKep) : '');

        try {
            $count = (new PegawaiModel())->saveRekapKehadiranBatch($bulan, $tahun, $rows, $scope);
            $this->redirect("/pegawai/absensi?{$redirectQuery}", 'success', "Rekap kehadiran berhasil disimpan untuk {$count} pegawai.");
        } catch (Throwable) {
            $this->redirect("/pegawai/absensi?{$redirectQuery}", 'danger', 'Gagal menyimpan rekap kehadiran.');
        }
    }

    // =========================================================================
    // KEGIATAN KELURAHAN
    // =========================================================================

    public function kegiatan(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', 0);
        $tahun = (int) $this->input('tahun', 0);
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        $pegawaiModel = new PegawaiModel();
        $wilayahModel = new WilayahModel();

        $kegiatanList = $pegawaiModel->getAllKegiatan(
            $scope,
            ($bulan >= 1 && $bulan <= 12) ? $bulan : null,
            ($tahun >= 2000 && $tahun <= 2100) ? $tahun : null,
            $filterKelId > 0 ? $filterKelId : null
        );

        $this->view('pegawai/kegiatan', [
            'pageTitle' => 'Kegiatan Kelurahan - ' . App::APP_NAME,
            'kegiatanList' => $kegiatanList,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'kelurahan_id' => $filterKelId,
            ],
            'canWrite' => $this->canWrite(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeKegiatan(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/kegiatan');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/kegiatan', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/kegiatan', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $nama = (string) $this->input('nama_kegiatan', '');
        $tanggal = (string) $this->input('tanggal_kegiatan', '');
        $lokasi = (string) $this->input('lokasi', '');
        $keterangan = (string) $this->input('keterangan', '');

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if ($nama === '' || $parsedDate === false || $parsedDate->format('Y-m-d') !== $tanggal) {
            $this->redirect('/kegiatan', 'warning', 'Nama kegiatan dan tanggal kegiatan yang valid wajib diisi.');
        }

        try {
            (new PegawaiModel())->createKegiatan([
                'kelurahan_id' => $kelurahanId,
                'nama_kegiatan' => $nama,
                'tanggal_kegiatan' => $tanggal,
                'lokasi' => $lokasi,
                'keterangan' => $keterangan,
            ]);
            $this->redirect('/kegiatan', 'success', 'Kegiatan kelurahan berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/kegiatan', 'danger', 'Gagal menyimpan kegiatan kelurahan.');
        }
    }

    public function updateKegiatan(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/kegiatan');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/kegiatan', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pegawaiModel = new PegawaiModel();

        if ($pegawaiModel->findKegiatanById((int) $id, $scope) === null) {
            $this->redirect('/kegiatan', 'danger', 'Data kegiatan tidak ditemukan atau di luar wilayah Anda.');
        }

        $nama = (string) $this->input('nama_kegiatan', '');
        $tanggal = (string) $this->input('tanggal_kegiatan', '');
        $lokasi = (string) $this->input('lokasi', '');
        $keterangan = (string) $this->input('keterangan', '');

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if ($nama === '' || $parsedDate === false || $parsedDate->format('Y-m-d') !== $tanggal) {
            $this->redirect('/kegiatan', 'warning', 'Nama kegiatan dan tanggal kegiatan yang valid wajib diisi.');
        }

        try {
            $pegawaiModel->updateKegiatan((int) $id, [
                'nama_kegiatan' => $nama,
                'tanggal_kegiatan' => $tanggal,
                'lokasi' => $lokasi,
                'keterangan' => $keterangan,
            ]);
            $this->redirect('/kegiatan', 'success', 'Data kegiatan kelurahan berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/kegiatan', 'danger', 'Gagal memperbarui data kegiatan.');
        }
    }

    public function deleteKegiatan(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/kegiatan');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/kegiatan', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pegawaiModel = new PegawaiModel();

        if ($pegawaiModel->findKegiatanById((int) $id, $scope) === null) {
            $this->redirect('/kegiatan', 'danger', 'Data kegiatan tidak ditemukan.');
        }

        try {
            $pegawaiModel->deleteKegiatan((int) $id);
            $this->redirect('/kegiatan', 'success', 'Kegiatan kelurahan berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/kegiatan', 'danger', 'Gagal menghapus data kegiatan.');
        }
    }
}

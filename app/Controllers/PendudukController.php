<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\MutasiModel;
use App\Models\PendudukModel;
use App\Models\WilayahModel;
use DateTimeImmutable;
use Throwable;

class PendudukController extends Controller
{
    private function canWrite(): bool
    {
        return AuthMiddleware::hasRole([App::ROLE_KETUA_RT, App::ROLE_OPERATOR_KELURAHAN]);
    }

    public function index(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $pendudukModel = new PendudukModel();
        $wilayahModel = new WilayahModel();

        $activeTab = $this->input('tab') === 'kk' ? 'kk' : 'penduduk';
        $filterRtId = (int) $this->input('rt_id', 0);
        $filterStatus = (string) $this->input('status_hidup', '');
        $filterJk = (string) $this->input('jenis_kelamin', '');

        $filters = [
            'rt_id' => $filterRtId > 0 ? $filterRtId : null,
            'status_hidup' => $filterStatus !== '' ? $filterStatus : null,
            'jenis_kelamin' => $filterJk !== '' ? $filterJk : null,
        ];

        $pendudukList = $pendudukModel->getAllPenduduk($scope, $filters);
        $kkList = $pendudukModel->getAllKk($scope, $filters['rt_id']);
        $rtOptions = $wilayahModel->getRtOptions($scope);

        $this->view('penduduk/index', [
            'pageTitle' => 'Data KK & Penduduk - ' . App::APP_NAME,
            'pendudukList' => $pendudukList,
            'kkList' => $kkList,
            'rtOptions' => $rtOptions,
            'activeTab' => $activeTab,
            'filters' => [
                'rt_id' => $filterRtId,
                'status_hidup' => $filterStatus,
                'jenis_kelamin' => $filterJk,
            ],
            'canWrite' => $this->canWrite(),
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
            'scope' => $scope,
        ]);
    }

    // =========================================================================
    // KARTU KELUARGA (KK)
    // =========================================================================

    public function createKkForm(): void
    {
        $scope = AuthMiddleware::scope();
        $wilayahModel = new WilayahModel();

        $this->view('penduduk/kk_form', [
            'pageTitle' => 'Tambah Kartu Keluarga - ' . App::APP_NAME,
            'mode' => 'create',
            'kk' => null,
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'scope' => $scope,
        ]);
    }

    public function storeKk(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk?tab=kk');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/kk/tambah', 'danger', 'Token keamanan tidak valid. Silakan ulangi.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $wilayahModel = new WilayahModel();

        $noKk = preg_replace('/\s+/', '', (string) $this->input('no_kk', '')) ?? '';
        $rtId = $scope['level'] === 'rt' ? (int) ($scope['rt_id'] ?? 0) : (int) $this->input('rt_id', 0);
        $alamat = (string) $this->input('alamat', '');
        $statusKk = (string) $this->input('status_kk', 'kk_setempat');

        $payload = [
            'no_kk' => $noKk,
            'rt_id' => $rtId,
            'alamat' => $alamat,
            'status_kk' => in_array($statusKk, PendudukModel::STATUS_KK_OPTIONS, true) ? $statusKk : 'kk_setempat',
            'memiliki_kompos' => isset($_POST['memiliki_kompos']) ? 1 : 0,
            'memilah_sampah' => isset($_POST['memilah_sampah']) ? 1 : 0,
            'anggota_bank_sampah' => isset($_POST['anggota_bank_sampah']) ? 1 : 0,
        ];

        if ($noKk === '' || $alamat === '' || $rtId <= 0) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/kk/tambah', 'warning', 'Nomor KK, RT, dan Alamat wajib diisi.');
        }

        if (!$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect('/penduduk/kk/tambah', 'danger', 'RT yang dipilih berada di luar batas wilayah Anda.');
        }

        if ($pendudukModel->kkNoExists($noKk)) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/kk/tambah', 'danger', 'Nomor KK sudah terdaftar dalam sistem.');
        }

        try {
            $pendudukModel->createKk($payload);
            $this->redirect('/penduduk?tab=kk', 'success', 'Kartu Keluarga berhasil ditambahkan.');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/kk/tambah', 'danger', 'Gagal menyimpan Kartu Keluarga.');
        }
    }

    public function editKkForm(string $id): void
    {
        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $wilayahModel = new WilayahModel();

        $kk = $pendudukModel->findKkById((int) $id, $scope);
        if ($kk === null) {
            $this->redirect('/penduduk?tab=kk', 'danger', 'Data Kartu Keluarga tidak ditemukan atau di luar wilayah Anda.');
        }

        $this->view('penduduk/kk_form', [
            'pageTitle' => 'Edit Kartu Keluarga - ' . App::APP_NAME,
            'mode' => 'edit',
            'kk' => $kk,
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'scope' => $scope,
        ]);
    }

    public function updateKk(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk?tab=kk');
        }

        $kkId = (int) $id;
        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect("/penduduk/kk/{$kkId}/edit", 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $wilayahModel = new WilayahModel();

        $existing = $pendudukModel->findKkById($kkId, $scope);
        if ($existing === null) {
            $this->redirect('/penduduk?tab=kk', 'danger', 'Data Kartu Keluarga tidak ditemukan atau di luar wilayah Anda.');
        }

        $noKk = preg_replace('/\s+/', '', (string) $this->input('no_kk', '')) ?? '';
        $rtId = $scope['level'] === 'rt' ? (int) ($scope['rt_id'] ?? 0) : (int) $this->input('rt_id', 0);
        $alamat = (string) $this->input('alamat', '');
        $statusKk = (string) $this->input('status_kk', 'kk_setempat');

        $payload = [
            'no_kk' => $noKk,
            'rt_id' => $rtId,
            'alamat' => $alamat,
            'status_kk' => in_array($statusKk, PendudukModel::STATUS_KK_OPTIONS, true) ? $statusKk : 'kk_setempat',
            'memiliki_kompos' => isset($_POST['memiliki_kompos']) ? 1 : 0,
            'memilah_sampah' => isset($_POST['memilah_sampah']) ? 1 : 0,
            'anggota_bank_sampah' => isset($_POST['anggota_bank_sampah']) ? 1 : 0,
        ];

        if ($noKk === '' || $alamat === '' || $rtId <= 0) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/kk/{$kkId}/edit", 'warning', 'Nomor KK, RT, dan Alamat wajib diisi.');
        }

        if (!$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect("/penduduk/kk/{$kkId}/edit", 'danger', 'RT yang dipilih berada di luar batas wilayah Anda.');
        }

        if ($pendudukModel->kkNoExists($noKk, $kkId)) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/kk/{$kkId}/edit", 'danger', 'Nomor KK sudah digunakan KK lain.');
        }

        try {
            $pendudukModel->updateKk($kkId, $payload);
            $this->redirect('/penduduk?tab=kk', 'success', 'Data Kartu Keluarga berhasil diperbarui.');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/kk/{$kkId}/edit", 'danger', 'Gagal memperbarui data Kartu Keluarga.');
        }
    }

    public function deleteKk(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk?tab=kk');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk?tab=kk', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $kk = $pendudukModel->findKkById((int) $id, $scope);

        if ($kk === null) {
            $this->redirect('/penduduk?tab=kk', 'danger', 'Data Kartu Keluarga tidak ditemukan atau di luar wilayah Anda.');
        }

        try {
            $pendudukModel->deleteKk((int) $id);
            $this->redirect('/penduduk?tab=kk', 'success', 'Kartu Keluarga dan anggota terkait berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/penduduk?tab=kk', 'danger', 'Gagal menghapus Kartu Keluarga.');
        }
    }

    // =========================================================================
    // PENDUDUK
    // =========================================================================

    public function createForm(): void
    {
        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $kkOptions = $pendudukModel->getAllKk($scope);

        if ($kkOptions === []) {
            $this->redirect(
                '/penduduk/kk/tambah',
                'warning',
                'Belum ada Kartu Keluarga pada wilayah Anda. Tambahkan KK terlebih dahulu sebelum menambah penduduk.'
            );
        }

        $this->view('penduduk/form', [
            'pageTitle' => 'Tambah Penduduk - ' . App::APP_NAME,
            'mode' => 'create',
            'penduduk' => null,
            'kkOptions' => $kkOptions,
            'agamaOptions' => PendudukModel::AGAMA_OPTIONS,
            'pendidikanOptions' => PendudukModel::PENDIDIKAN_OPTIONS,
            'perkawinanOptions' => PendudukModel::STATUS_PERKAWINAN_OPTIONS,
            'statusHidupOptions' => PendudukModel::STATUS_HIDUP_OPTIONS,
            'pekerjaanSuggestions' => PendudukModel::PEKERJAAN_SUGGESTIONS,
        ]);
    }

    public function store(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/tambah', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        $payload = $this->collectPendudukInput();
        $error = $this->validatePendudukPayload($payload);

        if ($error !== null) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/tambah', 'warning', $error);
        }

        if ($pendudukModel->findKkById((int) $payload['kk_id'], $scope) === null) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/tambah', 'danger', 'Kartu Keluarga tidak valid atau berada di luar wilayah Anda.');
        }

        if ($pendudukModel->nikExists($payload['nik'])) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/tambah', 'danger', 'NIK sudah terdaftar dalam sistem.');
        }

        try {
            $newId = $pendudukModel->createPenduduk($payload);
            $this->redirect("/penduduk/{$newId}", 'success', 'Data penduduk berhasil ditambahkan.');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect('/penduduk/tambah', 'danger', 'Gagal menyimpan data penduduk.');
        }
    }

    public function show(string $id): void
    {
        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();

        $penduduk = $pendudukModel->findPendudukById((int) $id, $scope);
        if ($penduduk === null) {
            $this->redirect('/penduduk', 'danger', 'Data penduduk tidak ditemukan atau di luar batas wilayah Anda.');
        }

        $anggotaKk = $pendudukModel->getPendudukByKk((int) $penduduk['kk_id'], $scope);
        $riwayatMutasi = $mutasiModel->getMutasiByPenduduk((int) $id, $scope);

        $this->view('penduduk/detail', [
            'pageTitle' => 'Detail Penduduk - ' . $penduduk['nama_lengkap'],
            'penduduk' => $penduduk,
            'anggotaKk' => $anggotaKk,
            'riwayatMutasi' => $riwayatMutasi,
            'canWrite' => $this->canWrite(),
        ]);
    }

    public function editForm(string $id): void
    {
        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        $penduduk = $pendudukModel->findPendudukById((int) $id, $scope);
        if ($penduduk === null) {
            $this->redirect('/penduduk', 'danger', 'Data penduduk tidak ditemukan atau di luar wilayah Anda.');
        }

        $this->view('penduduk/form', [
            'pageTitle' => 'Edit Penduduk - ' . $penduduk['nama_lengkap'],
            'mode' => 'edit',
            'penduduk' => $penduduk,
            'kkOptions' => $pendudukModel->getAllKk($scope),
            'agamaOptions' => PendudukModel::AGAMA_OPTIONS,
            'pendidikanOptions' => PendudukModel::PENDIDIKAN_OPTIONS,
            'perkawinanOptions' => PendudukModel::STATUS_PERKAWINAN_OPTIONS,
            'statusHidupOptions' => PendudukModel::STATUS_HIDUP_OPTIONS,
            'pekerjaanSuggestions' => PendudukModel::PEKERJAAN_SUGGESTIONS,
        ]);
    }

    public function update(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk');
        }

        $pendudukId = (int) $id;
        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect("/penduduk/{$pendudukId}/edit", 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        if ($pendudukModel->findPendudukById($pendudukId, $scope) === null) {
            $this->redirect('/penduduk', 'danger', 'Data penduduk tidak ditemukan atau di luar wilayah Anda.');
        }

        $payload = $this->collectPendudukInput();
        $error = $this->validatePendudukPayload($payload);
        if ($error !== null) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/{$pendudukId}/edit", 'warning', $error);
        }

        if ($pendudukModel->findKkById((int) $payload['kk_id'], $scope) === null) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/{$pendudukId}/edit", 'danger', 'Kartu Keluarga berada di luar wilayah Anda.');
        }

        if ($pendudukModel->nikExists($payload['nik'], $pendudukId)) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/{$pendudukId}/edit", 'danger', 'NIK sudah digunakan penduduk lain.');
        }

        try {
            $pendudukModel->updatePenduduk($pendudukId, $payload);
            $this->redirect("/penduduk/{$pendudukId}", 'success', 'Data penduduk berhasil diperbarui.');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect("/penduduk/{$pendudukId}/edit", 'danger', 'Gagal memperbarui data penduduk.');
        }
    }

    public function delete(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        if ($pendudukModel->findPendudukById((int) $id, $scope) === null) {
            $this->redirect('/penduduk', 'danger', 'Data penduduk tidak ditemukan atau di luar wilayah Anda.');
        }

        try {
            $pendudukModel->deletePenduduk((int) $id);
            $this->redirect('/penduduk', 'success', 'Data penduduk berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/penduduk', 'danger', 'Gagal menghapus data penduduk.');
        }
    }

    // =========================================================================
    // STATISTIK DEMOGRAFI OTOMATIS
    // =========================================================================

    public function statistik(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $pendudukModel = new PendudukModel();
        $statistik = $pendudukModel->getStatistikDemografi($scope);

        $this->view('penduduk/statistik', [
            'pageTitle' => 'Statistik Demografi Otomatis - ' . App::APP_NAME,
            'statistik' => $statistik,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
            'scope' => $scope,
        ]);
    }

    // =========================================================================
    // WARGA MISKIN
    // =========================================================================

    public function wargaMiskin(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $pendudukModel = new PendudukModel();
        $tahunFilter = (int) $this->input('tahun', 0);

        $list = $pendudukModel->getAllWargaMiskin($scope, $tahunFilter > 0 ? $tahunFilter : null);
        $pendudukOptions = $this->canWrite() ? $pendudukModel->getPendudukOptions($scope, true) : [];

        $this->view('penduduk/warga_miskin', [
            'pageTitle' => 'Data Warga Miskin - ' . App::APP_NAME,
            'wargaMiskinList' => $list,
            'pendudukOptions' => $pendudukOptions,
            'tahunFilter' => $tahunFilter,
            'canWrite' => $this->canWrite(),
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeWargaMiskin(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/warga-miskin');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        $pendudukId = (int) $this->input('penduduk_id', 0);
        $tahun = (int) $this->input('tahun_pendataan', (int) date('Y'));
        $statusBantuan = (string) $this->input('status_bantuan', '');
        $keterangan = (string) $this->input('keterangan_kondisi', '');

        $penduduk = $pendudukModel->findPendudukById($pendudukId, $scope);
        if ($penduduk === null) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Penduduk tidak valid atau berada di luar wilayah Anda.');
        }

        if ($tahun < 2000 || $tahun > 2100) {
            $this->redirect('/penduduk/warga-miskin', 'warning', 'Tahun pendataan tidak valid.');
        }

        try {
            $pendudukModel->createWargaMiskin([
                'penduduk_id' => $pendudukId,
                'rt_id' => (int) $penduduk['rt_id'],
                'keterangan_kondisi' => $keterangan,
                'status_bantuan' => $statusBantuan,
                'tahun_pendataan' => $tahun,
            ]);
            $this->redirect('/penduduk/warga-miskin', 'success', 'Data warga miskin berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Gagal menambahkan data warga miskin.');
        }
    }

    public function updateWargaMiskin(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/warga-miskin');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        $existing = $pendudukModel->findWargaMiskinById((int) $id, $scope);
        if ($existing === null) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Data warga miskin tidak ditemukan atau di luar wilayah Anda.');
        }

        $pendudukId = (int) $this->input('penduduk_id', (int) $existing['penduduk_id']);
        $penduduk = $pendudukModel->findPendudukById($pendudukId, $scope);
        if ($penduduk === null) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Penduduk tidak valid atau berada di luar wilayah Anda.');
        }

        $tahun = (int) $this->input('tahun_pendataan', (int) date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            $this->redirect('/penduduk/warga-miskin', 'warning', 'Tahun pendataan tidak valid.');
        }

        try {
            $pendudukModel->updateWargaMiskin((int) $id, [
                'penduduk_id' => $pendudukId,
                'rt_id' => (int) $penduduk['rt_id'],
                'keterangan_kondisi' => (string) $this->input('keterangan_kondisi', ''),
                'status_bantuan' => (string) $this->input('status_bantuan', ''),
                'tahun_pendataan' => $tahun,
            ]);
            $this->redirect('/penduduk/warga-miskin', 'success', 'Data warga miskin berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Gagal memperbarui data warga miskin.');
        }
    }

    public function deleteWargaMiskin(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/warga-miskin');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        if ($pendudukModel->findWargaMiskinById((int) $id, $scope) === null) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Data warga miskin tidak ditemukan.');
        }

        try {
            $pendudukModel->deleteWargaMiskin((int) $id);
            $this->redirect('/penduduk/warga-miskin', 'success', 'Data warga miskin berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/penduduk/warga-miskin', 'danger', 'Gagal menghapus data warga miskin.');
        }
    }

    // =========================================================================
    // RETRIBUSI SAMPAH
    // =========================================================================

    public function retribusiSampah(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $pendudukModel = new PendudukModel();
        $list = $pendudukModel->getAllRetribusiSampah($scope);
        $kkAvailable = $this->canWrite() ? $pendudukModel->getKkOptionsForRetribusi($scope) : [];

        $totalLangganan = 0;
        $totalIuran = 0.0;
        foreach ($list as $item) {
            if ((int) ($item['berlangganan_gerobak'] ?? 0) === 1) {
                $totalLangganan++;
                $totalIuran += (float) ($item['nominal_iuran'] ?? 0);
            }
        }

        $this->view('penduduk/retribusi_sampah', [
            'pageTitle' => 'Retribusi Angkut Sampah - ' . App::APP_NAME,
            'retribusiList' => $list,
            'kkAvailable' => $kkAvailable,
            'summary' => [
                'total_terdata' => count($list),
                'langganan' => $totalLangganan,
                'tidak_langganan' => count($list) - $totalLangganan,
                'total_iuran' => $totalIuran,
            ],
            'canWrite' => $this->canWrite(),
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeRetribusi(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/retribusi-sampah');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        $kkId = (int) $this->input('kk_id', 0);
        if ($pendudukModel->findKkById($kkId, $scope) === null) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Kartu Keluarga tidak valid atau berada di luar wilayah Anda.');
        }

        $berlangganan = isset($_POST['berlangganan_gerobak']) ? 1 : 0;
        $petugas = (string) $this->input('nama_petugas_gerobak', '');
        $iuran = max(0, (float) $this->input('nominal_iuran', 0));

        try {
            $pendudukModel->createRetribusi([
                'kk_id' => $kkId,
                'berlangganan_gerobak' => $berlangganan,
                'nama_petugas_gerobak' => $berlangganan === 1 ? $petugas : '',
                'nominal_iuran' => $berlangganan === 1 ? $iuran : 0,
            ]);
            $this->redirect('/penduduk/retribusi-sampah', 'success', 'Data retribusi sampah berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Gagal menyimpan data retribusi sampah.');
        }
    }

    public function updateRetribusi(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/retribusi-sampah');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        if ($pendudukModel->findRetribusiById((int) $id, $scope) === null) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Data retribusi tidak ditemukan atau di luar wilayah Anda.');
        }

        $berlangganan = isset($_POST['berlangganan_gerobak']) ? 1 : 0;
        $petugas = (string) $this->input('nama_petugas_gerobak', '');
        $iuran = max(0, (float) $this->input('nominal_iuran', 0));

        try {
            $pendudukModel->updateRetribusi((int) $id, [
                'berlangganan_gerobak' => $berlangganan,
                'nama_petugas_gerobak' => $berlangganan === 1 ? $petugas : '',
                'nominal_iuran' => $berlangganan === 1 ? $iuran : 0,
            ]);
            $this->redirect('/penduduk/retribusi-sampah', 'success', 'Data retribusi sampah berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Gagal memperbarui data retribusi sampah.');
        }
    }

    public function deleteRetribusi(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/penduduk/retribusi-sampah');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();

        if ($pendudukModel->findRetribusiById((int) $id, $scope) === null) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Data retribusi tidak ditemukan.');
        }

        try {
            $pendudukModel->deleteRetribusi((int) $id);
            $this->redirect('/penduduk/retribusi-sampah', 'success', 'Data retribusi sampah berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/penduduk/retribusi-sampah', 'danger', 'Gagal menghapus data retribusi sampah.');
        }
    }

    // =========================================================================
    // HELPERS VALIDASI
    // =========================================================================

    private function tokenFromInput(): ?string
    {
        $token = $this->input('_csrf_token');

        return is_string($token) ? $token : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function collectPendudukInput(): array
    {
        return [
            'kk_id' => (int) $this->input('kk_id', 0),
            'nik' => preg_replace('/\s+/', '', (string) $this->input('nik', '')) ?? '',
            'nama_lengkap' => (string) $this->input('nama_lengkap', ''),
            'jenis_kelamin' => (string) $this->input('jenis_kelamin', ''),
            'tanggal_lahir' => (string) $this->input('tanggal_lahir', ''),
            'kewarganegaraan' => (string) $this->input('kewarganegaraan', 'WNI'),
            'agama' => (string) $this->input('agama', ''),
            'pendidikan_terakhir' => (string) $this->input('pendidikan_terakhir', ''),
            'pekerjaan' => (string) $this->input('pekerjaan', ''),
            'status_perkawinan' => (string) $this->input('status_perkawinan', ''),
            'is_pemilih_pemilu' => isset($_POST['is_pemilih_pemilu']) ? 1 : 0,
            'no_hp' => (string) $this->input('no_hp', ''),
            'status_hidup' => (string) $this->input('status_hidup', 'hidup'),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validatePendudukPayload(array $data): ?string
    {
        if ((int) $data['kk_id'] <= 0 || $data['nik'] === '' || $data['nama_lengkap'] === '') {
            return 'Kartu Keluarga, NIK, dan Nama Lengkap wajib diisi.';
        }

        if (!in_array($data['jenis_kelamin'], ['L', 'P'], true)) {
            return 'Jenis kelamin tidak valid.';
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', (string) $data['tanggal_lahir']);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $data['tanggal_lahir']) {
            return 'Format tanggal lahir tidak valid.';
        }

        if (!in_array($data['kewarganegaraan'], ['WNI', 'WNA'], true)) {
            return 'Kewarganegaraan tidak valid.';
        }

        if (!in_array($data['agama'], PendudukModel::AGAMA_OPTIONS, true)) {
            return 'Pilihan agama tidak valid.';
        }

        if (!in_array($data['pendidikan_terakhir'], PendudukModel::PENDIDIKAN_OPTIONS, true)) {
            return 'Pilihan pendidikan terakhir tidak valid.';
        }

        if (trim((string) $data['pekerjaan']) === '') {
            return 'Pekerjaan wajib diisi.';
        }

        if (!in_array($data['status_perkawinan'], PendudukModel::STATUS_PERKAWINAN_OPTIONS, true)) {
            return 'Status perkawinan tidak valid.';
        }

        if (!in_array($data['status_hidup'], PendudukModel::STATUS_HIDUP_OPTIONS, true)) {
            return 'Status hidup tidak valid.';
        }

        return null;
    }
}

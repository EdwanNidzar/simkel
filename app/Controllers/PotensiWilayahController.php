<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\FasilitasModel;
use App\Models\UsahaModel;
use App\Models\WilayahModel;
use Throwable;

class PotensiWilayahController extends Controller
{
    private function canWriteRtLevel(): bool
    {
        return AuthMiddleware::hasRole([App::ROLE_KETUA_RT, App::ROLE_OPERATOR_KELURAHAN]);
    }

    private function canWriteKelurahanLevel(): bool
    {
        return AuthMiddleware::hasRole(App::ROLE_OPERATOR_KELURAHAN);
    }

    // =========================================================================
    // FASILITAS WILAYAH
    // =========================================================================

    public function fasilitas(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $kategori = (string) $this->input('kategori', '');
        $filterKelId = (int) $this->input('kelurahan_id', 0);
        $filterRtId = (int) $this->input('rt_id', 0);

        $fasilitasModel = new FasilitasModel();
        $wilayahModel = new WilayahModel();

        $filters = [
            'kategori' => $kategori !== '' ? $kategori : null,
            'kelurahan_id' => $filterKelId > 0 ? $filterKelId : null,
            'rt_id' => $filterRtId > 0 ? $filterRtId : null,
        ];

        $this->view('potensi/fasilitas', [
            'pageTitle' => 'Fasilitas Wilayah - ' . App::APP_NAME,
            'fasilitasList' => $fasilitasModel->getAllFasilitas($scope, $filters),
            'rekapKategori' => $fasilitasModel->getRekapFasilitasByKategori($scope),
            'kategoriOptions' => FasilitasModel::KATEGORI_FASILITAS,
            'kategoriLabels' => FasilitasModel::KATEGORI_FASILITAS_LABELS,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'filters' => [
                'kategori' => $kategori,
                'kelurahan_id' => $filterKelId,
                'rt_id' => $filterRtId,
            ],
            'canWrite' => $this->canWriteRtLevel(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeFasilitas(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/fasilitas');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $wilayahModel = new WilayahModel();

        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $rtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($rtId > 0 && !$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect('/potensi/fasilitas', 'danger', 'RT berada di luar batas wilayah Anda.');
        }

        $kategori = (string) $this->input('kategori', '');
        $subKategori = (string) $this->input('sub_kategori', '');
        $nama = (string) $this->input('nama_fasilitas', '');
        $alamat = (string) $this->input('alamat', '');
        $statusAktif = isset($_POST['status_aktif']) ? 1 : 0;

        if (!in_array($kategori, FasilitasModel::KATEGORI_FASILITAS, true) || $subKategori === '' || $nama === '') {
            $this->redirect('/potensi/fasilitas', 'warning', 'Kategori, Sub-kategori, dan Nama Fasilitas wajib diisi.');
        }

        try {
            (new FasilitasModel())->createFasilitas([
                'kelurahan_id' => $kelurahanId,
                'rt_id' => $rtId > 0 ? $rtId : null,
                'kategori' => $kategori,
                'sub_kategori' => $subKategori,
                'nama_fasilitas' => $nama,
                'alamat' => $alamat,
                'status_aktif' => $statusAktif,
            ]);
            $this->redirect('/potensi/fasilitas', 'success', 'Data fasilitas wilayah berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Gagal menyimpan data fasilitas wilayah.');
        }
    }

    public function updateFasilitas(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/fasilitas');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();
        $wilayahModel = new WilayahModel();

        if ($fasilitasModel->findFasilitasById((int) $id, $scope) === null) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Data fasilitas tidak ditemukan atau di luar wilayah Anda.');
        }

        $rtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($rtId > 0 && !$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect('/potensi/fasilitas', 'danger', 'RT berada di luar batas wilayah Anda.');
        }

        $kategori = (string) $this->input('kategori', '');
        $subKategori = (string) $this->input('sub_kategori', '');
        $nama = (string) $this->input('nama_fasilitas', '');
        $alamat = (string) $this->input('alamat', '');
        $statusAktif = isset($_POST['status_aktif']) ? 1 : 0;

        if (!in_array($kategori, FasilitasModel::KATEGORI_FASILITAS, true) || $subKategori === '' || $nama === '') {
            $this->redirect('/potensi/fasilitas', 'warning', 'Kategori, Sub-kategori, dan Nama Fasilitas wajib diisi.');
        }

        try {
            $fasilitasModel->updateFasilitas((int) $id, [
                'rt_id' => $rtId > 0 ? $rtId : null,
                'kategori' => $kategori,
                'sub_kategori' => $subKategori,
                'nama_fasilitas' => $nama,
                'alamat' => $alamat,
                'status_aktif' => $statusAktif,
            ]);
            $this->redirect('/potensi/fasilitas', 'success', 'Data fasilitas wilayah berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Gagal memperbarui fasilitas wilayah.');
        }
    }

    public function deleteFasilitas(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/fasilitas');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();

        if ($fasilitasModel->findFasilitasById((int) $id, $scope) === null) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Data fasilitas tidak ditemukan.');
        }

        try {
            $fasilitasModel->deleteFasilitas((int) $id);
            $this->redirect('/potensi/fasilitas', 'success', 'Data fasilitas wilayah berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/potensi/fasilitas', 'danger', 'Gagal menghapus fasilitas wilayah.');
        }
    }

    // =========================================================================
    // UMKM & INDUSTRI
    // =========================================================================

    public function umkm(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $skala = (string) $this->input('skala_usaha', '');
        $filterKelId = (int) $this->input('kelurahan_id', 0);
        $filterRtId = (int) $this->input('rt_id', 0);

        $usahaModel = new UsahaModel();
        $wilayahModel = new WilayahModel();

        $filters = [
            'skala_usaha' => $skala !== '' ? $skala : null,
            'kelurahan_id' => $filterKelId > 0 ? $filterKelId : null,
            'rt_id' => $filterRtId > 0 ? $filterRtId : null,
        ];

        $this->view('potensi/umkm_industri', [
            'pageTitle' => 'UMKM & Industri - ' . App::APP_NAME,
            'usahaList' => $usahaModel->getAllUsaha($scope, $filters),
            'summary' => $usahaModel->getSummaryUsaha($scope, $filters['kelurahan_id']),
            'skalaOptions' => UsahaModel::SKALA_OPTIONS,
            'skalaLabels' => UsahaModel::SKALA_LABELS,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'filters' => [
                'skala_usaha' => $skala,
                'kelurahan_id' => $filterKelId,
                'rt_id' => $filterRtId,
            ],
            'canWrite' => $this->canWriteRtLevel(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeUsaha(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/umkm');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/umkm', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $wilayahModel = new WilayahModel();

        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/potensi/umkm', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $rtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($rtId > 0 && !$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect('/potensi/umkm', 'danger', 'RT berada di luar batas wilayah Anda.');
        }

        $skala = (string) $this->input('skala_usaha', '');
        $jenis = (string) $this->input('jenis_usaha', '');
        $nama = (string) $this->input('nama_usaha', '');
        $alamat = (string) $this->input('alamat', '');
        $modal = (float) $this->input('perkiraan_modal', 0);
        $karyawan = (int) $this->input('jumlah_karyawan', 0);

        if (!in_array($skala, UsahaModel::SKALA_OPTIONS, true) || $jenis === '' || $nama === '') {
            $this->redirect('/potensi/umkm', 'warning', 'Skala usaha, jenis usaha, dan nama usaha wajib diisi.');
        }

        try {
            (new UsahaModel())->createUsaha([
                'kelurahan_id' => $kelurahanId,
                'rt_id' => $rtId > 0 ? $rtId : null,
                'skala_usaha' => $skala,
                'jenis_usaha' => $jenis,
                'nama_usaha' => $nama,
                'alamat' => $alamat,
                'perkiraan_modal' => $modal,
                'jumlah_karyawan' => $karyawan,
            ]);
            $this->redirect('/potensi/umkm', 'success', 'Data pelaku usaha berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/potensi/umkm', 'danger', 'Gagal menyimpan data pelaku usaha.');
        }
    }

    public function updateUsaha(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/umkm');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/umkm', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $usahaModel = new UsahaModel();
        $wilayahModel = new WilayahModel();

        if ($usahaModel->findUsahaById((int) $id, $scope) === null) {
            $this->redirect('/potensi/umkm', 'danger', 'Data usaha tidak ditemukan atau di luar wilayah Anda.');
        }

        $rtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($rtId > 0 && !$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $this->redirect('/potensi/umkm', 'danger', 'RT berada di luar batas wilayah Anda.');
        }

        $skala = (string) $this->input('skala_usaha', '');
        $jenis = (string) $this->input('jenis_usaha', '');
        $nama = (string) $this->input('nama_usaha', '');

        if (!in_array($skala, UsahaModel::SKALA_OPTIONS, true) || $jenis === '' || $nama === '') {
            $this->redirect('/potensi/umkm', 'warning', 'Skala usaha, jenis usaha, dan nama usaha wajib diisi.');
        }

        try {
            $usahaModel->updateUsaha((int) $id, [
                'rt_id' => $rtId > 0 ? $rtId : null,
                'skala_usaha' => $skala,
                'jenis_usaha' => $jenis,
                'nama_usaha' => $nama,
                'alamat' => (string) $this->input('alamat', ''),
                'perkiraan_modal' => (float) $this->input('perkiraan_modal', 0),
                'jumlah_karyawan' => (int) $this->input('jumlah_karyawan', 0),
            ]);
            $this->redirect('/potensi/umkm', 'success', 'Data pelaku usaha berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/potensi/umkm', 'danger', 'Gagal memperbarui data pelaku usaha.');
        }
    }

    public function deleteUsaha(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/umkm');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/umkm', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $usahaModel = new UsahaModel();

        if ($usahaModel->findUsahaById((int) $id, $scope) === null) {
            $this->redirect('/potensi/umkm', 'danger', 'Data pelaku usaha tidak ditemukan.');
        }

        try {
            $usahaModel->deleteUsaha((int) $id);
            $this->redirect('/potensi/umkm', 'success', 'Data pelaku usaha berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/potensi/umkm', 'danger', 'Gagal menghapus data pelaku usaha.');
        }
    }

    // =========================================================================
    // KELEMBAGAAN & ORGANISASI (PKK, LK, PARPOL)
    // =========================================================================

    public function lembaga(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $kategori = (string) $this->input('kategori', '');
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        $fasilitasModel = new FasilitasModel();
        $wilayahModel = new WilayahModel();

        $this->view('potensi/lembaga', [
            'pageTitle' => 'Kelembagaan & Organisasi - ' . App::APP_NAME,
            'lembagaList' => $fasilitasModel->getAllLembaga(
                $scope,
                $kategori !== '' ? $kategori : null,
                $filterKelId > 0 ? $filterKelId : null
            ),
            'kategoriOptions' => FasilitasModel::KATEGORI_LEMBAGA,
            'kategoriLabels' => FasilitasModel::KATEGORI_LEMBAGA_LABELS,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'filters' => [
                'kategori' => $kategori,
                'kelurahan_id' => $filterKelId,
            ],
            'canWrite' => $this->canWriteKelurahanLevel(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeLembaga(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/lembaga');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/lembaga', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/potensi/lembaga', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $kategori = (string) $this->input('kategori', '');
        $nama = (string) $this->input('nama_lembaga', '');
        $jumlah = (int) $this->input('jumlah_pengurus_anggota', 0);
        $keterangan = (string) $this->input('keterangan', '');

        if (!in_array($kategori, FasilitasModel::KATEGORI_LEMBAGA, true) || $nama === '') {
            $this->redirect('/potensi/lembaga', 'warning', 'Kategori dan Nama Lembaga wajib diisi.');
        }

        try {
            (new FasilitasModel())->createLembaga([
                'kelurahan_id' => $kelurahanId,
                'kategori' => $kategori,
                'nama_lembaga' => $nama,
                'jumlah_pengurus_anggota' => $jumlah,
                'keterangan' => $keterangan,
            ]);
            $this->redirect('/potensi/lembaga', 'success', 'Data lembaga/organisasi berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/potensi/lembaga', 'danger', 'Gagal menyimpan data lembaga.');
        }
    }

    public function updateLembaga(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/lembaga');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/lembaga', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();

        if ($fasilitasModel->findLembagaById((int) $id, $scope) === null) {
            $this->redirect('/potensi/lembaga', 'danger', 'Data lembaga tidak ditemukan.');
        }

        $kategori = (string) $this->input('kategori', '');
        $nama = (string) $this->input('nama_lembaga', '');

        if (!in_array($kategori, FasilitasModel::KATEGORI_LEMBAGA, true) || $nama === '') {
            $this->redirect('/potensi/lembaga', 'warning', 'Kategori dan Nama Lembaga wajib diisi.');
        }

        try {
            $fasilitasModel->updateLembaga((int) $id, [
                'kategori' => $kategori,
                'nama_lembaga' => $nama,
                'jumlah_pengurus_anggota' => (int) $this->input('jumlah_pengurus_anggota', 0),
                'keterangan' => (string) $this->input('keterangan', ''),
            ]);
            $this->redirect('/potensi/lembaga', 'success', 'Data lembaga berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/potensi/lembaga', 'danger', 'Gagal memperbarui data lembaga.');
        }
    }

    public function deleteLembaga(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/lembaga');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/lembaga', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();

        if ($fasilitasModel->findLembagaById((int) $id, $scope) === null) {
            $this->redirect('/potensi/lembaga', 'danger', 'Data lembaga tidak ditemukan.');
        }

        try {
            $fasilitasModel->deleteLembaga((int) $id);
            $this->redirect('/potensi/lembaga', 'success', 'Data lembaga berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/potensi/lembaga', 'danger', 'Gagal menghapus data lembaga.');
        }
    }

    // =========================================================================
    // SARPRAS / INVENTARIS KANTOR
    // =========================================================================

    public function sarpras(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $tahun = (int) $this->input('tahun', 0);
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        $fasilitasModel = new FasilitasModel();
        $wilayahModel = new WilayahModel();

        $inventarisList = $fasilitasModel->getAllInventaris(
            $scope,
            $tahun > 0 ? $tahun : null,
            $filterKelId > 0 ? $filterKelId : null
        );

        $totalBaik = 0;
        $totalKurang = 0;
        $totalRusak = 0;
        foreach ($inventarisList as $row) {
            $totalBaik += (int) $row['jumlah_baik'];
            $totalKurang += (int) $row['jumlah_kurang_baik'];
            $totalRusak += (int) $row['jumlah_rusak'];
        }

        $this->view('potensi/sarpras', [
            'pageTitle' => 'Sarpras & Inventaris Kantor - ' . App::APP_NAME,
            'inventarisList' => $inventarisList,
            'summary' => [
                'total_item' => count($inventarisList),
                'baik' => $totalBaik,
                'kurang_baik' => $totalKurang,
                'rusak' => $totalRusak,
            ],
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'filters' => [
                'tahun' => $tahun,
                'kelurahan_id' => $filterKelId,
            ],
            'canWrite' => $this->canWriteKelurahanLevel(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function storeInventaris(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/sarpras');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/sarpras', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/potensi/sarpras', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $nama = (string) $this->input('nama_barang', '');
        $tahun = (int) $this->input('tahun_pendataan', (int) date('Y'));
        if ($nama === '' || $tahun < 2000 || $tahun > 2100) {
            $this->redirect('/potensi/sarpras', 'warning', 'Nama barang dan tahun pendataan wajib diisi.');
        }

        try {
            (new FasilitasModel())->createInventaris([
                'kelurahan_id' => $kelurahanId,
                'nama_barang' => $nama,
                'jumlah_baik' => (int) $this->input('jumlah_baik', 0),
                'jumlah_kurang_baik' => (int) $this->input('jumlah_kurang_baik', 0),
                'jumlah_rusak' => (int) $this->input('jumlah_rusak', 0),
                'tahun_pendataan' => $tahun,
            ]);
            $this->redirect('/potensi/sarpras', 'success', 'Data inventaris kantor berhasil ditambahkan.');
        } catch (Throwable) {
            $this->redirect('/potensi/sarpras', 'danger', 'Gagal menyimpan inventaris kantor.');
        }
    }

    public function updateInventaris(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/sarpras');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/sarpras', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();

        if ($fasilitasModel->findInventarisById((int) $id, $scope) === null) {
            $this->redirect('/potensi/sarpras', 'danger', 'Data inventaris tidak ditemukan.');
        }

        $nama = (string) $this->input('nama_barang', '');
        $tahun = (int) $this->input('tahun_pendataan', (int) date('Y'));
        if ($nama === '' || $tahun < 2000 || $tahun > 2100) {
            $this->redirect('/potensi/sarpras', 'warning', 'Nama barang dan tahun pendataan wajib diisi.');
        }

        try {
            $fasilitasModel->updateInventaris((int) $id, [
                'nama_barang' => $nama,
                'jumlah_baik' => (int) $this->input('jumlah_baik', 0),
                'jumlah_kurang_baik' => (int) $this->input('jumlah_kurang_baik', 0),
                'jumlah_rusak' => (int) $this->input('jumlah_rusak', 0),
                'tahun_pendataan' => $tahun,
            ]);
            $this->redirect('/potensi/sarpras', 'success', 'Data inventaris kantor berhasil diperbarui.');
        } catch (Throwable) {
            $this->redirect('/potensi/sarpras', 'danger', 'Gagal memperbarui inventaris kantor.');
        }
    }

    public function deleteInventaris(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/potensi/sarpras');
        }

        if (!$this->verifyCsrf($this->tokenFromInput())) {
            $this->redirect('/potensi/sarpras', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $fasilitasModel = new FasilitasModel();

        if ($fasilitasModel->findInventarisById((int) $id, $scope) === null) {
            $this->redirect('/potensi/sarpras', 'danger', 'Data inventaris tidak ditemukan.');
        }

        try {
            $fasilitasModel->deleteInventaris((int) $id);
            $this->redirect('/potensi/sarpras', 'success', 'Data inventaris kantor berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/potensi/sarpras', 'danger', 'Gagal menghapus inventaris kantor.');
        }
    }

    private function tokenFromInput(): ?string
    {
        $token = $this->input('_csrf_token');
        return is_string($token) ? $token : null;
    }
}

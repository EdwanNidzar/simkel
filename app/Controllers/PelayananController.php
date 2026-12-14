<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\PelayananModel;
use App\Models\PendudukModel;
use App\Models\WilayahModel;
use DateTimeImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

class PelayananController extends Controller
{
    private function canWrite(): bool
    {
        return AuthMiddleware::hasRole(App::ROLE_OPERATOR_KELURAHAN);
    }

    public function index(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', 0);
        $tahun = (int) $this->input('tahun', 0);
        $kategori = (string) $this->input('kategori', '');
        $status = (string) $this->input('status_pengajuan', '');
        $filterKelId = (int) $this->input('kelurahan_id', 0);
        $activeTab = $this->input('tab') === 'rekap' ? 'rekap' : 'transaksi';

        $pelayananModel = new PelayananModel();
        $wilayahModel = new WilayahModel();

        $filters = [
            'kelurahan_id' => $filterKelId > 0 ? $filterKelId : null,
            'bulan' => ($bulan >= 1 && $bulan <= 12) ? $bulan : null,
            'tahun' => ($tahun >= 2000 && $tahun <= 2100) ? $tahun : null,
            'kategori' => $kategori !== '' ? $kategori : null,
            'status_pengajuan' => $status !== '' ? $status : null,
        ];

        $transaksiList = $pelayananModel->getAllTransaksi($scope, $filters);
        $rekapLayanan = $pelayananModel->getRekapPerLayanan(
            $scope,
            $filters['bulan'],
            $filters['tahun'],
            $filters['kelurahan_id']
        );
        $summary = $pelayananModel->getSummaryCounts(
            $scope,
            $filters['bulan'],
            $filters['tahun'],
            $filters['kelurahan_id']
        );

        $this->view('pelayanan/index', [
            'pageTitle' => 'Pelayanan Administrasi & Surat - ' . App::APP_NAME,
            'transaksiList' => $transaksiList,
            'rekapLayanan' => $rekapLayanan,
            'summary' => $summary,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'kategoriOptions' => PelayananModel::KATEGORI_OPTIONS,
            'statusOptions' => PelayananModel::STATUS_OPTIONS,
            'filters' => [
                'kelurahan_id' => $filterKelId,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'kategori' => $kategori,
                'status_pengajuan' => $status,
            ],
            'activeTab' => $activeTab,
            'canWrite' => $this->canWrite(),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function createForm(): void
    {
        $scope = AuthMiddleware::scope();
        $pelayananModel = new PelayananModel();
        $wilayahModel = new WilayahModel();
        $pendudukModel = new PendudukModel();

        $this->view('pelayanan/form', [
            'pageTitle' => 'Tambah Transaksi Pelayanan - ' . App::APP_NAME,
            'mode' => 'create',
            'transaksi' => null,
            'jenisOptions' => $pelayananModel->getMasterJenisPelayanan(),
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'pendudukOptions' => $pendudukModel->getPendudukOptions($scope, true),
            'statusOptions' => PelayananModel::STATUS_OPTIONS,
        ]);
    }

    public function store(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pelayanan');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pelayanan/tambah', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $kelurahanId = (int) ($scope['kelurahan_id'] ?? 0);
        if ($kelurahanId <= 0) {
            $this->redirect('/pelayanan', 'danger', 'Akun tidak terikat pada kelurahan tertentu.');
        }

        $pelayananModel = new PelayananModel();
        $wilayahModel = new WilayahModel();
        $pendudukModel = new PendudukModel();

        $payload = $this->collectTransaksiInput();
        $error = $this->validateTransaksiPayload($payload, $pelayananModel);

        if ($error !== null) {
            $this->setOldInput($payload);
            $this->redirect('/pelayanan/tambah', 'warning', $error);
        }

        if ($payload['rt_id'] > 0 && !$wilayahModel->rtAllowedInScope($payload['rt_id'], $scope)) {
            $this->setOldInput($payload);
            $this->redirect('/pelayanan/tambah', 'danger', 'RT yang dipilih berada di luar kelurahan Anda.');
        }

        if ($payload['penduduk_id'] > 0 && $pendudukModel->findPendudukById($payload['penduduk_id'], $scope) === null) {
            $this->setOldInput($payload);
            $this->redirect('/pelayanan/tambah', 'danger', 'Penduduk berada di luar wilayah kelurahan Anda.');
        }

        if ($payload['nomor_surat'] === '') {
            $payload['nomor_surat'] = $pelayananModel->generateNomorSurat(
                $kelurahanId,
                $payload['jenis_pelayanan_id'],
                $payload['tanggal_pengajuan']
            );
        }

        $payload['kelurahan_id'] = $kelurahanId;

        try {
            $newId = $pelayananModel->createTransaksi($payload);
            $this->redirect('/pelayanan', 'success', 'Transaksi pelayanan berhasil dicatat (ID #' . $newId . ').');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect('/pelayanan/tambah', 'danger', 'Gagal menyimpan transaksi pelayanan.');
        }
    }

    public function editForm(string $id): void
    {
        $scope = AuthMiddleware::scope();
        $pelayananModel = new PelayananModel();
        $wilayahModel = new WilayahModel();
        $pendudukModel = new PendudukModel();

        $transaksi = $pelayananModel->findTransaksiById((int) $id, $scope);
        if ($transaksi === null) {
            $this->redirect('/pelayanan', 'danger', 'Data pelayanan tidak ditemukan atau berada di luar wilayah Anda.');
        }

        $this->view('pelayanan/form', [
            'pageTitle' => 'Edit Transaksi Pelayanan - ' . App::APP_NAME,
            'mode' => 'edit',
            'transaksi' => $transaksi,
            'jenisOptions' => $pelayananModel->getMasterJenisPelayanan(),
            'rtOptions' => $wilayahModel->getRtOptions($scope),
            'pendudukOptions' => $pendudukModel->getPendudukOptions($scope, false),
            'statusOptions' => PelayananModel::STATUS_OPTIONS,
        ]);
    }

    public function update(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pelayanan');
        }

        $transaksiId = (int) $id;
        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect("/pelayanan/{$transaksiId}/edit", 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pelayananModel = new PelayananModel();
        $wilayahModel = new WilayahModel();
        $pendudukModel = new PendudukModel();

        $existing = $pelayananModel->findTransaksiById($transaksiId, $scope);
        if ($existing === null) {
            $this->redirect('/pelayanan', 'danger', 'Data pelayanan tidak ditemukan atau di luar wilayah Anda.');
        }

        $payload = $this->collectTransaksiInput();
        $error = $this->validateTransaksiPayload($payload, $pelayananModel);
        if ($error !== null) {
            $this->setOldInput($payload);
            $this->redirect("/pelayanan/{$transaksiId}/edit", 'warning', $error);
        }

        if ($payload['rt_id'] > 0 && !$wilayahModel->rtAllowedInScope($payload['rt_id'], $scope)) {
            $this->setOldInput($payload);
            $this->redirect("/pelayanan/{$transaksiId}/edit", 'danger', 'RT yang dipilih berada di luar kelurahan Anda.');
        }

        if ($payload['penduduk_id'] > 0 && $pendudukModel->findPendudukById($payload['penduduk_id'], $scope) === null) {
            $this->setOldInput($payload);
            $this->redirect("/pelayanan/{$transaksiId}/edit", 'danger', 'Penduduk berada di luar wilayah kelurahan Anda.');
        }

        if ($payload['nomor_surat'] === '') {
            $payload['nomor_surat'] = $pelayananModel->generateNomorSurat(
                (int) $existing['kelurahan_id'],
                $payload['jenis_pelayanan_id'],
                $payload['tanggal_pengajuan']
            );
        }

        try {
            $pelayananModel->updateTransaksi($transaksiId, $payload);
            $this->redirect('/pelayanan', 'success', 'Data transaksi pelayanan berhasil diperbarui.');
        } catch (Throwable) {
            $this->setOldInput($payload);
            $this->redirect("/pelayanan/{$transaksiId}/edit", 'danger', 'Gagal memperbarui transaksi pelayanan.');
        }
    }

    public function delete(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/pelayanan');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/pelayanan', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pelayananModel = new PelayananModel();

        if ($pelayananModel->findTransaksiById((int) $id, $scope) === null) {
            $this->redirect('/pelayanan', 'danger', 'Data pelayanan tidak ditemukan.');
        }

        try {
            $pelayananModel->deleteTransaksi((int) $id);
            $this->redirect('/pelayanan', 'success', 'Data transaksi pelayanan berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/pelayanan', 'danger', 'Gagal menghapus transaksi pelayanan.');
        }
    }

    public function cetakSurat(string $id): void
    {
        $scope = AuthMiddleware::scope();
        $pelayananModel = new PelayananModel();

        $transaksi = $pelayananModel->findTransaksiById((int) $id, $scope);
        if ($transaksi === null) {
            $this->redirect('/pelayanan', 'danger', 'Data pelayanan tidak ditemukan atau di luar wilayah Anda.');
        }

        $isPdf = $this->input('format') === 'pdf';
        $viewPath = dirname(__DIR__) . '/Views/pelayanan/cetak_surat.php';

        if ($isPdf) {
            ob_start();
            $surat = $transaksi;
            require $viewPath;
            $html = (string) ob_get_clean();

            $options = new Options();
            $options->set('defaultFont', 'DejaVu Serif');
            $options->set('isRemoteEnabled', false);

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $rawNo = (string) ($transaksi['nomor_surat'] ?: ('surat-' . $transaksi['id']));
            $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $rawNo) ?: ('surat-' . $transaksi['id']);

            $dompdf->stream($safeName . '.pdf', ['Attachment' => false]);
            exit;
        }

        $this->view('pelayanan/cetak_surat', [
            'pageTitle' => 'Cetak Surat - ' . $transaksi['nama_layanan'],
            'surat' => $transaksi,
            'isPdf' => false,
        ], false);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectTransaksiInput(): array
    {
        return [
            'jenis_pelayanan_id' => (int) $this->input('jenis_pelayanan_id', 0),
            'penduduk_id' => (int) $this->input('penduduk_id', 0),
            'rt_id' => (int) $this->input('rt_id', 0),
            'nama_pemohon' => (string) $this->input('nama_pemohon', ''),
            'nomor_surat' => (string) $this->input('nomor_surat', ''),
            'tanggal_pengajuan' => (string) $this->input('tanggal_pengajuan', date('Y-m-d')),
            'status_pengajuan' => (string) $this->input('status_pengajuan', 'selesai'),
            'keterangan' => (string) $this->input('keterangan', ''),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateTransaksiPayload(array $data, PelayananModel $pelayananModel): ?string
    {
        if ((int) $data['jenis_pelayanan_id'] <= 0 || $pelayananModel->findJenisPelayananById((int) $data['jenis_pelayanan_id']) === null) {
            return 'Jenis pelayanan wajib dipilih.';
        }

        if (trim((string) $data['nama_pemohon']) === '') {
            return 'Nama pemohon wajib diisi.';
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', (string) $data['tanggal_pengajuan']);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $data['tanggal_pengajuan']) {
            return 'Format tanggal pengajuan tidak valid.';
        }

        if (!in_array($data['status_pengajuan'], PelayananModel::STATUS_OPTIONS, true)) {
            return 'Status pengajuan tidak valid.';
        }

        return null;
    }
}

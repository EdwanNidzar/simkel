<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\FasilitasModel;
use App\Models\LaporanModel;
use App\Models\MutasiModel;
use App\Models\PegawaiModel;
use App\Models\PelayananModel;
use App\Models\PendudukModel;
use App\Models\UsahaModel;
use App\Models\WilayahModel;
use Throwable;

class LaporanRtController extends Controller
{
    public function blangkoRt(?string $tahun = null, ?string $bulan = null): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulanInt = $bulan !== null ? (int) $bulan : (int) $this->input('bulan', (int) date('n'));
        $tahunInt = $tahun !== null ? (int) $tahun : (int) $this->input('tahun', (int) date('Y'));
        if ($bulanInt < 1 || $bulanInt > 12) {
            $bulanInt = (int) date('n');
        }
        if ($tahunInt < 2000 || $tahunInt > 2100) {
            $tahunInt = (int) date('Y');
        }

        $wilayahModel = new WilayahModel();
        $rtOptions = $wilayahModel->getRtOptions($scope);

        $selectedRtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($selectedRtId <= 0 || !$wilayahModel->rtAllowedInScope($selectedRtId, $scope)) {
            $selectedRtId = !empty($rtOptions[0]['id']) ? (int) $rtOptions[0]['id'] : 0;
        }

        $rtDetail = $selectedRtId > 0 ? $wilayahModel->findRtDetail($selectedRtId) : null;
        if ($rtDetail === null) {
            $this->redirect('/dashboard', 'warning', 'Belum ada data RT pada lingkup wilayah Anda.');
        }

        $rtScope = [
            'level' => 'rt',
            'kelurahan_id' => (int) $rtDetail['kelurahan_id'],
            'rw_id' => (int) $rtDetail['rw_id'],
            'rt_id' => $selectedRtId,
        ];

        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();
        $laporanModel = new LaporanModel();
        $fasilitasModel = new FasilitasModel();
        $usahaModel = new UsahaModel();

        $laporan = $laporanModel->findLaporanRt($selectedRtId, $bulanInt, $tahunInt);
        $statusLaporan = (string) ($laporan['status_laporan'] ?? 'belum_dibuat');

        $demografi = $pendudukModel->getStatistikDemografi($rtScope);
        $mutasi = $mutasiModel->getRekapMutasiBulanan($rtScope, $bulanInt, $tahunInt);
        $sampahList = $pendudukModel->getAllRetribusiSampah($rtScope);
        $kriminalitasList = $laporanModel->getKriminalitasForLaporan($laporan !== null ? (int) $laporan['id'] : null);
        $fasilitasList = $fasilitasModel->getAllFasilitas($rtScope);
        $usahaList = $usahaModel->getAllUsaha($rtScope);
        $wargaMiskinList = $pendudukModel->getAllWargaMiskin($rtScope);

        $isKetuaRt = AuthMiddleware::hasRole(App::ROLE_KETUA_RT);
        $isOperatorKel = AuthMiddleware::hasRole(App::ROLE_OPERATOR_KELURAHAN);

        $canEditRt = $isKetuaRt && in_array($statusLaporan, ['belum_dibuat', 'draft', 'revisi'], true);
        $canVerify = $isOperatorKel && $laporan !== null;

        $this->view('laporan/blangko_rt', [
            'pageTitle' => "Blangko RT {$rtDetail['nomor_rt']} ({$bulanInt}/{$tahunInt}) - " . App::APP_NAME,
            'rtDetail' => $rtDetail,
            'rtOptions' => $rtOptions,
            'selectedRtId' => $selectedRtId,
            'bulan' => $bulanInt,
            'tahun' => $tahunInt,
            'laporan' => $laporan,
            'statusLaporan' => $statusLaporan,
            'demografi' => $demografi,
            'mutasi' => $mutasi,
            'sampahList' => $sampahList,
            'kriminalitasList' => $kriminalitasList,
            'fasilitasList' => $fasilitasList,
            'usahaList' => $usahaList,
            'wargaMiskinList' => $wargaMiskinList,
            'canEditRt' => $canEditRt,
            'canVerify' => $canVerify,
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function saveKriminalitas(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/laporan/blangko-rt');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/laporan/blangko-rt', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];
        $rtId = (int) ($scope['rt_id'] ?? 0);
        $kelId = (int) ($scope['kelurahan_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $backUrl = "/laporan/blangko-rt/{$tahun}/{$bulan}";

        if ($rtId <= 0 || $kelId <= 0 || $bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            $this->redirect('/laporan/blangko-rt', 'danger', 'Parameter periode atau wilayah RT tidak valid.');
        }

        $laporanModel = new LaporanModel();
        $laporan = $laporanModel->findOrCreateLaporanRt($kelId, $rtId, $bulan, $tahun, $userId > 0 ? $userId : null);

        if (in_array($laporan['status_laporan'] ?? '', ['dikirim', 'disetujui'], true)) {
            $this->redirect($backUrl, 'warning', 'Laporan sudah dikirim/disetujui sehingga tidak dapat diubah.');
        }

        $rows = $_POST['krim'] ?? [];
        if (!is_array($rows)) {
            $this->redirect($backUrl, 'warning', 'Data kriminalitas tidak valid.');
        }

        try {
            $laporanModel->saveKriminalitasBatch((int) $laporan['id'], $rows);
            $this->redirect($backUrl . '#bagian-kriminalitas', 'success', 'Data gangguan keamanan (Sheet 4) berhasil disimpan.');
        } catch (Throwable) {
            $this->redirect($backUrl, 'danger', 'Gagal menyimpan data kriminalitas.');
        }
    }

    public function kirimLaporan(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/laporan/blangko-rt');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/laporan/blangko-rt', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];
        $rtId = (int) ($scope['rt_id'] ?? 0);
        $kelId = (int) ($scope['kelurahan_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $keterangan = (string) $this->input('keterangan_pengiriman', '');
        $backUrl = "/laporan/blangko-rt/{$tahun}/{$bulan}";

        if ($rtId <= 0 || $kelId <= 0 || $bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            $this->redirect('/laporan/blangko-rt', 'danger', 'Parameter periode atau wilayah RT tidak valid.');
        }

        $laporanModel = new LaporanModel();

        try {
            $laporan = $laporanModel->findOrCreateLaporanRt($kelId, $rtId, $bulan, $tahun, $userId > 0 ? $userId : null);
            if (($laporan['status_laporan'] ?? '') === 'disetujui') {
                $this->redirect($backUrl, 'info', 'Laporan periode ini sudah disetujui oleh Kelurahan.');
            }

            $laporanModel->kirimLaporanRt((int) $laporan['id'], $keterangan);
            $this->redirect($backUrl, 'success', 'Laporan bulanan berhasil dikirim ke Operator Kelurahan.');
        } catch (Throwable) {
            $this->redirect($backUrl, 'danger', 'Gagal mengirim laporan ke kelurahan.');
        }
    }

    public function verifikasiLaporan(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/laporan/status-setoran');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/laporan/status-setoran', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $laporanModel = new LaporanModel();

        $laporan = $laporanModel->findLaporanById((int) $id, $scope);
        if ($laporan === null) {
            $this->redirect('/laporan/status-setoran', 'danger', 'Laporan tidak ditemukan atau berada di luar kelurahan Anda.');
        }

        $statusBaru = (string) $this->input('status_laporan', '');
        $catatan = (string) $this->input('catatan', '');
        $redirectTo = (string) $this->input('redirect_to', '');

        $target = (str_starts_with($redirectTo, '/') && !str_starts_with($redirectTo, '//') && !str_contains($redirectTo, '://'))
            ? $redirectTo
            : "/laporan/status-setoran?bulan={$laporan['bulan']}&tahun={$laporan['tahun']}";

        if (!in_array($statusBaru, ['disetujui', 'revisi'], true)) {
            $this->redirect($target, 'warning', 'Status verifikasi tidak valid.');
        }

        try {
            $laporanModel->verifikasiLaporan((int) $id, $statusBaru, $catatan);
            $msg = $statusBaru === 'disetujui'
                ? 'Laporan RT telah disetujui.'
                : 'Laporan RT dikembalikan untuk revisi.';
            $this->redirect($target, 'success', $msg);
        } catch (Throwable) {
            $this->redirect($target, 'danger', 'Gagal memverifikasi laporan.');
        }
    }

    public function statusSetoran(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $laporanModel = new LaporanModel();
        $wilayahModel = new WilayahModel();

        $setoranList = $laporanModel->getStatusSetoranRt(
            $scope,
            $bulan,
            $tahun,
            $filterKelId > 0 ? $filterKelId : null
        );
        $ringkasan = $laporanModel->getRingkasanStatusSetoran($setoranList);

        $this->view('laporan/status_setoran', [
            'pageTitle' => 'Monitoring Status Setoran Laporan - ' . App::APP_NAME,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'filterKelId' => $filterKelId,
            'setoranList' => $setoranList,
            'ringkasan' => $ringkasan,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'canVerify' => AuthMiddleware::hasRole(App::ROLE_OPERATOR_KELURAHAN),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function rekapKelurahan(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $effectiveScope = $scope;
        $selectedKel = null;
        $wilayahModel = new WilayahModel();

        if (($scope['level'] ?? '') === 'kecamatan' && $filterKelId > 0) {
            $selectedKel = $wilayahModel->findKelurahanById($filterKelId);
            if ($selectedKel !== null) {
                $effectiveScope = [
                    'level' => 'kelurahan',
                    'kelurahan_id' => $filterKelId,
                    'rw_id' => null,
                    'rt_id' => null,
                ];
            }
        } elseif (!empty($scope['kelurahan_id'])) {
            $selectedKel = $wilayahModel->findKelurahanById((int) $scope['kelurahan_id']);
        }

        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();
        $pelayananModel = new PelayananModel();
        $pegawaiModel = new PegawaiModel();
        $fasilitasModel = new FasilitasModel();
        $usahaModel = new UsahaModel();
        $laporanModel = new LaporanModel();

        $setoranList = $laporanModel->getStatusSetoranRt($effectiveScope, $bulan, $tahun, null);

        $this->view('laporan/rekap_kelurahan', [
            'pageTitle' => 'Rekapitulasi Kelurahan / Kecamatan - ' . App::APP_NAME,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'filterKelId' => $filterKelId,
            'selectedKel' => $selectedKel,
            'kelurahanOptions' => $wilayahModel->getKelurahanOptions($scope),
            'demografi' => $pendudukModel->getStatistikDemografi($effectiveScope),
            'mutasi' => $mutasiModel->getRekapMutasiBulanan($effectiveScope, $bulan, $tahun),
            'pelayananSummary' => $pelayananModel->getSummaryCounts($effectiveScope, $bulan, $tahun, null),
            'rekapLayanan' => $pelayananModel->getRekapPerLayanan($effectiveScope, $bulan, $tahun, null),
            'pegawaiSummary' => $pegawaiModel->getSummaryPegawai($effectiveScope, null),
            'absensiList' => $pegawaiModel->getRekapKehadiranBulanan($effectiveScope, $bulan, $tahun, null, null),
            'rekapFasilitas' => $fasilitasModel->getRekapFasilitasByKategori($effectiveScope),
            'usahaSummary' => $usahaModel->getSummaryUsaha($effectiveScope, null),
            'lembagaList' => $fasilitasModel->getAllLembaga($effectiveScope),
            'inventarisList' => $fasilitasModel->getAllInventaris($effectiveScope, $tahun),
            'kriminalitasList' => $laporanModel->getRekapKriminalitasWilayah($effectiveScope, $bulan, $tahun, null),
            'kegiatanList' => $pegawaiModel->getAllKegiatan($effectiveScope, $bulan, $tahun, null),
            'setoranList' => $setoranList,
            'setoranRingkasan' => $laporanModel->getRingkasanStatusSetoran($setoranList),
            'scope' => $scope,
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\MutasiModel;
use App\Models\PendudukModel;
use DateTimeImmutable;
use Throwable;

class MutasiController extends Controller
{
    private function canWrite(): bool
    {
        return AuthMiddleware::hasRole([App::ROLE_KETUA_RT, App::ROLE_OPERATOR_KELURAHAN]);
    }

    public function index(): void
    {
        $scope = AuthMiddleware::scope();
        $user = AuthMiddleware::user() ?? [];

        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $jenisFilter = (string) $this->input('jenis', '');

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $mutasiModel = new MutasiModel();
        $pendudukModel = new PendudukModel();

        $rekap = $mutasiModel->getRekapMutasiBulanan($scope, $bulan, $tahun);
        $mutasiList = $mutasiModel->getAllMutasi(
            $scope,
            $bulan,
            $tahun,
            $jenisFilter !== '' ? $jenisFilter : null
        );
        $pendudukOptions = $this->canWrite() ? $pendudukModel->getPendudukOptions($scope, false) : [];

        $this->view('mutasi/index', [
            'pageTitle' => 'Mutasi Penduduk - ' . App::APP_NAME,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jenisFilter' => $jenisFilter,
            'rekap' => $rekap,
            'mutasiList' => $mutasiList,
            'pendudukOptions' => $pendudukOptions,
            'jenisOptions' => MutasiModel::JENIS_MUTASI_OPTIONS,
            'jenisLabels' => MutasiModel::JENIS_MUTASI_LABELS,
            'canWrite' => $this->canWrite(),
            'territoryLabel' => AuthMiddleware::territoryLabel($user),
        ]);
    }

    public function store(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/mutasi');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/mutasi', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();

        $pendudukId = (int) $this->input('penduduk_id', 0);
        $jenisMutasi = (string) $this->input('jenis_mutasi', '');
        $tanggal = (string) $this->input('tanggal_peristiwa', '');
        $keterangan = (string) $this->input('keterangan', '');

        $penduduk = $pendudukModel->findPendudukById($pendudukId, $scope);
        if ($penduduk === null) {
            $this->redirect('/mutasi', 'danger', 'Penduduk tidak ditemukan atau berada di luar wilayah Anda.');
        }

        if (!in_array($jenisMutasi, MutasiModel::JENIS_MUTASI_OPTIONS, true)) {
            $this->redirect('/mutasi', 'warning', 'Jenis mutasi tidak valid.');
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $tanggal) {
            $this->redirect('/mutasi', 'warning', 'Format tanggal peristiwa tidak valid.');
        }

        try {
            $mutasiModel->createMutasi([
                'penduduk_id' => $pendudukId,
                'rt_id' => (int) $penduduk['rt_id'],
                'jenis_mutasi' => $jenisMutasi,
                'tanggal_peristiwa' => $tanggal,
                'keterangan' => $keterangan,
            ]);

            $redirectBulan = (int) $parsedDate->format('n');
            $redirectTahun = (int) $parsedDate->format('Y');
            $this->redirect(
                "/mutasi?bulan={$redirectBulan}&tahun={$redirectTahun}",
                'success',
                'Peristiwa mutasi berhasil dicatat.'
            );
        } catch (Throwable) {
            $this->redirect('/mutasi', 'danger', 'Gagal mencatat peristiwa mutasi.');
        }
    }

    public function delete(string $id): void
    {
        if (!$this->isPost()) {
            $this->redirect('/mutasi');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/mutasi', 'danger', 'Token keamanan tidak valid.');
        }

        $scope = AuthMiddleware::scope();
        $mutasiModel = new MutasiModel();

        try {
            $ok = $mutasiModel->deleteMutasi((int) $id, $scope);
            if (!$ok) {
                $this->redirect('/mutasi', 'danger', 'Data mutasi tidak ditemukan atau di luar wilayah Anda.');
            }
            $this->redirect('/mutasi', 'success', 'Data mutasi berhasil dihapus.');
        } catch (Throwable) {
            $this->redirect('/mutasi', 'danger', 'Gagal menghapus data mutasi.');
        }
    }
}

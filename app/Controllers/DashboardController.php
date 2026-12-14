<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Config\Database;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\MutasiModel;
use App\Models\PendudukModel;
use PDO;
use Throwable;

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = AuthMiddleware::user() ?? [];
        $scope = AuthMiddleware::scope();
        $territory = AuthMiddleware::territoryLabel($user);

        $stats = $this->loadSummaryStats($scope);
        $demografi = null;
        $rekapMutasi = null;

        if ($stats['connected']) {
            try {
                $pdo = Database::getConnection();
                $pendudukModel = new PendudukModel($pdo);
                $mutasiModel = new MutasiModel($pdo);

                $demografi = $pendudukModel->getStatistikDemografi($scope);
                $rekapMutasi = $mutasiModel->getRekapMutasiBulanan($scope, (int) date('n'), (int) date('Y'));
            } catch (Throwable) {
                $demografi = null;
                $rekapMutasi = null;
            }
        }

        $this->view('dashboard/index', [
            'pageTitle' => 'Dashboard - ' . App::APP_NAME,
            'scope' => $scope,
            'territoryLabel' => $territory,
            'stats' => $stats['data'],
            'dbConnected' => $stats['connected'],
            'dbError' => $stats['error'],
            'demografi' => $demografi,
            'rekapMutasi' => $rekapMutasi,
            'rbacMatrix' => $this->getRbacMatrix(),
        ]);
    }

    /**
     * Mengambil ringkasan statistik read-only sesuai batas wilayah user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array{connected: bool, error: string|null, data: array<string, int|null>}
     */
    private function loadSummaryStats(array $scope): array
    {
        $empty = [
            'total_kelurahan' => null,
            'total_rw' => null,
            'total_rt' => null,
            'total_kk' => null,
            'total_penduduk' => null,
            'total_laporan' => null,
        ];

        try {
            $pdo = Database::getConnection();

            return [
                'connected' => true,
                'error' => null,
                'data' => [
                    'total_kelurahan' => $this->countScopedKelurahan($pdo, $scope),
                    'total_rw' => $this->countScopedRw($pdo, $scope),
                    'total_rt' => $this->countScopedRt($pdo, $scope),
                    'total_kk' => $this->countScopedKk($pdo, $scope),
                    'total_penduduk' => $this->countScopedPenduduk($pdo, $scope),
                    'total_laporan' => $this->countScopedLaporan($pdo, $scope),
                ],
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'error' => $e->getMessage(),
                'data' => $empty,
            ];
        }
    }

    private function countScopedKelurahan(PDO $pdo, array $scope): int
    {
        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kelurahan WHERE id = :kid');
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM kelurahan')->fetchColumn();
    }

    private function countScopedRw(PDO $pdo, array $scope): int
    {
        if ($scope['rw_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM rw WHERE id = :rwid');
            $stmt->execute(['rwid' => $scope['rw_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM rw WHERE kelurahan_id = :kid');
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM rw')->fetchColumn();
    }

    private function countScopedRt(PDO $pdo, array $scope): int
    {
        if ($scope['rt_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM rt WHERE id = :rtid');
            $stmt->execute(['rtid' => $scope['rt_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['rw_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM rt WHERE rw_id = :rwid');
            $stmt->execute(['rwid' => $scope['rw_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM rt INNER JOIN rw ON rw.id = rt.rw_id WHERE rw.kelurahan_id = :kid'
            );
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM rt')->fetchColumn();
    }

    private function countScopedKk(PDO $pdo, array $scope): int
    {
        if ($scope['rt_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kartu_keluarga WHERE rt_id = :rtid');
            $stmt->execute(['rtid' => $scope['rt_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['rw_id'] !== null) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM kartu_keluarga kk INNER JOIN rt ON rt.id = kk.rt_id WHERE rt.rw_id = :rwid'
            );
            $stmt->execute(['rwid' => $scope['rw_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM kartu_keluarga kk
                 INNER JOIN rt ON rt.id = kk.rt_id
                 INNER JOIN rw ON rw.id = rt.rw_id
                 WHERE rw.kelurahan_id = :kid'
            );
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM kartu_keluarga')->fetchColumn();
    }

    private function countScopedPenduduk(PDO $pdo, array $scope): int
    {
        if ($scope['rt_id'] !== null) {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM penduduk p
                 INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
                 WHERE p.status_hidup = 'hidup' AND kk.rt_id = :rtid"
            );
            $stmt->execute(['rtid' => $scope['rt_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['rw_id'] !== null) {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM penduduk p
                 INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
                 INNER JOIN rt ON rt.id = kk.rt_id
                 WHERE p.status_hidup = 'hidup' AND rt.rw_id = :rwid"
            );
            $stmt->execute(['rwid' => $scope['rw_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM penduduk p
                 INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
                 INNER JOIN rt ON rt.id = kk.rt_id
                 INNER JOIN rw ON rw.id = rt.rw_id
                 WHERE p.status_hidup = 'hidup' AND rw.kelurahan_id = :kid"
            );
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query("SELECT COUNT(*) FROM penduduk WHERE status_hidup = 'hidup'")->fetchColumn();
    }

    private function countScopedLaporan(PDO $pdo, array $scope): int
    {
        if ($scope['rt_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM laporan_bulanan WHERE rt_id = :rtid');
            $stmt->execute(['rtid' => $scope['rt_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['rw_id'] !== null) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM laporan_bulanan lb INNER JOIN rt ON rt.id = lb.rt_id WHERE rt.rw_id = :rwid'
            );
            $stmt->execute(['rwid' => $scope['rw_id']]);
            return (int) $stmt->fetchColumn();
        }

        if ($scope['kelurahan_id'] !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM laporan_bulanan WHERE kelurahan_id = :kid');
            $stmt->execute(['kid' => $scope['kelurahan_id']]);
            return (int) $stmt->fetchColumn();
        }

        return (int) $pdo->query('SELECT COUNT(*) FROM laporan_bulanan')->fetchColumn();
    }

    /**
     * @return array<int, array{role: string, label: string, scope: string, hak_akses: string}>
     */
    private function getRbacMatrix(): array
    {
        return [
            [
                'role' => App::ROLE_ADMIN_KECAMATAN,
                'label' => App::roleLabel(App::ROLE_ADMIN_KECAMATAN),
                'scope' => 'Seluruh 12 Kelurahan di Kecamatan Banjarmasin Selatan',
                'hak_akses' => 'Rekapitulasi gabungan kecamatan, monitoring status setoran laporan bulanan, pelayanan, kepegawaian, dan potensi wilayah.',
            ],
            [
                'role' => App::ROLE_OPERATOR_KELURAHAN,
                'label' => App::roleLabel(App::ROLE_OPERATOR_KELURAHAN),
                'scope' => 'Seluruh RW & RT pada Kelurahan masing-masing',
                'hak_akses' => 'Pelayanan surat administrasi, kepegawaian/absensi ASN & PTT, kegiatan kelurahan, serta verifikasi laporan RT masuk.',
            ],
            [
                'role' => App::ROLE_KETUA_RW,
                'label' => App::roleLabel(App::ROLE_KETUA_RW),
                'scope' => 'Seluruh RT di bawah lingkup RW masing-masing',
                'hak_akses' => 'Monitoring kependudukan, mutasi warga, warga miskin, sampah, potensi wilayah, dan status setoran laporan RT di wilayah RW.',
            ],
            [
                'role' => App::ROLE_KETUA_RT,
                'label' => App::roleLabel(App::ROLE_KETUA_RT),
                'scope' => 'Wilayah RT spesifik milik Ketua RT bersangkutan',
                'hak_akses' => 'Pengelolaan KK & penduduk, mutasi, warga miskin, retribusi sampah, fasilitas/UMKM RT, dan pengisian Blangko Laporan Bulanan RT.',
            ],
        ];
    }
}

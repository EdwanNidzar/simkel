<?php

use App\Config\App;

/** @var array<string, mixed>|null $authUser */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var array<string, int|null> $stats */
/** @var bool $dbConnected */
/** @var string|null $dbError */
/** @var array<string, mixed>|null $demografi */
/** @var array<string, array{l: int, p: int, total: int}>|null $rekapMutasi */
/** @var array<int, array{role: string, label: string, scope: string, hak_akses: string}> $rbacMatrix */

$activeRole = (string) ($authUser['role'] ?? '');
$statCards = [
    ['title' => 'Kelurahan', 'value' => $stats['total_kelurahan'], 'icon' => 'bi-buildings', 'color' => 'primary'],
    ['title' => 'RW Aktif', 'value' => $stats['total_rw'], 'icon' => 'bi-signpost-2', 'color' => 'info'],
    ['title' => 'RT Aktif', 'value' => $stats['total_rt'], 'icon' => 'bi-house-door', 'color' => 'success'],
    ['title' => 'Kartu Keluarga', 'value' => $stats['total_kk'], 'icon' => 'bi-card-list', 'color' => 'warning'],
    ['title' => 'Penduduk Hidup', 'value' => $stats['total_penduduk'], 'icon' => 'bi-people', 'color' => 'danger'],
    ['title' => 'Laporan Bulanan', 'value' => $stats['total_laporan'], 'icon' => 'bi-journal-check', 'color' => 'secondary'],
];

$umurLabels = [];
$umurL = [];
$umurP = [];
$eduLabels = [];
$eduTotals = [];
$agamaLabels = [];
$agamaTotals = [];

if (is_array($demografi)) {
    foreach ($demografi['kelompok_umur'] as $row) {
        $umurLabels[] = $row['label'];
        $umurL[] = $row['l'];
        $umurP[] = $row['p'];
    }
    foreach ($demografi['pendidikan'] as $row) {
        if ($row['total'] > 0) {
            $eduLabels[] = $row['label'];
            $eduTotals[] = $row['total'];
        }
    }
    foreach ($demografi['agama'] as $row) {
        if ($row['total'] > 0) {
            $agamaLabels[] = $row['label'];
            $agamaTotals[] = $row['total'];
        }
    }
}

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Dashboard <?= App::e(App::APP_NAME) ?></h2>
        <p class="text-muted mb-0 small">
            Selamat datang, <strong><?= App::e((string) ($authUser['nama_lengkap'] ?? '-')) ?></strong>
            &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="<?= App::e(App::url('/penduduk')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-people-fill me-1"></i>Data KK &amp; Penduduk
        </a>
        <a href="<?= App::e(App::url('/penduduk/statistik')) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-pie-chart-fill me-1"></i>Statistik Lengkap
        </a>
        <a href="<?= App::e(App::url('/mutasi')) ?>" class="btn btn-outline-info btn-sm">
            <i class="bi bi-arrow-left-right me-1"></i>Mutasi
        </a>
        <span class="badge <?= App::e(App::roleBadgeClass($activeRole)) ?> fs-6 px-3 py-2">
            <i class="bi bi-shield-check me-1"></i><?= App::e(App::roleLabel($activeRole)) ?>
        </span>
    </div>
</div>

<?php if (!$dbConnected): ?>
    <div class="alert alert-warning border-warning-subtle shadow-sm mb-4">
        <div class="fw-semibold mb-1">
            <i class="bi bi-database-exclamation me-1"></i>Koneksi Database Belum Aktif
        </div>
        <div class="small mb-0">
            Pastikan layanan MySQL aktif dan database <code>simkel_banjarmasin</code> sudah diimpor.
            <?php if (!empty($dbError)): ?>
                <span class="text-muted">(Detail: <?= App::e($dbError) ?>)</span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($statCards as $card): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 stat-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold"><?= App::e($card['title']) ?></span>
                        <span class="stat-icon bg-<?= App::e($card['color']) ?>-subtle text-<?= App::e($card['color']) ?>">
                            <i class="bi <?= App::e($card['icon']) ?>"></i>
                        </span>
                    </div>
                    <div class="h4 fw-bold mb-0">
                        <?= $card['value'] !== null ? number_format((int) $card['value'], 0, ',', '.') : '-' ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (is_array($demografi)): ?>
    <?php $ringkasan = $demografi['ringkasan']; ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Komposisi Gender (Hidup)</div>
                        <div class="h5 fw-bold mb-1">
                            L: <?= number_format($ringkasan['laki_laki'], 0, ',', '.') ?> &bull;
                            P: <?= number_format($ringkasan['perempuan'], 0, ',', '.') ?>
                        </div>
                        <div class="small text-muted">
                            Pemilih Pemilu: <?= number_format($ringkasan['pemilih_total'], 0, ',', '.') ?> warga
                        </div>
                    </div>
                    <span class="stat-icon bg-primary-subtle text-primary" style="width:44px;height:44px;">
                        <i class="bi bi-gender-ambiguous fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Warga Miskin &amp; Lingkungan</div>
                        <div class="h5 fw-bold mb-1">
                            <?= number_format($ringkasan['warga_miskin'], 0, ',', '.') ?> Warga Miskin
                        </div>
                        <div class="small text-muted">
                            Bank Sampah: <?= number_format($ringkasan['anggota_bank_sampah'], 0, ',', '.') ?> KK &bull;
                            Langganan Gerobak: <?= number_format($ringkasan['sampah_langganan'], 0, ',', '.') ?> KK
                        </div>
                    </div>
                    <span class="stat-icon bg-warning-subtle text-warning" style="width:44px;height:44px;">
                        <i class="bi bi-recycle fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Mutasi Bulan Berjalan</div>
                        <?php if (is_array($rekapMutasi)): ?>
                            <div class="h5 fw-bold mb-1">
                                Akhir Bulan: <?= number_format($rekapMutasi['akhir_bulan']['total'], 0, ',', '.') ?>
                            </div>
                            <div class="small text-muted">
                                Lahir: <?= $rekapMutasi['lahir']['total'] ?> &bull;
                                Mati: <?= $rekapMutasi['mati']['total'] ?> &bull;
                                Datang: <?= $rekapMutasi['datang']['total'] ?> &bull;
                                Pindah: <?= $rekapMutasi['pindah']['total'] ?>
                            </div>
                        <?php else: ?>
                            <div class="h5 fw-bold mb-0">-</div>
                        <?php endif; ?>
                    </div>
                    <span class="stat-icon bg-info-subtle text-info" style="width:44px;height:44px;">
                        <i class="bi bi-arrow-left-right fs-4"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h3 class="h6 fw-bold mb-0">
                        <i class="bi bi-bar-chart-fill text-primary me-2"></i>Grafik Demografi Kelompok Umur (0 s/d 75+ Tahun)
                    </h3>
                    <a href="<?= App::e(App::url('/penduduk/statistik')) ?>" class="btn btn-sm btn-link text-decoration-none p-0">
                        Detail Tabel <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body">
                    <div style="height: 290px;">
                        <canvas id="chartDashUmur"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h3 class="h6 fw-bold mb-0">
                        <i class="bi bi-pie-chart-fill text-success me-2"></i>Komposisi Agama &amp; Pendidikan
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div style="height: 140px;">
                                <canvas id="chartDashAgama"></canvas>
                            </div>
                        </div>
                        <div class="col-12">
                            <div style="height: 140px;">
                                <canvas id="chartDashPendidikan"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-vcard text-primary me-2"></i>Profil Sesi &amp; Batas Wilayah (RBAC)
                </h3>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Nama Lengkap</dt>
                    <dd class="col-7 fw-semibold"><?= App::e((string) ($authUser['nama_lengkap'] ?? '-')) ?></dd>

                    <dt class="col-5 text-muted">Username</dt>
                    <dd class="col-7"><code><?= App::e((string) ($authUser['username'] ?? '-')) ?></code></dd>

                    <dt class="col-5 text-muted">Role Aktif</dt>
                    <dd class="col-7">
                        <span class="badge <?= App::e(App::roleBadgeClass($activeRole)) ?>">
                            <?= App::e(App::roleLabel($activeRole)) ?>
                        </span>
                    </dd>

                    <dt class="col-5 text-muted">Level Scope</dt>
                    <dd class="col-7 text-uppercase fw-semibold"><?= App::e($scope['level']) ?></dd>

                    <dt class="col-5 text-muted">Wilayah Kerja</dt>
                    <dd class="col-7"><?= App::e($territoryLabel) ?></dd>

                    <dt class="col-5 text-muted mb-0">Waktu Login</dt>
                    <dd class="col-7 mb-0"><?= App::e((string) ($authUser['login_at'] ?? '-')) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-bold mb-0">
                    <i class="bi bi-shield-lock text-success me-2"></i>Matriks Role-Based Access Control (4 Role)
                </h3>
                <span class="badge bg-light text-secondary border">Tahap 4 Aktif</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Role</th>
                                <th>Lingkup Wilayah</th>
                                <th>Hak Akses Utama</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rbacMatrix as $row): ?>
                                <?php $isCurrent = $row['role'] === $activeRole; ?>
                                <tr class="<?= $isCurrent ? 'table-primary' : '' ?>">
                                    <td class="text-nowrap">
                                        <span class="badge <?= App::e(App::roleBadgeClass($row['role'])) ?>">
                                            <?= App::e($row['label']) ?>
                                        </span>
                                        <?php if ($isCurrent): ?>
                                            <div class="text-primary fw-semibold mt-1" style="font-size: 0.7rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Sesi Anda
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= App::e($row['scope']) ?></td>
                                    <td class="text-muted"><?= App::e($row['hak_akses']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (is_array($demografi)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    var umurCtx = document.getElementById('chartDashUmur');
    if (umurCtx) {
        new Chart(umurCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($umurLabels, $jsonFlags) ?>,
                datasets: [
                    {
                        label: 'Laki-laki',
                        data: <?= json_encode($umurL, $jsonFlags) ?>,
                        backgroundColor: 'rgba(13, 110, 253, 0.8)'
                    },
                    {
                        label: 'Perempuan',
                        data: <?= json_encode($umurP, $jsonFlags) ?>,
                        backgroundColor: 'rgba(220, 53, 69, 0.75)'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }

    var agamaCtx = document.getElementById('chartDashAgama');
    if (agamaCtx) {
        new Chart(agamaCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($agamaLabels, $jsonFlags) ?>,
                datasets: [{
                    data: <?= json_encode($agamaTotals, $jsonFlags) ?>,
                    backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#0dcaf0', '#6f42c1', '#fd7e14', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } },
                    title: { display: true, text: 'Distribusi Agama', font: { size: 12 } }
                }
            }
        });
    }

    var eduCtx = document.getElementById('chartDashPendidikan');
    if (eduCtx) {
        new Chart(eduCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($eduLabels, $jsonFlags) ?>,
                datasets: [{
                    label: 'Jumlah Warga',
                    data: <?= json_encode($eduTotals, $jsonFlags) ?>,
                    backgroundColor: 'rgba(25, 135, 84, 0.8)'
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    title: { display: true, text: 'Pendidikan Terakhir', font: { size: 12 } }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

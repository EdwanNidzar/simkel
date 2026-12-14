<?php

use App\Config\App;

/** @var array<string, mixed> $statistik */
/** @var string $territoryLabel */

$ring = $statistik['ringkasan'];
$kelompokUmur = $statistik['kelompok_umur'];
$pendidikan = $statistik['pendidikan'];
$agama = $statistik['agama'];
$statusPerkawinan = $statistik['status_perkawinan'];
$pekerjaan = $statistik['pekerjaan'];

$umurLabels = array_column($kelompokUmur, 'label');
$umurL = array_column($kelompokUmur, 'l');
$umurP = array_column($kelompokUmur, 'p');

$eduLabels = [];
$eduTotals = [];
foreach ($pendidikan as $r) {
    if ($r['total'] > 0) {
        $eduLabels[] = $r['label'];
        $eduTotals[] = $r['total'];
    }
}

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Statistik Demografi Otomatis</h2>
        <p class="text-muted small mb-0">
            Dihitung otomatis dari penduduk berstatus <code>hidup</code> via SQL <code>GROUP BY</code> &bull;
            Wilayah: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>
    <a href="<?= App::e(App::url('/penduduk')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Penduduk
    </a>
</div>

<!-- Ringkasan Utama -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted">Total Penduduk Hidup</div>
                <div class="h4 fw-bold mb-1"><?= number_format($ring['total_penduduk'], 0, ',', '.') ?></div>
                <div class="small text-muted">L: <?= $ring['laki_laki'] ?> &bull; P: <?= $ring['perempuan'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted">Kartu Keluarga</div>
                <div class="h4 fw-bold mb-1"><?= number_format($ring['total_kk'], 0, ',', '.') ?></div>
                <div class="small text-muted">Setempat: <?= $ring['kk_setempat'] ?> &bull; Non: <?= $ring['non_kk_setempat'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted">Pemilih Pemilu</div>
                <div class="h4 fw-bold text-primary mb-1"><?= number_format($ring['pemilih_total'], 0, ',', '.') ?></div>
                <div class="small text-muted">L: <?= $ring['pemilih_l'] ?> &bull; P: <?= $ring['pemilih_p'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
                <div class="small text-muted">Kewarganegaraan</div>
                <div class="h4 fw-bold text-success mb-1">WNI: <?= number_format($ring['wni'], 0, ',', '.') ?></div>
                <div class="small text-muted">WNA: <?= number_format($ring['wna'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Chart.js -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Piramida Kelompok Umur (0 s/d 75+ Tahun)</h3>
            </div>
            <div class="card-body">
                <div style="height: 280px;">
                    <canvas id="chartStatUmur"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-mortarboard-fill text-success me-2"></i>Distribusi Pendidikan Terakhir</h3>
            </div>
            <div class="card-body">
                <div style="height: 280px;">
                    <canvas id="chartStatPendidikan"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Agregasi Blangko RT -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">1. Tingkat Umur (0 s/d 75+ Tahun)</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Kelompok Umur</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kelompokUmur as $r): ?>
                                <tr>
                                    <td><?= App::e($r['label']) ?> Tahun</td>
                                    <td class="text-end"><?= $r['l'] ?></td>
                                    <td class="text-end"><?= $r['p'] ?></td>
                                    <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>TOTAL</td>
                                <td class="text-end"><?= $ring['laki_laki'] ?></td>
                                <td class="text-end"><?= $ring['perempuan'] ?></td>
                                <td class="text-end"><?= $ring['total_penduduk'] ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">2. Pendidikan Terakhir</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Tingkat Pendidikan</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendidikan as $r): ?>
                                <tr>
                                    <td><?= App::e($r['label']) ?></td>
                                    <td class="text-end"><?= $r['l'] ?></td>
                                    <td class="text-end"><?= $r['p'] ?></td>
                                    <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">3. Agama</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Agama</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agama as $r): ?>
                                <tr>
                                    <td><?= App::e($r['label']) ?></td>
                                    <td class="text-end"><?= $r['l'] ?></td>
                                    <td class="text-end"><?= $r['p'] ?></td>
                                    <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">4. Status Perkawinan</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Status Perkawinan</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($statusPerkawinan as $r): ?>
                                <tr>
                                    <td><?= App::e($r['label']) ?></td>
                                    <td class="text-end"><?= $r['l'] ?></td>
                                    <td class="text-end"><?= $r['p'] ?></td>
                                    <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0">5. Pekerjaan / Mata Pencaharian</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Jenis Pekerjaan</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pekerjaan === []): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data penduduk hidup.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pekerjaan as $r): ?>
                                    <tr>
                                        <td><?= App::e($r['label']) ?></td>
                                        <td class="text-end"><?= $r['l'] ?></td>
                                        <td class="text-end"><?= $r['p'] ?></td>
                                        <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        return;
    }

    var umurEl = document.getElementById('chartStatUmur');
    if (umurEl) {
        new Chart(umurEl, {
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
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    var eduEl = document.getElementById('chartStatPendidikan');
    if (eduEl) {
        new Chart(eduEl, {
            type: 'bar',
            data: {
                labels: <?= json_encode($eduLabels, $jsonFlags) ?>,
                datasets: [{
                    label: 'Jumlah Penduduk',
                    data: <?= json_encode($eduTotals, $jsonFlags) ?>,
                    backgroundColor: 'rgba(25, 135, 84, 0.8)'
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }
});
</script>

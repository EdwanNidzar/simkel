<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $transaksiList */
/** @var array<int, array<string, mixed>> $rekapLayanan */
/** @var array<string, int> $summary */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<int, string> $kategoriOptions */
/** @var array<int, string> $statusOptions */
/** @var array{kelurahan_id: int, bulan: int, tahun: int, kategori: string, status_pengajuan: string} $filters */
/** @var string $activeTab */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */

$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Pelayanan Administrasi &amp; Pertanahan</h2>
        <p class="text-muted small mb-0">
            Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
            <?php if (!$canWrite): ?>
                &bull; <span class="badge bg-secondary-subtle text-secondary-emphasis">Mode Monitoring (Read-Only)</span>
            <?php endif; ?>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <a href="<?= App::e(App::url('/pelayanan/tambah')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Catat Pelayanan Baru
        </a>
    <?php endif; ?>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Transaksi</div>
                <div class="h4 fw-bold mb-0"><?= number_format($summary['total'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Selesai / Terbit</div>
                <div class="h4 fw-bold text-success mb-0"><?= number_format($summary['selesai'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Dalam Proses</div>
                <div class="h4 fw-bold text-warning mb-0"><?= number_format($summary['proses'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Layanan Pertanahan</div>
                <div class="h4 fw-bold text-primary mb-0"><?= number_format($summary['pertanahan'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/pelayanan')) ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="<?= App::e($activeTab) ?>">

            <?php if (($scope['level'] ?? '') === 'kecamatan'): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kelurahan</label>
                    <select name="kelurahan_id" class="form-select form-select-sm">
                        <option value="">-- Semua Kelurahan --</option>
                        <?php foreach ($kelurahanOptions as $kel): ?>
                            <option value="<?= (int) $kel['id'] ?>" <?= $filters['kelurahan_id'] === (int) $kel['id'] ? 'selected' : '' ?>>
                                <?= App::e((string) $kel['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <?php foreach ($namaBulan as $num => $lbl): ?>
                        <option value="<?= $num ?>" <?= $filters['bulan'] === $num ? 'selected' : '' ?>><?= App::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $filters['tahun'] > 0 ? $filters['tahun'] : '' ?>" placeholder="Semua">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <?php foreach ($kategoriOptions as $kat): ?>
                        <option value="<?= App::e($kat) ?>" <?= $filters['kategori'] === $kat ? 'selected' : '' ?>>
                            <?= App::e(ucfirst($kat)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status_pengajuan" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <?php foreach ($statusOptions as $st): ?>
                        <option value="<?= App::e($st) ?>" <?= $filters['status_pengajuan'] === $st ? 'selected' : '' ?>>
                            <?= App::e(ucfirst($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="<?= App::e(App::url('/pelayanan?tab=' . $activeTab)) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabs -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white pt-3 pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $activeTab === 'transaksi' ? 'active fw-semibold' : '' ?>"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-transaksi"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-file-earmark-text me-1"></i>Daftar Transaksi (<?= count($transaksiList) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $activeTab === 'rekap' ? 'active fw-semibold' : '' ?>"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-rekap"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-table me-1"></i>Rekap 32 Jenis Layanan
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content">
            <!-- Daftar Transaksi -->
            <div class="tab-pane fade <?= $activeTab === 'transaksi' ? 'show active' : '' ?>" id="pane-transaksi" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle small js-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Nomor Surat</th>
                                <th>Jenis Pelayanan</th>
                                <th>Pemohon</th>
                                <th>Wilayah</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transaksiList as $tr): ?>
                                <?php
                                $stBadge = match ($tr['status_pengajuan'] ?? 'selesai') {
                                    'selesai' => 'text-bg-success',
                                    'proses' => 'text-bg-warning',
                                    'ditolak' => 'text-bg-danger',
                                    default => 'text-bg-secondary',
                                };
                                ?>
                                <tr>
                                    <td class="text-nowrap"><?= App::e((string) $tr['tanggal_pengajuan']) ?></td>
                                    <td><code><?= App::e((string) ($tr['nomor_surat'] ?: '-')) ?></code></td>
                                    <td>
                                        <div class="fw-semibold"><?= App::e((string) $tr['nama_layanan']) ?></div>
                                        <span class="badge bg-light text-secondary border"><?= App::e(ucfirst((string) $tr['kategori'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= App::e((string) $tr['nama_pemohon']) ?></div>
                                        <?php if (!empty($tr['penduduk_nik'])): ?>
                                            <div class="text-muted">NIK: <code><?= App::e((string) $tr['penduduk_nik']) ?></code></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <div><?= App::e((string) $tr['nama_kelurahan']) ?></div>
                                        <?php if (!empty($tr['nomor_rt'])): ?>
                                            <div class="text-muted">RT <?= App::e((string) $tr['nomor_rt']) ?> / RW <?= App::e((string) $tr['nomor_rw']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $stBadge ?>">
                                            <?= App::e(ucfirst((string) $tr['status_pengajuan'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= App::e(App::url('/pelayanan/' . (int) $tr['id'] . '/cetak')) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview Cetak">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <a href="<?= App::e(App::url('/pelayanan/' . (int) $tr['id'] . '/cetak?format=pdf')) ?>" target="_blank" class="btn btn-outline-danger btn-sm" title="Unduh PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                        <?php if ($canWrite): ?>
                                            <a href="<?= App::e(App::url('/pelayanan/' . (int) $tr['id'] . '/edit')) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="post" action="<?= App::e(App::url('/pelayanan/' . (int) $tr['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus transaksi pelayanan ini?');">
                                                <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rekap 32 Jenis Layanan -->
            <div class="tab-pane fade <?= $activeTab === 'rekap' ? 'show active' : '' ?>" id="pane-rekap" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-bordered align-middle small js-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Jenis Pelayanan</th>
                                <th>Kategori</th>
                                <th class="text-end">Selesai</th>
                                <th class="text-end">Proses</th>
                                <th class="text-end">Ditolak</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rekapLayanan as $rk): ?>
                                <tr>
                                    <td><code><?= App::e((string) $rk['kode_surat']) ?></code></td>
                                    <td><?= App::e((string) $rk['nama_layanan']) ?></td>
                                    <td><?= App::e(ucfirst((string) $rk['kategori'])) ?></td>
                                    <td class="text-end text-success fw-semibold"><?= (int) $rk['selesai'] ?></td>
                                    <td class="text-end text-warning fw-semibold"><?= (int) $rk['proses'] ?></td>
                                    <td class="text-end text-danger fw-semibold"><?= (int) $rk['ditolak'] ?></td>
                                    <td class="text-end fw-bold"><?= (int) $rk['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php

use App\Config\App;
use App\Models\PendudukModel;

/** @var array<int, array<string, mixed>> $pendudukList */
/** @var array<int, array<string, mixed>> $kkList */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var string $activeTab */
/** @var array{rt_id: int, status_hidup: string, jenis_kelamin: string} $filters */
/** @var bool $canWrite */
/** @var string $territoryLabel */
/** @var string $csrfToken */

$totalHidup = 0;
$totalL = 0;
$totalP = 0;
foreach ($pendudukList as $row) {
    if (($row['status_hidup'] ?? '') === 'hidup') {
        $totalHidup++;
    }
    if (($row['jenis_kelamin'] ?? '') === 'L') {
        $totalL++;
    } else {
        $totalP++;
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Kartu Keluarga &amp; Penduduk</h2>
        <p class="text-muted mb-0 small">
            Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
            <?php if (!$canWrite): ?>
                &bull; <span class="badge bg-secondary-subtle text-secondary-emphasis">Mode Monitoring (Read-Only)</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= App::e(App::url('/penduduk/statistik')) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-pie-chart-fill me-1"></i>Statistik Otomatis
        </a>
        <?php if ($canWrite): ?>
            <a href="<?= App::e(App::url('/penduduk/kk/tambah')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-card-heading me-1"></i>Tambah KK
            </a>
            <a href="<?= App::e(App::url('/penduduk/tambah')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-person-plus-fill me-1"></i>Tambah Penduduk
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Ringkasan Cepat -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total KK (Tampil)</div>
                <div class="h4 fw-bold mb-0"><?= number_format(count($kkList), 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Penduduk (Tampil)</div>
                <div class="h4 fw-bold mb-0"><?= number_format(count($pendudukList), 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Status Hidup</div>
                <div class="h4 fw-bold text-success mb-0"><?= number_format($totalHidup, 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Laki-laki / Perempuan</div>
                <div class="h4 fw-bold mb-0"><?= $totalL ?> / <?= $totalP ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Server-Side -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/penduduk')) ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="<?= App::e($activeTab) ?>">

            <?php if (count($rtOptions) > 1): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Filter RT</label>
                    <select name="rt_id" class="form-select form-select-sm">
                        <option value="">-- Semua RT --</option>
                        <?php foreach ($rtOptions as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>" <?= $filters['rt_id'] === (int) $rt['id'] ? 'selected' : '' ?>>
                                RT <?= App::e($rt['nomor_rt']) ?> / RW <?= App::e($rt['nomor_rw']) ?> - <?= App::e($rt['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Hidup</label>
                <select name="status_hidup" class="form-select form-select-sm">
                    <option value="">-- Semua Status --</option>
                    <?php foreach (PendudukModel::STATUS_HIDUP_OPTIONS as $st): ?>
                        <option value="<?= App::e($st) ?>" <?= $filters['status_hidup'] === $st ? 'selected' : '' ?>>
                            <?= App::e(ucfirst($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <option value="L" <?= $filters['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                    <option value="P" <?= $filters['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                </select>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Terapkan Filter
                </button>
                <a href="<?= App::e(App::url('/penduduk?tab=' . $activeTab)) ?>" class="btn btn-outline-secondary btn-sm">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tab Penduduk & KK -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white pt-3 pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $activeTab === 'penduduk' ? 'active fw-semibold' : '' ?>"
                    id="tab-penduduk-btn"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-penduduk"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-people me-1"></i>Data Penduduk (<?= count($pendudukList) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link <?= $activeTab === 'kk' ? 'active fw-semibold' : '' ?>"
                    id="tab-kk-btn"
                    data-bs-toggle="tab"
                    data-bs-target="#pane-kk"
                    type="button"
                    role="tab"
                >
                    <i class="bi bi-card-list me-1"></i>Kartu Keluarga (<?= count($kkList) ?>)
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body">
        <div class="tab-content">
            <!-- TAB PENDUDUK -->
            <div class="tab-pane fade <?= $activeTab === 'penduduk' ? 'show active' : '' ?>" id="pane-penduduk" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle small js-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>NIK</th>
                                <th>Nama Lengkap</th>
                                <th>No. KK</th>
                                <th>JK / Umur</th>
                                <th>Agama &amp; Pendidikan</th>
                                <th>Pekerjaan</th>
                                <th>Wilayah</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendudukList as $p): ?>
                                <?php
                                $statusBadge = match ($p['status_hidup'] ?? 'hidup') {
                                    'hidup' => 'text-bg-success',
                                    'meninggal' => 'text-bg-dark',
                                    'pindah' => 'text-bg-warning',
                                    default => 'text-bg-secondary',
                                };
                                ?>
                                <tr>
                                    <td><code><?= App::e((string) $p['nik']) ?></code></td>
                                    <td class="fw-semibold">
                                        <a href="<?= App::e(App::url('/penduduk/' . (int) $p['id'])) ?>" class="text-decoration-none">
                                            <?= App::e((string) $p['nama_lengkap']) ?>
                                        </a>
                                    </td>
                                    <td><code><?= App::e((string) $p['no_kk']) ?></code></td>
                                    <td class="text-nowrap">
                                        <span class="badge <?= $p['jenis_kelamin'] === 'L' ? 'text-bg-primary' : 'text-bg-danger' ?>">
                                            <?= App::e((string) $p['jenis_kelamin']) ?>
                                        </span>
                                        <span class="ms-1"><?= (int) ($p['umur'] ?? 0) ?> th</span>
                                    </td>
                                    <td>
                                        <div><?= App::e((string) $p['agama']) ?></div>
                                        <div class="text-muted"><?= App::e((string) $p['pendidikan_terakhir']) ?></div>
                                    </td>
                                    <td><?= App::e((string) $p['pekerjaan']) ?></td>
                                    <td class="text-nowrap">RT <?= App::e((string) $p['nomor_rt']) ?> / RW <?= App::e((string) $p['nomor_rw']) ?></td>
                                    <td>
                                        <span class="badge <?= $statusBadge ?>">
                                            <?= App::e(ucfirst((string) $p['status_hidup'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= App::e(App::url('/penduduk/' . (int) $p['id'])) ?>" class="btn btn-outline-secondary btn-sm" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if ($canWrite): ?>
                                            <a href="<?= App::e(App::url('/penduduk/' . (int) $p['id'] . '/edit')) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="post" action="<?= App::e(App::url('/penduduk/' . (int) $p['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus penduduk <?= App::e((string) $p['nama_lengkap']) ?>?');">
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

            <!-- TAB KARTU KELUARGA -->
            <div class="tab-pane fade <?= $activeTab === 'kk' ? 'show active' : '' ?>" id="pane-kk" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle small js-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>No. KK</th>
                                <th>Kepala / Perwakilan KK</th>
                                <th>Alamat</th>
                                <th>Wilayah</th>
                                <th>Status KK</th>
                                <th>Anggota Hidup</th>
                                <th>Pengelolaan Sampah</th>
                                <?php if ($canWrite): ?>
                                    <th class="text-end">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kkList as $kk): ?>
                                <tr>
                                    <td><code><?= App::e((string) $kk['no_kk']) ?></code></td>
                                    <td class="fw-semibold"><?= App::e((string) $kk['kepala_keluarga']) ?></td>
                                    <td><?= App::e((string) $kk['alamat']) ?></td>
                                    <td class="text-nowrap">
                                        RT <?= App::e((string) $kk['nomor_rt']) ?> / RW <?= App::e((string) $kk['nomor_rw']) ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= ($kk['status_kk'] ?? '') === 'kk_setempat' ? 'text-bg-success' : 'text-bg-warning' ?>">
                                            <?= ($kk['status_kk'] ?? '') === 'kk_setempat' ? 'KK Setempat' : 'Non-KK Setempat' ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold"><?= (int) ($kk['jumlah_anggota'] ?? 0) ?></td>
                                    <td>
                                        <?php if ((int) ($kk['memiliki_kompos'] ?? 0) === 1): ?>
                                            <span class="badge bg-success-subtle text-success-emphasis">Kompos</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($kk['memilah_sampah'] ?? 0) === 1): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis">Pilah</span>
                                        <?php endif; ?>
                                        <?php if ((int) ($kk['anggota_bank_sampah'] ?? 0) === 1): ?>
                                            <span class="badge bg-primary-subtle text-primary-emphasis">Bank Sampah</span>
                                        <?php endif; ?>
                                        <?php if (
                                            (int) ($kk['memiliki_kompos'] ?? 0) === 0
                                            && (int) ($kk['memilah_sampah'] ?? 0) === 0
                                            && (int) ($kk['anggota_bank_sampah'] ?? 0) === 0
                                        ): ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canWrite): ?>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= App::e(App::url('/penduduk/kk/' . (int) $kk['id'] . '/edit')) ?>" class="btn btn-outline-primary btn-sm" title="Edit KK">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="post" action="<?= App::e(App::url('/penduduk/kk/' . (int) $kk['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus KK <?= App::e((string) $kk['no_kk']) ?> beserta seluruh anggota penduduknya?');">
                                                <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus KK">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

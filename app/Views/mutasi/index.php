<?php

use App\Config\App;

/** @var int $bulan */
/** @var int $tahun */
/** @var string $jenisFilter */
/** @var array<string, array{l: int, p: int, total: int}> $rekap */
/** @var array<int, array<string, mixed>> $mutasiList */
/** @var array<int, array<string, mixed>> $pendudukOptions */
/** @var array<int, string> $jenisOptions */
/** @var array<string, string> $jenisLabels */
/** @var bool $canWrite */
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
        <h2 class="h4 fw-bold mb-1">Mutasi Penduduk &amp; Nikah/Talaq/Rujuk</h2>
        <p class="text-muted small mb-0">
            Periode: <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong> &bull;
            Wilayah: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahMutasi">
            <i class="bi bi-plus-circle me-1"></i>Catat Mutasi Baru
        </button>
    <?php endif; ?>
</div>

<!-- Filter Periode -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/mutasi')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php foreach ($namaBulan as $num => $label): ?>
                        <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= App::e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $tahun ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Jenis Mutasi</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">-- Semua Jenis --</option>
                    <?php foreach ($jenisOptions as $j): ?>
                        <option value="<?= App::e($j) ?>" <?= $jenisFilter === $j ? 'selected' : '' ?>>
                            <?= App::e($jenisLabels[$j] ?? ucfirst($j)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Tampilkan
                </button>
                <a href="<?= App::e(App::url('/mutasi')) ?>" class="btn btn-outline-secondary btn-sm">Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Rekap Otomatis Mutasi Bulanan -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-calculator text-primary me-2"></i>Rekap Mutasi Penduduk Otomatis</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Komponen Mutasi</th>
                                <th class="text-end">Laki-laki</th>
                                <th class="text-end">Perempuan</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold">Penduduk Awal Bulan</td>
                                <td class="text-end"><?= $rekap['awal_bulan']['l'] ?></td>
                                <td class="text-end"><?= $rekap['awal_bulan']['p'] ?></td>
                                <td class="text-end fw-bold"><?= $rekap['awal_bulan']['total'] ?></td>
                            </tr>
                            <tr>
                                <td>(+) Lahir</td>
                                <td class="text-end text-success"><?= $rekap['lahir']['l'] ?></td>
                                <td class="text-end text-success"><?= $rekap['lahir']['p'] ?></td>
                                <td class="text-end fw-semibold text-success"><?= $rekap['lahir']['total'] ?></td>
                            </tr>
                            <tr>
                                <td>(-) Mati / Meninggal</td>
                                <td class="text-end text-danger"><?= $rekap['mati']['l'] ?></td>
                                <td class="text-end text-danger"><?= $rekap['mati']['p'] ?></td>
                                <td class="text-end fw-semibold text-danger"><?= $rekap['mati']['total'] ?></td>
                            </tr>
                            <tr>
                                <td>(+) Datang</td>
                                <td class="text-end text-primary"><?= $rekap['datang']['l'] ?></td>
                                <td class="text-end text-primary"><?= $rekap['datang']['p'] ?></td>
                                <td class="text-end fw-semibold text-primary"><?= $rekap['datang']['total'] ?></td>
                            </tr>
                            <tr>
                                <td>(-) Pindah</td>
                                <td class="text-end text-warning"><?= $rekap['pindah']['l'] ?></td>
                                <td class="text-end text-warning"><?= $rekap['pindah']['p'] ?></td>
                                <td class="text-end fw-semibold text-warning"><?= $rekap['pindah']['total'] ?></td>
                            </tr>
                        </tbody>
                        <tfoot class="table-primary fw-bold">
                            <tr>
                                <td>Penduduk Akhir Bulan</td>
                                <td class="text-end"><?= $rekap['akhir_bulan']['l'] ?></td>
                                <td class="text-end"><?= $rekap['akhir_bulan']['p'] ?></td>
                                <td class="text-end"><?= $rekap['akhir_bulan']['total'] ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-heart text-danger me-2"></i>Nikah, Talaq, Rujuk &amp; Cerai</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Peristiwa</th>
                                <th class="text-end">L</th>
                                <th class="text-end">P</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (['nikah', 'talaq', 'rujuk', 'cerai'] as $ev): ?>
                                <tr>
                                    <td><?= App::e($jenisLabels[$ev]) ?></td>
                                    <td class="text-end"><?= $rekap[$ev]['l'] ?></td>
                                    <td class="text-end"><?= $rekap[$ev]['p'] ?></td>
                                    <td class="text-end fw-semibold"><?= $rekap[$ev]['total'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Peristiwa Mutasi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h3 class="h6 fw-bold mb-0">Daftar Peristiwa Mutasi Periode Terpilih</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle small js-datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis Mutasi</th>
                        <th>NIK &amp; Nama Penduduk</th>
                        <th>JK</th>
                        <th>Wilayah</th>
                        <th>Keterangan</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mutasiList as $m): ?>
                        <?php
                        $badgeClass = match ($m['jenis_mutasi']) {
                            'lahir', 'datang' => 'text-bg-success',
                            'mati' => 'text-bg-dark',
                            'pindah' => 'text-bg-warning',
                            default => 'text-bg-info',
                        };
                        ?>
                        <tr>
                            <td class="text-nowrap"><?= App::e((string) $m['tanggal_peristiwa']) ?></td>
                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= App::e($jenisLabels[$m['jenis_mutasi']] ?? ucfirst((string) $m['jenis_mutasi'])) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= App::e(App::url('/penduduk/' . (int) $m['penduduk_id'])) ?>" class="fw-semibold text-decoration-none">
                                    <?= App::e((string) $m['nama_lengkap']) ?>
                                </a>
                                <div class="text-muted"><code><?= App::e((string) $m['nik']) ?></code></div>
                            </td>
                            <td><?= App::e((string) $m['jenis_kelamin']) ?></td>
                            <td class="text-nowrap">RT <?= App::e((string) $m['nomor_rt']) ?> / RW <?= App::e((string) $m['nomor_rw']) ?></td>
                            <td><?= App::e((string) ($m['keterangan'] ?? '-')) ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end">
                                    <form method="post" action="<?= App::e(App::url('/mutasi/' . (int) $m['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus catatan mutasi ini?');">
                                        <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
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

<?php if ($canWrite): ?>
<div class="modal fade" id="modalTambahMutasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/mutasi/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Catat Peristiwa Mutasi Penduduk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Penduduk <span class="text-danger">*</span></label>
                    <select name="penduduk_id" class="form-select" required>
                        <option value="">-- Pilih Penduduk --</option>
                        <?php foreach ($pendudukOptions as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= App::e((string) $p['nama_lengkap']) ?> (<?= App::e((string) $p['nik']) ?> &bull; <?= App::e((string) $p['status_hidup']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Mutasi <span class="text-danger">*</span></label>
                    <select name="jenis_mutasi" class="form-select" required>
                        <?php foreach ($jenisOptions as $j): ?>
                            <option value="<?= App::e($j) ?>"><?= App::e($jenisLabels[$j] ?? ucfirst($j)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Catatan: Mutasi <strong>Mati</strong> atau <strong>Pindah</strong> otomatis memperbarui status hidup penduduk.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Peristiwa <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_peristiwa" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" rows="2" class="form-control" placeholder="Alamat tujuan pindah / keterangan tambahan"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

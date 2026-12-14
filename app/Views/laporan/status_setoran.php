<?php

use App\Config\App;
use App\Models\LaporanModel;

/** @var int $bulan */
/** @var int $tahun */
/** @var int $filterKelId */
/** @var array<int, array<string, mixed>> $setoranList */
/** @var array<string, int> $ringkasan */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var bool $canVerify */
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
        <h2 class="h4 fw-bold mb-1">Monitoring Status Setoran Laporan Bulanan</h2>
        <p class="text-muted small mb-0">
            Periode: <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong> &bull;
            Wilayah: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <a href="<?= App::e(App::url('/laporan/blangko-rt')) ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-journal-richtext me-1"></i>Buka Blangko RT
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Total RT</div><div class="h4 fw-bold mb-0"><?= $ringkasan['total_rt'] ?></div></div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Disetujui</div><div class="h4 fw-bold text-success mb-0"><?= $ringkasan['disetujui'] ?></div></div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Dikirim</div><div class="h4 fw-bold text-primary mb-0"><?= $ringkasan['dikirim'] ?></div></div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Revisi</div><div class="h4 fw-bold text-warning mb-0"><?= $ringkasan['revisi'] ?></div></div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Draft</div><div class="h4 fw-bold text-secondary mb-0"><?= $ringkasan['draft'] ?></div></div></div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Belum Dibuat</div><div class="h4 fw-bold text-danger mb-0"><?= $ringkasan['belum_dibuat'] ?></div></div></div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/laporan/status-setoran')) ?>" class="row g-2 align-items-end">
            <?php if (($scope['level'] ?? '') === 'kecamatan'): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kelurahan</label>
                    <select name="kelurahan_id" class="form-select form-select-sm">
                        <option value="">-- Semua Kelurahan --</option>
                        <?php foreach ($kelurahanOptions as $kel): ?>
                            <option value="<?= (int) $kel['id'] ?>" <?= $filterKelId === (int) $kel['id'] ? 'selected' : '' ?>>
                                <?= App::e((string) $kel['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php foreach ($namaBulan as $num => $lbl): ?>
                        <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= App::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $tahun ?>">
            </div>

            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle small js-datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>Kelurahan</th>
                        <th>RW / RT</th>
                        <th>Ketua RT</th>
                        <th>Status Laporan</th>
                        <th>Tanggal Diterima</th>
                        <th>Keterangan / Catatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($setoranList as $st): ?>
                        <?php
                        $status = (string) ($st['status_laporan'] ?? 'belum_dibuat');
                        $label = LaporanModel::STATUS_LABELS[$status] ?? $status;
                        $badge = LaporanModel::statusBadgeClass($status);
                        $rtId = (int) $st['rt_id'];
                        $lapId = !empty($st['laporan_id']) ? (int) $st['laporan_id'] : 0;
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= App::e((string) $st['nama_kelurahan']) ?></td>
                            <td class="text-nowrap">RW <?= App::e((string) $st['nomor_rw']) ?> / RT <?= App::e((string) $st['nomor_rt']) ?></td>
                            <td><?= App::e((string) ($st['nama_ketua_rt'] ?: '-')) ?></td>
                            <td><span class="badge <?= App::e($badge) ?>"><?= App::e($label) ?></span></td>
                            <td><?= App::e((string) ($st['tanggal_diterima'] ?: '-')) ?></td>
                            <td><?= App::e((string) ($st['keterangan_pengiriman'] ?: '-')) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= App::e(App::url("/laporan/blangko-rt/{$tahun}/{$bulan}?rt_id={$rtId}")) ?>" class="btn btn-outline-primary btn-sm" title="Lihat Blangko RT">
                                    <i class="bi bi-eye"></i> Blangko
                                </a>
                                <a href="<?= App::e(App::url("/export/blangko-rt?rt_id={$rtId}&bulan={$bulan}&tahun={$tahun}")) ?>" class="btn btn-outline-success btn-sm" title="Export Excel RT">
                                    <i class="bi bi-file-earmark-excel"></i>
                                </a>
                                <?php if ($canVerify && $lapId > 0): ?>
                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm btn-verif-setoran"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalVerifSetoran"
                                        data-id="<?= $lapId ?>"
                                        data-rt="RT <?= App::e((string) $st['nomor_rt']) ?> / RW <?= App::e((string) $st['nomor_rw']) ?>"
                                        data-catatan="<?= App::e((string) ($st['keterangan_pengiriman'] ?? '')) ?>"
                                    >
                                        <i class="bi bi-clipboard-check"></i> Verifikasi
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canVerify): ?>
<div class="modal fade" id="modalVerifSetoran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formVerifSetoran" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <input type="hidden" name="redirect_to" value="<?= App::e("/laporan/status-setoran?bulan={$bulan}&tahun={$tahun}") ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Verifikasi Laporan <span id="verifRtLabel"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keputusan</label>
                    <select name="status_laporan" class="form-select" required>
                        <option value="disetujui">Setujui (Disetujui)</option>
                        <option value="revisi">Kembalikan untuk Revisi</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="catatan" id="verifCatatan" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = <?= json_encode(App::url('/laporan/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-verif-setoran');
        if (!btn) return;
        document.getElementById('formVerifSetoran').action = baseUrl + btn.getAttribute('data-id') + '/verifikasi';
        document.getElementById('verifRtLabel').textContent = btn.getAttribute('data-rt') || '';
        document.getElementById('verifCatatan').value = btn.getAttribute('data-catatan') || '';
    });
});
</script>
<?php endif; ?>

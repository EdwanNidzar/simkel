<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $usahaList */
/** @var array{total_unit: int, total_umkm: int, total_industri: int, total_modal: float, total_karyawan: int} $summary */
/** @var array<int, string> $skalaOptions */
/** @var array<string, string> $skalaLabels */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var array{skala_usaha: string, kelurahan_id: int, rt_id: int} $filters */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">UMKM, Toko, Warung &amp; Industri</h2>
        <p class="text-muted small mb-0">
            Sheet UMKM, Industri &amp; Sheet 5 poin k &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahUsaha">
            <i class="bi bi-plus-circle me-1"></i>Tambah Pelaku Usaha
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Unit Usaha</div>
                <div class="h4 fw-bold mb-0"><?= $summary['total_unit'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">UMKM / Industri</div>
                <div class="h4 fw-bold text-primary mb-0"><?= $summary['total_umkm'] ?> / <?= $summary['total_industri'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Perkiraan Modal</div>
                <div class="h5 fw-bold text-success mb-0">Rp <?= number_format($summary['total_modal'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Tenaga Kerja / Karyawan</div>
                <div class="h4 fw-bold text-info mb-0"><?= $summary['total_karyawan'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/potensi/umkm')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Skala Usaha</label>
                <select name="skala_usaha" class="form-select form-select-sm">
                    <option value="">-- Semua Skala --</option>
                    <?php foreach ($skalaOptions as $sk): ?>
                        <option value="<?= App::e($sk) ?>" <?= $filters['skala_usaha'] === $sk ? 'selected' : '' ?>>
                            <?= App::e($skalaLabels[$sk] ?? $sk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= App::e(App::url('/potensi/umkm')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Skala</th>
                        <th>Jenis Usaha</th>
                        <th>Nama Usaha</th>
                        <th>Alamat &amp; Wilayah</th>
                        <th class="text-end">Perkiraan Modal</th>
                        <th class="text-end">Karyawan</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usahaList as $u): ?>
                        <tr>
                            <td>
                                <span class="badge <?= ($u['skala_usaha'] ?? '') === 'industri' ? 'text-bg-warning' : 'text-bg-primary' ?>">
                                    <?= App::e($skalaLabels[$u['skala_usaha']] ?? $u['skala_usaha']) ?>
                                </span>
                            </td>
                            <td><?= App::e((string) $u['jenis_usaha']) ?></td>
                            <td class="fw-semibold"><?= App::e((string) $u['nama_usaha']) ?></td>
                            <td>
                                <div><?= App::e((string) ($u['alamat'] ?: '-')) ?></div>
                                <div class="text-muted">
                                    <?= App::e((string) $u['nama_kelurahan']) ?>
                                    <?php if (!empty($u['nomor_rt'])): ?>
                                        (RT <?= App::e((string) $u['nomor_rt']) ?>)
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-end fw-semibold">Rp <?= number_format((float) ($u['perkiraan_modal'] ?? 0), 0, ',', '.') ?></td>
                            <td class="text-end"><?= (int) ($u['jumlah_karyawan'] ?? 0) ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-usaha"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditUsaha"
                                        data-id="<?= (int) $u['id'] ?>"
                                        data-rt-id="<?= (int) ($u['rt_id'] ?? 0) ?>"
                                        data-skala="<?= App::e((string) $u['skala_usaha']) ?>"
                                        data-jenis="<?= App::e((string) $u['jenis_usaha']) ?>"
                                        data-nama="<?= App::e((string) $u['nama_usaha']) ?>"
                                        data-alamat="<?= App::e((string) ($u['alamat'] ?? '')) ?>"
                                        data-modal="<?= (int) ($u['perkiraan_modal'] ?? 0) ?>"
                                        data-karyawan="<?= (int) ($u['jumlah_karyawan'] ?? 0) ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/potensi/umkm/' . (int) $u['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus usaha <?= App::e((string) $u['nama_usaha']) ?>?');">
                                        <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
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
<div class="modal fade" id="modalTambahUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/potensi/umkm/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Pelaku Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Skala Usaha <span class="text-danger">*</span></label>
                        <select name="skala_usaha" class="form-select" required>
                            <?php foreach ($skalaOptions as $sk): ?>
                                <option value="<?= App::e($sk) ?>"><?= App::e($skalaLabels[$sk] ?? $sk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jenis Usaha <span class="text-danger">*</span></label>
                        <input type="text" name="jenis_usaha" class="form-control" placeholder="Warung / Toko / Bengkel" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Usaha <span class="text-danger">*</span></label>
                    <input type="text" name="nama_usaha" class="form-control" required>
                </div>
                <?php if (($scope['level'] ?? '') !== 'rt'): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Wilayah RT (Opsional)</label>
                        <select name="rt_id" class="form-select">
                            <option value="">-- Tingkat Kelurahan --</option>
                            <?php foreach ($rtOptions as $rt): ?>
                                <option value="<?= (int) $rt['id'] ?>">RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" rows="2" class="form-control"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Perkiraan Modal (Rp)</label>
                        <input type="number" name="perkiraan_modal" class="form-control" min="0" step="500000" value="5000000">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Jumlah Karyawan</label>
                        <input type="number" name="jumlah_karyawan" class="form-control" min="0" value="1">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditUsaha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditUsaha" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Pelaku Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Skala Usaha <span class="text-danger">*</span></label>
                        <select name="skala_usaha" id="editUskala" class="form-select" required>
                            <?php foreach ($skalaOptions as $sk): ?>
                                <option value="<?= App::e($sk) ?>"><?= App::e($skalaLabels[$sk] ?? $sk) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jenis Usaha <span class="text-danger">*</span></label>
                        <input type="text" name="jenis_usaha" id="editUjenis" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Usaha <span class="text-danger">*</span></label>
                    <input type="text" name="nama_usaha" id="editUnama" class="form-control" required>
                </div>
                <?php if (($scope['level'] ?? '') !== 'rt'): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Wilayah RT</label>
                        <select name="rt_id" id="editUrt" class="form-select">
                            <option value="0">-- Tingkat Kelurahan --</option>
                            <?php foreach ($rtOptions as $rt): ?>
                                <option value="<?= (int) $rt['id'] ?>">RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" id="editUalamat" rows="2" class="form-control"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Perkiraan Modal (Rp)</label>
                        <input type="number" name="perkiraan_modal" id="editUmodal" class="form-control" min="0" step="500000">
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Jumlah Karyawan</label>
                        <input type="number" name="jumlah_karyawan" id="editUkaryawan" class="form-control" min="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = <?= json_encode(App::url('/potensi/umkm/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-usaha');
        if (!btn) return;
        document.getElementById('formEditUsaha').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editUskala').value = btn.getAttribute('data-skala') || '';
        document.getElementById('editUjenis').value = btn.getAttribute('data-jenis') || '';
        document.getElementById('editUnama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editUalamat').value = btn.getAttribute('data-alamat') || '';
        document.getElementById('editUmodal').value = btn.getAttribute('data-modal') || '0';
        document.getElementById('editUkaryawan').value = btn.getAttribute('data-karyawan') || '0';
        var rtSel = document.getElementById('editUrt');
        if (rtSel) rtSel.value = btn.getAttribute('data-rt-id') || '0';
    });
});
</script>
<?php endif; ?>

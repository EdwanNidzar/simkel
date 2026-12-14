<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $inventarisList */
/** @var array{total_item: int, baik: int, kurang_baik: int, rusak: int} $summary */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array{tahun: int, kelurahan_id: int} $filters */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Sarpras &amp; Inventaris Kantor Kelurahan</h2>
        <p class="text-muted small mb-0">
            Sheet sarpras kantor &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSarpras">
            <i class="bi bi-plus-circle me-1"></i>Tambah Inventaris
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Jenis Barang</div>
                <div class="h4 fw-bold mb-0"><?= $summary['total_item'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Kondisi Baik</div>
                <div class="h4 fw-bold text-success mb-0"><?= $summary['baik'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Kurang Baik</div>
                <div class="h4 fw-bold text-warning mb-0"><?= $summary['kurang_baik'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Rusak</div>
                <div class="h4 fw-bold text-danger mb-0"><?= $summary['rusak'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/potensi/sarpras')) ?>" class="row g-2 align-items-end">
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
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $filters['tahun'] > 0 ? $filters['tahun'] : '' ?>" placeholder="Semua">
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= App::e(App::url('/potensi/sarpras')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Nama Barang / Sarpras</th>
                        <th>Kelurahan</th>
                        <th class="text-end">Baik</th>
                        <th class="text-end">Kurang Baik</th>
                        <th class="text-end">Rusak</th>
                        <th class="text-end">Total</th>
                        <th>Tahun</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventarisList as $inv): ?>
                        <?php $tot = (int) $inv['jumlah_baik'] + (int) $inv['jumlah_kurang_baik'] + (int) $inv['jumlah_rusak']; ?>
                        <tr>
                            <td class="fw-semibold"><?= App::e((string) $inv['nama_barang']) ?></td>
                            <td><?= App::e((string) $inv['nama_kelurahan']) ?></td>
                            <td class="text-end text-success fw-semibold"><?= (int) $inv['jumlah_baik'] ?></td>
                            <td class="text-end text-warning fw-semibold"><?= (int) $inv['jumlah_kurang_baik'] ?></td>
                            <td class="text-end text-danger fw-semibold"><?= (int) $inv['jumlah_rusak'] ?></td>
                            <td class="text-end fw-bold"><?= $tot ?></td>
                            <td><?= (int) $inv['tahun_pendataan'] ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-inv"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditSarpras"
                                        data-id="<?= (int) $inv['id'] ?>"
                                        data-nama="<?= App::e((string) $inv['nama_barang']) ?>"
                                        data-baik="<?= (int) $inv['jumlah_baik'] ?>"
                                        data-kurang="<?= (int) $inv['jumlah_kurang_baik'] ?>"
                                        data-rusak="<?= (int) $inv['jumlah_rusak'] ?>"
                                        data-tahun="<?= (int) $inv['tahun_pendataan'] ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/potensi/sarpras/' . (int) $inv['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus barang inventaris ini?');">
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
<div class="modal fade" id="modalTambahSarpras" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/potensi/sarpras/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Inventaris Kantor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Baik</label>
                        <input type="number" name="jumlah_baik" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kurang Baik</label>
                        <input type="number" name="jumlah_kurang_baik" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Rusak</label>
                        <input type="number" name="jumlah_rusak" class="form-control" min="0" value="0">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Tahun Pendataan</label>
                    <input type="number" name="tahun_pendataan" class="form-control" min="2020" max="2099" value="<?= date('Y') ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditSarpras" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditInv" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Inventaris Kantor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Barang <span class="text-danger">*</span></label>
                    <input type="text" name="nama_barang" id="editInvNama" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Baik</label>
                        <input type="number" name="jumlah_baik" id="editInvBaik" class="form-control" min="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kurang Baik</label>
                        <input type="number" name="jumlah_kurang_baik" id="editInvKurang" class="form-control" min="0">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Rusak</label>
                        <input type="number" name="jumlah_rusak" id="editInvRusak" class="form-control" min="0">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Tahun Pendataan</label>
                    <input type="number" name="tahun_pendataan" id="editInvTahun" class="form-control" min="2020" max="2099" required>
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
    var baseUrl = <?= json_encode(App::url('/potensi/sarpras/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-inv');
        if (!btn) return;
        document.getElementById('formEditInv').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editInvNama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editInvBaik').value = btn.getAttribute('data-baik') || '0';
        document.getElementById('editInvKurang').value = btn.getAttribute('data-kurang') || '0';
        document.getElementById('editInvRusak').value = btn.getAttribute('data-rusak') || '0';
        document.getElementById('editInvTahun').value = btn.getAttribute('data-tahun') || '';
    });
});
</script>
<?php endif; ?>

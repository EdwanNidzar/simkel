<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $kegiatanList */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array{bulan: int, tahun: int, kelurahan_id: int} $filters */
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
        <h2 class="h4 fw-bold mb-1">Kegiatan Kelurahan</h2>
        <p class="text-muted small mb-0">
            Sheet KEGIATAN DI KELURAHAN &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKegiatan">
            <i class="bi bi-plus-circle me-1"></i>Tambah Kegiatan
        </button>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/kegiatan')) ?>" class="row g-2 align-items-end">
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

            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <option value="">-- Semua Bulan --</option>
                    <?php foreach ($namaBulan as $num => $lbl): ?>
                        <option value="<?= $num ?>" <?= $filters['bulan'] === $num ? 'selected' : '' ?>><?= App::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $filters['tahun'] > 0 ? $filters['tahun'] : '' ?>" placeholder="Semua">
            </div>

            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= App::e(App::url('/kegiatan')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Tanggal</th>
                        <th>Nama Kegiatan</th>
                        <th>Lokasi</th>
                        <th>Kelurahan</th>
                        <th>Keterangan</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kegiatanList as $kg): ?>
                        <tr>
                            <td class="text-nowrap"><?= App::e((string) $kg['tanggal_kegiatan']) ?></td>
                            <td class="fw-semibold"><?= App::e((string) $kg['nama_kegiatan']) ?></td>
                            <td><?= App::e((string) ($kg['lokasi'] ?: '-')) ?></td>
                            <td><?= App::e((string) $kg['nama_kelurahan']) ?></td>
                            <td><?= App::e((string) ($kg['keterangan'] ?: '-')) ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-kegiatan"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditKegiatan"
                                        data-id="<?= (int) $kg['id'] ?>"
                                        data-nama="<?= App::e((string) $kg['nama_kegiatan']) ?>"
                                        data-tanggal="<?= App::e((string) $kg['tanggal_kegiatan']) ?>"
                                        data-lokasi="<?= App::e((string) ($kg['lokasi'] ?? '')) ?>"
                                        data-keterangan="<?= App::e((string) ($kg['keterangan'] ?? '')) ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/kegiatan/' . (int) $kg['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus kegiatan ini?');">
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
<div class="modal fade" id="modalTambahKegiatan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/kegiatan/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Kegiatan Kelurahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kegiatan" class="form-control" maxlength="200" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control" maxlength="150" placeholder="Misal: Aula Kantor Kelurahan">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditKegiatan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditKegiatan" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Kegiatan Kelurahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kegiatan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kegiatan" id="editKegNama" class="form-control" maxlength="200" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kegiatan" id="editKegTanggal" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi</label>
                    <input type="text" name="lokasi" id="editKegLokasi" class="form-control" maxlength="150">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" id="editKegKeterangan" rows="2" class="form-control"></textarea>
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
    var baseUrl = <?= json_encode(App::url('/kegiatan/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-kegiatan');
        if (!btn) return;
        document.getElementById('formEditKegiatan').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editKegNama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editKegTanggal').value = btn.getAttribute('data-tanggal') || '';
        document.getElementById('editKegLokasi').value = btn.getAttribute('data-lokasi') || '';
        document.getElementById('editKegKeterangan').value = btn.getAttribute('data-keterangan') || '';
    });
});
</script>
<?php endif; ?>

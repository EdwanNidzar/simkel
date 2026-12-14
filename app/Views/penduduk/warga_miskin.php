<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $wargaMiskinList */
/** @var array<int, array<string, mixed>> $pendudukOptions */
/** @var int $tahunFilter */
/** @var bool $canWrite */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Warga Miskin (Kurang Mampu)</h2>
        <p class="text-muted small mb-0">
            Sheet 6.Lap.warga miskin &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <div class="d-flex gap-2">
        <?php if ($canWrite): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahWm">
                <i class="bi bi-plus-circle me-1"></i>Tambah Warga Miskin
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Tahun -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/penduduk/warga-miskin')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Filter Tahun Pendataan</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $tahunFilter > 0 ? $tahunFilter : '' ?>" placeholder="Semua tahun">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="<?= App::e(App::url('/penduduk/warga-miskin')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>NIK</th>
                        <th>Nama Lengkap</th>
                        <th>JK / Umur</th>
                        <th>Alamat &amp; Wilayah</th>
                        <th>Status Bantuan</th>
                        <th>Keterangan Kondisi</th>
                        <th>Tahun</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($wargaMiskinList as $wm): ?>
                        <tr>
                            <td><code><?= App::e((string) $wm['nik']) ?></code></td>
                            <td class="fw-semibold">
                                <a href="<?= App::e(App::url('/penduduk/' . (int) $wm['penduduk_id'])) ?>" class="text-decoration-none">
                                    <?= App::e((string) $wm['nama_lengkap']) ?>
                                </a>
                            </td>
                            <td class="text-nowrap"><?= App::e((string) $wm['jenis_kelamin']) ?> / <?= (int) ($wm['umur'] ?? 0) ?> th</td>
                            <td>
                                <div><?= App::e((string) $wm['alamat']) ?></div>
                                <div class="text-muted">RT <?= App::e((string) $wm['nomor_rt']) ?> / RW <?= App::e((string) $wm['nomor_rw']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info-emphasis">
                                    <?= App::e((string) ($wm['status_bantuan'] ?? '-')) ?>
                                </span>
                            </td>
                            <td><?= App::e((string) ($wm['keterangan_kondisi'] ?? '-')) ?></td>
                            <td><?= (int) $wm['tahun_pendataan'] ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-wm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditWm"
                                        data-id="<?= (int) $wm['id'] ?>"
                                        data-penduduk-id="<?= (int) $wm['penduduk_id'] ?>"
                                        data-tahun="<?= (int) $wm['tahun_pendataan'] ?>"
                                        data-bantuan="<?= App::e((string) ($wm['status_bantuan'] ?? '')) ?>"
                                        data-keterangan="<?= App::e((string) ($wm['keterangan_kondisi'] ?? '')) ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/penduduk/warga-miskin/' . (int) $wm['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus data warga miskin <?= App::e((string) $wm['nama_lengkap']) ?>?');">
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
<!-- Modal Tambah -->
<div class="modal fade" id="modalTambahWm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/penduduk/warga-miskin/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Data Warga Miskin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Penduduk <span class="text-danger">*</span></label>
                    <select name="penduduk_id" class="form-select" required>
                        <option value="">-- Pilih Penduduk --</option>
                        <?php foreach ($pendudukOptions as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= App::e((string) $p['nama_lengkap']) ?> (<?= App::e((string) $p['nik']) ?> &bull; RT <?= App::e((string) $p['nomor_rt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tahun Pendataan <span class="text-danger">*</span></label>
                    <input type="number" name="tahun_pendataan" class="form-control" min="2020" max="2099" value="<?= date('Y') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Bantuan</label>
                    <input type="text" name="status_bantuan" class="form-control" placeholder="Contoh: PKH / BPNT / Terdaftar DTKS / Usulan">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan Kondisi</label>
                    <textarea name="keterangan_kondisi" rows="2" class="form-control" placeholder="Deskripsi kondisi sosial/ekonomi"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEditWm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditWm" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Data Warga Miskin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Penduduk <span class="text-danger">*</span></label>
                    <select name="penduduk_id" id="editWmPendudukId" class="form-select" required>
                        <?php foreach ($pendudukOptions as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= App::e((string) $p['nama_lengkap']) ?> (<?= App::e((string) $p['nik']) ?> &bull; RT <?= App::e((string) $p['nomor_rt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tahun Pendataan <span class="text-danger">*</span></label>
                    <input type="number" name="tahun_pendataan" id="editWmTahun" class="form-control" min="2020" max="2099" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Bantuan</label>
                    <input type="text" name="status_bantuan" id="editWmBantuan" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan Kondisi</label>
                    <textarea name="keterangan_kondisi" id="editWmKeterangan" rows="2" class="form-control"></textarea>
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
    var baseUpdateUrl = <?= json_encode(App::url('/penduduk/warga-miskin/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-wm');
        if (!btn) return;
        document.getElementById('formEditWm').action = baseUpdateUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editWmPendudukId').value = btn.getAttribute('data-penduduk-id') || '';
        document.getElementById('editWmTahun').value = btn.getAttribute('data-tahun') || '';
        document.getElementById('editWmBantuan').value = btn.getAttribute('data-bantuan') || '';
        document.getElementById('editWmKeterangan').value = btn.getAttribute('data-keterangan') || '';
    });
});
</script>
<?php endif; ?>

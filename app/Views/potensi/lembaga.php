<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $lembagaList */
/** @var array<int, string> $kategoriOptions */
/** @var array<string, string> $kategoriLabels */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array{kategori: string, kelurahan_id: int} $filters */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Kelembagaan, PKK &amp; Partai Politik</h2>
        <p class="text-muted small mb-0">
            Sheet PKK, LK, DATA LEMBAGA &amp; PARPOL &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahLembaga">
            <i class="bi bi-plus-circle me-1"></i>Tambah Lembaga / Parpol
        </button>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/potensi/lembaga')) ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($kategoriOptions as $kat): ?>
                        <option value="<?= App::e($kat) ?>" <?= $filters['kategori'] === $kat ? 'selected' : '' ?>>
                            <?= App::e($kategoriLabels[$kat] ?? $kat) ?>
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
                <a href="<?= App::e(App::url('/potensi/lembaga')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Kategori</th>
                        <th>Nama Lembaga / Organisasi</th>
                        <th>Kelurahan</th>
                        <th class="text-end">Jumlah Pengurus / Anggota</th>
                        <th>Keterangan</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lembagaList as $l): ?>
                        <tr>
                            <td><span class="badge text-bg-info"><?= App::e($kategoriLabels[$l['kategori']] ?? $l['kategori']) ?></span></td>
                            <td class="fw-semibold"><?= App::e((string) $l['nama_lembaga']) ?></td>
                            <td><?= App::e((string) $l['nama_kelurahan']) ?></td>
                            <td class="text-end fw-semibold"><?= (int) ($l['jumlah_pengurus_anggota'] ?? 0) ?></td>
                            <td><?= App::e((string) ($l['keterangan'] ?: '-')) ?></td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-lmb"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditLembaga"
                                        data-id="<?= (int) $l['id'] ?>"
                                        data-kategori="<?= App::e((string) $l['kategori']) ?>"
                                        data-nama="<?= App::e((string) $l['nama_lembaga']) ?>"
                                        data-jumlah="<?= (int) ($l['jumlah_pengurus_anggota'] ?? 0) ?>"
                                        data-ket="<?= App::e((string) ($l['keterangan'] ?? '')) ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/potensi/lembaga/' . (int) $l['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus data lembaga ini?');">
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
<div class="modal fade" id="modalTambahLembaga" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/potensi/lembaga/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Lembaga / Organisasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <select name="kategori" class="form-select" required>
                        <?php foreach ($kategoriOptions as $kat): ?>
                            <option value="<?= App::e($kat) ?>"><?= App::e($kategoriLabels[$kat] ?? $kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lembaga <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lembaga" class="form-control" placeholder="Karang Taruna / LPMK / PKK Pokja I / Parpol" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah Pengurus / Anggota</label>
                    <input type="number" name="jumlah_pengurus_anggota" class="form-control" min="0" value="0">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" maxlength="150">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditLembaga" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditLmb" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Lembaga / Organisasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                    <select name="kategori" id="editLmbKat" class="form-select" required>
                        <?php foreach ($kategoriOptions as $kat): ?>
                            <option value="<?= App::e($kat) ?>"><?= App::e($kategoriLabels[$kat] ?? $kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lembaga <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lembaga" id="editLmbNama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jumlah Pengurus / Anggota</label>
                    <input type="number" name="jumlah_pengurus_anggota" id="editLmbJumlah" class="form-control" min="0">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <input type="text" name="keterangan" id="editLmbKet" class="form-control" maxlength="150">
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
    var baseUrl = <?= json_encode(App::url('/potensi/lembaga/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-lmb');
        if (!btn) return;
        document.getElementById('formEditLmb').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editLmbKat').value = btn.getAttribute('data-kategori') || '';
        document.getElementById('editLmbNama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editLmbJumlah').value = btn.getAttribute('data-jumlah') || '0';
        document.getElementById('editLmbKet').value = btn.getAttribute('data-ket') || '';
    });
});
</script>
<?php endif; ?>

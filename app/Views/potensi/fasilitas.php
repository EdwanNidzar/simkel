<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $fasilitasList */
/** @var array<string, int> $rekapKategori */
/** @var array<int, string> $kategoriOptions */
/** @var array<string, string> $kategoriLabels */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var array{kategori: string, kelurahan_id: int, rt_id: int} $filters */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Fasilitas Wilayah</h2>
        <p class="text-muted small mb-0">
            Pendidikan, Kesehatan, Rumah Ibadah, BPK/Damkar, &amp; Fasilitas Umum &bull;
            Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahFasilitas">
            <i class="bi bi-plus-circle me-1"></i>Tambah Fasilitas
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($kategoriOptions as $kat): ?>
        <div class="col-6 col-md">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted"><?= App::e($kategoriLabels[$kat] ?? $kat) ?></div>
                    <div class="h4 fw-bold mb-0"><?= (int) ($rekapKategori[$kat] ?? 0) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/potensi/fasilitas')) ?>" class="row g-2 align-items-end">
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
                <a href="<?= App::e(App::url('/potensi/fasilitas')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Sub-Kategori</th>
                        <th>Nama Fasilitas</th>
                        <th>Alamat</th>
                        <th>Wilayah</th>
                        <th>Status</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fasilitasList as $fw): ?>
                        <?php $aktif = (int) ($fw['status_aktif'] ?? 1) === 1; ?>
                        <tr>
                            <td><span class="badge text-bg-light border text-dark"><?= App::e($kategoriLabels[$fw['kategori']] ?? $fw['kategori']) ?></span></td>
                            <td><?= App::e((string) $fw['sub_kategori']) ?></td>
                            <td class="fw-semibold"><?= App::e((string) $fw['nama_fasilitas']) ?></td>
                            <td><?= App::e((string) ($fw['alamat'] ?: '-')) ?></td>
                            <td class="text-nowrap">
                                <?= App::e((string) $fw['nama_kelurahan']) ?>
                                <?php if (!empty($fw['nomor_rt'])): ?>
                                    <div class="text-muted">RT <?= App::e((string) $fw['nomor_rt']) ?> / RW <?= App::e((string) $fw['nomor_rw']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $aktif ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                    <?= $aktif ? 'Aktif' : 'Non-Aktif' ?>
                                </span>
                            </td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-fw"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditFasilitas"
                                        data-id="<?= (int) $fw['id'] ?>"
                                        data-rt-id="<?= (int) ($fw['rt_id'] ?? 0) ?>"
                                        data-kategori="<?= App::e((string) $fw['kategori']) ?>"
                                        data-sub="<?= App::e((string) $fw['sub_kategori']) ?>"
                                        data-nama="<?= App::e((string) $fw['nama_fasilitas']) ?>"
                                        data-alamat="<?= App::e((string) ($fw['alamat'] ?? '')) ?>"
                                        data-aktif="<?= $aktif ? '1' : '0' ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/potensi/fasilitas/' . (int) $fw['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus fasilitas <?= App::e((string) $fw['nama_fasilitas']) ?>?');">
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
<div class="modal fade" id="modalTambahFasilitas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/potensi/fasilitas/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Fasilitas Wilayah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-select" required>
                            <?php foreach ($kategoriOptions as $kat): ?>
                                <option value="<?= App::e($kat) ?>"><?= App::e($kategoriLabels[$kat] ?? $kat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Sub-Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="sub_kategori" class="form-control" placeholder="TK / SD / Posyandu / Langgar / BPK" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Fasilitas <span class="text-danger">*</span></label>
                    <input type="text" name="nama_fasilitas" class="form-control" required>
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
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="addFwAktif" name="status_aktif" value="1" checked>
                    <label class="form-check-label small fw-semibold" for="addFwAktif">Fasilitas Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditFasilitas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditFw" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Fasilitas Wilayah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" id="editFwKat" class="form-select" required>
                            <?php foreach ($kategoriOptions as $kat): ?>
                                <option value="<?= App::e($kat) ?>"><?= App::e($kategoriLabels[$kat] ?? $kat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Sub-Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="sub_kategori" id="editFwSub" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Fasilitas <span class="text-danger">*</span></label>
                    <input type="text" name="nama_fasilitas" id="editFwNama" class="form-control" required>
                </div>
                <?php if (($scope['level'] ?? '') !== 'rt'): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Wilayah RT</label>
                        <select name="rt_id" id="editFwRt" class="form-select">
                            <option value="0">-- Tingkat Kelurahan --</option>
                            <?php foreach ($rtOptions as $rt): ?>
                                <option value="<?= (int) $rt['id'] ?>">RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="alamat" id="editFwAlamat" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="editFwAktif" name="status_aktif" value="1">
                    <label class="form-check-label small fw-semibold" for="editFwAktif">Fasilitas Aktif</label>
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
    var baseUrl = <?= json_encode(App::url('/potensi/fasilitas/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-fw');
        if (!btn) return;
        document.getElementById('formEditFw').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editFwKat').value = btn.getAttribute('data-kategori') || '';
        document.getElementById('editFwSub').value = btn.getAttribute('data-sub') || '';
        document.getElementById('editFwNama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editFwAlamat').value = btn.getAttribute('data-alamat') || '';
        document.getElementById('editFwAktif').checked = btn.getAttribute('data-aktif') === '1';
        var rtSel = document.getElementById('editFwRt');
        if (rtSel) rtSel.value = btn.getAttribute('data-rt-id') || '0';
    });
});
</script>
<?php endif; ?>

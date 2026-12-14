<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $retribusiList */
/** @var array<int, array<string, mixed>> $kkAvailable */
/** @var array{total_terdata: int, langganan: int, tidak_langganan: int, total_iuran: float} $summary */
/** @var bool $canWrite */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Retribusi Angkut Sampah</h2>
        <p class="text-muted small mb-0">
            Sheet 3.data angkut sampah &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <?php if ($canWrite): ?>
        <button
            type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahRetribusi"
            <?= $kkAvailable === [] ? 'disabled title="Semua KK pada wilayah ini sudah terdata"' : '' ?>
        >
            <i class="bi bi-plus-circle me-1"></i>Tambah Data Retribusi
        </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total KK Terdata</div>
                <div class="h4 fw-bold mb-0"><?= $summary['total_terdata'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Berlangganan Gerobak</div>
                <div class="h4 fw-bold text-success mb-0"><?= $summary['langganan'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Tidak Berlangganan</div>
                <div class="h4 fw-bold text-secondary mb-0"><?= $summary['tidak_langganan'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Iuran Bulanan</div>
                <div class="h4 fw-bold text-primary mb-0">Rp <?= number_format($summary['total_iuran'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle small js-datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>No. KK</th>
                        <th>Kepala / Perwakilan KK</th>
                        <th>Wilayah</th>
                        <th>Status Gerobak</th>
                        <th>Petugas Gerobak</th>
                        <th class="text-end">Nominal Iuran</th>
                        <th>Indikator KK</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($retribusiList as $rs): ?>
                        <?php $isLangganan = (int) ($rs['berlangganan_gerobak'] ?? 0) === 1; ?>
                        <tr>
                            <td><code><?= App::e((string) $rs['no_kk']) ?></code></td>
                            <td class="fw-semibold"><?= App::e((string) $rs['nama_kepala_keluarga']) ?></td>
                            <td class="text-nowrap">RT <?= App::e((string) $rs['nomor_rt']) ?> / RW <?= App::e((string) $rs['nomor_rw']) ?></td>
                            <td>
                                <span class="badge <?= $isLangganan ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                    <?= $isLangganan ? 'Ya (Langganan)' : 'Tidak' ?>
                                </span>
                            </td>
                            <td><?= App::e((string) ($rs['nama_petugas_gerobak'] ?? '-')) ?></td>
                            <td class="text-end fw-semibold">
                                Rp <?= number_format((float) ($rs['nominal_iuran'] ?? 0), 0, ',', '.') ?>
                            </td>
                            <td>
                                <?php if ((int) ($rs['memiliki_kompos'] ?? 0) === 1): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis">Kompos</span>
                                <?php endif; ?>
                                <?php if ((int) ($rs['memilah_sampah'] ?? 0) === 1): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis">Pilah</span>
                                <?php endif; ?>
                                <?php if ((int) ($rs['anggota_bank_sampah'] ?? 0) === 1): ?>
                                    <span class="badge bg-primary-subtle text-primary-emphasis">Bank Sampah</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-retribusi"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditRetribusi"
                                        data-id="<?= (int) $rs['id'] ?>"
                                        data-kk="<?= App::e((string) $rs['no_kk'] . ' - ' . (string) $rs['nama_kepala_keluarga']) ?>"
                                        data-langganan="<?= $isLangganan ? '1' : '0' ?>"
                                        data-petugas="<?= App::e((string) ($rs['nama_petugas_gerobak'] ?? '')) ?>"
                                        data-iuran="<?= (int) ($rs['nominal_iuran'] ?? 0) ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/penduduk/retribusi-sampah/' . (int) $rs['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus data retribusi sampah untuk KK <?= App::e((string) $rs['no_kk']) ?>?');">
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
<div class="modal fade" id="modalTambahRetribusi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/penduduk/retribusi-sampah/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Retribusi Sampah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Kartu Keluarga <span class="text-danger">*</span></label>
                    <select name="kk_id" class="form-select" required>
                        <option value="">-- Pilih KK --</option>
                        <?php foreach ($kkAvailable as $kk): ?>
                            <option value="<?= (int) $kk['id'] ?>">
                                <?= App::e((string) $kk['no_kk']) ?> &mdash; <?= App::e((string) $kk['kepala_keluarga']) ?> (RT <?= App::e((string) $kk['nomor_rt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3 form-check">
                    <input class="form-check-input" type="checkbox" id="addLangganan" name="berlangganan_gerobak" value="1" checked>
                    <label class="form-check-label small fw-semibold" for="addLangganan">Berlangganan Gerobak Sampah</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Petugas Gerobak</label>
                    <input type="text" name="nama_petugas_gerobak" class="form-control" placeholder="Misal: ACHMADI">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nominal Iuran Bulanan (Rp)</label>
                    <input type="number" name="nominal_iuran" class="form-control" min="0" step="500" value="5000">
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
<div class="modal fade" id="modalEditRetribusi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditRetribusi" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Retribusi Sampah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kartu Keluarga</label>
                    <input type="text" id="editRetKkLabel" class="form-control bg-light" readonly>
                </div>
                <div class="mb-3 form-check">
                    <input class="form-check-input" type="checkbox" id="editRetLangganan" name="berlangganan_gerobak" value="1">
                    <label class="form-check-label small fw-semibold" for="editRetLangganan">Berlangganan Gerobak Sampah</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Petugas Gerobak</label>
                    <input type="text" name="nama_petugas_gerobak" id="editRetPetugas" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nominal Iuran Bulanan (Rp)</label>
                    <input type="number" name="nominal_iuran" id="editRetIuran" class="form-control" min="0" step="500">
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
    var baseUpdateUrl = <?= json_encode(App::url('/penduduk/retribusi-sampah/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-retribusi');
        if (!btn) return;
        document.getElementById('formEditRetribusi').action = baseUpdateUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editRetKkLabel').value = btn.getAttribute('data-kk') || '';
        document.getElementById('editRetLangganan').checked = btn.getAttribute('data-langganan') === '1';
        document.getElementById('editRetPetugas').value = btn.getAttribute('data-petugas') || '';
        document.getElementById('editRetIuran').value = btn.getAttribute('data-iuran') || '0';
    });
});
</script>
<?php endif; ?>

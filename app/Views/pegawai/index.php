<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $pegawaiList */
/** @var array<string, int> $summary */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<int, string> $jabatanOptions */
/** @var array<int, string> $statusKepOptions */
/** @var array{kelurahan_id: int, status_kepegawaian: string, is_active: string} $filters */
/** @var bool $canWrite */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var string $csrfToken */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Data Aparat Kelurahan (ASN &amp; PTT)</h2>
        <p class="text-muted small mb-0">
            Sheet DATA APARAT &bull; Wilayah aktif: <strong><?= App::e($territoryLabel) ?></strong>
            <?php if (!$canWrite): ?>
                &bull; <span class="badge bg-secondary-subtle text-secondary-emphasis">Mode Monitoring (Read-Only)</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="d-flex gap-2">
        <a href="<?= App::e(App::url('/pegawai/absensi')) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-calendar2-check me-1"></i>Rekap Kehadiran
        </a>
        <?php if ($canWrite): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPegawai">
                <i class="bi bi-person-plus-fill me-1"></i>Tambah Pegawai
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Pegawai Aktif</div>
                <div class="h4 fw-bold mb-0"><?= $summary['total_aktif'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">ASN Aktif</div>
                <div class="h4 fw-bold text-primary mb-0"><?= $summary['asn_aktif'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">PTT / Honorer Aktif</div>
                <div class="h4 fw-bold text-info mb-0"><?= $summary['ptt_aktif'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Non-Aktif</div>
                <div class="h4 fw-bold text-secondary mb-0"><?= $summary['non_aktif'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/pegawai')) ?>" class="row g-2 align-items-end">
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
                <label class="form-label small fw-semibold mb-1">Status Kepegawaian</label>
                <select name="status_kepegawaian" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <?php foreach ($statusKepOptions as $opt): ?>
                        <option value="<?= App::e($opt) ?>" <?= $filters['status_kepegawaian'] === $opt ? 'selected' : '' ?>>
                            <?= App::e($opt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status Aktif</label>
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <option value="1" <?= $filters['is_active'] === '1' ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= $filters['is_active'] === '0' ? 'selected' : '' ?>>Non-Aktif</option>
                </select>
            </div>

            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= App::e(App::url('/pegawai')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>NIP / ID</th>
                        <th>Nama Pegawai</th>
                        <th>Jabatan</th>
                        <th>Status Kepegawaian</th>
                        <th>Kelurahan</th>
                        <th>Keaktifan</th>
                        <?php if ($canWrite): ?>
                            <th class="text-end">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pegawaiList as $pg): ?>
                        <?php $aktif = (int) ($pg['is_active'] ?? 1) === 1; ?>
                        <tr>
                            <td><code><?= App::e((string) ($pg['nip'] ?: '-')) ?></code></td>
                            <td class="fw-semibold"><?= App::e((string) $pg['nama_pegawai']) ?></td>
                            <td><?= App::e((string) $pg['jabatan']) ?></td>
                            <td>
                                <span class="badge <?= ($pg['status_kepegawaian'] ?? '') === 'ASN' ? 'text-bg-primary' : 'text-bg-info' ?>">
                                    <?= App::e((string) $pg['status_kepegawaian']) ?>
                                </span>
                            </td>
                            <td><?= App::e((string) $pg['nama_kelurahan']) ?></td>
                            <td>
                                <span class="badge <?= $aktif ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                    <?= $aktif ? 'Aktif' : 'Non-Aktif' ?>
                                </span>
                            </td>
                            <?php if ($canWrite): ?>
                                <td class="text-end text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm btn-edit-pegawai"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditPegawai"
                                        data-id="<?= (int) $pg['id'] ?>"
                                        data-nip="<?= App::e((string) ($pg['nip'] ?? '')) ?>"
                                        data-nama="<?= App::e((string) $pg['nama_pegawai']) ?>"
                                        data-jabatan="<?= App::e((string) $pg['jabatan']) ?>"
                                        data-status="<?= App::e((string) $pg['status_kepegawaian']) ?>"
                                        data-aktif="<?= $aktif ? '1' : '0' ?>"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= App::e(App::url('/pegawai/' . (int) $pg['id'] . '/hapus')) ?>" class="d-inline" onsubmit="return confirm('Hapus pegawai <?= App::e((string) $pg['nama_pegawai']) ?>? Riwayat absensinya juga akan terhapus.');">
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
<div class="modal fade" id="modalTambahPegawai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/pegawai/simpan')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Aparat Kelurahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Pegawai <span class="text-danger">*</span></label>
                    <input type="text" name="nama_pegawai" class="form-control" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">NIP (Opsional untuk PTT)</label>
                    <input type="text" name="nip" class="form-control" maxlength="30">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                        <select name="jabatan" class="form-select" required>
                            <?php foreach ($jabatanOptions as $jab): ?>
                                <option value="<?= App::e($jab) ?>"><?= App::e($jab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status_kepegawaian" class="form-select" required>
                            <?php foreach ($statusKepOptions as $st): ?>
                                <option value="<?= App::e($st) ?>"><?= App::e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="addPgAktif" name="is_active" value="1" checked>
                    <label class="form-check-label small fw-semibold" for="addPgAktif">Pegawai Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditPegawai" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formEditPegawai" action="" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Edit Data Pegawai</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Pegawai <span class="text-danger">*</span></label>
                    <input type="text" name="nama_pegawai" id="editPgNama" class="form-control" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">NIP</label>
                    <input type="text" name="nip" id="editPgNip" class="form-control" maxlength="30">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                        <select name="jabatan" id="editPgJabatan" class="form-select" required>
                            <?php foreach ($jabatanOptions as $jab): ?>
                                <option value="<?= App::e($jab) ?>"><?= App::e($jab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status_kepegawaian" id="editPgStatus" class="form-select" required>
                            <?php foreach ($statusKepOptions as $st): ?>
                                <option value="<?= App::e($st) ?>"><?= App::e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="editPgAktif" name="is_active" value="1">
                    <label class="form-check-label small fw-semibold" for="editPgAktif">Pegawai Aktif</label>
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
    var baseUrl = <?= json_encode(App::url('/pegawai/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-edit-pegawai');
        if (!btn) return;
        document.getElementById('formEditPegawai').action = baseUrl + btn.getAttribute('data-id') + '/update';
        document.getElementById('editPgNip').value = btn.getAttribute('data-nip') || '';
        document.getElementById('editPgNama').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editPgJabatan').value = btn.getAttribute('data-jabatan') || '';
        document.getElementById('editPgStatus').value = btn.getAttribute('data-status') || 'ASN';
        document.getElementById('editPgAktif').checked = btn.getAttribute('data-aktif') === '1';
    });
});
</script>
<?php endif; ?>

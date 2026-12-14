<?php

use App\Config\App;

/** @var string $mode */
/** @var array<string, mixed>|null $transaksi */
/** @var array<int, array<string, mixed>> $jenisOptions */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var array<int, array<string, mixed>> $pendudukOptions */
/** @var array<int, string> $statusOptions */
/** @var array<string, mixed> $oldInput */
/** @var string $csrfToken */

$isEdit = $mode === 'edit' && is_array($transaksi);
$actionUrl = $isEdit
    ? App::url('/pelayanan/' . (int) $transaksi['id'] . '/update')
    : App::url('/pelayanan/simpan');

$val = static function (string $key, mixed $default = '') use ($oldInput, $transaksi): string {
    if (array_key_exists($key, $oldInput)) {
        return (string) $oldInput[$key];
    }
    if (is_array($transaksi) && array_key_exists($key, $transaksi)) {
        return (string) ($transaksi[$key] ?? $default);
    }
    return (string) $default;
};
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= $isEdit ? 'Edit Transaksi Pelayanan' : 'Catat Pelayanan Baru' ?></h2>
        <p class="text-muted small mb-0">Pencatatan surat administrasi, kependudukan, perizinan, dan pertanahan (Sporadik).</p>
    </div>
    <a href="<?= App::e(App::url('/pelayanan')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?= App::e($actionUrl) ?>">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="jenis_pelayanan_id" class="form-label small fw-semibold">Jenis Layanan / Surat <span class="text-danger">*</span></label>
                    <?php $selJenis = $val('jenis_pelayanan_id'); ?>
                    <select id="jenis_pelayanan_id" name="jenis_pelayanan_id" class="form-select" required>
                        <option value="">-- Pilih Jenis Pelayanan --</option>
                        <?php foreach ($jenisOptions as $j): ?>
                            <option value="<?= (int) $j['id'] ?>" <?= $selJenis === (string) $j['id'] ? 'selected' : '' ?>>
                                [<?= App::e((string) $j['kode_surat']) ?>] <?= App::e((string) $j['nama_layanan']) ?> (<?= App::e(ucfirst((string) $j['kategori'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="penduduk_id" class="form-label small fw-semibold">Tautkan Penduduk Terdaftar (Opsional)</label>
                    <?php $selPend = $val('penduduk_id'); ?>
                    <select id="penduduk_id" name="penduduk_id" class="form-select">
                        <option value="">-- Pemohon Luar / Input Manual --</option>
                        <?php foreach ($pendudukOptions as $p): ?>
                            <option
                                value="<?= (int) $p['id'] ?>"
                                data-nama="<?= App::e((string) $p['nama_lengkap']) ?>"
                                data-rt-id="<?= (int) $p['rt_id'] ?>"
                                <?= $selPend === (string) $p['id'] ? 'selected' : '' ?>
                            >
                                <?= App::e((string) $p['nama_lengkap']) ?> (NIK: <?= App::e((string) $p['nik']) ?> &bull; RT <?= App::e((string) $p['nomor_rt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="nama_pemohon" class="form-label small fw-semibold">Nama Pemohon <span class="text-danger">*</span></label>
                    <input type="text" id="nama_pemohon" name="nama_pemohon" class="form-control" maxlength="150" value="<?= App::e($val('nama_pemohon')) ?>" required>
                </div>

                <div class="col-md-6">
                    <label for="rt_id" class="form-label small fw-semibold">Wilayah RT Pemohon (Opsional)</label>
                    <?php $selRt = $val('rt_id'); ?>
                    <select id="rt_id" name="rt_id" class="form-select">
                        <option value="">-- Tidak Spesifik RT / Luar --</option>
                        <?php foreach ($rtOptions as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>" <?= $selRt === (string) $rt['id'] ? 'selected' : '' ?>>
                                RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="nomor_surat" class="form-label small fw-semibold">Nomor Surat</label>
                    <input type="text" id="nomor_surat" name="nomor_surat" class="form-control" maxlength="100" value="<?= App::e($val('nomor_surat')) ?>" placeholder="Kosongkan untuk generate otomatis">
                </div>

                <div class="col-md-4">
                    <label for="tanggal_pengajuan" class="form-label small fw-semibold">Tanggal Pengajuan <span class="text-danger">*</span></label>
                    <input type="date" id="tanggal_pengajuan" name="tanggal_pengajuan" class="form-control" value="<?= App::e($val('tanggal_pengajuan', date('Y-m-d'))) ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="status_pengajuan" class="form-label small fw-semibold">Status Pengajuan</label>
                    <?php $selStatus = $val('status_pengajuan', 'selesai'); ?>
                    <select id="status_pengajuan" name="status_pengajuan" class="form-select">
                        <?php foreach ($statusOptions as $st): ?>
                            <option value="<?= App::e($st) ?>" <?= $selStatus === $st ? 'selected' : '' ?>><?= App::e(ucfirst($st)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label for="keterangan" class="form-label small fw-semibold">Keperluan / Keterangan Tambahan</label>
                    <textarea id="keterangan" name="keterangan" rows="3" class="form-control" placeholder="Contoh: Untuk persyaratan melamar pekerjaan / pendaftaran sekolah / pengurusan BPJS"><?= App::e($val('keterangan')) ?></textarea>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= App::e(App::url('/pelayanan')) ?>" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var pendSelect = document.getElementById('penduduk_id');
    var namaInput = document.getElementById('nama_pemohon');
    var rtSelect = document.getElementById('rt_id');

    if (pendSelect) {
        pendSelect.addEventListener('change', function () {
            var opt = pendSelect.options[pendSelect.selectedIndex];
            if (!opt || !opt.value) return;
            var nama = opt.getAttribute('data-nama');
            var rtId = opt.getAttribute('data-rt-id');
            if (nama && namaInput) {
                namaInput.value = nama;
            }
            if (rtId && rtSelect) {
                rtSelect.value = rtId;
            }
        });
    }
});
</script>

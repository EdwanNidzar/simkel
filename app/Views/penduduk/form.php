<?php

use App\Config\App;

/** @var string $mode */
/** @var array<string, mixed>|null $penduduk */
/** @var array<int, array<string, mixed>> $kkOptions */
/** @var array<int, string> $agamaOptions */
/** @var array<int, string> $pendidikanOptions */
/** @var array<int, string> $perkawinanOptions */
/** @var array<int, string> $statusHidupOptions */
/** @var array<int, string> $pekerjaanSuggestions */
/** @var array<string, mixed> $oldInput */
/** @var string $csrfToken */

$isEdit = $mode === 'edit' && is_array($penduduk);
$actionUrl = $isEdit
    ? App::url('/penduduk/' . (int) $penduduk['id'] . '/update')
    : App::url('/penduduk/simpan');

$val = static function (string $key, mixed $default = '') use ($oldInput, $penduduk): string {
    if (array_key_exists($key, $oldInput)) {
        return (string) $oldInput[$key];
    }
    if (is_array($penduduk) && array_key_exists($key, $penduduk)) {
        return (string) ($penduduk[$key] ?? $default);
    }
    return (string) $default;
};
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= $isEdit ? 'Edit Data Penduduk' : 'Tambah Data Penduduk' ?></h2>
        <p class="text-muted small mb-0">Lengkapi biodata penduduk sesuai Kartu Keluarga (KK).</p>
    </div>
    <a href="<?= App::e(App::url('/penduduk')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?= App::e($actionUrl) ?>">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="kk_id" class="form-label small fw-semibold">Kartu Keluarga (KK) <span class="text-danger">*</span></label>
                    <select id="kk_id" name="kk_id" class="form-select" required>
                        <option value="">-- Pilih Nomor KK --</option>
                        <?php $selectedKk = $val('kk_id'); ?>
                        <?php foreach ($kkOptions as $kk): ?>
                            <option value="<?= (int) $kk['id'] ?>" <?= $selectedKk === (string) $kk['id'] ? 'selected' : '' ?>>
                                <?= App::e((string) $kk['no_kk']) ?> &mdash; <?= App::e((string) $kk['kepala_keluarga']) ?> (RT <?= App::e((string) $kk['nomor_rt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="nik" class="form-label small fw-semibold">NIK (16 Digit) <span class="text-danger">*</span></label>
                    <input type="text" id="nik" name="nik" class="form-control" maxlength="20" value="<?= App::e($val('nik')) ?>" required>
                </div>

                <div class="col-md-6">
                    <label for="nama_lengkap" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" maxlength="150" value="<?= App::e($val('nama_lengkap')) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="jenis_kelamin" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                    <?php $jkVal = $val('jenis_kelamin', 'L'); ?>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                        <option value="L" <?= $jkVal === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                        <option value="P" <?= $jkVal === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="tanggal_lahir" class="form-label small fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" value="<?= App::e($val('tanggal_lahir')) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="kewarganegaraan" class="form-label small fw-semibold">Kewarganegaraan</label>
                    <?php $wnVal = $val('kewarganegaraan', 'WNI'); ?>
                    <select id="kewarganegaraan" name="kewarganegaraan" class="form-select">
                        <option value="WNI" <?= $wnVal === 'WNI' ? 'selected' : '' ?>>WNI</option>
                        <option value="WNA" <?= $wnVal === 'WNA' ? 'selected' : '' ?>>WNA</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="agama" class="form-label small fw-semibold">Agama <span class="text-danger">*</span></label>
                    <?php $agmVal = $val('agama', 'Islam'); ?>
                    <select id="agama" name="agama" class="form-select" required>
                        <?php foreach ($agamaOptions as $opt): ?>
                            <option value="<?= App::e($opt) ?>" <?= $agmVal === $opt ? 'selected' : '' ?>><?= App::e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="pendidikan_terakhir" class="form-label small fw-semibold">Pendidikan Terakhir <span class="text-danger">*</span></label>
                    <?php $eduVal = $val('pendidikan_terakhir', 'SLTA Umum/SMU'); ?>
                    <select id="pendidikan_terakhir" name="pendidikan_terakhir" class="form-select" required>
                        <?php foreach ($pendidikanOptions as $opt): ?>
                            <option value="<?= App::e($opt) ?>" <?= $eduVal === $opt ? 'selected' : '' ?>><?= App::e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="pekerjaan" class="form-label small fw-semibold">Pekerjaan <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="pekerjaan"
                        name="pekerjaan"
                        class="form-control"
                        list="pekerjaanList"
                        maxlength="100"
                        value="<?= App::e($val('pekerjaan')) ?>"
                        required
                    >
                    <datalist id="pekerjaanList">
                        <?php foreach ($pekerjaanSuggestions as $job): ?>
                            <option value="<?= App::e($job) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="col-md-4">
                    <label for="status_perkawinan" class="form-label small fw-semibold">Status Perkawinan <span class="text-danger">*</span></label>
                    <?php $marVal = $val('status_perkawinan', 'Belum Kawin'); ?>
                    <select id="status_perkawinan" name="status_perkawinan" class="form-select" required>
                        <?php foreach ($perkawinanOptions as $opt): ?>
                            <option value="<?= App::e($opt) ?>" <?= $marVal === $opt ? 'selected' : '' ?>><?= App::e($opt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="status_hidup" class="form-label small fw-semibold">Status Kependudukan</label>
                    <?php $shVal = $val('status_hidup', 'hidup'); ?>
                    <select id="status_hidup" name="status_hidup" class="form-select">
                        <?php foreach ($statusHidupOptions as $opt): ?>
                            <option value="<?= App::e($opt) ?>" <?= $shVal === $opt ? 'selected' : '' ?>><?= App::e(ucfirst($opt)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" maxlength="25" value="<?= App::e($val('no_hp')) ?>" placeholder="Opsional">
                </div>

                <div class="col-12">
                    <?php $isPemilih = $val('is_pemilih_pemilu', '1') === '1'; ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_pemilih_pemilu" name="is_pemilih_pemilu" value="1" <?= $isPemilih ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="is_pemilih_pemilu">
                            Terdaftar sebagai Pemilih dalam Pemilu (Sheet 5 poin i)
                        </label>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= App::e(App::url('/penduduk')) ?>" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Penduduk' ?>
                </button>
            </div>
        </form>
    </div>
</div>

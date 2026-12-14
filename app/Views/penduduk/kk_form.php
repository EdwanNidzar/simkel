<?php

use App\Config\App;

/** @var string $mode */
/** @var array<string, mixed>|null $kk */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var array<string, mixed> $oldInput */
/** @var string $csrfToken */

$isEdit = $mode === 'edit' && is_array($kk);
$actionUrl = $isEdit
    ? App::url('/penduduk/kk/' . (int) $kk['id'] . '/update')
    : App::url('/penduduk/kk/simpan');

$val = static function (string $key, mixed $default = '') use ($oldInput, $kk): string {
    if (array_key_exists($key, $oldInput)) {
        return (string) $oldInput[$key];
    }
    if (is_array($kk) && array_key_exists($key, $kk)) {
        return (string) ($kk[$key] ?? $default);
    }
    return (string) $default;
};
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= $isEdit ? 'Edit Kartu Keluarga' : 'Tambah Kartu Keluarga' ?></h2>
        <p class="text-muted small mb-0">Kelola data Kartu Keluarga (KK) serta indikator pengelolaan sampah rumah tangga.</p>
    </div>
    <a href="<?= App::e(App::url('/penduduk?tab=kk')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?= App::e($actionUrl) ?>">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="no_kk" class="form-label small fw-semibold">Nomor KK <span class="text-danger">*</span></label>
                    <input type="text" id="no_kk" name="no_kk" class="form-control" maxlength="20" value="<?= App::e($val('no_kk')) ?>" required>
                </div>

                <div class="col-md-6">
                    <label for="rt_id" class="form-label small fw-semibold">Wilayah RT <span class="text-danger">*</span></label>
                    <?php if ($scope['level'] === 'rt' && count($rtOptions) === 1): ?>
                        <?php $singleRt = $rtOptions[0]; ?>
                        <input type="hidden" name="rt_id" value="<?= (int) $singleRt['id'] ?>">
                        <input
                            type="text"
                            class="form-control bg-light"
                            value="RT <?= App::e((string) $singleRt['nomor_rt']) ?> / RW <?= App::e((string) $singleRt['nomor_rw']) ?> - <?= App::e((string) $singleRt['nama_kelurahan']) ?>"
                            readonly
                        >
                    <?php else: ?>
                        <?php $selectedRt = $val('rt_id'); ?>
                        <select id="rt_id" name="rt_id" class="form-select" required>
                            <option value="">-- Pilih RT --</option>
                            <?php foreach ($rtOptions as $rt): ?>
                                <option value="<?= (int) $rt['id'] ?>" <?= $selectedRt === (string) $rt['id'] ? 'selected' : '' ?>>
                                    RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?> - <?= App::e((string) $rt['nama_kelurahan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label for="status_kk" class="form-label small fw-semibold">Status Domisili KK</label>
                    <?php $statusVal = $val('status_kk', 'kk_setempat'); ?>
                    <select id="status_kk" name="status_kk" class="form-select">
                        <option value="kk_setempat" <?= $statusVal === 'kk_setempat' ? 'selected' : '' ?>>KK Setempat</option>
                        <option value="non_kk_setempat" <?= $statusVal === 'non_kk_setempat' ? 'selected' : '' ?>>Non-KK Setempat</option>
                    </select>
                </div>

                <div class="col-md-8">
                    <label for="alamat" class="form-label small fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                    <textarea id="alamat" name="alamat" rows="2" class="form-control" required><?= App::e($val('alamat')) ?></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold d-block">Indikator Pengelolaan Sampah Rumah Tangga</label>
                    <div class="d-flex flex-wrap gap-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="memiliki_kompos" name="memiliki_kompos" value="1" <?= $val('memiliki_kompos', '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="memiliki_kompos">Memiliki Kompos</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="memilah_sampah" name="memilah_sampah" value="1" <?= $val('memilah_sampah', '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="memilah_sampah">Memilah Sampah</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="anggota_bank_sampah" name="anggota_bank_sampah" value="1" <?= $val('anggota_bank_sampah', '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="anggota_bank_sampah">Anggota Bank Sampah</label>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="<?= App::e(App::url('/penduduk?tab=kk')) ?>" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Kartu Keluarga' ?>
                </button>
            </div>
        </form>
    </div>
</div>

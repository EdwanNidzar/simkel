<?php

use App\Config\App;

/** @var array<int, array<string, mixed>> $absensiList */
/** @var int $bulan */
/** @var int $tahun */
/** @var int $filterKelId */
/** @var string $statusKep */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<int, string> $statusKepOptions */
/** @var array{jumlah_pegawai: int, total_jh: int, total_tk: int, rata_persen: float} $summary */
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
        <h2 class="h4 fw-bold mb-1">Rekap Kehadiran ASN &amp; PTT</h2>
        <p class="text-muted small mb-0">
            Periode: <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong> &bull;
            Wilayah: <strong><?= App::e($territoryLabel) ?></strong>
        </p>
    </div>

    <a href="<?= App::e(App::url('/pegawai')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-person-badge me-1"></i>Daftar Aparat
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Pegawai Aktif</div>
                <div class="h4 fw-bold mb-0"><?= $summary['jumlah_pegawai'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Total Hari Hadir (JH)</div>
                <div class="h4 fw-bold text-success mb-0"><?= $summary['total_jh'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Tanpa Kabar (TK)</div>
                <div class="h4 fw-bold text-danger mb-0"><?= $summary['total_tk'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <div class="small text-muted">Rata-rata Kehadiran</div>
                <div class="h4 fw-bold text-primary mb-0"><?= number_format($summary['rata_persen'], 1) ?>%</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Periode -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/pegawai/absensi')) ?>" class="row g-2 align-items-end">
            <?php if (($scope['level'] ?? '') === 'kecamatan'): ?>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Kelurahan</label>
                    <select name="kelurahan_id" class="form-select form-select-sm">
                        <option value="">-- Semua Kelurahan --</option>
                        <?php foreach ($kelurahanOptions as $kel): ?>
                            <option value="<?= (int) $kel['id'] ?>" <?= $filterKelId === (int) $kel['id'] ? 'selected' : '' ?>>
                                <?= App::e((string) $kel['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php foreach ($namaBulan as $num => $lbl): ?>
                        <option value="<?= $num ?>" <?= $bulan === $num ? 'selected' : '' ?>><?= App::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2099" value="<?= $tahun ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status_kepegawaian" class="form-select form-select-sm">
                    <option value="">-- Semua --</option>
                    <?php foreach ($statusKepOptions as $st): ?>
                        <option value="<?= App::e($st) ?>" <?= $statusKep === $st ? 'selected' : '' ?>><?= App::e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0">
            Lembar Rekap Kehadiran (JHK, JH, TK, Izin, Sakit, DL, CT)
        </h3>
        <?php if (!$canWrite): ?>
            <span class="badge bg-secondary-subtle text-secondary-emphasis">Read-Only</span>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <?php if ($absensiList === []): ?>
            <p class="text-muted small mb-0">Belum ada pegawai aktif pada filter wilayah ini.</p>
        <?php elseif ($canWrite): ?>
            <form method="post" action="<?= App::e(App::url('/pegawai/absensi/simpan')) ?>">
                <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                <input type="hidden" name="status_kepegawaian" value="<?= App::e($statusKep) ?>">

                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle small mb-3">
                        <thead class="table-light text-center">
                            <tr>
                                <th class="text-start">Nama Pegawai &amp; Jabatan</th>
                                <th>Status</th>
                                <th style="width: 78px;">JHK</th>
                                <th style="width: 78px;">JH</th>
                                <th style="width: 72px;">TK</th>
                                <th style="width: 72px;">Izin</th>
                                <th style="width: 72px;">Sakit</th>
                                <th style="width: 72px;">DL</th>
                                <th style="width: 72px;">CT</th>
                                <th style="width: 85px;">% Hadir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($absensiList as $row): ?>
                                <?php $pid = (int) $row['pegawai_id']; ?>
                                <tr class="absensi-row">
                                    <td>
                                        <div class="fw-semibold"><?= App::e((string) $row['nama_pegawai']) ?></div>
                                        <div class="text-muted"><?= App::e((string) $row['jabatan']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= ($row['status_kepegawaian'] ?? '') === 'ASN' ? 'text-bg-primary' : 'text-bg-info' ?>">
                                            <?= App::e((string) $row['status_kepegawaian']) ?>
                                        </span>
                                    </td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][jhk]" class="form-control form-control-sm text-center inp-jhk" min="0" max="31" value="<?= (int) $row['jhk'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][jh]" class="form-control form-control-sm text-center inp-jh" min="0" max="31" value="<?= (int) $row['jh'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][tk]" class="form-control form-control-sm text-center" min="0" max="31" value="<?= (int) $row['tk'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][izin]" class="form-control form-control-sm text-center" min="0" max="31" value="<?= (int) $row['izin'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][sakit]" class="form-control form-control-sm text-center" min="0" max="31" value="<?= (int) $row['sakit'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][dl]" class="form-control form-control-sm text-center" min="0" max="31" value="<?= (int) $row['dl'] ?>"></td>
                                    <td><input type="number" name="absensi[<?= $pid ?>][ct]" class="form-control form-control-sm text-center" min="0" max="31" value="<?= (int) $row['ct'] ?>"></td>
                                    <td class="text-center fw-bold cell-persen"><?= number_format((float) $row['persentase'], 1) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i>Simpan Rekap Kehadiran Bulan Ini
                    </button>
                </div>
            </form>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.absensi-row').forEach(function (tr) {
                    var jhkEl = tr.querySelector('.inp-jhk');
                    var jhEl = tr.querySelector('.inp-jh');
                    var outEl = tr.querySelector('.cell-persen');
                    function recalc() {
                        var jhk = parseFloat(jhkEl.value) || 0;
                        var jh = parseFloat(jhEl.value) || 0;
                        var pct = jhk > 0 ? ((jh / jhk) * 100).toFixed(1) : '0.0';
                        outEl.textContent = pct + '%';
                    }
                    jhkEl.addEventListener('input', recalc);
                    jhEl.addEventListener('input', recalc);
                });
            });
            </script>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-sm align-middle small js-datatable w-100">
                    <thead class="table-light text-center">
                        <tr>
                            <th class="text-start">Nama Pegawai</th>
                            <th>Jabatan</th>
                            <th>Kelurahan</th>
                            <th>Status</th>
                            <th>JHK</th>
                            <th>JH</th>
                            <th>TK</th>
                            <th>Izin</th>
                            <th>Sakit</th>
                            <th>DL</th>
                            <th>CT</th>
                            <th>% Hadir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($absensiList as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= App::e((string) $row['nama_pegawai']) ?></td>
                                <td><?= App::e((string) $row['jabatan']) ?></td>
                                <td><?= App::e((string) $row['nama_kelurahan']) ?></td>
                                <td class="text-center"><?= App::e((string) $row['status_kepegawaian']) ?></td>
                                <td class="text-center"><?= (int) $row['jhk'] ?></td>
                                <td class="text-center fw-semibold text-success"><?= (int) $row['jh'] ?></td>
                                <td class="text-center text-danger"><?= (int) $row['tk'] ?></td>
                                <td class="text-center"><?= (int) $row['izin'] ?></td>
                                <td class="text-center"><?= (int) $row['sakit'] ?></td>
                                <td class="text-center"><?= (int) $row['dl'] ?></td>
                                <td class="text-center"><?= (int) $row['ct'] ?></td>
                                <td class="text-center fw-bold"><?= number_format((float) $row['persentase'], 1) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

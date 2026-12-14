<?php

use App\Config\App;

/** @var array<string, mixed> $penduduk */
/** @var array<int, array<string, mixed>> $anggotaKk */
/** @var array<int, array<string, mixed>> $riwayatMutasi */
/** @var bool $canWrite */
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1"><?= App::e((string) $penduduk['nama_lengkap']) ?></h2>
        <p class="text-muted small mb-0">
            NIK: <code><?= App::e((string) $penduduk['nik']) ?></code> &bull;
            No. KK: <code><?= App::e((string) $penduduk['no_kk']) ?></code>
        </p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canWrite): ?>
            <a href="<?= App::e(App::url('/penduduk/' . (int) $penduduk['id'] . '/edit')) ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil me-1"></i>Edit Penduduk
            </a>
        <?php endif; ?>
        <a href="<?= App::e(App::url('/penduduk')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-2"></i>Biodata Penduduk</h3>
            </div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">NIK</dt>
                    <dd class="col-7"><code><?= App::e((string) $penduduk['nik']) ?></code></dd>

                    <dt class="col-5 text-muted">Nama Lengkap</dt>
                    <dd class="col-7 fw-semibold"><?= App::e((string) $penduduk['nama_lengkap']) ?></dd>

                    <dt class="col-5 text-muted">Jenis Kelamin</dt>
                    <dd class="col-7"><?= $penduduk['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></dd>

                    <dt class="col-5 text-muted">Tanggal Lahir / Umur</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['tanggal_lahir']) ?> (<?= (int) ($penduduk['umur'] ?? 0) ?> tahun)</dd>

                    <dt class="col-5 text-muted">Kewarganegaraan</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['kewarganegaraan']) ?></dd>

                    <dt class="col-5 text-muted">Agama</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['agama']) ?></dd>

                    <dt class="col-5 text-muted">Pendidikan Terakhir</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['pendidikan_terakhir']) ?></dd>

                    <dt class="col-5 text-muted">Pekerjaan</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['pekerjaan']) ?></dd>

                    <dt class="col-5 text-muted">Status Perkawinan</dt>
                    <dd class="col-7"><?= App::e((string) $penduduk['status_perkawinan']) ?></dd>

                    <dt class="col-5 text-muted">Pemilih Pemilu</dt>
                    <dd class="col-7"><?= (int) ($penduduk['is_pemilih_pemilu'] ?? 0) === 1 ? 'Ya' : 'Tidak' ?></dd>

                    <dt class="col-5 text-muted">No. HP</dt>
                    <dd class="col-7"><?= App::e((string) ($penduduk['no_hp'] ?? '-')) ?></dd>

                    <dt class="col-5 text-muted">Wilayah</dt>
                    <dd class="col-7">
                        RT <?= App::e((string) $penduduk['nomor_rt']) ?> / RW <?= App::e((string) $penduduk['nomor_rw']) ?>,
                        Kel. <?= App::e((string) $penduduk['nama_kelurahan']) ?>
                    </dd>

                    <dt class="col-5 text-muted mb-0">Alamat KK</dt>
                    <dd class="col-7 mb-0"><?= App::e((string) $penduduk['alamat']) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-people text-success me-2"></i>Anggota dalam KK yang Sama (<?= count($anggotaKk) ?>)</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>JK / Umur</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($anggotaKk as $a): ?>
                                <tr class="<?= (int) $a['id'] === (int) $penduduk['id'] ? 'table-primary' : '' ?>">
                                    <td>
                                        <a href="<?= App::e(App::url('/penduduk/' . (int) $a['id'])) ?>" class="text-decoration-none fw-semibold">
                                            <?= App::e((string) $a['nama_lengkap']) ?>
                                        </a>
                                    </td>
                                    <td><?= App::e((string) $a['jenis_kelamin']) ?> / <?= (int) ($a['umur'] ?? 0) ?> th</td>
                                    <td><?= App::e(ucfirst((string) $a['status_hidup'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-info me-2"></i>Riwayat Mutasi</h3>
                <a href="<?= App::e(App::url('/mutasi')) ?>" class="btn btn-link btn-sm p-0 text-decoration-none">Kelola Mutasi</a>
            </div>
            <div class="card-body p-0">
                <?php if ($riwayatMutasi === []): ?>
                    <p class="text-muted small p-3 mb-0">Belum ada catatan mutasi untuk penduduk ini.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayatMutasi as $m): ?>
                                    <tr>
                                        <td><?= App::e((string) $m['tanggal_peristiwa']) ?></td>
                                        <td><span class="badge text-bg-info"><?= App::e(ucfirst((string) $m['jenis_mutasi'])) ?></span></td>
                                        <td><?= App::e((string) ($m['keterangan'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

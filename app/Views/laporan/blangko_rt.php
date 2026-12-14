<?php

use App\Config\App;
use App\Models\LaporanModel;

/** @var array<string, mixed> $rtDetail */
/** @var array<int, array<string, mixed>> $rtOptions */
/** @var int $selectedRtId */
/** @var int $bulan */
/** @var int $tahun */
/** @var array<string, mixed>|null $laporan */
/** @var string $statusLaporan */
/** @var array<string, mixed> $demografi */
/** @var array<string, array{l: int, p: int, total: int}> $mutasi */
/** @var array<int, array<string, mixed>> $sampahList */
/** @var array<int, array<string, mixed>> $kriminalitasList */
/** @var array<int, array<string, mixed>> $fasilitasList */
/** @var array<int, array<string, mixed>> $usahaList */
/** @var array<int, array<string, mixed>> $wargaMiskinList */
/** @var bool $canEditRt */
/** @var bool $canVerify */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $csrfToken */

$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$ring = $demografi['ringkasan'];
$statusLabel = LaporanModel::STATUS_LABELS[$statusLaporan] ?? $statusLaporan;
$statusBadge = LaporanModel::statusBadgeClass($statusLaporan);
?>

<style>
@media print {
    .app-topbar, .app-sidebar, .sidebar-backdrop, footer, .no-print {
        display: none !important;
    }
    .app-main {
        margin: 0 !important;
        padding: 0 !important;
    }
    .card {
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        break-inside: avoid;
    }
}
</style>

<!-- Header & Toolbar (No Print) -->
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4 no-print">
    <div>
        <h2 class="h4 fw-bold mb-1">
            Blangko Laporan Bulanan RT <?= App::e((string) $rtDetail['nomor_rt']) ?> / RW <?= App::e((string) $rtDetail['nomor_rw']) ?>
        </h2>
        <p class="text-muted small mb-0">
            Kel. <?= App::e((string) $rtDetail['nama_kelurahan']) ?> &bull;
            Periode: <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong> &bull;
            Status: <span class="badge <?= App::e($statusBadge) ?>"><?= App::e($statusLabel) ?></span>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Cetak Blangko
        </button>
        <a href="<?= App::e(App::url("/export/blangko-rt?rt_id={$selectedRtId}&bulan={$bulan}&tahun={$tahun}")) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel (.xlsx)
        </a>

        <?php if ($canEditRt): ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKirimLaporan">
                <i class="bi bi-send-check me-1"></i>Kirim Laporan ke Kelurahan
            </button>
        <?php endif; ?>

        <?php if ($canVerify): ?>
            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalVerifikasiRt">
                <i class="bi bi-clipboard-check me-1"></i>Verifikasi Laporan RT
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Filter RT & Periode -->
<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/laporan/blangko-rt')) ?>" class="row g-2 align-items-end">
            <?php if (count($rtOptions) > 1): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Pilih RT</label>
                    <select name="rt_id" class="form-select form-select-sm">
                        <?php foreach ($rtOptions as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>" <?= $selectedRtId === (int) $rt['id'] ? 'selected' : '' ?>>
                                RT <?= App::e((string) $rt['nomor_rt']) ?> / RW <?= App::e((string) $rt['nomor_rw']) ?> - <?= App::e((string) $rt['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="rt_id" value="<?= $selectedRtId ?>">
            <?php endif; ?>

            <div class="col-md-3">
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

            <div class="col-md-auto">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Muat Blangko</button>
            </div>
        </form>
    </div>
</div>

<?php if ($laporan !== null && !empty($laporan['keterangan_pengiriman'])): ?>
    <div class="alert alert-<?= $statusLaporan === 'revisi' ? 'warning' : ($statusLaporan === 'disetujui' ? 'success' : 'info') ?> small mb-4">
        <strong>Catatan Status (<?= App::e($statusLabel) ?>):</strong>
        <?= App::e((string) $laporan['keterangan_pengiriman']) ?>
        <?php if (!empty($laporan['tanggal_diterima'])): ?>
            &bull; Tanggal Diterima: <strong><?= App::e((string) $laporan['tanggal_diterima']) ?></strong>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Kop Blangko Resmi -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body text-center py-3">
        <div class="fw-bold">LAPORAN BULANAN RUKUN TETANGGA (PERWALI BANJARMASIN NO. 85 TAHUN 2025)</div>
        <div class="small text-muted">
            RT <?= App::e((string) $rtDetail['nomor_rt']) ?> / RW <?= App::e((string) $rtDetail['nomor_rw']) ?> &bull;
            Kelurahan <?= App::e((string) $rtDetail['nama_kelurahan']) ?> &bull;
            Kecamatan <?= App::e((string) $rtDetail['nama_kecamatan']) ?> &bull;
            Periode <?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?>
        </div>
        <div class="small mt-1">
            Ketua RT: <strong><?= App::e((string) ($rtDetail['nama_ketua_rt'] ?? '-')) ?></strong> &bull;
            Lurah: <strong><?= App::e((string) ($rtDetail['nama_lurah'] ?? '-')) ?></strong> &bull;
            Total KK: <strong><?= $ring['total_kk'] ?></strong> &bull;
            Penduduk Hidup: <strong><?= $ring['total_penduduk'] ?></strong> (L: <?= $ring['laki_laki'] ?>, P: <?= $ring['perempuan'] ?>)
        </div>
    </div>
</div>

<!-- 1. DEMOGRAFI OTOMATIS (SHEET 1) -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2">
                <h3 class="h6 fw-bold mb-0">1A. Kelompok Umur (0 s/d 75+ Tahun) &mdash; Auto GROUP BY</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light">
                        <tr><th>Umur</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Jml</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demografi['kelompok_umur'] as $r): ?>
                            <tr>
                                <td><?= App::e($r['label']) ?> Tahun</td>
                                <td class="text-end"><?= $r['l'] ?></td>
                                <td class="text-end"><?= $r['p'] ?></td>
                                <td class="text-end fw-semibold"><?= $r['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">1B. Pendidikan Terakhir</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light"><tr><th>Pendidikan</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Jml</th></tr></thead>
                    <tbody>
                        <?php foreach ($demografi['pendidikan'] as $r): ?>
                            <tr><td><?= App::e($r['label']) ?></td><td class="text-end"><?= $r['l'] ?></td><td class="text-end"><?= $r['p'] ?></td><td class="text-end fw-semibold"><?= $r['total'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">1C. Agama &amp; 1D. Status Perkawinan</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light"><tr><th>Agama</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Jml</th></tr></thead>
                    <tbody>
                        <?php foreach ($demografi['agama'] as $r): ?>
                            <tr><td><?= App::e($r['label']) ?></td><td class="text-end"><?= $r['l'] ?></td><td class="text-end"><?= $r['p'] ?></td><td class="text-end fw-semibold"><?= $r['total'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <table class="table table-sm table-bordered mb-0 small border-top">
                    <thead class="table-light"><tr><th>Status Perkawinan</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Jml</th></tr></thead>
                    <tbody>
                        <?php foreach ($demografi['status_perkawinan'] as $r): ?>
                            <tr><td><?= App::e($r['label']) ?></td><td class="text-end"><?= $r['l'] ?></td><td class="text-end"><?= $r['p'] ?></td><td class="text-end fw-semibold"><?= $r['total'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- 2. MUTASI PENDUDUK (SHEET 2) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2">
        <h3 class="h6 fw-bold mb-0">2. Mutasi Penduduk &amp; Nikah / Talaq / Rujuk / Cerai</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Awal Bulan</th><th>Lahir (+)</th><th>Mati (-)</th><th>Datang (+)</th><th>Pindah (-)</th><th>Akhir Bulan</th>
                        <th>Nikah</th><th>Talaq</th><th>Rujuk</th><th>Cerai</th>
                    </tr>
                </thead>
                <tbody class="text-center">
                    <tr>
                        <td><strong><?= $mutasi['awal_bulan']['total'] ?></strong> (<?= $mutasi['awal_bulan']['l'] ?>L/<?= $mutasi['awal_bulan']['p'] ?>P)</td>
                        <td class="text-success"><?= $mutasi['lahir']['total'] ?></td>
                        <td class="text-danger"><?= $mutasi['mati']['total'] ?></td>
                        <td class="text-primary"><?= $mutasi['datang']['total'] ?></td>
                        <td class="text-warning"><?= $mutasi['pindah']['total'] ?></td>
                        <td class="table-primary fw-bold"><?= $mutasi['akhir_bulan']['total'] ?> (<?= $mutasi['akhir_bulan']['l'] ?>L/<?= $mutasi['akhir_bulan']['p'] ?>P)</td>
                        <td><?= $mutasi['nikah']['total'] ?></td>
                        <td><?= $mutasi['talaq']['total'] ?></td>
                        <td><?= $mutasi['rujuk']['total'] ?></td>
                        <td><?= $mutasi['cerai']['total'] ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3. RETRIBUSI SAMPAH & 5. POTENSI RT -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">3. Data Angkut Sampah &amp; Indikator KK</h3></div>
            <div class="card-body small">
                <div class="mb-2">
                    KK Kompos: <strong><?= $ring['memiliki_kompos'] ?></strong> &bull;
                    Memilah Sampah: <strong><?= $ring['memilah_sampah'] ?></strong> &bull;
                    Bank Sampah: <strong><?= $ring['anggota_bank_sampah'] ?></strong> &bull;
                    Langganan Gerobak: <strong><?= $ring['sampah_langganan'] ?></strong> (Rp <?= number_format($ring['sampah_total_iuran'], 0, ',', '.') ?>)
                </div>
                <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>KK / Kepala Keluarga</th><th>Gerobak</th><th>Petugas</th><th class="text-end">Iuran</th></tr></thead>
                        <tbody>
                            <?php foreach ($sampahList as $sp): ?>
                                <tr>
                                    <td><?= App::e((string) $sp['nama_kepala_keluarga']) ?></td>
                                    <td><?= (int) $sp['berlangganan_gerobak'] === 1 ? 'Ya' : 'Tidak' ?></td>
                                    <td><?= App::e((string) ($sp['nama_petugas_gerobak'] ?: '-')) ?></td>
                                    <td class="text-end">Rp <?= number_format((float) $sp['nominal_iuran'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">5. Potensi Wilayah, Pemilih Pemilu &amp; Usaha RT</h3></div>
            <div class="card-body small">
                <div class="mb-2">
                    Pemilih Pemilu: <strong><?= $ring['pemilih_total'] ?></strong> (L: <?= $ring['pemilih_l'] ?>, P: <?= $ring['pemilih_p'] ?>) &bull;
                    Total Rumah: <strong><?= (int) ($rtDetail['total_rumah'] ?? 0) ?></strong>
                </div>
                <div class="fw-semibold mb-1">Fasilitas (<?= count($fasilitasList) ?>) &amp; UMKM/Usaha (<?= count($usahaList) ?>):</div>
                <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light"><tr><th>Tipe</th><th>Nama</th><th>Alamat</th></tr></thead>
                        <tbody>
                            <?php foreach ($fasilitasList as $fw): ?>
                                <tr><td>Fasilitas (<?= App::e((string) $fw['sub_kategori']) ?>)</td><td><?= App::e((string) $fw['nama_fasilitas']) ?></td><td><?= App::e((string) ($fw['alamat'] ?: '-')) ?></td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($usahaList as $u): ?>
                                <tr><td><?= App::e((string) $u['jenis_usaha']) ?></td><td><?= App::e((string) $u['nama_usaha']) ?></td><td><?= App::e((string) ($u['alamat'] ?: '-')) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4. GANGGUAN KEAMANAN & KRIMINALITAS (SHEET 4 - 28 JENIS) -->
<div class="card border-0 shadow-sm mb-4" id="bagian-kriminalitas">
    <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0">4. Laporan Gangguan Keamanan &amp; Kriminalitas (28 Jenis)</h3>
        <?php if ($canEditRt): ?>
            <span class="badge bg-primary-subtle text-primary-emphasis no-print">Dapat Diisi Ketua RT</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($canEditRt): ?>
            <form method="post" action="<?= App::e(App::url('/laporan/blangko-rt/kriminalitas')) ?>">
                <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                <div class="row g-2">
                    <?php foreach (array_chunk($kriminalitasList, 14) as $chunk): ?>
                        <div class="col-lg-6">
                            <table class="table table-sm table-bordered align-middle small mb-0">
                                <thead class="table-light">
                                    <tr><th>Jenis Gangguan</th><th style="width:95px;" class="text-center">Dilaporkan</th><th style="width:105px;" class="text-center">Diselesaikan</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($chunk as $kr): ?>
                                        <?php $mkId = (int) $kr['master_kriminalitas_id']; ?>
                                        <tr>
                                            <td><?= App::e((string) $kr['nama_kejahatan']) ?></td>
                                            <td><input type="number" name="krim[<?= $mkId ?>][dilaporkan]" class="form-control form-control-sm text-center" min="0" value="<?= (int) $kr['jumlah_dilaporkan'] ?>"></td>
                                            <td><input type="number" name="krim[<?= $mkId ?>][diselesaikan]" class="form-control form-control-sm text-center" min="0" value="<?= (int) $kr['jumlah_diselesaikan'] ?>"></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex justify-content-end mt-3 no-print">
                    <button type="submit" class="btn btn-outline-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i>Simpan Data Kriminalitas
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="row g-2">
                <?php foreach (array_chunk($kriminalitasList, 14) as $chunk): ?>
                    <div class="col-lg-6">
                        <table class="table table-sm table-bordered small mb-0">
                            <thead class="table-light"><tr><th>Jenis Gangguan</th><th class="text-end">Dilaporkan</th><th class="text-end">Diselesaikan</th></tr></thead>
                            <tbody>
                                <?php foreach ($chunk as $kr): ?>
                                    <tr>
                                        <td><?= App::e((string) $kr['nama_kejahatan']) ?></td>
                                        <td class="text-end"><?= (int) $kr['jumlah_dilaporkan'] ?></td>
                                        <td class="text-end"><?= (int) $kr['jumlah_diselesaikan'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 6. WARGA MISKIN -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-2">
        <h3 class="h6 fw-bold mb-0">6. Laporan Warga Miskin RT <?= App::e((string) $rtDetail['nomor_rt']) ?> (<?= count($wargaMiskinList) ?> Orang)</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0 small">
                <thead class="table-light"><tr><th>No</th><th>NIK</th><th>Nama Lengkap</th><th>Umur</th><th>Status Bantuan</th><th>Keterangan</th></tr></thead>
                <tbody>
                    <?php if ($wargaMiskinList === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-2">Belum ada data warga miskin.</td></tr>
                    <?php else: ?>
                        <?php foreach ($wargaMiskinList as $idx => $wm): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><code><?= App::e((string) $wm['nik']) ?></code></td>
                                <td class="fw-semibold"><?= App::e((string) $wm['nama_lengkap']) ?></td>
                                <td><?= (int) ($wm['umur'] ?? 0) ?> th</td>
                                <td><?= App::e((string) ($wm['status_bantuan'] ?: '-')) ?></td>
                                <td><?= App::e((string) ($wm['keterangan_kondisi'] ?: '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canEditRt): ?>
<div class="modal fade no-print" id="modalKirimLaporan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/laporan/kirim')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <input type="hidden" name="bulan" value="<?= $bulan ?>">
            <input type="hidden" name="tahun" value="<?= $tahun ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Kirim Laporan ke Kelurahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Laporan RT <?= App::e((string) $rtDetail['nomor_rt']) ?> periode <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong>
                    akan berstatus <strong>Menunggu Verifikasi</strong> oleh Operator Kelurahan.
                </p>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Pengiriman (Opsional)</label>
                    <input type="text" name="keterangan_pengiriman" class="form-control" value="Dikirim melalui sistem SIMKEL">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Ya, Kirim Sekarang</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canVerify && $laporan !== null): ?>
<div class="modal fade no-print" id="modalVerifikasiRt" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= App::e(App::url('/laporan/' . (int) $laporan['id'] . '/verifikasi')) ?>" class="modal-content">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken) ?>">
            <input type="hidden" name="redirect_to" value="<?= App::e("/laporan/blangko-rt/{$tahun}/{$bulan}?rt_id={$selectedRtId}") ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Verifikasi Laporan RT <?= App::e((string) $rtDetail['nomor_rt']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keputusan Verifikasi</label>
                    <select name="status_laporan" class="form-select" required>
                        <option value="disetujui">Setujui Laporan (Disetujui)</option>
                        <option value="revisi">Kembalikan untuk Revisi</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Verifikasi / Revisi</label>
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Isi catatan apabila laporan perlu diperbaiki atau keterangan persetujuan"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Verifikasi</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

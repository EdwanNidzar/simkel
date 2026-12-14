<?php

use App\Config\App;
use App\Models\FasilitasModel;
use App\Models\LaporanModel;

/** @var int $bulan */
/** @var int $tahun */
/** @var int $filterKelId */
/** @var array<string, mixed>|null $selectedKel */
/** @var array<int, array<string, mixed>> $kelurahanOptions */
/** @var array<string, mixed> $demografi */
/** @var array<string, array{l: int, p: int, total: int}> $mutasi */
/** @var array<string, int> $pelayananSummary */
/** @var array<int, array<string, mixed>> $rekapLayanan */
/** @var array<string, int> $pegawaiSummary */
/** @var array<int, array<string, mixed>> $absensiList */
/** @var array<string, int> $rekapFasilitas */
/** @var array{total_unit: int, total_umkm: int, total_industri: int, total_modal: float, total_karyawan: int} $usahaSummary */
/** @var array<int, array<string, mixed>> $lembagaList */
/** @var array<int, array<string, mixed>> $inventarisList */
/** @var array<int, array<string, mixed>> $kriminalitasList */
/** @var array<int, array<string, mixed>> $kegiatanList */
/** @var array<int, array<string, mixed>> $setoranList */
/** @var array<string, int> $setoranRingkasan */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */

$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$judulWilayah = $selectedKel !== null
    ? 'Kelurahan ' . $selectedKel['nama_kelurahan']
    : 'Kecamatan Banjarmasin Selatan (12 Kelurahan)';
$ring = $demografi['ringkasan'];
$exportUrl = App::url("/export/rekap-kelurahan?bulan={$bulan}&tahun={$tahun}" . ($filterKelId > 0 ? "&kelurahan_id={$filterKelId}" : ''));
?>

<style>
@media print {
    .app-topbar, .app-sidebar, .sidebar-backdrop, footer, .no-print {
        display: none !important;
    }
    .app-main { margin: 0 !important; padding: 0 !important; }
    .card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }
}
</style>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4 no-print">
    <div>
        <h2 class="h4 fw-bold mb-1">Rekapitulasi <?= App::e($judulWilayah) ?></h2>
        <p class="text-muted small mb-0">
            Konsolidasi seluruh data laporan bulanan periode <strong><?= App::e($namaBulan[$bulan] ?? (string) $bulan) ?> <?= $tahun ?></strong>
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Cetak Rekap
        </button>
        <a href="<?= App::e($exportUrl) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel (.xlsx)
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body py-3">
        <form method="get" action="<?= App::e(App::url('/laporan/rekap-kelurahan')) ?>" class="row g-2 align-items-end">
            <?php if (($scope['level'] ?? '') === 'kecamatan'): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Lingkup Kelurahan</label>
                    <select name="kelurahan_id" class="form-select form-select-sm">
                        <option value="">-- Gabungan 12 Kelurahan (Kecamatan) --</option>
                        <?php foreach ($kelurahanOptions as $kel): ?>
                            <option value="<?= (int) $kel['id'] ?>" <?= $filterKelId === (int) $kel['id'] ? 'selected' : '' ?>>
                                <?= App::e((string) $kel['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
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
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Tampilkan Rekap</button>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan Eksekutif -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">KK / Penduduk Hidup</div><div class="h5 fw-bold mb-0"><?= $ring['total_kk'] ?> KK / <?= $ring['total_penduduk'] ?> Jiwa</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Pelayanan Surat</div><div class="h5 fw-bold text-primary mb-0"><?= $pelayananSummary['total'] ?> Transaksi</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Aparat Aktif (ASN/PTT)</div><div class="h5 fw-bold text-success mb-0"><?= $pegawaiSummary['total_aktif'] ?> (<?= $pegawaiSummary['asn_aktif'] ?>/<?= $pegawaiSummary['ptt_aktif'] ?>)</div></div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm"><div class="card-body py-3"><div class="small text-muted">Setoran RT Disetujui</div><div class="h5 fw-bold text-info mb-0"><?= $setoranRingkasan['disetujui'] ?> / <?= $setoranRingkasan['total_rt'] ?> RT</div></div></div>
    </div>
</div>

<!-- Demografi & Mutasi -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">1. Ringkasan Demografi &amp; Agama</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light"><tr><th>Agama</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($demografi['agama'] as $r): ?>
                            <tr><td><?= App::e($r['label']) ?></td><td class="text-end"><?= $r['l'] ?></td><td class="text-end"><?= $r['p'] ?></td><td class="text-end fw-semibold"><?= $r['total'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">2. Mutasi Penduduk Periode <?= App::e($namaBulan[$bulan] ?? '') ?> <?= $tahun ?></h3></div>
            <div class="card-body p-0">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light"><tr><th>Komponen</th><th class="text-end">L</th><th class="text-end">P</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        <tr><td>Awal Bulan</td><td class="text-end"><?= $mutasi['awal_bulan']['l'] ?></td><td class="text-end"><?= $mutasi['awal_bulan']['p'] ?></td><td class="text-end fw-semibold"><?= $mutasi['awal_bulan']['total'] ?></td></tr>
                        <tr><td>Lahir (+)</td><td class="text-end"><?= $mutasi['lahir']['l'] ?></td><td class="text-end"><?= $mutasi['lahir']['p'] ?></td><td class="text-end"><?= $mutasi['lahir']['total'] ?></td></tr>
                        <tr><td>Mati (-)</td><td class="text-end"><?= $mutasi['mati']['l'] ?></td><td class="text-end"><?= $mutasi['mati']['p'] ?></td><td class="text-end"><?= $mutasi['mati']['total'] ?></td></tr>
                        <tr><td>Datang (+)</td><td class="text-end"><?= $mutasi['datang']['l'] ?></td><td class="text-end"><?= $mutasi['datang']['p'] ?></td><td class="text-end"><?= $mutasi['datang']['total'] ?></td></tr>
                        <tr><td>Pindah (-)</td><td class="text-end"><?= $mutasi['pindah']['l'] ?></td><td class="text-end"><?= $mutasi['pindah']['p'] ?></td><td class="text-end"><?= $mutasi['pindah']['total'] ?></td></tr>
                        <tr class="table-primary fw-bold"><td>Akhir Bulan</td><td class="text-end"><?= $mutasi['akhir_bulan']['l'] ?></td><td class="text-end"><?= $mutasi['akhir_bulan']['p'] ?></td><td class="text-end"><?= $mutasi['akhir_bulan']['total'] ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Potensi, Fasilitas, UMKM, Lembaga, Sarpras -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">3. Potensi Fasilitas &amp; Pelaku Usaha</h3></div>
            <div class="card-body small">
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach (FasilitasModel::KATEGORI_FASILITAS_LABELS as $k => $lbl): ?>
                        <li class="list-group-item d-flex justify-content-between px-0 py-1">
                            <span>Fasilitas <?= App::e($lbl) ?></span>
                            <strong><?= (int) ($rekapFasilitas[$k] ?? 0) ?> unit</strong>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between px-0 py-1">
                        <span>UMKM / Industri</span>
                        <strong><?= $usahaSummary['total_umkm'] ?> UMKM / <?= $usahaSummary['total_industri'] ?> Industri</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-1">
                        <span>Kelembagaan / PKK / Parpol</span>
                        <strong><?= count($lembagaList) ?> lembaga</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-1">
                        <span>Item Inventaris Kantor (<?= $tahun ?>)</span>
                        <strong><?= count($inventarisList) ?> jenis barang</strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">4. Status Setoran Laporan RT (<?= $setoranRingkasan['total_rt'] ?> RT)</h3></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light"><tr><th>Kelurahan</th><th>RW/RT</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($setoranList as $st): ?>
                                <?php $sCode = (string) ($st['status_laporan'] ?? 'belum_dibuat'); ?>
                                <tr>
                                    <td><?= App::e((string) $st['nama_kelurahan']) ?></td>
                                    <td>RW <?= App::e((string) $st['nomor_rw']) ?> / RT <?= App::e((string) $st['nomor_rt']) ?></td>
                                    <td><span class="badge <?= App::e(LaporanModel::statusBadgeClass($sCode)) ?>"><?= App::e(LaporanModel::STATUS_LABELS[$sCode] ?? $sCode) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rekap Pelayanan & Kehadiran -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">5. Rekap Pelayanan Administrasi (32 Layanan)</h3></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light"><tr><th>Layanan</th><th class="text-end">Selesai</th><th class="text-end">Proses</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($rekapLayanan as $rk): ?>
                                <tr>
                                    <td><?= App::e((string) $rk['nama_layanan']) ?></td>
                                    <td class="text-end"><?= (int) $rk['selesai'] ?></td>
                                    <td class="text-end"><?= (int) $rk['proses'] ?></td>
                                    <td class="text-end fw-semibold"><?= (int) $rk['total'] ?></td>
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
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">6. Rekap Kehadiran ASN &amp; PTT &amp; Kegiatan</h3></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light"><tr><th>Pegawai</th><th>Status</th><th class="text-end">JH / JHK</th><th class="text-end">%</th></tr></thead>
                        <tbody>
                            <?php foreach ($absensiList as $ab): ?>
                                <tr>
                                    <td><?= App::e((string) $ab['nama_pegawai']) ?></td>
                                    <td><?= App::e((string) $ab['status_kepegawaian']) ?></td>
                                    <td class="text-end"><?= (int) $ab['jh'] ?> / <?= (int) $ab['jhk'] ?></td>
                                    <td class="text-end fw-semibold"><?= number_format((float) $ab['persentase'], 1) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rekap Kriminalitas & Kegiatan Kelurahan -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">7. Rekap Kriminalitas Wilayah</h3></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light"><tr><th>Jenis Kejahatan</th><th class="text-end">Dilaporkan</th><th class="text-end">Diselesaikan</th></tr></thead>
                        <tbody>
                            <?php foreach ($kriminalitasList as $kr): ?>
                                <tr>
                                    <td><?= App::e((string) $kr['nama_kejahatan']) ?></td>
                                    <td class="text-end"><?= (int) $kr['jumlah_dilaporkan'] ?></td>
                                    <td class="text-end"><?= (int) $kr['jumlah_diselesaikan'] ?></td>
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
            <div class="card-header bg-white py-2"><h3 class="h6 fw-bold mb-0">8. Kegiatan Kelurahan Periode Ini (<?= count($kegiatanList) ?>)</h3></div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="table-light"><tr><th>Tanggal</th><th>Nama Kegiatan</th><th>Lokasi</th></tr></thead>
                        <tbody>
                            <?php if ($kegiatanList === []): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada kegiatan tercatat pada periode ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($kegiatanList as $kg): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= App::e((string) $kg['tanggal_kegiatan']) ?></td>
                                        <td class="fw-semibold"><?= App::e((string) $kg['nama_kegiatan']) ?></td>
                                        <td><?= App::e((string) ($kg['lokasi'] ?: '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

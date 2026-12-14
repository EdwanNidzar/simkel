<?php

use App\Config\App;

/** @var array<string, mixed> $surat */
/** @var bool $isPdf */

$isPdf = $isPdf ?? false;
$tanggalFormatted = date('d F Y', strtotime((string) ($surat['tanggal_pengajuan'] ?? 'now')) ?: time());
$bulanIndo = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
    'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
    'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
    'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
];
$tanggalFormatted = strtr($tanggalFormatted, $bulanIndo);

$namaKel = strtoupper((string) ($surat['nama_kelurahan'] ?? 'KELURAHAN'));
$namaKec = strtoupper((string) ($surat['nama_kecamatan'] ?? 'BANJARMASIN SELATAN'));
$namaLurah = (string) ($surat['nama_lurah'] ?: 'Lurah ' . ($surat['nama_kelurahan'] ?? ''));
$nomorSurat = (string) ($surat['nomor_surat'] ?: 'REG-' . ($surat['id'] ?? '1'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pelayanan - <?= App::e((string) $surat['nama_layanan']) ?></title>
    <style>
        body {
            font-family: "Times New Roman", "DejaVu Serif", serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #111;
            margin: 0;
            padding: <?= $isPdf ? '18px 28px' : '24px' ?>;
            background: <?= $isPdf ? '#fff' : '#e9ecef' ?>;
        }
        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #fff;
            padding: <?= $isPdf ? '0' : '42px 52px' ?>;
            <?= $isPdf ? '' : 'box-shadow: 0 4px 18px rgba(0,0,0,0.12);' ?>
        }
        .toolbar {
            max-width: 780px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: Arial, sans-serif;
            font-size: 13px;
        }
        .btn {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 5px;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #1e293b;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-primary {
            background: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }
        .btn-danger {
            background: #dc3545;
            border-color: #dc3545;
            color: #fff;
        }
        .kop {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 22px;
        }
        .kop h1 {
            margin: 0;
            font-size: 14pt;
            letter-spacing: 0.5px;
        }
        .kop h2 {
            margin: 2px 0;
            font-size: 13pt;
        }
        .kop h3 {
            margin: 2px 0;
            font-size: 14pt;
        }
        .kop p {
            margin: 4px 0 0 0;
            font-size: 10pt;
        }
        .judul {
            text-align: center;
            margin-bottom: 20px;
        }
        .judul h4 {
            margin: 0;
            font-size: 13pt;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .judul p {
            margin: 4px 0 0 0;
            font-size: 11.5pt;
        }
        .biodata {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 18px 0;
        }
        .biodata td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .biodata td.label {
            width: 34%;
        }
        .biodata td.colon {
            width: 3%;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 34px;
        }
        .ttd-box {
            width: 44%;
            margin-left: 56%;
            text-align: center;
        }
        .ttd-space {
            height: 68px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

<?php if (!$isPdf): ?>
<div class="toolbar">
    <a href="<?= App::e(App::url('/pelayanan')) ?>" class="btn">&larr; Kembali ke Pelayanan</a>
    <div>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak Surat</button>
        <a href="<?= App::e(App::url('/pelayanan/' . (int) $surat['id'] . '/cetak?format=pdf')) ?>" class="btn btn-danger">Unduh PDF (Dompdf)</a>
    </div>
</div>
<?php endif; ?>

<div class="sheet">
    <div class="kop">
        <h1>PEMERINTAH KOTA BANJARMASIN</h1>
        <h2>KECAMATAN <?= App::e($namaKec) ?></h2>
        <h3>KELURAHAN <?= App::e($namaKel) ?></h3>
        <p>Kode Wilayah: <?= App::e((string) ($surat['kode_kelurahan'] ?? '-')) ?> &bull; Kota Banjarmasin, Kalimantan Selatan</p>
    </div>

    <div class="judul">
        <h4><?= App::e((string) $surat['nama_layanan']) ?></h4>
        <p>Nomor: <?= App::e($nomorSurat) ?></p>
    </div>

    <p style="text-align: justify;">
        Yang bertanda tangan di bawah ini Lurah <?= App::e((string) $surat['nama_kelurahan']) ?>,
        Kecamatan <?= App::e((string) $surat['nama_kecamatan']) ?>, Kota Banjarmasin, menerangkan dengan sesungguhnya bahwa:
    </p>

    <table class="biodata">
        <tr>
            <td class="label">Nama Lengkap</td>
            <td class="colon">:</td>
            <td><strong><?= App::e((string) $surat['nama_pemohon']) ?></strong></td>
        </tr>
        <?php if (!empty($surat['penduduk_nik'])): ?>
            <tr>
                <td class="label">NIK / No. KK</td>
                <td class="colon">:</td>
                <td><?= App::e((string) $surat['penduduk_nik']) ?> / <?= App::e((string) ($surat['penduduk_no_kk'] ?? '-')) ?></td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin</td>
                <td class="colon">:</td>
                <td><?= ($surat['penduduk_jk'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal Lahir</td>
                <td class="colon">:</td>
                <td><?= App::e((string) ($surat['penduduk_tgl_lahir'] ?? '-')) ?></td>
            </tr>
            <tr>
                <td class="label">Agama / Kewarganegaraan</td>
                <td class="colon">:</td>
                <td><?= App::e((string) ($surat['penduduk_agama'] ?? '-')) ?> / <?= App::e((string) ($surat['penduduk_kewarganegaraan'] ?? 'WNI')) ?></td>
            </tr>
            <tr>
                <td class="label">Pekerjaan</td>
                <td class="colon">:</td>
                <td><?= App::e((string) ($surat['penduduk_pekerjaan'] ?? '-')) ?></td>
            </tr>
            <tr>
                <td class="label">Status Perkawinan</td>
                <td class="colon">:</td>
                <td><?= App::e((string) ($surat['penduduk_status_perkawinan'] ?? '-')) ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="label">Alamat / Wilayah RT</td>
            <td class="colon">:</td>
            <td>
                <?= App::e((string) ($surat['penduduk_alamat'] ?? ('Kelurahan ' . ($surat['nama_kelurahan'] ?? '')))) ?>
                <?php if (!empty($surat['nomor_rt'])): ?>
                    (RT <?= App::e((string) $surat['nomor_rt']) ?> / RW <?= App::e((string) $surat['nomor_rw']) ?>)
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="label">Jenis Pelayanan</td>
            <td class="colon">:</td>
            <td><?= App::e((string) $surat['nama_layanan']) ?> (<?= App::e(ucfirst((string) $surat['kategori'])) ?>)</td>
        </tr>
        <tr>
            <td class="label">Keperluan / Keterangan</td>
            <td class="colon">:</td>
            <td><?= App::e((string) ($surat['keterangan'] ?: 'Untuk keperluan administrasi sebagaimana mestinya.')) ?></td>
        </tr>
    </table>

    <p style="text-align: justify;">
        Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Banjarmasin, <?= App::e($tanggalFormatted) ?></div>
            <div>Lurah <?= App::e((string) $surat['nama_kelurahan']) ?>,</div>
            <div class="ttd-space"></div>
            <div><strong><u><?= App::e($namaLurah) ?></u></strong></div>
        </div>
    </div>
</div>

</body>
</html>

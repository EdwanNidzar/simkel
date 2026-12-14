<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\FasilitasModel;
use App\Models\LaporanModel;
use App\Models\MutasiModel;
use App\Models\PegawaiModel;
use App\Models\PelayananModel;
use App\Models\PendudukModel;
use App\Models\UsahaModel;
use App\Models\WilayahModel;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportExcelController extends Controller
{
    private const BULAN_INDO = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function exportBlangkoRt(): void
    {
        $scope = AuthMiddleware::scope();
        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $wilayahModel = new WilayahModel();
        $rtOptions = $wilayahModel->getRtOptions($scope);
        $rtId = ($scope['level'] ?? '') === 'rt'
            ? (int) ($scope['rt_id'] ?? 0)
            : (int) $this->input('rt_id', 0);

        if ($rtId <= 0 || !$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            $rtId = !empty($rtOptions[0]['id']) ? (int) $rtOptions[0]['id'] : 0;
        }

        if ($rtId <= 0) {
            $this->redirect('/laporan/blangko-rt', 'warning', 'Tidak ada data RT yang dapat diexport.');
        }

        $spreadsheet = $this->buildBlangkoRtSpreadsheet($rtId, $bulan, $tahun, $scope);
        $rtDetail = $wilayahModel->findRtDetail($rtId);
        $rtNo = $rtDetail['nomor_rt'] ?? (string) $rtId;
        $filename = sprintf('Blangko_RT_%s_%02d_%04d.xlsx', $rtNo, $bulan, $tahun);

        $this->streamSpreadsheet($spreadsheet, $filename);
    }

    public function exportRekapKelurahan(): void
    {
        $scope = AuthMiddleware::scope();
        $bulan = (int) $this->input('bulan', (int) date('n'));
        $tahun = (int) $this->input('tahun', (int) date('Y'));
        $filterKelId = (int) $this->input('kelurahan_id', 0);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $spreadsheet = $this->buildRekapKelurahanSpreadsheet(
            $filterKelId > 0 ? $filterKelId : null,
            $bulan,
            $tahun,
            $scope
        );

        $label = $filterKelId > 0 ? "Kel_{$filterKelId}" : (($scope['kelurahan_id'] ?? null) ? "Kel_{$scope['kelurahan_id']}" : 'Kecamatan_Banjarmasin_Selatan');
        $filename = sprintf('Rekap_%s_%02d_%04d.xlsx', $label, $bulan, $tahun);

        $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Membangun workbook Excel Blangko RT (6 sheet) sesuai Perwali Banjarmasin No. 85 Tahun 2025.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     */
    public function buildBlangkoRtSpreadsheet(int $rtId, int $bulan, int $tahun, array $scope): Spreadsheet
    {
        $wilayahModel = new WilayahModel();
        if (!$wilayahModel->rtAllowedInScope($rtId, $scope)) {
            throw new InvalidArgumentException('RT berada di luar batas wilayah user.');
        }

        $rtDetail = $wilayahModel->findRtDetail($rtId);
        if ($rtDetail === null) {
            throw new InvalidArgumentException('Data RT tidak ditemukan.');
        }

        $rtScope = [
            'level' => 'rt',
            'kelurahan_id' => (int) $rtDetail['kelurahan_id'],
            'rw_id' => (int) $rtDetail['rw_id'],
            'rt_id' => $rtId,
        ];

        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();
        $laporanModel = new LaporanModel();
        $fasilitasModel = new FasilitasModel();
        $usahaModel = new UsahaModel();

        $demografi = $pendudukModel->getStatistikDemografi($rtScope);
        $mutasi = $mutasiModel->getRekapMutasiBulanan($rtScope, $bulan, $tahun);
        $sampahList = $pendudukModel->getAllRetribusiSampah($rtScope);
        $laporan = $laporanModel->findLaporanRt($rtId, $bulan, $tahun);
        $kriminalitas = $laporanModel->getKriminalitasForLaporan($laporan !== null ? (int) $laporan['id'] : null);
        $fasilitas = $fasilitasModel->getAllFasilitas($rtScope);
        $usaha = $usahaModel->getAllUsaha($rtScope);
        $wargaMiskin = $pendudukModel->getAllWargaMiskin($rtScope);

        $periodeLabel = (self::BULAN_INDO[$bulan] ?? (string) $bulan) . ' ' . $tahun;
        $wilayahTitle = sprintf(
            'RT %s / RW %s KELURAHAN %s - KECAMATAN %s',
            $rtDetail['nomor_rt'],
            $rtDetail['nomor_rw'],
            strtoupper((string) $rtDetail['nama_kelurahan']),
            strtoupper((string) $rtDetail['nama_kecamatan'])
        );

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('SIMKEL Banjarmasin Selatan')
            ->setTitle("Blangko Laporan RT {$rtDetail['nomor_rt']} - {$periodeLabel}");

        // Sheet 1: Demografi
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('1. Demografi');
        $this->writeTitleBanner($s1, 'BLANGKO LAPORAN BULANAN RT - DEMOGRAFI PENDUDUK', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'D');
        $row = 4;
        $s1->fromArray([
            ['Ketua RT', (string) ($rtDetail['nama_ketua_rt'] ?? '-'), 'Total Rumah', (int) ($rtDetail['total_rumah'] ?? 0)],
            ['Total KK', $demografi['ringkasan']['total_kk'], 'Penduduk Hidup', $demografi['ringkasan']['total_penduduk']],
            ['Status Laporan', strtoupper((string) ($laporan['status_laporan'] ?? 'belum_dibuat')), 'Pemilih Pemilu', $demografi['ringkasan']['pemilih_total']],
        ], null, "A{$row}");
        $row += 4;

        $row = $this->writeStatSection($s1, $row, 'A. KELOMPOK UMUR (0 s/d 75+ TAHUN)', 'Kelompok Umur', $demografi['kelompok_umur']);
        $row = $this->writeStatSection($s1, $row + 1, 'B. PENDIDIKAN TERAKHIR', 'Tingkat Pendidikan', $demografi['pendidikan']);
        $row = $this->writeStatSection($s1, $row + 1, 'C. AGAMA', 'Agama', $demografi['agama']);
        $row = $this->writeStatSection($s1, $row + 1, 'D. STATUS PERKAWINAN', 'Status Perkawinan', $demografi['status_perkawinan']);
        $this->writeStatSection($s1, $row + 1, 'E. PEKERJAAN', 'Pekerjaan', $demografi['pekerjaan']);
        $this->autoSizeColumns($s1, 'A', 'D');

        // Sheet 2: Mutasi
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('2. Mutasi');
        $this->writeTitleBanner($s2, 'REKAP MUTASI PENDUDUK & NIKAH / TALAQ / RUJUK', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'D');
        $this->styleHeaderRow($s2, 'A4:D4');
        $s2->fromArray(['Komponen Mutasi', 'Laki-laki', 'Perempuan', 'Jumlah'], null, 'A4');
        $mutasiRows = [
            ['Penduduk Awal Bulan', $mutasi['awal_bulan']['l'], $mutasi['awal_bulan']['p'], $mutasi['awal_bulan']['total']],
            ['(+) Lahir', $mutasi['lahir']['l'], $mutasi['lahir']['p'], $mutasi['lahir']['total']],
            ['(-) Mati / Meninggal', $mutasi['mati']['l'], $mutasi['mati']['p'], $mutasi['mati']['total']],
            ['(+) Datang', $mutasi['datang']['l'], $mutasi['datang']['p'], $mutasi['datang']['total']],
            ['(-) Pindah', $mutasi['pindah']['l'], $mutasi['pindah']['p'], $mutasi['pindah']['total']],
            ['Penduduk Akhir Bulan', $mutasi['akhir_bulan']['l'], $mutasi['akhir_bulan']['p'], $mutasi['akhir_bulan']['total']],
            ['Nikah', $mutasi['nikah']['l'], $mutasi['nikah']['p'], $mutasi['nikah']['total']],
            ['Talaq', $mutasi['talaq']['l'], $mutasi['talaq']['p'], $mutasi['talaq']['total']],
            ['Rujuk', $mutasi['rujuk']['l'], $mutasi['rujuk']['p'], $mutasi['rujuk']['total']],
            ['Cerai', $mutasi['cerai']['l'], $mutasi['cerai']['p'], $mutasi['cerai']['total']],
        ];
        $s2->fromArray($mutasiRows, null, 'A5');
        $this->styleDataTable($s2, 'A4:D14');
        $this->autoSizeColumns($s2, 'A', 'D');

        // Sheet 3: Sampah
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('3. Sampah');
        $this->writeTitleBanner($s3, 'DATA ANGKUT & RETRIBUSI SAMPAH RUMAH TANGGA', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'G');
        $this->styleHeaderRow($s3, 'A4:G4');
        $s3->fromArray(['No', 'No. KK', 'Nama Kepala Keluarga', 'Langganan Gerobak', 'Petugas Gerobak', 'Nominal Iuran', 'Kompos / Pilah / Bank'], null, 'A4');
        $r = 5;
        foreach ($sampahList as $idx => $sp) {
            $indikator = [];
            if ((int) ($sp['memiliki_kompos'] ?? 0) === 1) {
                $indikator[] = 'Kompos';
            }
            if ((int) ($sp['memilah_sampah'] ?? 0) === 1) {
                $indikator[] = 'Pilah';
            }
            if ((int) ($sp['anggota_bank_sampah'] ?? 0) === 1) {
                $indikator[] = 'Bank Sampah';
            }
            $s3->fromArray([
                $idx + 1,
                (string) $sp['no_kk'],
                (string) $sp['nama_kepala_keluarga'],
                (int) $sp['berlangganan_gerobak'] === 1 ? 'Ya' : 'Tidak',
                (string) ($sp['nama_petugas_gerobak'] ?? '-'),
                (float) ($sp['nominal_iuran'] ?? 0),
                $indikator !== [] ? implode(', ', $indikator) : '-',
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s3, 'A4:G' . max(4, $r - 1));
        $this->autoSizeColumns($s3, 'A', 'G');

        // Sheet 4: Kriminalitas
        $s4 = $spreadsheet->createSheet();
        $s4->setTitle('4. Kriminalitas');
        $this->writeTitleBanner($s4, 'LAPORAN GANGGUAN KEAMANAN & KRIMINALITAS (SHEET 4)', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'D');
        $this->styleHeaderRow($s4, 'A4:D4');
        $s4->fromArray(['No', 'Jenis Gangguan / Kejahatan', 'Jumlah Dilaporkan', 'Jumlah Diselesaikan'], null, 'A4');
        $r = 5;
        foreach ($kriminalitas as $idx => $kr) {
            $s4->fromArray([
                $idx + 1,
                (string) $kr['nama_kejahatan'],
                (int) $kr['jumlah_dilaporkan'],
                (int) $kr['jumlah_diselesaikan'],
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s4, 'A4:D' . max(4, $r - 1));
        $this->autoSizeColumns($s4, 'A', 'D');

        // Sheet 5: Potensi RT
        $s5 = $spreadsheet->createSheet();
        $s5->setTitle('5. Potensi RT');
        $this->writeTitleBanner($s5, 'POTENSI WILAYAH, PEMILIH PEMILU & PELAKU USAHA RT', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'F');
        $s5->fromArray([
            ['Pemilih Pemilu (L)', $demografi['ringkasan']['pemilih_l'], 'Pemilih Pemilu (P)', $demografi['ringkasan']['pemilih_p'], 'Total Pemilih', $demografi['ringkasan']['pemilih_total']],
            ['Total Rumah/Tempat Tinggal', (int) ($rtDetail['total_rumah'] ?? 0), 'Jumlah Fasilitas', count($fasilitas), 'Jumlah UMKM/Usaha', count($usaha)],
        ], null, 'A4');

        $r = 7;
        $s5->setCellValue("A{$r}", 'A. FASILITAS WILAYAH DI RT');
        $s5->getStyle("A{$r}")->getFont()->setBold(true);
        $r++;
        $this->styleHeaderRow($s5, "A{$r}:E{$r}");
        $s5->fromArray(['No', 'Kategori', 'Sub-Kategori', 'Nama Fasilitas', 'Alamat'], null, "A{$r}");
        $startF = $r;
        $r++;
        foreach ($fasilitas as $idx => $fw) {
            $s5->fromArray([$idx + 1, (string) $fw['kategori'], (string) $fw['sub_kategori'], (string) $fw['nama_fasilitas'], (string) ($fw['alamat'] ?? '-')], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s5, "A{$startF}:E" . max($startF, $r - 1));

        $r++;
        $s5->setCellValue("A{$r}", 'B. KELEMBAGAAN EKONOMI / UMKM / INDUSTRI');
        $s5->getStyle("A{$r}")->getFont()->setBold(true);
        $r++;
        $this->styleHeaderRow($s5, "A{$r}:F{$r}");
        $s5->fromArray(['No', 'Jenis Usaha', 'Nama Usaha', 'Alamat', 'Perkiraan Modal', 'Karyawan'], null, "A{$r}");
        $startU = $r;
        $r++;
        foreach ($usaha as $idx => $u) {
            $s5->fromArray([$idx + 1, (string) $u['jenis_usaha'], (string) $u['nama_usaha'], (string) ($u['alamat'] ?? '-'), (float) $u['perkiraan_modal'], (int) $u['jumlah_karyawan']], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s5, "A{$startU}:F" . max($startU, $r - 1));
        $this->autoSizeColumns($s5, 'A', 'F');

        // Sheet 6: Warga Miskin
        $s6 = $spreadsheet->createSheet();
        $s6->setTitle('6. Warga Miskin');
        $this->writeTitleBanner($s6, 'LAPORAN DATA WARGA MISKIN (KURANG MAMPU)', "{$wilayahTitle} | PERIODE: {$periodeLabel}", 'F');
        $this->styleHeaderRow($s6, 'A4:F4');
        $s6->fromArray(['No', 'NIK', 'Nama Lengkap', 'Umur', 'Status Bantuan', 'Keterangan Kondisi'], null, 'A4');
        $r = 5;
        foreach ($wargaMiskin as $idx => $wm) {
            $s6->fromArray([
                $idx + 1,
                (string) $wm['nik'],
                (string) $wm['nama_lengkap'],
                (int) ($wm['umur'] ?? 0),
                (string) ($wm['status_bantuan'] ?? '-'),
                (string) ($wm['keterangan_kondisi'] ?? '-'),
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s6, 'A4:F' . max(4, $r - 1));
        $this->autoSizeColumns($s6, 'A', 'F');

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Membangun workbook Excel Rekapitulasi Kelurahan / Kecamatan (6 sheet).
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     */
    public function buildRekapKelurahanSpreadsheet(?int $filterKelId, int $bulan, int $tahun, array $scope): Spreadsheet
    {
        $effectiveScope = $scope;
        $wilayahModel = new WilayahModel();
        $wilayahLabel = 'KECAMATAN BANJARMASIN SELATAN';

        if (($scope['level'] ?? '') === 'kecamatan' && $filterKelId !== null && $filterKelId > 0) {
            $kel = $wilayahModel->findKelurahanById($filterKelId);
            if ($kel !== null) {
                $effectiveScope = [
                    'level' => 'kelurahan',
                    'kelurahan_id' => $filterKelId,
                    'rw_id' => null,
                    'rt_id' => null,
                ];
                $wilayahLabel = 'KELURAHAN ' . strtoupper((string) $kel['nama_kelurahan']);
            }
        } elseif (!empty($scope['kelurahan_id'])) {
            $kel = $wilayahModel->findKelurahanById((int) $scope['kelurahan_id']);
            if ($kel !== null) {
                $wilayahLabel = 'KELURAHAN ' . strtoupper((string) $kel['nama_kelurahan']);
            }
        }

        $pendudukModel = new PendudukModel();
        $mutasiModel = new MutasiModel();
        $pelayananModel = new PelayananModel();
        $pegawaiModel = new PegawaiModel();
        $fasilitasModel = new FasilitasModel();
        $usahaModel = new UsahaModel();
        $laporanModel = new LaporanModel();

        $demografi = $pendudukModel->getStatistikDemografi($effectiveScope);
        $mutasi = $mutasiModel->getRekapMutasiBulanan($effectiveScope, $bulan, $tahun);
        $rekapLayanan = $pelayananModel->getRekapPerLayanan($effectiveScope, $bulan, $tahun, null);
        $absensi = $pegawaiModel->getRekapKehadiranBulanan($effectiveScope, $bulan, $tahun, null, null);
        $lembaga = $fasilitasModel->getAllLembaga($effectiveScope);
        $inventaris = $fasilitasModel->getAllInventaris($effectiveScope, $tahun);
        $usahaSummary = $usahaModel->getSummaryUsaha($effectiveScope, null);
        $setoran = $laporanModel->getStatusSetoranRt($effectiveScope, $bulan, $tahun, null);

        $periodeLabel = (self::BULAN_INDO[$bulan] ?? (string) $bulan) . ' ' . $tahun;
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('SIMKEL Banjarmasin Selatan')
            ->setTitle("Rekapitulasi {$wilayahLabel} - {$periodeLabel}");

        // Sheet 1: Demografi
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('1. Demografi');
        $this->writeTitleBanner($s1, "REKAPITULASI DEMOGRAFI - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'D');
        $row = $this->writeStatSection($s1, 4, 'A. KELOMPOK UMUR (0 s/d 75+ TAHUN)', 'Kelompok Umur', $demografi['kelompok_umur']);
        $row = $this->writeStatSection($s1, $row + 1, 'B. PENDIDIKAN TERAKHIR', 'Tingkat Pendidikan', $demografi['pendidikan']);
        $this->writeStatSection($s1, $row + 1, 'C. AGAMA', 'Agama', $demografi['agama']);
        $this->autoSizeColumns($s1, 'A', 'D');

        // Sheet 2: Mutasi
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('2. Mutasi');
        $this->writeTitleBanner($s2, "REKAPITULASI MUTASI PENDUDUK - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'D');
        $this->styleHeaderRow($s2, 'A4:D4');
        $s2->fromArray(['Komponen Mutasi', 'Laki-laki', 'Perempuan', 'Jumlah'], null, 'A4');
        $s2->fromArray([
            ['Penduduk Awal Bulan', $mutasi['awal_bulan']['l'], $mutasi['awal_bulan']['p'], $mutasi['awal_bulan']['total']],
            ['(+) Lahir', $mutasi['lahir']['l'], $mutasi['lahir']['p'], $mutasi['lahir']['total']],
            ['(-) Mati', $mutasi['mati']['l'], $mutasi['mati']['p'], $mutasi['mati']['total']],
            ['(+) Datang', $mutasi['datang']['l'], $mutasi['datang']['p'], $mutasi['datang']['total']],
            ['(-) Pindah', $mutasi['pindah']['l'], $mutasi['pindah']['p'], $mutasi['pindah']['total']],
            ['Penduduk Akhir Bulan', $mutasi['akhir_bulan']['l'], $mutasi['akhir_bulan']['p'], $mutasi['akhir_bulan']['total']],
        ], null, 'A5');
        $this->styleDataTable($s2, 'A4:D10');
        $this->autoSizeColumns($s2, 'A', 'D');

        // Sheet 3: Pelayanan
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('3. Pelayanan');
        $this->writeTitleBanner($s3, "REKAP PELAYANAN ADMINISTRASI (32 LAYANAN) - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'G');
        $this->styleHeaderRow($s3, 'A4:G4');
        $s3->fromArray(['No', 'Kode', 'Jenis Pelayanan', 'Kategori', 'Selesai', 'Proses', 'Total'], null, 'A4');
        $r = 5;
        foreach ($rekapLayanan as $idx => $rk) {
            $s3->fromArray([
                $idx + 1,
                (string) $rk['kode_surat'],
                (string) $rk['nama_layanan'],
                (string) $rk['kategori'],
                (int) $rk['selesai'],
                (int) $rk['proses'],
                (int) $rk['total'],
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s3, 'A4:G' . max(4, $r - 1));
        $this->autoSizeColumns($s3, 'A', 'G');

        // Sheet 4: Aparat & Kehadiran
        $s4 = $spreadsheet->createSheet();
        $s4->setTitle('4. Aparat & Hadir');
        $this->writeTitleBanner($s4, "REKAP KEHADIRAN ASN & PTT - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'K');
        $this->styleHeaderRow($s4, 'A4:K4');
        $s4->fromArray(['No', 'Nama Pegawai', 'Jabatan', 'Status', 'JHK', 'JH', 'TK', 'Izin', 'Sakit', 'DL', 'CT'], null, 'A4');
        $r = 5;
        foreach ($absensi as $idx => $ab) {
            $s4->fromArray([
                $idx + 1,
                (string) $ab['nama_pegawai'],
                (string) $ab['jabatan'],
                (string) $ab['status_kepegawaian'],
                (int) $ab['jhk'],
                (int) $ab['jh'],
                (int) $ab['tk'],
                (int) $ab['izin'],
                (int) $ab['sakit'],
                (int) $ab['dl'],
                (int) $ab['ct'],
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s4, 'A4:K' . max(4, $r - 1));
        $this->autoSizeColumns($s4, 'A', 'K');

        // Sheet 5: Potensi & Sarpras
        $s5 = $spreadsheet->createSheet();
        $s5->setTitle('5. Potensi & Sarpras');
        $this->writeTitleBanner($s5, "POTENSI USAHA, KELEMBAGAAN & SARPRAS - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'E');
        $s5->fromArray([
            ['Total Pelaku Usaha', $usahaSummary['total_unit'], 'UMKM', $usahaSummary['total_umkm'], 'Industri: ' . $usahaSummary['total_industri']],
            ['Total Lembaga/Parpol', count($lembaga), 'Item Inventaris', count($inventaris), 'Total Modal: Rp ' . number_format($usahaSummary['total_modal'], 0, ',', '.')],
        ], null, 'A4');

        $r = 7;
        $this->styleHeaderRow($s5, "A{$r}:E{$r}");
        $s5->fromArray(['No', 'Nama Barang Inventaris', 'Baik', 'Kurang Baik', 'Rusak'], null, "A{$r}");
        $startInv = $r;
        $r++;
        foreach ($inventaris as $idx => $inv) {
            $s5->fromArray([$idx + 1, (string) $inv['nama_barang'], (int) $inv['jumlah_baik'], (int) $inv['jumlah_kurang_baik'], (int) $inv['jumlah_rusak']], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s5, "A{$startInv}:E" . max($startInv, $r - 1));
        $this->autoSizeColumns($s5, 'A', 'E');

        // Sheet 6: Status Setoran
        $s6 = $spreadsheet->createSheet();
        $s6->setTitle('6. Status Setoran');
        $this->writeTitleBanner($s6, "MONITORING STATUS SETORAN LAPORAN RT - {$wilayahLabel}", "PERIODE: {$periodeLabel}", 'F');
        $this->styleHeaderRow($s6, 'A4:F4');
        $s6->fromArray(['No', 'Kelurahan', 'RW / RT', 'Ketua RT', 'Status Laporan', 'Keterangan / Tanggal Diterima'], null, 'A4');
        $r = 5;
        foreach ($setoran as $idx => $st) {
            $ket = trim((string) ($st['keterangan_pengiriman'] ?? ''));
            if (!empty($st['tanggal_diterima'])) {
                $ket .= ($ket !== '' ? ' | ' : '') . 'Diterima: ' . $st['tanggal_diterima'];
            }
            $s6->fromArray([
                $idx + 1,
                (string) $st['nama_kelurahan'],
                'RW ' . $st['nomor_rw'] . ' / RT ' . $st['nomor_rt'],
                (string) ($st['nama_ketua_rt'] ?? '-'),
                (string) (LaporanModel::STATUS_LABELS[$st['status_laporan']] ?? $st['status_laporan']),
                $ket !== '' ? $ket : '-',
            ], null, "A{$r}");
            $r++;
        }
        $this->styleDataTable($s6, 'A4:F' . max(4, $r - 1));
        $this->autoSizeColumns($s6, 'A', 'F');

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function writeTitleBanner(Worksheet $sheet, string $title, string $subtitle, string $lastCol): void
    {
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * @param array<int, array{label: string, l: int, p: int, total: int}> $rows
     */
    private function writeStatSection(Worksheet $sheet, int $startRow, string $sectionTitle, string $colHeader, array $rows): int
    {
        $sheet->setCellValue("A{$startRow}", $sectionTitle);
        $sheet->getStyle("A{$startRow}")->getFont()->setBold(true);
        $headerRow = $startRow + 1;

        $this->styleHeaderRow($sheet, "A{$headerRow}:D{$headerRow}");
        $sheet->fromArray([$colHeader, 'Laki-laki', 'Perempuan', 'Jumlah'], null, "A{$headerRow}");

        $r = $headerRow + 1;
        foreach ($rows as $item) {
            $sheet->fromArray([$item['label'], $item['l'], $item['p'], $item['total']], null, "A{$r}");
            $r++;
        }

        $this->styleDataTable($sheet, "A{$headerRow}:D" . max($headerRow, $r - 1));

        return $r;
    }

    private function styleHeaderRow(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleDataTable(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
    }

    private function autoSizeColumns(Worksheet $sheet, string $fromCol, string $toCol): void
    {
        foreach (range($fromCol, $toCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}

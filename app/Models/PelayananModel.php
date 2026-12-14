<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PelayananModel extends Model
{
    protected string $table = 'transaksi_pelayanan';

    public const STATUS_OPTIONS = ['proses', 'selesai', 'ditolak'];
    public const KATEGORI_OPTIONS = ['kependudukan', 'pertanahan', 'perizinan', 'umum'];

    /**
     * Mengambil seluruh daftar master jenis pelayanan (32 layanan).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMasterJenisPelayanan(): array
    {
        return $this->fetchAll('SELECT * FROM master_jenis_pelayanan ORDER BY id ASC');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findJenisPelayananById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM master_jenis_pelayanan WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * Mengambil daftar transaksi pelayanan terfilter oleh scope kelurahan/kecamatan dan filter UI.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array{kelurahan_id?: int|null, bulan?: int|null, tahun?: int|null, kategori?: string|null, status_pengajuan?: string|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAllTransaksi(array $scope, array $filters = []): array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sck');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if (!empty($filters['kelurahan_id']) && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'tp.kelurahan_id = :filter_kel_id';
            $params['filter_kel_id'] = (int) $filters['kelurahan_id'];
        }
        if (!empty($filters['bulan']) && (int) $filters['bulan'] >= 1 && (int) $filters['bulan'] <= 12) {
            $where[] = 'MONTH(tp.tanggal_pengajuan) = :filter_bulan';
            $params['filter_bulan'] = (int) $filters['bulan'];
        }
        if (!empty($filters['tahun']) && (int) $filters['tahun'] >= 2000) {
            $where[] = 'YEAR(tp.tanggal_pengajuan) = :filter_tahun';
            $params['filter_tahun'] = (int) $filters['tahun'];
        }
        if (!empty($filters['kategori']) && in_array($filters['kategori'], self::KATEGORI_OPTIONS, true)) {
            $where[] = 'mjp.kategori = :filter_kategori';
            $params['filter_kategori'] = $filters['kategori'];
        }
        if (!empty($filters['status_pengajuan']) && in_array($filters['status_pengajuan'], self::STATUS_OPTIONS, true)) {
            $where[] = 'tp.status_pengajuan = :filter_status';
            $params['filter_status'] = $filters['status_pengajuan'];
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                tp.*,
                k.nama_kelurahan,
                mjp.kode_surat,
                mjp.nama_layanan,
                mjp.kategori,
                rt.nomor_rt,
                rw.nomor_rw,
                p.nik AS penduduk_nik,
                p.nama_lengkap AS penduduk_nama
            FROM transaksi_pelayanan tp
            INNER JOIN kelurahan k ON k.id = tp.kelurahan_id
            INNER JOIN master_jenis_pelayanan mjp ON mjp.id = tp.jenis_pelayanan_id
            LEFT JOIN rt ON rt.id = tp.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            LEFT JOIN penduduk p ON p.id = tp.penduduk_id
            WHERE {$whereSql}
            ORDER BY tp.tanggal_pengajuan DESC, tp.id DESC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * Mengambil detail satu transaksi pelayanan lengkap dengan data wilayah dan pemohon untuk cetak surat.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findTransaksiById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sck');

        $sql = <<<SQL
            SELECT
                tp.*,
                k.kode_kelurahan,
                k.nama_kelurahan,
                k.nama_lurah,
                kec.nama_kecamatan,
                mjp.kode_surat,
                mjp.nama_layanan,
                mjp.kategori,
                rt.nomor_rt,
                rw.nomor_rw,
                p.nik AS penduduk_nik,
                p.nama_lengkap AS penduduk_nama,
                p.jenis_kelamin AS penduduk_jk,
                p.tanggal_lahir AS penduduk_tgl_lahir,
                p.agama AS penduduk_agama,
                p.pekerjaan AS penduduk_pekerjaan,
                p.status_perkawinan AS penduduk_status_perkawinan,
                p.kewarganegaraan AS penduduk_kewarganegaraan,
                kk.no_kk AS penduduk_no_kk,
                kk.alamat AS penduduk_alamat
            FROM transaksi_pelayanan tp
            INNER JOIN kelurahan k ON k.id = tp.kelurahan_id
            INNER JOIN kecamatan kec ON kec.id = k.kecamatan_id
            INNER JOIN master_jenis_pelayanan mjp ON mjp.id = tp.jenis_pelayanan_id
            LEFT JOIN rt ON rt.id = tp.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            LEFT JOIN penduduk p ON p.id = tp.penduduk_id
            LEFT JOIN kartu_keluarga kk ON kk.id = p.kk_id
            WHERE tp.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * Menghasilkan nomor surat otomatis apabila kolom nomor_surat dikosongkan.
     */
    public function generateNomorSurat(int $kelurahanId, int $jenisPelayananId, string $tanggalPengajuan): string
    {
        $jenis = $this->findJenisPelayananById($jenisPelayananId);
        $kodeSurat = (string) ($jenis['kode_surat'] ?? 'SRV-000');

        $kel = $this->fetchOne('SELECT nama_kelurahan FROM kelurahan WHERE id = :kid LIMIT 1', ['kid' => $kelurahanId]);
        $namaKel = (string) ($kel['nama_kelurahan'] ?? 'KEL');
        $words = preg_split('/\s+/', trim($namaKel)) ?: ['KEL'];
        $inisial = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $inisial .= strtoupper(substr($w, 0, 1));
            }
        }
        $inisial = $inisial !== '' ? $inisial : 'KEL';

        $ts = strtotime($tanggalPengajuan) ?: time();
        $bulan = (int) date('n', $ts);
        $tahun = (int) date('Y', $ts);

        $countYear = (int) $this->fetchValue(
            'SELECT COUNT(*) FROM transaksi_pelayanan WHERE kelurahan_id = :kid AND YEAR(tanggal_pengajuan) = :tahun',
            ['kid' => $kelurahanId, 'tahun' => $tahun]
        );
        $urutan = str_pad((string) ($countYear + 1), 3, '0', STR_PAD_LEFT);

        $romawi = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $bulanRomawi = $romawi[$bulan] ?? 'I';

        return "{$kodeSurat}/{$urutan}/{$inisial}/{$bulanRomawi}/{$tahun}";
    }

    /**
     * Rekap jumlah pelayanan per 32 jenis layanan.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getRekapPerLayanan(
        array $scope,
        ?int $bulan = null,
        ?int $tahun = null,
        ?int $filterKelurahanId = null
    ): array {
        $joinConditions = ['tp.jenis_pelayanan_id = mjp.id'];
        $params = [];

        if (($scope['level'] ?? '') === 'kecamatan') {
            if ($filterKelurahanId !== null && $filterKelurahanId > 0) {
                $joinConditions[] = 'tp.kelurahan_id = :rkp_kel_id';
                $params['rkp_kel_id'] = $filterKelurahanId;
            }
        } elseif (!empty($scope['kelurahan_id'])) {
            $joinConditions[] = 'tp.kelurahan_id = :rkp_kel_id';
            $params['rkp_kel_id'] = (int) $scope['kelurahan_id'];
        } else {
            $joinConditions[] = '1=0';
        }

        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $joinConditions[] = 'MONTH(tp.tanggal_pengajuan) = :rkp_bulan';
            $params['rkp_bulan'] = $bulan;
        }
        if ($tahun !== null && $tahun >= 2000) {
            $joinConditions[] = 'YEAR(tp.tanggal_pengajuan) = :rkp_tahun';
            $params['rkp_tahun'] = $tahun;
        }

        $joinSql = implode(' AND ', $joinConditions);

        $sql = <<<SQL
            SELECT
                mjp.id,
                mjp.kode_surat,
                mjp.nama_layanan,
                mjp.kategori,
                COUNT(tp.id) AS total,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'proses' THEN 1 ELSE 0 END), 0) AS proses,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak
            FROM master_jenis_pelayanan mjp
            LEFT JOIN transaksi_pelayanan tp ON {$joinSql}
            GROUP BY mjp.id, mjp.kode_surat, mjp.nama_layanan, mjp.kategori
            ORDER BY mjp.id ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * Ringkasan total transaksi pelayanan berdasarkan status & kategori.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, int>
     */
    public function getSummaryCounts(
        array $scope,
        ?int $bulan = null,
        ?int $tahun = null,
        ?int $filterKelurahanId = null
    ): array {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sumk');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($filterKelurahanId !== null && $filterKelurahanId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'tp.kelurahan_id = :sum_kel_id';
            $params['sum_kel_id'] = $filterKelurahanId;
        }
        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $where[] = 'MONTH(tp.tanggal_pengajuan) = :sum_bulan';
            $params['sum_bulan'] = $bulan;
        }
        if ($tahun !== null && $tahun >= 2000) {
            $where[] = 'YEAR(tp.tanggal_pengajuan) = :sum_tahun';
            $params['sum_tahun'] = $tahun;
        }

        $whereSql = implode(' AND ', $where);

        $row = $this->fetchOne(
            <<<SQL
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'proses' THEN 1 ELSE 0 END), 0) AS proses,
                COALESCE(SUM(CASE WHEN tp.status_pengajuan = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak,
                COALESCE(SUM(CASE WHEN mjp.kategori = 'pertanahan' THEN 1 ELSE 0 END), 0) AS pertanahan
            FROM transaksi_pelayanan tp
            INNER JOIN kelurahan k ON k.id = tp.kelurahan_id
            INNER JOIN master_jenis_pelayanan mjp ON mjp.id = tp.jenis_pelayanan_id
            WHERE {$whereSql}
            SQL,
            $params
        ) ?? [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'selesai' => (int) ($row['selesai'] ?? 0),
            'proses' => (int) ($row['proses'] ?? 0),
            'ditolak' => (int) ($row['ditolak'] ?? 0),
            'pertanahan' => (int) ($row['pertanahan'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createTransaksi(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO transaksi_pelayanan (
                kelurahan_id, rt_id, jenis_pelayanan_id, penduduk_id,
                nama_pemohon, nomor_surat, tanggal_pengajuan, status_pengajuan, keterangan
            ) VALUES (
                :kelurahan_id, :rt_id, :jenis_pelayanan_id, :penduduk_id,
                :nama_pemohon, :nomor_surat, :tanggal_pengajuan, :status_pengajuan, :keterangan
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'jenis_pelayanan_id' => (int) $data['jenis_pelayanan_id'],
            'penduduk_id' => !empty($data['penduduk_id']) ? (int) $data['penduduk_id'] : null,
            'nama_pemohon' => $data['nama_pemohon'],
            'nomor_surat' => $data['nomor_surat'] !== '' ? $data['nomor_surat'] : null,
            'tanggal_pengajuan' => $data['tanggal_pengajuan'],
            'status_pengajuan' => $data['status_pengajuan'],
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateTransaksi(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE transaksi_pelayanan SET
                rt_id = :rt_id,
                jenis_pelayanan_id = :jenis_pelayanan_id,
                penduduk_id = :penduduk_id,
                nama_pemohon = :nama_pemohon,
                nomor_surat = :nomor_surat,
                tanggal_pengajuan = :tanggal_pengajuan,
                status_pengajuan = :status_pengajuan,
                keterangan = :keterangan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'jenis_pelayanan_id' => (int) $data['jenis_pelayanan_id'],
            'penduduk_id' => !empty($data['penduduk_id']) ? (int) $data['penduduk_id'] : null,
            'nama_pemohon' => $data['nama_pemohon'],
            'nomor_surat' => $data['nomor_surat'] !== '' ? $data['nomor_surat'] : null,
            'tanggal_pengajuan' => $data['tanggal_pengajuan'],
            'status_pengajuan' => $data['status_pengajuan'],
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ])->rowCount() >= 0;
    }

    public function deleteTransaksi(int $id): bool
    {
        return $this->query('DELETE FROM transaksi_pelayanan WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }
}

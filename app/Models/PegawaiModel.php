<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

class PegawaiModel extends Model
{
    protected string $table = 'pegawai_kelurahan';

    public const JABATAN_OPTIONS = [
        'Lurah',
        'Sekretaris Lurah',
        'Kasi Pemkes',
        'Kasi Ekobang',
        'Kasi Trantib',
        'Staf',
        'TK',
        'Pramubakti',
        'Keamanan',
    ];

    public const STATUS_KEPEGAWAIAN_OPTIONS = ['ASN', 'PTT'];

    // =========================================================================
    // PEGAWAI KELURAHAN (DATA APARAT ASN & PTT)
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array{kelurahan_id?: int|null, status_kepegawaian?: string|null, is_active?: string|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAllPegawai(array $scope, array $filters = []): array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'scpg');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if (!empty($filters['kelurahan_id']) && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'pg.kelurahan_id = :filter_kel_id';
            $params['filter_kel_id'] = (int) $filters['kelurahan_id'];
        }
        if (
            !empty($filters['status_kepegawaian'])
            && in_array($filters['status_kepegawaian'], self::STATUS_KEPEGAWAIAN_OPTIONS, true)
        ) {
            $where[] = 'pg.status_kepegawaian = :filter_status_kep';
            $params['filter_status_kep'] = $filters['status_kepegawaian'];
        }
        if (isset($filters['is_active']) && ($filters['is_active'] === '0' || $filters['is_active'] === '1')) {
            $where[] = 'pg.is_active = :filter_active';
            $params['filter_active'] = (int) $filters['is_active'];
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT pg.*, k.nama_kelurahan
            FROM pegawai_kelurahan pg
            INNER JOIN kelurahan k ON k.id = pg.kelurahan_id
            WHERE {$whereSql}
            ORDER BY k.nama_kelurahan ASC, pg.status_kepegawaian ASC, pg.id ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findPegawaiById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'scpg');

        $sql = <<<SQL
            SELECT pg.*, k.nama_kelurahan
            FROM pegawai_kelurahan pg
            INNER JOIN kelurahan k ON k.id = pg.kelurahan_id
            WHERE pg.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, int>
     */
    public function getSummaryPegawai(array $scope, ?int $filterKelurahanId = null): array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sumpg');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($filterKelurahanId !== null && $filterKelurahanId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'pg.kelurahan_id = :sum_kel_id';
            $params['sum_kel_id'] = $filterKelurahanId;
        }

        $whereSql = implode(' AND ', $where);

        $row = $this->fetchOne(
            <<<SQL
            SELECT
                COALESCE(SUM(CASE WHEN pg.is_active = 1 THEN 1 ELSE 0 END), 0) AS total_aktif,
                COALESCE(SUM(CASE WHEN pg.is_active = 1 AND pg.status_kepegawaian = 'ASN' THEN 1 ELSE 0 END), 0) AS asn_aktif,
                COALESCE(SUM(CASE WHEN pg.is_active = 1 AND pg.status_kepegawaian = 'PTT' THEN 1 ELSE 0 END), 0) AS ptt_aktif,
                COALESCE(SUM(CASE WHEN pg.is_active = 0 THEN 1 ELSE 0 END), 0) AS non_aktif
            FROM pegawai_kelurahan pg
            INNER JOIN kelurahan k ON k.id = pg.kelurahan_id
            WHERE {$whereSql}
            SQL,
            $params
        ) ?? [];

        return [
            'total_aktif' => (int) ($row['total_aktif'] ?? 0),
            'asn_aktif' => (int) ($row['asn_aktif'] ?? 0),
            'ptt_aktif' => (int) ($row['ptt_aktif'] ?? 0),
            'non_aktif' => (int) ($row['non_aktif'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPegawai(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO pegawai_kelurahan (
                kelurahan_id, nip, nama_pegawai, jabatan, status_kepegawaian, is_active
            ) VALUES (
                :kelurahan_id, :nip, :nama_pegawai, :jabatan, :status_kepegawaian, :is_active
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'nip' => $data['nip'] !== '' ? $data['nip'] : null,
            'nama_pegawai' => $data['nama_pegawai'],
            'jabatan' => $data['jabatan'],
            'status_kepegawaian' => $data['status_kepegawaian'],
            'is_active' => (int) $data['is_active'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updatePegawai(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE pegawai_kelurahan SET
                nip = :nip,
                nama_pegawai = :nama_pegawai,
                jabatan = :jabatan,
                status_kepegawaian = :status_kepegawaian,
                is_active = :is_active
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'nip' => $data['nip'] !== '' ? $data['nip'] : null,
            'nama_pegawai' => $data['nama_pegawai'],
            'jabatan' => $data['jabatan'],
            'status_kepegawaian' => $data['status_kepegawaian'],
            'is_active' => (int) $data['is_active'],
        ])->rowCount() >= 0;
    }

    public function deletePegawai(int $id): bool
    {
        return $this->query('DELETE FROM pegawai_kelurahan WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // REKAP KEHADIRAN BULANAN (ASN & PTT)
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getRekapKehadiranBulanan(
        array $scope,
        int $bulan,
        int $tahun,
        ?int $filterKelurahanId = null,
        ?string $statusKepegawaian = null
    ): array {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'scab');
        $where = ['pg.is_active = 1', $sc['sql']];
        $params = array_merge([
            'ab_bulan' => $bulan,
            'ab_tahun' => $tahun,
        ], $sc['params']);

        if ($filterKelurahanId !== null && $filterKelurahanId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'pg.kelurahan_id = :ab_filter_kel';
            $params['ab_filter_kel'] = $filterKelurahanId;
        }
        if ($statusKepegawaian !== null && in_array($statusKepegawaian, self::STATUS_KEPEGAWAIAN_OPTIONS, true)) {
            $where[] = 'pg.status_kepegawaian = :ab_filter_status';
            $params['ab_filter_status'] = $statusKepegawaian;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                pg.id AS pegawai_id,
                pg.nip,
                pg.nama_pegawai,
                pg.jabatan,
                pg.status_kepegawaian,
                k.nama_kelurahan,
                rk.id AS rekap_id,
                COALESCE(rk.jhk, 22) AS jhk,
                COALESCE(rk.jh, 0) AS jh,
                COALESCE(rk.tk, 0) AS tk,
                COALESCE(rk.izin, 0) AS izin,
                COALESCE(rk.sakit, 0) AS sakit,
                COALESCE(rk.dl, 0) AS dl,
                COALESCE(rk.ct, 0) AS ct
            FROM pegawai_kelurahan pg
            INNER JOIN kelurahan k ON k.id = pg.kelurahan_id
            LEFT JOIN rekap_kehadiran rk
                ON rk.pegawai_id = pg.id AND rk.bulan = :ab_bulan AND rk.tahun = :ab_tahun
            WHERE {$whereSql}
            ORDER BY k.nama_kelurahan ASC, pg.status_kepegawaian ASC, pg.id ASC
        SQL;

        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $jhk = (int) $row['jhk'];
            $jh = (int) $row['jh'];
            $row['persentase'] = $jhk > 0 ? round(($jh / $jhk) * 100, 1) : 0.0;
        }
        unset($row);

        return $rows;
    }

    /**
     * Menyimpan / memperbarui rekap kehadiran secara batch dalam transaksi PDO.
     *
     * @param array<int|string, array<string, mixed>> $rows
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     */
    public function saveRekapKehadiranBatch(int $bulan, int $tahun, array $rows, array $scope): int
    {
        $saved = 0;
        $this->beginTransaction();

        try {
            foreach ($rows as $pegawaiIdKey => $vals) {
                $pegawaiId = (int) $pegawaiIdKey;
                if ($pegawaiId <= 0 || !is_array($vals)) {
                    continue;
                }

                if ($this->findPegawaiById($pegawaiId, $scope) === null) {
                    continue;
                }

                $jhk = max(0, min(31, (int) ($vals['jhk'] ?? 22)));
                $jh = max(0, min(31, (int) ($vals['jh'] ?? 0)));
                $tk = max(0, min(31, (int) ($vals['tk'] ?? 0)));
                $izin = max(0, min(31, (int) ($vals['izin'] ?? 0)));
                $sakit = max(0, min(31, (int) ($vals['sakit'] ?? 0)));
                $dl = max(0, min(31, (int) ($vals['dl'] ?? 0)));
                $ct = max(0, min(31, (int) ($vals['ct'] ?? 0)));

                $existingId = $this->fetchValue(
                    'SELECT id FROM rekap_kehadiran WHERE pegawai_id = :pid AND bulan = :bulan AND tahun = :tahun LIMIT 1',
                    ['pid' => $pegawaiId, 'bulan' => $bulan, 'tahun' => $tahun]
                );

                if ($existingId !== false && $existingId !== null) {
                    $this->query(
                        <<<'SQL'
                        UPDATE rekap_kehadiran SET
                            jhk = :jhk, jh = :jh, tk = :tk,
                            izin = :izin, sakit = :sakit, dl = :dl, ct = :ct
                        WHERE id = :id
                        SQL,
                        [
                            'id' => (int) $existingId,
                            'jhk' => $jhk,
                            'jh' => $jh,
                            'tk' => $tk,
                            'izin' => $izin,
                            'sakit' => $sakit,
                            'dl' => $dl,
                            'ct' => $ct,
                        ]
                    );
                } else {
                    $this->query(
                        <<<'SQL'
                        INSERT INTO rekap_kehadiran (
                            pegawai_id, bulan, tahun, jhk, jh, tk, izin, sakit, dl, ct
                        ) VALUES (
                            :pid, :bulan, :tahun, :jhk, :jh, :tk, :izin, :sakit, :dl, :ct
                        )
                        SQL,
                        [
                            'pid' => $pegawaiId,
                            'bulan' => $bulan,
                            'tahun' => $tahun,
                            'jhk' => $jhk,
                            'jh' => $jh,
                            'tk' => $tk,
                            'izin' => $izin,
                            'sakit' => $sakit,
                            'dl' => $dl,
                            'ct' => $ct,
                        ]
                    );
                }

                $saved++;
            }

            $this->commit();
            return $saved;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // KEGIATAN KELURAHAN
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllKegiatan(
        array $scope,
        ?int $bulan = null,
        ?int $tahun = null,
        ?int $filterKelurahanId = null
    ): array {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sckeg');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($filterKelurahanId !== null && $filterKelurahanId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'kg.kelurahan_id = :keg_kel_id';
            $params['keg_kel_id'] = $filterKelurahanId;
        }
        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $where[] = 'MONTH(kg.tanggal_kegiatan) = :keg_bulan';
            $params['keg_bulan'] = $bulan;
        }
        if ($tahun !== null && $tahun >= 2000) {
            $where[] = 'YEAR(kg.tanggal_kegiatan) = :keg_tahun';
            $params['keg_tahun'] = $tahun;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT kg.*, k.nama_kelurahan
            FROM kegiatan_kelurahan kg
            INNER JOIN kelurahan k ON k.id = kg.kelurahan_id
            WHERE {$whereSql}
            ORDER BY kg.tanggal_kegiatan DESC, kg.id DESC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findKegiatanById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sckeg');

        $sql = <<<SQL
            SELECT kg.*, k.nama_kelurahan
            FROM kegiatan_kelurahan kg
            INNER JOIN kelurahan k ON k.id = kg.kelurahan_id
            WHERE kg.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createKegiatan(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO kegiatan_kelurahan (
                kelurahan_id, nama_kegiatan, tanggal_kegiatan, lokasi, keterangan
            ) VALUES (
                :kelurahan_id, :nama_kegiatan, :tanggal_kegiatan, :lokasi, :keterangan
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'nama_kegiatan' => $data['nama_kegiatan'],
            'tanggal_kegiatan' => $data['tanggal_kegiatan'],
            'lokasi' => $data['lokasi'] !== '' ? $data['lokasi'] : null,
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateKegiatan(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE kegiatan_kelurahan SET
                nama_kegiatan = :nama_kegiatan,
                tanggal_kegiatan = :tanggal_kegiatan,
                lokasi = :lokasi,
                keterangan = :keterangan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'nama_kegiatan' => $data['nama_kegiatan'],
            'tanggal_kegiatan' => $data['tanggal_kegiatan'],
            'lokasi' => $data['lokasi'] !== '' ? $data['lokasi'] : null,
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ])->rowCount() >= 0;
    }

    public function deleteKegiatan(int $id): bool
    {
        return $this->query('DELETE FROM kegiatan_kelurahan WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PendudukModel extends Model
{
    protected string $table = 'penduduk';

    public const AGAMA_OPTIONS = [
        'Islam',
        'Kristen Protestan',
        'Kristen Katolik',
        'Hindu',
        'Budha',
        'Konghucu',
        'Lainnya',
    ];

    public const PENDIDIKAN_OPTIONS = [
        'Tidak/belum pernah sekolah',
        'Tidak/belum tamat SD',
        'SD',
        'SLTP',
        'SLTA Umum/SMU',
        'SLTA Kejuruan/SMK',
        'Diploma I',
        'Diploma II',
        'Diploma III',
        'Diploma IV/S.1',
        'S-2',
        'S-3',
    ];

    public const STATUS_PERKAWINAN_OPTIONS = [
        'Belum Kawin',
        'Kawin Tercatat',
        'Kawin Tidak Tercatat',
        'Cerai Hidup',
        'Cerai Mati',
    ];

    public const STATUS_HIDUP_OPTIONS = [
        'hidup',
        'meninggal',
        'pindah',
    ];

    public const STATUS_KK_OPTIONS = [
        'kk_setempat',
        'non_kk_setempat',
    ];

    public const PEKERJAAN_SUGGESTIONS = [
        'Belum/Tidak Bekerja',
        'Mengurus Rumah Tangga',
        'Pelajar/Mahasiswa',
        'Pensiunan',
        'Pegawai Negeri Sipil (PNS)',
        'TNI/POLRI',
        'Karyawan Swasta',
        'Karyawan Honorer',
        'Wiraswasta',
        'Pedagang',
        'Buruh Harian Lepas',
        'Nelayan/Perikanan',
        'Petani/Pekebun',
        'Tukang/Pengrajin',
        'Sopir/Transportasi',
        'Lainnya',
    ];

    public const KELOMPOK_UMUR_LABELS = [
        '0-4', '5-9', '10-14', '15-19', '20-24', '25-29', '30-34', '35-39',
        '40-44', '45-49', '50-54', '55-59', '60-64', '65-69', '70-74', '75+',
    ];

    // =========================================================================
    // KARTU KELUARGA (KK)
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllKk(array $scope, ?int $filterRtId = null): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($filterRtId !== null && $filterRtId > 0) {
            $where[] = 'kk.rt_id = :filter_rt_id';
            $params['filter_rt_id'] = $filterRtId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                kk.*,
                rt.nomor_rt,
                rw.nomor_rw,
                k.nama_kelurahan,
                COALESCE(pa.jumlah_anggota, 0) AS jumlah_anggota,
                COALESCE(
                    (SELECT p2.nama_lengkap FROM penduduk p2 WHERE p2.kk_id = kk.id ORDER BY p2.id ASC LIMIT 1),
                    '-'
                ) AS kepala_keluarga
            FROM kartu_keluarga kk
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            LEFT JOIN (
                SELECT kk_id, COUNT(*) AS jumlah_anggota
                FROM penduduk
                WHERE status_hidup = 'hidup'
                GROUP BY kk_id
            ) pa ON pa.kk_id = kk.id
            WHERE {$whereSql}
            ORDER BY k.nama_kelurahan ASC, rw.nomor_rw ASC, rt.nomor_rt ASC, kk.no_kk ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findKkById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT
                kk.*,
                rt.nomor_rt,
                rw.id AS rw_id,
                rw.nomor_rw,
                k.id AS kelurahan_id,
                k.nama_kelurahan
            FROM kartu_keluarga kk
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE kk.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    public function kkNoExists(string $noKk, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $val = $this->fetchValue(
                'SELECT COUNT(*) FROM kartu_keluarga WHERE no_kk = :no_kk AND id != :exclude_id',
                ['no_kk' => $noKk, 'exclude_id' => $excludeId]
            );
            return (int) $val > 0;
        }

        $val = $this->fetchValue(
            'SELECT COUNT(*) FROM kartu_keluarga WHERE no_kk = :no_kk',
            ['no_kk' => $noKk]
        );

        return (int) $val > 0;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createKk(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO kartu_keluarga (
                no_kk, rt_id, alamat, status_kk,
                memiliki_kompos, memilah_sampah, anggota_bank_sampah
            ) VALUES (
                :no_kk, :rt_id, :alamat, :status_kk,
                :memiliki_kompos, :memilah_sampah, :anggota_bank_sampah
            )
        SQL;

        $this->query($sql, [
            'no_kk' => $data['no_kk'],
            'rt_id' => (int) $data['rt_id'],
            'alamat' => $data['alamat'],
            'status_kk' => $data['status_kk'],
            'memiliki_kompos' => (int) $data['memiliki_kompos'],
            'memilah_sampah' => (int) $data['memilah_sampah'],
            'anggota_bank_sampah' => (int) $data['anggota_bank_sampah'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateKk(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE kartu_keluarga SET
                no_kk = :no_kk,
                rt_id = :rt_id,
                alamat = :alamat,
                status_kk = :status_kk,
                memiliki_kompos = :memiliki_kompos,
                memilah_sampah = :memilah_sampah,
                anggota_bank_sampah = :anggota_bank_sampah
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'no_kk' => $data['no_kk'],
            'rt_id' => (int) $data['rt_id'],
            'alamat' => $data['alamat'],
            'status_kk' => $data['status_kk'],
            'memiliki_kompos' => (int) $data['memiliki_kompos'],
            'memilah_sampah' => (int) $data['memilah_sampah'],
            'anggota_bank_sampah' => (int) $data['anggota_bank_sampah'],
        ])->rowCount() >= 0;
    }

    public function deleteKk(int $id): bool
    {
        return $this->query('DELETE FROM kartu_keluarga WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // PENDUDUK
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array{rt_id?: int|null, kk_id?: int|null, status_hidup?: string|null, jenis_kelamin?: string|null, agama?: string|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAllPenduduk(array $scope, array $filters = []): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);
        $where = [$sc['sql']];
        $params = $sc['params'];

        if (!empty($filters['rt_id'])) {
            $where[] = 'kk.rt_id = :filter_rt_id';
            $params['filter_rt_id'] = (int) $filters['rt_id'];
        }
        if (!empty($filters['kk_id'])) {
            $where[] = 'p.kk_id = :filter_kk_id';
            $params['filter_kk_id'] = (int) $filters['kk_id'];
        }
        if (!empty($filters['status_hidup']) && in_array($filters['status_hidup'], self::STATUS_HIDUP_OPTIONS, true)) {
            $where[] = 'p.status_hidup = :filter_status_hidup';
            $params['filter_status_hidup'] = $filters['status_hidup'];
        }
        if (!empty($filters['jenis_kelamin']) && in_array($filters['jenis_kelamin'], ['L', 'P'], true)) {
            $where[] = 'p.jenis_kelamin = :filter_jk';
            $params['filter_jk'] = $filters['jenis_kelamin'];
        }
        if (!empty($filters['agama']) && in_array($filters['agama'], self::AGAMA_OPTIONS, true)) {
            $where[] = 'p.agama = :filter_agama';
            $params['filter_agama'] = $filters['agama'];
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                p.*,
                TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) AS umur,
                kk.no_kk,
                kk.alamat,
                kk.rt_id,
                rt.nomor_rt,
                rw.nomor_rw,
                k.nama_kelurahan
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$whereSql}
            ORDER BY p.nama_lengkap ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findPendudukById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT
                p.*,
                TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) AS umur,
                kk.no_kk,
                kk.alamat,
                kk.status_kk,
                kk.rt_id,
                rt.nomor_rt,
                rw.id AS rw_id,
                rw.nomor_rw,
                k.id AS kelurahan_id,
                k.nama_kelurahan
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE p.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getPendudukByKk(int $kkId, array $scope): array
    {
        return $this->getAllPenduduk($scope, ['kk_id' => $kkId]);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getPendudukOptions(array $scope, bool $onlyLiving = true): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);
        $statusWhere = $onlyLiving ? "AND p.status_hidup = 'hidup'" : '';

        $sql = <<<SQL
            SELECT
                p.id,
                p.nik,
                p.nama_lengkap,
                p.jenis_kelamin,
                p.status_hidup,
                kk.no_kk,
                kk.alamat,
                kk.rt_id,
                rt.nomor_rt,
                rw.nomor_rw
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$sc['sql']} {$statusWhere}
            ORDER BY p.nama_lengkap ASC
        SQL;

        return $this->fetchAll($sql, $sc['params']);
    }

    public function nikExists(string $nik, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $val = $this->fetchValue(
                'SELECT COUNT(*) FROM penduduk WHERE nik = :nik AND id != :exclude_id',
                ['nik' => $nik, 'exclude_id' => $excludeId]
            );
            return (int) $val > 0;
        }

        $val = $this->fetchValue('SELECT COUNT(*) FROM penduduk WHERE nik = :nik', ['nik' => $nik]);

        return (int) $val > 0;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPenduduk(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO penduduk (
                kk_id, nik, nama_lengkap, jenis_kelamin, tanggal_lahir,
                kewarganegaraan, agama, pendidikan_terakhir, pekerjaan,
                status_perkawinan, is_pemilih_pemilu, no_hp, status_hidup
            ) VALUES (
                :kk_id, :nik, :nama_lengkap, :jenis_kelamin, :tanggal_lahir,
                :kewarganegaraan, :agama, :pendidikan_terakhir, :pekerjaan,
                :status_perkawinan, :is_pemilih_pemilu, :no_hp, :status_hidup
            )
        SQL;

        $this->query($sql, [
            'kk_id' => (int) $data['kk_id'],
            'nik' => $data['nik'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'kewarganegaraan' => $data['kewarganegaraan'],
            'agama' => $data['agama'],
            'pendidikan_terakhir' => $data['pendidikan_terakhir'],
            'pekerjaan' => $data['pekerjaan'],
            'status_perkawinan' => $data['status_perkawinan'],
            'is_pemilih_pemilu' => (int) $data['is_pemilih_pemilu'],
            'no_hp' => $data['no_hp'] !== '' ? $data['no_hp'] : null,
            'status_hidup' => $data['status_hidup'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updatePenduduk(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE penduduk SET
                kk_id = :kk_id,
                nik = :nik,
                nama_lengkap = :nama_lengkap,
                jenis_kelamin = :jenis_kelamin,
                tanggal_lahir = :tanggal_lahir,
                kewarganegaraan = :kewarganegaraan,
                agama = :agama,
                pendidikan_terakhir = :pendidikan_terakhir,
                pekerjaan = :pekerjaan,
                status_perkawinan = :status_perkawinan,
                is_pemilih_pemilu = :is_pemilih_pemilu,
                no_hp = :no_hp,
                status_hidup = :status_hidup
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'kk_id' => (int) $data['kk_id'],
            'nik' => $data['nik'],
            'nama_lengkap' => $data['nama_lengkap'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'kewarganegaraan' => $data['kewarganegaraan'],
            'agama' => $data['agama'],
            'pendidikan_terakhir' => $data['pendidikan_terakhir'],
            'pekerjaan' => $data['pekerjaan'],
            'status_perkawinan' => $data['status_perkawinan'],
            'is_pemilih_pemilu' => (int) $data['is_pemilih_pemilu'],
            'no_hp' => $data['no_hp'] !== '' ? $data['no_hp'] : null,
            'status_hidup' => $data['status_hidup'],
        ])->rowCount() >= 0;
    }

    public function deletePenduduk(int $id): bool
    {
        return $this->query('DELETE FROM penduduk WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // WARGA MISKIN
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllWargaMiskin(array $scope, ?int $tahun = null): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($tahun !== null && $tahun > 0) {
            $where[] = 'wm.tahun_pendataan = :tahun';
            $params['tahun'] = $tahun;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                wm.*,
                p.nik,
                p.nama_lengkap,
                p.jenis_kelamin,
                p.no_hp,
                TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) AS umur,
                kk.alamat,
                rt.nomor_rt,
                rw.nomor_rw,
                k.nama_kelurahan
            FROM warga_miskin wm
            INNER JOIN penduduk p ON p.id = wm.penduduk_id
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = wm.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$whereSql}
            ORDER BY wm.tahun_pendataan DESC, p.nama_lengkap ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findWargaMiskinById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT wm.*, p.nama_lengkap, p.nik
            FROM warga_miskin wm
            INNER JOIN penduduk p ON p.id = wm.penduduk_id
            INNER JOIN rt ON rt.id = wm.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE wm.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createWargaMiskin(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO warga_miskin (
                penduduk_id, rt_id, keterangan_kondisi, status_bantuan, tahun_pendataan
            ) VALUES (
                :penduduk_id, :rt_id, :keterangan_kondisi, :status_bantuan, :tahun_pendataan
            )
        SQL;

        $this->query($sql, [
            'penduduk_id' => (int) $data['penduduk_id'],
            'rt_id' => (int) $data['rt_id'],
            'keterangan_kondisi' => $data['keterangan_kondisi'] !== '' ? $data['keterangan_kondisi'] : null,
            'status_bantuan' => $data['status_bantuan'] !== '' ? $data['status_bantuan'] : null,
            'tahun_pendataan' => (int) $data['tahun_pendataan'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateWargaMiskin(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE warga_miskin SET
                penduduk_id = :penduduk_id,
                rt_id = :rt_id,
                keterangan_kondisi = :keterangan_kondisi,
                status_bantuan = :status_bantuan,
                tahun_pendataan = :tahun_pendataan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'penduduk_id' => (int) $data['penduduk_id'],
            'rt_id' => (int) $data['rt_id'],
            'keterangan_kondisi' => $data['keterangan_kondisi'] !== '' ? $data['keterangan_kondisi'] : null,
            'status_bantuan' => $data['status_bantuan'] !== '' ? $data['status_bantuan'] : null,
            'tahun_pendataan' => (int) $data['tahun_pendataan'],
        ])->rowCount() >= 0;
    }

    public function deleteWargaMiskin(int $id): bool
    {
        return $this->query('DELETE FROM warga_miskin WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // RETRIBUSI SAMPAH
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllRetribusiSampah(array $scope): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT
                rs.*,
                kk.no_kk,
                kk.alamat,
                kk.memiliki_kompos,
                kk.memilah_sampah,
                kk.anggota_bank_sampah,
                rt.nomor_rt,
                rw.nomor_rw,
                k.nama_kelurahan,
                COALESCE(
                    (SELECT p.nama_lengkap FROM penduduk p WHERE p.kk_id = kk.id ORDER BY p.id ASC LIMIT 1),
                    '-'
                ) AS nama_kepala_keluarga
            FROM retribusi_sampah rs
            INNER JOIN kartu_keluarga kk ON kk.id = rs.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$sc['sql']}
            ORDER BY rt.nomor_rt ASC, nama_kepala_keluarga ASC
        SQL;

        return $this->fetchAll($sql, $sc['params']);
    }

    /**
     * Mengambil daftar KK dalam scope yang belum terdaftar di retribusi_sampah.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getKkOptionsForRetribusi(array $scope): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT
                kk.id,
                kk.no_kk,
                kk.alamat,
                rt.nomor_rt,
                COALESCE(
                    (SELECT p.nama_lengkap FROM penduduk p WHERE p.kk_id = kk.id ORDER BY p.id ASC LIMIT 1),
                    '-'
                ) AS kepala_keluarga
            FROM kartu_keluarga kk
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            LEFT JOIN retribusi_sampah rs ON rs.kk_id = kk.id
            WHERE {$sc['sql']} AND rs.id IS NULL
            ORDER BY kk.no_kk ASC
        SQL;

        return $this->fetchAll($sql, $sc['params']);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findRetribusiById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT rs.*, kk.no_kk
            FROM retribusi_sampah rs
            INNER JOIN kartu_keluarga kk ON kk.id = rs.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE rs.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createRetribusi(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO retribusi_sampah (
                kk_id, berlangganan_gerobak, nama_petugas_gerobak, nominal_iuran
            ) VALUES (
                :kk_id, :berlangganan_gerobak, :nama_petugas_gerobak, :nominal_iuran
            )
        SQL;

        $this->query($sql, [
            'kk_id' => (int) $data['kk_id'],
            'berlangganan_gerobak' => (int) $data['berlangganan_gerobak'],
            'nama_petugas_gerobak' => $data['nama_petugas_gerobak'] !== '' ? $data['nama_petugas_gerobak'] : null,
            'nominal_iuran' => (float) $data['nominal_iuran'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateRetribusi(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE retribusi_sampah SET
                berlangganan_gerobak = :berlangganan_gerobak,
                nama_petugas_gerobak = :nama_petugas_gerobak,
                nominal_iuran = :nominal_iuran
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'berlangganan_gerobak' => (int) $data['berlangganan_gerobak'],
            'nama_petugas_gerobak' => $data['nama_petugas_gerobak'] !== '' ? $data['nama_petugas_gerobak'] : null,
            'nominal_iuran' => (float) $data['nominal_iuran'],
        ])->rowCount() >= 0;
    }

    public function deleteRetribusi(int $id): bool
    {
        return $this->query('DELETE FROM retribusi_sampah WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // AUTO-GENERATED STATISTIK AGREGAT DEMOGRAFI (BLANGKO RT / KELURAHAN)
    // =========================================================================

    /**
     * Menghitung seluruh rekap statistik kependudukan secara otomatis via SQL GROUP BY.
     * Hanya menghitung penduduk berstatus 'hidup' sesuai aturan PLAN.MD.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>
     */
    public function getStatistikDemografi(array $scope): array
    {
        $scKk = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'sck');
        $kkRow = $this->fetchOne(
            <<<SQL
            SELECT
                COUNT(*) AS total_kk,
                COALESCE(SUM(CASE WHEN kk.status_kk = 'kk_setempat' THEN 1 ELSE 0 END), 0) AS kk_setempat,
                COALESCE(SUM(CASE WHEN kk.status_kk = 'non_kk_setempat' THEN 1 ELSE 0 END), 0) AS non_kk_setempat,
                COALESCE(SUM(CASE WHEN kk.memiliki_kompos = 1 THEN 1 ELSE 0 END), 0) AS memiliki_kompos,
                COALESCE(SUM(CASE WHEN kk.memilah_sampah = 1 THEN 1 ELSE 0 END), 0) AS memilah_sampah,
                COALESCE(SUM(CASE WHEN kk.anggota_bank_sampah = 1 THEN 1 ELSE 0 END), 0) AS anggota_bank_sampah
            FROM kartu_keluarga kk
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$scKk['sql']}
            SQL,
            $scKk['params']
        ) ?? [];

        $scPend = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scp');
        $pendRow = $this->fetchOne(
            <<<SQL
            SELECT
                COUNT(*) AS total_penduduk,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS laki_laki,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS perempuan,
                COALESCE(SUM(CASE WHEN p.kewarganegaraan = 'WNI' THEN 1 ELSE 0 END), 0) AS wni,
                COALESCE(SUM(CASE WHEN p.kewarganegaraan = 'WNA' THEN 1 ELSE 0 END), 0) AS wna,
                COALESCE(SUM(CASE WHEN p.is_pemilih_pemilu = 1 AND p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS pemilih_l,
                COALESCE(SUM(CASE WHEN p.is_pemilih_pemilu = 1 AND p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS pemilih_p,
                COALESCE(SUM(CASE WHEN p.is_pemilih_pemilu = 1 THEN 1 ELSE 0 END), 0) AS pemilih_total
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE p.status_hidup = 'hidup' AND {$scPend['sql']}
            SQL,
            $scPend['params']
        ) ?? [];

        $scWm = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scwm');
        $totalWargaMiskin = (int) $this->fetchValue(
            <<<SQL
            SELECT COUNT(*)
            FROM warga_miskin wm
            INNER JOIN rt ON rt.id = wm.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$scWm['sql']}
            SQL,
            $scWm['params']
        );

        $scRs = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scrs');
        $sampahRow = $this->fetchOne(
            <<<SQL
            SELECT
                COUNT(*) AS total_data,
                COALESCE(SUM(CASE WHEN rs.berlangganan_gerobak = 1 THEN 1 ELSE 0 END), 0) AS berlangganan,
                COALESCE(SUM(CASE WHEN rs.berlangganan_gerobak = 1 THEN rs.nominal_iuran ELSE 0 END), 0) AS total_iuran
            FROM retribusi_sampah rs
            INNER JOIN kartu_keluarga kk ON kk.id = rs.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$scRs['sql']}
            SQL,
            $scRs['params']
        ) ?? [];

        // Kelompok Umur 0-75+
        $scUmur = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scu');
        $umurRows = $this->fetchAll(
            <<<SQL
            SELECT
                t.kelompok_umur,
                COALESCE(SUM(CASE WHEN t.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS l,
                COALESCE(SUM(CASE WHEN t.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS p,
                COUNT(*) AS total
            FROM (
                SELECT
                    p.jenis_kelamin,
                    CASE
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 0 AND 4 THEN '0-4'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 5 AND 9 THEN '5-9'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 10 AND 14 THEN '10-14'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 15 AND 19 THEN '15-19'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 20 AND 24 THEN '20-24'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 25 AND 29 THEN '25-29'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 30 AND 34 THEN '30-34'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 35 AND 39 THEN '35-39'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 40 AND 44 THEN '40-44'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 45 AND 49 THEN '45-49'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 50 AND 54 THEN '50-54'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 55 AND 59 THEN '55-59'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 60 AND 64 THEN '60-64'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 65 AND 69 THEN '65-69'
                        WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) BETWEEN 70 AND 74 THEN '70-74'
                        ELSE '75+'
                    END AS kelompok_umur
                FROM penduduk p
                INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
                INNER JOIN rt ON rt.id = kk.rt_id
                INNER JOIN rw ON rw.id = rt.rw_id
                INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
                WHERE p.status_hidup = 'hidup' AND {$scUmur['sql']}
            ) t
            GROUP BY t.kelompok_umur
            SQL,
            $scUmur['params']
        );

        $umurIndexed = [];
        foreach ($umurRows as $row) {
            $umurIndexed[(string) $row['kelompok_umur']] = $row;
        }
        $kelompokUmur = [];
        foreach (self::KELOMPOK_UMUR_LABELS as $label) {
            $row = $umurIndexed[$label] ?? null;
            $kelompokUmur[] = [
                'label' => $label,
                'l' => $row !== null ? (int) $row['l'] : 0,
                'p' => $row !== null ? (int) $row['p'] : 0,
                'total' => $row !== null ? (int) $row['total'] : 0,
            ];
        }

        // Pendidikan Terakhir
        $pendidikan = $this->aggregateByColumn($scope, 'pendidikan_terakhir', 'scedu', self::PENDIDIKAN_OPTIONS);

        // Agama
        $agama = $this->aggregateByColumn($scope, 'agama', 'scagm', self::AGAMA_OPTIONS);

        // Status Perkawinan
        $statusPerkawinan = $this->aggregateByColumn(
            $scope,
            'status_perkawinan',
            'scmar',
            self::STATUS_PERKAWINAN_OPTIONS
        );

        // Pekerjaan (dinamis sesuai isi tabel, urut terbanyak)
        $scJob = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scjob');
        $jobRows = $this->fetchAll(
            <<<SQL
            SELECT
                p.pekerjaan AS label,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS p,
                COUNT(*) AS total
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE p.status_hidup = 'hidup' AND {$scJob['sql']}
            GROUP BY p.pekerjaan
            ORDER BY total DESC, p.pekerjaan ASC
            SQL,
            $scJob['params']
        );
        $pekerjaan = array_map(static fn(array $r): array => [
            'label' => (string) $r['label'],
            'l' => (int) $r['l'],
            'p' => (int) $r['p'],
            'total' => (int) $r['total'],
        ], $jobRows);

        return [
            'ringkasan' => [
                'total_kk' => (int) ($kkRow['total_kk'] ?? 0),
                'kk_setempat' => (int) ($kkRow['kk_setempat'] ?? 0),
                'non_kk_setempat' => (int) ($kkRow['non_kk_setempat'] ?? 0),
                'memiliki_kompos' => (int) ($kkRow['memiliki_kompos'] ?? 0),
                'memilah_sampah' => (int) ($kkRow['memilah_sampah'] ?? 0),
                'anggota_bank_sampah' => (int) ($kkRow['anggota_bank_sampah'] ?? 0),
                'total_penduduk' => (int) ($pendRow['total_penduduk'] ?? 0),
                'laki_laki' => (int) ($pendRow['laki_laki'] ?? 0),
                'perempuan' => (int) ($pendRow['perempuan'] ?? 0),
                'wni' => (int) ($pendRow['wni'] ?? 0),
                'wna' => (int) ($pendRow['wna'] ?? 0),
                'pemilih_l' => (int) ($pendRow['pemilih_l'] ?? 0),
                'pemilih_p' => (int) ($pendRow['pemilih_p'] ?? 0),
                'pemilih_total' => (int) ($pendRow['pemilih_total'] ?? 0),
                'warga_miskin' => $totalWargaMiskin,
                'sampah_terdata' => (int) ($sampahRow['total_data'] ?? 0),
                'sampah_langganan' => (int) ($sampahRow['berlangganan'] ?? 0),
                'sampah_total_iuran' => (float) ($sampahRow['total_iuran'] ?? 0),
            ],
            'kelompok_umur' => $kelompokUmur,
            'pendidikan' => $pendidikan,
            'agama' => $agama,
            'status_perkawinan' => $statusPerkawinan,
            'pekerjaan' => $pekerjaan,
        ];
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array<int, string> $orderedLabels
     * @return array<int, array{label: string, l: int, p: int, total: int}>
     */
    private function aggregateByColumn(array $scope, string $column, string $prefix, array $orderedLabels): array
    {
        $safeCol = $this->assertValidIdentifier($column);
        $sc = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', $prefix);

        $rows = $this->fetchAll(
            <<<SQL
            SELECT
                p.{$safeCol} AS label,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS p,
                COUNT(*) AS total
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE p.status_hidup = 'hidup' AND {$sc['sql']}
            GROUP BY p.{$safeCol}
            SQL,
            $sc['params']
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(string) $row['label']] = $row;
        }

        $result = [];
        foreach ($orderedLabels as $label) {
            $row = $indexed[$label] ?? null;
            $result[] = [
                'label' => $label,
                'l' => $row !== null ? (int) $row['l'] : 0,
                'p' => $row !== null ? (int) $row['p'] : 0,
                'total' => $row !== null ? (int) $row['total'] : 0,
            ];
        }

        return $result;
    }
}

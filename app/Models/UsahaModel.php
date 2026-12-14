<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class UsahaModel extends Model
{
    protected string $table = 'pelaku_usaha';

    public const SKALA_OPTIONS = ['mikro_kecil_umkm', 'industri'];

    public const SKALA_LABELS = [
        'mikro_kecil_umkm' => 'UMKM / Mikro Kecil',
        'industri' => 'Industri',
    ];

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array{skala_usaha?: string|null, kelurahan_id?: int|null, rt_id?: int|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAllUsaha(array $scope, array $filters = []): array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'pu', 'rt', 'rw', 'scpu');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if (!empty($filters['skala_usaha']) && in_array($filters['skala_usaha'], self::SKALA_OPTIONS, true)) {
            $where[] = 'pu.skala_usaha = :filter_skala';
            $params['filter_skala'] = $filters['skala_usaha'];
        }
        if (!empty($filters['kelurahan_id']) && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'pu.kelurahan_id = :filter_kel';
            $params['filter_kel'] = (int) $filters['kelurahan_id'];
        }
        if (!empty($filters['rt_id'])) {
            $where[] = 'pu.rt_id = :filter_rt';
            $params['filter_rt'] = (int) $filters['rt_id'];
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                pu.*,
                k.nama_kelurahan,
                rt.nomor_rt,
                rw.nomor_rw
            FROM pelaku_usaha pu
            INNER JOIN kelurahan k ON k.id = pu.kelurahan_id
            LEFT JOIN rt ON rt.id = pu.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE {$whereSql}
            ORDER BY pu.skala_usaha ASC, pu.jenis_usaha ASC, pu.nama_usaha ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findUsahaById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'pu', 'rt', 'rw', 'scpu');

        $sql = <<<SQL
            SELECT pu.*, k.nama_kelurahan, rt.nomor_rt, rw.nomor_rw
            FROM pelaku_usaha pu
            INNER JOIN kelurahan k ON k.id = pu.kelurahan_id
            LEFT JOIN rt ON rt.id = pu.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE pu.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array{total_unit: int, total_umkm: int, total_industri: int, total_modal: float, total_karyawan: int}
     */
    public function getSummaryUsaha(array $scope, ?int $filterKelId = null): array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'pu', 'rt', 'rw', 'scsu');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($filterKelId !== null && $filterKelId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'pu.kelurahan_id = :sum_kel_id';
            $params['sum_kel_id'] = $filterKelId;
        }

        $whereSql = implode(' AND ', $where);

        $row = $this->fetchOne(
            <<<SQL
            SELECT
                COUNT(*) AS total_unit,
                COALESCE(SUM(CASE WHEN pu.skala_usaha = 'mikro_kecil_umkm' THEN 1 ELSE 0 END), 0) AS total_umkm,
                COALESCE(SUM(CASE WHEN pu.skala_usaha = 'industri' THEN 1 ELSE 0 END), 0) AS total_industri,
                COALESCE(SUM(pu.perkiraan_modal), 0) AS total_modal,
                COALESCE(SUM(pu.jumlah_karyawan), 0) AS total_karyawan
            FROM pelaku_usaha pu
            LEFT JOIN rt ON rt.id = pu.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE {$whereSql}
            SQL,
            $params
        ) ?? [];

        return [
            'total_unit' => (int) ($row['total_unit'] ?? 0),
            'total_umkm' => (int) ($row['total_umkm'] ?? 0),
            'total_industri' => (int) ($row['total_industri'] ?? 0),
            'total_modal' => (float) ($row['total_modal'] ?? 0),
            'total_karyawan' => (int) ($row['total_karyawan'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createUsaha(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO pelaku_usaha (
                kelurahan_id, rt_id, skala_usaha, jenis_usaha, nama_usaha,
                alamat, perkiraan_modal, jumlah_karyawan
            ) VALUES (
                :kelurahan_id, :rt_id, :skala_usaha, :jenis_usaha, :nama_usaha,
                :alamat, :perkiraan_modal, :jumlah_karyawan
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'skala_usaha' => $data['skala_usaha'],
            'jenis_usaha' => $data['jenis_usaha'],
            'nama_usaha' => $data['nama_usaha'],
            'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            'perkiraan_modal' => max(0, (float) $data['perkiraan_modal']),
            'jumlah_karyawan' => max(0, (int) $data['jumlah_karyawan']),
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateUsaha(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE pelaku_usaha SET
                rt_id = :rt_id,
                skala_usaha = :skala_usaha,
                jenis_usaha = :jenis_usaha,
                nama_usaha = :nama_usaha,
                alamat = :alamat,
                perkiraan_modal = :perkiraan_modal,
                jumlah_karyawan = :jumlah_karyawan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'skala_usaha' => $data['skala_usaha'],
            'jenis_usaha' => $data['jenis_usaha'],
            'nama_usaha' => $data['nama_usaha'],
            'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            'perkiraan_modal' => max(0, (float) $data['perkiraan_modal']),
            'jumlah_karyawan' => max(0, (int) $data['jumlah_karyawan']),
        ])->rowCount() >= 0;
    }

    public function deleteUsaha(int $id): bool
    {
        return $this->query('DELETE FROM pelaku_usaha WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }
}

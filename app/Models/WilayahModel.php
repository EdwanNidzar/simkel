<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class WilayahModel extends Model
{
    protected string $table = 'rt';

    /**
     * Membangun klausa WHERE dan parameter unik berdasarkan scope RBAC user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array{sql: string, params: array<string, int>}
     */
    public static function buildScopeWhere(
        array $scope,
        string $rtAlias = 'rt',
        string $rwAlias = 'rw',
        string $kelAlias = 'k',
        string $prefix = 'sc'
    ): array {
        $level = $scope['level'] ?? 'none';

        return match ($level) {
            'kecamatan' => [
                'sql' => '1=1',
                'params' => [],
            ],
            'kelurahan' => $scope['kelurahan_id'] !== null
                ? [
                    'sql' => "{$kelAlias}.id = :{$prefix}_kel_id",
                    'params' => ["{$prefix}_kel_id" => (int) $scope['kelurahan_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            'rw' => $scope['rw_id'] !== null
                ? [
                    'sql' => "{$rwAlias}.id = :{$prefix}_rw_id",
                    'params' => ["{$prefix}_rw_id" => (int) $scope['rw_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            'rt' => $scope['rt_id'] !== null
                ? [
                    'sql' => "{$rtAlias}.id = :{$prefix}_rt_id",
                    'params' => ["{$prefix}_rt_id" => (int) $scope['rt_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            default => ['sql' => '1=0', 'params' => []],
        };
    }

    /**
     * Mengambil daftar RT dalam scope wilayah user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getRtOptions(array $scope): array
    {
        $sc = self::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT
                rt.id,
                rt.nomor_rt,
                rt.nama_ketua_rt,
                rw.id AS rw_id,
                rw.nomor_rw,
                k.id AS kelurahan_id,
                k.nama_kelurahan
            FROM rt
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$sc['sql']}
            ORDER BY k.nama_kelurahan ASC, rw.nomor_rw ASC, rt.nomor_rt ASC
        SQL;

        return $this->fetchAll($sql, $sc['params']);
    }

    /**
     * Mengambil detail satu RT beserta hirarki RW dan Kelurahan.
     *
     * @return array<string, mixed>|null
     */
    public function findRtWithHierarchy(int $rtId): ?array
    {
        $sql = <<<'SQL'
            SELECT
                rt.id,
                rt.nomor_rt,
                rw.id AS rw_id,
                rw.nomor_rw,
                k.id AS kelurahan_id,
                k.nama_kelurahan
            FROM rt
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE rt.id = :rt_id
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, ['rt_id' => $rtId]);
    }

    /**
     * Memastikan RT yang dipilih berada dalam batas scope user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     */
    public function rtAllowedInScope(int $rtId, array $scope): bool
    {
        $sc = self::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT COUNT(*)
            FROM rt
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE rt.id = :target_rt_id AND {$sc['sql']}
        SQL;

        $params = array_merge(['target_rt_id' => $rtId], $sc['params']);

        return (int) $this->fetchValue($sql, $params) > 0;
    }

    /**
     * Membangun klausa WHERE dan parameter unik untuk tabel level kelurahan.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array{sql: string, params: array<string, int>}
     */
    public static function buildKelurahanScopeWhere(
        array $scope,
        string $kelAlias = 'k',
        string $prefix = 'sck'
    ): array {
        $level = $scope['level'] ?? 'none';

        if ($level === 'kecamatan') {
            return ['sql' => '1=1', 'params' => []];
        }

        if ($scope['kelurahan_id'] !== null && in_array($level, ['kelurahan', 'rw', 'rt'], true)) {
            return [
                'sql' => "{$kelAlias}.id = :{$prefix}_kel_id",
                'params' => ["{$prefix}_kel_id" => (int) $scope['kelurahan_id']],
            ];
        }

        return ['sql' => '1=0', 'params' => []];
    }

    /**
     * Mengambil daftar kelurahan sesuai scope user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getKelurahanOptions(array $scope): array
    {
        $sc = self::buildKelurahanScopeWhere($scope, 'k', 'sckopt');

        $sql = <<<SQL
            SELECT k.id, k.kode_kelurahan, k.nama_kelurahan, k.nama_lurah
            FROM kelurahan k
            WHERE {$sc['sql']}
            ORDER BY k.nama_kelurahan ASC
        SQL;

        return $this->fetchAll($sql, $sc['params']);
    }

    /**
     * Mengambil detail kelurahan beserta nama kecamatannya.
     *
     * @return array<string, mixed>|null
     */
    public function findKelurahanById(int $id): ?array
    {
        $sql = <<<'SQL'
            SELECT k.*, kec.nama_kecamatan
            FROM kelurahan k
            INNER JOIN kecamatan kec ON kec.id = k.kecamatan_id
            WHERE k.id = :id
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Scope WHERE untuk tabel yang memiliki kelurahan_id NOT NULL dan rt_id NULL (fasilitas_wilayah, pelaku_usaha).
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array{sql: string, params: array<string, int>}
     */
    public static function buildNullableRtScopeWhere(
        array $scope,
        string $tableAlias,
        string $rtAlias = 'rt',
        string $rwAlias = 'rw',
        string $prefix = 'scn'
    ): array {
        $level = $scope['level'] ?? 'none';

        return match ($level) {
            'kecamatan' => ['sql' => '1=1', 'params' => []],
            'kelurahan' => $scope['kelurahan_id'] !== null
                ? [
                    'sql' => "{$tableAlias}.kelurahan_id = :{$prefix}_kel_id",
                    'params' => ["{$prefix}_kel_id" => (int) $scope['kelurahan_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            'rw' => $scope['rw_id'] !== null
                ? [
                    'sql' => "{$rwAlias}.id = :{$prefix}_rw_id",
                    'params' => ["{$prefix}_rw_id" => (int) $scope['rw_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            'rt' => $scope['rt_id'] !== null
                ? [
                    'sql' => "{$tableAlias}.rt_id = :{$prefix}_rt_id",
                    'params' => ["{$prefix}_rt_id" => (int) $scope['rt_id']],
                ]
                : ['sql' => '1=0', 'params' => []],
            default => ['sql' => '1=0', 'params' => []],
        };
    }

    /**
     * Mengambil detail lengkap RT beserta RW, Kelurahan, Lurah, dan Kecamatan untuk header blangko.
     *
     * @return array<string, mixed>|null
     */
    public function findRtDetail(int $rtId): ?array
    {
        $sql = <<<'SQL'
            SELECT
                rt.*,
                rw.id AS rw_id,
                rw.nomor_rw,
                rw.nama_ketua_rw,
                k.id AS kelurahan_id,
                k.kode_kelurahan,
                k.nama_kelurahan,
                k.nama_lurah,
                kec.nama_kecamatan
            FROM rt
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            INNER JOIN kecamatan kec ON kec.id = k.kecamatan_id
            WHERE rt.id = :rt_id
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, ['rt_id' => $rtId]);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

class MutasiModel extends Model
{
    protected string $table = 'mutasi_penduduk';

    public const JENIS_MUTASI_OPTIONS = [
        'lahir',
        'mati',
        'datang',
        'pindah',
        'nikah',
        'talaq',
        'rujuk',
        'cerai',
    ];

    public const JENIS_MUTASI_LABELS = [
        'lahir' => 'Kelahiran',
        'mati' => 'Kematian',
        'datang' => 'Pendatang Masuk',
        'pindah' => 'Pindah Keluar',
        'nikah' => 'Nikah',
        'talaq' => 'Talaq',
        'rujuk' => 'Rujuk',
        'cerai' => 'Cerai',
    ];

    /**
     * Mengambil daftar peristiwa mutasi penduduk sesuai scope dan filter periode.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllMutasi(array $scope, ?int $bulan = null, ?int $tahun = null, ?string $jenis = null): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $where[] = 'MONTH(m.tanggal_peristiwa) = :bulan';
            $params['bulan'] = $bulan;
        }
        if ($tahun !== null && $tahun >= 2000) {
            $where[] = 'YEAR(m.tanggal_peristiwa) = :tahun';
            $params['tahun'] = $tahun;
        }
        if ($jenis !== null && in_array($jenis, self::JENIS_MUTASI_OPTIONS, true)) {
            $where[] = 'm.jenis_mutasi = :jenis';
            $params['jenis'] = $jenis;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                m.*,
                p.nik,
                p.nama_lengkap,
                p.jenis_kelamin,
                p.status_hidup,
                rt.nomor_rt,
                rw.nomor_rw,
                k.nama_kelurahan
            FROM mutasi_penduduk m
            INNER JOIN penduduk p ON p.id = m.penduduk_id
            INNER JOIN rt ON rt.id = m.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE {$whereSql}
            ORDER BY m.tanggal_peristiwa DESC, m.id DESC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getMutasiByPenduduk(int $pendudukId, array $scope): array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT m.*, rt.nomor_rt, rw.nomor_rw
            FROM mutasi_penduduk m
            INNER JOIN rt ON rt.id = m.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE m.penduduk_id = :penduduk_id AND {$sc['sql']}
            ORDER BY m.tanggal_peristiwa DESC, m.id DESC
        SQL;

        return $this->fetchAll($sql, array_merge(['penduduk_id' => $pendudukId], $sc['params']));
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findMutasiById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildScopeWhere($scope);

        $sql = <<<SQL
            SELECT m.*
            FROM mutasi_penduduk m
            INNER JOIN rt ON rt.id = m.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE m.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * Mencatat mutasi baru dan otomatis menyinkronkan penduduk.status_hidup.
     *
     * @param array<string, mixed> $data
     */
    public function createMutasi(array $data): int
    {
        $this->beginTransaction();

        try {
            $sql = <<<'SQL'
                INSERT INTO mutasi_penduduk (
                    penduduk_id, rt_id, jenis_mutasi, tanggal_peristiwa, keterangan
                ) VALUES (
                    :penduduk_id, :rt_id, :jenis_mutasi, :tanggal_peristiwa, :keterangan
                )
            SQL;

            $this->query($sql, [
                'penduduk_id' => (int) $data['penduduk_id'],
                'rt_id' => (int) $data['rt_id'],
                'jenis_mutasi' => $data['jenis_mutasi'],
                'tanggal_peristiwa' => $data['tanggal_peristiwa'],
                'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
            ]);

            $id = (int) $this->db->lastInsertId();

            $newStatus = match ($data['jenis_mutasi']) {
                'mati' => 'meninggal',
                'pindah' => 'pindah',
                'lahir', 'datang' => 'hidup',
                default => null,
            };

            if ($newStatus !== null) {
                $this->query(
                    'UPDATE penduduk SET status_hidup = :status_hidup WHERE id = :penduduk_id',
                    [
                        'status_hidup' => $newStatus,
                        'penduduk_id' => (int) $data['penduduk_id'],
                    ]
                );
            }

            $this->commit();
            return $id;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Menghapus mutasi dan memulihkan status_hidup penduduk bila mutasi terakhirnya adalah mati/pindah.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     */
    public function deleteMutasi(int $id, array $scope): bool
    {
        $existing = $this->findMutasiById($id, $scope);
        if ($existing === null) {
            return false;
        }

        $this->beginTransaction();

        try {
            $deleted = $this->query('DELETE FROM mutasi_penduduk WHERE id = :id', ['id' => $id])->rowCount() > 0;

            if ($deleted && in_array($existing['jenis_mutasi'], ['mati', 'pindah'], true)) {
                $remainingExit = (int) $this->fetchValue(
                    "SELECT COUNT(*) FROM mutasi_penduduk
                     WHERE penduduk_id = :pid AND jenis_mutasi IN ('mati', 'pindah')",
                    ['pid' => (int) $existing['penduduk_id']]
                );

                if ($remainingExit === 0) {
                    $this->query(
                        "UPDATE penduduk SET status_hidup = 'hidup' WHERE id = :pid",
                        ['pid' => (int) $existing['penduduk_id']]
                    );
                }
            }

            $this->commit();
            return $deleted;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Menghitung rekap mutasi penduduk bulanan (Awal bulan, Lahir, Mati, Datang, Pindah, Akhir bulan, Nikah/Talaq/Rujuk/Cerai).
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, array{l: int, p: int, total: int}>
     */
    public function getRekapMutasiBulanan(array $scope, int $bulan, int $tahun): array
    {
        $scPeriod = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scm');
        $periodRows = $this->fetchAll(
            <<<SQL
            SELECT
                m.jenis_mutasi,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS p,
                COUNT(*) AS total
            FROM mutasi_penduduk m
            INNER JOIN penduduk p ON p.id = m.penduduk_id
            INNER JOIN rt ON rt.id = m.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE MONTH(m.tanggal_peristiwa) = :bulan
              AND YEAR(m.tanggal_peristiwa) = :tahun
              AND {$scPeriod['sql']}
            GROUP BY m.jenis_mutasi
            SQL,
            array_merge(['bulan' => $bulan, 'tahun' => $tahun], $scPeriod['params'])
        );

        $rekap = [];
        foreach (self::JENIS_MUTASI_OPTIONS as $jenis) {
            $rekap[$jenis] = ['l' => 0, 'p' => 0, 'total' => 0];
        }
        foreach ($periodRows as $row) {
            $jenis = (string) $row['jenis_mutasi'];
            $rekap[$jenis] = [
                'l' => (int) $row['l'],
                'p' => (int) $row['p'],
                'total' => (int) $row['total'],
            ];
        }

        // Penduduk hidup saat ini dalam scope
        $scLive = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scl');
        $liveRow = $this->fetchOne(
            <<<SQL
            SELECT
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) AS l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) AS p
            FROM penduduk p
            INNER JOIN kartu_keluarga kk ON kk.id = p.kk_id
            INNER JOIN rt ON rt.id = kk.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE p.status_hidup = 'hidup' AND {$scLive['sql']}
            SQL,
            $scLive['params']
        ) ?? ['l' => 0, 'p' => 0];

        // Mutasi setelah akhir bulan yang dipilih agar perhitungan akhir_bulan & awal_bulan konsisten untuk periode lampau
        $endOfMonth = sprintf('%04d-%02d-%02d', $tahun, $bulan, cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun));
        $scAfter = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'sca');
        $afterRow = $this->fetchOne(
            <<<SQL
            SELECT
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' AND m.jenis_mutasi IN ('lahir', 'datang') THEN 1 ELSE 0 END), 0) AS in_l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' AND m.jenis_mutasi IN ('lahir', 'datang') THEN 1 ELSE 0 END), 0) AS in_p,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'L' AND m.jenis_mutasi IN ('mati', 'pindah') THEN 1 ELSE 0 END), 0) AS out_l,
                COALESCE(SUM(CASE WHEN p.jenis_kelamin = 'P' AND m.jenis_mutasi IN ('mati', 'pindah') THEN 1 ELSE 0 END), 0) AS out_p
            FROM mutasi_penduduk m
            INNER JOIN penduduk p ON p.id = m.penduduk_id
            INNER JOIN rt ON rt.id = m.rt_id
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            WHERE m.tanggal_peristiwa > :end_date AND {$scAfter['sql']}
            SQL,
            array_merge(['end_date' => $endOfMonth], $scAfter['params'])
        ) ?? ['in_l' => 0, 'in_p' => 0, 'out_l' => 0, 'out_p' => 0];

        $akhirL = max(0, (int) $liveRow['l'] - (int) $afterRow['in_l'] + (int) $afterRow['out_l']);
        $akhirP = max(0, (int) $liveRow['p'] - (int) $afterRow['in_p'] + (int) $afterRow['out_p']);

        $awalL = max(0, $akhirL - $rekap['lahir']['l'] - $rekap['datang']['l'] + $rekap['mati']['l'] + $rekap['pindah']['l']);
        $awalP = max(0, $akhirP - $rekap['lahir']['p'] - $rekap['datang']['p'] + $rekap['mati']['p'] + $rekap['pindah']['p']);

        return [
            'awal_bulan' => ['l' => $awalL, 'p' => $awalP, 'total' => $awalL + $awalP],
            'lahir' => $rekap['lahir'],
            'mati' => $rekap['mati'],
            'datang' => $rekap['datang'],
            'pindah' => $rekap['pindah'],
            'akhir_bulan' => ['l' => $akhirL, 'p' => $akhirP, 'total' => $akhirL + $akhirP],
            'nikah' => $rekap['nikah'],
            'talaq' => $rekap['talaq'],
            'rujuk' => $rekap['rujuk'],
            'cerai' => $rekap['cerai'],
        ];
    }
}

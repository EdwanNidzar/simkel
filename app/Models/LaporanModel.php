<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use Throwable;

class LaporanModel extends Model
{
    protected string $table = 'laporan_bulanan';

    public const STATUS_OPTIONS = ['draft', 'dikirim', 'revisi', 'disetujui'];

    public const STATUS_LABELS = [
        'belum_dibuat' => 'Belum Dibuat',
        'draft' => 'Draft',
        'dikirim' => 'Menunggu Verifikasi',
        'revisi' => 'Perlu Revisi',
        'disetujui' => 'Disetujui',
    ];

    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'disetujui' => 'text-bg-success',
            'dikirim' => 'text-bg-primary',
            'revisi' => 'text-bg-warning',
            'draft' => 'text-bg-secondary',
            default => 'text-bg-light border text-dark',
        };
    }

    /**
     * Mencari laporan bulanan untuk RT pada periode tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findLaporanRt(int $rtId, int $bulan, int $tahun): ?array
    {
        $sql = <<<'SQL'
            SELECT lb.*, u.nama_lengkap AS pembuat_nama
            FROM laporan_bulanan lb
            LEFT JOIN users u ON u.id = lb.created_by
            WHERE lb.rt_id = :rt_id AND lb.bulan = :bulan AND lb.tahun = :tahun
            ORDER BY lb.id DESC
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, [
            'rt_id' => $rtId,
            'bulan' => $bulan,
            'tahun' => $tahun,
        ]);
    }

    /**
     * Mengambil laporan RT atau otomatis membuat draft baru bila belum ada.
     *
     * @return array<string, mixed>
     */
    public function findOrCreateLaporanRt(
        int $kelurahanId,
        int $rtId,
        int $bulan,
        int $tahun,
        ?int $userId = null
    ): array {
        $existing = $this->findLaporanRt($rtId, $bulan, $tahun);
        if ($existing !== null) {
            return $existing;
        }

        $sql = <<<'SQL'
            INSERT INTO laporan_bulanan (
                kelurahan_id, rt_id, bulan, tahun, status_laporan, keterangan_pengiriman, created_by
            ) VALUES (
                :kelurahan_id, :rt_id, :bulan, :tahun, 'draft', :ket, :created_by
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => $kelurahanId,
            'rt_id' => $rtId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'ket' => 'Draft laporan bulanan RT',
            'created_by' => $userId,
        ]);

        $newId = (int) $this->db->lastInsertId();

        return $this->fetchOne('SELECT * FROM laporan_bulanan WHERE id = :id LIMIT 1', ['id' => $newId]) ?? [];
    }

    /**
     * Mengambil satu laporan bulanan sesuai batas scope user.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findLaporanById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'lb', 'rt', 'rw', 'sclb');

        $sql = <<<SQL
            SELECT
                lb.*,
                k.nama_kelurahan,
                rt.nomor_rt,
                rw.nomor_rw,
                u.nama_lengkap AS pembuat_nama
            FROM laporan_bulanan lb
            INNER JOIN kelurahan k ON k.id = lb.kelurahan_id
            LEFT JOIN rt ON rt.id = lb.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            LEFT JOIN users u ON u.id = lb.created_by
            WHERE lb.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * Mengubah status laporan RT menjadi 'dikirim'.
     */
    public function kirimLaporanRt(int $laporanId, string $keterangan = ''): bool
    {
        $ket = trim($keterangan) !== '' ? trim($keterangan) : 'Dikirim melalui sistem SIMKEL';

        return $this->query(
            "UPDATE laporan_bulanan SET status_laporan = 'dikirim', keterangan_pengiriman = :ket WHERE id = :id",
            ['id' => $laporanId, 'ket' => $ket]
        )->rowCount() >= 0;
    }

    /**
     * Verifikasi laporan oleh Operator Kelurahan ('disetujui' atau 'revisi').
     */
    public function verifikasiLaporan(int $laporanId, string $statusBaru, string $catatan = ''): bool
    {
        if (!in_array($statusBaru, ['disetujui', 'revisi'], true)) {
            return false;
        }

        if ($statusBaru === 'disetujui') {
            $ket = trim($catatan) !== '' ? trim($catatan) : 'Disetujui Operator Kelurahan';
            return $this->query(
                "UPDATE laporan_bulanan
                 SET status_laporan = 'disetujui', tanggal_diterima = CURDATE(), keterangan_pengiriman = :ket
                 WHERE id = :id",
                ['id' => $laporanId, 'ket' => $ket]
            )->rowCount() >= 0;
        }

        $ket = trim($catatan) !== '' ? trim($catatan) : 'Dikembalikan untuk revisi oleh Operator Kelurahan';
        return $this->query(
            "UPDATE laporan_bulanan
             SET status_laporan = 'revisi', tanggal_diterima = NULL, keterangan_pengiriman = :ket
             WHERE id = :id",
            ['id' => $laporanId, 'ket' => $ket]
        )->rowCount() >= 0;
    }

    // =========================================================================
    // KRIMINALITAS (SHEET 4 - 28 JENIS)
    // =========================================================================

    /**
     * Mengambil daftar 28 jenis kejahatan beserta jumlah dilaporkan & diselesaikan untuk satu laporan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKriminalitasForLaporan(?int $laporanBulananId): array
    {
        if ($laporanBulananId === null || $laporanBulananId <= 0) {
            return $this->fetchAll(
                'SELECT
                    id AS master_kriminalitas_id,
                    nama_kejahatan,
                    0 AS jumlah_dilaporkan,
                    0 AS jumlah_diselesaikan
                 FROM master_kriminalitas
                 ORDER BY id ASC'
            );
        }

        $sql = <<<'SQL'
            SELECT
                mk.id AS master_kriminalitas_id,
                mk.nama_kejahatan,
                COALESCE(lk.jumlah_dilaporkan, 0) AS jumlah_dilaporkan,
                COALESCE(lk.jumlah_diselesaikan, 0) AS jumlah_diselesaikan
            FROM master_kriminalitas mk
            LEFT JOIN laporan_kriminalitas lk
                ON lk.master_kriminalitas_id = mk.id
                AND lk.laporan_bulanan_id = :lid
            ORDER BY mk.id ASC
        SQL;

        return $this->fetchAll($sql, ['lid' => $laporanBulananId]);
    }

    /**
     * Menyimpan batch 28 jenis gangguan kriminalitas untuk satu laporan_bulanan_id.
     *
     * @param array<int|string, array<string, mixed>> $rows
     */
    public function saveKriminalitasBatch(int $laporanBulananId, array $rows): int
    {
        $validIds = $this->fetchAll('SELECT id FROM master_kriminalitas');
        $validMap = [];
        foreach ($validIds as $v) {
            $validMap[(int) $v['id']] = true;
        }

        $saved = 0;
        $this->beginTransaction();

        try {
            $this->query(
                'DELETE FROM laporan_kriminalitas WHERE laporan_bulanan_id = :lid',
                ['lid' => $laporanBulananId]
            );

            $insertSql = <<<'SQL'
                INSERT INTO laporan_kriminalitas (
                    laporan_bulanan_id, master_kriminalitas_id, jumlah_dilaporkan, jumlah_diselesaikan
                ) VALUES (
                    :lid, :mk_id, :dilaporkan, :diselesaikan
                )
            SQL;

            foreach ($rows as $mkIdKey => $vals) {
                $mkId = (int) $mkIdKey;
                if (!isset($validMap[$mkId]) || !is_array($vals)) {
                    continue;
                }

                $dilaporkan = max(0, (int) ($vals['dilaporkan'] ?? 0));
                $diselesaikan = max(0, (int) ($vals['diselesaikan'] ?? 0));

                $this->query($insertSql, [
                    'lid' => $laporanBulananId,
                    'mk_id' => $mkId,
                    'dilaporkan' => $dilaporkan,
                    'diselesaikan' => $diselesaikan,
                ]);
                $saved++;
            }

            $this->commit();
            return $saved;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Rekap gabungan 28 jenis kriminalitas untuk tingkat Kelurahan/Kecamatan pada bulan & tahun tertentu.
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getRekapKriminalitasWilayah(
        array $scope,
        int $bulan,
        int $tahun,
        ?int $filterKelId = null
    ): array {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'lb', 'rt', 'rw', 'scrk');
        $where = ['lb.bulan = :rk_bulan', 'lb.tahun = :rk_tahun', $sc['sql']];
        $params = array_merge(['rk_bulan' => $bulan, 'rk_tahun' => $tahun], $sc['params']);

        if ($filterKelId !== null && $filterKelId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'lb.kelurahan_id = :rk_kel_id';
            $params['rk_kel_id'] = $filterKelId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                mk.id AS master_kriminalitas_id,
                mk.nama_kejahatan,
                COALESCE(SUM(lk.jumlah_dilaporkan), 0) AS jumlah_dilaporkan,
                COALESCE(SUM(lk.jumlah_diselesaikan), 0) AS jumlah_diselesaikan
            FROM master_kriminalitas mk
            LEFT JOIN (
                SELECT
                    lk2.master_kriminalitas_id,
                    lk2.jumlah_dilaporkan,
                    lk2.jumlah_diselesaikan
                FROM laporan_kriminalitas lk2
                INNER JOIN laporan_bulanan lb ON lb.id = lk2.laporan_bulanan_id
                LEFT JOIN rt ON rt.id = lb.rt_id
                LEFT JOIN rw ON rw.id = rt.rw_id
                WHERE {$whereSql}
            ) lk ON lk.master_kriminalitas_id = mk.id
            GROUP BY mk.id, mk.nama_kejahatan
            ORDER BY mk.id ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    // =========================================================================
    // MONITORING STATUS SETORAN LAPORAN BULANAN RT
    // =========================================================================

    /**
     * Menampilkan seluruh RT dalam scope beserta status laporannya pada periode (bulan, tahun).
     *
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getStatusSetoranRt(
        array $scope,
        int $bulan,
        int $tahun,
        ?int $filterKelId = null
    ): array {
        $sc = WilayahModel::buildScopeWhere($scope, 'rt', 'rw', 'k', 'scst');
        $where = [$sc['sql']];
        $params = array_merge([
            'st_bulan' => $bulan,
            'st_tahun' => $tahun,
        ], $sc['params']);

        if ($filterKelId !== null && $filterKelId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'k.id = :st_filter_kel';
            $params['st_filter_kel'] = $filterKelId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                rt.id AS rt_id,
                rt.nomor_rt,
                rt.nama_ketua_rt,
                rw.id AS rw_id,
                rw.nomor_rw,
                k.id AS kelurahan_id,
                k.nama_kelurahan,
                lb.id AS laporan_id,
                COALESCE(lb.status_laporan, 'belum_dibuat') AS status_laporan,
                lb.tanggal_diterima,
                lb.keterangan_pengiriman,
                lb.updated_at,
                u.nama_lengkap AS pembuat_nama
            FROM rt
            INNER JOIN rw ON rw.id = rt.rw_id
            INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
            LEFT JOIN laporan_bulanan lb
                ON lb.rt_id = rt.id AND lb.bulan = :st_bulan AND lb.tahun = :st_tahun
            LEFT JOIN users u ON u.id = lb.created_by
            WHERE {$whereSql}
            ORDER BY k.nama_kelurahan ASC, rw.nomor_rw ASC, rt.nomor_rt ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, int>
     */
    public function getRingkasanStatusSetoran(array $rows): array
    {
        $counts = [
            'total_rt' => count($rows),
            'disetujui' => 0,
            'dikirim' => 0,
            'revisi' => 0,
            'draft' => 0,
            'belum_dibuat' => 0,
        ];

        foreach ($rows as $row) {
            $st = (string) ($row['status_laporan'] ?? 'belum_dibuat');
            if (array_key_exists($st, $counts)) {
                $counts[$st]++;
            }
        }

        return $counts;
    }
}

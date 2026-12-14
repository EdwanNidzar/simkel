<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class FasilitasModel extends Model
{
    protected string $table = 'fasilitas_wilayah';

    public const KATEGORI_FASILITAS = [
        'pendidikan',
        'kesehatan',
        'ibadah',
        'bpk_damkar',
        'fasilitas_umum',
    ];

    public const KATEGORI_FASILITAS_LABELS = [
        'pendidikan' => 'Pendidikan',
        'kesehatan' => 'Kesehatan',
        'ibadah' => 'Rumah Ibadah',
        'bpk_damkar' => 'BPK / Damkar',
        'fasilitas_umum' => 'Fasilitas Umum',
    ];

    public const KATEGORI_LEMBAGA = [
        'pkk',
        'lembaga_kemasyarakatan',
        'parpol',
    ];

    public const KATEGORI_LEMBAGA_LABELS = [
        'pkk' => 'PKK',
        'lembaga_kemasyarakatan' => 'Lembaga Kemasyarakatan',
        'parpol' => 'Partai Politik (Parpol)',
    ];

    // =========================================================================
    // FASILITAS WILAYAH
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @param array{kategori?: string|null, kelurahan_id?: int|null, rt_id?: int|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function getAllFasilitas(array $scope, array $filters = []): array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'fw', 'rt', 'rw', 'scfw');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if (!empty($filters['kategori']) && in_array($filters['kategori'], self::KATEGORI_FASILITAS, true)) {
            $where[] = 'fw.kategori = :filter_kat';
            $params['filter_kat'] = $filters['kategori'];
        }
        if (!empty($filters['kelurahan_id']) && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'fw.kelurahan_id = :filter_kel';
            $params['filter_kel'] = (int) $filters['kelurahan_id'];
        }
        if (!empty($filters['rt_id'])) {
            $where[] = 'fw.rt_id = :filter_rt';
            $params['filter_rt'] = (int) $filters['rt_id'];
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT
                fw.*,
                k.nama_kelurahan,
                rt.nomor_rt,
                rw.nomor_rw
            FROM fasilitas_wilayah fw
            INNER JOIN kelurahan k ON k.id = fw.kelurahan_id
            LEFT JOIN rt ON rt.id = fw.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE {$whereSql}
            ORDER BY fw.kategori ASC, fw.sub_kategori ASC, fw.nama_fasilitas ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findFasilitasById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'fw', 'rt', 'rw', 'scfw');

        $sql = <<<SQL
            SELECT fw.*, k.nama_kelurahan, rt.nomor_rt, rw.nomor_rw
            FROM fasilitas_wilayah fw
            INNER JOIN kelurahan k ON k.id = fw.kelurahan_id
            LEFT JOIN rt ON rt.id = fw.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE fw.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, int>
     */
    public function getRekapFasilitasByKategori(array $scope): array
    {
        $sc = WilayahModel::buildNullableRtScopeWhere($scope, 'fw', 'rt', 'rw', 'scrf');

        $rows = $this->fetchAll(
            <<<SQL
            SELECT fw.kategori, COUNT(*) AS total
            FROM fasilitas_wilayah fw
            LEFT JOIN rt ON rt.id = fw.rt_id
            LEFT JOIN rw ON rw.id = rt.rw_id
            WHERE fw.status_aktif = 1 AND {$sc['sql']}
            GROUP BY fw.kategori
            SQL,
            $sc['params']
        );

        $rekap = [];
        foreach (self::KATEGORI_FASILITAS as $kat) {
            $rekap[$kat] = 0;
        }
        foreach ($rows as $row) {
            $rekap[(string) $row['kategori']] = (int) $row['total'];
        }

        return $rekap;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createFasilitas(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO fasilitas_wilayah (
                kelurahan_id, rt_id, kategori, sub_kategori, nama_fasilitas, alamat, status_aktif
            ) VALUES (
                :kelurahan_id, :rt_id, :kategori, :sub_kategori, :nama_fasilitas, :alamat, :status_aktif
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'kategori' => $data['kategori'],
            'sub_kategori' => $data['sub_kategori'],
            'nama_fasilitas' => $data['nama_fasilitas'],
            'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            'status_aktif' => (int) $data['status_aktif'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateFasilitas(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE fasilitas_wilayah SET
                rt_id = :rt_id,
                kategori = :kategori,
                sub_kategori = :sub_kategori,
                nama_fasilitas = :nama_fasilitas,
                alamat = :alamat,
                status_aktif = :status_aktif
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            'kategori' => $data['kategori'],
            'sub_kategori' => $data['sub_kategori'],
            'nama_fasilitas' => $data['nama_fasilitas'],
            'alamat' => $data['alamat'] !== '' ? $data['alamat'] : null,
            'status_aktif' => (int) $data['status_aktif'],
        ])->rowCount() >= 0;
    }

    public function deleteFasilitas(int $id): bool
    {
        return $this->query('DELETE FROM fasilitas_wilayah WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // LEMBAGA & ORGANISASI (PKK, LK, PARPOL)
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllLembaga(array $scope, ?string $kategori = null, ?int $filterKelId = null): array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sclmb');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($kategori !== null && in_array($kategori, self::KATEGORI_LEMBAGA, true)) {
            $where[] = 'lo.kategori = :lmb_kat';
            $params['lmb_kat'] = $kategori;
        }
        if ($filterKelId !== null && $filterKelId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'lo.kelurahan_id = :lmb_kel';
            $params['lmb_kel'] = $filterKelId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT lo.*, k.nama_kelurahan
            FROM lembaga_organisasi lo
            INNER JOIN kelurahan k ON k.id = lo.kelurahan_id
            WHERE {$whereSql}
            ORDER BY k.nama_kelurahan ASC, lo.kategori ASC, lo.nama_lembaga ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findLembagaById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'sclmb');

        $sql = <<<SQL
            SELECT lo.*, k.nama_kelurahan
            FROM lembaga_organisasi lo
            INNER JOIN kelurahan k ON k.id = lo.kelurahan_id
            WHERE lo.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createLembaga(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO lembaga_organisasi (
                kelurahan_id, kategori, nama_lembaga, jumlah_pengurus_anggota, keterangan
            ) VALUES (
                :kelurahan_id, :kategori, :nama_lembaga, :jumlah_pengurus_anggota, :keterangan
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'kategori' => $data['kategori'],
            'nama_lembaga' => $data['nama_lembaga'],
            'jumlah_pengurus_anggota' => max(0, (int) $data['jumlah_pengurus_anggota']),
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateLembaga(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE lembaga_organisasi SET
                kategori = :kategori,
                nama_lembaga = :nama_lembaga,
                jumlah_pengurus_anggota = :jumlah_pengurus_anggota,
                keterangan = :keterangan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'kategori' => $data['kategori'],
            'nama_lembaga' => $data['nama_lembaga'],
            'jumlah_pengurus_anggota' => max(0, (int) $data['jumlah_pengurus_anggota']),
            'keterangan' => $data['keterangan'] !== '' ? $data['keterangan'] : null,
        ])->rowCount() >= 0;
    }

    public function deleteLembaga(int $id): bool
    {
        return $this->query('DELETE FROM lembaga_organisasi WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }

    // =========================================================================
    // SARPRAS / INVENTARIS KANTOR
    // =========================================================================

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<int, array<string, mixed>>
     */
    public function getAllInventaris(array $scope, ?int $tahun = null, ?int $filterKelId = null): array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'scinv');
        $where = [$sc['sql']];
        $params = $sc['params'];

        if ($tahun !== null && $tahun >= 2000) {
            $where[] = 'ik.tahun_pendataan = :inv_tahun';
            $params['inv_tahun'] = $tahun;
        }
        if ($filterKelId !== null && $filterKelId > 0 && ($scope['level'] ?? '') === 'kecamatan') {
            $where[] = 'ik.kelurahan_id = :inv_kel';
            $params['inv_kel'] = $filterKelId;
        }

        $whereSql = implode(' AND ', $where);

        $sql = <<<SQL
            SELECT ik.*, k.nama_kelurahan
            FROM inventaris_kantor ik
            INNER JOIN kelurahan k ON k.id = ik.kelurahan_id
            WHERE {$whereSql}
            ORDER BY ik.tahun_pendataan DESC, k.nama_kelurahan ASC, ik.nama_barang ASC
        SQL;

        return $this->fetchAll($sql, $params);
    }

    /**
     * @param array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope
     * @return array<string, mixed>|null
     */
    public function findInventarisById(int $id, array $scope): ?array
    {
        $sc = WilayahModel::buildKelurahanScopeWhere($scope, 'k', 'scinv');

        $sql = <<<SQL
            SELECT ik.*, k.nama_kelurahan
            FROM inventaris_kantor ik
            INNER JOIN kelurahan k ON k.id = ik.kelurahan_id
            WHERE ik.id = :id AND {$sc['sql']}
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, array_merge(['id' => $id], $sc['params']));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createInventaris(array $data): int
    {
        $sql = <<<'SQL'
            INSERT INTO inventaris_kantor (
                kelurahan_id, nama_barang, jumlah_baik, jumlah_kurang_baik, jumlah_rusak, tahun_pendataan
            ) VALUES (
                :kelurahan_id, :nama_barang, :jumlah_baik, :jumlah_kurang_baik, :jumlah_rusak, :tahun_pendataan
            )
        SQL;

        $this->query($sql, [
            'kelurahan_id' => (int) $data['kelurahan_id'],
            'nama_barang' => $data['nama_barang'],
            'jumlah_baik' => max(0, (int) $data['jumlah_baik']),
            'jumlah_kurang_baik' => max(0, (int) $data['jumlah_kurang_baik']),
            'jumlah_rusak' => max(0, (int) $data['jumlah_rusak']),
            'tahun_pendataan' => (int) $data['tahun_pendataan'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateInventaris(int $id, array $data): bool
    {
        $sql = <<<'SQL'
            UPDATE inventaris_kantor SET
                nama_barang = :nama_barang,
                jumlah_baik = :jumlah_baik,
                jumlah_kurang_baik = :jumlah_kurang_baik,
                jumlah_rusak = :jumlah_rusak,
                tahun_pendataan = :tahun_pendataan
            WHERE id = :id
        SQL;

        return $this->query($sql, [
            'id' => $id,
            'nama_barang' => $data['nama_barang'],
            'jumlah_baik' => max(0, (int) $data['jumlah_baik']),
            'jumlah_kurang_baik' => max(0, (int) $data['jumlah_kurang_baik']),
            'jumlah_rusak' => max(0, (int) $data['jumlah_rusak']),
            'tahun_pendataan' => (int) $data['tahun_pendataan'],
        ])->rowCount() >= 0;
    }

    public function deleteInventaris(int $id): bool
    {
        return $this->query('DELETE FROM inventaris_kantor WHERE id = :id', ['id' => $id])->rowCount() > 0;
    }
}

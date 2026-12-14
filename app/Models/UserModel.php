<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class UserModel extends Model
{
    protected string $table = 'users';

    /**
     * Mencari user beserta informasi wilayah (kecamatan, kelurahan, RW, RT) berdasarkan username.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsername(string $username): ?array
    {
        $sql = <<<'SQL'
            SELECT
                u.id,
                u.nama_lengkap,
                u.username,
                u.password_hash,
                u.role,
                u.kelurahan_id,
                u.rw_id,
                u.rt_id,
                u.is_active,
                u.created_at,
                k.nama_kelurahan,
                kec.nama_kecamatan,
                rw.nomor_rw,
                rt.nomor_rt
            FROM users u
            LEFT JOIN kelurahan k ON k.id = u.kelurahan_id
            LEFT JOIN kecamatan kec ON kec.id = k.kecamatan_id
            LEFT JOIN rw ON rw.id = u.rw_id
            LEFT JOIN rt ON rt.id = u.rt_id
            WHERE u.username = :username
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, ['username' => $username]);
    }

    /**
     * Mencari user beserta informasi wilayah berdasarkan ID user.
     *
     * @return array<string, mixed>|null
     */
    public function findByIdWithWilayah(int $id): ?array
    {
        $sql = <<<'SQL'
            SELECT
                u.id,
                u.nama_lengkap,
                u.username,
                u.role,
                u.kelurahan_id,
                u.rw_id,
                u.rt_id,
                u.is_active,
                u.created_at,
                k.nama_kelurahan,
                kec.nama_kecamatan,
                rw.nomor_rw,
                rt.nomor_rt
            FROM users u
            LEFT JOIN kelurahan k ON k.id = u.kelurahan_id
            LEFT JOIN kecamatan kec ON kec.id = k.kecamatan_id
            LEFT JOIN rw ON rw.id = u.rw_id
            LEFT JOIN rt ON rt.id = u.rt_id
            WHERE u.id = :id
            LIMIT 1
        SQL;

        return $this->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Memverifikasi kredensial login username & password.
     *
     * @return array{success: bool, error: string|null, user: array<string, mixed>|null}
     */
    public function verifyCredentials(string $username, string $password): array
    {
        $user = $this->findByUsername($username);

        if ($user === null) {
            return [
                'success' => false,
                'error' => 'Username atau password tidak sesuai.',
                'user' => null,
            ];
        }

        if ((int) ($user['is_active'] ?? 0) !== 1) {
            return [
                'success' => false,
                'error' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator kecamatan.',
                'user' => null,
            ];
        }

        $hash = (string) ($user['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return [
                'success' => false,
                'error' => 'Username atau password tidak sesuai.',
                'user' => null,
            ];
        }

        unset($user['password_hash']);

        return [
            'success' => true,
            'error' => null,
            'user' => $user,
        ];
    }
}

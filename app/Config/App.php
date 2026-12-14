<?php

declare(strict_types=1);

namespace App\Config;

class App
{
    public const APP_NAME = 'SIMKEL';
    public const APP_FULL_NAME = 'Sistem Informasi Potensi Wilayah & Pelayanan Kelurahan';
    public const APP_REGION = 'Kecamatan Banjarmasin Selatan';
    public const APP_VERSION = '1.0.0';
    public const TIMEZONE = 'Asia/Makassar';

    public const ROLE_ADMIN_KECAMATAN = 'admin_kecamatan';
    public const ROLE_OPERATOR_KELURAHAN = 'operator_kelurahan';
    public const ROLE_KETUA_RW = 'ketua_rw';
    public const ROLE_KETUA_RT = 'ketua_rt';

    public const ALL_ROLES = [
        self::ROLE_ADMIN_KECAMATAN,
        self::ROLE_OPERATOR_KELURAHAN,
        self::ROLE_KETUA_RW,
        self::ROLE_KETUA_RT,
    ];

    /**
     * Inisialisasi timezone dan session PHP yang aman.
     */
    public static function init(): void
    {
        date_default_timezone_set(self::TIMEZONE);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');

            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }
    }

    /**
     * Menghitung base URL path secara aman (menghindari bug dirname '\' di Windows).
     */
    public static function basePath(): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($scriptName === '') {
            return '';
        }

        $dir = str_replace('\\', '/', dirname($scriptName));
        $dir = rtrim($dir, '/');

        if ($dir === '' || $dir === '.') {
            return '';
        }

        return $dir;
    }

    /**
     * Membangun URL aplikasi relatif terhadap basePath.
     */
    public static function url(string $path = ''): string
    {
        $base = self::basePath();
        $cleanPath = ltrim($path, '/');

        if ($cleanPath === '') {
            return $base !== '' ? $base : '/';
        }

        return $base . '/' . $cleanPath;
    }

    /**
     * Membangun URL asset publik di bawah folder /assets.
     */
    public static function asset(string $path): string
    {
        return self::url('assets/' . ltrim($path, '/'));
    }

    /**
     * Mengubah kode role menjadi label yang mudah dibaca.
     */
    public static function roleLabel(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN_KECAMATAN => 'Admin Kecamatan',
            self::ROLE_OPERATOR_KELURAHAN => 'Operator Kelurahan',
            self::ROLE_KETUA_RW => 'Ketua RW',
            self::ROLE_KETUA_RT => 'Ketua RT',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    /**
     * Kelas badge Bootstrap 5 berdasarkan role.
     */
    public static function roleBadgeClass(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN_KECAMATAN => 'text-bg-primary',
            self::ROLE_OPERATOR_KELURAHAN => 'text-bg-success',
            self::ROLE_KETUA_RW => 'text-bg-info',
            self::ROLE_KETUA_RT => 'text-bg-warning',
            default => 'text-bg-secondary',
        };
    }

    /**
     * Escape output HTML untuk mencegah XSS.
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

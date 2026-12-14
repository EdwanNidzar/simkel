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

    private static bool $envLoaded = false;

    /**
     * Memuat variabel lingkungan dari file .env di root proyek bila tersedia.
     */
    public static function loadEnv(?string $envPath = null): void
    {
        if ($envPath === null && self::$envLoaded) {
            return;
        }

        $targetPath = $envPath ?? (dirname(__DIR__, 2) . '/.env');
        if ($envPath === null) {
            self::$envLoaded = true;
        }

        if (!is_file($targetPath) || !is_readable($targetPath)) {
            return;
        }

        $lines = file($targetPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            if ($key === '') {
                continue;
            }

            $value = trim(substr($trimmed, $eqPos + 1));
            $len = strlen($value);
            if ($len >= 2) {
                $first = $value[0];
                $last = $value[$len - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }

    /**
     * Mengambil nilai environment variable dengan fallback default.
     */
    public static function env(string $key, ?string $default = null): ?string
    {
        self::loadEnv();

        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }

        $val = getenv($key);
        if ($val !== false) {
            return (string) $val;
        }

        return $default;
    }

    /**
     * Inisialisasi env, error display produksi, timezone, dan session PHP yang aman.
     */
    public static function init(): void
    {
        self::loadEnv();
        date_default_timezone_set(self::TIMEZONE);

        $debugFlag = strtolower((string) (self::env('APP_DEBUG', 'true') ?? 'true'));
        if ($debugFlag === 'false' || $debugFlag === '0') {
            ini_set('display_errors', '0');
            error_reporting(E_ALL & ~E_DEPRECATED);
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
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
     * Menghitung base URL path secara aman (tahan Windows dirname '\' dan internal rewrite root .htaccess).
     */
    public static function basePath(): string
    {
        $override = self::env('APP_BASE_PATH');
        if ($override !== null) {
            return rtrim($override, '/');
        }

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($scriptName === '') {
            return '';
        }

        $dir = str_replace('\\', '/', dirname($scriptName));
        $dir = rtrim($dir, '/');

        if ($dir === '' || $dir === '.') {
            return '';
        }

        if (str_ends_with($dir, '/public')) {
            $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            $reqPath = is_string($reqPath) ? $reqPath : '/';
            if ($reqPath !== $dir && !str_starts_with($reqPath, $dir . '/')) {
                $dir = substr($dir, 0, -strlen('/public'));
                $dir = rtrim($dir, '/');
            }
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

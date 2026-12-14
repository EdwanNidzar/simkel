<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\App;

class AuthMiddleware
{
    public const SESSION_KEY = 'simkel_auth_user';
    private const INTENDED_URL_KEY = '_intended_url';
    private const FLASH_KEY = '_simkel_flash';

    /**
     * Menyimpan data user terautentikasi ke session dan regenerasi ID session.
     *
     * @param array<string, mixed> $user
     */
    public static function loginUser(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_KEY] = [
            'id' => (int) ($user['id'] ?? 0),
            'nama_lengkap' => (string) ($user['nama_lengkap'] ?? ''),
            'username' => (string) ($user['username'] ?? ''),
            'role' => (string) ($user['role'] ?? ''),
            'kelurahan_id' => isset($user['kelurahan_id']) ? (int) $user['kelurahan_id'] : null,
            'rw_id' => isset($user['rw_id']) ? (int) $user['rw_id'] : null,
            'rt_id' => isset($user['rt_id']) ? (int) $user['rt_id'] : null,
            'nama_kecamatan' => $user['nama_kecamatan'] ?? 'Banjarmasin Selatan',
            'nama_kelurahan' => $user['nama_kelurahan'] ?? null,
            'nomor_rw' => $user['nomor_rw'] ?? null,
            'nomor_rt' => $user['nomor_rt'] ?? null,
            'login_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Menghapus session autentikasi user (logout).
     */
    public static function logoutUser(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Mengecek apakah user sudah login dan memiliki role valid.
     */
    public static function check(): bool
    {
        $user = $_SESSION[self::SESSION_KEY] ?? null;

        return is_array($user)
            && !empty($user['id'])
            && !empty($user['role'])
            && in_array($user['role'], App::ALL_ROLES, true);
    }

    /**
     * Mengembalikan data user yang sedang login, atau null jika belum login.
     *
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Mengembalikan role user aktif.
     */
    public static function role(): ?string
    {
        $user = self::user();

        return $user !== null ? (string) $user['role'] : null;
    }

    /**
     * Mengecek apakah role user aktif termasuk dalam daftar role yang diizinkan.
     *
     * @param string|array<int, string> $roles
     */
    public static function hasRole(string|array $roles): bool
    {
        $currentRole = self::role();
        if ($currentRole === null) {
            return false;
        }

        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array($currentRole, $allowed, true);
    }

    /**
     * Mengembalikan batas wilayah (RBAC scope) user aktif.
     *
     * @return array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null}
     */
    public static function scope(): array
    {
        $user = self::user();
        if ($user === null) {
            return [
                'level' => 'guest',
                'kelurahan_id' => null,
                'rw_id' => null,
                'rt_id' => null,
            ];
        }

        return match ($user['role']) {
            App::ROLE_ADMIN_KECAMATAN => [
                'level' => 'kecamatan',
                'kelurahan_id' => null,
                'rw_id' => null,
                'rt_id' => null,
            ],
            App::ROLE_OPERATOR_KELURAHAN => [
                'level' => 'kelurahan',
                'kelurahan_id' => $user['kelurahan_id'],
                'rw_id' => null,
                'rt_id' => null,
            ],
            App::ROLE_KETUA_RW => [
                'level' => 'rw',
                'kelurahan_id' => $user['kelurahan_id'],
                'rw_id' => $user['rw_id'],
                'rt_id' => null,
            ],
            App::ROLE_KETUA_RT => [
                'level' => 'rt',
                'kelurahan_id' => $user['kelurahan_id'],
                'rw_id' => $user['rw_id'],
                'rt_id' => $user['rt_id'],
            ],
            default => [
                'level' => 'none',
                'kelurahan_id' => null,
                'rw_id' => null,
                'rt_id' => null,
            ],
        };
    }

    /**
     * Memverifikasi apakah user aktif berhak mengakses data pada wilayah tertentu.
     */
    public static function canAccessScope(?int $kelurahanId = null, ?int $rwId = null, ?int $rtId = null): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }

        return match ($user['role']) {
            App::ROLE_ADMIN_KECAMATAN => true,
            App::ROLE_OPERATOR_KELURAHAN => $user['kelurahan_id'] !== null
                && ($kelurahanId === null || (int) $user['kelurahan_id'] === $kelurahanId),
            App::ROLE_KETUA_RW => $user['rw_id'] !== null
                && ($kelurahanId === null || (int) $user['kelurahan_id'] === $kelurahanId)
                && ($rwId === null || (int) $user['rw_id'] === $rwId),
            App::ROLE_KETUA_RT => $user['rt_id'] !== null
                && ($kelurahanId === null || (int) $user['kelurahan_id'] === $kelurahanId)
                && ($rwId === null || (int) $user['rw_id'] === $rwId)
                && ($rtId === null || (int) $user['rt_id'] === $rtId),
            default => false,
        };
    }

    /**
     * Label wilayah kerja user aktif untuk ditampilkan pada UI.
     *
     * @param array<string, mixed>|null $user
     */
    public static function territoryLabel(?array $user = null): string
    {
        $target = $user ?? self::user();
        if ($target === null) {
            return App::APP_REGION;
        }

        $kel = !empty($target['nama_kelurahan']) ? 'Kel. ' . $target['nama_kelurahan'] : 'Kelurahan';
        $rw = !empty($target['nomor_rw']) ? 'RW ' . $target['nomor_rw'] : 'RW';
        $rt = !empty($target['nomor_rt']) ? 'RT ' . $target['nomor_rt'] : 'RT';

        return match ($target['role'] ?? '') {
            App::ROLE_ADMIN_KECAMATAN => 'Kecamatan ' . ($target['nama_kecamatan'] ?? 'Banjarmasin Selatan'),
            App::ROLE_OPERATOR_KELURAHAN => $kel,
            App::ROLE_KETUA_RW => "{$rw} • {$kel}",
            App::ROLE_KETUA_RT => "{$rt} / {$rw} • {$kel}",
            default => App::APP_REGION,
        };
    }

    /**
     * Middleware untuk route yang mewajibkan login.
     */
    public static function auth(): callable
    {
        return static function (): bool {
            if (self::check()) {
                return true;
            }

            self::redirectToLogin();
            return false;
        };
    }

    /**
     * Middleware untuk route tamu (login page) agar user yang sudah login diarahkan ke dashboard.
     */
    public static function guest(): callable
    {
        return static function (): bool {
            if (!self::check()) {
                return true;
            }

            if (!headers_sent()) {
                header('Location: ' . App::url('/dashboard'));
            }
            exit;
        };
    }

    /**
     * Middleware RBAC berdasarkan daftar role yang diizinkan.
     *
     * @param array<int, string> $allowedRoles
     */
    public static function roles(array $allowedRoles): callable
    {
        return static function () use ($allowedRoles): bool {
            if (!self::check()) {
                self::redirectToLogin();
                return false;
            }

            if (self::hasRole($allowedRoles)) {
                return true;
            }

            self::renderForbidden($allowedRoles);
            return false;
        };
    }

    /**
     * Imperative guard untuk dipanggil langsung di dalam controller bila diperlukan.
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            self::redirectToLogin();
        }
    }

    /**
     * Imperative role guard untuk dipanggil langsung di dalam controller.
     *
     * @param array<int, string> $allowedRoles
     */
    public static function requireRoles(array $allowedRoles): void
    {
        self::requireAuth();

        if (!self::hasRole($allowedRoles)) {
            self::renderForbidden($allowedRoles);
            exit;
        }
    }

    /**
     * Mengambil dan menghapus intended URL internal jika ada.
     */
    public static function consumeIntendedUrl(): ?string
    {
        $url = $_SESSION[self::INTENDED_URL_KEY] ?? null;
        unset($_SESSION[self::INTENDED_URL_KEY]);

        if (!is_string($url) || $url === '' || !str_starts_with($url, '/')) {
            return null;
        }

        if (str_starts_with($url, '//') || str_contains($url, '://')) {
            return null;
        }

        return $url;
    }

    private static function redirectToLogin(): void
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (is_string($requestUri) && $requestUri !== '') {
            $normalized = (new Router())->normalizePath($requestUri);
            if ($normalized !== '/login' && $normalized !== '/logout') {
                $_SESSION[self::INTENDED_URL_KEY] = $normalized;
            }
        }

        $_SESSION[self::FLASH_KEY] = [
            'type' => 'warning',
            'message' => 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.',
        ];

        if (!headers_sent()) {
            header('Location: ' . App::url('/login'));
        }
        exit;
    }

    /**
     * @param array<int, string> $allowedRoles
     */
    private static function renderForbidden(array $allowedRoles): void
    {
        if (!headers_sent()) {
            http_response_code(403);
        }

        $forbiddenView = dirname(__DIR__) . '/Views/errors/403.php';
        if (is_file($forbiddenView)) {
            $pageTitle = '403 - Akses Ditolak';
            $authUser = self::user();
            require $forbiddenView;
            return;
        }

        echo '403 - Anda tidak memiliki hak akses ke halaman ini.';
    }
}

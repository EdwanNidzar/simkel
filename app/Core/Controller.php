<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\App;
use RuntimeException;

abstract class Controller
{
    private const FLASH_KEY = '_simkel_flash';
    private const OLD_INPUT_KEY = '_simkel_old_input';
    private const CSRF_KEY = '_simkel_csrf_token';

    /**
     * Merender file view dengan atau tanpa layout utama (header, sidebar, footer).
     *
     * @param array<string, mixed> $data
     */
    protected function view(string $view, array $data = [], bool $useLayout = true): void
    {
        $viewsDir = dirname(__DIR__) . '/Views/';
        $viewPath = $viewsDir . ltrim($view, '/') . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException("View '{$view}' tidak ditemukan di {$viewPath}.");
        }

        $defaults = [
            'pageTitle' => App::APP_NAME . ' - ' . App::APP_REGION,
            'authUser' => AuthMiddleware::user(),
            'currentPath' => $this->currentPath(),
            'csrfToken' => $this->csrfToken(),
            'flash' => $this->getFlash(),
            'oldInput' => $this->consumeOldInput(),
        ];

        $viewData = array_merge($defaults, $data);
        extract($viewData, EXTR_SKIP);

        if ($useLayout) {
            require $viewsDir . 'layouts/header.php';
            require $viewsDir . 'layouts/sidebar.php';
            require $viewPath;
            require $viewsDir . 'layouts/footer.php';
            return;
        }

        require $viewPath;
    }

    /**
     * Redirect ke path internal dengan opsi flash message.
     */
    protected function redirect(string $path, ?string $flashType = null, ?string $flashMessage = null): never
    {
        if ($flashType !== null && $flashMessage !== null) {
            $this->setFlash($flashType, $flashMessage);
        }

        $targetUrl = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : App::url($path);

        header('Location: ' . $targetUrl);
        exit;
    }

    /**
     * Mengirim response JSON.
     *
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $statusCode = 200): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Menyimpan flash message pada session.
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * Mengambil dan menghapus flash message dari session.
     *
     * @return array{type: string, message: string}|null
     */
    protected function getFlash(): ?array
    {
        if (!isset($_SESSION[self::FLASH_KEY]) || !is_array($_SESSION[self::FLASH_KEY])) {
            return null;
        }

        $flash = $_SESSION[self::FLASH_KEY];
        unset($_SESSION[self::FLASH_KEY]);

        return $flash;
    }

    /**
     * Menyimpan input lama form pada session untuk redirect setelah validasi gagal.
     *
     * @param array<string, mixed> $data
     */
    protected function setOldInput(array $data): void
    {
        $_SESSION[self::OLD_INPUT_KEY] = $data;
    }

    /**
     * Mengambil dan menghapus input lama form dari session.
     *
     * @return array<string, mixed>
     */
    protected function consumeOldInput(): array
    {
        if (!isset($_SESSION[self::OLD_INPUT_KEY]) || !is_array($_SESSION[self::OLD_INPUT_KEY])) {
            return [];
        }

        $old = $_SESSION[self::OLD_INPUT_KEY];
        unset($_SESSION[self::OLD_INPUT_KEY]);

        return $old;
    }

    /**
     * Menghasilkan atau mengambil token CSRF aktif dalam session.
     */
    protected function csrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY]) || !is_string($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_KEY];
    }

    /**
     * Memverifikasi token CSRF menggunakan hash_equals.
     */
    protected function verifyCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION[self::CSRF_KEY] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    /**
     * Mengambil nilai input dari POST atau GET.
     */
    protected function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_POST)) {
            return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
        }

        if (array_key_exists($key, $_GET)) {
            return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
        }

        return $default;
    }

    /**
     * Mengecek apakah request saat ini menggunakan metode POST.
     */
    protected function isPost(): bool
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function currentPath(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        return (new Router())->normalizePath($uri);
    }
}

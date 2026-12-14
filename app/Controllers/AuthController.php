<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\App;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\UserModel;
use PDOException;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('auth/login', [
            'pageTitle' => 'Masuk - ' . App::APP_NAME . ' ' . App::APP_REGION,
        ], false);
    }

    public function login(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/login');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/login', 'danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        }

        $username = (string) $this->input('username', '');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $this->setOldInput(['username' => $username]);
            $this->redirect('/login', 'warning', 'Username dan password wajib diisi.');
        }

        try {
            $userModel = new UserModel();
            $result = $userModel->verifyCredentials($username, $password);
        } catch (PDOException) {
            $this->setOldInput(['username' => $username]);
            $this->redirect(
                '/login',
                'danger',
                'Gagal terhubung ke database simkel_banjarmasin. Pastikan MySQL aktif serta schema & seeder sudah diimpor.'
            );
        }

        if (!$result['success'] || $result['user'] === null) {
            $this->setOldInput(['username' => $username]);
            $this->redirect('/login', 'danger', $result['error'] ?? 'Login gagal.');
        }

        AuthMiddleware::loginUser($result['user']);

        $intendedUrl = AuthMiddleware::consumeIntendedUrl();
        $target = $intendedUrl ?? '/dashboard';

        $nama = (string) ($result['user']['nama_lengkap'] ?? $username);
        $this->redirect($target, 'success', 'Selamat datang, ' . $nama . '.');
    }

    public function logout(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/dashboard');
        }

        $token = $this->input('_csrf_token');
        if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
            $this->redirect('/dashboard', 'danger', 'Token keamanan logout tidak valid.');
        }

        AuthMiddleware::logoutUser();
        App::init();
        $this->redirect('/login', 'success', 'Anda telah berhasil keluar dari sistem.');
    }
}

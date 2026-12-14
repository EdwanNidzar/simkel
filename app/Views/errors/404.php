<?php

use App\Config\App;

/** @var string|null $requestedPath */
/** @var array<string, mixed>|null $authUser */
$homeUrl = !empty($authUser) ? App::url('/dashboard') : App::url('/login');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Halaman Tidak Ditemukan | <?= App::e(App::APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                <div class="text-warning mb-3">
                    <i class="bi bi-signpost-split" style="font-size: 3.5rem;"></i>
                </div>
                <h1 class="h3 fw-bold mb-2">404 &mdash; Halaman Tidak Ditemukan</h1>
                <p class="text-muted small mb-3">
                    Route <code><?= App::e($requestedPath ?? '/') ?></code> tidak terdaftar pada sistem <?= App::e(App::APP_NAME) ?>.
                </p>
                <div>
                    <a href="<?= App::e($homeUrl) ?>" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-house-door me-1"></i>Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

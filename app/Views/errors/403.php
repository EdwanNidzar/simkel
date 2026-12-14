<?php

use App\Config\App;

/** @var array<string, mixed>|null $authUser */
$roleLabel = !empty($authUser['role']) ? App::roleLabel((string) $authUser['role']) : 'Tamu';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 - Akses Ditolak | <?= App::e(App::APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                <div class="text-danger mb-3">
                    <i class="bi bi-shield-x" style="font-size: 3.5rem;"></i>
                </div>
                <h1 class="h3 fw-bold mb-2">403 &mdash; Akses Ditolak</h1>
                <p class="text-muted small mb-3">
                    Maaf, role <strong><?= App::e($roleLabel) ?></strong> tidak memiliki izin untuk mengakses halaman ini.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="<?= App::e(App::url('/dashboard')) ?>" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-speedometer2 me-1"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

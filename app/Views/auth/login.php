<?php

use App\Config\App;

/** @var string $pageTitle */
/** @var string $csrfToken */
/** @var array{type: string, message: string}|null $flash */
/** @var array<string, mixed> $oldInput */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= App::e($pageTitle ?? ('Masuk - ' . App::APP_NAME)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= App::e(App::asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body d-flex align-items-center min-vh-100 py-4">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5 col-xl-4">
            <div class="card border-0 shadow-lg auth-card overflow-hidden">
                <div class="auth-header text-white text-center px-4 py-4">
                    <div class="auth-logo mx-auto mb-3">
                        <i class="bi bi-building-check fs-2"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-1"><?= App::e(App::APP_NAME) ?></h1>
                    <p class="small text-white-50 mb-0"><?= App::e(App::APP_FULL_NAME) ?></p>
                    <span class="badge bg-light text-primary-emphasis mt-2 fw-semibold">
                        <i class="bi bi-geo-alt-fill me-1"></i><?= App::e(App::APP_REGION) ?>
                    </span>
                </div>

                <div class="card-body p-4">
                    <?php if (!empty($flash) && is_array($flash)): ?>
                        <div class="alert alert-<?= App::e($flash['type'] ?? 'info') ?> alert-dismissible fade show small" role="alert">
                            <i class="bi bi-info-circle me-1"></i>
                            <?= App::e($flash['message'] ?? '') ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= App::e(App::url('/login')) ?>" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken ?? '') ?>">

                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold small text-secondary">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-person text-secondary"></i>
                                </span>
                                <input
                                    type="text"
                                    class="form-control border-start-0"
                                    id="username"
                                    name="username"
                                    value="<?= App::e((string) ($oldInput['username'] ?? '')) ?>"
                                    placeholder="Masukkan username"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold small text-secondary">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="bi bi-lock text-secondary"></i>
                                </span>
                                <input
                                    type="password"
                                    class="form-control border-start-0 border-end-0"
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary border-start-0 toggle-password"
                                    data-target="password"
                                    aria-label="Tampilkan atau sembunyikan password"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                        </button>
                    </form>

                    <hr class="my-4">

                    <div class="small text-muted">
                        <div class="fw-semibold text-dark mb-2">
                            <i class="bi bi-shield-lock me-1 text-primary"></i>Hak Akses RBAC Tersedia:
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge rounded-pill text-bg-primary">Admin Kecamatan</span>
                            <span class="badge rounded-pill text-bg-success">Operator Kelurahan</span>
                            <span class="badge rounded-pill text-bg-info">Ketua RW</span>
                            <span class="badge rounded-pill text-bg-warning">Ketua RT</span>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light text-center py-2 px-3 small text-muted border-top">
                    Perwali Banjarmasin No. 85 Tahun 2025 &bull; <?= App::e(App::APP_NAME) ?> v<?= App::e(App::APP_VERSION) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= App::e(App::asset('js/app.js')) ?>"></script>
</body>
</html>

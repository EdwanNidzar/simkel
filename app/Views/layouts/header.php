<?php

use App\Config\App;
use App\Core\AuthMiddleware;

/** @var string $pageTitle */
/** @var array<string, mixed>|null $authUser */
/** @var string $csrfToken */

$userName = (string) ($authUser['nama_lengkap'] ?? 'Pengguna');
$userRole = (string) ($authUser['role'] ?? '');
$roleLabel = App::roleLabel($userRole);
$roleBadge = App::roleBadgeClass($userRole);
$territoryText = AuthMiddleware::territoryLabel($authUser);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= App::e($pageTitle ?? (App::APP_NAME . ' - ' . App::APP_REGION)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= App::e(App::asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body class="app-body">
<header class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top app-topbar px-3">
    <div class="d-flex align-items-center gap-2">
        <button
            class="btn btn-outline-secondary btn-sm d-lg-none"
            type="button"
            id="sidebarToggleBtn"
            aria-label="Toggle Menu Navigasi"
        >
            <i class="bi bi-list fs-5"></i>
        </button>

        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary mb-0" href="<?= App::e(App::url('/dashboard')) ?>">
            <span class="brand-icon d-inline-flex align-items-center justify-content-center rounded">
                <i class="bi bi-building-check"></i>
            </span>
            <span class="d-none d-sm-inline"><?= App::e(App::APP_NAME) ?></span>
            <span class="badge bg-primary-subtle text-primary-emphasis fw-normal d-none d-md-inline">
                <?= App::e(App::APP_REGION) ?>
            </span>
        </a>
    </div>

    <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
        <div class="d-none d-md-flex align-items-center small text-secondary bg-light border rounded-pill px-3 py-1">
            <i class="bi bi-geo-alt-fill text-primary me-1"></i>
            <span><?= App::e($territoryText) ?></span>
        </div>

        <div class="dropdown">
            <button
                class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2 px-md-3"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >
                <span class="avatar-circle bg-primary text-white fw-bold small">
                    <?= App::e(mb_strtoupper(mb_substr($userName, 0, 1))) ?>
                </span>
                <span class="text-start d-none d-sm-block lh-sm">
                    <span class="d-block small fw-semibold text-dark"><?= App::e($userName) ?></span>
                    <span class="d-block text-muted" style="font-size: 0.72rem;"><?= App::e($roleLabel) ?></span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small"><?= App::e($userName) ?></div>
                    <div class="small text-muted mb-1">@<?= App::e((string) ($authUser['username'] ?? '')) ?></div>
                    <span class="badge <?= App::e($roleBadge) ?>"><?= App::e($roleLabel) ?></span>
                </li>
                <li class="px-3 py-2 small text-muted border-bottom">
                    <i class="bi bi-geo-alt me-1"></i><?= App::e($territoryText) ?>
                </li>
                <li>
                    <form method="post" action="<?= App::e(App::url('/logout')) ?>" class="m-0">
                        <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken ?? '') ?>">
                        <button type="submit" class="dropdown-item text-danger fw-medium">
                            <i class="bi bi-box-arrow-right me-2"></i>Keluar (Logout)
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<div class="app-shell d-flex">

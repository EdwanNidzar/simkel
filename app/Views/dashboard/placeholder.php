<?php

use App\Config\App;

/** @var string $moduleName */
/** @var string $moduleDescription */
/** @var array<string, string> $routeParams */
/** @var array{level: string, kelurahan_id: int|null, rw_id: int|null, rt_id: int|null} $scope */
/** @var string $territoryLabel */
/** @var array<string, mixed>|null $authUser */

$activeRole = (string) ($authUser['role'] ?? '');
?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-md-5 text-center">
        <div class="mb-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 64px; height: 64px;">
                <i class="bi bi-layers fs-2"></i>
            </span>
        </div>

        <span class="badge bg-success-subtle text-success-emphasis mb-2 px-3 py-2">
            <i class="bi bi-shield-check me-1"></i>Verifikasi Routing &amp; RBAC Berhasil
        </span>

        <h2 class="h4 fw-bold mb-2"><?= App::e($moduleName) ?></h2>
        <p class="text-muted mx-auto mb-4" style="max-width: 600px;">
            <?= App::e($moduleDescription) ?>
        </p>

        <div class="d-inline-block text-start bg-light border rounded p-3 mb-4 small">
            <div><strong>Role Aktif:</strong> <?= App::e(App::roleLabel($activeRole)) ?></div>
            <div><strong>Scope Wilayah:</strong> <?= App::e($territoryLabel) ?> (level: <code><?= App::e($scope['level']) ?></code>)</div>
            <?php if (!empty($routeParams)): ?>
                <div>
                    <strong>Parameter Route Dinamis:</strong>
                    <code><?= App::e(json_encode($routeParams, JSON_UNESCAPED_UNICODE) ?: '{}') ?></code>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <a href="<?= App::e(App::url('/dashboard')) ?>" class="btn btn-primary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

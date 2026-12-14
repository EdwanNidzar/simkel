<?php

use App\Config\App;
use App\Core\AuthMiddleware;

/** @var array<string, mixed>|null $authUser */
/** @var string $currentPath */
/** @var string $csrfToken */
/** @var array{type: string, message: string}|null $flash */

$activeRole = (string) ($authUser['role'] ?? '');
$territoryText = AuthMiddleware::territoryLabel($authUser);

$menuSections = [
    [
        'heading' => 'Utama',
        'items' => [
            [
                'label' => 'Dashboard',
                'path' => '/dashboard',
                'icon' => 'bi-speedometer2',
                'roles' => App::ALL_ROLES,
            ],
        ],
    ],
    [
        'heading' => 'Kependudukan & Sosial',
        'items' => [
            [
                'label' => 'KK & Penduduk',
                'path' => '/penduduk',
                'icon' => 'bi-people-fill',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Statistik Demografi',
                'path' => '/penduduk/statistik',
                'icon' => 'bi-pie-chart-fill',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Mutasi Penduduk',
                'path' => '/mutasi',
                'icon' => 'bi-arrow-left-right',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Warga Miskin',
                'path' => '/penduduk/warga-miskin',
                'icon' => 'bi-heart-pulse',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Retribusi Sampah',
                'path' => '/penduduk/retribusi-sampah',
                'icon' => 'bi-recycle',
                'roles' => App::ALL_ROLES,
            ],
        ],
    ],
    [
        'heading' => 'Pelayanan & Aparatur',
        'items' => [
            [
                'label' => 'Pelayanan Surat',
                'path' => '/pelayanan',
                'icon' => 'bi-file-earmark-text',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
            [
                'label' => 'Data Aparat (ASN/PTT)',
                'path' => '/pegawai',
                'icon' => 'bi-person-badge',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
            [
                'label' => 'Rekap Kehadiran',
                'path' => '/pegawai/absensi',
                'icon' => 'bi-calendar2-check',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
            [
                'label' => 'Kegiatan Kelurahan',
                'path' => '/kegiatan',
                'icon' => 'bi-calendar-event',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
        ],
    ],
    [
        'heading' => 'Potensi Wilayah',
        'items' => [
            [
                'label' => 'Fasilitas Wilayah',
                'path' => '/potensi/fasilitas',
                'icon' => 'bi-hospital',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'UMKM & Industri',
                'path' => '/potensi/umkm',
                'icon' => 'bi-shop',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Kelembagaan & Parpol',
                'path' => '/potensi/lembaga',
                'icon' => 'bi-diagram-3',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
            [
                'label' => 'Sarpras Kantor',
                'path' => '/potensi/sarpras',
                'icon' => 'bi-box-seam',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
        ],
    ],
    [
        'heading' => 'Pelaporan Perwali 85/2025',
        'items' => [
            [
                'label' => 'Blangko Laporan RT',
                'path' => '/laporan/blangko-rt',
                'icon' => 'bi-journal-richtext',
                'roles' => App::ALL_ROLES,
            ],
            [
                'label' => 'Status Setoran Laporan',
                'path' => '/laporan/status-setoran',
                'icon' => 'bi-clipboard-check',
                'roles' => [App::ROLE_KETUA_RW, App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
            [
                'label' => 'Rekapitulasi Kelurahan',
                'path' => '/laporan/rekap-kelurahan',
                'icon' => 'bi-bar-chart-line',
                'roles' => [App::ROLE_OPERATOR_KELURAHAN, App::ROLE_ADMIN_KECAMATAN],
            ],
        ],
    ],
];
?>
<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>

<aside class="app-sidebar d-flex flex-column text-white" id="appSidebar">
    <div class="p-3 border-bottom border-white border-opacity-10">
        <div class="small text-uppercase text-white-50 fw-semibold mb-1" style="font-size: 0.7rem;">
            Lingkup Kerja Aktif
        </div>
        <div class="fw-semibold small text-white mb-2">
            <i class="bi bi-geo-alt me-1 text-info"></i><?= App::e($territoryText) ?>
        </div>
        <span class="badge <?= App::e(App::roleBadgeClass($activeRole)) ?>">
            <?= App::e(App::roleLabel($activeRole)) ?>
        </span>
    </div>

    <nav class="flex-grow-1 overflow-y-auto p-2">
        <?php foreach ($menuSections as $section): ?>
            <?php
            $visibleItems = array_filter(
                $section['items'],
                static fn(array $item): bool => in_array($activeRole, $item['roles'], true)
            );
            if ($visibleItems === []) {
                continue;
            }
            ?>
            <div class="sidebar-heading px-2 pt-3 pb-1 text-uppercase text-white-50 fw-semibold">
                <?= App::e($section['heading']) ?>
            </div>
            <ul class="nav nav-pills flex-column gap-1 mb-1">
                <?php foreach ($visibleItems as $item): ?>
                    <?php
                    $itemPath = $item['path'];
                    $isActive = $currentPath === $itemPath;
                    if (!$isActive && $itemPath === '/penduduk') {
                        $isActive = $currentPath === '/penduduk/tambah'
                            || str_starts_with($currentPath, '/penduduk/kk/')
                            || (bool) preg_match('#^/penduduk/\d+(/edit)?$#', $currentPath);
                    } elseif (!$isActive && $itemPath !== '/dashboard') {
                        $isActive = str_starts_with($currentPath, $itemPath . '/');
                    }
                    ?>
                    <li class="nav-item">
                        <a
                            href="<?= App::e(App::url($itemPath)) ?>"
                            class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $isActive ? 'active' : '' ?>"
                        >
                            <i class="bi <?= App::e($item['icon']) ?>"></i>
                            <span><?= App::e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>

    <div class="p-3 border-top border-white border-opacity-10">
        <form method="post" action="<?= App::e(App::url('/logout')) ?>" class="m-0">
            <input type="hidden" name="_csrf_token" value="<?= App::e($csrfToken ?? '') ?>">
            <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar Sistem</span>
            </button>
        </form>
    </div>
</aside>

<main class="app-main flex-grow-1 d-flex flex-column">
    <div class="container-fluid p-3 p-md-4 flex-grow-1">
        <?php if (!empty($flash) && is_array($flash)): ?>
            <div class="alert alert-<?= App::e($flash['type'] ?? 'info') ?> alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <?= App::e($flash['message'] ?? '') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

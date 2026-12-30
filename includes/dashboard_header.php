<?php
/**
 * Header templat dashboard dengan tampilan berbeda antara Calon Siswa dan Admin/Panitia.
 */
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$flash = get_flash();
$isAdmin = ($user['role'] ?? '') === 'admin';
$bodyThemeClass = $isAdmin ? 'theme-admin' : 'theme-siswa';

$menuItems = $isAdmin
    ? [
        ['file' => 'dashboard.php',  'path' => 'admin/dashboard.php',  'icon' => 'bi-speedometer2',      'label' => 'Dashboard'],
        ['file' => 'jurusan.php',    'path' => 'admin/jurusan.php',    'icon' => 'bi-diagram-3',         'label' => 'Jurusan & Kuota'],
        ['file' => 'siswa.php',      'path' => 'admin/siswa.php',      'icon' => 'bi-people',            'label' => 'Data Calon Siswa'],
        ['file' => 'verifikasi.php', 'path' => 'admin/verifikasi.php', 'icon' => 'bi-file-earmark-check','label' => 'Verifikasi Berkas'],
        ['file' => 'pertanyaan.php', 'path' => 'admin/pertanyaan.php', 'icon' => 'bi-chat-left-text',    'label' => 'Pertanyaan Seleksi'],
        ['file' => 'seleksi.php',    'path' => 'admin/seleksi.php',    'icon' => 'bi-award',             'label' => 'Kelola Seleksi'],
        ['file' => 'galeri.php',     'path' => 'admin/galeri.php',     'icon' => 'bi-images',            'label' => 'Galeri Sekolah'],
        ['file' => 'laporan.php',    'path' => 'admin/laporan.php',    'icon' => 'bi-printer',           'label' => 'Laporan & Cetak'],
        ['file' => 'pengaturan.php', 'path' => 'admin/pengaturan.php', 'icon' => 'bi-gear',              'label' => 'Pengaturan SPMB'],
    ]
    : [
        ['file' => 'dashboard.php',     'path' => 'siswa/dashboard.php',     'icon' => 'bi-house-door',      'label' => 'Dashboard'],
        ['file' => 'profil.php',        'path' => 'siswa/profil.php',        'icon' => 'bi-person',          'label' => 'Profil Saya'],
        ['file' => 'formulir.php',      'path' => 'siswa/formulir.php',      'icon' => 'bi-ui-checks',       'label' => 'Pendaftaran'],
        ['file' => 'dokumen.php',       'path' => 'siswa/dokumen.php',       'icon' => 'bi-cloud-upload',    'label' => 'Unggah Dokumen'],
        ['file' => 'tanya_jawab.php',   'path' => 'siswa/tanya_jawab.php',   'icon' => 'bi-chat-dots',       'label' => 'Tanya Jawab'],
        ['file' => 'cetak_kartu.php',   'path' => 'siswa/cetak_kartu.php',   'icon' => 'bi-card-heading',    'label' => 'Kartu Pendaftaran'],
        ['file' => 'hasil_seleksi.php', 'path' => 'siswa/hasil_seleksi.php', 'icon' => 'bi-megaphone',       'label' => 'Pengumuman'],
        ['file' => 'galeri.php',        'path' => 'siswa/galeri.php',        'icon' => 'bi-images',          'label' => 'Galeri Sekolah'],
    ];

$renderNav = static function (array $items): void {
    foreach ($items as $item) {
        $active = is_active_menu($item['file']);
        echo '<a class="nav-link d-flex align-items-center gap-2 ' . e($active) . '" href="' . e(url($item['path'])) . '">';
        echo '<i class="bi ' . e($item['icon']) . '"></i><span>' . e($item['label']) . '</span>';
        echo '</a>';
    }
};

$inisial = strtoupper(substr(trim((string) ($user['nama_lengkap'] ?? 'U')), 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/jpeg" href="<?= e(url('assets/img/logo-sekolah.jpg')) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyThemeClass) ?>">
<div class="container-fluid p-0">
    <div class="row g-0">
        <!-- Sidebar Desktop -->
        <aside class="col-lg-3 col-xl-2 d-none d-lg-flex flex-column p-3 sidebar-spmb no-print">
            <?php if (!$isAdmin): ?>
                <div class="sidebar-building-bg" aria-hidden="true"></div>
            <?php endif; ?>

            <div class="sidebar-inner-layer d-flex flex-column flex-grow-1">
                <?php if ($isAdmin): ?>
                    <div class="sidebar-brand-box mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="auth-brand-icon flex-shrink-0"><img src="<?= e(url('assets/img/logo-sekolah.jpg')) ?>" alt="Logo <?= e(SCHOOL_NAME) ?>" class="school-logo-img"></span>
                            <div>
                                <div class="fw-bold text-white lh-sm">PANEL PANITIA</div>
                                <small class="text-secondary">Administrator SPMB</small>
                            </div>
                        </div>
                    </div>
                    <div class="small text-uppercase text-secondary fw-semibold mb-2 px-2" style="font-size: 0.72rem;">Manajemen SPMB</div>
                <?php else: ?>
                    <div class="sidebar-brand-box mb-3">
                        <div class="school-crest"><img src="<?= e(url('assets/img/logo-sekolah.jpg')) ?>" alt="Logo <?= e(SCHOOL_NAME) ?>" class="school-logo-img"></div>
                        <div class="fw-bold lh-sm"><?= e(SCHOOL_NAME) ?></div>
                        <small class="text-white-50 d-block mt-1" style="font-size: 0.74rem;">Berprestasi, Berkarakter, Siap Kerja</small>
                    </div>
                <?php endif; ?>

                <nav class="nav flex-column flex-grow-1">
                    <?php $renderNav($menuItems); ?>
                </nav>

                <div class="pt-3 border-top border-white border-opacity-10 mt-3">
                    <a class="nav-link d-flex align-items-center gap-2 <?= $isAdmin ? 'text-danger' : 'sidebar-logout-link' ?>" href="<?= e(url('logout.php')) ?>">
                        <i class="bi bi-box-arrow-right"></i><span>Keluar</span>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Konten Utama -->
        <div class="col-lg-9 col-xl-10 d-flex flex-column min-vh-100 main-content-spmb">
            <header class="bg-white border-bottom px-3 px-md-4 py-3 d-flex justify-content-between align-items-center topbar-spmb no-print">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn <?= $isAdmin ? 'btn-outline-light' : 'btn-outline-primary' ?> btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark lh-sm">
                            <?= $isAdmin ? 'Panel Kendali Admin &mdash; ' . e($pageTitle) : 'SPMB ' . e(SCHOOL_NAME) ?>
                        </h5>
                        <div class="small text-muted" style="font-size: 0.78rem;">
                            <?= $isAdmin ? 'Mode Administrator Panitia Sekolah' : e($pageTitle) ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <?php if (!$isAdmin): ?>
                        <a href="<?= e(url('siswa/hasil_seleksi.php')) ?>" class="btn btn-light btn-sm rounded-circle position-relative" title="Pengumuman">
                            <i class="bi bi-bell"></i>
                        </a>
                    <?php endif; ?>
                    <div class="dropdown">
                        <button class="btn btn-sm d-flex align-items-center gap-2 <?= $isAdmin ? 'btn-outline-light' : 'btn-light border' ?> dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="badge rounded-circle <?= $isAdmin ? 'bg-info text-dark' : 'bg-primary' ?>"><?= e($inisial) ?></span>
                            <span class="d-none d-sm-inline fw-semibold"><?= e($user['nama_lengkap']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="dropdown-header small">
                                <?= e($user['email']) ?><br>
                                <span class="badge text-bg-<?= $isAdmin ? 'dark' : 'primary' ?> mt-1">
                                    <?= $isAdmin ? 'Admin / Panitia' : 'Calon Siswa' ?>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item small" href="<?= e(url($isAdmin ? 'admin/pengaturan.php' : 'siswa/profil.php')) ?>">
                                    <i class="bi bi-person-gear me-1"></i> <?= $isAdmin ? 'Pengaturan Akun' : 'Profil Saya' ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item small text-danger" href="<?= e(url('logout.php')) ?>">
                                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Offcanvas Sidebar Mobile -->
            <div class="offcanvas offcanvas-start sidebar-spmb text-white d-lg-none no-print" tabindex="-1" id="mobileSidebar">
                <?php if (!$isAdmin): ?>
                    <div class="sidebar-building-bg" aria-hidden="true"></div>
                <?php endif; ?>
                <div class="offcanvas-header border-bottom border-white border-opacity-25 sidebar-inner-layer">
                    <h5 class="offcanvas-title fw-bold"><?= $isAdmin ? 'Panel Panitia SPMB' : e(SCHOOL_NAME) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
                </div>
                <div class="offcanvas-body d-flex flex-column sidebar-inner-layer">
                    <nav class="nav flex-column flex-grow-1">
                        <?php $renderNav($menuItems); ?>
                    </nav>
                    <a class="nav-link d-flex align-items-center gap-2 mt-3 <?= $isAdmin ? 'text-warning' : 'sidebar-logout-link' ?>" href="<?= e(url('logout.php')) ?>">
                        <i class="bi bi-box-arrow-right"></i><span>Keluar</span>
                    </a>
                </div>
            </div>

            <main class="flex-grow-1 p-3 p-md-4">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm no-print" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif; ?>

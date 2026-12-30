<?php
/**
 * Header templat halaman autentikasi tunggal (Login & Daftar Akun).
 */
$pageTitle = $pageTitle ?? APP_NAME;
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e(SCHOOL_NAME) ?></title>
    <link rel="icon" type="image/jpeg" href="<?= e(url('assets/img/logo-sekolah.jpg')) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) @filemtime(APP_ROOT . '/assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="auth-body d-flex flex-column min-vh-100">
<header class="auth-topbar py-3 no-print">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="text-white text-decoration-none fw-bold d-flex align-items-center gap-2" href="<?= e(url('index.php')) ?>">
            <span class="auth-brand-icon"><img src="<?= e(url('assets/img/logo-sekolah.jpg')) ?>" alt="Logo <?= e(SCHOOL_NAME) ?>" class="school-logo-img"></span>
            <span>
                <span class="d-block lh-sm">SPMB <?= e(SCHOOL_NAME) ?></span>
                <small class="fw-normal text-white-50" style="font-size: 0.75rem;">Sistem Informasi Penerimaan Murid Baru</small>
            </span>
        </a>
        <span class="badge bg-white bg-opacity-10 border border-white border-opacity-25 text-white fw-normal px-3 py-2 d-none d-sm-inline-block">
            Portal Masuk Resmi
        </span>
    </div>
</header>

<main class="flex-grow-1 d-flex align-items-center py-4">
    <div class="container">
        <?php if ($flash): ?>
            <div class="row justify-content-center mb-3">
                <div class="col-md-8 col-lg-5">
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm mb-0" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

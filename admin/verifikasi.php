<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');
$statusFilter = $_GET['status'] ?? 'menunggu_verifikasi';
$allowed = ['menunggu_verifikasi', 'perlu_perbaikan', 'terverifikasi', 'semua'];
if (!in_array($statusFilter, $allowed, true)) {
    $statusFilter = 'menunggu_verifikasi';
}

$filters = $statusFilter === 'semua' ? [] : ['status_pendaftaran' => $statusFilter];
$list = query_daftar_pendaftar($conn, $filters);

$pageTitle = 'Verifikasi Berkas Pendaftaran';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<ul class="nav nav-pills mb-4 gap-2">
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'menunggu_verifikasi' ? 'active' : 'bg-white border' ?>" href="<?= e(url('admin/verifikasi.php?status=menunggu_verifikasi')) ?>">
            Menunggu Verifikasi
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'perlu_perbaikan' ? 'active' : 'bg-white border' ?>" href="<?= e(url('admin/verifikasi.php?status=perlu_perbaikan')) ?>">
            Perlu Perbaikan
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'terverifikasi' ? 'active' : 'bg-white border' ?>" href="<?= e(url('admin/verifikasi.php?status=terverifikasi')) ?>">
            Sudah Terverifikasi
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $statusFilter === 'semua' ? 'active' : 'bg-white border' ?>" href="<?= e(url('admin/verifikasi.php?status=semua')) ?>">
            Semua Pendaftar
        </a>
    </li>
</ul>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Pendaftaran</th>
                    <th>Nama Calon Siswa</th>
                    <th>Jurusan</th>
                    <th>Kelengkapan Berkas</th>
                    <th>Status Berkas</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pada kategori ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $row): ?>
                        <?php [$stLabel, $stBadge] = label_status_pendaftaran($row['status_pendaftaran']); ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['no_pendaftaran']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                                <div class="small text-muted">NISN: <?= e($row['nisn']) ?> &bull; <?= e($row['asal_sekolah']) ?></div>
                            </td>
                            <td><span class="badge text-bg-light border text-dark"><?= e($row['kode_jurusan']) ?></span></td>
                            <td class="small">
                                Dokumen: <strong><?= (int) $row['total_dokumen'] ?>/5</strong> (Valid: <?= (int) $row['total_dokumen_valid'] ?>)<br>
                                Tanya Jawab: <strong><?= (int) $row['total_jawaban'] ?></strong> terjawab
                            </td>
                            <td><span class="badge text-bg-<?= e($stBadge) ?>"><?= e($stLabel) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/siswa_detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-primary fw-semibold">
                                    Periksa Berkas & Jawaban
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

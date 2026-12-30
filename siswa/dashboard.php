<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);
$kelengkapan = cek_kelengkapan_pendaftaran($conn, $pendaftaran);
$jurusanList = hitung_ringkasan_jurusan($conn, true);

$totalKuota = 0;
foreach ($jurusanList as $j) {
    $totalKuota += (int) $j['kuota'];
}

// Tentukan status kartu dan tautan aksi utama siswa
$statusP = $pendaftaran['status_pendaftaran'] ?? '';
if (!$pendaftaran) {
    $statusCardTitle = 'Belum Mendaftar';
    $statusCardClass = 'border-primary bg-light';
    $statusIconClass = 'bi-pencil-square text-primary';
    $statusCardDesc  = 'Silakan isi formulir pendaftaran dan pilih 1 jurusan sesuai minat Anda.';
    $ctaPath         = 'siswa/formulir.php';
    $ctaText         = 'Isi Pendaftaran';
} elseif ($statusP === 'terverifikasi') {
    $statusCardTitle = 'Terverifikasi';
    $statusCardClass = 'border-success bg-success-subtle';
    $statusIconClass = 'bi-check-circle-fill text-success';
    $statusCardDesc  = 'Terima kasih, data pendaftaran dan 5 berkas Anda sudah diperiksa dan disetujui panitia sekolah.';
    $ctaPath         = 'siswa/cetak_kartu.php';
    $ctaText         = 'Lihat Kartu';
} elseif ($statusP === 'perlu_perbaikan') {
    $statusCardTitle = 'Perlu Perbaikan';
    $statusCardClass = 'border-danger bg-danger-subtle';
    $statusIconClass = 'bi-exclamation-circle-fill text-danger';
    $statusCardDesc  = !empty($pendaftaran['catatan_verifikasi'])
        ? 'Catatan Panitia: ' . $pendaftaran['catatan_verifikasi']
        : 'Ada berkas yang perlu Anda perbaiki dan ajukan ulang.';
    $ctaPath         = 'siswa/dokumen.php';
    $ctaText         = 'Perbaiki Berkas';
} elseif ($statusP === 'menunggu_verifikasi') {
    $statusCardTitle = 'Menunggu Verifikasi';
    $statusCardClass = 'border-warning bg-warning-subtle';
    $statusIconClass = 'bi-hourglass-split text-warning';
    $statusCardDesc  = 'Formulir, dokumen, dan jawaban tanya jawab Anda sedang diperiksa oleh panitia.';
    $ctaPath         = 'siswa/cetak_kartu.php';
    $ctaText         = 'Lihat Detail';
} else {
    $statusCardTitle = 'Draft Pendaftaran';
    $statusCardClass = 'border-secondary bg-light';
    $statusIconClass = 'bi-file-earmark-text text-secondary';
    $statusCardDesc  = 'Formulir tersimpan (' . $kelengkapan['uploaded_count'] . '/5 dokumen, ' . $kelengkapan['answered_count'] . '/' . $kelengkapan['total_pertanyaan'] . ' tanya jawab).';
    $ctaPath         = $kelengkapan['all_docs_uploaded'] ? 'siswa/tanya_jawab.php' : 'siswa/dokumen.php';
    $ctaText         = 'Lanjutkan';
}

$jurusanIcons = [
    'ATPH' => 'bi-flower1',
    'APHP' => 'bi-box2-heart',
    'OTKP' => 'bi-laptop',
];

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<!-- Banner Sambutan dengan Foto Siswa/Siswi & Latar Gedung Sekolah -->
<div class="siswa-welcome-banner shadow-sm mb-4">
    <div class="siswa-welcome-content row align-items-end g-0">
        <div class="col-md-7 col-lg-7 p-4 align-self-center">
            <span class="badge rounded-pill hero-ta-badge mb-2 px-3 py-1">
                Tahun Ajaran <?= e($pengaturan['tahun_ajaran']) ?>
            </span>
            <h4 class="fw-bold mb-1">Selamat Datang, <?= e($user['nama_lengkap']) ?>!</h4>
            <p class="mb-3 small opacity-95">
                di Portal Pendaftaran SPMB <?= e($pengaturan['nama_sekolah']) ?>.
            </p>
            <a href="<?= e(url($ctaPath)) ?>" class="btn btn-hero-cta rounded-pill px-4 py-2">
                <?= e($ctaText) ?> <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="col-md-5 col-lg-5 px-3 pt-md-2">
            <div class="hero-students-wrap">
                <img src="<?= e(url('assets/img/hero-siswa-smk.png')) ?>" alt="Siswa dan Siswi <?= e($pengaturan['nama_sekolah']) ?>" class="hero-students-img">
            </div>
        </div>
    </div>
</div>

<!-- Baris 1: Informasi Pendaftaran & Status Pendaftaran Anda -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-bar-chart-fill me-2"></i>Informasi Pendaftaran
            </div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="info-metric-tile d-flex align-items-start gap-2">
                            <span class="info-metric-icon"><i class="bi bi-calendar-check"></i></span>
                            <div>
                                <div class="small text-muted">Status Gelombang</div>
                                <div class="fw-bold">TA <?= e($pengaturan['tahun_ajaran']) ?></div>
                                <?php if ($pengaturan['status_pendaftaran'] === 'buka'): ?>
                                    <span class="badge text-bg-success mt-1">Sedang Berlangsung</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary mt-1">Ditutup</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-metric-tile d-flex align-items-start gap-2">
                            <span class="info-metric-icon"><i class="bi bi-diagram-3"></i></span>
                            <div>
                                <div class="small text-muted">Jurusan Tersedia</div>
                                <div class="fs-5 fw-bold"><?= count($jurusanList) ?></div>
                                <div class="small text-muted">Kompetensi</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-metric-tile d-flex align-items-start gap-2">
                            <span class="info-metric-icon"><i class="bi bi-people"></i></span>
                            <div>
                                <div class="small text-muted">Kuota Total</div>
                                <div class="fs-5 fw-bold"><?= $totalKuota ?></div>
                                <div class="small text-muted">Calon Siswa</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-check-circle-fill me-2"></i>Status Pendaftaran Anda
            </div>
            <div class="p-3">
                <div class="border rounded-3 p-3 d-flex align-items-start gap-3 <?= e($statusCardClass) ?>">
                    <i class="bi <?= e($statusIconClass) ?> fs-1 flex-shrink-0"></i>
                    <div class="flex-grow-1">
                        <div class="small text-muted">
                            <?= $pendaftaran ? 'No. Pendaftaran: ' . e($pendaftaran['no_pendaftaran']) : 'Pendaftaran Anda' ?>
                        </div>
                        <h5 class="fw-bold mb-1"><?= e($statusCardTitle) ?></h5>
                        <p class="small mb-2"><?= e($statusCardDesc) ?></p>
                        <a href="<?= e(url($ctaPath)) ?>" class="btn btn-sm btn-dark rounded-pill px-3">
                            <?= e($ctaText) ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Baris 2: Pilihan Jurusan (3 Jurusan Resmi) & Pengumuman Terbaru -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-mortarboard-fill me-2"></i>Pilihan Jurusan (Pilih 1 Jurusan)
            </div>
            <div class="p-3">
                <div class="row g-3">
                    <?php foreach ($jurusanList as $idx => $j): ?>
                        <?php
                        $toneClass = 'jurusan-tone-' . ($idx % 3);
                        $iconClass = $jurusanIcons[$j['kode_jurusan']] ?? 'bi-book';
                        $isChosen = $pendaftaran && ((int) $pendaftaran['jurusan_id'] === (int) $j['id']);
                        ?>
                        <div class="col-md-4">
                            <div class="jurusan-mini-card <?= e($toneClass) ?> d-flex flex-column text-center">
                                <div class="mb-2">
                                    <span class="jurusan-icon-circle">
                                        <i class="bi <?= e($iconClass) ?>"></i>
                                    </span>
                                </div>
                                <div class="fw-bold small text-uppercase mb-1"><?= e($j['kode_jurusan']) ?></div>
                                <div class="fw-semibold small mb-1"><?= e($j['nama_jurusan']) ?></div>
                                <p class="text-muted flex-grow-1 mb-2" style="font-size: 0.76rem;">
                                    <?= e(potong_teks((string) $j['deskripsi'], 85)) ?>
                                </p>
                                <div class="small mb-2">
                                    Kuota: <strong><?= (int) $j['kuota'] ?></strong> &bull; Sisa: <strong><?= (int) $j['sisa_kuota'] ?></strong>
                                </div>
                                <?php if ($isChosen): ?>
                                    <span class="badge text-bg-primary mb-2">Jurusan Pilihan Anda</span>
                                <?php endif; ?>
                                <a href="<?= e(url('siswa/jurusan_detail.php?id=' . (int) $j['id'])) ?>" class="btn btn-sm btn-outline-dark rounded-pill mt-auto">
                                    Detail Jurusan &rarr;
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="bento-card h-100">
            <div class="bento-header-blue d-flex justify-content-between align-items-center">
                <span><i class="bi bi-megaphone-fill me-2"></i>Pengumuman & Progres</span>
                <a href="<?= e(url('siswa/hasil_seleksi.php')) ?>" class="text-white text-decoration-none small">Lihat Hasil &rarr;</a>
            </div>
            <div class="p-3 d-flex flex-column gap-2">
                <a href="<?= e(url('siswa/formulir.php')) ?>" class="text-decoration-none text-dark border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-semibold small">1. Formulir & Jurusan</div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <?= $kelengkapan['has_formulir'] ? 'Sudah diisi (' . e($pendaftaran['kode_jurusan']) . ')' : 'Belum dilengkapi' ?>
                        </div>
                    </div>
                    <span class="badge text-bg-<?= $kelengkapan['has_formulir'] ? 'success' : 'secondary' ?>">
                        <?= $kelengkapan['has_formulir'] ? 'Selesai' : 'Belum' ?>
                    </span>
                </a>

                <a href="<?= e(url('siswa/dokumen.php')) ?>" class="text-decoration-none text-dark border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-semibold small">2. Unggah 5 Dokumen Wajib</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Pas Foto, KK, Akta, Ijazah/SKL, Rapor</div>
                    </div>
                    <span class="badge text-bg-<?= $kelengkapan['all_docs_uploaded'] ? 'success' : 'warning text-dark' ?>">
                        <?= (int) $kelengkapan['uploaded_count'] ?> / <?= (int) $kelengkapan['total_docs_required'] ?>
                    </span>
                </a>

                <a href="<?= e(url('siswa/tanya_jawab.php')) ?>" class="text-decoration-none text-dark border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-semibold small">3. Seleksi Tanya Jawab Tertulis</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Isi pertanyaan motivasi langsung di web</div>
                    </div>
                    <span class="badge text-bg-<?= $kelengkapan['all_questions_answered'] ? 'success' : 'warning text-dark' ?>">
                        <?= (int) $kelengkapan['answered_count'] ?> / <?= (int) $kelengkapan['total_pertanyaan'] ?>
                    </span>
                </a>

                <a href="<?= e(url('siswa/hasil_seleksi.php')) ?>" class="text-decoration-none text-dark border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <div class="fw-semibold small">4. Pengumuman Hasil Seleksi</div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <?= $pengaturan['status_pengumuman'] === 'tampil' ? 'Pengumuman sudah dibuka!' : 'Menunggu publikasi panitia' ?>
                        </div>
                    </div>
                    <span class="badge text-bg-<?= $pengaturan['status_pengumuman'] === 'tampil' ? 'primary' : 'secondary' ?>">
                        <?= $pengaturan['status_pengumuman'] === 'tampil' ? 'Dibuka' : 'Menunggu' ?>
                    </span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Baris Bawah: Informasi Penting Sederhana -->
<div class="notice-strip d-flex align-items-center gap-3 shadow-sm">
    <span class="fs-4 text-warning"><i class="bi bi-lightbulb-fill"></i></span>
    <div class="small">
        <strong>Informasi Penting:</strong>
        Pastikan biodata yang Anda isi sudah benar, unggah 5 dokumen persyaratan dengan jelas, dan jawab seluruh pertanyaan seleksi sebelum menekan tombol <em>Simpan &amp; Kirim untuk Verifikasi</em>.
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

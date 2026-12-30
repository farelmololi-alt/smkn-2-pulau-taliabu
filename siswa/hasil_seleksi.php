<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

$pageTitle = 'Pengumuman Hasil Seleksi';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<?php if (!$pendaftaran): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 text-center">
            <i class="bi bi-file-earmark-text fs-1 text-muted"></i>
            <h5 class="fw-bold mt-2">Anda Belum Mengisi Formulir Pendaftaran</h5>
            <p class="text-muted small">Silakan isi formulir, unggah 5 dokumen wajib, dan lengkapi tanya jawab terlebih dahulu.</p>
            <a href="<?= e(url('siswa/formulir.php')) ?>" class="btn btn-primary">Isi Formulir Sekarang</a>
        </div>
    </div>
<?php elseif ($pengaturan['status_pengumuman'] !== 'tampil'): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center">
            <i class="bi bi-hourglass-split fs-1 text-primary"></i>
            <h4 class="fw-bold mt-3">Hasil Seleksi Belum Diumumkan</h4>
            <p class="text-muted mb-3">
                Panitia SPMB <?= e($pengaturan['nama_sekolah']) ?> saat ini masih melakukan pemeriksaan berkas dan penilaian jawaban tanya jawab peserta.
                Silakan cek kembali secara berkala sesuai jadwal sekolah.
            </p>
            <a href="<?= e(url('siswa/dashboard.php')) ?>" class="btn btn-outline-primary">Kembali ke Dashboard</a>
        </div>
    </div>
<?php else: ?>
    <?php
    $statusSel = $pendaftaran['status_seleksi'];
    ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-md-5 text-center">
            <?php if ($statusSel === 'diterima'): ?>
                <div class="mb-3"><i class="bi bi-patch-check-fill text-success" style="font-size: 3.5rem;"></i></div>
                <span class="badge text-bg-success fs-6 mb-2">SELAMAT, ANDA DINYATAKAN DITERIMA</span>
                <h3 class="fw-bold mt-2"><?= e($pendaftaran['nama_lengkap']) ?></h3>
                <p class="text-muted mb-3">Nomor Pendaftaran: <strong><?= e($pendaftaran['no_pendaftaran']) ?></strong></p>
                <div class="alert alert-success d-inline-block text-start px-4 py-3 mb-4">
                    <div>Diterima pada Kompetensi Keahlian:</div>
                    <div class="fs-5 fw-bold"><?= e($pendaftaran['kode_jurusan'] . ' - ' . $pendaftaran['nama_jurusan']) ?></div>
                    <?php if (!empty($pengaturan['pesan_pengumuman'])): ?>
                        <hr class="my-2">
                        <div class="small mb-0"><?= nl2br(e($pengaturan['pesan_pengumuman'])) ?></div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($pendaftaran['catatan_seleksi'])): ?>
                    <p class="small text-muted mb-4"><strong>Catatan Panitia:</strong> <?= e($pendaftaran['catatan_seleksi']) ?></p>
                <?php endif; ?>
                <div>
                    <a href="<?= e(url('siswa/cetak_kelulusan.php')) ?>" class="btn btn-success btn-lg fw-semibold">
                        <i class="bi bi-printer me-1"></i> Cetak Bukti Kelulusan
                    </a>
                </div>
            <?php elseif ($statusSel === 'tidak_diterima'): ?>
                <div class="mb-3"><i class="bi bi-info-circle-fill text-danger" style="font-size: 3.5rem;"></i></div>
                <span class="badge text-bg-danger fs-6 mb-2">MOHON MAAF, BELUM DITERIMA</span>
                <h4 class="fw-bold mt-2"><?= e($pendaftaran['nama_lengkap']) ?></h4>
                <p class="text-muted">Nomor Pendaftaran: <strong><?= e($pendaftaran['no_pendaftaran']) ?></strong></p>
                <p class="text-muted">
                    Terima kasih telah mengikuti proses seleksi di <?= e($pengaturan['nama_sekolah']) ?>.
                    Tetap semangat dalam menempuh pendidikan selanjutnya.
                </p>
                <?php if (!empty($pendaftaran['catatan_seleksi'])): ?>
                    <div class="alert alert-light border d-inline-block text-start small">
                        <strong>Catatan Panitia:</strong> <?= e($pendaftaran['catatan_seleksi']) ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="mb-3"><i class="bi bi-clock-history text-secondary" style="font-size: 3.5rem;"></i></div>
                <h4 class="fw-bold">Status Seleksi Masih Diproses</h4>
                <p class="text-muted mb-0">Data Anda sedang dalam proses penetapan akhir oleh panitia. Silakan hubungi panitia sekolah jika perlu konfirmasi.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

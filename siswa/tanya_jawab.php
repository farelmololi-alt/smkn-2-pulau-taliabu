<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

if (!$pendaftaran) {
    set_flash('warning', 'Silakan isi formulir pendaftaran terlebih dahulu.');
    redirect('siswa/formulir.php');
}

$qaList = get_pertanyaan_aktif_dan_jawaban($conn, (int) $pendaftaran['id']);
$kelengkapan = cek_kelengkapan_pendaftaran($conn, $pendaftaran);
$isLocked = in_array($pendaftaran['status_pendaftaran'], ['menunggu_verifikasi', 'terverifikasi'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($isLocked) {
        set_flash('warning', 'Jawaban dan pendaftaran sudah dikirim dan terkunci.');
        redirect('siswa/tanya_jawab.php');
    }

    $aksi = $_POST['aksi'] ?? 'simpan_draft';
    $jawabanInput = $_POST['jawaban'] ?? [];

    $stmtSave = $conn->prepare('
        INSERT INTO jawaban_seleksi (pendaftaran_id, pertanyaan_id, jawaban)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE jawaban = VALUES(jawaban)
    ');
    $stmtDel = $conn->prepare('DELETE FROM jawaban_seleksi WHERE pendaftaran_id = ? AND pertanyaan_id = ?');

    $emptyQuestions = 0;
    foreach ($qaList as $qa) {
        $qId = (int) $qa['pertanyaan_id'];
        $teksJawaban = trim((string) ($jawabanInput[$qId] ?? ''));
        if ($teksJawaban === '') {
            $stmtDel->bind_param('ii', $pendaftaran['id'], $qId);
            $stmtDel->execute();
            $emptyQuestions++;
            continue;
        }
        $stmtSave->bind_param('iis', $pendaftaran['id'], $qId, $teksJawaban);
        $stmtSave->execute();
    }
    $stmtSave->close();
    $stmtDel->close();

    if ($aksi === 'kirim_verifikasi') {
        if ($pengaturan['status_pendaftaran'] !== 'buka' && $pendaftaran['status_pendaftaran'] === 'draft') {
            set_flash('danger', 'Maaf, pendaftaran baru saat ini sudah ditutup oleh panitia.');
            redirect('siswa/tanya_jawab.php');
        }

        $kelengkapanTerbaru = cek_kelengkapan_pendaftaran($conn, $pendaftaran);

        if (!$kelengkapanTerbaru['all_docs_uploaded']) {
            set_flash('danger', 'Jawaban Anda sudah disimpan, namun pengajuan verifikasi belum bisa dikirim karena 5 dokumen wajib belum lengkap (' . $kelengkapanTerbaru['uploaded_count'] . '/5).');
            redirect('siswa/dokumen.php');
        }

        if (!$kelengkapanTerbaru['all_questions_answered'] || $emptyQuestions > 0) {
            set_flash('danger', 'Semua pertanyaan tanya jawab seleksi wajib diisi sebelum mengirim verifikasi.');
            redirect('siswa/tanya_jawab.php');
        }

        $stmtSubmit = $conn->prepare("UPDATE pendaftaran SET status_pendaftaran = 'menunggu_verifikasi' WHERE id = ? AND user_id = ?");
        $stmtSubmit->bind_param('ii', $pendaftaran['id'], $user['id']);
        $stmtSubmit->execute();
        $stmtSubmit->close();

        set_flash('success', 'Pendaftaran, dokumen, dan jawaban tanya jawab berhasil dikirim! Status Anda kini Menunggu Verifikasi Panitia.');
        redirect('siswa/dashboard.php');
    }

    set_flash('success', 'Jawaban tanya jawab berhasil disimpan sementara.');
    redirect('siswa/tanya_jawab.php');
}

$qaList = get_pertanyaan_aktif_dan_jawaban($conn, (int) $pendaftaran['id']);
$kelengkapan = cek_kelengkapan_pendaftaran($conn, $pendaftaran);

$pageTitle = 'Seleksi Tanya Jawab Tertulis';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="alert alert-light border shadow-sm mb-4">
    <h6 class="fw-bold text-primary mb-1"><i class="bi bi-chat-square-quote-fill me-1"></i> Ketentuan Seleksi Tanya Jawab Tertulis</h6>
    <p class="small mb-0 text-muted">
        Jawablah seluruh pertanyaan berikut dengan jujur dan jelas sesuai motivasi serta minat Anda memilih
        <strong><?= e($pendaftaran['kode_jurusan'] . ' - ' . $pendaftaran['nama_jurusan']) ?></strong> di <?= e(SCHOOL_NAME) ?>.
        Jawaban ini akan diperiksa langsung oleh Panitia SPMB sebagai dasar penilaian kelulusan.
    </p>
</div>

<?php if ($isLocked): ?>
    <div class="alert alert-info shadow-sm mb-4">
        <i class="bi bi-check-circle-fill me-1"></i>
        Pendaftaran Anda sudah berstatus <strong><?= e(label_status_pendaftaran($pendaftaran['status_pendaftaran'])[0]) ?></strong>. Jawaban di bawah ini bersifat hanya-baca.
    </div>
<?php elseif (!$kelengkapan['all_docs_uploaded']): ?>
    <div class="alert alert-warning shadow-sm mb-4">
        <i class="bi bi-exclamation-circle-fill me-1"></i>
        Dokumen wajib baru terunggah <strong><?= (int) $kelengkapan['uploaded_count'] ?> dari 5</strong>.
        Anda tetap bisa mengisi dan menyimpan jawaban sekarang, namun tombol <strong>Kirim untuk Verifikasi</strong> membutuhkan seluruh 5 dokumen terunggah terlebih dahulu.
        <a href="<?= e(url('siswa/dokumen.php')) ?>" class="fw-semibold">Lengkapi dokumen &rarr;</a>
    </div>
<?php endif; ?>

<form method="POST" class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <?= csrf_field() ?>

        <?php if (empty($qaList)): ?>
            <p class="text-muted">Belum ada pertanyaan seleksi aktif dari panitia.</p>
        <?php else: ?>
            <?php foreach ($qaList as $index => $qa): ?>
                <div class="mb-4">
                    <label class="form-label fw-bold">
                        <?= ($index + 1) ?>. <?= e($qa['pertanyaan']) ?> <span class="text-danger">*</span>
                    </label>
                    <textarea
                        name="jawaban[<?= (int) $qa['pertanyaan_id'] ?>]"
                        class="form-control"
                        rows="3"
                        placeholder="Tuliskan jawaban Anda dengan jelas..."
                        <?= $isLocked ? 'disabled' : '' ?>><?= e($qa['jawaban'] ?? '') ?></textarea>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 pt-3 border-top">
            <a href="<?= e(url('siswa/dokumen.php')) ?>" class="btn btn-outline-secondary">&larr; Kembali ke Dokumen</a>
            <?php if (!$isLocked): ?>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="aksi" value="simpan_draft" class="btn btn-outline-primary fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Draft Jawaban
                    </button>
                    <button type="submit" name="aksi" value="kirim_verifikasi" class="btn btn-success fw-semibold"
                        data-confirm="Pastikan biodata, 5 dokumen, dan seluruh jawaban sudah benar. Kirim pendaftaran untuk diverifikasi panitia?">
                        <i class="bi bi-send-check me-1"></i> Simpan & Kirim untuk Verifikasi
                    </button>
                </div>
            <?php else: ?>
                <a href="<?= e(url('siswa/cetak_kartu.php')) ?>" class="btn btn-primary">Lihat Kartu Pendaftaran &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

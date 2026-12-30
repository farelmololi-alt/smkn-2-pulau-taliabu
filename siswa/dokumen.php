<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

if (!$pendaftaran) {
    set_flash('warning', 'Silakan isi formulir pendaftaran terlebih dahulu sebelum mengunggah dokumen.');
    redirect('siswa/formulir.php');
}

$daftarDokumen = daftar_jenis_dokumen();
$dokumenTersimpan = get_dokumen_by_pendaftaran($conn, (int) $pendaftaran['id']);
$isLockedAll = in_array($pendaftaran['status_pendaftaran'], ['menunggu_verifikasi', 'terverifikasi'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($isLockedAll) {
        set_flash('warning', 'Unggahan dokumen dikunci karena pendaftaran sedang menunggu verifikasi atau sudah terverifikasi.');
        redirect('siswa/dokumen.php');
    }

    $jenis = trim($_POST['jenis_dokumen'] ?? '');
    if (!isset($daftarDokumen[$jenis])) {
        set_flash('danger', 'Jenis dokumen tidak valid.');
        redirect('siswa/dokumen.php');
    }

    $existingDoc = $dokumenTersimpan[$jenis] ?? null;
    if ($existingDoc && $existingDoc['status_verifikasi'] === 'valid') {
        set_flash('info', 'Dokumen tersebut sudah dinyatakan valid oleh panitia dan tidak perlu diubah.');
        redirect('siswa/dokumen.php');
    }

    [$ok, $resultOrError] = upload_dokumen_file($_FILES['file_dokumen'] ?? [], $jenis, $pendaftaran['nisn']);
    if (!$ok) {
        set_flash('danger', $resultOrError);
        redirect('siswa/dokumen.php');
    }

    $newFileName = $resultOrError;
    $fileSize = (int) ($_FILES['file_dokumen']['size'] ?? 0);

    if ($existingDoc) {
        hapus_file_dokumen($existingDoc['nama_file']);
        $stmt = $conn->prepare("UPDATE dokumen_pendaftaran SET nama_file = ?, ukuran_file = ?, status_verifikasi = 'menunggu', catatan = NULL WHERE id = ?");
        $stmt->bind_param('sii', $newFileName, $fileSize, $existingDoc['id']);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO dokumen_pendaftaran (pendaftaran_id, jenis_dokumen, nama_file, ukuran_file, status_verifikasi) VALUES (?, ?, ?, ?, 'menunggu')");
        $stmt->bind_param('issi', $pendaftaran['id'], $jenis, $newFileName, $fileSize);
        $stmt->execute();
        $stmt->close();
    }

    set_flash('success', $daftarDokumen[$jenis]['label'] . ' berhasil diunggah.');
    redirect('siswa/dokumen.php');
}

$dokumenTersimpan = get_dokumen_by_pendaftaran($conn, (int) $pendaftaran['id']);
$kelengkapan = cek_kelengkapan_pendaftaran($conn, $pendaftaran);

$pageTitle = 'Unggah 5 Dokumen Wajib';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <p class="text-muted mb-0">Unggah kelima dokumen persyaratan berikut dengan jelas (maks. 2 MB per file).</p>
    </div>
    <div>
        <span class="badge text-bg-primary fs-6">
            Terunggah: <?= (int) $kelengkapan['uploaded_count'] ?> / <?= (int) $kelengkapan['total_docs_required'] ?>
        </span>
    </div>
</div>

<?php if ($isLockedAll): ?>
    <div class="alert alert-info shadow-sm mb-4">
        <i class="bi bi-lock-fill me-1"></i> Berkas Anda sedang dalam status <strong><?= e(label_status_pendaftaran($pendaftaran['status_pendaftaran'])[0]) ?></strong> sehingga unggahan dikunci sementara.
    </div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($daftarDokumen as $kode => $meta): ?>
        <?php
        $doc = $dokumenTersimpan[$kode] ?? null;
        $canUpload = !$isLockedAll && (!$doc || $doc['status_verifikasi'] !== 'valid');
        ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-5">
                            <h6 class="fw-bold mb-1"><?= e($meta['label']) ?> <span class="text-danger">*</span></h6>
                            <p class="small text-muted mb-2"><?= e($meta['keterangan']) ?></p>

                            <?php if ($doc): ?>
                                <?php [$dokLabel, $dokBadge] = label_status_dokumen($doc['status_verifikasi']); ?>
                                <span class="badge text-bg-<?= e($dokBadge) ?>"><?= e($dokLabel) ?></span>
                                <?php if (!empty($doc['catatan'])): ?>
                                    <div class="small text-danger mt-1">
                                        <i class="bi bi-chat-left-text me-1"></i> Catatan Panitia: <?= e($doc['catatan']) ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Belum Diunggah</span>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-3">
                            <?php if ($doc): ?>
                                <?php $fileUrl = url('uploads/dokumen/' . $doc['nama_file']); ?>
                                <?php $ext = strtolower(pathinfo($doc['nama_file'], PATHINFO_EXTENSION)); ?>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (in_array($ext, ['jpg', 'jpeg', 'png'], true)): ?>
                                        <a href="<?= e($fileUrl) ?>" target="_blank">
                                            <img src="<?= e($fileUrl) ?>" alt="<?= e($meta['label']) ?>" class="img-thumbnail" style="max-height: 75px;">
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e($fileUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Lihat File
                                    </a>
                                </div>
                            <?php else: ?>
                                <span class="small text-muted fst-italic">Belum ada file</span>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-4">
                            <?php if ($canUpload): ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="jenis_dokumen" value="<?= e($kode) ?>">
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="file_dokumen" class="form-control" accept="<?= e($meta['accept']) ?>"
                                            data-validate-upload data-preview-target="preview_<?= e($kode) ?>" required>
                                        <button type="submit" class="btn btn-primary fw-semibold">
                                            <i class="bi bi-upload me-1"></i> <?= $doc ? 'Ganti' : 'Unggah' ?>
                                        </button>
                                    </div>
                                    <div id="preview_<?= e($kode) ?>"></div>
                                </form>
                            <?php else: ?>
                                <div class="small text-muted">
                                    <i class="bi bi-check-circle text-success me-1"></i>
                                    <?= $doc && $doc['status_verifikasi'] === 'valid' ? 'Dokumen sudah valid.' : 'Unggahan terkunci.' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="d-flex justify-content-between align-items-center mt-4">
    <a href="<?= e(url('siswa/formulir.php')) ?>" class="btn btn-outline-secondary">&larr; Kembali ke Formulir</a>
    <a href="<?= e(url('siswa/tanya_jawab.php')) ?>" class="btn btn-primary fw-semibold">
        Lanjut ke Tanya Jawab Seleksi &rarr;
    </a>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

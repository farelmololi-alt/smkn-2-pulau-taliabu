<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');
$id = (int) ($_GET['id'] ?? 0);
$pendaftaran = get_pendaftaran_by_id($conn, $id);

if (!$pendaftaran) {
    set_flash('danger', 'Data calon siswa tidak ditemukan.');
    redirect('admin/siswa.php');
}

$daftarDokumen = daftar_jenis_dokumen();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan_verifikasi') {
        $docStatuses = $_POST['doc_status'] ?? [];
        $docCatatan  = $_POST['doc_catatan'] ?? [];
        $docsNow = get_dokumen_by_pendaftaran($conn, $id);

        $statusPendaftaran = $_POST['status_pendaftaran'] ?? 'menunggu_verifikasi';
        if (!in_array($statusPendaftaran, ['draft', 'menunggu_verifikasi', 'perlu_perbaikan', 'terverifikasi'], true)) {
            $statusPendaftaran = 'menunggu_verifikasi';
        }
        $catatanVerif = trim((string) ($_POST['catatan_verifikasi'] ?? ''));

        $stmtDoc = $conn->prepare('UPDATE dokumen_pendaftaran SET status_verifikasi = ?, catatan = ? WHERE id = ? AND pendaftaran_id = ?');
        $validCount = 0;
        foreach ($docsNow as $jenis => $docRow) {
            $stDoc = $docStatuses[$jenis] ?? $docRow['status_verifikasi'];
            if (!in_array($stDoc, ['menunggu', 'valid', 'ditolak'], true)) {
                $stDoc = 'menunggu';
            }
            if ($stDoc === 'valid') {
                $validCount++;
            }
            $cat = trim((string) ($docCatatan[$jenis] ?? ''));
            $catVal = $cat !== '' ? $cat : null;
            $stmtDoc->bind_param('ssii', $stDoc, $catVal, $docRow['id'], $id);
            $stmtDoc->execute();
        }
        $stmtDoc->close();

        if ($statusPendaftaran === 'terverifikasi' && $validCount < count($daftarDokumen)) {
            set_flash('danger', 'Status dokumen sudah diperbarui, namun status keseluruhan belum bisa ditetapkan Terverifikasi karena semua 5 dokumen wajib harus diunggah dan berstatus Valid (' . $validCount . '/5 valid).');
            redirect('admin/siswa_detail.php?id=' . $id);
        }

        $stmtP = $conn->prepare('UPDATE pendaftaran SET status_pendaftaran = ?, catatan_verifikasi = ?, diverifikasi_oleh = ?, tanggal_verifikasi = NOW() WHERE id = ?');
        $stmtP->bind_param('ssii', $statusPendaftaran, $catatanVerif, $user['id'], $id);
        $stmtP->execute();
        $stmtP->close();

        set_flash('success', 'Status pemeriksaan dokumen dan verifikasi berkas berhasil disimpan.');
        redirect('admin/siswa_detail.php?id=' . $id);
    }

    if ($aksi === 'simpan_seleksi') {
        $statusSeleksi = $_POST['status_seleksi'] ?? 'belum_diseleksi';
        if (!in_array($statusSeleksi, ['belum_diseleksi', 'diterima', 'tidak_diterima'], true)) {
            $statusSeleksi = 'belum_diseleksi';
        }
        $catatanSeleksi = trim((string) ($_POST['catatan_seleksi'] ?? ''));

        if ($statusSeleksi === 'diterima') {
            if ($pendaftaran['status_pendaftaran'] !== 'terverifikasi') {
                set_flash('danger', 'Calon siswa harus berstatus Terverifikasi berkas terlebih dahulu sebelum ditetapkan Diterima.');
                redirect('admin/siswa_detail.php?id=' . $id);
            }
            [$penuh, $terisi, $kuota, $kodeJur] = cek_kuota_jurusan_penuh($conn, (int) $pendaftaran['jurusan_id'], $id);
            if ($penuh) {
                set_flash('danger', 'Gagal menetapkan Diterima: kuota jurusan ' . $kodeJur . ' sudah penuh (' . $terisi . '/' . $kuota . '). Tambah kuota di menu Jurusan & Kuota jika diperlukan.');
                redirect('admin/siswa_detail.php?id=' . $id);
            }
        }

        $stmtS = $conn->prepare('UPDATE pendaftaran SET status_seleksi = ?, catatan_seleksi = ?, diseleksi_oleh = ?, tanggal_seleksi = NOW() WHERE id = ?');
        $stmtS->bind_param('ssii', $statusSeleksi, $catatanSeleksi, $user['id'], $id);
        $stmtS->execute();
        $stmtS->close();

        set_flash('success', 'Hasil seleksi calon siswa berhasil disimpan.');
        redirect('admin/siswa_detail.php?id=' . $id);
    }
}

$pendaftaran = get_pendaftaran_by_id($conn, $id);
$docs = get_dokumen_by_pendaftaran($conn, $id);
$jawabanList = get_semua_jawaban_pendaftar($conn, $id);
[$penuh, $terisi, $kuota, $kodeJur] = cek_kuota_jurusan_penuh($conn, (int) $pendaftaran['jurusan_id'], $id);
[$stLabel, $stBadge] = label_status_pendaftaran($pendaftaran['status_pendaftaran']);
[$selLabel, $selBadge] = label_status_seleksi($pendaftaran['status_seleksi']);

$pageTitle = 'Detail & Pemeriksaan Calon Siswa';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Verifikasi</a>
    <div class="d-flex gap-2">
        <a href="<?= e(url('admin/siswa_edit.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-pencil me-1"></i> Edit Biodata
        </a>
    </div>
</div>

<!-- Ringkasan Biodata -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-0"><?= e($pendaftaran['nama_lengkap']) ?></h5>
            <div class="small text-muted">No. Pendaftaran: <strong><?= e($pendaftaran['no_pendaftaran']) ?></strong> &bull; Jurusan: <strong><?= e($pendaftaran['kode_jurusan'] . ' - ' . $pendaftaran['nama_jurusan']) ?></strong></div>
        </div>
        <div class="d-flex gap-2">
            <span class="badge text-bg-<?= e($stBadge) ?> fs-6"><?= e($stLabel) ?></span>
            <span class="badge text-bg-<?= e($selBadge) ?> fs-6"><?= e($selLabel) ?></span>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-4"><strong>NISN / NIK:</strong><br><?= e($pendaftaran['nisn']) ?> / <?= e($pendaftaran['nik']) ?></div>
            <div class="col-md-4"><strong>TTL & JK:</strong><br><?= e($pendaftaran['tempat_lahir']) ?>, <?= e(format_tanggal($pendaftaran['tanggal_lahir'])) ?> (<?= $pendaftaran['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>)</div>
            <div class="col-md-4"><strong>Agama & Kontak:</strong><br><?= e($pendaftaran['agama']) ?> &bull; <?= e($pendaftaran['no_hp']) ?> (<?= e($pendaftaran['akun_email']) ?>)</div>
            <div class="col-md-4"><strong>Asal Sekolah:</strong><br><?= e($pendaftaran['asal_sekolah']) ?> (Lulus <?= e((string) $pendaftaran['tahun_lulus']) ?>, Rapor: <?= $pendaftaran['nilai_rata_rapor'] !== null ? e((string) $pendaftaran['nilai_rata_rapor']) : '-' ?>)</div>
            <div class="col-md-4"><strong>Orang Tua:</strong><br>Ayah: <?= e($pendaftaran['nama_ayah']) ?> (<?= e($pendaftaran['pekerjaan_ayah']) ?>)<br>Ibu: <?= e($pendaftaran['nama_ibu']) ?> (<?= e($pendaftaran['pekerjaan_ibu']) ?>) &bull; HP: <?= e($pendaftaran['no_hp_ortu']) ?></div>
            <div class="col-md-4"><strong>Alamat:</strong><br><?= e($pendaftaran['alamat']) ?></div>
        </div>
    </div>
</div>

<!-- 1. Pemeriksaan & Verifikasi Dokumen -->
<form method="POST" class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-file-earmark-check me-2"></i>1. Pemeriksaan 5 Dokumen Persyaratan & Verifikasi Berkas</h6>
    </div>
    <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan_verifikasi">

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Dokumen</th>
                        <th>Pratinjau File</th>
                        <th style="width: 22%;">Status Dokumen</th>
                        <th style="width: 28%;">Catatan Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarDokumen as $kode => $meta): ?>
                        <?php $doc = $docs[$kode] ?? null; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($meta['label']) ?></div>
                                <?php if (!$doc): ?>
                                    <span class="badge text-bg-secondary">Belum Diunggah</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($doc): ?>
                                    <?php $fileUrl = url('uploads/dokumen/' . $doc['nama_file']); ?>
                                    <?php $ext = strtolower(pathinfo($doc['nama_file'], PATHINFO_EXTENSION)); ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (in_array($ext, ['jpg', 'jpeg', 'png'], true)): ?>
                                            <a href="<?= e($fileUrl) ?>" target="_blank">
                                                <img src="<?= e($fileUrl) ?>" alt="<?= e($meta['label']) ?>" class="img-thumbnail" style="max-height: 70px;">
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= e($fileUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Buka File</a>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($doc): ?>
                                    <select name="doc_status[<?= e($kode) ?>]" class="form-select form-select-sm">
                                        <option value="menunggu" <?= $doc['status_verifikasi'] === 'menunggu' ? 'selected' : '' ?>>Menunggu Pemeriksaan</option>
                                        <option value="valid" <?= $doc['status_verifikasi'] === 'valid' ? 'selected' : '' ?>>Valid / Disetujui</option>
                                        <option value="ditolak" <?= $doc['status_verifikasi'] === 'ditolak' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                                    </select>
                                <?php else: ?>
                                    <span class="small text-muted">Menunggu siswa</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($doc): ?>
                                    <input type="text" name="doc_catatan[<?= e($kode) ?>]" class="form-control form-control-sm" value="<?= e($doc['catatan'] ?? '') ?>" placeholder="Catatan jika perlu perbaikan">
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="row g-3 bg-light p-3 rounded-3 border">
            <div class="col-md-4">
                <label class="form-label fw-bold">Keputusan Status Verifikasi Keseluruhan</label>
                <select name="status_pendaftaran" class="form-select">
                    <option value="menunggu_verifikasi" <?= $pendaftaran['status_pendaftaran'] === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                    <option value="perlu_perbaikan" <?= $pendaftaran['status_pendaftaran'] === 'perlu_perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan (Kembalikan ke Siswa)</option>
                    <option value="terverifikasi" <?= $pendaftaran['status_pendaftaran'] === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi / Lolos Berkas</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-bold">Catatan Verifikasi untuk Calon Siswa</label>
                <textarea name="catatan_verifikasi" class="form-control" rows="2" placeholder="Tulis pesan jika ada berkas yang harus diperbaiki siswa..."><?= e($pendaftaran['catatan_verifikasi'] ?? '') ?></textarea>
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Hasil Verifikasi Berkas
                </button>
            </div>
        </div>
    </div>
</form>

<!-- 2. Pemeriksaan Tanya Jawab & Penetapan Seleksi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0 text-success"><i class="bi bi-chat-left-quote me-2"></i>2. Jawaban Seleksi Tanya Jawab & Keputusan Kelulusan</h6>
        <span class="badge text-bg-light border text-dark">
            Kuota <?= e($kodeJur) ?> Terisi: <?= (int) $terisi ?> / <?= (int) $kuota ?>
        </span>
    </div>
    <div class="card-body">
        <?php if (empty($jawabanList)): ?>
            <div class="alert alert-warning small">Calon siswa belum mengisi jawaban seleksi tanya jawab tertulis.</div>
        <?php else: ?>
            <div class="mb-4">
                <?php foreach ($jawabanList as $idx => $jw): ?>
                    <div class="border rounded-3 p-3 mb-2 bg-light">
                        <div class="fw-bold small mb-1"><?= ($idx + 1) ?>. <?= e($jw['pertanyaan']) ?></div>
                        <div class="mb-0"><?= nl2br(e($jw['jawaban'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="row g-3 bg-light p-3 rounded-3 border">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan_seleksi">
            <div class="col-md-4">
                <label class="form-label fw-bold">Keputusan Hasil Seleksi</label>
                <select name="status_seleksi" class="form-select">
                    <option value="belum_diseleksi" <?= $pendaftaran['status_seleksi'] === 'belum_diseleksi' ? 'selected' : '' ?>>Belum Diseleksi</option>
                    <option value="diterima" <?= $pendaftaran['status_seleksi'] === 'diterima' ? 'selected' : '' ?>>Diterima di <?= e($pendaftaran['kode_jurusan']) ?></option>
                    <option value="tidak_diterima" <?= $pendaftaran['status_seleksi'] === 'tidak_diterima' ? 'selected' : '' ?>>Tidak Diterima</option>
                </select>
                <?php if ($penuh): ?>
                    <div class="small text-danger mt-1">Peringatan: Kuota <?= e($kodeJur) ?> sudah penuh!</div>
                <?php endif; ?>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-bold">Catatan Penilaian Seleksi Panitia</label>
                <textarea name="catatan_seleksi" class="form-control" rows="2" placeholder="Catatan hasil tanya jawab (alasan masuk SMK, kesiapan belajar, dll.)"><?= e($pendaftaran['catatan_seleksi'] ?? '') ?></textarea>
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-success fw-semibold">
                    <i class="bi bi-award me-1"></i> Simpan Keputusan Seleksi
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

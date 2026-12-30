<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/galeri.php';

$user = require_login('admin');
$kategoriMap = daftar_kategori_galeri();

$editId = (int) ($_GET['edit'] ?? 0);
$editData = $editId > 0 ? get_galeri_by_id($conn, $editId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id          = (int) ($_POST['id'] ?? 0);
        $judul       = trim((string) ($_POST['judul'] ?? ''));
        $kategori    = trim((string) ($_POST['kategori'] ?? 'lingkungan_sekolah'));
        $keterangan  = trim((string) ($_POST['keterangan'] ?? ''));
        $status      = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
        $isIlustrasi = isset($_POST['is_ilustrasi']) ? 1 : 0;

        if ($judul === '' || strlen($judul) > 120) {
            set_flash('danger', 'Judul foto wajib diisi (maksimal 120 karakter).');
            redirect('admin/galeri.php' . ($aksi === 'ubah' ? '?edit=' . $id : ''));
        }

        if (!isset($kategoriMap[$kategori])) {
            $kategori = 'lingkungan_sekolah';
        }

        if ($aksi === 'tambah') {
            [$ok, $hasil] = upload_foto_galeri($_FILES['file_foto'] ?? [], $kategori);
            if (!$ok) {
                set_flash('danger', $hasil);
                redirect('admin/galeri.php');
            }

            $stmt = $conn->prepare('INSERT INTO galeri (judul, kategori, keterangan, nama_file, is_ilustrasi, status, diunggah_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssssisi', $judul, $kategori, $keterangan, $hasil, $isIlustrasi, $status, $user['id']);
            $stmt->execute();
            $stmt->close();

            set_flash('success', 'Foto "' . $judul . '" berhasil ditambahkan ke galeri sekolah.');
            redirect('admin/galeri.php');
        }

        // Ubah item galeri
        $existing = get_galeri_by_id($conn, $id);
        if (!$existing) {
            set_flash('danger', 'Data galeri tidak ditemukan.');
            redirect('admin/galeri.php');
        }

        $namaFile = $existing['nama_file'];
        $hasNewFile = isset($_FILES['file_foto']['error']) && $_FILES['file_foto']['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasNewFile) {
            [$ok, $hasil] = upload_foto_galeri($_FILES['file_foto'], $kategori);
            if (!$ok) {
                set_flash('danger', $hasil);
                redirect('admin/galeri.php?edit=' . $id);
            }
            hapus_file_galeri($existing['nama_file']);
            $namaFile = $hasil;
        }

        $stmt = $conn->prepare('UPDATE galeri SET judul = ?, kategori = ?, keterangan = ?, nama_file = ?, is_ilustrasi = ?, status = ? WHERE id = ?');
        $stmt->bind_param('ssssisi', $judul, $kategori, $keterangan, $namaFile, $isIlustrasi, $status, $id);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Data galeri "' . $judul . '" berhasil diperbarui.');
        redirect('admin/galeri.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $existing = get_galeri_by_id($conn, $id);
        if ($existing) {
            hapus_file_galeri($existing['nama_file']);
            $del = $conn->prepare('DELETE FROM galeri WHERE id = ?');
            $del->bind_param('i', $id);
            $del->execute();
            $del->close();
            set_flash('success', 'Item galeri "' . $existing['judul'] . '" berhasil dihapus.');
        }
        redirect('admin/galeri.php');
    }
}

$filterKategori = trim((string) ($_GET['kategori'] ?? ''));
if ($filterKategori !== '' && !isset($kategoriMap[$filterKategori])) {
    $filterKategori = '';
}
$galeriList = get_galeri_list($conn, $filterKategori, false);

$pageTitle = 'Kelola Galeri Sekolah';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="alert alert-light border shadow-sm small mb-4">
    <i class="bi bi-info-circle-fill text-primary me-1"></i>
    <strong>Panduan Galeri:</strong> Unggah foto dokumentasi resmi sekolah (gedung, praktik jurusan ATPH/APHP/OTKP, fasilitas, atau prestasi) melalui form di bawah ini.
    File tersimpan otomatis di <code>uploads/galeri/</code>. Jika foto masih bersifat sementara/contoh, centang opsi <em>Tandai sebagai foto ilustrasi</em> agar tidak diklaim sebagai dokumentasi asli sekolah.
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-dark text-white fw-bold">
                <?= $editData ? 'Ubah Foto Galeri' : 'Tambah Foto Galeri Baru' ?>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="<?= $editData ? 'ubah' : 'tambah' ?>">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Foto <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control" maxlength="120" value="<?= e($editData['judul'] ?? '') ?>" placeholder="Contoh: Praktik Pembibitan ATPH" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <select name="kategori" class="form-select">
                            <?php foreach ($kategoriMap as $kodeKat => $metaKat): ?>
                                <option value="<?= e($kodeKat) ?>" <?= ($editData['kategori'] ?? 'lingkungan_sekolah') === $kodeKat ? 'selected' : '' ?>>
                                    <?= e($metaKat['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan Singkat (Opsional)</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Deskripsi singkat kegiatan atau fasilitas..."><?= e($editData['keterangan'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <?= $editData ? 'Ganti File Foto (Opsional)' : 'File Foto (JPG/PNG/WEBP, Maks. 2 MB)' ?>
                            <?= $editData ? '' : '<span class="text-danger">*</span>' ?>
                        </label>
                        <input type="file" name="file_foto" class="form-control" accept=".jpg,.jpeg,.png,.webp"
                            data-validate-upload data-preview-target="preview_galeri" <?= $editData ? '' : 'required' ?>>
                        <div id="preview_galeri">
                            <?php if ($editData): ?>
                                <img src="<?= e(url('uploads/galeri/' . $editData['nama_file'])) ?>" alt="Foto saat ini" class="img-thumbnail mt-2" style="max-height: 110px;">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status Tampil</label>
                        <select name="status" class="form-select">
                            <option value="aktif" <?= ($editData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif (Tampilkan ke Siswa)</option>
                            <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (Disembunyikan)</option>
                        </select>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="is_ilustrasi" id="is_ilustrasi" value="1" <?= !empty($editData['is_ilustrasi']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="is_ilustrasi">
                            Tandai sebagai <strong>foto ilustrasi</strong> (bukan dokumentasi asli sekolah)
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">
                            <i class="bi bi-cloud-upload me-1"></i> <?= $editData ? 'Simpan Perubahan' : 'Unggah ke Galeri' ?>
                        </button>
                        <?php if ($editData): ?>
                            <a href="<?= e(url('admin/galeri.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold">Daftar Foto Galeri (<?= count($galeriList) ?>)</span>
                <form method="GET" class="d-flex gap-2">
                    <select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoriMap as $kodeKat => $metaKat): ?>
                            <option value="<?= e($kodeKat) ?>" <?= $filterKategori === $kodeKat ? 'selected' : '' ?>>
                                <?= e($metaKat['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <?php if (empty($galeriList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-images fs-1 d-block mb-2"></i>
                        <div class="fw-semibold">Belum ada foto di galeri sekolah.</div>
                        <div class="small">Gunakan form di sebelah kiri untuk mengunggah dokumentasi asli sekolah kapan saja.</div>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($galeriList as $item): ?>
                            <?php
                            $katLabel = $kategoriMap[$item['kategori']]['label'] ?? $item['kategori'];
                            $imgUrl = url('uploads/galeri/' . $item['nama_file']);
                            ?>
                            <div class="col-md-6">
                                <div class="card h-100 border">
                                    <img src="<?= e($imgUrl) ?>" alt="<?= e($item['judul']) ?>" class="card-img-top galeri-thumb">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            <span class="badge text-bg-light border text-dark"><?= e($katLabel) ?></span>
                                            <span class="badge text-bg-<?= $item['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                                <?= $item['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                            <?php if (!empty($item['is_ilustrasi'])): ?>
                                                <span class="badge text-bg-warning text-dark">Ilustrasi</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-primary">Dokumentasi Resmi</span>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="fw-bold mb-1"><?= e($item['judul']) ?></h6>
                                        <p class="small text-muted flex-grow-1 mb-3">
                                            <?= $item['keterangan'] !== '' ? e($item['keterangan']) : 'Tidak ada keterangan tambahan.' ?>
                                        </p>
                                        <div class="d-flex gap-2">
                                            <a href="<?= e(url('admin/galeri.php?edit=' . (int) $item['id'])) ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                                                <i class="bi bi-pencil me-1"></i> Ubah
                                            </a>
                                            <form method="POST" class="flex-grow-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger w-100"
                                                    data-confirm="Hapus foto galeri &quot;<?= e($item['judul']) ?>&quot;?">
                                                    <i class="bi bi-trash me-1"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';

$user = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id     = (int) ($_POST['id'] ?? 0);
        $kode   = strtoupper(trim($_POST['kode_jurusan'] ?? ''));
        $nama   = trim($_POST['nama_jurusan'] ?? '');
        $desk   = trim($_POST['deskripsi'] ?? '');
        $kuota  = max(1, (int) ($_POST['kuota'] ?? 35));
        $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($kode === '' || $nama === '') {
            set_flash('danger', 'Kode dan nama jurusan wajib diisi.');
            redirect('admin/jurusan.php');
        }

        $cek = $conn->prepare('SELECT id FROM jurusan WHERE kode_jurusan = ? AND id != ? LIMIT 1');
        $cek->bind_param('si', $kode, $id);
        $cek->execute();
        if ($cek->get_result()->fetch_assoc()) {
            $cek->close();
            set_flash('danger', 'Kode jurusan "' . $kode . '" sudah digunakan.');
            redirect('admin/jurusan.php');
        }
        $cek->close();

        if ($aksi === 'tambah') {
            $stmt = $conn->prepare('INSERT INTO jurusan (kode_jurusan, nama_jurusan, deskripsi, kuota, status) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssis', $kode, $nama, $desk, $kuota, $status);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Jurusan "' . $nama . '" berhasil ditambahkan.');
        } else {
            $cekAcc = $conn->prepare("SELECT COUNT(*) AS cnt FROM pendaftaran WHERE jurusan_id = ? AND status_seleksi = 'diterima'");
            $cekAcc->bind_param('i', $id);
            $cekAcc->execute();
            $acceptedCount = (int) ($cekAcc->get_result()->fetch_assoc()['cnt'] ?? 0);
            $cekAcc->close();

            if ($kuota < $acceptedCount) {
                set_flash('danger', 'Kuota tidak boleh lebih kecil dari jumlah siswa yang sudah diterima saat ini (' . $acceptedCount . ' siswa).');
                redirect('admin/jurusan.php?edit=' . $id);
            }

            $stmt = $conn->prepare('UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, deskripsi = ?, kuota = ?, status = ? WHERE id = ?');
            $stmt->bind_param('sssisi', $kode, $nama, $desk, $kuota, $status, $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Data jurusan berhasil diperbarui.');
        }
        redirect('admin/jurusan.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $cek = $conn->prepare('SELECT COUNT(*) AS cnt FROM pendaftaran WHERE jurusan_id = ?');
        $cek->bind_param('i', $id);
        $cek->execute();
        $cnt = (int) ($cek->get_result()->fetch_assoc()['cnt'] ?? 0);
        $cek->close();

        if ($cnt > 0) {
            set_flash('danger', 'Jurusan tidak dapat dihapus karena sudah dipilih oleh ' . $cnt . ' pendaftar. Nonaktifkan saja statusnya jika tidak digunakan.');
        } else {
            $del = $conn->prepare('DELETE FROM jurusan WHERE id = ?');
            $del->bind_param('i', $id);
            $del->execute();
            $del->close();
            set_flash('success', 'Jurusan berhasil dihapus.');
        }
        redirect('admin/jurusan.php');
    }
}

$jurusanList = hitung_ringkasan_jurusan($conn, false);
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($jurusanList as $item) {
        if ((int) $item['id'] === $editId) {
            $editData = $item;
            break;
        }
    }
}

$pageTitle = 'Kelola Jurusan & Kuota';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <?= $editData ? 'Ubah Jurusan & Kuota' : 'Tambah Jurusan Baru' ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="<?= $editData ? 'ubah' : 'tambah' ?>">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode Jurusan</label>
                        <input type="text" name="kode_jurusan" class="form-control" value="<?= e($editData['kode_jurusan'] ?? '') ?>" placeholder="Contoh: ATPH" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Jurusan</label>
                        <input type="text" name="nama_jurusan" class="form-control" value="<?= e($editData['nama_jurusan'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi Singkat</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= e($editData['deskripsi'] ?? '') ?></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Kuota</label>
                            <input type="number" name="kuota" class="form-control" min="1" value="<?= (int) ($editData['kuota'] ?? 35) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="aktif" <?= ($editData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">
                            <?= $editData ? 'Simpan Perubahan' : 'Tambah Jurusan' ?>
                        </button>
                        <?php if ($editData): ?>
                            <a href="<?= e(url('admin/jurusan.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Kompetensi Keahlian & Kuota</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Jurusan</th>
                            <th>Kuota</th>
                            <th>Pendaftar / Diterima</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jurusanList as $j): ?>
                            <tr>
                                <td class="fw-bold"><?= e($j['kode_jurusan']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($j['nama_jurusan']) ?></div>
                                    <div class="small text-muted"><?= e($j['deskripsi']) ?></div>
                                </td>
                                <td class="fw-bold"><?= (int) $j['kuota'] ?></td>
                                <td class="small">
                                    Daftar: <strong><?= (int) $j['total_pendaftar'] ?></strong><br>
                                    Lulus: <strong class="text-success"><?= (int) $j['total_diterima'] ?></strong> (Sisa <?= (int) $j['sisa_kuota'] ?>)
                                </td>
                                <td>
                                    <span class="badge text-bg-<?= $j['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                        <?= e(ucfirst($j['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= e(url('admin/jurusan.php?edit=' . (int) $j['id'])) ?>" class="btn btn-sm btn-outline-primary" title="Ubah">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                data-confirm="Hapus jurusan <?= e($j['kode_jurusan']) ?>?">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

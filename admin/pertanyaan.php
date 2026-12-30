<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';

$user = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $id         = (int) ($_POST['id'] ?? 0);
        $urutan     = max(1, (int) ($_POST['urutan'] ?? 1));
        $pertanyaan = trim($_POST['pertanyaan'] ?? '');
        $status     = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($pertanyaan === '') {
            set_flash('danger', 'Teks pertanyaan tidak boleh kosong.');
            redirect('admin/pertanyaan.php');
        }

        if ($aksi === 'tambah') {
            $stmt = $conn->prepare('INSERT INTO pertanyaan_seleksi (urutan, pertanyaan, status) VALUES (?, ?, ?)');
            $stmt->bind_param('iss', $urutan, $pertanyaan, $status);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Pertanyaan seleksi baru berhasil ditambahkan.');
        } else {
            $stmt = $conn->prepare('UPDATE pertanyaan_seleksi SET urutan = ?, pertanyaan = ?, status = ? WHERE id = ?');
            $stmt->bind_param('issi', $urutan, $pertanyaan, $status, $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Pertanyaan seleksi berhasil diperbarui.');
        }
        redirect('admin/pertanyaan.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $cek = $conn->prepare('SELECT COUNT(*) AS cnt FROM jawaban_seleksi WHERE pertanyaan_id = ?');
        $cek->bind_param('i', $id);
        $cek->execute();
        $cnt = (int) ($cek->get_result()->fetch_assoc()['cnt'] ?? 0);
        $cek->close();

        if ($cnt > 0) {
            set_flash('danger', 'Pertanyaan sudah dijawab oleh ' . $cnt . ' siswa. Nonaktifkan saja statusnya agar riwayat jawaban tetap aman.');
        } else {
            $del = $conn->prepare('DELETE FROM pertanyaan_seleksi WHERE id = ?');
            $del->bind_param('i', $id);
            $del->execute();
            $del->close();
            set_flash('success', 'Pertanyaan berhasil dihapus.');
        }
        redirect('admin/pertanyaan.php');
    }
}

$res = $conn->query('SELECT * FROM pertanyaan_seleksi ORDER BY urutan ASC, id ASC');
$list = [];
while ($row = $res->fetch_assoc()) {
    $list[] = $row;
}

$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($list as $item) {
        if ((int) $item['id'] === $editId) {
            $editData = $item;
            break;
        }
    }
}

$pageTitle = 'Kelola Pertanyaan Seleksi (Opsi B)';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <?= $editData ? 'Ubah Pertanyaan' : 'Tambah Pertanyaan Baru' ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="<?= $editData ? 'ubah' : 'tambah' ?>">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
                    <?php endif; ?>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" name="urutan" class="form-control" min="1" value="<?= (int) ($editData['urutan'] ?? (count($list) + 1)) ?>" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="aktif" <?= ($editData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Teks Pertanyaan Tanya Jawab</label>
                        <textarea name="pertanyaan" class="form-control" rows="4" required placeholder="Contoh: Apa alasan Anda memilih SMK Negeri 2 Pulau Taliabu?"><?= e($editData['pertanyaan'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">
                            <?= $editData ? 'Simpan Perubahan' : 'Tambah Pertanyaan' ?>
                        </button>
                        <?php if ($editData): ?>
                            <a href="<?= e(url('admin/pertanyaan.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Pertanyaan Tanya Jawab Tertulis</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Urutan</th>
                            <th>Pertanyaan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $q): ?>
                            <tr>
                                <td class="fw-bold"><?= (int) $q['urutan'] ?></td>
                                <td><?= e($q['pertanyaan']) ?></td>
                                <td>
                                    <span class="badge text-bg-<?= $q['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                        <?= e(ucfirst($q['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= e(url('admin/pertanyaan.php?edit=' . (int) $q['id'])) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Hapus pertanyaan ini?"><i class="bi bi-trash"></i></button>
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

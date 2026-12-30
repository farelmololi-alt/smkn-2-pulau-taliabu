<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    verify_csrf();
    $pendaftaranId = (int) ($_POST['pendaftaran_id'] ?? 0);
    $data = get_pendaftaran_by_id($conn, $pendaftaranId);

    if ($data) {
        $docs = get_dokumen_by_pendaftaran($conn, $pendaftaranId);
        foreach ($docs as $doc) {
            hapus_file_dokumen($doc['nama_file']);
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'siswa'");
        $stmt->bind_param('i', $data['user_id']);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Data calon siswa "' . $data['nama_lengkap'] . '" beserta dokumennya berhasil dihapus.');
    }
    redirect('admin/siswa.php');
}

$filters = [
    'q'                  => trim($_GET['q'] ?? ''),
    'jurusan_id'         => (int) ($_GET['jurusan_id'] ?? 0),
    'status_pendaftaran' => trim($_GET['status_pendaftaran'] ?? ''),
    'status_seleksi'     => trim($_GET['status_seleksi'] ?? ''),
];

$pendaftarList = query_daftar_pendaftar($conn, $filters);
$jurusanList = hitung_ringkasan_jurusan($conn, false);

$pageTitle = 'Data Calon Siswa';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Nama / NISN / No. Daftar</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Ketik kata kunci...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Jurusan</label>
                <select name="jurusan_id" class="form-select form-select-sm">
                    <option value="0">Semua Jurusan</option>
                    <?php foreach ($jurusanList as $j): ?>
                        <option value="<?= (int) $j['id'] ?>" <?= $filters['jurusan_id'] === (int) $j['id'] ? 'selected' : '' ?>>
                            <?= e($j['kode_jurusan'] . ' - ' . $j['nama_jurusan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status Berkas</label>
                <select name="status_pendaftaran" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach (['draft', 'menunggu_verifikasi', 'perlu_perbaikan', 'terverifikasi'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status_pendaftaran'] === $st ? 'selected' : '' ?>>
                            <?= e(label_status_pendaftaran($st)[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Hasil Seleksi</label>
                <select name="status_seleksi" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach (['belum_diseleksi', 'diterima', 'tidak_diterima'] as $sel): ?>
                        <option value="<?= e($sel) ?>" <?= $filters['status_seleksi'] === $sel ? 'selected' : '' ?>>
                            <?= e(label_status_seleksi($sel)[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold flex-grow-1">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
                <a href="<?= e(url('admin/siswa.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Daftar Calon Siswa (<?= count($pendaftarList) ?>)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Daftar</th>
                    <th>Calon Siswa</th>
                    <th>Asal Sekolah</th>
                    <th>Jurusan</th>
                    <th>Berkas</th>
                    <th>Status Verifikasi</th>
                    <th>Hasil Seleksi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendaftarList)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pendaftar sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendaftarList as $row): ?>
                        <?php
                        [$stLabel, $stBadge] = label_status_pendaftaran($row['status_pendaftaran']);
                        [$selLabel, $selBadge] = label_status_seleksi($row['status_seleksi']);
                        ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($row['no_pendaftaran']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                                <div class="small text-muted">NISN: <?= e($row['nisn']) ?> &bull; <?= e($row['no_hp']) ?></div>
                            </td>
                            <td class="small"><?= e($row['asal_sekolah']) ?></td>
                            <td><span class="badge text-bg-light border text-dark"><?= e($row['kode_jurusan']) ?></span></td>
                            <td class="small"><?= (int) $row['total_dokumen'] ?>/5 (Valid: <?= (int) $row['total_dokumen_valid'] ?>)</td>
                            <td><span class="badge text-bg-<?= e($stBadge) ?>"><?= e($stLabel) ?></span></td>
                            <td><span class="badge text-bg-<?= e($selBadge) ?>"><?= e($selLabel) ?></span></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(url('admin/siswa_detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-primary" title="Periksa & Verifikasi">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(url('admin/siswa_edit.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-outline-secondary" title="Edit Biodata">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="pendaftaran_id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-confirm="Hapus akun dan seluruh data pendaftaran <?= e($row['nama_lengkap']) ?>?">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

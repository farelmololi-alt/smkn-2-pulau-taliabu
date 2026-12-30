<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');
$pengaturan = get_pengaturan($conn);

$jurusanFilter = (int) ($_GET['jurusan_id'] ?? 0);
$seleksiFilter = trim($_GET['status_seleksi'] ?? '');
$returnQuery = http_build_query(array_filter([
    'jurusan_id'     => $jurusanFilter > 0 ? $jurusanFilter : null,
    'status_seleksi' => $seleksiFilter !== '' ? $seleksiFilter : null,
], static fn($v) => $v !== null));
$redirectTarget = 'admin/seleksi.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pendaftaranId = (int) ($_POST['pendaftaran_id'] ?? 0);
    $statusSeleksi = $_POST['status_seleksi'] ?? 'belum_diseleksi';
    $catatanSeleksi = trim((string) ($_POST['catatan_seleksi'] ?? ''));

    if (!in_array($statusSeleksi, ['belum_diseleksi', 'diterima', 'tidak_diterima'], true)) {
        $statusSeleksi = 'belum_diseleksi';
    }

    $data = get_pendaftaran_by_id($conn, $pendaftaranId);
    if ($data) {
        if ($statusSeleksi === 'diterima') {
            if ($data['status_pendaftaran'] !== 'terverifikasi') {
                set_flash('danger', 'Peserta harus berstatus Terverifikasi sebelum ditetapkan Diterima.');
                redirect($redirectTarget);
            }
            [$penuh, $terisi, $kuota, $kodeJur] = cek_kuota_jurusan_penuh($conn, (int) $data['jurusan_id'], $pendaftaranId);
            if ($penuh) {
                set_flash('danger', 'Kuota jurusan ' . $kodeJur . ' sudah penuh (' . $terisi . '/' . $kuota . ').');
                redirect($redirectTarget);
            }
        }

        $stmt = $conn->prepare('UPDATE pendaftaran SET status_seleksi = ?, catatan_seleksi = ?, diseleksi_oleh = ?, tanggal_seleksi = NOW() WHERE id = ?');
        $stmt->bind_param('ssii', $statusSeleksi, $catatanSeleksi, $user['id'], $pendaftaranId);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Status seleksi untuk ' . $data['nama_lengkap'] . ' berhasil diperbarui.');
    }
    redirect($redirectTarget);
}

$list = query_daftar_pendaftar($conn, [
    'status_pendaftaran' => 'terverifikasi',
    'jurusan_id'         => $jurusanFilter,
    'status_seleksi'     => $seleksiFilter,
]);
$jurusanList = hitung_ringkasan_jurusan($conn, false);

$pageTitle = 'Kelola Hasil Seleksi';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="alert alert-light border shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div class="small">
        Status Pengumuman Siswa Saat Ini:
        <?php if ($pengaturan['status_pengumuman'] === 'tampil'): ?>
            <span class="badge text-bg-success ms-1">SUDAH DIPUBLIKASIKAN</span>
        <?php else: ?>
            <span class="badge text-bg-secondary ms-1">MASIH TERSEMBUNYI</span>
        <?php endif; ?>
    </div>
    <a href="<?= e(url('admin/pengaturan.php')) ?>" class="btn btn-sm btn-outline-primary fw-semibold">
        Atur Publikasi Pengumuman &rarr;
    </a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($jurusanList as $j): ?>
        <div class="col-md-4">
            <div class="card stat-card">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><?= e($j['kode_jurusan']) ?></span>
                        <span class="badge text-bg-light border text-dark">
                            Diterima: <?= (int) $j['total_diterima'] ?> / <?= (int) $j['kuota'] ?>
                        </span>
                    </div>
                    <div class="small text-muted">Sisa kuota: <?= (int) $j['sisa_kuota'] ?> siswa</div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form method="GET" class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Filter Jurusan</label>
                <select name="jurusan_id" class="form-select form-select-sm">
                    <option value="0">Semua Jurusan</option>
                    <?php foreach ($jurusanList as $j): ?>
                        <option value="<?= (int) $j['id'] ?>" <?= $jurusanFilter === (int) $j['id'] ? 'selected' : '' ?>>
                            <?= e($j['kode_jurusan'] . ' - ' . $j['nama_jurusan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Status Seleksi</label>
                <select name="status_seleksi" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['belum_diseleksi', 'diterima', 'tidak_diterima'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $seleksiFilter === $st ? 'selected' : '' ?>>
                            <?= e(label_status_seleksi($st)[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Tampilkan</button>
                <a href="<?= e(url('admin/seleksi.php')) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Peserta Terverifikasi Siap Seleksi (<?= count($list) ?>)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. Daftar</th>
                    <th>Nama & Jurusan</th>
                    <th>Jawaban Tanya Jawab</th>
                    <th style="width: 36%;">Keputusan Seleksi Cepat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pendaftar berstatus Terverifikasi.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $row): ?>
                        <?php $jawaban = get_semua_jawaban_pendaftar($conn, (int) $row['id']); ?>
                        <tr>
                            <td class="fw-semibold small"><?= e($row['no_pendaftaran']) ?></td>
                            <td>
                                <div class="fw-bold"><?= e($row['nama_lengkap']) ?></div>
                                <div class="small text-muted">
                                    <span class="badge text-bg-light border text-dark"><?= e($row['kode_jurusan']) ?></span>
                                    &bull; <?= e($row['asal_sekolah']) ?>
                                </div>
                                <a href="<?= e(url('admin/siswa_detail.php?id=' . (int) $row['id'])) ?>" class="small">Lihat detail lengkap &rarr;</a>
                            </td>
                            <td class="small">
                                <?php if (empty($jawaban)): ?>
                                    <span class="text-muted">Belum ada jawaban</span>
                                <?php else: ?>
                                    <?php foreach (array_slice($jawaban, 0, 2) as $jItem): ?>
                                        <div class="mb-1">
                                            <strong><?= e(potong_teks($jItem['pertanyaan'], 45)) ?></strong><br>
                                            <span class="text-muted"><?= e(potong_teks($jItem['jawaban'], 85)) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (count($jawaban) > 2): ?>
                                        <a href="<?= e(url('admin/siswa_detail.php?id=' . (int) $row['id'])) ?>" class="small fw-semibold">
                                            +<?= count($jawaban) - 2 ?> jawaban lainnya...
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="d-flex flex-column gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="pendaftaran_id" value="<?= (int) $row['id'] ?>">
                                    <div class="d-flex gap-1">
                                        <select name="status_seleksi" class="form-select form-select-sm">
                                            <option value="belum_diseleksi" <?= $row['status_seleksi'] === 'belum_diseleksi' ? 'selected' : '' ?>>Belum Diseleksi</option>
                                            <option value="diterima" <?= $row['status_seleksi'] === 'diterima' ? 'selected' : '' ?>>Diterima</option>
                                            <option value="tidak_diterima" <?= $row['status_seleksi'] === 'tidak_diterima' ? 'selected' : '' ?>>Tidak Diterima</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-success fw-semibold flex-shrink-0">Simpan</button>
                                    </div>
                                    <input type="text" name="catatan_seleksi" class="form-control form-control-sm" value="<?= e($row['catatan_seleksi'] ?? '') ?>" placeholder="Catatan seleksi (opsional)">
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

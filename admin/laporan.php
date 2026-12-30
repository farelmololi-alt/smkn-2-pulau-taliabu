<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');
$pengaturan = get_pengaturan($conn);

$filters = [
    'jurusan_id'         => (int) ($_GET['jurusan_id'] ?? 0),
    'status_pendaftaran' => trim($_GET['status_pendaftaran'] ?? ''),
    'status_seleksi'     => trim($_GET['status_seleksi'] ?? ''),
];

$list = query_daftar_pendaftar($conn, $filters);
$jurusanList = hitung_ringkasan_jurusan($conn, false);
$csvQuery = http_build_query($filters);

$pageTitle = 'Laporan & Cetak SPMB';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<form method="GET" class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body">
        <div class="row g-2 align-items-end">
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
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status Verifikasi</label>
                <select name="status_pendaftaran" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['draft', 'menunggu_verifikasi', 'perlu_perbaikan', 'terverifikasi'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status_pendaftaran'] === $st ? 'selected' : '' ?>>
                            <?= e(label_status_pendaftaran($st)[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Hasil Seleksi</label>
                <select name="status_seleksi" class="form-select form-select-sm">
                    <option value="">Semua Hasil</option>
                    <?php foreach (['belum_diseleksi', 'diterima', 'tidak_diterima'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filters['status_seleksi'] === $st ? 'selected' : '' ?>>
                            <?= e(label_status_seleksi($st)[0]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary fw-semibold">Terapkan</button>
                <button type="button" class="btn btn-sm btn-dark fw-semibold" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Cetak
                </button>
                <a href="<?= e(url('admin/laporan_csv.php?' . $csvQuery)) ?>" class="btn btn-sm btn-success fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> CSV
                </a>
            </div>
        </div>
    </div>
</form>

<div class="print-sheet shadow-sm">
    <div class="kop-surat text-center">
        <div class="small text-uppercase fw-semibold">Laporan Sistem Penerimaan Murid Baru (SPMB)</div>
        <h4 class="fw-bold mb-0"><?= e(strtoupper($pengaturan['nama_sekolah'])) ?></h4>
        <div class="small text-muted">Tahun Ajaran <?= e($pengaturan['tahun_ajaran']) ?> &bull; Dicetak: <?= e(format_tanggal(date('Y-m-d H:i:s'), true)) ?></div>
    </div>

    <h6 class="fw-bold mb-2">Rekapitulasi Kuota Per Jurusan</h6>
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Jurusan</th>
                    <th>Kuota</th>
                    <th>Total Pendaftar</th>
                    <th>Terverifikasi</th>
                    <th>Diterima</th>
                    <th>Sisa Kuota</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jurusanList as $j): ?>
                    <tr>
                        <td class="fw-bold"><?= e($j['kode_jurusan']) ?></td>
                        <td><?= e($j['nama_jurusan']) ?></td>
                        <td><?= (int) $j['kuota'] ?></td>
                        <td><?= (int) $j['total_pendaftar'] ?></td>
                        <td><?= (int) $j['total_terverifikasi'] ?></td>
                        <td class="fw-bold text-success"><?= (int) $j['total_diterima'] ?></td>
                        <td><?= (int) $j['sisa_kuota'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h6 class="fw-bold mb-2">Daftar Calon Murid Baru (<?= count($list) ?> Data)</h6>
    <?php
    $filterLabels = [];
    if ($filters['jurusan_id'] > 0) {
        foreach ($jurusanList as $j) {
            if ((int) $j['id'] === $filters['jurusan_id']) {
                $filterLabels[] = 'Jurusan: ' . $j['kode_jurusan'];
                break;
            }
        }
    }
    if ($filters['status_pendaftaran'] !== '') {
        $filterLabels[] = 'Verifikasi: ' . label_status_pendaftaran($filters['status_pendaftaran'])[0];
    }
    if ($filters['status_seleksi'] !== '') {
        $filterLabels[] = 'Seleksi: ' . label_status_seleksi($filters['status_seleksi'])[0];
    }
    ?>
    <?php if (!empty($filterLabels)): ?>
        <div class="small text-muted mb-2">Filter aktif: <?= e(implode(' | ', $filterLabels)) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table table-bordered table-sm align-middle">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>No. Pendaftaran</th>
                    <th>NISN</th>
                    <th>Nama Lengkap</th>
                    <th>JK</th>
                    <th>Asal Sekolah</th>
                    <th>Jurusan</th>
                    <th>Verifikasi</th>
                    <th>Hasil Seleksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">Tidak ada data pendaftar.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($row['no_pendaftaran']) ?></td>
                            <td><?= e($row['nisn']) ?></td>
                            <td><?= e($row['nama_lengkap']) ?></td>
                            <td><?= e($row['jenis_kelamin']) ?></td>
                            <td><?= e($row['asal_sekolah']) ?></td>
                            <td><?= e($row['kode_jurusan']) ?></td>
                            <td><?= e(label_status_pendaftaran($row['status_pendaftaran'])[0]) ?></td>
                            <td class="fw-semibold"><?= e(label_status_seleksi($row['status_seleksi'])[0]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

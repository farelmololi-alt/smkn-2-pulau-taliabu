<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('admin');
$pengaturan = get_pengaturan($conn);
$jurusanList = hitung_ringkasan_jurusan($conn, false);

$statsRes = $conn->query("
    SELECT
        COUNT(*) AS total_pendaftar,
        SUM(CASE WHEN status_pendaftaran = 'menunggu_verifikasi' THEN 1 ELSE 0 END) AS menunggu_verifikasi,
        SUM(CASE WHEN status_pendaftaran = 'perlu_perbaikan' THEN 1 ELSE 0 END) AS perlu_perbaikan,
        SUM(CASE WHEN status_pendaftaran = 'terverifikasi' THEN 1 ELSE 0 END) AS terverifikasi,
        SUM(CASE WHEN status_seleksi = 'diterima' THEN 1 ELSE 0 END) AS diterima
    FROM pendaftaran
");
$stats = $statsRes->fetch_assoc() ?: [];

$antreanVerifikasi = query_daftar_pendaftar($conn, ['status_pendaftaran' => 'menunggu_verifikasi']);

$pageTitle = 'Dashboard Panitia SPMB';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<!-- Banner Kendali Khusus Admin (Kontras dengan User) -->
<div class="admin-control-banner shadow-sm mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <span class="badge bg-info text-dark mb-2">ADMINISTRATOR &bull; TA <?= e($pengaturan['tahun_ajaran']) ?></span>
            <h4 class="fw-bold mb-1">Pusat Pengelolaan SPMB <?= e($pengaturan['nama_sekolah']) ?></h4>
            <div class="small text-secondary">
                Pendaftaran:
                <strong class="<?= $pengaturan['status_pendaftaran'] === 'buka' ? 'text-success' : 'text-danger' ?>">
                    <?= $pengaturan['status_pendaftaran'] === 'buka' ? 'DIBUKA' : 'DITUTUP' ?>
                </strong>
                &bull; Pengumuman Hasil:
                <strong class="<?= $pengaturan['status_pengumuman'] === 'tampil' ? 'text-info' : 'text-warning' ?>">
                    <?= $pengaturan['status_pengumuman'] === 'tampil' ? 'DIPUBLIKASIKAN' : 'TERSEMBUNYI' ?>
                </strong>
            </div>
        </div>
        <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-sm btn-primary fw-semibold">
                <i class="bi bi-file-earmark-check me-1"></i> Verifikasi Berkas
            </a>
            <a href="<?= e(url('admin/seleksi.php')) ?>" class="btn btn-sm btn-info text-dark fw-semibold">
                <i class="bi bi-award me-1"></i> Kelola Seleksi
            </a>
            <a href="<?= e(url('admin/pengaturan.php')) ?>" class="btn btn-sm btn-outline-light">
                <i class="bi bi-gear me-1"></i> Pengaturan
            </a>
        </div>
    </div>
</div>

<!-- Ringkasan Statistik Operasional -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="small text-muted">Total Pendaftar</div>
                <div class="fs-2 fw-bold text-primary"><?= (int) ($stats['total_pendaftar'] ?? 0) ?></div>
                <div class="small text-muted">Mengisi formulir</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100" style="border-top-color: #f59e0b;">
            <div class="card-body">
                <div class="small text-muted">Menunggu Verifikasi</div>
                <div class="fs-2 fw-bold text-warning"><?= (int) ($stats['menunggu_verifikasi'] ?? 0) ?></div>
                <div class="small text-muted">Antrean pemeriksaan berkas</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100" style="border-top-color: #06b6d4;">
            <div class="card-body">
                <div class="small text-muted">Berkas Terverifikasi</div>
                <div class="fs-2 fw-bold text-info"><?= (int) ($stats['terverifikasi'] ?? 0) ?></div>
                <div class="small text-muted">Siap dinilai tanya jawabnya</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card h-100" style="border-top-color: #16a34a;">
            <div class="card-body">
                <div class="small text-muted">Dinyatakan Diterima</div>
                <div class="fs-2 fw-bold text-success"><?= (int) ($stats['diterima'] ?? 0) ?></div>
                <div class="small text-muted">Perlu Perbaikan: <?= (int) ($stats['perlu_perbaikan'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Kiri: Antrean Verifikasi Berkas -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i>Antrean Menunggu Verifikasi Berkas</h6>
                <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-sm btn-outline-light">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($antreanVerifikasi)): ?>
                    <div class="p-4 text-center text-muted small">Tidak ada pendaftar yang menunggu verifikasi saat ini.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No. Pendaftaran</th>
                                    <th>Nama Calon Siswa</th>
                                    <th>Jurusan</th>
                                    <th>Berkas</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($antreanVerifikasi, 0, 8) as $row): ?>
                                    <tr>
                                        <td class="fw-semibold small"><?= e($row['no_pendaftaran']) ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                                            <div class="small text-muted">NISN: <?= e($row['nisn']) ?></div>
                                        </td>
                                        <td><span class="badge text-bg-dark"><?= e($row['kode_jurusan']) ?></span></td>
                                        <td class="small"><?= (int) $row['total_dokumen'] ?>/5 berkas &bull; <?= (int) $row['total_jawaban'] ?> jwb</td>
                                        <td class="text-end">
                                            <a href="<?= e(url('admin/siswa_detail.php?id=' . (int) $row['id'])) ?>" class="btn btn-sm btn-primary">
                                                Periksa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kanan: Ringkasan Kuota & Menu Cepat Panitia -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 text-info me-2"></i>Kuota Jurusan</h6>
                <a href="<?= e(url('admin/jurusan.php')) ?>" class="btn btn-sm btn-outline-light">Kelola</a>
            </div>
            <div class="card-body d-flex flex-column gap-3">
                <?php foreach ($jurusanList as $j): ?>
                    <?php $persen = $j['kuota'] > 0 ? min(100, (int) round(($j['total_diterima'] / $j['kuota']) * 100)) : 0; ?>
                    <div class="border rounded p-2 px-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold small"><?= e($j['kode_jurusan']) ?> &mdash; <?= e(potong_teks($j['nama_jurusan'], 22)) ?></span>
                            <span class="badge text-bg-secondary"><?= (int) $j['total_diterima'] ?>/<?= (int) $j['kuota'] ?></span>
                        </div>
                        <div class="progress mb-1" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: <?= $persen ?>%;"></div>
                        </div>
                        <div class="small text-muted" style="font-size: 0.75rem;">
                            Pendaftar: <?= (int) $j['total_pendaftar'] ?> &bull; Sisa Kuota: <?= (int) $j['sisa_kuota'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-dark text-white py-2 fw-bold small">Pintasan Administrasi</div>
            <div class="list-group list-group-flush small">
                <a href="<?= e(url('admin/siswa.php')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people me-2"></i>Kelola Data Calon Siswa</span>
                    <span>&rarr;</span>
                </a>
                <a href="<?= e(url('admin/pertanyaan.php')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-chat-left-text me-2"></i>Kelola Pertanyaan Tanya Jawab</span>
                    <span>&rarr;</span>
                </a>
                <a href="<?= e(url('admin/laporan.php')) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-printer me-2"></i>Cetak & Ekspor Laporan CSV</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

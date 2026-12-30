<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

if (!$pendaftaran || $pengaturan['status_pengumuman'] !== 'tampil' || $pendaftaran['status_seleksi'] !== 'diterima') {
    set_flash('warning', 'Bukti kelulusan hanya tersedia setelah pengumuman dibuka dan Anda dinyatakan diterima.');
    redirect('siswa/hasil_seleksi.php');
}

$docs = get_dokumen_by_pendaftaran($conn, (int) $pendaftaran['id']);
$pasFoto = $docs['pas_foto'] ?? null;

$pageTitle = 'Cetak Bukti Kelulusan';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= e(url('siswa/hasil_seleksi.php')) ?>" class="btn btn-outline-secondary">&larr; Kembali</a>
    <button type="button" class="btn btn-success fw-semibold" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF Bukti Lulus
    </button>
</div>

<div class="print-sheet shadow-sm">
    <div class="kop-surat text-center">
        <div class="small text-uppercase fw-semibold">Pemerintah Provinsi Maluku Utara &mdash; Dinas Pendidikan</div>
        <h4 class="fw-bold mb-0"><?= e(strtoupper($pengaturan['nama_sekolah'])) ?></h4>
        <div class="small text-muted">Panitia Sistem Penerimaan Murid Baru (SPMB) Tahun Ajaran <?= e($pengaturan['tahun_ajaran']) ?></div>
    </div>

    <h5 class="text-center fw-bold text-decoration-underline mb-4">SURAT KETERANGAN LULUS SELEKSI SPMB</h5>

    <p>Panitia Sistem Penerimaan Murid Baru (SPMB) <strong><?= e($pengaturan['nama_sekolah']) ?></strong> Tahun Ajaran <?= e($pengaturan['tahun_ajaran']) ?> menyatakan bahwa calon peserta didik berikut:</p>

    <div class="row g-3 align-items-center mb-4">
        <div class="col-md-9">
            <table class="table table-bordered table-sm mb-0">
                <tr>
                    <th style="width: 35%;">Nomor Pendaftaran</th>
                    <td class="fw-bold"><?= e($pendaftaran['no_pendaftaran']) ?></td>
                </tr>
                <tr>
                    <th>Nama Lengkap</th>
                    <td class="fw-bold"><?= e($pendaftaran['nama_lengkap']) ?></td>
                </tr>
                <tr>
                    <th>NISN</th>
                    <td><?= e($pendaftaran['nisn']) ?></td>
                </tr>
                <tr>
                    <th>Tempat, Tanggal Lahir</th>
                    <td><?= e($pendaftaran['tempat_lahir']) ?>, <?= e(format_tanggal($pendaftaran['tanggal_lahir'])) ?></td>
                </tr>
                <tr>
                    <th>Asal Sekolah</th>
                    <td><?= e($pendaftaran['asal_sekolah']) ?></td>
                </tr>
                <tr>
                    <th>Hasil Seleksi</th>
                    <td><span class="badge text-bg-success fs-6">DITERIMA</span></td>
                </tr>
                <tr>
                    <th>Kompetensi Keahlian</th>
                    <td class="fw-bold"><?= e($pendaftaran['kode_jurusan'] . ' - ' . $pendaftaran['nama_jurusan']) ?></td>
                </tr>
            </table>
        </div>
        <div class="col-md-3 text-center">
            <?php if ($pasFoto): ?>
                <img src="<?= e(url('uploads/dokumen/' . $pasFoto['nama_file'])) ?>" alt="Pas Foto" class="img-thumbnail" style="max-height: 165px; object-fit: cover;">
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($pengaturan['pesan_pengumuman'])): ?>
        <div class="alert alert-light border mb-4">
            <strong>Keterangan Daftar Ulang:</strong><br>
            <?= nl2br(e($pengaturan['pesan_pengumuman'])) ?>
        </div>
    <?php endif; ?>

    <div class="row mt-4 pt-3">
        <div class="col-6 small text-muted">
            Tanggal Ditetapkan: <?= e(format_tanggal($pendaftaran['tanggal_seleksi'] ?: date('Y-m-d'))) ?>
        </div>
        <div class="col-6 text-end small">
            Pulau Taliabu, <?= e(format_tanggal(date('Y-m-d'))) ?><br>
            <strong>Ketua Panitia SPMB <?= e($pengaturan['nama_sekolah']) ?></strong>
            <div class="mt-5 pt-2">_____________________________</div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

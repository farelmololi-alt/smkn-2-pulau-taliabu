<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

if (!$pendaftaran) {
    set_flash('warning', 'Silakan lengkapi formulir pendaftaran terlebih dahulu untuk melihat Kartu Pendaftaran.');
    redirect('siswa/formulir.php');
}

$docs = get_dokumen_by_pendaftaran($conn, (int) $pendaftaran['id']);
$pasFoto = $docs['pas_foto'] ?? null;
[$statusLabel, $statusBadge] = label_status_pendaftaran($pendaftaran['status_pendaftaran']);

$pageTitle = 'Kartu Bukti Pendaftaran';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <p class="text-muted mb-0">Cetak atau simpan halaman ini sebagai PDF untuk bukti pendaftaran Anda.</p>
    <button type="button" class="btn btn-primary fw-semibold" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
    </button>
</div>

<?php if ($pendaftaran['status_pendaftaran'] !== 'terverifikasi'): ?>
    <div class="alert alert-warning small no-print">
        <i class="bi bi-info-circle me-1"></i>
        Status berkas Anda saat ini: <strong><?= e($statusLabel) ?></strong>. Kartu bukti pendaftaran resmi berlaku penuh setelah berkas dinyatakan <strong>Terverifikasi</strong> oleh panitia.
    </div>
<?php endif; ?>

<div class="print-sheet shadow-sm">
    <div class="kop-surat text-center">
        <div class="small text-uppercase fw-semibold">Pemerintah Provinsi Maluku Utara &mdash; Dinas Pendidikan</div>
        <h4 class="fw-bold mb-0"><?= e(strtoupper($pengaturan['nama_sekolah'])) ?></h4>
        <div class="small text-muted">Panitia Sistem Penerimaan Murid Baru (SPMB) Tahun Ajaran <?= e($pengaturan['tahun_ajaran']) ?></div>
    </div>

    <h5 class="text-center fw-bold text-decoration-underline mb-4">KARTU BUKTI PENDAFTARAN CALON MURID BARU</h5>

    <div class="row g-4 align-items-start">
        <div class="col-md-9">
            <table class="table table-bordered table-sm mb-0">
                <tr>
                    <th style="width: 35%;">Nomor Pendaftaran</th>
                    <td class="fw-bold fs-6"><?= e($pendaftaran['no_pendaftaran']) ?></td>
                </tr>
                <tr>
                    <th>Nama Lengkap</th>
                    <td><?= e($pendaftaran['nama_lengkap']) ?></td>
                </tr>
                <tr>
                    <th>NISN / NIK</th>
                    <td><?= e($pendaftaran['nisn']) ?> / <?= e($pendaftaran['nik']) ?></td>
                </tr>
                <tr>
                    <th>Tempat, Tanggal Lahir</th>
                    <td><?= e($pendaftaran['tempat_lahir']) ?>, <?= e(format_tanggal($pendaftaran['tanggal_lahir'])) ?></td>
                </tr>
                <tr>
                    <th>Jenis Kelamin / Agama</th>
                    <td><?= $pendaftaran['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> / <?= e($pendaftaran['agama']) ?></td>
                </tr>
                <tr>
                    <th>Asal Sekolah</th>
                    <td><?= e($pendaftaran['asal_sekolah']) ?> (Lulus <?= e((string) $pendaftaran['tahun_lulus']) ?>)</td>
                </tr>
                <tr>
                    <th>Nomor HP</th>
                    <td><?= e($pendaftaran['no_hp']) ?> (Ortu: <?= e($pendaftaran['no_hp_ortu']) ?>)</td>
                </tr>
                <tr>
                    <th>Alamat</th>
                    <td><?= e($pendaftaran['alamat']) ?></td>
                </tr>
                <tr>
                    <th>Kompetensi Keahlian Pilihan</th>
                    <td class="fw-bold"><?= e($pendaftaran['kode_jurusan'] . ' - ' . $pendaftaran['nama_jurusan']) ?></td>
                </tr>
                <tr>
                    <th>Status Berkas</th>
                    <td><span class="badge text-bg-<?= e($statusBadge) ?>"><?= e($statusLabel) ?></span></td>
                </tr>
            </table>
        </div>
        <div class="col-md-3 text-center">
            <div class="border rounded p-2 bg-light d-inline-block" style="width: 140px; min-height: 175px;">
                <?php if ($pasFoto): ?>
                    <img src="<?= e(url('uploads/dokumen/' . $pasFoto['nama_file'])) ?>" alt="Pas Foto" class="img-fluid" style="max-height: 165px; object-fit: cover;">
                <?php else: ?>
                    <div class="text-muted small py-5">Pas Foto<br>Belum Diunggah</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row mt-4 pt-3">
        <div class="col-6 small text-muted">
            Dicetak pada: <?= e(format_tanggal(date('Y-m-d H:i:s'), true)) ?><br>
            * Simpan kartu ini sebagai bukti pendaftaran resmi.
        </div>
        <div class="col-6 text-end small">
            Pulau Taliabu, <?= e(format_tanggal(date('Y-m-d'))) ?><br>
            <strong>Panitia SPMB <?= e($pengaturan['nama_sekolah']) ?></strong>
            <div class="mt-5 pt-2">_____________________________</div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

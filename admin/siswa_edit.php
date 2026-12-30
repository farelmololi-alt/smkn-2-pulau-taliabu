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

$jurusanList = hitung_ringkasan_jurusan($conn, false);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $jurusanId     = (int) ($_POST['jurusan_id'] ?? 0);
    $nisn          = trim($_POST['nisn'] ?? '');
    $nik           = trim($_POST['nik'] ?? '');
    $namaLengkap   = trim($_POST['nama_lengkap'] ?? '');
    $jenisKelamin  = $_POST['jenis_kelamin'] ?? '';
    $tempatLahir   = trim($_POST['tempat_lahir'] ?? '');
    $tanggalLahir  = trim($_POST['tanggal_lahir'] ?? '');
    $agama         = trim($_POST['agama'] ?? '');
    $alamat        = trim($_POST['alamat'] ?? '');
    $noHp          = trim($_POST['no_hp'] ?? '');
    $namaAyah      = trim($_POST['nama_ayah'] ?? '');
    $pekerjaanAyah = trim($_POST['pekerjaan_ayah'] ?? '');
    $namaIbu       = trim($_POST['nama_ibu'] ?? '');
    $pekerjaanIbu  = trim($_POST['pekerjaan_ibu'] ?? '');
    $noHpOrtu      = trim($_POST['no_hp_ortu'] ?? '');
    $asalSekolah   = trim($_POST['asal_sekolah'] ?? '');
    $tahunLulus    = trim($_POST['tahun_lulus'] ?? '');
    $nilaiInput    = trim($_POST['nilai_rata_rapor'] ?? '');

    [$errors, $nilaiRapor] = validasi_biodata_pendaftaran($conn, $_POST, $id, false);

    if (empty($errors) && $pendaftaran['status_seleksi'] === 'diterima' && $jurusanId !== (int) $pendaftaran['jurusan_id']) {
        [$penuh, $terisi, $kuota, $kodeJur] = cek_kuota_jurusan_penuh($conn, $jurusanId, $id);
        if ($penuh) {
            $errors[] = 'Tidak dapat memindahkan siswa yang sudah diterima ke jurusan ' . $kodeJur . ' karena kuotanya sudah penuh (' . $terisi . '/' . $kuota . ').';
        }
    }

    if (empty($errors)) {
        $sql = "
            UPDATE pendaftaran SET
                jurusan_id = ?, nisn = ?, nik = ?, nama_lengkap = ?, jenis_kelamin = ?,
                tempat_lahir = ?, tanggal_lahir = ?, agama = ?, alamat = ?, no_hp = ?,
                nama_ayah = ?, pekerjaan_ayah = ?, nama_ibu = ?, pekerjaan_ibu = ?, no_hp_ortu = ?,
                asal_sekolah = ?, tahun_lulus = ?, nilai_rata_rapor = ?
            WHERE id = ?
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'isssssssssssssssssi',
            $jurusanId, $nisn, $nik, $namaLengkap, $jenisKelamin,
            $tempatLahir, $tanggalLahir, $agama, $alamat, $noHp,
            $namaAyah, $pekerjaanAyah, $namaIbu, $pekerjaanIbu, $noHpOrtu,
            $asalSekolah, $tahunLulus, $nilaiRapor, $id
        );
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Biodata calon siswa berhasil diperbarui.');
        redirect('admin/siswa_detail.php?id=' . $id);
    }
}

$pageTitle = 'Edit Biodata Calon Siswa';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="mb-3">
    <a href="<?= e(url('admin/siswa_detail.php?id=' . $id)) ?>" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Detail Siswa</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nomor Pendaftaran</label>
                <input type="text" class="form-control" value="<?= e($pendaftaran['no_pendaftaran']) ?>" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Jurusan Pilihan</label>
                <select name="jurusan_id" class="form-select" required>
                    <?php foreach ($jurusanList as $j): ?>
                        <option value="<?= (int) $j['id'] ?>" <?= (int) $pendaftaran['jurusan_id'] === (int) $j['id'] ? 'selected' : '' ?>>
                            <?= e($j['kode_jurusan'] . ' - ' . $j['nama_jurusan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">NISN</label>
                <input type="text" name="nisn" class="form-control" value="<?= e($pendaftaran['nisn']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">NIK</label>
                <input type="text" name="nik" class="form-control" value="<?= e($pendaftaran['nik']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= e($pendaftaran['nama_lengkap']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select" required>
                    <option value="L" <?= $pendaftaran['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $pendaftaran['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" class="form-control" value="<?= e($pendaftaran['tempat_lahir']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($pendaftaran['tanggal_lahir']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Agama</label>
                <input type="text" name="agama" class="form-control" value="<?= e($pendaftaran['agama']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Alamat</label>
                <input type="text" name="alamat" class="form-control" value="<?= e($pendaftaran['alamat']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">No. HP Siswa</label>
                <input type="text" name="no_hp" class="form-control" value="<?= e($pendaftaran['no_hp']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nama Ayah</label>
                <input type="text" name="nama_ayah" class="form-control" value="<?= e($pendaftaran['nama_ayah']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Pekerjaan Ayah</label>
                <input type="text" name="pekerjaan_ayah" class="form-control" value="<?= e($pendaftaran['pekerjaan_ayah']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">No. HP Orang Tua</label>
                <input type="text" name="no_hp_ortu" class="form-control" value="<?= e($pendaftaran['no_hp_ortu']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nama Ibu</label>
                <input type="text" name="nama_ibu" class="form-control" value="<?= e($pendaftaran['nama_ibu']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Pekerjaan Ibu</label>
                <input type="text" name="pekerjaan_ibu" class="form-control" value="<?= e($pendaftaran['pekerjaan_ibu']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Asal Sekolah</label>
                <input type="text" name="asal_sekolah" class="form-control" value="<?= e($pendaftaran['asal_sekolah']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tahun Lulus</label>
                <input type="number" name="tahun_lulus" class="form-control" value="<?= e((string) $pendaftaran['tahun_lulus']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Nilai Rata-rata Rapor</label>
                <input type="number" step="0.01" name="nilai_rata_rapor" class="form-control" value="<?= e((string) ($pendaftaran['nilai_rata_rapor'] ?? '')) ?>">
            </div>
        </div>
        <div class="mt-4 pt-3 border-top text-end">
            <button type="submit" class="btn btn-primary fw-semibold px-4">Simpan Perubahan Biodata</button>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

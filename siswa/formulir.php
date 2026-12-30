<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);
$jurusanList = hitung_ringkasan_jurusan($conn, true);

$isLocked = false;
$lockReason = '';
if ($pendaftaran && in_array($pendaftaran['status_pendaftaran'], ['menunggu_verifikasi', 'terverifikasi'], true)) {
    $isLocked = true;
    $lockReason = 'Formulir terkunci karena pendaftaran sudah dikirim/terverifikasi. Hubungi panitia jika ada data yang harus diubah.';
} elseif (!$pendaftaran && $pengaturan['status_pendaftaran'] !== 'buka') {
    $isLocked = true;
    $lockReason = 'Pendaftaran calon siswa baru saat ini sedang ditutup.';
}

$errors = [];
$form = [
    'jurusan_id'      => $pendaftaran['jurusan_id'] ?? '',
    'nisn'            => $pendaftaran['nisn'] ?? '',
    'nik'             => $pendaftaran['nik'] ?? '',
    'nama_lengkap'    => $pendaftaran['nama_lengkap'] ?? $user['nama_lengkap'],
    'jenis_kelamin'   => $pendaftaran['jenis_kelamin'] ?? '',
    'tempat_lahir'    => $pendaftaran['tempat_lahir'] ?? '',
    'tanggal_lahir'   => $pendaftaran['tanggal_lahir'] ?? '',
    'agama'           => $pendaftaran['agama'] ?? '',
    'alamat'          => $pendaftaran['alamat'] ?? '',
    'no_hp'           => $pendaftaran['no_hp'] ?? $user['no_hp'],
    'nama_ayah'       => $pendaftaran['nama_ayah'] ?? '',
    'pekerjaan_ayah'  => $pendaftaran['pekerjaan_ayah'] ?? '',
    'nama_ibu'        => $pendaftaran['nama_ibu'] ?? '',
    'pekerjaan_ibu'   => $pendaftaran['pekerjaan_ibu'] ?? '',
    'no_hp_ortu'      => $pendaftaran['no_hp_ortu'] ?? '',
    'asal_sekolah'    => $pendaftaran['asal_sekolah'] ?? '',
    'tahun_lulus'     => $pendaftaran['tahun_lulus'] ?? date('Y'),
    'nilai_rata_rapor'=> $pendaftaran['nilai_rata_rapor'] ?? '',
];

$preselectedJurusanName = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$isLocked && isset($_GET['jurusan_id'])) {
    $preselectId = (int) $_GET['jurusan_id'];
    foreach ($jurusanList as $jItem) {
        if ((int) $jItem['id'] === $preselectId) {
            $form['jurusan_id'] = $preselectId;
            $preselectedJurusanName = $jItem['kode_jurusan'] . ' - ' . $jItem['nama_jurusan'];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($isLocked) {
        set_flash('warning', $lockReason);
        redirect('siswa/formulir.php');
    }

    foreach ($form as $key => $val) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    $jurusanId = (int) $form['jurusan_id'];
    $existingId = $pendaftaran ? (int) $pendaftaran['id'] : 0;
    [$errors, $nilaiRapor] = validasi_biodata_pendaftaran($conn, $form, $existingId, true);

    if (empty($errors)) {
        if ($pendaftaran) {
            $sql = "
                UPDATE pendaftaran SET
                    jurusan_id = ?, nisn = ?, nik = ?, nama_lengkap = ?, jenis_kelamin = ?,
                    tempat_lahir = ?, tanggal_lahir = ?, agama = ?, alamat = ?, no_hp = ?,
                    nama_ayah = ?, pekerjaan_ayah = ?, nama_ibu = ?, pekerjaan_ibu = ?, no_hp_ortu = ?,
                    asal_sekolah = ?, tahun_lulus = ?, nilai_rata_rapor = ?
                WHERE id = ? AND user_id = ?
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'isssssssssssssssssii',
                $jurusanId,
                $form['nisn'],
                $form['nik'],
                $form['nama_lengkap'],
                $form['jenis_kelamin'],
                $form['tempat_lahir'],
                $form['tanggal_lahir'],
                $form['agama'],
                $form['alamat'],
                $form['no_hp'],
                $form['nama_ayah'],
                $form['pekerjaan_ayah'],
                $form['nama_ibu'],
                $form['pekerjaan_ibu'],
                $form['no_hp_ortu'],
                $form['asal_sekolah'],
                $form['tahun_lulus'],
                $nilaiRapor,
                $pendaftaran['id'],
                $user['id']
            );
            $stmt->execute();
            $stmt->close();

            set_flash('success', 'Formulir pendaftaran berhasil diperbarui. Lanjutkan ke tahap Unggah Dokumen.');
        } else {
            $noPendaftaran = generate_no_pendaftaran($conn);
            $sql = "
                INSERT INTO pendaftaran (
                    user_id, jurusan_id, no_pendaftaran, nisn, nik, nama_lengkap, jenis_kelamin,
                    tempat_lahir, tanggal_lahir, agama, alamat, no_hp,
                    nama_ayah, pekerjaan_ayah, nama_ibu, pekerjaan_ibu, no_hp_ortu,
                    asal_sekolah, tahun_lulus, nilai_rata_rapor, status_pendaftaran
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                'iissssssssssssssssss',
                $user['id'],
                $jurusanId,
                $noPendaftaran,
                $form['nisn'],
                $form['nik'],
                $form['nama_lengkap'],
                $form['jenis_kelamin'],
                $form['tempat_lahir'],
                $form['tanggal_lahir'],
                $form['agama'],
                $form['alamat'],
                $form['no_hp'],
                $form['nama_ayah'],
                $form['pekerjaan_ayah'],
                $form['nama_ibu'],
                $form['pekerjaan_ibu'],
                $form['no_hp_ortu'],
                $form['asal_sekolah'],
                $form['tahun_lulus'],
                $nilaiRapor
            );
            $stmt->execute();
            $stmt->close();

            set_flash('success', 'Formulir berhasil disimpan dengan Nomor Pendaftaran ' . $noPendaftaran . '. Silakan unggah 5 dokumen persyaratan.');
        }

        redirect('siswa/dokumen.php');
    }
}

$pageTitle = 'Formulir Pendaftaran & Jurusan';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<?php if ($isLocked): ?>
    <div class="alert alert-info shadow-sm">
        <i class="bi bi-lock-fill me-1"></i> <?= e($lockReason) ?>
    </div>
<?php elseif ($preselectedJurusanName !== ''): ?>
    <div class="alert alert-primary shadow-sm">
        <i class="bi bi-check2-circle me-1"></i>
        Jurusan <strong><?= e($preselectedJurusanName) ?></strong> telah dipilih otomatis. Silakan lengkapi atau periksa formulir Anda di bawah ini lalu klik <strong>Simpan Formulir</strong>.
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali isian berikut:</strong>
        <ul class="mb-0 mt-1 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <?= csrf_field() ?>

        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-diagram-3 me-2"></i>A. Pilihan Kompetensi Keahlian (Pilih 1 Jurusan)</h5>
        <div class="row g-3 mb-4">
            <?php foreach ($jurusanList as $j): ?>
                <div class="col-md-4">
                    <label class="card h-100 border <?= ((int) $form['jurusan_id'] === (int) $j['id']) ? 'border-primary bg-light' : '' ?>" style="cursor: pointer;">
                        <div class="card-body">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jurusan_id" id="jur_<?= (int) $j['id'] ?>" value="<?= (int) $j['id'] ?>"
                                    <?= ((int) $form['jurusan_id'] === (int) $j['id']) ? 'checked' : '' ?>
                                    <?= $isLocked ? 'disabled' : 'required' ?>>
                                <span class="form-check-label fw-bold"><?= e($j['kode_jurusan']) ?></span>
                            </div>
                            <div class="fw-semibold small mt-1"><?= e($j['nama_jurusan']) ?></div>
                            <div class="text-muted mt-1" style="font-size: 0.8rem;"><?= e($j['deskripsi']) ?></div>
                            <div class="mt-2"><span class="badge text-bg-light border text-dark">Kuota: <?= (int) $j['kuota'] ?> | Sisa Resmi: <?= (int) $j['sisa_kuota'] ?></span></div>
                        </div>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-person-vcard me-2"></i>B. Biodata Calon Siswa</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold">NISN <span class="text-danger">*</span></label>
                <input type="text" name="nisn" class="form-control" value="<?= e($form['nisn']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                <input type="text" name="nik" class="form-control" value="<?= e($form['nik']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= e($form['nama_lengkap']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                <select name="jenis_kelamin" class="form-select" <?= $isLocked ? 'disabled' : 'required' ?>>
                    <option value="">-- Pilih --</option>
                    <option value="L" <?= $form['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $form['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Agama <span class="text-danger">*</span></label>
                <select name="agama" class="form-select" <?= $isLocked ? 'disabled' : 'required' ?>>
                    <option value="">-- Pilih --</option>
                    <?php foreach (['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $ag): ?>
                        <option value="<?= e($ag) ?>" <?= $form['agama'] === $ag ? 'selected' : '' ?>><?= e($ag) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                <input type="text" name="tempat_lahir" class="form-control" value="<?= e($form['tempat_lahir']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($form['tanggal_lahir']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nomor HP / WA Siswa <span class="text-danger">*</span></label>
                <input type="text" name="no_hp" class="form-control" value="<?= e($form['no_hp']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Alamat Lengkap Tempat Tinggal <span class="text-danger">*</span></label>
                <textarea name="alamat" class="form-control" rows="2" <?= $isLocked ? 'disabled' : 'required' ?> placeholder="Desa/Kelurahan, Kecamatan, Kabupaten Pulau Taliabu"><?= e($form['alamat']) ?></textarea>
            </div>
        </div>

        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-people me-2"></i>C. Data Orang Tua / Wali</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Ayah / Wali <span class="text-danger">*</span></label>
                <input type="text" name="nama_ayah" class="form-control" value="<?= e($form['nama_ayah']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pekerjaan Ayah <span class="text-danger">*</span></label>
                <input type="text" name="pekerjaan_ayah" class="form-control" value="<?= e($form['pekerjaan_ayah']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Ibu <span class="text-danger">*</span></label>
                <input type="text" name="nama_ibu" class="form-control" value="<?= e($form['nama_ibu']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pekerjaan Ibu <span class="text-danger">*</span></label>
                <input type="text" name="pekerjaan_ibu" class="form-control" value="<?= e($form['pekerjaan_ibu']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nomor HP Orang Tua / Wali <span class="text-danger">*</span></label>
                <input type="text" name="no_hp_ortu" class="form-control" value="<?= e($form['no_hp_ortu']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
        </div>

        <h5 class="fw-bold text-primary mb-3"><i class="bi bi-building me-2"></i>D. Asal Sekolah & Nilai</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Sekolah Asal (SMP / MTs) <span class="text-danger">*</span></label>
                <input type="text" name="asal_sekolah" class="form-control" value="<?= e($form['asal_sekolah']) ?>" <?= $isLocked ? 'disabled' : 'required' ?> placeholder="Contoh: SMP Negeri 1 Taliabu Barat">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tahun Lulus <span class="text-danger">*</span></label>
                <input type="number" name="tahun_lulus" class="form-control" min="2015" max="2035" value="<?= e($form['tahun_lulus']) ?>" <?= $isLocked ? 'disabled' : 'required' ?>>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Rata-Rata Nilai Rapor (Opsional)</label>
                <input type="number" step="0.01" min="0" max="100" name="nilai_rata_rapor" class="form-control" value="<?= e($form['nilai_rata_rapor']) ?>" <?= $isLocked ? 'disabled' : '' ?> placeholder="Contoh: 84.50">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
            <a href="<?= e(url('siswa/dashboard.php')) ?>" class="btn btn-outline-secondary">Kembali</a>
            <?php if (!$isLocked): ?>
                <button type="submit" class="btn btn-primary fw-semibold px-4">
                    <i class="bi bi-save me-1"></i> Simpan Formulir & Lanjut Upload Dokumen
                </button>
            <?php else: ?>
                <a href="<?= e(url('siswa/dokumen.php')) ?>" class="btn btn-primary">Lihat Dokumen &rarr;</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

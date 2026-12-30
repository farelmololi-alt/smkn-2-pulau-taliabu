<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';

$user = require_login('admin');
$pengaturan = get_pengaturan($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan_pengaturan') {
        $namaSekolah       = trim($_POST['nama_sekolah'] ?? SCHOOL_NAME);
        $tahunAjaran       = trim($_POST['tahun_ajaran'] ?? '');
        $statusPendaftaran = ($_POST['status_pendaftaran'] ?? 'buka') === 'tutup' ? 'tutup' : 'buka';
        $statusPengumuman  = ($_POST['status_pengumuman'] ?? 'sembunyi') === 'tampil' ? 'tampil' : 'sembunyi';
        $pesanPengumuman   = trim($_POST['pesan_pengumuman'] ?? '');

        if ($namaSekolah === '' || $tahunAjaran === '') {
            set_flash('danger', 'Nama sekolah dan tahun ajaran wajib diisi.');
            redirect('admin/pengaturan.php');
        }

        $stmt = $conn->prepare('UPDATE pengaturan_spmb SET nama_sekolah = ?, tahun_ajaran = ?, status_pendaftaran = ?, status_pengumuman = ?, pesan_pengumuman = ? WHERE id = ?');
        $stmt->bind_param('sssssi', $namaSekolah, $tahunAjaran, $statusPendaftaran, $statusPengumuman, $pesanPengumuman, $pengaturan['id']);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Pengaturan SPMB berhasil disimpan.');
        redirect('admin/pengaturan.php');
    }

    if ($aksi === 'ubah_password_admin') {
        $passLama = $_POST['password_lama'] ?? '';
        $passBaru = $_POST['password_baru'] ?? '';
        $konfirm  = $_POST['konfirmasi_password'] ?? '';

        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($passLama, $row['password'])) {
            set_flash('danger', 'Password lama Anda tidak cocok.');
        } elseif (strlen($passBaru) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($passBaru !== $konfirm) {
            set_flash('danger', 'Konfirmasi password baru tidak sesuai.');
        } else {
            $hash = password_hash($passBaru, PASSWORD_DEFAULT);
            $upd = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->bind_param('si', $hash, $user['id']);
            $upd->execute();
            $upd->close();
            set_flash('success', 'Password akun Admin berhasil diubah.');
        }
        redirect('admin/pengaturan.php');
    }

    if ($aksi === 'tambah_admin') {
        $nama  = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $noHp  = trim($_POST['no_hp'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $noHp === '' || strlen($pass) < 6) {
            set_flash('danger', 'Isi semua data panitia baru dengan benar (password min. 6 karakter).');
            redirect('admin/pengaturan.php');
        }

        $cek = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $cek->bind_param('s', $email);
        $cek->execute();
        if ($cek->get_result()->fetch_assoc()) {
            $cek->close();
            set_flash('danger', 'Email tersebut sudah terdaftar.');
            redirect('admin/pengaturan.php');
        }
        $cek->close();

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $role = 'admin';
        $ins = $conn->prepare('INSERT INTO users (nama_lengkap, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)');
        $ins->bind_param('sssss', $nama, $email, $noHp, $hash, $role);
        $ins->execute();
        $ins->close();

        set_flash('success', 'Akun Panitia baru berhasil ditambahkan.');
        redirect('admin/pengaturan.php');
    }
}

$pengaturan = get_pengaturan($conn);
$resAdmins = $conn->query("SELECT id, nama_lengkap, email, no_hp, created_at FROM users WHERE role = 'admin' ORDER BY id ASC");
$adminList = [];
while ($adm = $resAdmins->fetch_assoc()) {
    $adminList[] = $adm;
}

$pageTitle = 'Pengaturan SPMB & Akun Panitia';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Pengaturan Jadwal & Pengumuman SPMB</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="simpan_pengaturan">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Sekolah</label>
                        <input type="text" name="nama_sekolah" class="form-control" value="<?= e($pengaturan['nama_sekolah']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tahun Ajaran Aktif</label>
                        <input type="text" name="tahun_ajaran" class="form-control" value="<?= e($pengaturan['tahun_ajaran']) ?>" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status Pendaftaran</label>
                            <select name="status_pendaftaran" class="form-select">
                                <option value="buka" <?= $pengaturan['status_pendaftaran'] === 'buka' ? 'selected' : '' ?>>Dibuka</option>
                                <option value="tutup" <?= $pengaturan['status_pendaftaran'] === 'tutup' ? 'selected' : '' ?>>Ditutup</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Publikasi Pengumuman Hasil</label>
                            <select name="status_pengumuman" class="form-select">
                                <option value="sembunyi" <?= $pengaturan['status_pengumuman'] === 'sembunyi' ? 'selected' : '' ?>>Sembunyikan (Belum Diumumkan)</option>
                                <option value="tampil" <?= $pengaturan['status_pengumuman'] === 'tampil' ? 'selected' : '' ?>>Tampilkan ke Calon Siswa</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pesan Pengumuman / Info Daftar Ulang</label>
                        <textarea name="pesan_pengumuman" class="form-control" rows="3"><?= e($pengaturan['pesan_pengumuman'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold">Simpan Pengaturan SPMB</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Ganti Password Akun Anda (<?= e($user['email']) ?>)</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ubah_password_admin">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Password Lama</label>
                        <input type="password" name="password_lama" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control form-control-sm" minlength="6" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ulangi Password Baru</label>
                            <input type="password" name="konfirmasi_password" class="form-control form-control-sm" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark">Ubah Password</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Tambah Akun Panitia Baru</div>
            <div class="card-body">
                <form method="POST" class="mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tambah_admin">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <input type="text" name="nama_lengkap" class="form-control form-control-sm" placeholder="Nama Panitia" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" name="email" class="form-control form-control-sm" placeholder="Email Panitia" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="no_hp" class="form-control form-control-sm" placeholder="No. HP/WA" required>
                        </div>
                        <div class="col-md-6">
                            <input type="password" name="password" class="form-control form-control-sm" placeholder="Password (min. 6)" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">Tambah Panitia</button>
                </form>

                <div class="small fw-bold mb-1">Daftar Akun Admin/Panitia Terdaftar:</div>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($adminList as $adm): ?>
                        <li class="list-group-item px-0 py-1 d-flex justify-content-between">
                            <span><?= e($adm['nama_lengkap']) ?> (<?= e($adm['email']) ?>)</span>
                            <span class="text-muted"><?= e($adm['no_hp']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';

$user = require_login('siswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'update_profil') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');

        if ($nama === '' || $noHp === '') {
            set_flash('danger', 'Nama lengkap dan nomor HP wajib diisi.');
        } else {
            $stmt = $conn->prepare('UPDATE users SET nama_lengkap = ?, no_hp = ? WHERE id = ?');
            $stmt->bind_param('ssi', $nama, $noHp, $user['id']);
            $stmt->execute();
            $stmt->close();

            $_SESSION['user']['nama_lengkap'] = $nama;
            $_SESSION['user']['no_hp'] = $noHp;
            set_flash('success', 'Profil akun berhasil diperbarui.');
        }
        redirect('siswa/profil.php');
    }

    if ($aksi === 'ubah_password') {
        $passLama = $_POST['password_lama'] ?? '';
        $passBaru = $_POST['password_baru'] ?? '';
        $konfirm  = $_POST['konfirmasi_password'] ?? '';

        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($passLama, $row['password'])) {
            set_flash('danger', 'Password lama tidak sesuai.');
        } elseif (strlen($passBaru) < 6) {
            set_flash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($passBaru !== $konfirm) {
            set_flash('danger', 'Konfirmasi password baru tidak cocok.');
        } else {
            $hash = password_hash($passBaru, PASSWORD_DEFAULT);
            $upd = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->bind_param('si', $hash, $user['id']);
            $upd->execute();
            $upd->close();
            set_flash('success', 'Password akun berhasil diubah.');
        }
        redirect('siswa/profil.php');
    }
}

$pageTitle = 'Profil & Ganti Password';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Informasi Akun</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="update_profil">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Login</label>
                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap Akun</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= e($user['nama_lengkap']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= e($user['no_hp']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Ganti Password</div>
            <div class="card-body">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ubah_password">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password Lama</label>
                        <input type="password" name="password_lama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password Baru (Min. 6 Karakter)</label>
                        <input type="password" name="password_baru" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ulangi Password Baru</label>
                        <input type="password" name="konfirmasi_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

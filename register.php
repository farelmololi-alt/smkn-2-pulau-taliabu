<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/auth.php';

require_guest();

$pengaturan = get_pengaturan($conn);
$errors = [];
$old = [
    'nama_lengkap' => '',
    'email'        => '',
    'no_hp'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($pengaturan['status_pendaftaran'] !== 'buka') {
        $errors[] = 'Maaf, pendaftaran calon murid baru saat ini sedang ditutup oleh panitia.';
    }

    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['email']        = trim($_POST['email'] ?? '');
    $old['no_hp']        = trim($_POST['no_hp'] ?? '');
    $password            = $_POST['password'] ?? '';
    $konfirmasi          = $_POST['konfirmasi_password'] ?? '';

    if ($old['nama_lengkap'] === '' || strlen($old['nama_lengkap']) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Format alamat email tidak valid.';
    }
    if (!preg_match('/^[0-9+\-\s]{9,20}$/', $old['no_hp'])) {
        $errors[] = 'Nomor HP/WhatsApp wajib diisi dengan angka yang valid (9-20 karakter).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $cek = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $cek->bind_param('s', $old['email']);
        $cek->execute();
        if ($cek->get_result()->fetch_assoc()) {
            $errors[] = 'Email tersebut sudah terdaftar. Silakan gunakan halaman Login Siswa.';
        }
        $cek->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'siswa';
        $stmt = $conn->prepare('INSERT INTO users (nama_lengkap, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $old['nama_lengkap'], $old['email'], $old['no_hp'], $hash, $role);
        $stmt->execute();
        $newId = $conn->insert_id;
        $stmt->close();

        login_user([
            'id'           => $newId,
            'nama_lengkap' => $old['nama_lengkap'],
            'email'        => $old['email'],
            'no_hp'        => $old['no_hp'],
            'role'         => $role,
        ]);

        set_flash('success', 'Akun berhasil dibuat! Silakan lengkapi formulir pendaftaran, unggah dokumen, dan isi tanya jawab.');
        redirect('siswa/dashboard.php');
    }
}

$pageTitle = 'Daftar Akun Calon Siswa';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card auth-glass-card border-0 shadow-lg rounded-4">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-1 text-center">Buat Akun Calon Siswa</h4>
                <p class="text-muted small text-center mb-4">SPMB <?= e($pengaturan['nama_sekolah']) ?></p>

                <?php if ($pengaturan['status_pendaftaran'] !== 'buka'): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Pendaftaran akun baru saat ini sedang <strong>ditutup</strong>. Jika sudah memiliki akun, silakan login.
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap Sesuai Ijazah/Akta</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= e($old['nama_lengkap']) ?>" required placeholder="Contoh: Ahmad Saputra">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Email Aktif</label>
                        <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required placeholder="contoh@email.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= e($old['no_hp']) ?>" required placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password (Min. 6 Karakter)</label>
                        <div class="input-group">
                            <input type="password" id="reg_pass" name="password" class="form-control" required minlength="6">
                            <button type="button" class="btn btn-outline-secondary" data-toggle-password="reg_pass"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Ulangi Password</label>
                        <div class="input-group">
                            <input type="password" id="reg_pass2" name="konfirmasi_password" class="form-control" required minlength="6">
                            <button type="button" class="btn btn-outline-secondary" data-toggle-password="reg_pass2"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold" <?= $pengaturan['status_pendaftaran'] !== 'buka' ? 'disabled' : '' ?>>
                        <i class="bi bi-person-plus me-1"></i> Daftar Sekarang
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small">
                    Sudah memiliki akun? <a href="<?= e(url('index.php')) ?>" class="fw-semibold">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

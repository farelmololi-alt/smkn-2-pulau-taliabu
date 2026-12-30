<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/auth.php';

// Jika sudah login, langsung arahkan ke dashboard masing-masing (Siswa atau Admin)
require_guest();

$pengaturan = get_pengaturan($conn);
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT id, nama_lengkap, email, no_hp, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email atau password salah. Silakan periksa kembali.';
        } else {
            login_user($user);
            if ($user['role'] === 'admin') {
                set_flash('success', 'Login berhasil. Selamat bertugas, ' . $user['nama_lengkap'] . '.');
                redirect('admin/dashboard.php');
            }
            set_flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '.');
            redirect('siswa/dashboard.php');
        }
    }
}

$pageTitle = 'Masuk Sistem SPMB';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-5">
        <div class="card auth-glass-card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="login-emblem mx-auto mb-3">
                        <img src="<?= e(url('assets/img/logo-sekolah.jpg')) ?>" alt="Logo <?= e($pengaturan['nama_sekolah']) ?>" class="school-logo-img">
                    </div>
                    <h4 class="fw-bold mb-1">Masuk ke Portal SPMB</h4>
                    <p class="text-muted small mb-2"><?= e($pengaturan['nama_sekolah']) ?> &bull; TA <?= e($pengaturan['tahun_ajaran']) ?></p>
                    <?php if ($pengaturan['status_pendaftaran'] === 'buka'): ?>
                        <span class="badge rounded-pill text-bg-success px-3 py-1">Pendaftaran Sedang Dibuka</span>
                    <?php else: ?>
                        <span class="badge rounded-pill text-bg-secondary px-3 py-1">Pendaftaran Ditutup</span>
                    <?php endif; ?>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="contoh@email.com" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                            <input type="password" id="main_login_pass" name="password" class="form-control" placeholder="Masukkan password" required>
                            <button type="button" class="btn btn-outline-secondary" data-toggle-password="main_login_pass" aria-label="Lihat password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center small">
                    <?php if ($pengaturan['status_pendaftaran'] === 'buka'): ?>
                        <span class="text-muted">Belum memiliki akun pendaftaran?</span><br>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-outline-primary btn-sm fw-semibold mt-2 px-4 rounded-pill">
                            <i class="bi bi-person-plus me-1"></i> Daftar Akun Baru
                        </a>
                    <?php else: ?>
                        <span class="text-muted">Pendaftaran akun baru saat ini sedang ditutup oleh panitia.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

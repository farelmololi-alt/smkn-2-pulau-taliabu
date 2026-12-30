<?php
/**
 * Fungsi autentikasi dan kontrol hak akses berbasis session.
 */

require_once __DIR__ . '/helpers.php';

/**
 * Memeriksa apakah pengguna saat ini sudah login.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user']['id'], $_SESSION['user']['role']);
}

/**
 * Mengambil data ringkas pengguna yang sedang login.
 */
function current_user(): ?array
{
    return is_logged_in() ? $_SESSION['user'] : null;
}

/**
 * Menyimpan sesi login pengguna dengan regenerasi ID session.
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'           => (int) $user['id'],
        'nama_lengkap' => $user['nama_lengkap'],
        'email'        => $user['email'],
        'no_hp'        => $user['no_hp'] ?? '',
        'role'         => $user['role'],
    ];
}

/**
 * Menghapus seluruh sesi pengguna saat logout.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Memastikan halaman hanya diakses oleh pengguna yang sudah login dan sesuai perannya.
 */
function require_login(?string $requiredRole = null): array
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
        redirect('index.php');
    }

    $user = current_user();

    // Sinkronkan ulang sesi terhadap tabel users agar sesi lama tidak memicu error jika akun dihapus/diubah
    if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        $stmt = $GLOBALS['conn']->prepare('SELECT id, nama_lengkap, email, no_hp, role FROM users WHERE id = ? LIMIT 1');
        $uid = (int) $user['id'];
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $freshUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$freshUser) {
            logout_user();
            session_start();
            set_flash('warning', 'Sesi akun Anda tidak lagi aktif. Silakan login kembali.');
            redirect('index.php');
        }

        $_SESSION['user'] = [
            'id'           => (int) $freshUser['id'],
            'nama_lengkap' => $freshUser['nama_lengkap'],
            'email'        => $freshUser['email'],
            'no_hp'        => $freshUser['no_hp'] ?? '',
            'role'         => $freshUser['role'],
        ];
        $user = $_SESSION['user'];
    }

    if ($requiredRole !== null && $user['role'] !== $requiredRole) {
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        if ($user['role'] === 'admin') {
            redirect('admin/dashboard.php');
        }
        redirect('siswa/dashboard.php');
    }

    return $user;
}

/**
 * Mengarahkan pengguna yang sudah login agar tidak membuka halaman login/register lagi.
 */
function require_guest(): void
{
    if (!is_logged_in()) {
        return;
    }

    $user = current_user();
    if ($user['role'] === 'admin') {
        redirect('admin/dashboard.php');
    }
    redirect('siswa/dashboard.php');
}

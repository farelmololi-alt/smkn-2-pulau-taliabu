<?php
/**
 * Kumpulan fungsi bantu (helpers) untuk keamanan, format data, upload, dan UI.
 */

/**
 * Escaping output HTML untuk mencegah serangan XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan URL absolut relatif terhadap root aplikasi.
 */
function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return APP_BASE_PATH === '' ? '/' : APP_BASE_PATH . '/';
    }
    return (APP_BASE_PATH === '' ? '' : APP_BASE_PATH) . '/' . $cleanPath;
}

/**
 * Mengalihkan pengguna ke halaman tujuan dan menghentikan eksekusi skrip.
 */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan notifikasi sementara dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Menghasilkan atau mengambil token CSRF dari session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden HTML untuk token CSRF.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi token CSRF pada request POST.
 */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (token keamanan tidak cocok). Silakan muat ulang halaman dan coba lagi.');
    }
}

/**
 * Mengambil pengaturan global SPMB dari database.
 */
function get_pengaturan(mysqli $conn): array
{
    $stmt = $conn->prepare('SELECT id, nama_sekolah, tahun_ajaran, status_pendaftaran, status_pengumuman, pesan_pengumuman FROM pengaturan_spmb ORDER BY id ASC LIMIT 1');
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$result) {
        return [
            'id'                 => 1,
            'nama_sekolah'       => SCHOOL_NAME,
            'tahun_ajaran'       => date('Y') . '/' . (date('Y') + 1),
            'status_pendaftaran' => 'buka',
            'status_pengumuman'  => 'sembunyi',
            'pesan_pengumuman'   => '',
        ];
    }

    return $result;
}

/**
 * Mengubah format tanggal SQL menjadi format Indonesia yang mudah dibaca.
 */
function format_tanggal(?string $dateString, bool $withTime = false): string
{
    if (empty($dateString)) {
        return '-';
    }

    $timestamp = strtotime($dateString);
    if ($timestamp === false) {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $hari = date('d', $timestamp);
    $namaBulan = $bulan[(int) date('n', $timestamp)] ?? date('m', $timestamp);
    $tahun = date('Y', $timestamp);

    $hasil = $hari . ' ' . $namaBulan . ' ' . $tahun;
    if ($withTime) {
        $hasil .= ' ' . date('H:i', $timestamp) . ' WIT';
    }
    return $hasil;
}

/**
 * Daftar resmi 5 dokumen persyaratan beserta aturan ekstensinya.
 */
function daftar_jenis_dokumen(): array
{
    return [
        'pas_foto' => [
            'label'       => 'Pas Foto Terbaru (3x4)',
            'keterangan'  => 'Latar belakang rapi (merah/biru), format JPG atau PNG (maks. 2 MB).',
            'extensions'  => ['jpg', 'jpeg', 'png'],
            'accept'      => '.jpg,.jpeg,.png',
        ],
        'kk' => [
            'label'       => 'Kartu Keluarga (KK)',
            'keterangan'  => 'Foto/scan jelas dan terbaca, format JPG, PNG, atau PDF (maks. 2 MB).',
            'extensions'  => ['jpg', 'jpeg', 'png', 'pdf'],
            'accept'      => '.jpg,.jpeg,.png,.pdf',
        ],
        'akta_kelahiran' => [
            'label'       => 'Akta Kelahiran',
            'keterangan'  => 'Foto/scan jelas dan terbaca, format JPG, PNG, atau PDF (maks. 2 MB).',
            'extensions'  => ['jpg', 'jpeg', 'png', 'pdf'],
            'accept'      => '.jpg,.jpeg,.png,.pdf',
        ],
        'ijazah_skl' => [
            'label'       => 'Ijazah / SKL SMP/MTs',
            'keterangan'  => 'Ijazah atau Surat Keterangan Lulus sementara, format JPG, PNG, atau PDF (maks. 2 MB).',
            'extensions'  => ['jpg', 'jpeg', 'png', 'pdf'],
            'accept'      => '.jpg,.jpeg,.png,.pdf',
        ],
        'rapor_smp' => [
            'label'       => 'Rapor SMP/MTs',
            'keterangan'  => 'Scan/foto halaman nilai rapor (dapat digabung PDF atau foto jelas), maks. 2 MB.',
            'extensions'  => ['jpg', 'jpeg', 'png', 'pdf'],
            'accept'      => '.jpg,.jpeg,.png,.pdf',
        ],
    ];
}

/**
 * Mengembalikan label & kelas badge Bootstrap untuk status pendaftaran/berkas.
 */
function label_status_pendaftaran(string $status): array
{
    $map = [
        'draft'               => ['Draft (Belum Diajukan)', 'secondary'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'warning text-dark'],
        'perlu_perbaikan'     => ['Perlu Perbaikan', 'danger'],
        'terverifikasi'       => ['Terverifikasi', 'success'],
    ];

    return $map[$status] ?? [ucfirst($status), 'secondary'];
}

/**
 * Mengembalikan label & kelas badge Bootstrap untuk status verifikasi per dokumen.
 */
function label_status_dokumen(string $status): array
{
    $map = [
        'menunggu' => ['Menunggu Pemeriksaan', 'warning text-dark'],
        'valid'    => ['Valid / Disetujui', 'success'],
        'ditolak'  => ['Perlu Perbaikan', 'danger'],
    ];

    return $map[$status] ?? [ucfirst($status), 'secondary'];
}

/**
 * Mengembalikan label & kelas badge Bootstrap untuk status hasil seleksi.
 */
function label_status_seleksi(string $status): array
{
    $map = [
        'belum_diseleksi' => ['Belum Diseleksi', 'secondary'],
        'diterima'        => ['Diterima', 'success'],
        'tidak_diterima'  => ['Tidak Diterima', 'danger'],
    ];

    return $map[$status] ?? [ucfirst($status), 'secondary'];
}

/**
 * Mengambil ringkasan jurusan beserta jumlah pendaftar, diterima, dan sisa kuota.
 */
function hitung_ringkasan_jurusan(mysqli $conn, bool $onlyActive = true): array
{
    $where = $onlyActive ? "WHERE j.status = 'aktif'" : '';
    $sql = "
        SELECT
            j.id,
            j.kode_jurusan,
            j.nama_jurusan,
            j.deskripsi,
            j.kuota,
            j.status,
            COUNT(p.id) AS total_pendaftar,
            SUM(CASE WHEN p.status_pendaftaran = 'terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi,
            SUM(CASE WHEN p.status_seleksi = 'diterima' THEN 1 ELSE 0 END) AS total_diterima
        FROM jurusan j
        LEFT JOIN pendaftaran p ON p.jurusan_id = j.id
        {$where}
        GROUP BY j.id
        ORDER BY j.id ASC
    ";

    $result = $conn->query($sql);
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $row['total_pendaftar']     = (int) ($row['total_pendaftar'] ?? 0);
        $row['total_terverifikasi'] = (int) ($row['total_terverifikasi'] ?? 0);
        $row['total_diterima']      = (int) ($row['total_diterima'] ?? 0);
        $row['kuota']               = (int) $row['kuota'];
        $row['sisa_kuota']          = max(0, $row['kuota'] - $row['total_diterima']);
        $rows[] = $row;
    }

    return $rows;
}

/**
 * Membuat nomor pendaftaran unik dengan format SPMB-TAHUN-URUTAN.
 */
function generate_no_pendaftaran(mysqli $conn): string
{
    $tahun = date('Y');
    $prefix = 'SPMB-' . $tahun . '-';

    $stmt = $conn->prepare("SELECT no_pendaftaran FROM pendaftaran WHERE no_pendaftaran LIKE ? ORDER BY CAST(SUBSTRING_INDEX(no_pendaftaran, '-', -1) AS UNSIGNED) DESC LIMIT 1");
    $like = $prefix . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nextNum = 1;
    if ($row && preg_match('/(\d+)$/', $row['no_pendaftaran'], $matches)) {
        $nextNum = ((int) $matches[1]) + 1;
    }

    return $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
}

/**
 * Memotong teks panjang secara aman meski ekstensi mbstring tidak aktif.
 */
function potong_teks(string $text, int $limit = 80): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $limit, '...');
    }
    return strlen($text) > $limit ? substr($text, 0, max(0, $limit - 3)) . '...' : $text;
}

/**
 * Helper terpadu untuk memvalidasi dan menyimpan file unggahan secara aman.
 * Mengembalikan array [bool $sukses, string $hasilAtauPesanError].
 */
function simpan_file_upload_aman(array $file, array $allowedExts, string $targetDir, string $filePrefix): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file melebihi batas form.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE    => 'Silakan pilih file terlebih dahulu.',
        ];
        $msg = $errorMessages[$file['error'] ?? -1] ?? 'Gagal mengunggah file.';
        return [false, $msg];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return [false, 'Ukuran file maksimal adalah 2 MB.'];
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts, true)) {
        return [false, 'Format file harus: ' . strtoupper(implode(', ', $allowedExts)) . '.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [false, 'Sumber file unggahan tidak valid.'];
    }

    // Verifikasi isi file asli (bukan sekadar ekstensi)
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $imgInfo = @getimagesize($tmpPath);
        $validMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if ($imgInfo === false || !in_array($imgInfo['mime'], $validMimes, true)) {
            return [false, 'File gambar tidak valid atau rusak.'];
        }
    } elseif ($ext === 'pdf') {
        $handle = @fopen($tmpPath, 'rb');
        $header = $handle ? fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($header !== '%PDF-') {
            return [false, 'File PDF tidak valid atau rusak.'];
        }
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmpPath) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if ($mime !== '' && !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                return [false, 'Tipe file PDF tidak valid.'];
            }
        }
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $filePrefix);
    $newFileName = $safePrefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = rtrim($targetDir, '/\\') . '/' . $newFileName;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return [false, 'Gagal menyimpan file ke server.'];
    }

    return [true, $newFileName];
}

/**
 * Menghapus file dengan aman di dalam direktori tertentu.
 */
function hapus_file_di_direktori(string $dir, ?string $namaFile): void
{
    if (empty($namaFile)) {
        return;
    }
    $safeName = basename($namaFile);
    $fullPath = rtrim($dir, '/\\') . '/' . $safeName;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Memvalidasi dan menyimpan file dokumen yang diunggah secara aman.
 */
function upload_dokumen_file(array $file, string $jenisDokumen, string $identifier): array
{
    $daftarDokumen = daftar_jenis_dokumen();
    if (!isset($daftarDokumen[$jenisDokumen])) {
        return [false, 'Jenis dokumen tidak dikenali.'];
    }

    return simpan_file_upload_aman(
        $file,
        $daftarDokumen[$jenisDokumen]['extensions'],
        UPLOAD_DOKUMEN_DIR,
        $identifier . '_' . $jenisDokumen
    );
}

/**
 * Menghapus file dokumen lama dari folder uploads dengan aman.
 */
function hapus_file_dokumen(?string $namaFile): void
{
    hapus_file_di_direktori(UPLOAD_DOKUMEN_DIR, $namaFile);
}

/**
 * Menandai menu navigasi yang sedang aktif.
 */
function is_active_menu(string $scriptName): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return $current === $scriptName ? 'active' : '';
}

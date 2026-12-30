<?php
/**
 * Fungsi bantu bersama untuk pengelolaan struktur Galeri Sekolah.
 */

require_once __DIR__ . '/helpers.php';

/**
 * Daftar kategori resmi galeri yang siap diisi foto dokumentasi asli sekolah.
 */
function daftar_kategori_galeri(): array
{
    return [
        'lingkungan_sekolah' => [
            'label'       => 'Lingkungan Sekolah',
            'icon'        => 'bi-building',
            'placeholder' => 'Slot foto gedung sekolah, gerbang utama, halaman, dan lingkungan belajar SMK Negeri 2 Pulau Taliabu.',
        ],
        'kegiatan_jurusan' => [
            'label'       => 'Kegiatan & Praktik Jurusan',
            'icon'        => 'bi-tools',
            'placeholder' => 'Slot dokumentasi kegiatan praktik siswa jurusan ATPH, APHP, dan OTKP.',
        ],
        'fasilitas' => [
            'label'       => 'Fasilitas & Ruang Praktik',
            'icon'        => 'bi-pc-display',
            'placeholder' => 'Slot foto laboratorium komputer, lahan praktik pertanian, unit pengolahan, dan ruang kelas.',
        ],
        'prestasi' => [
            'label'       => 'Prestasi & Ekstrakurikuler',
            'icon'        => 'bi-trophy',
            'placeholder' => 'Slot foto kegiatan ekstrakurikuler, lomba, dan pencapaian siswa sekolah.',
        ],
        'lainnya' => [
            'label'       => 'Dokumentasi Lainnya',
            'icon'        => 'bi-images',
            'placeholder' => 'Slot dokumentasi kegiatan SPMB dan aktivitas sekolah lainnya.',
        ],
    ];
}

/**
 * Mengunggah foto galeri dengan aman ke folder uploads/galeri/.
 */
function upload_foto_galeri(array $file, string $kategori): array
{
    $kategoriMap = daftar_kategori_galeri();
    $prefix = isset($kategoriMap[$kategori]) ? 'galeri_' . $kategori : 'galeri';
    return simpan_file_upload_aman($file, ['jpg', 'jpeg', 'png', 'webp'], UPLOAD_GALERI_DIR, $prefix);
}

/**
 * Menghapus file foto galeri dari folder uploads/galeri/.
 */
function hapus_file_galeri(?string $namaFile): void
{
    hapus_file_di_direktori(UPLOAD_GALERI_DIR, $namaFile);
}

/**
 * Mengambil daftar item galeri dengan filter kategori dan status opsional.
 */
function get_galeri_list(mysqli $conn, string $kategori = '', bool $onlyActive = true): array
{
    $conditions = [];
    $params = [];
    $types = '';

    if ($onlyActive) {
        $conditions[] = "g.status = 'aktif'";
    }

    if ($kategori !== '') {
        $conditions[] = 'g.kategori = ?';
        $params[] = $kategori;
        $types .= 's';
    }

    $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "
        SELECT g.*, u.nama_lengkap AS pengunggah_nama
        FROM galeri g
        LEFT JOIN users u ON u.id = g.diunggah_oleh
        {$whereSql}
        ORDER BY g.created_at DESC, g.id DESC
    ";

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();

    return $rows;
}

/**
 * Mengambil satu data galeri berdasarkan ID.
 */
function get_galeri_by_id(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT * FROM galeri WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

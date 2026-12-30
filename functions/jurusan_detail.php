<?php
/**
 * Konten terstruktur resmi untuk halaman detail jurusan ATPH, APHP, dan OTKP.
 */

/**
 * Mengembalikan daftar konten detail lengkap untuk seluruh kompetensi keahlian.
 */
function daftar_konten_jurusan(): array
{
    return [
        'ATPH' => [
            'nama_lengkap' => 'Agribisnis Tanaman Pangan dan Hortikultura',
            'ikon'         => 'bi-flower1',
            'tagline'      => 'Budidaya Pertanian Modern, Produktif, dan Berkelanjutan',
            'deskripsi'    => 'Jurusan yang mempelajari teknik budidaya tanaman pangan dan hortikultura, mulai dari persiapan lahan, pemilihan bibit, penanaman, perawatan, hingga proses panen.',
            'materi'       => [
                'Budidaya tanaman pangan.',
                'Budidaya sayuran dan buah-buahan.',
                'Teknik pemupukan.',
                'Perawatan tanaman.',
                'Pengendalian hama dan penyakit.',
                'Teknik panen dan penanganan hasil pertanian.',
            ],
            'praktik'      => [
                'Menanam padi dan jagung.',
                'Membudidayakan cabai dan tomat.',
                'Menanam sayuran.',
                'Melakukan perawatan tanaman.',
            ],
            'pkl'          => [
                'Kelompok tani.',
                'Usaha pertanian.',
                'Perkebunan.',
                'Instansi atau lembaga pertanian.',
            ],
            'prospek'      => [
                'Petani profesional.',
                'Pengusaha pertanian.',
                'Pengelola perkebunan.',
                'Teknisi budidaya tanaman.',
                'Wirausaha bidang pertanian.',
            ],
            'slot_galeri'  => [
                'Persiapan Lahan & Pembibitan',
                'Praktik Budidaya Sayuran & Pangan',
                'Pemeliharaan & Panen Tanaman',
            ],
        ],
        'APHP' => [
            'nama_lengkap' => 'Agribisnis Pengolahan Hasil Pertanian',
            'ikon'         => 'bi-box2-heart',
            'tagline'      => 'Inovasi Pengolahan Pangan Berkualitas & Bernilai Ekonomi',
            'deskripsi'    => 'Jurusan yang mempelajari teknik mengolah hasil pertanian menjadi produk makanan dan minuman yang memiliki nilai tambah, berkualitas, dan aman dikonsumsi.',
            'materi'       => [
                'Teknik pengolahan bahan pangan.',
                'Pengolahan makanan dan minuman.',
                'Teknik pengemasan produk.',
                'Pengendalian kualitas produk.',
                'Penyimpanan produk pangan.',
                'Pemasaran produk hasil pertanian.',
            ],
            'praktik'      => [
                'Mengolah singkong menjadi keripik.',
                'Mengolah buah menjadi selai.',
                'Mengolah susu menjadi yoghurt.',
                'Membuat jus buah.',
                'Membuat produk makanan kemasan.',
            ],
            'pkl'          => [
                'Industri pengolahan makanan.',
                'Usaha produksi makanan dan minuman.',
                'UMKM produk olahan pertanian.',
                'Industri pengemasan pangan.',
            ],
            'prospek'      => [
                'Tenaga produksi makanan dan minuman.',
                'Quality Control (QC).',
                'Pengusaha makanan olahan.',
                'Wirausaha produk hasil pertanian.',
            ],
            'slot_galeri'  => [
                'Praktik Pengolahan Bahan Pangan',
                'Pengemasan Produk Olahan Pertanian',
                'Pameran & Pemasaran Produk Siswa',
            ],
        ],
        'OTKP' => [
            'nama_lengkap' => 'Otomatisasi dan Tata Kelola Perkantoran',
            'ikon'         => 'bi-laptop',
            'tagline'      => 'Administrasi Perkantoran Profesional Berbasis Teknologi Digital',
            'deskripsi'    => 'Jurusan yang mempelajari keterampilan mengelola administrasi dan pekerjaan perkantoran dengan memanfaatkan komputer, teknologi informasi, dan sistem digital.',
            'materi'       => [
                'Pembuatan surat dan dokumen resmi.',
                'Pengelolaan arsip.',
                'Pengoperasian Microsoft Word.',
                'Pengoperasian Microsoft Excel.',
                'Pengelolaan data administrasi.',
                'Pelayanan pelanggan.',
                'Komunikasi bisnis.',
            ],
            'praktik'      => [
                'Membuat surat resmi.',
                'Mengolah data menggunakan Microsoft Excel.',
                'Mengarsipkan dokumen.',
                'Membuat laporan administrasi.',
                'Melakukan simulasi pelayanan tamu.',
            ],
            'pkl'          => [
                'Kantor pemerintahan.',
                'Kantor desa atau kecamatan.',
                'Perusahaan swasta.',
                'Instansi pelayanan masyarakat.',
            ],
            'prospek'      => [
                'Staf administrasi.',
                'Sekretaris.',
                'Resepsionis.',
                'Staf pengarsipan.',
                'Operator administrasi.',
            ],
            'slot_galeri'  => [
                'Praktik Komputer & Microsoft Office',
                'Simulasi Pelayanan Tamu & Resepsionis',
                'Manajemen Arsip & Surat Menyurat',
            ],
        ],
    ];
}

/**
 * Mengambil data jurusan dari database beserta konten khususnya berdasarkan ID atau kode jurusan.
 */
function get_jurusan_detail_data(mysqli $conn, int $jurusanId = 0, string $kodeJurusan = ''): ?array
{
    if ($jurusanId > 0) {
        $stmt = $conn->prepare("
            SELECT
                j.*,
                COUNT(p.id) AS total_pendaftar,
                SUM(CASE WHEN p.status_seleksi = 'diterima' THEN 1 ELSE 0 END) AS total_diterima
            FROM jurusan j
            LEFT JOIN pendaftaran p ON p.jurusan_id = j.id
            WHERE j.id = ? AND j.status = 'aktif'
            GROUP BY j.id
            LIMIT 1
        ");
        $stmt->bind_param('i', $jurusanId);
    } elseif ($kodeJurusan !== '') {
        $kodeUpper = strtoupper(trim($kodeJurusan));
        $stmt = $conn->prepare("
            SELECT
                j.*,
                COUNT(p.id) AS total_pendaftar,
                SUM(CASE WHEN p.status_seleksi = 'diterima' THEN 1 ELSE 0 END) AS total_diterima
            FROM jurusan j
            LEFT JOIN pendaftaran p ON p.jurusan_id = j.id
            WHERE j.kode_jurusan = ? AND j.status = 'aktif'
            GROUP BY j.id
            LIMIT 1
        ");
        $stmt->bind_param('s', $kodeUpper);
    } else {
        return null;
    }

    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return null;
    }

    $row['total_pendaftar'] = (int) ($row['total_pendaftar'] ?? 0);
    $row['total_diterima']  = (int) ($row['total_diterima'] ?? 0);
    $row['kuota']           = (int) $row['kuota'];
    $row['sisa_kuota']      = max(0, $row['kuota'] - $row['total_diterima']);

    $kontenMap = daftar_konten_jurusan();
    $kode = strtoupper((string) $row['kode_jurusan']);
    $konten = $kontenMap[$kode] ?? [
        'nama_lengkap' => $row['nama_jurusan'],
        'ikon'         => 'bi-mortarboard',
        'tagline'      => 'Kompetensi Keahlian ' . SCHOOL_NAME,
        'deskripsi'    => (string) ($row['deskripsi'] ?? ''),
        'materi'       => [],
        'praktik'      => [],
        'pkl'          => [],
        'prospek'      => [],
        'slot_galeri'  => ['Kegiatan Praktik Jurusan', 'Fasilitas Pendukung', 'Dokumentasi Siswa'],
    ];

    $row['konten'] = $konten;
    return $row;
}

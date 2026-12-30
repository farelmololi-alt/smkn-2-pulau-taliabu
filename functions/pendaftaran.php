<?php
/**
 * Fungsi bantu bersama untuk data pendaftaran, dokumen, dan tanya jawab seleksi.
 */

require_once __DIR__ . '/helpers.php';

/**
 * Mengambil data pendaftaran calon siswa berdasarkan user_id.
 */
function get_pendaftaran_by_user(mysqli $conn, int $userId): ?array
{
    $sql = "
        SELECT p.*, j.kode_jurusan, j.nama_jurusan, j.kuota
        FROM pendaftaran p
        JOIN jurusan j ON j.id = p.jurusan_id
        WHERE p.user_id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil data pendaftaran lengkap berdasarkan id pendaftaran.
 */
function get_pendaftaran_by_id(mysqli $conn, int $pendaftaranId): ?array
{
    $sql = "
        SELECT p.*, j.kode_jurusan, j.nama_jurusan, j.kuota, u.email AS akun_email
        FROM pendaftaran p
        JOIN jurusan j ON j.id = p.jurusan_id
        JOIN users u ON u.id = p.user_id
        WHERE p.id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $pendaftaranId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

/**
 * Mengambil semua dokumen unggahan milik suatu pendaftaran, diindeks berdasarkan jenis_dokumen.
 */
function get_dokumen_by_pendaftaran(mysqli $conn, int $pendaftaranId): array
{
    $stmt = $conn->prepare('SELECT * FROM dokumen_pendaftaran WHERE pendaftaran_id = ?');
    $stmt->bind_param('i', $pendaftaranId);
    $stmt->execute();
    $res = $stmt->get_result();

    $docs = [];
    while ($row = $res->fetch_assoc()) {
        $docs[$row['jenis_dokumen']] = $row;
    }
    $stmt->close();

    return $docs;
}

/**
 * Mengambil daftar pertanyaan aktif beserta jawaban calon siswa jika sudah diisi.
 */
function get_pertanyaan_aktif_dan_jawaban(mysqli $conn, int $pendaftaranId): array
{
    $sql = "
        SELECT q.id AS pertanyaan_id, q.urutan, q.pertanyaan, a.id AS jawaban_id, a.jawaban, a.updated_at
        FROM pertanyaan_seleksi q
        LEFT JOIN jawaban_seleksi a
            ON a.pertanyaan_id = q.id AND a.pendaftaran_id = ?
        WHERE q.status = 'aktif'
        ORDER BY q.urutan ASC, q.id ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $pendaftaranId);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();

    return $items;
}

/**
 * Mengambil seluruh jawaban seleksi (termasuk pertanyaan yang mungkin sudah dinonaktifkan) untuk tampilan Admin.
 */
function get_semua_jawaban_pendaftar(mysqli $conn, int $pendaftaranId): array
{
    $sql = "
        SELECT q.id AS pertanyaan_id, q.urutan, q.pertanyaan, q.status AS status_pertanyaan, a.jawaban, a.updated_at
        FROM jawaban_seleksi a
        JOIN pertanyaan_seleksi q ON q.id = a.pertanyaan_id
        WHERE a.pendaftaran_id = ?
        ORDER BY q.urutan ASC, q.id ASC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $pendaftaranId);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt->close();

    return $items;
}

/**
 * Mengevaluasi kelengkapan formulir, 5 dokumen wajib, dan jawaban pertanyaan seleksi.
 */
function cek_kelengkapan_pendaftaran(mysqli $conn, ?array $pendaftaran): array
{
    $totalDocsRequired = count(daftar_jenis_dokumen());
    if (!$pendaftaran) {
        $resQ = $conn->query("SELECT COUNT(*) AS cnt FROM pertanyaan_seleksi WHERE status = 'aktif'");
        $totalQ = (int) ($resQ->fetch_assoc()['cnt'] ?? 0);
        return [
            'has_formulir'           => false,
            'uploaded_count'         => 0,
            'total_docs_required'    => $totalDocsRequired,
            'all_docs_uploaded'      => false,
            'total_pertanyaan'       => $totalQ,
            'answered_count'         => 0,
            'all_questions_answered' => false,
            'ready_to_submit'        => false,
        ];
    }

    $docs = get_dokumen_by_pendaftaran($conn, (int) $pendaftaran['id']);
    $uploadedCount = count($docs);

    $qaList = get_pertanyaan_aktif_dan_jawaban($conn, (int) $pendaftaran['id']);
    $totalQ = count($qaList);
    $answeredCount = 0;
    foreach ($qaList as $qa) {
        if (trim((string) ($qa['jawaban'] ?? '')) !== '') {
            $answeredCount++;
        }
    }

    $allDocs = $uploadedCount >= $totalDocsRequired;
    $allQuestions = ($totalQ === 0 || $answeredCount >= $totalQ);

    return [
        'has_formulir'           => true,
        'uploaded_count'         => $uploadedCount,
        'total_docs_required'    => $totalDocsRequired,
        'all_docs_uploaded'      => $allDocs,
        'total_pertanyaan'       => $totalQ,
        'answered_count'         => $answeredCount,
        'all_questions_answered' => $allQuestions,
        'ready_to_submit'        => $allDocs && $allQuestions,
    ];
}

/**
 * Query bersama daftar pendaftar untuk data siswa, laporan HTML, dan ekspor CSV Admin.
 */
function query_daftar_pendaftar(mysqli $conn, array $filters = []): array
{
    $conditions = [];
    $params = [];
    $types = '';

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $conditions[] = '(p.no_pendaftaran LIKE ? OR p.nisn LIKE ? OR p.nama_lengkap LIKE ? OR p.asal_sekolah LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'ssss';
    }

    $jurusanId = (int) ($filters['jurusan_id'] ?? 0);
    if ($jurusanId > 0) {
        $conditions[] = 'p.jurusan_id = ?';
        $params[] = $jurusanId;
        $types .= 'i';
    }

    $statusPendaftaran = trim((string) ($filters['status_pendaftaran'] ?? ''));
    if ($statusPendaftaran !== '') {
        $conditions[] = 'p.status_pendaftaran = ?';
        $params[] = $statusPendaftaran;
        $types .= 's';
    }

    $statusSeleksi = trim((string) ($filters['status_seleksi'] ?? ''));
    if ($statusSeleksi !== '') {
        $conditions[] = 'p.status_seleksi = ?';
        $params[] = $statusSeleksi;
        $types .= 's';
    }

    $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "
        SELECT
            p.*,
            j.kode_jurusan,
            j.nama_jurusan,
            j.kuota,
            u.email AS akun_email,
            (SELECT COUNT(*) FROM dokumen_pendaftaran d WHERE d.pendaftaran_id = p.id) AS total_dokumen,
            (SELECT COUNT(*) FROM dokumen_pendaftaran d WHERE d.pendaftaran_id = p.id AND d.status_verifikasi = 'valid') AS total_dokumen_valid,
            (SELECT COUNT(*) FROM jawaban_seleksi js WHERE js.pendaftaran_id = p.id) AS total_jawaban
        FROM pendaftaran p
        JOIN jurusan j ON j.id = p.jurusan_id
        JOIN users u ON u.id = p.user_id
        {$whereSql}
        ORDER BY p.created_at DESC, p.id DESC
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
 * Memeriksa apakah kuota diterima pada suatu jurusan sudah penuh.
 * Mengembalikan [bool $penuh, int $terisi, int $kuota, string $kodeJurusan].
 */
function cek_kuota_jurusan_penuh(mysqli $conn, int $jurusanId, int $excludePendaftaranId = 0): array
{
    $stmt = $conn->prepare("
        SELECT
            j.kode_jurusan,
            j.kuota,
            (SELECT COUNT(*) FROM pendaftaran p WHERE p.jurusan_id = j.id AND p.status_seleksi = 'diterima' AND p.id != ?) AS terisi
        FROM jurusan j
        WHERE j.id = ?
        LIMIT 1
    ");
    $stmt->bind_param('ii', $excludePendaftaranId, $jurusanId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return [true, 0, 0, ''];
    }

    $terisi = (int) $row['terisi'];
    $kuota = (int) $row['kuota'];
    return [$terisi >= $kuota, $terisi, $kuota, $row['kode_jurusan']];
}

/**
 * Validasi bersama untuk input formulir biodata siswa (dipakai di formulir siswa dan edit admin).
 * Mengembalikan [array $errors, ?string $nilaiRaporTerformat].
 */
function validasi_biodata_pendaftaran(
    mysqli $conn,
    array $input,
    int $excludePendaftaranId = 0,
    bool $requireAktifJurusan = true
): array {
    $errors = [];

    $jurusanId = (int) ($input['jurusan_id'] ?? 0);
    if ($jurusanId <= 0) {
        $errors[] = 'Silakan pilih salah satu jurusan yang tersedia.';
    } else {
        $sqlJ = $requireAktifJurusan
            ? "SELECT id FROM jurusan WHERE id = ? AND status = 'aktif' LIMIT 1"
            : 'SELECT id FROM jurusan WHERE id = ? LIMIT 1';
        $stmtJ = $conn->prepare($sqlJ);
        $stmtJ->bind_param('i', $jurusanId);
        $stmtJ->execute();
        if (!$stmtJ->get_result()->fetch_assoc()) {
            $errors[] = 'Jurusan yang dipilih tidak tersedia atau tidak aktif.';
        }
        $stmtJ->close();
    }

    $requiredFields = [
        'nisn'           => 'NISN',
        'nik'            => 'NIK',
        'nama_lengkap'   => 'Nama Lengkap',
        'jenis_kelamin'  => 'Jenis Kelamin',
        'tempat_lahir'   => 'Tempat Lahir',
        'tanggal_lahir'  => 'Tanggal Lahir',
        'agama'          => 'Agama',
        'alamat'         => 'Alamat Lengkap',
        'no_hp'          => 'Nomor HP Siswa',
        'nama_ayah'      => 'Nama Ayah',
        'pekerjaan_ayah' => 'Pekerjaan Ayah',
        'nama_ibu'       => 'Nama Ibu',
        'pekerjaan_ibu'  => 'Pekerjaan Ibu',
        'no_hp_ortu'     => 'Nomor HP Orang Tua/Wali',
        'asal_sekolah'   => 'Asal Sekolah (SMP/MTs)',
        'tahun_lulus'    => 'Tahun Lulus',
    ];

    foreach ($requiredFields as $field => $label) {
        if (trim((string) ($input[$field] ?? '')) === '') {
            $errors[] = $label . ' wajib diisi.';
        }
    }

    $nisn = trim((string) ($input['nisn'] ?? ''));
    if ($nisn !== '' && !preg_match('/^\d{8,20}$/', $nisn)) {
        $errors[] = 'NISN harus berupa angka 8 sampai 20 digit.';
    }

    $nik = trim((string) ($input['nik'] ?? ''));
    if ($nik !== '' && !preg_match('/^\d{10,20}$/', $nik)) {
        $errors[] = 'NIK harus berupa angka 10 sampai 20 digit.';
    }

    $maxLengths = [
        'nama_lengkap'   => [100, 'Nama Lengkap'],
        'tempat_lahir'   => [100, 'Tempat Lahir'],
        'agama'          => [30, 'Agama'],
        'no_hp'          => [20, 'Nomor HP Siswa'],
        'nama_ayah'      => [100, 'Nama Ayah'],
        'pekerjaan_ayah' => [100, 'Pekerjaan Ayah'],
        'nama_ibu'       => [100, 'Nama Ibu'],
        'pekerjaan_ibu'  => [100, 'Pekerjaan Ibu'],
        'no_hp_ortu'     => [20, 'Nomor HP Orang Tua/Wali'],
        'asal_sekolah'   => [120, 'Asal Sekolah'],
    ];
    foreach ($maxLengths as $field => [$maxLen, $label]) {
        if (strlen(trim((string) ($input[$field] ?? ''))) > $maxLen) {
            $errors[] = $label . ' maksimal ' . $maxLen . ' karakter.';
        }
    }

    if (!in_array($input['jenis_kelamin'] ?? '', ['L', 'P'], true)) {
        $errors[] = 'Pilih jenis kelamin Laki-laki atau Perempuan.';
    }

    $tglLahir = trim((string) ($input['tanggal_lahir'] ?? ''));
    if ($tglLahir !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $tglLahir);
        if (!$dt || $dt->format('Y-m-d') !== $tglLahir || (int) $dt->format('Y') < 1990 || $tglLahir > date('Y-m-d')) {
            $errors[] = 'Format atau nilai Tanggal Lahir tidak valid.';
        }
    }

    $tahunLulus = trim((string) ($input['tahun_lulus'] ?? ''));
    $maxTahun = (int) date('Y') + 1;
    if ($tahunLulus !== '' && (!preg_match('/^\d{4}$/', $tahunLulus) || (int) $tahunLulus < 2000 || (int) $tahunLulus > $maxTahun)) {
        $errors[] = 'Tahun lulus harus berupa 4 digit antara 2000 hingga ' . $maxTahun . '.';
    }

    $nilaiRapor = null;
    $nilaiInput = trim((string) ($input['nilai_rata_rapor'] ?? ''));
    if ($nilaiInput !== '') {
        if (!is_numeric($nilaiInput) || (float) $nilaiInput < 0 || (float) $nilaiInput > 100) {
            $errors[] = 'Nilai rata-rata rapor harus berupa angka antara 0 sampai 100.';
        } else {
            $nilaiRapor = number_format((float) $nilaiInput, 2, '.', '');
        }
    }

    if (empty($errors) && $nisn !== '') {
        $cekNisn = $conn->prepare('SELECT id FROM pendaftaran WHERE nisn = ? AND id != ? LIMIT 1');
        $cekNisn->bind_param('si', $nisn, $excludePendaftaranId);
        $cekNisn->execute();
        if ($cekNisn->get_result()->fetch_assoc()) {
            $errors[] = 'NISN tersebut sudah digunakan oleh pendaftar lain.';
        }
        $cekNisn->close();
    }

    return [$errors, $nilaiRapor];
}

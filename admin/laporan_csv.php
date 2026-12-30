<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';

require_login('admin');

$filters = [
    'jurusan_id'         => (int) ($_GET['jurusan_id'] ?? 0),
    'status_pendaftaran' => trim($_GET['status_pendaftaran'] ?? ''),
    'status_seleksi'     => trim($_GET['status_seleksi'] ?? ''),
];

$list = query_daftar_pendaftar($conn, $filters);

$safeCell = static function ($value): string {
    $str = (string) $value;
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
        return "'" . $str;
    }
    return $str;
};

$filename = 'laporan_spmb_smkn2_taliabu_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung membaca karakter dengan rapi
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'No',
    'No Pendaftaran',
    'NISN',
    'NIK',
    'Nama Lengkap',
    'JK',
    'Tempat Lahir',
    'Tanggal Lahir',
    'No HP Siswa',
    'Asal Sekolah',
    'Tahun Lulus',
    'Nilai Rata-Rata Rapor',
    'Kode Jurusan',
    'Nama Jurusan',
    'Status Verifikasi',
    'Hasil Seleksi',
]);

foreach ($list as $idx => $row) {
    fputcsv($out, [
        $idx + 1,
        $safeCell($row['no_pendaftaran']),
        $safeCell($row['nisn']),
        $safeCell($row['nik']),
        $safeCell($row['nama_lengkap']),
        $safeCell($row['jenis_kelamin']),
        $safeCell($row['tempat_lahir']),
        $safeCell($row['tanggal_lahir']),
        $safeCell($row['no_hp']),
        $safeCell($row['asal_sekolah']),
        $safeCell($row['tahun_lulus']),
        $safeCell($row['nilai_rata_rapor'] ?? ''),
        $safeCell($row['kode_jurusan']),
        $safeCell($row['nama_jurusan']),
        $safeCell(label_status_pendaftaran($row['status_pendaftaran'])[0]),
        $safeCell(label_status_seleksi($row['status_seleksi'])[0]),
    ]);
}

fclose($out);
exit;

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/galeri.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$kategoriMap = daftar_kategori_galeri();

$filterKategori = trim((string) ($_GET['kategori'] ?? ''));
if ($filterKategori !== '' && !isset($kategoriMap[$filterKategori])) {
    $filterKategori = '';
}

$galeriList = get_galeri_list($conn, $filterKategori, true);

// Hitung jumlah foto aktif per kategori agar slot kosong tetap terstruktur rapi
$semuaAktif = $filterKategori === '' ? $galeriList : get_galeri_list($conn, '', true);
$jumlahPerKategori = array_fill_keys(array_keys($kategoriMap), 0);
foreach ($semuaAktif as $row) {
    if (isset($jumlahPerKategori[$row['kategori']])) {
        $jumlahPerKategori[$row['kategori']]++;
    }
}

$pageTitle = 'Galeri Sekolah';
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="bento-card mb-4">
    <div class="bento-header-blue d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-images me-2"></i>Galeri Dokumentasi <?= e($pengaturan['nama_sekolah']) ?></span>
        <span class="badge bg-white text-dark"><?= count($semuaAktif) ?> Foto Tersedia</span>
    </div>
    <div class="p-3">
        <p class="small text-muted mb-3">
            Halaman ini disiapkan untuk menampilkan dokumentasi resmi lingkungan sekolah, fasilitas praktik, kegiatan jurusan (<strong>ATPH, APHP, OTKP</strong>), dan prestasi siswa <?= e($pengaturan['nama_sekolah']) ?>.
        </p>

        <!-- Filter Kategori -->
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(url('siswa/galeri.php')) ?>"
               class="btn btn-sm rounded-pill <?= $filterKategori === '' ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>">
                Semua (<?= count($semuaAktif) ?>)
            </a>
            <?php foreach ($kategoriMap as $kodeKat => $metaKat): ?>
                <a href="<?= e(url('siswa/galeri.php?kategori=' . $kodeKat)) ?>"
                   class="btn btn-sm rounded-pill <?= $filterKategori === $kodeKat ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?>">
                    <i class="bi <?= e($metaKat['icon']) ?> me-1"></i>
                    <?= e($metaKat['label']) ?> (<?= (int) $jumlahPerKategori[$kodeKat] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    </div> 
</div>

<?php if (!empty($galeriList)): ?>
    <div class="row g-4 mb-4">
        <?php foreach ($galeriList as $idx => $item): ?>
            <?php
            $katLabel = $kategoriMap[$item['kategori']]['label'] ?? $item['kategori'];
            $imgUrl = url('uploads/galeri/' . $item['nama_file']);
            $modalId = 'galeriModal_' . (int) $item['id'];
            ?>
            <div class="col-sm-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 overflow-hidden">
                    <a href="#<?= e($modalId) ?>" data-bs-toggle="modal" class="d-block">
                        <img src="<?= e($imgUrl) ?>" alt="<?= e($item['judul']) ?>" class="card-img-top galeri-thumb">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge text-bg-light border text-dark"><?= e($katLabel) ?></span>
                            <?php if (!empty($item['is_ilustrasi'])): ?>
                                <span class="badge text-bg-warning text-dark">Ilustrasi (Bukan Dokumentasi Asli)</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">Dokumentasi Sekolah</span>
                            <?php endif; ?>
                        </div>
                        <h6 class="fw-bold mb-1"><?= e($item['judul']) ?></h6>
                        <p class="small text-muted mb-2 flex-grow-1">
                            <?= $item['keterangan'] !== '' ? e($item['keterangan']) : 'Dokumentasi kegiatan ' . e($pengaturan['nama_sekolah']) . '.' ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
                            <span><?= e(format_tanggal($item['created_at'])) ?></span>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#<?= e($modalId) ?>">
                                Perbesar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Pratinjau Foto -->
            <div class="modal fade" id="<?= e($modalId) ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold"><?= e($item['judul']) ?></h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img src="<?= e($imgUrl) ?>" alt="<?= e($item['judul']) ?>" class="img-fluid rounded mb-3" style="max-height: 70vh;">
                            <?php if (!empty($item['is_ilustrasi'])): ?>
                                <div class="alert alert-warning small py-2 mb-2">
                                    Catatan: Gambar ini ditandai sebagai <strong>ilustrasi sementara</strong> dan bukan dokumentasi asli sekolah.
                                </div>
                            <?php endif; ?>
                            <?php if ($item['keterangan'] !== ''): ?>
                                <p class="small text-muted mb-0"><?= e($item['keterangan']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
// Tampilkan struktur slot kategori yang masih kosong agar galeri jelas & jujur
$kategoriDitampilkan = $filterKategori !== ''
    ? [$filterKategori => $kategoriMap[$filterKategori]]
    : $kategoriMap;

$slotKosong = [];
foreach ($kategoriDitampilkan as $kodeKat => $metaKat) {
    if (($jumlahPerKategori[$kodeKat] ?? 0) === 0) {
        $slotKosong[$kodeKat] = $metaKat;
    }
}
?>

<?php if (!empty($slotKosong)): ?>
    <div class="mb-2">
        <h6 class="fw-bold text-muted mb-3">
            <i class="bi bi-folder2-open me-1"></i>
            Struktur Slot Galeri yang Siap Diisi Foto Asli Sekolah
        </h6>
        <div class="row g-3">
            <?php foreach ($slotKosong as $kodeKat => $metaKat): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="galeri-slot-card h-100 p-4 text-center d-flex flex-column justify-content-center align-items-center">
                        <div class="galeri-slot-icon mb-3">
                            <i class="bi <?= e($metaKat['icon']) ?>"></i>
                        </div>
                        <span class="badge text-bg-light border text-dark mb-2">Slot Belum Diisi</span>
                        <h6 class="fw-bold mb-1"><?= e($metaKat['label']) ?></h6>
                        <p class="small text-muted mb-0"><?= e($metaKat['placeholder']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

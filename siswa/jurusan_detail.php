<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/pendaftaran.php';
require_once __DIR__ . '/../functions/galeri.php';
require_once __DIR__ . '/../functions/jurusan_detail.php';

$user = require_login('siswa');
$pengaturan = get_pengaturan($conn);
$pendaftaran = get_pendaftaran_by_user($conn, $user['id']);

$jurusanIdParam = (int) ($_GET['id'] ?? 0);
$kodeParam = trim((string) ($_GET['kode'] ?? ''));

$jurusan = get_jurusan_detail_data($conn, $jurusanIdParam, $kodeParam);
if (!$jurusan) {
    set_flash('warning', 'Data detail jurusan tidak ditemukan atau sedang tidak aktif.');
    redirect('siswa/dashboard.php');
}

$konten = $jurusan['konten'];
$isChosen = $pendaftaran && ((int) $pendaftaran['jurusan_id'] === (int) $jurusan['id']);
$isLocked = $pendaftaran && in_array($pendaftaran['status_pendaftaran'], ['menunggu_verifikasi', 'terverifikasi'], true);

// Ambil foto galeri kategori kegiatan_jurusan dari database (jika sudah diisi admin)
$galeriKegiatan = get_galeri_list($conn, 'kegiatan_jurusan', true);

$pageTitle = 'Detail Jurusan ' . $jurusan['kode_jurusan'];
include __DIR__ . '/../includes/dashboard_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="<?= e(url('siswa/dashboard.php')) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
    </a>
    <?php if ($isChosen): ?>
        <span class="badge text-bg-success fs-6 px-3 py-2">
            <i class="bi bi-check-circle-fill me-1"></i> Sedang Dipilih di Pendaftaran Anda
        </span>
    <?php endif; ?>
</div>

<!-- Hero Section Besar dengan Dominasi Biru-Putih & Aksen Kuning -->
<section class="jurusan-hero shadow-sm mb-4">
    <div class="jurusan-hero-content p-4 p-lg-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge jurusan-kode-badge px-3 py-2">
                        <i class="bi <?= e($konten['ikon']) ?> me-1"></i> <?= e($jurusan['kode_jurusan']) ?>
                    </span>
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-2">
                        <?= e($pengaturan['nama_sekolah']) ?>
                    </span>
                </div>
                <h2 class="fw-bold mb-2"><?= e($konten['nama_lengkap']) ?></h2>
                <p class="fw-semibold text-warning mb-2 small"><?= e($konten['tagline']) ?></p>
                <p class="mb-0 opacity-95"><?= e($konten['deskripsi']) ?></p>
            </div>
            <div class="col-lg-4">
                <div class="jurusan-quota-box p-3 rounded-4">
                    <div class="small text-uppercase fw-semibold opacity-85 mb-2">Informasi Daya Tampung</div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-white border-opacity-25">
                        <span>Kuota Jurusan</span>
                        <strong class="fs-5"><?= (int) $jurusan['kuota'] ?> Siswa</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-white border-opacity-25">
                        <span>Total Pendaftar</span>
                        <strong><?= (int) $jurusan['total_pendaftar'] ?> Siswa</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span>Sisa Kuota Resmi</span>
                        <strong class="text-warning fs-5"><?= (int) $jurusan['sisa_kuota'] ?> Kursi</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Grid Card: Materi Pembelajaran, Contoh Kegiatan Praktik, Prospek Kerja -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-journal-bookmark-fill me-2"></i>Materi Pembelajaran
            </div>
            <div class="p-3">
                <ul class="list-group list-group-flush small">
                    <?php foreach ($konten['materi'] as $item): ?>
                        <li class="list-group-item px-0 py-2 d-flex align-items-start gap-2">
                            <i class="bi bi-check2-circle text-primary mt-1 flex-shrink-0"></i>
                            <span><?= e($item) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-tools me-2"></i>Contoh Kegiatan Praktik
            </div>
            <div class="p-3">
                <ul class="list-group list-group-flush small">
                    <?php foreach ($konten['praktik'] as $item): ?>
                        <li class="list-group-item px-0 py-2 d-flex align-items-start gap-2">
                            <i class="bi bi-play-circle-fill text-success mt-1 flex-shrink-0"></i>
                            <span><?= e($item) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="bento-card h-100">
            <div class="bento-header-blue">
                <i class="bi bi-briefcase-fill me-2"></i>Prospek Kerja Lulusan
            </div>
            <div class="p-3">
                <ul class="list-group list-group-flush small">
                    <?php foreach ($konten['prospek'] as $item): ?>
                        <li class="list-group-item px-0 py-2 d-flex align-items-start gap-2">
                            <i class="bi bi-star-fill text-warning mt-1 flex-shrink-0"></i>
                            <span><?= e($item) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Bagian PKL yang Menonjol dan Jelas -->
<section class="pkl-highlight-card shadow-sm mb-4 p-4">
    <div class="row align-items-center g-3 mb-3">
        <div class="col-md-8">
            <span class="badge pkl-badge mb-2 px-3 py-1">Praktik Kerja Lapangan (PKL)</span>
            <h5 class="fw-bold mb-1">Contoh Bidang &amp; Lokasi PKL Jurusan <?= e($jurusan['kode_jurusan']) ?></h5>
            <p class="small text-muted mb-0">
                Siswa <?= e($jurusan['kode_jurusan']) ?> berkesempatan melaksanakan PKL di dunia usaha, industri, dan instansi mitra berikut:
            </p>
        </div>
    </div>
    <div class="row g-3">
        <?php foreach ($konten['pkl'] as $bidangPkl): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="pkl-item-box h-100 p-3 rounded-3 d-flex align-items-center gap-2">
                    <span class="pkl-item-icon"><i class="bi bi-building-check"></i></span>
                    <span class="fw-semibold small"><?= e($bidangPkl) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Galeri Kegiatan Jurusan (Struktur Mudah Diisi, Tidak Mengklaim Ilustrasi sebagai Dokumentasi Asli) -->
<section class="bento-card mb-4">
    <div class="bento-header-blue d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-images me-2"></i>Galeri Kegiatan Jurusan <?= e($jurusan['kode_jurusan']) ?></span>
        <a href="<?= e(url('siswa/galeri.php?kategori=kegiatan_jurusan')) ?>" class="text-white text-decoration-none small">
            Lihat Semua Galeri &rarr;
        </a>
    </div>
    <div class="p-4">
        <?php if (!empty($galeriKegiatan)): ?>
            <div class="row g-3">
                <?php foreach (array_slice($galeriKegiatan, 0, 6) as $gItem): ?>
                    <?php
                    $gUrl = url('uploads/galeri/' . $gItem['nama_file']);
                    $gModal = 'jurGalModal_' . (int) $gItem['id'];
                    ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="card border h-100 overflow-hidden">
                            <a href="#<?= e($gModal) ?>" data-bs-toggle="modal">
                                <img src="<?= e($gUrl) ?>" alt="<?= e($gItem['judul']) ?>" class="card-img-top galeri-thumb">
                            </a>
                            <div class="card-body">
                                <?php if (!empty($gItem['is_ilustrasi'])): ?>
                                    <span class="badge text-bg-warning text-dark mb-1">Ilustrasi (Bukan Dokumentasi Asli)</span>
                                <?php else: ?>
                                    <span class="badge text-bg-success mb-1">Dokumentasi Sekolah</span>
                                <?php endif; ?>
                                <h6 class="fw-bold small mb-1"><?= e($gItem['judul']) ?></h6>
                                <?php if ($gItem['keterangan'] !== ''): ?>
                                    <p class="small text-muted mb-0"><?= e($gItem['keterangan']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="<?= e($gModal) ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold"><?= e($gItem['judul']) ?></h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body text-center">
                                    <img src="<?= e($gUrl) ?>" alt="<?= e($gItem['judul']) ?>" class="img-fluid rounded mb-2" style="max-height: 70vh;">
                                    <?php if (!empty($gItem['is_ilustrasi'])): ?>
                                        <div class="alert alert-warning small py-2">Foto ini merupakan ilustrasi sementara, bukan dokumentasi asli sekolah.</div>
                                    <?php endif; ?>
                                    <?php if ($gItem['keterangan'] !== ''): ?>
                                        <p class="small text-muted mb-0"><?= e($gItem['keterangan']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-light border small mb-3">
                <i class="bi bi-info-circle text-primary me-1"></i>
                Foto dokumentasi asli kegiatan jurusan <strong><?= e($jurusan['kode_jurusan']) ?></strong> belum diunggah oleh panitia. Slot berikut disiapkan untuk dokumentasi resmi sekolah di kemudian hari.
            </div>
            <div class="row g-3">
                <?php foreach ($konten['slot_galeri'] as $slotJudul): ?>
                    <div class="col-sm-6 col-lg-4">
                        <div class="galeri-slot-card p-4 text-center h-100 d-flex flex-column justify-content-center align-items-center">
                            <div class="galeri-slot-icon mb-2"><i class="bi bi-camera"></i></div>
                            <span class="badge text-bg-light border text-dark mb-2">Slot Galeri Siap Diisi</span>
                            <div class="fw-bold small mb-1"><?= e($slotJudul) ?></div>
                            <div class="text-muted" style="font-size: 0.76rem;">Menunggu unggahan dokumentasi resmi sekolah</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Section Khusus Bagian Paling Bawah: Ajakan & Tombol Pilih Jurusan Ini -->
<section class="jurusan-cta-section shadow-sm text-center p-4 p-md-5">
    <h4 class="fw-bold mb-2">Apakah Kamu Tertarik dengan Jurusan Ini?</h4>
    <p class="mx-auto mb-4 opacity-95" style="max-width: 680px;">
        Setelah mengenal lebih jauh mengenai jurusan ini, sekarang saatnya menentukan pilihanmu dan memulai perjalanan pendidikanmu di <?= e($pengaturan['nama_sekolah']) ?>.
    </p>

    <a href="<?= e(url('siswa/formulir.php?jurusan_id=' . (int) $jurusan['id'])) ?>" class="btn btn-hero-cta btn-lg fw-bold rounded-pill px-5 py-2">
        <i class="bi bi-check2-square me-1"></i> Pilih Jurusan Ini
    </a>

    <?php if ($isLocked): ?>
        <div class="small mt-3 text-warning">
            <i class="bi bi-lock-fill me-1"></i>
            Catatan: Pendaftaran Anda saat ini berstatus <strong><?= e(label_status_pendaftaran($pendaftaran['status_pendaftaran'])[0]) ?></strong> sehingga formulir terkunci.
        </div>
    <?php elseif ($isChosen): ?>
        <div class="small mt-3 opacity-90">
            <i class="bi bi-check-circle-fill me-1"></i>
            Jurusan ini sudah tercatat sebagai pilihan pada draft formulir Anda. Klik tombol di atas bila ingin memeriksa atau menyimpan formulir.
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>

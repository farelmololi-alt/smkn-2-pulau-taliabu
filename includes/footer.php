<?php
/**
 * Footer templat halaman publik & autentikasi.
 */
?>
    </div>
</main>

<footer class="bg-white border-top py-3 mt-auto no-print">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-muted">
        <div>
            &copy; <?= date('Y') ?> <strong><?= e(SCHOOL_NAME) ?></strong> &mdash; Sistem Informasi Penerimaan Murid Baru (SPMB).
        </div>
        <div>
            Panitia SPMB Resmi SMK Negeri 2 Pulau Taliabu
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>

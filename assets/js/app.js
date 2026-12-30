/**
 * Skrip interaktif sisi klien untuk validasi ukuran file, pratinjau dokumen, dan konfirmasi aksi.
 */
document.addEventListener('DOMContentLoaded', function () {
    const maxBytes = 2 * 1024 * 1024;
    document.querySelectorAll('input[type="file"][data-validate-upload]').forEach(function (input) {
        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                return;
            }
            if (file.size > maxBytes) {
                alert('Ukuran file "' + file.name + '" melebihi 2 MB. Silakan perkecil atau pilih file lain.');
                this.value = '';
                return;
            }

            const previewTarget = this.dataset.previewTarget;
            if (!previewTarget) {
                return;
            }
            const container = document.getElementById(previewTarget);
            if (!container) {
                return;
            }

            container.textContent = '';
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Pratinjau Dokumen';
                    img.className = 'img-thumbnail mt-2';
                    img.style.maxHeight = '120px';
                    container.appendChild(img);
                };
                reader.readAsDataURL(file);
            } else {
                const info = document.createElement('div');
                info.className = 'small text-muted mt-2';
                const icon = document.createElement('i');
                icon.className = 'bi bi-file-earmark-pdf text-danger me-1';
                info.appendChild(icon);
                info.appendChild(document.createTextNode('File dipilih: ' + file.name));
                container.appendChild(info);
            }
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Apakah Anda yakin?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) {
                return;
            }
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });
});

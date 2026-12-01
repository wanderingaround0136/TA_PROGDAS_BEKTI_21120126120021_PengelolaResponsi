document.addEventListener('DOMContentLoaded', () => {
    const anggotaWrap = document.getElementById('anggota-list');
    const addAnggotaBtn = document.getElementById('add-anggota-btn');

    if (anggotaWrap && addAnggotaBtn) {
        const updateRemoveButtons = () => {
            const rows = anggotaWrap.querySelectorAll('.anggota-row');
            rows.forEach((row) => {
                const btn = row.querySelector('.remove-anggota-btn');
                if (btn) {
                    btn.disabled = rows.length <= 1;
                }
            });
        };

        addAnggotaBtn.addEventListener('click', () => {
            const firstRow = anggotaWrap.querySelector('.anggota-row');
            if (!firstRow) {
                return;
            }
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach((input) => {
                input.value = '';
            });
            anggotaWrap.appendChild(clone);
            updateRemoveButtons();
        });

        anggotaWrap.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof HTMLElement) || !target.classList.contains('remove-anggota-btn')) {
                return;
            }
            const rows = anggotaWrap.querySelectorAll('.anggota-row');
            if (rows.length <= 1) {
                return;
            }
            const row = target.closest('.anggota-row');
            if (row) {
                row.remove();
                updateRemoveButtons();
            }
        });

        updateRemoveButtons();
    }

    const copyBtn = document.getElementById('copy-link-btn');
    const linkEl = document.getElementById('active-form-link');
    if (copyBtn && linkEl && navigator.clipboard) {
        copyBtn.addEventListener('click', async () => {
            const path = linkEl.dataset.path || linkEl.textContent || '';
            const fullUrl = window.location.origin + path.trim();
            try {
                await navigator.clipboard.writeText(fullUrl);
                const oldText = copyBtn.textContent;
                copyBtn.textContent = 'Tersalin!';
                setTimeout(() => {
                    copyBtn.textContent = oldText;
                }, 1600);
            } catch (_) {
                // Abaikan jika browser memblokir akses clipboard
            }
        });
    }
});

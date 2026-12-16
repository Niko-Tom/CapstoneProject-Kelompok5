
document.addEventListener('DOMContentLoaded', function () {
    const targetPage = document.getElementById('targetPageRoot');

    if (!targetPage) return;

    // Konfirmasi sebelum form di-reset
    const form = targetPage.querySelector('.target-form');

    if (form) {
        form.addEventListener('reset', function (event) {
            const confirmed = confirm(
                'Apakah kamu yakin ingin mengosongkan seluruh isian form?'
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    }

    // Mencegah input target kurang dari 1 PCS
    const targetInput = document.getElementById('target_pcs');

    if (targetInput) {
        targetInput.addEventListener('input', function () {
            if (this.value !== '' && Number(this.value) < 1) {
                this.setCustomValidity(
                    'Target produksi minimal 1 PCS.'
                );
            } else {
                this.setCustomValidity('');
            }
        });
    }
});

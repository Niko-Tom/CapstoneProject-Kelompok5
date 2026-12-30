document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-pgt-digits').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = input.value.replace(/\D+/g, '').slice(0, 14);
        });
    });

    document.querySelectorAll('.js-confirm-delete-konsultasi').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const kode = form.getAttribute('data-kode') || 'pesan ini';
            if (!window.confirm('Hapus pesan konsultasi ' + kode + '? Tindakan ini tidak dapat dibatalkan.')) {
                event.preventDefault();
            }
        });
    });
});

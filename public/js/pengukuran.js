function openModal(id) {
    const modal = document.getElementById(id);

    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);

    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.measure-modal').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target.classList.contains('modal-overlay')) {
                closeModal(modal.id);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.measure-modal.show').forEach(function (modal) {
                closeModal(modal.id);
            });
        }
    });

    const excelFile = document.getElementById('excelFile');
    const excelFileName = document.getElementById('excelFileName');

    if (excelFile && excelFileName) {
        excelFile.addEventListener('change', function () {
            if (this.files.length > 0) {
                excelFileName.textContent = 'File dipilih: ' + this.files[0].name;
            } else {
                excelFileName.textContent = '';
            }
        });
    }

});
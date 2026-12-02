document.addEventListener('DOMContentLoaded', function () {
    const printBtn = document.getElementById('btnPrintKartuSpk');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }
});

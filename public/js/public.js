document.addEventListener('DOMContentLoaded', function () {
    // ===== Mobile Drawer Menu Publik =====
    const mobileBtn = document.getElementById('pubMobileMenuBtn');
    const mobileClose = document.getElementById('pubMobileCloseBtn');
    const mobileDrawer = document.getElementById('pubMobileDrawer');
    const mobileBackdrop = document.getElementById('pubMobileBackdrop');

    function openMobileMenu() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.add('is-open');
        mobileDrawer.setAttribute('aria-hidden', 'false');
        mobileBackdrop?.classList.add('is-open');
        mobileBtn?.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileMenu() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.remove('is-open');
        mobileDrawer.setAttribute('aria-hidden', 'true');
        mobileBackdrop?.classList.remove('is-open');
        mobileBtn?.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    mobileBtn?.addEventListener('click', openMobileMenu);
    mobileClose?.addEventListener('click', closeMobileMenu);
    mobileBackdrop?.addEventListener('click', closeMobileMenu);

    mobileDrawer?.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', closeMobileMenu);
    });

    // ===== Modal Detail Portofolio =====
    const portfolioModal = document.getElementById('pubPortfolioModal');
    const modalTitle = document.getElementById('pubModalTitle');
    const modalImg = document.getElementById('pubModalImg');
    const modalSector = document.getElementById('pubModalSector');
    const modalMaterial = document.getElementById('pubModalMaterial');
    const modalNeed = document.getElementById('pubModalNeed');
    const modalResult = document.getElementById('pubModalResult');
    const modalWaLink = document.getElementById('pubModalWaLink');

    function closePortfolioModal() {
        if (!portfolioModal) return;
        portfolioModal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.js-open-portfolio-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!portfolioModal) return;
            if (modalTitle) modalTitle.textContent = btn.getAttribute('data-title') || 'Detail Proyek';
            if (modalImg) {
                modalImg.src = btn.getAttribute('data-image') || '';
                modalImg.alt = btn.getAttribute('data-title') || 'Foto Proyek';
            }
            if (modalSector) modalSector.textContent = btn.getAttribute('data-sector') || '';
            if (modalMaterial) modalMaterial.textContent = 'Bahan: ' + (btn.getAttribute('data-material') || '-');
            if (modalNeed) modalNeed.textContent = btn.getAttribute('data-need') || '';
            if (modalResult) modalResult.textContent = btn.getAttribute('data-result') || '';
            if (modalWaLink) modalWaLink.href = btn.getAttribute('data-wa-url') || '#';

            portfolioModal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        });
    });

    document.querySelectorAll('[data-close-pub-modal]').forEach(function (btn) {
        btn.addEventListener('click', closePortfolioModal);
    });

    portfolioModal?.addEventListener('click', function (event) {
        if (event.target === portfolioModal) {
            closePortfolioModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileMenu();
            closePortfolioModal();
        }
    });

    // ===== Ring Progres SVG & Bar Divisi (Halaman Lacak Pesanan) =====
    document.querySelectorAll('.js-track-ring-fill').forEach(function (circle) {
        const rawPct = parseFloat(circle.getAttribute('data-progress') || '0');
        const pct = Math.max(0, Math.min(100, isNaN(rawPct) ? 0 : rawPct));
        const radius = parseFloat(circle.getAttribute('r') || '36');
        const circumference = 2 * Math.PI * radius;

        circle.style.strokeDasharray = circumference.toFixed(2);
        circle.style.strokeDashoffset = (circumference * (1 - pct / 100)).toFixed(2);
    });

    document.querySelectorAll('.js-track-bar-fill').forEach(function (bar) {
        const rawPct = parseFloat(bar.getAttribute('data-bar-width') || '0');
        const pct = Math.max(0, Math.min(100, isNaN(rawPct) ? 0 : rawPct));
        bar.style.width = pct + '%';
    });

    // ===== Input Nomor WhatsApp Hanya Angka (Halaman Hubungi Kami) =====
    document.querySelectorAll('.js-digits-only').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = input.value.replace(/\D+/g, '').slice(0, 13);
        });
    });
});

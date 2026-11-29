
/**
 * =========================================================
 * SIRMED V3 - DISPLAY BED
 * =========================================================
 */

window.BedDisplay = (() => {

    const REFRESH_INTERVAL = 10000;

    // Durasi perjalanan scroll dari atas ke bawah (ms)
    const SCROLL_DURATION = 45000;

    // Waktu berhenti di bawah sebelum kembali ke atas (ms)
    const BOTTOM_PAUSE = 5000;

    // Waktu kembali ke atas (ms)
    const RESET_DURATION = 1200;

    let progressAnimation = null;
    let scrollAnimation = null;
    let scrollPauseTimer = null;

    let manualScrolling = false;
    let manualScrollTimer = null;

    let scrollCycle = 'down';
    let scrollStartTime = null;
    let scrollStartPosition = 0;

    let initialized = false;

    function getRoot() {
        return document.querySelector('.bed-display-page');
    }

    function getScrollContainer() {
        return document.getElementById('bedDisplayScroll');
    }

    function getProgressBar() {
        return document.getElementById('bedDisplayProgress');
    }

    function setLoadingMode(button) {
        document.querySelectorAll('.bed-mode-btn').forEach(btn => {
            btn.classList.remove('loading-active');
        });

        button.classList.add('loading-active');
    }

    /* =====================================================
       PROGRESS BAR
    ===================================================== */

    function startProgress() {
        stopProgress();

        const bar = getProgressBar();

        if (!bar) return;

        const start = performance.now();

        function animate(now) {
            const elapsed = now - start;
            const percent = Math.min((elapsed / REFRESH_INTERVAL) * 100, 100);

            bar.style.width = percent + '%';

            if (elapsed < REFRESH_INTERVAL) {
                progressAnimation = requestAnimationFrame(animate);
            } else {
                bar.style.width = '0%';
                startProgress();
            }
        }

        progressAnimation = requestAnimationFrame(animate);
    }

    function stopProgress() {
        if (progressAnimation !== null) {
            cancelAnimationFrame(progressAnimation);
            progressAnimation = null;
        }
    }

    /* =====================================================
       MANUAL REFRESH
    ===================================================== */

    function refresh() {
        const root = getRoot();

        if (!root) return;

        const wireId = root.getAttribute('wire:id');

        if (!wireId || !window.Livewire) return;

        const livewireComponent = window.Livewire.find(wireId);

        if (livewireComponent) {
            livewireComponent.call('refreshData');
        }

        startProgress();
    }

    /* =====================================================
       FULLSCREEN
    ===================================================== */

    async function toggleFullscreen() {
        const root = getRoot();

        if (!root) return;

        try {
            if (!document.fullscreenElement) {
                await root.requestFullscreen();
            } else {
                await document.exitFullscreen();
            }
        } catch (error) {
            console.error('Fullscreen gagal:', error);
        }
    }

    /* =====================================================
       AUTO SCROLL
    ===================================================== */

    function stopAutoScroll() {
        if (scrollAnimation !== null) {
            cancelAnimationFrame(scrollAnimation);
            scrollAnimation = null;
        }

        if (scrollPauseTimer !== null) {
            clearTimeout(scrollPauseTimer);
            scrollPauseTimer = null;
        }

        scrollStartTime = null;
    }

    // Easing agar gerakan lebih natural
    function easeInOutCubic(t) {
        return t < 0.5
            ? 4 * t * t * t
            : 1 - Math.pow(-2 * t + 2, 3) / 2;
    }

    function startAutoScroll() {
        stopAutoScroll();

        const container = getScrollContainer();

        if (!container) return;

        scrollCycle = 'down';

        // Mulai dari paling atas
        container.scrollTop = 0;

        function animateScroll(now) {
            if (manualScrolling) {
                scrollAnimation = requestAnimationFrame(animateScroll);
                return;
            }

            const maxScroll = Math.max(
                0,
                container.scrollHeight - container.clientHeight
            );

            // Konten tidak cukup panjang untuk scroll
            if (maxScroll <= 10) {
                scrollAnimation = requestAnimationFrame(animateScroll);
                return;
            }

            if (scrollCycle === 'down') {

                if (scrollStartTime === null) {
                    scrollStartTime = now;
                    scrollStartPosition = container.scrollTop;
                }

                const elapsed = now - scrollStartTime;
                const progress = Math.min(elapsed / SCROLL_DURATION, 1);
                const eased = easeInOutCubic(progress);

                const targetPosition =
                    scrollStartPosition +
                    (maxScroll - scrollStartPosition) * eased;

                container.scrollTop = targetPosition;

                if (progress >= 1) {
                    container.scrollTop = maxScroll;

                    scrollCycle = 'pause';
                    scrollStartTime = null;

                    scrollPauseTimer = setTimeout(() => {
                        if (manualScrolling) return;

                        scrollCycle = 'reset';
                        scrollStartTime = null;
                        scrollStartPosition = container.scrollTop;

                        scrollAnimation = requestAnimationFrame(animateScroll);
                    }, BOTTOM_PAUSE);

                    return;
                }

            } else if (scrollCycle === 'reset') {

                if (scrollStartTime === null) {
                    scrollStartTime = now;
                    scrollStartPosition = container.scrollTop;
                }

                const elapsed = now - scrollStartTime;
                const progress = Math.min(elapsed / RESET_DURATION, 1);
                const eased = easeInOutCubic(progress);

                container.scrollTop =
                    scrollStartPosition * (1 - eased);

                if (progress >= 1) {
                    container.scrollTop = 0;

                    scrollCycle = 'down';
                    scrollStartTime = null;
                    scrollStartPosition = 0;
                }

            }

            scrollAnimation = requestAnimationFrame(animateScroll);
        }

        scrollAnimation = requestAnimationFrame(animateScroll);
    }

    /* =====================================================
       DETECT MANUAL SCROLL
    ===================================================== */

    function detectManualScroll() {
        const container = getScrollContainer();

        if (!container) return;

        // Hindari listener terpasang berkali-kali
        if (container.dataset.bedScrollListener === 'true') {
            return;
        }

        container.dataset.bedScrollListener = 'true';

        function pauseAutoScroll() {
            manualScrolling = true;

            clearTimeout(manualScrollTimer);

            manualScrollTimer = setTimeout(() => {
                manualScrolling = false;

                // Mulai siklus baru dari posisi terakhir
                scrollCycle = 'down';
                scrollStartTime = null;
                scrollStartPosition = container.scrollTop;
            }, 5000);
        }

        container.addEventListener('wheel', pauseAutoScroll, {
            passive: true
        });

        container.addEventListener('touchstart', pauseAutoScroll, {
            passive: true
        });

        container.addEventListener('touchend', pauseAutoScroll, {
            passive: true
        });
    }

    /* =====================================================
       INIT
    ===================================================== */

    function init() {
        const root = getRoot();

        if (!root) return;

        startProgress();
        startAutoScroll();
        detectManualScroll();

        initialized = true;
    }

    /* =====================================================
       LIVEWIRE EVENTS
    ===================================================== */
    function registerLivewireEvents() {
        if (!window.Livewire) return;

        Livewire.on('bed-display-updated', () => {
            // Refresh progress bar saja
            // Jangan reset / restart auto-scroll
            startProgress();
        });
    }

    document.addEventListener('livewire:init', registerLivewireEvents);

    document.addEventListener('DOMContentLoaded', init);

    // Dukungan navigasi Livewire
    document.addEventListener('livewire:navigated', () => {
        if (!initialized || !getRoot()) {
            init();
        }
    });

    /* =====================================================
       FULLSCREEN CHANGE
    ===================================================== */

    document.addEventListener('fullscreenchange', () => {
        const button = document.querySelector('.bed-display-fullscreen');

        if (!button) return;

        const icon = button.querySelector('i');
        const label = button.querySelector('span');

        if (document.fullscreenElement) {
            if (icon) icon.className = 'ti ti-arrows-minimize';
            if (label) label.textContent = 'Keluar Fullscreen';
        } else {
            if (icon) icon.className = 'ti ti-arrows-maximize';
            if (label) label.textContent = 'Fullscreen';
        }

        // Sesuaikan scroll setelah ukuran fullscreen berubah
        const container = getScrollContainer();

        if (container) {
            container.scrollTop = 0;
            startAutoScroll();
        }
    });

    return {
        init,
        refresh,
        setLoadingMode,
        toggleFullscreen,
        startProgress,
        startAutoScroll,
        stopAutoScroll
    };

})();

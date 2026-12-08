(function () {
    'use strict';

    const SELECTOR = '.resume-ranap-monitoring-page';

    // Hindari pemasangan event handler berulang
    if (window.ResumeRanapMonitoringInitialized) {
        return;
    }

    window.ResumeRanapMonitoringInitialized = true;

    /**
     * =========================================================
     * PREVIEW RESUME RAWAT INAP
     * =========================================================
     */
    document.addEventListener('click', function (event) {

        const button = event.target.closest(
            `${SELECTOR} .js-preview-resume-ranap`
        );

        if (!button) return;

        event.preventDefault();

        const url = button.dataset.url;

        if (!url) {
            console.error('URL preview Resume Rawat Inap tidak ditemukan.');
            return;
        }

        if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            console.error('Bootstrap Modal belum tersedia.');
            return;
        }

        const modalElement = document.getElementById(
            'modalPreviewResumeRanap'
        );

        if (!modalElement) {
            console.error('Modal Preview Resume Rawat Inap tidak ditemukan.');
            return;
        }

        const iframe = modalElement.querySelector(
            '#resumeRanapPdfFrame'
        );

        const loading = modalElement.querySelector(
            '#resumeRanapPdfLoading'
        );

        const patientInfo = modalElement.querySelector(
            '#resumeRanapPreviewPatient'
        );

        const openNewTab = modalElement.querySelector(
            '#resumeRanapOpenNewTab'
        );

        if (!iframe) return;

        // Cegah klik berulang selama modal dibuka
        if (
            modalElement.dataset.opening === '1' ||
            modalElement.classList.contains('show')
        ) {
            return;
        }

        modalElement.dataset.opening = '1';

        // Tampilkan loading
        loading?.classList.remove('d-none');

        // Informasi pasien
        if (patientInfo) {
            patientInfo.textContent = button.dataset.pasien || '';
        }

        // Link alternatif
        if (openNewTab) {
            openNewTab.href = url;
        }

        // Tangani PDF selesai dimuat
        iframe.onload = function () {
            if (
                iframe.src &&
                !iframe.src.endsWith('about:blank')
            ) {
                loading?.classList.add('d-none');
            }
        };

        // Tampilkan modal
        const modal = bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

        modal.show();

        // Jalankan printPreview controller
        iframe.src = url;
    });

    /**
     * =========================================================
     * MODAL DITUTUP
     * =========================================================
     */
    document.addEventListener('hidden.bs.modal', function (event) {

        if (event.target.id !== 'modalPreviewResumeRanap') {
            return;
        }

        const modalElement = event.target;

        const iframe = modalElement.querySelector(
            '#resumeRanapPdfFrame'
        );

        const loading = modalElement.querySelector(
            '#resumeRanapPdfLoading'
        );

        const patientInfo = modalElement.querySelector(
            '#resumeRanapPreviewPatient'
        );

        const openNewTab = modalElement.querySelector(
            '#resumeRanapOpenNewTab'
        );

        if (iframe) {
            iframe.onload = null;
            iframe.src = 'about:blank';
        }

        loading?.classList.remove('d-none');

        if (patientInfo) {
            patientInfo.textContent = '';
        }

        if (openNewTab) {
            openNewTab.removeAttribute('href');
        }

        modalElement.dataset.opening = '0';
    });

    /**
     * =========================================================
     * RESET STATUS OPENING
     * =========================================================
     */
    document.addEventListener('show.bs.modal', function (event) {

        if (event.target.id !== 'modalPreviewResumeRanap') {
            return;
        }

        event.target.dataset.opening = '1';
    });

    console.info('Resume Rawat Inap Monitoring initialized.');

})();

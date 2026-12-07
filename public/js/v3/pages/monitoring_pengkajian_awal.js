
(function () {
    'use strict';

    const SELECTOR = '.pengkajian-monitoring-page';

    /**
     * =========================================================
     * OPEN EMR WINDOWED
     * =========================================================
     */
    function initOpenEmr() {
        if (document.documentElement.dataset.emrMonitoringHandler === '1') {
            return;
        }

        document.documentElement.dataset.emrMonitoringHandler = '1';

        document.addEventListener('click', function (event) {
            const button = event.target.closest(
                `${SELECTOR} .js-open-emr-pengkajian`
            );

            if (!button) return;

            const kunjungan = button.dataset.kunjungan;

            if (!kunjungan) {
                alert('Nomor kunjungan tidak ditemukan.');
                return;
            }

            const norm = button.dataset.norm || '';
            const namaPasien = button.dataset.namapasien || '';
            const masuk = button.dataset.masuk || '';
            const namaRuangan = button.dataset.namaruangan || '';
            const namaDpjp = button.dataset.namadpjp || '';

            // Susunan title tab EMR
            const title = [
                norm,
                namaPasien,
                masuk,
                namaRuangan,
                namaDpjp
            ].filter(Boolean).join(' - ');

            const url =
                `/v3/emr/${encodeURIComponent(kunjungan)}` +
                `?workspace=1#title=${encodeURIComponent(title)}`;

            const width = Math.min(1600, screen.availWidth);
            const height = Math.min(950, screen.availHeight);

            const left = Math.max(0, (screen.availWidth - width) / 2);
            const top = Math.max(0, (screen.availHeight - height) / 2);

            const features = [
                `width=${width}`,
                `height=${height}`,
                `left=${left}`,
                `top=${top}`,
                'resizable=yes',
                'scrollbars=yes',
                'toolbar=no',
                'menubar=no',
                'location=yes',
                'status=yes'
            ].join(',');

            const popup = window.open(
                url,
                `EMR_${kunjungan}`,
                features
            );

            if (!popup) {
                alert('Popup diblokir browser. Izinkan popup untuk situs ini.');
                return;
            }

            popup.focus();
        });
    }

    /**
     * =========================================================
     * PDF PREVIEW MODAL
     * =========================================================
     */
    function initPdfPreview() {
        const modalElement = document.getElementById(
            'modalPreviewPengkajianPdf'
        );

        const iframe = document.getElementById('pdfPreviewFrame');
        const loading = document.getElementById('pdfPreviewLoading');
        const patientInfo = document.getElementById('pdfPreviewPatient');
        const openNewTab = document.getElementById('pdfPreviewOpenNewTab');

        if (!modalElement || !iframe) return;

        if (modalElement.dataset.initialized === '1') return;

        if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            console.error('Bootstrap Modal belum tersedia.');
            return;
        }

        modalElement.dataset.initialized = '1';

        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

        function showPdfLoading() {
            if (loading) {
                loading.classList.remove('d-none');
            }
        }

        function hidePdfLoading() {
            if (loading) {
                loading.classList.add('d-none');
            }
        }

        // PDF selesai dimuat ke iframe
        iframe.addEventListener('load', function () {
            if (iframe.src !== 'about:blank') {
                hidePdfLoading();
            }
        });

        // Klik tombol Preview PDF
        document.addEventListener('click', function (event) {
            const button = event.target.closest(
                `${SELECTOR} .js-preview-pengkajian-pdf`
            );

            if (!button) return;

            const url = button.dataset.url;

            if (!url) return;

            // Tampilkan loading sebelum memuat PDF
            showPdfLoading();

            if (patientInfo) {
                patientInfo.textContent = button.dataset.pasien || '';
            }

            if (openNewTab) {
                openNewTab.href = url;
            }

            // Tampilkan modal terlebih dahulu
            modal.show();

            // Muat PDF
            iframe.src = url;
        });

        // Bersihkan ketika modal ditutup
        modalElement.addEventListener('hidden.bs.modal', function () {
            iframe.src = 'about:blank';

            showPdfLoading();

            if (patientInfo) {
                patientInfo.textContent = '';
            }

            if (openNewTab) {
                openNewTab.removeAttribute('href');
            }
        });
    }

    /**
     * =========================================================
     * INITIALIZATION
     * =========================================================
     */
    function init() {
        initOpenEmr();
        initPdfPreview();
    }

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('livewire:navigated', init);

})();


(function () {
    'use strict';

    const SELECTOR = '.pengkajian-monitoring-page';

    // Cegah seluruh event handler terpasang berulang
    if (window.PengkajianMonitoringEventsInitialized) {
        return;
    }

    window.PengkajianMonitoringEventsInitialized = true;

    /**
     * =========================================================
     * OPEN EMR WINDOWED
     * =========================================================
     */
    document.addEventListener('click', function (event) {
        const button = event.target.closest(
            `${SELECTOR} .js-open-emr-pengkajian`
        );

        if (!button) return;

        event.preventDefault();

        const kunjungan = button.dataset.kunjungan;

        if (!kunjungan) {
            alert('Nomor kunjungan tidak ditemukan.');
            return;
        }

        const title = [
            button.dataset.norm || '',
            button.dataset.namapasien || '',
            button.dataset.masuk || '',
            button.dataset.namaruangan || '',
            button.dataset.namadpjp || ''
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

    /**
     * =========================================================
     * PDF PREVIEW
     * EVENT DELEGATION
     * =========================================================
     */

    // Klik tombol preview PDF
    document.addEventListener('click', function (event) {
        const button = event.target.closest(
            `${SELECTOR} .js-preview-pengkajian-pdf`
        );

        if (!button) return;

        event.preventDefault();

        const url = button.dataset.url;

        if (!url) {
            console.error('URL PDF tidak ditemukan.');
            return;
        }

        if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            console.error('Bootstrap Modal belum tersedia.');
            return;
        }

        // Ambil elemen modal yang sedang aktif di DOM
        const modalElement = document.getElementById(
            'modalPreviewPengkajianPdf'
        );

        if (!modalElement) {
            console.error('Modal Preview PDF tidak ditemukan.');
            return;
        }

        const iframe = modalElement.querySelector('#pdfPreviewFrame');
        const loading = modalElement.querySelector('#pdfPreviewLoading');
        const patientInfo = modalElement.querySelector('#pdfPreviewPatient');
        const openNewTab = modalElement.querySelector('#pdfPreviewOpenNewTab');

        if (!iframe) return;

        // Cegah klik berulang ketika modal sedang dibuka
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

        // Pasang listener load pada iframe yang sedang aktif.
        // Gunakan onload agar tidak menumpuk listener setiap klik.
        iframe.onload = function () {
            if (
                iframe.src &&
                !iframe.src.endsWith('about:blank')
            ) {
                loading?.classList.add('d-none');
            }
        };

        // Tampilkan modal
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

        modal.show();

        // Mulai memuat PDF
        iframe.src = url;
    });

    /**
     * =========================================================
     * MODAL HIDDEN
     * EVENT DELEGATION
     * =========================================================
     */
    document.addEventListener('hidden.bs.modal', function (event) {
        if (event.target.id !== 'modalPreviewPengkajianPdf') {
            return;
        }

        const modalElement = event.target;

        const iframe = modalElement.querySelector('#pdfPreviewFrame');
        const loading = modalElement.querySelector('#pdfPreviewLoading');
        const patientInfo = modalElement.querySelector('#pdfPreviewPatient');
        const openNewTab = modalElement.querySelector('#pdfPreviewOpenNewTab');

        // Hentikan pemuatan PDF dan bersihkan iframe
        if (iframe) {
            iframe.onload = null;
            iframe.src = 'about:blank';
        }

        // Kembalikan tampilan loading untuk pembukaan berikutnya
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
     * MODAL SHOW
     * =========================================================
     */
    document.addEventListener('show.bs.modal', function (event) {
        if (event.target.id !== 'modalPreviewPengkajianPdf') {
            return;
        }

        event.target.dataset.opening = '1';
    });

    console.info('Pengkajian Monitoring events initialized.');

})();

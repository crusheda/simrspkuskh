@php
    $aiMode = $aiMode ?? 'regular';
    $aiNomor = $KUNJUNGAN ?? ($list['KUNJUNGAN'] ?? '');
@endphp

<div
    class="card border-0 shadow-sm mb-3 ai-claim-panel"
    id="aiClaimPanel"
    data-mode="{{ $aiMode }}"
    data-nomor="{{ $aiNomor }}"
>
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 bg-primary-subtle text-primary p-3">
                <i class="ti ti-brain fs-3"></i>
            </div>

            <div>
                <h5 class="mb-1">AI Smart Claim Assistant</h5>
                <small class="text-muted">
                    Analisis dokumen berbantuan kecerdasan buatan
                </small>
            </div>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            id="btnAiClaimAnalyze"
        >
            <i class="ti ti-sparkles me-1"></i>
            Analisis Dokumen
        </button>
    </div>

    <div class="card-body">

        <div class="alert alert-info d-flex align-items-start gap-2 mb-3">
            <i class="ti ti-info-circle fs-5 mt-1"></i>
            <div>
                <strong>Informasi penggunaan AI</strong>
                <div class="small">
                    Hasil analisis merupakan rekomendasi pendukung
                    verifikator. Seluruh temuan tetap harus diperiksa
                    dan diputuskan oleh petugas.
                </div>
            </div>
        </div>

        <div id="aiClaimInitial" class="text-center py-4">
            <i class="ti ti-file-search fs-1 text-muted"></i>
            <h6 class="mt-2">Belum ada analisis</h6>
            <p class="text-muted mb-0">
                Klik tombol Analisis Dokumen untuk memulai pemeriksaan
                berkas klaim menggunakan AI.
            </p>
        </div>

        <div id="aiClaimLoading" class="text-center py-5 d-none">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <h6>AI sedang menganalisis dokumen...</h6>
            <p class="text-muted small mb-0">
                Proses dapat memerlukan waktu beberapa saat.
                Jangan menutup halaman ini.
            </p>
        </div>

        <div id="aiClaimError" class="alert alert-danger d-none" role="alert">
            <div class="d-flex gap-2">
                <i class="ti ti-alert-circle fs-5"></i>
                <div>
                    <strong>Analisis gagal</strong>
                    <div id="aiClaimErrorMessage" class="small mt-1"></div>
                </div>
            </div>
        </div>

        <div id="aiClaimResult" class="d-none">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="mb-1">Hasil Analisis</h6>
                    <small class="text-muted" id="aiClaimGeneratedAt"></small>
                </div>

                <span class="badge bg-warning-subtle text-warning">
                    Perlu Telaah Manual
                </span>
            </div>

            {{-- RINGKASAN --}}
            <div class="card bg-body-tertiary border-0 mb-3">
                <div class="card-body">
                    <h6>
                        <i class="ti ti-notes me-1"></i>
                        Ringkasan
                    </h6>
                    <div id="aiClaimSummary" class="small"></div>
                </div>
            </div>

            {{-- STATISTIK DOKUMEN --}}
            <div class="row g-2 mb-3" id="aiClaimDocumentStats">
                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <small class="text-muted">Total dokumen</small>
                        <h4 class="mb-0" id="aiStatTotal">0</h4>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <small class="text-muted">Berhasil dibaca</small>
                        <h4 class="mb-0 text-success" id="aiStatSuccess">0</h4>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <small class="text-muted">Teks kosong</small>
                        <h4 class="mb-0 text-warning" id="aiStatEmpty">0</h4>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <small class="text-muted">Gagal dibaca</small>
                        <h4 class="mb-0 text-danger" id="aiStatFailed">0</h4>
                    </div>
                </div>
            </div>

            {{-- KELENGKAPAN --}}
            <div class="mb-4">
                <h6>
                    <i class="ti ti-files me-1"></i>
                    Pemeriksaan Dokumen
                </h6>
                <div id="aiClaimCompleteness"></div>
            </div>

            {{-- KONSISTENSI --}}
            <div class="mb-4">
                <h6>
                    <i class="ti ti-arrows-diff me-1"></i>
                    Pemeriksaan Konsistensi
                </h6>
                <div id="aiClaimConsistency"></div>
            </div>

            {{-- TEMUAN --}}
            <div class="mb-4">
                <h6>
                    <i class="ti ti-alert-triangle me-1"></i>
                    Temuan AI
                </h6>
                <div id="aiClaimFindings"></div>
            </div>

            {{-- REKOMENDASI --}}
            <div class="mb-4">
                <h6>
                    <i class="ti ti-list-check me-1"></i>
                    Rekomendasi Pemeriksaan
                </h6>
                <div id="aiClaimRecommendations"></div>
            </div>

            {{-- KETERBATASAN --}}
            <div class="mb-3">
                <h6>
                    <i class="ti ti-info-circle me-1"></i>
                    Keterbatasan Analisis
                </h6>
                <div id="aiClaimLimitations"></div>
            </div>

            <div class="alert alert-warning mb-0">
                <i class="ti ti-shield-check me-1"></i>
                <strong>Catatan:</strong>
                <span id="aiClaimDisclaimer"></span>
            </div>
        </div>
    </div>
</div>

<style>
    .ai-claim-panel {
        border-radius: 1rem;
        overflow: hidden;
    }

    .ai-claim-panel .card-header {
        padding: 1.25rem;
        background: var(--bs-card-bg);
        border-bottom: 1px solid var(--bs-border-color);
    }

    .ai-claim-panel .card-body {
        padding: 1.25rem;
    }

    .ai-claim-panel .ai-result-item {
        border: 1px solid var(--bs-border-color);
        border-radius: .75rem;
        padding: 1rem;
        margin-bottom: .75rem;
    }

    .ai-claim-panel .ai-result-item:last-child {
        margin-bottom: 0;
    }

    .ai-claim-panel .ai-result-label {
        font-size: .75rem;
        color: var(--bs-secondary-color);
        margin-bottom: .25rem;
    }

    .ai-claim-panel .ai-result-value {
        font-size: .875rem;
        white-space: pre-line;
    }

    .ai-claim-panel .ai-empty {
        padding: 1rem;
        text-align: center;
        color: var(--bs-secondary-color);
        background: var(--bs-tertiary-bg);
        border-radius: .75rem;
    }

    .ai-claim-panel .ai-source {
        font-size: .75rem;
        color: var(--bs-secondary-color);
    }
</style>

<script>
(function () {
    'use strict';

    const panel = document.getElementById('aiClaimPanel');

    if (!panel || panel.dataset.initialized === '1') {
        return;
    }

    panel.dataset.initialized = '1';

    const endpoint = @json(route('api.klaim.ai.analyze'));
    const nomor = panel.dataset.nomor;
    const mode = panel.dataset.mode;

    const button = document.getElementById('btnAiClaimAnalyze');
    const initial = document.getElementById('aiClaimInitial');
    const loading = document.getElementById('aiClaimLoading');
    const error = document.getElementById('aiClaimError');
    const errorMessage = document.getElementById('aiClaimErrorMessage');
    const result = document.getElementById('aiClaimResult');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    function element(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        element(id).textContent = value ?? '';
    }

    function createEmpty(message) {
        const div = document.createElement('div');
        div.className = 'ai-empty';
        div.textContent = message;
        return div;
    }

    function createText(tag, value, className = '') {
        const node = document.createElement(tag);
        node.textContent = value ?? '';

        if (className) {
            node.className = className;
        }

        return node;
    }

    function createItem(title, value) {
        const wrapper = document.createElement('div');
        wrapper.className = 'ai-result-item';

        wrapper.appendChild(
            createText('div', title, 'ai-result-label')
        );

        wrapper.appendChild(
            createText('div', value || '-', 'ai-result-value')
        );

        return wrapper;
    }

    function createList(items, emptyMessage) {
        const container = document.createElement('div');

        if (!Array.isArray(items) || items.length === 0) {
            container.appendChild(createEmpty(emptyMessage));
            return container;
        }

        const list = document.createElement('ul');
        list.className = 'mb-0 ps-3';

        items.forEach(item => {
            list.appendChild(createText('li', item, 'mb-2'));
        });

        container.appendChild(list);

        return container;
    }

    function createBadge(value, color) {
        const badge = document.createElement('span');
        badge.className = `badge bg-${color}-subtle text-${color}`;
        badge.textContent = value;

        return badge;
    }

    function renderCompleteness(items) {
        const container = element('aiClaimCompleteness');
        container.replaceChildren();

        if (!items?.length) {
            container.appendChild(
                createEmpty('Belum ada informasi kelengkapan dokumen.')
            );
            return;
        }

        items.forEach(item => {
            const wrapper = document.createElement('div');
            wrapper.className = 'ai-result-item';

            const header = document.createElement('div');
            header.className = 'd-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap';

            header.appendChild(
                createText('strong', item.dokumen || 'Dokumen')
            );

            const colors = {
                terbaca: 'success',
                teks_kosong: 'warning',
                gagal_dibaca: 'danger',
            };

            header.appendChild(
                createBadge(
                    item.status || 'Tidak diketahui',
                    colors[item.status] || 'secondary'
                )
            );

            wrapper.appendChild(header);
            wrapper.appendChild(
                createText('div', item.catatan || '-', 'small text-muted')
            );

            container.appendChild(wrapper);
        });
    }

    function renderConsistency(items) {
        const container = element('aiClaimConsistency');
        container.replaceChildren();

        if (!items?.length) {
            container.appendChild(
                createEmpty('Tidak ada perbandingan konsistensi yang dapat ditampilkan.')
            );
            return;
        }

        items.forEach(item => {
            const wrapper = document.createElement('div');
            wrapper.className = 'ai-result-item';

            const header = document.createElement('div');
            header.className = 'd-flex justify-content-between align-items-center gap-2 flex-wrap mb-2';

            header.appendChild(
                createText('strong', item.aspek || 'Aspek')
            );

            const colors = {
                sesuai: 'success',
                berbeda: 'danger',
                tidak_dapat_dinilai: 'secondary',
            };

            header.appendChild(
                createBadge(
                    item.status || 'Tidak diketahui',
                    colors[item.status] || 'secondary'
                )
            );

            wrapper.appendChild(header);

            wrapper.appendChild(
                createText('div', item.informasi || '-', 'ai-result-value')
            );

            if (item.dokumen_sumber?.length) {
                wrapper.appendChild(
                    createText(
                        'div',
                        'Sumber: ' + item.dokumen_sumber.join(', '),
                        'ai-source mt-2'
                    )
                );
            }

            container.appendChild(wrapper);
        });
    }

    function renderFindings(items) {
        const container = element('aiClaimFindings');
        container.replaceChildren();

        if (!items?.length) {
            container.appendChild(
                createEmpty('AI tidak menemukan temuan yang dapat ditampilkan berdasarkan teks dokumen yang tersedia.')
            );
            return;
        }

        const colors = {
            tinggi: 'danger',
            sedang: 'warning',
            rendah: 'info',
            informasi: 'secondary',
        };

        items.forEach(item => {
            const wrapper = document.createElement('div');
            wrapper.className = 'ai-result-item';

            const header = document.createElement('div');
            header.className = 'd-flex justify-content-between align-items-start gap-2 flex-wrap mb-2';

            header.appendChild(
                createText('strong', item.judul || 'Temuan AI')
            );

            header.appendChild(
                createBadge(
                    item.prioritas || 'informasi',
                    colors[item.prioritas] || 'secondary'
                )
            );

            wrapper.appendChild(header);

            wrapper.appendChild(
                createText('div', item.penjelasan || '-', 'ai-result-value mb-3')
            );

            if (item.bukti) {
                wrapper.appendChild(
                    createItem('Bukti dokumen', item.bukti)
                );
            }

            if (item.dokumen_sumber?.length) {
                wrapper.appendChild(
                    createText(
                        'div',
                        'Dokumen sumber: ' + item.dokumen_sumber.join(', '),
                        'ai-source mb-2'
                    )
                );
            }

            if (item.rekomendasi) {
                wrapper.appendChild(
                    createItem('Saran pemeriksaan', item.rekomendasi)
                );
            }

            container.appendChild(wrapper);
        });
    }

    function renderDocuments(documents) {
        setText('aiStatTotal', documents?.total ?? 0);
        setText('aiStatSuccess', documents?.success ?? 0);
        setText('aiStatEmpty', documents?.empty_text ?? 0);
        setText('aiStatFailed', documents?.failed ?? 0);
    }

    function renderAnalysis(data) {
        const analysis = data.analysis || {};

        setText('aiClaimSummary', analysis.ringkasan || '-');

        setText(
            'aiClaimGeneratedAt',
            'Model: ' + (data.model || '-') +
            ' | Dibuat: ' + (data.generated_at || '-')
        );

        setText(
            'aiClaimDisclaimer',
            analysis.catatan_verifikator ||
            'Hasil AI wajib diperiksa kembali oleh petugas.'
        );

        renderDocuments(data.documents);
        renderCompleteness(analysis.kelengkapan);
        renderConsistency(analysis.konsistensi);
        renderFindings(analysis.temuan);

        element('aiClaimRecommendations').replaceChildren(
            createList(
                analysis.rekomendasi_umum,
                'Tidak ada rekomendasi tambahan.'
            )
        );

        element('aiClaimLimitations').replaceChildren(
            createList(
                analysis.keterbatasan,
                'Tidak ada keterbatasan tambahan yang dilaporkan.'
            )
        );

        result.classList.remove('d-none');
    }

    function setLoading(active) {
        loading.classList.toggle('d-none', !active);
        initial.classList.add('d-none');

        if (active) {
            result.classList.add('d-none');
            error.classList.add('d-none');
        }

        button.disabled = active;

        button.innerHTML = active
            ? '<span class="spinner-border spinner-border-sm me-1"></span> Menganalisis...'
            : '<i class="ti ti-sparkles me-1"></i> Analisis Ulang';
    }

    async function analyze() {
        if (!nomor) {
            errorMessage.textContent = 'Nomor kunjungan tidak ditemukan.';
            error.classList.remove('d-none');
            return;
        }

        setLoading(true);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    nomor: nomor,
                    mode: mode,
                }),
            });

            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(
                    payload.message || 'Analisis AI gagal diproses.'
                );
            }

            renderAnalysis(payload.data);

        } catch (exception) {
            errorMessage.textContent =
                exception.message || 'Terjadi kesalahan saat menghubungi AI.';

            error.classList.remove('d-none');

        } finally {
            setLoading(false);
        }
    }

    button.addEventListener('click', analyze);
})();
</script>

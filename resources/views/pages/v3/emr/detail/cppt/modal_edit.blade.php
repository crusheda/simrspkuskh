{{-- ========================================================= --}}
{{-- MODAL EDIT CPPT --}}
{{-- Letakkan di luar / setelah modalCPPT --}}
{{-- ========================================================= --}}
<div class="modal fade"
    id="modalEditCPPT"
    tabindex="-1"
    aria-labelledby="modalEditCPPTLabel"
    aria-hidden="true"
    data-bs-backdrop="static"
    data-bs-keyboard="false">

    <div class="modal-dialog modal-dialog-centered modal-xxl modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header bg-warning-subtle text-white border-0 px-4 py-3 rounded-0" id="headerCPPTEditModal">
                <div class="d-flex align-items-center gap-3">
                    <div class="cppt-modal-icon bg-white bg-opacity-50 text-warning-emphasis border-0">
                        <i class="ph-duotone ph-note-pencil fs-5"></i>
                    </div>

                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold mb-0 text-muted" id="modalEditCPPTLabel">
                                Ubah CPPT
                            </h5>

                            <span class="badge rounded-pill bg-dark text-white"
                                id="edit_cppt_mode_badge">
                                CPPT Biasa
                            </span>
                        </div>

                        <small class=" text-muted">
                            Perbarui Catatan Perkembangan Pasien Terintegrasi
                        </small>
                    </div>
                </div>

                <button type="button"
                        class="btn-close"
                        aria-label="Tutup"
                        onclick="EMRCPPTPage.closeAllModalCPPT()">
                </button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-3 p-md-4">

                <input type="hidden" id="edit_cppt_id">
                <input type="hidden" id="edit_cppt_kunjungan">
                <input type="hidden" id="edit_cppt_ppa_id">

                {{-- Informasi pasien --}}
                <div class="cppt-patient-info rounded-3 p-3 mb-4" hidden>
                    <div class="row g-3" id="edit_cppt_header">
                        {{-- Diisi lewat JavaScript --}}
                    </div>
                </div>

                {{-- Informasi waktu dan PPA --}}
                <div class="card border shadow-none rounded-3 mb-4">
                    <div class="card-header bg-warning-subtle text-white border-0 py-2 px-3" id="infoCPPTEditModal">
                        <div class="d-flex align-items-center gap-2 text-muted">
                            <i class="ph-duotone ph-calendar-check fs-20"></i>
                            <strong>Informasi Catatan</strong>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tanggal</label>
                                <input type="date"
                                    class="form-control"
                                    id="edit_cppt_tanggal">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Jam</label>
                                <input type="time"
                                    class="form-control"
                                    id="edit_cppt_jam">
                            </div>

                            {{-- PPA --}}
                            <div class="col-md-7 position-relative">
                                <label class="form-label fw-semibold">
                                    PPA
                                    <small class="text-muted fw-normal">(Pencatat CPPT)</small>
                                </label>

                                <input type="text"
                                    class="form-control"
                                    id="edit_cppt_ppa"
                                    placeholder="Cari nama atau NIP PPA..."
                                    autocomplete="off"
                                    spellcheck="false">

                                {{-- ID PPA sudah tersedia di bagian hidden input atas --}}
                                <div id="edit_cppt_ppa_autocomplete"
                                    class="list-group position-absolute start-0 end-0 shadow-sm bg-body"
                                    style="z-index: 1065; display: none; max-height: 260px; overflow-y: auto;">
                                </div>

                                <small class="text-muted">
                                    Ketik nama atau NIP, kemudian pilih PPA dari daftar.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- MODE CPPT BIASA --}}
                {{-- ========================================================= --}}
                <div id="edit_mode_biasa" class="row g-3">

                    <div class="col-12">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge text-bg-primary">SOAP + I</span>
                            <small class="text-muted">Catatan perkembangan reguler</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            S <small class="text-muted">(Subjective)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_cppt_s"
                                rows="5"
                                placeholder="Keluhan atau kondisi yang dirasakan pasien..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            O <small class="text-muted">(Objective)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_cppt_o"
                                rows="5"
                                placeholder="Hasil pemeriksaan objektif pasien..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            A <small class="text-muted">(Assessment)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_cppt_a"
                                rows="5"
                                placeholder="Assessment atau diagnosis pasien..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            P <small class="text-muted">(Planning)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_cppt_p"
                                rows="5"
                                placeholder="Rencana terapi atau tindak lanjut..."></textarea>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- MODE SBAR --}}
                {{-- ========================================================= --}}
                <div id="edit_mode_sbar" class="row g-3 d-none">

                    <div class="col-12">
                        <div class="alert alert-primary border-0 d-flex gap-2 align-items-center mb-0">
                            <i class="ph-duotone ph-chat-circle-text fs-22"></i>
                            <div>
                                <strong>Mode SBAR</strong>
                                <div class="small">Situation, Background, Assessment, Recommendation.</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Situation <small class="text-muted">(Situasi)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_sbar_situation"
                                rows="5"
                                placeholder="Kondisi pasien saat ini..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Background <small class="text-muted">(Latar Belakang)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_sbar_background"
                                rows="5"
                                placeholder="Riwayat atau informasi pendukung..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Assessment <small class="text-muted">(Penilaian)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_sbar_assessment"
                                rows="5"
                                placeholder="Hasil penilaian kondisi pasien..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Recommendation <small class="text-muted">(Rekomendasi)</small>
                        </label>

                        <textarea class="form-control"
                                id="edit_sbar_recommendation"
                                rows="5"
                                placeholder="Rekomendasi atau tindak lanjut..."></textarea>
                    </div>

                    <div class="col-md-6 position-relative">
                        <label class="form-label fw-semibold">Dokter yang Dihubungi</label>

                        <input type="text"
                                class="form-control"
                                id="edit_sbar_dokter"
                                placeholder="Cari nama atau NIP dokter..."
                                autocomplete="off">

                        <input type="hidden" id="edit_sbar_dokter_id">

                        <div id="edit_sbar_dokter_autocomplete"
                            class="list-group position-absolute start-0 end-0 shadow-sm bg-body"
                            style="z-index: 1060; display: none;">
                        </div>
                    </div>
                </div>

                {{-- ========================================================= --}}
                {{-- MODE TBAK --}}
                {{-- ========================================================= --}}
                <div id="edit_mode_tbak" class="row g-3 d-none">

                    <div class="col-12">
                        <div class="alert alert-success border-0 d-flex gap-2 align-items-center mb-0">
                            <i class="ph-duotone ph-phone-call fs-22"></i>
                            <div>
                                <strong>Mode TBAK</strong>
                                <div class="small">Tulis, Baca, Konfirmasi.</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Tulis</label>

                        <textarea class="form-control"
                                id="edit_tbak_tulis"
                                rows="6"
                                placeholder="Tuliskan informasi yang disampaikan kepada dokter..."></textarea>
                    </div>

                    <div class="col-md-3">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="edit_tbak_baca">

                            <label class="form-check-label fw-semibold"
                                   for="edit_tbak_baca">
                                Sudah Baca
                            </label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    id="edit_tbak_konfirmasi">

                            <label class="form-check-label fw-semibold" for="edit_tbak_konfirmasi">
                                Sudah Konfirmasi
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6 position-relative">
                        <label class="form-label fw-semibold">Dokter yang Dihubungi</label>

                        <input type="text"
                                class="form-control"
                                id="edit_tbak_dokter"
                                placeholder="Cari nama atau NIP dokter..."
                                autocomplete="off">

                        <input type="hidden" id="edit_tbak_dokter_id">

                        <div id="edit_tbak_dokter_autocomplete"
                            class="list-group position-absolute start-0 end-0 shadow-sm bg-body"
                            style="z-index: 1060; display: none;">
                        </div>
                    </div>
                </div>

                {{-- Instruksi tampil untuk seluruh mode --}}
                <div id="edit_instruksi_cppt" class="card border border-info-subtle shadow-none rounded-3 mt-4">
                    <div class="card-header bg-info-subtle border-0 py-2 px-3">
                        <div class="d-flex align-items-center gap-2 text-info-emphasis">
                            <i class="ph-duotone ph-megaphone-simple fs-20"></i>
                            <strong>Instruksi / Handover</strong>
                        </div>
                    </div>

                    <div class="card-body">
                        <textarea class="form-control"
                                id="edit_cppt_instruksi"
                                rows="4"
                                placeholder="Instruksi untuk tindak lanjut pasien..."></textarea>
                    </div>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 px-4 py-3">
                <button type="button"
                        class="btn btn-secondary border-dashed waves-effect waves-light me-2"
                        onclick="EMRCPPTPage.batalEditCPPT()">
                    <i class="ph-duotone ph-arrow-square-left me-1"></i>
                    Batal & Kembali
                </button>

                <button type="button"
                        class="btn btn-warning"
                        id="btn-update-cppt"
                        onclick="EMRCPPTPage.simpanEditCPPT()">
                    <i class="ph-duotone ph-floppy-disk me-1"></i>
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        let editCPPTKembaliKeRiwayat = false;
        let editCPPTPerluRefresh = false;

        const {
            kunjungan,
            namaRuangan,
            namaDokter,
            rm,
            namaPasien,
            tglLahir,
            umur,
            idAsuransi,
            namaAsuransi,
            noAsuransi,
            tgl_sep,
            sep,
            tgl_kfr,
            tgl_masuk,
            tgl_keluar,
            tgl_sep_date,
            statusKunjungan
        } = window.EMRData;

        window.EMRCPPTPage = {
            batalEditCPPT,
            closeAllModalCPPT,
            simpanEditCPPT,
            editCPPT,
            copyCPPT,
            escapeHtmlCPPT,
            htmlKeTextCPPT,
        };

        $(document).ready(function() {
            initModalEditCPPT();
        })

        function bersihkanTooltipCPPT(button) {
            if (button) {
                const tooltip = bootstrap.Tooltip.getInstance(button);

                if (tooltip) {
                    tooltip.dispose();
                }
            }

            document.querySelectorAll('.tooltip').forEach(function (el) {
                el.remove();
            });
        }

        function batalEditCPPT() {
            editCPPTKembaliKeRiwayat = true;
            editCPPTPerluRefresh = false;

            $('#modalEditCPPT').modal('hide');
        }

        function closeAllModalCPPT() {
            // Tutup modal Edit CPPT
            $('#modalEditCPPT').modal('hide');
            // Tutup modal utama CPPT
            $('#modalCPPT').modal('hide');
        }

        function initModalEditCPPT() {

            // Inisialisasi autocomplete PPA
            initAutocompleteEditPPA();

            $('#modalEditCPPT').off('hidden.bs.modal.editCPPT');

            $('#modalEditCPPT').on('hidden.bs.modal.editCPPT', function () {

                if (!editCPPTKembaliKeRiwayat) return;

                editCPPTKembaliKeRiwayat = false;

                // Setelah Simpan: ambil ulang riwayat dari server.
                if (editCPPTPerluRefresh) {

                    editCPPTPerluRefresh = false;

                    if (typeof window.showModalCppt === 'function') {
                        window.showModalCppt(currentKunjunganCppt, 1);
                    } else {
                        console.error('Function showModalCppt belum tersedia secara global.');
                    }

                    return;
                }

                // Setelah Batal: kembali ke riwayat sebelumnya.
                $('#modalCPPT').modal('show');

            });
        }

        function setBadgeModeEditCPPT(mode) {
            const $badge = $('#edit_cppt_mode_badge');

            $badge.removeClass('bg-primary bg-success bg-dark');

            if (mode === 'SBAR') {
                $badge.text('Mode SBAR').addClass('bg-primary');
                return;
            }

            if (mode === 'TBAK') {
                $badge.text('Mode TBAK').addClass('bg-success');
                return;
            }

            $badge.text('CPPT Biasa').addClass('bg-dark');
        }

        function setTombolEditCPPT(mode) {
            const $btn = $('#btn-update-cppt');

            if (mode === 'COPY') {
                const sourceId = $('#edit_cppt_id').val();

                $btn
                    .removeClass('btn-warning')
                    .addClass('btn-info')
                    .html(`
                        <i class="ph-duotone ph-copy me-1"></i>
                        Simpan Copy CPPT ${sourceId ? `<span class="badge bg-warning-subtle text-warning badge-sm ms-1">ID#${sourceId}</span>` : ''}
                    `);

                return;
            }

            $btn
                .removeClass('btn-info')
                .addClass('btn-warning')
                .html(`
                    <i class="ph-duotone ph-floppy-disk me-1"></i>
                    Simpan Perubahan
                `);
        }

        function modeDariCPPT(data) {
            const mode = String(data.TBAK_SBAR || '').trim().toUpperCase();

            if (mode === 'SBAR') return 'SBAR';
            if (mode === 'TBAK') return 'TBAK';

            return 'BIASA';
        }

        function htmlKeTextCPPT(html) {
            if (!html) return '';

            const $temp = $('<div>').html(String(html));

            $temp.find('#simple-translate').remove();
            $temp.find('[src^="chrome-extension://"]').remove();
            $temp.find('[href^="chrome-extension://"]').remove();

            // Normalisasi newline yang berada di antara tag HTML.
            $temp.html(
                $temp.html()
                    .replace(/\r\n/g, '\n')
                    .replace(/\r/g, '\n')
                    .replace(/>\s*\n\s*</g, '><')
            );

            // <br> = satu newline
            $temp.find('br').replaceWith('\n');

            return $temp
                .text()
                .replace(/\u00a0/g, ' ')
                .replace(/\r\n/g, '\n')
                .replace(/\r/g, '\n')
                .replace(/\n{3,}/g, '\n\n')
                .trim();
        }

        function escapeHtmlCPPT(value) {
            return $('<div>').text(value ?? '-').html();
        }

        function isiHeaderEditCPPT(data) {
            const header = `
                <div class="col-md-5">
                    <div class="small text-muted">Pasien</div>
                    <div class="fw-bold text-truncate">
                        ${escapeHtmlCPPT(data.NAMAPASIEN)}
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="small text-muted">No. RM</div>
                    <div class="fw-bold">
                        ${escapeHtmlCPPT(data.NORM)}
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="small text-muted">Kunjungan</div>
                    <div class="fw-bold">
                        ${escapeHtmlCPPT(data.KUNJUNGAN)}
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="small text-muted">CPPT</div>
                    <span class="badge text-bg-warning">
                        ${Number(data.COUNT_CPPT || 0)} Catatan
                    </span>
                </div>
            `;

            $('#edit_cppt_header').html(header);
        }

        function ambilBagianCatatanCPPT(html, label, labelBerikutnya) {
            const semuaLabel = labelBerikutnya
                .map(function (item) {
                    return '<b[^>]*>\\s*' + item + '\\s*\\/\\s*:\\s*<\\/b>';
                })
                .join('|');

            const polaAwal = '<b[^>]*>\\s*' + label + '\\s*\\/\\s*:\\s*<\\/b>';
            const regex = new RegExp(
                polaAwal + '([\\s\\S]*?)(?=' + semuaLabel + '|$)',
                'i'
            );

            const hasil = String(html || '').match(regex);

            return hasil ? htmlKeTextCPPT(hasil[1]) : '';
        }

        function formatTanggalInputCPPT(tanggal) {
            const value = String(tanggal || '').trim();

            // Sudah format YYYY-MM-DD
            if (/^\d{4}-\d{2}-\d{2}/.test(value)) {
                return value.substring(0, 10);
            }

            // Format dari API: DD-MM-YYYY HH:mm:ss
            const hasil = value.match(/^(\d{2})-(\d{2})-(\d{4})/);

            if (!hasil) return '';

            return hasil[3] + '-' + hasil[2] + '-' + hasil[1];
        }

        function formatJamInputCPPT(tanggal) {
            const hasil = String(tanggal || '').match(/(\d{2}:\d{2})(?::\d{2})?$/);

            return hasil ? hasil[1] : '';
        }

        /*
        |--------------------------------------------------------------------------
        | AUTOCOMPLETE PPA MODAL EDIT / COPY CPPT
        |--------------------------------------------------------------------------
        */
        function ambilDataPPAEditCPPT() {

            // Ambil data referensi PPA dari global window
            if (Array.isArray(window.dataPPA)) {
                return window.dataPPA;
            }

            // Fallback: ambil dari data autocomplete modal tambah
            const dataModalTambah = $('#cppt_ppa').data('ppa');

            if (Array.isArray(dataModalTambah)) {
                return dataModalTambah;
            }

            return [];
        }

        function initAutocompleteEditPPA() {

            const $input = $('#edit_cppt_ppa');
            const $hidden = $('#edit_cppt_ppa_id');
            const $container = $('#edit_cppt_ppa_autocomplete');

            // Cegah event terpasang berulang.
            $input.off('.autocompleteEditPPA');
            $container.off('.autocompleteEditPPA');

            /*
            |--------------------------------------------------------------------------
            | INPUT / SEARCH PPA
            |--------------------------------------------------------------------------
            */

            $input.on('input.autocompleteEditPPA', function () {

                const keyword = String($(this).val() || '')
                    .trim()
                    .toLowerCase();

                /*
                |--------------------------------------------------------------------------
                | Ketika user mengetik ulang:
                | ID PPA sebelumnya harus dibatalkan.
                |--------------------------------------------------------------------------
                */

                $hidden.val('');

                $container.empty();

                if (keyword.length < 2) {

                    $container.hide();

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | AMBIL DATA PPA
                |--------------------------------------------------------------------------
                */

                const daftarPPA = ambilDataPPAEditCPPT();

                if (!daftarPPA.length) {

                    $('<div>', {
                        class: 'list-group-item text-muted',
                        text: 'Data referensi PPA belum tersedia.'
                    }).appendTo($container);

                    $container.show();

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | FILTER BERDASARKAN NAMA ATAU NIP
                |--------------------------------------------------------------------------
                */

                const hasil = daftarPPA.filter(item => {

                    const nama = String(item.NAMA || '').toLowerCase();

                    const nip = String(item.NIP || '').toLowerCase();

                    return nama.includes(keyword) ||
                        nip.includes(keyword);

                }).slice(0, 10);

                /*
                |--------------------------------------------------------------------------
                | JIKA TIDAK DITEMUKAN
                |--------------------------------------------------------------------------
                */

                if (!hasil.length) {

                    $('<div>', {
                        class: 'list-group-item text-muted',
                        text: 'PPA tidak ditemukan.'
                    }).appendTo($container);

                    $container.show();

                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | TAMPILKAN HASIL AUTOCOMPLETE
                |--------------------------------------------------------------------------
                */

                hasil.forEach(item => {

                    const id = String(item.ID ?? '');

                    const nama = String(item.NAMA ?? '');

                    const nip = String(item.NIP ?? '');

                    const $item = $('<button>', {
                        type: 'button',
                        class: 'list-group-item list-group-item-action text-start bg-body edit-cppt-ppa-item'
                    });

                    $item
                        .attr('data-id', id)
                        .attr('data-nama', nama);

                    $('<div>', {
                        class: 'fw-semibold',
                        text: nama || '-'
                    }).appendTo($item);

                    $('<small>', {
                        class: 'text-muted',
                        text: `NIP: ${nip || '-'}`
                    }).appendTo($item);

                    $container.append($item);

                });

                $container.show();

            });


            /*
            |--------------------------------------------------------------------------
            | CEGAH INPUT KEHILANGAN FOKUS SAAT MEMILIH HASIL
            |--------------------------------------------------------------------------
            */

            $container.on(
                'mousedown.autocompleteEditPPA',
                '.edit-cppt-ppa-item',
                function (e) {

                    e.preventDefault();

                }
            );


            /*
            |--------------------------------------------------------------------------
            | PILIH PPA
            |--------------------------------------------------------------------------
            */

            $container.on(
                'click.autocompleteEditPPA',
                '.edit-cppt-ppa-item',
                function () {

                    const id = $(this).attr('data-id');

                    const nama = $(this).attr('data-nama');

                    if (!id) return;

                    // Simpan ID PPA.
                    $hidden.val(id);

                    // Tampilkan nama PPA.
                    $input.val(nama);

                    // Tutup autocomplete.
                    $container
                        .hide()
                        .empty();

                }
            );


            /*
            |--------------------------------------------------------------------------
            | BLUR
            |--------------------------------------------------------------------------
            */

            $input.on('blur.autocompleteEditPPA', function () {

                setTimeout(function () {

                    $container.hide();

                }, 200);

            });

        }

        function ubahModeEditCPPT(mode) {

            // Sembunyikan semua mode
            $('#edit_mode_biasa, #edit_mode_sbar, #edit_mode_tbak')
                .addClass('d-none')
                .find(':input')
                .prop('disabled', true);

            // Instruksi default: sembunyikan + disable
            $('#edit_instruksi_cppt')
                .addClass('d-none')
                .find(':input')
                .prop('disabled', true);

            if (mode === 'SBAR') {

                $('#edit_mode_sbar')
                    .removeClass('d-none')
                    .find(':input')
                    .prop('disabled', false);

                return;
            }

            if (mode === 'TBAK') {

                $('#edit_mode_tbak')
                    .removeClass('d-none')
                    .find(':input')
                    .prop('disabled', false);

                return;
            }

            // CPPT Biasa
            $('#edit_mode_biasa')
                .removeClass('d-none')
                .find(':input')
                .prop('disabled', false);

            // Instruksi hanya CPPT Biasa
            $('#edit_instruksi_cppt')
                .removeClass('d-none')
                .find(':input')
                .prop('disabled', false);
        }

        function resetFormEditCPPT() {

            $('#modalEditCPPT')
                .find('input[type="text"], input[type="hidden"], textarea')
                .val('');

            $('#modalEditCPPT')
                .find('input[type="checkbox"]')
                .prop('checked', false);

            $('#edit_cppt_tanggal, #edit_cppt_jam').val('');

            // Bersihkan autocomplete PPA.
            $('#edit_cppt_ppa_autocomplete')
                .empty()
                .hide();

        }

        function isiFormEditCPPT(data) {

            const mode = modeDariCPPT(data);

            resetFormEditCPPT();
            ubahModeEditCPPT(mode);
            setBadgeModeEditCPPT(mode);

            isiHeaderEditCPPT(data);

            $('#edit_cppt_id').val(data.ID || '');
            $('#edit_cppt_kunjungan').val(data.KUNJUNGAN || '');
            $('#edit_cppt_tanggal').val(data.TANGGAL || '');
            $('#edit_cppt_jam').val(data.JAM || '');

            // Informasi PPA.
            $('#edit_cppt_ppa').val(data.PPA || '');
            $('#edit_cppt_ppa_id').val(data.PPA_ID || '');

            // Bersihkan hasil autocomplete sebelumnya.
            $('#edit_cppt_ppa_autocomplete')
                .empty()
                .hide();

            if (mode === 'SBAR') {

                $('#edit_sbar_situation').val(data.SUBYEKTIF || '');
                $('#edit_sbar_background').val(data.OBYEKTIF || '');
                $('#edit_sbar_assessment').val(data.ASSESMENT || '');
                $('#edit_sbar_recommendation').val(data.PLANNING || '');

                $('#edit_sbar_dokter').val(data.DOKTER || '');
                $('#edit_sbar_dokter_id').val(data.DOKTER_ID || '');

            } else if (mode === 'TBAK') {

                $('#edit_tbak_tulis').val(data.TULIS || '');

                $('#edit_tbak_baca')
                    .prop('checked', Number(data.BACA) === 1);

                $('#edit_tbak_konfirmasi')
                    .prop('checked', Number(data.KONFIRMASI) === 1);

                $('#edit_tbak_dokter').val(data.DOKTER || '');
                $('#edit_tbak_dokter_id').val(data.DOKTER_ID || '');

            } else {

                // =====================================================
                // CPPT BIASA
                // =====================================================

                $('#edit_cppt_s').val(data.SUBYEKTIF || '');
                $('#edit_cppt_o').val(data.OBYEKTIF || '');
                $('#edit_cppt_a').val(data.ASSESMENT || '');
                $('#edit_cppt_p').val(data.PLANNING || '');

                // Instruksi hanya CPPT biasa
                $('#edit_cppt_instruksi').val(data.INSTRUKSI || '');
            }

            $('#modalEditCPPT').data('mode', mode);
            $('#modalEditCPPT').data('action', 'EDIT');

            setTombolEditCPPT('EDIT');
        }

        function editCPPT(id, button) {
            bersihkanTooltipCPPT(button);

            if (!id) {
                iziToast.error({
                    title: 'Gagal!',
                    message: 'ID CPPT tidak ditemukan.',
                    position: 'topRight'
                });
                return;
            }

            const btnEdit = $(`#btn-edit-cppt-${id}`);

            $.ajax({
                url: `/api/v2/emr/cppt/${kunjungan}/detail/${encodeURIComponent(id)}`,
                type: 'GET',
                dataType: 'json',
                beforeSend: function () {
                    btnEdit.prop('disabled', true);
                    btnEdit.html('<i class="ph-duotone ph-spinner ph-spin"></i>');
                },
                success: function (res) {
                    const data = res.data || res;

                    if (!data || !data.ID) {
                        iziToast.error({
                            title: 'Gagal!',
                            message: 'Data CPPT tidak ditemukan.',
                            position: 'topRight'
                        });
                        return;
                    }

                    isiFormEditCPPT(data);

                    editCPPTKembaliKeRiwayat = true;
                    editCPPTPerluRefresh = false;

                    $('#modalEditCPPTLabel').text('Ubah CPPT');
                    $('#headerCPPTEditModal').removeClass('bg-info text-white').addClass('bg-warning-subtle text-white');
                    $('#infoCPPTEditModal').removeClass('bg-info text-white').addClass('bg-warning-subtle text-white');

                    $('#modalCPPT').one('hidden.bs.modal', function () {
                        $('#modalEditCPPT').modal('show');
                    });

                    $('#modalCPPT').modal('hide');
                },

                error: function (xhr) {
                    iziToast.error({
                        title: 'Gagal!',
                        message: xhr.responseJSON?.message || 'Detail CPPT gagal dimuat.',
                        position: 'topRight'
                    });
                },
                complete: function () {
                    btnEdit.prop('disabled', false);
                    btnEdit.html('<i class="ri-edit-line"></i>');
                }
            });
        }

        function copyCPPT(id, button) {
            bersihkanTooltipCPPT(button);

            if (!id) {
                iziToast.error({
                    title: 'Gagal!',
                    message: 'ID CPPT tidak ditemukan.',
                    position: 'topRight'
                });

                return;
            }

            const $button = $(`#btn-copy-cppt-${id}`);

            $.ajax({
                url: `/api/v2/emr/cppt/${kunjungan}/detail/${encodeURIComponent(id)}`,
                type: 'GET',
                dataType: 'json',

                beforeSend: function () {
                    $button
                        .prop('disabled', true)
                        .html('<i class="ph-duotone ph-spinner ph-spin"></i>');
                },

                success: function (res) {

                    const data = res.data || res;

                    if (!data || !data.ID) {
                        iziToast.error({
                            title: 'Gagal!',
                            message: 'Data CPPT tidak ditemukan.',
                            position: 'topRight'
                        });

                        return;
                    }

                    // =====================================================
                    // ISI MODAL DENGAN DATA CPPT SUMBER
                    // SOAP + I tetap menggunakan data CPPT yang disalin.
                    // =====================================================
                    isiFormEditCPPT(data);

                    // =====================================================
                    // MODE COPY:
                    // PPA menggunakan pengguna yang sedang login.
                    // =====================================================
                    if (data.PPA_LOGIN_ID && data.PPA_LOGIN) {

                        $('#edit_cppt_ppa').val(data.PPA_LOGIN);
                        $('#edit_cppt_ppa_id').val(data.PPA_LOGIN_ID);

                    } else {

                        iziToast.warning({
                            title: 'Perhatian!',
                            message: 'Identitas PPA pengguna yang sedang login tidak ditemukan.',
                            position: 'topRight'
                        });

                    }

                    // =====================================================
                    // TANGGAL DAN JAM TETAP MENGGUNAKAN WAKTU KUNJUNGAN
                    // Tidak diubah.
                    // =====================================================
                    // $('#edit_cppt_tanggal').val(formatTanggalInputCPPT(tgl_masuk));
                    // $('#edit_cppt_jam').val(formatJamInputCPPT(tgl_masuk));
                    // Mode COPY: gunakan tanggal dan jam saat ini
                    const now = new Date();
                    const tanggalSekarang = [
                        now.getFullYear(),
                        String(now.getMonth() + 1).padStart(2, '0'),
                        String(now.getDate()).padStart(2, '0')
                    ].join('-');
                    const jamSekarang = [
                        String(now.getHours()).padStart(2, '0'),
                        String(now.getMinutes()).padStart(2, '0')
                    ].join(':');
                    $('#edit_cppt_tanggal').val(tanggalSekarang);
                    $('#edit_cppt_jam').val(jamSekarang);

                    /*
                    |--------------------------------------------------------------------------
                    | MODE COPY
                    |--------------------------------------------------------------------------
                    */

                    // $('#modalEditCPPT').data('mode', 'COPY');
                    $('#modalEditCPPT').data('action', 'COPY');

                    // Simpan ID CPPT sumber
                    $('#edit_cppt_id').val(data.ID);

                    // Ubah tampilan modal
                    $('#modalEditCPPTLabel').text('Copy CPPT');
                    $('#headerCPPTEditModal').removeClass('bg-warning-subtle text-white').addClass('bg-info text-white');
                    $('#infoCPPTEditModal').removeClass('bg-warning-subtle text-white').addClass('bg-info text-white');

                    $('#edit_cppt_mode_badge')
                        .removeClass('bg-primary bg-success bg-dark')
                        .addClass('bg-info')
                        .text(`Copy CPPT #${data.ID}`);

                    // Ubah tombol simpan
                    // $('#btn-update-cppt').html(`
                    //     <i class="ph-duotone ph-copy me-1"></i>
                    //     Simpan Copy CPPT <span class="badge bg-warning-subtle text-warning badge-sm ms-1">ID#${data.ID}</span>
                    // `);
                    setTombolEditCPPT('COPY');

                    editCPPTKembaliKeRiwayat = true;
                    editCPPTPerluRefresh = false;

                    $('#modalCPPT').one('hidden.bs.modal', function () {
                        $('#modalEditCPPT').modal('show');
                    });

                    $('#modalCPPT').modal('hide');
                },

                error: function (xhr) {

                    iziToast.error({
                        title: 'Gagal!',
                        message:
                            xhr.responseJSON?.message ||
                            'Detail CPPT gagal dimuat.',
                        position: 'topRight'
                    });

                },

                complete: function () {

                    $button
                        .prop('disabled', false)
                        .html('<i class="ri-file-copy-2-line"></i>');

                    Swal.fire({
                        icon: 'warning',
                        title: 'Mohon Perhatian!!',
                        text: 'Silakan periksa sekali kembali Tanggal, Jam, dan Identitas PPA pada informasi CPPT sebelum menyimpan perubahan. Pastikan informasi tersebut akurat.',
                        timer: 5000,
                        showConfirmButton: false
                    });
                }
            });
        }

        function ambilPayloadEditCPPT() {

            const modeModal = $('#modalEditCPPT').data('mode');
            const mode = $('#modalEditCPPT').data('mode');
            const action = $('#modalEditCPPT').data('action');

            const payload = {
                id: $('#edit_cppt_id').val(),
                kunjungan: $('#edit_cppt_kunjungan').val(),
                tanggal: $('#edit_cppt_tanggal').val(),
                jam: $('#edit_cppt_jam').val(),

                // PPA yang dipilih.
                ppa_id: $('#edit_cppt_ppa_id').val(),

                // '' untuk CPPT biasa, 'SBAR', atau 'TBAK'
                tbak_sbar: mode === 'BIASA' ? '' : mode
            };

            // =========================================================
            // CPPT BIASA
            // =========================================================
            if (mode === 'BIASA') {

                payload.s = $('#edit_cppt_s').val();
                payload.o = $('#edit_cppt_o').val();
                payload.a = $('#edit_cppt_a').val();
                payload.p = $('#edit_cppt_p').val();

                // Instruksi hanya digunakan CPPT biasa
                payload.instruksi = $('#edit_cppt_instruksi').val();
            }

            // =========================================================
            // SBAR
            // =========================================================
            if (mode === 'SBAR') {

                payload.situation =
                    $('#edit_sbar_situation').val();

                payload.background =
                    $('#edit_sbar_background').val();

                payload.assessment =
                    $('#edit_sbar_assessment').val();

                payload.recommendation =
                    $('#edit_sbar_recommendation').val();

                payload.dokter_id =
                    $('#edit_sbar_dokter_id').val();
            }

            // =========================================================
            // TBAK
            // =========================================================
            if (mode === 'TBAK') {

                payload.tulis =
                    $('#edit_tbak_tulis').val();

                payload.baca =
                    $('#edit_tbak_baca').is(':checked') ? 1 : 0;

                payload.konfirmasi =
                    $('#edit_tbak_konfirmasi').is(':checked') ? 1 : 0;

                payload.dokter_id =
                    $('#edit_tbak_dokter_id').val();
            }

            return payload;
        }

        function simpanEditCPPT() {

            const id = $('#edit_cppt_id').val();
            const mode = $('#modalEditCPPT').data('mode');

            /*
            |--------------------------------------------------------------------------
            | VALIDASI PPA
            |--------------------------------------------------------------------------
            */
            const ppaId = $('#edit_cppt_ppa_id').val();

            if (!ppaId) {

                iziToast.warning({
                    title: 'Perhatian!',
                    message: 'Silakan pilih PPA dari daftar autocomplete terlebih dahulu.',
                    position: 'topRight'
                });

                $('#edit_cppt_ppa').trigger('focus');

                return;
            }

            const payload = ambilPayloadEditCPPT();

            const $btnSimpanEditCppt =
                $('#btn-update-cppt');

            /*
            |--------------------------------------------------------------------------
            | MODE COPY
            |--------------------------------------------------------------------------
            */
            const action = $('#modalEditCPPT').data('action');
            const isCopy = action === 'COPY';

            let url;
            let method;

            if (isCopy) {

                url =
                    `/api/v2/emr/cppt/${kunjungan}/detail/${encodeURIComponent(id)}/copy`;

                method = 'POST';

                payload.source_id = id;

            } else {

                /*
                |--------------------------------------------------------------------------
                | MODE EDIT
                |--------------------------------------------------------------------------
                */

                url =
                    `/api/v2/emr/cppt/${kunjungan}/detail/${encodeURIComponent(id)}/update`;

                method = 'PUT';

            }

            $.ajax({

                url: url,

                type: method,

                dataType: 'json',

                data: payload,

                headers: {

                    'X-CSRF-TOKEN':
                        $('meta[name="csrf-token"]').attr('content')

                },

                beforeSend: function () {

                    $('#modalEditCPPT button')
                        .prop('disabled', true);

                    $btnSimpanEditCppt.html(`
                        <i class="ph-duotone ph-spinner ph-spin me-1"></i>
                        ${isCopy ? 'Menyimpan Copy...' : 'Menyimpan...'}
                    `);

                },

                success: function (res) {

                    iziToast.success({

                        title: 'Berhasil!',

                        message:
                            res.message ||
                            (
                                isCopy
                                    ? 'CPPT berhasil disalin.'
                                    : 'CPPT berhasil diperbarui.'
                            ),

                        position: 'topRight'

                    });

                    editCPPTKembaliKeRiwayat = true;

                    editCPPTPerluRefresh = true;

                    $('#modalEditCPPT').modal('hide');

                },

                error: function (xhr) {

                    iziToast.error({

                        title: 'Gagal!',

                        message:
                            xhr.responseJSON?.message ||
                            (
                                isCopy
                                    ? 'CPPT gagal disalin.'
                                    : 'CPPT gagal diperbarui.'
                            ),

                        position: 'topRight'

                    });

                },

                complete: function () {

                    $('#modalEditCPPT button')
                        .prop('disabled', false);

                    /*
                    |--------------------------------------------------------------------------
                    | Kembalikan tombol sesuai mode
                    |--------------------------------------------------------------------------
                    */

                    if (isCopy) {

                        const sourceId =
                            $('#edit_cppt_id').val();

                        $btnSimpanEditCppt.html(`
                            <i class="ph-duotone ph-copy me-1"></i>
                            Simpan Copy CPPT ${sourceId ? `<span class="badge bg-warning-subtle text-warning badge-sm ms-1">ID#${sourceId}</span>` : ''}
                        `);

                    } else {

                        $btnSimpanEditCppt.html(`
                            <i class="ph-duotone ph-floppy-disk me-1"></i>
                            Simpan Perubahan
                        `);

                    }

                }

            });
        }
    })();
</script>

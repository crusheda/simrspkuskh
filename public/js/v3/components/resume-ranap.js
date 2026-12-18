/* ==========================================================
 * RESUME MEDIS RANAP
 * ----------------------------------------------------------
 * 1. FIELD INFORMATION MODAL
 * 2. FORM INITIALIZATION
 * 3. GET / LOAD DATA
 * 4. AUTO SAVE
 * 5. FINALISASI
 * 6. BATAL FINAL
 * 7. PDF PREVIEW MODAL
 * ========================================================== */

(function ($) {
    'use strict';

    // Hindari inisialisasi global berulang
    if (window.__ResumeRanapJSInitialized) {
        return;
    }

    window.__ResumeRanapJSInitialized = true;

    // ==========================================================
    // HELPER
    // ==========================================================

    function getValue(value, fallback = '') {
        return value === null || value === undefined ? fallback : value;
    }

    function getFirstDefined(...values) {
        for (const value of values) {
            if (value !== null && value !== undefined && value !== '') {
                return value;
            }
        }

        return '';
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // ==========================================================
    // 1. FIELD INFORMATION MODAL
    // ==========================================================

    const resumeInfoData = {

        indikasi: {
            title: 'Indikasi Rawat Inap',

            source: 'medicalrecord.triage → KRITERIA_TAMBAHAN',

            description:
                'Informasi ini berasal dari kriteria tambahan yang ' +
                'dicatat pada triase IGD atau perencanaan rawat inap kunjungan sebelumnya.',

            detail:
                'Sistem mengambil pilihan kriteria tambahan dari data ' +
                'triase pasien maupun dari perencanaan rawat inap bagian Indikasi. ' +
                'Pilihan yang tersimpan kemudian diterjemahkan ' +
                'menjadi kalimat indikasi rawat inap, sehingga tidak perlu ' +
                'ditulis ulang secara manual.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/indikasi-rawat-inap.png',
                    caption: 'Lokasi pengambilan kriteria tambahan pada data Triase'
                }
            ]
        },

        rps: {
            title: 'Ringkasan Penyakit Sekarang (RPS)',

            source: 'medicalrecord.anamnesis → DESKRIPSI / CPPT Subyektif',

            description:
                'Berisi ringkasan keluhan dan perjalanan penyakit ' +
                'pasien yang telah dicatat pada kunjungan Poli atau IGD sebelumnya.',

            detail:
                'Sistem mengambil deskripsi Anamnesis pada kunjungan IGD ' +
                'atau mengambil dari CPPT DPJP terakhir sebelum Ranap bagian Subyektif (S) ' +
                'pada kunjungan Poliklinik sebelum pasien masuk Rawat Inap.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/rps_anam.png',
                    caption:
                        'Penyakit Sekarang dari Anamnesis apabila kunjungan sebelumnya adalah Rawat Darurat'
                },
                {
                    src: '/images/v3/resume-ranap/info/rps.png',
                    caption:
                        'Riwayat Penyakit Sekarang dari CPPT DPJP terakhir sebelum Ranap bagian Subyektif apabila kunjungan sebelumnya adalah Rawat Jalan / Poliklinik'
                }
            ]
        },

        rpd: {
            title: 'Ringkasan Penyakit Dahulu (RPD)',

            source: 'medicalrecord.rpp → DESKRIPSI',

            description:
                'Berisi riwayat penyakit yang pernah dialami pasien ' +
                'dan telah dicatat sebelumnya.',

            detail:
                'Sistem mengambil catatan Riwayat Penyakit Pasien (RPP) ' +
                'yang tersedia pada kunjungan Poli atau IGD sebelumnya. ' +
                'Data yang ditemukan digunakan sebagai ringkasan riwayat ' +
                'penyakit terdahulu.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/rpd.png',
                    caption: 'Lokasi pengambilan Ringkasan Penyakit Dahulu'
                }
            ]
        },

        rpm: {
            title: 'Riwayat Pengobatan Medis',

            source: 'medicalrecord.riwayat_pemberian_obat → OBAT',

            description:
                'Berisi riwayat obat yang telah tercatat pada pelayanan ' +
                'medis pasien sebelumnya.',

            detail:
                'Sistem mengambil nama obat dari catatan pemberian obat ' +
                'pada kunjungan Poli atau IGD sebelumnya. Apabila terdapat ' +
                'lebih dari satu obat, nama obat akan digabungkan menjadi ' +
                'satu ringkasan.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/rpo.png',
                    caption: 'Lokasi pengambilan Riwayat Pengobatan Medis'
                }
            ]
        },

        ra: {
            title: 'Riwayat Alergi',

            source: 'medicalrecord.riwayat_alergi',

            description:
                'Berisi riwayat alergi pasien yang sudah tercatat ' +
                'dalam rekam medis.',

            detail:
                'Sistem mencari catatan alergi berdasarkan identitas ' +
                'pasien (NORM), bukan hanya dari kunjungan Rawat Inap ' +
                'yang sedang dibuka. Jenis alergi dan keterangannya ' +
                'digabungkan untuk ditampilkan pada Resume Medis.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/ra.png',
                    caption: 'Lokasi pengambilan Data Riwayat Alergi pasien'
                }
            ]
        },

        pemeriksaan_fisik: {
            title: 'Pemeriksaan Fisik',

            source:
                'medicalrecord.tanda_vital + medicalrecord.pemeriksaan_fisik / CPPT Obyektif',

            description:
                'Berisi hasil pemeriksaan kondisi fisik pasien, termasuk ' +
                'tanda vital dan hasil pemeriksaan fisik yang telah dicatat.',

            detail:
                'Sistem menggabungkan data tanda vital seperti tekanan darah, ' +
                'suhu, frekuensi nadi, frekuensi pernapasan, tingkat ' +
                'kesadaran, GCS, VAS, jalan napas, pupil, kondisi kulit, ' +
                'dan alat bantu napas dengan data pemeriksaan fisik ' +
                'apabila kunjungan pasien sebelumnya adalah Rawat Darurat / IGD. ' +
                'Apabila kunjungan sebelumnya dari Rawat Jalan / Poliklinik, ' +
                'pengambilan data murni berasal dari CPPT DPJP terakhir bagian Obyektif.',

            images: [
                {
                    src: '/images/v3/resume-ranap/info/rps_anam.png',
                    caption:
                        'TTV Awal RD (Baris Atas) + Pemeriksaan fisik dari sumber IGD / Rawat Darurat (Baris Bawah)'
                },
                {
                    src: '/images/v3/resume-ranap/info/rps.png',
                    caption:
                        'Pemeriksaan fisik dari CPPT Obyektif (O) apabila kunjungan sebelumnya adalah Rawat Jalan / Poliklinik'
                }
            ]
        },

        diagnosa_utama: {
            title: 'Diagnosa Utama',

            source: 'medicalrecord.diagnosa + master.mrconso',

            description:
                'Berisi diagnosa utama pasien yang telah ditetapkan ' +
                'dan dicatat oleh dokter.',

            detail:
                'Sistem mengambil diagnosa dokter pada pendaftaran Rawat Inap ' +
                'yang ditandai sebagai diagnosa utama. Nama diagnosa dan ' +
                'kode ICD-10 dicari dari data referensi diagnosa. ' +
                'Referensi ICD-10 tahun 2020 diprioritaskan, dengan ' +
                'referensi lama sebagai alternatif apabila tersedia.'
        },

        diagnosa_sekunder: {
            title: 'Diagnosa Sekunder',

            source: 'medicalrecord.diagnosa + master.mrconso',

            description:
                'Berisi diagnosa tambahan selain diagnosa utama ' +
                'yang telah dicatat oleh dokter.',

            detail:
                'Sistem mengambil diagnosa dokter yang ditandai sebagai ' +
                'diagnosa sekunder pada pendaftaran Rawat Inap. Nama ' +
                'diagnosa dan kode ICD-10 diambil dari referensi diagnosa ' +
                'yang tersedia.'
        },

        diagnosa_dokter_icd10: {
            title: 'Keterangan Diagnosa ICD-10',

            source: 'medicalrecord.diagnosa → DIAGNOSA',

            description:
                'Berisi keterangan diagnosa yang ditulis atau dicatat ' +
                'pada data diagnosa dokter.',

            detail:
                'Sistem mengambil kolom keterangan diagnosa dari seluruh ' +
                'data diagnosa dokter yang aktif pada pendaftaran Rawat Inap, ' +
                'kemudian menggabungkannya menjadi satu teks.'
        },

        diagnosa_perawat: {
            title: 'Diagnosa Perawat',

            source: 'medicalrecord.prosedur + master.mrconso',

            description:
                'Berisi data tindakan atau prosedur yang tercatat ' +
                'pada pelayanan keperawatan.',

            detail:
                'Sistem mengambil data prosedur berdasarkan pendaftaran ' +
                'Rawat Inap. Kode prosedur dicocokkan dengan referensi ' +
                'ICD-9-CM untuk memperoleh nama yang sesuai. Referensi ' +
                'tahun 2020 digunakan sebagai prioritas.'
        },

        diagnosa_dokter_icd9: {
            title: 'Diagnosa Dokter ICD-9',

            source: 'medicalrecord.prosedur → TINDAKAN',

            description:
                'Berisi daftar tindakan atau prosedur yang tercatat ' +
                'pada pelayanan Rawat Inap.',

            detail:
                'Sistem mengambil keterangan tindakan dari data prosedur ' +
                'Rawat Inap. Seluruh tindakan yang tersedia akan ' +
                'digabungkan menjadi satu keterangan.'
        },

        terapi: {
            title: 'Terapi',

            source:
                'medicalrecord.rencana_terapi + medicalrecord.hasil_lapor_dpjp',

            description:
                'Berisi rencana terapi dan hasil laporan DPJP ' +
                'yang telah dicatat sebelumnya.',

            detail:
                'Sistem menggabungkan data perencanaan terapi dengan ' +
                'hasil laporan DPJP. Kedua catatan tersebut digunakan ' +
                'sebagai bahan penyusunan ringkasan terapi pasien.'
        },

        kondisi_keluar: {
            title: 'Kondisi Waktu Keluar RS',

            source: 'layanan.pasien_pulang → KEADAAN',

            description:
                'Menjelaskan kondisi pasien pada saat proses keluar ' +
                'atau pulang dari rumah sakit.',

            detail:
                'Sistem mengambil kondisi pasien dari data pasien pulang ' +
                'yang tercatat pada kunjungan Rawat Inap.'
        },

        cara_keluar: {
            title: 'Cara Keluar / Pasien Pulang',

            source: 'layanan.pasien_pulang → CARA',

            description:
                'Menjelaskan bagaimana pasien menyelesaikan pelayanan ' +
                'Rawat Inap atau keluar dari rumah sakit.',

            detail:
                'Sistem mengambil cara keluar pasien dari data pasien pulang ' +
                'yang tersimpan pada kunjungan Rawat Inap.'
        },

        ku_td_up: {
            title: 'Tekanan Darah Sistolik',

            source: 'medicalrecord.tanda_vital → SISTOLIK',

            description:
                'Berisi nilai tekanan darah sistolik pasien.',

            detail:
                'Sistem mengambil nilai sistolik dari catatan tanda vital ' +
                'Rawat Inap terakhir yang tersedia pada kunjungan pasien.'
        },

        ku_td_down: {
            title: 'Tekanan Darah Diastolik',

            source: 'medicalrecord.tanda_vital → DISTOLIK',

            description:
                'Berisi nilai tekanan darah diastolik pasien.',

            detail:
                'Sistem mengambil nilai diastolik dari catatan tanda vital ' +
                'Rawat Inap terakhir yang tersedia pada kunjungan pasien.'
        },

        ku_nafas: {
            title: 'Frekuensi Nafas',

            source: 'medicalrecord.tanda_vital → FREKUENSI_NAFAS',

            description:
                'Berisi jumlah frekuensi pernapasan pasien.',

            detail:
                'Sistem mengambil nilai frekuensi pernapasan dari catatan ' +
                'tanda vital Rawat Inap terakhir yang tersedia.'
        },

        ku_tk: {
            title: 'Tingkat Kesadaran',

            source: 'medicalrecord.tanda_vital → TINGKAT_KESADARAN',

            description:
                'Berisi tingkat kesadaran pasien berdasarkan pemeriksaan.',

            detail:
                'Sistem mengambil nilai tingkat kesadaran dari catatan ' +
                'tanda vital Rawat Inap terakhir. Nilai tersebut kemudian ' +
                'digunakan untuk menentukan tingkat kesadaran yang ditampilkan.'
        },

        ku_sn: {
            title: 'Skala Nyeri',

            source: 'medicalrecord.penilaian_nyeri → NYERI + METODE',

            description:
                'Berisi hasil penilaian nyeri pasien yang telah dicatat.',

            detail:
                'Sistem mengambil penilaian nyeri terakhir yang tersedia. ' +
                'Apabila pasien tercatat tidak mengalami nyeri, akan ditampilkan ' +
                'Tidak Ada. Jika terdapat nyeri, keterangan metode penilaian ' +
                'akan ditampilkan apabila tersedia.'
        },

        ku_nadi: {
            title: 'Frekuensi Nadi',

            source: 'medicalrecord.tanda_vital → FREKUENSI_NADI',

            description:
                'Berisi jumlah frekuensi denyut nadi pasien.',

            detail:
                'Sistem mengambil nilai frekuensi nadi dari catatan tanda ' +
                'vital Rawat Inap terakhir yang tersedia.'
        },

        ku_suhu: {
            title: 'Suhu Tubuh',

            source: 'medicalrecord.tanda_vital → SUHU',

            description:
                'Berisi suhu tubuh pasien yang tercatat saat pemeriksaan.',

            detail:
                'Sistem mengambil nilai suhu tubuh dari catatan tanda vital ' +
                'Rawat Inap terakhir yang tersedia.'
        },

        layanan_lanjutan: {
            title: 'Layanan Lanjutan',

            source: 'Pengisian oleh petugas Resume Medis',

            description:
                'Berisi rencana layanan atau tindak lanjut pasien ' +
                'setelah menyelesaikan perawatan di rumah sakit.',

            detail:
                'Bagian ini tidak diambil otomatis dari sumber data ' +
                'getData() yang saat ini digunakan. Petugas mengisi ' +
                'sesuai kebutuhan tindak lanjut pasien.'
        },

        edukasi: {
            title: 'Edukasi',

            source: 'medicalrecord.edukasi_emergency → EDUKASI',

            description:
                'Berisi informasi edukasi yang telah diberikan ' +
                'kepada pasien atau keluarga.',

            detail:
                'Sistem mengambil catatan edukasi yang tersimpan pada ' +
                'rekam medis pasien dari data edukasi sebelumnya, ' +
                'kemudian menampilkannya pada Resume Medis.'
        }
    };

    // ==========================================================
    // RENDER INFO IMAGES
    // ==========================================================

    function renderResumeInfoImages(info) {

        const container = document.getElementById('resumeInfoImages');

        if (!container) return;

        container.replaceChildren();

        const images = Array.isArray(info.images) ? info.images : [];

        if (!images.length) {

            container.innerHTML = `
                <div class="info-image-placeholder">
                    <i class="ph-duotone ph-image-square"></i>

                    <div class="info-image-placeholder-title">
                        Screenshot Sumber Data
                    </div>

                    <div class="info-image-placeholder-text">
                        Gambar ilustrasi sementara.<br>
                        Dokumentasi sumber data akan ditambahkan kemudian.
                    </div>
                </div>
            `;

            return;
        }

        images.forEach((item, index) => {

            const wrapper = document.createElement('div');
            wrapper.className = 'info-image-item';

            const img = document.createElement('img');

            img.className = 'info-image';
            img.src = item.src;
            img.alt = item.caption || info.title;
            img.loading = 'lazy';

            const caption = document.createElement('div');

            caption.className = 'info-image-caption';
            caption.textContent = item.caption || `Ilustrasi ${index + 1}`;

            wrapper.appendChild(img);
            wrapper.appendChild(caption);

            container.appendChild(wrapper);
        });
    }

    // ==========================================================
    // INIT INFO MODAL
    // ==========================================================

    function initResumeInfoModal() {

        const modal = document.getElementById('resumeInfoModal');

        if (!modal || modal.dataset.initialized === '1') {
            return;
        }

        modal.dataset.initialized = '1';

        modal.addEventListener('show.bs.modal', function (event) {

            const button = event.relatedTarget;

            if (!button) return;

            const key = button.dataset.infoKey;
            const info = resumeInfoData[key];

            if (!info) {
                console.warn('[Resume Info] Informasi tidak ditemukan:', key);
                return;
            }

            const title = modal.querySelector('#resumeInfoModalLabel');
            const source = modal.querySelector('#resumeInfoSource span');
            const description = modal.querySelector('#resumeInfoDescription');
            const detail = modal.querySelector('#resumeInfoDetail');

            renderResumeInfoImages(info);

            if (title) title.textContent = info.title;
            if (source) source.textContent = info.source;
            if (description) description.textContent = info.description;
            if (detail) detail.textContent = info.detail;
        });
    }

    // ==========================================================
    // 2. RESUME FORM INITIALIZATION
    // ==========================================================

    function initResumeRanapForm() {

        const $form = $('#form_resume_medis_ranap');

        if (!$form.length) return;

        // Prevent duplicate initialization
        if ($form.data('initialized')) return;

        $form.data('initialized', true);

        const $fieldset = $form.find('#resume_fields');
        const $badge = $form.find('#badge_final_resume');

        const $tabResume = $('#tab-resume-ranap');
        const $tabBadge = $tabResume.find('#badge_tab_final_resume');

        const $infoFinal = $form.find('#info_final_resume');
        const $infoFinalOleh = $form.find('#info_final_oleh');
        const $infoFinalTanggal = $form.find('#info_final_tanggal');

        const $btnFinal = $form.find('#btn_final_resume');
        const $btnBatalFinal = $form.find('#btn_batal_final_resume');
        const $btnPrint = $form.find('#btn_preview_resume_ranap');

        const $btnHapus = $form.find('#btn_hapus_resume');

        const modalHapusElement = document.getElementById('modal_hapus_resume');
        const modalBatalFinalElement = document.getElementById('modal_batal_final_resume');

        const modalHapus = modalHapusElement
            ? bootstrap.Modal.getOrCreateInstance(modalHapusElement)
            : null;

        const modalBatalFinal = modalBatalFinalElement
            ? bootstrap.Modal.getOrCreateInstance(modalBatalFinalElement)
            : null;

        const $alasanHapus = $('#alasan_hapus_resume');
        const $alasanBatalFinal = $('#alasan_batal_final_resume');

        const $btnKonfirmasiHapus = $('#btn_konfirmasi_hapus_resume');
        const $btnKonfirmasiBatalFinal = $('#btn_konfirmasi_batal_final_resume');

        // ======================================================
        // DATA EMR
        // ======================================================

        const emrData = window.EMRData || {};

        // Local variable, tidak membuat deklarasi global kunjungan
        const visitNumber = emrData.kunjungan;

        if (!visitNumber) {
            console.error(
                '[Resume Ranap] Nomor kunjungan tidak ditemukan di window.EMRData.'
            );
            return;
        }

        const encodedVisit = encodeURIComponent(visitNumber);

        const baseUrl = `/api/v2/emr/resume/ranap/${encodedVisit}`;
        const previewUrl = `/api/v2/emr/resume/ranap/preview/${encodedVisit}`;
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        // ======================================================
        // RPM - AUTOCOMPLETE OBAT
        // ======================================================
        const $inputObat = $form.find('#rpo_nama_obat');

        let autocompleteObat = null;

        function initAutocompleteObat() {

            if (!$inputObat.length) {
                return;
            }

            // Hindari inisialisasi berulang
            if (autocompleteObat) {
                return;
            }

            autocompleteObat = new autoComplete({

                selector: '#rpo_nama_obat',

                placeHolder: 'Cari nama obat...',

                threshold: 2,

                debounce: 300,

                data: {

                    src: async function (query) {

                        try {

                            return await $.ajax({

                                url: '/api/v2/emr/pengkajian/riwayat_pemberian_obat/obat',

                                type: 'GET',

                                dataType: 'json',

                                data: {
                                    q: query
                                }

                            });

                        } catch (error) {

                            console.error(
                                '[Resume Ranap] Gagal mengambil data obat:',
                                error
                            );

                            return [];
                        }
                    },

                    keys: ['nama'],

                    cache: false
                },

                resultsList: {

                    maxResults: 15,

                    noResults: true
                },

                resultItem: {

                    highlight: true,

                    element: function (item, data) {

                        const obat = data.value;

                        $(item)
                            .empty()
                            .append(

                                $('<strong>')
                                    .text(obat.nama),

                                $('<small>')
                                    .addClass('d-block text-muted')
                                    .text(
                                        `Kategori: ${obat.kategori ?? '-'} | ` +
                                        `Satuan: ${obat.ket_satuan ?? '-'} ` +
                                        `${obat.satuan ? '(' + obat.satuan + ')' : ''}`
                                    )
                            );
                    }
                },

                events: {

                    input: {

                        selection: function (event) {

                            const obat = event.detail.selection.value;

                            $inputObat.val(obat.nama);

                        }
                    }
                }
            });
        }

        // Inisialisasi autocomplete
        initAutocompleteObat();

        // ==========================================================
        // RIWAYAT PENGOBATAN MEDIS (RPM)
        // ==========================================================

        const rpmUrl =
            `/api/v2/emr/pengkajian/riwayat_pemberian_obat/${encodedVisit}`;

        const $obatInput = $form.find('#rpo_nama_obat');
        const $obatBody = $form.find('#tblObatBody');

        const $btnTambahObat = $form.find('#btnTambahObat');
        const $btnRefreshObat = $form.find('#btnRefreshObat');

        let rpmRows = [];
        let rpmLoading = false;
        let rpmSaving = false;

        // ----------------------------------------------------------
        // RENDER EMPTY RPM
        // ----------------------------------------------------------

        function renderEmptyObat(message = 'Belum ada riwayat pengobatan medis') {

            $obatBody.html(`
                <tr>
                    <td colspan="3" class="text-center text-body-secondary py-3">
                        ${message}
                    </td>
                </tr>
            `);
        }

        // ----------------------------------------------------------
        // RENDER RPM
        // ----------------------------------------------------------

        function renderObat(data = []) {

            rpmRows = Array.isArray(data) ? data : [];

            if (!rpmRows.length) {
                renderEmptyObat();
                return;
            }

            $obatBody.empty();

            rpmRows.forEach((item, index) => {

                const $row = $('<tr>');

                $('<td>')
                    .addClass('text-center')
                    .text(index + 1)
                    .appendTo($row);

                $('<td>')
                    .text(item.OBAT || '-')
                    .appendTo($row);

                const $action = $('<td>')
                    .addClass('text-center');

                const $deleteButton = $('<button>', {
                    type: 'button',
                    class: 'btn btn-sm btn-subtle-danger btn-hapus-resume-obat',
                    title: 'Hapus Obat',
                    'data-id': item.ID
                }).html('<i class="ri-delete-bin-line"></i>');

                $action.append($deleteButton);

                $row.append($action);

                $obatBody.append($row);
            });
        }

        // ----------------------------------------------------------
        // LOAD RPM
        // ----------------------------------------------------------

        async function loadRiwayatObat() {

            if (rpmLoading) return;

            rpmLoading = true;

            $obatBody.html(`
                <tr>
                    <td colspan="3" class="text-center py-3">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Memuat riwayat pengobatan...
                    </td>
                </tr>
            `);

            try {

                const response = await $.ajax({
                    url: rpmUrl,
                    type: 'GET',
                    dataType: 'json',
                    cache: false
                });

                renderObat(response);

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal memuat RPM:',
                    xhr.responseText || xhr
                );

                renderEmptyObat('Gagal memuat riwayat pengobatan');

                notify(
                    'error',
                    'Gagal Memuat RPM',
                    xhr.responseJSON?.message ||
                        'Riwayat pengobatan medis gagal dimuat.'
                );

            } finally {

                rpmLoading = false;
            }
        }

        // ----------------------------------------------------------
        // TAMBAH RPM
        // ----------------------------------------------------------

        async function tambahRiwayatObat() {

            if (
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked ||
                rpmSaving
            ) {
                return;
            }

            const namaObat = ($obatInput.val() || '').trim();

            if (!namaObat) {

                notify(
                    'warning',
                    'Obat Belum Dipilih',
                    'Silakan cari dan pilih nama obat terlebih dahulu.'
                );

                $obatInput.trigger('focus');

                return;
            }

            rpmSaving = true;

            $btnTambahObat.prop('disabled', true);

            try {

                await $.ajax({

                    url: `${rpmUrl}/simpan`,

                    type: 'POST',

                    dataType: 'json',

                    data: {
                        nama_obat: namaObat,
                        _token: csrfToken
                    }

                });

                $obatInput.val('');

                await loadRiwayatObat();

                // Sinkronkan snapshot RPM ke resume_rawat_inap.
                await simpanData(false);

                notify(
                    'success',
                    'Obat Ditambahkan',
                    'Riwayat pengobatan medis berhasil disimpan.'
                );

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal menyimpan RPM:',
                    xhr.responseText || xhr
                );

                notify(
                    'error',
                    'Gagal Menyimpan Obat',
                    xhr.responseJSON?.message ||
                        xhr.responseJSON?.errors?.nama_obat?.[0] ||
                        'Riwayat pengobatan medis gagal disimpan.'
                );

            } finally {

                rpmSaving = false;

                $btnTambahObat.prop(
                    'disabled',
                    isFinal || isMutationBlocked
                );
            }
        }

        // ----------------------------------------------------------
        // HAPUS RPM
        // ----------------------------------------------------------

        async function hapusRiwayatObat(id) {

            if (
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked ||
                !id
            ) {
                return;
            }

            const confirmed = await confirmAction(
                'Hapus Riwayat Obat?',
                'Data riwayat pengobatan medis ini akan dihapus.',
                'Ya, Hapus'
            );

            if (!confirmed) return;

            try {

                await $.ajax({

                    url: `${rpmUrl}/hapus/${encodeURIComponent(id)}`,

                    type: 'DELETE',

                    dataType: 'json',

                    data: {
                        _token: csrfToken
                    }

                });

                await loadRiwayatObat();

                await simpanData(false);

                notify(
                    'success',
                    'Obat Dihapus',
                    'Riwayat pengobatan medis berhasil dihapus.'
                );

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal menghapus RPM:',
                    xhr.responseText || xhr
                );

                notify(
                    'error',
                    'Gagal Menghapus Obat',
                    xhr.responseJSON?.message ||
                        'Riwayat pengobatan medis gagal dihapus.'
                );
            }
        }

        // ----------------------------------------------------------
        // EVENTS RPM
        // ----------------------------------------------------------

        $btnTambahObat
            .off('click.resumeRanapRPM')
            .on('click.resumeRanapRPM', function () {
                tambahRiwayatObat();
            });

        $btnRefreshObat
            .off('click.resumeRanapRPM')
            .on('click.resumeRanapRPM', function () {
                loadRiwayatObat();
            });

        $obatInput
            .off('keydown.resumeRanapRPM')
            .on('keydown.resumeRanapRPM', function (event) {

                if (event.key === 'Enter') {

                    event.preventDefault();

                    tambahRiwayatObat();
                }
            });

        $form
            .off('click.resumeRanapRPM', '.btn-hapus-resume-obat')
            .on(
                'click.resumeRanapRPM',
                '.btn-hapus-resume-obat',
                function () {

                    const id = $(this).data('id');

                    hapusRiwayatObat(id);
                }
            );

        // ==========================================================
        // RIWAYAT ALERGI (RA)
        // ==========================================================

        const raUrl =
            `/api/v2/emr/pengkajian/riwayat_alergi/${encodedVisit}`;

        const $raJenis = $form.find('#riwy_alergi_jenis');
        const $raDeskripsi = $form.find('#riwy_alergi_deskripsi');

        const $raBody = $form.find('#tblAlergiBody');

        const $raStatus = $form.find('[name="ra_status"]');
        // Status alergi ditentukan otomatis oleh sistem.
        // User tidak diperbolehkan mengubahnya.
        $raStatus.prop('disabled', true);

        const $btnTambahAlergi = $form.find('#btnTambahAlergi');
        const $btnRefreshAlergi = $form.find('#btnRefreshAlergi');

        let raRows = [];
        let raReferensi = [];

        let raLoading = false;
        let raSaving = false;

        // ----------------------------------------------------------
        // EMPTY STATE
        // ----------------------------------------------------------

        function renderEmptyAlergi(message = 'Belum ada riwayat alergi') {

            $raBody.html(`
                <tr>
                    <td colspan="5" class="text-center text-body-secondary py-3">
                        ${message}
                    </td>
                </tr>
            `);
        }

        // ----------------------------------------------------------
        // LOAD REFERENSI JENIS ALERGI
        // ----------------------------------------------------------

        function renderReferensiAlergi(data = []) {

            raReferensi = Array.isArray(data) ? data : [];

            const selectedValue = $raJenis.val();

            $raJenis.empty();

            $raJenis.append(
                $('<option>', {
                    value: '',
                    text: 'Pilih Jenis Alergi'
                })
            );

            raReferensi.forEach(item => {

                $raJenis.append(
                    $('<option>', {
                        value: item.ID,
                        text: item.DESKRIPSI
                    })
                );

            });

            if (selectedValue) {
                $raJenis.val(selectedValue);
            }
        }

        // ----------------------------------------------------------
        // RENDER ALERGI
        // ----------------------------------------------------------

        function renderAlergi(data = []) {

            raRows = Array.isArray(data) ? data : [];

            if (!raRows.length) {

                renderEmptyAlergi();

                return;
            }

            $raBody.empty();

            raRows.forEach((item, index) => {

                const $row = $('<tr>');

                $('<td>')
                    .addClass('text-center')
                    .text(index + 1)
                    .appendTo($row);

                $('<td>')
                    .text(item.JENIS_ALERGI || '-')
                    .appendTo($row);

                $('<td>')
                    .text(item.DESKRIPSI || '-')
                    .appendTo($row);

                // $('<td>')
                //     .text(item.NAMA_RUANGAN || '-')
                //     .appendTo($row);

                // $('<td>')
                //     .addClass('text-center')
                //     .text(
                //         item.TANGGAL
                //             ? moment(item.TANGGAL).format('DD-MM-YYYY HH:mm')
                //             : '-'
                //     )
                //     .appendTo($row);

                const $action = $('<td>')
                    .addClass('text-center');

                const $deleteButton = $('<button>', {
                    type: 'button',
                    class: 'btn btn-sm btn-subtle-danger btn-hapus-resume-alergi',
                    title: 'Hapus Riwayat Alergi',
                    'data-id': item.ID
                }).html('<i class="ri-delete-bin-line"></i>');

                $action.append($deleteButton);

                $row.append($action);

                $raBody.append($row);
            });
        }

        // ----------------------------------------------------------
        // UPDATE RADIO STATUS
        // ----------------------------------------------------------

        function updateStatusAlergi() {

            const adaAlergi = raRows.length > 0;

            $raStatus
                .prop('disabled', true)
                .filter('[value="1"]')
                .prop('checked', adaAlergi);

            $raStatus
                .prop('disabled', true)
                .filter('[value="0"]')
                .prop('checked', !adaAlergi);
        }

        // ----------------------------------------------------------
        // LOAD RIWAYAT ALERGI
        // ----------------------------------------------------------

        async function loadRiwayatAlergi() {

            if (raLoading) return;

            raLoading = true;

            $raBody.html(`
                <tr>
                    <td colspan="6" class="text-center py-3">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Memuat riwayat alergi...
                    </td>
                </tr>
            `);

            try {

                const response = await $.ajax({

                    url: raUrl,

                    type: 'GET',

                    dataType: 'json',

                    cache: false

                });

                renderReferensiAlergi(response.ref_riw_alergi || []);

                renderAlergi(response.riw_alergi || []);

                updateStatusAlergi();

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal memuat RA:',
                    xhr.responseText || xhr
                );

                renderEmptyAlergi('Gagal memuat riwayat alergi');

                notify(
                    'error',
                    'Gagal Memuat Alergi',
                    xhr.responseJSON?.message ||
                        'Riwayat alergi pasien gagal dimuat.'
                );

            } finally {

                raLoading = false;
            }
        }

        // ----------------------------------------------------------
        // TAMBAH RIWAYAT ALERGI
        // ----------------------------------------------------------

        async function tambahRiwayatAlergi() {

            if (
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked ||
                raSaving
            ) {
                return;
            }

            const jenis = $raJenis.val();

            const deskripsi = ($raDeskripsi.val() || '').trim();

            if (!jenis) {

                notify(
                    'warning',
                    'Jenis Alergi Belum Dipilih',
                    'Silakan pilih jenis alergi terlebih dahulu.'
                );

                $raJenis.trigger('focus');

                return;
            }

            if (!deskripsi) {

                notify(
                    'warning',
                    'Deskripsi Alergi Kosong',
                    'Silakan masukkan deskripsi alergi.'
                );

                $raDeskripsi.trigger('focus');

                return;
            }

            raSaving = true;

            $btnTambahAlergi.prop('disabled', true);

            try {

                await $.ajax({

                    url: `${raUrl}/simpan`,

                    type: 'POST',

                    dataType: 'json',

                    data: {
                        jenis: jenis,
                        deskripsi: deskripsi,
                        _token: csrfToken
                    }

                });

                $raJenis.val('');

                $raDeskripsi.val('');

                await loadRiwayatAlergi();

                notify(
                    'success',
                    'Alergi Ditambahkan',
                    'Riwayat alergi berhasil disimpan.'
                );

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal menyimpan RA:',
                    xhr.responseText || xhr
                );

                notify(
                    'error',
                    'Gagal Menyimpan Alergi',
                    xhr.responseJSON?.message ||
                        xhr.responseJSON?.errors?.jenis?.[0] ||
                        xhr.responseJSON?.errors?.deskripsi?.[0] ||
                        'Riwayat alergi gagal disimpan.'
                );

            } finally {

                raSaving = false;

                $btnTambahAlergi.prop(
                    'disabled',
                    isFinal || isMutationBlocked
                );
            }
        }

        // ----------------------------------------------------------
        // HAPUS RIWAYAT ALERGI
        // ----------------------------------------------------------

        async function hapusRiwayatAlergi(id) {

            if (
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked ||
                !id
            ) {
                return;
            }

            const confirmed = await confirmAction(
                'Hapus Riwayat Alergi?',
                'Data riwayat alergi yang dipilih akan dinonaktifkan.',
                'Ya, Hapus'
            );

            if (!confirmed) return;

            try {

                await $.ajax({

                    url: `${raUrl}/hapus/${encodeURIComponent(id)}`,

                    type: 'DELETE',

                    dataType: 'json',

                    data: {
                        _token: csrfToken
                    }

                });

                await loadRiwayatAlergi();

                await simpanData(false);

                notify(
                    'success',
                    'Alergi Dihapus',
                    'Riwayat alergi berhasil dihapus.'
                );

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal menghapus RA:',
                    xhr.responseText || xhr
                );

                notify(
                    'error',
                    'Gagal Menghapus Alergi',
                    xhr.responseJSON?.message ||
                        'Riwayat alergi gagal dihapus.'
                );
            }
        }

        // ----------------------------------------------------------
        // EVENTS RA
        // ----------------------------------------------------------

        $btnTambahAlergi
            .off('click.resumeRanapRA')
            .on('click.resumeRanapRA', function () {

                tambahRiwayatAlergi();
            });

        $btnRefreshAlergi
            .off('click.resumeRanapRA')
            .on('click.resumeRanapRA', function () {

                loadRiwayatAlergi();
            });

        $form
            .off('click.resumeRanapRA', '.btn-hapus-resume-alergi')
            .on(
                'click.resumeRanapRA',
                '.btn-hapus-resume-alergi',
                function () {

                    const id = $(this).data('id');

                    hapusRiwayatAlergi(id);
                }
            );

        // ======================================================
        // ENDPOINT DIAGNOSIS ICD-10 DAN PROSEDUR ICD-9-CM
        // ======================================================
        const diagnosisUrl = `/api/v2/emr/resume/ranap/${encodedVisit}/diagnosis`;
        const prosedurUrl = `/api/v2/emr/resume/ranap/${encodedVisit}/prosedur`;

        // ======================================================
        // ELEMENT DIAGNOSIS ICD-10
        // ======================================================
        const $diagnosisInput = $form.find('#resume_diag_detail');
        const $diagnosisUtama = $form.find('#resume_diag_utama');
        const $diagnosisBody = $form.find('#tblResumeDiagnosisBody');

        const $btnTambahDiagnosis = $form.find('#btnResumeTambahDiagnosis');
        const $btnRefreshDiagnosis = $form.find('#btnResumeRefreshDiagnosis');

        // ======================================================
        // ELEMENT PROSEDUR ICD-9-CM
        // ======================================================
        const $prosedurInput = $form.find('#resume_prosedur_detail');
        const $prosedurBody = $form.find('#tblResumeProsedurBody');

        const $btnTambahProsedur = $form.find('#btnResumeTambahProsedur');
        const $btnRefreshProsedur = $form.find('#btnResumeRefreshProsedur');

        // ==========================================================
        // DIAGNOSIS ICD-10 - RESUME RANAP
        // ==========================================================
        let diagnosisRows = [];
        let diagnosisRequestSequence = 0;

        let prosedurRows = [];
        let prosedurRequestSequence = 0;

        // ----------------------------------------------------------
        // EMPTY STATE DIAGNOSIS
        // ----------------------------------------------------------
        function renderEmptyDiagnosis(message = 'Belum ada data diagnosis') {

            $diagnosisBody.html(`
                <tr>
                    <td colspan="5" class="text-center text-body-secondary py-3">
                        ${message}
                    </td>
                </tr>
            `);
        }

        // ----------------------------------------------------------
        // STATUS CHECKBOX DIAGNOSIS UTAMA
        // ----------------------------------------------------------
        function updateDiagnosisPrimaryCheckbox() {

            const hasPrimary = diagnosisRows.some(item =>
                String(item.UTAMA || '').toUpperCase() === 'UTAMA'
            );

            /*
            * Jika belum ada diagnosis utama:
            * checkbox otomatis dicentang.
            *
            * Jika sudah ada diagnosis utama:
            * checkbox tidak dicentang.
            */
            $diagnosisUtama.prop('checked', !hasPrimary);

            /*
            * Apabila diagnosis sudah memiliki primary,
            * pengguna tetap bisa mencentangnya kembali secara manual.
            */
        }

        // ----------------------------------------------------------
        // RENDER DIAGNOSIS
        // ----------------------------------------------------------
        function renderDiagnosis(data = []) {

            diagnosisRows = Array.isArray(data) ? data : [];

            if (!diagnosisRows.length) {

                renderEmptyDiagnosis();

                updateDiagnosisPrimaryCheckbox();

                return;
            }

            $diagnosisBody.empty();

            diagnosisRows.forEach((item, index) => {

                const namaDiagnosis =
                    item.DIAGNOSA ||
                    item.NAMA_DIAGNOSA ||
                    '-';

                const kodeDiagnosis =
                    item.KODE_DIAGNOSA || '-';

                const isPrimary =
                    String(item.UTAMA || '').toUpperCase() === 'UTAMA';

                const $row = $('<tr>');

                $('<td>')
                    .addClass('text-center')
                    .text(index + 1)
                    .appendTo($row);

                $('<td>')
                    .text(namaDiagnosis)
                    .appendTo($row);

                $('<td>')
                    .text(kodeDiagnosis)
                    .appendTo($row);

                $('<td>')
                    .addClass('text-center')
                    .append(
                        $('<span>')
                            .addClass(
                                isPrimary
                                    ? 'badge bg-primary'
                                    : 'badge bg-secondary'
                            )
                            .text(isPrimary ? 'Utama' : 'Sekunder')
                    )
                    .appendTo($row);

                const $action = $('<td>')
                    .addClass('text-center');

                const $buttonGroup = $('<div>')
                    .addClass('btn-group btn-group-sm');

                // Tombol jadikan diagnosis utama
                if (!isPrimary) {

                    const $primaryButton = $('<button>', {
                        type: 'button',
                        class: 'btn btn-subtle-primary btn-jadikan-diagnosis-utama',
                        title: 'Jadikan Diagnosis Utama',
                        'data-id': item.ID
                    }).html('<i class="ri-star-line"></i>');

                    $buttonGroup.append($primaryButton);
                }

                // Tombol hapus diagnosis
                const $deleteButton = $('<button>', {
                    type: 'button',
                    class: 'btn btn-subtle-danger btn-hapus-resume-diagnosis',
                    title: 'Hapus Diagnosis',
                    'data-id': item.ID
                }).html('<i class="ri-delete-bin-line"></i>');

                $buttonGroup.append($deleteButton);

                $action.append($buttonGroup);

                $row.append($action);

                $diagnosisBody.append($row);
            });

            updateDiagnosisPrimaryCheckbox();
        }

        // ----------------------------------------------------------
        // LOAD DIAGNOSIS
        // ----------------------------------------------------------
        async function loadDiagnosisResume() {

            const sequence = ++diagnosisRequestSequence;

            try {

                $diagnosisBody.html(`
                    <tr>
                        <td colspan="5" class="text-center py-3">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Memuat diagnosis...
                        </td>
                    </tr>
                `);

                const response = await $.ajax({
                    url: diagnosisUrl,
                    type: 'GET',
                    dataType: 'json',
                    cache: false
                });

                // Abaikan response lama
                if (sequence !== diagnosisRequestSequence) {
                    return;
                }

                renderDiagnosis(response);

            } catch (xhr) {

                if (sequence !== diagnosisRequestSequence) {
                    return;
                }

                console.error(
                    '[Resume Ranap] Gagal memuat diagnosis ICD-10:',
                    xhr.responseText || xhr
                );

                renderEmptyDiagnosis('Gagal memuat data diagnosis');

                notify(
                    'error',
                    'Gagal Memuat Diagnosis',
                    xhr.responseJSON?.message ||
                        'Data diagnosis ICD-10 gagal dimuat.'
                );
            }
        }

        // ----------------------------------------------------------
        // TAMBAH DIAGNOSIS
        // ----------------------------------------------------------
        async function tambahDiagnosisResume() {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return;
            }

            const diagnosis = ($diagnosisInput.val() || '').trim();

            if (!diagnosis) {

                notify(
                    'warning',
                    'Diagnosis Kosong',
                    'Silakan masukkan diagnosis terlebih dahulu.'
                );

                $diagnosisInput.trigger('focus');

                return;
            }

            const utama = $diagnosisUtama.is(':checked') ? 1 : 0;

            // Cegah lebih dari satu diagnosis utama.
            if (
                utama === 1 &&
                diagnosisRows.some(item =>
                    String(item.UTAMA || '').toUpperCase() === 'UTAMA'
                )
            ) {

                notify(
                    'warning',
                    'Diagnosis Utama Sudah Ada',
                    'Hanya boleh ada satu diagnosis utama.'
                );

                return;
            }

            $btnTambahDiagnosis.prop('disabled', true);

            try {

                const response = await $.ajax({
                    url: `${diagnosisUrl}/simpan`,
                    type: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    data: {
                        utama: utama,
                        diagnosa: diagnosis
                    }
                });

                $diagnosisInput.val('');
                $diagnosisUtama.prop('checked', false);

                // Ambil ulang data langsung dari database.
                await loadDiagnosisResume();

                notify(
                    'success',
                    'Diagnosis Ditambahkan',
                    response.message || 'Diagnosis berhasil disimpan.'
                );

                $diagnosisInput.trigger('focus');

            } catch (xhr) {

                let message = 'Diagnosis gagal disimpan.';

                if (xhr.responseJSON?.errors) {

                    message = Object
                        .values(xhr.responseJSON.errors)
                        .flat()
                        .join('\n');

                } else if (xhr.responseJSON?.message) {

                    message = xhr.responseJSON.message;
                }

                notify(
                    'error',
                    'Gagal Menyimpan Diagnosis',
                    message
                );

                console.error(
                    '[Resume Ranap] Simpan diagnosis:',
                    xhr.responseText || xhr
                );

            } finally {

                updateFormStatus();
            }
        }

        // ----------------------------------------------------------
        // HAPUS DIAGNOSIS
        // ----------------------------------------------------------
        async function hapusDiagnosisResume(id) {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return;
            }

            if (!id) {
                return;
            }

            const confirmed = await confirmAction(
                'Hapus Diagnosis?',
                'Diagnosis akan langsung dinonaktifkan dari database. Lanjutkan?',
                'Ya, Hapus'
            );

            if (!confirmed) {
                return;
            }

            try {

                await $.ajax({
                    url: `${diagnosisUrl}/hapus/${encodeURIComponent(id)}`,
                    type: 'DELETE',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                // Ambil ulang data dari database.
                await loadDiagnosisResume();

                notify(
                    'success',
                    'Diagnosis Dihapus',
                    'Diagnosis berhasil dinonaktifkan.'
                );

            } catch (xhr) {

                notify(
                    'error',
                    'Gagal Menghapus Diagnosis',
                    xhr.responseJSON?.message ||
                        'Diagnosis gagal dihapus.'
                );

                console.error(
                    '[Resume Ranap] Hapus diagnosis:',
                    xhr.responseText || xhr
                );
            }
        }

        // ----------------------------------------------------------
        // JADIKAN DIAGNOSIS UTAMA
        // ----------------------------------------------------------
        async function jadikanDiagnosisUtamaResume(id) {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return;
            }

            if (!id) {
                return;
            }

            const confirmed = await confirmAction(
                'Jadikan Diagnosis Utama?',
                'Diagnosis utama yang sebelumnya akan berubah menjadi diagnosis sekunder. Lanjutkan?',
                'Ya, Jadikan Utama'
            );

            if (!confirmed) {
                return;
            }

            try {

                await $.ajax({
                    url: `${diagnosisUrl}/${encodeURIComponent(id)}/utama`,
                    type: 'PUT',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                await loadDiagnosisResume();

                notify(
                    'success',
                    'Diagnosis Utama Diperbarui',
                    'Diagnosis berhasil dijadikan diagnosis utama.'
                );

            } catch (xhr) {

                notify(
                    'error',
                    'Gagal Mengubah Diagnosis Utama',
                    xhr.responseJSON?.message ||
                        'Diagnosis utama gagal diperbarui.'
                );

                console.error(
                    '[Resume Ranap] Jadikan diagnosis utama:',
                    xhr.responseText || xhr
                );
            }
        }

        // ==========================================================
        // TINDAKAN / PROSEDUR ICD-9-CM - RESUME RANAP
        // ==========================================================
        // ----------------------------------------------------------
        // EMPTY STATE PROSEDUR
        // ----------------------------------------------------------
        function renderEmptyProsedur(message = 'Belum ada data tindakan') {

            $prosedurBody.html(`
                <tr>
                    <td colspan="4" class="text-center text-body-secondary py-3">
                        ${message}
                    </td>
                </tr>
            `);
        }

        // ----------------------------------------------------------
        // RENDER PROSEDUR
        // ----------------------------------------------------------
        function renderProsedur(data = []) {

            prosedurRows = Array.isArray(data) ? data : [];

            if (!prosedurRows.length) {

                renderEmptyProsedur();

                return;
            }

            $prosedurBody.empty();

            prosedurRows.forEach((item, index) => {

                const namaTindakan =
                    item.TINDAKAN ||
                    item.NAMA_TINDAKAN ||
                    '-';

                const kodeTindakan =
                    item.KODE_TINDAKAN || '-';

                const $row = $('<tr>');

                $('<td>')
                    .addClass('text-center')
                    .text(index + 1)
                    .appendTo($row);

                $('<td>')
                    .text(namaTindakan)
                    .appendTo($row);

                $('<td>')
                    .text(kodeTindakan)
                    .appendTo($row);

                const $action = $('<td>')
                    .addClass('text-center');

                const $deleteButton = $('<button>', {
                    type: 'button',
                    class: 'btn btn-sm btn-subtle-danger btn-hapus-resume-prosedur',
                    title: 'Hapus Tindakan',
                    'data-id': item.ID
                }).html('<i class="ri-delete-bin-line"></i>');

                $action.append($deleteButton);

                $row.append($action);

                $prosedurBody.append($row);
            });
        }

        // ----------------------------------------------------------
        // LOAD PROSEDUR
        // ----------------------------------------------------------
        async function loadProsedurResume() {

            const sequence = ++prosedurRequestSequence;

            try {

                $prosedurBody.html(`
                    <tr>
                        <td colspan="4" class="text-center py-3">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Memuat tindakan...
                        </td>
                    </tr>
                `);

                const response = await $.ajax({
                    url: prosedurUrl,
                    type: 'GET',
                    dataType: 'json',
                    cache: false
                });

                if (sequence !== prosedurRequestSequence) {
                    return;
                }

                renderProsedur(response);

            } catch (xhr) {

                if (sequence !== prosedurRequestSequence) {
                    return;
                }

                console.error(
                    '[Resume Ranap] Gagal memuat tindakan ICD-9-CM:',
                    xhr.responseText || xhr
                );

                renderEmptyProsedur('Gagal memuat data tindakan');

                notify(
                    'error',
                    'Gagal Memuat Tindakan',
                    xhr.responseJSON?.message ||
                        'Data tindakan ICD-9-CM gagal dimuat.'
                );
            }
        }

        // ----------------------------------------------------------
        // TAMBAH PROSEDUR
        // ----------------------------------------------------------
        async function tambahProsedurResume() {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return;
            }

            const tindakan = ($prosedurInput.val() || '').trim();

            if (!tindakan) {

                notify(
                    'warning',
                    'Tindakan Kosong',
                    'Silakan masukkan tindakan atau prosedur terlebih dahulu.'
                );

                $prosedurInput.trigger('focus');

                return;
            }

            $btnTambahProsedur.prop('disabled', true);

            try {

                const response = await $.ajax({
                    url: `${prosedurUrl}/simpan`,
                    type: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    data: {
                        tindakan: tindakan
                    }
                });

                $prosedurInput.val('');

                // Ambil ulang data langsung dari database.
                await loadProsedurResume();

                notify(
                    'success',
                    'Tindakan Ditambahkan',
                    response.message || 'Tindakan berhasil disimpan.'
                );

                $prosedurInput.trigger('focus');

            } catch (xhr) {

                let message = 'Tindakan gagal disimpan.';

                if (xhr.responseJSON?.errors) {

                    message = Object
                        .values(xhr.responseJSON.errors)
                        .flat()
                        .join('\n');

                } else if (xhr.responseJSON?.message) {

                    message = xhr.responseJSON.message;
                }

                notify(
                    'error',
                    'Gagal Menyimpan Tindakan',
                    message
                );

                console.error(
                    '[Resume Ranap] Simpan tindakan:',
                    xhr.responseText || xhr
                );

            } finally {

                updateFormStatus();
            }
        }

        // ----------------------------------------------------------
        // HAPUS PROSEDUR
        // ----------------------------------------------------------
        async function hapusProsedurResume(id) {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return;
            }

            if (!id) {
                return;
            }

            const confirmed = await confirmAction(
                'Hapus Tindakan?',
                'Tindakan akan langsung dinonaktifkan dari database. Lanjutkan?',
                'Ya, Hapus'
            );

            if (!confirmed) {
                return;
            }

            try {

                await $.ajax({
                    url: `${prosedurUrl}/hapus/${encodeURIComponent(id)}`,
                    type: 'DELETE',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                // Ambil ulang data dari database.
                await loadProsedurResume();

                notify(
                    'success',
                    'Tindakan Dihapus',
                    'Tindakan berhasil dinonaktifkan.'
                );

            } catch (xhr) {

                notify(
                    'error',
                    'Gagal Menghapus Tindakan',
                    xhr.responseJSON?.message ||
                        'Tindakan gagal dihapus.'
                );

                console.error(
                    '[Resume Ranap] Hapus tindakan:',
                    xhr.responseText || xhr
                );
            }
        }

        // ==========================================================
        // EVENTS - DIAGNOSIS ICD-10
        // ==========================================================

        // TAMBAH DIAGNOSIS
        $btnTambahDiagnosis
            .off('click.resumeRanapDiagnosis')
            .on('click.resumeRanapDiagnosis', function () {

                tambahDiagnosisResume();
            });

        // REFRESH DIAGNOSIS
        $btnRefreshDiagnosis
            .off('click.resumeRanapDiagnosis')
            .on('click.resumeRanapDiagnosis', async function () {

                await loadDiagnosisResume();

                notify(
                    'success',
                    'Refresh Berhasil',
                    'Data diagnosis berhasil diperbarui dari database.'
                );
            });

        // ENTER UNTUK MENAMBAH DIAGNOSIS
        $diagnosisInput
            .off('keydown.resumeRanapDiagnosis')
            .on('keydown.resumeRanapDiagnosis', function (event) {

                if (
                    event.key === 'Enter' &&
                    !event.shiftKey
                ) {
                    event.preventDefault();

                    tambahDiagnosisResume();
                }
            });

        // HAPUS DIAGNOSIS
        $form
            .off('click.resumeRanapDiagnosis', '.btn-hapus-resume-diagnosis')
            .on(
                'click.resumeRanapDiagnosis',
                '.btn-hapus-resume-diagnosis',
                function () {

                    const id = $(this).data('id');

                    hapusDiagnosisResume(id);
                }
            );

        // JADIKAN DIAGNOSIS UTAMA
        $form
            .off('click.resumeRanapDiagnosis', '.btn-jadikan-diagnosis-utama')
            .on(
                'click.resumeRanapDiagnosis',
                '.btn-jadikan-diagnosis-utama',
                function () {

                    const id = $(this).data('id');

                    jadikanDiagnosisUtamaResume(id);
                }
            );

        // ==========================================================
        // EVENTS - TINDAKAN ICD-9-CM
        // ==========================================================

        // TAMBAH TINDAKAN
        $btnTambahProsedur
            .off('click.resumeRanapProsedur')
            .on('click.resumeRanapProsedur', function () {

                tambahProsedurResume();
            });

        // REFRESH TINDAKAN
        $btnRefreshProsedur
            .off('click.resumeRanapProsedur')
            .on('click.resumeRanapProsedur', async function () {

                await loadProsedurResume();

                notify(
                    'success',
                    'Refresh Berhasil',
                    'Data tindakan berhasil diperbarui dari database.'
                );
            });

        // ENTER UNTUK MENAMBAH TINDAKAN
        $prosedurInput
            .off('keydown.resumeRanapProsedur')
            .on('keydown.resumeRanapProsedur', function (event) {

                if (
                    event.key === 'Enter' &&
                    !event.shiftKey
                ) {
                    event.preventDefault();

                    tambahProsedurResume();
                }
            });

        // HAPUS TINDAKAN
        $form
            .off('click.resumeRanapProsedur', '.btn-hapus-resume-prosedur')
            .on(
                'click.resumeRanapProsedur',
                '.btn-hapus-resume-prosedur',
                function () {

                    const id = $(this).data('id');

                    hapusProsedurResume(id);
                }
            );

        // ======================================================
        // SUMBER KUNJUNGAN RESUME
        // ======================================================
        const $sourceAlert = $form.find('#resume_source_alert');
        const $sourceAlertTitle = $form.find('#resume_source_alert_title');
        const $sourceAlertMessage = $form.find('#resume_source_alert_message');

        const $poliSelectorWrapper = $form.find('#resume_poli_selector_wrapper');
        const $poliSelector = $form.find('#resume_kunjungan_poli');

        let selectedKunjunganPoli = null;
        let forceSourceOld = false;
        let isMutationBlocked = false;

        // ======================================================
        // PATIENT / FAMILY SIGNATURE
        // ======================================================

        const patientSignatureUrl =
            `${baseUrl}/ttd-pasien`;

        const patientSignatureCanvas = document.getElementById(
            'canvas_signature_resume_ranap_patient'
        );

        const patientSignatureCtx = patientSignatureCanvas
            ? patientSignatureCanvas.getContext('2d')
            : null;

        const patientSignatureName = document.getElementById(
            'resume_ranap_nama_pihak'
        );

        const patientSignatureSaved = document.getElementById(
            'resume_ranap_patient_signature_saved'
        );

        const patientSignatureEditor = document.getElementById(
            'resume_ranap_patient_signature_editor'
        );

        const patientSignatureImage = document.getElementById(
            'resume_ranap_patient_signature_image'
        );

        const patientSignatureSavedNameElement = document.getElementById(
            'resume_ranap_patient_signature_name'
        );

        const patientSignatureSavedAt = document.getElementById(
            'resume_ranap_patient_signature_saved_at'
        );

        const patientSignatureUpdateAction = document.getElementById(
            'resume_ranap_patient_signature_update_action'
        );

        const patientSignatureStatus = document.getElementById(
            'resume_ranap_patient_signature_status'
        );

        const btnClearPatientSignature = document.getElementById(
            'btn_clear_signature_resume_ranap_patient'
        );

        const btnSavePatientSignature = document.getElementById(
            'btn_save_signature_resume_ranap_patient'
        );

        const btnUpdatePatientSignature = document.getElementById(
            'btn_update_signature_resume_ranap_patient'
        );

        let patientSignatureDrawing = false;
        let patientSignatureHasInk = false;
        let patientSignatureExists = false;
        let patientSignatureSaving = false;

        let patientSignatureLastPoint = null;
        let patientSignatureSavedUrl = null;
        let patientSignatureSavedName = '';

        // ======================================================
        // PREPARE PATIENT SIGNATURE CANVAS
        // ======================================================

        let patientSignatureResizeObserver = null;

        function configurePatientSignatureContext() {

            if (!patientSignatureCtx) {
                return;
            }

            patientSignatureCtx.lineWidth = 2.5;
            patientSignatureCtx.lineCap = 'round';
            patientSignatureCtx.lineJoin = 'round';
            patientSignatureCtx.strokeStyle = '#111827';
        }

        function resizePatientSignatureCanvas() {

            if (!patientSignatureCanvas || !patientSignatureCtx) {
                return;
            }

            const rect = patientSignatureCanvas.getBoundingClientRect();

            if (!rect.width || !rect.height) {
                return;
            }

            const ratio = Math.max(
                window.devicePixelRatio || 1,
                1
            );

            const newWidth = Math.round(rect.width * ratio);
            const newHeight = Math.round(rect.height * ratio);

            // ==================================================
            // UKURAN CANVAS TIDAK BERUBAH
            // JANGAN RESET CANVAS
            // ==================================================

            if (
                patientSignatureCanvas.width === newWidth &&
                patientSignatureCanvas.height === newHeight
            ) {

                configurePatientSignatureContext();

                return;
            }

            // ==================================================
            // SIMPAN GAMBAR LAMA SEBELUM RESIZE
            // ==================================================

            let previousCanvas = null;

            if (
                patientSignatureCanvas.width > 0 &&
                patientSignatureCanvas.height > 0
            ) {

                previousCanvas = document.createElement('canvas');

                previousCanvas.width = patientSignatureCanvas.width;
                previousCanvas.height = patientSignatureCanvas.height;

                const previousCtx = previousCanvas.getContext('2d');

                previousCtx.drawImage(
                    patientSignatureCanvas,
                    0,
                    0
                );
            }

            const previousWidth = patientSignatureCanvas.width;
            const previousHeight = patientSignatureCanvas.height;

            // ==================================================
            // RESIZE CANVAS
            // ==================================================

            patientSignatureCanvas.width = newWidth;
            patientSignatureCanvas.height = newHeight;

            patientSignatureCtx.setTransform(
                ratio,
                0,
                0,
                ratio,
                0,
                0
            );

            configurePatientSignatureContext();

            // ==================================================
            // RESTORE DRAWING LAMA JIKA ADA
            // ==================================================

            if (previousCanvas) {

                patientSignatureCtx.drawImage(
                    previousCanvas,
                    0,
                    0,
                    previousWidth,
                    previousHeight,
                    0,
                    0,
                    rect.width,
                    rect.height
                );
            }

            console.log(
                '[Resume Ranap TTE] Canvas initialized:',
                {
                    cssWidth: rect.width,
                    cssHeight: rect.height,
                    canvasWidth: newWidth,
                    canvasHeight: newHeight,
                    ratio: ratio
                }
            );
        }


        // ======================================================
        // CLEAR PATIENT SIGNATURE CANVAS
        // ======================================================

        function clearPatientSignatureCanvas() {

            if (!patientSignatureCanvas || !patientSignatureCtx) {
                return;
            }

            const rect = patientSignatureCanvas.getBoundingClientRect();

            patientSignatureCtx.clearRect(
                0,
                0,
                rect.width,
                rect.height
            );

            patientSignatureHasInk = false;
            patientSignatureLastPoint = null;
            patientSignatureDrawing = false;
        }


        // ======================================================
        // INITIALIZE CANVAS
        // ======================================================

        function initializePatientSignatureCanvas() {

            if (!patientSignatureCanvas || !patientSignatureCtx) {
                return;
            }

            // Mencegah browser menginterpretasikan gesture canvas
            // sebagai scroll / zoom pada area tanda tangan.
            patientSignatureCanvas.style.touchAction = 'none';

            patientSignatureCanvas.style.userSelect = 'none';
            patientSignatureCanvas.style.webkitUserSelect = 'none';

            requestAnimationFrame(() => {

                requestAnimationFrame(() => {

                    resizePatientSignatureCanvas();

                });

            });

            // ==================================================
            // OBSERVE PERUBAHAN UKURAN CANVAS
            // ==================================================

            if (typeof ResizeObserver !== 'undefined') {

                patientSignatureResizeObserver =
                    new ResizeObserver(() => {

                        requestAnimationFrame(() => {

                            resizePatientSignatureCanvas();

                        });

                    });

                patientSignatureResizeObserver.observe(
                    patientSignatureCanvas
                );
            }

            // Fallback resize window
            window.addEventListener(
                'resize',
                function () {

                    requestAnimationFrame(() => {

                        resizePatientSignatureCanvas();

                    });

                }
            );
        }

        initializePatientSignatureCanvas();


        // ======================================================
        // DRAWING PATIENT SIGNATURE
        // ======================================================

        function getPatientSignaturePoint(event) {

            const rect = patientSignatureCanvas.getBoundingClientRect();

            return {
                x: event.clientX - rect.left,
                y: event.clientY - rect.top
            };
        }


        // ======================================================
        // START DRAWING
        // ======================================================

        function startPatientSignatureDrawing(event) {

            if (isFinal || patientSignatureSaving) {
                return;
            }

            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            event.preventDefault();

            patientSignatureDrawing = true;
            patientSignatureHasInk = true;

            patientSignatureLastPoint =
                getPatientSignaturePoint(event);

            // Pointer capture agar pointer tetap diterima
            // meskipun bergerak sedikit keluar area canvas.
            try {

                patientSignatureCanvas.setPointerCapture(
                    event.pointerId
                );

            } catch (error) {

                console.debug(
                    '[Resume Ranap TTE] Pointer capture tidak tersedia:',
                    error
                );
            }

            // Buat titik awal terlihat apabila user hanya tap
            patientSignatureCtx.beginPath();

            patientSignatureCtx.arc(
                patientSignatureLastPoint.x,
                patientSignatureLastPoint.y,
                1.25,
                0,
                Math.PI * 2
            );

            patientSignatureCtx.fillStyle = '#111827';
            patientSignatureCtx.fill();
        }


        // ======================================================
        // DRAW
        // ======================================================

        function drawPatientSignature(event) {

            if (
                !patientSignatureDrawing ||
                !patientSignatureLastPoint
            ) {
                return;
            }

            event.preventDefault();

            const point = getPatientSignaturePoint(event);

            patientSignatureCtx.beginPath();

            patientSignatureCtx.moveTo(
                patientSignatureLastPoint.x,
                patientSignatureLastPoint.y
            );

            patientSignatureCtx.lineTo(
                point.x,
                point.y
            );

            patientSignatureCtx.stroke();

            patientSignatureLastPoint = point;
        }


        // ======================================================
        // STOP DRAWING
        // ======================================================

        function stopPatientSignatureDrawing(event) {

            if (!patientSignatureDrawing) {
                return;
            }

            patientSignatureDrawing = false;
            patientSignatureLastPoint = null;

            if (
                event &&
                patientSignatureCanvas.hasPointerCapture?.(event.pointerId)
            ) {

                try {

                    patientSignatureCanvas.releasePointerCapture(
                        event.pointerId
                    );

                } catch (error) {

                    // Pointer sudah dilepas browser.
                }
            }
        }


        // ======================================================
        // PATIENT SIGNATURE EVENTS
        // ======================================================

        if (patientSignatureCanvas && patientSignatureCtx) {

            patientSignatureCanvas.addEventListener(
                'pointerdown',
                startPatientSignatureDrawing
            );

            patientSignatureCanvas.addEventListener(
                'pointermove',
                drawPatientSignature
            );

            patientSignatureCanvas.addEventListener(
                'pointerup',
                stopPatientSignatureDrawing
            );

            patientSignatureCanvas.addEventListener(
                'pointercancel',
                stopPatientSignatureDrawing
            );

            patientSignatureCanvas.addEventListener(
                'lostpointercapture',
                stopPatientSignatureDrawing
            );

        }

        // ======================================================
        // CROP PATIENT SIGNATURE
        // ======================================================
        function cropPatientSignatureCanvas(
            sourceCanvas,
            padding = 24
        ) {

            if (!sourceCanvas) {
                return null;
            }

            const ctx = sourceCanvas.getContext('2d');

            if (!ctx) {
                return null;
            }

            const width = sourceCanvas.width;
            const height = sourceCanvas.height;

            const imageData = ctx.getImageData(
                0,
                0,
                width,
                height
            );

            const pixels = imageData.data;

            let minX = width;
            let minY = height;
            let maxX = -1;
            let maxY = -1;

            /*
            * Canvas menggunakan background transparan.
            * Deteksi tinta berdasarkan alpha.
            */
            for (let y = 0; y < height; y++) {

                for (let x = 0; x < width; x++) {

                    const index = (y * width + x) * 4;

                    const alpha = pixels[index + 3];

                    if (alpha > 10) {

                        minX = Math.min(minX, x);
                        minY = Math.min(minY, y);

                        maxX = Math.max(maxX, x);
                        maxY = Math.max(maxY, y);
                    }
                }
            }

            if (maxX < minX || maxY < minY) {
                return null;
            }

            /*
            * Padding dalam pixel canvas,
            * bukan CSS pixel.
            */
            const ratio = Math.max(
                window.devicePixelRatio || 1,
                1
            );

            const extraPadding = Math.round(padding * ratio);

            const cropX = Math.max(
                0,
                minX - extraPadding
            );

            const cropY = Math.max(
                0,
                minY - extraPadding
            );

            const cropRight = Math.min(
                width,
                maxX + extraPadding + 1
            );

            const cropBottom = Math.min(
                height,
                maxY + extraPadding + 1
            );

            const cropWidth = cropRight - cropX;
            const cropHeight = cropBottom - cropY;

            const croppedCanvas = document.createElement('canvas');

            croppedCanvas.width = cropWidth;
            croppedCanvas.height = cropHeight;

            const croppedCtx = croppedCanvas.getContext('2d');

            croppedCtx.drawImage(
                sourceCanvas,
                cropX,
                cropY,
                cropWidth,
                cropHeight,
                0,
                0,
                cropWidth,
                cropHeight
            );

            return croppedCanvas.toDataURL('image/png');
        }

        // ======================================================
        // DISPLAY SAVED PATIENT SIGNATURE
        // ======================================================
        function setPatientSignatureSaved(data) {

            patientSignatureExists = Boolean(data);
            patientSignatureSavedUrl = data?.signature || null;
            patientSignatureSavedName = data?.nama_pihak || '';

            if (patientSignatureName) {
                patientSignatureName.value =
                    patientSignatureSavedName;
            }

            if (patientSignatureExists && patientSignatureSavedUrl) {

                patientSignatureImage.src =
                    patientSignatureSavedUrl;

                patientSignatureSavedNameElement.textContent =
                    patientSignatureSavedName || '-';

                patientSignatureSavedAt.textContent =
                    data.updated_at
                        ? `Diperbarui: ${data.updated_at}`
                        : '';

                patientSignatureSaved.classList.remove('d-none');

                patientSignatureEditor.classList.add('d-none');

                patientSignatureUpdateAction.classList.toggle(
                    'd-none',
                    isFinal
                );

            } else {

                patientSignatureSaved.classList.add('d-none');

                patientSignatureEditor.classList.remove('d-none');

                patientSignatureUpdateAction.classList.add('d-none');
            }

            updatePatientSignatureStatus();
        }

        function updatePatientSignatureStatus() {

            if (!patientSignatureStatus) {
                return;
            }

            // ======================================================
            // STATUS FINAL
            // ======================================================

            if (isFinal) {

                patientSignatureStatus.className =
                    'resume-ranap-patient-signature-status alert alert-success';

                patientSignatureStatus.innerHTML = `
                    <i class="ph-duotone ph-lock-key me-1"></i>
                    Resume Medis telah difinalisasi. Tanda tangan terkunci.
                `;

                patientSignatureStatus.classList.remove('d-none');

                patientSignatureEditor?.classList.add('d-none');
                patientSignatureUpdateAction?.classList.add('d-none');

                return;
            }

            // ======================================================
            // STATUS BELUM FINAL
            // ======================================================

            if (patientSignatureExists) {

                // TTE sudah tersimpan
                patientSignatureStatus.className =
                    'resume-ranap-patient-signature-status alert alert-success';

                patientSignatureStatus.innerHTML = `
                    <i class="ph-duotone ph-check-circle me-1"></i>
                    Tanda tangan pasien/keluarga telah tersimpan.
                `;

                // Tampilkan signature yang tersimpan
                patientSignatureSaved?.classList.remove('d-none');

                // Canvas tetap disembunyikan sampai user memilih Perbarui TTE
                patientSignatureEditor?.classList.add('d-none');

                // Tombol perbarui TTE ditampilkan
                patientSignatureUpdateAction?.classList.remove('d-none');

            } else {

                // ==================================================
                // TTE BELUM TERSEDIA
                // ==================================================

                patientSignatureStatus.className =
                    'resume-ranap-patient-signature-status alert alert-warning';

                patientSignatureStatus.innerHTML = `
                    <i class="ph-duotone ph-info me-1"></i>
                    Resume Medis Rawat Inap memerlukan Tanda tangan Pasien/Keluarga.
                `;

                // Pastikan panel signature tersimpan disembunyikan
                patientSignatureSaved?.classList.add('d-none');

                // INI BAGIAN PENTING:
                // Canvas harus dikembalikan setelah Batal Final
                patientSignatureEditor?.classList.remove('d-none');

                patientSignatureUpdateAction?.classList.add('d-none');

                // Pastikan canvas memiliki ukuran yang benar
                requestAnimationFrame(() => {
                    resizePatientSignatureCanvas();
                });
            }

            patientSignatureStatus.classList.remove('d-none');
        }

        // ======================================================
        // LOAD SAVED PATIENT SIGNATURE
        // ======================================================
        async function loadPatientSignature() {

            try {

                const response = await $.ajax({
                    url: patientSignatureUrl,
                    type: 'GET',
                    dataType: 'json'
                });

                if (response.success && response.exists) {

                    setPatientSignatureSaved(
                        response.data
                    );

                } else {

                    setPatientSignatureSaved(null);
                }

            } catch (xhr) {

                console.error(
                    '[Resume Ranap Patient Signature] Gagal memuat TTE:',
                    xhr.responseText || xhr
                );

                notify(
                    'error',
                    'Gagal Memuat TTE Pasien',
                    xhr.responseJSON?.message ||
                        'Tanda tangan pasien/keluarga tidak dapat dimuat.'
                );
            }
        }

        // ======================================================
        // SAVE / UPDATE PATIENT SIGNATURE
        // ======================================================
        async function savePatientSignature() {
            const namaPihakTTE = ($('#resume_ranap_nama_pihak').val() || '').trim();

            // =========================================
            // VALIDASI NAMA PASIEN / KELUARG
            // =========================================
            if (!namaPihakTTE) {
                notify(
                    'error',
                    'Validasi TTE',
                    'Nama Pasien atau Keluarga wajib diisi sebelum menyimpan TTE.'
                );

                // $('#patient_signature_name').focus();
                return;
            }

            // =========================================
            // VALIDASI TTE
            // =========================================
            if (!patientSignatureHasInk) {
                notify(
                    'error',
                    'Validasi TTE',
                    'Tanda tangan wajib dibuat terlebih dahulu.'
                );
                return;
            }

            // =========================================
            // VALIDASI STATUS FINALISASI
            // =========================================
            if (isFinal) {
                notify(
                    'warning',
                    'Resume Medis',
                    'Resume medis sudah difinalisasi. Batalkan finalisasi terlebih dahulu.'
                );
                return;
            }

            if (patientSignatureSaving || isSaving || isLoading) {
                return;
            }

            if (isFinal) {

                notify(
                    'warning',
                    'Resume sudah final',
                    'Batalkan finalisasi terlebih dahulu untuk memperbarui tanda tangan.'
                );

                return;
            }

            if (patientSignatureSaving || isSaving || isLoading) {
                return;
            }

            // =========================================
            // BATALKAN AUTO SAVE RESUME
            // =========================================
            clearTimeout(saveTimer);

            const namaPihak = (
                patientSignatureName?.value || ''
            ).trim();

            if (!namaPihak) {

                notify(
                    'warning',
                    'Nama belum diisi',
                    'Silakan isi nama pasien atau keluarga yang menandatangani.'
                );

                patientSignatureName?.focus();

                return;
            }

            if (!patientSignatureHasInk) {

                notify(
                    'warning',
                    'Tanda tangan kosong',
                    'Silakan bubuhkan tanda tangan terlebih dahulu.'
                );

                return;
            }

            const signature = cropPatientSignatureCanvas(
                patientSignatureCanvas
            );

            if (!signature) {

                notify(
                    'warning',
                    'Tanda tangan tidak ditemukan',
                    'Silakan ulangi tanda tangan pada area yang tersedia.'
                );

                return;
            }

            patientSignatureSaving = true;

            btnSavePatientSignature.disabled = true;
            btnClearPatientSignature.disabled = true;

            btnSavePatientSignature.innerHTML = `
                <span class="spinner-border spinner-border-sm me-1"></span>
                Menyimpan TTE...
            `;

            try {

                const response = await $.ajax({
                    url: patientSignatureUrl,
                    type: 'POST',
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    data: {
                        nama_pihak: namaPihak,
                        signature: signature
                    }
                });

                clearPatientSignatureCanvas();

                await loadPatientSignature();

                notify(
                    'success',
                    'TTE Berhasil Disimpan',
                    response.message ||
                        'Tanda tangan pasien/keluarga berhasil disimpan.'
                );

            } catch (xhr) {

                let message =
                    'Tanda tangan pasien/keluarga gagal disimpan.';

                if (xhr.responseJSON?.errors) {

                    message = Object
                        .values(xhr.responseJSON.errors)
                        .flat()
                        .join('\n');

                } else if (xhr.responseJSON?.message) {

                    message = xhr.responseJSON.message;
                }

                notify(
                    'error',
                    'Gagal Menyimpan TTE',
                    message
                );

                console.error(
                    '[Resume Ranap Patient Signature] Error:',
                    xhr.responseText || xhr
                );

            } finally {

                patientSignatureSaving = false;

                btnSavePatientSignature.disabled = isFinal;
                btnClearPatientSignature.disabled = isFinal;

                btnSavePatientSignature.innerHTML = `
                    <i class="ph-duotone ph-floppy-disk me-1"></i>
                    <span>
                        ${patientSignatureExists
                            ? 'Simpan Perubahan TTE'
                            : 'Simpan Tanda Tangan'}
                    </span>
                `;

                updatePatientSignatureStatus();
            }
        }

        // ======================================================
        // EDIT / UPDATE SIGNATURE
        // ======================================================
        function editPatientSignature() {

            if (isFinal) {
                return;
            }

            patientSignatureSaved.classList.add('d-none');
            patientSignatureUpdateAction.classList.add('d-none');

            patientSignatureEditor.classList.remove('d-none');

            requestAnimationFrame(() => {

                resizePatientSignatureCanvas();

                clearPatientSignatureCanvas();

            });

            btnSavePatientSignature.innerHTML = `
                <i class="ph-duotone ph-floppy-disk me-1"></i>
                <span>Simpan Perubahan TTE</span>
            `;
        }

        // ======================================================
        // PATIENT SIGNATURE EVENTS
        // ======================================================
        btnClearPatientSignature?.addEventListener(
            'click',
            function () {

                if (isFinal || patientSignatureSaving) {
                    return;
                }

                clearPatientSignatureCanvas();
            }
        );

        btnSavePatientSignature?.addEventListener(
            'click',
            savePatientSignature
        );

        btnUpdatePatientSignature?.addEventListener(
            'click',
            editPatientSignature
        );

        // ======================================================
        // STATE
        // ======================================================

        let isLoading = false;
        let isSaving = false;
        let isFinal = false;
        let hasResume = false;
        let isDeleted = false;

        let saveTimer = null;
        let pendingAutoSave = false;

        let finalMeta = {
            oleh_nama: '',
            tgl_difinal: ''
        };

        // ======================================================
        // FINAL META
        // ======================================================

        function setFinalMeta(response = {}) {

            finalMeta = {
                oleh_nama: response.oleh_nama ?? '',
                tgl_difinal:
                    response.tgl_difinal_text ??
                    response.tgl_difinal ??
                    ''
            };
        }

        // ======================================================
        // UPDATE TAB FINAL STATUS
        // ======================================================

        function updateTabFinalStatus() {

            if (!$tabResume.length) return;

            if (isLoading) {

                $tabBadge
                    .removeClass(
                        'bg-success bg-danger bg-warning text-dark'
                    )
                    .addClass('bg-dark-subtle text-body-secondary')
                    .html('<i class="ri-loader-line ri-spin"></i>');

                $tabResume.attr(
                    'title',
                    'Memuat status Resume Medis...'
                );

                return;
            }

            if (isFinal) {

                $tabBadge
                    .removeClass(
                        'bg-danger bg-warning text-dark bg-dark-subtle text-body-secondary'
                    )
                    .addClass('bg-success')
                    .text('Sudah Final');

                const detail = [];

                if (finalMeta.oleh_nama) {
                    detail.push(`Difinalkan oleh ${finalMeta.oleh_nama}`);
                }

                if (finalMeta.tgl_difinal) {
                    detail.push(finalMeta.tgl_difinal);
                }

                $tabResume.attr(
                    'title',
                    detail.join(' · ') || 'Resume Medis sudah difinalisasi'
                );

            } else {

                $tabBadge
                    .removeClass(
                        'bg-success bg-warning text-dark bg-dark-subtle text-body-secondary'
                    )
                    .addClass('bg-danger')
                    .text('Belum Final');

                $tabResume.attr(
                    'title',
                    'Resume Medis belum difinalisasi'
                );
            }
        }

        // ======================================================
        // UPDATE INFORMASI FINAL
        // ======================================================

        function updateInfoFinalResume() {

            if (isLoading) {
                $infoFinal.addClass('d-none');
                return;
            }

            if (isFinal) {

                $infoFinalOleh.text(
                    finalMeta.oleh_nama || 'Petugas tidak diketahui'
                );

                $infoFinalTanggal.text(
                    finalMeta.tgl_difinal || '-'
                );

                $infoFinal.removeClass('d-none');

            } else {

                $infoFinal.addClass('d-none');

                $infoFinalOleh.text('');
                $infoFinalTanggal.text('');
            }
        }

        // ======================================================
        // NOTIFICATION
        // ======================================================

        function notify(type, title, message) {

            if (typeof iziToast !== 'undefined' && iziToast[type]) {

                iziToast[type]({
                    title: title,
                    message: message,
                    position: 'topRight',
                    timeout: 3500
                });

                return;
            }

            console[type === 'error' ? 'error' : 'log'](
                `${title}: ${message}`
            );
        }

        // ======================================================
        // CONFIRMATION
        // ======================================================

        async function confirmAction(title, message, confirmText) {

            if (typeof Swal !== 'undefined') {

                const result = await Swal.fire({
                    title: title,
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                });

                return result.isConfirmed;
            }

            return window.confirm(message);
        }

        // ======================================================
        // UPDATE FORM STATUS
        // ======================================================
        function updateFormStatus() {

            $fieldset.prop(
                'disabled',
                isLoading || isSaving || isFinal
            );

            $poliSelector.prop(
                'disabled',
                isLoading || isSaving || isFinal
            );

            if (isLoading) {

                $badge
                    .removeClass(
                        'bg-success bg-danger bg-warning text-dark'
                    )
                    .addClass('bg-dark-subtle text-body-secondary')
                    .html('<i class="ri-loader-line ri-spin"></i>');

            } else if (isFinal) {

                $badge
                    .removeClass(
                        'bg-danger bg-warning text-dark bg-dark-subtle text-body-secondary'
                    )
                    .addClass('bg-success')
                    .text('Sudah Final');

                $btnFinal.addClass('d-none');
                $btnBatalFinal.removeClass('d-none');

            } else {

                $badge
                    .removeClass(
                        'bg-success bg-warning text-dark bg-dark-subtle text-body-secondary'
                    )
                    .addClass('bg-danger')
                    .text('Belum Final');

                $btnFinal.removeClass('d-none');
                $btnBatalFinal.addClass('d-none');
            }

            updateTabFinalStatus();
            updateInfoFinalResume();

            const busy = isLoading || isSaving;

            $btnFinal.prop(
                'disabled',
                busy || isMutationBlocked
            );

            $btnBatalFinal.prop(
                'disabled',
                busy || isMutationBlocked
            );

            $btnHapus.toggleClass(
                'd-none',
                !hasResume || isDeleted
            );

            $btnHapus.prop(
                'disabled',
                busy || isMutationBlocked || isDeleted
            );

            $btnPrint.prop(
                'disabled',
                busy || isMutationBlocked
            );

            // ======================================================
            // PATIENT SIGNATURE STATUS
            // ======================================================
            if (btnSavePatientSignature) {
                btnSavePatientSignature.disabled =
                    isFinal || isMutationBlocked || patientSignatureSaving;
            }

            if (btnClearPatientSignature) {
                btnClearPatientSignature.disabled =
                    isFinal || isMutationBlocked || patientSignatureSaving;
            }

            if (btnUpdatePatientSignature) {
                btnUpdatePatientSignature.disabled =
                    isFinal || isMutationBlocked || patientSignatureSaving;
            }

            if (patientSignatureName) {
                patientSignatureName.disabled =
                    isFinal || isMutationBlocked || patientSignatureSaving;
            }

            updatePatientSignatureStatus();

            // ======================================================
            // STATUS TOMBOL DIAGNOSIS DAN PROSEDUR
            // ======================================================

            const isLocked =
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked;

            $btnTambahDiagnosis.prop('disabled', isLocked);
            $btnRefreshDiagnosis.prop('disabled', isLoading);

            $diagnosisInput.prop('disabled', isLocked);
            $diagnosisUtama.prop('disabled', isLocked);

            $btnTambahProsedur.prop('disabled', isLocked);
            $btnRefreshProsedur.prop('disabled', isLoading);

            $prosedurInput.prop('disabled', isLocked);

            $form.find(
                '.btn-hapus-resume-diagnosis, .btn-hapus-resume-prosedur'
            ).prop('disabled', isLocked);
        }

        function getFormData() {

            const data = {};

            $fieldset.find('[name]').each(function () {

                const field = this;
                const name = field.name;
                const type = (field.type || '').toLowerCase();

                // ======================================================
                // RADIO GROUP
                // ======================================================

                if (type === 'radio') {

                    if (!(name in data)) {
                        data[name] = null;
                    }

                    if (field.checked) {
                        data[name] = field.value;
                    }

                    return;
                }

                // ======================================================
                // CHECKBOX GROUP
                // ======================================================

                if (type === 'checkbox') {

                    // Inisialisasi hanya sekali untuk satu group
                    if (!(name in data)) {
                        data[name] = null;
                    }

                    // Checkbox terpilih menjadi nilai group
                    if (field.checked) {
                        data[name] = field.value;
                    }

                    return;
                }

                // ======================================================
                // TEXT / SELECT / INPUT LAINNYA
                // ======================================================

                const value = $(field).val();

                data[name] = value === '' ? null : value;
            });

            return data;
        }

        // ======================================================
        // SET FIELD VALUE
        // ======================================================

        function setFieldValue(section, name, value = null) {

            const $fields = section.find(`[name="${name}"]`);

            if (!$fields.length) return;

            const type = ($fields.first().attr('type') || '').toLowerCase();

            if (type === 'radio') {

                $fields.each(function () {
                    this.checked =
                        value !== null &&
                        String(this.value) === String(value);
                });

                return;
            }

            if (type === 'checkbox') {

                $fields.each(function () {
                    this.checked =
                        value !== null &&
                        String(this.value) === String(value);
                });

                return;
            }

            $fields.val(value ?? '');
        }

        // ======================================================
        // TAMPILKAN INFORMASI SUMBER DATA
        // ======================================================
        function renderResumeSource(meta = {}) {

            $sourceAlert.addClass('d-none');
            $poliSelectorWrapper.addClass('d-none');

            // --------------------------------------------------
            // NEONATUS
            // --------------------------------------------------

            if (meta.is_neonatal) {

                $sourceAlert
                    .removeClass('d-none alert-info alert-warning alert-danger')
                    .addClass('alert-info');

                $sourceAlertTitle.text('Resume Rawat Inap Bayi Baru Lahir');

                if (meta.is_nicu) {
                    $sourceAlertMessage.text(
                        'Pasien berada di NICU. Seluruh data sumber neonatus diambil dari kunjungan NICU.'
                    );
                } else if (meta.is_kebidanan) {
                    $sourceAlertMessage.text(
                        'Pasien telah dimutasi ke Kebidanan. RPS, RPD, pemeriksaan fisik neonatus, APGAR, dan tata laksana terapi diambil dari kunjungan NICU sebelumnya. Data lainnya mengikuti kunjungan Kebidanan.'
                    );
                }

                return;
            }

            // --------------------------------------------------
            // SUMBER DATA POLI / IGD
            // --------------------------------------------------

            const sumber = [
                meta.sumber_ruangan || 'Ruangan tidak diketahui',
                meta.sumber_tanggal || 'Tanggal tidak tersedia',
                `DPJP: ${meta.sumber_dpjp || 'DPJP tidak tersedia'}`
            ];

            $sourceAlert
                .removeClass('d-none alert-warning alert-danger alert-info')
                .addClass('alert-info');

            $sourceAlertTitle.text('Informasi Sumber Data Resume');

            $sourceAlertMessage.text(
                `Data Resume Medis Rawat Inap diambil berdasarkan kunjungan sebelumnya: ${sumber.join(' | ')}. Informasi ini digunakan sebagai acuan sumber pengambilan data Resume.`
            );

            // --------------------------------------------------
            // PILIHAN KUNJUNGAN POLI
            // --------------------------------------------------

            if (meta.show_selector_poli && Array.isArray(meta.pilihan_kunjungan_poli)) {

                $poliSelectorWrapper.removeClass('d-none');

                $poliSelector.empty();

                meta.pilihan_kunjungan_poli.forEach(item => {

                    const label = [
                        item.ruangan || 'Poli',
                        item.tanggal || '',
                        item.nomor || ''
                    ].filter(Boolean).join(' - ');

                    $poliSelector.append(
                        $('<option>', {
                            value: item.nomor,
                            text: label
                        })
                    );
                });

                selectedKunjunganPoli = String(meta.kunjungan_poli || '');

                $poliSelector.val(selectedKunjunganPoli);
            }
        }

        // ======================================================
        // LOAD DATA
        // ======================================================
        async function getData(kunjunganPoli = null) {

            if (isLoading) return;

            isLoading = true;
            updateFormStatus();

            try {

                const requestUrl = kunjunganPoli
                    ? `${baseUrl}?kunjungan_poli=${encodeURIComponent(kunjunganPoli)}`
                    : baseUrl;

                const response = await $.ajax({
                    url: requestUrl,
                    type: 'GET',
                    dataType: 'json'
                });

                const data = response.data || {};
                const old = response.old || {};
                const ref = response.ref || {};
                const meta = response.meta || {};

                hasResume = Boolean(data.id);
                isDeleted = false;

                if (meta.kunjungan_poli) {
                    selectedKunjunganPoli = String(meta.kunjungan_poli);
                }

                renderResumeSource(meta);

                // ======================================================
                // PRIORITAS DATA SUMBER RESUME
                // ======================================================

                const sourceFields = [
                    'indikasi',
                    'rps',
                    'rpd',
                    'pemeriksaan_fisik',
                    'terapi'
                ];

                const fieldData = (name) => {

                    /*
                    |--------------------------------------------------------------------------
                    | INDIKASI RAWAT INAP
                    |--------------------------------------------------------------------------
                    |
                    | Selalu gunakan response.old.indikasi dari Controller.
                    |
                    | Controller sudah menentukan sumber indikasi:
                    | 1. Perencanaan Rawat Inap jika tersedia.
                    | 2. Triage sebagai fallback jika perencanaan belum tersedia.
                    |
                    | Jangan menggunakan data.indikasi dari Resume lama karena
                    | nilainya bisa tidak sesuai dengan sumber Poli / IGD terbaru.
                    |
                    */

                    if (name === 'indikasi') {
                        return getValue(old.indikasi, '');
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | DATA SUMBER LAINNYA
                    |--------------------------------------------------------------------------
                    |
                    | Ketika sumber Poli diganti, ambil data terbaru dari response.old.
                    |
                    */

                    if (forceSourceOld && sourceFields.includes(name)) {
                        return getValue(old[name], '');
                    }

                    return getFirstDefined(
                        data[name],
                        old[name],
                        ''
                    );
                };

                // ==================================================
                // TEXT FIELDS
                // ==================================================

                const fields = [
                    'indikasi',
                    'rps',
                    'rpd',
                    'rpm',
                    'ra',
                    'pemeriksaan_fisik',
                    'diagnosa_utama',
                    'diagnosa_sekunder',
                    'diagnosa_dokter_icd10',
                    'diagnosa_perawat',
                    'diagnosa_dokter_icd9',
                    'terapi',
                    'kondisi_keluar',
                    'cara_keluar',
                    'ku_td_up',
                    'ku_td_down',
                    'ku_nafas',
                    'ku_sn',
                    'ku_nadi',
                    'ku_suhu',
                    'edukasi'
                ];

                fields.forEach(name => {
                    setFieldValue($form, name, fieldData(name));
                });

                // ==================================================
                // LAYANAN LANJUTAN
                // Default Poliklinik RS (value: 1) jika belum tersimpan
                // ==================================================

                const layananLanjutan = getFirstDefined(
                    data.layanan_lanjutan,
                    old.layanan_lanjutan,
                    1
                );

                setFieldValue(
                    $form,
                    'layanan_lanjutan',
                    layananLanjutan
                );

                // ==================================================
                // TINGKAT KESADARAN REFERENCE
                // ==================================================

                const $selectKesadaran = $form.find('[name="ku_tk"]');

                if ($selectKesadaran.length) {

                    $selectKesadaran.empty().append(
                        $('<option>', {
                            value: '',
                            text: 'Pilih Tingkat Kesadaran'
                        })
                    );

                    const tingkatKesadaran = Array.isArray(ref.tingkat_kesadaran)
                        ? ref.tingkat_kesadaran
                        : [];

                    tingkatKesadaran.forEach(item => {

                        $selectKesadaran.append(
                            $('<option>', {
                                value: item.ID,
                                text: item.DESKRIPSI
                            })
                        );
                    });
                }

                setFieldValue(
                    $form,
                    'ku_tk',
                    fieldData('ku_tk')
                );

                // Perubahan sumber hanya berlaku untuk satu kali pemuatan.
                forceSourceOld = false;

                // ==================================================
                // STATUS FINAL
                // ==================================================
                isFinal = Number(data.status_final ?? 0) === 1;
                setFinalMeta(response);

                // ==================================================
                // LOAD DIAGNOSIS ICD-10 DAN PROSEDUR ICD-9-CM
                // ==================================================
                await Promise.all([
                    loadDiagnosisResume(),
                    loadProsedurResume()
                ]);

                updateFormStatus();

            } catch (xhr) {

                console.error(
                    '[Resume Ranap] Gagal mengambil data:',
                    xhr.responseText || xhr
                );

                const errorMessage = xhr.responseJSON?.message || 'Gagal mengambil data Resume Medis.';

                forceSourceOld = false;

                if (
                    xhr.status === 409 &&
                    xhr.responseJSON?.code === 'NEONATAL_MUTATED_TO_KEBIDANAN'
                ) {

                    isMutationBlocked = true;

                    const detail = xhr.responseJSON?.detail_kunjungan || {};

                    const detailText = [
                        detail.ruangan || 'Kebidanan',
                        detail.tanggal || '',
                        `DPJP: ${detail.dpjp || 'DPJP tidak tersedia'}`
                    ].filter(Boolean).join(' | ');

                    $sourceAlert
                        .removeClass('d-none alert-info alert-danger')
                        .addClass('alert-warning');

                    $sourceAlertTitle.text('Resume Rawat Inap Tidak Dapat Diisi dari NICU');

                    $sourceAlertMessage.text(
                        `${errorMessage} Kunjungan mutasi: ${detailText}. Silakan buka kunjungan Kebidanan untuk melakukan pengisian Resume Rawat Inap.`
                    );

                    notify(
                        'warning',
                        'Pasien Telah Dimutasi',
                        errorMessage
                    );

                    updateFormStatus();

                } else {

                    notify(
                        'error',
                        'Gagal Memuat',
                        errorMessage
                    );
                }

            } finally {

                isLoading = false;
                updateFormStatus();
            }
        }

        // ======================================================
        // SAVE DATA
        // ======================================================

        async function simpanData(finalisasi = false) {

            if (isLoading || isSaving || isFinal || isMutationBlocked) {
                return false;
            }

            isSaving = true;
            updateFormStatus();

            const payload = {
                ...getFormData(),

                NOKUNJ: visitNumber,

                // Kunjungan sumber Poli / IGD.
                // Bukan kunjungan Rawat Inap.
                // kunjungan_poli: selectedKunjunganPoli || null,

                finalisasi: finalisasi ? 1 : 0
            };

            // ======================================================
            // SNAPSHOT RPM DAN RA UNTUK RESUME_RAWAT_INAP
            // ======================================================

            // Data detail RPM dan RA tetap dikelola melalui endpoint
            // AddOnPengkajianController.
            //
            // Namun, ringkasannya juga harus disimpan ke tabel
            // simrspku_klaim.resume_rawat_inap untuk kebutuhan cetak PDF.

            // RPM: gabungkan nama obat menjadi teks per baris.
            // Paracetamol
            // Amoxicillin
            // Omeprazole
            payload.rpm = (Array.isArray(rpmRows) ? rpmRows : [])
                .map(item => String(item.OBAT || '').trim())
                .filter(Boolean)
                .filter((value, index, array) => array.indexOf(value) === index)
                .join('\n');

            // RA: gabungkan jenis alergi dan deskripsi.
            // Makanan: Udang
            // Obat: Amoxicillin
            // Lainnya: Debu
            payload.ra = (Array.isArray(raRows) ? raRows : [])
                .map(item => {
                    const jenis = String(item.JENIS_ALERGI || '').trim();
                    const deskripsi = String(item.DESKRIPSI || '').trim();

                    if (!deskripsi) {
                        return '';
                    }

                    return jenis
                        ? `${jenis}: ${deskripsi}`
                        : deskripsi;
                })
                .filter(Boolean)
                .join('\n');

            // Jangan ikut menyimpan input sementara autocomplete.
            delete payload.rpo_nama_obat;
            delete payload.ra_jenis;
            delete payload.ra_deskripsi;

            // Diagnosis dan prosedur hanya dikirim ketika finalisasi.
            // if (finalisasi) {

            //     payload.diagnosis_items = JSON.stringify(
            //         diagnosisRows.map(item => ({

            //             ID: item.ID,

            //             DIAGNOSA: item.DIAGNOSA || '',

            //             UTAMA: String(item.UTAMA || '').toUpperCase() === 'UTAMA'
            //                 ? 1
            //                 : 0,

            //             is_new: Boolean(item.is_new)
            //         }))
            //     );

            //     payload.prosedur_items = JSON.stringify(
            //         prosedurRows.map(item => ({

            //             ID: item.ID,

            //             TINDAKAN: item.TINDAKAN || '',

            //             is_new: Boolean(item.is_new)
            //         }))
            //     );
            // }

            try {

                const response = await $.ajax({
                    url: `${baseUrl}/simpan`,
                    type: 'POST',
                    data: payload,
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    dataType: 'json'
                });

                // =========================================
                // UPDATE STATUS RESUME SETELAH BERHASIL SIMPAN
                // =========================================
                hasResume = true;
                isDeleted = false;

                isFinal = Number(
                    response.data?.status_final ?? (finalisasi ? 1 : 0)
                ) === 1;

                setFinalMeta(response.data || {});

                // Perbarui visibilitas tombol
                updateFormStatus();

                if (finalisasi) {

                    notify(
                        'success',
                        'Finalisasi Berhasil',
                        'Resume Medis berhasil difinalisasi.'
                    );

                } else if (!isFinal) {

                    notify(
                        'success',
                        'Berhasil',
                        'Data Resume Medis berhasil disimpan.'
                    );
                }

                updateFormStatus();

                return true;

            } catch (xhr) {

                let message = 'Data Resume Medis gagal disimpan.';

                if (xhr.status === 422 && xhr.responseJSON?.errors) {

                    message = Object
                        .values(xhr.responseJSON.errors)
                        .flat()
                        .join('\n');

                } else if (xhr.responseJSON?.message) {

                    message = xhr.responseJSON.message;
                }

                notify(
                    'error',
                    'Gagal Menyimpan',
                    message
                );

                console.error(
                    '[Resume Ranap] Error simpan:',
                    xhr.responseText || xhr
                );

                return false;

            } finally {

                isSaving = false;
                updateFormStatus();
            }
        }

        // ======================================================
        // BATAL FINAL
        // ======================================================
        async function batalFinal() {

            const alasan = ($alasanBatalFinal.val() || '').trim();

            if (!alasan) {
                notify(
                    'warning',
                    'Alasan Wajib Diisi',
                    'Silakan masukkan alasan Batal Final.'
                );

                $alasanBatalFinal.trigger('focus');
                return;
            }

            if (alasan.length < 3) {
                notify(
                    'warning',
                    'Alasan Tidak Valid',
                    'Alasan Batal Final minimal 3 karakter.'
                );

                $alasanBatalFinal.trigger('focus');
                return;
            }

            if (isLoading || isSaving || !isFinal) {
                return;
            }

            isSaving = true;
            updateFormStatus();

            $btnKonfirmasiBatalFinal.prop('disabled', true);

            try {

                const response = await $.ajax({
                    url: `${baseUrl}/batal`,
                    type: 'POST',
                    data: {
                        alasan_batal_final: alasan
                    },
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    dataType: 'json'
                });

                isFinal = false;

                finalMeta = {
                    oleh_nama: '',
                    tgl_difinal: ''
                };

                modalBatalFinal.hide();

                updateFormStatus();

                notify(
                    'success',
                    'Berhasil',
                    response.message || 'Finalisasi Resume Medis berhasil dibatalkan.'
                );

            } catch (xhr) {

                notify(
                    'error',
                    'Gagal',
                    xhr.responseJSON?.message ||
                    'Gagal membatalkan finalisasi Resume Medis.'
                );

                console.error(
                    '[Resume Ranap] Error batal final:',
                    xhr.responseText || xhr
                );

            } finally {

                isSaving = false;
                $btnKonfirmasiBatalFinal.prop('disabled', false);
                updateFormStatus();
            }
        }

        async function hapusResume() {

            const alasan = ($alasanHapus.val() || '').trim();

            if (!alasan) {
                notify(
                    'warning',
                    'Alasan Wajib Diisi',
                    'Silakan masukkan alasan penghapusan Resume Medis.'
                );

                $alasanHapus.trigger('focus');
                return;
            }

            if (alasan.length < 3) {
                notify(
                    'warning',
                    'Alasan Tidak Valid',
                    'Alasan penghapusan minimal 3 karakter.'
                );

                $alasanHapus.trigger('focus');
                return;
            }

            if (isLoading || isSaving || !hasResume || isDeleted) {
                return;
            }

            clearTimeout(saveTimer);
            saveTimer = null;

            isSaving = true;
            updateFormStatus();

            $btnKonfirmasiHapus.prop('disabled', true);

            try {

                const response = await $.ajax({
                    url: `${baseUrl}/hapus`,
                    type: 'POST',
                    data: {
                        alasan_hapus: alasan
                    },
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    dataType: 'json'
                });

                // =========================================
                // RESET STATUS RESUME
                // =========================================

                hasResume = false;
                isDeleted = true;
                isFinal = false;

                finalMeta = {
                    oleh_nama: '',
                    tgl_difinal: ''
                };

                forceSourceOld = false;

                // Tutup modal penghapusan
                modalHapus?.hide();

                // =========================================
                // MUAT ULANG DATA DEFAULT
                // =========================================

                await getData();

                notify(
                    'success',
                    'Resume Berhasil Dihapus',
                    response.message ||
                        'Resume Medis berhasil dihapus. Data default berhasil dimuat kembali.'
                );

            } catch (xhr) {

                notify(
                    'error',
                    'Gagal Menghapus',
                    xhr.responseJSON?.message ||
                        'Gagal menghapus Resume Medis.'
                );

                console.error(
                    '[Resume Ranap] Error hapus resume:',
                    xhr.responseText || xhr
                );

            } finally {

                isSaving = false;

                $btnKonfirmasiHapus.prop('disabled', false);

                updateFormStatus();
            }
        }

        // ======================================================
        // AUTO SAVE — DEBOUNCE + FOCUS CONTROL
        // ======================================================

        const AUTO_SAVE_DELAY = 1500;

        /**
         * Memeriksa apakah masih ada input yang sedang fokus
         * di dalam formulir Resume Rawat Inap.
         */
        function isResumeInputFocused() {

            const activeElement = document.activeElement;

            if (!activeElement || !$form[0].contains(activeElement)) {
                return false;
            }

            return $(activeElement).is(
                '#resume_fields input, ' +
                '#resume_fields textarea, ' +
                '#resume_fields select, ' +
                '#resume_fields [contenteditable="true"]'
            );
        }


        /**
        * Menjadwalkan autosave.
        *
        * Jika masih ada input yang fokus,
        * penyimpanan ditunda sampai pengguna meninggalkan input.
        */
        function scheduleAutoSave() {

            if (
                isLoading ||
                isSaving ||
                isFinal ||
                isMutationBlocked
            ) {
                return;
            }

            pendingAutoSave = true;

            clearTimeout(saveTimer);
            saveTimer = null;

            // Jangan autosave selama masih ada input yang fokus.
            if (isResumeInputFocused()) {
                return;
            }

            saveTimer = setTimeout(async function () {

                saveTimer = null;

                if (
                    isLoading ||
                    isSaving ||
                    isFinal ||
                    isMutationBlocked ||
                    !pendingAutoSave
                ) {
                    return;
                }

                // Periksa kembali karena pengguna mungkin
                // kembali fokus ke input selama timer berjalan.
                if (isResumeInputFocused()) {
                    return;
                }

                pendingAutoSave = false;

                const saved = await simpanData(false);

                if (!saved) {
                    pendingAutoSave = true;
                }

            }, AUTO_SAVE_DELAY);
        }

        // ======================================================
        // LAYANAN LANJUTAN — CHECKBOX EKSKLUSIF
        // ======================================================
        $form.on(
            'change.resumeRanap',
            '#resume_fields input[type="checkbox"][name="layanan_lanjutan"]',
            function () {

                const selectedCheckbox = this;

                // Jika checkbox dicentang,
                // matikan pilihan checkbox lainnya
                if (selectedCheckbox.checked) {

                    $form.find(
                        '#resume_fields input[type="checkbox"][name="layanan_lanjutan"]'
                    ).not(selectedCheckbox).prop('checked', false);

                }

                // Jika checkbox yang sedang aktif diklik kembali,
                // checked menjadi false dan layanan_lanjutan = null
                // (tidak perlu tindakan tambahan)
            }
        );

        // ======================================================
        // EVENTS — AUTO SAVE
        // ======================================================
        // Selector field yang memang harus masuk autosave.
        // RPM dan RA tetap memiliki mekanisme penyimpanan detail
        // tersendiri melalui endpoint AddOnPengkajianController.

        const autoSaveInputSelector = `
            #resume_fields textarea:not(#resume_diag_detail):not(#resume_prosedur_detail):not(#riwy_alergi_deskripsi),

            #resume_fields input:not([type="radio"]):not([type="checkbox"]):not(#rpo_nama_obat)
        `;

        const autoSaveChangeSelector = `
            #resume_fields select:not(#riwy_alergi_jenis),

            #resume_fields input[type="radio"]:not([name="ra_status"]),

            #resume_fields input[type="checkbox"]
        `;

        // Input text dan textarea.
        $form
            .off('input.resumeRanap')
            .on(
                'input.resumeRanap',
                autoSaveInputSelector,
                function () {
                    scheduleAutoSave();
                }
            );

        // Dropdown, radio, dan checkbox.
        $form
            .off('change.resumeRanap')
            .on(
                'change.resumeRanap',
                autoSaveChangeSelector,
                function () {
                    scheduleAutoSave();
                }
            );

        // ======================================================
        // EVENTS — AUTO SAVE SETELAH FOKUS INPUT DILEPASKAN
        // ======================================================

        $form
            .off('focusout.resumeRanap')
            .on(
                'focusout.resumeRanap',
                '#resume_fields input, #resume_fields textarea, #resume_fields select, #resume_fields [contenteditable="true"]',
                function () {

                    // Tunggu sampai browser selesai memindahkan fokus.
                    // Ini penting ketika pengguna berpindah dari
                    // satu input ke input lainnya menggunakan TAB.

                    setTimeout(function () {

                        if (
                            !pendingAutoSave ||
                            isLoading ||
                            isSaving ||
                            isFinal ||
                            isMutationBlocked
                        ) {
                            return;
                        }

                        // Jika masih ada input lain yang fokus,
                        // jangan simpan dahulu.
                        if (isResumeInputFocused()) {
                            return;
                        }

                        // Semua fokus input sudah dilepaskan.
                        scheduleAutoSave();

                    }, 0);
                }
            );

        // ======================================================
        // FINALISASI
        // ======================================================

        $btnFinal.on('click.resumeRanap', async function () {

            clearTimeout(saveTimer);
            saveTimer = null;
            pendingAutoSave = false;

            const confirmed = await confirmAction(
                'Finalisasi Resume Medis?',
                'Setelah difinalisasi, seluruh isian Resume Medis akan dikunci dan tidak dapat diubah sampai dilakukan Batal Final.',
                'Ya, Finalisasi'
            );

            if (!confirmed) return;

            await simpanData(true);
        });

        // ======================================================
        // BATAL FINAL
        // ======================================================
        $btnBatalFinal.on('click.resumeRanap', function () {
            if (isLoading || isSaving || !isFinal || !modalBatalFinal) {
                return;
            }

            clearTimeout(saveTimer);
            saveTimer = null;
            pendingAutoSave = false;

            $alasanBatalFinal.val('');
            modalBatalFinal.show();
        });

        // ======================================================
        // HAPUS RESUME
        // ======================================================

        $btnHapus.on('click.resumeRanap', function () {

            if (isLoading || isSaving || !hasResume || isDeleted) {
                return;
            }

            clearTimeout(saveTimer);
            saveTimer = null;
            pendingAutoSave = false;

            $alasanHapus.val('');
            modalHapus?.show();
        });

        $btnKonfirmasiHapus.on('click.resumeRanap', function () {
            hapusResume();
        });


        // ======================================================
        // KONFIRMASI BATAL FINAL
        // ======================================================

        $btnKonfirmasiBatalFinal.on('click.resumeRanap', function () {
            batalFinal();
        });

        // ======================================================
        // PRINT PREVIEW
        // ======================================================

        $btnPrint.on('click.resumeRanap', async function () {

            clearTimeout(saveTimer);
            saveTimer = null;
            pendingAutoSave = false;

            if (isLoading || isSaving || isMutationBlocked) return;

            // Jika belum final, simpan terlebih dahulu
            if (!isFinal) {

                const saved = await simpanData(false);

                if (!saved) return;
            }

            // Gunakan modal preview internal, bukan popup window
            if (window.ResumeRanapPreview) {
                window.ResumeRanapPreview.open(previewUrl);
            } else {
                console.error(
                    '[Resume Ranap] ResumeRanapPreview belum diinisialisasi.'
                );
            }
        });

        // ======================================================
        // CHANGE SUMBER KUNJUNGAN POLI
        // ======================================================
        $poliSelector
            .off('change.resumeSource')
            .on('change.resumeSource', async function () {

                if (isLoading || isSaving || isFinal) {
                    return;
                }

                const nextVisit = String($(this).val() || '');
                const previousVisit = selectedKunjunganPoli;

                if (!nextVisit || nextVisit === previousVisit) {
                    return;
                }

                forceSourceOld = true;

                await getData(nextVisit);

                // Jika request gagal, kembalikan pilihan
                // ke sumber yang terakhir berhasil dimuat.
                if (selectedKunjunganPoli !== nextVisit) {
                    $poliSelector.val(previousVisit || '');
                }
            });

        // ======================================================
        // LOAD AWAL
        // ======================================================
        getData();
        loadPatientSignature();

        loadRiwayatObat();
        loadRiwayatAlergi();

        loadDiagnosisResume();
        loadProsedurResume();
    }

    // ==========================================================
    // 3. PDF PREVIEW MODAL
    // ==========================================================

    function initResumeRanapPreview() {

        const modalElement = document.getElementById(
            'modal_preview_resume_ranap'
        );

        if (!modalElement || modalElement.dataset.previewInitialized === '1') {
            return;
        }

        modalElement.dataset.previewInitialized = '1';

        const iframe = document.getElementById(
            'resume_ranap_preview_iframe'
        );

        const loading = document.getElementById(
            'resume_ranap_preview_loading'
        );

        const error = document.getElementById(
            'resume_ranap_preview_error'
        );

        const status = document.getElementById(
            'resume_ranap_preview_status'
        );

        const btnRefresh = document.getElementById(
            'btn_refresh_preview_resume_ranap'
        );

        const btnPrint = document.getElementById(
            'btn_print_preview_resume_ranap'
        );

        const btnRetry = document.getElementById(
            'btn_retry_preview_resume_ranap'
        );

        if (!iframe) {
            console.error('[Resume Ranap Preview] Iframe PDF tidak ditemukan.');
            return;
        }

        // ======================================================
        // STATE
        // ======================================================

        let currentPreviewUrl = null;
        let currentBlobUrl = null;
        let requestController = null;
        let requestSequence = 0;

        const previewModal = bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

        // ======================================================
        // LOADING STATE
        // ======================================================

        function showLoading() {

            loading?.classList.remove('d-none');
            error?.classList.add('d-none');

            iframe.classList.add('d-none');

            if (status) {
                status.className =
                    'resume-ranap-preview-status badge bg-secondary-subtle text-secondary';

                status.innerHTML = `
                    <i class="ph-duotone ph-spinner-gap me-1"></i>
                    Memuat
                `;
            }
        }

        // ======================================================
        // SUCCESS STATE
        // ======================================================

        function showSuccess() {

            loading?.classList.add('d-none');
            error?.classList.add('d-none');

            iframe.classList.remove('d-none');

            if (status) {
                status.className =
                    'resume-ranap-preview-status badge bg-success-subtle text-success';

                status.innerHTML = `
                    <i class="ph-duotone ph-check-circle me-1"></i>
                    Final
                `;
            }
        }

        // ======================================================
        // ERROR STATE
        // ======================================================
        function showError(message = 'Terjadi kesalahan saat menampilkan dokumen Resume Medis.') {

            loading?.classList.add('d-none');
            error?.classList.remove('d-none');

            if (iframe) {
                iframe.classList.add('d-none');
            }

            // Tampilkan pesan error dari controller
            const errorMessage = document.getElementById(
                'resume_ranap_preview_error_message'
            );

            if (errorMessage) {
                errorMessage.textContent = message;
            }

            if (status) {
                status.className =
                    'resume-ranap-preview-status badge bg-danger-subtle text-danger';

                status.innerHTML = `
                    <i class="ph-duotone ph-warning-circle me-1"></i>
                    Gagal
                `;
            }
        }

        // ======================================================
        // CLEANUP BLOB
        // ======================================================
        function revokeBlobUrl() {

            if (!currentBlobUrl) return;

            URL.revokeObjectURL(currentBlobUrl);
            currentBlobUrl = null;
        }

        // ======================================================
        // CANCEL REQUEST
        // ======================================================
        function cancelCurrentRequest() {

            if (requestController) {
                requestController.abort();
                requestController = null;
            }
        }

        // ======================================================
        // LOAD PDF
        // ======================================================
        async function loadPreview(url) {

            if (!url) {
                showError();
                return;
            }

            cancelCurrentRequest();

            const sequence = ++requestSequence;

            requestController = new AbortController();

            currentPreviewUrl = url;

            showLoading();
            revokeBlobUrl();

            iframe.onload = null;
            iframe.onerror = null;
            iframe.src = 'about:blank';

            try {

                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        Accept: 'application/pdf'
                    },
                    cache: 'no-store',
                    signal: requestController.signal
                });

                if (sequence !== requestSequence) return;

                // =====================================================
                // HTTP ERROR HANDLING
                // =====================================================

                if (!response.ok) {

                    let message = `Gagal memuat PDF Resume Medis (HTTP ${response.status}).`;

                    const contentType = response.headers.get('content-type') || '';

                    if (!contentType.toLowerCase().includes('application/pdf')) {

                        let message = 'Response server bukan file PDF.';

                        if (
                            contentType.toLowerCase().includes('application/json')
                        ) {

                            try {
                                const result = await response.json();
                                message = result.message || message;
                            } catch (_) {}

                        } else if (
                            contentType.toLowerCase().includes('text/html')
                        ) {

                            message = 'Server mengembalikan halaman HTML. Kemungkinan sesi login berakhir atau terjadi error pada server.';
                        }

                        throw new Error(message);
                    }
                }

                const contentType =
                    response.headers.get('content-type') || '';

                if (!contentType.toLowerCase().includes('application/pdf')) {
                    throw new Error(
                        'Response server bukan file PDF.'
                    );
                }

                const blob = await response.blob();

                if (sequence !== requestSequence) return;

                if (!blob || blob.size === 0) {
                    throw new Error('File PDF kosong.');
                }

                currentBlobUrl = URL.createObjectURL(blob);

                iframe.onload = function () {

                    if (sequence !== requestSequence) return;

                    showSuccess();
                };

                iframe.onerror = function () {

                    if (sequence !== requestSequence) return;

                    showError();
                };

                iframe.src = currentBlobUrl;

            } catch (err) {

                if (sequence !== requestSequence) return;

                if (err.name === 'AbortError') {
                    return;
                }

                console.error('[Resume Ranap Preview]', err);

                showError(
                    err.message ||
                    'Terjadi kesalahan saat menampilkan PDF Resume Medis Rawat Inap.'
                );

                // isLoading = false;

            } finally {

                if (sequence === requestSequence) {
                    requestController = null;
                }
            }
        }

        // ======================================================
        // OPEN MODAL
        // ======================================================

        function openPreview(url) {

            if (!url) {
                console.error(
                    '[Resume Ranap Preview] URL tidak tersedia.'
                );
                return;
            }

            currentPreviewUrl = url;

            previewModal.show();

            loadPreview(url);
        }

        // ======================================================
        // REFRESH
        // ======================================================

        btnRefresh?.addEventListener('click', function () {

            if (!currentPreviewUrl) return;

            loadPreview(currentPreviewUrl);
        });

        // ======================================================
        // RETRY
        // ======================================================

        btnRetry?.addEventListener('click', function () {

            if (!currentPreviewUrl) return;

            loadPreview(currentPreviewUrl);
        });

        // ======================================================
        // PRINT
        // ======================================================

        btnPrint?.addEventListener('click', function () {

            if (!currentBlobUrl) {
                console.warn(
                    '[Resume Ranap Preview] PDF belum tersedia untuk dicetak.'
                );
                return;
            }

            try {

                iframe.contentWindow.focus();
                iframe.contentWindow.print();

            } catch (err) {

                console.error(
                    '[Resume Ranap Print]',
                    err
                );

                window.open(currentBlobUrl, '_blank');
            }
        });

        // ======================================================
        // MODAL CLOSED
        // ======================================================

        modalElement.addEventListener('hidden.bs.modal', function () {

            cancelCurrentRequest();

            requestSequence++;

            revokeBlobUrl();

            currentPreviewUrl = null;

            iframe.onload = null;
            iframe.onerror = null;
            iframe.src = 'about:blank';
            iframe.classList.add('d-none');

            loading?.classList.remove('d-none');
            error?.classList.add('d-none');

            if (status) {
                status.className =
                    'resume-ranap-preview-status badge bg-success-subtle text-success';

                status.innerHTML = `
                    <i class="ph-duotone ph-check-circle me-1"></i>
                    Final
                `;
            }
        });

        // ======================================================
        // PUBLIC API
        // ======================================================

        window.ResumeRanapPreview = {
            open: openPreview,

            refresh: function () {
                if (currentPreviewUrl) {
                    loadPreview(currentPreviewUrl);
                }
            }
        };
    }

    // ==========================================================
    // 4. INITIALIZE
    // ==========================================================

    function initializeResumeRanap() {

        initResumeInfoModal();
        initResumeRanapPreview();
        initResumeRanapForm();
    }

    // DOM ready
    $(initializeResumeRanap);

})(jQuery);

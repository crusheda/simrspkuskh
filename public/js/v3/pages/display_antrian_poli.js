
/* =========================================================
   SIRMED V3 — DISPLAY ANTRIAN POLIKLINIK
   Single Display / Dual Display

   Fitur:
   - Filter poli & dokter
   - Single / Dual Display
   - Identitas pasien
   - Auto refresh
   - Progress bar
   - Pause / Resume
   - Auto scrolling
   - Fullscreen
   - Audio queue
   - Speech synthesis Bahasa Indonesia
   - Update status antrian
========================================================= */

(() => {
    'use strict';

    if (window.__SIRMED_DISPLAY_ANTRIAN_POLI__) {
        return;
    }

    window.__SIRMED_DISPLAY_ANTRIAN_POLI__ = true;

    const config = window.DisplayAntrianPoliConfig;

    if (!config) {
        console.error('[Display Antrian] Config tidak ditemukan.');
        return;
    }

    const $ = window.jQuery;

    if (!$ || !$.ajax) {
        console.error('[Display Antrian] jQuery AJAX tidak tersedia.');
        return;
    }

    /* =====================================================
       CONFIG
    ===================================================== */

    const REFRESH_INTERVAL = Number(config.refreshInterval || 5000);

    const mapDokterPoli = config.mapDokterPoli || [];
    const semuaDokter = config.semuaDokter || [];

    const API_URL = config.apiUrl;
    const UPDATE_URL = config.updateUrl;

    /* =====================================================
       STATE
    ===================================================== */

    let progressInterval = null;
    let clockInterval = null;

    let progressPaused = false;
    let soundEnabled = false;
    let soundQueue = Promise.resolve();

    let identityEnabled = false;
    let identityEnabled1 = false;
    let identityEnabled2 = false;

    let multipleDisplayEnabled = false;

    let lastDipanggil = null;
    let lastDipanggil1 = null;
    let lastDipanggil2 = null;

    let menungguScrollTop = 0;
    let menungguScrollTop1 = 0;
    let menungguScrollTop2 = 0;
    let selesaiScrollTop = 0;

    let activeDisplay = null;
    let currentRequest = null;
    let isRequesting = false;

    /* =====================================================
       DOM
    ===================================================== */

    const $poli1 = $('#pilih_poli1');
    const $dr1 = $('#pilih_dr1');

    const $poli2 = $('#pilih_poli2');
    const $dr2 = $('#pilih_dr2');

    const $showNama = $('#showNama');
    const $showMultiple = $('#showMultipleDisplay');

    const $apply = $('#tampil_antrian');
    const $fullscreen = $('#openFullscreenBtn');

    const $pause = $('#pause');
    const $resume = $('#resume');

    const $progress = $('#refresh-progress');
    const $progressDual = $('#refresh-progress-dual');

    /* =====================================================
       UTILITIES
    ===================================================== */

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function padNumber(value, length = 3) {
        return String(value ?? 0).padStart(length, '0');
    }

    function formatNomor(item) {
        const pos = item?.POS ? `${item.POS}-` : '';
        return `${pos}${padNumber(item?.NOMORANTREAN)}`;
    }

    function formatNorm(norm) {
        return String(norm ?? '').padStart(8, '0');
    }

    function getCsrfToken() {
        return $('meta[name="csrf-token"]').attr('content')
            || config.csrf
            || '';
    }

    function notifySuccess(message) {
        if (window.iziToast) {
            iziToast.success({
                title: 'Berhasil',
                message,
                position: 'topRight'
            });
        } else {
            console.info(message);
        }
    }

    function notifyError(message) {
        if (window.iziToast) {
            iziToast.error({
                title: 'Maaf!',
                message,
                position: 'topRight'
            });
        } else {
            console.error(message);
        }
    }

    function setApplyLoading(isLoading) {
        const $icon = $apply.find('i');

        if (isLoading) {
            $icon
                .removeClass('fa-search')
                .addClass('fa-sync fa-spin');
        } else {
            $icon
                .removeClass('fa-sync fa-spin')
                .addClass('fa-search');
        }

        $apply.prop('disabled', isLoading);
    }

    function setApplyEnabled(enabled) {
        if (!isRequesting) {
            $apply.prop('disabled', !enabled);
        }
    }

    /* =====================================================
       DOKTER BY POLI
    ===================================================== */

    function loadDokterByPoli(poliId, $select) {
        $select.empty().append(
            '<option value="">Pilih Dokter Spesialis</option>'
        );

        if (!poliId) {
            $select.prop('disabled', true);
            return;
        }

        const dokterTerkait = mapDokterPoli
            .filter(item => String(item.RUANGAN) === String(poliId))
            .map(item => String(item.DOKTER));

        semuaDokter.forEach(dokter => {
            if (dokterTerkait.includes(
                String(dokter.ID_DPJP_SIMRS)
            )) {
                $select.append(
                    $('<option>', {
                        value: dokter.ID_DPJP_BPJS,
                        text: dokter.NAMADOKTER
                    })
                );
            }
        });

        $select.prop('disabled', false);
    }

    function validateSelection() {
        const poli1 = $poli1.val();
        const dr1 = $dr1.val();

        if (!poli1 || !dr1) {
            return false;
        }

        if (!multipleDisplayEnabled) {
            return true;
        }

        const poli2 = $poli2.val();
        const dr2 = $dr2.val();

        if (!poli2 || !dr2) {
            return false;
        }

        if (String(dr1) === String(dr2)) {
            return false;
        }

        return true;
    }

    function updateApplyButton() {
        setApplyEnabled(validateSelection());
    }

    /* =====================================================
       DATE / CLOCK
    ===================================================== */

    function padZero(value) {
        return String(value).padStart(2, '0');
    }

    function updateJam() {
        const now = new Date();

        const hari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        ];

        const bulan = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember'
        ];

        const tanggalText =
            `${hari[now.getDay()]}, ` +
            `${now.getDate()} ` +
            `${bulan[now.getMonth()]} ` +
            `${now.getFullYear()}`;

        const jamText =
            `Pukul ${padZero(now.getHours())}:` +
            `${padZero(now.getMinutes())}:` +
            `${padZero(now.getSeconds())} WIB`;

        if (multipleDisplayEnabled) {
            $('#antrian-tgl-m').text(tanggalText);
            $('#antrian-detik-m').text(jamText);
        } else {
            $('#antrian-tgl').text(tanggalText);
            $('#antrian-detik').text(jamText);
        }
    }

    /* =====================================================
       AUDIO
    ===================================================== */

    function waitAudio(audio) {
        return new Promise(resolve => {
            audio.onended = resolve;
            audio.onerror = resolve;
        });
    }

    async function playAudioFile(src) {
        const audio = new Audio(src);
        const ended = waitAudio(audio);

        try {
            await audio.play();
            await ended;
        } catch (error) {
            console.warn('[Display Antrian] Audio gagal:', src, error);
        }
    }

    function spellNomorAntrian(nomor) {
        const mapAngka = {
            '0': 'kosong',
            '1': 'satu',
            '2': 'dua',
            '3': 'tiga',
            '4': 'empat',
            '5': 'lima',
            '6': 'enam',
            '7': 'tujuh',
            '8': 'delapan',
            '9': 'sembilan'
        };

        let hasil = '';

        for (const char of String(nomor)) {
            if (/[A-Za-z]/.test(char)) {
                hasil += `${char.toUpperCase()} `;
            } else if (/[0-9]/.test(char)) {
                hasil += `${mapAngka[char]} `;
            } else {
                hasil += ' ';
            }
        }

        return hasil.trim();
    }

    // function speakText(text) {
    //     return new Promise(resolve => {
    //         if (!window.speechSynthesis ||
    //             !window.SpeechSynthesisUtterance) {
    //             resolve();
    //             return;
    //         }

    //         const utterance =
    //             new SpeechSynthesisUtterance(text);

    //         utterance.lang = 'id-ID';
    //         utter.rate = 0.9;
    //         utter.pitch = 1;
    //         utter.volume = 1;

    //         utter.onend = resolve;
    //         utter.onerror = resolve;

    //         window.speechSynthesis.speak(utterance);
    //     });
    // }
    function getIndonesianVoice() {
        const voices = window.speechSynthesis.getVoices();

        // PRIORITAS 1: Google Bahasa Indonesia
        const googleIndonesia = voices.find(voice =>
            voice.lang.toLowerCase() === 'id-id' &&
            voice.name.toLowerCase().includes('google')
        );

        if (googleIndonesia) return googleIndonesia;

        // PRIORITAS 2: Damayanti
        const damayanti = voices.find(voice =>
            voice.name.toLowerCase().includes('damayanti') &&
            voice.lang.toLowerCase().startsWith('id')
        );

        if (damayanti) return damayanti;

        // PRIORITAS 3: Voice bahasa Indonesia lainnya
        const indonesia = voices.find(voice =>
            voice.lang.toLowerCase() === 'id-id'
        );

        if (indonesia) return indonesia;

        // PRIORITAS 4: Voice locale Indonesia lainnya
        return voices.find(voice =>
            voice.lang.toLowerCase().startsWith('id')
        ) || null;
    }

    function waitVoicesReady(timeout = 2000) {
        return new Promise(resolve => {

            const synth = window.speechSynthesis;

            let resolved = false;

            function finish() {
                if (resolved) return;

                resolved = true;
                synth.removeEventListener('voiceschanged', checkVoices);
                clearTimeout(timer);
                resolve(synth.getVoices());
            }

            function checkVoices() {
                const voices = synth.getVoices();

                if (voices.length > 0) {
                    finish();
                }
            }

            const timer = setTimeout(finish, timeout);

            synth.addEventListener('voiceschanged', checkVoices);

            // Cek langsung, karena voice mungkin sudah tersedia
            checkVoices();
        });
    }

    async function speakText(text) {

        if (!window.speechSynthesis ||
            !window.SpeechSynthesisUtterance) {
            console.error('[Display Antrian] Speech synthesis tidak tersedia.');
            return;
        }

        const synth = window.speechSynthesis;

        synth.cancel();

        // Tunggu daftar voice browser selesai dimuat
        await waitVoicesReady();

        const voiceIndonesia = getIndonesianVoice();

        // JANGAN menggunakan voice Inggris sebagai fallback
        if (!voiceIndonesia) {
            console.error(
                '[Display Antrian] Voice Bahasa Indonesia tidak tersedia pada komputer ini.',
                synth.getVoices().map(v => `${v.name} (${v.lang})`)
            );

            // Speech dilewati agar tidak salah bahasa
            return;
        }

        return new Promise(resolve => {

            const utterance = new SpeechSynthesisUtterance(text);

            utterance.voice = voiceIndonesia;
            utterance.lang = voiceIndonesia.lang;
            utterance.rate = 0.9;
            utterance.pitch = 1.0;
            utterance.volume = 1.0;

            console.info(
                '[Display Antrian] Voice dipilih:',
                voiceIndonesia.name,
                voiceIndonesia.lang
            );

            let resolved = false;

            const timeout = setTimeout(() => {
                if (resolved) return;

                console.warn('[Display Antrian] Speech timeout.');

                resolved = true;

                try {
                    synth.cancel();
                } catch (e) {
                    console.warn(e);
                }

                resolve();
            }, 15000);

            function finish() {
                if (resolved) return;

                resolved = true;
                clearTimeout(timeout);
                resolve();
            }

            utterance.onstart = () => {
                console.info('[Display Antrian] Speech dimulai:', text);
            };

            utterance.onend = finish;

            utterance.onerror = event => {
                console.error('[Display Antrian] Speech error:', event.error);
                finish();
            };

            try {
                synth.speak(utterance);
            } catch (error) {
                console.error('[Display Antrian] Gagal menjalankan speech:', error);
                finish();
            }
        });
    }

    async function playSound(item) {
        if (!soundEnabled || !item) {
            return;
        }

        const nomor = formatNomor(item);
        const nomorSpelled = spellNomorAntrian(nomor);

        const ruangan =
            item.NAMARUANGAN ||
            'ruangan pemeriksaan poliklinik';

        const dokterAsli =
            `Dokter ${item.NAMADOKTER || ''}`;

        const dokter = dokterAsli
            .toLowerCase()
            .replace(/\b\w/g, c => c.toUpperCase());

        const textToSpeak =
            `Nomor Antrian ${nomorSpelled}. ` +
            `Silakan masuk ke ${ruangan}. ` +
            `${dokter}.`;

        await playAudioFile('/sounds/in.wav');
        await speakText(textToSpeak);
        await playAudioFile('/sounds/out.wav');
    }

    function queueSound(item) {
        soundQueue = soundQueue
            .then(async () => {
                pauseProgressBar();

                $pause.prop('disabled', true);
                $resume.prop('disabled', true);

                await playSound(item);
            })
            .catch(error => {
                console.error('[Display Antrian] Sound queue error:', error);
            })
            .finally(() => {
                resumeProgressBar();

                $pause.prop('disabled', false);
                $resume.prop('disabled', false);
            });

        return soundQueue;
    }

    /* =====================================================
       QUEUE CARD
    ===================================================== */

    function renderWaitingItem(item, showIdentity) {
        return `
            <article class="dap-queue-card">
                <div class="dap-queue-number">
                    ${escapeHtml(formatNomor(item))}
                </div>

                <div class="dap-queue-info">
                    <div class="dap-queue-name">
                        ${showIdentity
                            ? escapeHtml(item.NAMAPASIEN)
                            : 'Menunggu Dipanggil'}
                    </div>

                    <div class="dap-queue-norm">
                RM. ${escapeHtml(formatNorm(item.NORM))}
                    </div>
                </div>
            </article>
        `;
    }

    function renderWaiting(items, showIdentity) {
        if (!items || !items.length) {
            // return `
            //     <div class="dap-empty">
            //         <i class="ti ti-check-circle"></i>
            //         <span>Tidak ada antrean menunggu</span>
            //     </div>
            // `;
            return ``;
        }

        return items
            .map(item => renderWaitingItem(item, showIdentity))
            .join('');
    }

    function renderCalled(item, identity) {
        if (!item || !item.NOMORANTREAN) {
            // return `
            //     <div class="dap-empty">
            //         <i class="ti ti-clock"></i>
            //         <span>Belum ada pasien dipanggil</span>
            //     </div>
            // `;
            return ``;
        }

        return `
            <div class="dap-called-content">
                <div class="dap-called-label">
                    NOMOR ANTRIAN
                </div>

                <div class="dap-called-number">
                    ${escapeHtml(formatNomor(item))}
                </div>

                <div
                    class="dap-called-patient"
                    ${identity ? '' : 'hidden'}
                >
                    ${escapeHtml(item.NAMAPASIEN || '')}
                </div>

                <div class="dap-called-norm">
                    RM. ${escapeHtml(formatNorm(item.NORM))}
                </div>
            </div>
        `;
    }

    function renderPoliHeader(poli, dokter, selector) {
        const poliName = poli?.NAMARUANGAN || '-';
        const dokterName = dokter?.NAMADOKTER || '-';

        $(selector).html(`
            <h1 class="mb-0 text-wrap">
                Antrean
                <b class="text-danger fw-bold">
                    ${escapeHtml(poliName)}
                </b>
            </h1>

            <h2 class="mb-0 text-truncate">
                Dokter:
                <b class="text-warning fw-bold">
                    ${escapeHtml(dokterName)}
                </b>
            </h2>
        `);
    }

    /* =====================================================
       UPDATE CALLED QUEUE STATUS
    ===================================================== */

    function updatePanggilan(item) {
        if (!item || !item.ANTRIAN_ID) {
            return;
        }

        const save = new FormData();
        save.append('ID', item.ANTRIAN_ID);

        $.ajax({
            headers: {
                'X-CSRF-TOKEN': getCsrfToken()
            },
            url: UPDATE_URL,
            method: 'POST',
            data: save,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json',

            success(response) {
                console.info(
                    `[Display Antrian] ID ${item.ANTRIAN_ID} ` +
                    `status panggilan berhasil diperbarui.`,
                    response
                );
            },

            error(xhr, status, error) {
                console.error(
                    `[Display Antrian] Gagal update ID ` +
                    `${item.ANTRIAN_ID}:`,
                    error
                );
            }
        });
    }

    /* =====================================================
       PROGRESS BAR
    ===================================================== */

    function getActiveProgressBar() {
        return multipleDisplayEnabled
            ? $progressDual
            : $progress;
    }

    function stopProgressBar() {
        clearInterval(progressInterval);
        progressInterval = null;

        getActiveProgressBar().css('width', '0%');
    }

    function startProgressBar() {
        stopProgressBar();

        progressPaused = false;

        // Progress berjalan = tombol Pause tersedia
        $pause.prop('hidden', false);
        $resume.prop('hidden', true);
        $pause.prop('disabled', false);
        $resume.prop('disabled', false);

        const $bar = getActiveProgressBar();

        $bar.css({
            transition: 'none',
            width: '0%'
        });

        if ($bar[0]) {
            $bar[0].offsetHeight;
        }

        $bar.css('transition', 'width 0.1s linear');

        const step = 100 / (REFRESH_INTERVAL / 100);
        let progress = 0;

        progressInterval = setInterval(() => {
            if (!progressPaused) {
                progress += step;

                if (progress > 100) {
                    progress = 100;
                }

                $bar.css('width', `${progress}%`);
            }

            if (progress >= 100) {
                stopProgressBar();

                refresh(
                    $poli1.val(),
                    $dr1.val(),
                    $poli2.val(),
                    $dr2.val()
                );
            }
        }, 100);
    }

    function pauseProgressBar() {
        progressPaused = true;

        $pause.prop('hidden', true);
        $resume.prop('hidden', false);
    }

    function resumeProgressBar() {
        progressPaused = false;

        $pause.prop('hidden', false);
        $resume.prop('hidden', true);
    }

    /* =====================================================
       AUTO SCROLL
    ===================================================== */

    function startAutoScroll(selector, speed = 1) {
        const element = $(selector)[0];

        if (!element || element.dataset.autoScrollInitialized) {
            return;
        }

        element.dataset.autoScrollInitialized = 'true';

        let scrollTop = 0;
        let frameId = null;

        function scrollStep() {
            if (!element.isConnected) {
                cancelAnimationFrame(frameId);
                return;
            }

            const maxScroll =
                element.scrollHeight - element.clientHeight;

            if (maxScroll > 0) {
                scrollTop += speed;

                if (scrollTop >= maxScroll) {
                    scrollTop = 0;
                }

                element.scrollTop = scrollTop;
            } else {
                scrollTop = 0;
            }

            frameId = requestAnimationFrame(scrollStep);
        }

        scrollStep();
    }

    /* =====================================================
       DISPLAY SINGLE
    ===================================================== */

    function startDisplaySingle(res) {
        activeDisplay = $('#myDiv')[0];

        $('#myDivDual').prop('hidden', true);

        renderPoliHeader(
            res.poli1,
            res.dokter1,
            '#poli'
        );

        $('#menunggu').html(
            renderWaiting(res.menunggu1, identityEnabled)
        );

        if (res.dipanggil1 && res.dipanggil1.NOMORANTREAN) {
            lastDipanggil = res.dipanggil1;

            $('#dipanggil').html(
                renderCalled(res.dipanggil1, identityEnabled)
            );

            pauseProgressBar();

            queueSound(res.dipanggil1);

            updatePanggilan(res.dipanggil1);

        } else if (lastDipanggil) {
            $('#dipanggil').html(
                renderCalled(lastDipanggil, identityEnabled)
            );
        } else {
            $('#dipanggil').html(
                renderCalled(null, identityEnabled)
            );
        }

        $('#selesai').html(
            renderWaiting(res.selesai1, identityEnabled)
        );

        $('#myDiv').prop('hidden', false);

        menungguScrollTop = $('#menunggu').scrollTop();
        selesaiScrollTop = $('#selesai').scrollTop();

        startAutoScroll('#menunggu', 1);
        startAutoScroll('#selesai', 1);

        $('#menunggu').scrollTop(menungguScrollTop);
        $('#selesai').scrollTop(selesaiScrollTop);

        startProgressBar();
    }

    /* =====================================================
       DISPLAY DUAL
    ===================================================== */

    function startDisplayMultiple(res) {
        activeDisplay = $('#myDivDual')[0];

        $('#myDiv').prop('hidden', true);

        renderPoliHeader(
            res.poli1,
            res.dokter1,
            '#poli-m1'
        );

        renderPoliHeader(
            res.poli2,
            res.dokter2,
            '#poli-m2'
        );

        $('#menunggu-m1').html(
            renderWaiting(res.menunggu1, identityEnabled1)
        );

        $('#menunggu-m2').html(
            renderWaiting(res.menunggu2, identityEnabled2)
        );

        /* =========================
           DISPLAY 1
        ========================= */

        if (res.dipanggil1 && res.dipanggil1.NOMORANTREAN) {
            lastDipanggil1 = res.dipanggil1;

            $('#dipanggil-m1').html(
                renderCalled(res.dipanggil1, identityEnabled1)
            );

            queueSound(res.dipanggil1);
            updatePanggilan(res.dipanggil1);

        } else if (lastDipanggil1) {
            $('#dipanggil-m1').html(
                renderCalled(lastDipanggil1, identityEnabled1)
            );
        } else {
            $('#dipanggil-m1').html(
                renderCalled(null, identityEnabled1)
            );
        }

        /* =========================
           DISPLAY 2
        ========================= */

        if (res.dipanggil2 && res.dipanggil2.NOMORANTREAN) {
            lastDipanggil2 = res.dipanggil2;

            $('#dipanggil-m2').html(
                renderCalled(res.dipanggil2, identityEnabled2)
            );

            queueSound(res.dipanggil2);
            updatePanggilan(res.dipanggil2);

        } else if (lastDipanggil2) {
            $('#dipanggil-m2').html(
                renderCalled(lastDipanggil2, identityEnabled2)
            );
        } else {
            $('#dipanggil-m2').html(
                renderCalled(null, identityEnabled2)
            );
        }

        $('#myDivDual').prop('hidden', false);

        menungguScrollTop1 = $('#menunggu-m1').scrollTop();
        menungguScrollTop2 = $('#menunggu-m2').scrollTop();

        startAutoScroll('#menunggu-m1', 1);
        startAutoScroll('#menunggu-m2', 1);

        $('#menunggu-m1').scrollTop(menungguScrollTop1);
        $('#menunggu-m2').scrollTop(menungguScrollTop2);

        startProgressBar();
    }

    /* =====================================================
       REFRESH API
    ===================================================== */

    function refresh(poli1, dr1, poli2, dr2) {
        const isDual = $showMultiple.is(':checked');

        if (!poli1) {
            notifyError('Pilih Poliklinik terlebih dahulu.');
            return;
        }

        if (!dr1) {
            notifyError('Pilih Dokter Spesialis terlebih dahulu.');
            return;
        }

        if (isDual) {
            if (!poli2) {
                notifyError('Pilih Poliklinik Display Kedua.');
                return;
            }

            if (!dr2) {
                notifyError('Pilih Dokter Display Kedua.');
                return;
            }

            if (String(dr1) === String(dr2)) {
                notifyError(
                    'Pilihan Dokter Pertama dan Kedua tidak boleh sama.'
                );
                return;
            }
        }

        if (isRequesting) {
            if (currentRequest) {
                currentRequest.abort();
            }
        }

        isRequesting = true;
        setApplyLoading(true);

        const formData = new FormData();

        formData.append('tgl', new Date().toISOString().slice(0, 10));
        formData.append('poli1', poli1);
        formData.append('dr1', dr1);
        formData.append('poli2', poli2 || '');
        formData.append('dr2', dr2 || '');
        formData.append('md', isDual ? '1' : '0');

        currentRequest = $.ajax({
            headers: {
                'X-CSRF-TOKEN': getCsrfToken()
            },
            url: API_URL,
            method: 'POST',
            data: formData,
            cache: false,
            contentType: false,
            processData: false,
            dataType: 'json',

            success(res) {
                if (isDual) {
                    startDisplayMultiple(res);
                } else {
                    startDisplaySingle(res);
                }

                $fullscreen.prop('disabled', false);

                notifySuccess(
                    'Antrian berhasil diperbarui.'
                );
            },

            error(xhr, status, error) {
                if (status === 'abort') {
                    return;
                }

                console.error(
                    '[Display Antrian] Gagal mengambil data:',
                    error,
                    xhr
                );

                notifyError(
                    'Gagal mengambil data antrian. ' +
                    'Sistem akan mencoba kembali.'
                );

                stopProgressBar();

                setTimeout(() => {
                    if ($('#myDiv').is(':visible') ||
                        $('#myDivDual').is(':visible')) {
                        startProgressBar();
                    }
                }, 3000);
            },

            complete() {
                isRequesting = false;
                currentRequest = null;
                setApplyLoading(false);
                updateApplyButton();
            }
        });
    }

    /* =====================================================
       FULLSCREEN
    ===================================================== */

    function openFullscreen() {
        if (!activeDisplay) {
            notifyError('Terapkan display antrian terlebih dahulu.');
            return;
        }

        if (activeDisplay.requestFullscreen) {
            activeDisplay.requestFullscreen();
        } else if (activeDisplay.webkitRequestFullscreen) {
            activeDisplay.webkitRequestFullscreen();
        } else if (activeDisplay.mozRequestFullScreen) {
            activeDisplay.mozRequestFullScreen();
        } else if (activeDisplay.msRequestFullscreen) {
            activeDisplay.msRequestFullscreen();
        }
    }

    /* =====================================================
       EVENT HANDLERS
    ===================================================== */

    function bindEvents() {
        /* POLI 1 */
        $poli1.on('change', function () {
            loadDokterByPoli(this.value, $dr1);

            $dr1.val('');
            setApplyEnabled(false);
        });

        /* DOKTER 1 */
        $dr1.on('change', updateApplyButton);

        /* POLI 2 */
        $poli2.on('change', function () {
            loadDokterByPoli(this.value, $dr2);

            $dr2.val('');
            setApplyEnabled(false);
        });

        /* DOKTER 2 */
        $dr2.on('change', updateApplyButton);

        /* IDENTITAS */
        $showNama.on('change', function () {
            identityEnabled = this.checked;
            identityEnabled1 = this.checked;
            identityEnabled2 = this.checked;

            if ($('#myDiv').is(':visible') && lastDipanggil) {
                $('#dipanggil').html(
                    renderCalled(lastDipanggil, identityEnabled)
                );
            }

            if ($('#myDivDual').is(':visible')) {
                if (lastDipanggil1) {
                    $('#dipanggil-m1').html(
                        renderCalled(lastDipanggil1, identityEnabled1)
                    );
                }

                if (lastDipanggil2) {
                    $('#dipanggil-m2').html(
                        renderCalled(lastDipanggil2, identityEnabled2)
                    );
                }
            }
        });

        /* DUAL DISPLAY */
        $showMultiple.on('change', function () {
            multipleDisplayEnabled = this.checked;

            const $dualFields = $('.dap-dual-field');

            if (multipleDisplayEnabled) {
                $dualFields.prop('hidden', false);
            } else {
                $dualFields.prop('hidden', true);
            }

            $('.dap-control-panel').toggleClass(
                'is-dual',
                multipleDisplayEnabled
            );

            if (multipleDisplayEnabled) {
                $('nav.pc-sidebar').addClass('pc-sidebar-hide');

                $poli2
                    .prop('disabled', false)
                    .prop('hidden', false);

                $dr2
                    .prop('hidden', false)
                    .prop('disabled', true);

                $poli2.val('');
                $dr2.val('');

            } else {
                $('nav.pc-sidebar').removeClass('pc-sidebar-hide');

                $poli2
                    .val('')
                    .prop('disabled', true)
                    .prop('hidden', true);

                $dr2
                    .val('')
                    .prop('disabled', true)
                    .prop('hidden', true);
            }

            updateApplyButton();
        });

        /* APPLY */
        $apply.on('click', function () {
            // Aktivasi audio melalui interaksi user.
            if (!soundEnabled) {
                const opening = new Audio('/sounds/opening2.mp3');

                opening.play()
                    .then(() => {
                        soundEnabled = true;
                        console.info(
                            '[Display Antrian] Audio berhasil diaktifkan.'
                        );
                    })
                    .catch(error => {
                        console.warn(
                            '[Display Antrian] Audio activation gagal:',
                            error
                        );
                    });
            }

            refresh(
                $poli1.val(),
                $dr1.val(),
                $poli2.val(),
                $dr2.val()
            );
        });

        /* PAUSE */
        $pause.on('click', pauseProgressBar);

        /* RESUME */
        $resume.on('click', resumeProgressBar);

        /* FULLSCREEN */
        $fullscreen.on('click', openFullscreen);
    }

    /* =====================================================
       INITIALIZATION
    ===================================================== */

    function initialize() {
        bindEvents();

        updateJam();

        clockInterval = setInterval(updateJam, 1000);

        $poli1.prop('disabled', false);

        $dr1.prop('disabled', true);

        $poli2.prop('disabled', true).prop('hidden', true);
        $dr2.prop('disabled', true).prop('hidden', true);

        $apply.prop('disabled', true);

        startAutoScroll('#menunggu', 1);
        startAutoScroll('#selesai', 1);
        startAutoScroll('#menunggu-m1', 1);
        startAutoScroll('#menunggu-m2', 1);

        console.info(
            '[Display Antrian] SIRMED V3 initialized.'
        );
    }

    $(initialize);

})();

<div class="form-wrapper" id="form_khusus_pengkajian_risiko">
    <h1 class="display-6 mb-3 mt-2 fs-23 fw-medium text-center">
        PENGKAJIAN <b class="text-primary">RISIKO PASIEN</b>
    </h1>

    <div class="form-content">
        <div class="alert alert-info py-2">
            Pilih hasil asesmen pasien. Bagian asesmen yang dipilih akan ditampilkan di bawah.
        </div>

        <div class="card mb-3">
            <div class="card-header fw-semibold">Hasil Asesmen Pasien</div>
            <div class="card-body d-flex flex-wrap gap-4">
                <label class="form-check">
                    <input class="form-check-input risk-toggle" type="checkbox" value="bunuh_diri" id="risk_toggle_bunuh_diri">
                    <span class="form-check-label">Risiko Bunuh Diri</span>
                </label>
                <label class="form-check">
                    <input class="form-check-input risk-toggle" type="checkbox" value="kekerasan_fisik" id="risk_toggle_kekerasan_fisik">
                    <span class="form-check-label">Risiko Kekerasan Fisik</span>
                </label>
                <label class="form-check">
                    <input class="form-check-input risk-toggle" type="checkbox" value="melarikan_diri" id="risk_toggle_melarikan_diri">
                    <span class="form-check-label">Risiko Melarikan Diri</span>
                </label>
            </div>
        </div>

        <div id="risk_sections"></div>

        <section class="card mb-3">
            <div class="card-header fw-semibold">Management Plan</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0 align-middle">
                    <thead class="table-light"><tr><th>Skoring</th><th>Risiko</th><th>Management Plan</th></tr></thead>
                    <tbody>
                        <tr><td>&lt; 7</td><td>Rendah</td><td>Rawat jalan dan pemberian terapi; edukasi tanda perburukan dan kontrol ulang; psikoterapi.</td></tr>
                        <tr><td>7–14</td><td>Sedang</td><td>Pertimbangkan rawat inap dengan memperhatikan faktor risiko (riwayat bunuh diri/kekerasan/melarikan diri); pertimbangkan restrain sesuai penilaian klinis.</td></tr>
                        <tr><td>&gt; 14</td><td>Tinggi / Berat</td><td>Sangat direkomendasikan rawat inap; ruang isolasi; pertimbangkan restrain; observasi ketat.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header fw-semibold">Faktor Pencegahan dan Catatan</div>
            <div class="card-body">
                <label class="form-label" for="risk_faktor_pencegahan">Faktor-faktor pencegahan</label>
                <textarea class="form-control mb-3 risk-state" id="risk_faktor_pencegahan" data-state-key="faktor_pencegahan" rows="2"></textarea>
                <label class="form-label" for="risk_faktor_lainnya">Faktor lainnya</label>
                <textarea class="form-control risk-state" id="risk_faktor_lainnya" data-state-key="faktor_lainnya" rows="2"></textarea>
            </div>
        </section>

        <div class="small text-muted" id="risk_save_status" aria-live="polite">Tanggal, jam, dan petugas asesmen tercatat otomatis oleh sistem.</div>
    </div>

    @include(
        'pages.v2.medicalrecord.detail.form.finalisasi',
        [
            'jenis' => 'non-cppt',
            'formId' => 'form_khusus_pengkajian_risiko',
            'formKey' => 'kh_pengkajian_risiko',
            'sub' => 'KHUSUS',
            'kunjungan' => $kunjungan ?? $list['kunjungan'],
        ]
    )
</div>

<script>
(function () {
    'use strict';

    const $form = $('#form_khusus_pengkajian_risiko');
    const kunjungan = @json($kunjungan ?? $list['kunjungan'] ?? null);
    if (!$form.length || !kunjungan) {
        console.error('Form pengkajian risiko atau nomor kunjungan tidak ditemukan.');
        return;
    }

    // Nilai Ya untuk faktor statis = 1, faktor dinamis = 2; Tidak/Tidak Tahu = 0.
    const definitions = {
        bunuh_diri: {
            title: 'Asesmen Bunuh Diri',
            static: [
                'Tinggal hidup sendiri', 'Riwayat upaya serius bunuh diri', 'Riwayat keluarga bunuh diri',
                'Adanya diagnosis gangguan jiwa', 'Penyakit/disabilitas berat', 'Berpisah/Duda/Cerai',
                'Kehilangan pekerjaan/pensiun/tidak punya kerja'
            ],
            dynamic: [
                'Mengungkapkan ide bunuh diri', 'Memiliki rencana/maksud bunuh diri', 'Mengungkapkan stres yang berat',
                'Keputusasaan', 'Peristiwa/kejadian signifikan akhir-akhir ini',
                'Berkurangnya/kehilangan kontrol diri', 'Penggunaan NAPZA'
            ]
        },
        kekerasan_fisik: {
            title: 'Asesmen Kekerasan Fisik',
            static: [
                'Insiden kekerasan baru-baru ini', 'Riwayat penggunaan senjata', 'Laki-laki', 'Usia di bawah 35 tahun',
                'Riwayat kriminal', 'Riwayat melakukan tindakan berbahaya atau ide kekerasan',
                'Riwayat kekerasan masa kanak-kanak', 'Kurangnya peran dalam hidup (pekerjaan/hubungan)',
                'Riwayat penggunaan NAPZA'
            ],
            dynamic: [
                'Mengekspresikan ide untuk melukai orang lain', 'Akses untuk melakukan tindakan kekerasan',
                'Ide paranoid atau lainnya', 'Perintah halusinasi untuk tindakan kekerasan',
                'Kemarahan, frustrasi, atau agitasi', 'Kesenangan untuk ide/tindakan kekerasan',
                'Perilaku seksual yang tidak wajar', 'Berkurangnya/kehilangan kontrol diri', 'Penggunaan NAPZA'
            ]
        },
        melarikan_diri: {
            title: 'Asesmen Melarikan Diri',
            static: [
                'Riwayat melarikan diri', 'Riwayat penolakan pengobatan/ketidakpatuhan', 'Usia ≤ 35 tahun', 'Laki-laki',
                'Diagnosis Skizofrenia', 'Belum menikah', 'Riwayat penggunaan NAPZA',
                'Diagnosis gangguan kepribadian', 'Riwayat kriminal'
            ],
            dynamic: [
                'Anti-treatment / insight jelek', 'Penggunaan NAPZA', 'Kebosanan',
                'Perintah halusinasi untuk melarikan diri', 'Berkurangnya/kehilangan kontrol diri (demensia)',
                'Perilaku seksual yang tidak wajar', 'Kemarahan/frustrasi', 'Ketakutan perawatan (pasien, nakes, pengobatan)'
            ]
        }
    };

    const state = { selected: [], answers: {}, faktor_pencegahan: '', faktor_lainnya: ''};
    const $sections = $form.find('#risk_sections');
    const $saveStatus = $form.find('#risk_save_status');
    let loading = true;
    let saveTimer = null;

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
    }

    function makeFactorTable(key, kind, factors, weight) {
        const label = kind === 'static' ? 'Faktor Statis (riwayat)' : 'Faktor Dinamis (saat ini)';
        const rows = factors.map((factor, i) => {
            const id = `${key}_${kind}_${i}`;
            const answerKey = `${key}.${kind}.${i}`;
            return `<tr><td>${escapeHtml(factor)}</td>${['ya','tidak','tidak_tahu'].map((answer, j) => {
                const text = ['Ya','Tidak','Tidak Tahu'][j];
                return `<td class="text-center"><input class="form-check-input risk-answer" type="radio" name="${id}" data-answer-key="${answerKey}" value="${answer}" aria-label="${escapeHtml(text)}: ${escapeHtml(factor)}"></td>`;
            }).join('')}</tr>`;
        }).join('');
        return `<div class="table-responsive"><table class="table table-bordered table-sm align-middle mb-0"><thead class="table-light"><tr><th>${label}</th><th class="text-center">Ya<br>(${weight})</th><th class="text-center">Tidak<br>(0)</th><th class="text-center">Tidak Tahu</th></tr></thead><tbody>${rows}<tr class="fw-semibold"><td colspan="4" class="text-end">Jumlah skor ${kind === 'static' ? 'statis' : 'dinamis'}: <span data-subscore="${key}.${kind}">0</span></td></tr></tbody></table></div>`;
    }

    function renderSections() {
        const selected = Array.from($form.find('.risk-toggle:checked')).map(el => el.value);
        state.selected = selected;
        $sections.empty();
        selected.forEach(key => {
            const def = definitions[key];
            if (!def) return;
            const section = $(`<section class="card mb-3 risk-section" data-risk="${key}"><div class="card-header fw-semibold">${def.title}</div><div class="card-body p-2 p-md-3"><div class="row g-3"><div class="col-12 col-xl-6">${makeFactorTable(key,'static',def.static,1)}</div><div class="col-12 col-xl-6">${makeFactorTable(key,'dynamic',def.dynamic,2)}</div></div><div class="alert alert-warning py-2 mt-3 mb-2"><strong>Total skor ${def.title.replace('Asesmen ','')}:</strong> <span data-total="${key}">0</span> &nbsp; <strong>Level:</strong> <span data-level="${key}">Belum dinilai</span></div></div></section>`);
            $sections.append(section);
            section.find('.risk-answer').each(function () {
                const answer = state.answers[$(this).data('answer-key')];
                if (answer === this.value) this.checked = true;
            });
        });
        updateScores();
    }

    function updateScores() {
        Object.keys(definitions).forEach(key => {
            const $section = $sections.find(`[data-risk="${key}"]`);
            if (!$section.length) return;
            let totals = {static: 0, dynamic: 0};
            let answered = 0;
            $section.find('.risk-answer:checked').each(function () {
                const parts = $(this).data('answer-key').split('.');
                answered++;
                if (this.value === 'ya') totals[parts[1]] += parts[1] === 'static' ? 1 : 2;
            });
            const total = totals.static + totals.dynamic;
            const required = definitions[key].static.length + definitions[key].dynamic.length;
            const level = answered < required ? `Belum lengkap (${answered}/${required})` : (total < 7 ? 'Rendah' : (total <= 14 ? 'Sedang' : 'Tinggi / Berat'));
            $section.find(`[data-subscore="${key}.static"]`).text(totals.static);
            $section.find(`[data-subscore="${key}.dynamic"]`).text(totals.dynamic);
            $section.find(`[data-total="${key}"]`).text(total);
            $section.find(`[data-level="${key}"]`).text(level);
        });
    }

    function collectState() {
        state.selected = Array.from($form.find('.risk-toggle:checked')).map(el => el.value);
        $form.find('.risk-answer:checked').each(function () { state.answers[$(this).data('answer-key')] = this.value; });
        $form.find('.risk-state').each(function () { state[$(this).data('state-key')] = $(this).val(); });
        return JSON.stringify(state);
    }

    function scheduleSave() {
        if (loading) return;
        clearTimeout(saveTimer);
        $saveStatus.text('Perubahan belum disimpan…');
        saveTimer = setTimeout(saveData, 500);
    }

    function saveData() {
        $.ajax({
            url: `/api/v2/emr/form/pengkajian/khu/risiko/${encodeURIComponent(kunjungan)}/simpan`,
            type: 'POST', data: { state: collectState() },
            headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
            success: () => $saveStatus.text('Tersimpan.'),
            error: xhr => { $saveStatus.text('Gagal menyimpan.'); console.error(xhr.responseText || xhr.statusText); }
        });
    }

    $form.on('change', '.risk-toggle', function () { renderSections(); scheduleSave(); });
    $form.on('change', '.risk-answer', function () { updateScores(); scheduleSave(); });
    $form.on('input change', '.risk-state', scheduleSave);

    $.getJSON(`/api/v2/emr/form/pengkajian/khu/risiko/${encodeURIComponent(kunjungan)}`)
        .done(res => {
            let saved = res?.data?.STATE ?? res?.data?.state ?? res?.data;
            if (typeof saved === 'string') { try { saved = JSON.parse(saved); } catch (_) { saved = null; } }
            if (saved && typeof saved === 'object') {
                Object.assign(state, saved);
                state.selected = Array.isArray(saved.selected) ? saved.selected : [];
                state.answers = saved.answers || {};
                state.selected.forEach(key => $form.find(`.risk-toggle[value="${key}"]`).prop('checked', true));
                $form.find('.risk-state').each(function () { $(this).val(state[$(this).data('state-key')] || ''); });
                renderSections();
            }
        })
        .fail(xhr => console.error('Gagal mengambil asesmen risiko:', xhr.responseText || xhr.statusText))
        .always(() => { loading = false; });
})();
</script>

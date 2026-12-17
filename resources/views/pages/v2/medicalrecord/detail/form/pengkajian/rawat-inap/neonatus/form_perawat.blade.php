<div class="form-wrapper position-relative" id="form_ranap_neonatus_perawat" data-rin-form>
    <h1 class="display-6 mb-1 fs-27 fw-bold"><center>PENGKAJIAN AWAL KEPERAWATAN <b class="text-danger">RAWAT INAP</b> <b class="text-warning">NEONATUS</b></center></h1>
    <h1 class="display-6 mb-4 fs-18"><center>(<a class="text-danger">Diisi Oleh Perawat</a>)</center></h1>
    <div class="form-content">
        <div class="row">
            <div class="col-md-12 mb-3">
                @include(
                    'pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.anamnesis_keperawatan_sirmed',
                    [
                        'section' => '#rin_perawat',
                        'anak' => 'true',
                    ]
                )
            </div>
            <div class="col-md-12">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.intra_post_natal')
            </div>
        </div>
        <div class="col-md-12 mb-3">
            @include(
                'pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.tanda_vital',
                [
                    'section' => '#rin_perawat',
                    'page' => 'perawat',
                    'neonatus' => 'true',
                    // 'editableFields' => [
                    //     'tv_keu',
                    //     'tv_gcs_e',
                    //     'tv_gcs_v',
                    //     'tv_gcs_m',
                    //     'tv_bb',
                    //     'tv_tb',
                    // ],
                ]
            )
        </div>
        <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.pemeriksaan_fisik_perawat_neonatus',['section' => '#rin_perawat'])
        </div>
        <div class="col-md-12 mb-3">
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.anamnesis_hubungan_status_psikososial',['section' => '#rin_perawat','kunjungan' => $kunjungan ?? $list['kunjungan']])
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group mb-2">
                <h5 class="mb-0 text-success">
                    <strong>SKRINING GIZI</strong>
                </h5>
            </div>
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.skrining_gizi_strong_kid', ['section' => '#rin_perawat'])
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group mb-2">
                <h5 class="mb-0 text-success">
                    <strong>SKRINING RESIKO JATUH</strong>
                </h5>
            </div>
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.skrining_resiko_jatuh_humpty_dumpty', ['section' => '#rin_perawat'])
        </div>
        <div class="col-md-12 mb-3">
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group mb-2">
                        <h5 class="mb-0 text-success">
                            <strong>SKRINING NYERI</strong>
                        </h5>
                    </div>
                    @include('pages.v2.medicalrecord.detail.form.pengkajian.components.skrining_nyeri',
                        [
                            'section' => '#rin_perawat',
                            'metodeNyeri' => ['nips']
                        ]
                    )
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.kebutuhan_edukasi',['section' => '#rin_perawat'])
        </div>
        <div class="col-md-12">
            <h4 class="text-danger">Hasil Pemeriksaan Penunjang</h4>
            <div class="mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.pemeriksaan_lab')
            </div>
            <div class="mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.pemeriksaan_rad')
            </div>
        </div>
        <div class="col-md-12 mb-3">
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.masalah_keperawatan',
                [
                    'section' => '#rin_perawat',
                    'form' => 'neonatus' // pilihan = 'dewasa' / 'anak' / 'neonatus' / 'obsgyn'
                ]
            )
        </div>
        <div class="col-md-12">
            @include('pages.v2.medicalrecord.detail.form.pengkajian.components.discharge_planning',['section' => '#rin_perawat'])
        </div>
    </div>

    @include(
        'pages.v2.medicalrecord.detail.form.finalisasi',
        [
            'jenis' => 'ranap_neonatus',
            'role' => 'perawat',
            'sub' => 'PERAWAT',
            'formKey' => 'rin_perawat',
            'kunjungan' => $kunjungan ?? $list['kunjungan'],
        ]
    )
</div>

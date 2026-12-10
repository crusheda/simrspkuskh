<div class="form-wrapper" id="form_ranap_anak_dokter">
    <h1 class="display-6 mb-1 fs-27 fw-bold"><center>PENGKAJIAN AWAL MEDIS <b class="text-danger">RAWAT INAP</b> <b class="text-warning">ANAK</b></center></h1>
    <h1 class="display-6 mb-4 fs-18"><center>(<a class="text-danger">Diisi Oleh Dokter</a>)</center></h1>
    <div class="form-content">
        <div class="row">
            <div class="col-md-12 mb-3">
                @include(
                    'pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.anamnesis_sirmed',
                    [
                        'section' => '#riA_dokter',
                        'anak' => 'true',
                    ]
                )
            </div>
            <div class="col-md-12 mb-3">
                @include(
                    'pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.tanda_vital',
                    [
                        'section' => '#riA_dokter',
                        'page' => 'dokter',
                        'editableFields' => [
                            // 'tv_keu',
                            // 'tv_gcs_e',
                            // 'tv_gcs_v',
                            // 'tv_gcs_m',
                            // 'tv_td_up',
                            // 'tv_td_down',
                            // 'tv_nadi',
                            // 'tv_nadi_cb',
                            // 'tv_nafas',
                            // 'tv_nafas_cb',
                            // 'tv_suhu',
                            // 'tv_spo2',
                            'tv_bb',
                            'tv_tb',
                        ],
                    ]
                )
            </div>
            <div class="col-md-12">
                <h4 class="mb-3 text-danger">Pemeriksaan Fisik</h4>
                <div class="mb-3">
                    @include('pages.v2.medicalrecord.detail.form.pengkajian.components.rawat_inap.pemeriksaan_fisik_dokter',['section' => '#riA_dokter'])
                </div>
                {{-- <div class="mb-3">
                    @include(
                        'pages.v2.medicalrecord.detail.form.pengkajian.components.pemeriksaan_anatomi',
                        [
                            'section' => '#riA_dokter',
                            'metodePemeriksaan' => [
                                'mata',
                                'tenggorokan',
                                'leher',
                                'dada',
                                'perut',
                                'status_lokalis'
                            ]
                        ]
                    )
                </div> --}}
            </div>
            <div class="col-md-12 mb-3">
                <h4 class="text-danger">Hasil Pemeriksaan Penunjang</h4>
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.pemeriksaan_penunjang')
            </div>
            <div class="col-md-12">
                <h4 class="text-danger">Diagnosis (<b class="text-warning">ICD</b>)</h4>
                <div class="mb-3">
                    @include('pages.v2.medicalrecord.detail.form.pengkajian.components.diagnosis_icd')
                </div>
            </div>
            <div class="col-md-12">
                <div class="mb-3">
                    @include('pages.v2.medicalrecord.detail.form.pengkajian.components.prosedur_icd')
                </div>
            </div>
            <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.tata_laksana_terapi',['section' => '#riA_dokter'])
            </div>
            <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.target_terapi',['section' => '#riA_dokter'])
            </div>
            <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.plan_tata_laksana_penunjang',['section' => '#riA_dokter'])
            </div>
            <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.rencana_konsultasi',['section' => '#riA_dokter'])
            </div>
            <div class="col-md-12 mb-3">
                @include('pages.v2.medicalrecord.detail.form.pengkajian.components.kriteria_pulang',['section' => '#riA_dokter'])
            </div>
        </div>
    </div>

    @include('pages.v2.medicalrecord.detail.form.finalisasi', [
        'jenis' => 'ranap_anak',
        'role' => 'dokter',
        'formKey' => 'ria_dokter',
        'form' => 'pengkajian-ranap-anak',
        'sub' => 'DOKTER',
        'kunjungan' => $list['kunjungan'],
    ])

</div>

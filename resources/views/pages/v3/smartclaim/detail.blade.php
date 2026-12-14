@section('title', 'Smart Claim')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Smart Claim')

<script>
    (function () {
        const params = new URLSearchParams(window.location.search);

        if (params.get('workspace') === '1') {
            document.documentElement.classList.add('claim-workspace-frame');
            document.body.classList.add('claim-workspace-frame');
        }
    })();
</script>

<div class="claim-frame-content claim-detail-workspace">
    <div class="container-fluid claim-detail-container">

        <!-- [ Main Content ] start -->
        <div class="row">
            {{-- <div class="col-md-12">
                @include('pages.v3.smartclaim.ai.panel', [
                    'aiMode' => 'regular',
                ])
            </div> --}}
            <div class="col-md-12">
                @if ($list['show']->JENIS_KUNJUNGAN == 'KONSUL')
                    @if ($list['show']->RUANGAN_KONSUL && $list['show']->DOKTER_KONSUL && $list['show']->NO_KUNJUNGAN_KONSUL && $list['show']->TGL_KUNJUNGAN_KONSUL)
                        <div class="alert alert-warning d-flex align-items-center justify-content-between p-1 ps-2" role="alert">
                            <div>
                                <i class="ri-alert-line fs-20 me-2"></i> Kunjungan Pasien <span class="badge bg-warning badge-sm ms-1 me-1">KONSUL</span>
                                Dari Ruangan {{ $list['show']->RUANGAN_KONSUL }} Oleh <b class="ms-1 me-1"><u>{{ $list['show']->DOKTER_KONSUL }}</u></b> Pada {{ \Carbon\Carbon::parse($list['show']->TGL_KUNJUNGAN_KONSUL)->translatedFormat('d F Y \P\u\k\u\l H:i:s') }} WIB
                            </div>
                            <a
                                href="{{ url('/v3/smartclaim/' . rawurlencode($list['show']->NO_KUNJUNGAN_KONSUL)) }}"
                                class="btn btn-warning btn-sm py-1"
                                data-main-visit="{{ $list['show']->NO_KUNJUNGAN_KONSUL }}"
                                onclick="openMainClaimVisit(this, event)"
                            >
                                <i class="ri-file-lock-line fs-20 me-1"></i>
                                Lihat Klaim Berkas Kunjungan Utama
                            </a>
                        </div>
                    @else
                        <div class="alert alert-warning d-flex align-items-center" role="alert">
                            <i class="ri-alert-line me-2"></i> Kunjungan <span class="badge bg-warning-subtle text-warning border border-warning-subtle badge-sm ms-1 me-1">KONSUL</span> Pasien
                        </div>
                    @endif
                @else
                    {{-- <div class="alert alert-success d-flex align-items-center" role="alert">
                        <i class="ri-shield-check-line me-2"></i> Kunjungan <span class="badge bg-primary badge-sm ms-1 me-1">UTAMA</span> Pasien
                    </div> --}}
                @endif
            </div>
            <div class="col-md-3">
                <div class="card mb-3 rounded-4">
                    <div class="card-header m-2 p-3 d-flex align-items-center gap-2 bg-teal text-white rounded-4">
                        <div class="mb-0 flex-shrink-0 form-check d-flex align-items-center">
                            <input class="form-check-input" type="checkbox" id="ck_all" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Centang Semua Berkas Klaim Langsung" onchange="checkAll(this)">
                            <label class="form-check-label ms-2"><b>Centang Semua&nbsp;<b class="text-danger fs-16">*</b></b></label>
                        </div>
                        <h6 class="mb-0 flex-grow-1 text-end text-white"><i class="ti ti-sort-descending-2 me-1"></i> Pilihan Berkas</h6>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_individual" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ individual('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Individual</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_sep" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ sep('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">SEP</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_resume" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ resume('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Resume Medis</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_billing" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ billing('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Billing</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_laboratorium" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ laboratorium('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Laboratorium</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_radiologi" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ radiologi('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Radiologi</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_triage" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ triage('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Triage IGD</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border bottom-0">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_operasi" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ operasi('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">Laporan Operasi</a>
                    </div>
                    <div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border">
                        <div class="input-group">
                            <input class="form-check-input" type="checkbox" id="ck_skdp" style="width: 2em;height: 2.2em;margin-top:0px;cursor:pointer;"
                            data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ceklist Berkas Klaim" onchange="if(this.checked){ skdp('{{ $list['KUNJUNGAN'] }}'); }
                            else {$('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);}" disabled>
                        </div>
                        <a class="text-nowrap mt-1 text-muted">SKDP</a>
                    </div>
                    <div id="dokumen_tambahan"></div>
                    <div id="dokumen_rehab"></div>
                    <div id="dokumen_konsul"></div>
                    <div id="footer_submit"></div>
                </div>
            </div>
            <div class="col-md-9">
                <div id="alert_verif"></div>
                <div class="card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between py-3">
                        <div>
                            <h6 class="mb-2">Preview Berkas Klaim</h6>
                            <small class="m-0">Pilih daftar berkas di bilah menu kiri</small>
                        </div>
                        <div id="btn-refresh-klaim"></div>
                        {{-- <div class="dropdown">
                            <a class="avtar avtar-xs btn-link-secondary dropdown-toggle arrow-none" href="#" data-bs-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false"><i class="material-icons-two-tone f-18">more_vert</i></a>
                            <div class="dropdown-menu dropdown-menu-end" style="">
                                <a class="dropdown-item" href="#">Build</a>
                                <a class="dropdown-item" href="#">Compile</a>
                            </div>
                        </div> --}}
                    </div>
                    <div class="card-body align-middle" id="preview">
                        @if ($list['klaim'])
                            <iframe
                                src="/api/klaim/{{ $list['klaim']->tahun }}/{{ $list['klaim']->bulan }}/{{ $list['klaim']->nomor }}/pdf/{{ $list['klaim']->sep }}?t={{ time() }}"
                                width="100%"
                                height="650px"
                                frameborder="0">
                            </iframe>
                        @else
                            Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                        @endif
                    </div>
                </div>
                <div class="accordion card" id="verif_accordion" hidden>
                    <div class="accordion-item mb-0">
                        <h6 class="accordion-header" id="headingOne">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#verif_collapse" aria-expanded="true" aria-controls="verif_collapse">
                                <i class="ti ti-clipboard-check me-2"></i> Catatan Verifikasi Berkas <span class="badge bg-secondary text-white ms-2"><a id="jumlah_catatan">0</a>&nbsp; Catatan</span>
                            </button>
                        </h6>
                        <div id="verif_collapse" class="accordion-collapse p-3 collapse show" aria-labelledby="headingOne" data-bs-parent="#verif_accordion">
                            <div class="row border-bottom mb-3">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <textarea name="content" class="form-control" id="catatan_add"></textarea>
                                    </div>
                                </div>
                                <div class="col-md-12 d-flex align-items-center justify-content-between gap-2 mt-3 mb-2">
                                    <button
                                        type="button"
                                        class="btn btn-subtle-warning border border-dashed btn-sm flex-shrink-0"
                                        onclick="verify()"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        title="Refresh Data Catatan"
                                    >
                                        <i class="fas fa-sync me-1"></i> Refresh Catatan
                                    </button>
                                    <div class="d-flex flex-grow-1 gap-2" style="max-width: 500px;">
                                        <div class="flex-grow-1">
                                            <select
                                                class="form-select"
                                                id="unit_add"
                                                multiple
                                                data-placeholder="Pilih Unit Tujuan"
                                            ></select>
                                        </div>

                                        <button
                                            type="button"
                                            class="btn btn-danger text-nowrap"
                                            onclick="tambahCatatan()"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="bottom"
                                            title="Tambah Catatan Baru"
                                            id="btn-tambah"
                                        >
                                            <i class="fas fa-sticky-note me-1"></i> Tambah Catatan
                                        </button>
                                    </div>
                                </div>
                                <small class="text-center mb-2"><i class="fas fa-sort-amount-down me-1"></i> <a><b>Data di bawah diurutkan berdasarkan <code>Tanggal Catatan Terakhir</code> ditambahkan</b></a></small>
                            </div>
                            <div class="row" id="daftar_catatan">
                                <div class="d-flex justify-content-center">
                                    <div class="spinner-grow spinner-grow-sm me-2" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div> <a class="align-middle text-dark">Memproses Data Catatan..</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- [ Main Content ] end -->

        <div class="modal animate__animated animate__rubberBand fade" id="upload" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Upload Berkas Tambahan
                        </h6>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="id_upload" hidden>
                        <div class="alert alert-secondary alert-dismissible fade show" role="alert">
                            <small>
                                <i class="ti ti-arrow-narrow-right text-primary me-1"></i> Batas maksimal upload berkas adalah <b><u>1 mb</u></b> dan berformat <b>PDF</b> atau <b>Image (JPG/PNG)</b> <br>
                                <i class="ti ti-arrow-narrow-right text-primary me-1"></i> Untuk Mengupload 3 berkas maka silakan untuk melakukan upload pada masing-masing berkas satu persatu <br>
                                <i class="ti ti-arrow-narrow-right text-primary me-1"></i> Pada kolom isian Nama / Jenis Berkas, isikan Penamaan berkas contoh : Hasil EKG, dll <br>
                                <i class="ti ti-arrow-narrow-right text-primary me-1"></i> Isian-isian di bawah bersifat Wajib diisi atau tidak boleh dikosongi

                            </small>
                        </div>
                        <div class="form-group mb-3">
                            <input type="text" class="form-control" id="nama_tambahan" placeholder="Tuliskan Nama / Jenis Berkas * (e.g. Hasil EKG / dll)">
                        </div>
                        <div class="form-group">
                            <input type="file" class="form-control" id="filex">
                        </div>
                    </div>
                    <div class="col-12 text-center mb-4">
                        <button type="submit" id="btn-upload-proses" class="btn btn-primary me-sm-3 me-1" onclick="prosesUpload()"><i class="fa fa-upload me-1" style="font-size:13px"></i> Upload</button>
                        <button type="reset" class="btn btn-subtle-secondary" data-bs-dismiss="modal" aria-label="Close">Batal <i class="fa fa-times ms-1" style="font-size:13px"></i></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal animate__animated animate__rubberBand fade" id="hapusTambahan" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Hapus Berkas Tambahan
                        </h6>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="id_hapus_tambahan" hidden>
                        <p style="text-align: justify;">Perhatian, saat ini Anda akan melakukan penghapusan Berkas Tambahan Klaim (ID#<a class="text-danger" id="tx_hapus_tambahan"></a>), lakukanlah dengan hati-hati. Ceklis dibawah untuk melanjutkan penghapusan.</p>
                        <label class="switch">
                            <input type="checkbox" class="switch-input" id="setujuhapustambahan">
                            <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                            </span>
                            <span class="switch-label">Anda siap menerima Risiko</span>
                        </label>
                    </div>
                    <div class="col-12 text-center mb-4">
                        <button type="submit" id="btn-hapus-tambahan" class="btn btn-danger me-sm-3 me-1" onclick="prosesHapusTambahan()"><i class="fa fa-trash me-1" style="font-size:13px"></i> Hapus</button>
                        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="modal" aria-label="Close"><i class="fa fa-times me-1" style="font-size:13px"></i> Batal</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal animate__animated animate__rubberBand fade" id="hapusRehab" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Hapus Berkas Rehabilitasi Medik
                        </h6>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="id_hapus_rehab" hidden>
                        <p style="text-align: justify;">Perhatian, saat ini Anda akan melakukan penghapusan Berkas Rehabilitasi Medik untuk Klaim (ID#<a class="text-danger" id="tx_hapus_rehab"></a>), lakukanlah dengan hati-hati. Ceklis dibawah untuk melanjutkan penghapusan.</p>
                        <label class="switch">
                            <input type="checkbox" class="switch-input" id="setujuhapusrehab">
                            <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                            </span>
                            <span class="switch-label">Anda siap menerima Risiko</span>
                        </label>
                    </div>
                    <div class="col-12 text-center mb-4">
                        <button type="submit" id="btn-hapus-rehab" class="btn btn-danger me-sm-3 me-1" onclick="prosesHapusRehab()"><i class="fa fa-trash me-1" style="font-size:13px"></i> Hapus</button>
                        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="modal" aria-label="Close"><i class="fa fa-times me-1" style="font-size:13px"></i> Batal</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal animate__animated animate__rubberBand fade" id="hapus" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Hapus Klaim
                        </h6>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="id_hapus" hidden>
                        <p style="text-align: justify;">Perhatian, saat ini Anda akan melakukan penghapusan Berkas Klaim (ID#<a class="text-danger" id="tx_hapus"></a>), lakukanlah dengan hati-hati. Ceklis dibawah untuk melanjutkan penghapusan.</p>
                        <label class="switch">
                            <input type="checkbox" class="switch-input" id="setujuhapus">
                            <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                            </span>
                            <span class="switch-label">Anda siap menerima Risiko</span>
                        </label>
                    </div>
                    <div class="col-12 text-center mb-4">
                        <button type="submit" id="btn-hapus-klaim" class="btn btn-danger me-sm-3 me-1" onclick="prosesHapus()"><i class="fa fa-trash me-1" style="font-size:13px"></i> Hapus</button>
                        <button type="reset" class="btn btn-outline-secondary" data-bs-dismiss="modal" aria-label="Close"><i class="fa fa-times me-1" style="font-size:13px"></i> Batal</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal animate__animated animate__rubberBand fade"
            id="ubahCatatan"
            tabindex="-1"
            aria-hidden="true"
            data-bs-backdrop="static">

            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered modal-xl">
                <div class="modal-content">

                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Ubah Catatan Klaim
                        </h6>
                    </div>

                    <div class="modal-body">
                        <input type="hidden" id="id_ubah_catatan">

                        <div class="mb-3">
                            <label for="unit_edit" class="form-label">
                                Unit Tujuan
                            </label>

                            <select class="form-select"
                                id="unit_edit"
                                multiple>
                            </select>
                        </div>

                        <div>
                            <label for="catatan_edit" class="form-label">
                                Catatan
                            </label>

                            <textarea name="content"
                                class="form-control"
                                id="catatan_edit"></textarea>
                        </div>
                    </div>

                    <div class="col-12 text-center mb-4">
                        <button type="button"
                            id="btn-ubah-catatan"
                            class="btn btn-primary me-sm-3 me-1"
                            onclick="prosesUbahCatatan()">
                            <i class="fa fa-edit me-1" style="font-size:13px"></i>
                            Ubah
                        </button>

                        <button type="button"
                            class="btn btn-subtle-secondary"
                            data-bs-dismiss="modal">
                            <i class="fa fa-times me-1" style="font-size:13px"></i>
                            Batal
                        </button>
                    </div>

                </div>
            </div>
        </div>
        <div class="modal animate__animated animate__rubberBand fade" id="hapusCatatan" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-simple modal-add-new-address modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title">
                            Form Hapus Catatan Klaim
                        </h6>
                    </div>
                    <div class="modal-body">
                        <input type="text" id="id_hapus_catatan" hidden>
                        <p style="text-align: justify;">Perhatian, saat ini Anda akan melakukan penghapusan Catatan dari Berkas Klaim tsb (ID#<a class="text-danger" id="tx_hapus_catatan"></a>),
                            lakukanlah dengan hati-hati. Ceklis dibawah untuk melanjutkan penghapusan.</p>
                        <label class="switch">
                            <input type="checkbox" class="switch-input" id="setujuhapuscatatan">
                            <span class="switch-toggle-slider">
                            <span class="switch-on"></span>
                            <span class="switch-off"></span>
                            </span>
                            <span class="switch-label">Anda siap menerima Risiko</span>
                        </label>
                    </div>
                    <div class="col-12 text-center mb-4">
                        <button type="submit" id="btn-hapus-catatan" class="btn btn-danger me-sm-3 me-1" onclick="prosesHapusCatatan()"><i class="fa fa-trash me-1" style="font-size:13px"></i> Hapus</button>
                        <button type="reset" class="btn btn-subtle-secondary" data-bs-dismiss="modal" aria-label="Close"><i class="fa fa-times me-1" style="font-size:13px"></i> Batal</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            var editorCatatanTambah; // global variable
            var editorCatatanEdit; // global variable

            let $unitAddSelect2;
            let $unitEditSelect2;
            let daftarRoles = [];

            $(document).ready(function() {
                const listCheckbox = [
                    '#ck_individual',
                    '#ck_resume',
                    '#ck_sep',
                    '#ck_skdp',
                    '#ck_billing',
                    '#ck_laboratorium',
                    '#ck_radiologi',
                    '#ck_triage',
                    '#ck_operasi'
                ];
                // Tambahkan event handler ke semua checkbox individu (CK ALL)
                $(listCheckbox.join(',')).on('change', function() {
                    const allUnchecked = listCheckbox.every(selector => !$(selector).prop('checked'));
                    if (allUnchecked) {
                        $('#ck_all').prop('checked', false).prop('disabled', false);
                    }
                });
                // $('#catatan_add').each(function() {
                //     ClassicEditor.create(this)
                //         .catch(function(error) {
                //             console.error(error);
                //         });
                // });

                // INIT SELECT2 MULTIPLE UNIT TUJUAN
                initSelect2Unit();

                ClassicEditor.create(document.querySelector('#catatan_add'), {
                        placeholder: 'Silakan isi catatan klaim di sini...'
                    })
                    .then(editor => {
                        editorCatatanTambah = editor;
                    })
                    .catch((error) => {
                        console.error(error);
                });
                if ($('#catatan_edit').length) {
                    ClassicEditor.create(document.querySelector('#catatan_edit'))
                        .then(editor => {
                            editorCatatanEdit = editor; // simpan instance di variabel global
                        })
                        .catch(error => {
                            console.error(error);
                        });
                }
                            $('[data-back-button]').on('click keydown', function(event) {
                    if (event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ') {
                        return;
                    }

                    if (event.type === 'keydown') {
                        event.preventDefault();
                    }

                    // Saat halaman berada dalam iframe workspace, tutup tab aktif pada parent.
                    try {
                        if (window.parent !== window && window.parent.ClaimWorkspace) {
                            const activeTab = window.parent.ClaimWorkspace.getActiveTab();
                            if (activeTab) {
                                window.parent.ClaimWorkspace.closeTab(activeTab.tabId);
                                return;
                            }
                        }
                    } catch (error) {
                        console.warn('Tidak dapat mengakses parent workspace:', error);
                    }

                    if (window.history.length > 1) {
                        window.history.back();
                    } else {
                        window.location.assign('/v3/smartclaim');
                    }
                });
                verify();
            });

            async function openMainClaimVisit(element, event) {
                event?.preventDefault();

                const nomorKunjungan = String(
                    element?.dataset?.mainVisit || ''
                ).trim();

                if (!nomorKunjungan) {
                    if (window.iziToast) {
                        window.iziToast.warning({
                            title: 'Informasi',
                            message: 'Nomor kunjungan utama tidak tersedia.',
                            position: 'topRight',
                        });
                    } else {
                        alert('Nomor kunjungan utama tidak tersedia.');
                    }

                    return false;
                }

                const workspace = window.parent?.ClaimWorkspace;

                // =====================================================
                // VALIDASI CLAIM WORKSPACE PARENT
                // =====================================================
                if (
                    window.parent === window ||
                    !workspace ||
                    typeof workspace.openClaim !== 'function'
                ) {
                    window.location.href = element.href;
                    return false;
                }

                // =====================================================
                // URL ENDPOINT METADATA KUNJUNGAN UTAMA
                // =====================================================
                const metadataUrl = @js(
                    route(
                        'v3.smartclaim.metadata-kunjungan',
                        ['kunjungan' => '__KUNJUNGAN__']
                    )
                ).replace(
                    '__KUNJUNGAN__',
                    encodeURIComponent(nomorKunjungan)
                );

                // =====================================================
                // LOADING FEEDBACK
                // =====================================================
                // if (window.iziToast) {
                //     window.iziToast.info({
                //         title: 'Memuat',
                //         message: 'Mengambil metadata kunjungan utama...',
                //         position: 'topRight',
                //         timeout: 1500,
                //     });
                // }

                try {
                    // =================================================
                    // FETCH METADATA KUNJUNGAN UTAMA
                    // =================================================
                    const response = await fetch(metadataUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success || !result.metadata) {
                        throw new Error(
                            result.message ||
                            'Gagal mengambil metadata kunjungan utama.'
                        );
                    }

                    const metadata = result.metadata;

                    // =================================================
                    // VALIDASI KONSISTENSI NOMOR KUNJUNGAN
                    // =================================================
                    if (
                        String(result.kunjungan) !== String(nomorKunjungan) ||
                        String(metadata.nomorKunjungan) !== String(nomorKunjungan)
                    ) {
                        throw new Error(
                            'Nomor kunjungan dan metadata tidak sesuai.'
                        );
                    }

                    // =================================================
                    // PASTIKAN METADATA KUNJUNGAN UTAMA
                    // =================================================
                    metadata.jenisKunjungan = 'UTAMA';

                    // =================================================
                    // BUKA CLAIM WORKSPACE
                    // =================================================
                    const berhasil = workspace.openClaim(
                        nomorKunjungan,
                        'smart_claim',
                        metadata,
                        {
                            replaceMetadata: true
                        }
                    );

                    if (!berhasil) {
                        throw new Error(
                            'Claim Workspace gagal membuka kunjungan utama.'
                        );
                    }

                    // if (window.iziToast) {
                    //     window.iziToast.success({
                    //         title: 'Berhasil',
                    //         message: 'Metadata kunjungan utama berhasil dimuat.',
                    //         position: 'topRight',
                    //         timeout: 2000,
                    //     });
                    // }

                    return true;

                } catch (error) {
                    console.error(
                        '[SmartClaim] Gagal membuka kunjungan utama:',
                        error
                    );

                    if (window.iziToast) {
                        window.iziToast.error({
                            title: 'Gagal',
                            message: error.message ||
                                'Gagal memuat metadata kunjungan utama.',
                            position: 'topRight',
                        });
                    } else {
                        alert(
                            error.message ||
                            'Gagal memuat metadata kunjungan utama.'
                        );
                    }

                    return false;
                }
            }

            /**
             * SELECT2 UNIT TUJUAN
             * Select multiple untuk unit tujuan catatan klaim.
             */
            function initSelect2Unit() {
                $unitAddSelect2 = $('#unit_add');
                $unitEditSelect2 = $('#unit_edit');

                // SELECT2 UNIT ADD
                if ($unitAddSelect2.length) {

                    // Hindari inisialisasi ganda
                    if ($unitAddSelect2.hasClass('select2-hidden-accessible')) {
                        $unitAddSelect2.select2('destroy');
                    }

                    $unitAddSelect2.select2({
                        width: '100%',
                        placeholder: 'Pilih Unit Tujuan',
                        allowClear: true,
                        closeOnSelect: false,
                        minimumResultsForSearch: 0,

                        language: {
                            noResults: function () {
                                return 'Unit tidak ditemukan';
                            },

                            searching: function () {
                                return 'Mencari unit...';
                            }
                        }
                    });
                }

                // SELECT2 UNIT EDIT
                if ($unitEditSelect2.length) {

                    // Hindari inisialisasi ganda
                    if ($unitEditSelect2.hasClass('select2-hidden-accessible')) {
                        $unitEditSelect2.select2('destroy');
                    }

                    $unitEditSelect2.select2({
                        width: '100%',
                        placeholder: 'Pilih Unit Tujuan',
                        allowClear: true,
                        closeOnSelect: false,
                        minimumResultsForSearch: 0,

                        // Agar dropdown Select2 tampil di dalam modal Bootstrap
                        dropdownParent: $('#ubahCatatan'),

                        language: {
                            noResults: function () {
                                return 'Unit tidak ditemukan';
                            },

                            searching: function () {
                                return 'Mencari unit...';
                            }
                        }
                    });
                }
            }

            function getNamaUnit(unit) {
                if (!unit) {
                    return [];
                }

                // Handle JSON string
                if (typeof unit === 'string') {
                    try {
                        unit = JSON.parse(unit);
                    } catch (e) {
                        return [];
                    }
                }

                // Handle double encoded JSON
                if (typeof unit === 'string') {
                    try {
                        unit = JSON.parse(unit);
                    } catch (e) {
                        return [];
                    }
                }

                if (!Array.isArray(unit)) {
                    return [];
                }

                return unit
                    .map(function(id) {
                        const role = daftarRoles.find(function(role) {
                            return Number(role.id) === Number(id);
                        });

                        return role ? role.name : null;
                    })
                    .filter(Boolean);
            }

            function updateHeaderVerifikasi(kunjungan, terverifikasi) {
                if (window.parent === window) return;

                const verified = [
                    true, 1, '1', 'true', 'yes'
                ].includes(
                    typeof terverifikasi === 'string'
                        ? terverifikasi.toLowerCase()
                        : terverifikasi
                );

                window.parent.postMessage({
                    type: 'CLAIM_VERIFICATION_UPDATED',
                    kunjungan: String(kunjungan),
                    verifikasi: verified
                }, window.location.origin);
            }

            function verify() {
                var kunjungan = "{{ $list['KUNJUNGAN'] }}";
                $('#daftar_catatan').empty()
                    .append(`<div class="d-flex justify-content-center">
                                <div class="spinner-grow spinner-grow-sm me-2" role="status">
                                    <span class="sr-only">Loading...</span>
                                </div> <a class="align-middle text-dark">Memproses Data Catatan..</a>
                            </div>`);
                $.ajax({
                    url: `/api/klaim/${kunjungan}/data`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {

                        // UPDATE STATUS BADGE HEADER
                        updateHeaderVerifikasi(
                            kunjungan,
                            res.show ? res.show.verif : false
                        );

                        // ISI ROLES SELECT
                        if (Array.isArray(res.roles)) {
                            // ISI OPTIONS SELECT2 UNIT TUJUAN
                            if (Array.isArray(res.roles)) {

                                daftarRoles = res.roles;

                                // UNIT ADD
                                $unitAddSelect2.empty();

                                res.roles.forEach(function(role) {
                                    const option = new Option(
                                        role.name,
                                        String(role.id),
                                        false,
                                        false
                                    );

                                    $unitAddSelect2.append(option);
                                });

                                $unitAddSelect2
                                    .val(null)
                                    .trigger('change');


                                // UNIT EDIT
                                $unitEditSelect2.empty();

                                res.roles.forEach(function(role) {
                                    const option = new Option(
                                        role.name,
                                        String(role.id),
                                        false,
                                        false
                                    );

                                    $unitEditSelect2.append(option);
                                });

                                $unitEditSelect2
                                    .val(null)
                                    .trigger('change');
                            }
                        }

                        // REFRESH HALAMAN
                        if (!res.show) {
                            $('#alert_verif').empty();
                            $('#ck_sep').prop('checked', false).prop('disabled', false);
                            $('#ck_resume').prop('checked', false).prop('disabled', false);
                            $('#ck_skdp').prop('checked', false).prop('disabled', false);
                            $('#ck_individual').prop('checked', false).prop('disabled', false);
                            $('#ck_billing').prop('checked', false).prop('disabled', false);
                            $('#ck_laboratorium').prop('checked', false).prop('disabled', false);
                            $('#ck_radiologi').prop('checked', false).prop('disabled', false);
                            $('#ck_triage').prop('checked', false).prop('disabled', false);
                            $('#ck_operasi').prop('checked', false).prop('disabled', false);

                            submit = ``;
                            submit += `<div class="card-footer p-3">
                                            <div class="d-flex justify-content-between">`;
                            submit += `         <button class="btn btn-subtle-warning" onclick="clearCheckbox()"><i class="ti ti-eraser me-1"></i> Clear</button>
                                                <button class="btn btn-primary" onclick="prosesSubmit('${kunjungan}')" id="btn-submit">Submit Berkas <i class="fas fa-paper-plane ms-1"></i></button>`;
                            submit += `     </div>
                                        </div>`;
                            $('#footer_submit').empty().append(submit);

                            // DOKUMEN TAMBAHAN
                            $('#dokumen_tambahan').empty();
                            tambahan = ``;
                            // console.log(res.file);
                            res.file.forEach(item => {
                                if (item.jenis == 10) {
                                    tambahan += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border"  style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-1" style="font-size:13px"></i> Lihat</button></li>
                                                            <li><button class="dropdown-item text-danger" id="btn-hapus-tambahan${item.id}" onclick="hapusTambahan(${item.id})"><i class="fas fa-trash me-1" style="font-size:13px"></i> Hapus</button></li>
                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan ?? '<b class="text-warning"><s>Tidak Ada Nama</s></b>'}</a>
                                                </div>`;
                                }
                            });
                            $('#dokumen_tambahan').append(tambahan);

                            // DOKUMEN REHABILITASI MEDIK
                            $('#dokumen_rehab').empty();
                            rehab = ``;
                            res.file.forEach(item => {
                                if (item.jenis == 11) {
                                    rehab += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border" style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                            <li><button class="dropdown-item text-danger" id="btn-hapus-rehab${item.id}" onclick="hapusRehab(${item.id})"><i class="fas fa-trash me-2"></i> Hapus</button></li>
                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan}</a>
                                                </div>`;
                                }
                            });
                            $('#dokumen_rehab').append(rehab);

                            // DOKUMEN KONSUL
                            $('#dokumen_konsul').empty();
                            konsul = ``;
                            res.file.forEach(item => {
                                if (item.jenis == 12) {
                                    konsul += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border" style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                            <li><button class="dropdown-item text-danger" id="btn-hapus-konsul${item.id}" onclick="hapusKonsul(${item.id})"><i class="fas fa-trash me-2"></i> Hapus</button></li>
                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan}</a>
                                                </div>`;
                                }
                            });
                            $('#dokumen_konsul').append(konsul);

                            // REFRESH CATATAN
                            $('#verif_accordion').prop('hidden',false);
                            if (res.catatan.length != 0) {
                                // console.log('sampai sini');
                                $('#jumlah_catatan').text(res.catatan.length);
                                $('#daftar_catatan').empty();
                                res.catatan.forEach(item => {
                                    // $('#daftar_catatan')
                                    //     .append(`<div class="col-md-12 border border-top-0 border-start-0 border-end-0 mb-3">
                                    //                 <div class="row">
                                    //                     <div class="col">
                                    //                         <div class="">
                                    //                             <h4 class="d-inline-block">${item.NAMAPEGAWAI} ${item.solved == 0?'<span class="badge text-bg-danger p-1">Belum Terselesaikan</span>':'<span class="badge text-bg-success p-1">Terselesaikan</span>'}</h4>
                                    //                             <p class="text-muted">${moment(item.updated_at).locale('id').fromNow()} (${moment(item.updated_at).locale('id').format('D MMMM YYYY, [Pukul] HH:mm [WIB]')})</p>
                                    //                         </div>
                                    //                     </div>
                                    //                     <div class="col-auto">
                                    //                         <ul class="list-unstyled mb-0">
                                    //                             ${item.solved == 0?
                                    //                                 `<li class="d-inline-block f-20 me-2">
                                    //                                     <a href="javascript: void(0);" data-bs-toggle="tooltip" title="Ubah Catatan" class="text-warning" onclick="ubahCatatan(${item.id})">
                                    //                                         <i class="fas fa-edit"></i>
                                    //                                     </a>
                                    //                                 </li>
                                    //                                 <li class="d-inline-block f-20">
                                    //                                     <a href="javascript: void(0);" data-bs-toggle="tooltip" title="Hapus Catatan" class="text-danger" onclick="hapusCatatan(${item.id})">
                                    //                                         <i class="fas fa-trash"></i>
                                    //                                     </a>
                                    //                                 </li>`
                                    //                             :
                                    //                                 `<li class="d-inline-block f-20 me-2">
                                    //                                     <a href="javascript: void(0);" class="text-secondary">
                                    //                                         <i class="fas fa-edit"></i>
                                    //                                     </a>
                                    //                                 </li>
                                    //                                 <li class="d-inline-block f-20">
                                    //                                     <a href="javascript: void(0);" class="text-secondary">
                                    //                                         <i class="fas fa-trash"></i>
                                    //                                     </a>
                                    //                                 </li>`
                                    //                             }

                                    //                         </ul>
                                    //                     </div>
                                    //                 </div>
                                    //                 <div>
                                    //                     <p>${item.deskripsi?item.deskripsi:'-'}</p>
                                    //                 </div>
                                    //             </div>`);
                                    var namaUnit = getNamaUnit(item.unit);
                                    $('#daftar_catatan').append(`
                                        <div class="col-md-12 border border-top-0 border-start-0 border-end-0 mb-3">
                                            <div class="row">
                                                <div class="col">
                                                    <div>
                                                        <h6 class="d-inline-block me-1">
                                                            ${item.NAMAPEGAWAI}
                                                            ${
                                                                item.solved == 0
                                                                    ? '<span class="badge badge-sm text-bg-danger py-1">Belum Terselesaikan</span>'
                                                                    : '<span class="badge badge-sm text-bg-success py-1">Terselesaikan</span>'
                                                            }
                                                        </h6>

                                                        <p class="text-muted mb-2">
                                                            ${moment(item.updated_at).locale('id').fromNow()}
                                                            (${moment(item.updated_at).locale('id').format('D MMMM YYYY, [Pukul] HH:mm [WIB]')})
                                                        </p>

                                                        <div class="mb-3">
                                                            <small class="text-muted me-1">
                                                                <i class="fas fa-paper-plane me-1"></i> Unit Tujuan :
                                                            </small>

                                                            ${
                                                                namaUnit.length
                                                                    ? namaUnit
                                                                        .map(function(unit) {
                                                                            return `<span class="badge badge-sm text-bg-light border me-1">${unit}</span>`;
                                                                        })
                                                                        .join('')
                                                                    : '<span class="text-muted">-</span>'
                                                            }
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-auto">
                                                    <ul class="list-unstyled mb-0">
                                                        ${
                                                            item.solved == 0
                                                                ? `
                                                                    <li class="d-inline-block f-20 me-2">
                                                                        <a href="javascript:void(0);"
                                                                            data-bs-toggle="tooltip"
                                                                            title="Ubah Catatan"
                                                                            class="btn btn-sm btn-subtle-warning"
                                                                            onclick="ubahCatatan(${item.id})">
                                                                            <i class="fas fa-edit"></i>
                                                                        </a>
                                                                    </li>

                                                                    <li class="d-inline-block f-20">
                                                                        <a href="javascript:void(0);"
                                                                            data-bs-toggle="tooltip"
                                                                            title="Hapus Catatan"
                                                                            class="btn btn-sm btn-subtle-danger"
                                                                            onclick="hapusCatatan(${item.id})">
                                                                            <i class="fas fa-trash"></i>
                                                                        </a>
                                                                    </li>
                                                                `
                                                                : `
                                                                    <li class="d-inline-block f-20 me-2">
                                                                        <a href="javascript:void(0);" class="btn btn-sm btn-subtle-secondary" disabled>
                                                                            <i class="fas fa-edit"></i>
                                                                        </a>
                                                                    </li>

                                                                    <li class="d-inline-block f-20">
                                                                        <a href="javascript:void(0);" class="btn btn-sm btn-subtle-secondary" disabled>
                                                                            <i class="fas fa-trash"></i>
                                                                        </a>
                                                                    </li>
                                                                `
                                                        }
                                                    </ul>
                                                </div>
                                            </div>

                                            <div>
                                                <p class="mb-3">
                                                    ${item.deskripsi ? item.deskripsi : '-'}
                                                </p>
                                            </div>
                                        </div>
                                    `);
                                })
                                // Showing Tooltip
                                $('[data-bs-toggle="tooltip"]').tooltip({
                                    trigger : 'hover'
                                })
                            } else {
                                $('#daftar_catatan').empty().append(`<div class="d-flex justify-content-center"><a class="align-middle text-dark">Tidak ada catatan</a></div>`);
                            }
                        } else {
                            let koleksi = JSON.parse(res.show.koleksi || '[]');
                            if (koleksi.includes(1)) { $('#ck_sep').prop('checked', true).prop('disabled', false); } else { $('#ck_sep').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(2)) { $('#ck_resume').prop('checked', true).prop('disabled', false); } else { $('#ck_resume').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(3)) { $('#ck_skdp').prop('checked', true).prop('disabled', false); } else { $('#ck_skdp').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(4)) { $('#ck_individual').prop('checked', true).prop('disabled', false); } else { $('#ck_individual').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(5)) { $('#ck_billing').prop('checked', true).prop('disabled', false); } else { $('#ck_billing').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(6)) { $('#ck_laboratorium').prop('checked', true).prop('disabled', false); } else { $('#ck_laboratorium').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(7)) { $('#ck_radiologi').prop('checked', true).prop('disabled', false); } else { $('#ck_radiologi').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(8)) { $('#ck_triage').prop('checked', true).prop('disabled', false); } else { $('#ck_triage').prop('checked', false).prop('disabled',false); }
                            if (koleksi.includes(9)) { $('#ck_operasi').prop('checked', true).prop('disabled', false); } else { $('#ck_operasi').prop('checked', false).prop('disabled',false); }

                            $('#btn-refresh-klaim').empty().append(`
                                <div class="btn-group">
                                    <button class="btn btn-subtle-primary" onclick="prosesSubmit('${kunjungan}')"><i class="fas fa-sync me-1"></i> Refresh Preview Klaim</button>
                                    <a class="btn btn-subtle-success" href="/api/klaim/${kunjungan}/pdf/download"><i class="fas fa-download me-1"></i> Download Berkas Klaim</a>
                                </div>
                            `);

                            // DOKUMEN TAMBAHAN
                            $('#dokumen_tambahan').empty();
                            tambahan = ``;
                            // console.log(res.file);
                            res.file.forEach(item => {
                                if (item.jenis == 10) {
                                    tambahan += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border"  style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            ${res.show.verif == 0?
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-danger" id="btn-hapus-tambahan${item.id}" onclick="hapusTambahan(${item.id})"><i class="fas fa-trash me-2""></i> Hapus</button></li>`
                                                            :
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-secondary" disabled><i class="fas fa-trash me-2"></i> Hapus</button></li>`
                                                            }

                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan ?? '<b class="text-warning"><s>Tidak Ada Nama</s></b>'}</a>
                                                </div>`;
                                    // console.log('muncul');
                                }
                            });
                            $('#dokumen_tambahan').append(tambahan);

                            // DOKUMEN REHABILITASI MEDIK
                            $('#dokumen_rehab').empty();
                            rehab = ``;
                            // console.log(res.file);
                            res.file.forEach(item => {
                                if (item.jenis == 11) {
                                    rehab += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border"  style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            ${res.show.verif == 0?
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-danger" id="btn-hapus-rehab${item.id}" onclick="hapusRehab(${item.id})"><i class="fas fa-trash me-2"></i> Hapus</button></li>`
                                                            :
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-secondary" disabled><i class="fas fa-trash me-2"></i> Hapus</button></li>`
                                                            }
                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan}</a>
                                                </div>`;
                                }
                            });
                            $('#dokumen_rehab').append(rehab);

                            // DOKUMEN KONSUL
                            $('#dokumen_konsul').empty();
                            konsul = ``;
                            res.file.forEach(item => {
                                if (item.jenis == 12) {
                                    konsul += `<div class="list-group-item d-flex align-items-center p-3 border-top-0 border-start-0 border-end-0 border" style="justify-content: space-between;">
                                                    <div class="dropdown">
                                                        <button class="btn btn-subtle-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                            style="width: 2em; height: 2.2em; display: flex; justify-content: center; align-items: center; padding: 0;min-height:0em !important;"><i class="fas fa-angle-down" style="font-size:13px"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            ${res.show.verif == 0?
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-danger" id="btn-hapus-konsul${item.id}" onclick="hapusKonsul(${item.id})"><i class="fas fa-trash me-2"></i> Hapus</button></li>`
                                                            :
                                                                `<li><button class="dropdown-item text-primary" onclick="showUpload(${item.id})"><i class="fas fa-eye me-2"></i> Lihat</button></li>
                                                                <li><button class="dropdown-item text-secondary" disabled><i class="fas fa-trash me-2"></i> Hapus</button></li>`
                                                            }
                                                        </ul>
                                                    </div>
                                                    <a class="text-nowrap mt-1 text-muted" style="margin-left:auto;">${item.nama_tambahan}</a>
                                                </div>`;
                                }
                            });
                            $('#dokumen_konsul').append(konsul);

                            // CATATAN VERIFIKASI SELALU DITAMPILKAN
                            $('#verif_accordion').prop('hidden', false);

                            $('#jumlah_catatan').text(
                                Array.isArray(res.catatan) ? res.catatan.length : 0
                            );

                            $('#daftar_catatan').empty();

                            if (Array.isArray(res.catatan) && res.catatan.length > 0) {
                                res.catatan.forEach(item => {
                                    // REFRESH CATATAN
                                    $('#verif_accordion').prop('hidden',false);
                                    if (res.catatan.length != 0) {
                                        // console.log('sampai sini');
                                        $('#jumlah_catatan').text(res.catatan.length);
                                        $('#daftar_catatan').empty();
                                        res.catatan.forEach(item => {
                                            // $('#daftar_catatan')
                                            //     .append(`<div class="col-md-12 border border-top-0 border-start-0 border-end-0 mb-3">
                                            //                 <div class="row">
                                            //                     <div class="col">
                                            //                         <div class="">
                                            //                             <h4 class="d-inline-block">${item.NAMAPEGAWAI} ${item.solved == 0?'<span class="badge text-bg-danger p-1">Belum Terselesaikan</span>':'<span class="badge text-bg-success p-1">Terselesaikan</span>'}</h4>
                                            //                             <p class="text-muted">${moment(item.updated_at).locale('id').fromNow()} (${moment(item.updated_at).locale('id').format('D MMMM YYYY, [Pukul] HH:mm [WIB]')})</p>
                                            //                         </div>
                                            //                     </div>
                                            //                     <div class="col-auto">
                                            //                         <ul class="list-unstyled mb-0">
                                            //                             ${item.solved == 0?
                                            //                                 `<li class="d-inline-block f-20 me-2">
                                            //                                     <a href="javascript: void(0);" data-bs-toggle="tooltip" title="Ubah Catatan" class="text-warning" onclick="ubahCatatan(${item.id})">
                                            //                                         <i class="fas fa-edit"></i>
                                            //                                     </a>
                                            //                                 </li>
                                            //                                 <li class="d-inline-block f-20">
                                            //                                     <a href="javascript: void(0);" data-bs-toggle="tooltip" title="Hapus Catatan" class="text-danger" onclick="hapusCatatan(${item.id})">
                                            //                                         <i class="fas fa-trash"></i>
                                            //                                     </a>
                                            //                                 </li>`
                                            //                             :
                                            //                                 `<li class="d-inline-block f-20 me-2">
                                            //                                     <a href="javascript: void(0);" class="text-secondary">
                                            //                                         <i class="fas fa-edit"></i>
                                            //                                     </a>
                                            //                                 </li>
                                            //                                 <li class="d-inline-block f-20">
                                            //                                     <a href="javascript: void(0);" class="text-secondary">
                                            //                                         <i class="fas fa-trash"></i>
                                            //                                     </a>
                                            //                                 </li>`
                                            //                             }

                                            //                         </ul>
                                            //                     </div>
                                            //                 </div>
                                            //                 <div>
                                            //                     <p>${item.deskripsi?item.deskripsi:'-'}</p>
                                            //                 </div>
                                            //             </div>`);
                                            var namaUnit = getNamaUnit(item.unit);
                                            $('#daftar_catatan').append(`
                                                <div class="col-md-12 border border-top-0 border-start-0 border-end-0 mb-3">
                                                    <div class="row">
                                                        <div class="col">
                                                            <div>
                                                                <h6 class="d-inline-block me-1">
                                                                    ${item.NAMAPEGAWAI}
                                                                    ${
                                                                        item.solved == 0
                                                                            ? '<span class="badge badge-sm text-bg-danger py-1">Belum Terselesaikan</span>'
                                                                            : '<span class="badge badge-sm text-bg-success py-1">Terselesaikan</span>'
                                                                    }
                                                                </h6>

                                                                <p class="text-muted mb-2">
                                                                    ${moment(item.updated_at).locale('id').fromNow()}
                                                                    (${moment(item.updated_at).locale('id').format('D MMMM YYYY, [Pukul] HH:mm [WIB]')})
                                                                </p>

                                                                <div class="mb-3">
                                                                    <small class="text-muted me-1">
                                                                        <i class="fas fa-paper-plane me-1"></i> Unit Tujuan :
                                                                    </small>

                                                                    ${
                                                                        namaUnit.length
                                                                            ? namaUnit
                                                                                .map(function(unit) {
                                                                                    return `<span class="badge badge-sm text-bg-light border me-1">${unit}</span>`;
                                                                                })
                                                                                .join('')
                                                                            : '<span class="text-muted">-</span>'
                                                                    }
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-auto">
                                                            <ul class="list-unstyled mb-0">
                                                                ${
                                                                    item.solved == 0
                                                                        ? `
                                                                            <li class="d-inline-block f-20 me-2">
                                                                                <a href="javascript:void(0);"
                                                                                    data-bs-toggle="tooltip"
                                                                                    title="Ubah Catatan"
                                                                                    class="btn btn-sm btn-subtle-warning"
                                                                                    onclick="ubahCatatan(${item.id})">
                                                                                    <i class="fas fa-edit"></i>
                                                                                </a>
                                                                            </li>

                                                                            <li class="d-inline-block f-20">
                                                                                <a href="javascript:void(0);"
                                                                                    data-bs-toggle="tooltip"
                                                                                    title="Hapus Catatan"
                                                                                    class="btn btn-sm btn-subtle-danger"
                                                                                    onclick="hapusCatatan(${item.id})">
                                                                                    <i class="fas fa-trash"></i>
                                                                                </a>
                                                                            </li>
                                                                        `
                                                                        : `
                                                                            <li class="d-inline-block f-20 me-2">
                                                                                <a href="javascript:void(0);" class="btn btn-sm btn-subtle-secondary" disabled>
                                                                                    <i class="fas fa-edit"></i>
                                                                                </a>
                                                                            </li>

                                                                            <li class="d-inline-block f-20">
                                                                                <a href="javascript:void(0);" class="btn btn-sm btn-subtle-danger" disabled>
                                                                                    <i class="fas fa-trash"></i>
                                                                                </a>
                                                                            </li>
                                                                        `
                                                                }
                                                            </ul>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <p class="mb-3">
                                                            ${item.deskripsi ? item.deskripsi : '-'}
                                                        </p>
                                                    </div>
                                                </div>
                                            `);
                                        })
                                        // Showing Tooltip
                                        $('[data-bs-toggle="tooltip"]').tooltip({
                                            trigger : 'hover'
                                        })
                                    } else {
                                        $('#daftar_catatan').empty().append(`<div class="d-flex justify-content-center"><a class="align-middle text-dark">Tidak ada catatan</a></div>`);
                                    }
                                });
                            } else {
                                $('#daftar_catatan').html(`
                                    <div class="d-flex justify-content-center">
                                        <span class="text-muted">Tidak ada catatan</span>
                                    </div>
                                `);
                            }

                            submit = ``;
                            if (res.show.verif == 0) {
                                $('#alert_verif').empty().append(`<div class="alert alert-warning d-block text-center text-uppercase py-2"><i class="ti ti-x me-2"></i>Berkas Klaim Belum Diverifikasi</div>`);
                                submit += `<div class="card-footer p-3">`;
                                submit += `     <button class="btn btn-subtle-danger w-100 btn-sm mb-3" onclick="hapus('${kunjungan}')"><i class="fas fa-trash me-1"></i> Hapus Berkas Klaim</button>
                                                <button class="btn btn-subtle-warning btn-sm w-100 mb-3" onclick="upload('${kunjungan}')" id="btn-upload"><i class="fas fa-upload me-1"></i> Upload Berkas Tambahan</button>
                                                <button class="btn btn-subtle-success btn-sm w-100 mb-3" onclick="prosesSubmit('${kunjungan}')" id="btn-submit"><i class="fas fa-paper-plane me-1"></i> Submit Ulang Klaim</button>`;
                                submit += `     <button class="btn btn-primary btn-sm w-100" onclick="verifikasi('${kunjungan}')" id="btn-verif"><i class="fas fa-check-square me-1"></i> Verifikasi Berkas</button>`;
                                submit += `</div>`;

                            } else {
                                $('#alert_verif').empty().append(`<div class="alert alert-success d-block text-center text-uppercase"><i class="ti ti-circle-check me-2"></i>Berkas Klaim Telah Diverifikasi</div>`);
                                submit += `<div class="card-footer p-3">`;
                                submit += `     <button class="btn btn-outline-secondary btn-sm w-100" onclick="batalVerifikasi('${kunjungan}')" id="btn-batal-verif"><i class="fas fa-times-circle me-1"></i> Batal Verifikasi</button>`;
                                submit += `</div>`;

                                // REFRESH CATATAN
                                $('#verif_accordion').prop('hidden',true);
                            }
                            $('#footer_submit').empty().append(submit);
                        }
                    }
                })
            }

            // function individual(kunjungan) { // can showing ${NODOKUMEN}_individual.pdf, but error while checkAll not undisabled after load
            //     return new Promise((resolve, reject) => {
            //         $('#ck_individual').prop('disabled', true);

            //         $('#preview').empty().append(`
            //             <div id="loading-individual">
            //                 <div class="spinner-grow align-middle me-2" role="status">
            //                     <span class="visually-hidden">Loading...</span>
            //                 </div>
            //                 Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //             </div>
            //         `);

            //         const fileURL = `/api/v2/generate/individual/${encodeURIComponent(kunjungan)}`;

            //         const iframe = $(`
            //             <iframe
            //                 width="100%"
            //                 height="650px"
            //                 frameborder="0"
            //                 style="display: none;">
            //             </iframe>
            //         `);

            //         iframe.on('load', function () {
            //             $('#loading-individual').remove();
            //             $('#ck_individual').prop('disabled', false);
            //             $(this).show();

            //             resolve();
            //         });

            //         iframe.on('error', function () {
            //             $('#ck_individual')
            //                 .prop('checked', false)
            //                 .prop('disabled', false);

            //             $('#preview').empty().append(`
            //                 Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //             `);

            //             reject(new Error('Gagal memuat berkas individual.'));
            //         });

            //         $('#preview').append(iframe);
            //         iframe.attr('src', fileURL);
            //     });
            // }
            function individual(kunjungan) {
                $('#ck_individual').prop('disabled',true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch(`/api/v2/generate/individual/${encodeURIComponent(kunjungan)}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('File tidak ditemukan atau gagal diambil.');
                    }
                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                    $('#ck_individual').prop('disabled',false);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Data Individual tidak ditemukan atau belum dibuatkan oleh Simgos.",
                        position: 'topRight'
                    });
                    console.error(error);
                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                    $('#ck_individual').prop('checked', false).prop('disabled',false);
                });
            }

            function sep(kunjungan) {
                $('#ck_sep').prop('disabled', true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);
                fetch("/api/v2/generate/sep/" + kunjungan)
                    .then(async response => {
                        if (!response.ok) {
                            let message = 'File tidak ditemukan atau gagal diambil.';
                            try {
                                const data = await response.json();
                                message =
                                    data.message ??
                                    data.detail ??
                                    data.error ??
                                    message;
                            } catch (e) {
                                console.error(
                                    'Response bukan JSON:',
                                    e
                                );
                            }
                            throw new Error(message);
                        }
                        return response.blob();
                    })
                    .then(blob => {
                        const fileURL = URL.createObjectURL(blob);
                        $('#preview')
                            .empty()
                            .html(`
                                <iframe
                                    src="${fileURL}"
                                    width="100%"
                                    height="650px"
                                    frameborder="0">
                                </iframe>
                            `);
                        $('#ck_sep').prop('disabled', false);
                    })
                    .catch(error => {
                        console.error(
                            'Generate SEP Error:',
                            error
                        );
                        iziToast.error({
                            title: 'Maaf!',
                            message: error.message,
                            position: 'topRight'
                        });
                        $('#preview')
                            .empty()
                            .append(`
                                Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                            `);
                        $('#ck_sep')
                            .prop('checked', false)
                            .prop('disabled', false);
                    });
            }
            // function sep(kunjungan) {
            //     $('#ck_sep').prop('disabled',true);
            //     $('#preview').empty().append(`
            //         <div class="spinner-grow align-middle me-2" role="status">
            //             <span class="sr-only">Loading...</span>
            //         </div>
            //         Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //     `);

            //     // AJAX FETCH
            //     fetch("/api/pasien/"+kunjungan+"/sep")
            //     .then(response => {
            //         if (!response.ok) {
            //             throw new Error('File tidak ditemukan atau gagal diambil.');
            //         }
            //         return response.blob();
            //     })
            //     .then(blob => {
            //         // Buat object URL dari blob
            //         const fileURL = URL.createObjectURL(blob);

            //         // Tampilkan ke iframe dalam modal
            //         $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
            //         $('#ck_sep').prop('disabled',false);
            //     })
            //     .catch(error => {
            //         iziToast.error({
            //             title: 'Maaf!',
            //             message: 'Data SEP tidak ditemukan atau belum dibuatkan oleh Simgos.',
            //             position: 'topRight'
            //         });
            //         console.error(error);
            //         $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
            //         $('#ck_sep').prop('checked', false).prop('disabled',false);
            //     });
            // }

            function resume(kunjungan) {
                $('#ck_resume').prop('disabled', true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);
                fetch("/api/v2/generate/resumemedis/" + kunjungan)
                    .then(async response => {
                        if (!response.ok) {
                            let message = 'File tidak ditemukan atau gagal diambil.';
                            try {
                                const data = await response.json();
                                message =
                                    data.message ??
                                    data.detail ??
                                    data.error ??
                                    message;
                            } catch (e) {
                                console.error(
                                    'Response bukan JSON:',
                                    e
                                );
                            }
                            throw new Error(message);
                        }
                        return response.blob();
                    })
                    .then(blob => {
                        const fileURL = URL.createObjectURL(blob);
                        $('#preview')
                            .empty()
                            .html(`
                                <iframe
                                    src="${fileURL}"
                                    width="100%"
                                    height="650px"
                                    frameborder="0">
                                </iframe>
                            `);
                        $('#ck_resume').prop('disabled', false);
                    })
                    .catch(error => {
                        console.error(
                            'Generate SEP Error:',
                            error
                        );
                        iziToast.error({
                            title: 'Maaf!',
                            message: error.message,
                            position: 'topRight'
                        });
                        $('#preview')
                            .empty()
                            .append(`
                                Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                            `);
                        $('#ck_resume')
                            .prop('checked', false)
                            .prop('disabled', false);
                    });
            }
            // function resume(kunjungan) {
            //     $('#ck_resume').prop('disabled',true);
            //     $('#preview').empty().append(`
            //         <div class="spinner-grow align-middle me-2" role="status">
            //             <span class="sr-only">Loading...</span>
            //         </div>
            //         Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //     `);

            //     // AJAX FETCH
            //     fetch("/api/pasien/"+kunjungan+"/resumeRj")
            //     .then(async response => {
            //         // JIKA ERROR
            //         if (!response.ok) {
            //             let errMsg = 'File tidak ditemukan atau gagal diambil.';
            //             try {
            //                 const err = await response.json();
            //                 if (err.message) {
            //                     errMsg = err.message;
            //                 }
            //             } catch (e) {}
            //             throw new Error(errMsg);
            //         }
            //         // JIKA SUKSES PDF
            //         return response.blob();
            //     })
            //     .then(blob => {
            //         const fileURL = URL.createObjectURL(blob);
            //         $('#preview').empty().html(`
            //             <iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>
            //         `);
            //         $('#ck_resume').prop('disabled', false);
            //     })
            //     .catch(error => {
            //         iziToast.error({
            //             title: 'Maaf!',
            //             message: error.message ?? "Data Resume tidak ditemukan atau belum dibuatkan oleh Simgos",
            //             position: 'topRight'
            //         });
            //         console.error(error);
            //         $('#preview').empty().append(`
            //             Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //         `);
            //         $('#ck_resume')
            //             .prop('checked', false)
            //             .prop('disabled', false);
            //     });
            // }

            function skdp(kunjungan) {
                $('#ck_skdp').prop('disabled',true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch("/api/pasien/"+kunjungan+"/skdp")
                .then(async response => {
                    // JIKA ERROR
                    if (!response.ok) {
                        let errMsg = 'File tidak ditemukan atau gagal diambil.';
                        try {
                            const err = await response.json();
                            if (err.message) {
                                errMsg = err.message;
                            }
                        } catch (e) {}
                        throw new Error(errMsg);
                    }
                    // JIKA SUKSES PDF
                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                    $('#ck_skdp').prop('disabled',false);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Data SKDP tidak ditemukan atau belum dibuatkan oleh Simgos.",
                        position: 'topRight'
                    });
                    console.error(error);
                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                    $('#ck_skdp').prop('checked', false).prop('disabled',false);
                });
            }

            function billing(kunjungan) {
                $('#ck_billing').prop('disabled', true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);
                fetch("/api/v2/generate/billing/" + kunjungan)
                    .then(async response => {
                        if (!response.ok) {
                            let message = 'File tidak ditemukan atau gagal diambil.';
                            try {
                                const data = await response.json();
                                message =
                                    data.message ??
                                    data.detail ??
                                    data.error ??
                                    message;
                            } catch (e) {
                                console.error(
                                    'Response bukan JSON:',
                                    e
                                );
                            }
                            throw new Error(message);
                        }
                        return response.blob();
                    })
                    .then(blob => {
                        const fileURL = URL.createObjectURL(blob);
                        $('#preview')
                            .empty()
                            .html(`
                                <iframe
                                    src="${fileURL}"
                                    width="100%"
                                    height="650px"
                                    frameborder="0">
                                </iframe>
                            `);
                        $('#ck_billing').prop('disabled', false);
                    })
                    .catch(error => {
                        console.error(
                            'Generate Billing Error:',
                            error
                        );
                        iziToast.error({
                            title: 'Maaf!',
                            message: error.message,
                            position: 'topRight'
                        });
                        $('#preview')
                            .empty()
                            .append(`
                                Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                            `);
                        $('#ck_billing')
                            .prop('checked', false)
                            .prop('disabled', false);
                    });
            }
            // function billing(kunjungan) {
            //     $('#ck_billing').prop('disabled',true);
            //     $('#preview').empty().append(`
            //         <div class="spinner-grow align-middle me-2" role="status">
            //             <span class="sr-only">Loading...</span>
            //         </div>
            //         Area ini akan menampilkan Preview Berkas Klaim yang dipilih
            //     `);

            //     // AJAX FETCH
            //     fetch("/api/pasien/"+kunjungan+"/billing")
            //     .then(response => {
            //         if (!response.ok) {
            //             throw new Error('File tidak ditemukan atau gagal diambil.');
            //         }
            //         return response.blob();
            //     })
            //     .then(blob => {
            //         // Buat object URL dari blob
            //         const fileURL = URL.createObjectURL(blob);

            //         // Tampilkan ke iframe dalam modal
            //         $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
            //         $('#ck_billing').prop('disabled',false);
            //     })
            //     .catch(error => {
            //         iziToast.error({
            //             title: 'Maaf!',
            //             message: error.message ?? "Data Billing tidak ditemukan atau belum dibuatkan oleh Simgos.",
            //             position: 'topRight'
            //         });
            //         console.error(error);
            //         $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
            //         $('#ck_billing').prop('checked', false).prop('disabled',false);
            //     });
            // }

            function laboratorium(kunjungan) {
                $('#ck_laboratorium').prop('disabled', true);

                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                fetch("/api/v2/generate/lab/" + encodeURIComponent(kunjungan))
                    .then(async response => {
                        if (!response.ok) {
                            let message = 'File tidak ditemukan atau gagal diambil.';

                            try {
                                const data = await response.json();
                                message = data.message ?? data.detail ?? data.error ?? message;
                            } catch (e) {
                                console.error('Response bukan JSON:', e);
                            }

                            throw new Error(message);
                        }

                        return response.blob();
                    })
                    .then(blob => {
                        const fileURL = URL.createObjectURL(blob);

                        $('#preview').empty().html(`
                            <iframe
                                src="${fileURL}"
                                width="100%"
                                height="650px"
                                frameborder="0">
                            </iframe>
                        `);

                        $('#ck_laboratorium').prop('disabled', false);
                    })
                    .catch(error => {
                        console.error('Generate Lab Error:', error);

                        iziToast.error({
                            title: 'Maaf!',
                            message: error.message,
                            position: 'topRight'
                        });

                        $('#preview').html(`
                            Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                        `);

                        $('#ck_laboratorium')
                            .prop('checked', false)
                            .prop('disabled', false);
                    });
            }

            function radiologi(kunjungan) {
                $('#ck_radiologi').prop('disabled',true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch("/api/pasien/"+kunjungan+"/rad")
                .then(response => {
                    if (!response.ok) {
                        throw new Error('File tidak ditemukan atau gagal diambil.');
                    }
                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                    $('#ck_radiologi').prop('disabled',false);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Data Hasil Radiologi tidak ditemukan atau belum dibuatkan oleh Simgos.",
                        position: 'topRight'
                    });
                    console.error(error);
                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                    $('#ck_radiologi').prop('checked', false).prop('disabled',false);
                });
            }

            function triage(kunjungan) {
                $('#ck_triage').prop('disabled',true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch("/api/pasien/"+kunjungan+"/triage")
                .then(response => {
                    if (!response.ok) {
                        throw new Error('File tidak ditemukan atau gagal diambil.');
                    }
                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                    $('#ck_triage').prop('disabled',false);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Data Triage IGD tidak ditemukan atau belum dibuatkan oleh Simgos.",
                        position: 'topRight'
                    });
                    console.error(error);
                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                    $('#ck_triage').prop('checked', false).prop('disabled',false);
                });
            }
            function operasi(kunjungan) {
                $('#ck_operasi').prop('disabled',true);
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch("/api/pasien/"+kunjungan+"/operasi")
                .then(async response => {
                    if (!response.ok) {

                        let msg = 'Terjadi kesalahan';

                        try {
                            const err = await response.json();
                            msg = err.message ?? msg;
                        } catch(e) {}

                        throw new Error(msg);
                    }

                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                    $('#ck_operasi').prop('disabled',false);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Data Operasi tidak ditemukan atau belum dibuatkan oleh Simgos.",
                        position: 'topRight'
                    });

                    console.error(error);

                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                    $('#ck_operasi').prop('checked', false).prop('disabled',false);
                });
            }

            function showUpload(id) {
                $('#preview').empty().append(`
                    <div class="spinner-grow align-middle me-2" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    Area ini akan menampilkan Preview Berkas Klaim yang dipilih
                `);

                // AJAX FETCH
                fetch("/api/klaim/upload/"+id+"/show") // ,{cache: "no-store"}
                .then(response => {
                    if (!response.ok) {
                        throw new Error('File tidak ditemukan atau gagal diambil.');
                    }
                    return response.blob();
                })
                .then(blob => {
                    // Buat object URL dari blob
                    const fileURL = URL.createObjectURL(blob);

                    // Tampilkan ke iframe dalam modal
                    $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                })
                .catch(error => {
                    iziToast.error({
                        title: 'Maaf!',
                        message: error.message ?? "Berkas Upload Tambahan tidak ditemukan atau gagal ditampilkan.",
                        position: 'topRight'
                    });
                    console.error(error);
                    $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                });
            }
            function upload(kunjungan) {
                $('#id_upload').val(kunjungan);
                $('#nama_tambahan').val('');
                $('#filex').val('');
                $('#upload').modal('show');
            }

            function prosesUpload() {
                $('#btn-upload-proses').prop('disabled',true).find('i').removeClass('fa-upload').addClass('fa-sync fa-spin');

                var save = new FormData();
                var filesAdded = $('#filex')[0].files;
                save.append('file',filesAdded[0]);
                save.append('kunjungan',$('#id_upload').val());
                save.append('nama_tambahan',$('#nama_tambahan').val());
                save.append('user',@json(Auth::user()->ID));

                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: "/api/klaim/upload",
                    method: 'POST',
                    data: save,
                    cache: false,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(res) {
                        // Apabila success
                        verify();
                        iziToast.success({
                            title: 'Pesan Sukses!',
                            message: res.message,
                            position: 'topRight'
                        });
                        $('#btn-upload-proses').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-upload');
                        $('#upload').modal('hide');
                    }, error: function(xhr, status, error) {
                        console.error('Terjadi kesalahan:', error);
                        console.error('Status:', status);
                        console.error('Response Text:', xhr.responseText);
                        // Bisa juga tampilkan alert
                        try {
                            let response = JSON.parse(xhr.responseText);
                            iziToast.error({
                                title: 'Maaf!',
                                message: response.message ?? "Terjadi kesalahan saat mengunggah berkas.",
                                position: 'topRight'
                            });
                        } catch (e) {
                            iziToast.error({
                                title: 'Maaf!',
                                message: error.message ?? "Terjadi kesalahan saat mengunggah berkas.",
                                position: 'topRight'
                            });
                        }
                        $('#btn-upload-proses').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-upload');
                    }
                })
            }

            function hapusTambahan(id) {
                $('#id_hapus_tambahan').val(id);
                $('#tx_hapus_tambahan').text(id);
                var inputs = document.getElementById('setujuhapustambahan');
                inputs.checked = false;
                $('#hapusTambahan').modal('show');
            }

            function prosesHapusTambahan() {
                var checkboxHapus = $('#setujuhapustambahan').is(":checked");
                if (checkboxHapus == false) {
                    iziToast.error({
                        title: 'Pesan Galat!',
                        message: 'Mohon menyetujui untuk dilakukan penghapusan berkas Tambahan tersebut',
                        position: 'topRight'
                    });
                } else {
                    // PROSES HAPUS
                    var id_berkas = $('#id_hapus_tambahan').val();
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        url: `/api/klaim/upload/${id_berkas}/hapus`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            verify();
                            iziToast.success({
                                title: 'Pesan Berhasil!',
                                message: `Salah satu Berkas Tambahan terpilih dengan ID Berkas : ${id_berkas} berhasil dihapus dari datarecord`,
                                position: 'topRight'
                            });
                            $('#hapusTambahan').modal('hide');
                        }
                    })
                }
            }

            function hapusRehab(id) {
                $('#id_hapus_rehab').val(id);
                $('#tx_hapus_tambahan').text(id);
                var inputs = document.getElementById('setujuhapusrehab');
                inputs.checked = false;
                $('#hapusRehab').modal('show');
            }

            function prosesHapusRehab() {
                var checkboxHapus = $('#setujuhapusrehab').is(":checked");
                if (checkboxHapus == false) {
                    iziToast.error({
                        title: 'Pesan Galat!',
                        message: 'Mohon menyetujui untuk dilakukan penghapusan berkas Rehabilitasi Medik tersebut',
                        position: 'topRight'
                    });
                } else {
                    // PROSES HAPUS
                    var id_berkas = $('#id_hapus_rehab').val();
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        url: `/api/klaim/rehab/${id_berkas}/hapus`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            verify();
                            iziToast.success({
                                title: 'Pesan Berhasil!',
                                message: `Salah satu Berkas Rehabilitasi Medik terpilih dengan ID Berkas : ${id_berkas} berhasil dihapus dari datarecord`,
                                position: 'topRight'
                            });
                            $('#hapusRehab').modal('hide');
                        }
                    })
                }
            }

            function prosesSubmit(kunjungan) {
                $('#btn-submit').prop('disabled',true).find('i').removeClass('fa-paper-plane').addClass('fa-sync fa-spin');
                // console.log('submit diklik');

                var save = new FormData();
                save.append('kunjungan',kunjungan);
                save.append('sep',$('#ck_sep').prop('checked'));
                save.append('resume',$('#ck_resume').prop('checked'));
                save.append('skdp',$('#ck_skdp').prop('checked'));
                save.append('individual',$('#ck_individual').prop('checked'));
                save.append('billing',$('#ck_billing').prop('checked'));
                save.append('laboratorium',$('#ck_laboratorium').prop('checked'));
                save.append('radiologi',$('#ck_radiologi').prop('checked'));
                save.append('triage',$('#ck_triage').prop('checked'));
                save.append('operasi',$('#ck_operasi').prop('checked'));
                save.append('user',"{{ Auth::user()->ID }}");

                // console.log($('#ck_resume').prop('checked'));
                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: "{{ route('api.klaim.submit') }}",
                    method: 'POST',
                    data: save,
                    cache: false,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(res) {
                        // Apabila success
                        const tahun = res.tahun;
                        const bulan = res.bulan;
                        const kunjungan = res.kunjungan;
                        const sep = res.sep;
                        // const fileURL = `/api/klaim/${tahun}/${bulan}/${kunjungan}/pdf/${sep}`;
                        const fileURL = `/api/klaim/${tahun}/${bulan}/${kunjungan}/pdf/${sep}?t=` + new Date().getTime();

                        // $('#preview').empty();
                        verify();
                        $('#preview').empty().html(`<iframe src="${fileURL}" width="100%" height="650px" frameborder="0"></iframe>`);
                        iziToast.success({
                            title: 'Pesan Sukses!',
                            message: res.message,
                            position: 'topRight'
                        });
                        $('#btn-submit').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-paper-plane');
                    }, error: function(xhr, status, error) {
                        // Gagal: tangani error di sini
                        console.error('Terjadi kesalahan:', error);
                        // Bisa juga tampilkan alert
                        iziToast.error({
                            title: 'Maaf!',
                            message: 'Submit Berkas Gagal dilakukan. Silakan coba lagi.',
                            position: 'topRight'
                        });
                        $('#btn-submit').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-paper-plane');
                    }
                })
            }

            function verifikasi(kunjungan) {
                $('#btn-verif').prop('disabled',true).find('i').removeClass('fa-check-square').addClass('fa-sync fa-spin');
                // console.log($('#ck_resume').prop('checked'));

                $.ajax({
                    url: `/api/klaim/${kunjungan}/verifikasi`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code == 1) {
                            verify();
                            iziToast.success({
                                title: 'Pesan Sukses!',
                                message: res.message,
                                position: 'topRight'
                            });
                        } else {
                            iziToast.warning({
                                title: 'Maaf!',
                                message: res.message,
                                position: 'topRight'
                            });
                        }
                        $('#btn-verif').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-check-square');
                    }, error: function(xhr, status, error) {
                        // Gagal: tangani error di sini
                        console.error('Terjadi kesalahan:', error);
                        // Bisa juga tampilkan alert
                        iziToast.error({
                            title: 'Maaf!',
                            message: 'Verifikasi berkas gagal dilakukan. Silakan coba lagi.',
                            position: 'topRight'
                        });
                        $('#btn-verif').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-check-square');
                    }
                })
            }

            function batalVerifikasi(kunjungan) {
                $('#btn-batal-verif').prop('disabled',true).find('i').removeClass('fa-times-circle').addClass('fa-sync fa-spin');
                // console.log($('#ck_resume').prop('checked'));

                $.ajax({
                    url: `/api/klaim/${kunjungan}/batalverifikasi`,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        verify();
                        iziToast.success({
                            title: 'Pesan Sukses!',
                            message: 'Batal Verifikasi berkas berhasil dilakukan pada '+res,
                            position: 'topRight'
                        });
                        $('#btn-batal-verif').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-times-circle');
                    }, error: function(xhr, status, error) {
                        // Gagal: tangani error di sini
                        console.error('Terjadi kesalahan:', error);
                        // Bisa juga tampilkan alert
                        iziToast.error({
                            title: 'Maaf!',
                            message: 'Batal Verifikasi berkas gagal dilakukan. Silakan coba lagi.',
                            position: 'topRight'
                        });
                        $('#btn-batal-verif').prop('disabled',false).find('i').removeClass('fa-sync fa-spin').addClass('fa-times-circle');
                    }
                })
            }

            function hapus(kunjungan) {
                $('#id_hapus').val(kunjungan);
                $('#tx_hapus').text(kunjungan);
                var inputs = document.getElementById('setujuhapus');
                inputs.checked = false;
                $('#hapus').modal('show');
            }

            function prosesHapus() {
                var checkboxHapus = $('#setujuhapus').is(":checked");
                if (checkboxHapus == false) {
                    iziToast.error({
                        title: 'Pesan Galat!',
                        message: 'Mohon menyetujui untuk dilakukan penghapusan berkas klaim tersebut',
                        position: 'topRight'
                    });
                } else {
                    // PROSES HAPUS
                    var kunjungan = $('#id_hapus').val();
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        url: `/api/klaim/${kunjungan}/hapus`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                            verify();
                            iziToast.success({
                                title: 'Pesan Berhasil!',
                                message: `Berkas Klaim dengan No.Kunjungan : ${kunjungan} berhasil dihapus dari datarecord`,
                                position: 'topRight'
                            });
                            $('#hapus').modal('hide');
                        }
                    })
                }
            }

            // function tambahCatatan() {
            //     $("#btn-tambah").prop('disabled', true);
            //     $("#btn-tambah").find("i").removeClass("fa-sticky-note").addClass('fa-sync fa-spin');

            //     // Hapus tag HTML dan spasi
            //     var isiEditor = editorCatatanTambah.getData();
            //     var isiBersih = isiEditor.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, '').trim();
            //     var kunjungan = "{{ $list['KUNJUNGAN'] }}";
            //     // Definisi
            //     var save = new FormData();
            //     save.append('kunjungan', kunjungan);
            //     save.append('catatan', isiEditor);
            //     save.append('unit', unitAddChoices.getValue(true).map(Number));
            //     if (isiBersih === '') {
            //         iziToast.warning({
            //             title: 'Pesan Error!',
            //             message: 'Pastikan Anda tidak mengosongi isian Keterangan (Wajib)',
            //             position: 'topRight'
            //         });
            //         $("#btn-tambah").find("i").removeClass("fa-sync fa-spin").addClass("fa-sticky-note");
            //         $("#btn-tambah").prop('disabled', false);
            //     } else {
            //         $.ajax({
            //             headers: {
            //                 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            //             },
            //             url: "/api/klaim/catatan/simpan",
            //             method: 'post',
            //             data: save,
            //             cache: false,
            //             contentType: false,
            //             processData: false,
            //             dataType: 'json',
            //             success: function(res) {
            //                 iziToast.success({
            //                     title: 'Pesan Berhasil!',
            //                     message: `Catatan Berkas Klaim telah berhasil ditambahkan`,
            //                     position: 'topRight'
            //                 });
            //                 verify();
            //                 editorCatatanTambah.setData('');
            //                 $("#btn-tambah").find("i").removeClass("fa-sync fa-spin").addClass("fa-sticky-note");
            //                 $("#btn-tambah").prop('disabled', false);
            //             },
            //             error: function (res) {
            //                 iziToast.error({
            //                     title: res.statusText + " (Code " + res.status + ")",
            //                     message: res.responseText,
            //                     position: 'topRight'
            //                 });
            //                 $("#btn-tambah").find("i").removeClass("fa-sync fa-spin").addClass("fa-sticky-note");
            //                 $("#btn-tambah").prop('disabled', false);
            //             }
            //         });
            //     }

            // }

            // function ubahCatatan(id) {
            //     $.ajax({
            //         url: `/api/klaim/catatan/${id}`,
            //         type: 'GET',
            //         dataType: 'json',
            //         success: function(res) {
            //             $('#id_ubah_catatan').val(id);

            //             if (!res.deskripsi) {
            //                 iziToast.warning({
            //                     title: "Pesan Ambigu!",
            //                     message: "Catatan kosong/null",
            //                     position: 'topRight'
            //                 });
            //             }

            //             editorCatatanEdit.setData(res.deskripsi || '');

            //             // Reset pilihan sebelumnya
            //             unitAddChoices.removeActiveItems();

            //             // Pilih role/unit dari response
            //             if (Array.isArray(res.roles)) {
            //                 res.roles.forEach(function(role) {
            //                     unitAddChoices.setChoiceByValue(String(role.id));
            //                 });
            //             }

            //             $('#ubahCatatan').modal('show');
            //         }
            //     });
            // }

            // function prosesUbahCatatan() {
            //     var id = $("#id_ubah_catatan").val();
            //     var isiEditor = editorCatatanEdit.getData();
            //     var isiBersih = isiEditor.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, '').trim();

            //     var save = new FormData();
            //     save.append('id',id);
            //     save.append('catatan',isiEditor);
            //     save.append('unit_tujuan', unitAddChoices.getValue(true).map(Number));

            //     if (isiBersih === '') {
            //         iziToast.warning({
            //             title: 'Pesan Error!',
            //             message: 'Pastikan Anda tidak mengosongi isian Keterangan (Wajib)',
            //             position: 'topRight'
            //         });
            //     } else {
            //         $.ajax({
            //             headers: {
            //                 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            //             },
            //             url: `/api/klaim/catatan/${id}/ubah`,
            //             method: 'post',
            //             data: save,
            //             cache: false,
            //             contentType: false,
            //             processData: false,
            //             dataType: 'json',
            //             success: function(res) {
            //                 verify();
            //                 iziToast.success({
            //                     title: 'Pesan Berhasil!',
            //                     message: `Catatan Berkas Klaim dengan ID#${id} telah berhasil diperbarui`,
            //                     position: 'topRight'
            //                 });
            //                 $('#ubahCatatan').modal('hide');
            //             },
            //             error: function (res) {
            //                 iziToast.error({
            //                     title: res.statusText + " (Code " + res.status + ")",
            //                     message: res.responseText,
            //                     position: 'topRight'
            //                 });
            //             }
            //         })
            //     }
            // }

            function tambahCatatan() {
                const $button = $('#btn-tambah');
                const $icon = $button.find('i');

                $button.prop('disabled', true);
                $icon.removeClass('fa-sticky-note').addClass('fa-sync fa-spin');

                const isiEditor = editorCatatanTambah.getData();
                const isiBersih = isiEditor
                    .replace(/<[^>]*>/g, '')
                    .replace(/&nbsp;/g, '')
                    .trim();

                const kunjungan = "{{ $list['KUNJUNGAN'] }}";
                const unitTujuan = ($unitAddSelect2.val() || []).map(Number);

                if (isiBersih === '') {
                    iziToast.warning({
                        title: 'Pesan Error!',
                        message: 'Pastikan Anda tidak mengosongi isian Keterangan (Wajib)',
                        position: 'topRight'
                    });

                    $icon.removeClass('fa-sync fa-spin').addClass('fa-sticky-note');
                    $button.prop('disabled', false);
                    return;
                }

                if (unitTujuan.length === 0) {
                    iziToast.warning({
                        title: 'Pesan Error!',
                        message: 'Pastikan Anda memilih minimal satu Unit Tujuan',
                        position: 'topRight'
                    });

                    $icon.removeClass('fa-sync fa-spin').addClass('fa-sticky-note');
                    $button.prop('disabled', false);
                    return;
                }

                const save = new FormData();

                save.append('kunjungan', kunjungan);
                save.append('catatan', isiEditor);

                unitTujuan.forEach(function(unitId) {
                    save.append('unit_tujuan[]', unitId);
                });

                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: '/api/klaim/catatan/simpan',
                    method: 'POST',
                    data: save,
                    cache: false,
                    contentType: false,
                    processData: false,
                    dataType: 'json',

                    success: function(res) {
                        iziToast.success({
                            title: 'Pesan Berhasil!',
                            message: 'Catatan Berkas Klaim telah berhasil ditambahkan',
                            position: 'topRight'
                        });

                        verify();

                        editorCatatanTambah.setData('');

                        // Bersihkan pilihan Select2 Unit
                        $unitAddSelect2
                            .val(null)
                            .trigger('change');

                        $icon.removeClass('fa-sync fa-spin').addClass('fa-sticky-note');
                        $button.prop('disabled', false);
                    },

                    error: function(res) {
                        iziToast.error({
                            title: res.statusText + ' (Code ' + res.status + ')',
                            message: res.responseText,
                            position: 'topRight'
                        });

                        $icon.removeClass('fa-sync fa-spin').addClass('fa-sticky-note');
                        $button.prop('disabled', false);
                    }
                });
            }

            function ubahCatatan(id) {
                $.ajax({
                    url: `/api/klaim/catatan/${id}`,
                    type: 'GET',
                    dataType: 'json',

                    success: function(res) {
                        $('#id_ubah_catatan').val(id);

                        editorCatatanEdit.setData(res.deskripsi || '');

                        // Bersihkan pilihan Select2 sebelumnya
                        $unitEditSelect2
                            .val(null)
                            .trigger('change');

                        let unit = res.unit || [];

                        // Decode JSON string
                        if (typeof unit === 'string') {
                            try {
                                unit = JSON.parse(unit);
                            } catch (e) {
                                unit = [];
                            }
                        }

                        // Pastikan array
                        if (Array.isArray(unit)) {

                            const selectedUnits = unit.map(function(unitId) {
                                return String(unitId);
                            });

                            $unitEditSelect2
                                .val(selectedUnits)
                                .trigger('change');
                        }

                        $('#ubahCatatan').modal('show');
                    },

                    error: function(xhr) {
                        iziToast.error({
                            title: 'Error',
                            message: 'Gagal mengambil data catatan.',
                            position: 'topRight'
                        });
                    }
                });
            }

            function prosesUbahCatatan() {
                const id = $('#id_ubah_catatan').val();

                const isiEditor = editorCatatanEdit.getData();
                const isiBersih = isiEditor
                    .replace(/<[^>]*>/g, '')
                    .replace(/&nbsp;/g, '')
                    .trim();

                const unitTujuan = ($unitEditSelect2.val() || []).map(Number);

                if (isiBersih === '') {
                    iziToast.warning({
                        title: 'Pesan Error!',
                        message: 'Pastikan Anda tidak mengosongi isian Keterangan (Wajib)',
                        position: 'topRight'
                    });
                    return;
                }

                if (unitTujuan.length === 0) {
                    iziToast.warning({
                        title: 'Pesan Error!',
                        message: 'Pastikan Anda memilih minimal satu Unit Tujuan',
                        position: 'topRight'
                    });
                    return;
                }

                const save = new FormData();

                save.append('id', id);
                save.append('catatan', isiEditor);

                unitTujuan.forEach(function(unitId) {
                    save.append('unit_tujuan[]', unitId);
                });

                $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: `/api/klaim/catatan/${id}/ubah`,
                    method: 'POST',
                    data: save,
                    cache: false,
                    contentType: false,
                    processData: false,
                    dataType: 'json',

                    success: function(res) {
                        verify();

                        iziToast.success({
                            title: 'Pesan Berhasil!',
                            message: `Catatan Berkas Klaim dengan ID#${id} telah berhasil diperbarui`,
                            position: 'topRight'
                        });

                        $('#ubahCatatan').modal('hide');
                    },

                    error: function(res) {
                        iziToast.error({
                            title: res.statusText + ' (Code ' + res.status + ')',
                            message: res.responseText,
                            position: 'topRight'
                        });
                    }
                });
            }

            function hapusCatatan(id) {
                $('#id_hapus_catatan').val(id);
                $('#tx_hapus_catatan').text(id);
                var inputs = document.getElementById('setujuhapuscatatan');
                inputs.checked = false;
                $('#hapusCatatan').modal('show');
            }

            function prosesHapusCatatan() {
                var checkboxHapus = $('#setujuhapuscatatan').is(":checked");
                if (checkboxHapus == false) {
                    iziToast.error({
                        title: 'Pesan Galat!',
                        message: 'Mohon menyetujui untuk dilakukan penghapusan catatan berkas klaim tersebut',
                        position: 'topRight'
                    });
                } else {
                    // PROSES HAPUS
                    var id = $('#id_hapus_catatan').val();
                    $.ajax({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        url: `/api/klaim/catatan/${id}/hapus`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            verify();
                            iziToast.success({
                                title: 'Pesan Berhasil!',
                                message: `Catatan Berkas Klaim berhasil dihapus dari datarecord`,
                                position: 'topRight'
                            });
                            $('#hapusCatatan').modal('hide');
                        }
                    })
                }
            }

            async function executeSafely(callback, nama) {
                try {
                    await callback();
                } catch (error) {
                    console.error(`${nama} gagal:`, error);
                }
            }

            async function checkAll(el) {
                if (el.checked) {
                    $('#ck_all').prop('disabled', true);

                    try {
                        $('#ck_individual').prop('checked', true);
                        await executeSafely(
                            () => individual('{{ $list['KUNJUNGAN'] }}'),
                            'Individual'
                        );

                        $('#ck_resume').prop('checked', true);
                        await executeSafely(
                            () => resume('{{ $list['KUNJUNGAN'] }}'),
                            'Resume'
                        );

                        $('#ck_sep').prop('checked', true);
                        await executeSafely(
                            () => sep('{{ $list['KUNJUNGAN'] }}'),
                            'SEP'
                        );

                        $('#ck_skdp').prop('checked', true);
                        await executeSafely(
                            () => skdp('{{ $list['KUNJUNGAN'] }}'),
                            'SKDP'
                        );

                        $('#ck_billing').prop('checked', true);
                        await executeSafely(
                            () => billing('{{ $list['KUNJUNGAN'] }}'),
                            'Billing'
                        );

                        $('#ck_laboratorium').prop('checked', true);
                        await executeSafely(
                            () => laboratorium('{{ $list['KUNJUNGAN'] }}'),
                            'Laboratorium'
                        );

                        $('#ck_radiologi').prop('checked', true);
                        await executeSafely(
                            () => radiologi('{{ $list['KUNJUNGAN'] }}'),
                            'Radiologi'
                        );

                        $('#ck_triage').prop('checked', true);
                        await executeSafely(
                            () => triage('{{ $list['KUNJUNGAN'] }}'),
                            'Triage'
                        );

                        $('#ck_operasi').prop('checked', true);
                        await executeSafely(
                            () => operasi('{{ $list['KUNJUNGAN'] }}'),
                            'Operasi'
                        );
                    } finally {
                        $('#ck_all').prop('disabled', false);
                    }
                } else {
                    $('#ck_all').prop('disabled', false);

                    $('#preview')
                        .empty()
                        .append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);

                    clearCheckbox();
                }
            }

            function clearCheckbox() {
                $('#ck_all').prop('checked', false).prop('disabled',false);
                $('#ck_individual').prop('checked', false).prop('disabled',false);
                $('#ck_resume').prop('checked', false).prop('disabled',false);
                $('#ck_sep').prop('checked', false).prop('disabled',false);
                $('#ck_skdp').prop('checked', false).prop('disabled',false);
                $('#ck_billing').prop('checked', false).prop('disabled',false);
                $('#ck_laboratorium').prop('checked', false).prop('disabled',false);
                $('#ck_radiologi').prop('checked', false).prop('disabled',false);
                $('#ck_triage').prop('checked', false).prop('disabled',false);
                $('#ck_operasi').prop('checked', false).prop('disabled',false);
                $('#preview').empty().append(`Area ini akan menampilkan Preview Berkas Klaim yang dipilih`);
                iziToast.success({
                    title: 'Pesan Berhasil!',
                    message: 'Ceklist Berkas dan Area Preview berhasil dibersihkan',
                    position: 'topRight'
                });
            }

            // Mengecek apakah checkbox tercentang
            // var isChecked = $('input[type="checkbox"].form-check-input').prop('checked');
            // console.log(isChecked); // true jika tercentang, false jika tidak
        </script>

        <script>
            /**
             * =====================================================
             * KIRIM METADATA SEP KE CLAIM WORKSPACE
             * =====================================================
             */
            (function () {
                'use strict';

                function updateWorkspaceClaimMetadata() {
                    // Pastikan halaman dibuka melalui iframe.
                    if (window.parent === window) return;

                    const kunjungan = @js((string) ($list['KUNJUNGAN'] ?? ''));
                    const noSEP = @js((string) ($list['show']->NOSEP ?? ''));
                    const jenisKunjungan = @js((string) ($list['show']->JENIS_KUNJUNGAN ?? ''));

                    if (!kunjungan) {
                        console.warn(
                            '[SmartClaim] Nomor kunjungan belum tersedia.',
                            { kunjungan: kunjungan }
                        );

                        return;
                    }

                    window.parent.postMessage({
                        type: 'CLAIM_METADATA_UPDATED',
                        kunjungan: kunjungan,
                        metadata: {
                            noSEP: noSEP,
                            jenisKunjungan: jenisKunjungan
                        }
                    }, window.location.origin);

                    console.info(
                        '[SmartClaim] Metadata SEP dikirim ke ClaimWorkspace:',
                        {
                            kunjungan: kunjungan,
                            noSEP: noSEP,
                            jenisKunjungan: jenisKunjungan
                        }
                    );
                }

                // Kirim setelah halaman dan resource selesai dimuat.
                if (document.readyState === 'complete') {
                    updateWorkspaceClaimMetadata();
                } else {
                    window.addEventListener(
                        'load',
                        updateWorkspaceClaimMetadata,
                        { once: true }
                    );
                }
            })();
        </script>
    </div>
</div>

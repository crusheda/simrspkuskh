@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/v2/css/emr/tab.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/v2/css/emr/table_penunjang.css') }}">
@endpush

@php
    $idRuangan = (string) ($list['show']->IDRUANGAN ?? '');
    $kodeRuangan = substr($idRuangan, 0, 5);

    // True jika user memiliki role "admin", meskipun punya role lain juga
    $isAdmin = auth()->user()->hasRole('admin');

    // Filter ruangan hanya berlaku untuk user yang BUKAN admin
    $filterPengkajianRuangan = !$isAdmin;
@endphp

<div id="apiLoadingBar" class="api-loading-bar" aria-hidden="true">
    <div class="api-loading-bar__progress"></div>
</div>
<div class="row">
    <div class="col-xl-3" id="pengkajian-sidebar-col">
        <a href="#" class="d-inline-flex align-items-center d-xl-none btn btn-dark w-100 mb-2" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_component">
            <i class="ti ti-menu-2 me-2"></i> Menu Form Pengkajian
        </a>
        <div class="offcanvas-xl offcanvas-start component-offcanvas" tabindex="-1" id="offcanvas_component">
            <div class="offcanvas-header">
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#offcanvas_component" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body p-0" style="display: block;">
                <div class="card position-xl-fixed sidebar-menu mb-0">
                    {{-- <div class="card-header p-3">
                        <div class="form-search">
                            <i class="ph-duotone ph-magnifying-glass icon-search"></i>

                            <input
                                type="text"
                                class="form-control"
                                id="compo-menu-search"
                                placeholder="Cari Nama Formulir..."
                                autocomplete="off">

                            <button type="button" class="btn-clear-search" id="clear-search" hidden>
                                <i class="ph-duotone ph-eraser text-danger"></i>
                            </button>
                        </div>
                    </div> --}}
                    <div class="card-header p-3 d-flex align-items-center gap-2">
                        <div class="form-search flex-grow-1">
                            <i class="ph-duotone ph-magnifying-glass icon-search"></i>

                            <input
                                type="text"
                                class="form-control"
                                id="compo-menu-search"
                                placeholder="Cari Nama Formulir..."
                                autocomplete="off">

                            <button
                                type="button"
                                class="btn-clear-search"
                                id="clear-search"
                                hidden>
                                <i class="ph-duotone ph-eraser text-danger"></i>
                            </button>
                        </div>

                        <button
                            type="button"
                            class="btn btn-icon btn-action-telegram waves-effect waves-light"
                            id="btn-minimize-pengkajian"
                            title="Minimize Sidebar"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom">
                            <i class="ri-sidebar-fold-line fs-25"></i>
                        </button>
                    </div>
                    <div class="card-body p-0 menu-scroll" id="pengkajianMenu">
                        <div class="list-group">

                            <div class="list-group-item menu-group-title p-2" data-group="awal">
                                <h5 class="mt-2 ms-3">PENGKAJIAN AWAL</h5>
                            </div>

                            <!-- Gawat Darurat -->
                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center js-filter-ruangan"
                                data-form="pengkajian-gd"
                                data-group="awal"
                                data-pengkajian-ruangan="gd">
                                <span>Form Pengkajian Gawat Darurat</span>
                                <span class="ms-auto d-flex align-items-center gap-1 me-2 js-radar-parent-final-icons">
                                    {{-- Akan ditampilkan jika salah satu child sudah final --}}
                                    <i class="ri-stethoscope-line text-bg-danger d-none js-radar-parent-final-icon px-1 rounded"
                                        data-final-role="dokter"
                                        title="Form Gawat Darurat telah difinalisasi oleh dokter"></i>

                                    <i class="ri-nurse-line text-bg-success d-none js-radar-parent-final-icon px-1 rounded"
                                        data-final-role="perawat"
                                        title="Form Gawat Darurat telah difinalisasi oleh perawat"></i>
                                </span>
                            </a>

                            <div class="menu-wrapper js-filter-ruangan" data-pengkajian-ruangan="rajal">
                                <!-- Rawat Jalan -->
                                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center menu-collapse menu-parent"
                                data-bs-toggle="collapse"
                                href="#submenuRajal"
                                role="button" data-group="awal">
                                    <span>Form Pengkajian Rawat Jalan</span>
                                    <i class="ti ti-chevron-down submenu-icon"></i>
                                </a>
                                <div class="collapse submenu" id="submenuRajal">
                                    <div class="list-group">
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-dewasa"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Dewasa
                                        </a>
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-anak"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Anak
                                        </a>
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-neonatus"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Neonatus
                                        </a>
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-psikiatri"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Psikiatri
                                        </a>
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-geriatri"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Geriatri
                                        </a>
                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child"
                                            data-form="pengkajian-rajal-obsgyn"
                                            data-group="awal">
                                            <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                            Form Obsgyn
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="menu-wrapper js-filter-ruangan" data-pengkajian-ruangan="ranap">
                                <!-- Rawat Inap -->
                                {{-- <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center menu-collapse menu-parent"
                                    data-bs-toggle="collapse"
                                    href="#submenuRanap"
                                    role="button"
                                    data-group="awal">
                                    <span>Form Pengkajian Rawat Inap</span>
                                    <i class="ti ti-chevron-down submenu-icon"></i>
                                </a> --}}
                                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center menu-collapse menu-parent"
                                    data-bs-toggle="collapse"
                                    href="#submenuRanap"
                                    role="button"
                                    data-group="awal">
                                    <span>Form Pengkajian Rawat Inap</span>
                                    <span class="ms-auto d-flex align-items-center gap-1 me-2 js-ranap-parent-final-icons">
                                        {{-- Akan ditampilkan jika salah satu child sudah final --}}
                                        <i class="ri-stethoscope-line text-bg-danger d-none js-ranap-parent-final-icon px-1 rounded"
                                            data-final-role="dokter"
                                            title="Ada form Rawat Inap yang sudah difinalisasi dokter"></i>

                                        <i class="ri-nurse-line text-bg-success d-none js-ranap-parent-final-icon px-1 rounded"
                                            data-final-role="perawat"
                                            title="Ada form Rawat Inap yang sudah difinalisasi perawat"></i>
                                    </span>
                                    <i class="ti ti-chevron-down submenu-icon"></i>
                                </a>

                                <div class="collapse submenu" id="submenuRanap">
                                    <div class="list-group">

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child
                                                js-ranap-final d-flex align-items-center"
                                            data-form="pengkajian-ranap-dewasa"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Dewasa
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-stethoscope-line text-bg-danger d-none js-final-icon px-1 rounded"
                                                    data-final-key="rid_dokter"
                                                    title="Sudah difinalisasi dokter"></i>

                                                <i class="ri-nurse-line text-bg-success d-none js-final-icon px-1 rounded"
                                                    data-final-key="rid_perawat"
                                                    title="Sudah difinalisasi perawat"></i>
                                            </span>
                                        </a>

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child
                                                js-ranap-final d-flex align-items-center"
                                            data-form="pengkajian-ranap-anak"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Anak
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-stethoscope-line text-bg-danger d-none js-final-icon px-1 rounded"
                                                    data-final-key="ria_dokter"
                                                    title="Sudah difinalisasi dokter"></i>

                                                <i class="ri-nurse-line text-bg-success d-none js-final-icon px-1 rounded"
                                                    data-final-key="ria_perawat"
                                                    title="Sudah difinalisasi perawat"></i>
                                            </span>
                                        </a>

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child
                                                js-ranap-final d-flex align-items-center"
                                            data-form="pengkajian-ranap-neonatus"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Neonatus
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-stethoscope-line text-bg-danger d-none js-final-icon px-1 rounded"
                                                    data-final-key="rin_dokter"
                                                    title="Sudah difinalisasi dokter"></i>

                                                <i class="ri-nurse-line text-bg-success d-none js-final-icon px-1 rounded"
                                                    data-final-key="rin_perawat"
                                                    title="Sudah difinalisasi perawat"></i>
                                            </span>
                                        </a>

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child
                                                js-ranap-final d-flex align-items-center"
                                            data-form="pengkajian-ranap-obsgyn"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Obstetri dan Ginekologi
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-stethoscope-line text-bg-danger d-none js-final-icon px-1 rounded"
                                                    data-final-key="rio_dokter"
                                                    title="Sudah difinalisasi dokter"></i>

                                                <i class="ri-nurse-line text-bg-success d-none js-final-icon px-1 rounded"
                                                    data-final-key="rio_perawat"
                                                    title="Sudah difinalisasi perawat"></i>
                                            </span>
                                        </a>

                                    </div>
                                </div>
                            </div>

                            <div class="menu-wrapper js-filter-ruangan" data-pengkajian-ruangan="bedahanestesi">
                                {{-- Bedah & Anestesi --}}
                                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center menu-collapse menu-parent"
                                    data-bs-toggle="collapse"
                                    href="#submenuBedahAnestesi"
                                    role="button"
                                    data-group="awal">
                                    <span>Form Pengkajian Bedah & Anestesi</span>
                                    <i class="ti ti-chevron-down submenu-icon"></i>
                                </a>

                                <div class="collapse submenu" id="submenuBedahAnestesi">
                                    <div class="list-group">

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child js-final d-flex align-items-center"
                                            data-form="pengkajian-prabedah"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Pra Bedah
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                                    data-final-key="prabedah"
                                                    title="Sudah difinalisasi"></i>
                                            </span>
                                        </a>

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child js-final d-flex align-items-center"
                                            data-form="pengkajian-praanestesiinduksi"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Pra Anestesia Dan Induksi
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                                    data-final-key="praanestesiinduksi"
                                                    title="Sudah difinalisasi"></i>
                                            </span>
                                        </a>

                                        <a href="javascript:void(0);"
                                            class="list-group-item list-group-item-action ps-5 menu-child js-final d-flex align-items-center"
                                            data-form="pengkajian-laporananestesi"
                                            data-group="awal">
                                            <span>
                                                <i class="ph-duotone ph-arrow-elbow-down-right me-1"></i>
                                                Form Laporan Anestesi
                                            </span>

                                            <span class="ms-auto d-flex align-items-center gap-1">
                                                <i class="ri-stethoscope-line text-bg-danger d-none js-final-icon px-1 rounded"
                                                    data-final-key="lap_pasca_anestesi"
                                                    title="Sudah difinalisasi penata anestesi"></i>

                                                <i class="ri-nurse-line text-bg-success d-none js-final-icon px-1 rounded"
                                                    data-final-key="lap_anestesi"
                                                    title="Sudah difinalisasi dokter"></i>
                                            </span>
                                        </a>

                                    </div>
                                </div>
                            </div>

                            <div class="list-group-item menu-group-title p-2" data-group="khusus">
                                <h5 class="mt-2 ms-3">PENGKAJIAN KHUSUS</h5>
                            </div>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-remaja"
                                data-group="khusus">
                                <span>Form Pengkajian Remaja</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_remaja"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-terminal"
                                data-group="khusus">
                                <span>Form Pengkajian Terminal</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_terminal"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-nyerikronik"
                                data-group="khusus">
                                <span>Form Pengkajian Nyeri Kronik</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_nyerikronik"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-sistemimunterganggu"
                                data-group="khusus">
                                <span>Form Pengkajian Sistem Imun Terganggu</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_sistemimun"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-kecanduanobatalkohol"
                                data-group="khusus">
                                <span>Form Pengkajian Kecanduan Obat Terlarang</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_kecanduanobat"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-korbankekerasan"
                                data-group="khusus">
                                <span>Form Pengkajian Korban Kekerasan</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_korbankekerasan"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-penyakitmenular"
                                data-group="khusus">
                                <span>Form Pengkajian Penyakit Menular</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_penyakitmenular"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-lanjutan"
                                data-group="khusus">
                                <span>Form Pengkajian Lanjutan</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_lanjutan"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="pengkajian-khusus-risiko"
                                data-group="khusus">
                                    <span>Form Pengkajian Risiko Pasien</span>

                                    <span class="ms-auto d-flex align-items-center gap-1">
                                        <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="kh_pengkajian_risiko"
                                        title="Sudah difinalisasi"></i>
                                    </span>
                            </a>

                            <div class="list-group-item menu-group-title p-2" data-group="lain">
                                <h5 class="mt-2 ms-3">PENGKAJIAN LAIN</h5>
                            </div>

                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="form-transfer-pasien"
                                data-group="lain">
                                <span>Lembar Transfer Pasien</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="ln_transfer"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>
                            <a href="javascript:void(0);"
                                class="list-group-item list-group-item-action menu-item menu-parent js-final d-flex align-items-center"
                                data-form="form-discharge-planning"
                                data-group="lain">
                                <span>Ceklist Discharge Planning</span>

                                <span class="ms-auto d-flex align-items-center gap-1">
                                    <i class="ri-nurse-line text-bg-warning d-none js-final-icon px-1 rounded"
                                        data-final-key="ln_discharge"
                                        title="Sudah difinalisasi"></i>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-9" id="pengkajian-content-col">
        <div class="row">
            <div class="col-sm-12">
                <div id="formContent">
                    <div
                        class="d-flex justify-content-center align-items-center"
                        style="min-height: 70vh;"
                    >
                        <img
                            src="{{ asset('assets/v2/images/auth/vector1.svg') }}"
                            alt="" style="width: 600px;height:auto;"
                            class="img-fluid cover-img"
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="showCppt" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="showCpptLabel">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="showCpptLabel"><span class="badge text-bg-secondary">CPPT</span> | NORM.<a id="show-norm-cppt" class="text-primary"></a> | IDKUNJUNGAN : <a id="show-id-cppt" class="text-primary"></a></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <small><a><b>Tabel di bawah diurutkan berdasarkan <mark>TANGGAL</mark> datarecord CPPT pertama kali saat kunjungan pada tanggal tsb</b></a></small>
                <div class="table-responsive mt-2">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th style="width: 10%;">TANGGAL</th>
                                <th style="width: 40%;">CATATAN</th>
                                <th style="width: 20%;">PPA</th>
                                <th style="width: 10%;">JENIS</th>
                                <th style="width: 20%;">VERIFIKASI</th>
                            </tr>
                        </thead>
                        <tbody id="tampil-cppt">
                            <tr>
                                <td colspan="15">
                                    <center>
                                        <div class="spinner-border spinner-border-sm" role="status"></div>
                                    </center>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                {{-- <a href="#!" class="tooltip-test" data-bs-toggle="tooltip" title="Tooltip" data-container="#showCppt">that link</a> --}}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                {{-- <button type="button" class="btn btn-primary"></button> --}}
            </div>
        </div>
    </div>
</div>

<script>
    const formPengkajianAllowed = @json($list['form_pengkajian'] ?? []);

    $(function () {
        // Nilai kunjungan harus tersedia di scope yang sama dengan fungsi
        // global di bawah. Sebelumnya variabel ini belum pernah dideklarasikan.
        const kunjungan = @json($list['kunjungan'] ?? '');
        const isAdmin = @json($isAdmin);

        // ==========================================================
        // FILTER FORM PENGKAJIAN BERDASARKAN RUANGAN
        // ==========================================================
        function filterPengkajianBerdasarkanRuangan() {
            // ======================================================
            // ADMIN
            // Bersihkan seluruh penanda filter ruangan
            // ======================================================
            if (isAdmin) {

                $('.js-filter-ruangan')
                    .removeClass('d-none')
                    .removeAttr('data-ruangan-hidden')
                    .css('display', '');

                return;
            }

            const ruangan = String(
                @json($list['show']->IDRUANGAN ?? '')
            );

            // Ambil 5 digit pertama
            const kodeRuangan = ruangan.substring(0, 5);

            const mappingRuangan = {
                '10201': 'rajal',
                '10202': 'gd',
                '10203': 'ranap',
                '10208': 'bedahanestesi'
            };

            const jenisPengkajian = mappingRuangan[kodeRuangan];

            if (!jenisPengkajian) {
                return;
            }

            // ======================================================
            // SEMBUNYIKAN FORM YANG BUKAN MILIK RUANGAN
            // ======================================================
            $('.js-filter-ruangan').each(function () {

                const $element = $(this);

                const jenis = $element.data('pengkajian-ruangan');

                if (jenis !== jenisPengkajian) {

                    $element
                        .addClass('d-none')
                        .attr('data-ruangan-hidden', 'true')
                        .css('display', 'none');

                } else {

                    $element
                        .removeClass('d-none')
                        .removeAttr('data-ruangan-hidden')
                        .css('display', '');
                }
            });
        }

        function applyFilterRuangan() {
            // ======================================================
            // ADMIN
            // Semua form harus tampil seperti kondisi awal
            // ======================================================
            if (isAdmin) {

                $('#pengkajianMenu')
                    .find('[data-ruangan-hidden="true"]')
                    .removeClass('d-none')
                    .removeAttr('data-ruangan-hidden')
                    .css('display', '');

                return;
            }

            // ======================================================
            // USER NON ADMIN
            // Form yang tidak sesuai ruangan tetap disembunyikan
            // ======================================================
            $('#pengkajianMenu')
                .find('[data-ruangan-hidden="true"]')
                .addClass('d-none')
                .css('display', 'none');
        }

        // ==========================================================
        // FILTER FORM PENGKAJIAN BERDASARKAN HASIL CONTROLLER
        // ==========================================================
        function filterPengkajianBerdasarkanForm() {

            // Form utama yang memang kita filter
            const formYangDifilter = [
                'pengkajian-gd',

                'pengkajian-rajal-dewasa',
                'pengkajian-rajal-anak',
                'pengkajian-rajal-neonatus',
                'pengkajian-rajal-psikiatri',
                'pengkajian-rajal-geriatri',
                'pengkajian-rajal-obsgyn',

                'pengkajian-ranap-dewasa',
                'pengkajian-ranap-anak',
                'pengkajian-ranap-neonatus',
                'pengkajian-ranap-obsgyn',

                'pengkajian-prabedah',
                'pengkajian-praanestesiinduksi',
                'pengkajian-laporananestesi'
            ];

            $('#pengkajianMenu [data-form]').each(function () {

                const $element = $(this);
                const form = String($element.attr('data-form') || '');

                // Hanya filter form yang ada dalam daftar di atas.
                // Pengkajian Khusus dan Transfer tidak ikut tersentuh.
                if (!formYangDifilter.includes(form)) {
                    return;
                }

                if (formPengkajianAllowed.includes(form)) {

                    $element
                        .removeClass('d-none')
                        .removeAttr('data-form-hidden')
                        .css('display', '');

                } else {

                    $element
                        .addClass('d-none')
                        .attr('data-form-hidden', 'true')
                        .css('display', 'none');
                }
            });
        }


        // ==========================================================
        // APPLY SEMUA FILTER
        // ==========================================================
        function applyFilterPengkajian() {

            // Filter berdasarkan ruangan
            applyFilterRuangan();

            // Filter berdasarkan umur / poli / jenis form
            filterPengkajianBerdasarkanForm();
        }

        let activeApiRequests = 0;

        $(document).ready(function() {

            if (isAdmin) {

                $('#pengkajianMenu')
                    .find('.js-filter-ruangan')
                    .removeClass('d-none')
                    .removeAttr('data-ruangan-hidden')
                    .css('display', '');

                $('#pengkajianMenu')
                    .find('[data-form]')
                    .removeClass('d-none')
                    .removeAttr('data-form-hidden')
                    .css('display', '');

            } else {

                filterPengkajianBerdasarkanRuangan();
                filterPengkajianBerdasarkanForm();

            }

            tampilkanPenandaFinalisasi();

        });

        $(document).ajaxSend(function () {
            activeApiRequests++;
            $('#apiLoadingBar').addClass('is-loading')
                .attr('aria-hidden', 'false');
        });

        $(document).ajaxComplete(function () {
            activeApiRequests = Math.max(0, activeApiRequests - 1);

            if (activeApiRequests === 0) {
                $('#apiLoadingBar').removeClass('is-loading')
                    .attr('aria-hidden', 'true');

                $(document).trigger('page:api-ready');
            }
        });

        // ==========================
        // STARTING _ DISABLED AFTER CHECKBOX IS TRUE / ADA (ONLY INPUT LAINNYA)
        // ==========================
            /**
             * Enable / disable input lain-lain
             * berdasarkan checkbox yang dipilih.
             */
            function toggleInputLainnya($checkbox) {
                const target = $checkbox.data('target');
                const $input = $(target);

                if (!$input.length) {
                    return;
                }

                // Cari checkbox yang sedang terpilih
                const $selected = $(
                    `[data-target="${target}"]:checked`
                );

                // Jika pilihan yang terpilih mempunyai class buka-lainnya
                if ($selected.hasClass('buka-lainnya')) {
                    $input.prop('disabled', false);
                } else {
                    $input
                        .prop('disabled', true)
                        .val('');
                }
            }

            /**
             * Ketika user memilih checkbox
             */
            $(document).on('change', '.single-checkbox[data-target]', function () {
                toggleInputLainnya($(this));
            });

            /**
             * Inisialisasi kondisi awal.
             *
             * Ini penting setelah data dari AJAX dimasukkan
             * ke checkbox.
             */
            function initInputLainnya() {
                $('.single-checkbox[data-target]').each(function () {
                    toggleInputLainnya($(this));
                });
            }

            // Jalankan saat halaman pertama kali selesai dimuat
            initInputLainnya();
        // ==========================
        // ENDED _ DISABLED AFTER CHECKBOX IS TRUE / ADA (ONLY INPUT LAINNYA)
        // ==========================

        $(document).on(
            'input',
            'input[type="number"][min][max]',
            function () {

                const min = parseFloat(this.min);
                const max = parseFloat(this.max);
                const value = parseFloat(this.value);

                // Kosongkan jika nilai di luar range
                if (!isNaN(value) && (value < min || value > max)) {
                    this.value = '';
                }
            }
        );

        // Menandai menu aktif jika URL sama (opsional)
        const menu = $('#pengkajianMenu');
        let pageUrl = window.location.href.split(/[?#]/)[0];

        $('.component-list-card a').each(function () {
            if ($(this).attr('href') !== '' && this.href === pageUrl) {
                $(this).addClass('active');
            }
        });

        // ==========================
        // SEARCH MENU FORM
        // ==========================
        $('#compo-menu-search').on('input', function () {

            const keyword = $(this).val()
                .toLowerCase()
                .trim();

            const $menu = $('#pengkajianMenu');

            // =====================================================
            // RESET SEMUA MENU
            // =====================================================
            $menu.find('.menu-group-title').hide();
            $menu.find('.menu-item').hide();
            $menu.find('.menu-wrapper').hide();
            $menu.find('.menu-child').hide();

            $menu.find('.submenu').removeClass('show');

            $menu.find('.submenu-icon')
                .removeClass('ti-chevron-up')
                .addClass('ti-chevron-down');

            // =====================================================
            // SEARCH KOSONG
            // =====================================================
            if (keyword === '') {

                $menu.find('.menu-group-title').show();
                $menu.find('.menu-item').show();
                $menu.find('.menu-wrapper').show();
                $menu.find('.menu-child').show();

                // Kembalikan filter ruangan
                // applyFilterRuangan();
                applyFilterPengkajian();

                return;
            }

            // =====================================================
            // PECAH KEYWORD MENJADI KATA
            // Contoh:
            // "transfer pasien"
            // menjadi ["transfer", "pasien"]
            // =====================================================
            const keywords = keyword
                .split(/\s+/)
                .filter(Boolean);

            const matchedGroups = new Set();

            // =====================================================
            // FUNGSI NORMALISASI TEXT
            // =====================================================
            function normalizeText(text) {
                return String(text || '')
                    .toLowerCase()
                    .replace(/\s+/g, ' ')
                    .trim();
            }

            // =====================================================
            // FUNGSI CEK KEYWORD
            // SEMUA KATA HARUS ADA
            // =====================================================
            function isMatch(text) {

                const normalizedText = normalizeText(text);

                return keywords.every(function (word) {
                    return normalizedText.includes(word);
                });
            }

            // =====================================================
            // 1. MENU BIASA
            // Contoh:
            // Lembar Transfer Pasien
            // =====================================================
            $menu.find('.menu-item').each(function () {

                const $item = $(this);

                // Ambil span pertama agar icon finalisasi
                // tidak ikut dihitung sebagai text pencarian
                const text = normalizeText(
                    $item
                        .children('span')
                        .first()
                        .text()
                );

                const group = String(
                    $item.attr('data-group') || ''
                );

                if (isMatch(text)) {

                    // Jangan tampilkan jika diblokir berdasarkan ruangan
                    if ($item.attr('data-ruangan-hidden') === 'true') {
                        $item.css('display', 'none');
                        return;
                    }

                    // Jangan tampilkan jika diblokir berdasarkan
                    // umur / poli / jenis pengkajian
                    if ($item.attr('data-form-hidden') === 'true') {
                        $item.css('display', 'none');
                        return;
                    }

                    $item.css('display', 'flex');

                    if (group) {
                        matchedGroups.add(group);
                    }

                } else {

                    $item.css('display', 'none');

                }
            });

            // =====================================================
            // 2. MENU DENGAN SUBMENU
            // =====================================================
            $menu.find('.menu-wrapper').each(function () {

                const $wrapper = $(this);

                const $parent = $wrapper
                    .find('.menu-collapse')
                    .first();

                // =================================================
                // TEXT PARENT
                // =================================================
                const parentText = normalizeText(
                    $parent
                        .children('span')
                        .first()
                        .text()
                );

                const group = String(
                    $parent.attr('data-group') || ''
                );

                let childMatched = false;

                // =================================================
                // CEK SETIAP CHILD
                // =================================================
                $wrapper.find('.menu-child').each(function () {

                    const $child = $(this);

                    /*
                    * Ambil TEXT CHILD SAJA.
                    *
                    * Tidak menggunakan parentText + childText.
                    *
                    * Clone digunakan agar icon <i> tidak ikut
                    * mempengaruhi text pencarian.
                    *
                    * Ini juga membuat struktur berikut sama-sama
                    * bisa dibaca:
                    *
                    * Rawat Jalan:
                    * <i>...</i> Form Dewasa
                    *
                    * Rawat Inap:
                    * <span>
                    *     <i>...</i> Form Dewasa
                    * </span>
                    */

                    const $clone = $child.clone();

                    // Hapus semua icon dari hasil clone
                    $clone.find('i').remove();

                    const childText = normalizeText(
                        $clone.text()
                    );

                    // =============================================
                    // CHILD COCOK
                    // =============================================
                    if (isMatch(childText)) {

                        // Jangan tampilkan jika diblokir berdasarkan
                        // umur / poli / jenis pengkajian
                        if ($child.attr('data-form-hidden') === 'true') {
                            $child.css('display', 'none');
                            return;
                        }

                        // Jangan tampilkan jika diblokir berdasarkan ruangan
                        if ($wrapper.attr('data-ruangan-hidden') === 'true') {
                            $child.css('display', 'none');
                            return;
                        }

                        $child.css('display', 'flex');

                        childMatched = true;

                    } else {

                        $child.css('display', 'none');

                    }
                });

                // =================================================
                // ADA CHILD YANG COCOK
                // =================================================
                if (childMatched) {

                    // Jangan tampilkan jika diblokir berdasarkan ruangan
                    if ($wrapper.attr('data-ruangan-hidden') === 'true') {
                        $wrapper.css('display', 'none');
                        return;
                    }

                    $wrapper.css('display', 'block');

                    $parent.css('display', 'flex');

                    // Buka submenu
                    $wrapper.find('.submenu')
                        .addClass('show');

                    $wrapper.find('.submenu-icon')
                        .removeClass('ti-chevron-down')
                        .addClass('ti-chevron-up');

                    if (group) {
                        matchedGroups.add(group);
                    }

                } else {

                    // =================================================
                    // TIDAK ADA CHILD YANG COCOK
                    // =================================================

                    /*
                    * Cek apakah PARENT sendiri cocok.
                    *
                    * Contoh:
                    * search "rawat jalan"
                    *
                    * Maka hanya dropdown Rawat Jalan yang tampil,
                    * tanpa otomatis menampilkan seluruh child.
                    */

                    // if (isMatch(parentText)) {

                    //     $wrapper.css('display', 'block');

                    //     $parent.css('display', 'flex');

                    //     if (group) {
                    //         matchedGroups.add(group);
                    //     }

                    // } else {

                    //     $wrapper.css('display', 'none');

                    // }
                    if (isMatch(parentText)) {

                        if ($wrapper.attr('data-ruangan-hidden') === 'true') {
                            $wrapper.css('display', 'none');
                            return;
                        }

                        $wrapper.css('display', 'block');

                        $parent.css('display', 'flex');

                        // Tampilkan hanya child yang tidak diblokir
                        $wrapper.find('.menu-child').each(function () {

                            const $child = $(this);

                            if (
                                $child.attr('data-form-hidden') === 'true' ||
                                $child.attr('data-ruangan-hidden') === 'true'
                            ) {
                                $child.css('display', 'none');
                            } else {
                                $child.css('display', 'flex');
                            }

                        });

                        $wrapper.find('.submenu')
                            .addClass('show');

                        $wrapper.find('.submenu-icon')
                            .removeClass('ti-chevron-down')
                            .addClass('ti-chevron-up');

                        if (group) {
                            matchedGroups.add(group);
                        }

                    }
                }
            });

            // =====================================================
            // 3. GROUP TITLE
            // HANYA TAMPIL JIKA GROUP MEMILIKI HASIL
            // =====================================================
            $menu.find('.menu-group-title').each(function () {

                const $title = $(this);

                const group = String(
                    $title.attr('data-group') || ''
                );

                if (matchedGroups.has(group)) {

                    $title.css('display', 'block');

                } else {

                    $title.css('display', 'none');

                }
            });

        });

        // ==========================
        // CLICK MENU FORM
        // ==========================
        $(document).on(
            'click',
            '#pengkajianMenu .menu-item, #pengkajianMenu .menu-child',
            function (e) {

                e.preventDefault();

                $('#pengkajianMenu')
                    .find('.menu-item, .menu-child')
                    .removeClass('active');

                $(this).addClass('active');

                loadForm($(this).data('form'));
            }
        );

        // =========================================================
        // SIDEBAR MINIMIZE
        // =========================================================
        function setSidebarMinimized(minimized) {

            const $sidebar = $('#pengkajian-sidebar-col');
            const $content = $('#pengkajian-content-col');
            const $button = $('#btn-minimize-pengkajian');

            if (!$sidebar.length) {
                return;
            }

            const $icon = $button.find('i');

            $sidebar.toggleClass('minimized', minimized);
            $content.toggleClass('expanded', minimized);

            if (minimized) {

                $button.attr('title', 'Maximize Menu');

                $icon
                    .removeClass('ri-sidebar-fold-line')
                    .addClass('ri-sidebar-unfold-line');

            } else {

                $button.attr('title', 'Minimize Menu');

                $icon
                    .removeClass('ri-sidebar-unfold-line')
                    .addClass('ri-sidebar-fold-line');
            }
        }


        // =========================================================
        // RESTORE STATE
        // =========================================================

        if (window.innerWidth >= 1200) {

            const savedSidebarState =
                localStorage.getItem('pengkajianSidebarMinimized');

            setSidebarMinimized(savedSidebarState === 'true');
        }


        // =========================================================
        // BUTTON
        // =========================================================

        $('#btn-minimize-pengkajian').on('click', function () {

            const $sidebar = $('#pengkajian-sidebar-col');

            const minimized = !$sidebar.hasClass('minimized');

            setSidebarMinimized(minimized);

            localStorage.setItem(
                'pengkajianSidebarMinimized',
                minimized ? 'true' : 'false'
            );
        });

        // START INPUT SEARCH JS
        const searchInput = $('#compo-menu-search');
        const clearButton = $('#clear-search');

        searchInput.on('input', function () {
            clearButton.prop('hidden', $(this).val().trim() === '');
        });

        clearButton.on('click', function () {
            searchInput.val('').trigger('input').focus();
        });
        // END INPUT SEARCH JS

    });

    // ==========================
    // LOAD FORM AJAX
    // ==========================
    function loadForm(form)
    {
        // ==========================================================
        // CEK FORM YANG DIIZINKAN
        // ==========================================================
        const formYangDifilter = [
            'pengkajian-gd',

            'pengkajian-rajal-dewasa',
            'pengkajian-rajal-anak',
            'pengkajian-rajal-psikiatri',
            'pengkajian-rajal-geriatri',
            'pengkajian-rajal-obsgyn',

            'pengkajian-ranap-dewasa',
            'pengkajian-ranap-anak',
            'pengkajian-ranap-neonatus',
            'pengkajian-ranap-obsgyn',

            'pengkajian-prabedah',
            'pengkajian-praanestesiinduksi',
            'pengkajian-laporananestesi'
        ];

        if (
            formYangDifilter.includes(form) &&
            !formPengkajianAllowed.includes(form)
        ) {

            console.warn(
                'Form tidak diizinkan:',
                form
            );

            $('#formContent').html(`
                <div class="card">
                    <div class="card-body p-3">
                        <div class="alert alert-warning mb-0">
                            Form pengkajian ini tidak tersedia
                            untuk pasien/kunjungan ini.
                        </div>
                    </div>
                </div>
            `);

            return;
        }

        $('#formContent').html(`
            <div class="card">
                <div class="card-body p-3">
                    <div class="d-flex flex-column align-items-center justify-content-center py-5">
                        <div class="spinner-border text-primary mb-3"></div>
                        <h6 class="mb-1">
                            Memuat Form...
                        </h6>
                        <small class="text-muted">
                            Mohon tunggu sebentar...
                        </small>
                    </div>
                </div>
            </div>
        `);

        $.ajax({
            url: `/v2/erm/form/${form}/${kunjungan}`,
            type: 'GET',

            success: function (html) {

                console.log('Form:', form);

                const content = `
                    <div class="card">
                        <div class="card-body p-3">
                            ${html}
                        </div>
                    </div>
                `;

                $('#formContent').html(content);
            },

            error: function (xhr) {

                console.error(
                    'Gagal load form:',
                    xhr.responseText
                );

                $('#formContent').html(`
                    <div class="card">
                        <div class="card-body p-3">
                            <div class="alert alert-danger mb-0">
                                <strong>Gagal!</strong><br>
                                Form tidak dapat dimuat.
                            </div>
                        </div>
                    </div>
                `);
            }
        });
    }

    // ==========================
    // GET VALUE FORM BY NAME
    // ==========================
    function getFormDataByName($wrapper, additionalData = {}) {
        const data = { ...additionalData };

        $wrapper.find('[name]').each(function () {
            const $field = $(this);
            const name = this.name;
            const type = (this.type || '').toLowerCase();

            // Radio
            if (type === 'radio') {
                if ($field.is(':checked')) {
                    data[name] = $field.val();
                }
                return;
            }

            // // Checkbox
            // if (type === 'checkbox') {
            //     if (!(name in data)) {
            //         data[name] = null;
            //     }

            //     if ($field.is(':checked')) {
            //         data[name] = $field.val() || 1;
            //     }

            //     return;
            // }

            // ==========================================================
            // CHECKBOX
            // ==========================================================
            if (type === 'checkbox') {

                // ======================================================
                // CHECKBOX ARRAY
                // ======================================================
                if (name.endsWith('[]')) {

                    if (!Array.isArray(data[name])) {
                        data[name] = [];
                    }

                    if ($field.is(':checked')) {
                        data[name].push(
                            $field.val() || 1
                        );
                    }

                    return;
                }


                // ======================================================
                // CHECKBOX BIASA
                // ======================================================
                if (!(name in data)) {
                    data[name] = null;
                }

                if ($field.is(':checked')) {
                    data[name] = $field.val() || 1;
                }

                return;
            }

            // Input biasa, select, textarea
            data[name] = $field.val();
        });

        return data;
    }

    window.updatePenandaFinalisasi = function (formKey, isFinal) {

        // ==========================================================
        // UPDATE ICON CHILD
        // ==========================================================

        const $icons = $(
            `.js-final-icon[data-final-key="${formKey}"]`
        );

        if ($icons.length) {
            $icons.toggleClass('d-none', !isFinal);
        }


        // ==========================================================
        // UPDATE ICON PARENT GAWAT DARURAT
        // ==========================================================

        if (formKey === 'gd_dokter') {

            $('.js-radar-parent-final-icon[data-final-role="dokter"]')
                .toggleClass('d-none', !isFinal);

        }

        if (formKey === 'gd_perawat') {

            $('.js-radar-parent-final-icon[data-final-role="perawat"]')
                .toggleClass('d-none', !isFinal);

        }


        // ==========================================================
        // UPDATE ICON PARENT RAWAT INAP
        // ==========================================================

        updatePenandaFinalisasiParentRanap();

    };

    function updatePenandaFinalisasiParentRanap() {

        const $parent = $('#submenuRanap')
            .closest('.menu-wrapper')
            .find('.menu-collapse')
            .first();

        if (!$parent.length) {
            return;
        }


        // ==========================================================
        // CEK FINALISASI DOKTER
        // ==========================================================

        const dokterFinal = $('#submenuRanap')
            .find('.js-final-icon[data-final-key$="_dokter"]')
            .filter(function () {
                return !$(this).hasClass('d-none');
            })
            .length > 0;


        // ==========================================================
        // CEK FINALISASI PERAWAT
        // ==========================================================

        const perawatFinal = $('#submenuRanap')
            .find('.js-final-icon[data-final-key$="_perawat"]')
            .filter(function () {
                return !$(this).hasClass('d-none');
            })
            .length > 0;


        // ==========================================================
        // UPDATE ICON PARENT
        // ==========================================================

        $parent
            .find('.js-ranap-parent-final-icon[data-final-role="dokter"]')
            .toggleClass('d-none', !dokterFinal);

        $parent
            .find('.js-ranap-parent-final-icon[data-final-role="perawat"]')
            .toggleClass('d-none', !perawatFinal);
    }

    window.tampilkanPenandaFinalisasi = function () {

        // Ambil semua final key dari icon child
        const formKeys = $('.js-final-icon')
            .map(function () {
                return $(this).data('final-key');
            })
            .get();


        // Tambahkan final key Gawat Darurat
        formKeys.push('gd_dokter');
        formKeys.push('gd_perawat');


        // Hilangkan duplikasi key
        const uniqueFormKeys = [...new Set(formKeys)];


        const KUNJUNGAN = @json($list['KUNJUNGAN'] ?? '');


        $.ajax({

            url: `/api/v2/emr/pengkajian/status-finalisasi/${KUNJUNGAN}`,

            type: 'GET',

            dataType: 'json',

            cache: false,

            data: {
                formKeys: uniqueFormKeys,
                _ts: Date.now()
            },


            beforeSend: function () {

                // Sembunyikan seluruh icon Gawat Darurat
                $('.js-radar-parent-final-icon')
                    .addClass('d-none');

            },


            success: function (response) {

                console.log('Form keys finalisasi:', uniqueFormKeys);

                console.log('Response finalisasi:', response);


                const data = response?.data || {};


                Object.entries(data).forEach(function ([formKey, item]) {

                    window.updatePenandaFinalisasi(
                        formKey,
                        Boolean(item?.is_final)
                    );

                });


                // Pastikan parent Rawat Inap diperbarui
                updatePenandaFinalisasiParentRanap();

            },


            error: function (xhr) {

                console.error(
                    'Gagal mengambil status finalisasi:',
                    xhr.responseJSON || xhr.responseText
                );

            }

        });

    };

    window.tampilkanPenandaFinalisasi();

    // ==========================
    // GET CPPT
    // ==========================
    function showCppt(kjg) {
        $('#show-id-cppt').text(kjg);
        const $btnCppt = $('.btnLihatCPPT');
        $.ajax({
            url: "/api/pasien/"+kjg+"/cppt",
            type: 'GET',
            dataType: 'json',
            beforeSend: function() {
                $btnCppt.prop('disabled', true).html('<i class="ri-refresh-line ri-spin me-1"></i> Memuat CPPT...');
            },
            success: function(res) {
                $("#tampil-cppt").empty();
                $('#show-norm-cppt').text(res.pen.NORM);
                if (res.show.length != 0) {
                    res.show.forEach(item => {
                        content = ``;
                        content += `<tr>
                                        <td class="custom-column-cppt">${item.TANGGAL}</td>
                                        <td class="custom-column-cppt">${item.CATATAN}<br>${item.INSTRUKSI?"<b>I/ : </b>"+item.INSTRUKSI:''}</td>
                                        <td class="custom-column-cppt">${item.PPA}<br><span class="badge rounded-pill text-bg-primary">${item.JNSPPA}</span></td>
                                        <td class="custom-column-cppt">${item.TBAK_SBAR?item.TBAK_SBAR:'-'}</td>
                                        <td class="custom-column-cppt">${item.VERIFIKASI?'Diverifkasi Oleh<br><b class="text-success">'+item.VERIFIKATOR+'</b><br>Pada '+item.TGLVERIFIKASI:'Belum Diverifikasi'}</td>
                                    </tr>
                        `;
                        $('#tampil-cppt').append(content);
                    })
                    $('#showCppt').modal('show');
                } else {
                    iziToast.error({
                        title: 'Maaf!',
                        message: 'Data CPPT tidak ditemukan / belum diisi',
                        position: 'topRight'
                    });
                }
            },
            error: function (xhr) {
                let message = 'Data gagal ditampilkan.';

                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    message = Object.values(xhr.responseJSON.errors)
                        .flat()
                        .join('<br>');
                } else if (xhr.responseJSON?.message) {
                    message = xhr.responseJSON.message;
                }
                iziToast.error({
                    title: 'Proses Gagal!',
                    message: message,
                    position: 'topRight'
                });
            },
            complete: function() {
                $btnCppt.prop('disabled', false).html('<i class="ri-booklet-line me-1"></i> Lihat CPPT');
            }
        })
    }

    // FOR STATUS BAR PROGRESS API
    (function ($) {
    })(jQuery);
</script>

{{-- TOMBOL KEMBALI KE BUTTON PEMERIKSAAN PENUNJANG --}}
{{-- <script>
(function () {

    // =====================================================
    // SINGLE INITIALIZATION
    // =====================================================

    if (window.__penunjangBackButtonInitialized) {
        return;
    }

    window.__penunjangBackButtonInitialized = true;


    // =====================================================
    // AMBIL TOGGLE ACCORDION YANG AKTIF
    // =====================================================

    function getActiveToggle(wrapper) {

        if (!wrapper) return null;

        const accordion = wrapper.querySelector(
            '#accordionPemeriksaanPenunjang'
        );

        if (!accordion) return null;

        let activeId = wrapper.dataset.activePanel;

        let panel = activeId
            ? document.getElementById(activeId)
            : null;

        // Pastikan panel masih terbuka.
        if (
            !panel ||
            !accordion.contains(panel) ||
            !panel.classList.contains('show')
        ) {

            const openedPanels = accordion.querySelectorAll(
                '.accordion-collapse.show'
            );

            panel = openedPanels.length
                ? openedPanels[openedPanels.length - 1]
                : null;

            activeId = panel?.id;
        }

        if (!panel) return null;

        // Cari tombol yang mengontrol panel tersebut.
        return Array.from(
            accordion.querySelectorAll(
                '.accordion-button[data-bs-target]'
            )
        ).find(function (toggle) {

            return toggle.getAttribute('data-bs-target') ===
                `#${activeId}`;

        }) || null;
    }


    // =====================================================
    // DETEKSI BATAS ATAS SCROLL CONTAINER
    // =====================================================

    function getScrollContainerTop(element) {

        let top = 0;
        let parent = element.parentElement;

        while (
            parent &&
            parent !== document.body &&
            parent !== document.documentElement
        ) {

            const style = window.getComputedStyle(parent);

            const overflowY = style.overflowY;

            if (
                ['auto', 'scroll', 'hidden', 'clip'].includes(overflowY)
            ) {

                const rect = parent.getBoundingClientRect();

                top = Math.max(
                    top,
                    rect.top + parent.clientTop
                );

            }

            parent = parent.parentElement;
        }

        return top;
    }


    // =====================================================
    // CEK APAKAH ACCORDION SUDAH TERLEWATI
    // =====================================================

    function isAccordionOutOfView(toggle) {

        if (!toggle) return false;

        const rect = toggle.getBoundingClientRect();

        const containerTop = getScrollContainerTop(toggle);

        return rect.bottom <= containerTop + 2;
    }


    // =====================================================
    // UPDATE TOMBOL KEMBALI
    // =====================================================

    function updatePenunjangBackButtons() {

        document.querySelectorAll(
            '.js-penunjang-navigation'
        ).forEach(function (wrapper) {

            const button = wrapper.querySelector(
                '#btnBackToPenunjang'
            );

            if (!button) return;

            const toggle = getActiveToggle(wrapper);

            const shouldShow = Boolean(
                toggle && isAccordionOutOfView(toggle)
            );

            button.classList.toggle('show', shouldShow);

            button.setAttribute(
                'aria-hidden',
                shouldShow ? 'false' : 'true'
            );

            button.setAttribute(
                'tabindex',
                shouldShow ? '0' : '-1'
            );

        });

    }


    // =====================================================
    // SIMPAN ACCORDION YANG DIKLIK
    // =====================================================

    document.addEventListener('click', function (e) {

        const toggle = e.target.closest(
            '#accordionPemeriksaanPenunjang .accordion-button[data-bs-toggle="collapse"]'
        );

        if (!toggle) return;

        const wrapper = toggle.closest(
            '.js-penunjang-navigation'
        );

        if (!wrapper) return;

        const target = toggle.getAttribute('data-bs-target');

        if (!target) return;

        const panelId = target.replace(/^#/, '');

        // Jika sedang terbuka, berarti klik ini akan menutup.
        if (toggle.getAttribute('aria-expanded') === 'true') {

            if (wrapper.dataset.activePanel === panelId) {
                delete wrapper.dataset.activePanel;
            }

        } else {

            // Simpan panel yang akan dibuka.
            wrapper.dataset.activePanel = panelId;

        }

        // Tunggu transisi Bootstrap selesai.
        setTimeout(updatePenunjangBackButtons, 400);

    }, true);


    // =====================================================
    // EVENT BOOTSTRAP: SHOWN
    // =====================================================

    document.addEventListener('shown.bs.collapse', function (e) {

        const accordion = e.target.closest(
            '#accordionPemeriksaanPenunjang'
        );

        if (!accordion) return;

        const wrapper = accordion.closest(
            '.js-penunjang-navigation'
        );

        if (!wrapper) return;

        wrapper.dataset.activePanel = e.target.id;

        requestAnimationFrame(updatePenunjangBackButtons);

    }, true);


    // =====================================================
    // EVENT BOOTSTRAP: HIDDEN
    // =====================================================

    document.addEventListener('hidden.bs.collapse', function (e) {

        const accordion = e.target.closest(
            '#accordionPemeriksaanPenunjang'
        );

        if (!accordion) return;

        const wrapper = accordion.closest(
            '.js-penunjang-navigation'
        );

        if (!wrapper) return;

        if (wrapper.dataset.activePanel === e.target.id) {
            delete wrapper.dataset.activePanel;
        }

        requestAnimationFrame(updatePenunjangBackButtons);

    }, true);


    // =====================================================
    // KLIK TOMBOL KEMBALI
    // =====================================================

    document.addEventListener('click', function (e) {

        const button = e.target.closest(
            '.btn-back-penunjang'
        );

        if (!button) return;

        const wrapper = button.closest(
            '.js-penunjang-navigation'
        );

        if (!wrapper) return;

        const toggle = getActiveToggle(wrapper);

        if (!toggle) return;

        toggle.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });

    });


    // =====================================================
    // DETEKSI SCROLL
    // =====================================================

    let animationFrame = null;

    function handleScroll() {

        if (animationFrame) return;

        animationFrame = requestAnimationFrame(function () {

            updatePenunjangBackButtons();

            animationFrame = null;

        });

    }

    // Scroll halaman dan seluruh scroll container.
    document.addEventListener(
        'scroll',
        handleScroll,
        {
            passive: true,
            capture: true
        }
    );

    window.addEventListener(
        'scroll',
        handleScroll,
        { passive: true }
    );

    window.addEventListener(
        'resize',
        handleScroll
    );


    // =====================================================
    // DETEKSI PERUBAHAN DOM (AJAX)
    // =====================================================

    const observer = new MutationObserver(function () {

        handleScroll();

    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });


    // =====================================================
    // DEBUG / FUNGSI GLOBAL
    // =====================================================

    window.updatePenunjangBackButtons =
        updatePenunjangBackButtons;

    updatePenunjangBackButtons();

})();
</script> --}}

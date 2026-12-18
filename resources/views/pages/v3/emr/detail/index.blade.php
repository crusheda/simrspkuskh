@extends('layouts.v3.emr')

@section('title', 'Detail Rekam Medis')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/v3/components/emr/alergi.css') }}">
    <link rel="stylesheet" href="{{ asset('css/v3/components/emr/cppt.css') }}">
    <link rel="stylesheet" href="{{ asset('css/v3/components/emr/nav.css') }}">
    <link rel="stylesheet" href="{{ asset('css/v3/components/emr/catatan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/v3/components/emr/uploads.css') }}">
@endpush

@section('content')
{{-- ==========================================================
    GLOBAL DATA EMR
========================================================== --}}
<script>
    window.EMRData = {
        kunjungan: @json($list["KUNJUNGAN"]),
        jenisKunjungan: @json($list["show"]->JENISKUNJUNGAN),
        ruangan: @json($list["show"]->IDRUANGAN),
        namaRuangan: @json($list["show"]->NAMARUANGAN),
        idDokter: @json($list["show"]->IDDOKTER),
        idDokterBPJS: @json($list["show"]->IDDOKTERBPJS),
        namaDokter: @json($list["show"]->NAMADOKTER),
        rm: @json($list["show"]->NORM),
        namaPasien: @json($list["show"]->NAMAPASIEN),
        tglLahir: @json($list["show"]->TGLLAHIRPASIEN),
        umur: @json($list["show"]->UMURPASIEN),
        namaAsuransi: @json($list["show"]->NAMAASURANSI),
        refIdAsuransi: @json($list['show']->REFIDASURANSI),
        idAsuransi: @json($list['show']->IDASURANSI),
        noAsuransi: @json($list["show"]->NOASURANSI),
        tgl_sep: @json($list["show"]->TGLSEP),
        sep: @json($list["show"]->NOSEP),
        tgl_kfr: @json(now()->format('Y-m-d H:i:s')),
        tgl_masuk: @json($list["show"]->MASUK),
        tgl_keluar: @json($list['show']->KELUAR),
        tgl_sep_date: @json(
            $list["show"]->TGLSEP
                ? substr($list["show"]->TGLSEP, 0, 10)
                : null
        ),
        statusKunjungan: @json($list["show"]->STATUS),
        currentUserId: @json(auth()->id())
    };
</script>
<div class="row gy-4 p-2">
    <div class="col-sm-12">
        <div id="alert-potensi-readmisi">
            @if ($list['readmisi']['potensi_readmisi'])
                <div class="d-flex align-items-center justify-content-between gap-3 p-2 px-3 rounded-3 border border-danger-subtle bg-danger-subtle pb-2 mb-2">

                    {{-- Left Content --}}
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="d-flex align-items-center justify-content-center rounded-circle bg-danger text-white flex-shrink-0"
                            style="width: 36px; height: 36px;">
                            <i class="ri-alarm-warning-line fs-5"></i>
                        </div>

                        <div class="min-w-0">
                            <div class="fw-bold text-danger">
                                Potensi Readmisi
                            </div>
                            <div class="small text-body-secondary">
                                Riwayat kepulangan dalam rentang 30 hari
                            </div>
                        </div>
                    </div>

                    {{-- Right Content --}}
                    <div class="d-flex align-items-center gap-3 flex-shrink-0">
                        <div class="text-end">
                            <div class="small text-body-secondary">
                                <i class="ri-calendar-check-line me-1"></i>
                                Pulang Sebelumnya
                            </div>
                            <div class="fw-semibold text-body">
                                {{ \Carbon\Carbon::parse($list['readmisi']['tanggal_pulang_sebelumnya'])->translatedFormat('d M Y') }}
                            </div>
                        </div>

                        <div class="vr opacity-25" style="height: 32px;"></div>

                        <div class="text-end">
                            <div class="small text-body-secondary">
                                <i class="ri-time-line me-1"></i>
                                Selisih
                            </div>
                            <div class="fw-bold text-danger">
                                {{ $list['readmisi']['selisih_hari'] }} hari
                            </div>
                        </div>
                    </div>

                </div>
            @endif
        </div>
        <div id="alert-catatan-pasien" class="alert-catatan-pasien d-none">
            <div class="alert-catatan-shell mb-2">

                {{-- ICON --}}
                <div class="alert-catatan-icon">
                    <i class="ph-duotone ph-notepad"></i>
                </div>

                {{-- LABEL --}}
                <div class="alert-catatan-title">
                    Catatan Pasien
                </div>

                {{-- META --}}
                <div class="alert-catatan-meta">
                    <span id="alert-catatan-tipe"></span>
                    <span class="alert-catatan-dot">•</span>
                    <span id="alert-catatan-tanggal"></span>
                    <span id="alert-catatan-status"></span>
                </div>

                {{-- DESCRIPTION --}}
                <div id="alert-catatan-deskripsi"
                    class="alert-catatan-description">
                </div>

                {{-- ACTION --}}
                <div class="alert-catatan-action d-none" id="alert-catatan-action">
                    <button type="button"
                            class="btn btn-sm btn-alert-catatan-view"
                            id="btn-lihat-seluruh-catatan">

                        <i class="ph-duotone ph-list-bullets"></i>
                        <span>Lihat Seluruh Catatan</span>

                        <span class="alert-catatan-count"
                            id="alert-catatan-count">0</span>

                        <i class="ph ph-arrow-up-right"></i>
                    </button>
                </div>

            </div>
        </div>
        @if ($list['riwayat_alergi']->isNotEmpty())
            <div class="pb-2">
                @php
                    $alergi = 'Alergi ' . $list['riwayat_alergi']->map(function ($item) {
                        return $item->DESKRIPSI . ' (' . $item->JENIS_ALERGI . ')';
                    })->implode(', ');
                @endphp

                <span
                    class="badge bg-warning text-dark border border-warning badge-sm fs-12 p-0 ps-1 pe-1 fw-medium alergi-badge rounded-3 w-100 pb-2"
                    role="button"
                    tabindex="0"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    title="Riwayat Alergi Pasien"
                    onclick="this.classList.toggle('alergi-expanded')"
                    onkeydown="if(event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.classList.toggle('alergi-expanded'); }"
                >
                    <i class="ri-alert-line me-1"></i>
                    <span class="alergi-text">{{ $alergi }}</span>
                </span>
            </div>
        @endif
        <ul class="nav nav-pills card-header-pills emr-main-nav mb-2" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#identitas" role="tab"
                    aria-selected="false" tabindex="-1" aria-controls="identitas">
                    <i class="ph-duotone ph-user-switch me-2"></i> Identitas Pasien
                </button>
            </li>
            @can('emr_pengkajian')
            {{-- @hasanyrole(['admin','dokterumum','dokterspesialis']) --}}
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link active"
                    data-bs-toggle="tab"
                    data-bs-target="#fpengkajian"
                    role="tab"
                    aria-selected="true"
                    tabindex="0"
                    id="tab-fpengkajian">
                    <i class="ph-duotone ph-user-list me-2"></i>
                    Form Pengkajian
                </button>
            </li>
            {{-- @endhasanyrole --}}
            @endcan
            @if (Str::startsWith($list['show']->IDRUANGAN, '10203'))
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link d-flex flex-column align-items-start"
                        data-bs-toggle="tab"
                        data-bs-target="#fresumeranap"
                        role="tab"
                        aria-selected="false"
                        tabindex="-1"
                        id="tab-resume-ranap">

                        <span class="d-flex align-items-center gap-2">
                            <i class="ph-duotone ph-clipboard-text"></i>
                            Form Resume Medis

                            <span
                                class="badge bg-dark-subtle text-body-secondary" id="badge_tab_final_resume">
                                <i class="ri-loader-line ri-spin"></i>
                            </span>
                        </span>

                    </button>
                </li>
            @endif
            {{-- RESUME MEDIS RAWAT JALAN --}}
            @if (
                Str::startsWith($list['show']->IDRUANGAN, '10201') || // RAWAT JALAN UMUM
                Str::startsWith($list['show']->IDRUANGAN, '10207') // RAWAT JALAN REHAB MEDIK
            )
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link d-flex flex-column align-items-start"
                        data-bs-toggle="tab"
                        data-bs-target="#fresumerajal"
                        role="tab"
                        aria-selected="false"
                        tabindex="-1"
                        id="tab-resume-rajal">

                        <span class="d-flex align-items-center gap-2">
                            <i class="ph-duotone ph-clipboard-text"></i>
                            Form Resume Medis

                            <span
                                class="badge bg-dark-subtle text-body-secondary"
                                id="badge_tab_final_resume_rj">
                                <i class="ri-loader-line ri-spin"></i>
                            </span>
                        </span>
                    </button>
                </li>
            @endif
            @if (Str::startsWith($list['show']->IDRUANGAN, '10207'))
                {{-- <li class="nav-item" role="presentation" hidden> <!-- TIDAK DIPAKAI LAGI -->
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#frehab" role="tab"
                        aria-selected="false" tabindex="-1" id="tab-frehab" disabled>
                        <i class="ph-duotone ph-archive-tray me-2"></i> Program Rehab Medik
                    </button>
                </li> --}}
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#fmrehab" role="tab"
                        aria-selected="false" tabindex="-1" id="tab-fmrehab">
                        <i class="ph-duotone ph-archive-box me-2"></i> Program Rehab Medik
                    </button>
                </li>
            @endif
            @hasrole('admin')
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="" data-bs-toggle="tab" href="#forder" role="tab"
                    aria-selected="false" tabindex="-1" id="tab-forder">
                    <i class="ph-duotone ph-first-aid-kit me-2"></i> Order Penunjang
                </a>
            </li>
            @endhasrole
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="" data-bs-toggle="tab" href="#konsul" role="tab"
                    aria-selected="false" tabindex="-1" id="tab-konsul" disabled hidden>
                    <i class="ph-duotone ph-files me-2"></i> Form Konsul
                </a>
            </li>
            @if (Str::startsWith($list['show']->IDRUANGAN, '10202'))
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="" data-bs-toggle="tab" href="#fmatriks" role="tab"
                        aria-selected="false" tabindex="-1" id="tab-fmatriks" disabled>
                        <i class="ph-duotone ph-film-script me-2"></i> Matriks
                    </a>
                </li>
            @endif
            <li class="nav-item" role="presentation">
                <a
                    class="nav-link"
                    id="tab-fuploads"
                    data-bs-toggle="tab"
                    href="#fuploads"
                    role="tab"
                    aria-selected="false"
                    tabindex="-1"
                >
                    <i class="ph-duotone ph-upload-simple me-2"></i>
                    Upload Dokumen

                    <span
                        class="badge rounded-pill bg-primary ms-1 d-none"
                        id="upload-tab-count"
                    >0</span>
                </a>
            </li>
            {{-- <li class="nav-item" role="presentation">
                <a class="nav-link" id="" data-bs-toggle="tab" href="#fuploads" role="tab"
                    aria-selected="false" tabindex="-1" id="tab-fuploads" >
                    <i class="ph-duotone ph-upload-simple me-2"></i> Upload File
                </a>
            </li> --}}
        </ul>
        <div class="tab-content">
            <div class="tab-pane" id="identitas" role="tabpanel">
                <div class="row">
                    <div class="col-lg-6 col-xxl-7 mb-2">
                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h6>Biodata Pasien</h6>
                                @hasrole('admin')
                                    <div class="dropdown">
                                        <a class="btn btn-secondary-subtle arrow-none"
                                        href="javascript:void(0);"
                                        data-bs-toggle="dropdown"
                                        aria-haspopup="true"
                                        aria-expanded="false">
                                            <i class="ph-duotone ph-dots-three-outline-vertical"></i>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <button class="dropdown-item fs-14"
                                                    type="button"
                                                    onclick="EMRDetailPage.copyNomorPasien('{{ $list['show']->NOPEN }}')">
                                                <i class="ph-duotone ph-copy me-1"></i>
                                                Copy Nomor Pendaftaran
                                            </button>
                                            <button class="dropdown-item fs-14"
                                                    type="button"
                                                    onclick="EMRDetailPage.copyNomorPasien('{{ $list['show']->NOMOR }}')">
                                                <i class="ph-duotone ph-copy me-1"></i>
                                                Copy Nomor Kunjungan
                                            </button>
                                            <div class="dropdown-divider"></div>
                                            {{-- BUKA WORKSPACE BARU --}}
                                            <a class="dropdown-item fs-14"
                                                href="{{ url('/v3/emr/' . $list['KUNJUNGAN'] . '?workspace=1') }}"
                                                target="_blank"
                                                rel="noopener noreferrer">
                                                <i class="ph-duotone ph-arrow-square-out me-1"></i>
                                                Buka Content Workspace
                                            </a>
                                        </div>
                                    </div>
                                @endhasrole
                            </div>
                            <div class="card-body">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item px-0 pt-0">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Nama Lengkap</p>
                                                <p class="mb-0">{{ $list['show']->NAMALENGKAPPASIEN }}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Panggilan</p>
                                                <p class="mb-0">{{ $list['show']->PANGGILANPASIEN }}</p>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item px-0">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Nomor Induk Kependudukan</p>
                                                <p class="mb-0">{{ $list['show']->NIKPASIEN }}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">No.HP</p>
                                                <p class="mb-0">{{ $list['show']->NOHPPASIEN }}</p>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item px-0">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Lahir di</p>
                                                <p class="mb-0 text-uppercase">{{ $list['show']->TLPASIEN.', ' }}{{ \Carbon\Carbon::parse($list['show']->TGLLAHIRPASIEN)->translatedFormat('d F Y') }}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Umur Sekarang</p>
                                                <p class="mb-0">{{ $list['show']->UMURPASIEN }}</p>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item px-0">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Jenis Kelamin</p>
                                                <p class="mb-0">{{ $list['show']->JKPASIEN }}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1 text-muted">Keluarga/Orang Terdekat</p>
                                                <p class="mb-0 text-uppercase">{{ $list['show']->KELUARGAPASIEN?$list['show']->KELUARGAPASIEN:'-' }}{{ $list['show']->STKELUARGAPASIEN?' ('.$list['show']->STKELUARGAPASIEN.')':'' }}</p>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item px-0 pb-0">
                                        <p class="mb-1 text-muted">Alamat Lengkap</p>
                                        <p class="mb-0"> {{ $list['show']->ALAMATPASIEN }}</p>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 col-xxl-5">
                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h6 class="card-title">Riwayat Kunjungan Pasien</h6>
                                <button class="btn btn-sm btn-outline-warning" onclick="EMRDetailPage.loadRiwayatKunjunganPasien()" id="btn-refresh-riwayat-kunjungan"
                                    data-bs-toggle="tooltip" title="Refresh Riwayat Kunjungan Pasien"><i class="fas fa-sync"></i></button>
                            </div>
                            <div style="max-height: 370px; overflow-y: auto;" class="rounded-bottom">
                                <ul class="list-group list-group-flush" id="load-riwayat-kunjungan-pasien">
                                    <li class="list-group-item"><center><i class="fas fa-sync fa-spin me-1"></i> Menginisialisasi Riwayat Kunjungan</center></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- <div class="tab-content">
            <div class="tab-pane active show" id="fpengkajian" role="tabpanel">
                @include('pages.v3.emr.detail.form.tab')
            </div>
        </div>
        <div class="tab-content">
            <div
                class="tab-pane"
                id="fresumeranap"
                role="tabpanel">
                @include('pages.v3.emr.detail.form.resume.ranap')
            </div>
            <div
                class="tab-pane"
                id="fresumerajal"
                role="tabpanel">
                @include('pages.v3.emr.detail.form.resume.rajal')
            </div>
        </div>
        <div class="tab-content">
            <div class="tab-pane" id="fmrehab" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.rehabmedik.tab_rehab')
            </div>
        </div>
        <div class="tab-content">
            <div class="tab-pane" id="forder" role="tabpanel">
                @include('pages.v3.emr.detail.order.tab')
            </div>
        </div>
        <div class="tab-content">
            <div class="tab-pane" id="konsul" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.konsul.form')
            </div>
        </div>
        <div class="tab-content">
            <div class="tab-pane" id="fuploads" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.upload')
            </div>
        </div>
        <div class="tab-content">
            <div class="tab-pane" id="fmatriks" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.matriks')
            </div>
        </div> --}}
        <div class="tab-content">

            {{-- FORM PENGKAJIAN --}}
            <div class="tab-pane active show" id="fpengkajian" role="tabpanel">
                @include('pages.v3.emr.detail.form.tab')
            </div>

            {{-- RESUME RAWAT INAP --}}
            <div class="tab-pane" id="fresumeranap" role="tabpanel">
                @include('pages.v3.emr.detail.form.resume.ranap')
            </div>

            {{-- RESUME RAWAT JALAN --}}
            <div class="tab-pane" id="fresumerajal" role="tabpanel">
                @include('pages.v3.emr.detail.form.resume.rajal')
            </div>

            {{-- PROGRAM REHAB MEDIK --}}
            <div class="tab-pane" id="fmrehab" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.rehabmedik.tab_rehab')
            </div>

            {{-- ORDER PENUNJANG --}}
            <div class="tab-pane" id="forder" role="tabpanel">
                @include('pages.v3.emr.detail.order.tab')
            </div>

            {{-- FORM KONSUL --}}
            <div class="tab-pane" id="konsul" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.konsul.form')
            </div>

            {{-- UPLOAD --}}
            <div class="tab-pane" id="fuploads" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.upload')
            </div>

            {{-- MATRIKS --}}
            <div class="tab-pane" id="fmatriks" role="tabpanel">
                @include('pages.v2.medicalrecord.detail.matriks')
            </div>

        </div>
    </div>

    {{-- MODAL STARTED --}}
    <div id="modalICare" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="catatanLabel" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><span class="badge text-bg-info">i-Care</span> <a id="show-id-icare" class="text-dark ms-1"></a></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="show-icare"></div>
                <div class="modal-footer">
                    <div id="btn-refresh-catatan"></div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    {{-- MODAL ENDED --}}

    {{-- ============================================================
        FLOATING CATATAN + CPPT
    ============================================================ --}}
    <div class="emr-floating-actions">

        {{-- CATATAN --}}
        <button type="button"
                id="btn-floating-catatan"
                class="emr-catatan-floating-btn catatan-state-empty"
                data-kunjungan="{{ $list['KUNJUNGAN'] }}"
                data-rm="{{ $list['show']->NORM }}"
                data-ruangan="{{ $list['show']->IDRUANGAN }}"
                title="Catatan Pasien">

            <span class="emr-catatan-floating-icon">
                <i class="ph-duotone ph-note"></i>
            </span>

            <span class="emr-catatan-floating-label">
                Patient Notes
            </span>

            <span class="emr-catatan-floating-badge" id="btn-count-catatan">
                0
            </span>
        </button>

        {{-- CPPT EXISTING --}}
        <button type="button"
                id="btn-floating-cppt"
                class="cppt-floating-btn"
                onclick="EMRDetailPage.showModalCppt('{{ $list['KUNJUNGAN'] }}',1)">

            <span class="cppt-floating-icon">
                <i class="ph-duotone ph-notepad"></i>
            </span>

            <span class="cppt-floating-label">
                CPPT
            </span>

            <span class="cppt-floating-badge" id="btn-count-cppt">
                {{ $list['cpptCount'] }}
            </span>
        </button>

    </div>

    {{-- MODAL CATATAN USER & ASURANSI --}}
    @include('pages.v3.emr.detail.catatan.index')

    {{-- ============================================================
        OPEN MODAL NEW CPPT
    ============================================================ --}}
    <div class="modal fade" id="modalCPPT" tabindex="-1" aria-labelledby="modalCPPTLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xxl modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 overflow-hidden">

                {{-- HEADER --}}
                <div class="modal-header bg-primary text-white border-0" hidden>
                    <div class="d-flex align-items-center gap-3">
                        <div class="cppt-modal-icon">
                            <i class="ph-duotone ph-notepad fs-24"></i>
                        </div>
                        <div>
                            <h5 class="text-white fw-bold mb-0"
                                id="modalCPPTLabel">
                                CPPT
                            </h5>
                            <small class="opacity-75">
                                Catatan Perkembangan Pasien Terintegrasi
                            </small>
                        </div>
                    </div>
                    <button type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body p-3 p-md-4 position-relative">

                    <div class="cppt-patient-info rounded-3 p-3 mb-3" hidden>
                        <div class="row g-3" id="cppt_header"></div>
                    </div>

                    {{-- MODAL TAMBAH CPPT --}}
                    @include('pages.v3.emr.detail.cppt.modal_tambah')

                    {{-- RIWAYAT CPPT --}}
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="ph-duotone ph-clock-counter-clockwise text-primary fs-20"></i>
                            <strong>Riwayat CPPT</strong>
                        </div>
                        <span class="badge text-bg-primary" id="cppt_count"></span>
                    </div>

                    {{-- TIMELINE --}}
                    <div class="cppt-timeline" id="cppt_riwayat"></div>

                    {{-- SCROLL TO TOP --}}
                    <div class="position-sticky bottom-0 d-flex justify-content-end pe-1 pb-1"
                        style="z-index:1050;pointer-events:none;">
                        <button type="button"
                                id="btn-cppt-scroll-top"
                                class="btn btn-primary rounded-circle shadow d-flex align-items-center justify-content-center"
                                style="width:45px;height:45px;pointer-events:auto;" data-bs-toggle="tooltip" title="Kembali ke atas">
                            <i class="ph-duotone ph-arrow-fat-lines-up fs-20"></i>
                        </button>
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer d-flex justify-content-between border-0 p-3">
                    <button type="button" class="btn btn-subtle-danger" onclick="EMRDetailPage.showModalCppt('{{ $list['KUNJUNGAN'] }}', 0)" data-bs-toggle="tooltip" title="Refresh Data Riwayat CPPT Kunjungan Sebelum Ini">
                        <i class="ph-duotone ph-arrow-counter-clockwise me-1"></i> CPPT Kunjungan Sebelumnya
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-subtle-secondary border-dashed waves-effect waves-light" data-bs-dismiss="modal" data-bs-toggle="tooltip" title="Tutup Cppt">
                            <i class="ph-duotone ph-x me-1"></i> Tutup CPPT
                        </button>
                        <button type="button" class="btn btn-subtle-warning" onclick="EMRDetailPage.showModalCppt('{{ $list['KUNJUNGAN'] }}', 1)" data-bs-toggle="tooltip" title="Refresh Data Riwayat CPPT Kunjungan Saat Ini">
                            <i class="ph-duotone ph-arrows-clockwise me-1"></i> CPPT Kunjungan Saat Ini
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT CPPT --}}
    @include('pages.v3.emr.detail.cppt.modal_edit')

</div>

<script>
    (() => {
        // Variabel di-reset setiap kali script EMR dieksekusi
        let tableEMR = null;

        window.EMRDetailPage = {
            initCppt,
            showICare,
            showModalCppt,
            hapusCPPT,
            resetFormCPPT,
            copyNomorPasien,
            loadRiwayatKunjunganPasien,
        };

        // Bridge agar header utama dapat memanggil fungsi i-Care di halaman EMR
        if (window.parent !== window) {
            window.parent.showICareActiveEMR = function () {
                if (typeof window.EMRDetailPage?.showICare === 'function') {
                    window.EMRDetailPage.showICare();
                } else {
                    console.warn('EMRDetailPage.showICare belum tersedia di halaman EMR.');
                }
            };
        }

        // Init Variabel Global into Variabel Constant
        const {
            kunjungan,
            jenisKunjungan,
            ruangan,
            namaRuangan,
            idDokter,
            idDokterBPJS,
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

        // Data referensi PPA tersedia secara global untuk modal tambah dan edit.
        window.dataPPA = [];
        window.dataDokter = [];
        window.currentKunjunganCppt = null;

        let dataPPA = window.dataPPA;
        let dataDokter = window.dataDokter;

        let ppaSelected = false;
        let cpptEditMode = 'edit';
        let cpptCopyId = null;

        $(document).ready(function() {

            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
                const tabId = e.target.id;

                if (tabId === 'tab-frjkfr') {
                    loadFormKfr();
                    loadCpptKfr();
                    loadRiwayatKfr();
                    console.log('masuk form kfr');
                }
                else if (tabId === 'tab-pterapi') {
                    batalUpdateFormProgramTerapi();
                    loadFormJadwalPelayanan();
                    loadFormProgramTerapi();
                    loadCpptProgramTerapi();
                    loadRiwayatProgramTerapi();
                    console.log('masuk form terapi');
                }
                else if (tabId === 'tab-fpengkajian') {
                    cekKunjungan();
                    console.log('masuk form pengkajian awal');
                }
                else {
                    console.log('tab lain');
                }
            });

            initCppt();

            // aktifkan saat pertama kali load
            aktifkanTabsDariHash();

            // console.log("{{ $list['tte_pegawai'] }}");
            // if ("{{ $list['tte_pegawai'] }}" != true) {
            //     // kalau ada tanda tangan pegawai
            //     Swal.fire({
            //         title: `Tanda Tangan tidak ditemukan!`,
            //         text: 'Silakan menambahkan tanda tangan pada halaman Profil sebelum melakukan pengisian Elektronik Medical Record.',
            //         icon: `warning`,
            //         theme: 'bootstrap-5',
            //         showCloseButton: true,
            //         showCancelButton: true,
            //         focusConfirm: false,
            //         confirmButtonText: `
            //             <i class="fa fa-thumbs-up me-1"></i> Enrollment Sekarang
            //         `,
            //         confirmButtonAriaLabel: "Tanda Tangan",
            //         cancelButtonText: `
            //             <i class="fa fa-thumbs-down me-1"></i> Nanti
            //         `,
            //         cancelButtonAriaLabel: "Tutup",
            //         // backdrop: `
            //         //     rgba(0,0,0,0.6)
            //         //     left top
            //         //     no-repeat
            //         // `,
            //         allowOutsideClick: false, // supaya user fokus ke alert
            //         allowEscapeKey: false,    // tidak bisa ditutup pakai tombol ESC
            //     }).then((result) => {
            //         if (result.isConfirmed) {
            //             // buka halaman profil
            //             window.location.href = "{{ route('v3.profil') }}";
            //         }
            //     });
            // }

            // TOMBOL KEMBALI
            // =====================================================
            // TOMBOL KEMBALI
            // Jika detail dibuka dalam workspace, aktifkan kembali
            // tab daftar kunjungan tanpa menghilangkan tab pasien.
            // =====================================================

            $('[data-back-button]').on('click', function () {

                if (
                    window.parent !== window &&
                    window.parent.EMRWorkspace
                ) {
                    window.parent.EMRWorkspace.activate('home');
                    return;
                }

            });

            $('[data-bs-toggle="tooltip"]').tooltip();
            $('.nav-link').prop('disabled', false);

            // Jalankan setiap kali berpindah tab
            $('button[data-bs-toggle="tab"], a[data-bs-toggle="tab"]').on(
                'shown.bs.tab',
                function (e) {

                    const target = $(e.target).attr('data-bs-target') || $(e.target).attr('href');

                    handleTabVisibility(target);
                }
            );

            loadRiwayatKunjunganPasien();

            // ----------------------------------------------------
            // Saat Buka Halaman Medical Record, Sidebar Terbuka
            // ----------------------------------------------------
            $('html').attr('data-app-sidebar', 'full');
            $('a[role="tab"]').removeClass('active');
            $('.app-menubar-tabs div[role="tabpanel"]').removeClass('active show');
            $('a[href="#digitalTab"]').addClass('active').attr('aria-selected', 'true');
            $('#digitalTab').removeClass('active show').addClass('active show');

            // =====================================================
            // BUKA KUNJUNGAN LAIN DARI RIWAYAT PASIEN
            // =====================================================
            $(document)
                .off('click.emrOpenKunjungan', '[data-open-kunjungan]')
                .on('click.emrOpenKunjungan', '[data-open-kunjungan]', function (event) {

                    event.preventDefault();

                    const nomor = this.dataset.openKunjungan;

                    if (!nomor || this.disabled) {
                        return;
                    }

                    // =================================================
                    // BACA METADATA KUNJUNGAN DARI BUTTON
                    // =================================================
                    let patient = {};

                    try {
                        const rawPatient = this.dataset.kunjunganPatient;

                        if (rawPatient) {
                            patient = JSON.parse(decodeURIComponent(rawPatient));
                        }
                    } catch (error) {
                        console.error('[EMRDetailPage] Gagal membaca metadata kunjungan:', error);
                    }

                    // Fallback nomor kunjungan dan URL
                    patient.nomor = nomor;
                    patient.url = patient.url || `/v2/emr/${encodeURIComponent(nomor)}`;

                    // =================================================
                    // BUKA EMR WORKSPACE PADA PARENT
                    // =================================================
                    if (
                        window.parent !== window &&
                        window.parent.EMRWorkspace &&
                        typeof window.parent.EMRWorkspace.openPatient === 'function'
                    ) {
                        window.parent.EMRWorkspace.openPatient(patient);

                        return;
                    }

                    // =================================================
                    // FALLBACK JIKA HALAMAN DIBUKA LANGSUNG
                    // =================================================
                    window.location.href = patient.url;
                });
        });

        // FUNCTION TOAST GLOBAL
        window.toast = function (type, message, title = '') {
            if (typeof iziToast === 'undefined') {
                console.warn('iziToast belum dimuat:', message);
                return;
            }

            const options = {
                message: message,
                position: 'topRight',
                timeout: 3000,
                close: true,
                progressBar: true,
            };

            switch (type) {
                case 'success':
                    iziToast.success({
                        ...options,
                        title: title || 'Berhasil',
                    });
                    break;

                case 'error':
                    iziToast.error({
                        ...options,
                        title: title || 'Gagal',
                    });
                    break;

                case 'warning':
                    iziToast.warning({
                        ...options,
                        title: title || 'Perhatian',
                    });
                    break;

                case 'info':
                    iziToast.info({
                        ...options,
                        title: title || 'Informasi',
                    });
                    break;

                default:
                    iziToast.show(options);
                    break;
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            const modalCPPT = document.getElementById('modalCPPT');

            if (!modalCPPT) return;

            const modalDialog = modalCPPT.querySelector('.modal-dialog');

            if (!modalDialog) return;

            modalCPPT.addEventListener('show.bs.modal', function () {
                modalDialog.classList.remove(
                    'modal-xxl',
                    'modal-dialog-centered'
                );

                modalDialog.classList.add('modal-fullscreen');
            });

            modalCPPT.addEventListener('hidden.bs.modal', function () {
                modalDialog.classList.remove('modal-fullscreen');

                modalDialog.classList.add(
                    'modal-xxl',
                    'modal-dialog-centered'
                );
            });
        });

        function initCppt() {
            /* ============================================================
            CPPT INIT STARTED
            ============================================================ */
            const tanggalCppt = document.getElementById('cppt_tanggal');
            const jamCppt = document.getElementById('cppt_jam');

            if (tanggalCppt) {
                const now = new Date();
                const year =
                    now.getFullYear();
                const month =
                    String(now.getMonth() + 1).padStart(2, '0');
                const day =
                    String(now.getDate()).padStart(2, '0');
                tanggalCppt.value =
                    `${year}-${month}-${day}`;
            }

            if (jamCppt) {
                const now = new Date();
                jamCppt.value = now.toTimeString().substring(0, 5);
            }

            /* ============================================================
            DUMMY SIMPAN
            ============================================================ */
            const btnSimpanCppt = document.getElementById('btn-dummy-simpan-cppt');
            if (btnSimpanCppt) {
                btnSimpanCppt.addEventListener('click', function () {
                    const original =
                        this.innerHTML;
                    this.disabled = true;
                    this.innerHTML = `
                        <span class="spinner-border spinner-border-sm me-1"></span>
                        Menyimpan...
                    `;
                    setTimeout(() => {
                        this.innerHTML = `
                            <i class="ph-duotone ph-check-circle me-1"></i>
                            Tersimpan
                        `;
                        setTimeout(() => {
                            this.disabled = false;
                            this.innerHTML =
                                original;
                        }, 1500);
                    }, 800);
                });
            }

            /* ============================================================
            ANIMASI KLIK FAB
            ============================================================ */
            const btnFloatingCppt = document.getElementById('btn-floating-cppt');
            if (btnFloatingCppt) {
                btnFloatingCppt.addEventListener(
                    'click',
                    function () {
                        this.style.animation = 'none';
                        void this.offsetWidth;
                        this.style.animation = 'cpptFloating .45s ease';
                    }
                );
            }
        }

        function getIconPPA(jnsppa) {
            const mapping = {};

            const groups = [
                {
                    values: [1, 2],
                    icon: 'ph-duotone ph-stethoscope',
                    color: 'primary'
                },
                {
                    values: [3, 5],
                    icon: 'ph-duotone ph-heartbeat',
                    color: 'success'
                },
                {
                    values: [4],
                    icon: 'ph-duotone ph-pill',
                    color: 'warning'
                },
                {
                    values: [13, 15],
                    icon: 'ph-duotone ph-bowl-food',
                    color: 'pink-700'
                },
                {
                    values: [6],
                    icon: 'ph-duotone ph-flask',
                    color: 'green-700'
                },
                {
                    values: [9],
                    icon: 'ph-duotone ph-radioactive',
                    color: 'green-700'
                },
                {
                    values: [10, 11, 12],
                    icon: 'ph-duotone ph-plant',
                    color: 'teal-700'
                },
                {
                    values: [7, 10],
                    icon: 'ph-duotone ph-syringe',
                    color: 'orange-700'
                },
                {
                    values: [16, 17, 19, 20, 21, 22, 26],
                    icon: 'ph-duotone ph-pulse',
                    color: 'indigo-700'
                }
            ];

            groups.forEach(group => {
                group.values.forEach(value => {
                    mapping[value] = {
                        icon: group.icon,
                        color: group.color
                    };
                });
            });

            return mapping[jnsppa] ?? {
                icon: 'ph-duotone ph-x',
                color: 'red-700'
            };
        }

        function showModalCppt(kunjungan, old)
        {
            currentKunjunganCppt = kunjungan;
            const $btnCppt=$('#btn-floating-cppt');
            $.ajax({
                url: `/api/v2/emr/cppt/${kunjungan}/${old}`,
                type:'GET',
                dataType:'json',
                beforeSend:function(){
                    $btnCppt.prop('disabled',true).find('i').removeClass('ph-duotone ph-notepad').addClass('ri-refresh-line ri-spin');
                    $('#cppt_riwayat').empty().append(`<center><div class="spinner-border spinner-border-sm" role="status"></div></center>`);
                },
                success:function(res){
                    if(!res){
                        iziToast.error({
                            title:'Maaf!',
                            message:'Data CPPT tidak ditemukan / belum diisi',
                            position:'topRight'
                        });
                        return;
                    }

                    // Init Scroll to Top
                    const modalCpptBody = document.querySelector('#modalCPPT .modal-body');
                    const btnCpptScrollTop = document.getElementById('btn-cppt-scroll-top');
                    if (modalCpptBody && btnCpptScrollTop) {
                        modalCpptBody.addEventListener('scroll', function() {
                            if (this.scrollTop > 300) {
                                btnCpptScrollTop.classList.remove('d-none');
                            } else {
                                btnCpptScrollTop.classList.add('d-none');
                            }
                        });
                        btnCpptScrollTop.addEventListener('click', function() {
                            modalCpptBody.scrollTo({
                                top: 0,
                                behavior: 'smooth'
                            });
                        });
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | DATA REFERENSI PPA
                    |--------------------------------------------------------------------------
                    */

                    // Filter data PPA yang valid
                    dataPPA = (res.ppa || []).filter(item => item.ID && item.NAMA);

                    // Simpan ke window agar modal_edit.blade.php dapat mengaksesnya
                    window.dataPPA = dataPPA;
                    // console.log('Data PPA Global:', window.dataPPA);
                    // console.log('Jumlah Data PPA:', window.dataPPA.length);

                    // Data dokter
                    dataDokter = (res.dokter || []).filter(item => item.ID && item.NAMA);

                    window.dataDokter = dataDokter;

                    // Simpan juga pada input autocomplete modal tambah
                    $('#cppt_ppa_autocomplete').hide().empty();
                    $('#cppt_ppa').data('ppa', window.dataPPA);
                    $('#cppt_dokter_sbar').data('dokter', window.dataDokter);

                    // ============================================================
                    // DEFAULT PPA SESUAI USER LOGIN
                    // ============================================================
                    if (res.ppa_login && res.ppa_login.ID) {

                        $('#cppt_ppa').val(res.ppa_login.NAMA);
                        $('#cppt_ppa_id').val(res.ppa_login.ID);
                        $('#cppt_ppa').data('nip', res.ppa_login.NIP || '');

                        ppaSelected = true;

                    } else {

                        $('#cppt_ppa').val('');
                        $('#cppt_ppa_id').val('');
                        $('#cppt_ppa').removeData('nip');

                        ppaSelected = false;
                    }

                    let header='';
                    let riwayat='';

                    header+=`
                        <div class="col-md-5">
                            <div class="small text-muted">Pasien</div>
                            <div class="fw-bold text-truncate">${res.namapasien??'-'}</div>
                        </div>
                        <div class="col-md-2">
                            <div class="small text-muted">No. RM</div>
                            <div class="fw-bold">${res.norm??'-'}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="small text-muted">Kunjungan</div>
                            <div class="fw-bold">${kunjungan}</div>
                        </div>
                        <div class="col-md-2">
                            <div class="small text-muted">CPPT</div>
                            <span class="badge text-bg-primary">${res.count??0} Catatan</span>
                        </div>
                    `;
                    $('#cppt_header').empty().append(header);
                    $('#cppt_count').text((res.count??0)+' Catatan');
                    $('#btn-count-cppt').text(res.count??0);
                    (res.show||[]).forEach(item=>{

                        const { icon: ic, color: ic_col } = getIconPPA(item.IDJNSPPA);
                        let pushInstruksi = '';

                        if (item.INSTRUKSI != null && String(item.INSTRUKSI).trim() !== '') {
                            let instruksi = window.EMRCPPTPage.htmlKeTextCPPT(item.INSTRUKSI);
                            pushInstruksi = `<div class="small lh-lg">
                                            <b>I/ :</b> ${window.EMRCPPTPage.escapeHtmlCPPT(instruksi).replace(/\n/g, '<br>') ?? '-'}
                                        </div>`;
                        }

                        riwayat += `<div class="cppt-timeline-item">

                                        <div class="cppt-timeline-marker bg-${ic_col}">
                                            <i class="${ic}"></i>
                                        </div>

                                        <div class="cppt-timeline-content">

                                            <!-- HEADER -->
                                            <div class="cppt-timeline-header p-3 text-bg-${ic_col} rounded-top">

                                                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">

                                                    <div>
                                                        <div class="fw-bold text-white">
                                                            ${item.PPA ?? 'Non PPA'}
                                                        </div>

                                                        <small
                                                            class="text-white"
                                                            title="ID # ${item.ID ?? 'xxx'}"
                                                        >
                                                            ${item.JNSPPA ?? '-'}

                                                            ${
                                                                item.TANGGAL
                                                                    ? `
                                                                        <i class="ri-arrow-right-s-line text-warning fw-bold"></i>
                                                                        ${item.TANGGAL}
                                                                    `
                                                                    : ''
                                                            }
                                                        </small>
                                                    </div>

                                                    <!-- ACTION -->
                                                    <div class="d-flex justify-content-end gap-2">
                                                        <button type="button"
                                                                class="btn btn-sm btn-icon btn-info border border-light border-dashed"
                                                                data-bs-toggle="tooltip"
                                                                title="Copy Cppt"
                                                                id="btn-copy-cppt-${item.ID}"
                                                                onclick="window.EMRCPPTPage.copyCPPT('${item.ID}', this)">
                                                            <i class="ri-file-copy-2-line"></i>
                                                        </button>
                                                        ${
                                                            item.CPPT_SIRMED == null &&
                                                            Number(item.CPPT_OLEH_ID) === Number(window.EMRData.currentUserId)
                                                                ? `
                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-icon btn-warning border border-light border-dashed"
                                                                        data-bs-toggle="tooltip"
                                                                        title="Ubah Cppt"
                                                                        id="btn-edit-cppt-${item.ID}"
                                                                        onclick="window.EMRCPPTPage.editCPPT('${item.ID}', this)"
                                                                    >
                                                                        <i class="ri-edit-line"></i>
                                                                    </button>

                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-icon btn-danger border border-light border-dashed"
                                                                        data-bs-toggle="tooltip"
                                                                        title="Hapus Cppt"
                                                                        id="btn-hapus-cppt-${item.ID}"
                                                                        onclick="window.EMRDetailPage.hapusCPPT('${item.ID}')"
                                                                    >
                                                                        <i class="ri-delete-bin-line"></i>
                                                                    </button>
                                                                `
                                                                : `<button
                                                                        type="button"
                                                                        class="btn btn-sm btn-icon btn-secondary border border-light border-dashed"
                                                                        data-bs-toggle="tooltip"
                                                                        title="Ubah Cppt"
                                                                        disabled
                                                                    >
                                                                        <i class="ri-edit-line"></i>
                                                                    </button>

                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-icon btn-secondary border border-light border-dashed"
                                                                        data-bs-toggle="tooltip"
                                                                        title="Hapus Cppt"
                                                                        disabled
                                                                    >
                                                                        <i class="ri-delete-bin-line"></i>
                                                                    </button>
                                                                `
                                                        }
                                                    </div>

                                                </div>

                                            </div>


                                            <!-- CONTENT -->
                                            <div class="cppt-timeline-body p-3">

                                                <div class="small lh-lg">
                                                    ${item.CATATAN ?? ''}
                                                </div>

                                                ${pushInstruksi}

                                            </div>

                                        </div>

                                    </div>
                                `;
                    });
                    $('#cppt_riwayat').empty().append(riwayat||'<div class="text-center text-muted py-4">Belum ada catatan CPPT.</div>');

                    $('#modalCPPT').modal('show');

                    initAutocompletePPA();
                    initAutocompleteDokter();
                },
                error:function(xhr){
                    let message='Data gagal ditampilkan.';
                    if(xhr.status===422&&xhr.responseJSON?.errors){
                        message=Object.values(xhr.responseJSON.errors).flat().join('<br>');
                    }else if(xhr.responseJSON?.message){
                        message=xhr.responseJSON.message;
                    }
                    iziToast.error({
                        title:'Proses Gagal!',
                        message:message,
                        position:'topRight'
                    });
                },
                complete:function(){
                    $btnCppt.prop('disabled',false).find('i').removeClass('ri-refresh-line ri-spin').addClass('ph-duotone ph-notepad');
                    // Showing Tooltip
                    $('[data-bs-toggle="tooltip"]').tooltip('dispose');
                    $('.tooltip').remove();
                    $('[data-bs-toggle="tooltip"]').tooltip({
                        trigger : 'hover'
                    })
                }
            });
        }

        // Jadikan function tersedia secara global
        window.showModalCppt = showModalCppt;

        function hapusCPPT(id) {

            if (!id) {
                iziToast.warning({
                    title: 'Peringatan',
                    message: 'ID CPPT tidak ditemukan.',
                    position: 'topRight'
                });
                return;
            }

            const $btnHapus = $('#btn-hapus-cppt-' + id);

            Swal.fire({
                title: 'Hapus CPPT?',
                text: 'Catatan CPPT yang dipilih akan dihapus. Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {

                if (!result.isConfirmed) {
                    return;
                }

                $.ajax({
                    url: '/api/v2/emr/cppt/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },

                    beforeSend: function () {
                        Swal.fire({
                            title: 'Menghapus...',
                            text: 'Mohon tunggu.',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        $btnHapus.prop('disabled', true);
                        $btnHapus.html('<i class="ph-duotone ph-spinner ph-spin"></i>');
                    },

                    success: function (res) {

                        Swal.close();

                        if (res.status) {

                            iziToast.success({
                                title: 'Berhasil',
                                message: res.message || 'CPPT berhasil dihapus.',
                                position: 'topRight'
                            });

                            // Refresh data CPPT
                            if (currentKunjunganCppt) {
                                showModalCppt(currentKunjunganCppt, 1);
                            }

                        } else {

                            iziToast.error({
                                title: 'Gagal',
                                message: res.message || 'CPPT gagal dihapus.',
                                position: 'topRight'
                            });

                        }
                    },

                    error: function (xhr) {

                        Swal.close();

                        let message = 'CPPT gagal dihapus.';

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
                    complete: function () {
                        $btnHapus.prop('disabled', false);
                        $btnHapus.html('<i class="ri-delete-bin-line"></i>');
                    }
                });
            });
        }

        function resetFormCPPT() {

            /*
            |--------------------------------------------------------------------------
            | TANGGAL & JAM
            |--------------------------------------------------------------------------
            */

            $('#cppt_tanggal').val('');
            $('#cppt_jam').val('');


            /*
            |--------------------------------------------------------------------------
            | PPA
            |--------------------------------------------------------------------------
            |
            | PPA jangan dikosongkan karena default-nya user login.
            |
            */


            /*
            |--------------------------------------------------------------------------
            | MODE
            |--------------------------------------------------------------------------
            */

            $('#cppt_format_sbar').prop('checked', false);
            $('#cppt_format_tbak').prop('checked', false);


            /*
            |--------------------------------------------------------------------------
            | CPPT BIASA
            |--------------------------------------------------------------------------
            */

            $('#add_cppt_s').val('');
            $('#add_cppt_o').val('');
            $('#add_cppt_a').val('');
            $('#add_cppt_p').val('');
            $('#add_cppt_i').val('');


            /*
            |--------------------------------------------------------------------------
            | SBAR
            |--------------------------------------------------------------------------
            */

            $('#add_cppt_sbar_situation').val('');
            $('#add_cppt_sbar_background').val('');
            $('#add_cppt_sbar_assessment').val('');
            $('#add_cppt_sbar_recommendation').val('');

            $('#add_cppt_dokter_sbar').val('');
            $('#add_cppt_dokter_sbar_id').val('');


            /*
            |--------------------------------------------------------------------------
            | TBAK
            |--------------------------------------------------------------------------
            */

            $('#add_cppt_tulis').val('');

            $('#add_cppt_baca').prop('checked', false);
            $('#add_cppt_konfirmasi').prop('checked', false);

            $('#add_cppt_dokter_tbak').val('');
            $('#add_cppt_dokter_tbak_id').val('');


            /*
            |--------------------------------------------------------------------------
            | KEMBALIKAN KE MODE CPPT BIASA
            |--------------------------------------------------------------------------
            */

            setModeCPPT('BIASA');
        }

        // function showICare() {
        //     const btn = $('#btn-icare');
        //     $.ajax({
        //         url: `/api/emr/bpjs/icare/${rm}`,
        //         type: 'GET',
        //         beforeSend: function () {
        //             btn.addClass('disabled')
        //                 .find('i')
        //                 .removeClass('fa-clipboard-list')
        //                 .addClass('fa-sync fa-spin');
        //         },
        //         success: function(res) {
        //             if (res.status) {
        //                 $('#show-icare').empty().append(`<iframe
        //                                                     src="${res.url}"
        //                                                     width="100%"
        //                                                     height="800"
        //                                                     frameborder="0">
        //                                                 </iframe>`);
        //                 $('#show-id-icare').empty().html('NO BPJS PESERTA : <b class="text-success">'+res.no_kartu+'</b>' ?? '');
        //                 $('#modalICare').modal('show');
        //             } else {
        //                 Swal.fire(
        //                     'Gagal',
        //                     res.message ?? 'Terjadi kegagalan saat menampilkan data pasien',
        //                     'error'
        //                 );
        //             }

        //         }, error: function (xhr) {
        //             Swal.fire(
        //                 'Gagal',
        //                 xhr.responseJSON?.message ?? 'Terjadi kesalahan saat memproses data',
        //                 'error'
        //             );
        //         },
        //         complete: function () {
        //             // always reset button (baik success maupun error)
        //             btn.removeClass('disabled')
        //                 .find('i')
        //                 .removeClass('fa-sync fa-spin')
        //                 .addClass('fa-clipboard-list');
        //         }
        //     });
        // }

        async function showICare() {
            const btn = $('#btn-icare');

            // Buka popup secara langsung saat tombol diklik.
            // Ini untuk menghindari popup blocker karena AJAX berjalan asynchronous.
            const width = 1100;
            const height = 800;
            const left = Math.max(0, Math.round((screen.width - width) / 2));
            const top = Math.max(0, Math.round((screen.height - height) / 2));

            const icareWindow = window.open(
                'about:blank',
                'SIRMED_ICARE',
                `width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`
            );

            if (!icareWindow) {
                Swal.fire(
                    'Popup Diblokir',
                    'Izinkan popup untuk situs SIRMED agar i-Care dapat dibuka.',
                    'warning'
                );
                return;
            }

            // Tampilan sementara selama proses mengambil URL i-Care.
            icareWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Membuka i-Care...</title>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            height: 100vh;
                            margin: 0;
                            color: #555;
                        }
                    </style>
                </head>
                <body>
                    <div>Memproses koneksi i-Care BPJS...</div>
                </body>
                </html>
            `);
            icareWindow.document.close();

            const maxAttempts = 5;
            let attempt = 0;

            btn.addClass('disabled')
                .find('i')
                .removeClass('fa-clipboard-list')
                .addClass('fa-sync fa-spin');

            try {
                let response = null;

                while (attempt < maxAttempts) {
                    attempt++;

                    try {
                        response = await $.ajax({
                            url: `/api/emr/bpjs/icare/${rm}`,
                            type: 'GET',
                            dataType: 'json',
                            timeout: 60000
                        });

                        // Respons HTTP berhasil, tetapi API menyatakan gagal.
                        if (!response || response.status !== true) {
                            throw {
                                isApplicationError: true,
                                message: response?.message ||
                                    'Terjadi kegagalan saat menampilkan data pasien.'
                            };
                        }

                        // Berhasil mendapatkan URL i-Care.
                        break;

                    } catch (error) {
                        // Jangan retry jika kegagalan berasal dari respons aplikasi.
                        if (error.isApplicationError) {
                            throw error;
                        }

                        // Retry hanya untuk HTTP 500.
                        if (error.status === 500 && attempt < maxAttempts) {
                            await new Promise(resolve =>
                                setTimeout(resolve, attempt * 1000)
                            );

                            continue;
                        }

                        throw error;
                    }
                }

                if (!response || response.status !== true) {
                    throw {
                        isApplicationError: true,
                        message: 'Gagal mendapatkan data i-Care.'
                    };
                }

                // Validasi URL sebelum diarahkan ke popup.
                const icareUrl = new URL(response.url);

                if (
                    icareUrl.protocol !== 'https:' ||
                    icareUrl.hostname !== 'mobile-faskes.bpjs-kesehatan.go.id'
                ) {
                    throw {
                        isApplicationError: true,
                        message: 'Alamat URL i-Care tidak valid.'
                    };
                }

                // Pastikan popup belum ditutup oleh pengguna.
                if (!icareWindow.closed) {
                    icareWindow.location.replace(icareUrl.href);
                    icareWindow.focus();
                }

                // Update nomor kartu BPJS pada elemen yang sudah tersedia.
                $('#show-id-icare')
                    .empty()
                    .html(
                        'NO BPJS PESERTA : <b class="text-success">' +
                        $('<div>').text(response.no_kartu || '-').html() +
                        '</b>'
                    );

            } catch (error) {
                // Tutup popup kosong apabila proses gagal.
                if (!icareWindow.closed) {
                    icareWindow.close();
                }

                let message = 'Terjadi kesalahan saat memproses data.';

                if (error.isApplicationError) {
                    message = error.message;
                } else if (error.status === 500) {
                    message = 'Server mengalami error setelah 5 kali percobaan. Silakan coba kembali.';
                } else if (error.responseJSON?.message) {
                    message = error.responseJSON.message;
                } else if (error.status === 0) {
                    message = 'Koneksi ke server terputus atau permintaan mengalami timeout.';
                }

                Swal.fire(
                    'Gagal',
                    message,
                    'error'
                );

            } finally {
                btn.removeClass('disabled')
                    .find('i')
                    .removeClass('fa-sync fa-spin')
                    .addClass('fa-clipboard-list');
            }
        }

        async function copyNomorPasien(nomor) {
            const text = String(nomor ?? '').trim();

            if (!text) {
                toast('warning', 'Nomor tidak tersedia.');
                return;
            }

            try {
                await navigator.clipboard.writeText(text);

                toast('success', `${text} berhasil disalin.`);
            } catch (error) {
                // Fallback untuk browser yang Clipboard API-nya tidak tersedia
                const textarea = document.createElement('textarea');

                textarea.value = text;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                textarea.style.pointerEvents = 'none';

                document.body.appendChild(textarea);
                textarea.select();

                const success = document.execCommand('copy');
                textarea.remove();

                if (success) {
                    toast('success', `${text} berhasil disalin.`);
                } else {
                    toast('error', 'Gagal menyalin nomor.');
                }
            }
        }

        function loadRiwayatKunjunganPasien() { // RIWAYAT DI GRID KANAN
            const btn = $('#btn-refresh-riwayat-kunjungan');

            $.ajax({
                url: `/api/emr/riwayat/kunjungan/${rm}`,
                type: 'GET',
                beforeSend: function () {
                    btn.prop('disabled', true)
                        .find('i')
                        .addClass('fa-spin');
                    $('#load-riwayat-kunjungan-pasien').empty().append(`
                        <li class="list-group-item"><center><i class="fas fa-sync fa-spin me-1"></i> Memuat Data Kunjungan</center></li>
                    `);
                },
                success: function(res) {
                    content = ``;

                    res.show.forEach((item, index) => {

                        let statusdaftar = '';
                        let dokter = '...';

                        if (item.STATUSDAFTAR == 1) {
                            statusdaftar = '<badge class="badge badge-sm text-bg-success">Aktif</badge>';
                        } else if (item.STATUSDAFTAR == 2) {
                            statusdaftar = '<badge class="badge badge-sm text-bg-primary">Selesai</badge>';
                        } else {
                            statusdaftar = '<badge class="badge badge-sm text-bg-danger">Non Aktif/Batal</badge>';
                        }

                        if (item.NAMADOKTER) {
                            if (item.NAMADOKTER.length > 25) {
                                dokter = item.NAMADOKTER.substring(0,25) + '...';
                            } else {
                                dokter = item.NAMADOKTER;
                            }
                        }

                        content += `
                            <li class="list-group-item border-bottom">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-subtle-${item.NOKUNJUNGAN == kunjungan ? 'warning' : 'warning'} border-dashed waves-effect waves-light flex-shrink-0 me-2"
                                            data-bs-toggle="tooltip"
                                            title=""
                                            data-open-kunjungan="${item.NOKUNJUNGAN}"
                                            data-kunjungan-patient="${encodeURIComponent(JSON.stringify({
                                                nomor: item.NOKUNJUNGAN,
                                                norm: rm,
                                                nama: item.NAMAPASIEN ?? namaPasien,
                                                tglLahir: item.TGLLAHIRPASIEN ?? tglLahir,
                                                umur: item.UMURPASIEN ?? umur,
                                                jenisKunjungan: item.JENISKUNJUNGAN ?? jenisKunjungan,
                                                ruangan: item.RUANGAN ?? ruangan,
                                                namaRuangan: item.NAMARUANGAN ?? namaRuangan,
                                                namaDokter: item.NAMADOKTER ?? namaDokter,
                                                tglMasuk: item.TGLMASUK ?? tgl_masuk,
                                                tglKeluar: item.TGLKELUAR || null,
                                                idAsuransi: item.IDASURANSI ?? idAsuransi,
                                                namaAsuransi: item.NAMAASURANSI ?? namaAsuransi,
                                                noAsuransi: item.NOASURANSI ?? noAsuransi,
                                                statusKunjungan: item.STATUSKUNJUNGAN,
                                                url: '/v3/emr/' + encodeURIComponent(item.NOKUNJUNGAN)
                                            }))}"
                                            ${item.NOKUNJUNGAN == kunjungan ? 'disabled' : ''}
                                        >
                                            <i class="ph-duotone ph-stethoscope fs-20"></i>
                                        </button>
                                    </div>

                                    <div class="flex-grow-1 mx-2">
                                        <h6 class="mb-0">${item.NAMARUANGAN} ${item.NOKUNJUNGAN == kunjungan? `<badge class="badge badge-sm text-bg-danger p-1 ms-1">SAAT INI</badge>` : ``}</h6>
                                        <p class="mb-0">${dokter}</p>
                                    </div>

                                    <div class="flex-shrink-0">
                                        <p class="mb-1 text-end" style="font-size:12px" data-bs-toggle="tooltip" title="Status Kunjungan">
                                            Status : ${statusdaftar}
                                        </p>

                                        <span class="badge text-bg-secondary"
                                            style="font-size:12px"
                                            data-bs-toggle="tooltip"
                                            title="Pasien didaftarkan ${dayjs(item.TGLDAFTAR).fromNow()}">
                                            ${dayjs(item.TGLMASUK).format('DD MMMM YYYY, HH:mm WIB')}
                                        </span>
                                    </div>
                                </div>
                            </li>
                        `;
                    });

                    content += `</ul>`;

                    $('#load-riwayat-kunjungan-pasien').empty().append(content);
                },
                error: function (xhr) {
                    Swal.fire(
                        'Gagal',
                        xhr.responseJSON?.message ?? 'Terjadi kesalahan / Gagal memanggil Function loadRiwayatKfr',
                        'error'
                    );
                },
                complete: function () {
                    // always reset button (baik success maupun error)
                    btn.prop('disabled', false)
                        .find('i')
                        .removeClass('fa-spin');

                    // Showing Tooltip
                    $('[data-bs-toggle="tooltip"]').tooltip('dispose');
                    $('.tooltip').remove();
                    $('[data-bs-toggle="tooltip"]').tooltip({
                        trigger : 'hover'
                    })
                }
            });
        }

        function aktifkanTabsDariHash() {
            const hash = window.location.hash;
            if (!hash) return;
            const ids = hash.split('#').filter(Boolean);
            ids.forEach((id) => {
                const selector = '#' + id;
                const $tabBtn = $('[data-bs-target="' + selector + '"], a[href="' + selector + '"]');
                if ($tabBtn.length) {
                    const tab = new bootstrap.Tab($tabBtn[0]);
                    tab.show();
                    // Logic khusus lainnya tetap di sini
                    if (selector === '#frehab' || selector === '#formlayanankfr') {
                        validPageFormKfr();
                    } else if (selector === '#formjadwalpelayanan') {
                        validPageFormJp();
                    } else if (selector === '#formkonsulkfr') {
                        validPageFormKs();
                    } else if (selector === '#fmrehab' || selector === '#frjkfr') {
                        loadFormKfr();
                        loadCpptKfr();
                        loadRiwayatKfr();
                    } else if (selector === '#pterapi') {
                        // Form program terapi
                    }
                }
            });
        }

        function handleTabVisibility(target) { // HIDE BREADCRUMB & BACK / ICARE BUTTON

            if (target === '#fpengkajian') {
                // Form Pengkajian
                $('#btn-top-detail-kunjungan').prop('hidden', true);
                $('#alert-potensi-readmisi').prop('hidden', true);
                $('#breadcrumb-detail-kunjungan').prop('hidden', true);
            } else {
                // Tab lainnya
                $('#btn-top-detail-kunjungan').prop('hidden', false);
                $('#alert-potensi-readmisi').prop('hidden', false);
                $('#breadcrumb-detail-kunjungan').prop('hidden', false);
            }
        }

        function cekKunjungan() {

            $.ajax({
                url: '/api/v2/emr/cek_kunjungan/' + kunjungan,
                type: 'GET',

                success: function (res) {

                    // Tidak ada notif
                    if (!res.notif) {
                        return;
                    }

                    const isiCppt = res.isi_cppt === true;

                    Swal.fire({
                        title: 'Informasi Kunjungan',

                        text: res.notif ??
                            'Silahkan melakukan pengisian Pengkajian Awal Pasien',

                        icon: 'info',

                        confirmButtonText: isiCppt
                            ? '<i class="ri-file-edit-line me-1"></i> Isi CPPT Sekarang'
                            : '<i class="ri-thumb-up-line me-1"></i> OK',

                        customClass: {
                            confirmButton: `btn btn-${res.btn_style ?? 'info'}`
                        },

                        timer: isiCppt ? undefined : 5000,

                        timerProgressBar: !isiCppt,

                        allowOutsideClick: isiCppt ? false : true,
                        allowEscapeKey: isiCppt ? false : true

                    }).then(function (result) {

                        if (
                            isiCppt &&
                            result.isConfirmed
                        ) {
                            showModalCppt(kunjungan, 1);
                        }

                    });
                },

                error: function (xhr) {

                    console.error(
                        'Gagal cek kunjungan:',
                        xhr
                    );

                }
            });
        }

        // =====================================================
        // CEK KUNJUNGAN KHUSUS AUTO-OPEN DARI INDEX EMR
        // =====================================================
        window.addEventListener('emr:cek-kunjungan-row', function () {
            cekKunjungan();
        });

    })();
</script>

@endsection

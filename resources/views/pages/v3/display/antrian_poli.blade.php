@section('title', 'Display Antrian Poliklinik')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Display Antrian Poliklinik')

<div class="display-antrian-page" id="displayAntrianPoli">

    {{-- =========================
         CONTROL PANEL
    ========================== --}}
    <section class="dap-control-panel">
        <div class="dap-control-main">

            <div class="dap-select-group">

                {{-- POLI 1 --}}
                <div class="dap-control-field">
                    <label for="pilih_poli1">Poliklinik 1</label>

                    <select class="form-select" id="pilih_poli1" disabled>
                        <option value="">Pilih Poliklinik</option>

                        @foreach ($list['poli'] as $item)
                            <option value="{{ $item->IDRUANGAN }}">
                                {{ $item->NAMARUANGAN }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- DOKTER 1 --}}
                <div class="dap-control-field">
                    <label for="pilih_dr1">Dokter 1</label>

                    <select class="form-select" id="pilih_dr1" disabled>
                        <option value="">Pilih Dokter Spesialis</option>
                    </select>
                </div>

                {{-- POLI 2 --}}
                <div class="dap-control-field dap-dual-field" hidden>
                    <label for="pilih_poli2">Poliklinik 2</label>

                    <select class="form-select" id="pilih_poli2" disabled hidden>
                        <option value="">Pilih Poliklinik</option>

                        @foreach ($list['poli'] as $item)
                            <option value="{{ $item->IDRUANGAN }}">
                                {{ $item->NAMARUANGAN }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- DOKTER 2 --}}
                <div class="dap-control-field dap-dual-field" hidden>
                    <label for="pilih_dr2">Dokter 2</label>

                    <select class="form-select" id="pilih_dr2" disabled hidden>
                        <option value="">Pilih Dokter Spesialis</option>
                    </select>
                </div>

            </div>

            {{-- OPTIONS --}}
            <div class="dap-control-options d-flex justify-content-between">

                <div class="d-flex align-items-center gap-2">
                    <label class="dap-option">
                        <input type="checkbox" id="showNama">
                        <span class="dap-option-indicator"></span>
                        <span>Identitas Pasien</span>
                    </label>

                    <label class="dap-option dap-option-dual">
                        <input type="checkbox" id="showMultipleDisplay">
                        <span class="dap-option-indicator"></span>
                        <span>Dual Display</span>
                    </label>

                    <button
                        type="button"
                        class="btn btn-primary dap-apply-btn"
                        id="tampil_antrian"
                        disabled
                    >
                        <i class="fas fa-search me-2"></i>
                        <span>Terapkan</span>
                    </button>
                </div>

                {{-- DISPLAY ACTIONS --}}
                <div class="dap-control-actions">

                    <button
                        type="button"
                        id="openFullscreenBtn"
                        class="btn btn-success dap-icon-btn"
                        disabled
                        title="Fullscreen"
                    >
                        <i class="ti ti-arrows-maximize"></i>
                    </button>

                    <button
                        type="button"
                        class="btn btn-danger dap-icon-btn"
                        id="pause"
                        hidden
                        title="Pause"
                    >
                        <i class="ti ti-player-pause"></i>
                    </button>

                    <button
                        type="button"
                        class="btn btn-info dap-icon-btn"
                        id="resume"
                        hidden
                        title="Resume"
                    >
                        <i class="ti ti-player-play"></i>
                    </button>

                    <a href="{{ route('v2.display.antrian.poli') }}" class="btn btn-secondary"><i class="bi bi-display me-1"></i> Display Sirmed v2</a>

                </div>

            </div>

        </div>

    </section>


    {{-- =========================
         SINGLE DISPLAY
    ========================== --}}
    <section class="dap-single-display" id="myDiv" hidden>

        {{-- HEADER --}}
        <header class="dap-display-header">

            <div class="dap-header-info">
                <div id="poli">
                    <div class="dap-loading">
                        <span class="spinner-border spinner-border-sm"></span>
                        Memuat Poliklinik
                    </div>
                </div>
            </div>

            <div class="dap-datetime">
                <div id="antrian-tgl">---</div>
                <div id="antrian-detik">---</div>
            </div>

        </header>

        <div class="progress dap-progress">
            <div
                id="refresh-progress"
                class="progress-bar bg-warning"
                role="progressbar"
                aria-valuemin="0"
                aria-valuemax="100"
                style="width:0%"
            ></div>
        </div>

        <div class="dap-single-grid">

            {{-- WAITING --}}
            <section class="dap-panel dap-panel-waiting">

                <header class="dap-panel-header">
                    <i class="ti ti-users"></i>
                    <span>Belum Dipanggil</span>
                </header>

                <div class="dap-panel-body" id="menunggu">
                    <div class="dap-empty">
                        <span class="spinner-border text-info"></span>
                        <span>Memuat antrean...</span>
                    </div>
                </div>

            </section>

            {{-- CALLED --}}
            <section class="dap-panel dap-panel-called">

                <header class="dap-panel-header">
                    <i class="ti ti-speakerphone"></i>
                    <span>Saat Ini Dipanggil</span>
                </header>

                <div class="dap-panel-body dap-called-body" id="dipanggil">
                    <div class="dap-empty">
                        <span class="spinner-border text-danger"></span>
                        <span>Memuat antrean...</span>
                    </div>
                </div>

            </section>

            {{-- FINISHED --}}
            <section class="dap-panel dap-panel-finished" hidden>

                <header class="dap-panel-header">
                    <i class="ti ti-check"></i>
                    <span>Sudah Dipanggil</span>
                </header>

                <div class="dap-panel-body" id="selesai"></div>

            </section>

        </div>

        <footer class="dap-marquee">
            <div class="dap-marquee-track">
                <span>
                    SELAMAT DATANG DI POLIKLINIK SPESIALIS
                    RUMAH SAKIT PKU MUHAMMADIYAH SUKOHARJO.
                    BILA PASIEN DIPANGGIL TIDAK ADA MAKA AKAN DILEWATI 5 PASIEN BERIKUTNYA.
                    HARAP MENUNGGU DENGAN TERTIB.
                    PASTIKAN NOMOR ANTRIAN SESUAI URUTAN UNTUK MEMPERCEPAT PELAYANAN.
                    TERIMA KASIH.
                </span>
            </div>
        </footer>

    </section>


    {{-- =========================
         DUAL DISPLAY
    ========================== --}}
    <section class="dap-dual-display" id="myDivDual" hidden>

        {{-- HEADER --}}
        <header class="dap-dual-header">

            <div id="antrian-tgl-m">---</div>
            <div id="antrian-detik-m">---</div>

        </header>

        <div class="progress dap-progress">
            <div
                id="refresh-progress-dual"
                class="progress-bar bg-warning"
                role="progressbar"
                aria-valuemin="0"
                aria-valuemax="100"
                style="width:0%"
            ></div>
        </div>

        <div class="dap-dual-grid">

            {{-- DISPLAY 1 --}}
            <section class="dap-dual-column">

                <header class="dap-poli-header" id="poli-m1">
                    <div class="dap-loading">
                        <span class="spinner-border spinner-border-sm"></span>
                        Memuat Poliklinik
                    </div>
                </header>

                <section class="dap-panel dap-panel-called">

                    <header class="dap-panel-header">
                        <i class="ti ti-speakerphone"></i>
                        Saat Ini Dipanggil
                    </header>

                    <div class="dap-panel-body dap-called-body" id="dipanggil-m1"></div>

                </section>

                <section class="dap-panel dap-panel-waiting">

                    <header class="dap-panel-header">
                        <i class="ti ti-users"></i>
                        Belum Dipanggil
                    </header>

                    <div class="dap-panel-body" id="menunggu-m1"></div>

                </section>

            </section>


            {{-- DISPLAY 2 --}}
            <section class="dap-dual-column">

                <header class="dap-poli-header" id="poli-m2">
                    <div class="dap-loading">
                        <span class="spinner-border spinner-border-sm"></span>
                        Memuat Poliklinik
                    </div>
                </header>

                <section class="dap-panel dap-panel-called">

                    <header class="dap-panel-header">
                        <i class="ti ti-speakerphone"></i>
                        Saat Ini Dipanggil
                    </header>

                    <div class="dap-panel-body dap-called-body" id="dipanggil-m2"></div>

                </section>

                <section class="dap-panel dap-panel-waiting">

                    <header class="dap-panel-header">
                        <i class="ti ti-users"></i>
                        Belum Dipanggil
                    </header>

                    <div class="dap-panel-body" id="menunggu-m2"></div>

                </section>

            </section>

        </div>

        <footer class="dap-marquee">
            <div class="dap-marquee-track">
                <span>
                    SELAMAT DATANG DI POLIKLINIK SPESIALIS
                    RUMAH SAKIT PKU MUHAMMADIYAH SUKOHARJO.
                    BILA PASIEN DIPANGGIL TIDAK ADA MAKA AKAN DILEWATI 5 PASIEN BERIKUTNYA.
                    HARAP MENUNGGU DENGAN TERTIB.
                    PASTIKAN NOMOR ANTRIAN SESUAI URUTAN UNTUK MEMPERCEPAT PELAYANAN.
                    TERIMA KASIH.
                </span>
            </div>
        </footer>

    </section>

</div>

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/v3/pages/display_antrian_poli.css') }}">
    @endpush
    @push('scripts')
        <script>
            window.DisplayAntrianPoliConfig = {
                mapDokterPoli: @json($list['mapDokterPoli']),
                semuaDokter: @json($list['dokter']),
                apiUrl: '/api/display/antrian/poli',
                updateUrl: @json(route('api.display.antrian.update')),
                refreshInterval: 5000,
                csrf: @json(csrf_token())
            };
        </script>
        <script src="{{ asset('js/v3/pages/display_antrian_poli.js') }}"></script>
    @endpush
@endonce

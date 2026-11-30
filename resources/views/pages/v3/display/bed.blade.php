@section('title', 'Ketersediaan Tempat Tidur')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Informasi Kapasitas Tempat Tidur Rawat Inap')

<div class="bed-display-page"
     wire:poll.10s="refreshData"
     wire:key="bed-display-{{ $jenis }}">

    {{-- HEADER --}}
    <div class="bed-display-header">

        <div class="bed-display-header-content">
            <div class="bed-display-title-wrap">
                <div class="bed-display-title-icon">
                    <i class="ti ti-bed"></i>
                </div>

                <div>
                    <h1 class="bed-display-title">
                        Ketersediaan Tempat Tidur
                    </h1>

                    <p class="bed-display-subtitle">
                        RS PKU MUHAMMADIYAH SUKOHARJO
                    </p>
                </div>
            </div>

            <div class="bed-display-header-actions">

                <div class="bed-display-live">
                    <span class="bed-display-live-dot"></span>
                    LIVE
                </div>

                <button type="button"
                        class="bed-display-btn"
                        onclick="window.BedDisplay.refresh()"
                        wire:loading.attr="disabled"
                        wire:target="refreshData"
                        title="Refresh data">

                    <i class="ti ti-refresh"
                    wire:loading.remove
                    wire:target="refreshData"></i>

                    <span class="bed-btn-spinner"
                        wire:loading
                        wire:target="refreshData"></span>

                </button>

                <button type="button"
                        class="bed-display-btn bed-display-fullscreen"
                        onclick="BedDisplay.toggleFullscreen()">
                    <i class="ti ti-arrows-maximize"></i>
                    <span>Fullscreen</span>
                </button>

                <a type="button"
                        class="btn btn-secondary"
                        href="{{ route('v2.display.bed') }}">
                    <i class="ti ti-arrows-maximize"></i>
                    <span>Display Bed Sirmed v2</span>
                </a>

            </div>
        </div>

        {{-- UPDATE INFO --}}
        <div class="bed-display-meta">
            <span>
                <i class="ti ti-clock"></i>
                Update terakhir:
                <strong>{{ $lastUpdated ?: 'Menunggu data...' }}</strong>
            </span>

            <span class="bed-display-refresh-info">
                <i class="ti ti-rotate-clockwise"></i>
                Pembaruan otomatis 10 detik
            </span>
        </div>

        {{-- PROGRESS --}}
        <div class="bed-display-progress">
            <div class="bed-display-progress-bar"
                 id="bedDisplayProgress"></div>
        </div>
    </div>

    {{-- SUMMARY --}}
    <div class="bed-display-summary">

        {{-- TOTAL --}}
        <div class="bed-stat-card bed-stat-total">
            <div class="bed-stat-card-top">
                <div class="bed-stat-icon">
                    <i class="ti ti-bed"></i>
                </div>

                <span class="bed-stat-caption">Kapasitas</span>
            </div>

            <div class="bed-stat-number">
                {{ number_format($total['total_bed'], 0, ',', '.') }}
            </div>

            <div class="bed-stat-label">
                TOTAL TEMPAT TIDUR
            </div>
        </div>

        {{-- AVAILABLE --}}
        <div class="bed-stat-card bed-stat-available">
            <div class="bed-stat-card-top">
                <div class="bed-stat-icon">
                    <i class="ti ti-check"></i>
                </div>

                <span class="bed-stat-caption">Siap digunakan</span>
            </div>

            <div class="bed-stat-number">
                {{ number_format($total['kosong'], 0, ',', '.') }}
            </div>

            <div class="bed-stat-label">
                TERSEDIA
            </div>
        </div>

        {{-- RESERVED --}}
        <div class="bed-stat-card bed-stat-reserved">
            <div class="bed-stat-card-top">
                <div class="bed-stat-icon">
                    <i class="ti ti-clock-hour-4"></i>
                </div>

                <span class="bed-stat-caption">Dalam proses</span>
            </div>

            <div class="bed-stat-number">
                {{ number_format($total['terpesan'], 0, ',', '.') }}
            </div>

            <div class="bed-stat-label">
                TERPESAN
            </div>
        </div>

        {{-- OCCUPIED --}}
        <div class="bed-stat-card bed-stat-occupied">
            <div class="bed-stat-card-top">
                <div class="bed-stat-icon">
                    <i class="ti ti-user-check"></i>
                </div>

                <span class="bed-stat-caption">Pasien dirawat</span>
            </div>

            <div class="bed-stat-number">
                {{ number_format($total['terisi'], 0, ',', '.') }}
            </div>

            <div class="bed-stat-label">
                TERISI
            </div>
        </div>

    </div>

    {{-- FILTER --}}
    <div class="bed-display-toolbar">

        <div class="bed-display-toolbar-title">
            <i class="ti ti-layout-dashboard"></i>
            <span>Distribusi Tempat Tidur</span>
        </div>

        <div class="bed-display-mode">

            <button type="button"
                    wire:click="$set('jenis', 'bkelas')"
                    wire:loading.attr="disabled"
                    wire:target="jenis"
                    onclick="BedDisplay.setLoadingMode(this)"
                    class="bed-mode-btn {{ $jenis === 'bkelas' ? 'active' : '' }}">

                <i class="ti ti-category bed-mode-icon"
                wire:loading.remove
                wire:target="jenis"></i>

                <span class="bed-btn-spinner"
                    wire:loading
                    wire:target="jenis"></span>

                Berdasarkan Kelas
            </button>

            <button type="button"
                    wire:click="$set('jenis', 'bruangan')"
                    wire:loading.attr="disabled"
                    wire:target="jenis"
                    onclick="BedDisplay.setLoadingMode(this)"
                    class="bed-mode-btn {{ $jenis === 'bruangan' ? 'active' : '' }}">

                <i class="ti ti-door bed-mode-icon"
                wire:loading.remove
                wire:target="jenis"></i>

                <span class="bed-btn-spinner"
                    wire:loading
                    wire:target="jenis"></span>

                Berdasarkan Ruangan
            </button>

        </div>
    </div>

    {{-- CONTENT --}}
    <div class="bed-display-content"
         id="bedDisplayScroll">

        @if($loading)

            <div class="bed-display-loading">
                <div class="bed-loading-spinner"></div>
                <span>Memuat data tempat tidur...</span>
            </div>

        @elseif(count($bangsal) === 0)

            <div class="bed-display-empty">
                <i class="ti ti-bed-off"></i>
                <h3>Data tempat tidur belum tersedia</h3>
                <p>Belum terdapat data bangsal atau kamar.</p>
            </div>

        @else

            @foreach($bangsal as $index => $item)

                <section class="bed-ward-card"
                         wire:key="ward-{{ $index }}">

                    {{-- WARD HEADER --}}
                    <div class="bed-ward-header">

                        <div class="bed-ward-title-wrap">
                            <div class="bed-ward-number">
                                {{ sprintf('%02d', $index + 1) }}
                            </div>

                            <div>
                                <h2 class="bed-ward-title">
                                    {{ $item['bangsal'] }}
                                </h2>

                                <div class="bed-ward-subtitle">
                                    @if($jenis === 'bkelas')
                                        {{ count($item['kelas']) }} kategori kelas
                                    @else
                                        {{ $item['total_kamar'] ?? 0 }} kamar
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- WARD SUMMARY --}}
                        <div class="bed-ward-total">
                            @if($jenis === 'bkelas')
                                {{ collect($item['kelas'])->sum('total_bed') }}
                            @else
                                {{ collect($item['kelas'])->sum('total_bed') }}
                            @endif

                            <small>BED</small>
                        </div>
                    </div>

                    {{-- MODE KELAS --}}
                    @if($jenis === 'bkelas')

                        <div class="bed-class-grid">

                            @foreach($item['kelas'] as $kelas)

                                <div class="bed-class-card"
                                     wire:key="class-{{ $index }}-{{ $kelas->KELAS ?? $loop->index }}">

                                    <div class="bed-class-header">
                                        <div class="bed-class-name">
                                            {{ $kelas->nama_kelas }}
                                        </div>

                                        <div class="bed-class-total">
                                            {{ $kelas->total_bed }}
                                            <span>Bed</span>
                                        </div>
                                    </div>

                                    <div class="bed-status-grid">

                                        <div class="bed-status-item available">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Tersedia</span>
                                            <strong>{{ $kelas->kosong }}</strong>
                                        </div>

                                        <div class="bed-status-item reserved">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Terpesan</span>
                                            <strong>{{ $kelas->terpesan }}</strong>
                                        </div>

                                        <div class="bed-status-item occupied">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Terisi</span>
                                            <strong>{{ $kelas->terisi }}</strong>
                                        </div>

                                    </div>

                                    {{-- OCCUPANCY BAR --}}
                                    @php
                                        $persenTerisi = $kelas->total_bed > 0
                                            ? ($kelas->terisi / $kelas->total_bed) * 100
                                            : 0;
                                    @endphp

                                    <div class="bed-occupancy">
                                        <div class="bed-occupancy-label">
                                            <span>Occupancy</span>
                                            <strong>{{ number_format($persenTerisi, 0) }}%</strong>
                                        </div>

                                        <div class="bed-occupancy-track">
                                            <div class="bed-occupancy-fill"
                                                 style="width: {{ $persenTerisi }}%">
                                            </div>
                                        </div>
                                    </div>

                                </div>

                            @endforeach

                        </div>

                    {{-- MODE RUANGAN --}}
                    @elseif($jenis === 'bruangan')

                        <div class="bed-class-grid">

                            @foreach($item['kelas'] as $kelas)

                                <div class="bed-class-card bed-room-class-card"
                                     wire:key="roomclass-{{ $index }}-{{ $loop->index }}">

                                    <div class="bed-class-header">
                                        <div class="bed-class-name">
                                            {{ $kelas['nama_kelas'] }}
                                        </div>

                                        <div class="bed-class-total">
                                            {{ $kelas['total_bed'] }}
                                            <span>Bed</span>
                                        </div>
                                    </div>

                                    <div class="bed-status-grid">

                                        <div class="bed-status-item available">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Tersedia</span>
                                            <strong>{{ $kelas['kosong'] }}</strong>
                                        </div>

                                        <div class="bed-status-item reserved">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Terpesan</span>
                                            <strong>{{ $kelas['terpesan'] }}</strong>
                                        </div>

                                        <div class="bed-status-item occupied">
                                            <div class="bed-status-dot"></div>
                                            <span class="bed-status-name">Terisi</span>
                                            <strong>{{ $kelas['terisi'] }}</strong>
                                        </div>

                                    </div>

                                    <div class="bed-room-list">

                                        @foreach($kelas['kamar'] as $kamar)

                                            <div class="bed-room-item"
                                                 wire:key="room-{{ $index }}-{{ $loop->parent->index }}-{{ $loop->index }}">

                                                <div class="bed-room-info">
                                                    <i class="ti ti-door"></i>
                                                    <span>{{ $kamar['nama_kamar'] }}</span>
                                                </div>

                                                <div class="bed-room-counts">
                                                    <span class="room-available">
                                                        <i class="ti ti-bed"></i>
                                                        {{ $kamar['kosong'] }}
                                                    </span>

                                                    <span class="room-reserved">
                                                        <i class="ti ti-clock"></i>
                                                        {{ $kamar['terpesan'] }}
                                                    </span>

                                                    <span class="room-occupied">
                                                        <i class="ti ti-user"></i>
                                                        {{ $kamar['terisi'] }}
                                                    </span>

                                                    <span class="room-total">
                                                        {{ $kamar['total_bed'] }}
                                                    </span>
                                                </div>

                                            </div>

                                        @endforeach

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    @endif

                </section>

            @endforeach

        @endif

    </div>

    {{-- FOOTER --}}
    <div class="bed-display-footer">
        <div>
            <i class="ti ti-heartbeat"></i>
            <span>RS PKU Muhammadiyah Sukoharjo</span>
        </div>

        <div>
            <span>Display Ketersediaan Tempat Tidur</span>
        </div>
    </div>

</div>

@push('scripts')
    <script src="{{ asset('js/v3/pages/display_bed.js') }}"></script>
@endpush

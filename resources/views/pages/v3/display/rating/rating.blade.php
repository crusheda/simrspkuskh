@section('title', 'Rating Pelayanan')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Informasi Rating Pelayanan')

<div class="app-shell display-rating-page"
    wire:poll.15s="refreshRating">

    {{-- ==========================================================
        HEADER / CONTROL
    =========================================================== --}}
    <div class="display-rating-toolbar">

        <div class="display-rating-toolbar-left">

            <div class="display-rating-report">
                <div class="input-group">

                    <select
                        class="form-select"
                        id="rating-bulan-laporan"
                        wire:model="bulanLaporan">

                        <option value="">Pilih Bulan</option>
                        <option value="0">Semua Bulan</option>

                        @foreach (range(1, 12) as $bulan)
                            <option value="{{ $bulan }}">
                                {{ \Carbon\Carbon::create()->month($bulan)->locale('id')->translatedFormat('F') }}
                            </option>
                        @endforeach

                    </select>

                    <button
                        type="button"
                        class="btn btn-primary flex-shrink-0"
                        wire:click="laporan"
                        wire:loading.attr="disabled"
                        wire:target="laporan"
                        @disabled(!$bulanLaporan)>

                        <span wire:loading.remove wire:target="laporan">
                            <i class="ph-duotone ph-file-pdf me-1"></i>
                            Tarik Laporan
                        </span>

                        <span wire:loading wire:target="laporan">
                            <span class="spinner-border spinner-border-sm me-1"></span>
                            Membuat PDF...
                        </span>
                    </button>

                </div>
            </div>

        </div>

        {{-- ======================================================
            ACTION BUTTON
        ======================================================= --}}
        <div class="display-rating-toolbar-actions">

            <button
                type="button"
                id="rating-toggle-count"
                class="btn btn-info"
                data-show="0"
                title="Tampilkan Nilai Rating">

                <i class="fas fa-eye"></i>
            </button>

            <button
                type="button"
                id="rating-fullscreen"
                class="btn btn-success">

                <i class="ti ti-arrows-maximize me-2"></i>
                <span>Tampilan Layar Penuh</span>
            </button>

        </div>

    </div>


    {{-- ==========================================================
        DISPLAY UTAMA
    =========================================================== --}}
    <div class="display-rating-container" id="rating-display">

        <div class="display-rating-heading">

            <div class="display-rating-heading-icon">
                <i class="ph-duotone ph-heart"></i>
            </div>

            <h1>
                Bagaimana pengalaman Anda di
                <strong>Rumah Sakit</strong> Kami?
            </h1>

            <p>
                Kami sangat menghargai penilaian dan masukan Anda.
            </p>

        </div>


        {{-- ======================================================
            EMOTION RATING
        ======================================================= --}}
        <div class="display-rating-items">

            {{-- PUAS --}}
            <div class="display-rating-item display-rating-positive">

                <button
                    type="button"
                    class="display-rating-emot"
                    data-rating="5"
                    aria-label="Puas">

                    😊
                </button>

                <div class="display-rating-label">
                    PUAS
                </div>

                <div class="display-rating-count" id="rating-count-5" hidden>
                    {{ $rating[5] ?? 0 }}
                </div>

            </div>


            {{-- TIDAK PUAS --}}
            <div class="display-rating-item display-rating-negative">

                <button
                    type="button"
                    class="display-rating-emot"
                    data-rating="1"
                    aria-label="Tidak Puas">

                    😕
                </button>

                <div class="display-rating-label">
                    TIDAK PUAS
                </div>

                <div class="display-rating-count" id="rating-count-1" hidden>
                    {{ $rating[1] ?? 0 }}
                </div>

            </div>

        </div>


        {{-- ======================================================
            FOOTER
        ======================================================= --}}
        <div class="display-rating-footer">

            <div class="display-rating-footer-icon">
                <i class="ph-duotone ph-chat-circle-heart"></i>
            </div>

            <div>
                <center><strong>Masukan Anda sangat berarti bagi kami.</strong></center>
                <center><span>Terima kasih telah mempercayakan pelayanan kesehatan Anda kepada kami.</span></center>
            </div>

        </div>

    </div>

</div>

@push('scripts')
    <script src="{{ asset('js/v3/pages/display_rating.js') }}" defer></script>
@endpush

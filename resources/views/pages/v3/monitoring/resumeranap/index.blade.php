@section('title', 'Monitoring Resume Rawat Inap')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Monitoring Resume Medis Rawat Inap')

<div class="resume-ranap-monitoring-page">

    {{-- =====================================================
         SUMMARY
    ====================================================== --}}
    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon primary">
                    <i class="bi bi-files"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Total Resume</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['total']) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon success">
                    <i class="bi bi-patch-check"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Sudah Final</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['final']) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon info">
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Belum Final</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['proses']) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon warning">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Batal Final</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['batal_final']) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon danger">
                    <i class="bi bi-trash3"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Dihapus</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['hapus']) }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="resume-stat">
                <div class="resume-stat-icon secondary">
                    <i class="bi bi-activity"></i>
                </div>
                <div>
                    <div class="resume-stat-label">Resume Aktif</div>
                    <div class="resume-stat-value">
                        {{ number_format($summary['aktif']) }}
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- =====================================================
         FILTER
    ====================================================== --}}
    <div class="card resume-monitoring-card mb-3">
        <div class="card-body">

            <div class="row g-3 align-items-end">

                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-semibold">
                        Pencarian
                    </label>

                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>

                        <input type="search"
                               class="form-control"
                               placeholder="Nama pasien, RM, kunjungan, diagnosis, DPJP..."
                               wire:model.live.debounce.400ms="search">
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                    <label class="form-label small fw-semibold">
                        Status Resume
                    </label>

                    <select class="form-select"
                            wire:model.live="statusFilter">

                        <option value="">Semua Status</option>
                        <option value="final">Sudah Final</option>
                        <option value="proses">Belum Final</option>
                        <option value="batal_final">Batal Final</option>
                        <option value="hapus">Dihapus</option>
                        <option value="aktif">Semua Resume Aktif</option>

                    </select>
                </div>

                <div class="col-6 col-sm-3 col-lg-2">
                    <label class="form-label small fw-semibold">
                        Dari Tanggal
                    </label>

                    <input type="date"
                           class="form-control"
                           wire:model.live="tanggalMulai">
                </div>

                <div class="col-6 col-sm-3 col-lg-2">
                    <label class="form-label small fw-semibold">
                        Sampai Tanggal
                    </label>

                    <input type="date"
                           class="form-control"
                           wire:model.live="tanggalSelesai">
                </div>

            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Filter tanggal berdasarkan tanggal pembuatan resume.
                </small>

                <div class="d-flex align-items-center gap-2">
                    <small class="text-muted">
                        Total resume aktif:
                        <strong>{{ number_format($summary['aktif']) }}</strong>
                    </small>
                    
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm flex-fill"
                            wire:click="$refresh"
                            wire:loading.attr="disabled"
                            wire:target="$refresh">
    
                        <span wire:loading.remove wire:target="$refresh">
                            <i class="bi bi-arrow-clockwise me-1"></i>
                            Refresh
                        </span>
    
                        <span wire:loading.inline-flex
                                wire:target="$refresh"
                                class="align-items-center">
                            <span class="spinner-border spinner-border-sm me-2"></span>
                            Memuat...
                        </span>
    
                    </button>
    
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm"
                            wire:click="resetFilter"
                            title="Reset filter">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </div>

            </div>

        </div>
    </div>

    {{-- =====================================================
         TABLE
    ====================================================== --}}
    <div class="card resume-monitoring-card">

        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">

            <div>
                <div class="fw-bold">Daftar Resume Rawat Inap</div>
                <div class="small text-muted">
                    Monitoring pengisian, finalisasi, pembatalan, dan penghapusan resume
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted">Tampilkan</label>

                <select class="form-select form-select-sm"
                        style="width:75px"
                        wire:model.live="perPage">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>

        </div>

        <div class="table-responsive">

            <table class="table resume-monitoring-table align-middle mb-0">

                <thead>
                    <tr>
                        <th class="text-center" style="width:55px">No</th>
                        <th>Pasien / Kunjungan</th>
                        <th>Pelayanan</th>
                        <th>Ringkasan Resume</th>
                        <th>Status Resume</th>
                        <th>Riwayat</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($data as $index => $row)

                        <tr wire:key="resume-ranap-{{ $row->ID }}">

                            <td class="text-center text-muted">
                                {{ $data->firstItem() + $index }}
                            </td>

                            {{-- PASIEN --}}
                            <td>
                                <div class="fw-semibold">
                                    {{ $row->NAMAPASIEN ?: '-' }}
                                </div>

                                <div class="small text-muted">
                                    RM: {{ $row->NORM ?: '-' }}
                                </div>

                                <div class="small text-muted">
                                    Kunjungan: {{ $row->KUNJUNGAN }}
                                </div>

                                <div class="small text-muted mt-1">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Masuk: {{ $row->MASUK ?: '-' }}
                                </div>
                            </td>

                            {{-- PELAYANAN --}}
                            <td>
                                <div class="fw-semibold">
                                    {{ $row->NAMARUANGAN ?: '-' }}
                                </div>

                                <div class="small text-muted">
                                    DPJP: {{ $row->NAMADPJP ?: '-' }}
                                </div>

                                <div class="mt-2">
                                    <span class="badge bg-{{ $row->KELUAR ? 'secondary' : 'info' }}-subtle text-{{ $row->KELUAR ? 'secondary' : 'info' }}">
                                        {{ $row->STATUS_KUNJUNGAN }}
                                    </span>
                                </div>

                                @if($row->DURASI_RAWAT !== '-')
                                    <div class="small text-muted mt-1">
                                        <i class="bi bi-clock me-1"></i>
                                        {{ $row->DURASI_RAWAT }}
                                    </div>
                                @endif
                            </td>

                            {{-- RINGKASAN --}}
                            <td style="min-width:230px">

                                <div class="small text-muted mb-1">
                                    Diagnosis Utama
                                </div>

                                <div class="fw-semibold resume-diagnosis">
                                    {{ $row->DIAGNOSA_UTAMA ?: '-' }}
                                </div>

                                @if($row->DIAGNOSA_SEKUNDER)
                                    <div class="small text-muted mt-2">
                                        Diagnosis Sekunder
                                    </div>

                                    <div class="small resume-diagnosis">
                                        {{ $row->DIAGNOSA_SEKUNDER }}
                                    </div>
                                @endif

                                @if($row->INDIKASI)
                                    <div class="small text-muted mt-2">
                                        Indikasi Rawat Inap
                                    </div>

                                    <div class="small resume-diagnosis">
                                        {{ $row->INDIKASI }}
                                    </div>
                                @endif

                            </td>

                            {{-- STATUS --}}
                            <td>
                                <span class="badge bg-{{ $row->STATUS_CLASS }}-subtle text-{{ $row->STATUS_CLASS }}">
                                    {{ $row->STATUS_LABEL }}
                                </span>

                                @if($row->TGL_DIFINAL)
                                    <div class="small text-muted mt-2">
                                        <i class="bi bi-check-circle me-1"></i>
                                        {{ $row->TGL_DIFINAL }}
                                    </div>
                                @endif
                            </td>

                            {{-- RIWAYAT --}}
                            <td style="min-width:190px">

                                <div class="small">
                                    <div class="text-muted">Dibuat</div>
                                    <div>{{ $row->TGL_DIBUAT ?: '-' }}</div>
                                    <div class="fw-semibold">
                                        {{ $row->NAMA_PEMBUAT ?: '-' }}
                                    </div>
                                </div>

                                @if($row->TGL_BATAL_FINAL)
                                    <div class="small mt-2">
                                        <div class="text-warning fw-semibold">
                                            Batal Final
                                        </div>
                                        <div>{{ $row->TGL_BATAL_FINAL }}</div>
                                        <div>
                                            {{ $row->NAMA_PEMBATAL ?: '-' }}
                                        </div>
                                        <div class="text-muted">
                                            {{ $row->ALASAN_BATAL_FINAL ?: '-' }}
                                        </div>
                                    </div>
                                @endif

                                @if($row->TGL_DIHAPUS)
                                    <div class="small mt-2">
                                        <div class="text-danger fw-semibold">
                                            Dihapus
                                        </div>
                                        <div>{{ $row->TGL_DIHAPUS }}</div>
                                        <div>
                                            {{ $row->NAMA_PENGHAPUS ?: '-' }}
                                        </div>
                                        <div class="text-muted">
                                            {{ $row->ALASAN_HAPUS ?: '-' }}
                                        </div>
                                    </div>
                                @endif

                            </td>

                            {{-- AKSI --}}
                            <td class="text-center">

                                <div class="d-inline-flex gap-1">

                                    @if((int) $row->STATUS === 1 && (int) $row->FINAL === 1)

                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger js-preview-resume-ranap"
                                                data-url="{{ url('/api/v2/emr/resume/ranap/preview/' . $row->KUNJUNGAN) }}"
                                                data-pasien="{{ $row->NORM }} - {{ $row->NAMAPASIEN }}"
                                                title="Lihat Resume Rawat Inap">

                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </button>

                                    @else

                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary"
                                                disabled
                                                title="Resume PDF hanya tersedia setelah finalisasi">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </button>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted mb-2">
                                    <i class="bi bi-inbox fs-2"></i>
                                </div>

                                <div class="fw-semibold">
                                    Data resume tidak ditemukan
                                </div>

                                <div class="small text-muted">
                                    Ubah kata kunci atau filter pencarian.
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">

            <small class="text-muted">
                Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }}
                dari {{ $data->total() }} data
            </small>

            {{ $data->links() }}

        </div>

    </div>

    {{-- =====================================================
         LOADING
    ====================================================== --}}
    <div wire:loading.flex
         wire:target="$refresh"
         class="resume-monitoring-loading">

        <div class="text-center">
            <div class="spinner-border mb-3"></div>
            <div class="fw-semibold">Memperbarui monitoring...</div>
            <small>Mohon tunggu sebentar.</small>
        </div>

    </div>

    {{-- =====================================================
         MODAL PDF
    ====================================================== --}}
    <div class="modal fade"
         id="modalPreviewResumeRanap"
         wire:ignore
         tabindex="-1"
         aria-labelledby="modalPreviewResumeRanapLabel"
         aria-hidden="true">

        <div class="modal-dialog modal-xl modal-dialog-centered"
             style="max-width:95vw;height:90vh">

            <div class="modal-content h-100">

                <div class="modal-header">

                    <div>
                        <h5 class="modal-title" id="modalPreviewResumeRanapLabel">
                            <i class="bi bi-file-earmark-pdf me-2"></i>
                            Preview Resume Rawat Inap
                        </h5>

                        <small class="text-body-secondary"
                               id="resumeRanapPreviewPatient"></small>
                    </div>

                    <div class="d-flex align-items-center gap-2">

                        <a href="#"
                           id="resumeRanapOpenNewTab"
                           class="btn btn-sm btn-outline-primary"
                           target="_blank"
                           rel="noopener">
                            <i class="bi bi-box-arrow-up-right me-1"></i>
                            Buka Tab Baru
                        </a>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>

                    </div>

                </div>

                <div class="modal-body p-0 position-relative h-100">

                    <div id="resumeRanapPdfLoading"
                         class="resume-pdf-loading">

                        <div class="text-center">
                            <div class="spinner-border text-primary mb-3"></div>
                            <div class="fw-semibold">
                                Menyiapkan Resume Rawat Inap...
                            </div>
                            <small class="text-muted">
                                Dokumen sedang diproses menjadi PDF.
                            </small>
                        </div>

                    </div>

                    <iframe id="resumeRanapPdfFrame"
                            src="about:blank"
                            title="Preview Resume Rawat Inap"
                            style="width:100%;height:100%;border:0">
                    </iframe>

                </div>

            </div>

        </div>
    </div>

</div>

@push('styles')
    <link rel="stylesheet"
          href="{{ asset('css/v3/pages/monitoring_resume_ranap.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/v3/pages/monitoring_resume_ranap.js') }}" defer></script>
@endpush

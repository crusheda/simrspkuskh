@section('title', 'Monitoring Pengkajian Awal')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Monitoring Finalisasi Pengkajian Awal')

<div class="pengkajian-monitoring-page" data-emr-url="{{ url('/v3/emr') }}" data-print-url="{{ url('/v3/monitoring/pengkajian-awal') }}">

    {{-- <div class="page-header mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="monitoring-heading-icon">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </span>
                    <h4 class="mb-0 fw-bold">Monitoring Pengkajian Awal</h4>
                </div>
                <div class="text-muted small">
                    Monitoring finalisasi pengkajian awal dokter dan perawat
                </div>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm"
                    wire:click="$refresh">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>
    </div> --}}

    {{-- SUMMARY --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon primary"><i class="bi bi-files"></i></div>
                <div>
                    <div class="stat-label">Total Berkas</div>
                    <div class="stat-value">{{ number_format($summary['total']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon success"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="stat-label">Sudah Final</div>
                    <div class="stat-value">{{ number_format($summary['final']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon warning"><i class="bi bi-pencil-square"></i></div>
                <div>
                    <div class="stat-label">Dalam Proses</div>
                    <div class="stat-value">{{ number_format($summary['proses']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon danger"><i class="bi bi-trash"></i></div>
                <div>
                    <div class="stat-label">Terhapus</div>
                    <div class="stat-value">{{ number_format($summary['hapus']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon info"><i class="bi bi-person-badge"></i></div>
                <div>
                    <div class="stat-label">Dokter</div>
                    <div class="stat-value">{{ number_format($summary['dokter']) }}</div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="monitoring-stat">
                <div class="stat-icon purple"><i class="bi bi-heart-pulse"></i></div>
                <div>
                    <div class="stat-label">Perawat</div>
                    <div class="stat-value">{{ number_format($summary['perawat']) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="card monitoring-card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-4">
                    <label class="form-label small fw-semibold">Pencarian</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control"
                               placeholder="Nama pasien, No. RM, kunjungan, dokter..."
                               wire:model.live.debounce.400ms="search">
                    </div>
                </div>

                <div class="col-6 col-lg-2">
                    <label class="form-label small fw-semibold">Status Finalisasi</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">Semua Status</option>
                        <option value="2">Final</option>
                        <option value="1">Dalam Proses / Batal Final</option>
                        <option value="0">Terhapus</option>
                    </select>
                </div>

                <div class="col-6 col-lg-2">
                    <label class="form-label small fw-semibold">Petugas</label>
                    <select class="form-select" wire:model.live="subFilter">
                        <option value="">Dokter & Perawat</option>
                        <option value="DOKTER">Dokter</option>
                        <option value="PERAWAT">Perawat</option>
                    </select>
                </div>

                <div class="col-12 col-lg-2">
                    <label class="form-label small fw-semibold">Jenis Pengkajian</label>
                    <select class="form-select" wire:model.live="formFilter">
                        <option value="">Semua Jenis</option>
                        @foreach($formOptions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-lg-1">
                    <label class="form-label small fw-semibold">Dari</label>
                    <input type="date" class="form-control"
                           wire:model.live="tanggalMulai">
                </div>

                <div class="col-6 col-lg-1">
                    <label class="form-label small fw-semibold">Sampai</label>
                    <input type="date" class="form-control"
                           wire:model.live="tanggalSelesai">
                </div>

                <div class="col-12 d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Filter tanggal berdasarkan tanggal form (`TGL_FORM`).
                    </small>
                    <div>
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm"
                                wire:click="$refresh"
                                wire:loading.attr="disabled"
                                wire:target="$refresh">

                            <span wire:loading.remove wire:target="$refresh">
                                <i class="bi bi-arrow-clockwise me-1"></i>
                                Refresh
                            </span>

                            <span wire:loading.inline-flex wire:target="$refresh"
                                class="align-items-center">
                                <span class="spinner-border spinner-border-sm me-2"></span>
                                Memuat...
                            </span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                wire:click="resetFilter">
                            <i class="bi bi-x-circle me-1"></i> Reset Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="card monitoring-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <div class="fw-bold">Daftar Berkas Pengkajian</div>
                <div class="small text-muted">Data ditampilkan per jenis petugas dan jenis formulir</div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted">Tampilkan</label>
                <select class="form-select form-select-sm monitoring-perpage" wire:model.live="perPage" style="width:70px">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table monitoring-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width:55px">No</th>
                        <th>Pasien / Kunjungan</th>
                        <th>Pelayanan</th>
                        <th>Pengkajian</th>
                        <th>Finalisasi</th>
                        <th>Riwayat Perubahan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $index => $row)
                        <tr wire:key="pengkajian-{{ $row->ID }}">
                            <td class="text-center text-muted">
                                {{ $data->firstItem() + $index }}
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $row->NAMAPASIEN ?: '-' }}</div>
                                <div class="small text-muted">
                                    RM: {{ $row->NORM ?: '-' }}
                                    <span class="mx-1">·</span>
                                    Kunjungan: {{ $row->KUNJUNGAN }}
                                </div>
                                <div class="small text-muted">
                                    Masuk: {{ $row->MASUK ?: '-' }}
                                </div>
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $row->NAMARUANGAN ?: '-' }}</div>
                                <div class="small text-muted">
                                    DPJP: {{ $row->NAMADPJP ?: '-' }}
                                </div>
                                <span class="badge bg-{{ $row->KELUAR ? 'secondary' : 'info' }}-subtle text-{{ $row->KELUAR ? 'secondary' : 'info' }}">
                                    {{ $row->STATUS_KUNJUNGAN }}
                                </span>
                            </td>

                            <td>
                                <div class="fw-semibold">{{ $row->FORM_LABEL }}</div>
                                <span class="badge {{ $row->SUB === 'DOKTER' ? 'bg-primary-subtle text-primary' : 'bg-purple-subtle text-purple' }}">
                                    {{ $row->SUB }}
                                </span>
                            </td>

                            <td>
                                <span class="badge bg-{{ $row->STATUS_CLASS }}-subtle text-{{ $row->STATUS_CLASS }}">
                                    {{ $row->STATUS_LABEL }}
                                </span>

                                <div class="small mt-2">
                                    <div class="text-muted">Petugas</div>
                                    <div class="fw-semibold">
                                        {{ $row->NAMA_PETUGAS_FINALISASI ?: '-' }}
                                    </div>
                                </div>

                                <div class="small text-muted mt-1">
                                    Form: {{ $row->TGL_FORM ?: '-' }}
                                </div>
                                <div class="small text-muted">
                                    Catatan: {{ $row->REASON ?: '-' }}
                                </div>
                            </td>

                            <td>
                                <div class="small">
                                    <div class="text-muted">Dibuat / tercatat</div>
                                    <div>{{ $row->CREATED ?: '-' }}</div>
                                </div>

                                <div class="small mt-2">
                                    <div class="text-muted">Pembaruan terakhir</div>
                                    <div>{{ $row->UPDATED ?: '-' }}</div>
                                    <div class="fw-semibold">
                                        {{ $row->NAMA_PETUGAS_UPDATE ?: '-' }}
                                    </div>
                                </div>
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    @if((int) $row->STATUS === 2 && $row->FORM_KEY)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger js-preview-pengkajian-pdf"
                                                data-url="{{ route('v3.monitoring.pengkajianawal.print', [
                                                    'kunjungan' => $row->KUNJUNGAN,
                                                    'formKey' => $row->FORM_KEY
                                                ]) }}"
                                                data-pasien="{{ $row->NORM }} - {{ $row->NAMAPASIEN }}">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </button>
                                    @else
                                        <button class="btn btn-sm btn-outline-secondary"
                                                disabled title="PDF tersedia setelah finalisasi">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </button>
                                    @endif

                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary js-open-emr-pengkajian"
                                        data-kunjungan="{{ $row->KUNJUNGAN }}"
                                        data-norm="{{ $row->NORM }}"
                                        data-namapasien="{{ $row->NAMAPASIEN }}"
                                        data-masuk="{{ $row->MASUK }}"
                                        data-namaruangan="{{ $row->NAMARUANGAN }}"
                                        data-namadpjp="{{ $row->NAMADPJP }}"
                                        title="Buka EMR">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted mb-2">
                                    <i class="bi bi-inbox fs-2"></i>
                                </div>
                                <div class="fw-semibold">Data tidak ditemukan</div>
                                <div class="small text-muted">Ubah kata kunci atau filter pencarian.</div>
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

    <div wire:loading.flex
        wire:target="$refresh"
        class="monitoring-loading">
        <div class="spinner-border me-2"></div>
        Memperbarui data monitoring...
    </div>

    {{-- MODAL PREVIEW PDF --}}
    <div class="modal fade" id="modalPreviewPengkajianPdf" wire:ignore tabindex="-1" aria-labelledby="modalPreviewPengkajianPdfLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-width: 90vw; height: 90vh;">
            <div class="modal-content h-100">

                <div class="modal-header justify-content-between align-items-center">
                    <div>
                        <h5 class="modal-title" id="modalPreviewPengkajianPdfLabel">
                            <i class="bi bi-file-earmark-pdf me-2"></i>
                            Preview PDF Pengkajian Awal
                        </h5>
                        <small class="text-body-secondary" id="pdfPreviewPatient"></small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <a href="#" id="pdfPreviewOpenNewTab"
                        class="btn btn-sm btn-outline-primary"
                        target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right me-1"></i>
                            Buka Tab Baru
                        </a>

                        <button type="button" class="btn-close"
                                data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>

                <div class="modal-body p-0 h-100 position-relative">

                    {{-- Loading PDF --}}
                    <div id="pdfPreviewLoading"
                        class="pdf-preview-loading">
                        <div class="text-center">
                            <div class="spinner-border text-primary mb-3"
                                role="status">
                            </div>

                            <div class="fw-semibold">Memproses dokumen PDF...</div>
                            <small class="text-muted">
                                Mohon tunggu, dokumen sedang disiapkan.
                            </small>
                        </div>
                    </div>

                    {{-- PDF Viewer --}}
                    <iframe id="pdfPreviewFrame"
                            src="about:blank"
                            title="Preview PDF Pengkajian Awal"
                            style="width:100%; height:100%; border:0;">
                    </iframe>

                </div>

            </div>
        </div>
    </div>

</div>

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/v3/pages/monitoring_pengkajian_awal.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/v3/pages/monitoring_pengkajian_awal.js') }}" defer></script>
    @endpush
@endonce

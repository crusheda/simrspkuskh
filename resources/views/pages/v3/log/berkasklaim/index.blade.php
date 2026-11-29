@section('title', 'Monitoring Berkas Klaim')
@section('page-sub-title', 'SISTEM INFORMASI RUMAH SAKIT')
@section('page-title', 'Monitoring Berkas Klaim & Kapasitas Penyimpanan')

<div class="log-berkas-page">

    {{-- STATISTIK --}}
    <div class="log-berkas-stat-grid">

        {{-- TOTAL DISK --}}
        <div class="log-berkas-stat-card">
            <div class="log-berkas-stat-icon icon-blue">
                <i class="bi bi-database-gear"></i>
            </div>

            <div class="log-berkas-stat-content">
                <span class="log-berkas-stat-label">
                    Total Kapasitas Disk
                </span>

                <h3>
                    {{ $stats['disk_total'] ?? '0 bytes' }}
                </h3>

                <span class="log-berkas-stat-caption">
                    Kapasitas filesystem
                </span>
            </div>
        </div>

        {{-- USED --}}
        <div class="log-berkas-stat-card">
            <div class="log-berkas-stat-icon icon-orange">
                <i class="ti ti-database"></i>
            </div>

            <div class="log-berkas-stat-content">
                <span class="log-berkas-stat-label">
                    Kapasitas Terpakai
                </span>

                <h3>
                    {{ $stats['disk_used'] ?? '0 bytes' }}
                </h3>

                <span class="log-berkas-stat-caption">
                    Penggunaan filesystem
                </span>
            </div>
        </div>

        {{-- FREE --}}
        <div class="log-berkas-stat-card">
            <div class="log-berkas-stat-icon icon-green">
                <i class="ti ti-database-export"></i>
            </div>

            <div class="log-berkas-stat-content">
                <span class="log-berkas-stat-label">
                    Kapasitas Tersedia
                </span>

                <h3>
                    {{ $stats['disk_free'] ?? '0 bytes' }}
                </h3>

                <span class="log-berkas-stat-caption">
                    Ruang disk tersisa
                </span>
            </div>
        </div>

        {{-- PDF STORAGE --}}
        <div class="log-berkas-stat-card">
            <div class="log-berkas-stat-icon icon-purple">
                <i class="bi bi-filetype-pdf"></i>
            </div>

            <div class="log-berkas-stat-content">
                <span class="log-berkas-stat-label">
                    Storage PDF
                </span>

                <h3>
                    {{ $stats['size_storage'] ?? '0 bytes' }}
                </h3>

                <span class="log-berkas-stat-caption">
                    Total storage app/public
                </span>
            </div>
        </div>

    </div>

    {{-- STORAGE PROGRESS --}}
    @php
        $totalBytes = $stats['disk_total_bytes'] ?? 0;
        $usedBytes = $stats['disk_used_bytes'] ?? 0;
        $diskPercent = $totalBytes > 0
            ? min(100, ($usedBytes / $totalBytes) * 100)
            : 0;
    @endphp

    <div class="log-berkas-storage-card">
        <div class="log-berkas-storage-header">
            <div>
                <h6 class="mb-1">
                    <i class="ti ti-chart-donut me-2"></i>
                    Disk Usage
                </h6>

                <small class="text-muted">
                    Ringkasan penggunaan kapasitas disk
                </small>
            </div>

            <div class="log-berkas-storage-percent">
                {{ number_format($diskPercent, 1) }}%
            </div>
        </div>

        <div class="log-berkas-progress">
            <div
                class="log-berkas-progress-bar {{ $diskPercent >= 90 ? 'danger' : ($diskPercent >= 75 ? 'warning' : '') }}"
                style="width: {{ $diskPercent }}%"
            ></div>
        </div>

        <div class="log-berkas-storage-footer">
            <span>
                <i class="ti ti-circle-filled text-primary me-1"></i>
                Terpakai {{ $stats['disk_used'] ?? '-' }}
            </span>

            <span>
                Tersedia {{ $stats['disk_free'] ?? '-' }}
            </span>
        </div>
    </div>

    {{-- MAIN TABLE CARD --}}
    <div class="log-berkas-card">

        {{-- CARD HEADER --}}
        <div class="log-berkas-card-header">
            <div class="log-berkas-card-heading">
                <div class="log-berkas-heading-icon">
                    <i class="ti ti-files"></i>
                </div>

                <div>
                    <h5>Riwayat <b class="text-danger">Generated File</b></h5>

                    <div class="log-berkas-subtitle">
                        Data berkas klaim yang tersimpan di server
                    </div>
                </div>
            </div>

            <div class="log-berkas-card-actions">
                <div class="log-berkas-update-info">
                    <i class="ti ti-clock"></i>

                    <span wire:loading.remove wire:target="refreshData">
                        {{ $updatedAtLabel ?: '-' }}
                    </span>

                    <span wire:loading wire:target="refreshData">
                        Memperbarui...
                    </span>
                </div>

                <button
                    type="button"
                    class="log-berkas-btn-refresh"
                    wire:click="refreshData"
                    wire:loading.attr="disabled"
                >
                    <i
                        class="ti ti-refresh"
                        wire:loading.class="log-berkas-spin"
                        wire:target="refreshData"
                    ></i>

                    <span wire:loading.remove wire:target="refreshData">
                        Refresh
                    </span>

                    <span wire:loading wire:target="refreshData">
                        Memuat...
                    </span>
                </button>
            </div>
        </div>

        {{-- TOOLBAR --}}
        <div class="log-berkas-toolbar">

            {{-- SEARCH --}}
            <div class="log-berkas-search">
                <i class="ti ti-search"></i>

                <input
                    type="search"
                    class="form-control"
                    placeholder="Cari nomor kunjungan, nama file, path, ID..."
                    wire:model.live.debounce.400ms="search"
                >

                @if($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="log-berkas-search-clear"
                        title="Hapus pencarian"
                    >
                        <i class="ti ti-x"></i>
                    </button>
                @endif
            </div>

            {{-- FILTER JENIS --}}
            <div class="log-berkas-filter">
                <i class="ti ti-filter"></i>

                <select
                    class="form-select"
                    wire:model.live="filterJenis"
                >
                    <option value="">Semua Jenis Berkas</option>

                    @foreach($jenisMap as $key => $label)
                        <option value="{{ $key }}">
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- PER PAGE --}}
            <div class="log-berkas-perpage">
                <select
                    class="form-select"
                    wire:model.live="perPage"
                    aria-label="Jumlah data"
                >
                    <option value="10">10 data</option>
                    <option value="30">30 data</option>
                    <option value="50">50 data</option>
                    <option value="100">100 data</option>
                    <option value="250">250 data</option>
                </select>
            </div>

            {{-- CLEAR --}}
            @if($search || $filterJenis)
                <button
                    type="button"
                    class="log-berkas-btn-reset"
                    wire:click="clearFilter"
                >
                    <i class="ti ti-rotate"></i>
                    Reset
                </button>
            @endif

        </div>

        {{-- TABLE --}}
        <div class="log-berkas-table-wrapper">

            <table class="log-berkas-table">
                <thead>
                    <tr>
                        <th class="col-action">AKSI</th>

                        <th>
                            <button wire:click="sortBy('jenis')" class="log-berkas-sort">
                                JENIS
                                @if($sortField === 'jenis')
                                    <i class="ti ti-sort-{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}"></i>
                                @else
                                    <i class="ti ti-arrows-sort"></i>
                                @endif
                            </button>
                        </th>

                        <th>
                            <button wire:click="sortBy('nomor')" class="log-berkas-sort">
                                NOMOR KUNJUNGAN
                                @if($sortField === 'nomor')
                                    <i class="ti ti-sort-{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}"></i>
                                @else
                                    <i class="ti ti-arrows-sort"></i>
                                @endif
                            </button>
                        </th>

                        <th>
                            <button wire:click="sortBy('title')" class="log-berkas-sort">
                                NAMA FILE
                                @if($sortField === 'title')
                                    <i class="ti ti-sort-{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}"></i>
                                @else
                                    <i class="ti ti-arrows-sort"></i>
                                @endif
                            </button>
                        </th>

                        <th>PATH FILE</th>

                        <th>
                            <button wire:click="sortBy('updated_at')" class="log-berkas-sort">
                                DIPERBARUI
                                @if($sortField === 'updated_at')
                                    <i class="ti ti-sort-{{ $sortDirection === 'asc' ? 'ascending' : 'descending' }}"></i>
                                @else
                                    <i class="ti ti-arrows-sort"></i>
                                @endif
                            </button>
                        </th>
                    </tr>
                </thead>

                <tbody wire:loading.class="log-berkas-loading" wire:target="search,filterJenis,sortBy,refreshData,perPage">

                    @forelse($files as $item)

                        <tr wire:key="log-berkas-{{ $item->id }}">

                            {{-- AKSI --}}
                            <td class="col-action">
                                <div class="log-berkas-action-group">

                                    <button
                                        type="button"
                                        class="log-berkas-action-btn view"
                                        wire:click="lihat({{ $item->id }})"
                                        title="Lihat PDF"
                                        @disabled(!$item->file_exists)
                                    >
                                        <i class="ti ti-eye"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="log-berkas-action-btn delete"
                                        wire:click="konfirmasiHapus({{ $item->id }})"
                                        title="Hapus berkas"
                                    >
                                        <i class="ti ti-trash"></i>
                                    </button>

                                </div>
                            </td>

                            {{-- JENIS --}}
                            <td>
                                <div class="log-berkas-type">
                                    <span class="log-berkas-type-badge">
                                        {{ $item->jenis_label }}
                                    </span>

                                    @if($item->sub_jenis)
                                        <span class="log-berkas-meta-badge">
                                            #{{ $item->sub_jenis }}
                                        </span>
                                    @endif

                                    @if($item->kode)
                                        <span class="log-berkas-meta-badge warning">
                                            SUB#{{ $item->kode }}
                                        </span>
                                    @endif

                                    @if($item->ref)
                                        <span class="log-berkas-meta-badge danger">
                                            REF#{{ $item->ref }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- NOMOR --}}
                            <td>
                                <span class="log-berkas-number">
                                    {{ $item->nomor ?: '-' }}
                                </span>
                            </td>

                            {{-- TITLE --}}
                            <td>
                                <div class="log-berkas-file-info">
                                    <div class="log-berkas-pdf-icon">
                                        <i class="bi bi-filetype-pdf"></i>
                                    </div>

                                    <div class="log-berkas-file-name">
                                        <span title="{{ $item->title }}">
                                            {{ $item->title ?: basename($item->filename) }}
                                        </span>

                                        <small>
                                            {{ $item->size }}
                                        </small>
                                    </div>
                                </div>
                            </td>

                            {{-- PATH --}}
                            <td>
                                <div class="log-berkas-path" title="{{ $item->filename }}">
                                    {{ $item->filename }}
                                </div>

                                @if(!$item->file_exists)
                                    <span class="log-berkas-file-missing">
                                        <i class="ti ti-alert-circle"></i>
                                        File tidak ditemukan
                                    </span>
                                @endif
                            </td>

                            {{-- UPDATED --}}
                            <td>
                                <div class="log-berkas-date">
                                    <i class="ti ti-calendar-time"></i>

                                    {{ $item->updated_at?->format('d/m/Y') }}
                                </div>

                                <small class="log-berkas-time">
                                    {{ $item->updated_at?->format('H:i:s') }}
                                </small>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6">
                                <div class="log-berkas-empty">
                                    <div class="log-berkas-empty-icon">
                                        <i class="ti ti-folder-off"></i>
                                    </div>

                                    <h6>
                                        Tidak ada data berkas
                                    </h6>

                                    <p>
                                        @if($search || $filterJenis)
                                            Tidak ditemukan data yang sesuai dengan filter pencarian.
                                        @else
                                            Belum ada berkas klaim yang tersedia.
                                        @endif
                                    </p>

                                    @if($search || $filterJenis)
                                        <button
                                            type="button"
                                            wire:click="clearFilter"
                                            class="log-berkas-btn-reset"
                                        >
                                            Reset Pencarian
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="log-berkas-pagination">
            <div class="log-berkas-pagination-info">
                Menampilkan
                <strong>{{ $files->firstItem() ?? 0 }}</strong>
                –
                <strong>{{ $files->lastItem() ?? 0 }}</strong>
                dari
                <strong>{{ $files->total() }}</strong>
                berkas
            </div>

            <div class="log-berkas-pagination-nav">
                {{ $files->links() }}
            </div>
        </div>

    </div>

    {{-- MODAL PREVIEW --}}
    <div
        wire:ignore.self
        class="modal fade log-berkas-preview-modal"
        id="modalLihatBerkas"
        tabindex="-1"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">

                <div class="modal-header">
                    <div class="log-berkas-modal-title">
                        <div class="log-berkas-modal-icon">
                            <i class="ti ti-file-type-pdf"></i>
                        </div>

                        <div>
                            <h5 class="modal-title">
                                Preview Berkas
                            </h5>

                            <small>
                                {{ $previewTitle }}
                            </small>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        wire:click="closePreview"
                    ></button>
                </div>

                <div class="modal-body p-0">
                    @if($previewUrl)
                        <iframe
                            src="{{ $previewUrl }}"
                            class="log-berkas-pdf-frame"
                            title="Preview PDF"
                        ></iframe>
                    @else
                        <div class="log-berkas-empty">
                            File preview belum tersedia.
                        </div>
                    @endif
                </div>

                <div class="modal-footer">
                    @if($previewUrl)
                        <a
                            href="{{ $previewUrl }}"
                            target="_blank"
                            class="log-berkas-btn-open"
                        >
                            <i class="ti ti-external-link"></i>
                            Buka Tab Baru
                        </a>
                    @endif

                    <button
                        type="button"
                        class="btn btn-secondary"
                        wire:click="closePreview"
                    >
                        Tutup
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- MODAL DELETE --}}
    <div
        wire:ignore.self
        class="modal fade log-berkas-delete-modal"
        id="modalHapusBerkas"
        tabindex="-1"
        aria-hidden="true"
        data-bs-backdrop="static"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="log-berkas-delete-header">
                    <div class="log-berkas-delete-icon">
                        <i class="ti ti-trash"></i>
                    </div>

                    <h5>Hapus Berkas Klaim</h5>

                    <p>
                        Tindakan ini akan menonaktifkan berkas dan melakukan soft delete
                        pada data berkas klaim.
                    </p>
                </div>

                <div class="modal-body">

                    <div class="log-berkas-delete-warning">
                        <i class="ti ti-alert-triangle"></i>

                        <div>
                            <strong>Perhatian!</strong>

                            <p>
                                Pastikan Anda telah memeriksa berkas yang akan dihapus.
                                Data ini tidak lagi tampil pada daftar berkas aktif.
                            </p>
                        </div>
                    </div>

                    <label class="log-berkas-delete-check">
                        <input
                            type="checkbox"
                            wire:model="deleteConfirmation"
                        >

                        <span>
                            Saya memahami risiko dan menyetujui penghapusan berkas ini.
                        </span>
                    </label>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-light"
                        wire:click="cancelHapus"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="log-berkas-btn-danger"
                        wire:click="prosesHapus"
                        wire:loading.attr="disabled"
                        wire:target="prosesHapus"
                    >
                        <i class="ti ti-trash"></i>

                        <span wire:loading.remove wire:target="prosesHapus">
                            Hapus Berkas
                        </span>

                        <span wire:loading wire:target="prosesHapus">
                            Memproses...
                        </span>
                    </button>
                </div>

            </div>
        </div>
    </div>

</div>

@script
<script>
    (() => {
        const previewModalEl = document.getElementById('modalLihatBerkas');
        const deleteModalEl = document.getElementById('modalHapusBerkas');

        if (!previewModalEl || !deleteModalEl) return;

        const previewModal = bootstrap.Modal.getOrCreateInstance(previewModalEl);
        const deleteModal = bootstrap.Modal.getOrCreateInstance(deleteModalEl);

        $wire.on('open-log-berkas-preview', () => {
            previewModal.show();
        });

        $wire.on('close-log-berkas-preview', () => {
            previewModal.hide();
        });

        $wire.on('open-log-berkas-delete', () => {
            deleteModal.show();
        });

        $wire.on('close-log-berkas-delete', () => {
            deleteModal.hide();
        });

        $wire.on('log-berkas-toast', (event) => {
            const data = event;

            if (typeof iziToast === 'undefined') {
                console.log(data.message);
                return;
            }

            if (data.type === 'success') {
                iziToast.success({
                    title: 'Berhasil!',
                    message: data.message,
                    position: 'topRight'
                });
            } else {
                iziToast.error({
                    title: 'Perhatian!',
                    message: data.message,
                    position: 'topRight'
                });
            }
        });

        // Bersihkan iframe ketika modal preview ditutup
        previewModalEl.addEventListener('hidden.bs.modal', () => {
            const iframe = previewModalEl.querySelector('iframe');

            if (iframe) {
                iframe.src = 'about:blank';
            }
        });

        // Sinkronisasi modal jika ditutup via tombol X / ESC / backdrop
        previewModalEl.addEventListener('hidden.bs.modal', () => {
            $wire.closePreview();
        });

        deleteModalEl.addEventListener('hidden.bs.modal', () => {
            $wire.cancelHapus();
        });
    })();
</script>
@endscript

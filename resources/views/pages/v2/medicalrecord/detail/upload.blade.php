<div class="emr-upload-page" id="emr-upload-page">

    {{-- SUMMARY --}}
    <div class="row g-2 mb-2">
        <div class="col-md-4">
            <div class="upload-stat-card">
                <div class="upload-stat-icon">
                    <i class="ph-duotone ph-files"></i>
                </div>
                <div>
                    <div class="upload-stat-label">Dokumen Kunjungan Ini</div>
                    <div class="upload-stat-value" id="upload-count-current">0</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="upload-stat-card">
                <div class="upload-stat-icon">
                    <i class="ph-duotone ph-clock-counter-clockwise"></i>
                </div>
                <div>
                    <div class="upload-stat-label">Seluruh Riwayat Dokumen</div>
                    <div class="upload-stat-value" id="upload-count-history">0</div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="upload-stat-card">
                <div class="upload-stat-icon">
                    <i class="ph-duotone ph-file-pdf"></i>
                </div>
                <div>
                    <div class="upload-stat-label">Format Penyimpanan</div>
                    <div class="upload-stat-value upload-stat-format">PDF</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2">

        {{-- LEFT: UPLOAD + FILE LIST --}}
        <div class="col-xl-5">

            {{-- UPLOAD CARD --}}
            <div class="card upload-main-card mb-2">
                <div class="card-header upload-card-header">
                    <div>
                        <h6 class="mb-1">Upload Dokumen Baru</h6>
                        <small class="text-muted">Tambahkan dokumen pendukung klaim pasien.</small>
                    </div>
                    <span class="upload-header-icon">
                        <i class="ph-duotone ph-cloud-arrow-up"></i>
                    </span>
                </div>

                <div class="card-body">

                    <form id="upload-form" enctype="multipart/form-data" novalidate>

                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="nama_tambahan">
                                Nama Dokumen <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="nama_tambahan"
                                id="nama_tambahan"
                                placeholder="Contoh: Hasil Laboratorium PA"
                                maxlength="255"
                                required
                            >
                        </div>

                        <input
                            type="file"
                            id="file"
                            name="file"
                            accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp,.tif,.tiff,application/pdf,image/*"
                            hidden
                        >

                        {{-- DROPZONE --}}
                        <div class="upload-dropzone" id="upload-dropzone">

                            <div class="upload-dropzone-content" id="upload-dropzone-content">

                                <div class="upload-dropzone-icon">
                                    <i class="ph-duotone ph-cloud-arrow-up"></i>
                                </div>

                                <h6>Drag file here to upload</h6>

                                <p class="text-muted mb-3">
                                    atau klik untuk memilih file dari komputer
                                </p>

                                <button type="button" class="btn btn-sm btn-outline-primary" id="browse-file">
                                    <i class="ri-folder-open-line me-1"></i>
                                    Pilih File
                                </button>

                                <div class="upload-file-info mt-3">
                                    PDF / Gambar (JPG, JPEG, PNG, dll)
                                    <br>
                                    Maksimal 10 MB per file
                                </div>
                            </div>

                            <div class="upload-selected-file d-none" id="upload-selected-file">

                                <div class="upload-selected-icon">
                                    <i class="ph-duotone ph-file-pdf"></i>
                                </div>

                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate" id="selected-file-name">
                                        Nama File
                                    </div>

                                    <small class="text-muted" id="selected-file-size">
                                        0 KB
                                    </small>

                                    <div class="upload-file-type mt-1" id="selected-file-type">
                                        PDF
                                    </div>
                                </div>

                                <button type="button" class="btn btn-sm btn-light" id="remove-selected-file">
                                    <i class="ri-close-line"></i>
                                </button>
                            </div>

                        </div>

                        <div class="upload-warning mt-3">
                            <i class="ri-information-line"></i>
                            <span>
                                File gambar akan dikonversi ke PDF. Semua dokumen PDF akan
                                dikompres otomatis sebelum disimpan.
                            </span>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100 mt-3"
                            id="btn-confirm-upload"
                            disabled
                        >
                            <i class="ri-upload-cloud-2-line me-1"></i>
                            Lanjutkan Upload
                        </button>

                    </form>
                </div>
            </div>

            {{-- FILE CURRENT --}}
            <div class="card upload-main-card">
                <div class="card-header upload-card-header">
                    <div>
                        <h6 class="mb-1">File Kunjungan Ini</h6>
                        <small class="text-muted">Dokumen pada kunjungan aktif.</small>
                    </div>

                    <span class="badge bg-subtle-primary text-primary" id="current-file-badge">
                        0 File
                    </span>
                </div>

                <div class="card-body" id="file-list">
                    <div class="upload-empty-state">
                        <i class="ph-duotone ph-folder-open"></i>
                        <p>Memuat daftar dokumen...</p>
                    </div>
                </div>
            </div>

        </div>

        {{-- RIGHT: PREVIEW + HISTORY --}}
        <div class="col-xl-7">

            {{-- PREVIEW --}}
            <div class="card upload-main-card upload-preview-card mb-2">

                <div class="card-header upload-card-header">
                    <div class="min-w-0">
                        <h6 class="mb-1">Preview Dokumen</h6>
                        <small class="text-muted text-truncate d-block" id="preview-title">
                            Pilih dokumen untuk melihat preview.
                        </small>
                    </div>

                    <button
                        type="button"
                        class="btn btn-sm btn-light"
                        id="open-preview-new-tab"
                        disabled
                    >
                        <i class="ri-file-ai-line"></i>
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="upload-preview-placeholder" id="preview-placeholder">
                        <i class="ph-duotone ph-file-pdf"></i>
                        <h6>Belum Ada Dokumen</h6>
                        <p class="text-muted small">
                            Pilih tombol Preview pada salah satu dokumen.
                        </p>
                    </div>

                    <iframe
                        id="document-preview"
                        title="Preview dokumen"
                        class="upload-document-frame d-none"
                    ></iframe>
                </div>

            </div>

            {{-- HISTORY --}}
            <div class="card upload-main-card">

                <div class="card-header upload-card-header">
                    <div>
                        <h6 class="mb-1">Riwayat Upload Pasien</h6>
                        <small class="text-muted">
                            Dokumen dari seluruh kunjungan dengan nomor RM yang sama.
                        </small>
                    </div>

                    <span class="badge bg-subtle-info text-info" id="history-file-badge">
                        0 File
                    </span>
                </div>

                <div class="card-body" id="history-file-list">
                    <div class="upload-empty-state">
                        <i class="ph-duotone ph-clock-counter-clockwise"></i>
                        <p>Memuat riwayat dokumen...</p>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

{{-- MODAL KONFIRMASI UPLOAD --}}
<div class="modal fade" id="modal-confirm-upload" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content upload-confirm-modal">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-1">Konfirmasi Upload</h5>
                    <small class="text-muted">Pastikan dokumen yang dipilih sudah benar.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div class="upload-confirm-file">
                    <div class="upload-confirm-icon">
                        <i class="ph-duotone ph-file-pdf"></i>
                    </div>

                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate" id="confirm-file-name">-</div>
                        <small class="text-muted" id="confirm-file-size">-</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Dokumen</label>
                    <div class="form-control bg-body-tertiary" id="confirm-file-title">-</div>
                </div>

                <div class="upload-process-info">
                    <div>
                        <i class="ri-checkbox-circle-line"></i>
                        Validasi format file
                    </div>
                    <div>
                        <i class="ri-checkbox-circle-line"></i>
                        Konversi gambar ke PDF (jika diperlukan)
                    </div>
                    <div>
                        <i class="ri-checkbox-circle-line"></i>
                        Kompresi PDF otomatis
                    </div>
                </div>

                <div class="alert alert-info mt-3 mb-0 small">
                    <i class="ri-information-line me-1"></i>
                    Dokumen akan disimpan dalam format PDF setelah proses kompresi selesai.
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    Batal
                </button>

                <button type="button" class="btn btn-primary" id="btn-upload-now">
                    <i class="ri-upload-cloud-2-line me-1"></i>
                    Ya, Upload Sekarang
                </button>
            </div>

        </div>
    </div>
</div>

{{-- MODAL PREVIEW RIWAYAT --}}
<div class="modal fade" id="modal-upload-preview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content upload-history-modal">

            <div class="modal-header">
                <div>
                    <h6 class="modal-title mb-1" id="history-preview-title">Preview Dokumen</h6>
                    <small class="text-muted" id="history-preview-subtitle"></small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-0">
                <iframe
                    id="history-preview-frame"
                    class="upload-history-frame"
                    title="Preview riwayat dokumen"
                ></iframe>
            </div>

        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/v3/components/emr/uploads.js') }}"></script>
@endpush

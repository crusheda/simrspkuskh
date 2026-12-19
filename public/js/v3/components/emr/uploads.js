
(function () {
    'use strict';

    function initEMRUpload() {
        const root = document.getElementById('emr-upload-page');

        if (!root || root.dataset.initialized === '1') return;

        root.dataset.initialized = '1';

        const kunjungan = window.EMRData?.kunjungan;
        const rm = window.EMRData?.rm;

        if (!kunjungan) {
            console.error('EMRData.kunjungan tidak ditemukan.');
            return;
        }

        const baseUrl = `/api/emr/file-upload/${encodeURIComponent(kunjungan)}`;

        const form = document.getElementById('upload-form');
        const fileInput = document.getElementById('file');
        const namaInput = document.getElementById('nama_tambahan');

        const dropzone = document.getElementById('upload-dropzone');
        const dropzoneContent = document.getElementById('upload-dropzone-content');
        const selectedFileBox = document.getElementById('upload-selected-file');

        const browseButton = document.getElementById('browse-file');
        const removeFileButton = document.getElementById('remove-selected-file');
        const submitButton = document.getElementById('btn-confirm-upload');
        const uploadNowButton = document.getElementById('btn-upload-now');

        const modalConfirmElement = document.getElementById('modal-confirm-upload');
        const modalPreviewElement = document.getElementById('modal-upload-preview');

        const modalConfirm = bootstrap.Modal.getOrCreateInstance(modalConfirmElement);
        const modalPreview = bootstrap.Modal.getOrCreateInstance(modalPreviewElement);

        const previewFrame = document.getElementById('document-preview');
        const previewPlaceholder = document.getElementById('preview-placeholder');
        const previewTitle = document.getElementById('preview-title');
        const openPreviewButton = document.getElementById('open-preview-new-tab');

        const fileList = document.getElementById('file-list');
        const historyList = document.getElementById('history-file-list');

        const allowedExtensions = [
            'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff'
        ];

        let selectedFile = null;
        let currentPreviewUrl = null;
        let uploading = false;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value
            || '';

        function formatSize(bytes) {
            if (!bytes) return '0 KB';

            const units = ['B', 'KB', 'MB', 'GB'];
            let size = bytes;
            let index = 0;

            while (size >= 1024 && index < units.length - 1) {
                size /= 1024;
                index++;
            }

            return `${size.toFixed(index === 0 ? 0 : 2)} ${units[index]}`;
        }

        function formatDate(value) {
            if (!value) return '-';

            const date = new Date(value.replace(' ', 'T'));

            if (Number.isNaN(date.getTime())) return value;

            return new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short'
            }).format(date);
        }

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, char => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[char]);
        }

        function showError(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    text: message
                });
            } else {
                alert(message);
            }
        }

        function showSuccess(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: message,
                    timer: 1800,
                    showConfirmButton: false
                });
            } else {
                alert(message);
            }
        }

        function isAllowed(file) {
            const ext = file.name.split('.').pop().toLowerCase();

            return allowedExtensions.includes(ext);
        }

        function setSelectedFile(file) {
            if (!file) return;

            if (!isAllowed(file)) {
                showError('Format file tidak diperbolehkan. Pilih PDF atau gambar.');
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                // showError('Ukuran file maksimal 20 MB.');
                showError('Ukuran file maksimal 10 MB.');
                return;
            }

            selectedFile = file;

            document.getElementById('selected-file-name').textContent = file.name;
            document.getElementById('selected-file-size').textContent = formatSize(file.size);

            const extension = file.name.split('.').pop().toUpperCase();

            document.getElementById('selected-file-type').textContent = extension;

            dropzoneContent.classList.add('d-none');
            selectedFileBox.classList.remove('d-none');

            submitButton.disabled = false;
        }

        function clearSelectedFile() {
            selectedFile = null;
            fileInput.value = '';

            dropzoneContent.classList.remove('d-none');
            selectedFileBox.classList.add('d-none');

            submitButton.disabled = true;
        }

        browseButton.addEventListener('click', function (event) {
            event.stopPropagation();
            fileInput.click();
        });

        dropzone.addEventListener('click', function (event) {
            if (event.target.closest('button')) return;

            if (!selectedFile) {
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files.length) {
                setSelectedFile(this.files[0]);
            }
        });

        removeFileButton.addEventListener('click', function (event) {
            event.stopPropagation();
            clearSelectedFile();
        });

        // Drag and drop
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();

                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();

                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            const files = event.dataTransfer?.files;

            if (files && files.length) {
                setSelectedFile(files[0]);
            }
        });

        // Konfirmasi sebelum upload
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!selectedFile) {
                showError('Silakan pilih file terlebih dahulu.');
                return;
            }

            if (!namaInput.value.trim()) {
                namaInput.focus();
                showError('Nama dokumen wajib diisi.');
                return;
            }

            document.getElementById('confirm-file-name').textContent = selectedFile.name;
            document.getElementById('confirm-file-size').textContent = formatSize(selectedFile.size);
            document.getElementById('confirm-file-title').textContent = namaInput.value.trim();

            modalConfirm.show();
        });

        async function uploadFile() {
            if (uploading || !selectedFile) return;

            uploading = true;
            uploadNowButton.disabled = true;
            submitButton.disabled = true;

            const oldButton = uploadNowButton.innerHTML;

            uploadNowButton.innerHTML = `
                <span class="spinner-border spinner-border-sm me-1"></span>
                Memproses PDF...
            `;

            const formData = new FormData();

            formData.append('file', selectedFile);
            formData.append('nama_tambahan', namaInput.value.trim());
            formData.append('_token', csrfToken);

            try {
                const response = await fetch(baseUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Upload gagal.');
                }

                modalConfirm.hide();

                form.reset();
                clearSelectedFile();

                showSuccess(data.message || 'Dokumen berhasil diunggah.');

                await loadFileList();

            } catch (error) {
                showError(error.message || 'Terjadi kesalahan saat upload.');
            } finally {
                uploading = false;
                uploadNowButton.disabled = false;
                uploadNowButton.innerHTML = oldButton;
                submitButton.disabled = !selectedFile;
            }
        }

        uploadNowButton.addEventListener('click', uploadFile);

        function renderEmpty(container, message) {
            container.innerHTML = `
                <div class="upload-empty-state">
                    <i class="ph-duotone ph-folder-open"></i>
                    <p>${escapeHtml(message)}</p>
                </div>
            `;
        }

        function previewDocument(file, isHistory = false) {
            if (!file.preview_url) return;

            const url = file.preview_url;

            if (isHistory) {
                document.getElementById('history-preview-title').textContent =
                    file.nama_tambahan || file.title || 'Dokumen';

                document.getElementById('history-preview-subtitle').textContent =
                    `Kunjungan: ${file.nomor} • ${formatDate(file.created_at)}`;

                document.getElementById('history-preview-frame').src = url;

                modalPreview.show();
                return;
            }

            currentPreviewUrl = url;

            previewTitle.textContent =
                `Preview: ${file.nama_tambahan || file.title || 'Dokumen'}`;

            previewPlaceholder.classList.add('d-none');
            previewFrame.classList.remove('d-none');
            previewFrame.src = url;

            openPreviewButton.disabled = false;
        }

        openPreviewButton.addEventListener('click', function () {
            if (currentPreviewUrl) {
                window.open(currentPreviewUrl, '_blank', 'noopener');
            }
        });

        function renderFileItem(file, isHistory = false) {
            const title = escapeHtml(file.nama_tambahan || file.title || 'Dokumen');
            const filename = escapeHtml(file.title || 'Dokumen.pdf');
            const user = escapeHtml(file.nama_user || 'Pengguna');
            const date = escapeHtml(formatDate(file.created_at));
            const room = escapeHtml(file.nama_ruangan || '');
            const isCurrent = Boolean(file.is_current);

            const badge = isHistory
                ? `<span class="upload-history-label ${isCurrent ? 'current' : ''}">
                    ${isCurrent ? 'Kunjungan Ini' : 'Kunjungan Sebelumnya'}
                   </span>`
                : '';

            return `
                <div class="upload-file-item">

                    <div class="upload-file-icon">
                        <i class="ph-duotone ph-file-pdf"></i>
                    </div>

                    <div class="upload-file-details">
                        <div class="upload-file-title" title="${title}">
                            ${title}
                        </div>

                        <div class="upload-file-meta">
                            ${filename}
                        </div>

                        <div class="upload-file-meta mt-1">
                            ${date} • ${user}
                        </div>

                        ${isHistory ? `
                            <div class="upload-file-meta mt-1">
                                RM ${escapeHtml(file.NORM || rm || '-')}
                                • Kunjungan ${escapeHtml(file.nomor)}
                                ${room ? `• ${room}` : ''}
                            </div>
                            <div class="mt-1">${badge}</div>
                        ` : ''}
                    </div>

                    <div class="upload-file-actions">
                        <button
                            type="button"
                            class="btn btn-sm btn-subtle-info text-info btn-preview-upload"
                            data-url="${escapeHtml(file.preview_url)}"
                            data-history="${isHistory ? '1' : '0'}"
                            data-id="${file.id}"
                            title="Preview"
                        >
                            <i class="ri-eye-line"></i>
                        </button>

                        ${!isHistory ? `
                            <button
                                type="button"
                                class="btn btn-sm btn-subtle-danger text-danger btn-delete-upload"
                                data-id="${file.id}"
                                title="Hapus"
                            >
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        ` : ''}
                    </div>

                </div>
            `;
        }

        function renderFiles(data) {
            const files = data.files || [];
            const history = data.history || [];

            document.getElementById('upload-count-current').textContent =
                data.count_current ?? files.length;

            document.getElementById('upload-count-history').textContent =
                data.count_history ?? history.length;

            document.getElementById('current-file-badge').textContent =
                `${data.count_current ?? files.length} File`;

            document.getElementById('history-file-badge').textContent =
                `${data.count_history ?? history.length} File`;

            // Badge di tab Upload File
            const tabBadge = document.getElementById('upload-tab-count');

            if (tabBadge) {
                tabBadge.textContent = data.count_current ?? files.length;
                tabBadge.classList.toggle('d-none', Number(data.count_current) === 0);
            }

            if (!files.length) {
                renderEmpty(fileList, 'Belum ada file pada kunjungan ini.');
            } else {
                fileList.innerHTML = files
                    .map(file => renderFileItem(file))
                    .join('');
            }

            if (!history.length) {
                renderEmpty(historyList, 'Belum ada riwayat dokumen.');
            } else {
                historyList.innerHTML = history
                    .map(file => renderFileItem(file, true))
                    .join('');
            }
        }

        async function loadFileList() {
            fileList.classList.add('upload-loading');
            historyList.classList.add('upload-loading');

            try {
                const response = await fetch(`${baseUrl}/list`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal mengambil daftar file.');
                }

                window._uploadCurrent = data.files || [];
                window._uploadHistory = data.history || [];
                renderFiles(data);

            } catch (error) {
                showError(error.message);
            } finally {
                fileList.classList.remove('upload-loading');
                historyList.classList.remove('upload-loading');
            }
        }

        // Event delegation untuk preview dan hapus
        document.addEventListener('click', async function (event) {
            const previewButton = event.target.closest('.btn-preview-upload');

            if (previewButton) {
                const id = previewButton.dataset.id;
                const isHistory = previewButton.dataset.history === '1';

                const file = isHistory
                    ? (window._uploadHistory || []).find(item => String(item.id) === String(id))
                    : (window._uploadCurrent || []).find(item => String(item.id) === String(id));

                if (file) {
                    previewDocument(file, isHistory);
                } else {
                    const url = previewButton.dataset.url;

                    if (isHistory) {
                        document.getElementById('history-preview-frame').src = url;
                        modalPreview.show();
                    } else {
                        currentPreviewUrl = url;
                        previewFrame.src = url;
                        previewPlaceholder.classList.add('d-none');
                        previewFrame.classList.remove('d-none');
                        openPreviewButton.disabled = false;
                    }
                }

                return;
            }

            const deleteButton = event.target.closest('.btn-delete-upload');

            if (!deleteButton) return;

            const id = deleteButton.dataset.id;

            let confirmed = true;

            if (typeof Swal !== 'undefined') {
                const result = await Swal.fire({
                    icon: 'warning',
                    title: 'Hapus Dokumen?',
                    text: 'Dokumen ini akan dihapus dari daftar file kunjungan.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545'
                });

                confirmed = result.isConfirmed;
            } else {
                confirmed = confirm('Yakin ingin menghapus dokumen ini?');
            }

            if (!confirmed) return;

            deleteButton.disabled = true;

            try {
                const response = await fetch(`${baseUrl}/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Gagal menghapus file.');
                }

                showSuccess(data.message || 'File berhasil dihapus.');

                // Jika file yang dihapus sedang dipreview, kosongkan preview
                if (currentPreviewUrl) {
                    const previewUrl = currentPreviewUrl;

                    if (previewUrl.includes(`/${id}/preview`)) {
                        previewFrame.src = 'about:blank';
                        previewFrame.classList.add('d-none');
                        previewPlaceholder.classList.remove('d-none');
                        openPreviewButton.disabled = true;
                        previewTitle.textContent = 'Pilih dokumen untuk melihat preview.';
                        currentPreviewUrl = null;
                    }
                }

                await loadFileList();

            } catch (error) {
                showError(error.message);
            } finally {
                deleteButton.disabled = false;
            }
        });

        // Simpan data untuk kebutuhan preview
        const originalRenderFiles = renderFiles;

        // Override render untuk menyimpan data
        const renderFilesWithCache = function (data) {
            window._uploadCurrent = data.files || [];
            window._uploadHistory = data.history || [];
            originalRenderFiles(data);
        };

        // Initial load
        loadFileList();
    }

    // Mendukung halaman yang sudah selesai dimuat dan tab EMR
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEMRUpload);
    } else {
        initEMRUpload();
    }

    // Jika halaman EMR menggunakan tab dan komponen dirender ulang,
    // fungsi ini dapat dipanggil kembali tanpa inisialisasi ganda.
    window.initEMRUpload = initEMRUpload;

})();

<div class="form-group">
    <h6>Prosedur / Tindakan ICD-9-CM</h6>

    <div class="d-flex align-items-center gap-2 mb-2">
        <div class="flex-grow-1">
            <textarea
                class="form-control"
                name="prosedur_detail"
                id="prosedur_detail"
                placeholder="Masukkan tindakan / prosedur"
                rows="1"
            ></textarea>
        </div>

        <div class="flex-shrink-0">
            <div class="btn-group">
                <button
                    type="button"
                    class="btn btn-success"
                    id="btnTambahProsedur"
                    onclick="tambahProsedur()"
                    title="Tambah tindakan"
                >
                    <i class="ri-add-box-line"></i>
                </button>
                <button
                    type="button"
                    class="btn btn-subtle-warning"
                    id="btnRefreshProsedur"
                    onclick="getProsedur()"
                    title="Muat ulang"
                >
                    <i class="ri-refresh-line"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-1">
            <thead>
                <tr>
                    <th style="width: 1%;">No</th>
                    <th>Tindakan / Prosedur</th>
                    <th style="width: 25%;">Kode ICD-9-CM</th>
                    <th class="text-center" style="width: 1%;">Aksi</th>
                </tr>
            </thead>
            <tbody id="tblProsedurBody">
                <tr>
                    <td colspan="4" class="text-center">Tidak ada data</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function getProsedur() {
        const $button = $('#btnRefreshProsedur');
        const kunjungan = window.EMRData?.kunjungan;

        if (!kunjungan) {
            console.error('Nomor kunjungan tidak ditemukan.');
            return;
        }

        $.ajax({
            url: `/api/v2/emr/pengkajian/prosedur/${encodeURIComponent(kunjungan)}`,
            type: 'GET',

            beforeSend: function () {
                $button
                    .prop('disabled', true)
                    .html('<i class="ri-refresh-line ri-spin"></i>');

                $('#tblProsedurBody').html(`
                    <tr>
                        <td colspan="4" class="text-center">
                            <i class="ri-refresh-line ri-spin me-1"></i>
                            Memproses data...
                        </td>
                    </tr>
                `);
            },

            success: function (res) {
                let html = '';

                if (Array.isArray(res) && res.length > 0) {
                    $.each(res, function (i, item) {
                        const kode = item.KODE_TINDAKAN || '-';
                        const namaKode = item.NAMA_TINDAKAN
                            ? ` - ${item.NAMA_TINDAKAN}`
                            : '';

                        html += `
                            <tr>
                                <td>${i + 1}</td>
                                <td>${escapeHtml(item.TINDAKAN || '-')}</td>
                                <td>${escapeHtml(kode + namaKode)}</td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn btn-subtle-danger waves-effect waves-light btn-icon btn-sm"
                                        onclick="hapusProsedur(${Number(item.ID)})"
                                        title="Hapus tindakan"
                                    >
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    html = `
                        <tr>
                            <td colspan="4" class="text-center">Tidak ada data</td>
                        </tr>
                    `;
                }

                $('#tblProsedurBody').html(html);
            },

            error: function (xhr) {
                const message =
                    xhr.responseJSON?.message || 'Gagal mengambil data prosedur.';

                $('#tblProsedurBody').html(`
                    <tr>
                        <td colspan="4" class="text-center text-danger">
                            ${escapeHtml(message)}
                        </td>
                    </tr>
                `);

                console.error('Gagal mengambil prosedur:', xhr.responseJSON || xhr.responseText);
            },

            complete: function () {
                $button
                    .prop('disabled', false)
                    .html('<i class="ri-refresh-line"></i>');
            }
        });
    }

    function tambahProsedur() {
        const $button = $('#btnTambahProsedur');
        const kunjungan = window.EMRData?.kunjungan;
        const tindakan = $('#prosedur_detail').val().trim();

        if (!kunjungan) {
            iziToast.error({
                title: 'Gagal',
                message: 'Nomor kunjungan tidak ditemukan.',
                position: 'topRight'
            });
            return;
        }

        if (!tindakan) {
            iziToast.warning({
                title: 'Perhatian',
                message: 'Tindakan / prosedur wajib diisi.',
                position: 'topRight'
            });
            $('#prosedur_detail').trigger('focus');
            return;
        }

        $.ajax({
            url: `/api/v2/emr/pengkajian/prosedur/${encodeURIComponent(kunjungan)}/simpan`,
            type: 'POST',
            data: { tindakan: tindakan },

            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },

            beforeSend: function () {
                $button
                    .prop('disabled', true)
                    .html('<i class="ri-refresh-line ri-spin"></i>');
            },

            success: function (res) {
                iziToast.success({
                    title: 'Proses Berhasil!',
                    message: res.message || 'Data tindakan berhasil disimpan.',
                    position: 'topRight'
                });

                $('#prosedur_detail').val('');
                getProsedur();
            },

            error: function (xhr) {
                let message = 'Data tindakan gagal disimpan.';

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
                $button
                    .prop('disabled', false)
                    .html('<i class="ri-add-box-line"></i>');
            }
        });
    }

    function hapusProsedur(id) {
        const kunjungan = window.EMRData?.kunjungan;

        if (!kunjungan) {
            iziToast.error({
                title: 'Gagal',
                message: 'Nomor kunjungan tidak ditemukan.',
                position: 'topRight'
            });
            return;
        }

        $.ajax({
            url: `/api/v2/emr/pengkajian/prosedur/${encodeURIComponent(kunjungan)}/hapus/${id}`,
            type: 'DELETE',

            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },

            success: function (res) {
                iziToast.success({
                    title: 'Proses Berhasil!',
                    message: res.message || 'Data tindakan berhasil dihapus.',
                    position: 'topRight'
                });

                getProsedur();
            },

            error: function (xhr) {
                const message =
                    xhr.responseJSON?.message || 'Data tindakan gagal dihapus.';

                iziToast.error({
                    title: 'Proses Hapus Gagal!',
                    message: message,
                    position: 'topRight'
                });
            }
        });
    }

    $(document).ready(function () {
        getProsedur();
    });
</script>

<?php

namespace App\Livewire\Monitoring;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

class ResumeRawatInap extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $statusFilter = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public int $perPage = 15;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'tanggalMulai' => ['except' => ''],
        'tanggalSelesai' => ['except' => ''],
        'perPage' => ['except' => 15],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingTanggalMulai()
    {
        $this->resetPage();
    }

    public function updatingTanggalSelesai()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    /**
     * =========================================================
     * BASE QUERY
     * =========================================================
     */
    private function baseQuery()
    {
        return DB::table('simrspku_klaim.resume_rawat_inap as rr')

            ->leftJoin(
                'pendaftaran.kunjungan as pk',
                'pk.NOMOR',
                '=',
                'rr.kunjungan'
            )

            ->leftJoin(
                'pendaftaran.pendaftaran as pp',
                'pp.NOMOR',
                '=',
                'pk.NOPEN'
            )

            ->leftJoin(
                'master.pasien as ps',
                'ps.NORM',
                '=',
                'pp.NORM'
            )

            ->leftJoin(
                'master.ruangan as ru',
                'ru.ID',
                '=',
                'pk.RUANGAN'
            )

            ->leftJoin(
                'master.dokter as dr',
                'dr.ID',
                '=',
                'pk.DPJP'
            )

            ->leftJoin(
                'aplikasi.pengguna as pembuat',
                'pembuat.ID',
                '=',
                'rr.oleh'
            )

            ->leftJoin(
                'aplikasi.pengguna as penghapus',
                'penghapus.ID',
                '=',
                'rr.hapus_oleh'
            )

            ->leftJoin(
                'aplikasi.pengguna as pembatal',
                'pembatal.ID',
                '=',
                'rr.batal_final_oleh'
            )

            ->select([
                'rr.id as ID',
                'rr.kunjungan as KUNJUNGAN',

                'rr.indikasi as INDIKASI',
                'rr.diagnosa_utama as DIAGNOSA_UTAMA',
                'rr.diagnosa_sekunder as DIAGNOSA_SEKUNDER',
                'rr.terapi as TERAPI',

                'rr.final as FINAL',
                'rr.status as STATUS',

                'rr.tgl_dibuat as TGL_DIBUAT',
                'rr.tgl_difinal as TGL_DIFINAL',
                'rr.tgl_dihapus as TGL_DIHAPUS',
                'rr.tgl_batal_final as TGL_BATAL_FINAL',

                'rr.alasan_hapus as ALASAN_HAPUS',
                'rr.alasan_batal_final as ALASAN_BATAL_FINAL',

                'rr.oleh as USER_PEMBUAT',
                'rr.hapus_oleh as USER_PENGHAPUS',
                'rr.batal_final_oleh as USER_PEMBATAL',

                'pk.MASUK',
                'pk.KELUAR',
                'pk.RUANGAN',
                'pk.DPJP',

                'pp.NORM',
                'pp.TANGGAL as TANGGAL_PENDAFTARAN',

                'ps.TANGGAL_LAHIR',

                'ru.DESKRIPSI as NAMARUANGAN',

                'dr.NIP as NIP_DPJP',

                DB::raw('master.getNamaLengkap(ps.NORM) as NAMAPASIEN'),

                DB::raw(
                    'master.getNamaLengkapPegawai(dr.NIP) as NAMADPJP'
                ),

                DB::raw(
                    'master.getNamaLengkapPegawai(pembuat.NIP) as NAMA_PEMBUAT'
                ),

                DB::raw(
                    'master.getNamaLengkapPegawai(penghapus.NIP) as NAMA_PENGHAPUS'
                ),

                DB::raw(
                    'master.getNamaLengkapPegawai(pembatal.NIP) as NAMA_PEMBATAL'
                ),
            ]);
    }

    /**
     * =========================================================
     * FILTER QUERY
     * =========================================================
     */
    private function filteredQuery()
    {
        $query = $this->baseQuery();

        if (trim($this->search) !== '') {
            $keyword = '%' . trim($this->search) . '%';

            $query->where(function ($q) use ($keyword) {
                $q->where('rr.kunjungan', 'like', $keyword)
                    ->orWhere('pp.NORM', 'like', $keyword)
                    ->orWhere('rr.diagnosa_utama', 'like', $keyword)
                    ->orWhere('rr.diagnosa_sekunder', 'like', $keyword)
                    ->orWhere('ru.DESKRIPSI', 'like', $keyword)
                    ->orWhere('dr.NIP', 'like', $keyword)
                    ->orWhereRaw(
                        'master.getNamaLengkap(ps.NORM) LIKE ?',
                        [$keyword]
                    )
                    ->orWhereRaw(
                        'master.getNamaLengkapPegawai(dr.NIP) LIKE ?',
                        [$keyword]
                    );
            });
        }

        switch ($this->statusFilter) {
            case 'final':
                $query->where('rr.status', 1)
                    ->where('rr.final', 1);
                break;

            case 'proses':
                $query->where('rr.status', 1)
                    ->where('rr.final', 0)
                    ->whereNull('rr.tgl_batal_final');
                break;

            case 'batal_final':
                $query->where('rr.status', 1)
                    ->where('rr.final', 0)
                    ->whereNotNull('rr.tgl_batal_final');
                break;

            case 'hapus':
                $query->where('rr.status', 0);
                break;

            case 'aktif':
                $query->where('rr.status', 1);
                break;
        }

        if ($this->tanggalMulai !== '') {
            $query->whereDate(
                'rr.tgl_dibuat',
                '>=',
                $this->tanggalMulai
            );
        }

        if ($this->tanggalSelesai !== '') {
            $query->whereDate(
                'rr.tgl_dibuat',
                '<=',
                $this->tanggalSelesai
            );
        }

        return $query;
    }

    /**
     * =========================================================
     * SUMMARY
     * =========================================================
     */
    private function getSummary()
    {
        $summary = $this->baseQuery()
            ->reorder()
            ->selectRaw("
                COUNT(*) as total,

                SUM(CASE
                    WHEN rr.status = 1 AND rr.final = 1
                    THEN 1 ELSE 0
                END) as final,

                SUM(CASE
                    WHEN rr.status = 1
                        AND rr.final = 0
                        AND rr.tgl_batal_final IS NULL
                    THEN 1 ELSE 0
                END) as proses,

                SUM(CASE
                    WHEN rr.status = 1
                        AND rr.final = 0
                        AND rr.tgl_batal_final IS NOT NULL
                    THEN 1 ELSE 0
                END) as batal_final,

                SUM(CASE
                    WHEN rr.status = 0
                    THEN 1 ELSE 0
                END) as hapus,

                SUM(CASE
                    WHEN rr.status = 1
                    THEN 1 ELSE 0
                END) as aktif
            ")
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'final' => (int) ($summary->final ?? 0),
            'proses' => (int) ($summary->proses ?? 0),
            'batal_final' => (int) ($summary->batal_final ?? 0),
            'hapus' => (int) ($summary->hapus ?? 0),
            'aktif' => (int) ($summary->aktif ?? 0),
        ];
    }

    /**
     * =========================================================
     * RESET FILTER
     * =========================================================
     */
    public function resetFilter()
    {
        $this->reset([
            'search',
            'statusFilter',
            'tanggalMulai',
            'tanggalSelesai',
        ]);

        $this->perPage = 15;

        $this->resetPage();
    }

    /**
     * =========================================================
     * RENDER
     * =========================================================
     */
    public function render()
    {
        $data = $this->filteredQuery()
            ->orderByDesc('rr.tgl_dibuat')
            ->orderByDesc('rr.id')
            ->paginate($this->perPage);

        $data->getCollection()->transform(function ($row) {

            if ((int) $row->STATUS === 0) {
                $row->STATUS_LABEL = 'DIHAPUS';
                $row->STATUS_CLASS = 'danger';
                $row->STATUS_KEY = 'hapus';
            } elseif ((int) $row->FINAL === 1) {
                $row->STATUS_LABEL = 'SUDAH FINAL';
                $row->STATUS_CLASS = 'success';
                $row->STATUS_KEY = 'final';
            } elseif (!empty($row->TGL_BATAL_FINAL)) {
                $row->STATUS_LABEL = 'BATAL FINAL';
                $row->STATUS_CLASS = 'warning';
                $row->STATUS_KEY = 'batal_final';
            } else {
                $row->STATUS_LABEL = 'BELUM FINAL';
                $row->STATUS_CLASS = 'info';
                $row->STATUS_KEY = 'proses';
            }

            $row->STATUS_KUNJUNGAN = $row->KELUAR
                ? 'Selesai'
                : 'Sedang Dirawat';

            $row->DURASI_RAWAT = '-';

            if ($row->MASUK && $row->KELUAR) {
                try {
                    $masuk = \Carbon\Carbon::parse($row->MASUK);
                    $keluar = \Carbon\Carbon::parse($row->KELUAR);

                    $row->DURASI_RAWAT = max(
                        0,
                        $masuk->diffInDays($keluar)
                    ) . ' hari';
                } catch (\Throwable $e) {
                    $row->DURASI_RAWAT = '-';
                }
            }

            return $row;
        });

        return view(
            'pages.v3.monitoring.resumeranap.index',
            [
                'data' => $data,
                'summary' => $this->getSummary(),
            ]
        )->layout('layouts.v3.app');
    }
}

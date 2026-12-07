<?php

namespace App\Livewire\Monitoring;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

class PengkajianAwal extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $statusFilter = '';
    public string $subFilter = '';
    public string $formFilter = '';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';
    public int $perPage = 15;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'subFilter' => ['except' => ''],
        'formFilter' => ['except' => ''],
        'tanggalMulai' => ['except' => ''],
        'tanggalSelesai' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSubFilter(): void
    {
        $this->resetPage();
    }

    public function updatingFormFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTanggalMulai(): void
    {
        $this->resetPage();
    }

    public function updatingTanggalSelesai(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    private function baseQuery()
    {
        $query = DB::table('simrspku_pengkajian.finalisasi as fin')
            ->join('pendaftaran.kunjungan as pk', 'pk.NOMOR', '=', 'fin.KUNJUNGAN')
            ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->leftJoin('master.pasien as ps', 'ps.NORM', '=', 'pp.NORM')
            ->leftJoin('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
            ->leftJoin('master.dokter as dr', 'dr.ID', '=', 'pk.DPJP')
            ->leftJoin('aplikasi.pengguna as usr', 'usr.ID', '=', 'fin.USER_CREATED')
            ->leftJoin('aplikasi.pengguna as usr_upd', 'usr_upd.ID', '=', 'fin.USER_UPDATED')
            ->select([
                'fin.ID',
                'fin.KUNJUNGAN',
                'fin.FORM',
                'fin.SUB',
                'fin.PATH',
                'fin.TGL_FORM',
                'fin.CREATED',
                'fin.UPDATED',
                'fin.USER_CREATED',
                'fin.USER_UPDATED',
                'fin.REASON',
                'fin.STATUS',
                'pk.NOPEN',
                'pk.MASUK',
                'pk.KELUAR',
                'pk.RUANGAN',
                'pk.DPJP',
                'pp.NORM',
                'pp.TANGGAL',
                'ru.DESKRIPSI as NAMARUANGAN',
                'dr.NIP as NIP_DPJP',
                DB::raw('master.getNamaLengkap(ps.NORM) as NAMAPASIEN'),
                DB::raw('master.getNamaLengkapPegawai(dr.NIP) as NAMADPJP'),
                DB::raw('master.getNamaLengkapPegawai(usr.NIP) as NAMA_PETUGAS_FINALISASI'),
                DB::raw('master.getNamaLengkapPegawai(usr_upd.NIP) as NAMA_PETUGAS_UPDATE'),
            ]);

        if ($this->search !== '') {
            $keyword = trim($this->search);

            $query->where(function ($q) use ($keyword) {
                $q->where('fin.KUNJUNGAN', 'like', "%{$keyword}%")
                    ->orWhere('pp.NORM', 'like', "%{$keyword}%")
                    ->orWhere('fin.FORM', 'like', "%{$keyword}%")
                    ->orWhere('fin.SUB', 'like', "%{$keyword}%")
                    ->orWhere('ru.DESKRIPSI', 'like', "%{$keyword}%")
                    ->orWhereRaw('master.getNamaLengkap(ps.NORM) LIKE ?', ["%{$keyword}%"])
                    ->orWhereRaw('master.getNamaLengkapPegawai(dr.NIP) LIKE ?', ["%{$keyword}%"]);
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('fin.STATUS', (int) $this->statusFilter);
        }

        if ($this->subFilter !== '') {
            $query->where('fin.SUB', $this->subFilter);
        }

        if ($this->formFilter !== '') {
            $query->where('fin.FORM', $this->formFilter);
        }

        if ($this->tanggalMulai !== '') {
            $query->whereDate('fin.TGL_FORM', '>=', $this->tanggalMulai);
        }

        if ($this->tanggalSelesai !== '') {
            $query->whereDate('fin.TGL_FORM', '<=', $this->tanggalSelesai);
        }

        return $query;
    }

    private function getFormKey(string $form, string $sub): ?string
    {
        $map = [
            'pengkajian-radar' => 'gd',
            'pengkajian-rajal-dewasa' => 'rjd',
            'pengkajian-rajal-anak' => 'rja',
            'pengkajian-rajal-neonatus' => 'rjn',
            'pengkajian-rajal-psikiatri' => 'rjj',
            'pengkajian-rajal-geriatri' => 'rjg',
            'pengkajian-rajal-obsgyn' => 'rjo',
            'pengkajian-ranap-dewasa' => 'rid',
            'pengkajian-ranap-anak' => 'ria',
            'pengkajian-ranap-neonatus' => 'rin',
            'pengkajian-ranap-obsgyn' => 'rio',
        ];

        $prefix = $map[$form] ?? null;

        if (!$prefix || !in_array($sub, ['DOKTER', 'PERAWAT'], true)) {
            return null;
        }

        return $prefix . '_' . strtolower($sub);
    }

    private function getFormLabel(string $form): string
    {
        return [
            'pengkajian-radar' => 'Rawat Darurat',
            'pengkajian-rajal-dewasa' => 'Rawat Jalan Dewasa',
            'pengkajian-rajal-anak' => 'Rawat Jalan Anak',
            'pengkajian-rajal-neonatus' => 'Rawat Jalan Neonatus',
            'pengkajian-rajal-psikiatri' => 'Rawat Jalan Psikiatri',
            'pengkajian-rajal-geriatri' => 'Rawat Jalan Geriatri',
            'pengkajian-rajal-obsgyn' => 'Rawat Jalan Obsgyn',
            'pengkajian-ranap-dewasa' => 'Rawat Inap Dewasa',
            'pengkajian-ranap-anak' => 'Rawat Inap Anak',
            'pengkajian-ranap-neonatus' => 'Rawat Inap Neonatus',
            'pengkajian-ranap-obsgyn' => 'Rawat Inap Obsgyn',
        ][$form] ?? $form;
    }

    public function resetFilter(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'subFilter',
            'formFilter',
            'tanggalMulai',
            'tanggalSelesai',
        ]);

        $this->resetPage();
    }

    public function render()
    {
        $summaryQuery = $this->baseQuery();

        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'final' => (clone $summaryQuery)->where('fin.STATUS', 2)->count(),
            'proses' => (clone $summaryQuery)->where('fin.STATUS', 1)->count(),
            'hapus' => (clone $summaryQuery)->where('fin.STATUS', 0)->count(),
            'dokter' => (clone $summaryQuery)->where('fin.SUB', 'DOKTER')->count(),
            'perawat' => (clone $summaryQuery)->where('fin.SUB', 'PERAWAT')->count(),
        ];

        $data = $this->baseQuery()
            ->orderByDesc('fin.TGL_FORM')
            ->orderByDesc('fin.ID')
            ->paginate($this->perPage);

        foreach ($data as $row) {
            $row->FORM_LABEL = $this->getFormLabel($row->FORM);
            $row->FORM_KEY = $this->getFormKey($row->FORM, $row->SUB);

            $row->STATUS_LABEL = match ((int) $row->STATUS) {
                0 => 'Terhapus',
                1 => 'Sedang Dikerjakan / Batal Final',
                2 => 'Final',
                default => 'Tidak Diketahui',
            };

            $row->STATUS_CLASS = match ((int) $row->STATUS) {
                0 => 'danger',
                1 => 'warning',
                2 => 'success',
                default => 'secondary',
            };

            $row->STATUS_KUNJUNGAN = $row->KELUAR
                ? 'Selesai'
                : 'Sedang Dilayani';
        }

        return view('pages.v3.monitoring.pengkajianawal.index', [
            'data' => $data,
            'summary' => $summary,
            'formOptions' => [
                'pengkajian-radar' => 'Rawat Darurat',
                'pengkajian-rajal-dewasa' => 'Rawat Jalan Dewasa',
                'pengkajian-rajal-anak' => 'Rawat Jalan Anak',
                'pengkajian-rajal-neonatus' => 'Rawat Jalan Neonatus',
                'pengkajian-rajal-psikiatri' => 'Rawat Jalan Psikiatri',
                'pengkajian-rajal-geriatri' => 'Rawat Jalan Geriatri',
                'pengkajian-rajal-obsgyn' => 'Rawat Jalan Obsgyn',
                'pengkajian-ranap-dewasa' => 'Rawat Inap Dewasa',
                'pengkajian-ranap-anak' => 'Rawat Inap Anak',
                'pengkajian-ranap-neonatus' => 'Rawat Inap Neonatus',
                'pengkajian-ranap-obsgyn' => 'Rawat Inap Obsgyn',
            ],
        ])->layout('layouts.v3.app');
    }
}

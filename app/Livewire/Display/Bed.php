<?php

namespace App\Livewire\Display;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class Bed extends Component
{
    public string $jenis = 'bkelas';

    public array $bangsal = [];

    public array $total = [
        'kosong' => 0,
        'terpesan' => 0,
        'terisi' => 0,
        'total_bed' => 0,
    ];

    public string $lastUpdated = '';

    public bool $loading = true;

    public function mount()
    {
        $this->refreshData();
    }

    public function updatedJenis()
    {
        $this->refreshData();
    }

    public function refreshData()
    {
        $this->loading = true;

        $bangsalList = DB::table('master.ruangan')
            ->where('JENIS', 5)
            ->where('JENIS_KUNJUNGAN', 3)
            ->where('STATUS', 1)
            ->orderBy('DESKRIPSI')
            ->get();

        $dataBangsal = [];

        foreach ($bangsalList as $b) {

            if ($this->jenis === 'bkelas') {

                $kelasData = DB::table('master.ruang_kamar as rk')
                    ->join(
                        'master.ruang_kamar_tidur as rkt',
                        'rkt.RUANG_KAMAR',
                        '=',
                        'rk.ID'
                    )
                    ->select(
                        'rk.KELAS',
                        DB::raw('COUNT(rkt.ID) as total_bed'),
                        DB::raw('SUM(CASE WHEN rkt.STATUS = 1 THEN 1 ELSE 0 END) as kosong'),
                        DB::raw('SUM(CASE WHEN rkt.STATUS = 2 THEN 1 ELSE 0 END) as terpesan'),
                        DB::raw('SUM(CASE WHEN rkt.STATUS = 3 THEN 1 ELSE 0 END) as terisi')
                    )
                    ->where('rk.RUANGAN', $b->ID)
                    ->whereIn('rkt.STATUS', [1, 2, 3])
                    ->groupBy('rk.KELAS')
                    ->get();

                foreach ($kelasData as $k) {
                    $ref = DB::table('master.referensi')
                        ->where('JENIS', 19)
                        ->where('ID', $k->KELAS)
                        ->first();

                    $k->nama_kelas = $ref?->DESKRIPSI ?? '-';
                }

                if ($kelasData->isNotEmpty()) {
                    $dataBangsal[] = [
                        'bangsal' => $b->DESKRIPSI,
                        'kelas' => $kelasData->toArray(),
                    ];
                }
            }

            elseif ($this->jenis === 'bruangan') {

                $kamarList = DB::table('master.ruang_kamar')
                    ->where('RUANGAN', $b->ID)
                    ->select('ID', 'KAMAR as nama_kamar', 'KELAS')
                    ->whereIn('STATUS', [1, 2, 3])
                    ->orderBy('KAMAR')
                    ->get();

                $kelasGrouped = [];

                foreach ($kamarList as $kam) {

                    $tt = DB::table('master.ruang_kamar_tidur')
                        ->where('RUANG_KAMAR', $kam->ID)
                        ->selectRaw('
                            SUM(CASE WHEN STATUS = 1 THEN 1 ELSE 0 END) as kosong,
                            SUM(CASE WHEN STATUS = 2 THEN 1 ELSE 0 END) as terpesan,
                            SUM(CASE WHEN STATUS = 3 THEN 1 ELSE 0 END) as terisi,
                            COUNT(*) as total_bed
                        ')
                        ->first();

                    $kelasGrouped[$kam->KELAS]['kamar'][] = [
                        'nama_kamar' => $kam->nama_kamar,
                        'kosong' => (int) ($tt->kosong ?? 0),
                        'terpesan' => (int) ($tt->terpesan ?? 0),
                        'terisi' => (int) ($tt->terisi ?? 0),
                        'total_bed' => (int) ($tt->total_bed ?? 0),
                    ];
                }

                foreach ($kelasGrouped as $kelasId => &$kelas) {

                    $ref = DB::table('master.referensi')
                        ->where('JENIS', 19)
                        ->where('ID', $kelasId)
                        ->first();

                    $kelas['nama_kelas'] = $ref?->DESKRIPSI ?? '-';

                    $kelas['total_bed'] = collect($kelas['kamar'])
                        ->sum('total_bed');

                    $kelas['kosong'] = collect($kelas['kamar'])
                        ->sum('kosong');

                    $kelas['terpesan'] = collect($kelas['kamar'])
                        ->sum('terpesan');

                    $kelas['terisi'] = collect($kelas['kamar'])
                        ->sum('terisi');
                }

                unset($kelas);

                if (!empty($kelasGrouped)) {
                    $dataBangsal[] = [
                        'bangsal' => $b->DESKRIPSI,
                        'kelas' => $kelasGrouped,
                        'total_kamar' => $kamarList->count(),
                    ];
                }
            }
        }

        $total = DB::table('master.ruang_kamar_tidur')
            ->selectRaw('
                SUM(CASE WHEN STATUS = 1 THEN 1 ELSE 0 END) as kosong,
                SUM(CASE WHEN STATUS = 2 THEN 1 ELSE 0 END) as terpesan,
                SUM(CASE WHEN STATUS = 3 THEN 1 ELSE 0 END) as terisi,
                SUM(CASE WHEN STATUS <> 0 THEN 1 ELSE 0 END) as total_bed
            ')
            ->first();

        $this->bangsal = $dataBangsal;

        $this->total = [
            'kosong' => (int) ($total->kosong ?? 0),
            'terpesan' => (int) ($total->terpesan ?? 0),
            'terisi' => (int) ($total->terisi ?? 0),
            'total_bed' => (int) ($total->total_bed ?? 0),
        ];

        $this->lastUpdated = now()
            ->translatedFormat('l, d F Y - H:i:s');

        $this->loading = false;

        $this->dispatch('bed-display-updated');
    }

    public function render()
    {
        return view('pages.v3.display.bed')
            ->layout('layouts.v3.app');
    }
}

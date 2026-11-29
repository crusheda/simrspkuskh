<?php

namespace App\Livewire\Display;

use Livewire\Component;
use Illuminate\Support\Facades\DB;

class AntrianPoli extends Component
{
    public array $list = [
        'poli' => [],
        'dokter' => [],
        'mapDokterPoli' => [],
    ];

    public function mount(): void
    {
        $this->loadData();
    }

    protected function loadData(): void
    {
        // ==============================================
        // DATA POLIKLINIK
        // ==============================================
        $poli = DB::table('master.ruangan AS ru')
            ->select(
                'ru.ID AS IDRUANGAN',
                'ru.DESKRIPSI AS NAMARUANGAN'
            )
            ->where(function ($query) {
                $query->where('ru.ID', 'LIKE', '1020101%')
                    ->orWhere('ru.ID', 'LIKE', '1020702%');
            })
            ->where('ru.JENIS', 5)
            ->where('ru.STATUS', 1)
            ->get();

        // ==============================================
        // DATA DOKTER / DPJP
        // ==============================================
        $dokter = DB::table('penjamin_rs.dpjp as dpjp')
            ->leftJoin(
                'master.dokter as md',
                'md.ID',
                '=',
                'dpjp.DPJP_RS'
            )
            ->leftJoin(
                'aplikasi.pengguna as pe',
                'pe.NIP',
                '=',
                'md.NIP'
            )
            ->select(
                'dpjp.DPJP_RS as ID_DPJP_SIMRS',
                'dpjp.DPJP_PENJAMIN as ID_DPJP_BPJS',
                DB::raw(
                    'master.getNamaLengkapPegawai(md.NIP) AS NAMADOKTER'
                )
            )
            ->where('dpjp.STATUS', 1)
            ->get();

        // ==============================================
        // MAPPING DOKTER - POLIKLINIK
        // ==============================================
        $mapDokterPoli = DB::table('master.dokter_ruangan')
            ->select(
                'DOKTER',
                'RUANGAN'
            )
            ->where('STATUS', 1)
            ->get();

        // ==============================================
        // DATA UNTUK BLADE DAN JAVASCRIPT
        // ==============================================
        $this->list = [
            'poli' => $poli,
            'dokter' => $dokter,
            'mapDokterPoli' => $mapDokterPoli,
        ];
    }

    public function render()
    {
        return view('pages.v3.display.antrian_poli')
            ->layout('layouts.v3.app', [
                'title' => 'Display Antrian Poliklinik',
            ]);
    }
}

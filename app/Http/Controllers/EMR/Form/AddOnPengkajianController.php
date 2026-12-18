<?php

namespace App\Http\Controllers\EMR\Form;

use App\Http\Controllers\Controller;
use App\Helpers\EarlyWarningScoreHelper; // PENENTUAN SKORING EWSS / PEWSS TANDAVITAL
use App\Traits\FieldEmpty;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Auth, Storage;

class AddOnPengkajianController extends Controller
{
    use FieldEmpty;

    // Helper untuk mengambil 1 data berdasarkan kunjungan
    private function getData($KUNJUNGAN, $table, $columns = ['*'])
    {
        return DB::table($table)
            ->select($columns)
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            ->orderByDesc('ID')
            ->first();
    }

    // ======================================================================================================================= FUNCTION STARTED !!!!
    public function cariPPK(Request $request)
    {
        $keyword = trim($request->get('q', ''));

        $keywordIsId = ctype_digit($keyword);

        // Minimal 2 karakter untuk pencarian teks.
        // Pencarian berdasarkan ID tetap diperbolehkan.
        if (mb_strlen($keyword) < 2 && !$keywordIsId) {
            return response()->json([]);
        }

        $ppk = DB::table('master.ppk as p')
            ->leftJoin('master.referensi as r', function ($join) {
                $join->on('r.ID', '=', 'p.JENIS')
                    ->where('r.JENIS', 11)
                    ->where('r.STATUS', 1);
            })
            ->select(
                'p.ID',
                'r.DESKRIPSI as JENIS',
                'p.NAMA',
                'p.ALAMAT',
                'p.DESWILAYAH as WILAYAH'
            )
            ->where('p.STATUS', 1)
            ->where(function ($query) use ($keyword, $keywordIsId) {

                $query->where('p.NAMA', 'LIKE', "%{$keyword}%")
                    ->orWhere('p.ALAMAT', 'LIKE', "%{$keyword}%")
                    ->orWhere('p.DESWILAYAH', 'LIKE', "%{$keyword}%");

                // Pencarian berdasarkan ID PPK
                if ($keywordIsId) {
                    $query->orWhere('p.ID', (int) $keyword);
                }

            })
            ->orderBy('p.NAMA')
            ->limit(15)
            ->get()
            ->map(function ($item) {
                return [
                    'id'      => $item->ID,
                    'jenis'   => $item->JENIS,
                    'nama'    => $item->NAMA,
                    'alamat'  => $item->ALAMAT,
                    'wilayah' => $item->WILAYAH,
                ];
            });

        return response()->json($ppk);
    }

    public function cariObat(Request $request)
    {
        $keyword = trim($request->get('q', ''));

        if (mb_strlen($keyword) < 2) {
            return response()->json([]);
        }

        $obat = DB::table('inventory.barang as ib')
            ->leftJoin('inventory.satuan as is', 'ib.SATUAN', '=', 'is.ID')
            ->leftJoin('inventory.kategori as ik', 'ib.KATEGORI', '=', 'ik.ID')
            ->select('ib.ID', 'ib.NAMA', 'ib.STOK', 'is.NAMA as SATUAN', 'is.DESKRIPSI as KET_SATUAN', 'ik.NAMA as KATEGORI')
            ->where('ib.NAMA', 'like', '%' . $keyword . '%')
            ->orderBy('ib.NAMA')
            ->where('ib.STATUS', 1)
            ->limit(15)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->ID,
                    'nama' => $item->NAMA,
                    'stok' => $item->STOK,
                    'satuan' => $item->SATUAN,
                    'ket_satuan' => $item->KET_SATUAN,
                    'kategori' => $item->KATEGORI,
                ];
            });

        return response()->json($obat);
    }

    public function getRiwayatPemberianObat($kunjungan)
    {
        $data = DB::table('medicalrecord.riwayat_pemberian_obat as rpo')
            ->leftJoin('master.frekuensi_aturan_resep as far', function($join){
                $join->on('rpo.FREKUENSI', '=', 'far.ID')
                    ->where('far.STATUS',1);
            })
            ->leftJoin('master.referensi as ref_rute', function($join){
                $join->on('rpo.RUTE', '=', 'ref_rute.ID')
                    ->where('ref_rute.JENIS',217)
                    ->where('ref_rute.STATUS',1);
            })
            ->select('rpo.*', 'far.FREKUENSI as FREKUENSI_NAMA', 'far.KETERANGAN as FREKUENSI_KETERANGAN', 'ref_rute.DESKRIPSI as RUTE_NAMA')
            ->where('rpo.KUNJUNGAN', $kunjungan)
            ->where('rpo.STATUS', 1)
            ->get();

        return response()->json($data);
    }

    public function simpanRiwayatPemberianObat(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'nama_obat' => ['required'],
            ],
            [
                'nama_obat.required' => 'Nama obat wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::table('medicalrecord.riwayat_pemberian_obat')->insert([
            'KUNJUNGAN'         => $KUNJUNGAN,
            'OBAT'              => $request->nama_obat,
            'DOSIS'             => $request->dosis ?? '',
            'FREKUENSI'         => $request->frekuensi ?? '',
            'RUTE'              => $request->rute ?? '',
            'LAMA_PENGGUNAAN'   => $request->lama ?? '',
            'OLEH'              => auth()->id(),
            'TANGGAL'           => now(),
            'STATUS'            => 1,
        ]);

        return response()->json(['message' => 'Data riwayat pemberian obat berhasil disimpan.'], 200);
    }

    public function hapusRiwayatPenggunaanObat($KUNJUNGAN, $ID)
    {
        DB::table('medicalrecord.riwayat_pemberian_obat')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('ID', $ID)
            // ->where('STATUS', 1)
            ->update(['STATUS' => 0]);

        return response()->json(['message' => 'Data riwayat pemberian obat berhasil dihapus.'], 200);
    }

    public function getRiwayatAlergi($kunjungan)
    {
        $ref_riw_alergi = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',180)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $getRM = DB::table('pendaftaran.kunjungan as pk')
            ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->select('pp.NORM')
            ->where('pk.NOMOR', $kunjungan)
            ->first();

        if (!$getRM) {
            return response()->json([
                'status' => false,
                'message' => 'Data Kunjungan Pasien tidak ditemukan.'
            ], 404);
        }

        $riwayat_alergi = DB::table('medicalrecord.riwayat_alergi as ra')
            ->leftJoin('master.referensi as ref', function($join){
                $join->on('ra.JENIS', '=', 'ref.ID')
                    ->where('ref.JENIS',180)
                    ->where('ref.STATUS',1);
            })
            ->join('pendaftaran.kunjungan as pk', 'ra.KUNJUNGAN', '=', 'pk.NOMOR')
            ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->leftJoin('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
            ->leftJoin('aplikasi.pengguna as pe', 'pe.ID', '=', 'ra.OLEH')
            ->select('ra.*', 'ref.DESKRIPSI as JENIS_ALERGI', 'ru.DESKRIPSI as NAMA_RUANGAN', DB::raw('master.getNamaLengkapPegawai(pe.NIP) as NAMA_USER'))
            // ->where('ra.KUNJUNGAN', $kunjungan)
            ->where('pp.NORM', $getRM->NORM)
            ->where('ra.STATUS', 1)
            ->get();

        $data = [
            'kunjungan' => $kunjungan,
            'ref_riw_alergi' => $ref_riw_alergi,
            'riw_alergi' => $riwayat_alergi,
        ];

        return response()->json($data);
    }

    public function simpanRiwayatAlergi(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'jenis' => ['required'],
                'deskripsi' => ['required'],
            ],
            [
                'jenis.required' => 'Jenis alergi wajib diisi.',
                'deskripsi.required' => 'Deskripsi alergi wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::table('medicalrecord.riwayat_alergi')->insert([
            'KUNJUNGAN'         => $KUNJUNGAN,
            'JENIS'             => $request->jenis,
            'DESKRIPSI'         => $request->deskripsi,
            'OLEH'              => auth()->id(),
            'TANGGAL'           => now(),
            'STATUS'            => 1,
        ]);

        return response()->json(['message' => 'Data riwayat alergi berhasil disimpan.'], 200);
    }

    public function hapusRiwayatAlergi($kunjungan, $id)
    {
        try {

            $data = DB::table('medicalrecord.riwayat_alergi')
                ->where('ID', $id)
                ->where('KUNJUNGAN', $kunjungan)
                ->where('STATUS', 1)
                ->first();

            if (!$data) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data riwayat alergi tidak ditemukan.'
                ], 404);
            }

            DB::table('medicalrecord.riwayat_alergi')
                ->where('ID', $id)
                ->where('KUNJUNGAN', $kunjungan)
                ->update([
                    'STATUS' => 0
                ]);

            return response()->json([
                'status' => true,
                'message' => 'Data riwayat alergi berhasil dihapus.'
            ], 200);

        } catch (\Throwable $e) {

            return response()->json([
                'status' => false,
                'message' => 'Data riwayat alergi gagal dihapus.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function hapusSemuaRiwayatAlergi($kunjungan)
    {
        try {

            $jumlah = DB::table('medicalrecord.riwayat_alergi')
                ->where('KUNJUNGAN', $kunjungan)
                ->where('STATUS', 1)
                ->count();

            if ($jumlah === 0) {
                return response()->json([
                    'status' => true,
                    'message' => 'Tidak ada riwayat alergi yang perlu dihapus.'
                ], 200);
            }

            DB::table('medicalrecord.riwayat_alergi')
                ->where('KUNJUNGAN', $kunjungan)
                ->where('STATUS', 1)
                ->update([
                    'STATUS' => 0
                ]);

            return response()->json([
                'status' => true,
                'message' => 'Seluruh riwayat alergi berhasil dihapus.',
                'jumlah' => $jumlah
            ], 200);

        } catch (\Throwable $e) {

            return response()->json([
                'status' => false,
                'message' => 'Seluruh riwayat alergi gagal dihapus.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //Hasil Lab
    public function getRiwayatLab($kunjungan) {
        $data = DB::select("
            SELECT LPAD(p.NORM, 8, '0') AS NORM,
            master.getNamaLengkap(p.NORM) AS NAMALENGKAP,
            CONCAT(rjk.DESKRIPSI, ' / ', DATE_FORMAT(p.TANGGAL_LAHIR, '%d-%m-%Y')) AS JKTGLLAHIR,

            master.getNamaLengkapPegawai(mp.NIP) AS DOKTER,
            mp.NIP AS NIPDPJP,
            master.getNamaLengkapPegawai(mpasal.NIP) AS DOKTERASAL,
            master.getNamaLengkapPegawai(mpper.NIP) AS ANALIS,

            pk.NOPEN,
            pk.MASUK AS TGLREG,
            hlab.TANGGAL AS TANGGALHASIL,
            chl.CATATAN,

            r.DESKRIPSI AS UNITPENGANTAR,
            ks.ALASAN AS DIAGNOSA,

            tm.KUNJUNGAN,

            ggl.DESKRIPSI AS GROUPLAB,
            kgl.DESKRIPSI AS KLPLAB,

            mt.NAMA AS NAMATINDAKAN,
            ptl.PARAMETER,

            IFNULL(hlab.NILAI_NORMAL, ptl.NILAI_RUJUKAN) AS NILAI_RUJUKAN,
            hlab.HASIL,
            IFNULL(hlab.SATUAN, sl.DESKRIPSI) AS SATUAN,
            hlab.KETERANGAN

            FROM layanan.hasil_lab hlab

            JOIN layanan.tindakan_medis tm ON hlab.TINDAKAN_MEDIS = tm.ID
            LEFT JOIN layanan.catatan_hasil_lab chl ON tm.KUNJUNGAN = chl.KUNJUNGAN
            LEFT JOIN master.dokter dok ON chl.DOKTER = dok.ID
            LEFT JOIN master.pegawai mp ON dok.NIP = mp.NIP
            LEFT JOIN layanan.petugas_tindakan_medis ptm ON ptm.TINDAKAN_MEDIS = tm.ID AND ptm.JENIS = 6 AND ptm.KE = 1 AND ptm.STATUS <> 0
            LEFT JOIN master.pegawai mpper ON ptm.MEDIS = mpper.ID

            JOIN master.parameter_tindakan_lab ptl ON hlab.PARAMETER_TINDAKAN = ptl.ID
            LEFT JOIN master.referensi sl ON ptl.SATUAN = sl.ID AND sl.JENIS = 35

            JOIN master.tindakan mt ON ptl.TINDAKAN = mt.ID
            LEFT JOIN master.mapping_group_pemeriksaan mgp ON mt.ID = mgp.PEMERIKSAAN AND mgp.STATUS = 1
            LEFT JOIN master.group_pemeriksaan kgl ON mgp.GROUP_PEMERIKSAAN_ID = kgl.ID AND kgl.JENIS = 8 AND kgl.STATUS = 1
            LEFT JOIN master.group_pemeriksaan ggl ON ggl.KODE = LEFT(kgl.KODE, 2) AND ggl.JENIS = 8 AND ggl.STATUS = 1

            JOIN pendaftaran.kunjungan pk ON tm.KUNJUNGAN = pk.NOMOR

            JOIN pendaftaran.pendaftaran pp ON pk.NOPEN = pp.NOMOR

            JOIN master.pasien p ON pp.NORM = p.NORM
            LEFT JOIN master.referensi rjk ON p.JENIS_KELAMIN = rjk.ID AND rjk.JENIS = 2
            LEFT JOIN layanan.order_lab ks ON pk.REF = ks.NOMOR
            LEFT JOIN pendaftaran.kunjungan kj ON ks.KUNJUNGAN = kj.NOMOR
            LEFT JOIN master.ruangan r ON kj.RUANGAN = r.ID AND r.JENIS = 5
            LEFT JOIN master.dokter dokasal ON ks.DOKTER_ASAL = dokasal.ID
            LEFT JOIN master.pegawai mpasal ON dokasal.NIP = mpasal.NIP

            WHERE kj.NOMOR = ?
            AND hlab.STATUS = 1 AND hlab.HASIL IS NOT NULL AND hlab.HASIL <> ''

            ORDER BY ggl.ID,
            kgl.ID,
            mt.ID,
            ptl.INDEKS ", [$kunjungan]);

            return $data;
    }

    // public function getRiwayatLaborat($kunjungan) {
    //     $kunjunganList = DB::table('pendaftaran.pendaftaran as pp')
    //         ->leftJoin('pendaftaran.kunjungan as pk', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->where('pp.STATUS', '!=', 0)
    //         ->where('pk.STATUS', '!=', 0)
    //         ->whereRaw(
    //             '(pp.NORM, DATE(pp.TANGGAL)) = (
    //                 SELECT
    //                     pp1.NORM,
    //                     DATE(pp1.TANGGAL)
    //                 FROM pendaftaran.kunjungan as pk1
    //                 LEFT JOIN pendaftaran.pendaftaran as pp1
    //                     ON pp1.NOMOR = pk1.NOPEN
    //                     AND pp1.STATUS != 0
    //                 WHERE pk1.NOMOR = ?
    //             )',
    //             [$kunjungan]
    //         )
    //         ->pluck('pk.NOMOR');
    //     // print_r($kunjunganList);
    //     // die();
    //     $data = DB::table('layanan.hasil_lab as hlab')
    //         ->join('layanan.tindakan_medis as tm', 'hlab.TINDAKAN_MEDIS', '=', 'tm.ID')
    //         ->leftJoin('layanan.catatan_hasil_lab as chl', 'tm.KUNJUNGAN', '=', 'chl.KUNJUNGAN')
    //         ->leftJoin('master.dokter as dok', 'chl.DOKTER', '=', 'dok.ID')
    //         ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')
    //         ->leftJoin('layanan.petugas_tindakan_medis as ptm', function ($join) {
    //             $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
    //                 ->where('ptm.JENIS', 6)
    //                 ->where('ptm.KE', 1)
    //                 ->where('ptm.STATUS', '<>', 0);
    //         })
    //         ->leftJoin('master.pegawai as mpper', 'ptm.MEDIS', '=', 'mpper.ID')
    //         ->join('master.parameter_tindakan_lab as ptl', 'hlab.PARAMETER_TINDAKAN', '=', 'ptl.ID')
    //         ->leftJoin('master.referensi as sl', function ($join) {
    //             $join->on('ptl.SATUAN', '=', 'sl.ID')
    //                 ->where('sl.JENIS', 35);
    //         })
    //         ->join('master.tindakan as mt', 'ptl.TINDAKAN', '=', 'mt.ID')
    //         ->leftJoin('master.mapping_group_pemeriksaan as mgp', function ($join) {
    //             $join->on('mt.ID', '=', 'mgp.PEMERIKSAAN')
    //                 ->where('mgp.STATUS', 1);
    //         })
    //         ->leftJoin('master.group_pemeriksaan as kgl', function ($join) {
    //             $join->on('mgp.GROUP_PEMERIKSAAN_ID', '=', 'kgl.ID')
    //                 ->where('kgl.JENIS', 8)
    //                 ->where('kgl.STATUS', 1);
    //         })
    //         ->leftJoin('master.group_pemeriksaan as ggl', function ($join) {
    //             $join->on(
    //                 'ggl.KODE',
    //                 '=',
    //                 DB::raw('LEFT(kgl.KODE, 2)')
    //             )
    //             ->where('ggl.JENIS', 8)
    //             ->where('ggl.STATUS', 1);
    //         })
    //         ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')
    //         ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')
    //         ->leftJoin('master.referensi as rjk', function ($join) {
    //             $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
    //                 ->where('rjk.JENIS', 2);
    //         })
    //         ->leftJoin('layanan.order_lab as ks', 'pk.REF', '=', 'ks.NOMOR')
    //         ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')
    //         ->leftJoin('master.ruangan as r', function ($join) {
    //             $join->on('kj.RUANGAN', '=', 'r.ID')
    //                 ->where('r.JENIS', 5);
    //         })
    //         ->leftJoin('master.dokter as dokasal', 'ks.DOKTER_ASAL', '=', 'dokasal.ID')
    //         ->leftJoin('master.pegawai as mpasal', 'dokasal.NIP', '=', 'mpasal.NIP')
    //         ->select([
    //             DB::raw("LPAD(p.NORM, 8, '0') AS NORM"),
    //             DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),
    //             DB::raw("CONCAT(rjk.DESKRIPSI, ' / ', DATE_FORMAT(p.TANGGAL_LAHIR, '%d-%m-%Y')) AS JKTGLLAHIR"),

    //             DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),
    //             'mp.NIP AS NIPDPJP',

    //             DB::raw("master.getNamaLengkapPegawai(mpasal.NIP) AS DOKTERASAL"),
    //             DB::raw("master.getNamaLengkapPegawai(mpper.NIP) AS ANALIS"),

    //             'pk.NOPEN',
    //             'pk.MASUK AS TGLREG',
    //             'hlab.TANGGAL AS TANGGALHASIL',
    //             'chl.CATATAN',

    //             'r.DESKRIPSI AS UNITPENGANTAR',
    //             'ks.ALASAN AS DIAGNOSA',

    //             'tm.KUNJUNGAN',

    //             'ggl.DESKRIPSI AS GROUPLAB',
    //             'kgl.DESKRIPSI AS KLPLAB',

    //             'mt.NAMA AS NAMATINDAKAN',
    //             'ptl.PARAMETER',

    //             DB::raw("IFNULL(hlab.NILAI_NORMAL, ptl.NILAI_RUJUKAN) AS NILAI_RUJUKAN"),
    //             'hlab.HASIL',
    //             DB::raw("IFNULL(hlab.SATUAN, sl.DESKRIPSI) AS SATUAN"),
    //             'hlab.KETERANGAN',
    //         ])
    //         ->whereIn('kj.NOMOR', $kunjunganList)
    //         ->where('hlab.STATUS', 1)
    //         ->whereNotNull('hlab.HASIL')
    //         ->where('hlab.HASIL', '<>', '')
    //         ->orderBy('ggl.ID')
    //         ->orderBy('kgl.ID')
    //         ->orderBy('mt.ID')
    //         ->orderBy('ptl.INDEKS')
    //         ->get();

    //         return $data;
    // }

    // public function getRiwayatLaborat($kunjungan)
    // {
    //     /*
    //     |--------------------------------------------------------------------------
    //     | AMBIL DAFTAR KUNJUNGAN PASIEN
    //     |--------------------------------------------------------------------------
    //     | Riwayat berdasarkan NORM dan tanggal pendaftaran yang sama
    //     |--------------------------------------------------------------------------
    //     */
    //     $kunjunganList = DB::table('pendaftaran.pendaftaran as pp')
    //         ->leftJoin('pendaftaran.kunjungan as pk', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->where('pp.STATUS', '!=', 0)
    //         ->where('pk.STATUS', '!=', 0)
    //         ->whereRaw(
    //             '(pp.NORM, DATE(pp.TANGGAL)) = (
    //                 SELECT
    //                     pp1.NORM,
    //                     DATE(pp1.TANGGAL)
    //                 FROM pendaftaran.kunjungan as pk1
    //                 LEFT JOIN pendaftaran.pendaftaran as pp1
    //                     ON pp1.NOMOR = pk1.NOPEN
    //                     AND pp1.STATUS != 0
    //                 WHERE pk1.NOMOR = ?
    //             )',
    //             [$kunjungan]
    //         )
    //         ->pluck('pk.NOMOR');

    //     /*
    //     |--------------------------------------------------------------------------
    //     | AMBIL RIWAYAT PEMERIKSAAN LABORATORIUM
    //     |--------------------------------------------------------------------------
    //     | Base query menggunakan layanan.tindakan_medis
    //     | agar pemeriksaan tetap tampil walaupun belum ada hasil_lab
    //     |--------------------------------------------------------------------------
    //     */
    //     $data = DB::table('layanan.tindakan_medis as tm')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | HASIL LAB
    //         |--------------------------------------------------------------------------
    //         | LEFT JOIN agar tindakan tanpa hasil_lab tetap muncul
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('layanan.hasil_lab as hlab', function ($join) {
    //             $join->on('hlab.TINDAKAN_MEDIS', '=', 'tm.ID')
    //                 ->where('hlab.STATUS', 1)
    //                 ->whereNotNull('hlab.HASIL')
    //                 ->where('hlab.HASIL', '<>', '');
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | CATATAN HASIL LAB
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('layanan.catatan_hasil_lab as chl', 'tm.KUNJUNGAN', '=', 'chl.KUNJUNGAN')
    //         ->leftJoin('master.dokter as dok', 'chl.DOKTER', '=', 'dok.ID')
    //         ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | PETUGAS / ANALIS LABORATORIUM
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('layanan.petugas_tindakan_medis as ptm', function ($join) {
    //             $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
    //                 ->where('ptm.JENIS', 6)
    //                 ->where('ptm.KE', 1)
    //                 ->where('ptm.STATUS', '<>', 0);
    //         })
    //         ->leftJoin('master.pegawai as mpper', 'ptm.MEDIS', '=', 'mpper.ID')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | TINDAKAN LABORATORIUM
    //         |--------------------------------------------------------------------------
    //         | Join tindakan langsung dari tindakan_medis
    //         | agar pemeriksaan tanpa parameter tetap muncul
    //         |--------------------------------------------------------------------------
    //         */
    //         ->join('master.tindakan as mt', function ($join) {
    //             $join->on('tm.TINDAKAN', '=', 'mt.ID')
    //                 ->where('mt.STATUS', 1);
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | PARAMETER TINDAKAN LAB
    //         |--------------------------------------------------------------------------
    //         | LEFT JOIN agar tindakan tanpa parameter tidak terbuang
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('master.parameter_tindakan_lab as ptl', function ($join) {
    //             $join->on('hlab.PARAMETER_TINDAKAN', '=', 'ptl.ID')
    //                 ->where('ptl.STATUS', 1)
    //                 ->whereRaw("TRIM(ptl.PARAMETER) <> ''");
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | SATUAN
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('master.referensi as sl', function ($join) {
    //             $join->on('ptl.SATUAN', '=', 'sl.ID')
    //                 ->where('sl.JENIS', 35);
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | GROUP PEMERIKSAAN
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('master.mapping_group_pemeriksaan as mgp', function ($join) {
    //             $join->on('mt.ID', '=', 'mgp.PEMERIKSAAN')
    //                 ->where('mgp.STATUS', 1);
    //         })
    //         ->leftJoin('master.group_pemeriksaan as kgl', function ($join) {
    //             $join->on('mgp.GROUP_PEMERIKSAAN_ID', '=', 'kgl.ID')
    //                 ->where('kgl.JENIS', 8)
    //                 ->where('kgl.STATUS', 1);
    //         })
    //         ->leftJoin('master.group_pemeriksaan as ggl', function ($join) {
    //             $join->on(
    //                 'ggl.KODE',
    //                 '=',
    //                 DB::raw('LEFT(kgl.KODE, 2)')
    //             )
    //             ->where('ggl.JENIS', 8)
    //             ->where('ggl.STATUS', 1);
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | KUNJUNGAN DAN PENDAFTARAN
    //         |--------------------------------------------------------------------------
    //         */
    //         ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')
    //         ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')
    //         ->leftJoin('master.referensi as rjk', function ($join) {
    //             $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
    //                 ->where('rjk.JENIS', 2);
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | ORDER LAB
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('layanan.order_lab as ks', 'pk.REF', '=', 'ks.NOMOR')
    //         ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | RUANGAN ASAL
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('master.ruangan as r', function ($join) {
    //             $join->on('kj.RUANGAN', '=', 'r.ID')
    //                 ->where('r.JENIS', 5);
    //         })

    //         /*
    //         |--------------------------------------------------------------------------
    //         | DOKTER ASAL
    //         |--------------------------------------------------------------------------
    //         */
    //         ->leftJoin('master.dokter as dokasal', 'ks.DOKTER_ASAL', '=', 'dokasal.ID')
    //         ->leftJoin('master.pegawai as mpasal', 'dokasal.NIP', '=', 'mpasal.NIP')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | SELECT DATA
    //         |--------------------------------------------------------------------------
    //         */
    //         ->select([
    //             DB::raw("LPAD(p.NORM, 8, '0') AS NORM"),
    //             DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),
    //             DB::raw("
    //                 CONCAT(
    //                     rjk.DESKRIPSI,
    //                     ' / ',
    //                     DATE_FORMAT(p.TANGGAL_LAHIR, '%d-%m-%Y')
    //                 ) AS JKTGLLAHIR
    //             "),
    //             DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),
    //             'mp.NIP AS NIPDPJP',
    //             DB::raw("master.getNamaLengkapPegawai(mpasal.NIP) AS DOKTERASAL"),
    //             DB::raw("master.getNamaLengkapPegawai(mpper.NIP) AS ANALIS"),
    //             'pk.NOPEN',
    //             'pk.MASUK AS TGLREG',
    //             'hlab.TANGGAL AS TANGGALHASIL',
    //             'chl.CATATAN',
    //             'r.DESKRIPSI AS UNITPENGANTAR',
    //             'ks.ALASAN AS DIAGNOSA',
    //             'tm.KUNJUNGAN',
    //             'ggl.DESKRIPSI AS GROUPLAB',
    //             'kgl.DESKRIPSI AS KLPLAB',
    //             'mt.NAMA AS NAMATINDAKAN',

    //             /*
    //             |--------------------------------------------------------------------------
    //             | PARAMETER
    //             |--------------------------------------------------------------------------
    //             | Jika parameter tidak ada, gunakan nama tindakan
    //             |--------------------------------------------------------------------------
    //             */
    //             DB::raw("IFNULL(ptl.PARAMETER, mt.NAMA) AS PARAMETER"),

    //             /*
    //             |--------------------------------------------------------------------------
    //             | NILAI RUJUKAN
    //             |--------------------------------------------------------------------------
    //             */
    //             DB::raw("IFNULL(hlab.NILAI_NORMAL, ptl.NILAI_RUJUKAN) AS NILAI_RUJUKAN"),

    //             /*
    //             |--------------------------------------------------------------------------
    //             | HASIL
    //             |--------------------------------------------------------------------------
    //             | Jika belum ada hasil, tampilkan Belum ada hasil
    //             |--------------------------------------------------------------------------
    //             */
    //             'hlab.TINDAKAN_MEDIS as KODE_TINDAKAN_MEDIS',
    //             DB::raw("
    //                 IFNULL(
    //                     NULLIF(hlab.HASIL, ''),
    //                     ' '
    //                 ) AS HASIL
    //             "),

    //             /*
    //             |--------------------------------------------------------------------------
    //             | SATUAN
    //             |--------------------------------------------------------------------------
    //             */
    //             DB::raw("IFNULL(hlab.SATUAN, sl.DESKRIPSI) AS SATUAN"),

    //             /*
    //             |--------------------------------------------------------------------------
    //             | KETERANGAN
    //             |--------------------------------------------------------------------------
    //             */
    //             'hlab.KETERANGAN',
    //         ])

    //         /*
    //         |--------------------------------------------------------------------------
    //         | FILTER RIWAYAT KUNJUNGAN
    //         |--------------------------------------------------------------------------
    //         | Mengambil order laboratorium yang kunjungan asalnya
    //         | termasuk dalam daftar kunjungan pasien yang sama
    //         |--------------------------------------------------------------------------
    //         */
    //         ->whereIn('kj.NOMOR', $kunjunganList)

    //         /*
    //         |--------------------------------------------------------------------------
    //         | PASTIKAN TINDAKAN TERKAIT ORDER LAB
    //         |--------------------------------------------------------------------------
    //         */
    //         ->whereNotNull('ks.NOMOR')

    //         /*
    //         |--------------------------------------------------------------------------
    //         | URUTAN DATA
    //         |--------------------------------------------------------------------------
    //         */
    //         ->orderBy('ggl.ID')
    //         ->orderBy('kgl.ID')
    //         ->orderBy('mt.ID')
    //         ->orderBy('ptl.INDEKS')
    //         ->distinct()
    //         ->get();

    //     return $data;
    // }
    public function getRiwayatLaborat($kunjungan)
    {
        /*
        |--------------------------------------------------------------------------
        | AMBIL DAFTAR KUNJUNGAN PASIEN
        |--------------------------------------------------------------------------
        */
        $kunjunganList = DB::table('pendaftaran.pendaftaran as pp')
            ->leftJoin('pendaftaran.kunjungan as pk', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->where('pp.STATUS', '!=', 0)
            ->where('pk.STATUS', '!=', 0)
            ->whereRaw(
                '(pp.NORM, DATE(pp.TANGGAL)) = (
                    SELECT
                        pp1.NORM,
                        DATE(pp1.TANGGAL)
                    FROM pendaftaran.kunjungan as pk1
                    LEFT JOIN pendaftaran.pendaftaran as pp1
                        ON pp1.NOMOR = pk1.NOPEN
                        AND pp1.STATUS != 0
                    WHERE pk1.NOMOR = ?
                )',
                [$kunjungan]
            )
            ->pluck('pk.NOMOR');


        /*
        |--------------------------------------------------------------------------
        | FUNCTION QUERY DASAR RIWAYAT LAB
        |--------------------------------------------------------------------------
        */
        $buildLabQuery = function ($source) use ($kunjunganList) {

            $query = DB::table('layanan.tindakan_medis as tm')

                /* HASIL LAB */
                ->leftJoin('layanan.hasil_lab as hlab', function ($join) {
                    $join->on('hlab.TINDAKAN_MEDIS', '=', 'tm.ID')
                        ->where('hlab.STATUS', 1)
                        ->whereNotNull('hlab.HASIL')
                        ->where('hlab.HASIL', '<>', '');
                })

                /* CATATAN HASIL LAB */
                ->leftJoin('layanan.catatan_hasil_lab as chl', 'tm.KUNJUNGAN', '=', 'chl.KUNJUNGAN')

                ->leftJoin('master.dokter as dok', 'chl.DOKTER', '=', 'dok.ID')

                ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')

                /* PETUGAS / ANALIS */
                ->leftJoin('layanan.petugas_tindakan_medis as ptm', function ($join) {
                    $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
                        ->where('ptm.JENIS', 6)
                        ->where('ptm.KE', 1)
                        ->where('ptm.STATUS', '<>', 0);
                })

                ->leftJoin('master.pegawai as mpper', 'ptm.MEDIS', '=', 'mpper.ID')

                /* MASTER TINDAKAN */
                ->join('master.tindakan as mt', function ($join) {
                    $join->on('tm.TINDAKAN', '=', 'mt.ID')
                        ->where('mt.STATUS', 1);
                })

                /* PARAMETER LAB */
                ->leftJoin('master.parameter_tindakan_lab as ptl', function ($join) {
                    $join->on('hlab.PARAMETER_TINDAKAN', '=', 'ptl.ID')
                        ->where('ptl.STATUS', 1)
                        ->whereRaw("TRIM(ptl.PARAMETER) <> ''");
                })

                /* SATUAN */
                ->leftJoin('master.referensi as sl', function ($join) {
                    $join->on('ptl.SATUAN', '=', 'sl.ID')
                        ->where('sl.JENIS', 35);
                })

                /* GROUP PEMERIKSAAN */
                ->leftJoin('master.mapping_group_pemeriksaan as mgp', function ($join) {
                    $join->on('mt.ID', '=', 'mgp.PEMERIKSAAN')
                        ->where('mgp.STATUS', 1);
                })

                ->leftJoin('master.group_pemeriksaan as kgl', function ($join) {
                    $join->on('mgp.GROUP_PEMERIKSAAN_ID', '=', 'kgl.ID')
                        ->where('kgl.JENIS', 8)
                        ->where('kgl.STATUS', 1);
                })

                ->leftJoin('master.group_pemeriksaan as ggl', function ($join) {
                    $join->on('ggl.KODE', '=', DB::raw('LEFT(kgl.KODE, 2)'))
                        ->where('ggl.JENIS', 8)
                        ->where('ggl.STATUS', 1);
                })

                /* KUNJUNGAN */
                ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')

                /* PENDAFTARAN */
                ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')

                /* PASIEN */
                ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')

                ->leftJoin('master.referensi as rjk', function ($join) {
                    $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
                        ->where('rjk.JENIS', 2);
                });


            /*
            |--------------------------------------------------------------------------
            | SUMBER 1: MELALUI ORDER LAB
            |--------------------------------------------------------------------------
            */
            if ($source === 'order') {

                $query
                    ->leftJoin('layanan.order_lab as ks', 'pk.REF', '=', 'ks.NOMOR')

                    ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')

                    ->leftJoin('master.ruangan as r', function ($join) {
                        $join->on('kj.RUANGAN', '=', 'r.ID')
                            ->where('r.JENIS', 5);
                    })

                    ->leftJoin('master.dokter as dokasal', 'ks.DOKTER_ASAL', '=', 'dokasal.ID')

                    ->leftJoin('master.pegawai as mpasal', 'dokasal.NIP', '=', 'mpasal.NIP')

                    // Kunjungan asal harus masuk daftar riwayat
                    ->whereIn('kj.NOMOR', $kunjunganList)

                    // Harus memiliki order lab
                    ->whereNotNull('ks.NOMOR');
            }


            /*
            |--------------------------------------------------------------------------
            | SUMBER 2: LANGSUNG KUNJUNGAN KE TINDAKAN MEDIS
            |--------------------------------------------------------------------------
            */
            if ($source === 'direct') {

                // Hanya kunjungan laboratorium
                $query
                    ->where('pk.RUANGAN', 'like', '10204%')

                    // Kunjungan harus masuk daftar riwayat
                    ->whereIn('pk.NOMOR', $kunjunganList);
            }


            /*
            |--------------------------------------------------------------------------
            | FILTER STATUS
            |--------------------------------------------------------------------------
            */
            $query
                ->where('pp.STATUS', '<>', 0)
                ->where('pk.STATUS', '<>', 0);


            /*
            |--------------------------------------------------------------------------
            | SELECT DATA
            |--------------------------------------------------------------------------
            */
            $query->select([

                DB::raw("LPAD(p.NORM, 8, '0') AS NORM"),

                DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),

                DB::raw("
                    CONCAT(
                        rjk.DESKRIPSI,
                        ' / ',
                        DATE_FORMAT(p.TANGGAL_LAHIR, '%d-%m-%Y')
                    ) AS JKTGLLAHIR
                "),

                DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),

                'mp.NIP AS NIPDPJP',

                // DOKTER ASAL
                $source === 'order'
                    ? DB::raw("master.getNamaLengkapPegawai(mpasal.NIP) AS DOKTERASAL")
                    : DB::raw("NULL AS DOKTERASAL"),

                DB::raw("master.getNamaLengkapPegawai(mpper.NIP) AS ANALIS"),

                'pk.NOPEN',

                'pk.MASUK AS TGLREG',

                'hlab.TANGGAL AS TANGGALHASIL',

                'chl.CATATAN',

                // UNIT PENGANTAR
                // $source === 'order'
                //     ? 'r.DESKRIPSI AS UNITPENGANTAR'
                //     : DB::raw("NULL AS UNITPENGANTAR"),
                $source === 'order'
                    ? DB::raw("COALESCE(r.DESKRIPSI, 'Laboratorium') AS UNITPENGANTAR")
                    : DB::raw("'Laboratorium' AS UNITPENGANTAR"),

                // DIAGNOSA
                $source === 'order'
                    ? 'ks.ALASAN AS DIAGNOSA'
                    : DB::raw("NULL AS DIAGNOSA"),

                'tm.KUNJUNGAN',

                'ggl.DESKRIPSI AS GROUPLAB',

                'kgl.DESKRIPSI AS KLPLAB',

                'mt.NAMA AS NAMATINDAKAN',

                DB::raw("IFNULL(ptl.PARAMETER, mt.NAMA) AS PARAMETER"),

                DB::raw("
                    IFNULL(
                        hlab.NILAI_NORMAL,
                        ptl.NILAI_RUJUKAN
                    ) AS NILAI_RUJUKAN
                "),

                'hlab.TINDAKAN_MEDIS AS KODE_TINDAKAN_MEDIS',

                DB::raw("
                    IFNULL(
                        NULLIF(hlab.HASIL, ''),
                        ' '
                    ) AS HASIL
                "),

                DB::raw("IFNULL(hlab.SATUAN, sl.DESKRIPSI) AS SATUAN"),

                'hlab.KETERANGAN',

                // Kolom bantu untuk pengurutan
                'ptl.INDEKS AS INDEKS_PARAMETER',
            ]);

            return $query->distinct();
        };


        /*
        |--------------------------------------------------------------------------
        | QUERY 1: DATA MELALUI ORDER LAB
        |--------------------------------------------------------------------------
        */
        $dataOrder = $buildLabQuery('order');


        /*
        |--------------------------------------------------------------------------
        | QUERY 2: DATA LANGSUNG TANPA ORDER LAB
        |--------------------------------------------------------------------------
        */
        $dataDirect = $buildLabQuery('direct')

            /*
            |--------------------------------------------------------------------------
            | CEGAH DUPLIKASI
            |--------------------------------------------------------------------------
            | Jika kunjungan tindakan medis sudah terhubung
            | dengan order_lab, jangan ambil lagi dari jalur direct.
            |--------------------------------------------------------------------------
            */
            ->whereNotExists(function ($query) use ($kunjunganList) {

                $query->select(DB::raw(1))

                    ->from('layanan.order_lab as ol')

                    ->join('pendaftaran.kunjungan as pk_order', 'pk_order.REF', '=', 'ol.NOMOR')

                    // Kunjungan yang sama dengan tindakan medis
                    ->whereColumn('pk_order.NOMOR', 'tm.KUNJUNGAN')

                    // Order harus berasal dari daftar kunjungan pasien
                    ->whereIn('ol.KUNJUNGAN', $kunjunganList);
            });


        /*
        |--------------------------------------------------------------------------
        | GABUNGKAN KEDUA SUMBER
        |--------------------------------------------------------------------------
        */
        $gabungan = $dataOrder->unionAll($dataDirect);


        /*
        |--------------------------------------------------------------------------
        | HASIL AKHIR
        |--------------------------------------------------------------------------
        */
        $data = DB::query()
            ->fromSub($gabungan, 'riwayat')
            ->select('riwayat.*')
            ->distinct()
            ->orderBy('GROUPLAB')
            ->orderBy('KLPLAB')
            ->orderBy('NAMATINDAKAN')
            ->orderBy('INDEKS_PARAMETER')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | HAPUS KOLOM BANTU
        |--------------------------------------------------------------------------
        */
        $data->each(function ($item) {
            unset($item->INDEKS_PARAMETER);
        });

        return $data;

    }

    //Hasil Rad
    public function getRiwayatRad($kunjungan)
    {
        $data = DB::table('layanan.hasil_rad as hrad')
            ->leftJoin('master.dokter as dok', 'hrad.DOKTER', '=', 'dok.ID')
            ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')
            ->join('layanan.tindakan_medis as tm', 'hrad.TINDAKAN_MEDIS', '=', 'tm.ID')
            ->leftJoin('master.tindakan as t', 'tm.TINDAKAN', '=', 't.ID')
            ->leftJoin('pendaftaran.kunjungan as pku', 'pku.NOMOR', '=', 'tm.KUNJUNGAN')
            ->leftJoin('layanan.order_rad as orad', function($join){
                $join->on('orad.NOMOR', '=', 'pku.REF')
                    ->whereIn('orad.STATUS', [1,2]);
            })
            ->leftJoin('master.dokter as dokasal', 'orad.DOKTER_ASAL', '=', 'dokasal.ID')
            ->leftJoin('layanan.petugas_tindakan_medis as ptm', function($join){
                $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
                    ->where('ptm.JENIS', 3)
                    ->where('ptm.KE', 1)
                    ->where('ptm.STATUS', '!=', 0);
            })
            ->leftJoin('master.perawat as prad', 'ptm.MEDIS', '=', 'prad.ID')
            ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')
            ->leftJoin('layanan.order_rad as ks', 'pk.REF', '=', 'ks.NOMOR')
            ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')
            ->leftJoin('master.ruangan as r', function($join){
                $join->on('kj.RUANGAN', '=', 'r.ID')
                    ->where('r.JENIS', 5);
            })
            ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')
            ->leftJoin('master.referensi as rjk', function($join){
                $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
                    ->where('rjk.JENIS', 2);
            })
            ->select([
                DB::raw("DATE_FORMAT(SYSDATE(),'%d-%m-%Y %H:%i:%s') AS TGLSKRG"),
                DB::raw("LPAD(p.NORM,8,'0') AS NORM"),
                DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),
                DB::raw("CONCAT(rjk.DESKRIPSI,' / ',DATE_FORMAT(p.TANGGAL_LAHIR,'%d-%m-%Y')) AS JKTGLALHIR"),
            'hrad.TANGGAL',
                'hrad.KLINIS',
                'hrad.KESAN',
                'hrad.USUL',
                'hrad.HASIL',
                'hrad.BTK',
            DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),
                'mp.NIP AS NIPDOKTER',
            'pk.NOPEN',
                'pk.MASUK AS TGLREG',
            't.NAMA AS NAMATINDAKAN',
                'r.DESKRIPSI AS UNITPENGANTAR',
                'orad.ALASAN AS DIAGNOSA',
            'p.ALAMAT',
            DB::raw("master.getNamaLengkapPegawai(dokasal.NIP) AS DOKTERASAL"),
                DB::raw("master.getNamaLengkapPegawai(prad.NIP) AS RADIOGRAFER"),
            ])

            ->whereIn('tm.STATUS', [1,2])
            ->where('hrad.STATUS', '!=', 0)
            ->where('kj.NOMOR', $kunjungan)

            ->orderBy('t.ID')
            ->get();

        return $data;
    }

    // public function getRiwayatRadiologi($kunjungan)
    // {
    //     $kunjunganList = DB::table('pendaftaran.pendaftaran as pp')
    //         ->leftJoin('pendaftaran.kunjungan as pk', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->where('pp.STATUS', '!=', 0)
    //         ->where('pk.STATUS', '!=', 0)
    //         ->whereRaw(
    //             '(pp.NORM, DATE(pp.TANGGAL)) = (
    //                 SELECT
    //                     pp1.NORM,
    //                     DATE(pp1.TANGGAL)
    //                 FROM pendaftaran.kunjungan as pk1
    //                 LEFT JOIN pendaftaran.pendaftaran as pp1
    //                     ON pp1.NOMOR = pk1.NOPEN
    //                     AND pp1.STATUS != 0
    //                 WHERE pk1.NOMOR = ?
    //             )',
    //             [$kunjungan]
    //         )
    //         ->pluck('pk.NOMOR');
    //     print_r($kunjunganList);
    //     die();

    //     $data = DB::table('layanan.hasil_rad as hrad')
    //         ->leftJoin('master.dokter as dok', 'hrad.DOKTER', '=', 'dok.ID')
    //         ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')
    //         ->join('layanan.tindakan_medis as tm', 'hrad.TINDAKAN_MEDIS', '=', 'tm.ID')
    //         ->leftJoin('master.tindakan as t', 'tm.TINDAKAN', '=', 't.ID')
    //         ->leftJoin('pendaftaran.kunjungan as pku', 'pku.NOMOR', '=', 'tm.KUNJUNGAN')
    //         ->leftJoin('layanan.order_rad as orad', function($join){
    //             $join->on('orad.NOMOR', '=', 'pku.REF')
    //                 ->whereIn('orad.STATUS', [1,2]);
    //         })
    //         ->leftJoin('master.dokter as dokasal', 'orad.DOKTER_ASAL', '=', 'dokasal.ID')
    //         ->leftJoin('layanan.petugas_tindakan_medis as ptm', function($join){
    //             $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
    //                 ->where('ptm.JENIS', 3)
    //                 ->where('ptm.KE', 1)
    //                 ->where('ptm.STATUS', '!=', 0);
    //         })
    //         ->leftJoin('master.perawat as prad', 'ptm.MEDIS', '=', 'prad.ID')
    //         ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')
    //         ->leftJoin('layanan.order_rad as ks', 'pk.REF', '=', 'ks.NOMOR')
    //         ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')
    //         ->leftJoin('master.ruangan as r', function($join){
    //             $join->on('kj.RUANGAN', '=', 'r.ID')
    //                 ->where('r.JENIS', 5);
    //         })
    //         ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
    //         ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')
    //         ->leftJoin('master.referensi as rjk', function($join){
    //             $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
    //                 ->where('rjk.JENIS', 2);
    //         })
    //         ->select([
    //             DB::raw("DATE_FORMAT(SYSDATE(),'%d-%m-%Y %H:%i:%s') AS TGLSKRG"),
    //             DB::raw("LPAD(p.NORM,8,'0') AS NORM"),
    //             DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),
    //             DB::raw("CONCAT(rjk.DESKRIPSI,' / ',DATE_FORMAT(p.TANGGAL_LAHIR,'%d-%m-%Y')) AS JKTGLALHIR"),
    //         'hrad.TANGGAL',
    //             'hrad.KLINIS',
    //             'hrad.KESAN',
    //             'hrad.USUL',
    //             'hrad.HASIL',
    //             'hrad.BTK',
    //         DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),
    //             'mp.NIP AS NIPDOKTER',
    //         'pk.NOPEN',
    //             'pk.MASUK AS TGLREG',
    //         't.NAMA AS NAMATINDAKAN',
    //             'r.DESKRIPSI AS UNITPENGANTAR',
    //             'orad.ALASAN AS DIAGNOSA',
    //         'p.ALAMAT',
    //         DB::raw("master.getNamaLengkapPegawai(dokasal.NIP) AS DOKTERASAL"),
    //             DB::raw("master.getNamaLengkapPegawai(prad.NIP) AS RADIOGRAFER"),
    //         ])

    //         ->whereIn('tm.STATUS', [1,2])
    //         ->where('hrad.STATUS', '!=', 0)
    //         ->whereIn('kj.NOMOR', $kunjunganList)

    //         ->orderBy('t.ID')
    //         ->get();
    //     // dd($data);
    //     return $data;
    // }

    public function getRiwayatRadiologi($kunjungan)
    {
        /*
        |--------------------------------------------------------------------------
        | AMBIL DAFTAR KUNJUNGAN PASIEN
        |--------------------------------------------------------------------------
        | Riwayat berdasarkan NORM dan tanggal pendaftaran yang sama
        |--------------------------------------------------------------------------
        */
        $kunjunganList = DB::table('pendaftaran.pendaftaran as pp')
            ->leftJoin('pendaftaran.kunjungan as pk', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->where('pp.STATUS', '!=', 0)
            ->where('pk.STATUS', '!=', 0)
            ->whereRaw(
                '(pp.NORM, DATE(pp.TANGGAL)) = (
                    SELECT
                        pp1.NORM,
                        DATE(pp1.TANGGAL)
                    FROM pendaftaran.kunjungan as pk1
                    LEFT JOIN pendaftaran.pendaftaran as pp1
                        ON pp1.NOMOR = pk1.NOPEN
                        AND pp1.STATUS != 0
                    WHERE pk1.NOMOR = ?
                )',
                [$kunjungan]
            )
            ->pluck('pk.NOMOR');

        /*
        |--------------------------------------------------------------------------
        | AMBIL RIWAYAT PEMERIKSAAN RADIOLOGI
        |--------------------------------------------------------------------------
        | Mengambil hasil radiologi dari kunjungan asal order.
        | Kunjungan asal order harus masuk ke dalam $kunjunganList.
        |--------------------------------------------------------------------------
        */
        $data = DB::table('layanan.hasil_rad as hrad')

            /*
            |--------------------------------------------------------------------------
            | DOKTER RADIOLOGI
            |--------------------------------------------------------------------------
            */
            ->leftJoin('master.dokter as dok', 'hrad.DOKTER', '=', 'dok.ID')
            ->leftJoin('master.pegawai as mp', 'dok.NIP', '=', 'mp.NIP')

            /*
            |--------------------------------------------------------------------------
            | TINDAKAN MEDIS
            |--------------------------------------------------------------------------
            */
            ->join('layanan.tindakan_medis as tm', 'hrad.TINDAKAN_MEDIS', '=', 'tm.ID')
            ->leftJoin('master.tindakan as t', 'tm.TINDAKAN', '=', 't.ID')

            /*
            |--------------------------------------------------------------------------
            | KUNJUNGAN PEMERIKSAAN
            |--------------------------------------------------------------------------
            */
            ->join('pendaftaran.kunjungan as pk', 'tm.KUNJUNGAN', '=', 'pk.NOMOR')

            /*
            |--------------------------------------------------------------------------
            | ORDER RADIOLOGI
            |--------------------------------------------------------------------------
            | pk.REF merupakan nomor order radiologi.
            | Hanya mengambil order dengan status 1 atau 2.
            |--------------------------------------------------------------------------
            */
            ->leftJoin('layanan.order_rad as ks', function ($join) {
                $join->on('pk.REF', '=', 'ks.NOMOR')
                    ->whereIn('ks.STATUS', [1, 2]);
            })

            /*
            |--------------------------------------------------------------------------
            | KUNJUNGAN ASAL ORDER
            |--------------------------------------------------------------------------
            */
            ->leftJoin('pendaftaran.kunjungan as kj', 'ks.KUNJUNGAN', '=', 'kj.NOMOR')

            /*
            |--------------------------------------------------------------------------
            | RUANGAN ASAL
            |--------------------------------------------------------------------------
            */
            ->leftJoin('master.ruangan as r', function ($join) {
                $join->on('kj.RUANGAN', '=', 'r.ID')
                    ->where('r.JENIS', 5);
            })

            /*
            |--------------------------------------------------------------------------
            | DOKTER ASAL
            |--------------------------------------------------------------------------
            */
            ->leftJoin('master.dokter as dokasal', 'ks.DOKTER_ASAL', '=', 'dokasal.ID')
            ->leftJoin('master.pegawai as mpasal', 'dokasal.NIP', '=', 'mpasal.NIP')

            /*
            |--------------------------------------------------------------------------
            | PETUGAS / RADIOGRAFER
            |--------------------------------------------------------------------------
            */
            ->leftJoin('layanan.petugas_tindakan_medis as ptm', function ($join) {
                $join->on('ptm.TINDAKAN_MEDIS', '=', 'tm.ID')
                    ->where('ptm.JENIS', 3)
                    ->where('ptm.KE', 1)
                    ->where('ptm.STATUS', '!=', 0);
            })
            ->leftJoin('master.perawat as prad', 'ptm.MEDIS', '=', 'prad.ID')

            /*
            |--------------------------------------------------------------------------
            | PENDAFTARAN DAN PASIEN
            |--------------------------------------------------------------------------
            */
            ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->join('master.pasien as p', 'pp.NORM', '=', 'p.NORM')

            /*
            |--------------------------------------------------------------------------
            | JENIS KELAMIN
            |--------------------------------------------------------------------------
            */
            ->leftJoin('master.referensi as rjk', function ($join) {
                $join->on('p.JENIS_KELAMIN', '=', 'rjk.ID')
                    ->where('rjk.JENIS', 2);
            })

            /*
            |--------------------------------------------------------------------------
            | SELECT DATA
            |--------------------------------------------------------------------------
            */
            ->select([
                DB::raw("DATE_FORMAT(SYSDATE(), '%d-%m-%Y %H:%i:%s') AS TGLSKRG"),

                DB::raw("LPAD(p.NORM, 8, '0') AS NORM"),

                DB::raw("master.getNamaLengkap(p.NORM) AS NAMALENGKAP"),

                DB::raw("
                    CONCAT(
                        rjk.DESKRIPSI,
                        ' / ',
                        DATE_FORMAT(p.TANGGAL_LAHIR, '%d-%m-%Y')
                    ) AS JKTGLALHIR
                "),

                'hrad.TANGGAL',
                'hrad.KLINIS',
                'hrad.KESAN',
                'hrad.USUL',
                'hrad.HASIL',
                'hrad.BTK',

                DB::raw("master.getNamaLengkapPegawai(mp.NIP) AS DOKTER"),
                'mp.NIP AS NIPDOKTER',

                'pk.NOPEN',
                'pk.MASUK AS TGLREG',

                't.NAMA AS NAMATINDAKAN',

                'r.DESKRIPSI AS UNITPENGANTAR',

                'ks.ALASAN AS DIAGNOSA',

                'p.ALAMAT',

                DB::raw("master.getNamaLengkapPegawai(mpasal.NIP) AS DOKTERASAL"),

                DB::raw("master.getNamaLengkapPegawai(prad.NIP) AS RADIOGRAFER"),
            ])

            /*
            |--------------------------------------------------------------------------
            | FILTER STATUS TINDAKAN MEDIS
            |--------------------------------------------------------------------------
            */
            ->whereIn('tm.STATUS', [1, 2])

            /*
            |--------------------------------------------------------------------------
            | FILTER STATUS HASIL RADIOLOGI
            |--------------------------------------------------------------------------
            */
            ->where('hrad.STATUS', '!=', 0)

            /*
            |--------------------------------------------------------------------------
            | FILTER KUNJUNGAN ASAL ORDER
            |--------------------------------------------------------------------------
            | Mengambil order radiologi dari kunjungan sebelumnya yang
            | termasuk dalam daftar kunjungan pasien pada tanggal yang sama.
            |--------------------------------------------------------------------------
            */
            ->whereIn('kj.NOMOR', $kunjunganList)

            /*
            |--------------------------------------------------------------------------
            | URUTAN DATA
            |--------------------------------------------------------------------------
            */
            ->orderBy('t.ID')
            ->orderBy('hrad.TANGGAL')

            /*
            |--------------------------------------------------------------------------
            | HINDARI DUPLIKASI DATA IDENTIK
            |--------------------------------------------------------------------------
            */
            ->distinct()

            ->get();

        return $data;
    }

    // DIAGNOSA ICD 10
    public function getDiagnosis($kunjungan)
    {
        $nopen = DB::table('pendaftaran.kunjungan')->where('NOMOR', $kunjungan)->value('NOPEN');

        $data = DB::table('medicalrecord.diagnosa as diag')
                ->select(
                    'diag.ID',
                    'diag.DIAGNOSA',
                    DB::raw("CASE WHEN diag.UTAMA = 1 THEN 'UTAMA' ELSE 'SEKUNDER' END AS UTAMA"),
                    'diag.KODE as KODE_DIAGNOSA',
                    'mrc.STR as NAMA_DIAGNOSA'
                )
                ->leftJoin('master.mrconso as mrc', function ($join) {
                    $join->on('diag.KODE', '=', 'mrc.CODE')
                        ->whereNotIn('mrc.TTY', ['HT', 'PS'])
                        ->where(function ($q) {

                            // ==========================================
                            // PRIORITAS ICD10_2020
                            // ==========================================
                            $q->where('mrc.SAB', 'ICD10_2020')

                                // ==========================================
                                // FALLBACK ICD10_1998
                                // hanya jika ICD10_2020 tidak ada
                                // ==========================================
                                ->orWhere(function ($q) {
                                    $q->where('mrc.SAB', 'ICD10_1998')
                                        ->whereNotExists(function ($sub) {
                                            $sub->select(DB::raw(1))
                                                ->from('master.mrconso as mrc2020')
                                                ->whereColumn('mrc2020.CODE', 'diag.KODE')
                                                ->where('mrc2020.SAB', 'ICD10_2020')
                                                ->whereNotIn('mrc2020.TTY', ['HT', 'PS']);
                                        });
                                });
                        });
                })
                ->where('diag.NOPEN', $nopen)
                ->where('diag.STATUS', 1)
                ->where('diag.INA_GROUPER', 1)
                ->orderByRaw('CASE WHEN diag.UTAMA = 1 THEN 0 ELSE 1 END ASC')
                ->orderBy('diag.ID', 'ASC')
                ->get();

        return response()->json($data);
    }

    public function simpanDiagnosis(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'utama' => ['required'],
                'diagnosa' => ['required'],
            ],
            [
                'utama.required' => 'Status Diagnosa Utama / Tidak (Sekunder) wajib diisi.',
                'diagnosa.required' => 'Diagnosa wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $nopen = DB::table('pendaftaran.kunjungan')->where('NOMOR', $KUNJUNGAN)->value('NOPEN');

        if ($nopen === null) {
            return response()->json(['message' => 'Kunjungan tidak ditemukan.'], 404);
        }

        DB::table('medicalrecord.diagnosa')->insert([
            'NOPEN'             => $nopen,
            'UTAMA'             => ($request->utama == 1) ? 1 : 0,
            'DIAGNOSA'          => $request->diagnosa,
            'KODE'              => '',
            'INACBG'            => 1,
            'BARU'              => 1,
            'INA_GROUPER'       => 1,
            'DIAGNOSA_OLEH'     => auth()->id(),
            'OLEH'              => auth()->id(),
            'DIAGNOSA_TANGGAL'           => now(),
            'TANGGAL'           => now(),
            'STATUS'            => 1,
        ]);

        return response()->json(['message' => 'Data diagnosa berhasil disimpan.'], 200);
    }

    public function hapusDiagnosis($KUNJUNGAN, $ID)
    {
        $nopen = DB::table('pendaftaran.kunjungan')->where('NOMOR', $KUNJUNGAN)->value('NOPEN');
        DB::table('medicalrecord.diagnosa')
            ->where('NOPEN', $nopen)
            ->where('ID', $ID)
            ->where('INA_GROUPER', 1)
            ->update(['STATUS' => 0]);

        return response()->json(['message' => 'Data diagnosa berhasil dihapus.'], 200);
    }

    // DIAGNOSA ICD 9 PROSEDUR / TINDAKAN
    public function getProsedur($kunjungan)
    {
        $nopen = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $kunjungan)
            ->value('NOPEN');

        if (!$nopen) {
            return response()->json([
                'message' => 'Kunjungan tidak ditemukan.',
            ], 404);
        }

        $data = DB::table('medicalrecord.prosedur as pro')
            ->select(
                'pro.ID',
                'pro.TINDAKAN',
                'pro.KODE as KODE_TINDAKAN',
                'mrc.STR as NAMA_TINDAKAN'
            )
            ->leftJoin('master.mrconso as mrc', function ($join) {
                $join->on('pro.KODE', '=', 'mrc.CODE')
                    ->whereNotIn('mrc.TTY', ['HT', 'PS'])
                    ->where('mrc.SAB', 'ICD9CM_2020');
            })
            ->where('pro.NOPEN', $nopen)
            ->where('pro.STATUS', 1)
            ->where('pro.INA_GROUPER', 1)
            ->get();

        return response()->json($data);
    }

    public function simpanProsedur(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'tindakan' => ['required', 'string'],
            ],
            [
                'tindakan.required' => 'Tindakan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $nopen = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $KUNJUNGAN)
            ->value('NOPEN');

        if (!$nopen) {
            return response()->json([
                'message' => 'Kunjungan tidak ditemukan.',
            ], 404);
        }

        DB::table('medicalrecord.prosedur')->insert([
            'NOPEN'          => $nopen,
            'TINDAKAN'       => $request->tindakan,
            'KODE'           => '',
            'SNOMED_CT_ID'   => '',
            'INACBG'         => 1,
            'MULTIPLICITY'   => 0,
            'TINDAKAN_OLEH'  => auth()->id(),
            'OLEH'           => auth()->id(),
            'TINDAKAN_TANGGAL' => now(),
            'TANGGAL'        => now(),
            'STATUS'         => 1,
            'INA_GROUPER'    => 1,
        ]);

        return response()->json([
            'message' => 'Data tindakan berhasil disimpan.',
        ], 200);
    }

    public function hapusProsedur($KUNJUNGAN, $ID)
    {
        $nopen = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $KUNJUNGAN)
            ->value('NOPEN');

        if (!$nopen) {
            return response()->json([
                'message' => 'Kunjungan tidak ditemukan.',
            ], 404);
        }

        $updated = DB::table('medicalrecord.prosedur')
            ->where('NOPEN', $nopen)
            ->where('ID', $ID)
            ->where('STATUS', 1)
            ->where('INA_GROUPER', 1)
            ->update([
                'STATUS' => 0,
            ]);

        if (!$updated) {
            return response()->json([
                'message' => 'Data tindakan tidak ditemukan atau sudah dihapus.',
            ], 404);
        }

        return response()->json([
            'message' => 'Data tindakan berhasil dihapus.',
        ], 200);
    }

    public function getRiwayatObstetri($kunjungan)
    {
        $data = DB::table('medicalrecord.riwayat_obstetri as ro')

            // Usia kehamilan
            ->leftJoin('master.referensi as uk', function ($join) {
                $join->on('ro.USIA_KEHAMILAN', '=', 'uk.ID')
                    ->where('uk.JENIS', 299)
                    ->where('uk.STATUS', 1);
            })

            // Jenis persalinan
            ->leftJoin('master.referensi as jp', function ($join) {
                $join->on('ro.JENIS_PERSALINAN', '=', 'jp.ID')
                    ->where('jp.JENIS', 300)
                    ->where('jp.STATUS', 1);
            })

            // Penyulit
            ->leftJoin('master.referensi as py', function ($join) {
                $join->on('ro.PENYULIT', '=', 'py.ID')
                    ->where('py.JENIS', 301)
                    ->where('py.STATUS', 1);
            })

            // Jenis kelamin
            ->leftJoin('master.referensi as jk', function ($join) {
                $join->on('ro.JENIS_KELAMIN', '=', 'jk.ID')
                ->where('jk.JENIS', 2)
                ->where('jk.STATUS', 1);
            })

            // Penolong
            ->leftJoin('master.referensi as pn', function ($join) {
                $join->on('ro.PENOLONG', '=', 'pn.ID')
                    ->where('pn.JENIS', 303)
                    ->where('pn.STATUS', 1);
            })

            // Tempat
            ->leftJoin('master.referensi as tp', function ($join) {
                $join->on('ro.TEMPAT', '=', 'tp.ID')
                    ->where('tp.JENIS', 304)
                    ->where('tp.STATUS', 1);
            })

            // Keadaan saat ini
            ->leftJoin('master.referensi as ks', function ($join) {
                $join->on('ro.KEADAAN_SAAT_INI', '=', 'ks.ID')
                    ->where('ks.JENIS', 302)
                    ->where('ks.STATUS', 1);
            })

            ->select(
                'ro.*',

                'uk.DESKRIPSI as USIA_KEHAMILAN_DESC',
                'jp.DESKRIPSI as JENIS_PERSALINAN_DESC',
                'py.DESKRIPSI as PENYULIT_DESC',
                'jk.DESKRIPSI as JENIS_KELAMIN_DESC',
                'pn.DESKRIPSI as PENOLONG_DESC',
                'tp.DESKRIPSI as TEMPAT_DESC',
                'ks.DESKRIPSI as KEADAAN_SAAT_INI_DESC'
            )

            ->where('ro.KUNJUNGAN', $kunjungan)
            ->where('ro.STATUS', 1)

            ->orderBy('ro.TAHUN', 'desc')
            ->orderBy('ro.ID', 'desc')

            ->get();

        return response()->json($data);
    }

    public function simpanRiwayatObstetri(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'tahun' => ['required', 'integer', 'min:1900', 'max:2100'],
                'usia_kehamilan' => ['required'],
                'jenis_persalinan' => ['nullable'],
                'penyulit' => ['nullable'],
                'penolong' => ['nullable'],
                'keterangan_penolong' => ['nullable'],
                'tempat' => ['nullable'],
                'keterangan_tempat' => ['nullable'],
                'jenis_kelamin' => ['nullable'],
                'berat_badan' => ['nullable', 'integer', 'min:0'],
                'keadaan_saat_ini' => ['required'],
            ],
            [
                'tahun.required' =>
                    'Tahun wajib diisi.',

                'usia_kehamilan.required' =>
                    'Usia kehamilan wajib diisi.',

                'jenis_persalinan.required' =>
                    'Jenis persalinan wajib diisi.',

                'penolong.required' =>
                    'Penolong wajib diisi.',

                'tempat.required' =>
                    'Tempat persalinan wajib diisi.',

                'jenis_kelamin.required' =>
                    'Jenis kelamin wajib diisi.',

                'berat_badan.required' =>
                    'Berat badan wajib diisi.',

                'keadaan_saat_ini.required' =>
                    'Keadaan saat ini wajib diisi.',
            ]
        );

        if ($validator->fails()) {

            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::table('medicalrecord.riwayat_obstetri')->insert([

            'KUNJUNGAN' =>
                $KUNJUNGAN,

            'TAHUN' =>
                $request->tahun,

            'USIA_KEHAMILAN' =>
                $request->usia_kehamilan,

            'JENIS_PERSALINAN' =>
                $request->jenis_persalinan ?? 0,

            'PENYULIT' =>
                $request->penyulit ?? 0,

            'PENOLONG' =>
                $request->penolong ?? 0,

            'KETERANGAN_PENOLONG' =>
                $request->keterangan_penolong ?? '',

            'TEMPAT' =>
                $request->tempat ?? 0,

            'KETERANGAN_TEMPAT' =>
                $request->keterangan_tempat ?? '',

            'JENIS_KELAMIN' =>
                $request->jenis_kelamin ?? 0,

            'BERAT_BADAN' =>
                $request->berat_badan ?? 0,

            'KEADAAN_SAAT_INI' =>
                $request->keadaan_saat_ini,

            'OLEH' =>
                auth()->id(),

            'STATUS' =>
                1,

            'DIBUAT_TANGGAL' =>
                now(),

        ]);

        return response()->json([
            'message' =>
                'Data riwayat obstetri berhasil disimpan.'
        ], 200);
    }

    public function hapusRiwayatObstetri($KUNJUNGAN, $ID)
    {
        DB::table('medicalrecord.riwayat_obstetri')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('ID', $ID)
            ->update([
                'STATUS' => 0
            ]);

        return response()->json([
            'message' =>
                'Data riwayat obstetri berhasil dihapus.'
        ], 200);
    }

    // SKRINING - SKRINING
    public function getSkriningNyeri($KUNJUNGAN)
    {
        $penilaianNyeri = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_nyeri',
            [
                'NYERI',
                'ONSET',
                'SKALA',
                'METODE',
                'SKOR1',
                'SKOR2',
                'SKOR3',
                'SKOR4',
                'SKOR5',
                'SKOR6',
                'PENCETUS',
                'GAMBARAN',
                'DURASI',
                'LOKASI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $penilaianNyeri
        ]);
    }

    public function simpanSkriningNyeri(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            // ==========================================
            // PENILAIAN / SKRINING NYERI
            // ==========================================
            $dataNyeri = [
                'NYERI'    => $request->sn_nyeri ?? 0,
                'ONSET'    => $request->sn_onset ?? 0,
                'SKALA'    => $request->sn_skala ?? 0,
                'METODE'   => $request->sn_metode ?? '',

                'SKOR1'    => 0,
                'SKOR2'    => 0,
                'SKOR3'    => 0,
                'SKOR4'    => 0,
                'SKOR5'    => 0,
                'SKOR6'    => 0,

                'PENCETUS' => $request->sn_pencetus ?? '',
                'GAMBARAN' => $request->sn_gambaran ?? '',
                'DURASI'   => $request->sn_durasi ?? '',
                'LOKASI'   => $request->sn_lokasi ?? '',

                'OLEH'     => auth()->id(),
                'STATUS'   => 1,
                'TANGGAL'  => now(),
            ];
            switch ((string) $request->sn_metode) {

                // BPS
                case '2':
                    $dataNyeri['SKOR1'] = $request->sn_bps_1 ?? 0;
                    $dataNyeri['SKOR2'] = $request->sn_bps_2 ?? 0;
                    $dataNyeri['SKOR3'] = $request->sn_bps_3 ?? 0;
                    break;

                // NIPS
                case '3':
                    $dataNyeri['SKOR1'] = $request->sn_nips_1 ?? 0;
                    $dataNyeri['SKOR2'] = $request->sn_nips_2 ?? 0;
                    $dataNyeri['SKOR3'] = $request->sn_nips_3 ?? 0;
                    $dataNyeri['SKOR4'] = $request->sn_nips_4 ?? 0;
                    $dataNyeri['SKOR5'] = $request->sn_nips_5 ?? 0;
                    $dataNyeri['SKOR6'] = $request->sn_nips_6 ?? 0;
                    break;

                // FLACC
                case '4':
                    $dataNyeri['SKOR1'] = $request->sn_flacc_1 ?? 0;
                    $dataNyeri['SKOR2'] = $request->sn_flacc_2 ?? 0;
                    $dataNyeri['SKOR3'] = $request->sn_flacc_3 ?? 0;
                    $dataNyeri['SKOR4'] = $request->sn_flacc_4 ?? 0;
                    $dataNyeri['SKOR5'] = $request->sn_flacc_5 ?? 0;
                    break;

                // NRS / VAS
                    // Tidak perlu SKOR1-SKOR6
                    case '1':
                    case '5':
                    default:
                    break;
            }
            DB::table('medicalrecord.penilaian_nyeri')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    $dataNyeri
                );

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Nyeri berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Nyeri gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // SKRINING - SKRINING
    public function getSkriningNyeriTransfer(
        Request $request,
        $kunjungan
    ) {
        $transfer = (int) $request->input('transfer');

        // Validasi transfer
        if (!in_array($transfer, [1, 2], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter transfer tidak valid.',
                'data' => null
            ], 422);
        }

        $data = DB::table('medicalrecord.penilaian_nyeri_transfer')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('TRANSFER', $transfer)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    public function simpanSkriningNyeriTransfer(
        Request $request,
        $kunjungan
    ) {
        $request->validate([
            'NOKUNJ' => 'required',
            'transfer' => 'required|in:1,2',
        ]);

        $transfer = (int) $request->input('transfer');

        /*
        |--------------------------------------------------------------------------
        | Pastikan NOKUNJ dari URL dan request sama
        |--------------------------------------------------------------------------
        */

        if ($kunjungan !== $request->NOKUNJ) {
            return response()->json([
                'status' => false,
                'message' => 'Nomor kunjungan tidak sesuai.'
            ], 422);
        }


        /*
        |--------------------------------------------------------------------------
        | Ambil data berdasarkan metode
        |--------------------------------------------------------------------------
        */

        $metode = $request->input('sn_metode');


        /*
        |--------------------------------------------------------------------------
        | SKOR
        |--------------------------------------------------------------------------
        |
        | SKOR1 - SKOR6 disesuaikan dengan metode yang digunakan.
        |
        */

        $skor1 = null;
        $skor2 = null;
        $skor3 = null;
        $skor4 = null;
        $skor5 = null;
        $skor6 = null;


        switch ((string) $metode) {

            // ======================================================
            // BPS
            // ======================================================

            case '2':

                $skor1 = $request->input('sn_bps_1');
                $skor2 = $request->input('sn_bps_2');
                $skor3 = $request->input('sn_bps_3');

                break;


            // ======================================================
            // NIPS
            // ======================================================

            case '3':

                $skor1 = $request->input('sn_nips_1');
                $skor2 = $request->input('sn_nips_2');
                $skor3 = $request->input('sn_nips_3');
                $skor4 = $request->input('sn_nips_4');
                $skor5 = $request->input('sn_nips_5');
                $skor6 = $request->input('sn_nips_6');

                break;


            // ======================================================
            // FLACC
            // ======================================================

            case '4':

                $skor1 = $request->input('sn_flacc_1');
                $skor2 = $request->input('sn_flacc_2');
                $skor3 = $request->input('sn_flacc_3');
                $skor4 = $request->input('sn_flacc_4');
                $skor5 = $request->input('sn_flacc_5');

                break;


            // ======================================================
            // NRS / VAS
            // ======================================================

            case '1':
            case '5':

                // Untuk NRS/VAS skor disimpan di SKALA
                break;
        }


        /*
        |--------------------------------------------------------------------------
        | DATA YANG DISIMPAN
        |--------------------------------------------------------------------------
        */

        $data = [

            'NYERI' => $request->input('sn_nyeri'),

            'ONSET' => $request->input('sn_onset'),

            'SKALA' => $request->input('sn_skala'),

            'METODE' => $metode,

            'SKOR1' => $skor1,
            'SKOR2' => $skor2,
            'SKOR3' => $skor3,
            'SKOR4' => $skor4,
            'SKOR5' => $skor5,
            'SKOR6' => $skor6,

            'PENCETUS' => $request->input('sn_pencetus'),

            'GAMBARAN' => $request->input('sn_gambaran'),

            'DURASI' => $request->input('sn_durasi'),

            'LOKASI' => $request->input('sn_lokasi'),

            'OLEH' => auth()->id(),

            'STATUS' => 1,
        ];


        /*
        |--------------------------------------------------------------------------
        | UPDATE / INSERT
        |--------------------------------------------------------------------------
        |
        | Yang menjadi identitas data:
        |
        | KUNJUNGAN + TRANSFER
        |
        | Jadi:
        |
        | kunjungan A + transfer 1
        | kunjungan A + transfer 2
        |
        | merupakan dua data yang berbeda.
        |
        */

        DB::table('medicalrecord.penilaian_nyeri_transfer')
            ->updateOrInsert(

                [
                    'KUNJUNGAN' => $request->NOKUNJ,
                    'TRANSFER' => $transfer,
                ],

                $data
            );


        return response()->json([
            'status' => true,
            'message' => 'Data Skrining Nyeri Transfer berhasil disimpan.'
        ]);
    }

    public function getSkriningDekubitus($KUNJUNGAN)
    {
        $dekubitus = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_dekubitus',
            [
                'KONDISI_FISIK',
                'KESADARAN',
                'AKTIVITAS',
                'MOBILITAS',
                'INKONTINENSIA',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $dekubitus
        ]);
    }

    public function simpanSkriningDekubitus(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
                'decu_1' => 'nullable|integer|min:0|max:4',
                'decu_2' => 'nullable|integer|min:0|max:4',
                'decu_3' => 'nullable|integer|min:0|max:4',
                'decu_4' => 'nullable|integer|min:0|max:4',
                'decu_5' => 'nullable|integer|min:0|max:4',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
                'decu_1.integer' => 'Nilai kondisi fisik tidak valid.',
                'decu_2.integer' => 'Nilai kesadaran tidak valid.',
                'decu_3.integer' => 'Nilai aktivitas tidak valid.',
                'decu_4.integer' => 'Nilai mobilitas tidak valid.',
                'decu_5.integer' => 'Nilai inkontinensia tidak valid.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            $data = [
                'KONDISI_FISIK' => (int) ($request->decu_1 ?? 0),
                'KESADARAN' => (int) ($request->decu_2 ?? 0),
                'AKTIVITAS' => (int) ($request->decu_3 ?? 0),
                'MOBILITAS' => (int) ($request->decu_4 ?? 0),
                'INKONTINENSIA' => (int) ($request->decu_5 ?? 0),
                'OLEH' => auth()->id(),
                'STATUS' => 1,
                'TANGGAL' => now(),
            ];

            DB::table('medicalrecord.penilaian_dekubitus')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ,
                    ],
                    $data
                );

            DB::commit();

            $skor =
                $data['KONDISI_FISIK'] +
                $data['KESADARAN'] +
                $data['AKTIVITAS'] +
                $data['MOBILITAS'] +
                $data['INKONTINENSIA'];

            if ($skor <= 11) {
                $kategori = 'Peningkatan Risiko';
                $keterangan = 'Risiko 50x lebih besar terjadinya ulkus decubitus.';
            } elseif ($skor <= 13) {
                $kategori = 'Risiko Sedang';
                $keterangan = 'Pasien memiliki risiko sedang terjadinya ulkus decubitus.';
            } elseif ($skor === 14) {
                $kategori = 'Risiko Tinggi';
                $keterangan = 'Risiko tinggi terjadinya ulkus decubitus.';
            } else {
                $kategori = 'Risiko Kecil';
                $keterangan = 'Risiko kecil terjadinya ulkus decubitus.';
            }

            return response()->json([
                'status' => true,
                'message' => 'Skrining Dekubitus berhasil disimpan.',
                'data' => [
                    'skor_s_decu' => $skor,
                    'kategori_s_decu' => $kategori,
                    'keterangan_s_decu' => $keterangan,
                ],
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Skrining Dekubitus gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningResikoJatuhGetUpAndGo($KUNJUNGAN)
    {
        $getUpAndGo = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_getup_and_go',
            [
                'CARA_BERJALAN_PASIEN',
                'FAKTOR_RESIKO',
                'OBAT_YANG_DIMINUM',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $getUpAndGo
        ]);
    }

    public function simpanSkriningResikoJatuhGetUpAndGo(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $getUpAndGoFields = [
                'gtg_cara_berjalan',
                'gtg_faktor_resiko',
                'gtg_obat',
            ];

            if ($this->isFieldEmpty($request, $getUpAndGoFields)) {

                // Semua kosong → nonaktifkan data lama
                DB::table('medicalrecord.penilaian_getup_and_go')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.penilaian_getup_and_go')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'CARA_BERJALAN_PASIEN' => $request->input('gtg_cara_berjalan') ?? 0,
                        'FAKTOR_RESIKO'        => $request->input('gtg_faktor_resiko') ?? 0,
                        'OBAT_YANG_DIMINUM'    => $request->input('gtg_obat') ?? 0,
                        'TANGGAL'              => now(),
                        'OLEH'                 => auth()->id(),
                        'STATUS'               => 1,
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Resiko Jatuh Get Up and Go berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Resiko Jatuh Get Up and Go gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningResikoJatuhHumptyDumpty($KUNJUNGAN)
    {
        $humptyDumpty = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_skala_humpty_dumpty',
            [
                'UMUR',
                'JENIS_KELAMIN',
                'DIAGNOSA',
                'GANGGUAN_KONGNITIF',
                'FAKTOR_LINGKUNGAN',
                'RESPON',
                'PENGGUNAAN_OBAT',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $humptyDumpty
        ]);
    }

    public function simpanSkriningResikoJatuhHumptyDumpty(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $humptyFields = [
                'rj_usia',
                'rj_jk',
                'rj_hd_1',
                'rj_hd_2',
                'rj_hd_3',
                'rj_hd_4',
                'rj_hd_5',
            ];

            if ($this->isFieldEmpty($request, $humptyFields)) {

                // Semua kosong → hapus skrining lama
                DB::table('medicalrecord.penilaian_skala_humpty_dumpty')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.penilaian_skala_humpty_dumpty')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'UMUR'               => $request->input('rj_usia') ?? 0,
                        'JENIS_KELAMIN'      => $request->input('rj_jk') ?? 0,
                        'DIAGNOSA'           => $request->input('rj_hd_1') ?? 0,
                        'GANGGUAN_KONGNITIF' => $request->input('rj_hd_2') ?? 0,
                        'FAKTOR_LINGKUNGAN'  => $request->input('rj_hd_3') ?? 0,
                        'RESPON'             => $request->input('rj_hd_4') ?? 0,
                        'PENGGUNAAN_OBAT'    => $request->input('rj_hd_5') ?? 0,
                        'TANGGAL'            => now(),
                        'OLEH'               => auth()->id(),
                        'STATUS'             => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Resiko Jatuh berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Resiko Jatuh gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningResikoJatuhSkalaMorse($KUNJUNGAN)
    {
        $morse = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_skala_morse',
            [
                'RIWAYAT_JATUH',
                'DIAGNOSIS',
                'ALAT_BANTU',
                'HEPARIN',
                'GAYA_BERJALAN',
                'KESADARAN',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $morse
        ]);
    }

    public function simpanSkriningResikoJatuhSkalaMorse(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $morseFields = [
                'rj_sm_1',
                'rj_sm_2',
                'rj_sm_3',
                'rj_sm_4',
                'rj_sm_5',
                'rj_sm_6',
            ];

            if ($this->isFieldEmpty($request, $morseFields)) {

                // Semua kosong → hapus skrining lama
                DB::table('medicalrecord.penilaian_skala_morse')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.penilaian_skala_morse')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'RIWAYAT_JATUH' => $request->input('rj_sm_1') ?? 0,
                        'DIAGNOSIS'     => $request->input('rj_sm_2') ?? 0,
                        'ALAT_BANTU'    => $request->input('rj_sm_3') ?? 0,
                        'HEPARIN'       => $request->input('rj_sm_4') ?? 0,
                        'GAYA_BERJALAN' => $request->input('rj_sm_5') ?? 0,
                        'KESADARAN'     => $request->input('rj_sm_6') ?? 0,
                        'TANGGAL'       => now(),
                        'OLEH'          => auth()->id(),
                        'STATUS'        => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Resiko Jatuh berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Resiko Jatuh gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningResikoJatuhEPFRA($KUNJUNGAN)
    {
        $epfra = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_epfra',
            [
                'USIA',
                'STATUS_MENTAL',
                'ELIMINASI',
                'MEDIKASI',
                'DIAGNOSIS',
                'AMBULASI',
                'NUTRISI',
                'GANGGUAN_TIDUR',
                'RIWAYAT_JATUH',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $epfra
        ]);
    }

    public function simpanSkriningResikoJatuhEPFRA(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $epfraFields = [
                'rj_epfra_usia',
                'rj_epfra_1',
                'rj_epfra_2',
                'rj_epfra_3',
                'rj_epfra_4',
                'rj_epfra_5',
                'rj_epfra_6',
                'rj_epfra_7',
                'rj_epfra_8',
            ];

            if ($this->isFieldEmpty($request, $epfraFields)) {

                // Semua kosong → hapus skrining lama
                DB::table('medicalrecord.penilaian_epfra')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.penilaian_epfra')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'USIA'           => $request->input('rj_epfra_usia') ?? 0,
                        'STATUS_MENTAL'  => $request->input('rj_epfra_1') ?? 0,
                        'ELIMINASI'      => $request->input('rj_epfra_2') ?? 0,
                        'MEDIKASI'       => $request->input('rj_epfra_3') ?? 0,
                        'DIAGNOSIS'      => $request->input('rj_epfra_4') ?? 0,
                        'AMBULASI'       => $request->input('rj_epfra_5') ?? 0,
                        'NUTRISI'        => $request->input('rj_epfra_6') ?? 0,
                        'GANGGUAN_TIDUR' => $request->input('rj_epfra_7') ?? 0,
                        'RIWAYAT_JATUH'  => $request->input('rj_epfra_8') ?? 0,
                        'TANGGAL'        => now(),
                        'OLEH'           => auth()->id(),
                        'STATUS'         => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Resiko Jatuh berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Resiko Jatuh gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningGiziMust($KUNJUNGAN)
    {
        $must = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.permasalahan_gizi',
            [
                'BERAT_BADAN_SIGNIFIKAN',
                'PERUBAHAN_BERAT_BADAN',
                'INTAKE_MAKANAN',
                'KONDISI_KHUSUS',
                'SKOR',
                'STATUS_SKOR',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $must
        ]);
    }

    public function simpanSkriningGiziMust(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $mustFields = [
                'sgd1',
                'sgd1_c',
                'sgd2',
                'sgd3',
            ];

            if ($this->isFieldEmpty($request, $mustFields)) {

                // Semua kosong → hapus skrining lama
                DB::table('medicalrecord.permasalahan_gizi')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.permasalahan_gizi')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'BERAT_BADAN_SIGNIFIKAN' => $request->input('sgd1') ?? 0,
                        'PERUBAHAN_BERAT_BADAN'  => $request->input('sgd1_c') ?? 0,
                        'INTAKE_MAKANAN'         => $request->input('sgd2') ?? 0,
                        'KONDISI_KHUSUS'         => $request->input('sgd3') ?? 0,
                        'SKOR'                   => $request->input('skor_sgd') ?? 0,
                        'STATUS_SKOR'            => 1,
                        'TANGGAL'               => now(),
                        'OLEH'                   => auth()->id(),
                        'STATUS'                 => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Gizi berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Gizi gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getSkriningGiziStrongKid($KUNJUNGAN)
    {
        $strongkid = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.penilaian_strong_kid',
            [
                'TAMPAK_KURUS',
                'PENURUNAN_BERAT_BADAN',
                'DIARE_INTAKE_MAKANAN',
                'RESIKO_MALNUTRISI',
                'SKOR',
                'STATUS_SKOR',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $strongkid
        ]);
    }

    public function simpanSkriningGiziStrongKid(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            $strongKidFields = [
                'sga1',
                'sga2',
                'sga3',
                'sga4',
            ];

            if ($this->isFieldEmpty($request, $strongKidFields)) {

                // Semua kosong → hapus skrining lama
                DB::table('medicalrecord.penilaian_strong_kid')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->update([
                        'OLEH'   => auth()->id(),
                        'STATUS' => 0,
                    ]);

            } else {

                DB::table('medicalrecord.penilaian_strong_kid')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'TAMPAK_KURUS'          => $request->input('sga1') ?? 0,
                        'PENURUNAN_BERAT_BADAN' => $request->input('sga2') ?? 0,
                        'DIARE_INTAKE_MAKANAN'  => $request->input('sga3') ?? 0,
                        'RESIKO_MALNUTRISI'     => $request->input('sga4') ?? 0,
                        'SKOR'                  => $request->input('skor_sga') ?? 0,
                        'STATUS_SKOR'           => 1,
                        'TANGGAL'               => now(),
                        'OLEH'                  => auth()->id(),
                        'STATUS'                => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Skrining Gizi berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Skrining Gizi gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getPengkajianUlangResikoJatuhHumptyDumpty($kunjungan)
    {
        $data = DB::table('medicalrecord.sirmed_pengkajian_ulang_humpty_dumpty AS spuhd')
                ->leftJoin('aplikasi.pengguna AS pe','pe.ID','=','spuhd.OLEH')
                ->select(DB::raw('master.getNamaLengkapPegawai(pe.NIP) AS NAMAUSER'),'spuhd.*')
                ->where('spuhd.KUNJUNGAN', $kunjungan)
                ->where('spuhd.STATUS', 1)
                ->orderByDesc('spuhd.TANGGAL')
                ->get();

        /*
         * Mapping label berdasarkan value yang ada
         * di option Blade.
         */
        $usia = [
            4 => '< 3 tahun',
            3 => '3 - 7 tahun',
            2 => '7 - 13 tahun',
            1 => '≥ 13 tahun',
        ];

        $jenisKelamin = [
            2 => 'Laki-laki',
            1 => 'Perempuan',
        ];

        $diagnosa = [
            4 => 'Diagnosa neurologi',
            3 => 'Perubahan oksigenasi',
            2 => 'Gangguan perilaku/psikiatri',
            1 => 'Diagnosis lainnya',
        ];

        $gangguanKognitif = [
            3 => 'Tidak menyadari keterbatasan dirinya',
            2 => 'Lupa akan adanya keterbatasan',
            1 => 'Orientasi baik terhadap diri sendiri',
        ];

        $faktorLingkungan = [
            4 => 'Riwayat jatuh / bayi diletakkan di tempat tidur dewasa',
            3 => 'Pasien menggunakan alat bantu / bayi diletakkan dalam tempat tidur bayi / perabot rumah',
            2 => 'Pasien diletakkan di tempat tidur',
            1 => 'Area di luar rumah sakit',
        ];

        $pembedahan = [
            3 => 'Dalam 24 jam',
            2 => 'Dalam 48 jam',
            1 => '> 48 jam atau tidak menjalani pembedahan / sedasi / anestesi',
        ];

        $medikamentosa = [
            3 => 'Penggunaan multipel',
            2 => 'Penggunaan salah satu obat',
            1 => 'Penggunaan medikasi lainnya / tidak ada medikasi',
        ];

        /*
         * Tambahkan label ke setiap data.
         */
        $data->transform(function ($item) use (
            $usia,
            $jenisKelamin,
            $diagnosa,
            $gangguanKognitif,
            $faktorLingkungan,
            $pembedahan,
            $medikamentosa
        ) {

            $item->USIA_LABEL =
                $usia[(int) $item->USIA] ?? '-';

            $item->JENIS_KELAMIN_LABEL =
                $jenisKelamin[(int) $item->JENIS_KELAMIN] ?? '-';

            $item->DIAGNOSA_LABEL =
                $diagnosa[(int) $item->DIAGNOSA] ?? '-';

            $item->GANGGUAN_KOGNITIF_LABEL =
                $gangguanKognitif[(int) $item->GANGGUAN_KOGNITIF] ?? '-';

            $item->FAKTOR_LINGKUNGAN_LABEL =
                $faktorLingkungan[(int) $item->FAKTOR_LINGKUNGAN] ?? '-';

            $item->PEMBEDAHAN_SEDASI_ANESTESI_LABEL =
                $pembedahan[(int) $item->PEMBEDAHAN_SEDASI_ANESTESI] ?? '-';

            $item->PENGGUNAAN_MEDIKAMENTOSA_LABEL =
                $medikamentosa[(int) $item->PENGGUNAAN_MEDIKAMENTOSA] ?? '-';

            $item->TANGGAL_FORMATTED =
                $item->TANGGAL
                    ? date(
                        'd-m-Y H:i:s',
                        strtotime($item->TANGGAL)
                    )
                    : '-';

            /*
             * Sementara OLEH ditampilkan sebagai ID user.
             *
             * Kalau nanti mau nama user,
             * bagian ini bisa diganti JOIN.
             */
            $item->NAMA_USER = $item->NAMAUSER;

            /*
             * Kategori risiko.
             */
            $skor = (int) $item->SKOR;
            if ($skor >= 7 && $skor <= 11) {
                $item->KATEGORI =
                    'Risiko Rendah (RR)';
            } elseif ($skor >= 12) {
                $item->KATEGORI =
                    'Risiko Tinggi (RT)';
            } else {
                $item->KATEGORI = '-';
            }
            return $item;
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function simpanPengkajianUlangResikoJatuhHumptyDumpty(Request $request, $kunjungan)
    {
        $validated = $request->validate([
            'purj_usia' => [
                'required',
                'integer',
                'in:1,2,3,4'
            ],
            'purj_jk' => [
                'required',
                'integer',
                'in:1,2'
            ],
            'purj_diagnosa' => [
                'required',
                'integer',
                'in:1,2,3,4'
            ],
            'purj_gangguan_kognitif' => [
                'required',
                'integer',
                'in:1,2,3'
            ],
            'purj_faktor_lingkungan' => [
                'required',
                'integer',
                'in:1,2,3,4'
            ],
            'purj_pembedahan_sedasi_anestesi' => [
                'required',
                'integer',
                'in:1,2,3'
            ],
            'purj_penggunaan_medikamentosa' => [
                'required',
                'integer',
                'in:1,2,3'
            ],
        ]);

        // ======================================================
        // HITUNG SKOR
        // ======================================================
        $skor =
            (int) $validated['purj_usia']
            + (int) $validated['purj_jk']
            + (int) $validated['purj_diagnosa']
            + (int) $validated['purj_gangguan_kognitif']
            + (int) $validated['purj_faktor_lingkungan']
            + (int) $validated['purj_pembedahan_sedasi_anestesi']
            + (int) $validated['purj_penggunaan_medikamentosa'];

        // ======================================================
        // KATEGORI
        // ======================================================
        if ($skor >= 7 && $skor <= 11) {
            $kategori =
                'Risiko Rendah (RR)';
        } elseif ($skor >= 12) {
            $kategori =
                'Risiko Tinggi (RT)';
        } else {
            $kategori = '-';
        }

        // ======================================================
        // USER
        // ======================================================
        $oleh = Auth::id();

        // ======================================================
        // INSERT
        // ======================================================
        $id = DB::table(
            'medicalrecord.sirmed_pengkajian_ulang_humpty_dumpty'
        )->insertGetId([
            'KUNJUNGAN' => $kunjungan,
            'USIA' => $validated['purj_usia'],
            'JENIS_KELAMIN' => $validated['purj_jk'],
            'DIAGNOSA' => $validated['purj_diagnosa'],
            'GANGGUAN_KOGNITIF' => $validated['purj_gangguan_kognitif'],
            'FAKTOR_LINGKUNGAN' => $validated['purj_faktor_lingkungan'],
            'PEMBEDAHAN_SEDASI_ANESTESI' => $validated['purj_pembedahan_sedasi_anestesi'],
            'PENGGUNAAN_MEDIKAMENTOSA' => $validated['purj_penggunaan_medikamentosa'],
            'SKOR' => $skor,
            'OLEH' => $oleh,
            'STATUS' => 1,
            'TANGGAL' => now(),
        ]);

        // ======================================================
        // RESPONSE
        // ======================================================
        return response()->json([
            'status' => true,
            'message' => 'Pengkajian ulang Humpty Dumpty berhasil disimpan.',
            'data' => [
                'ID' =>
                    $id,
                'SKOR' =>
                    $skor,
                'KATEGORI' =>
                    $kategori,
            ],
        ], 201);
    }

    public function hapusPengkajianUlangResikoJatuhHumptyDumpty(string $kunjungan, int $id)
    {
        $updated = DB::table(
            'medicalrecord.sirmed_pengkajian_ulang_humpty_dumpty'
        )
            ->where('ID', $id)
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->update([
                'STATUS' => 0,
            ]);

        if (!$updated) {
            return response()->json([
                'status' => false,
                'message' =>
                    'Data pengkajian tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Data pengkajian berhasil dihapus.',
        ]);
    }

    public function getPengkajianUlangResikoJatuhSkalaMorse($kunjungan)
    {
        $data = DB::table('medicalrecord.sirmed_pengkajian_ulang_skala_morse AS spm')
                ->leftJoin('aplikasi.pengguna AS pe','pe.ID','=','spm.OLEH')
                ->select(DB::raw('master.getNamaLengkapPegawai(pe.NIP) AS NAMAUSER'),'spm.*')
                ->where('spm.KUNJUNGAN', $kunjungan)
                ->where('spm.STATUS', 1)
                ->orderByDesc('spm.TANGGAL')
                ->get();

        /*
        * Mapping label berdasarkan value
        * yang ada di option Blade.
        */
        $riwayatJatuh = [
            0 => 'Tidak',
            25 => 'Ya',
        ];

        $diagnosisSekunder = [
            0 => 'Tidak',
            15 => 'Ya',
        ];

        $alatBantuJalan = [
            0 => 'Tidak ada / Bed rest / Dibantu perawat',
            15 => 'Kruk / Tongkat / Walker',
            30 => 'Berpegangan pada furniture',
        ];

        $terapiIv = [
            0 => 'Tidak',
            20 => 'Ya',
        ];

        $gayaBerjalan = [
            0 => 'Normal / Bed rest / Immobilisasi',
            10 => 'Lemah',
            20 => 'Terganggu',
        ];

        $statusMental = [
            0 => 'Menyadari kemampuan sendiri',
            15 => 'Lupa keterbatasan / Overestimate kemampuan',
        ];

        /*
        * Tambahkan label ke setiap data.
        */
        $data->transform(function ($item) use (
            $riwayatJatuh,
            $diagnosisSekunder,
            $alatBantuJalan,
            $terapiIv,
            $gayaBerjalan,
            $statusMental
        ) {

            $item->RIWAYAT_JATUH_LABEL =
                $riwayatJatuh[(int) $item->RIWAYAT_JATUH] ?? '-';

            $item->DIAGNOSIS_SEKUNDER_LABEL =
                $diagnosisSekunder[(int) $item->DIAGNOSIS_SEKUNDER] ?? '-';

            $item->ALAT_BANTU_JALAN_LABEL =
                $alatBantuJalan[(int) $item->ALAT_BANTU_JALAN] ?? '-';

            $item->TERAPI_IV_LABEL =
                $terapiIv[(int) $item->TERAPI_IV] ?? '-';

            $item->GAYA_BERJALAN_LABEL =
                $gayaBerjalan[(int) $item->GAYA_BERJALAN] ?? '-';

            $item->STATUS_MENTAL_LABEL =
                $statusMental[(int) $item->STATUS_MENTAL] ?? '-';

            $item->TANGGAL_FORMATTED =
                $item->TANGGAL
                    ? date(
                        'd-m-Y H:i:s',
                        strtotime($item->TANGGAL)
                    )
                    : '-';

            /*
            * Nama user.
            */
            $item->NAMA_USER = $item->NAMAUSER;

            /*
            * Kategori risiko Skala Morse.
            */
            $skor = (int) $item->SKOR;

            if ($skor >= 0 && $skor <= 24) {
                $item->KATEGORI =
                    'Risiko Rendah (RR)';
            } elseif ($skor >= 25 && $skor <= 44) {
                $item->KATEGORI =
                    'Risiko Sedang (RS)';
            } elseif ($skor >= 45) {
                $item->KATEGORI =
                    'Risiko Tinggi (RT)';
            } else {
                $item->KATEGORI = '-';
            }

            return $item;
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }


    public function simpanPengkajianUlangResikoJatuhSkalaMorse(
        Request $request,
        $kunjungan
    ) {
        $validated = $request->validate([
            'mfsd_riwayat_jatuh' => [
                'required',
                'integer',
                'in:0,25'
            ],
            'mfsd_diagnosis_sekunder' => [
                'required',
                'integer',
                'in:0,15'
            ],
            'mfsd_alat_bantu_jalan' => [
                'required',
                'integer',
                'in:0,15,30'
            ],
            'mfsd_terapi_iv' => [
                'required',
                'integer',
                'in:0,20'
            ],
            'mfsd_gaya_berjalan' => [
                'required',
                'integer',
                'in:0,10,20'
            ],
            'mfsd_status_mental' => [
                'required',
                'integer',
                'in:0,15'
            ],
        ]);

        // ======================================================
        // HITUNG SKOR
        // ======================================================
        $skor =
            (int) $validated['mfsd_riwayat_jatuh']
            + (int) $validated['mfsd_diagnosis_sekunder']
            + (int) $validated['mfsd_alat_bantu_jalan']
            + (int) $validated['mfsd_terapi_iv']
            + (int) $validated['mfsd_gaya_berjalan']
            + (int) $validated['mfsd_status_mental'];

        // ======================================================
        // KATEGORI
        // ======================================================
        if ($skor >= 0 && $skor <= 24) {
            $kategori =
                'Risiko Rendah (RR)';
        } elseif ($skor >= 25 && $skor <= 44) {
            $kategori =
                'Risiko Sedang (RS)';
        } elseif ($skor >= 45) {
            $kategori =
                'Risiko Tinggi (RT)';
        } else {
            $kategori = '-';
        }

        // ======================================================
        // USER
        // ======================================================
        $oleh = Auth::id();

        // ======================================================
        // INSERT
        // ======================================================
        $id = DB::table(
            'medicalrecord.sirmed_pengkajian_ulang_skala_morse'
        )->insertGetId([
            'KUNJUNGAN' => $kunjungan,
            'RIWAYAT_JATUH' => $validated['mfsd_riwayat_jatuh'],
            'DIAGNOSIS_SEKUNDER' => $validated['mfsd_diagnosis_sekunder'],
            'ALAT_BANTU_JALAN' => $validated['mfsd_alat_bantu_jalan'],
            'TERAPI_IV' => $validated['mfsd_terapi_iv'],
            'GAYA_BERJALAN' => $validated['mfsd_gaya_berjalan'],
            'STATUS_MENTAL' => $validated['mfsd_status_mental'],
            'SKOR' => $skor,
            'OLEH' => $oleh,
            'STATUS' => 1,
            'TANGGAL' => now(),
        ]);

        // ======================================================
        // RESPONSE
        // ======================================================
        return response()->json([
            'status' => true,
            'message' =>
                'Pengkajian ulang Skala Morse berhasil disimpan.',
            'data' => [
                'ID' =>
                    $id,
                'SKOR' =>
                    $skor,
                'KATEGORI' =>
                    $kategori,
            ],
        ], 201);
    }


    public function hapusPengkajianUlangResikoJatuhSkalaMorse(
        string $kunjungan,
        int $id
    ) {
        $updated = DB::table(
            'medicalrecord.sirmed_pengkajian_ulang_skala_morse'
        )
            ->where('ID', $id)
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->update([
                'STATUS' => 0,
            ]);

        if (!$updated) {
            return response()->json([
                'status' => false,
                'message' =>
                    'Data pengkajian tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' =>
                'Data pengkajian berhasil dihapus.',
        ]);
    }

    function getHubunganStatusPsikososial($KUNJUNGAN)
    {
        $refPasien = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin('pendaftaran.pendaftaran AS pd', 'pd.NOMOR', '=', 'pk.NOPEN')
            ->leftJoin('master.pasien AS p', 'p.NORM', '=', 'pd.NORM')
            ->leftJoin('master.referensi AS ag', function ($join) {
                $join->on('ag.ID', '=', 'p.AGAMA')
                    ->where('ag.JENIS', '=', '1');
            })
            ->leftJoin('master.referensi AS kj', function ($join) {
                $join->on('kj.ID', '=', 'p.PEKERJAAN')
                    ->where('kj.JENIS', '=', '4');
            })
            ->leftJoin('master.dokter AS dok', 'dok.ID', '=', 'pk.DPJP')
            ->select('pd.TANGGAL AS TGL_KEDATANGAN','dok.ID', DB::raw('master.getNamaLengkapPegawai(dok.NIP) AS NAMADOKTER'), 'ag.DESKRIPSI AS AGAMA', 'kj.DESKRIPSI AS PEKERJAAN')
            ->where('pk.NOMOR', $KUNJUNGAN)
            ->first();

        $hubspsi = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.kondisi_sosial',
            [
                    'TIDAK_ADA_KELAINAN',
                    'MARAH',
                    'CEMAS',
                    'TAKUT',
                    'SEDIH',
                    'BUNUH_DIRI',
                    'LAINNYA',

                    'STATUS_MENTAL',
                    'MASALAH_PERILAKU',
                    'PERILAKU_KEKERASAN_DIALAMI_SEBELUMNYA',

                    'HUBUNGAN_PASIEN_DENGAN_KELUARGA',
                    'TEMPAT_TINGGAL',
                    'TEMPAT_TINGGAL_LAINNYA',

                    'KEBIASAAN_BERIBADAH_TERATUR',
                    'NILAI_KEPERCAYAAN',
                    'NILAI_KEPERCAYAAN_DESKRIPSI',
                    'PENGAMBIL_KEPUTUSAN_DALAM_KELUARGA',

                    'PENGHASILAN_PERBULAN',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $hubspsi,
            'ref' => $refPasien
        ]);
    }

    function simpanHubunganStatusPsikososial(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.kondisi_sosial')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    // Status Psikologi
                    'TIDAK_ADA_KELAINAN' => $request->tak ? 1 : 0,
                    'MARAH'              => $request->marah ? 1 : 0,
                    'CEMAS'              => $request->cemas ? 1 : 0,
                    'TAKUT'              => $request->takut ? 1 : 0,
                    'SEDIH'              => $request->sedih ? 1 : 0,
                    'BUNUH_DIRI'         => $request->bundir ? 1 : 0,
                    'LAINNYA'            => $request->pse_lain ?? '',

                    // Status Mental
                    'STATUS_MENTAL'                         => $request->sm ?? 0,
                    'MASALAH_PERILAKU'                      => $request->sm2_lain ?? '',
                    'PERILAKU_KEKERASAN_DIALAMI_SEBELUMNYA' => $request->sm3_lain ?? '',

                    // Hubungan Sosial
                    'HUBUNGAN_PASIEN_DENGAN_KELUARGA' => $request->hub ?? 0,
                    'TEMPAT_TINGGAL'                  => $request->tinggal ?? 0,
                    'TEMPAT_TINGGAL_LAINNYA'          => $request->tinggal_lain ?? '',

                    // Spiritual
                    'KEBIASAAN_BERIBADAH_TERATUR' => $request->kbt ?? 0,
                    'NILAI_KEPERCAYAAN'           => $request->nk ?? 0,
                    'NILAI_KEPERCAYAAN_DESKRIPSI' => $request->nk_lain ?? '',
                    'PENGAMBIL_KEPUTUSAN_DALAM_KELUARGA' => $request->pk ?? '',

                    // Ekonomi
                    'PENGHASILAN_PERBULAN' => $request->hasil ?? 0,

                    // Audit
                    'OLEH'    => auth()->id(),
                    'STATUS'  => 1,
                    'TANGGAL' => now(),
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Hubungan Status Psikososial berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Hubungan Status Psikososial gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getHubunganStatusFungsional(string $kunjungan)
    {
        $data = DB::table('medicalrecord.status_fungsional')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'data' => $data,
        ]);
    }

    public function simpanHubunganStatusFungsional(
        Request $request,
        string $kunjungan
    ) {
        $alatBantu = $request->input('alat_bantu_fungsional');

        DB::table('medicalrecord.status_fungsional')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan,
                ],
                [
                    // Alat bantu
                    'TANPA_ALAT_BANTU' => $alatBantu === 'tanpa' ? 1 : 0,
                    'TONGKAT'          => $alatBantu === 'tongkat' ? 1 : 0,
                    'KURSI_RODA'       => $alatBantu === 'kursi_roda' ? 1 : 0,
                    'BRANKARD'         => $alatBantu === 'brankard' ? 1 : 0,
                    'WALKER'           => $alatBantu === 'walker' ? 1 : 0,

                    // Alat bantu lainnya
                    'ALAT_BANTU' =>
                        $request->input('alat_bantu', ''),

                    // Cacat tubuh
                    'CACAT_TUBUH_TIDAK' =>
                        $request->input('cacat_tubuh') == '0' ? 1 : 0,

                    'CACAT_TUBUH_YA' =>
                        $request->input('cacat_tubuh') == '1' ? 1 : 0,

                    // Keterangan cacat tubuh
                    'KET_CACAT_TUBUH' =>
                        $request->input('ket_cacat_tubuh') ?? '',

                    'OLEH'    => auth()->id(),
                    'STATUS'  => 1,
                    'TANGGAL' => now(),
                ]
            );

        return response()->json([
            'success' => true,
            'message' => 'Status Fungsional berhasil disimpan.',
        ]);
    }

    function getKebutuhanEdukasi($KUNJUNGAN)
    {
        $edu1 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.edukasi_pasien_keluarga',
            [
                'KESEDIAAN',

                'HAMBATAN',
                    'HAMBATAN_PENDENGARAN',
                    'HAMBATAN_PENGLIHATAN',
                    'HAMBATAN_KOGNITIF',
                    'HAMBATAN_FISIK',
                    'HAMBATAN_BUDAYA',
                    'HAMBATAN_EMOSI',
                    'HAMBATAN_BAHASA',

                'PENERJEMAH',
                    'BAHASA',

                'EDUKASI_DIAGNOSA',
                'EDUKASI_REHAB_MEDIK',
                'EDUKASI_HKP',
                'EDUKASI_PEMBERIAN_INFORMED_CONSENT',
                'EDUKASI_CUCI_TANGAN',
                'EDUKASI_PERENCANAAN_PULANG',
                'EDUKASI_OBAT',
                'EDUKASI_NYERI',
                'EDUKASI_HAK_BERPARTISIPASI',
                'EDUKASI_PENUNDAAN_PELAYANAN',
                'EDUKASI_BAHAYA_MEROKO',
                'EDUKASI_NUTRISI',
                'EDUKASI_PENGGUNAAN_ALAT',
                'EDUKASI_PROSEDURE_PENUNJANG',
                'EDUKASI_KELAMBATAN_PELAYANAN',
                'EDUKASI_RUJUKAN_PASIEN',
                'STATUS_LAIN',
                'DESKRIPSI_LAINYA',
            ]
        );

        $edu2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.edukasi_emergency',
            [
                'EDUKASI',
            ]
        );

        $edu = array_merge(
            (array) $edu1,
            (array) $edu2
        );

        return response()->json([
            'status' => true,
            'data' => $edu
        ]);
    }

    function simpanKebutuhanEdukasi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.edukasi_pasien_keluarga')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    // Edukasi awal
                    'KESEDIAAN' => $request->edu_1 ?? 0,

                    'HAMBATAN' => $request->edu_2 ?? 0,
                    'HAMBATAN_PENDENGARAN' => $request->hb_edu_1 ?? 0,
                    'HAMBATAN_PENGLIHATAN' => $request->hb_edu_2 ?? 0,
                    'HAMBATAN_KOGNITIF' => $request->hb_edu_3 ?? 0,
                    'HAMBATAN_FISIK' => $request->hb_edu_4 ?? 0,
                    'HAMBATAN_BUDAYA' => $request->hb_edu_5 ?? 0,
                    'HAMBATAN_EMOSI' => $request->hb_edu_6 ?? 0,
                    'HAMBATAN_BAHASA' => $request->hb_edu_7 ?? 0,
                    'HAMBATAN_LAINNYA' => $request->hb_edu_8,

                    'PENERJEMAH' => $request->edu_3 ?? 0,
                    'BAHASA' => $request->edu_3_lain,

                    // Kebutuhan Edukasi
                    'EDUKASI_DIAGNOSA' => $request->kb_edu_1 ?? 0,
                    'EDUKASI_REHAB_MEDIK' => $request->kb_edu_2 ?? 0,
                    'EDUKASI_HKP' => $request->kb_edu_3 ?? 0,

                    'EDUKASI_PEMBERIAN_INFORMED_CONSENT' => $request->kb_edu_4 ?? 0,

                    'EDUKASI_CUCI_TANGAN' => $request->kb_edu_5 ?? 0,
                    'EDUKASI_PERENCANAAN_PULANG' => $request->kb_edu_6 ?? 0,

                    'EDUKASI_OBAT' => $request->kb_edu_7 ?? 0,
                    'EDUKASI_NYERI' => $request->kb_edu_8 ?? 0,
                    'EDUKASI_HAK_BERPARTISIPASI' => $request->kb_edu_9 ?? 0,

                    'EDUKASI_PENUNDAAN_PELAYANAN' => $request->kb_edu_10 ?? 0,
                    'EDUKASI_BAHAYA_MEROKO' => $request->kb_edu_11 ?? 0,

                    'EDUKASI_NUTRISI' => $request->kb_edu_13 ?? 0,
                    'EDUKASI_PENGGUNAAN_ALAT' => $request->kb_edu_14 ?? 0,
                    'EDUKASI_PROSEDURE_PENUNJANG' => $request->kb_edu_15 ?? 0,

                    'EDUKASI_KELAMBATAN_PELAYANAN' => $request->kb_edu_16 ?? 0,
                    'EDUKASI_RUJUKAN_PASIEN' => $request->kb_edu_17 ?? 0,

                    // Lainnya
                    'STATUS_LAIN' => $request->kb_edu_12,
                    'DESKRIPSI_LAINYA' => $request->kb_edu_lain,

                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            // DB::table('medicalrecord.edukasi_emergency')->updateOrInsert(
            //     [
            //         'KUNJUNGAN' => $request->NOKUNJ
            //     ],
            //     [
            //         'EDUKASI' => $request->kb_edu_deskripsi ?? '',
            //         'KEMBALI_KE_UGD' => '',

            //         'TANGGAL' => now(),
            //         'OLEH' => auth()->id(),
            //         'STATUS' => 1,
            //     ]
            // );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Kebutuhan Edukasi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Kebutuhan Edukasi gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getALPH($KUNJUNGAN)
    {
        $aplh = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_aktivitas_latihan_personal_hygiene',
            [
                'TINGKAT_KETERGANTUNGAN',
                'MANDI',
                'GANTI_PAKAIAN',
                'KERAMAS',
                'GOSOK_GIGI',
                'MEMOTONG_KUKU',
                'TIDUR_SIANG',
                'TIDUR_MALAM',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $aplh
        ]);
    }

    function simpanALPH(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.sirmed_aktivitas_latihan_personal_hygiene')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ ?? $KUNJUNGAN
                ],
                [
                    // Edukasi awal
                    'TINGKAT_KETERGANTUNGAN' => $request->ph_tk,
                    'MANDI' => $request->ph_m,
                    'GANTI_PAKAIAN' => $request->ph_gp,
                    'KERAMAS' => $request->ph_k,
                    'GOSOK_GIGI' => $request->ph_gg,
                    'MEMOTONG_KUKU' => $request->ph_mk,
                    'TIDUR_SIANG' => $request->ph_ts,
                    'TIDUR_MALAM' => $request->ph_tm,

                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Aktivitas dan Latihan, Personal Hygiene berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Aktivitas dan Latihan, Personal Hygiene gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getDischargePlanning($KUNJUNGAN)
    {
        $dc1 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.discharge_planning_faktor_risiko',
            [
                'PASIEN_TINGGAL_SENDIRI',
                'PASIEN_KHAWATIR_KETIKA_DIRUMAH',
                'PASIEN_TAK_ADA_YANG_MERAWAT',
                'PASIEN_DILANTAI_ATAS',
                'PERAWATAN_LANJUTAN_PASIEN',
                'PENGAJUAN_PENDAMPINGAN_PASIEN',
            ]
        );

        $dc2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.discharge_planning_skrining',
            [
                'PASIEN_PULANG',
                'PASIEN_MENGAJUKAN',
                'TIDAK_ADA_KRITERIA',

                'PERAWATAN_LANJUTAN_MEDIS',
                'PLM_KATETER_URIN',
                'PLM_NGT',
                'PLM_TRAECHOSTOMY',
                'PLM_COLOSTOMY',
                'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_LAINNYA',

                'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_KPB',
                'KPB_RAWAT_LUKA',
                'KPB_HIV',
                'KPB_TB',
                'KPB_DM',
                'KPB_DM_TERAPI_INSULIN',
                'KPB_STROKE',
                'KPB_PPOK',
                'KPB_CKD',
                'KPB_PASIEN_KEMO',
                'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_LAINNYA',

                'PENGGUNAAN_ALAT_MEDIS_PAM',
                'PAM_KATETER_URIN',
                'PAM_NGT',
                'PAM_TRAECHOSTOMY',
                'PAM_COLOSTOMY',
                'PAM_LAINNYA',

                'SKRINING_LANJUTAN',
                'SKRINING',
            ]
        );

        return response()->json([
            'status' => true,

            'data' => [
                'dc1' => $dc1,
                'dc2' => $dc2,
            ]
        ]);
    }

    function simpanDischargePlanning(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            // ==========================================
            // DISCHARGE PLANNING - FAKTOR RISIKO
            // ==========================================
            DB::table('medicalrecord.discharge_planning_faktor_risiko')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    'PASIEN_TINGGAL_SENDIRI'          => $request->input('dp_1', 0) ?? 0,
                    'PASIEN_KHAWATIR_KETIKA_DIRUMAH'  => $request->input('dp_2', 0) ?? 0,
                    'PASIEN_TAK_ADA_YANG_MERAWAT'     => $request->input('dp_3', 0) ?? 0,
                    'PASIEN_DILANTAI_ATAS'             => $request->input('dp_4', 0) ?? 0,
                    // 'PERAWATAN_LANJUTAN_PASIEN'        => $request->input('dp_5', 0) ?? 0,
                    'PENGAJUAN_PENDAMPINGAN_PASIEN'    => 0,

                    'TANGGAL'                           => now(),
                    'OLEH'                              => auth()->id(),
                    'STATUS'                            => 1,
                ]
            );

            // ==========================================
            // DISCHARGE PLANNING - SKRINING
            // ==========================================
            DB::table('medicalrecord.discharge_planning_skrining')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    // ------------------------------------------
                    // Kriteria dasar
                    // ------------------------------------------
                    'PASIEN_PULANG'                         => $request->input('dp_6', 0) ?? 0,
                    'PASIEN_MENGAJUKAN'                     => $request->input('dp_7', 0) ?? 0,
                    'TIDAK_ADA_KRITERIA'                    => $request->input('dp_8', 0) ?? 0,

                    // ------------------------------------------
                    // Pasien masih ada perawatan lanjutan / penggunaan alat medis yang dilakukan di rumah
                    // ------------------------------------------
                    'PERAWATAN_LANJUTAN_MEDIS'                  => $request->input('dp_5', 0) ?? 0,

                    'PLM_KATETER_URIN'                          => $request->boolean('dp_5_1') ? 1 : 0,
                    'PLM_TRAECHOSTOMY'                          => $request->boolean('dp_5_2') ? 1 : 0,
                    'PLM_NGT'                                   => $request->boolean('dp_5_3') ? 1 : 0,
                    'PLM_COLOSTOMY'                             => $request->boolean('dp_5_4') ? 1 : 0,
                    'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_LAINNYA' => $request->input('dp_5_lain', '') ?? '',

                    // ------------------------------------------
                    // Kebutuhan Pelayanan Berkelanjutan (KPB)
                    // ------------------------------------------
                    'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_KPB' => $request->input('dp_9', 0) ?? 0,

                    'KPB_RAWAT_LUKA'                        => $request->boolean('dp_9_1') ? 1 : 0,
                    'KPB_TB'                                => $request->boolean('dp_9_2') ? 1 : 0,
                    'KPB_DM_TERAPI_INSULIN'                 => $request->boolean('dp_9_3') ? 1 : 0,
                    'KPB_PPOK'                              => $request->boolean('dp_9_4') ? 1 : 0,
                    'KPB_PASIEN_KEMO'                       => $request->boolean('dp_9_5') ? 1 : 0,
                    'KPB_HIV'                               => $request->boolean('dp_9_6') ? 1 : 0,
                    'KPB_DM'                                => $request->boolean('dp_9_7') ? 1 : 0,
                    'KPB_STROKE'                            => $request->boolean('dp_9_8') ? 1 : 0,
                    'KPB_CKD'                               => $request->boolean('dp_9_9') ? 1 : 0,

                    // Lainnya pada "Perawatan lanjutan pasien"
                    // dp_5_lain berasal dari field "Jika Ada, sebutkan"
                    'KEBUTUHAN_PELAYANAN_BERKELANJUTAN_LAINNYA' => $request->input('dp_5_lain', '') ?? '',

                    // ------------------------------------------
                    // Penggunaan alat medis / bantu
                    // ------------------------------------------
                    'PENGGUNAAN_ALAT_MEDIS_PAM'             => $request->input('dp_10', 0) ?? 0,

                    'PAM_KATETER_URIN'                      => $request->boolean('dp_10_1') ? 1 : 0,
                    'PAM_TRAECHOSTOMY'                      => $request->boolean('dp_10_2') ? 1 : 0,
                    'PAM_NGT'                               => $request->boolean('dp_10_3') ? 1 : 0,
                    'PAM_COLOSTOMY'                         => $request->boolean('dp_10_4') ? 1 : 0,
                    'PAM_LAINNYA'                           => $request->input('dp_10_lain', '') ?? '',

                    // ------------------------------------------
                    // Skrining lanjutan
                    // ------------------------------------------
                    'SKRINING_LANJUTAN'                     => $request->input('dp_11', 0) ?? 0,

                    // 1 = Konsul MPP
                    // 2 = Edukasi
                    'SKRINING'                              => $request->input('dp_11_skrining', 0) ?? 0,

                    'TANGGAL'                               => now(),
                    'OLEH'                                  => auth()->id(),
                    'STATUS'                                => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Discharge Planning berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Discharge Planning gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getTataLaksanaTerapi($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_tata_laksana_terapi',
            [
                'DESKRIPSI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanTataLaksanaTerapi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_tata_laksana_terapi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->tatalaksana_terapi,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            $this->sinkronisasiRencanaTerapi($kunjungan);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Tata Laksana Terapi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Tata Laksana Terapi gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getTargetTerapi($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_target_terapi',
            [
                'DESKRIPSI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanTargetTerapi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_target_terapi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->target_terapi,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            $this->sinkronisasiRencanaTerapi($kunjungan);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Target Terapi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Target Terapi gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getPlanTataLaksanaPenunjang($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_plan_tata_laksana_penunjang',
            [
                'DESKRIPSI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanPlanTataLaksanaPenunjang(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_plan_tata_laksana_penunjang')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->plan_tata_laksana_penunjang,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            $this->sinkronisasiRencanaTerapi($kunjungan);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Plan Tata Laksana Penunjang berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Plan Tata Laksana Penunjang gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getRencanaKonsultasi($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_rencana_konsultasi',
            [
                'DESKRIPSI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanRencanaKonsultasi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_rencana_konsultasi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->rencana_konsultasi,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            $this->sinkronisasiRencanaTerapi($kunjungan);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Rencana Konsultasi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Rencana Konsultasi gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function sinkronisasiRencanaTerapi($kunjungan)
    {
        $tataLaksana = DB::table('medicalrecord.sirmed_tata_laksana_terapi')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->value('DESKRIPSI');

        $targetTerapi = DB::table('medicalrecord.sirmed_target_terapi')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->value('DESKRIPSI');

        $planTataLaksanaPenunjang = DB::table('medicalrecord.sirmed_plan_tata_laksana_penunjang')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->value('DESKRIPSI');

        $rencanaKonsultasi = DB::table('medicalrecord.sirmed_rencana_konsultasi')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->value('DESKRIPSI');

        $bagian = [];

        if ($tataLaksana !== null && trim($tataLaksana) !== '') {
            $bagian[] = "Tata Laksana Terapi :\n" . trim($tataLaksana);
        }

        if ($targetTerapi !== null && trim($targetTerapi) !== '') {
            $bagian[] = "Target Terapi :\n" . trim($targetTerapi);
        }

        if ($planTataLaksanaPenunjang !== null && trim($planTataLaksanaPenunjang) !== '') {
            $bagian[] = "Plan Tata Laksana Penunjang :\n" . trim($planTataLaksanaPenunjang);
        }

        if ($rencanaKonsultasi !== null && trim($rencanaKonsultasi) !== '') {
            $bagian[] = "Rencana Konsultasi :\n" . trim($rencanaKonsultasi);
        }

        $deskripsi = implode("\n\n", $bagian);

        DB::table('medicalrecord.rencana_terapi')->updateOrInsert(
            [
                'KUNJUNGAN' => $kunjungan
            ],
            [
                'DESKRIPSI' => $deskripsi,
                'TANGGAL' => now(),
                'OLEH' => auth()->id(),
                'STATUS' => 1,
            ]
        );
    }

    function getKriteriaPulang($KUNJUNGAN)
    {
        $aplh = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_kriteria_pulang',
            [
                // 'KRITERIA_PULANG',
                'HARI',
                // 'KARENA',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $aplh
        ]);
    }

    function simpanKriteriaPulang(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.sirmed_kriteria_pulang')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ ?? $KUNJUNGAN
                ],
                [
                    // Edukasi awal
                    // 'KRITERIA_PULANG' => $request->kp_plr,
                    'HARI' => $request->kp_plr_hari,
                    // 'KARENA' => $request->kp_plr_karena,

                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Kriteria Pulang berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Kriteria Pulang gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getMasalahKeperawatanRI(Request $request, $KUNJUNGAN)
    {
        $form = strtolower($request->query('form', 'dewasa'));

        $kolomByForm = [
            'dewasa' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'GANGGUAN_PERTUKARAN_GAS',
                'GANGGUAN_VENTILASI_SPONTAN',
                'POLA_NYERI_TIDAK_EFEKTIF',
                'GANGGUAN_SIRKULASI_SPONTAN',
                'PENURUNAN_CURAH_JANTUNG',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'TERMOREGULASI_TIDAK_EFEKTIF',
                'RESIKO_PERFUSI_GASTROINTESTINAL_TIDAK_EFEKTIF',
                'RESIKO_PERDARAHAN',
                'DEFISIT_NUTRISI',
                'DIARE',
                'KETIDAKSTABILAN_KADAR_GLUKOSA_DARAH',
                'RESIKO_KETIDAKSEIMBANGAN_CAIRAN',
                'RESIKO_KETIDAKSEIMBANGAN_ELEKTROLIT',
                'RESIKO_SYOK',
                'DISFUNGSI_MOTILITAS_GASTROINTESTINAL',
                'GANGGUAN_ELIMINASI_URINE',
                'KONSTIPASI',
                'RETENSI_URINE',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_POLA_TIDUR',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MENELAN',
                'GANGGUAN_RASA_NYAMAN',
                'NAUSEA',
                'NYERI_AKUT',
                'NYERI_KRONIS',
                'ANSIETAS',
                'GANGGUAN_PERSEPSI_SENSORI',
                'DEFISIT_PERAWATAN_DIRI',
                'DEFISIT_PENGETAHUAN',
                'GANGGUAN_INTERAKSI_SOSIAL',
                'GANGGUAN_KOMUNIKASI_VERBAL',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'HIPERTERMI',
                'HIPOTERMI',
                'PERLAMBATAN_PEMULIHAN_PASCA_BEDAH',
                'RESIKO_ALERGI',
                'RESIKO_CIDERA',
                'RESIKO_INFEKSI',
                'HIPERVOLEMIA',
                'HIPOVOLEMIA',
                'BERAT_BADAN_LEBIH',
                'CEMAS',
            ],
            'neonatus' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'GANGGUAN_PERTUKARAN_GAS',
                'PERFUSI_JARINGAN_TIDAK_EFEKTIF',
                'HIPOTERMI',
                'GANGGUAN_KESEIMBANGAN_CAIRAN_ELEKTROLIT',
                'RESIKO_KERUSAKAN_INTEGRITAS_KULIT',
                'HIPERTERMI',
                'GANGGUAN_PERFUSI_JARINGAN_CEREBRAL',
                'KONSTIPASI',
                'DIARE',
                'RESIKO_TINGGI_MALNUTRISI',
                'KOPING_KELUARGA_TIDAK_EFEKTIF',
                'RESIKO_TERHADAP_ASPIRASI',
                'KETIDAKSEIMBANGAN_NUTRISI',
                'GANGGUAN_ELIMINASI',
                'RETENSI_URINE',
                'KECEMASAN_ORANG_TUA',
                'NYERI',
            ],
            'obsgyn' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'CEMAS',
                'DIARE',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_KOMUNIKASI_VERBAL',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_POLA_TIDUR',
                'HARGA_DIRI_RENDAH',
                'HIPERTERMI',
                'KURANG_PERAWATAN_DIRI',
                'NYERI',
                'RESIKO_JATUH',
            ],
        ];

        $kolomByForm['anak'] = $kolomByForm['dewasa'];

        if (!isset($kolomByForm[$form])) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter form tidak valid.',
            ], 422);
        }

        // Tambahkan MASALAH_LAIN
        $kolom = $kolomByForm[$form];
        $kolom[] = 'MASALAH_LAIN';

        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.masalah_keperawatan',
            $kolom
        );

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function simpanMasalahKeperawatanRI(Request $request, $KUNJUNGAN)
    {
        $form = strtolower($request->input('form', 'dewasa'));

        $kolomByForm = [
            'dewasa' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'GANGGUAN_PERTUKARAN_GAS',
                'GANGGUAN_VENTILASI_SPONTAN',
                'POLA_NYERI_TIDAK_EFEKTIF',
                'GANGGUAN_SIRKULASI_SPONTAN',
                'PENURUNAN_CURAH_JANTUNG',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'TERMOREGULASI_TIDAK_EFEKTIF',
                'RESIKO_PERFUSI_GASTROINTESTINAL_TIDAK_EFEKTIF',
                'RESIKO_PERDARAHAN',
                'DEFISIT_NUTRISI',
                'DIARE',
                'KETIDAKSTABILAN_KADAR_GLUKOSA_DARAH',
                'RESIKO_KETIDAKSEIMBANGAN_CAIRAN',
                'RESIKO_KETIDAKSEIMBANGAN_ELEKTROLIT',
                'RESIKO_SYOK',
                'DISFUNGSI_MOTILITAS_GASTROINTESTINAL',
                'GANGGUAN_ELIMINASI_URINE',
                'KONSTIPASI',
                'RETENSI_URINE',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_POLA_TIDUR',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MENELAN',
                'GANGGUAN_RASA_NYAMAN',
                'NAUSEA',
                'NYERI_AKUT',
                'NYERI_KRONIS',
                'ANSIETAS',
                'GANGGUAN_PERSEPSI_SENSORI',
                'DEFISIT_PERAWATAN_DIRI',
                'DEFISIT_PENGETAHUAN',
                'GANGGUAN_INTERAKSI_SOSIAL',
                'GANGGUAN_KOMUNIKASI_VERBAL',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'HIPERTERMI',
                'HIPOTERMI',
                'PERLAMBATAN_PEMULIHAN_PASCA_BEDAH',
                'RESIKO_ALERGI',
                'RESIKO_CIDERA',
                'RESIKO_INFEKSI',
                'HIPERVOLEMIA',
                'HIPOVOLEMIA',
                'BERAT_BADAN_LEBIH',
                'CEMAS',
            ],
            'neonatus' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'GANGGUAN_PERTUKARAN_GAS',
                'PERFUSI_JARINGAN_TIDAK_EFEKTIF',
                'HIPOTERMI',
                'GANGGUAN_KESEIMBANGAN_CAIRAN_ELEKTROLIT',
                'RESIKO_KERUSAKAN_INTEGRITAS_KULIT',
                'HIPERTERMI',
                'GANGGUAN_PERFUSI_JARINGAN_CEREBRAL',
                'KONSTIPASI',
                'DIARE',
                'RESIKO_TINGGI_MALNUTRISI',
                'KOPING_KELUARGA_TIDAK_EFEKTIF',
                'RESIKO_TERHADAP_ASPIRASI',
                'KETIDAKSEIMBANGAN_NUTRISI',
                'GANGGUAN_ELIMINASI',
                'RETENSI_URINE',
                'KECEMASAN_ORANG_TUA',
                'NYERI',
            ],
            'obsgyn' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'CEMAS',
                'DIARE',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_KOMUNIKASI_VERBAL',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_POLA_TIDUR',
                'HARGA_DIRI_RENDAH',
                'HIPERTERMI',
                'KURANG_PERAWATAN_DIRI',
                'NYERI',
                'RESIKO_JATUH',
            ],
        ];

        $kolomByForm['anak'] = $kolomByForm['dewasa'];

        if (!isset($kolomByForm[$form])) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter form tidak valid.',
            ], 422);
        }

        DB::beginTransaction();

        try {

            $masalahLain = $request->input('MASALAH_LAIN');

            $data = [
                'KUNJUNGAN' => $KUNJUNGAN,
                'OLEH' => auth()->id(),
                'STATUS' => 1,
                'TANGGAL' => now(),
                'MASALAH_LAIN' => $masalahLain,
            ];

            foreach ($kolomByForm[$form] as $index => $namaKolom) {
                $tercentang = $request->boolean('dmk_' . ($index + 1));

                $data[$namaKolom] = $tercentang ? 1 : 0;

                if ($tercentang) {
                    // Gunakan nama kolom sebagai isi diagnosis.
                    $masalahTerpilih[] = str_replace('_', ' ', $namaKolom);
                }
            }

            // Tambahkan masalah lain jika diisi.
            if ($masalahLain !== '') {
                $masalahTerpilih[] = $masalahLain;
            }

            $teksDiagnosis = implode("\n", $masalahTerpilih);

            DB::table('medicalrecord.masalah_keperawatan')->updateOrInsert(
                ['KUNJUNGAN' => $KUNJUNGAN],
                $data
            );

            // Simpan daftar yang sama ke kolom DIAGNOSIS.
            DB::table('medicalrecord.diagnosis')->updateOrInsert(
                ['KUNJUNGAN' => $KUNJUNGAN],
                [
                    'DIAGNOSIS' => $teksDiagnosis,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Daftar Masalah Keperawatan berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Masalah Keperawatan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getMasalahKeperawatanRJ(Request $request, $KUNJUNGAN)
    {
        $form = strtolower($request->query('form', 'dewasa'));

        $kolomByForm = [
            'dewasa' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'DIARE',
                'NYERI_AKUT',
                'NAUSEA',
                'HIPERTERMI',
                'ANSIETAS',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_ELIMINASI_URINE',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_PERTUKARAN_GAS',
            ],
            'anak' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'DIARE',
                'NYERI_AKUT',
                'NAUSEA',
                'HIPERTERMI',
                'ANSIETAS',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_ELIMINASI_URINE',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_PERTUKARAN_GAS',
            ],
            'psikiatri' => [
                'ANSIETAS',
                'DEFISIT_PENGETAHUAN',
                'RISIKO_PERILAKU_KEKERASAN',
                'DEFISIT_PERAWATAN_DIRI',
                'HARGA_DIRI_RENDAH',
                'ISOLASI_SOSIAL',
                'KEPUTUSASAAN',
                'KOPING_TIDAK_EFEKTIF',
                'WAHAM',
                'PERILAKU_KEKERASAN',
                'GANGGUAN_PERSEPSI_SENSORI',
            ],
            'obsgyn' => [
                'GANGGUAN_PERFUSI_JARINGAN_CEREBRAL',
                'CEMAS',
                'GANGGUAN_PERSEPSI_SENSORI',
                'HIPERTERMI',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'PERFUSI_JARINGAN_TIDAK_EFEKTIF',
                'BODY_IMAGE',
                'GANGGUAN_MOBILITAS_FISIK',
                'DEFISIT_PENGETAHUAN',
                'DEFISIT_NUTRISI',
            ],
        ];

        $kolomByForm['anak'] = $kolomByForm['dewasa'];

        if (!isset($kolomByForm[$form])) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter form tidak valid.',
            ], 422);
        }

        // Tambahkan MASALAH_LAIN
        $kolom = $kolomByForm[$form];
        $kolom[] = 'MASALAH_LAIN';

        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.masalah_keperawatan',
            $kolom
        );

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function simpanMasalahKeperawatanRJ(Request $request, $KUNJUNGAN)
    {
        $form = strtolower($request->input('form', 'dewasa'));

        $kolomByForm = [
            'dewasa' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'DIARE',
                'NYERI_AKUT',
                'NAUSEA',
                'HIPERTERMI',
                'ANSIETAS',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_ELIMINASI_URINE',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_PERTUKARAN_GAS',
            ],
            'anak' => [
                'BERSIHAN_JALAN_NAFAS_TIDAK_EFEKTIF',
                'POLA_NAFAS_TIDAK_EFEKTIF',
                'PERFUSI_PERIFER_TIDAK_EFEKTIF',
                'DIARE',
                'NYERI_AKUT',
                'NAUSEA',
                'HIPERTERMI',
                'ANSIETAS',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'GANGGUAN_ELIMINASI_URINE',
                'INTOLERANSI_AKTIVITAS',
                'GANGGUAN_MOBILITAS_FISIK',
                'GANGGUAN_PERTUKARAN_GAS',
            ],
            'psikiatri' => [
                'ANSIETAS',
                'DEFISIT_PENGETAHUAN',
                'RISIKO_PERILAKU_KEKERASAN',
                'DEFISIT_PERAWATAN_DIRI',
                'HARGA_DIRI_RENDAH',
                'ISOLASI_SOSIAL',
                'KEPUTUSASAAN',
                'KOPING_TIDAK_EFEKTIF',
                'WAHAM',
                'PERILAKU_KEKERASAN',
                'GANGGUAN_PERSEPSI_SENSORI',
            ],
            'obsgyn' => [
                'GANGGUAN_PERFUSI_JARINGAN_CEREBRAL',
                'CEMAS',
                'GANGGUAN_PERSEPSI_SENSORI',
                'HIPERTERMI',
                'GANGGUAN_INTEGRITAS_KULIT_JARINGAN',
                'PERFUSI_JARINGAN_TIDAK_EFEKTIF',
                'BODY_IMAGE',
                'GANGGUAN_MOBILITAS_FISIK',
                'DEFISIT_PENGETAHUAN',
                'DEFISIT_NUTRISI',
            ],
        ];

        $kolomByForm['anak'] = $kolomByForm['dewasa'];

        if (!isset($kolomByForm[$form])) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter form tidak valid.',
            ], 422);
        }

        DB::beginTransaction();

        try {

            $masalahLain = $request->input('MASALAH_LAIN');

            $data = [
                'KUNJUNGAN' => $KUNJUNGAN,
                'OLEH' => auth()->id(),
                'STATUS' => 1,
                'TANGGAL' => now(),
                'MASALAH_LAIN' => $masalahLain,
            ];

            foreach ($kolomByForm[$form] as $index => $namaKolom) {
                $tercentang = $request->boolean('dmk_' . ($index + 1));

                $data[$namaKolom] = $tercentang ? 1 : 0;

                if ($tercentang) {
                    // Gunakan nama kolom sebagai isi diagnosis.
                    $masalahTerpilih[] = str_replace('_', ' ', $namaKolom);
                }
            }

            // Tambahkan masalah lain jika diisi.
            if ($masalahLain !== '') {
                $masalahTerpilih[] = $masalahLain;
            }

            $teksDiagnosis = implode("\n", $masalahTerpilih);

            DB::table('medicalrecord.masalah_keperawatan')->updateOrInsert(
                ['KUNJUNGAN' => $KUNJUNGAN],
                $data
            );

            // Simpan daftar yang sama ke kolom DIAGNOSIS.
            DB::table('medicalrecord.diagnosis')->updateOrInsert(
                ['KUNJUNGAN' => $KUNJUNGAN],
                [
                    'DIAGNOSIS' => $teksDiagnosis,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Daftar Masalah Keperawatan berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Masalah Keperawatan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getPemfisDokter($KUNJUNGAN)
    {
        try {
            $row = DB::table('medicalrecord.sirmed_pemeriksaan_fisik_dokter')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->first();

            if (!$row) {
                return response()->json([
                    'status' => true,
                    'data' => null,
                ]);
            }

            $data = [];
            foreach ([
                'kepala', 'mata', 'tht', 'leher', 'mulut', 'jantung',
                'thorax', 'abdomen', 'kulit', 'tulang', 'saraf', 'gar',
            ] as $field) {
                $kolom = strtoupper($field);
                $data['pf_' . $field] = $row->{'PF_' . $kolom};
                $data['pf_' . $field . '_detail'] = $row->{'PF_' . $kolom . '_DETAIL'};
            }

            $data['keterangan'] = $row->KETERANGAN;

            return response()->json([
                'status' => true,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal mengambil data Pemeriksaan Fisik Dokter.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function simpanPemfisDokter(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        $request->validate([
            'pf_kepala' => 'nullable|in:0,1',
            'pf_mata' => 'nullable|in:0,1',
            'pf_tht' => 'nullable|in:0,1',
            'pf_leher' => 'nullable|in:0,1',
            'pf_mulut' => 'nullable|in:0,1',
            'pf_jantung' => 'nullable|in:0,1',
            'pf_thorax' => 'nullable|in:0,1',
            'pf_abdomen' => 'nullable|in:0,1',
            'pf_kulit' => 'nullable|in:0,1',
            'pf_tulang' => 'nullable|in:0,1',
            'pf_saraf' => 'nullable|in:0,1',
            'pf_gar' => 'nullable|in:0,1',
            'pf_kepala_detail' => 'nullable|string',
            'pf_mata_detail' => 'nullable|string',
            'pf_tht_detail' => 'nullable|string',
            'pf_leher_detail' => 'nullable|string',
            'pf_mulut_detail' => 'nullable|string',
            'pf_jantung_detail' => 'nullable|string',
            'pf_thorax_detail' => 'nullable|string',
            'pf_abdomen_detail' => 'nullable|string',
            'pf_kulit_detail' => 'nullable|string',
            'pf_tulang_detail' => 'nullable|string',
            'pf_saraf_detail' => 'nullable|string',
            'pf_gar_detail' => 'nullable|string',
            'keterangan' => 'nullable|string',
        ]);

        try {
            $oleh = auth()->user()->ID ?? auth()->id();
            $data = [];

            foreach ([
                'kepala', 'mata', 'tht', 'leher', 'mulut', 'jantung',
                'thorax', 'abdomen', 'kulit', 'tulang', 'saraf', 'gar',
            ] as $field) {
                $normal = $request->input('pf_' . $field, '0');
                $data['PF_' . strtoupper($field)] = (string) $normal === '1' ? 1 : 0;

                // Detail selalu disimpan, termasuk saat checkbox Normal dicentang.
                $detail = $request->input('pf_' . $field . '_detail');
                $data['PF_' . strtoupper($field) . '_DETAIL'] =
                    $detail !== null && trim((string) $detail) !== ''
                        ? trim((string) $detail)
                        : null;
            }

            $keterangan = $request->input('keterangan');
            $data['KETERANGAN'] = $keterangan !== null && trim((string) $keterangan) !== ''
                ? trim((string) $keterangan)
                : null;

            $data['TANGGAL'] = now();
            $data['OLEH'] = $oleh;
            $data['STATUS'] = 1;

            DB::table('medicalrecord.sirmed_pemeriksaan_fisik_dokter')->updateOrInsert(
                ['KUNJUNGAN' => $KUNJUNGAN],
                $data
            );

            // $labelPemeriksaan = [
            //     'kepala'  => 'Kepala',
            //     'mata'    => 'Mata',
            //     'tht'     => 'THT',
            //     'leher'   => 'Leher',
            //     'mulut'   => 'Mulut',
            //     'jantung' => 'Jantung',
            //     'thorax'  => 'Thorax',
            //     'abdomen' => 'Abdomen',
            //     'kulit'   => 'Kulit',
            //     'tulang'  => 'Tulang',
            //     'saraf'   => 'Saraf',
            //     'gar'     => 'Genitalia, Anus, dan Rektum',
            // ];

            // $deskripsi = ['Pemeriksaan Fisik Dokter'];

            // foreach ($labelPemeriksaan as $field => $label) {
            //     $normal = (string) $request->input('pf_' . $field, '0') === '1';
            //     $baris = $label . ': ' . ($normal ? 'Normal' : 'Tidak Normal');

            //     $detail = trim((string) $request->input('pf_' . $field . '_detail', ''));

            //     if ($detail !== '') {
            //         $baris .= ' — ' . $detail;
            //     }

            //     $deskripsi[] = $baris;
            // }

            // $keterangan = trim((string) $request->input('keterangan', ''));

            // if ($keterangan !== '') {
            //     $deskripsi[] = 'Keterangan Lainnya: ' . $keterangan;
            // }

            // $nomorPendaftaran = DB::table('pendaftaran.kunjungan')
            //     ->where('NOMOR', $KUNJUNGAN)
            //     ->value('NOPEN');

            // DB::table('medicalrecord.pemeriksaan_fisik')->updateOrInsert(
            //     [
            //         'KUNJUNGAN' => $KUNJUNGAN,
            //         'PENDAFTARAN' => $nomorPendaftaran,
            //     ],
            //     [
            //         'DESKRIPSI' => implode('<br>', $deskripsi),
            //         'OLEH' => $oleh,
            //         'STATUS' => 1,
            //     ]
            // );

            DB::commit();
            $transaksiDimulai = false;

            return response()->json([
                'status' => true,
                'message' => 'Pemeriksaan Fisik Dokter berhasil disimpan.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Pemeriksaan Fisik Dokter gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getPemeriksaanFisikRI($KUNJUNGAN)
    {
        try {

            $pernafasan = DB::table('medicalrecord.sirmed_sistem_pernafasan')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $kardiovaskuler = DB::table('medicalrecord.sirmed_sistem_kardiovaskuler')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $persyarafan = DB::table('medicalrecord.sirmed_sistem_persyarafan')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $perkemihan = DB::table('medicalrecord.sirmed_sistem_perkemihan')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $pencernaan = DB::table('medicalrecord.sirmed_sistem_pencernaan')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $muskuloskeletal = DB::table('medicalrecord.sirmed_sistem_muskuloskeletal_integumen')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $endokrin = DB::table('medicalrecord.sirmed_sistem_endokrin')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            /*
            |--------------------------------------------------------------------------
            | Mapping database -> nama field form
            |--------------------------------------------------------------------------
            */

            $data = [

                // ==========================================================
                // SISTEM PERNAFASAN
                // ==========================================================
                'pfn_sn'          => $pernafasan->SESAK_NAFAS ?? null,
                'pfn_sn_jenis'    => $pernafasan->SESAK_NAFAS_JENIS ?? null,
                'pfn_ba'          => $pernafasan->BATUK ?? null,
                'pfn_nwn'         => $pernafasan->NYERI_WAKTU_NAFAS ?? null,

                'pfn_swa'         => $pernafasan->SEKRET_WARNA ?? null,
                'pfn_sju'         => $pernafasan->SEKRET_JUMLAH ?? null,
                'pfn_sba'         => $pernafasan->SEKRET_BAU ?? null,
                'pfn_sje'         => $pernafasan->SEKRET_JENIS ?? null,

                'pfn_irn'         => $pernafasan->IRAMA_NAFAS ?? null,
                'pfn_irnj'        => $pernafasan->IRAMA_NAFAS_JENIS ?? null,

                'pfn_snaf'        => $pernafasan->SUARA_NAFAS ?? null,
                'pfn_snaf_lain'   => $pernafasan->SUARA_NAFAS_LAIN ?? null,

                'pfn_abn'         => $pernafasan->ALAT_BANTU_NAFAS ?? null,
                'pfn_abn_jenis'   => $pernafasan->ALAT_BANTU_NAFAS_JENIS ?? null,
                'pfn_abn_flow'    => $pernafasan->ALAT_BANTU_NAFAS_FLOW ?? null,


                // ==========================================================
                // SISTEM KARDIOVASKULER
                // ==========================================================
                'psk_nd'          => $kardiovaskuler->NYERI_DADA ?? null,
                'psk_pul'         => $kardiovaskuler->PULSASI ?? null,
                'psk_pul_detik'   => $kardiovaskuler->PULSASI_CRT ?? null,

                'psk_ak'          => $kardiovaskuler->AKRAL ?? null,
                'psk_ak_lain'     => $kardiovaskuler->AKRAL_LAIN ?? null,

                'psk_ij'          => $kardiovaskuler->IRAMA_JANTUNG ?? null,

                'psk_pd'          => $kardiovaskuler->PERDARAHAN ?? null,
                'psk_pd_lain'     => $kardiovaskuler->PERDARAHAN_LOKASI ?? null,

                'psk_lain'        => $kardiovaskuler->LAIN_LAIN ?? null,


                // ==========================================================
                // SISTEM PERSYARAFAN
                // ==========================================================
                'psp_pul'         => $persyarafan->SKLERA ?? null,
                'psp_pup'         => $persyarafan->PUPIL ?? null,
                'psp_pgl'         => $persyarafan->PENGLIHATAN ?? null,
                'psp_pdg'         => $persyarafan->PENDENGARAN ?? null,
                'psp_pcm'         => $persyarafan->PENCIUMAN ?? null,
                'psp_kjg'         => $persyarafan->KEJANG ?? null,

                'psp_ist'         => $persyarafan->ISTIRAHAT_TIDUR ?? null,
                'psp_gt'          => $persyarafan->GANGGUAN_TIDUR ?? null,

                'psp_lain'        => $persyarafan->LAIN_LAIN ?? null,


                // ==========================================================
                // SISTEM PERKEMIHAN
                // ==========================================================
                'psh_kag'         => $perkemihan->KEBERSIHAN_AREA_GENITAL ?? null,

                'psh_kkm'         => $perkemihan->KANDUNG_KEMIH_MEMBESAR ?? null,

                'psh_bak'         => $perkemihan->BAK ?? null,
                'psh_bak_anuria'  => $perkemihan->BAK_ANURIA ?? null,
                'psh_bak_warna'   => $perkemihan->BAK_WARNA ?? null,

                'psh_nyt'         => $perkemihan->NYERI_TEKAN ?? null,

                'psh_abk'         => $perkemihan->ALAT_BANTU_KATETER ?? null,
                'psh_abk_tgl'     => $perkemihan->SEJAK_TANGGAL ?? null,

                'psh_lain'        => $perkemihan->LAIN_LAIN ?? null,


                // ==========================================================
                // SISTEM PENCERNAAN
                // ==========================================================
                'psc_mul'         => $pencernaan->MULUT ?? null,
                'psc_muk'         => $pencernaan->MUKOSA ?? null,
                'psc_jdi'         => $pencernaan->JENIS_DIET ?? null,

                'psc_nfm'         => $pencernaan->NAFSU_MAKAN ?? null,
                'psc_nfm_frek'    => $pencernaan->NAFSU_MAKAN_FREKUENSI ?? null,

                'psc_mua'         => $pencernaan->MUAL ?? null,
                'psc_mun'         => $pencernaan->MUNTAH ?? null,

                'psc_teng'        => $pencernaan->TENGGOROKAN ?? null,
                'psc_abd'         => $pencernaan->ABDOMEN ?? null,

                'psc_nyt'         => $pencernaan->NYERI_TEKAN ?? null,
                'psc_kon'         => $pencernaan->KONSISTENSI ?? null,

                'psc_per'         => $pencernaan->PERISTALTIK ?? null,
                'psc_bab'         => $pencernaan->BAB ?? null,

                'psc_lain'        => $pencernaan->LAIN_LAIN ?? null,


                // ==========================================================
                // SISTEM MUSKULOSKELETAL & INTEGUMEN
                // ==========================================================
                'psmi_pse'        => $muskuloskeletal->PERGERAKAN_SENDI ?? null,
                'psmi_kes'        => $muskuloskeletal->KELAINAN_EKSTREMITAS ?? null,
                'psmi_ktb'        => $muskuloskeletal->KELAINAN_TULANG_BELAKANG ?? null,

                'psmi_fra'        => $muskuloskeletal->FRAKTUR ?? null,

                'psmi_gip'        => $muskuloskeletal->GIPS_SPALK_TRAKSI ?? null,
                'psmi_ksy'        => $muskuloskeletal->KOMPARTEMEN_SYNDROME ?? null,

                'psmi_kul'        => $muskuloskeletal->KULIT ?? null,

                'psmi_tur'        => $muskuloskeletal->TURGOR ?? null,

                'psmi_oed'        => $muskuloskeletal->OEDEMA ?? null,
                'psmi_oed_lok'    => $muskuloskeletal->OEDEMA_LOKASI ?? null,

                'psmi_lde'        => $muskuloskeletal->LUKA_DEKUBITUS ?? null,

                'psmi_lain'       => $muskuloskeletal->LAIN_LAIN ?? null,


                // ==========================================================
                // SISTEM ENDOKRIN
                // ==========================================================
                'psr_pkt'        => $endokrin->PERBESARAN_KELENJAR_TIROID ?? null,
                'psr_pkg'        => $endokrin->PEMBESARAN_KELENJAR_GETAH_BENING ?? null,
                'psr_hpo'        => $endokrin->HIPOGLIKEMIA ?? null,
                'psr_hpi'        => $endokrin->HIPERGLIKEMIA ?? null,
            ];

            return response()->json([
                'status' => true,
                'data'   => $data
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Pemeriksaan Fisik.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanPemeriksaanFisikRI(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | USER
            |--------------------------------------------------------------------------
            */
            $oleh = auth()->user()->ID ?? auth()->id();


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERNAFASAN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_pernafasan')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'SESAK_NAFAS'             => $request->input('pfn_sn'),
                    'SESAK_NAFAS_JENIS'       => $request->input('pfn_sn_jenis'),

                    'BATUK'                   => $request->input('pfn_ba'),
                    'NYERI_WAKTU_NAFAS'       => $request->input('pfn_nwn'),

                    'SEKRET_WARNA'            => $request->input('pfn_swa'),
                    'SEKRET_JUMLAH'           => $request->input('pfn_sju'),
                    'SEKRET_BAU'              => $request->input('pfn_sba'),
                    'SEKRET_JENIS'            => $request->input('pfn_sje'),

                    'IRAMA_NAFAS'             => $request->input('pfn_irn'),
                    'IRAMA_NAFAS_JENIS'       => $request->input('pfn_irnj'),

                    'SUARA_NAFAS'             => $request->input('pfn_snaf'),
                    'SUARA_NAFAS_LAIN'        => $request->input('pfn_snaf_lain'),

                    'ALAT_BANTU_NAFAS'        => $request->input('pfn_abn'),
                    'ALAT_BANTU_NAFAS_JENIS'  => $request->input('pfn_abn_jenis'),
                    'ALAT_BANTU_NAFAS_FLOW'   => $request->input('pfn_abn_flow'),

                    'TANGGAL'                 => now(),
                    'OLEH'                    => $oleh,
                    'STATUS'                  => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM KARDIOVASKULER
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_kardiovaskuler')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'NYERI_DADA'       => $request->input('psk_nd'),

                    'PULSASI'          => $request->input('psk_pul'),
                    'PULSASI_CRT'      => $request->input('psk_pul_detik'),

                    'AKRAL'            => $request->input('psk_ak'),
                    'AKRAL_LAIN'       => $request->input('psk_ak_lain'),

                    'IRAMA_JANTUNG'    => $request->input('psk_ij'),

                    'PERDARAHAN'       => $request->input('psk_pd'),
                    'PERDARAHAN_LOKASI'=> $request->input('psk_pd_lain'),

                    'LAIN_LAIN'        => $request->input('psk_lain'),

                    'TANGGAL'          => now(),
                    'OLEH'             => $oleh,
                    'STATUS'           => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERSYARAFAN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_persyarafan')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'SKLERA'          => $request->input('psp_pul'),
                    'PUPIL'           => $request->input('psp_pup'),
                    'PENGLIHATAN'     => $request->input('psp_pgl'),
                    'PENDENGARAN'     => $request->input('psp_pdg'),
                    'PENCIUMAN'       => $request->input('psp_pcm'),
                    'KEJANG'          => $request->input('psp_kjg'),

                    'ISTIRAHAT_TIDUR' => $request->input('psp_ist'),
                    'GANGGUAN_TIDUR'  => $request->input('psp_gt'),

                    'LAIN_LAIN'       => $request->input('psp_lain'),

                    'TANGGAL'         => now(),
                    'OLEH'            => $oleh,
                    'STATUS'          => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERKEMIHAN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_perkemihan')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'KEBERSIHAN_AREA_GENITAL' => $request->input('psh_kag'),

                    'KANDUNG_KEMIH_MEMBESAR'  => $request->input('psh_kkm'),

                    'BAK'                     => $request->input('psh_bak'),
                    'BAK_ANURIA'              => $request->input('psh_bak_anuria'),
                    'BAK_WARNA'               => $request->input('psh_bak_warna'),

                    'NYERI_TEKAN'             => $request->input('psh_nyt'),

                    'ALAT_BANTU_KATETER'      => $request->input('psh_abk'),
                    'SEJAK_TANGGAL'           => $request->input('psh_abk_tgl'),

                    'LAIN_LAIN'               => $request->input('psh_lain'),

                    'TANGGAL'                 => now(),
                    'OLEH'                    => $oleh,
                    'STATUS'                  => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM PENCERNAAN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_pencernaan')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'MULUT'                    => $request->input('psc_mul'),
                    'MUKOSA'                   => $request->input('psc_muk'),
                    'JENIS_DIET'               => $request->input('psc_jdi'),

                    'NAFSU_MAKAN'              => $request->input('psc_nfm'),
                    'NAFSU_MAKAN_FREKUENSI'    => $request->input('psc_nfm_frek'),

                    'MUAL'                     => $request->input('psc_mua'),
                    'MUNTAH'                   => $request->input('psc_mun'),

                    'TENGGOROKAN'              => $request->input('psc_teng'),
                    'ABDOMEN'                  => $request->input('psc_abd'),

                    'NYERI_TEKAN'              => $request->input('psc_nyt'),
                    'KONSISTENSI'              => $request->input('psc_kon'),

                    'PERISTALTIK'              => $request->input('psc_per'),
                    'BAB'                      => $request->input('psc_bab'),

                    'LAIN_LAIN'                => $request->input('psc_lain'),

                    'TANGGAL'                  => now(),
                    'OLEH'                     => $oleh,
                    'STATUS'                   => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM MUSKULOSKELETAL & INTEGUMEN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_muskuloskeletal_integumen')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'PERGERAKAN_SENDI'        => $request->input('psmi_pse'),

                    'KELAINAN_EKSTREMITAS'    => $request->input('psmi_kes'),
                    'KELAINAN_TULANG_BELAKANG'=> $request->input('psmi_ktb'),

                    'FRAKTUR'                 => $request->input('psmi_fra'),

                    'GIPS_SPALK_TRAKSI'       => $request->input('psmi_gip'),
                    'KOMPARTEMEN_SYNDROME'    => $request->input('psmi_ksy'),

                    'KULIT'                   => $request->input('psmi_kul'),

                    'TURGOR'                  => $request->input('psmi_tur'),

                    'OEDEMA'                  => $request->input('psmi_oed'),
                    'OEDEMA_LOKASI'           => $request->input('psmi_oed_lok'),

                    'LUKA_DEKUBITUS'          => $request->input('psmi_lde'),

                    'LAIN_LAIN'               => $request->input('psmi_lain'),

                    'TANGGAL'                 => now(),
                    'OLEH'                    => $oleh,
                    'STATUS'                  => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM ENDOKRIN
            |--------------------------------------------------------------------------
            */
            DB::table('medicalrecord.sirmed_sistem_endokrin')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'PERBESARAN_KELENJAR_TIROID'
                        => $request->input('psr_pkt'),

                    'PEMBESARAN_KELENJAR_GETAH_BENING'
                        => $request->input('psr_pkg'),

                    'HIPOGLIKEMIA'
                        => $request->input('psr_hpo'),

                    'HIPERGLIKEMIA'
                        => $request->input('psr_hpi'),

                    'TANGGAL'   => now(),
                    'OLEH'      => $oleh,
                    'STATUS'    => 1,
                ]
            );


            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Fisik berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Pemeriksaan Fisik gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getPemeriksaanAnatomiRI($kunjungan)
    {
        try {
            $data = DB::table('medicalrecord.sirmed_pemeriksaan_anatomi')
                ->where('KUNJUNGAN', $kunjungan)
                ->first();

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function simpanPemeriksaanAnatomiRI(Request $request, $kunjungan)
    {
        $getDataKunjungan = DB::table('pendaftaran.kunjungan as pk')
            ->join(
                'pendaftaran.pendaftaran as pp',
                'pp.NOMOR',
                '=',
                'pk.NOPEN'
            )
            ->select(
                'pp.NORM',
                'pp.NOMOR as NOPEN'
            )
            ->where('pk.NOMOR', $kunjungan)
            ->first();

        try {
            $data = [
                'pf_anemis' => $request->input('pf_anemis') !== null && $request->input('pf_anemis') !== '' ? (int) $request->input('pf_anemis') : null,
                'pf_ikterus' => $request->input('pf_ikterus') !== null && $request->input('pf_ikterus') !== '' ? (int) $request->input('pf_ikterus') : null,
                'pf_upal' => $request->input('pf_upal') !== null && $request->input('pf_upal') !== '' ? (int) $request->input('pf_upal') : null,
                'pf_pupil' => $request->input('pf_pupil') !== null && $request->input('pf_pupil') !== '' ? (int) $request->input('pf_pupil') : null,
                'pf_dia_up' => $request->input('pf_dia_up') !== null && $request->input('pf_dia_up') !== '' ? $request->input('pf_dia_up') : null,
                'pf_dia_down' => $request->input('pf_dia_down') !== null && $request->input('pf_dia_down') !== '' ? $request->input('pf_dia_down') : null,
                'pf_kelainan_mata' => $request->input('pf_kelainan_mata'),

                'pf_mulut' => $request->input('pf_mulut'),

                'pf_jvp' => $request->input('pf_jvp'),
                'pf_pkl' => $request->input('pf_pkl') !== null && $request->input('pf_pkl') !== '' ? (int) $request->input('pf_pkl') : null,
                'pf_pkl_lain' => $request->input('pf_pkl_lain'),
                'pf_kd' => $request->input('pf_kd') !== null && $request->input('pf_kd') !== '' ? (int) $request->input('pf_kd') : null,
                'pf_kd_lain' => $request->input('pf_kd_lain'),
                'pf_kelainan_leher' => $request->input('pf_kelainan_leher') !== null && $request->input('pf_kelainan_leher') !== '' ? (int) $request->input('pf_kelainan_leher') : null,

                'pf_thoraks' => $request->input('pf_thoraks') !== null && $request->input('pf_thoraks') !== '' ? (int) $request->input('pf_thoraks') : null,
                'pf_thoraks_lain' => $request->input('pf_thoraks_lain'),
                'pf_cor' => $request->input('pf_cor'),
                'pf_cor_cb' => $request->input('pf_cor_cb') !== null && $request->input('pf_cor_cb') !== '' ? (int) $request->input('pf_cor_cb') : null,
                'pf_murmur' => $request->input('pf_murmur'),
                'pf_murmur_lain' => $request->input('pf_murmur_lain'),
                'pf_pulmo' => $request->input('pf_pulmo'),
                // 'pf_ronchi' => $request->input('pf_ronchi') !== null && $request->input('pf_ronchi') !== '' ? (int) $request->input('pf_ronchi') : null,
                'pf_ronchi_left' => $request->input('pf_ronchi_left'),
                'pf_ronchi_right' => $request->input('pf_ronchi_right'),
                'pf_ronchi_lain' => $request->input('pf_ronchi_lain'),
                // 'pf_wheezing' => $request->input('pf_wheezing') !== null && $request->input('pf_wheezing') !== '' ? (int) $request->input('pf_wheezing') : null,
                'pf_wheezing_left' => $request->input('pf_wheezing_left'),
                'pf_wheezing_right' => $request->input('pf_wheezing_right'),
                'pf_wheezing_lain' => $request->input('pf_wheezing_lain'),
                'pf_kelainan_dada' => $request->input('pf_kelainan_dada') !== null && $request->input('pf_kelainan_dada') !== '' ? (int) $request->input('pf_kelainan_dada') : null,

                'pf_distended' => $request->input('pf_distended') !== null && $request->input('pf_distended') !== '' ? (int) $request->input('pf_distended') : null,
                'pf_meteor' => $request->input('pf_meteor') !== null && $request->input('pf_meteor') !== '' ? (int) $request->input('pf_meteor') : null,
                'pf_asites' => $request->input('pf_asites') !== null && $request->input('pf_asites') !== '' ? (int) $request->input('pf_asites') : null,
                'pf_peristal_normal' => $request->boolean('pf_peristal_normal') ? 1 : 0,
                'pf_peristal_meningkat' => $request->boolean('pf_peristal_meningkat') ? 1 : 0,
                'pf_peristal_menurun' => $request->boolean('pf_peristal_menurun') ? 1 : 0,
                'pf_peristal_tidak' => $request->boolean('pf_peristal_tidak') ? 1 : 0,
                'pf_nyeri_tekan' => $request->input('pf_nyeri_tekan') !== null && $request->input('pf_nyeri_tekan') !== '' ? (int) $request->input('pf_nyeri_tekan') : null,
                'pf_nyeri_tekan_lain' => $request->input('pf_nyeri_tekan_lain'),
                'pf_hepar' => $request->input('pf_hepar'),
                'pf_lien' => $request->input('pf_lien'),
                'pf_extremitas_hangat' => $request->boolean('pf_extremitas_hangat') ? 1 : 0,
                'pf_extremitas_dingin' => $request->boolean('pf_extremitas_dingin') ? 1 : 0,
                'pf_udem' => $request->input('pf_udem') !== null && $request->input('pf_udem') !== '' ? (int) $request->input('pf_udem') : null,
                'pf_udem_lain' => $request->input('pf_udem_lain'),
                'pf_dada_lain' => $request->input('pf_dada_lain'),

                'status_lokalis' => $request->input('status_lokalis'),

                'TANGGAL' => now(),
                'OLEH' => auth()->id(),
                'STATUS' => 1
            ];

            $exists = DB::table('medicalrecord.sirmed_pemeriksaan_anatomi')
                ->where('KUNJUNGAN', $kunjungan)
                ->exists();

            if ($exists) {
                DB::table('medicalrecord.sirmed_pemeriksaan_anatomi')
                    ->where('KUNJUNGAN', $kunjungan)
                    ->update($data);
            } else {
                $data['KUNJUNGAN'] = $kunjungan;

                DB::table('medicalrecord.sirmed_pemeriksaan_anatomi')
                    ->insert($data);
            }/*

            |--------------------------------------------------------------------------
            | PEMBUATAN DESKRIPSI PEMERIKSAAN FISIK
            |--------------------------------------------------------------------------
            */

            $esc = function ($value) {
                return htmlspecialchars(
                    trim((string) $value),
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                );
            };

            $baris = [];

            // ==========================================================
            // MATA
            // ==========================================================

            $mata = [];

            if ($request->filled('pf_anemis')) {
                $mata[] = 'anemis : ' . ((int) $request->pf_anemis === 1 ? '(+)' : '(-)');
            }

            if ($request->filled('pf_ikterus')) {
                $mata[] = 'ikterus : ' . ((int) $request->pf_ikterus === 1 ? '(+)' : '(-)');
            }

            if ($request->filled('pf_upal')) {
                $mata[] = 'edema palpebrae : ' . ((int) $request->pf_upal === 1 ? '(+)' : '(-)');
            }

            if ($request->filled('pf_pupil')) {
                $mata[] = 'pupil : ' . ((int) $request->pf_pupil === 1 ? 'isokor' : 'anisokor');
            }

            $diaUp = $request->input('pf_dia_up');
            $diaDown = $request->input('pf_dia_down');

            // Hanya tampilkan diameter jika minimal salah satu terisi
            if (($diaUp !== null && $diaUp !== '') || ($diaDown !== null && $diaDown !== '')) {
                $diameter = 'diameter pupil : ';

                if ($diaUp !== null && $diaUp !== '') {
                    $diameter .= $esc($diaUp) . ' mm';
                }

                if ($diaDown !== null && $diaDown !== '') {
                    if ($diaUp !== null && $diaUp !== '') {
                        $diameter .= ' / ';
                    }

                    $diameter .= $esc($diaDown) . ' mm';
                }

                $mata[] = $diameter;
            }

            if ($request->filled('pf_kelainan_mata')) {
                $mata[] = 'kelainan mata : ' . $esc($request->input('pf_kelainan_mata'));
            }

            if ($mata) {
                $baris[] = implode(', ', $mata);
            }

            // ==========================================================
            // TENGGOROKAN
            // ==========================================================

            if ($request->filled('pf_mulut')) {
                $baris[] = 'mulut : ' . nl2br($esc($request->input('pf_mulut')));
            }

            // ==========================================================
            // LEHER
            // ==========================================================

            $leher = [];

            if ($request->filled('pf_jvp')) {
                $leher[] = 'JVP : ' . $esc($request->input('pf_jvp'));
            }

            if ($request->filled('pf_pkl')) {
                $pkl = (int) $request->input('pf_pkl') === 1 ? 'Ada' : 'Tidak Ada';

                if ($request->filled('pf_pkl_lain')) {
                    $pkl .= ' (' . $esc($request->input('pf_pkl_lain')) . ')';
                }

                $leher[] = 'pembesaran KGB : ' . $pkl;
            }

            if ($request->filled('pf_kd')) {
                $kd = (int) $request->input('pf_kd') === 1 ? 'Ada' : 'Tidak Ada';

                if ($request->filled('pf_kd_lain')) {
                    $kd .= ' (' . $esc($request->input('pf_kd_lain')) . ')';
                }

                $leher[] = 'kaku kuduk : ' . $kd;
            }

            if ($request->filled('pf_kelainan_leher')) {
                $nilai = [
                    0 => 'Tidak Ada',
                    1 => 'Ada',
                    2 => 'Lainnya'
                ];

                $hasil = $nilai[(int) $request->input('pf_kelainan_leher')] ?? '';

                if ($hasil !== '') {
                    $leher[] = 'kelainan leher : ' . $hasil;
                }
            }

            if ($leher) {
                $baris[] = implode(', ', $leher);
            }

            // ==========================================================
            // DADA
            // ==========================================================

            $dada = [];

            if ($request->filled('pf_thoraks')) {
                $thoraks = (int) $request->input('pf_thoraks') === 1 ? 'Normal' : 'Tidak Normal';

                if ($request->filled('pf_thoraks_lain')) {
                    $thoraks .= ' (' . $esc($request->input('pf_thoraks_lain')) . ')';
                }

                $dada[] = 'thoraks : ' . $thoraks;
            }

            if ($request->filled('pf_cor')) {
                $dada[] = 'cor S1/S2 : ' . $esc($request->input('pf_cor'));
            }

            if ($request->filled('pf_cor_cb')) {
                $dada[] = 'irama : ' . ((int) $request->input('pf_cor_cb') === 1 ? 'Normal' : 'Tidak Normal');
            }

            if ($request->filled('pf_murmur')) {
                $murmur = $esc($request->input('pf_murmur'));

                if ($request->filled('pf_murmur_lain')) {
                    $murmur .= ' (' . $esc($request->input('pf_murmur_lain')) . ')';
                }

                $dada[] = 'murmur : ' . $murmur;
            }

            if ($request->filled('pf_pulmo')) {
                $dada[] = 'pulmo : ' . $esc($request->input('pf_pulmo'));
            }

            // Ronchi
            if (
                $request->filled('pf_ronchi_left') ||
                $request->filled('pf_ronchi_right')
            ) {
                $ronchiLeft = $esc(
                    $request->input('pf_ronchi_left', '')
                );

                $ronchiRight = $esc(
                    $request->input('pf_ronchi_right', '')
                );

                $ronchi = $ronchiLeft . ' / ' . $ronchiRight;

                if ($request->filled('pf_ronchi_lain')) {
                    $ronchi .= ' ' . $esc(
                        $request->input('pf_ronchi_lain')
                    );
                }

                $dada[] = 'ronchi : ' . $ronchi;
            }


            // Wheezing
            if (
                $request->filled('pf_wheezing_left') ||
                $request->filled('pf_wheezing_right')
            ) {
                $wheezingLeft = $esc(
                    $request->input('pf_wheezing_left', '')
                );

                $wheezingRight = $esc(
                    $request->input('pf_wheezing_right', '')
                );

                $wheezing = $wheezingLeft . ' / ' . $wheezingRight;

                if ($request->filled('pf_wheezing_lain')) {
                    $wheezing .= ' ' . $esc(
                        $request->input('pf_wheezing_lain')
                    );
                }

                $dada[] = 'wheezing : ' . $wheezing;
            }

            if ($request->filled('pf_kelainan_dada')) {
                $nilai = [
                    0 => 'Tidak Ada',
                    1 => 'Ada',
                    2 => 'Lainnya'
                ];

                $hasil = $nilai[(int) $request->input('pf_kelainan_dada')] ?? '';

                if ($hasil !== '') {
                    $dada[] = 'kelainan dada : ' . $hasil;
                }
            }

            if ($request->filled('pf_dada_lain')) {
                $dada[] = 'lainnya : ' . $esc($request->input('pf_dada_lain'));
            }

            if ($dada) {
                $baris[] = implode(', ', $dada);
            }

            // ==========================================================
            // PERUT
            // ==========================================================

            $perut = [];

            if ($request->filled('pf_distended')) {
                $perut[] = 'distended : ' . ((int) $request->input('pf_distended') === 1 ? '(+)' : '(-)');
            }

            if ($request->filled('pf_meteor')) {
                $perut[] = 'meteorismus : ' . ((int) $request->input('pf_meteor') === 1 ? '(+)' : '(-)');
            }

            if ($request->filled('pf_asites')) {
                $perut[] = 'asites : ' . ((int) $request->input('pf_asites') === 1 ? '(+)' : '(-)');
            }

            $peristal = [];

            if ($request->boolean('pf_peristal_normal')) {
                $peristal[] = 'normal';
            }

            if ($request->boolean('pf_peristal_meningkat')) {
                $peristal[] = 'meningkat';
            }

            if ($request->boolean('pf_peristal_menurun')) {
                $peristal[] = 'menurun';
            }

            if ($request->boolean('pf_peristal_tidak')) {
                $peristal[] = 'tidak ada';
            }

            if ($peristal) {
                $perut[] = 'peristaltik : ' . implode(', ', $peristal);
            }

            if ($request->filled('pf_nyeri_tekan')) {
                $nyeri = (int) $request->input('pf_nyeri_tekan') === 1 ? 'Ada' : 'Tidak Ada';

                if ($request->filled('pf_nyeri_tekan_lain')) {
                    $nyeri .= ' (' . $esc($request->input('pf_nyeri_tekan_lain')) . ')';
                }

                $perut[] = 'nyeri tekan : ' . $nyeri;
            }

            if ($request->filled('pf_hepar')) {
                $perut[] = 'hepar : ' . $esc($request->input('pf_hepar'));
            }

            if ($request->filled('pf_lien')) {
                $perut[] = 'lien : ' . $esc($request->input('pf_lien'));
            }

            $extremitas = [];

            if ($request->boolean('pf_extremitas_hangat')) {
                $extremitas[] = 'hangat';
            }

            if ($request->boolean('pf_extremitas_dingin')) {
                $extremitas[] = 'dingin';
            }

            if ($extremitas) {
                $perut[] = 'akral : ' . implode(', ', $extremitas);
            }

            if ($request->filled('pf_udem')) {
                $udem = (int) $request->input('pf_udem') === 1 ? 'Ada' : 'Tidak Ada';

                if ($request->filled('pf_udem_lain')) {
                    $udem .= ' (' . $esc($request->input('pf_udem_lain')) . ')';
                }

                $perut[] = 'edema : ' . $udem;
            }

            if ($perut) {
                $baris[] = implode(', ', $perut);
            }

            // ==========================================================
            // STATUS LOKALIS
            // ==========================================================

            if ($request->filled('status_lokalis')) {
                $baris[] = 'status lokalis : ' . nl2br($esc($request->input('status_lokalis')));
            }

            // ==========================================================
            // GABUNGKAN DENGAN FORMAT SEPERTI EDITOR SIMGOS
            // ==========================================================
            //
            // Antar kelompok diberi 1 baris kosong.
            // Tidak menggunakan <div> agar editor SIMGOS tidak
            // memberikan spacing/margin paragraf tambahan.
            //

            $deskripsi = implode('<br><br>', $baris);

            /*
            |--------------------------------------------------------------------------
            | SIMPAN KE medicalrecord.pemeriksaan_fisik
            |--------------------------------------------------------------------------
            */

            if ($getDataKunjungan) {
                DB::table('medicalrecord.pemeriksaan_fisik')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $kunjungan
                        ],
                        [
                            'PENDAFTARAN' => $getDataKunjungan->NOPEN,
                            'TANGGAL' => now(),
                            'DESKRIPSI' => $deskripsi,
                            'OLEH' => auth()->id(),
                            'STATUS' => 1
                        ]
                    );
            }

            return response()->json([
                'status' => true,
                'message' => 'Pemeriksaan anatomi berhasil disimpan'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    function getAnamnesisRI($KUNJUNGAN)
    {
        $anam1 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.anamnesis_diperoleh',
            [
                'AUTOANAMNESIS',
                'ALLOANAMNESIS',
                'DARI',
            ]
        );

        $anam2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.keluhan_utama',
            [
                'DESKRIPSI',
            ]
        );

        $anam3 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.anamnesis',
            [
                'DESKRIPSI',
            ]
        );

        $anam4 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.rpp',
            [
                'DESKRIPSI',
            ]
        );

        $anam5 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.riwayat_penyakit_keluarga',
            [
                'HIPERTENSI',
                'DIABETES_MELITUS',
                'PENYAKIT_JANTUNG',
                'ASMA',
                'LAINNYA',
            ]
        );

        $anam6 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_status_reproduksi',
            [
                'RIWAYAT_TUMBUH_KEMBANG',
                'RIWAYAT_KELAHIRAN',
                'USIA_KEHAMILAN',
                'PERSALINAN',
                'PERSALINAN_LAINNYA',
            ]
        );

        $anam7 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.riwayat_tumbuh_kembang',
            [
                'IMUNISASI',
                'IMUNISASI_LAIN',
            ]
        );

        $anam = array_merge(
            (array) $anam1,
            (array) $anam2,
            (array) $anam3,
            (array) $anam4,
            (array) $anam5,
            (array) $anam6,
            (array) $anam7
        );

        return response()->json([
            'status' => true,

            'data' => [
                'anam1' => $anam1,
                'anam2' => $anam2,
                'anam3' => $anam3,
                'anam4' => $anam4,
                'anam5' => $anam5,
                'anam6' => $anam6,
                'anam7' => $anam7,
            ]
        ]);

        // return response()->json([
        //     'status' => true,
        //     'data' => $anam
        // ]);
    }

    function simpanAnamnesisRI(Request $request, $KUNJUNGAN)
    {
        // ==========================================
        // DATA KUNJUNGAN
        // ==========================================
        $getDataKunjungan = DB::table('pendaftaran.kunjungan as pk')
            ->join(
                'pendaftaran.pendaftaran as pp',
                'pp.NOMOR',
                '=',
                'pk.NOPEN'
            )
            ->select(
                'pp.NORM',
                'pp.NOMOR as NOPEN'
            )
            ->where('pk.NOMOR', $request->NOKUNJ)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'status'  => false,
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        DB::beginTransaction();

        try {

            // ==========================================
            // AUTO & ALLO
            // TABEL ANAMNESIS_DIPEROLEH
            // ==========================================
            DB::table('medicalrecord.anamnesis_diperoleh')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'AUTOANAMNESIS' => ($request->anam1 == 1) ? 1 : 0,
                        'ALLOANAMNESIS' => ($request->anam2 == 1) ? 1 : 0,
                        'DARI'          => $request->anamnesis_dari,
                        'OLEH'          => auth()->id(),
                        'STATUS'        => 1,
                        'TANGGAL'       => now()
                    ]
                );


            // ==========================================
            // KELUHAN UTAMA
            // TABEL KELUHAN_UTAMA
            // ==========================================
            if (
                $request->has('ku') &&
                $request->filled('ku')
            ) {

                DB::table('medicalrecord.keluhan_utama')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'DESKRIPSI'    => $request->ku,
                            'SNOMED_CT_ID' => 0,
                            'TANGGAL'      => now(),
                            'OLEH'         => auth()->id(),
                            'STATUS'       => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT PENYAKIT SEKARANG
            // TABEL ANAMNESIS
            // ==========================================
            if (
                $request->has('rps') &&
                $request->filled('rps')
            ) {

                DB::table('medicalrecord.anamnesis')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN'  => $request->NOKUNJ,
                            'PENDAFTARAN' => $getDataKunjungan->NOPEN
                        ],
                        [
                            'SNOMED_CT_ID' => 0,
                            'DESKRIPSI'    => $request->rps,
                            'TANGGAL'      => now(),
                            'OLEH'         => auth()->id(),
                            'STATUS'       => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT PENYAKIT DAHULU
            // TABEL RPP
            // ==========================================
            if (
                $request->has('rpd') &&
                $request->filled('rpd')
            ) {

                DB::table('medicalrecord.rpp')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'SNOMED_CT_ID' => 0,
                            'DESKRIPSI'    => $request->rpd,
                            'TANGGAL'      => now(),
                            'OLEH'         => auth()->id(),
                            'STATUS'       => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT PENYAKIT KELUARGA
            // TABEL RIWAYAT_PENYAKIT_KELUARGA
            // ==========================================
            if (
                $request->has('rpk_h') ||
                $request->has('rpk_d') ||
                $request->has('rpk_p') ||
                $request->has('rpk_a') ||
                (
                    $request->has('rpk_lain') &&
                    $request->filled('rpk_lain')
                )
            ) {

                DB::table('medicalrecord.riwayat_penyakit_keluarga')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'HIPERTENSI'       => $request->rpk_h ?? 0,
                            'DIABETES_MELITUS' => $request->rpk_d ?? 0,
                            'PENYAKIT_JANTUNG' => $request->rpk_p ?? 0,
                            'ASMA'             => $request->rpk_a ?? 0,
                            'LAINNYA'          => $request->rpk_lain,
                            'TANGGAL'          => now(),
                            'OLEH'             => auth()->id(),
                            'STATUS'           => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT KELAHIRAN / DATA ANAK
            // TABEL SIRMED_STATUS_REPRODUKSI
            // ==========================================
            if (
                $request->has('anam_rtk') ||
                $request->has('anam_k') ||
                $request->has('anam_uk') ||
                $request->has('anam_p') ||
                (
                    $request->has('anam_p_lain') &&
                    $request->filled('anam_p_lain')
                )
            ) {

                DB::table('medicalrecord.sirmed_status_reproduksi')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'RIWAYAT_TUMBUH_KEMBANG' => $request->anam_rtk,
                            'RIWAYAT_KELAHIRAN'      => $request->anam_k,
                            'USIA_KEHAMILAN'         => $request->anam_uk,
                            'PERSALINAN'             => $request->anam_p,
                            'PERSALINAN_LAINNYA'    => $request->anam_p_lain,
                            'TANGGAL'                => now(),
                            'OLEH'                   => auth()->id(),
                            'STATUS'                 => 1,
                        ]
                    );
            }
            if (
                $request->has('imunisasi') ||
                (
                    $request->has('imunisasi_lain') &&
                    $request->filled('imunisasi_lain')
                )
            ) {

                DB::table('medicalrecord.riwayat_tumbuh_kembang')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [
                        'IMUNISASI'      => $request->input('imunisasi'),
                        'IMUNISASI_LAIN' => $request->input('imunisasi_lain'),

                        'TANGGAL'        => now(),
                        'OLEH'           => auth()->id(),
                        'STATUS'         => 1,
                    ]
                );
            }


            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Anamnesis berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Anamnesis gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getAnamnesisSirmed($KUNJUNGAN)
    {
        $row = DB::table('medicalrecord.sirmed_anamnesa')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        $reproduksi = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_status_reproduksi',
            [
                'RIWAYAT_TUMBUH_KEMBANG',
                'RIWAYAT_KELAHIRAN',
                'USIA_KEHAMILAN',
                'PERSALINAN',
                'PERSALINAN_LAINNYA',
            ]
        );

        if ($row) {
            $anam1 = [
                'AUTOANAMNESIS' => $row->AUTOANAMNESIS,
                'ALLOANAMNESIS' => $row->ALLOANAMNESIS,
                'DARI' => $row->DARI,
            ];
            $anam2 = ['DESKRIPSI' => $row->KELUHAN_UTAMA];
            $anam3 = ['DESKRIPSI' => $row->RPS];
            $anam4 = ['DESKRIPSI' => $row->RPD];
            $anam5 = [
                'HIPERTENSI' => $row->RPK_HIPERTENSI,
                'DIABETES_MELITUS' => $row->RPK_DIABETES_MELITUS,
                'PENYAKIT_JANTUNG' => $row->RPK_PENYAKIT_JANTUNG,
                'ASMA' => $row->RPK_ASMA,
                'LAINNYA' => $row->RPK_LAINNYA,
            ];
            $anam7 = [
                'IMUNISASI' => $row->IMUNISASI,
                'IMUNISASI_LAIN' => $row->IMUNISASI_LAIN,
            ];
        } else {
            // Belum dimigrasikan: baca data lama dengan sumber dan format yang sama
            // seperti getAnamnesisRI(). GET hanya menampilkan data; POST berikutnya
            // dari Blade akan menyimpan hasil edit ke sirmed_anamnesa.
            $anam1 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.anamnesis_diperoleh',
                ['AUTOANAMNESIS', 'ALLOANAMNESIS', 'DARI']
            );
            $anam2 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.keluhan_utama',
                ['DESKRIPSI']
            );
            $anam3 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.anamnesis',
                ['DESKRIPSI']
            );
            $anam4 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.rpp',
                ['DESKRIPSI']
            );
            $anam5 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.riwayat_penyakit_keluarga',
                ['HIPERTENSI', 'DIABETES_MELITUS', 'PENYAKIT_JANTUNG', 'ASMA', 'LAINNYA']
            );
            $anam7 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.riwayat_tumbuh_kembang',
                ['IMUNISASI', 'IMUNISASI_LAIN']
            );
        }

        return response()->json([
            'status' => true,
            'data' => [
                'anam1' => $anam1,
                'anam2' => $anam2,
                'anam3' => $anam3,
                'anam4' => $anam4,
                'anam5' => $anam5,
                'anam6' => $reproduksi,
                'anam7' => $anam7,
            ],
        ]);
    }

    public function simpanAnamnesisSirmed(Request $request, $KUNJUNGAN)
    {
        $request->validate([
            'NOKUNJ' => ['required', 'string', 'max:19'],
            'anam1' => ['nullable', 'boolean'],
            'anam2' => ['nullable', 'boolean'],
            'anamnesis_dari' => ['nullable', 'string'],
            'ku' => ['nullable', 'string'],
            'rps' => ['nullable', 'string'],
            'rpd' => ['nullable', 'string'],
            'rpk_h' => ['nullable', 'boolean'],
            'rpk_d' => ['nullable', 'boolean'],
            'rpk_p' => ['nullable', 'boolean'],
            'rpk_a' => ['nullable', 'boolean'],
            'rpk_lain' => ['nullable', 'string'],
            'anam_rtk' => ['nullable', 'string'],
            'anam_k' => ['nullable', 'string'],
            'anam_uk' => ['nullable', 'numeric'],
            'anam_p' => ['nullable', 'integer', 'between:1,4'],
            'anam_p_lain' => ['nullable', 'string'],
            'imunisasi' => ['nullable', 'integer', 'between:1,4'],
            'imunisasi_lain' => ['nullable', 'string'],
        ]);

        if ($request->input('NOKUNJ') !== $KUNJUNGAN) {
            return response()->json([
                'status' => false,
                'message' => 'Nomor kunjungan pada request tidak sesuai dengan URL.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $KUNJUNGAN) {
                $anamnesisData = [
                    'AUTOANAMNESIS' => (int) ($request->input('anam1', 0) == 1),
                    'ALLOANAMNESIS' => (int) ($request->input('anam2', 0) == 1),
                    'DARI' => $request->input('anamnesis_dari'),
                    'KELUHAN_UTAMA' => $request->input('ku'),
                    'RPS' => $request->input('rps'),
                    'RPD' => $request->input('rpd'),
                    'RPK_HIPERTENSI' => (int) ($request->input('rpk_h', 0) == 1),
                    'RPK_DIABETES_MELITUS' => (int) ($request->input('rpk_d', 0) == 1),
                    'RPK_PENYAKIT_JANTUNG' => (int) ($request->input('rpk_p', 0) == 1),
                    'RPK_ASMA' => (int) ($request->input('rpk_a', 0) == 1),
                    'RPK_LAINNYA' => $request->input('rpk_lain'),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                    'TANGGAL' => now(),
                ];

                // Meniru perilaku form lama: bagian imunisasi hanya ditulis ketika
                // field imunisasi ikut terkirim (form anak dan ada pilihan).
                if ($request->has('imunisasi') || $request->filled('imunisasi_lain')) {
                    $anamnesisData['IMUNISASI'] = $request->input('imunisasi');
                    $anamnesisData['IMUNISASI_LAIN'] = $request->input('imunisasi_lain');
                }

                DB::table('medicalrecord.sirmed_anamnesa')->updateOrInsert(
                    ['KUNJUNGAN' => $KUNJUNGAN],
                    $anamnesisData
                );

                // Data anamnesis anak ini memang tetap berada di tabel reproduksi lama.
                if (
                    $request->has('anam_rtk') || $request->has('anam_k') ||
                    $request->has('anam_uk') || $request->has('anam_p') ||
                    $request->filled('anam_p_lain')
                ) {
                    DB::table('medicalrecord.sirmed_status_reproduksi')->updateOrInsert(
                        ['KUNJUNGAN' => $KUNJUNGAN],
                        [
                            'RIWAYAT_TUMBUH_KEMBANG' => $request->input('anam_rtk'),
                            'RIWAYAT_KELAHIRAN' => $request->input('anam_k'),
                            'USIA_KEHAMILAN' => $request->input('anam_uk'),
                            'PERSALINAN' => $request->input('anam_p'),
                            'PERSALINAN_LAINNYA' => $request->input('anam_p_lain'),
                            'TANGGAL' => now(),
                            'OLEH' => auth()->id(),
                            'STATUS' => 1,
                        ]
                    );
                }
            });

            return response()->json([
                'status' => true,
                'message' => 'Anamnesis berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Data anamnesis gagal disimpan.',
            ], 500);
        }
    }

    function getAnamnesisPerawat($KUNJUNGAN)
    {
        $anam1 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.anamnesis_diperoleh',
            [
                'AUTOANAMNESIS',
                'ALLOANAMNESIS',
                'DARI',
            ]
        );

        $anam2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.keluhan_utama',
            [
                'DESKRIPSI',
            ]
        );

        $anam3 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_anamnesis',
            [
                // 'AUTOANAMNESIS',
                // 'ALLOANAMNESIS',
                // 'DARI',
                // 'KELUHAN_UTAMA',
                'RPS',
                // 'RPD',
                // 'HIPERTENSI',
                // 'DIABETES_MELITUS',
                // 'PENYAKIT_JANTUNG',
                // 'ASMA',
                // 'LAINNYA',
                // 'RIWAYAT_TUMBUH_KEMBANG',
                // 'RIWAYAT_KELAHIRAN',
                // 'USIA_KEHAMILAN',
                // 'PERSALINAN',
                // 'PERSALINAN_LAINNYA',
                // 'IMUNISASI',
                // 'IMUNISASI_LAIN',
            ]
        );

        $anam4 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.rpp',
            [
                'DESKRIPSI',
            ]
        );

        $anam5 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.riwayat_penyakit_keluarga',
            [
                'HIPERTENSI',
                'DIABETES_MELITUS',
                'PENYAKIT_JANTUNG',
                'ASMA',
                'LAINNYA',
            ]
        );

        $anam6 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_status_reproduksi',
            [
                'RIWAYAT_TUMBUH_KEMBANG',
                'RIWAYAT_KELAHIRAN',
                'USIA_KEHAMILAN',
                'PERSALINAN',
                'PERSALINAN_LAINNYA',
            ]
        );

        $anam7 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.riwayat_tumbuh_kembang',
            [
                'IMUNISASI',
                'IMUNISASI_LAIN',
            ]
        );

        // $anam = array_merge(
        //     (array) $anam1
        // );
        $anam = array_merge(
            (array) $anam1,
            (array) $anam2,
            (array) $anam3,
            (array) $anam4,
            (array) $anam5,
            (array) $anam6,
            (array) $anam7
        );

        return response()->json([
            'status' => true,

            'data' => [
                'anam1' => $anam1,
                'anam2' => $anam2,
                'anam3' => $anam3,
                'anam4' => $anam4,
                'anam5' => $anam5,
                'anam6' => $anam6,
                'anam7' => $anam7,
            ]
        ]);

        // return response()->json([
        //     'status' => true,
        //     'data' => $anam
        // ]);
    }

    function simpanAnamnesisPerawat(Request $request, $KUNJUNGAN)
    {
        // ==========================================
        // DATA KUNJUNGAN
        // ==========================================
        $getDataKunjungan = DB::table('pendaftaran.kunjungan as pk')
            ->join(
                'pendaftaran.pendaftaran as pp',
                'pp.NOMOR',
                '=',
                'pk.NOPEN'
            )
            ->select(
                'pp.NORM',
                'pp.NOMOR as NOPEN'
            )
            ->where('pk.NOMOR', $request->NOKUNJ)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'status'  => false,
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        DB::beginTransaction();

        try {

            // ==========================================
            // AUTO & ALLO
            // TABEL ANAMNESIS_DIPEROLEH
            // ==========================================
            DB::table('medicalrecord.anamnesis_diperoleh')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'AUTOANAMNESIS' => ($request->anam1 == 1) ? 1 : 0,
                        'ALLOANAMNESIS' => ($request->anam2 == 1) ? 1 : 0,
                        'DARI'          => $request->anamnesis_dari,
                        'OLEH'          => auth()->id(),
                        'STATUS'        => 1,
                        'TANGGAL'       => now()
                    ]
                );


            // ==========================================
            // KELUHAN UTAMA
            // TABEL KELUHAN_UTAMA
            // ==========================================
            if (
                $request->has('ku') &&
                $request->filled('ku')
            ) {

                DB::table('medicalrecord.keluhan_utama')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'DESKRIPSI'    => $request->ku,
                            'SNOMED_CT_ID' => 0,
                            'TANGGAL'      => now(),
                            'OLEH'         => auth()->id(),
                            'STATUS'       => 1,
                        ]
                    );
            }

            // ==========================================
            // RPS
            // ==========================================
            $data = [];

            // if ($request->has('anam1')) {
            //     $data['AUTOANAMNESIS'] = $request->anam1 == 1 ? 1 : 0;
            // }
            // if ($request->has('anam2')) {
            //     $data['ALLOANAMNESIS'] = $request->anam2 == 1 ? 1 : 0;
            // }

            // if ($request->has('dari')) {
            //     $data['DARI'] = $request->dari ?? null;
            // }

            // if ($request->has('ku')) {
            //     $data['KELUHAN_UTAMA'] = $request->ku ?? '';
            // }

            if ($request->has('rps')) {
                $data['SNOMED_RPS'] = 0;
                $data['RPS'] = $request->rps ?? '';
            }

            // if ($request->has('rpd')) {
            //     $data['SNOMED_RPD'] = 0;
            //     $data['RPD'] = $request->rpd ?? '';
            // }

            // if ($request->has('rpk_h')) {
            //     $data['HIPERTENSI'] = $request->rpk_h ?? 0;
            // }

            // if ($request->has('rpk_d')) {
            //     $data['DIABETES_MELITUS'] = $request->rpk_d ?? 0;
            // }

            // if ($request->has('rpk_p')) {
            //     $data['PENYAKIT_JANTUNG'] = $request->rpk_p ?? 0;
            // }

            // if ($request->has('rpk_a')) {
            //     $data['ASMA'] = $request->rpk_a ?? 0;
            // }

            // if ($request->has('rpk_lain')) {
            //     $data['LAINNYA'] = $request->rpk_lain;
            // }

            // if ($request->has('anam_rtk')) {
            //     $data['RIWAYAT_TUMBUH_KEMBANG'] = $request->anam_rtk;
            // }
            // if ($request->has('anam_k')) {
            //     $data['RIWAYAT_KELAHIRAN'] = $request->anam_k;
            // }
            // if ($request->has('anam_uk')) {
            //     $data['USIA_KEHAMILAN'] = $request->anam_uk;
            // }
            // if ($request->has('anam_p')) {
            //     $data['PERSALINAN'] = $request->anam_p;
            // }
            // if ($request->has('anam_p_lain')) {
            //     $data['PERSALINAN_LAINNYA'] = $request->anam_p_lain;
            // }
            // if ($request->has('imunisasi')) {
            //     $data['IMUNISASI'] = $request->imunisasi;
            // }
            // if ($request->has('imunisasi_lain')) {
            //     $data['IMUNISASI_LAIN'] = $request->imunisasi_lain;
            // }

            $data['OLEH'] = auth()->id();
            $data['STATUS'] = 1;
            $data['TANGGAL'] = now();

            DB::table('medicalrecord.sirmed_anamnesis')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN'   => $request->NOKUNJ,
                        'PENDAFTARAN' => $getDataKunjungan->NOPEN
                    ],
                    $data
                );

            // ==========================================
            // RIWAYAT PENYAKIT DAHULU
            // TABEL RPP
            // ==========================================
            if (
                $request->has('rpd') &&
                $request->filled('rpd')
            ) {

                DB::table('medicalrecord.rpp')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'SNOMED_CT_ID' => 0,
                            'DESKRIPSI'    => $request->rpd,
                            'TANGGAL'      => now(),
                            'OLEH'         => auth()->id(),
                            'STATUS'       => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT PENYAKIT KELUARGA
            // TABEL RIWAYAT_PENYAKIT_KELUARGA
            // ==========================================
            if (
                $request->has('rpk_h') ||
                $request->has('rpk_d') ||
                $request->has('rpk_p') ||
                $request->has('rpk_a') ||
                (
                    $request->has('rpk_lain') &&
                    $request->filled('rpk_lain')
                )
            ) {

                DB::table('medicalrecord.riwayat_penyakit_keluarga')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'HIPERTENSI'       => $request->rpk_h ?? 0,
                            'DIABETES_MELITUS' => $request->rpk_d ?? 0,
                            'PENYAKIT_JANTUNG' => $request->rpk_p ?? 0,
                            'ASMA'             => $request->rpk_a ?? 0,
                            'LAINNYA'          => $request->rpk_lain,
                            'TANGGAL'          => now(),
                            'OLEH'             => auth()->id(),
                            'STATUS'           => 1,
                        ]
                    );
            }


            // ==========================================
            // RIWAYAT KELAHIRAN / DATA ANAK
            // TABEL SIRMED_STATUS_REPRODUKSI
            // ==========================================
            if (
                $request->has('anam_rtk') ||
                $request->has('anam_k') ||
                $request->has('anam_uk') ||
                $request->has('anam_p') ||
                (
                    $request->has('anam_p_lain') &&
                    $request->filled('anam_p_lain')
                )
            ) {

                DB::table('medicalrecord.sirmed_status_reproduksi')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ
                        ],
                        [
                            'RIWAYAT_TUMBUH_KEMBANG' => $request->anam_rtk,
                            'RIWAYAT_KELAHIRAN'      => $request->anam_k,
                            'USIA_KEHAMILAN'         => $request->anam_uk,
                            'PERSALINAN'             => $request->anam_p,
                            'PERSALINAN_LAINNYA'    => $request->anam_p_lain,
                            'TANGGAL'                => now(),
                            'OLEH'                   => auth()->id(),
                            'STATUS'                 => 1,
                        ]
                    );
            }
            if (
                $request->has('imunisasi') ||
                (
                    $request->has('imunisasi_lain') &&
                    $request->filled('imunisasi_lain')
                )
            ) {

                DB::table('medicalrecord.riwayat_tumbuh_kembang')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [
                        'IMUNISASI'      => $request->input('imunisasi'),
                        'IMUNISASI_LAIN' => $request->input('imunisasi_lain'),

                        'TANGGAL'        => now(),
                        'OLEH'           => auth()->id(),
                        'STATUS'         => 1,
                    ]
                );
            }

            // ==========================================
            // COMMIT
            // ==========================================
            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Anamnesis berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Anamnesis gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getAnamnesisPerawatSirmed($KUNJUNGAN)
    {
        $row = DB::table('medicalrecord.sirmed_anamnesa')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        // RPS tetap bersumber dari medicalrecord.sirmed_anamnesis.
        $anam3 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_anamnesis',
            ['RPS']
        );

        $anam6 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_status_reproduksi',
            [
                'RIWAYAT_TUMBUH_KEMBANG',
                'RIWAYAT_KELAHIRAN',
                'USIA_KEHAMILAN',
                'PERSALINAN',
                'PERSALINAN_LAINNYA',
            ]
        );

        if ($row) {
            $anam1 = [
                'AUTOANAMNESIS' => $row->AUTOANAMNESIS,
                'ALLOANAMNESIS' => $row->ALLOANAMNESIS,
                'DARI' => $row->DARI,
            ];
            $anam2 = ['DESKRIPSI' => $row->KELUHAN_UTAMA];
            $anam4 = ['DESKRIPSI' => $row->RPD];
            $anam5 = [
                'HIPERTENSI' => $row->RPK_HIPERTENSI,
                'DIABETES_MELITUS' => $row->RPK_DIABETES_MELITUS,
                'PENYAKIT_JANTUNG' => $row->RPK_PENYAKIT_JANTUNG,
                'ASMA' => $row->RPK_ASMA,
                'LAINNYA' => $row->RPK_LAINNYA,
            ];
            $anam7 = [
                'IMUNISASI' => $row->IMUNISASI,
                'IMUNISASI_LAIN' => $row->IMUNISASI_LAIN,
            ];
        } else {
            // Data lama ditampilkan saat belum ada row gabungan. Setelah diedit,
            // simpanAnamnesisPerawat menulis data non-RPS ke sirmed_anamnesa.
            $anam1 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.anamnesis_diperoleh',
                ['AUTOANAMNESIS', 'ALLOANAMNESIS', 'DARI']
            );
            $anam2 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.keluhan_utama',
                ['DESKRIPSI']
            );
            $anam4 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.rpp',
                ['DESKRIPSI']
            );
            $anam5 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.riwayat_penyakit_keluarga',
                ['HIPERTENSI', 'DIABETES_MELITUS', 'PENYAKIT_JANTUNG', 'ASMA', 'LAINNYA']
            );
            $anam7 = $this->getData(
                $KUNJUNGAN,
                'medicalrecord.riwayat_tumbuh_kembang',
                ['IMUNISASI', 'IMUNISASI_LAIN']
            );
        }

        return response()->json([
            'status' => true,
            'data' => [
                'anam1' => $anam1,
                'anam2' => $anam2,
                'anam3' => $anam3,
                'anam4' => $anam4,
                'anam5' => $anam5,
                'anam6' => $anam6,
                'anam7' => $anam7,
            ],
        ]);
    }

    public function simpanAnamnesisPerawatSirmed(Request $request, $KUNJUNGAN)
    {
        $request->validate([
            'NOKUNJ' => ['required', 'string', 'max:19'],
            'anam1' => ['nullable', 'boolean'],
            'anam2' => ['nullable', 'boolean'],
            'anamnesis_dari' => ['nullable', 'string'],
            'ku' => ['nullable', 'string'],
            'rps' => ['nullable', 'string'],
            'rpd' => ['nullable', 'string'],
            'rpk_h' => ['nullable', 'boolean'],
            'rpk_d' => ['nullable', 'boolean'],
            'rpk_p' => ['nullable', 'boolean'],
            'rpk_a' => ['nullable', 'boolean'],
            'rpk_lain' => ['nullable', 'string'],
            'anam_rtk' => ['nullable', 'string'],
            'anam_k' => ['nullable', 'string'],
            'anam_uk' => ['nullable', 'numeric'],
            'anam_p' => ['nullable', 'integer', 'between:1,4'],
            'anam_p_lain' => ['nullable', 'string'],
            'imunisasi' => ['nullable', 'integer', 'between:1,4'],
            'imunisasi_lain' => ['nullable', 'string'],
        ]);

        if ($request->input('NOKUNJ') !== $KUNJUNGAN) {
            return response()->json([
                'status' => false,
                'message' => 'Nomor kunjungan pada request tidak sesuai URL.',
            ], 422);
        }

        $kunjungan = DB::table('pendaftaran.kunjungan as pk')
            ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->where('pk.NOMOR', $KUNJUNGAN)
            ->select('pp.NOMOR as NOPEN')
            ->first();

        if (!$kunjungan) {
            return response()->json([
                'status' => false,
                'message' => 'Data kunjungan tidak ditemukan.',
            ], 404);
        }

        try {
            DB::transaction(function () use ($request, $KUNJUNGAN, $kunjungan) {
                // Semua anamnesis selain RPS disimpan ke tabel gabungan.
                $dataAnamnesa = [
                    'AUTOANAMNESIS' => (int) ($request->input('anam1', 0) == 1),
                    'ALLOANAMNESIS' => (int) ($request->input('anam2', 0) == 1),
                    'DARI' => $request->input('anamnesis_dari'),
                    'KELUHAN_UTAMA' => $request->input('ku'),
                    'RPD' => $request->input('rpd'),
                    'RPK_HIPERTENSI' => (int) ($request->input('rpk_h', 0) == 1),
                    'RPK_DIABETES_MELITUS' => (int) ($request->input('rpk_d', 0) == 1),
                    'RPK_PENYAKIT_JANTUNG' => (int) ($request->input('rpk_p', 0) == 1),
                    'RPK_ASMA' => (int) ($request->input('rpk_a', 0) == 1),
                    'RPK_LAINNYA' => $request->input('rpk_lain'),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                    'TANGGAL' => now(),
                ];

                // Imunisasi hanya dikirim untuk form anak saat ada pilihan.
                if ($request->has('imunisasi') || $request->filled('imunisasi_lain')) {
                    $dataAnamnesa['IMUNISASI'] = $request->input('imunisasi');
                    $dataAnamnesa['IMUNISASI_LAIN'] = $request->input('imunisasi_lain');
                }

                DB::table('medicalrecord.sirmed_anamnesa')->updateOrInsert(
                    ['KUNJUNGAN' => $KUNJUNGAN],
                    $dataAnamnesa
                );

                // RPS tetap disimpan di tabel terpisah sirmed_anamnesis.
                if ($request->has('rps')) {
                    DB::table('medicalrecord.sirmed_anamnesis')->updateOrInsert(
                        [
                            'KUNJUNGAN' => $KUNJUNGAN,
                            'PENDAFTARAN' => $kunjungan->NOPEN,
                        ],
                        [
                            'SNOMED_RPS' => 0,
                            'RPS' => $request->input('rps', ''),
                            'OLEH' => auth()->id(),
                            'STATUS' => 1,
                            'TANGGAL' => now(),
                        ]
                    );
                }

                // Riwayat kelahiran/tumbuh kembang tetap di tabel reproduksi.
                if (
                    $request->has('anam_rtk') || $request->has('anam_k') ||
                    $request->has('anam_uk') || $request->has('anam_p') ||
                    $request->filled('anam_p_lain')
                ) {
                    DB::table('medicalrecord.sirmed_status_reproduksi')->updateOrInsert(
                        ['KUNJUNGAN' => $KUNJUNGAN],
                        [
                            'RIWAYAT_TUMBUH_KEMBANG' => $request->input('anam_rtk'),
                            'RIWAYAT_KELAHIRAN' => $request->input('anam_k'),
                            'USIA_KEHAMILAN' => $request->input('anam_uk'),
                            'PERSALINAN' => $request->input('anam_p'),
                            'PERSALINAN_LAINNYA' => $request->input('anam_p_lain'),
                            'TANGGAL' => now(),
                            'OLEH' => auth()->id(),
                            'STATUS' => 1,
                        ]
                    );
                }
            });

            return response()->json([
                'status' => true,
                'message' => 'Anamnesis Perawat berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Data Anamnesis Perawat gagal disimpan.',
            ], 500);
        }
    }

    function getTandaVitalRI($PPA, $KUNJUNGAN)
    {
        // if ($PPA == 'dokter') {
        //     $PPA = 1;
        // } else if ($PPA == 'perawat') {
        //     $PPA = 2;
        // } else {
        //     $PPA = 0;
        // }

        $ttv1 = DB::table('medicalrecord.tanda_vital')
            ->select(
                'KEADAAN_UMUM',
                'SISTOLIK',
                'DISTOLIK',
                'FREKUENSI_NADI',
                'FREKUENSI_NADI_CB',
                'SUHU',
                'SATURASI_O2',
                'FREKUENSI_NAFAS',
                'FREKUENSI_NAFAS_CB',
                'EYE',
                'VERBAL',
                'MOTORIK',
                'GCS',
                'KESADARAN_NEONATUS',
                'VISUS_OD',
                'VISUS_OS',
                'TIO_OD',
                'TIO_OS'
            )
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            // ->where('PPA', $PPA)
            ->orderByDesc('ID')
            ->first();

        $ttv2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.edukasi_emergency',
            [
                'EDUKASI',
            ]
        );

        $ttv3 = DB::table('medicalrecord.nutrisi')
            ->select(
                'BERAT_BADAN',
                'TINGGI_BADAN',
                'INDEX_MASSA_TUBUH'
            )
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            // ->where('PPA', $PPA)
            ->orderByDesc('ID')
            ->first();

        $ttv = array_merge(
            (array) $ttv1,
            (array) $ttv2,
            (array) $ttv3
        );

        return response()->json([
            'status' => true,
            'data' => $ttv
        ]);
    }

    function simpanTandaVitalRI(Request $request, $PPA, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            if ($PPA == 'dokter') {
                $PPA = 1;
            } else if ($PPA == 'perawat') {
                $PPA = 2;
            } else {
                $PPA = 0;
            }

            $existing = DB::table('medicalrecord.tanda_vital')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                // ->where('PPA', $PPA)
                ->orderByDesc('ID')
                ->first();

            $data = [
                'KEADAAN_UMUM'         => $request->tv_keu ?? '',
                'SISTOLIK'             => $request->tv_td_up ?? 0,
                'DISTOLIK'             => $request->tv_td_down ?? 0,
                'FREKUENSI_NADI'       => $request->tv_nadi ?? 0,
                'FREKUENSI_NADI_CB'    => $request->tv_nadi_cb ?? null,
                'SUHU'                 => $request->tv_suhu ?? 0,
                'SATURASI_O2'          => $request->tv_spo2 ?? 0,
                'FREKUENSI_NAFAS'      => $request->tv_nafas ?? 0,
                'FREKUENSI_NAFAS_CB'   => $request->tv_nafas_cb ?? null,
                'EYE'                  => $request->tv_gcs_e ?? 0,
                'VERBAL'               => $request->tv_gcs_v ?? 0,
                'MOTORIK'              => $request->tv_gcs_m ?? 0,
                'GCS'                  => $request->tv_gcs_t ?? 0,
                'KESADARAN_NEONATUS'   => $request->kesadaran_neonatus ?? 0,
                'VISUS_OD'             => $request->tv_visus_od ?? 0,
                'VISUS_OS'             => $request->tv_visus_os ?? 0,
                'TIO_OD'               => $request->tv_tio_od ?? 0,
                'TIO_OS'               => $request->tv_tio_os ?? 0,
                'WAKTU_PEMERIKSAAN'    => now(),
                'OLEH'                 => auth()->id(),
                'STATUS'               => 1,
                'TANGGAL'              => now(),
            ];

            if ($existing) {

                DB::table('medicalrecord.tanda_vital')
                    ->where('ID', $existing->ID)
                    ->update($data);

            } else {

                DB::table('medicalrecord.tanda_vital')
                    ->insert(array_merge(
                        [
                            'KUNJUNGAN' => $KUNJUNGAN,
                        ],
                        $data
                    ));
            }

            DB::table('medicalrecord.nutrisi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN,
                    'PPA'       => $PPA
                ],
                [
                    'DATA_PENGUKURAN'       => 1,
                    'BERAT_BADAN'           => $request->tv_bb,
                    'TINGGI_BADAN'          => $request->tv_tb,
                    'INDEX_MASSA_TUBUH'     => $request->filled('gizi_imt')
                                                ? round((float) $request->gizi_imt, 2)
                                                : 0,
                    'TANGGAL_PEMERIKSAAN'   => now(),
                    'OLEH'                  => auth()->id(),
                    'STATUS'                => 1,
                    'TANGGAL'               => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Tanda Vital berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Tanda Vital gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getTandaVitalRJ($PPA, $KUNJUNGAN)
    {
        // if ($PPA == 'dokter') {
        //     $PPA = 1;
        // } else if ($PPA == 'perawat') {
        //     $PPA = 2;
        // } else {
        //     $PPA = 0;
        // }

        $ttv1 = DB::table('medicalrecord.tanda_vital')
            ->select(
                'KEADAAN_UMUM',
                'SISTOLIK',
                'DISTOLIK',
                'FREKUENSI_NADI',
                'FREKUENSI_NADI_CB',
                'SUHU',
                'SATURASI_O2',
                'FREKUENSI_NAFAS',
                'FREKUENSI_NAFAS_CB',
                'EYE',
                'VERBAL',
                'MOTORIK',
                'GCS',
                'KESADARAN_NEONATUS',
                'VISUS_OD',
                'VISUS_OS',
                'TIO_OD',
                'TIO_OS'
            )
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            // ->where('PPA', $PPA)
            ->orderByDesc('ID')
            ->first();

        $ttv2 = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.edukasi_emergency',
            [
                'EDUKASI',
            ]
        );

        $ttv3 = DB::table('medicalrecord.nutrisi')
            ->select(
                'BERAT_BADAN',
                'TINGGI_BADAN',
                'INDEX_MASSA_TUBUH'
            )
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            // ->where('PPA', $PPA)
            ->orderByDesc('ID')
            ->first();

        $ttv = array_merge(
            (array) $ttv1,
            (array) $ttv2,
            (array) $ttv3
        );

        return response()->json([
            'status' => true,
            'data' => $ttv
        ]);
    }

    function simpanTandaVitalRJ(Request $request, $PPA, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            if ($PPA == 'dokter') {
                $PPA = 1;
            } else if ($PPA == 'perawat') {
                $PPA = 2;
            } else {
                $PPA = 0;
            }

            $existing = DB::table('medicalrecord.tanda_vital')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                // ->where('PPA', $PPA)
                ->orderByDesc('ID')
                ->first();

            $data = [
                'KEADAAN_UMUM'         => $request->tv_keu ?? '',
                'SISTOLIK'             => $request->tv_td_up ?? 0,
                'DISTOLIK'             => $request->tv_td_down ?? 0,
                'FREKUENSI_NADI'       => $request->tv_nadi ?? 0,
                'FREKUENSI_NADI_CB'    => $request->tv_nadi_cb ?? null,
                'SUHU'                 => $request->tv_suhu ?? 0,
                'SATURASI_O2'          => $request->tv_spo2 ?? 0,
                'FREKUENSI_NAFAS'      => $request->tv_nafas ?? 0,
                'FREKUENSI_NAFAS_CB'   => $request->tv_nafas_cb ?? null,
                'EYE'                  => $request->tv_gcs_e ?? 0,
                'VERBAL'               => $request->tv_gcs_v ?? 0,
                'MOTORIK'              => $request->tv_gcs_m ?? 0,
                'GCS'                  => $request->tv_gcs_t ?? 0,
                'KESADARAN_NEONATUS'   => $request->kesadaran_neonatus ?? 0,
                'VISUS_OD'             => $request->tv_visus_od ?? 0,
                'VISUS_OS'             => $request->tv_visus_os ?? 0,
                'TIO_OD'               => $request->tv_tio_od ?? 0,
                'TIO_OS'               => $request->tv_tio_os ?? 0,
                'WAKTU_PEMERIKSAAN'    => now(),
                'OLEH'                 => auth()->id(),
                'STATUS'               => 1,
                'TANGGAL'              => now(),
            ];

            if ($existing) {

                DB::table('medicalrecord.tanda_vital')
                    ->where('ID', $existing->ID)
                    ->update($data);

            } else {

                DB::table('medicalrecord.tanda_vital')
                    ->insert(array_merge(
                        [
                            'KUNJUNGAN' => $KUNJUNGAN,
                        ],
                        $data
                    ));
            }

            DB::table('medicalrecord.nutrisi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN,
                    'PPA'       => $PPA
                ],
                [
                    'DATA_PENGUKURAN'       => 1,
                    'BERAT_BADAN'           => $request->tv_bb,
                    'TINGGI_BADAN'          => $request->tv_tb,
                    'INDEX_MASSA_TUBUH'     => $request->filled('gizi_imt')
                                                ? round((float) $request->gizi_imt, 2)
                                                : 0,
                    'TANGGAL_PEMERIKSAAN'   => now(),
                    'OLEH'                  => auth()->id(),
                    'STATUS'                => 1,
                    'TANGGAL'               => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Tanda Vital berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Tanda Vital gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getTandaVitalTf(Request $request, $KUNJUNGAN)
    {
        $transfer = (int) $request->get('transfer', 1);

        if (!in_array($transfer, [1, 2], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter transfer tidak valid.'
            ], 422);
        }

        $ttv1 = DB::table('medicalrecord.tanda_vital_transfer')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('TRANSFER', $transfer)
            ->first();

        $ttv2 = DB::table('medicalrecord.nutrisi_transfer')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        $ttv = [
            'KEADAAN_UMUM'       => $ttv1->KEADAAN_UMUM ?? null,
            'SISTOLIK'           => $ttv1->SISTOLIK ?? null,
            'DISTOLIK'           => $ttv1->DISTOLIK ?? null,
            'FREKUENSI_NADI'     => $ttv1->FREKUENSI_NADI ?? null,
            'FREKUENSI_NADI_CB'  => $ttv1->FREKUENSI_NADI_CB ?? null,
            'SUHU'               => $ttv1->SUHU ?? null,
            'SATURASI_O2'        => $ttv1->SATURASI_O2 ?? null,
            'FREKUENSI_NAFAS'    => $ttv1->FREKUENSI_NAFAS ?? null,
            'FREKUENSI_NAFAS_CB' => $ttv1->FREKUENSI_NAFAS_CB ?? null,

            'EYE'                => $ttv1->EYE ?? null,
            'VERBAL'             => $ttv1->VERBAL ?? null,
            'MOTORIK'            => $ttv1->MOTORIK ?? null,
            'GCS'                => $ttv1->GCS ?? null,

            'TRANSFER'           => $ttv1->TRANSFER ?? null,

            'BERAT_BADAN'        => $ttv2->BERAT_BADAN ?? null,
            'TINGGI_BADAN'       => $ttv2->TINGGI_BADAN ?? null,
            'INDEX_MASSA_TUBUH'  => $ttv2->INDEX_MASSA_TUBUH ?? null,
        ];

        return response()->json([
            'status' => true,
            'data' => $ttv
        ]);
    }

    function simpanTandaVitalTf(Request $request, $KUNJUNGAN)
    {

        DB::beginTransaction();

        try {

            DB::table('medicalrecord.tanda_vital_transfer')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN,
                    'TRANSFER'  => $request->transfer ?? 0,
                ],
                [
                    'KEADAAN_UMUM'       => $request->tv_keu_tf ?? '',
                    'SISTOLIK'           => $request->tv_td_up_tf ?? 0,
                    'DISTOLIK'           => $request->tv_td_down_tf ?? 0,
                    'FREKUENSI_NADI'     => $request->tv_nadi_tf ?? 0,
                    'FREKUENSI_NADI_CB'  => $request->tv_nadi_cb_tf ?? null,
                    'SUHU'               => $request->tv_suhu_tf ?? 0,
                    'SATURASI_O2'        => $request->tv_spo2_tf ?? 0,
                    'FREKUENSI_NAFAS'    => $request->tv_nafas_tf ?? 0,
                    'FREKUENSI_NAFAS_CB' => $request->tv_nafas_cb_tf ?? null,

                    'EYE'                => $request->tv_gcs_e_tf ?? 0,
                    'VERBAL'             => $request->tv_gcs_v_tf ?? 0,
                    'MOTORIK'            => $request->tv_gcs_m_tf ?? 0,
                    'GCS'                => $request->tv_gcs_t_tf ?? 0,

                    'OLEH'               => auth()->id(),
                    'STATUS'             => 1,
                    'TANGGAL'            => now(),
                ]
            );

            DB::table('medicalrecord.nutrisi_transfer')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'DATA_PENGUKURAN'       => 1,
                    'BERAT_BADAN'           => $request->tv_bb_tf,
                    'TINGGI_BADAN'          => $request->tv_tb_tf,
                    'INDEX_MASSA_TUBUH'     => $request->filled('gizi_imt_tf')
                                                ? round((float) $request->gizi_imt_tf, 2)
                                                : 0,
                    'TANGGAL_PEMERIKSAAN'   => now(),
                    'OLEH'                  => auth()->id(),
                    'STATUS'                => 1,
                    'TANGGAL'               => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Tanda Vital berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Tanda Vital gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getPemeriksaanObsgyn($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_pemeriksaan_obsgyn',
            [
                'FISIK',
                'OBSTETRI',
                'GYNEKOLOGI',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanPemeriksaanObsgyn(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.sirmed_pemeriksaan_obsgyn')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ ?? $KUNJUNGAN
                ],
                [
                    'PENDAFTARAN'  => DB::table('pendaftaran.kunjungan')->where('NOMOR', $request->NOKUNJ ?? $KUNJUNGAN)->value('NOPEN'),
                    'FISIK' => $request->pfisik,
                    'OBSTETRI' => $request->pobs,
                    'GYNEKOLOGI' => $request->pgyn,

                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            // $deskripsi = [];

            // if (!empty($request->pfisik)) {
            //     $deskripsi[] =
            //         '<b>Pemeriksaan Fisik:</b> ' . $request->pfisik;
            // }

            // if (!empty($request->pobs)) {
            //     $deskripsi[] =
            //         '<b>Pemeriksaan Obstetri:</b> ' . $request->pobs;
            // }

            // if (!empty($request->pgyn)) {
            //     $deskripsi[] =
            //         '<b>Pemeriksaan Gynekologi:</b> ' . $request->pgyn;
            // }

            // if (!empty($deskripsi)) {

            //     $deskripsiText = implode('<br>', $deskripsi);

            //     DB::table('medicalrecord.pemeriksaan_fisik')
            //         ->updateOrInsert(
            //             [
            //                 'KUNJUNGAN' => $KUNJUNGAN,
            //                 'PENDAFTARAN' => DB::table('pendaftaran.kunjungan')->where('NOMOR', $KUNJUNGAN)->value('NOPEN'),
            //             ],
            //             [
            //                 'DESKRIPSI' => $deskripsiText,
            //                 'OLEH' => auth()->id(),
            //                 'STATUS' => 1,
            //             ]
            //         );
            // }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Obsgyn berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Pemeriksaan Obsgyn gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    function getPenunjangLain($KUNJUNGAN)
    {

        $eeg = DB::table('medicalrecord.pemeriksaan_eeg')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first([
                'HASIL',
                'KESIMPULAN',
            ]);

        $penunjang = DB::table('medicalrecord.sirmed_pemeriksaan_penunjang_lain')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first([
                'DESKRIPSI',
            ]);

        return response()->json([
            'status' => true,
            'data' => (object) [
                'KUNJUNGAN'  => $KUNJUNGAN,
                'HASIL'      => $eeg->HASIL ?? null,
                'KESIMPULAN' => $eeg->KESIMPULAN ?? null,
                'DESKRIPSI'  => $penunjang->DESKRIPSI ?? null,
            ]
        ]);
    }

    function simpanPenunjangLain(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.pemeriksaan_eeg')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ ?? $KUNJUNGAN
                ],
                [
                    'HASIL' => $request->usg_hasil ?? '',
                    'KESIMPULAN' => $request->usg_kesimpulan ?? '',
                    'DOKTER'  => DB::table('pendaftaran.kunjungan')->where('NOMOR', $request->NOKUNJ ?? $KUNJUNGAN)->value('DPJP'),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::table('medicalrecord.sirmed_pemeriksaan_penunjang_lain')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ ?? $KUNJUNGAN
                ],
                [
                    'PENDAFTARAN'  => DB::table('pendaftaran.kunjungan')->where('NOMOR', $request->NOKUNJ ?? $KUNJUNGAN)->value('NOPEN'),
                    'DESKRIPSI' => $request->penlain,

                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Penunjang Lain berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Data Pemeriksaan Penunjang Lain gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getRiwayatNikah($kunjungan)
    {
        $riwayat_nikah = DB::table('medicalrecord.sirmed_riwayat_nikah as rn')
            ->select('rn.*')
            ->where('rn.KUNJUNGAN', $kunjungan)
            ->where('rn.STATUS', 1)
            ->get();

        $data = [
            'kunjungan' => $kunjungan,
            'riw_nikah' => $riwayat_nikah,
        ];

        return response()->json($data);
    }

    public function simpanRiwayatNikah(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'tahun' => ['required', 'integer', 'min:1', 'max:100'],
                'ket' => [
                    'required',
                    'in:Menikah,Belum Menikah,Cerai Hidup,Cerai Mati'
                ],
            ],
            [
                'tahun.required' => 'Lama Pernikahan wajib diisi.',
                'tahun.integer'  => 'Lama Pernikahan harus berupa angka.',
                'tahun.min'      => 'Lama Pernikahan minimal 1 tahun.',
                'tahun.max'      => 'Lama Pernikahan maksimal 100 tahun.',

                'ket.required' => 'Keterangan wajib dipilih.',
                'ket.in'       => 'Keterangan yang dipilih tidak valid.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::table('medicalrecord.sirmed_riwayat_nikah')->insert([
            'KUNJUNGAN'  => $KUNJUNGAN,
            'LAMA_NIKAH' => $request->tahun,
            'KETERANGAN' => $request->ket,
            'OLEH'       => auth()->id(),
            'TANGGAL'    => now(),
            'STATUS'     => 1,
        ]);

        return response()->json([
            'message' => 'Data riwayat pernikahan berhasil disimpan.'
        ], 200);
    }

    public function hapusRiwayatNikah($KUNJUNGAN, $ID)
    {
        DB::table('medicalrecord.sirmed_riwayat_nikah')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('ID', $ID)
            ->update(['STATUS' => 0]);

        return response()->json(['message' => 'Data riwayat pernikahan berhasil dihapus.'], 200);
    }

    public function getRiwayatKb($kunjungan)
    {
        $riwayat_kb = DB::table('medicalrecord.sirmed_riwayat_kb_menstruasi as rkm')
            ->where('rkm.KUNJUNGAN', $kunjungan)
            ->where('rkm.STATUS', 1)
            ->first();

        $data = [
            'kunjungan' => $kunjungan,
            'riw_kb'    => $riwayat_kb,
        ];

        return response()->json($data);
    }


    public function simpanRiwayatKb(Request $request, $KUNJUNGAN)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'tidak_kb'           => ['nullable'],
                'kb_suntik'          => ['nullable'],
                'kb_iud'             => ['nullable'],
                'kb_pil'             => ['nullable'],
                'kb_kondom'          => ['nullable'],
                'kb_kalender'        => ['nullable'],
                'kb_mow'             => ['nullable'],
                'kb_mop'             => ['nullable'],
                'kb_implan'          => ['nullable'],

                'kb_keluhan'         => ['nullable'],
                'menstruasi_teratur' => ['nullable'],
                'menstruasi_keluhan' => ['nullable'],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {

            // ==========================================================
            // DATA YANG AKAN DISIMPAN
            // ==========================================================

            $data = [
                'TIDAK_KB'   => $request->tidak_kb == 1 ? 1 : 0,
                'KB_SUNTIK'   => $request->kb_suntik == 1 ? 1 : 0,
                'KB_IUD'      => $request->kb_iud == 1 ? 1 : 0,
                'KB_PIL'      => $request->kb_pil == 1 ? 1 : 0,
                'KB_KONDOM'   => $request->kb_kondom == 1 ? 1 : 0,
                'KB_KALENDER' => $request->kb_kalender == 1 ? 1 : 0,
                'KB_MOW'      => $request->kb_mow == 1 ? 1 : 0,
                'KB_MOP'      => $request->kb_mop == 1 ? 1 : 0,
                'KB_IMPLAN'   => $request->kb_implan == 1 ? 1 : 0,

                'KB_KELUHAN'         => $request->kb_keluhan,

                'MENSTRUASI_TERATUR' => $request->menstruasi_teratur,

                'MENSTRUASI_KELUHAN' => $request->menstruasi_keluhan,

                'OLEH'               => auth()->id(),
                'TANGGAL'            => now(),
                'STATUS'             => 1,
            ];


            // ==========================================================
            // SIMPAN DENGAN UPDATE OR INSERT
            // ==========================================================

            $existing = DB::table('medicalrecord.sirmed_riwayat_kb_menstruasi')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->first();

            if ($existing) {

                DB::table('medicalrecord.sirmed_riwayat_kb_menstruasi')
                    ->where('ID', $existing->ID)
                    ->update($data);

            } else {

                $data['KUNJUNGAN'] = $KUNJUNGAN;

                DB::table('medicalrecord.sirmed_riwayat_kb_menstruasi')
                    ->insert($data);
            }


            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Data riwayat KB dan menstruasi berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            \Log::error('Gagal menyimpan riwayat KB dan menstruasi', [
                'KUNJUNGAN' => $KUNJUNGAN,
                'error'     => $e->getMessage(),
                'line'      => $e->getLine(),
                'file'      => $e->getFile(),
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Data riwayat KB dan menstruasi gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function hapusRiwayatKb($KUNJUNGAN, $ID)
    {
        DB::table('medicalrecord.sirmed_riwayat_kb_menstruasi')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('ID', $ID)
            ->update([
                'STATUS' => 0
            ]);

        return response()->json([
            'message' => 'Data riwayat KB dan menstruasi berhasil dihapus.'
        ], 200);
    }

    public function getPemeriksaanFisikObs($KUNJUNGAN)
    {
        try {

            $data = DB::table('medicalrecord.sirmed_pemeriksaan_fisik_obsgyn')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            return response()->json([
                'status' => true,
                'data'   => $data
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Pemeriksaan Fisik Obsgyn.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanPemeriksaanFisikObs(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | USER
            |--------------------------------------------------------------------------
            */

            $oleh = auth()->user()->ID ?? auth()->id();


            /*
            |--------------------------------------------------------------------------
            | PEMERIKSAAN FISIK OBSGYN
            |--------------------------------------------------------------------------
            */

            DB::table('medicalrecord.sirmed_pemeriksaan_fisik_obsgyn')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [

                        // ==========================================================
                        // MATA
                        // ==========================================================

                        'MATA'              => $request->input('mata'),
                        'MATA_KETERANGAN'   => $request->input('mata_keterangan'),


                        // ==========================================================
                        // SKLERA
                        // ==========================================================

                        'SKLERA'            => $request->input('sklera'),

                        // ==========================================================
                        // KONJUNGTIVA
                        // ==========================================================

                        'KONJUNGTIVA'            => $request->input('konj'),


                        // ==========================================================
                        // KEPALA
                        // ==========================================================

                        'KEPALA'            => $request->input('kepala'),
                        'KEPALA_KETERANGAN' => $request->input('kepala_keterangan'),


                        // ==========================================================
                        // TELINGA
                        // ==========================================================

                        'TELINGA'            => $request->input('telinga'),
                        'TELINGA_KETERANGAN' => $request->input('telinga_keterangan'),


                        // ==========================================================
                        // HIDUNG
                        // ==========================================================

                        'HIDUNG'            => $request->input('hidung'),
                        'HIDUNG_KETERANGAN' => $request->input('hidung_keterangan'),


                        // ==========================================================
                        // TENGGOROKAN
                        // ==========================================================

                        'TENGGOROKAN'            => $request->input('tenggorokan'),
                        'TENGGOROKAN_KETERANGAN' => $request->input('tenggorokan_keterangan'),


                        // ==========================================================
                        // LEHER
                        // ==========================================================

                        'LEHER'            => $request->input('leher'),
                        'LEHER_KETERANGAN' => $request->input('leher_keterangan'),


                        // ==========================================================
                        // DADA
                        // ==========================================================

                        'DADA'            => $request->input('dada'),
                        'DADA_KETERANGAN' => $request->input('dada_keterangan'),


                        // ==========================================================
                        // JANTUNG
                        // ==========================================================

                        'JANTUNG'            => $request->input('jantung'),
                        'JANTUNG_KETERANGAN' => $request->input('jantung_keterangan'),


                        // ==========================================================
                        // PARU
                        // ==========================================================

                        'PARU'            => $request->input('paru'),
                        'PARU_KETERANGAN' => $request->input('paru_keterangan'),


                        // ==========================================================
                        // ABDOMEN
                        // ==========================================================

                        'ABDOMEN'            => $request->input('abdomen'),
                        'ABDOMEN_KETERANGAN' => $request->input('abdomen_keterangan'),


                        // ==========================================================
                        // ANGGOTA GERAK ATAS
                        // ==========================================================

                        'ANGGOTA_GERAK_ATAS'
                            => $request->input('anggota_gerak_atas'),


                        // ==========================================================
                        // ANGGOTA GERAK BAWAH
                        // ==========================================================

                        'ANGGOTA_GERAK_BAWAH'
                            => $request->input('anggota_gerak_bawah'),


                        // ==========================================================
                        // AUDIT
                        // ==========================================================

                        'TANGGAL' => now(),
                        'OLEH'    => $oleh,
                        'STATUS'  => 1,
                    ]
                );


            DB::commit();


            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Fisik Obsgyn berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();


            return response()->json([
                'status'  => false,
                'message' => 'Pemeriksaan Fisik Obsgyn gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getPemeriksaanKhususObs($KUNJUNGAN)
    {
        try {

            $dataDb = DB::table('medicalrecord.sirmed_pemeriksaan_khusus_obsgyn')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            if (!$dataDb) {
                return response()->json([
                    'status' => true,
                    'data'   => null
                ]);
            }

            $data = [

                // ==========================================================
                // DADA
                // ==========================================================
                'mammae' => $dataDb->MAMMAE ?? 0,
                'areola' => $dataDb->AREOLA ?? 0,
                'puting' => $dataDb->PUTING ?? 0,
                'kolostrum1' => $dataDb->KOLOSTRUM1 ?? 0,
                'kolostrum2' => $dataDb->KOLOSTRUM2 ?? 0,

                'kolostrum_keterangan'
                    => $dataDb->KOLOSTRUM_KETERANGAN ?? null,


                // ==========================================================
                // ABDOMEN - INSPEKSI
                // ==========================================================
                'abdomen_luka_bekas_op'
                    => $dataDb->ABDOMEN_LUKA_BEKAS_OP ?? 0,

                'abdomen_linea_alba'
                    => $dataDb->ABDOMEN_LINEA_ALBA ?? 0,

                'abdomen_linea_nigra'
                    => $dataDb->ABDOMEN_LINEA_NIGRA ?? 0,

                'abdomen_striae_livida'
                    => $dataDb->ABDOMEN_STRIAE_LIVIDA ?? 0,

                'abdomen_striae_albican'
                    => $dataDb->ABDOMEN_STRIAE_ALBICAN ?? 0,


                // ==========================================================
                // LEOPOLD
                // ==========================================================
                'leopold_1_tfu'
                    => $dataDb->LEOPOLD_1_TFU ?? null,

                'leopold_2'
                    => $dataDb->LEOPOLD_2 ?? null,

                'leopold_3'
                    => $dataDb->LEOPOLD_3 ?? null,

                'leopold_4'
                    => $dataDb->LEOPOLD_4 ?? null,


                // ==========================================================
                // AUSKULTASI
                // ==========================================================
                'djj'
                    => $dataDb->DJJ ?? null,

                'djj_kondisi'
                    => $dataDb->DJJ_KONDISI ?? null,


                // ==========================================================
                // HIS / KONTRAKSI
                // ==========================================================
                'his'
                    => $dataDb->HIS ?? null,

                'his_durasi'
                    => $dataDb->HIS_DURASI ?? null,

                'his_kekuatan'
                    => $dataDb->HIS_KEKUATAN ?? null,


                // ==========================================================
                // ANOGENITAL
                // ==========================================================
                'anogenital_darah'
                    => $dataDb->ANOGENITAL_DARAH ?? 0,

                'anogenital_lendir'
                    => $dataDb->ANOGENITAL_LENDIR ?? 0,

                'anogenital_air_ketuban'
                    => $dataDb->ANOGENITAL_AIR_KETUBAN ?? 0,

                'anogenital_lainnya'
                    => $dataDb->ANOGENITAL_LAINNYA ?? 0,

                'anogenital_lainnya_keterangan'
                    => $dataDb->ANOGENITAL_LAINNYA_KETERANGAN ?? null,


                // ==========================================================
                // LAIN-LAIN
                // ==========================================================
                'vagina_taucher'
                    => $dataDb->VAGINA_TAUCHER ?? null,

                'pemeriksaan_lain_lain'
                    => $dataDb->PEMERIKSAAN_LAIN_LAIN ?? null,
            ];

            return response()->json([
                'status' => true,
                'data'   => $data
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Pemeriksaan Khusus.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanPemeriksaanKhususObs(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $oleh = auth()->user()->ID ?? auth()->id();

            DB::table('medicalrecord.sirmed_pemeriksaan_khusus_obsgyn')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [

                        // ==================================================
                        // DADA
                        // ==================================================
                        'MAMMAE'
                            => $request->input('mammae', 0),

                        'AREOLA'
                            => $request->input('areola', 0),

                        'PUTING'
                            => $request->input('puting', 0),

                        'KOLOSTRUM1'
                            => $request->input('kolostrum1', 0),

                        'KOLOSTRUM2'
                            => $request->input('kolostrum2', 0),

                        'KOLOSTRUM_KETERANGAN'
                            => $request->input('kolostrum_keterangan'),


                        // ==================================================
                        // ABDOMEN - INSPEKSI
                        // ==================================================
                        'ABDOMEN_LUKA_BEKAS_OP'
                            => $request->input('abdomen_luka_bekas_op', 0),

                        'ABDOMEN_LINEA_ALBA'
                            => $request->input('abdomen_linea_alba', 0),

                        'ABDOMEN_LINEA_NIGRA'
                            => $request->input('abdomen_linea_nigra', 0),

                        'ABDOMEN_STRIAE_LIVIDA'
                            => $request->input('abdomen_striae_livida', 0),

                        'ABDOMEN_STRIAE_ALBICAN'
                            => $request->input('abdomen_striae_albican', 0),


                        // ==================================================
                        // LEOPOLD
                        // ==================================================
                        'LEOPOLD_1_TFU'
                            => $request->input('leopold_1_tfu'),

                        'LEOPOLD_2'
                            => $request->input('leopold_2'),

                        'LEOPOLD_3'
                            => $request->input('leopold_3'),

                        'LEOPOLD_4'
                            => $request->input('leopold_4'),


                        // ==================================================
                        // AUSKULTASI
                        // ==================================================
                        'DJJ'
                            => $request->input('djj'),

                        'DJJ_KONDISI'
                            => $request->input('djj_kondisi'),


                        // ==================================================
                        // HIS / KONTRAKSI
                        // ==================================================
                        'HIS'
                            => $request->input('his'),

                        'HIS_DURASI'
                            => $request->input('his_durasi'),

                        'HIS_KEKUATAN'
                            => $request->input('his_kekuatan'),


                        // ==================================================
                        // ANOGENITAL
                        // ==================================================
                        'ANOGENITAL_DARAH'
                            => $request->input('anogenital_darah', 0),

                        'ANOGENITAL_LENDIR'
                            => $request->input('anogenital_lendir', 0),

                        'ANOGENITAL_AIR_KETUBAN'
                            => $request->input('anogenital_air_ketuban', 0),

                        'ANOGENITAL_LAINNYA'
                            => $request->input('anogenital_lainnya', 0),

                        'ANOGENITAL_LAINNYA_KETERANGAN'
                            => $request->input('anogenital_lainnya_keterangan'),


                        // ==================================================
                        // LAIN-LAIN
                        // ==================================================
                        'VAGINA_TAUCHER'
                            => $request->input('vagina_taucher'),

                        'PEMERIKSAAN_LAIN_LAIN'
                            => $request->input('pemeriksaan_lain_lain'),


                        // ==================================================
                        // AUDIT
                        // ==================================================
                        'TANGGAL' => now(),
                        'OLEH'    => $oleh,
                        'STATUS'  => 1,
                    ]
                );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Khusus berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Pemeriksaan Khusus gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getRiwayatImunisasi($KUNJUNGAN)
    {
        try {

            $data = DB::table('medicalrecord.riwayat_tumbuh_kembang')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            if (!$data) {
                return response()->json([
                    'status' => true,
                    'data'   => null
                ]);
            }

            return response()->json([
                'status' => true,
                'data'   => [
                    'imunisasi'     => $data->IMUNISASI ?? null,
                    'imunisasi_lain'=> $data->IMUNISASI_LAIN ?? null,
                ]
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Riwayat Imunisasi.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanRiwayatImunisasi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $oleh = auth()->user()->ID ?? auth()->id();

            DB::table('medicalrecord.riwayat_tumbuh_kembang')->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'IMUNISASI'      => $request->input('imunisasi'),
                    'IMUNISASI_LAIN' => $request->input('imunisasi_lain'),

                    'TANGGAL'        => now(),
                    'OLEH'           => $oleh,
                    'STATUS'         => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Riwayat Imunisasi berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Riwayat Imunisasi gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getStatusObstetriNeonatus($KUNJUNGAN)
    {
        try {

            $obstetri = DB::table('medicalrecord.sirmed_status_obstetri')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();

            $neonatus = DB::table('medicalrecord.sirmed_status_neonatus')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            return response()->json([
                'status' => true,

                'obstetri' => $obstetri ? [
                    'so_umur_ibu'          => $obstetri->UMUR_IBU,
                    'so_g'                 => $obstetri->G,
                    'so_p'                 => $obstetri->P,
                    'so_a'                 => $obstetri->A,

                    'so_umur_kehamilan'    => $obstetri->UMUR_KEHAMILAN,

                    'so_komplikasi'        => $obstetri->KOMPLIKASI,
                    'so_komplikasi_ket'    => $obstetri->KOMPLIKASI_KET,

                    'so_gol_darah_ibu'     => $obstetri->GOL_DARAH_IBU,
                    'so_rh_ibu'            => $obstetri->RH_IBU,

                    'so_gol_darah_ayah'    => $obstetri->GOL_DARAH_AYAH,
                    'so_rh_ayah'           => $obstetri->RH_AYAH,
                    'so_gol_ayah_tidak'    => $obstetri->GOL_AYAH_TIDAK,

                    'so_kk_pecah_jam'      => $obstetri->KK_PECAH_JAM,
                ] : null,


                'neonatus' => $neonatus ? [
                    'sn_tanggal_lahir'          => $neonatus->TANGGAL_LAHIR,
                    'sn_jam_lahir'              => $neonatus->JAM_LAHIR,

                    'sn_jenis_kelamin'         => $neonatus->JENIS_KELAMIN,

                    'sn_bb_lahir'              => $neonatus->BB_LAHIR,
                    'sn_pb_lahir'              => $neonatus->PB_LAHIR,

                    'sn_lk'                    => $neonatus->LK,
                    'sn_ld'                    => $neonatus->LD,
                    'sn_lp'                    => $neonatus->LP,
                    'sn_lila'                  => $neonatus->LILA,

                    'sn_resusitasi_intubasi'   => $neonatus->RESUSITASI_INTUBASI,
                    'sn_resusitasi_pompa'      => $neonatus->RESUSITASI_POMPA,

                    'sn_berulang'              => $neonatus->BERULANG,

                    'sn_jenis_partus'          => $neonatus->JENIS_PARTUS,

                    'sn_indikasi'              => $neonatus->INDIKASI,
                ] : null,
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil Status Obstetri dan Neonatus.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanStatusObstetriNeonatus(
        Request $request,
        $KUNJUNGAN
    ) {
        DB::beginTransaction();

        try {

            $oleh = auth()->user()->ID ?? auth()->id();


            /*
            |--------------------------------------------------------------------------
            | STATUS OBSTETRI
            |--------------------------------------------------------------------------
            */

            DB::table('medicalrecord.sirmed_status_obstetri')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [
                        'UMUR_IBU'
                            => $request->input('so_umur_ibu'),

                        'G'
                            => $request->input('so_g'),

                        'P'
                            => $request->input('so_p'),

                        'A'
                            => $request->input('so_a'),

                        'UMUR_KEHAMILAN'
                            => $request->input('so_umur_kehamilan'),

                        'KOMPLIKASI'
                            => $request->input('so_komplikasi'),

                        'KOMPLIKASI_KET'
                            => $request->input('so_komplikasi_ket'),

                        'GOL_DARAH_IBU'
                            => $request->input('so_gol_darah_ibu'),

                        'RH_IBU'
                            => $request->input('so_rh_ibu'),

                        'GOL_DARAH_AYAH'
                            => $request->input('so_gol_darah_ayah'),

                        'RH_AYAH'
                            => $request->input('so_rh_ayah'),

                        'GOL_AYAH_TIDAK'
                            => $request->input('so_gol_ayah_tidak', 0),

                        'KK_PECAH_JAM'
                            => $request->input('so_kk_pecah_jam'),

                        'TANGGAL' => now(),
                        'OLEH'    => $oleh,
                        'STATUS'  => 1,
                    ]
                );


            /*
            |--------------------------------------------------------------------------
            | STATUS NEONATUS
            |--------------------------------------------------------------------------
            */

            DB::table('medicalrecord.sirmed_status_neonatus')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [
                        'TANGGAL_LAHIR'
                            => $request->input('sn_tanggal_lahir'),

                        'JAM_LAHIR'
                            => $request->input('sn_jam_lahir'),

                        'JENIS_KELAMIN'
                            => $request->input('sn_jenis_kelamin'),

                        'BB_LAHIR'
                            => $request->input('sn_bb_lahir'),

                        'PB_LAHIR'
                            => $request->input('sn_pb_lahir'),

                        'LK'
                            => $request->input('sn_lk'),

                        'LD'
                            => $request->input('sn_ld'),

                        'LP'
                            => $request->input('sn_lp'),

                        'LILA'
                            => $request->input('sn_lila'),

                        'RESUSITASI_INTUBASI'
                            => $request->input(
                                'sn_resusitasi_intubasi',
                                0
                            ),

                        'RESUSITASI_POMPA'
                            => $request->input(
                                'sn_resusitasi_pompa',
                                0
                            ),

                        'BERULANG'
                            => $request->input('sn_berulang'),

                        'JENIS_PARTUS'
                            => $request->input('sn_jenis_partus'),

                        'INDIKASI'
                            => $request->input('sn_indikasi'),

                        'TANGGAL' => now(),
                        'OLEH'    => $oleh,
                        'STATUS'  => 1,
                    ]
                );

            /*
            |--------------------------------------------------------------------------
            | PENILAIAN AWAL BAYI
            |--------------------------------------------------------------------------
            | Jika minimal salah satu dari BB, PB, LK, LD, LP, LILA terisi,
            | sinkronkan ke sirmed_penilaian_awal_bayi
            |--------------------------------------------------------------------------
            */

            $bbLahir = $request->input('sn_bb_lahir');
            $pbLahir = $request->input('sn_pb_lahir');
            $lk      = $request->input('sn_lk');
            $ld      = $request->input('sn_ld');
            $lp      = $request->input('sn_lp');
            $lila    = $request->input('sn_lila');

            $adaDataAntropometri =
                $bbLahir !== null && $bbLahir !== ''
                || $pbLahir !== null && $pbLahir !== ''
                || $lk !== null && $lk !== ''
                || $ld !== null && $ld !== ''
                || $lp !== null && $lp !== ''
                || $lila !== null && $lila !== '';

            if ($adaDataAntropometri) {

                DB::table('medicalrecord.sirmed_penilaian_awal_bayi')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $KUNJUNGAN
                        ],
                        [
                            'BBL'  => $bbLahir,
                            'PBL'  => $pbLahir,
                            'LK'   => $lk,
                            'LD'   => $ld,
                            'LP'   => $lp,
                            'LILA' => $lila,

                            'TANGGAL' => now(),
                            'OLEH'    => $oleh,
                            'STATUS'  => 1,
                        ]
                    );
            }

            DB::commit();


            return response()->json([
                'status'  => true,
                'message' => 'Status Obstetri dan Neonatus berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Status Obstetri dan Neonatus gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getPenilaianAwalBayi($kunjungan)
    {
        $data = DB::table('medicalrecord.sirmed_penilaian_awal_bayi')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function simpanPenilaianAwalBayi(Request $request, $kunjungan)
    {
        DB::beginTransaction();

        try {

            $oleh = auth()->user()->ID ?? auth()->id();


            // ======================================================
            // STATUS BAYI
            // ======================================================

            $statusBayi = $request->apgar_status_bayi;


            // ======================================================
            // DEFAULT
            // ======================================================

            $data = [

                 // ==================================================
                // INTRA NATAL
                // ==================================================

                'UMUR_KEHAMILAN' =>
                    $request->umur,

                'JENIS_PERSALINAN' =>
                    $request->jenis_per,

                'PENYULIT_PERSALINAN' =>
                    $request->penyulit,

                'PENYULIT_LAIN' =>
                    $request->penyulit_lain,

                'KOMPLIKASI_PERSALINAN' =>
                    $request->komplikasi,

                'KOMPLIKASI_LAIN' =>
                    $request->komplikasi_lain,


                // ==================================================
                // POST NATAL
                // ==================================================

                'BBL' =>
                    $request->bbl,

                'PBL' =>
                    $request->pbl,

                'LK' =>
                    $request->lk,

                'LD' =>
                    $request->ld,

                'LP' =>
                    $request->lp,

                'LILA' =>
                    $request->lila,

                'TRAUMA_LAHIR' =>
                    $request->trauma,

                'USAHA_NAFAS' =>
                    $request->nafas,


                // ==================================================
                // APGAR STATUS BAYI
                // ==================================================

                'APGAR_STATUS_BAYI' => $statusBayi,

                // APGAR
                'APGAR_1_MENIT_DENYUT'       => $request->apgar_1_menit_denyut,
                'APGAR_1_MENIT_PERNAFASAN'   => $request->apgar_1_menit_pernafasan,
                'APGAR_1_MENIT_TONUS'        => $request->apgar_1_menit_tonus,
                'APGAR_1_MENIT_RANGSANG'     => $request->apgar_1_menit_rangsang,
                'APGAR_1_MENIT_WARNA'        => $request->apgar_1_menit_warna,
                'APGAR_TOTAL_1_MENIT'        => $request->apgar_total_1_menit,

                'APGAR_5_MENIT_DENYUT'       => $request->apgar_5_menit_denyut,
                'APGAR_5_MENIT_PERNAFASAN'   => $request->apgar_5_menit_pernafasan,
                'APGAR_5_MENIT_TONUS'        => $request->apgar_5_menit_tonus,
                'APGAR_5_MENIT_RANGSANG'     => $request->apgar_5_menit_rangsang,
                'APGAR_5_MENIT_WARNA'        => $request->apgar_5_menit_warna,
                'APGAR_TOTAL_5_MENIT'        => $request->apgar_total_5_menit,

                'APGAR_10_MENIT_DENYUT'      => $request->apgar_10_menit_denyut,
                'APGAR_10_MENIT_PERNAFASAN'  => $request->apgar_10_menit_pernafasan,
                'APGAR_10_MENIT_TONUS'       => $request->apgar_10_menit_tonus,
                'APGAR_10_MENIT_RANGSANG'    => $request->apgar_10_menit_rangsang,
                'APGAR_10_MENIT_WARNA'       => $request->apgar_10_menit_warna,
                'APGAR_TOTAL_10_MENIT'       => $request->apgar_total_10_menit,


                // RESUSITASI
                'APGAR_RESUSITASI'
                    => $request->apgar_resusitasi,

                'APGAR_LANGKAH_AWAL'
                    => $request->apgar_langkah_awal ?? 0,

                'APGAR_LANGKAH_AWAL_DETIK'
                    => $request->apgar_langkah_awal_detik,

                'APGAR_VTP'
                    => $request->apgar_vtp ?? 0,

                'APGAR_VTP_DETIK'
                    => $request->apgar_vtp_detik,

                'APGAR_KOMPRESI_DADA'
                    => $request->apgar_kompresi_dada ?? 0,

                'APGAR_KOMPRESI_DADA_DETIK'
                    => $request->apgar_kompresi_dada_detik,

                'APGAR_ETT'
                    => $request->apgar_ett ?? 0,

                'APGAR_RESUSITASI_DIHENTIKAN'
                    => $request->apgar_resusitasi_dihentikan ?? 0,

                'APGAR_RESUSITASI_DIHENTIKAN_MENIT'
                    => $request->apgar_resusitasi_dihentikan_menit,


                // UMUM
                'APGAR_TANGGAL'
                    => $request->apgar_tanggal,

                'APGAR_JAM'
                    => $request->apgar_jam,

                'APGAR_BB_SEKARANG'
                    => $request->apgar_bb_sekarang,

                'OLEH' => $oleh,
                'STATUS' => 1,
            ];


            // ======================================================
            // PENTING
            // JIKA BUGAR -> HAPUS SEMUA RESUSITASI
            // ======================================================

            if ($statusBayi === 'bugar') {

                $data['APGAR_RESUSITASI'] = null;

                $data['APGAR_LANGKAH_AWAL'] = 0;
                $data['APGAR_LANGKAH_AWAL_DETIK'] = null;

                $data['APGAR_VTP'] = 0;
                $data['APGAR_VTP_DETIK'] = null;

                $data['APGAR_KOMPRESI_DADA'] = 0;
                $data['APGAR_KOMPRESI_DADA_DETIK'] = null;

                $data['APGAR_ETT'] = 0;

                $data['APGAR_RESUSITASI_DIHENTIKAN'] = 0;
                $data['APGAR_RESUSITASI_DIHENTIKAN_MENIT'] = null;

            }


            // ======================================================
            // JIKA TIDAK BUGAR -> HAPUS SEMUA APGAR
            // ======================================================

            // if ($statusBayi === 'tidak_bugar') {

            //     $data['APGAR_1_MENIT_DENYUT'] = null;
            //     $data['APGAR_1_MENIT_PERNAFASAN'] = null;
            //     $data['APGAR_1_MENIT_TONUS'] = null;
            //     $data['APGAR_1_MENIT_RANGSANG'] = null;
            //     $data['APGAR_1_MENIT_WARNA'] = null;
            //     $data['APGAR_TOTAL_1_MENIT'] = null;


            //     $data['APGAR_5_MENIT_DENYUT'] = null;
            //     $data['APGAR_5_MENIT_PERNAFASAN'] = null;
            //     $data['APGAR_5_MENIT_TONUS'] = null;
            //     $data['APGAR_5_MENIT_RANGSANG'] = null;
            //     $data['APGAR_5_MENIT_WARNA'] = null;
            //     $data['APGAR_TOTAL_5_MENIT'] = null;


            //     $data['APGAR_10_MENIT_DENYUT'] = null;
            //     $data['APGAR_10_MENIT_PERNAFASAN'] = null;
            //     $data['APGAR_10_MENIT_TONUS'] = null;
            //     $data['APGAR_10_MENIT_RANGSANG'] = null;
            //     $data['APGAR_10_MENIT_WARNA'] = null;
            //     $data['APGAR_TOTAL_10_MENIT'] = null;

            // }


            // ======================================================
            // SIMPAN
            // ======================================================

            DB::table('medicalrecord.sirmed_penilaian_awal_bayi')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $kunjungan
                    ],
                    $data
                );

            // ======================================================
            // SINKRONISASI ANTROPOMETRI KE STATUS NEONATUS
            // ======================================================

            $bbLahir = $request->input('bbl');
            $pbLahir = $request->input('pbl');
            $lk      = $request->input('lk');
            $ld      = $request->input('ld');
            $lp      = $request->input('lp');
            $lila    = $request->input('lila');

            // Cek apakah minimal salah satu antropometri diisi
            $adaAntropometri =
                ($bbLahir !== null && $bbLahir !== '') ||
                ($pbLahir !== null && $pbLahir !== '') ||
                ($lk !== null && $lk !== '') ||
                ($ld !== null && $ld !== '') ||
                ($lp !== null && $lp !== '') ||
                ($lila !== null && $lila !== '');

            if ($adaAntropometri) {

                DB::table('medicalrecord.sirmed_status_neonatus')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $kunjungan
                        ],
                        [
                            'BB_LAHIR' => $bbLahir,
                            'PB_LAHIR' => $pbLahir,
                            'LK'       => $lk,
                            'LD'       => $ld,
                            'LP'       => $lp,
                            'LILA'     => $lila,
                            'TANGGAL'  => now(),
                            'OLEH'     => $oleh,
                            'STATUS'   => 1,
                        ]
                    );
            }

            // ======================================================
            // SIMPAN PEMERIKSAAN FISIK / DESKRIPSI CPPT
            // ======================================================

            $deskripsi = [];

            // ======================================================
            // STATUS BAYI
            // ======================================================

            if ($statusBayi !== null) {

                $statusBayiLabel = match ($statusBayi) {
                    'bugar' => 'Bugar',
                    'tidak_bugar' => 'Tidak Bugar',
                    default => $statusBayi,
                };

                $deskripsi[] = 'Status Bayi: ' . $statusBayiLabel;
            }


            // ======================================================
            // APGAR BAYI BUGAR
            // ======================================================

            if ($statusBayi === 'bugar') {

                $apgarMenit = [
                    1 => [
                        'DENYUT' => 'APGAR 1 Menit - Denyut',
                        'PERNAFASAN' => 'APGAR 1 Menit - Pernafasan',
                        'TONUS' => 'APGAR 1 Menit - Tonus',
                        'RANGSANG' => 'APGAR 1 Menit - Rangsang',
                        'WARNA' => 'APGAR 1 Menit - Warna',
                        'TOTAL' => 'APGAR Total 1 Menit',
                    ],
                    5 => [
                        'DENYUT' => 'APGAR 5 Menit - Denyut',
                        'PERNAFASAN' => 'APGAR 5 Menit - Pernafasan',
                        'TONUS' => 'APGAR 5 Menit - Tonus',
                        'RANGSANG' => 'APGAR 5 Menit - Rangsang',
                        'WARNA' => 'APGAR 5 Menit - Warna',
                        'TOTAL' => 'APGAR Total 5 Menit',
                    ],
                    10 => [
                        'DENYUT' => 'APGAR 10 Menit - Denyut',
                        'PERNAFASAN' => 'APGAR 10 Menit - Pernafasan',
                        'TONUS' => 'APGAR 10 Menit - Tonus',
                        'RANGSANG' => 'APGAR 10 Menit - Rangsang',
                        'WARNA' => 'APGAR 10 Menit - Warna',
                        'TOTAL' => 'APGAR Total 10 Menit',
                    ],
                ];

                foreach ($apgarMenit as $menit => $fields) {

                    foreach ($fields as $suffix => $label) {

                        if ($suffix === 'TOTAL') {
                            $field = 'APGAR_TOTAL_' . $menit . '_MENIT';
                        } else {
                            $field = 'APGAR_' . $menit . '_MENIT_' . $suffix;
                        }

                        $value = $data[$field] ?? null;

                        if ($value !== null && $value !== '') {
                            $deskripsi[] = $label . ': ' . $value;
                        }
                    }
                }
            }


            // ======================================================
            // APGAR BAYI TIDAK BUGAR
            // ======================================================

            if ($statusBayi === 'tidak_bugar') {

                if (($data['APGAR_RESUSITASI'] ?? null) !== null) {

                    $resusitasiLabel = match ($data['APGAR_RESUSITASI']) {
                        'dilakukan' => 'Dilakukan',
                        'tidak_dilakukan' => 'Tidak Dilakukan',
                        default => $data['APGAR_RESUSITASI'],
                    };

                    $deskripsi[] =
                        'APGAR Resusitasi: ' . $resusitasiLabel;
                }

                if (($data['APGAR_LANGKAH_AWAL'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Langkah Awal: ' .
                        ((int) $data['APGAR_LANGKAH_AWAL'] === 1
                            ? 'Ya'
                            : 'Tidak');
                }

                if (($data['APGAR_LANGKAH_AWAL_DETIK'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Langkah Awal Detik: ' .
                        $data['APGAR_LANGKAH_AWAL_DETIK'];
                }

                if (($data['APGAR_VTP'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR VTP: ' .
                        ((int) $data['APGAR_VTP'] === 1
                            ? 'Ya'
                            : 'Tidak');
                }

                if (($data['APGAR_VTP_DETIK'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR VTP Detik: ' .
                        $data['APGAR_VTP_DETIK'];
                }

                if (($data['APGAR_KOMPRESI_DADA'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Kompresi Dada: ' .
                        ((int) $data['APGAR_KOMPRESI_DADA'] === 1
                            ? 'Ya'
                            : 'Tidak');
                }

                if (($data['APGAR_KOMPRESI_DADA_DETIK'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Kompresi Dada Detik: ' .
                        $data['APGAR_KOMPRESI_DADA_DETIK'];
                }

                if (($data['APGAR_ETT'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR ETT: ' .
                        ((int) $data['APGAR_ETT'] === 1
                            ? 'Ya'
                            : 'Tidak');
                }

                if (($data['APGAR_RESUSITASI_DIHENTIKAN'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Resusitasi Dihentikan: ' .
                        ((int) $data['APGAR_RESUSITASI_DIHENTIKAN'] === 1
                            ? 'Ya'
                            : 'Tidak');
                }

                if (($data['APGAR_RESUSITASI_DIHENTIKAN_MENIT'] ?? null) !== null) {
                    $deskripsi[] =
                        'APGAR Resusitasi Dihentikan Menit: ' .
                        $data['APGAR_RESUSITASI_DIHENTIKAN_MENIT'];
                }
            }


            // ======================================================
            // DATA UMUM
            // ======================================================

            if (($data['APGAR_TANGGAL'] ?? null) !== null) {
                $deskripsi[] =
                    'APGAR Tanggal: ' . $data['APGAR_TANGGAL'];
            }

            if (($data['APGAR_JAM'] ?? null) !== null) {
                $deskripsi[] =
                    'APGAR Jam: ' . $data['APGAR_JAM'];
            }

            if (($data['APGAR_BB_SEKARANG'] ?? null) !== null) {
                $deskripsi[] =
                    'APGAR BB Sekarang: ' .
                    $data['APGAR_BB_SEKARANG'] .
                    ' gram';
            }

            $fisikNeo = DB::table(
                'medicalrecord.sirmed_pemeriksaan_fisik_neonatus'
            )
                ->where('KUNJUNGAN', $kunjungan)
                ->where('STATUS', 1)
                ->first();

            if ($fisikNeo) {

                $skipFields = [
                    'ID',
                    'KUNJUNGAN',
                    'TANGGAL',
                    'OLEH',
                    'STATUS',

                    // Field yang akan kita format khusus
                    'ROOTING',
                    'SUCKING',
                    'MORO',
                    'ASYMMETRIC_TONIC_NECK',
                    'BABINSKI',
                    'MENGGENGGAM',
                    'SUARA_DIAM',
                    'SUARA_MERINTIH',
                    'SUARA_KUAT',
                    'IKRENIK',
                    'KULIT_KETERANGAN',
                ];

                // ==========================================
                // PEMERIKSAAN FISIK UMUM
                // ==========================================
                foreach ((array) $fisikNeo as $field => $value) {

                    if (in_array($field, $skipFields)) {
                        continue;
                    }

                    $value = $this->pemfisValue($value);

                    if ($value === null) {
                        continue;
                    }

                    $label = ucwords(
                        strtolower(
                            str_replace('_', ' ', $field)
                        )
                    );

                    $deskripsi[] = $label . ': ' . $value;
                }

                // ==========================================
                // NEUROLOGI
                // ==========================================
                $deskripsi[] = 'Neurologi';

                $neurologi = [
                    'ROOTING' => 'Rooting',
                    'SUCKING' => 'Sucking',
                    'MORO' => 'Moro',
                    'ASYMMETRIC_TONIC_NECK' => 'Asymmetric Tonic Neck',
                    'BABINSKI' => 'Babinski',
                    'MENGGENGGAM' => 'Menggenggam',
                ];

                foreach ($neurologi as $field => $label) {

                    $value = (int) ($fisikNeo->$field ?? 0);

                    $deskripsi[] = $label . ': ' . ($value === 1 ? 'Ya' : 'Tidak');
                }

                // ==========================================
                // KULIT
                // ==========================================
                $deskripsi[] = 'Kulit';

                // Suara: ambil yang nilainya 1
                $suara = null;

                if ((int) ($fisikNeo->SUARA_DIAM ?? 0) === 1) {
                    $suara = 'Suara Diam';
                } elseif ((int) ($fisikNeo->SUARA_MERINTIH ?? 0) === 1) {
                    $suara = 'Suara Merintih';
                } elseif ((int) ($fisikNeo->SUARA_KUAT ?? 0) === 1) {
                    $suara = 'Suara Kuat';
                }

                if ($suara !== null) {
                    $deskripsi[] = 'Suara: ' . $suara;
                }

                // Ikrenik
                $ikrenik = (int) ($fisikNeo->IKRENIK ?? 0);

                $deskripsi[] = 'Ikrenik: ' . ($ikrenik === 1 ? 'Ya' : 'Tidak');

                // Keterangan kulit
                $kulitKeterangan = $this->pemfisValue(
                    $fisikNeo->KULIT_KETERANGAN ?? null
                );

                if ($kulitKeterangan !== null) {
                    $deskripsi[] = 'Keterangan: ' . $kulitKeterangan;
                }
            }


            // ======================================================
            // SIMPAN KE PEMERIKSAAN_FISIK
            // ======================================================

            if (!empty($deskripsi)) {

                $deskripsiText = implode('<br>', $deskripsi);

                DB::table('medicalrecord.pemeriksaan_fisik')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $kunjungan,
                            'PENDAFTARAN' => DB::table('pendaftaran.kunjungan')->where('NOMOR', $kunjungan)->value('NOPEN'),
                        ],
                        [
                            'DESKRIPSI' => $deskripsiText,
                            'OLEH' => $oleh,
                            'STATUS' => 1,
                        ]
                    );
            }

            DB::commit();


            return response()->json([
                'success' => true,
                'message' => 'Penilaian awal bayi berhasil disimpan'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getPemeriksaanFisikNeo($KUNJUNGAN)
    {
        try {

            $data = DB::table('medicalrecord.sirmed_pemeriksaan_fisik_neonatus')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            return response()->json([
                'status' => true,
                'data'   => $data
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Pemeriksaan Fisik Neonatus.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }


    public function simpanPemeriksaanFisikNeo(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | USER
            |--------------------------------------------------------------------------
            */

            $oleh = auth()->user()->ID ?? auth()->id();


            /*
            |--------------------------------------------------------------------------
            | PEMERIKSAAN FISIK NEONATUS
            |--------------------------------------------------------------------------
            */

            DB::table('medicalrecord.sirmed_pemeriksaan_fisik_neonatus')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN
                    ],
                    [

                        // ==========================================================
                        // KEPALA
                        // ==========================================================

                        'BENTUK'
                            => $request->bentuk,

                        'SUTURAE'
                            => $request->suturae,

                        'FONTANELLA'
                            => $request->fontanella,

                        'MATA'
                            => $request->mata,

                        'HIDUNG'
                            => $request->hidung,

                        'CAPUT_SUCCEDANEUM'
                            => $request->caput_succedaneum,

                        'CEPHAL_HEMATOM'
                            => $request->cephal_hematom,

                        'TELINGA'
                            => $request->telinga,

                        'MULUT'
                            => $request->mulut,

                        'LEHER'
                            => $request->leher,


                        // ==========================================================
                        // PARU
                        // ==========================================================

                        'PARU'
                            => $request->paru,


                        // ==========================================================
                        // JANTUNG
                        // ==========================================================

                        'JANTUNG'
                            => $request->jantung,


                        // ==========================================================
                        // ABDOMEN
                        // ==========================================================

                        'ABDOMEN'
                            => $request->abdomen,


                        // ==========================================================
                        // EKSTREMITAS
                        // ==========================================================

                        'EKSTREMITAS'
                            => $request->ekstremitas,


                        // ==========================================================
                        // NEUROLOGI
                        // ==========================================================

                        'ROOTING'
                            => $request->rooting ? 1 : 0,

                        'SUCKING'
                            => $request->sucking ? 1 : 0,

                        'MORO'
                            => $request->moro ? 1 : 0,

                        'ASYMMETRIC_TONIC_NECK'
                            => $request->asymmetric_tonic_neck ? 1 : 0,

                        'BABINSKI'
                            => $request->babinski ? 1 : 0,

                        'MENGGENGGAM'
                            => $request->menggenggam ? 1 : 0,


                        // ==========================================================
                        // SUARA
                        // ==========================================================

                        'SUARA_DIAM'
                            => $request->suara_diam ? 1 : 0,

                        'SUARA_MERINTIH'
                            => $request->suara_merintih ? 1 : 0,

                        'SUARA_KUAT'
                            => $request->suara_kuat ? 1 : 0,


                        // ==========================================================
                        // KULIT
                        // ==========================================================

                        'IKRENIK'
                            => $request->kulit_ikrenik ? 1 : 0,

                        'KULIT_KETERANGAN'
                            => $request->kulit_keterangan,


                        // ==========================================================
                        // AUDIT
                        // ==========================================================

                        'TANGGAL' => now(),
                        'OLEH'    => $oleh,
                        'STATUS'  => 1,
                    ]
                );

            // $deskripsi = [];

            // $penilaianBayi = DB::table(
            //     'medicalrecord.sirmed_penilaian_awal_bayi'
            // )
            //     ->where('KUNJUNGAN', $KUNJUNGAN)
            //     ->where('STATUS', 1)
            //     ->first();


            // /*
            // |--------------------------------------------------------------------------
            // | APGAR
            // |--------------------------------------------------------------------------
            // */

            // if ($penilaianBayi) {

            //     /*
            //     |--------------------------------------------------------------------------
            //     | STATUS BAYI
            //     |--------------------------------------------------------------------------
            //     */

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_STATUS_BAYI') &&
            //         $this->pemfisValue($penilaianBayi->APGAR_STATUS_BAYI) !== null
            //     ) {

            //         $statusBayi = $this->pemfisValue(
            //             $penilaianBayi->APGAR_STATUS_BAYI
            //         );

            //         $statusBayiLabel = match ($statusBayi) {
            //             'bugar' => 'Bugar',
            //             'tidak_bugar' => 'Tidak Bugar',
            //             default => $statusBayi,
            //         };

            //         $deskripsi[] = 'Status Bayi: ' . $statusBayiLabel;
            //     }


            //     /*
            //     |--------------------------------------------------------------------------
            //     | BAYI BUGAR
            //     |--------------------------------------------------------------------------
            //     | Tampilkan APGAR 1, 5, dan 10 menit
            //     |--------------------------------------------------------------------------
            //     */

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_STATUS_BAYI') &&
            //         $penilaianBayi->APGAR_STATUS_BAYI === 'bugar'
            //     ) {

            //         $apgarMenit = [
            //             1 => [
            //                 'DENYUT' => 'APGAR 1 Menit - Denyut',
            //                 'PERNAFASAN' => 'APGAR 1 Menit - Pernafasan',
            //                 'TONUS' => 'APGAR 1 Menit - Tonus',
            //                 'RANGSANG' => 'APGAR 1 Menit - Rangsang',
            //                 'WARNA' => 'APGAR 1 Menit - Warna',
            //                 'TOTAL' => 'APGAR Total 1 Menit',
            //             ],
            //             5 => [
            //                 'DENYUT' => 'APGAR 5 Menit - Denyut',
            //                 'PERNAFASAN' => 'APGAR 5 Menit - Pernafasan',
            //                 'TONUS' => 'APGAR 5 Menit - Tonus',
            //                 'RANGSANG' => 'APGAR 5 Menit - Rangsang',
            //                 'WARNA' => 'APGAR 5 Menit - Warna',
            //                 'TOTAL' => 'APGAR Total 5 Menit',
            //             ],
            //             10 => [
            //                 'DENYUT' => 'APGAR 10 Menit - Denyut',
            //                 'PERNAFASAN' => 'APGAR 10 Menit - Pernafasan',
            //                 'TONUS' => 'APGAR 10 Menit - Tonus',
            //                 'RANGSANG' => 'APGAR 10 Menit - Rangsang',
            //                 'WARNA' => 'APGAR 10 Menit - Warna',
            //                 'TOTAL' => 'APGAR Total 10 Menit',
            //             ],
            //         ];

            //         foreach ($apgarMenit as $menit => $fields) {

            //             foreach ($fields as $suffix => $label) {

            //                 if ($suffix === 'TOTAL') {
            //                     $field = 'APGAR_TOTAL_' . $menit . '_MENIT';
            //                 } else {
            //                     $field = 'APGAR_' . $menit . '_MENIT_' . $suffix;
            //                 }

            //                 if (property_exists($penilaianBayi, $field)) {

            //                     $value = $this->pemfisValue(
            //                         $penilaianBayi->{$field}
            //                     );

            //                     if ($value !== null) {
            //                         $deskripsi[] = $label . ': ' . $value;
            //                     }
            //                 }
            //             }
            //         }
            //     }


            //     /*
            //     |--------------------------------------------------------------------------
            //     | BAYI TIDAK BUGAR
            //     |--------------------------------------------------------------------------
            //     | Tampilkan data resusitasi
            //     |--------------------------------------------------------------------------
            //     */

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_STATUS_BAYI') &&
            //         $penilaianBayi->APGAR_STATUS_BAYI === 'tidak_bugar'
            //     ) {

            //         /*
            //         | APGAR Resusitasi
            //         */

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_RESUSITASI') &&
            //             $this->pemfisValue($penilaianBayi->APGAR_RESUSITASI) !== null
            //         ) {

            //             $resusitasi = $this->pemfisValue(
            //                 $penilaianBayi->APGAR_RESUSITASI
            //             );

            //             $resusitasiLabel = match ($resusitasi) {
            //                 'dilakukan' => 'Dilakukan',
            //                 'tidak_dilakukan' => 'Tidak Dilakukan',
            //                 default => $resusitasi,
            //             };

            //             $deskripsi[] = 'APGAR Resusitasi: ' . $resusitasiLabel;
            //         }


            //         /*
            //         | APGAR Langkah Awal
            //         */

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_LANGKAH_AWAL') &&
            //             $penilaianBayi->APGAR_LANGKAH_AWAL !== null
            //         ) {

            //             $deskripsi[] = 'APGAR Langkah Awal: ' .
            //                 (
            //                     (int) $penilaianBayi->APGAR_LANGKAH_AWAL === 1
            //                         ? 'Ya'
            //                         : 'Tidak'
            //                 );
            //         }

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_LANGKAH_AWAL_DETIK')
            //         ) {

            //             $value = $this->pemfisValue(
            //                 $penilaianBayi->APGAR_LANGKAH_AWAL_DETIK
            //             );

            //             if ($value !== null) {
            //                 $deskripsi[] = 'APGAR Langkah Awal Detik: ' . $value;
            //             }
            //         }


            //         /*
            //         | APGAR VTP
            //         */

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_VTP') &&
            //             $penilaianBayi->APGAR_VTP !== null
            //         ) {

            //             $deskripsi[] = 'APGAR VTP: ' .
            //                 (
            //                     (int) $penilaianBayi->APGAR_VTP === 1
            //                         ? 'Ya'
            //                         : 'Tidak'
            //                 );
            //         }

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_VTP_DETIK')
            //         ) {

            //             $value = $this->pemfisValue(
            //                 $penilaianBayi->APGAR_VTP_DETIK
            //             );

            //             if ($value !== null) {
            //                 $deskripsi[] = 'APGAR VTP Detik: ' . $value;
            //             }
            //         }


            //         /*
            //         | APGAR Kompresi Dada
            //         */

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_KOMPRESI_DADA') &&
            //             $penilaianBayi->APGAR_KOMPRESI_DADA !== null
            //         ) {

            //             $deskripsi[] = 'APGAR Kompresi Dada: ' .
            //                 (
            //                     (int) $penilaianBayi->APGAR_KOMPRESI_DADA === 1
            //                         ? 'Ya'
            //                         : 'Tidak'
            //                 );
            //         }

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_KOMPRESI_DADA_DETIK')
            //         ) {

            //             $value = $this->pemfisValue(
            //                 $penilaianBayi->APGAR_KOMPRESI_DADA_DETIK
            //             );

            //             if ($value !== null) {
            //                 $deskripsi[] = 'APGAR Kompresi Dada Detik: ' . $value;
            //             }
            //         }


            //         /*
            //         | APGAR ETT
            //         */

            //         if (
            //             property_exists($penilaianBayi, 'APGAR_ETT') &&
            //             $penilaianBayi->APGAR_ETT !== null
            //         ) {

            //             $deskripsi[] = 'APGAR ETT: ' .
            //                 (
            //                     (int) $penilaianBayi->APGAR_ETT === 1
            //                         ? 'Ya'
            //                         : 'Tidak'
            //                 );
            //         }


            //         /*
            //         | APGAR Resusitasi Dihentikan
            //         */

            //         if (
            //             property_exists(
            //                 $penilaianBayi,
            //                 'APGAR_RESUSITASI_DIHENTIKAN'
            //             ) &&
            //             $penilaianBayi->APGAR_RESUSITASI_DIHENTIKAN !== null
            //         ) {

            //             $deskripsi[] = 'APGAR Resusitasi Dihentikan: ' .
            //                 (
            //                     (int) $penilaianBayi->APGAR_RESUSITASI_DIHENTIKAN === 1
            //                         ? 'Ya'
            //                         : 'Tidak'
            //                 );
            //         }

            //         if (
            //             property_exists(
            //                 $penilaianBayi,
            //                 'APGAR_RESUSITASI_DIHENTIKAN_MENIT'
            //             )
            //         ) {

            //             $value = $this->pemfisValue(
            //                 $penilaianBayi->APGAR_RESUSITASI_DIHENTIKAN_MENIT
            //             );

            //             if ($value !== null) {
            //                 $deskripsi[] =
            //                     'APGAR Resusitasi Dihentikan Menit: ' .
            //                     $value;
            //             }
            //         }
            //     }


            //     /*
            //     |--------------------------------------------------------------------------
            //     | DATA YANG SELALU DITAMPILKAN
            //     |--------------------------------------------------------------------------
            //     | Tidak peduli bugar / tidak bugar
            //     |--------------------------------------------------------------------------
            //     */

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_TANGGAL')
            //     ) {

            //         $value = $this->pemfisValue(
            //             $penilaianBayi->APGAR_TANGGAL
            //         );

            //         if ($value !== null) {
            //             $deskripsi[] = 'APGAR Tanggal: ' . $value;
            //         }
            //     }

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_JAM')
            //     ) {

            //         $value = $this->pemfisValue(
            //             $penilaianBayi->APGAR_JAM
            //         );

            //         if ($value !== null) {
            //             $deskripsi[] = 'APGAR Jam: ' . $value;
            //         }
            //     }

            //     if (
            //         property_exists($penilaianBayi, 'APGAR_BB_SEKARANG')
            //     ) {

            //         $value = $this->pemfisValue(
            //             $penilaianBayi->APGAR_BB_SEKARANG
            //         );

            //         if ($value !== null) {
            //             $deskripsi[] = 'APGAR BB Sekarang: ' . $value . ' gram';
            //         }
            //     }
            // }

            // /*
            // |--------------------------------------------------------------------------
            // | KEPALA
            // |--------------------------------------------------------------------------
            // */

            // $dataKepala = [
            //     'bentuk' => 'Bentuk',
            //     'suturae' => 'Suturae',
            //     'fontanella' => 'Fontanella',
            //     'mata' => 'Mata',
            //     'hidung' => 'Hidung',
            //     'caput_succedaneum' => 'Caput Succedaneum',
            //     'cephal_hematom' => 'Cephal Hematom',
            //     'telinga' => 'Telinga',
            //     'mulut' => 'Mulut',
            //     'leher' => 'Leher',
            //     'paru' => 'Paru',
            //     'jantung' => 'Jantung',
            //     'abdomen' => 'Abdomen',
            //     'ekstremitas' => 'Ekstremitas',
            // ];

            // foreach ($dataKepala as $field => $label) {

            //     $value = $request->{$field};

            //     if ($value !== null && trim((string) $value) !== '') {
            //         $deskripsi[] = $label . ': ' . $value;
            //     }
            // }


            // /*
            // |--------------------------------------------------------------------------
            // | NEUROLOGI
            // |--------------------------------------------------------------------------
            // */

            // $deskripsi[] = 'Neurologi';

            // $neurologi = [
            //     'rooting' => 'Rooting',
            //     'sucking' => 'Sucking',
            //     'moro' => 'Moro',
            //     'asymmetric_tonic_neck' => 'Asymmetric Tonic Neck',
            //     'babinski' => 'Babinski',
            //     'menggenggam' => 'Menggenggam',
            // ];

            // foreach ($neurologi as $field => $label) {

            //     $value = $request->{$field};

            //     $deskripsi[] =
            //         $label . ': ' .
            //         ($value ? 'Ya' : 'Tidak');
            // }


            // /*
            // |--------------------------------------------------------------------------
            // | KULIT
            // |--------------------------------------------------------------------------
            // */

            // $deskripsi[] = 'Kulit';


            // /*
            // | SUARA
            // |--------------------------------------------------------------------------
            // | Hanya tampilkan yang bernilai 1
            // */

            // if ($request->suara_diam) {

            //     $deskripsi[] = 'Suara: Diam';

            // } elseif ($request->suara_merintih) {

            //     $deskripsi[] = 'Suara: Merintih';

            // } elseif ($request->suara_kuat) {

            //     $deskripsi[] = 'Suara: Kuat';
            // }


            // /*
            // | IKRENIK
            // |--------------------------------------------------------------------------
            // */

            // $deskripsi[] =
            //     'Ikrenik: ' .
            //     ($request->kulit_ikrenik ? 'Ya' : 'Tidak');


            // /*
            // | KETERANGAN KULIT
            // |--------------------------------------------------------------------------
            // */

            // if (
            //     $request->kulit_keterangan !== null &&
            //     trim((string) $request->kulit_keterangan) !== ''
            // ) {

            //     $deskripsi[] =
            //         'Keterangan: ' .
            //         $request->kulit_keterangan;
            // }


            // /*
            // |--------------------------------------------------------------------------
            // | GABUNGKAN DESKRIPSI
            // |--------------------------------------------------------------------------
            // */

            // $deskripsiText = implode('<br>', $deskripsi);

            // if ($deskripsiText) {

            //     DB::table('medicalrecord.pemeriksaan_fisik')
            //         ->updateOrInsert(
            //             [
            //                 'KUNJUNGAN' => $KUNJUNGAN,
            //                 'PENDAFTARAN' => DB::table('pendaftaran.kunjungan')->where('NOMOR', $KUNJUNGAN)->value('NOPEN'),
            //             ],
            //             [
            //                 'DESKRIPSI' => $deskripsiText,
            //                 'OLEH' => $oleh,
            //                 'STATUS' => 1,
            //                 'TANGGAL' => now(),
            //             ]
            //         );
            // }

            DB::commit();


            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Fisik Neonatus berhasil disimpan.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();


            return response()->json([
                'status'  => false,
                'message' => 'Pemeriksaan Fisik Neonatus gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function getPemeriksaanFisikNeonatus($KUNJUNGAN)
    {
        try {

            /*
            |--------------------------------------------------------------------------
            | SISTEM PERNAFASAN
            |--------------------------------------------------------------------------
            */

            $pernafasan = DB::table(
                'medicalrecord.sirmed_sistem_pernafasan'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | SISTEM KARDIOVASKULER
            |--------------------------------------------------------------------------
            */

            $kardiovaskuler = DB::table(
                'medicalrecord.sirmed_sistem_kardiovaskuler'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | SISTEM NEUROLOGIS
            | Menggunakan sirmed_sistem_persyarafan
            |--------------------------------------------------------------------------
            */

            $persyarafan = DB::table(
                'medicalrecord.sirmed_sistem_persyarafan'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | SISTEM GASTROINTESTINAL
            |--------------------------------------------------------------------------
            */

            $pencernaan = DB::table(
                'medicalrecord.sirmed_sistem_gastrointestinal'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERKEMIHAN
            |--------------------------------------------------------------------------
            */

            $perkemihan = DB::table(
                'medicalrecord.sirmed_sistem_perkemihan'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | SISTEM INTEGUMEN
            | Menggunakan sirmed_sistem_muskuloskeletal_integumen
            |--------------------------------------------------------------------------
            */

            $integumen = DB::table(
                'medicalrecord.sirmed_sistem_muskuloskeletal_integumen'
            )
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->where('STATUS', 1)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | MAPPING DATABASE -> NAME BLADE
            |--------------------------------------------------------------------------
            */

            $data = [

                // ==========================================================
                // PERNAFASAN
                // ==========================================================

                'pfn_un' =>
                    $pernafasan->USAHA_NAFAS ?? null,

                'pfn_tn' =>
                    $pernafasan->TIPE_NAFAS ?? null,

                'pfn_tn_freq' =>
                    $pernafasan->TIPE_NAFAS_FREKUENSI ?? null,

                // 'pfn_in' =>
                //     $pernafasan->INSPEKSI ?? null,
                'pfn_in' => $pernafasan->INSPEKSI
                    ? array_map('intval', explode(',', (string) $pernafasan->INSPEKSI))
                    : [],

                'pfn_pl' =>
                    $pernafasan->PALPASI ?? null,

                'pfn_per' =>
                    $pernafasan->PERKUSI ?? null,

                // 'pfn_aus' =>
                //     $pernafasan->AUSKULTASI ?? null,

                'pfn_aus_vesikuler' => $pernafasan->AUSKULTASI_VESIKULER ?? null,
                'pfn_aus_vesikuler_kanan' => $pernafasan->AUSKULTASI_VESIKULER_KANAN ?? null,
                'pfn_aus_vesikuler_kiri' => $pernafasan->AUSKULTASI_VESIKULER_KIRI ?? null,

                'pfn_aus_ronchi' => $pernafasan->AUSKULTASI_RONCHI ?? null,
                'pfn_aus_ronchi_kanan' => $pernafasan->AUSKULTASI_RONCHI_KANAN ?? null,
                'pfn_aus_ronchi_kiri' => $pernafasan->AUSKULTASI_RONCHI_KIRI ?? null,

                'pfn_aus_wheezing' => $pernafasan->AUSKULTASI_WHEEZING ?? null,
                'pfn_aus_wheezing_kanan' => $pernafasan->AUSKULTASI_WHEEZING_KANAN ?? null,
                'pfn_aus_wheezing_kiri' => $pernafasan->AUSKULTASI_WHEEZING_KIRI ?? null,


                // ==========================================================
                // KARDIOVASKULER
                // ==========================================================

                'psk_bj' =>
                    $kardiovaskuler->BUNYI_JANTUNG ?? null,

                'psk_ij' =>
                    $kardiovaskuler->IRAMA_JANTUNG ?? null,

                'psk_pul' =>
                    $kardiovaskuler->PULSASI ?? null,

                'psk_trb' =>
                    $kardiovaskuler->TERABA ?? null,

                'psk_crt' =>
                    $kardiovaskuler->CRT ?? null,

                'psk_ak' =>
                    $kardiovaskuler->AKRAL ?? null,

                'psk_ak_suhu' =>
                    $kardiovaskuler->AKRAL_SUHU ?? null,


                // ==========================================================
                // NEUROLOGIS / PERSYARAFAN
                // ==========================================================

                'psn_kes' =>
                    $persyarafan->KESADARAN ?? null,

                'psp_pul' =>
                    $persyarafan->SKLERA ?? null,

                'psp_pup' =>
                    $persyarafan->PUPIL ?? null,

                'psn_rc_r' =>
                    $persyarafan->REFLEK_CAHAYA_KANAN ?? null,

                'psn_rc_l' =>
                    $persyarafan->REFLEK_CAHAYA_KIRI ?? null,

                'psn_ref_moro' =>
                    $persyarafan->REFLEK_MORO ?? null,

                'psn_ref_genggam' =>
                    $persyarafan->REFLEK_MENGGENGGAM ?? null,

                'psn_ref_babin' =>
                    $persyarafan->REFLEK_BABINSKI ?? null,

                'psn_ref_palmar' =>
                    $persyarafan->REFLEK_PALMAR ?? null,

                'psn_ref_root' =>
                    $persyarafan->REFLEK_ROOTING ?? null,

                'psp_kjg' =>
                    $persyarafan->KEJANG ?? null,

                'psp_kjg_lain' =>
                    $persyarafan->KEJANG_LAMA ?? null,

                'psn_gerak_k_r' =>
                    $persyarafan->PERGERAKAN_KAKI_KANAN ?? null,

                'psn_gerak_k_l' =>
                    $persyarafan->PERGERAKAN_KAKI_KIRI ?? null,

                'psn_gerak_t_r' =>
                    $persyarafan->PERGERAKAN_TANGAN_KANAN ?? null,

                'psn_gerak_t_l' =>
                    $persyarafan->PERGERAKAN_TANGAN_KIRI ?? null,


                // ==========================================================
                // GASTROINTESTINAL
                // ==========================================================

                'psg_bab_freq' =>
                    $pencernaan->BAB_FREKUENSI ?? null,

                'psg_bab' =>
                    $pencernaan->BAB_KONSISTENSI ?? null,

                'psg_bab_war' =>
                    $pencernaan->BAB_WARNA ?? null,

                'psg_muntah' =>
                    $pencernaan->MUNTAH ?? null,

                'psg_muntah_freq' =>
                    $pencernaan->MUNTAH_FREKUENSI ?? null,

                'psg_ins' =>
                    $pencernaan->INSPEKSI ?? null,

                'psg_pl_hepar' =>
                    $pencernaan->PALPASI_HEPAR ?? null,

                'psg_pl_lien_r' =>
                    $pencernaan->PALPASI_LIEN_KANAN ?? null,

                'psg_pl_lien_l' =>
                    $pencernaan->PALPASI_LIEN_KIRI ?? null,

                'psg_prk' =>
                    $pencernaan->PERKUSI ?? null,

                'psg_aus' =>
                    $pencernaan->AUSKULTASI ?? null,

                'psg_aus_detail' =>
                    $pencernaan->AUSKULTASI_DETAIL ?? null,


                // ==========================================================
                // PERKEMIHAN
                // ==========================================================

                'pskm_bak_freq' =>
                    $perkemihan->BAK_FREKUENSI ?? null,

                'pskm_bak' =>
                    $perkemihan->BAK ?? null,

                'pskm_bak_warna' =>
                    $perkemihan->BAK_WARNA ?? null,


                // ==========================================================
                // INTEGUMEN
                // Menggunakan sirmed_sistem_muskuloskeletal_integumen
                // ==========================================================

                'psi_war' =>
                    $integumen->WARNA ?? null,

                'psi_tur' =>
                    $integumen->TURGOR ?? null,

                'psi_ukk' =>
                    $integumen->UKK ?? null,
            ];


            return response()->json([
                'status' => true,
                'data'   => $data
            ]);


        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data Pemeriksaan Fisik Neonatus.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function simpanPemeriksaanFisikNeonatus(
        Request $request,
        $KUNJUNGAN
    ) {
        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | USER
            |--------------------------------------------------------------------------
            */

            $oleh = auth()->user()->ID ?? auth()->id();


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERNAFASAN
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_pernafasan'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'USAHA_NAFAS'
                        => $request->input('pfn_un'),

                    'TIPE_NAFAS'
                        => $request->input('pfn_tn'),

                    'TIPE_NAFAS_FREKUENSI'
                        => $request->input('pfn_tn_freq'),

                    // 'INSPEKSI'
                    //     => $request->input('pfn_in'),

                    'INSPEKSI' => collect((array) $request->input('pfn_in', []))
                        ->filter(fn ($value) => in_array((int) $value, [1, 2, 3, 4], true))
                        ->unique()->implode(',') ?: null,

                    'PALPASI'
                        => $request->input('pfn_pl'),

                    'PERKUSI'
                        => $request->input('pfn_per'),

                    // 'AUSKULTASI' => $request->input('pfn_aus'),

                    'AUSKULTASI_VESIKULER' => $request->input('pfn_aus_vesikuler'),
                    'AUSKULTASI_VESIKULER_KANAN' => $request->input('pfn_aus_vesikuler_kanan'),
                    'AUSKULTASI_VESIKULER_KIRI' => $request->input('pfn_aus_vesikuler_kiri'),

                    'AUSKULTASI_RONCHI' => $request->input('pfn_aus_ronchi'),
                    'AUSKULTASI_RONCHI_KANAN' => $request->input('pfn_aus_ronchi_kanan'),
                    'AUSKULTASI_RONCHI_KIRI' => $request->input('pfn_aus_ronchi_kiri'),

                    'AUSKULTASI_WHEEZING' => $request->input('pfn_aus_wheezing'),
                    'AUSKULTASI_WHEEZING_KANAN' => $request->input('pfn_aus_wheezing_kanan'),
                    'AUSKULTASI_WHEEZING_KIRI' => $request->input('pfn_aus_wheezing_kiri'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM KARDIOVASKULER
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_kardiovaskuler'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'BUNYI_JANTUNG'
                        => $request->input('psk_bj'),

                    'IRAMA_JANTUNG'
                        => $request->input('psk_ij'),

                    'PULSASI'
                        => $request->input('psk_pul'),

                    'TERABA'
                        => $request->input('psk_trb'),

                    'CRT'
                        => $request->input('psk_crt'),

                    'AKRAL'
                        => $request->input('psk_ak'),

                    'AKRAL_SUHU'
                        => $request->input('psk_ak_suhu'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM NEUROLOGIS
            | Tabel: sirmed_sistem_persyarafan
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_persyarafan'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'KESADARAN'
                        => $request->input('psn_kes'),

                    'SKLERA'
                        => $request->input('psp_pul'),

                    'PUPIL'
                        => $request->input('psp_pup'),

                    'REFLEK_CAHAYA_KANAN'
                        => $request->input('psn_rc_r'),

                    'REFLEK_CAHAYA_KIRI'
                        => $request->input('psn_rc_l'),

                    'REFLEK_MORO'
                        => $request->input('psn_ref_moro'),

                    'REFLEK_MENGGENGGAM'
                        => $request->input('psn_ref_genggam'),

                    'REFLEK_BABINSKI'
                        => $request->input('psn_ref_babin'),

                    'REFLEK_PALMAR'
                        => $request->input('psn_ref_palmar'),

                    'REFLEK_ROOTING'
                        => $request->input('psn_ref_root'),

                    'KEJANG'
                        => $request->input('psp_kjg'),

                    'KEJANG_LAMA'
                        => $request->input('psp_kjg_lain'),

                    'PERGERAKAN_KAKI_KANAN'
                        => $request->input('psn_gerak_k_r'),

                    'PERGERAKAN_KAKI_KIRI'
                        => $request->input('psn_gerak_k_l'),

                    'PERGERAKAN_TANGAN_KANAN'
                        => $request->input('psn_gerak_t_r'),

                    'PERGERAKAN_TANGAN_KIRI'
                        => $request->input('psn_gerak_t_l'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM GASTROINTESTINAL
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_gastrointestinal'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'BAB_FREKUENSI'
                        => $request->input('psg_bab_freq'),

                    'BAB_KONSISTENSI'
                        => $request->input('psg_bab'),

                    'BAB_WARNA'
                        => $request->input('psg_bab_war'),

                    'MUNTAH'
                        => $request->input('psg_muntah'),

                    'MUNTAH_FREKUENSI'
                        => $request->input('psg_muntah_freq'),

                    'INSPEKSI'
                        => $request->input('psg_ins'),

                    'PALPASI_HEPAR'
                        => $request->input('psg_pl_hepar'),

                    'PALPASI_LIEN_KANAN'
                        => $request->input('psg_pl_lien_r'),

                    'PALPASI_LIEN_KIRI'
                        => $request->input('psg_pl_lien_l'),

                    'PERKUSI'
                        => $request->input('psg_prk'),

                    'AUSKULTASI'
                        => $request->input('psg_aus'),

                    'AUSKULTASI_DETAIL'
                        => $request->input('psg_aus_detail'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM PERKEMIHAN
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_perkemihan'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'BAK_FREKUENSI'
                        => $request->input('pskm_bak_freq'),

                    'BAK'
                        => $request->input('pskm_bak'),

                    'BAK_WARNA'
                        => $request->input('pskm_bak_warna'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | SISTEM INTEGUMEN
            | Tabel: sirmed_sistem_muskuloskeletal_integumen
            |--------------------------------------------------------------------------
            */

            DB::table(
                'medicalrecord.sirmed_sistem_muskuloskeletal_integumen'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $KUNJUNGAN
                ],
                [
                    'WARNA'
                        => $request->input('psi_war'),

                    'TURGOR'
                        => $request->input('psi_tur'),

                    'UKK'
                        => $request->input('psi_ukk'),

                    'TANGGAL'
                        => now(),

                    'OLEH'
                        => $oleh,

                    'STATUS'
                        => 1,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | COMMIT
            |--------------------------------------------------------------------------
            */

            DB::commit();


            return response()->json([
                'status'  => true,
                'message' => 'Pemeriksaan Fisik Neonatus berhasil disimpan.'
            ]);


        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Pemeriksaan Fisik Neonatus gagal disimpan.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    function getAdmissionNote($KUNJUNGAN)
    {
        $data = [];

        // Tindak Lanjut Pengkajian
        $tindak_lanjut = DB::table('medicalrecord.tindak_lanjut_pengkajian')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($tindak_lanjut) {
            $data['tl'] = $tindak_lanjut->TINDAK_LANJUT;
            $data['rujuk'] = $tindak_lanjut->RUJUKAN;
            $data['rujuk_lainnya'] = $tindak_lanjut->RUJUKAN_LAINNYA;
        }

        // Perencanaan Rawat Inap
        $perencanaan = DB::table('medicalrecord.perencanaan_rawat_inap')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($perencanaan) {
            $data['pri_ruang'] = $perencanaan->JENIS_RUANG_PERAWATAN;
            $data['pri_perawatan'] = $perencanaan->JENIS_PERAWATAN;
            // $data['pri_indikasi'] = $perencanaan->INDIKASI;
            $data['pri_ket'] = $perencanaan->DESKRIPSI;
            $data['pri_dpjp'] = $perencanaan->DOKTER;
            $data['tanggal'] = $perencanaan->DIBUAT_TANGGAL;

            $labelAts = [
                'ancaman_nyawa' => 'Mengancam nyawa, membahayakan diri dan orang lain/lingkungan',
                'gangguan_jalan_napas' => 'Adanya gangguan pada jalan napas, pernapasan, dan sirkulasi',
                'penurunan_kesadaran' => 'Adanya penurunan kesadaran',
                'gangguan_hemodinamik' => 'Adanya gangguan hemodinamik',
                'tindakan_segera' => 'Memerlukan tindakan segera',
                'tidak_memenuhi_kriteria' => 'Tidak memenuhi kriteria Gawat Darurat',
            ];

            $indikasiTersimpan = (string) ($perencanaan->INDIKASI ?? '');
            $atsAlasan = [];
            $indikasiTambahan = $indikasiTersimpan;

            if (str_starts_with($indikasiTersimpan, "Indikasi Rawat Inap:\n")) {
                $bagian = preg_split(
                    "/\r?\nIndikasi tambahan:\r?\n/",
                    $indikasiTersimpan,
                    2
                );

                if (count($bagian) === 2) {
                    $bagianCheckbox = $bagian[0];
                    $indikasiTambahan = trim($bagian[1]);

                    if ($indikasiTambahan === '-') {
                        $indikasiTambahan = '';
                    }

                    $labelToCode = array_flip($labelAts);

                    foreach (preg_split('/\r?\n/', $bagianCheckbox) as $baris) {
                        $baris = trim($baris);

                        // Mendukung format lama yang menyimpan [kode].
                        if (preg_match('/^- \[([a-z_]+)\]/', $baris, $matches)) {
                            if (isset($labelAts[$matches[1]])) {
                                $atsAlasan[] = $matches[1];
                            }
                            continue;
                        }

                        // Format terbaru menyimpan label saja.
                        $label = preg_replace('/^- /', '', $baris);

                        if (isset($labelToCode[$label])) {
                            $atsAlasan[] = $labelToCode[$label];
                        }
                    }
                }
            }

            $data['ats_alasan'] = $atsAlasan;
            $data['pri_indikasi'] = $indikasiTambahan;
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanAdmissionNote(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            // Tindak Lanjut Rawat Jalan
            DB::table('medicalrecord.tindak_lanjut_pengkajian')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    // Tindak Lanjut
                    // 2 = Pulang
                    // 1 = MRS
                    'TINDAK_LANJUT' => $request->tl,

                    // Rujukan
                    // 1 = Ahli Gizi
                    // 2 = Rehabilitasi Medik
                    // 3 = Klinik Spesialis
                    // 4 = Lainnya
                    'RUJUKAN'          => $request->rujuk,
                    'RUJUKAN_LAINNYA'  => $request->rujuk_lainnya,

                    'OLEH'    => auth()->id(),
                    'STATUS'  => 1,
                    'TANGGAL' => now()
                ]
            );

            if($request->tl == 1){

                // Ambil nomor terakhir
                $lastNomor = DB::table('medicalrecord.perencanaan_rawat_inap')
                    ->orderByDesc('ID')
                    ->value('NOMOR');

                // Jika belum ada data, mulai dari 1
                $nomor = $lastNomor ? str_pad(((int)$lastNomor + 1), 6, '0', STR_PAD_LEFT) : '000001';

                //Indikasi Ranap
                $labelAts = [
                    'ancaman_nyawa' => 'Mengancam nyawa, membahayakan diri dan orang lain/lingkungan',
                    'gangguan_jalan_napas' => 'Adanya gangguan pada jalan napas, pernapasan, dan sirkulasi',
                    'penurunan_kesadaran' => 'Adanya penurunan kesadaran',
                    'gangguan_hemodinamik' => 'Adanya gangguan hemodinamik',
                    'tindakan_segera' => 'Memerlukan tindakan segera',
                    'tidak_memenuhi_kriteria' => 'Tidak memenuhi kriteria Gawat Darurat',
                ];

                $pilihanAts = collect((array) $request->input('ats_alasan', []))
                    ->filter(fn ($kode) => array_key_exists($kode, $labelAts))
                    ->unique()
                    ->values();

                $indikasiBaris = ['Indikasi Rawat Inap:'];

                foreach ($pilihanAts as $kode) {
                    $indikasiBaris[] = '- '. $labelAts[$kode];
                }

                $indikasiTambahan = trim((string) $request->input('pri_indikasi', ''));

                $indikasiBaris[] = 'Indikasi tambahan:';
                $indikasiBaris[] = $indikasiTambahan !== '' ? $indikasiTambahan : '-';

                $indikasiGabungan = implode("\n", $indikasiBaris);

                // Perencanaan Rawat Inap
                DB::table('medicalrecord.perencanaan_rawat_inap')->updateOrInsert(
                    [
                        'KUNJUNGAN' => $request->NOKUNJ
                    ],
                    [
                        'NOMOR'                 => $nomor,
                        'NOMOR_REFERENSI'       => '',
                        'JENIS_RUANG_PERAWATAN' => $request->pri_ruang,
                        'JENIS_PERAWATAN'       => $request->pri_perawatan,
                        // 'INDIKASI'              => $request->pri_indikasi,
                        'INDIKASI' => $indikasiGabungan,
                        'DESKRIPSI'             => $request->pri_ket,
                        'DOKTER'                => $request->pri_dpjp,
                        'OLEH'                  => auth()->id(),
                        'STATUS'                => 1,
                        'TANGGAL'               => now()
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Admission Note berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Admission Note gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getMateriEdukasi($KUNJUNGAN)
    {
        $data = [];

        $data = DB::table('medicalrecord.edukasi_rajal')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanMateriEdukasi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.edukasi_rajal')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    // Materi Edukasi
                    'ME_TANDA_GEJALA'            => $request->input('me_1') ? 1 : 0,
                    'ME_HASIL_PEMERIKSAAN'       => $request->input('me_2') ? 1 : 0,
                    'ME_DIAGNOSIS'               => $request->input('me_3') ? 1 : 0,
                    'ME_RENCANA_PENATALAKSANAAN' => $request->input('me_4') ? 1 : 0,
                    'ME_TINDAKAN_TUJUAN_TERAPI'         => $request->input('me_5') ? 1 : 0,

                    // Sarana Informasi Edukasi
                    'SIE_LEAFLET' => $request->input('sie_1') ? 1 : 0,
                    'SIE_LISAN'   => $request->input('sie_2') ? 1 : 0,

                    // Evaluasi
                    'EVAL_SUDAH_MENGERTI' => $request->input('eval_1') ? 1 : 0,
                    'EVAL_RE_EDUKASI'     => $request->input('eval_2') ? 1 : 0,

                    'OLEH'    => auth()->id(),
                    'STATUS'  => 1,
                    'TANGGAL' => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Materi Edukasi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Materi Edukasi gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getPemeriksaanFisikRajal($KUNJUNGAN)
    {
        $data = [];

        $data = DB::table('medicalrecord.pemeriksaan_fisik')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($data && $data->DESKRIPSI) {
            $data->DESKRIPSI = strip_tags(
                str_replace(['<br>', '<br/>', '<br />'], "\n", $data->DESKRIPSI)
            );
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanPemeriksaanFisikRajal(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.pemeriksaan_fisik')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    'PENDAFTARAN'  => DB::table('pendaftaran.kunjungan')->where('NOMOR', $request->NOKUNJ)->value('NOPEN'),
                    'DESKRIPSI'    => $request->pfisik,
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                    'TANGGAL'      => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Pemeriksaan Fisik berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Pemeriksaan Fisik gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getTuTerapi($KUNJUNGAN)
    {
        $data = [];

        // Riwayat Terapi
        $rencana_terapi = DB::table('medicalrecord.rencana_terapi')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($rencana_terapi) {
            $data['DESKRIPSI'] = $rencana_terapi->DESKRIPSI;
        }

        // Riwayat Terapi
        $assesment = DB::table('medicalrecord.sirmed_assesment')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($assesment) {
            $data['TOLAK_UKUR'] = $assesment->TOLAK_UKUR;
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanTuTerapi(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            // Rencana Terapi
            DB::table('medicalrecord.rencana_terapi')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    'DESKRIPSI'    => $request->terapi_tind,
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                    'TANGGAL'      => now()
                ]
            );

            // ASSESMENT
            DB::table('medicalrecord.sirmed_assesment')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    'TOLAK_UKUR'   => $request->tu,
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                    'TANGGAL'      => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Tolak Ukur Terapi berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Tolak Ukur Terapi gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getKeluhanUtama($KUNJUNGAN)
    {
        $data = [];

        // Riwayat Terapi
        $keluhan_utama = DB::table('medicalrecord.tanda_vital')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->first();

        if ($keluhan_utama) {
            $data['KELUHAN_UTAMA'] = $keluhan_utama->KELUHAN_UTAMA;
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanKeluhanUtama(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            DB::table('medicalrecord.tanda_vital')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ
                ],
                [
                    'KELUHAN_UTAMA'=> $request->anm_ku,
                    'WAKTU_PEMERIKSAAN' => now(),

                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                    'TANGGAL'      => now(),
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Keluhan utama berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data keluhan utama gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getATS($KUNJUNGAN)
    {
        // ==========================================
        // TRIAGE
        // ==========================================

        $triage = DB::table('medicalrecord.triage')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            ->orderByDesc('ID')
            ->first();

        // ==========================================
        // DECODE JSON TRIAGE
        // ==========================================

        if ($triage) {

            $jsonFields = [
                'RESUSITASI',
                'EMERGENCY',
                'URGENT',
                'LESS_URGENT',
                'NON_URGENT',
                'DOA',
                // 'KRITERIA_TAMBAHAN',
            ];

            foreach ($jsonFields as $field) {

                if (
                    isset($triage->$field) &&
                    $triage->$field !== null &&
                    $triage->$field !== ''
                ) {

                    $triage->$field = json_decode(
                        $triage->$field,
                        true
                    );
                }
            }
        }

        // ==========================================
        // RESPONSE
        // ==========================================

        return response()->json([
            'status' => true,

            'data' => [
                'triage' => $triage,
            ],
        ]);
    }

    // ==========================================================
    // SIMPAN COMPONENT ATS
    // ==========================================================
    public function simpanATS(Request $request)
    {
        // ==========================================
        // VALIDASI
        // ==========================================

        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',

                // 'ats_p' => 'required|in:1,2,3,4,5',

                'ats' => 'nullable|string',

                'ats_jn_1' => 'nullable',
                'ats_pf_1_1' => 'nullable',
                'ats_pf_1_2' => 'nullable',
                'ats_pf_1_3' => 'nullable',
                'ats_sr_1' => 'nullable',

                'ats_jn_2' => 'nullable',
                'ats_pf_2_1' => 'nullable',
                'ats_pf_2_2' => 'nullable',
                'ats_pf_2_3' => 'nullable',
                'ats_pf_2_4' => 'nullable',
                'ats_pf_2_5' => 'nullable',

                'ats_sr_2_1' => 'nullable',
                'ats_sr_2_2' => 'nullable',
                'ats_sr_2_3' => 'nullable',
                'ats_sr_2_4' => 'nullable',
                'ats_sr_2_5' => 'nullable',
                'ats_sr_2_6' => 'nullable',
                'ats_sr_2_7' => 'nullable',
                'ats_sr_2_8' => 'nullable',
                'ats_sr_2_9' => 'nullable',
                'ats_sr_2_10' => 'nullable',

                'ats_jn_3_1' => 'nullable',
                'ats_jn_3_2' => 'nullable',

                'ats_pf_3_1' => 'nullable',
                'ats_pf_3_2' => 'nullable',
                'ats_pf_3_3' => 'nullable',
                'ats_pf_3_4' => 'nullable',

                'ats_sr_3_1' => 'nullable',
                'ats_sr_3_2' => 'nullable',
                'ats_sr_3_3' => 'nullable',
                'ats_sr_3_4' => 'nullable',
                'ats_sr_3_5' => 'nullable',
                'ats_sr_3_6' => 'nullable',
                'ats_sr_3_7' => 'nullable',

                'ats_jn_4' => 'nullable',

                'ats_pf_4_1' => 'nullable',
                'ats_pf_4_2' => 'nullable',

                'ats_sr_4_1' => 'nullable',
                'ats_sr_4_2' => 'nullable',
                'ats_sr_4_3' => 'nullable',
                'ats_sr_4_4' => 'nullable',
                'ats_sr_4_5' => 'nullable',
                'ats_sr_4_6' => 'nullable',
                'ats_sr_4_7' => 'nullable',

                'ats_jn_5' => 'nullable',

                'ats_pf_5_1' => 'nullable',
                'ats_pf_5_2' => 'nullable',

                'ats_sr_5_1' => 'nullable',
                'ats_sr_5_2' => 'nullable',
                'ats_sr_5_3' => 'nullable',
                'ats_sr_5_4' => 'nullable',
                'ats_sr_5_5' => 'nullable',
                'ats_sr_5_6' => 'nullable',
                'ats_sr_5_7' => 'nullable',

                // 'ats_alasan' => 'nullable|array',
                // 'ats_alasan.*' => [
                //     'in:ancaman_nyawa,gangguan_jalan_napas,penurunan_kesadaran,gangguan_hemodinamik,tindakan_segera,tidak_memenuhi_kriteria',
                // ],
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',

                // 'ats_p.required' =>
                //     'Kriteria PLAN wajib dipilih terlebih dahulu.',

                // 'ats_p.in' =>
                //     'Kriteria PLAN tidak valid.',
            ]
        );

        if ($validator->fails()) {

            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        DB::beginTransaction();

        try {

            // ==========================================
            // DATA DOKTER
            // ==========================================
            $getDataDokter = DB::table('master.dokter as dr')
                ->leftJoin('aplikasi.pengguna as pe', function ($join) {

                    $join->on(
                        'pe.NIP',
                        '=',
                        'dr.NIP'
                    )->where(
                        'pe.STATUS',
                        '=',
                        1
                    );
                })
                ->select('dr.ID')
                ->where(
                    'pe.ID',
                    auth()->id()
                )
                ->where(
                    'dr.STATUS',
                    1
                )
                ->first();

            if (!$getDataDokter) {
                DB::rollback();

                return response()->json([
                    'status' => false,
                    'message' => 'ATS wajib diisi oleh Dokter',
                ], 500);
            }

            // ==========================================
            // DATA KUNJUNGAN
            // ==========================================

            $getDataKunjungan = DB::table(
                'pendaftaran.kunjungan as pk'
            )
                ->join(
                    'pendaftaran.pendaftaran as pp',
                    'pp.NOMOR',
                    '=',
                    'pk.NOPEN'
                )
                ->select(
                    'pp.NORM',
                    'pp.NOMOR as NOPEN'
                )
                ->where(
                    'pk.NOMOR',
                    $request->NOKUNJ
                )
                ->first();

            if (!$getDataKunjungan) {

                DB::rollBack();

                return response()->json([
                    'status' => false,
                    'message' =>
                        'Data kunjungan tidak ditemukan.',
                ], 404);
            }


            // ==========================================
            // NILAI ATS
            // ==========================================

            $atsP = (int) $request->input('ats_p');


            // ==========================================
            // RESUSITASI / P1
            // ==========================================

            $resusitasi = [

                'CHECKED' => $atsP === 1 ? 1 : 0,

                'KESADARAN' => 'Tidak Sadar',

                'SIRKULASI' => [

                    'NADI_TIDAK_TERABA' =>
                        $request->boolean('ats_sr_1')
                            ? 1
                            : 0,
                ],

                'PERNAPASAN' => [

                    'HENTI_NAFAS' =>
                        $request->boolean('ats_pf_1_1')
                            ? 1
                            : 0,

                    'GASPING_DIBAWAH_12_X_PER_MENIT' =>
                        $request->boolean('ats_pf_1_3')
                            ? 1
                            : 0,

                    'NAPAS_TIDAK_ADEKUAT_DIATAS_40_X_PER_MENIT' =>
                        $request->boolean('ats_pf_1_2')
                            ? 1
                            : 0,
                ],

                'JALAN_NAPAS' => [

                    'SUMBATAN_JALAN_NAPAS_TOTAL' =>
                        $request->boolean('ats_jn_1')
                            ? 1
                            : 0,
                ],
            ];


            // ==========================================
            // EMERGENCY / P2
            // ==========================================

            $emergency = [

                'CHECKED' => $atsP === 2 ? 1 : 0,

                'KESADARAN' => 'Tidak Sadar',

                'SIRKULASI' => [

                    'PUCAT' =>
                        $request->boolean('ats_sr_2_6')
                            ? 1
                            : 0,

                    'SIANOTIK' =>
                        $request->boolean('ats_sr_2_5')
                            ? 1
                            : 0,

                    'NYERI_BERAT' =>
                        $request->boolean('ats_sr_2_2')
                            ? 1
                            : 0,

                    'AKRAL_DINGIN' =>
                        $request->boolean('ats_sr_2_7')
                            ? 1
                            : 0,

                    'KERINGAT_DINGIN' =>
                        $request->boolean('ats_sr_2_8')
                            ? 1
                            : 0,

                    'NADI_SANGAT_LEMAH' =>
                        $request->boolean('ats_sr_2_1')
                            ? 1
                            : 0,

                    'SPO2_DIBAWAH_90_PERSEN' =>
                        $request->boolean('ats_sr_2_10')
                            ? 1
                            : 0,

                    'IRAMA_NADI_TIDAK_TERATUR' =>
                        $request->boolean('ats_sr_2_3')
                            ? 1
                            : 0,

                    'TDS_DIBAWAH_80_ATAU_DIATAS_180_MMHG' =>
                        $request->boolean('ats_sr_2_9')
                            ? 1
                            : 0,

                    'NADI_DIBAWAH_50_ATAU_DIATAS_150_X_PER_MENIT' =>
                        $request->boolean('ats_sr_2_4')
                            ? 1
                            : 0,
                ],

                'PERNAPASAN' => [

                    'RONCHI' =>
                        $request->boolean('ats_pf_2_4')
                            ? 1
                            : 0,

                    'GURGLING' =>
                        $request->boolean('ats_pf_2_5')
                            ? 1
                            : 0,

                    'WHEEZING' =>
                        $request->boolean('ats_pf_2_3')
                            ? 1
                            : 0,

                    'DISTRESS_PERNAPASAN' =>
                        $request->boolean('ats_pf_2_1')
                            ? 1
                            : 0,

                    'FREKUENSI_PERNAPASAN_24_SAMPAI_31_X_PER_MENIT' =>
                        $request->boolean('ats_pf_2_2')
                            ? 1
                            : 0,
                ],

                'JALAN_NAPAS' => [

                    'SUMBATAN_JALAN_NAPAS_PARSIAL' =>
                        $request->boolean('ats_jn_2')
                            ? 1
                            : 0,
                ],
            ];


            // ==========================================
            // URGENT / P3
            // ==========================================

            $urgent = [

                'CHECKED' => $atsP === 3 ? 1 : 0,

                'KESADARAN' => 'Sadar',

                'SIRKULASI' => [

                    'NYERI_SEDANG' =>
                        $request->boolean('ats_sr_3_2')
                            ? 1
                            : 0,

                    'NADI_TERABA_LEMAH' =>
                        $request->boolean('ats_sr_3_1')
                            ? 1
                            : 0,

                    'WARNA_KULIT_NORMAL' =>
                        $request->boolean('ats_sr_3_5')
                            ? 1
                            : 0,

                    'SPO2_DIATAS_95_PERSEN' =>
                        $request->boolean('ats_sr_3_7')
                            ? 1
                            : 0,

                    'IRAMA_NADI_TIDAK_TERATUR' =>
                        $request->boolean('ats_sr_3_3')
                            ? 1
                            : 0,

                    'TDS_80_SAMPAI_100_ATAU_150_SAMPAI_180_MMHG' =>
                        $request->boolean('ats_sr_3_6')
                            ? 1
                            : 0,

                    'NADI_50_SAMPAI_59_ATAU_101_SAMPAI_150_X_PER_MENIT' =>
                        $request->boolean('ats_sr_3_4')
                            ? 1
                            : 0,
                ],

                'PERNAPASAN' => [

                    'RONCHI' =>
                        $request->boolean('ats_pf_3_4')
                            ? 1
                            : 0,

                    'WHEEZING' =>
                        $request->boolean('ats_pf_3_3')
                            ? 1
                            : 0,

                    'RETRAKSI_ATAU_NAPAS_CUPING_HIDUNG' =>
                        $request->boolean('ats_pf_3_1')
                            ? 1
                            : 0,

                    'FREKUENSI_PERNAPASAN_24_SAMPAI_31_X_PER_MENIT' =>
                        $request->boolean('ats_pf_3_2')
                            ? 1
                            : 0,
                ],

                'JALAN_NAPAS' => [

                    'JALAN_NAPAS_BEBAS' =>
                        $request->boolean('ats_jn_3_1')
                            ? 1
                            : 0,

                    'CORPUS_ALLIENUM_TANDA2_GANGUAN_NAPAS' =>
                        $request->boolean('ats_jn_3_2')
                            ? 1
                            : 0,
                ],
            ];


            // ==========================================
            // LESS URGENT / P4
            // ==========================================

            $lessUrgent = [

                'CHECKED' => $atsP === 4 ? 1 : 0,

                'KESADARAN' => 'Sadar',

                'SIRKULASI' => [

                    'AKRAL_HANGAT' =>
                        $request->boolean('ats_sr_4_5')
                            ? 1
                            : 0,

                    'NYERI_RINGAN' =>
                        $request->boolean('ats_sr_4_2')
                            ? 1
                            : 0,

                    'NADI_TERABA_KUAT' =>
                        $request->boolean('ats_sr_4_1')
                            ? 1
                            : 0,

                    'IRAMA_NADI_TERATUR' =>
                        $request->boolean('ats_sr_4_3')
                            ? 1
                            : 0,

                    'SPO2_DIATAS_95_PERSEN' =>
                        $request->boolean('ats_sr_4_7')
                            ? 1
                            : 0,

                    'NADI_60_SAMPAI_100_X_PER_MENIT' =>
                        $request->boolean('ats_sr_4_4')
                            ? 1
                            : 0,

                    'TDS_DIATAS_100_ATAU_DIBAWAH_150_MMHG' =>
                        $request->boolean('ats_sr_4_6')
                            ? 1
                            : 0,
                ],

                'PERNAPASAN' => [

                    'RETRAKSI_ATAU_NAPAS_CUPING_HIDUNG' =>
                        $request->boolean('ats_pf_4_1')
                            ? 1
                            : 0,

                    'FREKUENSI_PERNAPASAN_21_SAMPAI_23_X_PER_MENIT' =>
                        $request->boolean('ats_pf_4_2')
                            ? 1
                            : 0,
                ],

                'JALAN_NAPAS' => [

                    'JALAN_NAPAS_BEBAS' =>
                        $request->boolean('ats_jn_4')
                            ? 1
                            : 0,
                ],
            ];


            // ==========================================
            // NON URGENT / P5
            // ==========================================

            $nonUrgent = [

                'CHECKED' => $atsP === 4 ? 1 : 0,

                'KESADARAN' => 'Sadar',

                'SIRKULASI' => [

                    'AKRAL_HANGAT' =>
                        $request->boolean('ats_sr_5_5')
                            ? 1
                            : 0,

                    'TIDAK_ADA_NYERI' =>
                        $request->boolean('ats_sr_5_2')
                            ? 1
                            : 0,

                    'NADI_TERABA_KUAT' =>
                        $request->boolean('ats_sr_5_1')
                            ? 1
                            : 0,

                    'IRAMA_NADI_TERATUR' =>
                        $request->boolean('ats_sr_5_3')
                            ? 1
                            : 0,

                    'SPO2_DIATAS_95_PERSEN' =>
                        $request->boolean('ats_sr_5_7')
                            ? 1
                            : 0,

                    'TDS_100_KOMA_150_MMHG' =>
                        $request->boolean('ats_sr_5_6')
                            ? 1
                            : 0,

                    'NADI_60_SAMPAI_100_X_PER_MENIT' =>
                        $request->boolean('ats_sr_5_4')
                            ? 1
                            : 0,
                ],

                'PERNAPASAN' => [

                    'TIDAK_ADA_RETRAKSI' =>
                        $request->boolean('ats_pf_5_1')
                            ? 1
                            : 0,

                    'FREKUENSI_PERNAPASAN_12_SAMPAI_20_X_PER_MENIT' =>
                        $request->boolean('ats_pf_5_2')
                            ? 1
                            : 0,
                ],

                'JALAN_NAPAS' => [

                    'JALAN_NAPAS_BEBAS' =>
                        $request->boolean('ats_jn_5')
                            ? 1
                            : 0,
                ],
            ];


            // ==========================================
            // DOA
            // ==========================================

            $doa = [

                'CHECKED' => $atsP === 5 ? 1 : 0,

                'KESADARAN' =>
                    'Pupil Midriasis Total Kaku Mayat',
            ];


            // ==========================================
            // SIMPAN TRIAGE
            // ==========================================

            $planTriage = null;
            if ($atsP == 1 || $atsP == 2) {
                $planTriage = 1;
            } else {
                if ($atsP == 4 || $atsP == 5) {
                    $planTriage = 3;
                } else {
                    if ($atsP == 3) {
                        $planTriage = 2;
                    } else {
                        if ($atsP == 6) {
                            $planTriage = 4;
                        }
                    }
                }
            }

            // ==========================================
            // SIMPAN TRIAGE ATS
            // UPDATE ID TERBESAR BERDASARKAN KUNJUNGAN
            // ==========================================

            $triageQuery = DB::table('medicalrecord.triage')
                ->where('KUNJUNGAN', $request->NOKUNJ)
                ->orderByDesc('ID');

            $triageTerakhir = $triageQuery->first();

            $dataTriage = [
                'NORM' => $getDataKunjungan->NORM,
                'NOPEN' => $getDataKunjungan->NOPEN,
                'KUNJUNGAN' => $request->NOKUNJ,

                'KATEGORI_PEMERIKSAAN' => 1,

                'RESUSITASI' => json_encode(
                    $resusitasi,
                    JSON_UNESCAPED_UNICODE
                ),

                'EMERGENCY' => json_encode(
                    $emergency,
                    JSON_UNESCAPED_UNICODE
                ),

                'URGENT' => json_encode(
                    $urgent,
                    JSON_UNESCAPED_UNICODE
                ),

                'LESS_URGENT' => json_encode(
                    $lessUrgent,
                    JSON_UNESCAPED_UNICODE
                ),

                'NON_URGENT' => json_encode(
                    $nonUrgent,
                    JSON_UNESCAPED_UNICODE
                ),

                'DOA' => json_encode(
                    $doa,
                    JSON_UNESCAPED_UNICODE
                ),

                'KRITERIA' => $request->input('ats'),

                // 'KRITERIA_TAMBAHAN' => json_encode(
                //     array_values($request->input('ats_alasan', [])),
                //     JSON_UNESCAPED_UNICODE
                // ),

                'PLAN' => $planTriage,
                'DOKTER_ID' => $getDataDokter->ID ?? 0,
                'OLEH' => auth()->id(),
                'STATUS' => 2,
                'TANGGAL' => now(),
            ];

            if ($triageTerakhir) {
                DB::table('medicalrecord.triage')
                    ->where('ID', $triageTerakhir->ID)
                    ->update($dataTriage);
            } else {
                DB::table('medicalrecord.triage')
                    ->insert($dataTriage);
            }

            // ==========================================
            // COMMIT
            // ==========================================

            DB::commit();

            return response()->json([
                'status' => true,
                'message' =>
                    'Data ATS berhasil disimpan.',
            ], 200);


        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' =>
                    'Data ATS gagal disimpan.',
                'error' =>
                    $e->getMessage(),
            ], 500);
        }
    }

    public function getTriagePerawat(string $KUNJUNGAN)
    {
        $triage = DB::table('medicalrecord.triage')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->whereIn('STATUS', [1, 2])
            ->orderByDesc('ID')
            ->first();

        return response()->json([
            'status' => true,
            'data' => [
                'triage' => $triage,
            ],
        ]);
    }

    public function simpanTriagePerawat(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
                'dd_ck_k' => 'required_if:dd_ck,2|nullable|integer',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
                'dd_ck_k.required_if' => 'Asal rujukan wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        DB::beginTransaction();

        try {

            // ==========================================
            // DATA KUNJUNGAN
            // ==========================================
            $getDataKunjungan = DB::table('pendaftaran.kunjungan as pk')
                ->join(
                    'pendaftaran.pendaftaran as pp',
                    'pp.NOMOR',
                    '=',
                    'pk.NOPEN'
                )
                ->select(
                    'pp.NORM',
                    'pp.NOMOR as NOPEN'
                )
                ->where('pk.NOMOR', $request->NOKUNJ)
                ->first();

            if (!$getDataKunjungan) {

                DB::rollBack();

                return response()->json([
                    'status'  => false,
                    'message' => 'Data kunjungan tidak ditemukan.'
                ], 404);
            }


            // ==========================================
            // CARA KEDATANGAN
            // ==========================================

            $jenisKedatangan = $request->input('dd_ck');

            $kedatangan = [
                'JENIS'             => ($jenisKedatangan !== null && $jenisKedatangan !== '')
                                        ? (int) $jenisKedatangan
                                        : '',
                'TANGGAL'           => '',
                'PENGANTAR'         => '',
                'KEPOLISIAN'        => '',
                'ASAL_RUJUKAN'      => '',
                'ALAT_TRANSPORTASI' => $request->input('tr_ck', ''),
                'VISUM'             => 0,
            ];

            if ($request->filled('tgl_ck')) {
                $kedatangan['TANGGAL'] = Carbon::parse(
                    $request->tgl_ck
                )->format('Y-m-d H:i:s');
            }

            // Datang sendiri
            if ((int) $jenisKedatangan === 1) {

                $kedatangan['PENGANTAR'] =
                    $request->input('dd_ck_p', '');

            }

            // Rujukan dari
            elseif ((int) $jenisKedatangan === 2) {

                $asalRujukanId = $request->input('dd_ck_k');

                // Pastikan ID PPK benar-benar tersedia
                $ppkExists = DB::table('master.ppk')
                    ->where('ID', $asalRujukanId)
                    ->where('STATUS', 1)
                    ->exists();

                if (!$ppkExists) {

                    DB::rollBack();

                    return response()->json([
                        'status'  => false,
                        'message' => 'Data fasilitas kesehatan rujukan tidak ditemukan.'
                    ], 422);

                }

                // Simpan ID PPK, bukan nama
                $kedatangan['ASAL_RUJUKAN'] = (int) $asalRujukanId;

            }

            // Dikirim oleh Polisi
            elseif ((int) $jenisKedatangan === 3) {

                $kedatangan['KEPOLISIAN'] =
                    $request->input('dd_ck_a', '');

                $kedatangan['VISUM'] =
                    $request->boolean('dd_ck_a_v') ? 1 : 0;
            }

            // ==========================================
            // JENIS KASUS
            // ==========================================

            $jenisKasus = $request->input('jks');

            $kasus = [
                'JENIS' => (
                    $jenisKasus !== null &&
                    $jenisKasus !== ''
                )
                    ? (int) $jenisKasus
                    : '',

                'LAKA_LANTAS' => $request->boolean('jks_kll')
                    ? 1
                    : 0,

                'KECELAKAAN_KERJA' => $request->boolean('jks_kk')
                    ? 1
                    : 0,

                'UPPA' => $request->boolean('jks_uppa')
                    ? 1
                    : 0,

                'DIMANA' => $request->input('jks_end_dm', ''),
            ];

            // Trauma
            if ((int) $jenisKasus === 1) {

                $kasus['LAKA_LANTAS'] =
                    $request->boolean('jks_kll') ? 1 : 0;

                $kasus['KECELAKAAN_KERJA'] =
                    $request->boolean('jks_kk') ? 1 : 0;

                $kasus['UPPA'] =
                    $request->boolean('jks_uppa') ? 1 : 0;
            }

            // Non Trauma
            elseif ((int) $jenisKasus === 0) {

                $kasus['DIMANA'] =
                    $request->input('jks_end_dm', '');
            }


            // ==========================================
            // RISIKO PENULARAN INFEKSI
            // ==========================================

            /*
            * rpi:
            * 1 = Batuk > 2 minggu...
            * 2 = Rujukan suspek airborne disease
            * 3 = Tidak berisiko
            * 4 = B-20
            *
            * Disimpan ke field:
            * medicalrecord.triage.RISIKO_PENULARAN_INFEKSI
            */
            $risikoPenularan = (
                $request->input('rpi') !== null &&
                $request->input('rpi') !== ''
            )
                ? (int) $request->input('rpi')
                : 0;



            // ==========================================
            // ANAMNESIS
            // ==========================================

            $anamnese = [
                'KELUHAN_UTAMA' => $request->input('anm_ku', ''),
                'TERPIMPIN'     => $request->input('anm_tp', ''),
            ];

            // ==========================================
            // TANDA VITAL / PRIMARY SURVEY PERAWAT
            // ==========================================

            // $tandaVital = [
            //     'SUHU'        => $request->input('tv_sh', ''),
            //     'SISTOLE'     => $request->input('tv_up', ''),
            //     'DIASTOLE'    => $request->input('tv_down', ''),
            //     'FREK_NADI'   => $request->input('tv_nadi', ''),
            //     'FREK_NAFAS'  => $request->input('tv_fr', ''),
            //     'METODE_UKUR' => $request->input('tv_mu', ''),
            //     'SKALA_NYERI' => $request->input('tv_sn', ''),
            // ];

            // ==========================================
            // SIMPAN TRIAGE
            // ==========================================
            $getPerawat = DB::table('master.perawat as prw')
                        ->leftJoin('aplikasi.pengguna as pe', function ($join) {
                            $join->on('pe.NIP','=','prw.NIP')
                                ->where('pe.STATUS', 1);
                        })
                        ->where('pe.ID', auth()->user()->ID)
                        ->where('prw.STATUS', 1)
                        ->select('prw.ID', 'prw.NIP', DB::raw('master.getNamaLengkapPegawai(prw.NIP) AS NAMAPEGAWAI'))
                        ->orderByDesc('prw.ID')
                        ->first();

            if (!$getPerawat) {

                // DB::rollBack();

                // return response()->json([
                //     'status'  => false,
                //     'message' => 'Data login perawat tidak ditemukan. Silakan menghubungi Administrator'
                // ], 404);
            }

            // ==========================================
            // SIMPAN TRIAGE PERAWAT
            // UPDATE ID TERBESAR BERDASARKAN KUNJUNGAN
            // ==========================================

            $triageTerakhir = DB::table('medicalrecord.triage')
                ->where('KUNJUNGAN', $request->NOKUNJ)
                ->orderByDesc('ID')
                ->first();

            $dataTriage = [
                'NORM' => $getDataKunjungan->NORM,
                'NOPEN' => $getDataKunjungan->NOPEN,
                'KUNJUNGAN' => $request->NOKUNJ,

                'KEDATANGAN' => json_encode(
                    $kedatangan,
                    JSON_UNESCAPED_UNICODE
                ),

                'KASUS' => json_encode(
                    $kasus,
                    JSON_UNESCAPED_UNICODE
                ),

                'ANAMNESE' => json_encode(
                    $anamnese,
                    JSON_UNESCAPED_UNICODE
                ),

                // ==============================
                // TANDA VITAL / PRIMARY SURVEY
                // ==============================
                // 'TANDA_VITAL' => json_encode(
                //     $tandaVital,
                //     JSON_UNESCAPED_UNICODE
                // ),

                // ==============================
                // OBGYN
                // ==============================
                // 'OBGYN' => json_encode(
                //     $obgyn,
                //     JSON_UNESCAPED_UNICODE
                // ),

                // ==============================
                // KEBUTUHAN KHUSUS
                // ==============================
                // 'KEBUTUHAN_KHUSUS' => json_encode(
                //     $kebutuhanKhusus,
                //     JSON_UNESCAPED_UNICODE
                // ),

                'RISIKO_PENULARAN_INFEKSI' => $risikoPenularan,
                'PERAWAT_ID' => $getPerawat->ID ?? null,
                'OLEH' => auth()->id(),
                'STATUS' => 2,
                'TANGGAL' => now(),
            ];

            if ($triageTerakhir) {
                DB::table('medicalrecord.triage')
                    ->where('ID', $triageTerakhir->ID)
                    ->update($dataTriage);
            } else {
                DB::table('medicalrecord.triage')
                    ->insert($dataTriage);
            }

            // ==========================================
            // COMMIT
            // ==========================================

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Triage perawat berhasil disimpan.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Triage perawat gagal disimpan.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getPrimarySurvey(string $kunjungan)
    {
        // ==========================================================
        // ANAMNESIS DIPEROLEH
        // ==========================================================

        $anamnesisDiperoleh = DB::table(
            'medicalrecord.anamnesis_diperoleh'
        )
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->orderByDesc('ID')
            ->first();


        // ==========================================================
        // TANDA VITAL / PRIMARY SURVEY
        // ==========================================================

        $tandaVital = DB::table(
            'medicalrecord.tanda_vital'
        )
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->orderByDesc('ID')
            ->first();


        // ==========================================================
        // TRIAGE
        // ==========================================================

        $triage = DB::table('medicalrecord.triage')
            ->select('ID', 'TANDA_VITAL')
            ->where('KUNJUNGAN', $kunjungan)
            ->whereIn('STATUS', [1, 2])
            ->orderByDesc('ID')
            ->first();


        // ==========================================================
        // DECODE JSON TANDA VITAL TRIAGE
        // ==========================================================

        $triageTandaVital = [];

        if ($triage && !empty($triage->TANDA_VITAL)) {

            $decoded = is_array($triage->TANDA_VITAL)
                ? $triage->TANDA_VITAL
                : json_decode($triage->TANDA_VITAL, true);

            if (is_array($decoded)) {
                $triageTandaVital = $decoded;
            }
        }


        // ==========================================================
        // STATUS REPRODUKSI
        // ==========================================================

        $statusReproduksi = DB::table(
            'medicalrecord.sirmed_status_reproduksi'
        )
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->orderByDesc('ID')
            ->first();


        // ==========================================================
        // RESPONSE
        // ==========================================================

        return response()->json([
            'status' => true,
            'data' => [
                'anamnesis_diperoleh' => $anamnesisDiperoleh,
                'tanda_vital' => $tandaVital,
                'triage_tanda_vital' => $triageTandaVital,
                'status_reproduksi' => $statusReproduksi,
            ],
        ]);
    }

    public function simpanPrimarySurvey(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
                'page'   => 'required|in:dokter,perawat',
            ],
            [
                'NOKUNJ.required' => 'Kunjungan wajib diisi.',
                'page.required'   => 'Halaman wajib diisi.',
                'page.in'         => 'Halaman tidak valid.',
            ]
        );

        if ($validator->fails()) {

            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);

        }


        DB::beginTransaction();

        try {

            // ==========================================================
            // DATA KUNJUNGAN
            // ==========================================================
            $getDataKunjungan = DB::table(
                'pendaftaran.kunjungan as pk'
            )
                ->join(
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
                ->select(
                    'pp.NORM',
                    'pp.NOMOR as NOPEN',
                    'ps.TANGGAL_LAHIR'
                )
                ->where(
                    'pk.NOMOR',
                    $request->NOKUNJ
                )
                ->first();

            if (!$getDataKunjungan) {

                DB::rollBack();

                return response()->json([
                    'status'  => false,
                    'message' => 'Data kunjungan tidak ditemukan.',
                ], 404);

            }

            // ==========================================================
            // PRIMARY SURVEY / TANDA VITAL
            //
            // DOKTER  : menggunakan field tanpa prefix p_
            // PERAWAT : menggunakan field dengan prefix p_
            //
            // Keduanya tetap masuk ke tabel yang sama.
            // ==========================================================

            $isDokter = $request->input('page') === 'dokter';

            if ($isDokter) {

                $tandaVital = [

                    'KEADAAN_UMUM' =>
                        $request->input('keu'),

                    'KESADARAN' =>
                        '',

                    'SISTOLIK' =>
                        $request->input('td_up'),

                    'DISTOLIK' =>
                        $request->input('td_down'),

                    'FREKUENSI_NADI' =>
                        $request->input('nadi'),

                    'FREKUENSI_NADI_CB' =>
                        $request->input('fr_nadi'),

                    'SUHU' =>
                        $request->input('suhu'),

                    'SATURASI_O2' =>
                        $request->input('spo2'),

                    'TINGKAT_KESADARAN' =>
                        $request->input('tks'),

                    'FREKUENSI_NAFAS' =>
                        $request->input('fr'),

                    'FREKUENSI_NAFAS_CB' =>
                        $request->input('fr_cb'),

                    'PUPIL' =>
                        $request->input('pupil'),

                    'DIAMETER_PUPIL_UP' =>
                        $request->input('dia_up'),

                    'DIAMETER_PUPIL_DOWN' =>
                        $request->input('dia_down'),

                    'RC_UP' =>
                        $request->input('rc_up'),

                    'RC_DOWN' =>
                        $request->input('rc_down'),

                    'VAS' =>
                        $request->input('vas'),

                    'EYE' =>
                        $request->input('gcs_e'),

                    'MOTORIK' =>
                        $request->input('gcs_m'),

                    'VERBAL' =>
                        $request->input('gcs_v'),

                    'GCS' =>
                        $request->input('gcs_t'),

                    'JALAN_NAFAS' =>
                        $request->input('jn'),

                    'ALAT_BANTU_NAFAS' =>
                        $request->input('abn'),

                    'KULIT' =>
                        $request->input('kulit'),

                    'WAKTU_PEMERIKSAAN' =>
                        now(),

                    'OLEH' =>
                        auth()->id(),

                    'STATUS' =>
                        1,

                    'TANGGAL' =>
                        now(),

                ];

            } else {

                // ======================================================
                // PRIMARY SURVEY / TANDA VITAL - PERAWAT
                //
                // Menggunakan field p_*
                // ======================================================

                $tandaVital = [

                    'KEADAAN_UMUM' =>
                        $request->input('p_keu'),

                    'KESADARAN' =>
                        '',

                    'SISTOLIK' =>
                        $request->input('p_td_up'),

                    'DISTOLIK' =>
                        $request->input('p_td_down'),

                    'FREKUENSI_NADI' =>
                        $request->input('p_nadi'),

                    'FREKUENSI_NADI_CB' =>
                        $request->input('p_fr_nadi'),

                    'SUHU' =>
                        $request->input('p_suhu'),

                    'SATURASI_O2' =>
                        $request->input('p_spo2'),

                    'TINGKAT_KESADARAN' =>
                        $request->input('p_tks'),

                    'FREKUENSI_NAFAS' =>
                        $request->input('p_fr'),

                    'FREKUENSI_NAFAS_CB' =>
                        $request->input('p_fr_cb'),

                    /*
                    |--------------------------------------------------------------------------
                    | PERAWAT TIDAK MEMILIKI FIELD INI
                    |--------------------------------------------------------------------------
                    */

                    // 'PUPIL' =>
                    //     $request->input('p_pupil'),

                    // 'DIAMETER_PUPIL_UP' =>
                    //     $request->input('p_dia_up'),

                    // 'DIAMETER_PUPIL_DOWN' =>
                    //     $request->input('p_dia_down'),

                    // 'RC_UP' =>
                    //     $request->input('p_rc_up'),

                    // 'RC_DOWN' =>
                    //     $request->input('p_rc_down'),

                    'VAS' =>
                        $request->input('p_vas'),

                    'EYE' =>
                        $request->input('p_gcs_e'),

                    'MOTORIK' =>
                        $request->input('p_gcs_m'),

                    'VERBAL' =>
                        $request->input('p_gcs_v'),

                    'GCS' =>
                        $request->input('p_gcs_t'),

                    'JALAN_NAFAS' =>
                        $request->input('p_jn'),

                    'ALAT_BANTU_NAFAS' =>
                        $request->input('p_abn'),

                    'KULIT' =>
                        $request->input('p_kulit'),

                    'WAKTU_PEMERIKSAAN' =>
                        now(),

                    'OLEH' =>
                        auth()->id(),

                    'STATUS' =>
                        1,

                    'TANGGAL' =>
                        now(),

                ];

            }

            // ==========================================================
            // HITUNG EWSS / PEWSS
            // ==========================================================
            // Ambil seluruh parameter dari array tanda vital.
            // Tidak perlu membedakan dokter dan perawat lagi karena
            // keduanya sudah menggunakan mapping yang sama.

            // INPUT yg dibutuhkan untuk menghitung EWSS / PEWSS adalah:
            // | No. | Parameter              | Dokter  | Perawat   |
            // | --- | ---------------------- | ------- | --------- |
            // | 1   | Frekuensi napas        | `fr`    | `p_fr`    |
            // | 2   | Saturasi O₂ (SpO₂)     | `spo2`  | `p_spo2`  |
            // | 3   | Alat bantu napas       | `abn`   | `p_abn`   |
            // | 4   | Tekanan darah sistolik | `td_up` | `p_td_up` |
            // | 5   | Frekuensi nadi         | `nadi`  | `p_nadi`  |
            // | 6   | Suhu                   | `suhu`  | `p_suhu`  |
            // | 7   | GCS Total              | `gcs_t` | `p_gcs_t` |

            // $hasilSkoring = EarlyWarningScoreHelper::hitung(
            //     [

            //         'SISTOLIK' =>
            //             $tandaVital['SISTOLIK'] ?? null,

            //         'DISTOLIK' =>
            //             $tandaVital['DISTOLIK'] ?? null,

            //         'FREKUENSI_NADI' =>
            //             $tandaVital['FREKUENSI_NADI'] ?? null,

            //         'FREKUENSI_NAFAS' =>
            //             $tandaVital['FREKUENSI_NAFAS'] ?? null,

            //         'SUHU' =>
            //             $tandaVital['SUHU'] ?? null,

            //         'SATURASI_O2' =>
            //             $tandaVital['SATURASI_O2'] ?? null,

            //         'ALAT_BANTU_NAFAS' =>
            //             $tandaVital['ALAT_BANTU_NAFAS'] ?? null,

            //         'GCS' =>
            //             $tandaVital['GCS'] ?? null,

            //         'TINGKAT_KESADARAN' =>
            //             $tandaVital['TINGKAT_KESADARAN'] ?? null,

            //     ],

            //     $getDataKunjungan->TANGGAL_LAHIR,

            //     now()

            // );

            // ==========================================================
            // MASUKKAN HASIL SKOR KE ARRAY TANDA VITAL
            // ==========================================================
            // $tandaVital['UMUR'] = $hasilSkoring['UMUR'];
            // $tandaVital['EWSS'] = $hasilSkoring['EWSS'];
            // $tandaVital['PEWSS'] = $hasilSkoring['PEWSS'];

            // ==========================================================
            // DEBUG (OPSIONAL)
            // ==========================================================
            // logger()->info('HASIL SKORING PRIMARY SURVEY', $hasilSkoring);

            // ==========================================================
            // HITUNG UMUR, EWSS, DAN PEWSS
            // ==========================================================
            // Gunakan satu waktu pemeriksaan agar konsisten.
            $waktuPemeriksaan = now();
            $tandaVital['WAKTU_PEMERIKSAAN'] = $waktuPemeriksaan;
            $tandaVital['TANGGAL'] = $waktuPemeriksaan;

            // Alat bantu napas:
            // 0 = Tidak
            // 2 = Ya
            $tandaVital['ALAT_BANTU_NAFAS'] = (int) (
                $tandaVital['ALAT_BANTU_NAFAS'] ?? 0
            );

            // ==========================================================
            // AMBIL SCORING TINGKAT KESADARAN
            // ==========================================================
            $scoringKesadaran = null;
            $idTingkatKesadaran = (int) (
                $tandaVital['TINGKAT_KESADARAN'] ?? 0
            );
            if ($idTingkatKesadaran > 0) {
                $scoringKesadaran = DB::table('master.referensi')
                    ->where('JENIS', 179)
                    ->where('STATUS', 1)
                    ->where('ID', $idTingkatKesadaran)
                    ->value('SCORING');
            }

            // ==========================================================
            // PROSES PERHITUNGAN
            // ==========================================================
            $hasilSkoring = EarlyWarningScoreHelper::hitung(
                [
                    'SISTOLIK' => $tandaVital['SISTOLIK'] ?? null,
                    'DISTOLIK' => $tandaVital['DISTOLIK'] ?? null,
                    'FREKUENSI_NADI' => $tandaVital['FREKUENSI_NADI'] ?? null,
                    'FREKUENSI_NAFAS' => $tandaVital['FREKUENSI_NAFAS'] ?? null,
                    'SUHU' => $tandaVital['SUHU'] ?? null,
                    'SATURASI_O2' => $tandaVital['SATURASI_O2'] ?? null,
                    'ALAT_BANTU_NAFAS' => $tandaVital['ALAT_BANTU_NAFAS'] ?? null,
                    'GCS' => $tandaVital['GCS'] ?? null,
                    'TINGKAT_KESADARAN' => $tandaVital['TINGKAT_KESADARAN'] ?? null,
                    'SCORING_KESADARAN' => $scoringKesadaran,
                ],
                $getDataKunjungan->TANGGAL_LAHIR,
                $waktuPemeriksaan
            );

            // ==========================================================
            // SIMPAN HASIL SKORING KE TANDA VITAL
            // ==========================================================
            $tandaVital['UMUR'] = $hasilSkoring['UMUR'] ?? 0;
            $tandaVital['EWSS'] = $hasilSkoring['EWSS'] ?? 0;
            $tandaVital['PEWSS'] = $hasilSkoring['PEWSS'] ?? 0;

            // ==========================================================
            // SIMPAN TANDA VITAL
            // ==========================================================
            $tandaVital['KUNJUNGAN'] = $request->NOKUNJ;

            // Simpan / update tanda vital
            DB::table('medicalrecord.tanda_vital')->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ,
                ],
                $tandaVital
            );

            // Simpan log tanda vital
            DB::table('medicalrecord.log_tanda_vital')->insert($tandaVital);

            // ==========================================================
            // KHUSUS PERAWAT
            // SIMPAN TANDA VITAL KE MEDICALRECORD.TRIAGE
            //
            // Jika row TRIAGE sudah ada:
            //     -> hanya update kolom TANDA_VITAL
            //
            // Jika row TRIAGE belum ada:
            //     -> buat row baru
            //     -> hanya isi KUNJUNGAN + TANDA_VITAL + AUDIT
            //
            // Kolom TRIAGE lainnya tidak disentuh.
            // ==========================================================

            if (!$isDokter) {

                $triageTandaVital = [
                    'SUHU' => $request->input('p_suhu', ''),
                    'SISTOLE' => $request->input('p_td_up', ''),
                    'DIASTOLE' => $request->input('p_td_down', ''),
                    'FREK_NADI' => $request->input('p_nadi', ''),
                    'FREK_NAFAS' => $request->input('p_fr', ''),
                    'METODE_UKUR' => $request->input('p_mu') ?? '',
                    'SKALA_NYERI' => $request->input('p_sn') ?? '',
                ];

                $triageQuery = DB::table('medicalrecord.triage')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->whereIn('STATUS', [1, 2]);

                $triage = $triageQuery->first();

                if ($triage) {

                    // Ambil TANDA_VITAL lama
                    $tandaVitalLama = json_decode(
                        $triage->TANDA_VITAL ?? '{}',
                        true
                    ) ?: [];

                    foreach ($triageTandaVital as $key => $value) {
                        $nilaiLama = $tandaVitalLama[$key] ?? null;

                        // Update hanya jika nilai lama kosong
                        // if (
                        //     $nilaiLama === null ||
                        //     $nilaiLama === ''
                        // ) {
                        // $tandaVitalLama[$key] = $value;
                        // }
                        $tandaVitalLama[$key] = $value;
                    }

                    // print_r($triageTandaVital); die();

                    $triageQuery->update([
                        'TANDA_VITAL' => json_encode(
                            $tandaVitalLama,
                            JSON_UNESCAPED_UNICODE
                        ),
                    ]);

                    // LOG SEMENTARA TRIAGE
                    DB::table('medicalrecord.log_triage')->insert([
                        'KUNJUNGAN' => $request->NOKUNJ,
                        'TANDA_VITAL' => json_encode(
                            $tandaVitalLama,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'OLEH' => auth()->id(),
                        'STATUS' => 2,
                        'TANGGAL' => now(),
                    ]);

                } else {

                    // Insert hanya jika data triage belum ada
                    DB::table('medicalrecord.triage')
                        ->insert([
                            'KUNJUNGAN' => $request->NOKUNJ,
                            'TANDA_VITAL' => json_encode(
                                $triageTandaVital,
                                JSON_UNESCAPED_UNICODE
                            ),
                            'OLEH' => auth()->id(),
                            'STATUS' => 2,
                            'TANGGAL' => now(),
                        ]);
                    // LOG SEMENTARA TRIAGE
                    DB::table('medicalrecord.log_triage')->insert([
                        'KUNJUNGAN' => $request->NOKUNJ,
                        'TANDA_VITAL' => json_encode(
                            $triageTandaVital,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'OLEH' => auth()->id(),
                        'STATUS' => 2,
                        'TANGGAL' => now(),
                    ]);
                }
            }

            // ==========================================================
            // KHUSUS DOKTER
            //
            // Anamnesis Diperoleh dan Status Reproduksi hanya
            // disimpan dari form dokter.
            // ==========================================================

            if ($isDokter) {

                $triageTandaVitalDokter = [
                    'SUHU' => $request->input('suhu', ''),
                    'SISTOLE' => $request->input('td_up', ''),
                    'DIASTOLE' => $request->input('td_down', ''),
                    'FREK_NADI' => $request->input('nadi', ''),
                    'FREK_NAFAS' => $request->input('fr', ''),
                ];

                $triageQueryDokter = DB::table('medicalrecord.triage')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->whereIn('STATUS', [1, 2]);

                $triageDokter = $triageQueryDokter->first();

                if ($triageDokter) {

                    // Ambil TANDA_VITAL lama
                    $tandaVitalLama = json_decode(
                        $triageDokter->TANDA_VITAL ?? '{}',
                        true
                    ) ?: [];

                    foreach ($triageTandaVitalDokter as $key => $value) {
                        $nilaiLama = $tandaVitalLama[$key] ?? null;

                        // Update hanya jika nilai lama kosong
                        // if (
                        //     $nilaiLama === null ||
                        //     $nilaiLama === ''
                        // ) {
                        // $tandaVitalLama[$key] = $value;
                        // }
                        $tandaVitalLama[$key] = $value;
                    }

                    $triageQueryDokter->update([
                        'TANDA_VITAL' => json_encode(
                            $tandaVitalLama,
                            JSON_UNESCAPED_UNICODE
                        ),
                    ]);

                    // LOG SEMENTARA TRIAGE
                    DB::table('medicalrecord.log_triage')->insert([
                        'KUNJUNGAN' => $request->NOKUNJ,
                        'TANDA_VITAL' => json_encode(
                            $tandaVitalLama,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'OLEH' => auth()->id(),
                        'STATUS' => 2,
                        'TANGGAL' => now(),
                    ]);

                } else {

                    // Insert hanya jika data triage belum ada
                    DB::table('medicalrecord.triage')
                        ->insert([
                            'KUNJUNGAN' => $request->NOKUNJ,
                            'TANDA_VITAL' => json_encode(
                                $triageTandaVitalDokter,
                                JSON_UNESCAPED_UNICODE
                            ),
                            'OLEH' => auth()->id(),
                            'STATUS' => 2,
                            'TANGGAL' => now(),
                        ]);
                    // LOG SEMENTARA TRIAGE
                    DB::table('medicalrecord.log_triage')->insert([
                        'KUNJUNGAN' => $request->NOKUNJ,
                        'TANDA_VITAL' => json_encode(
                            $triageTandaVitalDokter,
                            JSON_UNESCAPED_UNICODE
                        ),
                        'OLEH' => auth()->id(),
                        'STATUS' => 2,
                        'TANGGAL' => now(),
                    ]);
                }

                // ======================================================
                // ANAMNESIS DIPEROLEH
                // ======================================================

                // DB::table(
                //     'medicalrecord.anamnesis_diperoleh'
                // )->updateOrInsert(

                //     [
                //         'KUNJUNGAN' =>
                //             $request->NOKUNJ,
                //     ],

                //     [
                //         'AUTOANAMNESIS' =>
                //             ((int) $request->input('anam1') === 1)
                //                 ? 1
                //                 : 0,

                //         'ALLOANAMNESIS' =>
                //             ((int) $request->input('anam2') === 2)
                //                 ? 1
                //                 : 0,

                //         'DARI' =>
                //             '',

                //         'OLEH' =>
                //             auth()->id(),

                //         'STATUS' =>
                //             1,

                //         'TANGGAL' =>
                //             now(),
                //     ]

                // );

                // ======================================================
                // STATUS REPRODUKSI
                // ======================================================

                DB::table(
                    'medicalrecord.sirmed_status_reproduksi'
                )->updateOrInsert(

                    [
                        'KUNJUNGAN' =>
                            $request->NOKUNJ,
                    ],

                    [

                        'KASUS_OBSTETRI_GINEKOLOGI' =>
                            $request->input('sr'),

                        'HPHT' =>
                            $request->input(
                                'sr_hpht',
                                ''
                            ),

                        'SIKLUS' =>
                            $request->input(
                                'sr_siklus',
                                ''
                            ),

                        'KB' =>
                            $request->input(
                                'sr_kb',
                                ''
                            ),

                        'STATUS_REPRODUKSI' =>
                            $request->input(
                                'sr_cb',
                                0
                            ),

                        'HAMIL_GRAVIDA' =>
                            $request->input(
                                'sr_grv',
                                ''
                            ),

                        'HAMIL_PARITAS' =>
                            $request->input(
                                'sr_prt',
                                ''
                            ),

                        'HAMIL_ABORTUS' =>
                            $request->input(
                                'sr_abr',
                                ''
                            ),

                        'OLEH' =>
                            auth()->id(),

                        'STATUS' =>
                            1,

                        'TANGGAL' =>
                            now(),

                    ]

                );

            }


            // ==========================================================
            // COMMIT
            // ==========================================================

            DB::commit();


            return response()->json([
                'status'  => true,
                'message' => 'Primary Survey berhasil disimpan.',
            ], 200);


        } catch (\Throwable $e) {

            DB::rollBack();

            report($e);

            return response()->json([

                'status'  => false,

                'message' =>
                    'Data Primary Survey gagal disimpan.',

                'error' =>
                    $e->getMessage(),

            ], 500);

        }
    }

    public function getSecondarySurvey(string $kunjungan)
    {
        $getDataKunjungan = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $kunjungan)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        $anam = $this->getData(
            $kunjungan,
            'medicalrecord.anamnesis_diperoleh',
            [
                'AUTOANAMNESIS',
                'ALLOANAMNESIS',
                'DARI',
            ]
        );

        $keluhanUtama = DB::table('medicalrecord.keluhan_utama')
            ->where('KUNJUNGAN', $kunjungan)
            ->first();

        $anamnesis = DB::table('medicalrecord.anamnesis')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('PENDAFTARAN', $getDataKunjungan->NOPEN)
            ->first();

        $rpp = DB::table('medicalrecord.rpp')
            ->where('KUNJUNGAN', $kunjungan)
            ->first();

        $pemeriksaanFisik = DB::table('medicalrecord.pemeriksaan_fisik')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('PENDAFTARAN', $getDataKunjungan->NOPEN)
            ->first();

        return response()->json([
            'data' => [
                'anam'            => $anam,
                'keluhan_utama'   => $keluhanUtama,
                'anamnesis'       => $anamnesis,
                'rpp'             => $rpp,
                'pemeriksaan_fisik' => $pemeriksaanFisik,
            ]
        ]);
    }

    public function simpanSecondarySurvey(Request $request)
    {
        $kunjungan = $request->NOKUNJ;

        $getDataKunjungan = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $kunjungan)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        // ==========================================
        // AUTO / ALLO
        // TABEL ANAMNESIS_DIPEROLEH
        // ==========================================
        DB::table('medicalrecord.anamnesis_diperoleh')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'AUTOANAMNESIS' => ($request->anam1 == 1) ? 1 : 0,
                    'ALLOANAMNESIS' => ($request->anam2 == 1) ? 1 : 0,
                    'DARI'          => $request->anamnesis_dari,
                    'OLEH'          => auth()->id(),
                    'STATUS'        => 1,
                    'TANGGAL'       => now()
                ]
            );

        // ==========================================================
        // KELUHAN UTAMA
        // ==========================================================

        DB::table('medicalrecord.keluhan_utama')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI'    => $request->ku ?? '',
                    'SNOMED_CT_ID' => 0,
                    'TANGGAL'      => now(),
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                ]
            );


        // ==========================================================
        // RIWAYAT PENYAKIT SEKARANG
        // ==========================================================

        DB::table('medicalrecord.anamnesis')
            ->updateOrInsert(
                [
                    'KUNJUNGAN'  => $kunjungan,
                    'PENDAFTARAN' => $getDataKunjungan->NOPEN,
                ],
                [
                    'SNOMED_CT_ID' => 0,
                    'DESKRIPSI'    => $request->rps ?? '',
                    'TANGGAL'      => now(),
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                ]
            );


        // ==========================================================
        // RIWAYAT PENYAKIT DAHULU
        // ==========================================================

        DB::table('medicalrecord.rpp')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'SNOMED_CT_ID' => 0,
                    'DESKRIPSI'    => $request->rpd ?? '',
                    'TANGGAL'      => now(),
                    'OLEH'         => auth()->id(),
                    'STATUS'       => 1,
                ]
            );


        // ==========================================================
        // PEMERIKSAAN FISIK
        // ==========================================================

        DB::table('medicalrecord.pemeriksaan_fisik')
            ->updateOrInsert(
                [
                    'KUNJUNGAN'   => $kunjungan,
                    'PENDAFTARAN' => $getDataKunjungan->NOPEN,
                ],
                [
                    'DESKRIPSI' => $request->pf ?? '',
                    'TANGGAL'   => now(),
                    'OLEH'      => auth()->id(),
                    'STATUS'    => 1,
                ]
            );


        return response()->json([
            'status'  => true,
            'message' => 'Secondary Survey berhasil disimpan.'
        ]);
    }

    public function getPerencanaanTerapi(string $kunjungan)
    {
        $data = DB::table('medicalrecord.rencana_terapi')
            ->where('KUNJUNGAN', $kunjungan)
            ->first();

        return response()->json([
            'data' => $data
        ]);
    }

    public function simpanPerencanaanTerapi(Request $request)
    {
        $kunjungan = $request->NOKUNJ;

        DB::table('medicalrecord.rencana_terapi')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->pt,
                    'TANGGAL'   => now(),
                    'OLEH'      => auth()->id(),
                    'STATUS'    => 1,
                ]
            );

        return response()->json([
            'status'  => true,
            'message' => 'Perencanaan Terapi berhasil disimpan.'
        ]);
    }

    public function getHasilLaporDPJP(string $kunjungan)
    {
        $data = DB::table('medicalrecord.hasil_lapor_dpjp')
            ->where('KUNJUNGAN', $kunjungan)
            ->first();

        return response()->json([
            'data' => $data
        ]);
    }

    public function simpanHasilLaporDPJP(Request $request)
    {
        $kunjungan = $request->NOKUNJ;

        DB::table('medicalrecord.hasil_lapor_dpjp')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'DESKRIPSI' => $request->hld ?? '',
                    'TANGGAL'   => now(),
                    'OLEH'      => auth()->id(),
                    'STATUS'    => 1,
                ]
            );

        return response()->json([
            'status'  => true,
            'message' => 'Hasil Lapor DPJP berhasil disimpan.'
        ]);
    }

    public function getCaraPulang(string $kunjungan)
    {
        $getDataKunjungan = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $kunjungan)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        $data = DB::table('layanan.pasien_pulang')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('NOPEN', $getDataKunjungan->NOPEN)
            ->first();

        return response()->json([
            'data' => $data
        ]);
    }

    public function simpanCaraPulang(Request $request)
    {
        $kunjungan = $request->NOKUNJ;

        $getDataKunjungan = DB::table('pendaftaran.kunjungan')
            ->where('NOMOR', $kunjungan)
            ->first();

        if (!$getDataKunjungan) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        $getDataDokter = DB::table('master.dokter as dr')
            ->leftJoin('aplikasi.pengguna as pe', function ($join) {
                $join->on('pe.NIP', '=', 'dr.NIP')
                    ->where('pe.STATUS', '=', 1);
            })
            ->select('dr.ID')
            ->where('pe.ID', auth()->id())
            ->where('dr.STATUS', 1)
            ->first();

        DB::table('layanan.pasien_pulang')
            ->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan,
                    'NOPEN'     => $getDataKunjungan->NOPEN,
                ],
                [
                    'CARA'      => $request->tla_ck,
                    'KEADAAN'   => $request->tla_kk,
                    'DIAGNOSA'  => $request->tla_da,
                    'TANGGAL'   => now(),
                    'DOKTER'    => $getDataDokter->ID ?? 0,
                    'OLEH'      => auth()->id(),
                    'STATUS'    => 1,
                ]
            );

        return response()->json([
            'status'  => true,
            'message' => 'Cara Pulang berhasil disimpan.'
        ]);
    }

    public function getStatusKehamilan(string $KUNJUNGAN)
    {
        try {
            $statusKehamilan = DB::table('medicalrecord.sirmed_status_reproduksi')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->first();

            $triage = DB::table('medicalrecord.triage')
                ->where('KUNJUNGAN', $KUNJUNGAN)
                ->whereIn('STATUS', [1, 2])
                ->orderByDesc('ID')
                ->first();

            return response()->json([
                'status' => true,
                'data' => [
                    'status_kehamilan' => $statusKehamilan,
                    'triage' => $triage,
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Data Status Kehamilan gagal dimuat.',
            ], 500);
        }
    }

    public function simpanStatusKehamilan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'NOKUNJ' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // ==========================================
            // DATA KUNJUNGAN
            // ==========================================

            $getDataKunjungan = DB::table('pendaftaran.kunjungan as pk')
                ->join(
                    'pendaftaran.pendaftaran as pp',
                    'pp.NOMOR',
                    '=',
                    'pk.NOPEN'
                )
                ->select(
                    'pp.NORM',
                    'pp.NOMOR as NOPEN'
                )
                ->where('pk.NOMOR', $request->NOKUNJ)
                ->first();

            if (!$getDataKunjungan) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data kunjungan tidak ditemukan.',
                ], 404);
            }

            DB::transaction(function () use ($request, $getDataKunjungan) {

                // ==========================================
                // SIMPAN STATUS KEHAMILAN
                // ==========================================

                DB::table('medicalrecord.sirmed_status_reproduksi')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $request->NOKUNJ,
                        ],
                        [
                            'STATUS_REPRODUKSI' => $request->input('sh'),
                            'HPHT' => $request->input('sh_h'),
                            'HAMIL_GRAVIDA' => $request->input('sh_g'),
                            'HAMIL_PARITAS' => $request->input('sh_p'),
                            'HAMIL_ABORTUS' => $request->input('sh_a'),
                            'OLEH' => auth()->id(),
                            'STATUS' => 1,
                            'TANGGAL' => now(),
                        ]
                    );

                // ==========================================
                // OBGYN
                // ==========================================

                $obgyn = [
                    'USIA_GESTASI' => $request->input('ko_ug') ?? '',
                    'KONTRAKSI_UTERUS' => $request->input('ko_ku') ?? '',
                    'DETAK_JANTUNG' => $request->input('ko_dj') ?? '',
                    'DILATASI_SERVIKS' => $request->input('ko_ds') ?? '',
                ];

                // ==========================================
                // KEBUTUHAN KHUSUS
                // ==========================================

                $kebutuhanKhusus = [
                    'AIRBONE' => $request->input('kk_a') ?? '',
                    'DEKONTAMINAN' => $request->input('kk_d') ?? '',
                ];

                // ==========================================
                // CARI ID TRIAGE TERBESAR
                // BERDASARKAN KUNJUNGAN
                // ==========================================

                $triageTerakhir = DB::table('medicalrecord.triage')
                    ->where('KUNJUNGAN', $request->NOKUNJ)
                    ->orderByDesc('ID')
                    ->first();

                // ==========================================
                // DATA YANG DIPERBARUI
                // ==========================================

                $dataTriage = [
                    'NORM' => $getDataKunjungan->NORM,
                    'NOPEN' => $getDataKunjungan->NOPEN,
                    'KUNJUNGAN' => $request->NOKUNJ,

                    'OBGYN' => json_encode(
                        $obgyn,
                        JSON_UNESCAPED_UNICODE
                    ),

                    'KEBUTUHAN_KHUSUS' => json_encode(
                        $kebutuhanKhusus,
                        JSON_UNESCAPED_UNICODE
                    ),

                    'OLEH' => auth()->id(),
                    'STATUS' => 2,
                    'TANGGAL' => now(),
                ];

                // ==========================================
                // UPDATE ID TERBESAR ATAU INSERT BARU
                // ==========================================

                if ($triageTerakhir) {
                    DB::table('medicalrecord.triage')
                        ->where('ID', $triageTerakhir->ID)
                        ->update($dataTriage);
                } else {
                    DB::table('medicalrecord.triage')
                        ->insert($dataTriage);
                }
            });

            return response()->json([
                'status' => true,
                'message' => 'Status kehamilan berhasil disimpan.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Status kehamilan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getImplementasiKeperawatan(
        string $KUNJUNGAN
    ) {
        try {

            $data = DB::table(
                'medicalrecord.sirmed_implementasi_keperawatan'
            )
                ->where(
                    'KUNJUNGAN',
                    $KUNJUNGAN
                )
                ->first();


            return response()->json([

                'status' => true,

                'data' => $data,

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' =>
                    'Data Implementasi Keperawatan gagal dimuat.',

            ], 500);
        }
    }

    public function simpanImplementasiKeperawatan(
        Request $request
    ) {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ]
        );

        if ($validator->fails()) {

            return response()->json([

                'status' => false,

                'message' =>
                    $validator
                        ->errors()
                        ->first(),

            ], 422);
        }

        try {

            $data = [

                'IK1' =>
                    $request->boolean('ik_1'),

                'IK2' =>
                    $request->boolean('ik_2'),

                'IK3' =>
                    $request->boolean('ik_3'),

                'IK4' =>
                    $request->boolean('ik_4'),

                'IK5' =>
                    $request->boolean('ik_5'),

                'IK6' =>
                    $request->boolean('ik_6'),

                'IK7' =>
                    $request->boolean('ik_7'),

                'IK8' =>
                    $request->boolean('ik_8'),

                'IK9' =>
                    $request->boolean('ik_9'),

                'IK10' =>
                    $request->boolean('ik_10'),

                'IK11' =>
                    $request->boolean('ik_11'),

                'IK12' =>
                    $request->boolean('ik_12'),

                'IK13' =>
                    $request->boolean('ik_13'),

                'IK14' =>
                    $request->boolean('ik_14'),

                'IK15' =>
                    $request->boolean('ik_15'),

                'IK11_LAIN' =>
                    $request->input('ik_11_lain'),

                'OLEH' =>
                    auth()->id(),

                'STATUS' =>
                    1,

                'TANGGAL' =>
                    now(),

            ];


            DB::table(
                'medicalrecord.sirmed_implementasi_keperawatan'
            )->updateOrInsert(

                [
                    'KUNJUNGAN' =>
                        $request->NOKUNJ,
                ],

                $data

            );


            return response()->json([

                'status' => true,

                'message' =>
                    'Implementasi keperawatan berhasil disimpan.',

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' =>
                    'Implementasi keperawatan gagal disimpan.',

                'error' =>
                    $e->getMessage(),

            ], 500);
        }
    }

    public function getTindakanKolaborasi(
        string $KUNJUNGAN
    ) {
        try {

            $data = DB::table(
                'medicalrecord.sirmed_tindakan_kolaborasi'
            )
                ->where(
                    'KUNJUNGAN',
                    $KUNJUNGAN
                )
                ->first();


            return response()->json([

                'status' => true,

                'data' => $data,

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' =>
                    'Data Tindakan Kolaborasi gagal dimuat.',

            ], 500);
        }
    }

    public function simpanTindakanKolaborasi(
        Request $request
    ) {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ]
        );


        if ($validator->fails()) {

            return response()->json([

                'status' => false,

                'message' =>
                    $validator
                        ->errors()
                        ->first(),

            ], 422);
        }


        try {

            $data = [];


            for (
                $i = 1;
                $i <= 18;
                $i++
            ) {

                $data["TK{$i}"] =
                    $request->boolean(
                        "tk_{$i}"
                    );

                $data["TK{$i}_TIME"] =
                    $request->input(
                        "tk_{$i}_dt"
                    );

            }


            $data['TK99'] =
                $request->boolean(
                    'tk_99'
                );

            $data['TK99_TIME'] =
                $request->input(
                    'tk_99_dt'
                );

            $data['TK99_LAIN'] =
                $request->input(
                    'tk_99_lain'
                );


            $data['OLEH'] =
                auth()->id();

            $data['STATUS'] =
                1;

            $data['TANGGAL'] =
                now();


            DB::table(
                'medicalrecord.sirmed_tindakan_kolaborasi'
            )->updateOrInsert(

                [
                    'KUNJUNGAN' =>
                        $request->NOKUNJ,
                ],

                $data

            );


            return response()->json([

                'status' => true,

                'message' =>
                    'Tindakan kolaborasi berhasil disimpan.',

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' =>
                    'Tindakan kolaborasi gagal disimpan.',

                'error' =>
                    $e->getMessage(),

            ], 500);
        }
    }

    public function getDiagnosisKeperawatan(
        string $KUNJUNGAN
    ) {
        try {

            $data = DB::table(
                'medicalrecord.masalah_keperawatan'
            )
                ->where(
                    'KUNJUNGAN',
                    $KUNJUNGAN
                )
                ->first();


            return response()->json([

                'status' => true,

                'data' => $data,

            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([

                'status' => false,

                'message' =>
                    'Data Diagnosis Keperawatan gagal dimuat.',

            ], 500);
        }
    }


    public function simpanDiagnosisKeperawatan(
        Request $request
    ) {
        $validator = Validator::make(
            $request->all(),
            [
                'NOKUNJ' => 'required',
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {

            DB::beginTransaction();

            $data = [

                'NYERI' =>
                    $request->boolean('dmk_1'),

                'CEMAS' =>
                    $request->boolean('dmk_2'),

                'PERUBAHAN_NUTRISI' =>
                    $request->boolean('dmk_3'),

                'GANGGUAN_PERNAFASAN' =>
                    $request->boolean('dmk_4'),

                'GANGGUAN_PERFUSI_JARINGAN' =>
                    $request->boolean('dmk_5'),

                'GANGGUAN_VOLUME_CAIRAN' =>
                    $request->boolean('dmk_6'),

                'POTENSI_INFEKSI' =>
                    $request->boolean('dmk_7'),

                'HIPERTERMI' =>
                    $request->boolean('dmk_8'),

                'TAKUT' =>
                    $request->boolean('dmk_9'),

                'KETIDAKEFEKTIFAN_POLA_MAKAN' =>
                    $request->boolean('dmk_10'),

                'MASALAH_LAIN' =>
                    $request->input('dmk_lain'),

                'OLEH' =>
                    auth()->id(),

                'STATUS' =>
                    1,

                'TANGGAL' =>
                    now(),

            ];

            // ======================================================
            // SUSUN DAFTAR DIAGNOSIS YANG DIPILIH
            // ======================================================

            $masalahTerpilih = [];

            $kolomDiagnosis = [
                'NYERI',
                'CEMAS',
                'PERUBAHAN_NUTRISI',
                'GANGGUAN_PERNAFASAN',
                'GANGGUAN_PERFUSI_JARINGAN',
                'GANGGUAN_VOLUME_CAIRAN',
                'POTENSI_INFEKSI',
                'HIPERTERMI',
                'TAKUT',
                'KETIDAKEFEKTIFAN_POLA_MAKAN',
            ];

            foreach ($kolomDiagnosis as $namaKolom) {

                if (!empty($data[$namaKolom])) {

                    // Gunakan nama kolom sebagai isi diagnosis.
                    $masalahTerpilih[] = str_replace(
                        '_',
                        ' ',
                        $namaKolom
                    );
                }
            }

            // Tambahkan masalah lain jika diisi.
            $masalahLain = trim(
                (string) ($data['MASALAH_LAIN'] ?? '')
            );

            if ($masalahLain !== '') {
                $masalahTerpilih[] = $masalahLain;
            }

            // Gabungkan seluruh diagnosis dengan pemisah baris baru.
            $teksDiagnosis = implode(
                "\n",
                $masalahTerpilih
            );

            // ======================================================
            // SIMPAN KE TABEL MASALAH KEPERAWATAN
            // ======================================================

            DB::table(
                'medicalrecord.masalah_keperawatan'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ,
                ],
                $data
            );

            // ======================================================
            // SIMPAN KE TABEL DIAGNOSIS
            // ======================================================

            DB::table(
                'medicalrecord.diagnosis'
            )->updateOrInsert(
                [
                    'KUNJUNGAN' => $request->NOKUNJ,
                ],
                [
                    'DIAGNOSIS' => $teksDiagnosis,
                    'TANGGAL' => $data['TANGGAL'],
                    'OLEH' => $data['OLEH'],
                    'STATUS' => $data['STATUS'],
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Diagnosis keperawatan berhasil disimpan.',
            ]);

        } catch (\Throwable $e) {

            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Diagnosis keperawatan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getAskep($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_diagnosa_keperawatan',
            [
                'RENCANA_ASUHAN_KEPERAWATAN',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanAskep(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_diagnosa_keperawatan')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'RENCANA_ASUHAN_KEPERAWATAN' => $request->rencana_asuhan_keperawatan,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Rencana Asuhan Keperawatan berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Rencana Asuhan Keperawatan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getGeriatri($KUNJUNGAN)
    {
        $data = DB::table('medicalrecord.sirmed_assesmen_sindrom_geriatri')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanGeriatri(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_assesmen_sindrom_geriatri')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'IADL' => $request->input('geriatri_iadl'),
                    'ACS' => $request->input('geriatri_acs'),
                    'NUTRISI' => $request->input('geriatri_nutrisi'),
                    'KOGNITIF' => $request->input('geriatri_kognitif'),
                    'DEPRESI' => $request->input('geriatri_depresi'),
                    'INKONTINENSIA' => $request->input('geriatri_inkontinensia'),
                    'DVT' => $request->input('geriatri_dvt'),
                    'ULKUS' => $request->input('geriatri_ulkus'),
                    'INSOMNIA' => $request->input('geriatri_insomnia'),

                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                    'TANGGAL' => now(),
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Asesmen Geriatri berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Asesmen Geriatri gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getPerinatal($KUNJUNGAN)
    {
        $perinatal = DB::table('medicalrecord.riwayat_perinatal')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        $tumbuhKembang = DB::table('medicalrecord.riwayat_tumbuh_kembang')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'status' => true,
            'data' => [
                'perinatal' => $perinatal,
                'tumbuh_kembang' => $tumbuhKembang,
            ]
        ]);
    }

    function simpanPerinatal(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.riwayat_perinatal')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'LAMA_HAMIL'      => $request->rp_lama_hamil,
                    'SATUAN'          => $request->rp_satuan,
                    'KOMPLIKASI'      => $request->rp_komplikasi,
                    'KOMPLIKASI_KET'  => $request->rp_komplikasi_des,
                    'PERSALINAN'      => $request->rp_persalinan,
                    'PENYULIT'        => $request->rp_penyulit,
                    'PENYULIT_KET'    => $request->rp_penyulit_des,
                    'OLEH'            => auth()->id(),
                    'STATUS'          => 1,
                    'TANGGAL'         => now(),
                ]
            );

            DB::table('medicalrecord.riwayat_tumbuh_kembang')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'LK_LAHIR'      => $request->lk_lahir,
                    'BB_LAHIR'      => $request->bb_lahir,
                    'TB_LAHIR'      => $request->tb_lahir,

                    'ASI_SAMPAI'    => $request->asi_sampai,
                    'ASI_SATUAN'    => $request->asi_satuan,

                    'SUFOR_MULAI'   => $request->sufor_mulai,
                    'SUFOR_SATUAN'  => $request->sufor_satuan,

                    'MPASI_MULAI'   => $request->mpasi_mulai,
                    'MPASI_SATUAN'  => $request->mpasi_satuan,

                    'TENGKURAP'     => $request->tengkurap,
                    'DUDUK'         => $request->duduk,
                    'MERANGKAK'     => $request->merangkak,
                    'BERDIRI'       => $request->berdiri,
                    'BERJALAN'      => $request->berjalan,
                    'LAINNYA'      => $request->lainnya,

                    'NEONATUS'      => $request->neonatus,
                    'NEONATUS_KET'  => $request->neonatus_ket,

                    'KELUHAN'       => $request->keluhan_tumbuh_kembang,

                    'OLEH'          => auth()->id(),
                    'STATUS'        => 1,
                    'TANGGAL'       => now()
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Riwayat Perinatal dan Tumbuh Kembang berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Riwayat Perinatal dan Tumbuh Kembang gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getPerencanaan($KUNJUNGAN)
    {
        $data = DB::table('medicalrecord.masalah_keperawatan')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    public function simpanPerencanaan(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;
            $form = strtolower($request->FORM ?? 'umum');

            $data = [
                'TINDAKAN_RAWAT_LUKA' => $request->input('tin_5') ? 1 : 0,

                'TERAPI_ORAL' => $request->input('tin_6') ? 1 : 0,
                'TERAPI_ORAL_DETAIL' => $request->input('terapi_oral'),

                'TERAPI_IV_SC_IM' => $request->input('tin_7') ? 1 : 0,
                'TERAPI_IV_SC_IM_DETAIL' => $request->input('terapi_iv'),

                'OLEH' => auth()->id(),
                'STATUS' => 1,
                'TANGGAL' => now(),
            ];


            // ======================================================
            // UMUM
            // ======================================================
            if ($form === 'umum') {

                $data = array_merge($data, [

                    'TINDAKAN_RELAKSASI_NAFAS_DALAM'
                        => $request->input('tin_1') ? 1 : 0,

                    'TINDAKAN_BODY_ALIGNMENT'
                        => $request->input('tin_2') ? 1 : 0,

                    'TINDAKAN_TENANGKAN_PASIEN'
                        => $request->input('tin_3') ? 1 : 0,

                    'TINDAKAN_PENDIDIKAN_KESEHATAN'
                        => $request->input('tin_4') ? 1 : 0,
                ]);
            }


            // ======================================================
            // PSIKIATRI
            // ======================================================
            if ($form === 'psikiatri') {

                $data = array_merge($data, [

                    'JIWA_TINDAKAN_RELAKSASI'
                        => $request->input('tin_jiwa_1') ? 1 : 0,

                    'JIWA_TINDAKAN_BINA_HUBUNGAN_SALING_PERCAYA'
                        => $request->input('tin_jiwa_2') ? 1 : 0,

                    'JIWA_TINDAKAN_DISKUSI_PASIEN_KELUARGA'
                        => $request->input('tin_jiwa_3') ? 1 : 0,

                    'JIWA_TINDAKAN_STRATEGI_PELAKSANAAN'
                        => $request->input('tin_jiwa_4') ? 1 : 0,
                ]);
            }


            // ======================================================
            // SIMPAN
            // ======================================================
            DB::table('medicalrecord.masalah_keperawatan')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $kunjungan
                    ],
                    $data
                );


            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Rencana Perencanaan dan Tindakan berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Perencanaan dan Tindakan gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    function getPemfisObgRj($KUNJUNGAN)
    {
        $data = $this->getData(
            $KUNJUNGAN,
            'medicalrecord.sirmed_pemeriksaan_fisik_obsgyn',
            [
                'RJ_PALPASI',
                'RJ_LEOPOLD_1',
                'RJ_LEOPOLD_2',
                'RJ_LEOPOLD_3',
                'RJ_LEOPOLD_4',
                'RJ_DJJ',
                'RJ_AUSKULTASI',
                'RJ_PEMERIKSAAN_LAIN',
                'RJ_EXTREMITAS',
                'RJ_PATELA_1',
                'RJ_PATELA_2',
                'RJ_UODEMA_1',
                'RJ_UODEMA_2',
            ]
        );

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    function simpanPemfisObgRj(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $kunjungan = $request->NOKUNJ ?? $KUNJUNGAN;

            DB::table('medicalrecord.sirmed_pemeriksaan_fisik_obsgyn')->updateOrInsert(
                [
                    'KUNJUNGAN' => $kunjungan
                ],
                [
                    'RJ_PALPASI'   => $request->palpasi_leopold,
                    'RJ_LEOPOLD_1' => $request->leopold1,
                    'RJ_LEOPOLD_2' => $request->leopold2,
                    'RJ_LEOPOLD_3' => $request->leopold3,
                    'RJ_LEOPOLD_4' => $request->leopold4,
                    'RJ_DJJ'       => $request->aus_nadi,
                    'RJ_AUSKULTASI'       => $request->aus_nadi_cb,
                    'RJ_PEMERIKSAAN_LAIN' => $request->pem_lain,
                    'RJ_EXTREMITAS'       => $request->extremitas,
                    'RJ_PATELA_1'       => $request->patela1,
                    'RJ_PATELA_2'       => $request->patela2,
                    'RJ_UODEMA_1'       => $request->uodema1,
                    'RJ_UODEMA_2'       => $request->uodema2,
                    'TANGGAL' => now(),
                    'OLEH' => auth()->id(),
                    'STATUS' => 1,
                ]
            );

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Pemeriksaan Fisik Obsgyn Rajal berhasil diperbarui.'
            ], 200);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Data Pemeriksaan Fisik Obsgyn Rajal gagal disimpan.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getBarthelIndex($KUNJUNGAN)
    {
        $data = DB::table('medicalrecord.penilaian_barthel_index')
            ->where('KUNJUNGAN', $KUNJUNGAN)
            ->where('STATUS', 1)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function simpanBarthelIndex(Request $request, $KUNJUNGAN)
    {
        DB::beginTransaction();

        try {

            $pendaftaran = DB::table('pendaftaran.kunjungan')
                ->where('NOMOR', $KUNJUNGAN)
                ->whereIn('STATUS', [1, 2])
                ->value('NOPEN');

            if (!$pendaftaran) {
                throw new \Exception('Data pendaftaran tidak ditemukan.');
            }

            // Ambil semua jawaban
            $jawaban = $request->input('barthel', []);

            // Mapping JENIS master -> kolom database
            $mapping = [
                232 => 'KENDALI_RANGSANG_DEFEKASI',
                233 => 'KENDALI_RANGSANG_KEMIH',
                234 => 'BERSIH_DIRI',
                235 => 'PENGGUNAAN_JAMBAN',
                236 => 'MAKAN',
                237 => 'PERUBAHAN_SIKAP',
                238 => 'PINDAH_JALAN',
                239 => 'PAKAI_BAJU',
                240 => 'NAIK_TURUN_TANGGA',
                241 => 'MANDI',
            ];

            $data = [
                'KUNJUNGAN'     => $KUNJUNGAN,
                'PENDAFTARAN'   => $pendaftaran,
                'TANGGAL'       => now()->toDateString(),
                'SEBELUM_SAKIT' => (int) $request->input('sebelum_sakit', 0),
                'STATUS'        => 1,
                'OLEH'          => auth()->id(),
            ];

            // Simpan ID dari master.referensi ke tabel Barthel
            foreach ($mapping as $jenis => $column) {

                $data[$column] = isset($jawaban[$jenis])
                    && $jawaban[$jenis] !== ''
                        ? (int) $jawaban[$jenis]
                        : null;
            }

            /*
            * Hitung total skor.
            *
            * ID 1 = skor 0
            * ID 2 = skor 1
            * ID 3 = skor 2
            * dst.
            */
            $totalSkor = 0;

            foreach ($mapping as $jenis => $column) {

                if (
                    isset($jawaban[$jenis]) &&
                    $jawaban[$jenis] !== ''
                ) {
                    $ref = DB::table('master.referensi')
                        ->where('JENIS', $jenis)
                        ->where('ID', (int) $jawaban[$jenis])
                        ->first();

                    if ($ref) {
                        $totalSkor += ((int) $ref->ID - 1);
                    }
                }
            }

            /*
            * Simpan / update Barthel Index
            */
            DB::table('medicalrecord.penilaian_barthel_index')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN,
                    ],
                    $data
                );

            /*
            * Simpan total skor Barthel ke
            * medicalrecord.sirmed_assesmen_sindrom_geriatri.ADL
            */
            DB::table('medicalrecord.sirmed_assesmen_sindrom_geriatri')
                ->updateOrInsert(
                    [
                        'KUNJUNGAN' => $KUNJUNGAN,
                    ],
                    [
                        'ADL'     => (string) $totalSkor,
                        'TANGGAL' => now(),
                        'OLEH'    => auth()->id(),
                        'STATUS'  => 1,
                    ]
                );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Barthel Index berhasil disimpan.',
                'skor'    => $totalSkor,
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // PLUGINS =================================================================

    private function pemfisValue($value)
    {
        if ($value === null) {
            return null;
        }

        $value = trim(strip_tags((string) $value));

        return $value === '' ? null : $value;
    }

    private function pemfisLine($label, $value)
    {
        $value = $this->pemfisValue($value);

        if ($value === null) {
            return null;
        }

        return $label . ': ' . $value;
    }

    private function pemfisJoin($rows)
    {
        return implode("\n", array_values(array_filter(
            $rows,
            fn($row) => $row !== null && trim($row) !== ''
        )));
    }

    // ==========================================================
    // CARA PULANG - MASTER
    // ==========================================================

    public function getMasterCaraPulang()
    {
        $cara_keluar = DB::table('master.referensi')
            ->select(
                'ID',
                'DESKRIPSI'
            )
            ->where('JENIS', 45)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();


        $keadaan_keluar = DB::table('master.referensi')
            ->select(
                'ID',
                'DESKRIPSI'
            )
            ->where('JENIS', 46)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();


        return response()->json([
            'data' => [
                'cara_keluar'   => $cara_keluar,
                'keadaan_keluar' => $keadaan_keluar,
            ]
        ]);
    }

}

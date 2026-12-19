<?php

namespace App\Http\Controllers\EMR;

use App\Http\Controllers\Controller;
use App\Helpers\UserRoleHelper;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Response;
use Illuminate\Http\Request;
use App\Models\simrspku_klaim\klaim_verifikasi;
use App\Models\simrspku_klaim\klaim_file;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use PHPJasper\PHPJasper;
use Carbon\Carbon;
use Auth, Storage;

//////////////////////////////////////////////////////////////////////////////////////////
// CONTROLLER FORM
//////////////////////////////////////////////////////////////////////////////////////////
use App\Http\Controllers\EMR\Form\GawatDarurat\PengkajianGawatDaruratController;

use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanDewasaController;
use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanAnakController;
use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanNeonatusController;
use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanJiwaController;
use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanGeriatriController;
use App\Http\Controllers\EMR\Form\RawatJalan\PengkajianRawatJalanObsgynController;

use App\Http\Controllers\EMR\Form\RawatInap\PengkajianRawatInapDewasaController;
use App\Http\Controllers\EMR\Form\RawatInap\PengkajianRawatInapAnakController;
use App\Http\Controllers\EMR\Form\RawatInap\PengkajianRawatInapNeonatusController;
use App\Http\Controllers\EMR\Form\RawatInap\PengkajianRawatInapObsgynController;

use App\Http\Controllers\EMR\Form\BedahAnestesi\PengkajianPraBedahController;
use App\Http\Controllers\EMR\Form\BedahAnestesi\PengkajianPraAnestesiInduksiController;
use App\Http\Controllers\EMR\Form\BedahAnestesi\PengkajianLaporanAnestesiController;

use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususRemajaController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususTerminalController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususNyeriKronikController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususSistemImunTergangguController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususKecanduanObatAlkoholController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususKorbanKekerasanController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususPenyakitMenularController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianKhususLanjutanController;
use App\Http\Controllers\EMR\Form\Khusus\PengkajianRisikoPasienController;

use App\Http\Controllers\EMR\Form\Lain\LembarTransferPasienInternalController;
use App\Http\Controllers\EMR\Form\Lain\DischargePlanningController;

use App\Support\FinalisasiMap;

//////////////////////////////////////////////////////////////////////////////////////////
class EMRController extends Controller
{
    // INDEX
    function index() // SIRMED v.1
    {
        $yearMonth = Carbon::now()->isoFormat('YYYY-MM');

        $tte_pegawai = DB::table('simrspku_klaim.tanda_tangan_pegawai')->where('nip',Auth::user()->NIP)->whereNull('deleted_at')->exists();

        $data = [
            'yearMonth' => $yearMonth,
            // 'dr' => $dr,
            'tte_pegawai' => $tte_pegawai,
        ];

        return view('pages.emr.index')->with('list', $data);
    }

    function detail($KUNJUNGAN)
    {
        $show = DB::table('pendaftaran.kunjungan AS pk')
                ->select(
                    'pk.*',
                    'pp.NORM','pp.TANGGAL AS TGLDAFTAR',
                    'kjs.noSEP AS NOSEP','kjs.tglSEP AS TGLSEP',
                    'kjs.noKartu AS NOBPJS',
                    'ru.ID AS IDRUANGAN',
                    'ru.DESKRIPSI AS NAMARUANGAN',
                    'kips.NOMOR AS NIKPASIEN',
                    'ps.NAMA AS NAMALENGKAPPASIEN',
                    'ps.PANGGILAN AS PANGGILANPASIEN',
                    'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',
                    'kps.NOMOR AS NOHPPASIEN',
                    'kgs.NAMA AS KELUARGAPASIEN',
                    DB::raw("
                        IF(
                            ps.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                ps.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JKPASIEN
                    "),
                    DB::raw("
                        IF(
                            kgs.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                kgs.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JKKELUARGAPASIEN
                    "),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.referensi AS refkgs
                        WHERE refkgs.ID = kgs.SHDK
                        AND refkgs.JENIS = 7
                    ) AS STKELUARGAPASIEN"),
                    DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                    DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                    DB::raw('master.getCariUmur(pp.TANGGAL,ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.wilayah AS wil
                        WHERE wil.ID = ps.TEMPAT_LAHIR
                    ) AS TLPASIEN"),
                )
                ->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
                ->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR')
                ->leftJoin('bpjs.kunjungan AS kjs','kjs.noSEP','=','pj.NOMOR')
                ->leftJoin('master.pasien AS ps','ps.NORM','=','pp.NORM')
                ->leftJoin('master.kontak_pasien AS kps','ps.NORM','=','kps.NORM')
                ->leftJoin('master.keluarga_pasien AS kgs','ps.NORM','=','kgs.NORM')
                ->leftJoin('master.kartu_identitas_pasien AS kips','ps.NORM','=','kips.NORM')
                ->leftJoin('master.ruangan AS ru','ru.ID','=','pk.RUANGAN')
                ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
                ->where('pk.NOMOR',$KUNJUNGAN)
                ->first();

        if ($show) {
            // $riwayat = DB::table('pendaftaran.kunjungan AS pk')
            //         ->select(
            //             'pk.NOMOR AS NOKUNJUNGAN','pp.TANGGAL AS TGLDAFTAR',
            //             'pp.STATUS AS STATUSDAFTAR','pk.STATUS AS STATUSKUNJUNGAN',
            //             'kjs.noSEP AS NOSEP','kjs.tglSEP AS TGLSEP',
            //             'ru.DESKRIPSI AS NAMARUANGAN',
            //             DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
            //         )
            //         ->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
            //         ->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR')
            //         ->leftJoin('bpjs.kunjungan AS kjs','kjs.noSEP','=','pj.NOMOR')
            //         ->leftJoin('master.ruangan AS ru','ru.ID','=','pk.RUANGAN')
            //         ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
            //         ->where(function ($q) {
            //             $q->where('pk.RUANGAN', 'LIKE', '1020101%')
            //             ->orWhere('pk.RUANGAN', 'LIKE', '1020201%')
            //             ->orWhere('pk.RUANGAN', 'LIKE', '1020301%')
            //             ->orWhere('pk.RUANGAN', 'LIKE', '1020702%');
            //         })
            //         ->where('pp.NORM',$show->NORM)
            //         ->where('pp.STATUS', '!=', 0)
            //         ->orderBy('pp.TANGGAL','DESC')
            //         ->get();

            $tte_pegawai = DB::table('simrspku_klaim.tanda_tangan_pegawai')->where('nip',Auth::user()->NIP)->whereNull('deleted_at')->exists();

            $data = [
                'show' => $show,
                // 'riwayat' => $riwayat,
                'KUNJUNGAN' => $KUNJUNGAN,
                'tte_pegawai' => $tte_pegawai,
            ];

            return view('pages.emr.detail')->with('list', $data);
        } else {
            return redirect()->back()->withErrors('Kunjungan '.$KUNJUNGAN.' Tidak Ditemukan');
        }
    }

    public function indexV2() // SIRMED v2
    {
        // if (UserRoleHelper::hasJenisRole(1)) {
        //     // Dokter
        // }
        // if (UserRoleHelper::hasMultipleJenisRole([1, 2])) {
        //     // Dokter atau Perawat
        // }

        $yearMonth = Carbon::now()->isoFormat('YYYY-MM');

        $user = Auth::user();

        $tte_pegawai = DB::table('simrspku_klaim.tanda_tangan_pegawai')
            ->where('nip', $user->NIP)
            ->whereNull('deleted_at')
            ->exists();

        // Daftar kategori dan prefix ruangan
        $kategoriRuangan = [
            1 => ['10201', '10207'],
            2 => ['10202', '102010101'],
            3 => ['10203'],
            4 => ['10208'],
        ];

        // Admin mendapatkan seluruh pilihan
        if ($user->hasRole('admin')) {
            $jenisPerawatan = [
                1 => 'Rawat Jalan',
                2 => 'Rawat Darurat',
                3 => 'Rawat Inap & Intensif',
                4 => 'Operatif (OK)',
                5 => 'Semua Perawatan',
            ];
        } else {
            // Ambil seluruh akses ruangan aktif milik pengguna
            $aksesRuangan = DB::table('aplikasi.pengguna_akses_ruangan')
                ->where('PENGGUNA', $user->ID)
                ->where('STATUS', 1)
                ->pluck('RUANGAN')
                ->map(fn ($ruangan) => (string) $ruangan)
                ->unique()
                ->values()
                ->all();

            $punyaAksesKategori = [];

            foreach ($kategoriRuangan as $kategori => $prefixes) {
                $punyaAksesKategori[$kategori] = false;

                foreach ($aksesRuangan as $ruangan) {
                    foreach ($prefixes as $prefix) {
                        // Kode Poli Umum ini masuk Rawat Darurat,
                        // jadi jangan dihitung sebagai Rawat Jalan.
                        if ($kategori === 1 && $ruangan === '102010101') {
                            continue;
                        }
                        // Akses ke ruangan induk maupun turunannya
                        if (
                            str_starts_with($ruangan, $prefix) ||
                            str_starts_with($prefix, $ruangan)
                        ) {
                            $punyaAksesKategori[$kategori] = true;
                            break 2;
                        }
                    }
                }
            }

            $jenisPerawatan = [];

            // Opsi 1–4 hanya muncul jika pengguna memiliki akses
            $namaKategori = [
                1 => 'Rawat Jalan',
                2 => 'Rawat Darurat',
                3 => 'Rawat Inap & Intensif',
                4 => 'Operatif (OK)',
            ];

            foreach ($namaKategori as $kategori => $nama) {
                if ($punyaAksesKategori[$kategori]) {
                    $jenisPerawatan[$kategori] = $nama;
                }
            }

            // Opsi 5 muncul jika:
            // 1. Pengguna memiliki akses ke ruangan induk 102; atau
            // 2. Pengguna memiliki akses ke seluruh kategori 1–4.
            $aksesRuanganInduk = in_array('102', $aksesRuangan, true);

            // $aksesSemuaKategori = !in_array(false, $punyaAksesKategori, true);

            // if ($aksesRuanganInduk || $aksesSemuaKategori) {
            //     $jenisPerawatan[5] = 'Semua Perawatan';
            // }
            $jumlahKategoriDiakses = count(
                array_filter($punyaAksesKategori)
            );

            if ($aksesRuanganInduk || $jumlahKategoriDiakses >= 2) {
                $jenisPerawatan[5] = 'Semua Perawatan';
            }

            // Urutkan berdasarkan value opsi
            ksort($jenisPerawatan);
        }

        $data = [
            'yearMonth' => $yearMonth,
            'tte_pegawai' => $tte_pegawai,
            'jenisPerawatan' => $jenisPerawatan,
        ];

        return view('pages.v2.medicalrecord.index')->with('list', $data);
    }

    function detailV2($KUNJUNGAN)
    {
        $show = DB::table('pendaftaran.kunjungan AS pk')
                ->select(
                    'pk.*',
                    'pp.NORM',
                    'pp.TANGGAL AS TGLDAFTAR',
                    'kjs.noSEP AS NOSEP',
                    'kjs.tglSEP AS TGLSEP',
                    'npj.DESKRIPSI AS NAMAASURANSI',
                    'pj.JENIS AS IDASURANSI',
                    'npj.REF_ID AS REFIDASURANSI',
                    'pj.NOMOR AS NOASURANSI',
                    'kjs.noKartu AS NOBPJS',
                    'pjs.prolanisPRB AS PRBPASIEN',
                    'pjs.ketStatusPeserta AS STATUSBPJS',
                    'ru.ID AS IDRUANGAN',
                    'ru.DESKRIPSI AS NAMARUANGAN',
                    'rk.KAMAR AS NAMAKAMAR',
                    'rkt.TEMPAT_TIDUR AS NAMATT',
                    'kips.NOMOR AS NIKPASIEN',
                    'ps.NAMA AS NAMALENGKAPPASIEN',
                    'ps.PANGGILAN AS PANGGILANPASIEN',
                    'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',
                    'kps.NOMOR AS NOHPPASIEN',
                    'kgs.NAMA AS KELUARGAPASIEN',
                    DB::raw("
                        CASE
                            WHEN ps.JENIS_KELAMIN = 1 THEN 'LAKI-LAKI'
                            WHEN ps.JENIS_KELAMIN = 2 THEN 'PEREMPUAN'
                            ELSE 'TIDAK DIKETAHUI'
                        END AS JKPASIEN
                    "),
                    DB::raw("
                        CASE
                            WHEN kgs.JENIS_KELAMIN = 1 THEN 'LAKI-LAKI'
                            WHEN kgs.JENIS_KELAMIN = 2 THEN 'PEREMPUAN'
                            ELSE 'TIDAK DIKETAHUI'
                        END AS JKKELUARGAPASIEN
                    "),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.referensi AS refkgs
                        WHERE refkgs.ID = kgs.SHDK
                        AND refkgs.JENIS = 7
                    ) AS STKELUARGAPASIEN"),
                    DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                    DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                    DB::raw('master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.wilayah AS wil
                        WHERE wil.ID = ps.TEMPAT_LAHIR
                    ) AS TLPASIEN")
                )
                ->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
                ->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR')
                ->leftJoin('master.referensi as npj', function ($join) {
                    $join->on('npj.ID', '=', 'pj.JENIS')
                        ->where('npj.JENIS', 10);
                })
                ->leftJoin('bpjs.kunjungan AS kjs','kjs.noSEP','=','pj.NOMOR')
                ->leftJoin('bpjs.peserta AS pjs', function($join){
                    $join->on('pjs.noKartu','=','kjs.noKartu');
                })
                ->leftJoin('master.pasien AS ps','ps.NORM','=','pp.NORM')
                ->leftJoin('master.kontak_pasien AS kps','ps.NORM','=','kps.NORM')
                ->leftJoin('master.keluarga_pasien AS kgs','ps.NORM','=','kgs.NORM')
                ->leftJoin('master.kartu_identitas_pasien AS kips','ps.NORM','=','kips.NORM')
                ->leftJoin('master.ruangan AS ru','ru.ID','=','pk.RUANGAN')
                ->leftJoin('master.ruang_kamar_tidur AS rkt', function ($join) {
                    $join->on('rkt.ID', '=', 'pk.RUANG_KAMAR_TIDUR')
                            ->whereIn('rkt.STATUS', [1,2,3]);
                })
                ->leftJoin('master.ruang_kamar AS rk', function ($join) {
                    $join->on('rk.ID', '=', 'rkt.RUANG_KAMAR')
                            ->where('rk.STATUS', 1);
                })
                ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
                ->where('pk.NOMOR',$KUNJUNGAN)
                ->first();

        if (!$show) {
            return redirect()
                ->back()
                ->withErrors('Kunjungan ' . $KUNJUNGAN . ' Tidak Ditemukan');
        }

        /*
        |--------------------------------------------------------------------------
        | RIWAYAT ALERGI
        |--------------------------------------------------------------------------
        */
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
            ->where('pp.NORM', $show->NORM)
            ->where('ra.STATUS', 1)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | TANDA TANGAN ELEKTRONIK PEGAWAI
        |--------------------------------------------------------------------------
        */

        $tte_pegawai = DB::table('simrspku_klaim.tanda_tangan_pegawai')
            ->where('nip', Auth::user()->NIP)
            ->whereNull('deleted_at')
            ->exists();

        $countCppt = DB::table('medicalrecord.cppt as cp')
            ->join('pendaftaran.kunjungan as pk', 'cp.KUNJUNGAN', '=', 'pk.NOMOR')
            ->where('cp.STATUS', '!=', 0)
            ->where('pk.NOPEN', $show->NOPEN)
            ->where('cp.KUNJUNGAN', $KUNJUNGAN)
            ->count();

        /*
        |--------------------------------------------------------------------------
        | FILTER FORM PENGKAJIAN
        |--------------------------------------------------------------------------
        |
        | Hasil akhirnya berupa array:
        |
        | [
        |     'pengkajian-rajal-anak',
        |     'pengkajian-rajal-dewasa',
        | ]
        |
        */

        $formPengkajian = [];


        /*
        |--------------------------------------------------------------------------
        | DATA RUANGAN
        |--------------------------------------------------------------------------
        */

        $idRuangan = (string) ($show->IDRUANGAN ?? '');

        // 5 digit pertama
        // 10201 = Rawat Jalan
        // 10202 = Gawat Darurat
        // 10203 = Rawat Inap
        // 10208 = Bedah & Anestesi
        $kodeRuangan = substr($idRuangan, 0, 5);


        /*
        |--------------------------------------------------------------------------
        | HITUNG UMUR
        |--------------------------------------------------------------------------
        |
        | Kita gunakan:
        | TGLLAHIRPASIEN
        | dibandingkan dengan
        | TGLDAFTAR
        |
        | Karena neonatus membutuhkan ketelitian sampai hari.
        */

        $umurHari = null;
        $umurTahun = null;

        if (
            !empty($show->TGLLAHIRPASIEN) &&
            !empty($show->TGLDAFTAR)
        ) {
            try {

                $tanggalLahir = Carbon::parse($show->TGLLAHIRPASIEN);
                $tanggalKunjungan = Carbon::parse($show->TGLDAFTAR);

                $umurHari = $tanggalLahir->diffInDays($tanggalKunjungan);
                $umurTahun = $tanggalLahir->diffInYears($tanggalKunjungan);

            } catch (\Throwable $e) {

                $umurHari = null;
                $umurTahun = null;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | RAWAT DARURAT
        |--------------------------------------------------------------------------
        |
        | Semua pasien dengan kode 10202 hanya mendapatkan
        | Pengkajian Gawat Darurat.
        */

        if ($kodeRuangan === '10202') {

            $formPengkajian = [
                'pengkajian-gd',
            ];
        }


        /*
        |--------------------------------------------------------------------------
        | RAWAT JALAN
        |--------------------------------------------------------------------------
        |
        | 10201xxxx
        |--------------------------------------------------------------------------
        */

        elseif ($kodeRuangan === '10201') {

            /*
            |--------------------------------------------------------------------------
            | POLI JIWA
            | 102010114
            |--------------------------------------------------------------------------
            */

            if ($idRuangan === '102010114') {

                $formPengkajian = [
                    'pengkajian-rajal-psikiatri',
                ];
            }


            /*
            |--------------------------------------------------------------------------
            | POLI OBSGYN
            | 102010102
            |--------------------------------------------------------------------------
            */

            elseif ($idRuangan === '102010102') {

                $formPengkajian = [
                    'pengkajian-rajal-obsgyn',
                ];
            }


            /*
            |--------------------------------------------------------------------------
            | POLI INTERNA
            | 102010103
            |--------------------------------------------------------------------------
            |
            | < 18       = Anak
            | >= 18 <=65 = Dewasa
            | > 65       = Dewasa + Geriatri
            |--------------------------------------------------------------------------
            */

            elseif ($idRuangan === '102010103') {

                if ($umurTahun !== null && $umurTahun < 18) {

                    $formPengkajian = [
                        'pengkajian-rajal-anak',
                        // 'pengkajian-rajal-neonatus',
                    ];
                }

                elseif ($umurTahun !== null && $umurTahun > 65) {

                    $formPengkajian = [
                        'pengkajian-rajal-dewasa',
                        'pengkajian-rajal-geriatri',
                    ];
                }

                else {

                    $formPengkajian = [
                        'pengkajian-rajal-dewasa',
                    ];
                }
            }


            /*
            |--------------------------------------------------------------------------
            | POLI RAWAT JALAN LAINNYA
            |--------------------------------------------------------------------------
            |
            | < 18 tahun = Anak
            | >= 18 tahun = Dewasa
            |--------------------------------------------------------------------------
            */

            else {

                if ($umurTahun !== null && $umurTahun < 18) {

                    $formPengkajian = [
                        'pengkajian-rajal-anak',
                        'pengkajian-rajal-neonatus',
                    ];
                }

                else {

                    $formPengkajian = [
                        'pengkajian-rajal-dewasa',
                    ];
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | RAWAT INAP
        |--------------------------------------------------------------------------
        |
        | 10203xxxx
        |--------------------------------------------------------------------------
        */

        elseif ($kodeRuangan === '10203') {

            /*
            |--------------------------------------------------------------------------
            | RUANG OBSGYN
            | 102030106
            |--------------------------------------------------------------------------
            */

            if ($idRuangan === '102030106') {

                if ($umurHari !== null && $umurHari > 28) {

                    $formPengkajian = ['pengkajian-ranap-obsgyn'];

                } elseif ($umurHari !== null && $umurHari <= 28) {

                    $formPengkajian = ['pengkajian-ranap-neonatus','pengkajian-ranap-obsgyn'];

                }

            }


            /*
            |--------------------------------------------------------------------------
            | NICU / PICU
            |--------------------------------------------------------------------------
            |
            | NICU = 102030203
            | PICU = 102030204
            |
            | ATAU umur <= 28 hari
            |--------------------------------------------------------------------------
            */

            elseif (
                in_array($idRuangan, [
                    '102030203',
                    '102030204',
                ])
                ||
                (
                    $umurHari !== null &&
                    $umurHari <= 28
                )
            ) {

                $formPengkajian = [
                    'pengkajian-ranap-neonatus',
                ];
            }


            /*
            |--------------------------------------------------------------------------
            | RAWAT INAP ANAK
            |--------------------------------------------------------------------------
            |
            | Umur < 18 tahun
            |--------------------------------------------------------------------------
            */

            elseif (
                $umurTahun !== null &&
                $umurTahun < 18
            ) {

                $formPengkajian = [
                    'pengkajian-ranap-anak',
                ];
            }


            /*
            |--------------------------------------------------------------------------
            | RAWAT INAP DEWASA
            |--------------------------------------------------------------------------
            */

            else {

                $formPengkajian = [
                    'pengkajian-ranap-dewasa',
                ];
            }
        }


        /*
        |--------------------------------------------------------------------------
        | BEDAH & ANESTESI
        |--------------------------------------------------------------------------
        |
        | 10208
        |--------------------------------------------------------------------------
        */

        elseif ($kodeRuangan === '10208') {

            $formPengkajian = [
                'pengkajian-prabedah',
                'pengkajian-praanestesiinduksi',
                'pengkajian-laporananestesi',
            ];
        }


        /*
        |--------------------------------------------------------------------------
        | DATA UNTUK BLADE
        |--------------------------------------------------------------------------
        */

        // dd([
        //     'IDRUANGAN' => $show->IDRUANGAN,
        //     'KODE_RUANGAN' => $kodeRuangan,
        //     'TGLLAHIRPASIEN' => $show->TGLLAHIRPASIEN,
        //     'TGLDAFTAR' => $show->TGLDAFTAR,
        //     'UMUR_HARI' => $umurHari,
        //     'UMUR_TAHUN' => $umurTahun,
        //     'FORM_PENGKAJIAN' => $formPengkajian,
        // ]);

        $data = [
            'show' => $show,
            'readmisi' => $this->potensiReadmisi($KUNJUNGAN),
            'riwayat_alergi' => $riwayat_alergi,

            'KUNJUNGAN' => $KUNJUNGAN,
            'tte_pegawai' => $tte_pegawai,
            'cpptCount' => $countCppt,

            // Form yang diperbolehkan untuk kunjungan ini
            'form_pengkajian' => $formPengkajian,

            // Informasi tambahan apabila diperlukan oleh Blade/JS
            'umur_hari' => $umurHari,
            'umur_tahun' => $umurTahun,
            'kode_ruangan' => $kodeRuangan,
        ];

        return view('pages.v2.medicalrecord.detail.index')->with('list', $data);
    }

    private function potensiReadmisi(string $kunjungan): array
    {
        // Ambil data kunjungan saat ini
        $kunjunganSaatIni = DB::table('pendaftaran.kunjungan as k')
            ->join('pendaftaran.pendaftaran as p', 'p.NOMOR', '=', 'k.NOPEN')
            ->where('k.NOMOR', $kunjungan)
            ->select(
                'k.NOMOR',
                'k.NOPEN',
                'k.MASUK',
                'k.RUANGAN',
                'p.NORM'
            )
            ->first();

        if (!$kunjunganSaatIni) {
            return [
                'potensi_readmisi' => false,
                'keterangan' => 'Data kunjungan tidak ditemukan',
                'tanggal_kunjungan' => null,
                'tanggal_pulang_sebelumnya' => null,
                'selisih_hari' => null,
                'kunjungan_sebelumnya' => null,
            ];
        }

        // Cari kepulangan sebelumnya dari pasien yang sama.
        // Kepulangan Lanjut Rawat Inap bukan kepulangan akhir.
        $pulangSebelumnya = DB::table('layanan.pasien_pulang as pp')
            ->join('pendaftaran.pendaftaran as p', 'p.NOMOR', '=', 'pp.NOPEN')
            ->where('p.NORM', $kunjunganSaatIni->NORM)
            ->where('pp.STATUS', 1)
            ->where('pp.KUNJUNGAN', '!=', $kunjunganSaatIni->NOMOR)
            ->where('pp.TANGGAL', '<=', $kunjunganSaatIni->MASUK)
            ->whereNotIn('pp.CARA', [6, 7, 50])
            ->where('pp.KEADAAN', '!=', 60)
            ->orderByDesc('pp.TANGGAL')
            ->select(
                'pp.ID',
                'pp.KUNJUNGAN',
                'pp.NOPEN',
                'pp.TANGGAL',
                'pp.CARA',
                'pp.KEADAAN'
            )
            ->first();

        if (!$pulangSebelumnya) {
            return [
                'potensi_readmisi' => false,
                'keterangan' => 'Tidak ditemukan kepulangan sebelumnya yang memenuhi kriteria',
                'tanggal_kunjungan' => $kunjunganSaatIni->MASUK,
                'tanggal_pulang_sebelumnya' => null,
                'selisih_hari' => null,
                'kunjungan_sebelumnya' => null,
            ];
        }

        $tanggalKunjungan = Carbon::parse($kunjunganSaatIni->MASUK)->startOfDay();
        $tanggalPulang = Carbon::parse($pulangSebelumnya->TANGGAL)->startOfDay();

        $selisihHari = $tanggalPulang->diffInDays($tanggalKunjungan, false);

        $potensiReadmisi = $selisihHari >= 0 && $selisihHari <= 30;

        return [
            'potensi_readmisi' => $potensiReadmisi,
            'keterangan' => $potensiReadmisi
                ? 'Potensi Readmisi'
                : 'Tidak terindikasi Potensi Readmisi',
            'tanggal_kunjungan' => $kunjunganSaatIni->MASUK,
            'tanggal_pulang_sebelumnya' => $pulangSebelumnya->TANGGAL,
            'selisih_hari' => $selisihHari,
            'kunjungan_sebelumnya' => $pulangSebelumnya->KUNJUNGAN,
        ];
    }

    function showIdentitasPasien($KUNJUNGAN)
    {
        $show = DB::table('pendaftaran.kunjungan AS pk')
                ->select(
                    'pk.*',
                    'pp.NORM','pp.TANGGAL AS TGLDAFTAR',
                    'kjs.noSEP AS NOSEP','kjs.tglSEP AS TGLSEP',
                    'kjs.noKartu AS NOBPJS',
                    'ru.ID AS IDRUANGAN',
                    'ru.DESKRIPSI AS NAMARUANGAN',
                    'kips.NOMOR AS NIKPASIEN',
                    'ps.NAMA AS NAMALENGKAPPASIEN',
                    'ps.PANGGILAN AS PANGGILANPASIEN',
                    'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',
                    'kps.NOMOR AS NOHPPASIEN',
                    'kgs.NAMA AS KELUARGAPASIEN',
                    DB::raw("
                        IF(
                            ps.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                ps.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JKPASIEN
                    "),
                    DB::raw("
                        IF(
                            kgs.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                kgs.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JKKELUARGAPASIEN
                    "),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.referensi AS refkgs
                        WHERE refkgs.ID = kgs.SHDK
                        AND refkgs.JENIS = 7
                    ) AS STKELUARGAPASIEN"),
                    DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                    DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                    DB::raw('master.getCariUmur(pp.TANGGAL,ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.wilayah AS wil
                        WHERE wil.ID = ps.TEMPAT_LAHIR
                    ) AS TLPASIEN"),
                )
                ->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
                ->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR')
                ->leftJoin('bpjs.kunjungan AS kjs','kjs.noSEP','=','pj.NOMOR')
                ->leftJoin('master.pasien AS ps','ps.NORM','=','pp.NORM')
                ->leftJoin('master.kontak_pasien AS kps','ps.NORM','=','kps.NORM')
                ->leftJoin('master.keluarga_pasien AS kgs','ps.NORM','=','kgs.NORM')
                ->leftJoin('master.kartu_identitas_pasien AS kips','ps.NORM','=','kips.NORM')
                ->leftJoin('master.ruangan AS ru','ru.ID','=','pk.RUANGAN')
                ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
                ->where('pk.NOMOR',$KUNJUNGAN)
                ->first();

        return response()->json([
            'success' => true,
            'data' => $show,
        ]);
    }

    public function searchEMRKunjungan(Request $request) // SEARCH EMR SIRMED V2
    {
        $norm = trim($request->norm);

        if ($norm === '') {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $user = auth()->user();

        // Admin dapat mengakses semua ruangan.
        // Sesuaikan 'admin' jika nama role admin di Spatie berbeda.
        $isAdmin = $user->hasRole('admin');

        $data = DB::table('pendaftaran.pendaftaran as pp')
            ->join('pendaftaran.kunjungan as pk', function ($join) {
                $join->on('pk.NOPEN', '=', 'pp.NOMOR')
                    ->where('pk.STATUS', '!=', 0);
            })
            ->leftJoin('master.pasien as ps', 'ps.NORM', '=', 'pp.NORM')
            ->leftJoin('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
            ->leftJoin('pendaftaran.penjamin as pj', 'pj.NOPEN', '=', 'pp.NOMOR')
            ->leftJoin('master.dokter as dr', 'dr.ID', '=', 'pk.DPJP')
            ->leftJoin('master.referensi as ref', function ($join) {
                $join->on('ref.ID', '=', 'pj.JENIS')
                    ->where('ref.STATUS', 1)
                    ->where('ref.JENIS', 10);
            })
            ->where('pp.NORM', $norm)
            ->where('pp.STATUS', '!=', 0)

            // Filter ruangan yang diizinkan untuk pencarian EMR
            ->where(function ($q) {
                $q->where('pk.RUANGAN', 'LIKE', '10201%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10202%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10203%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10207%');
            })

            // Pembatasan akses ruangan untuk non-admin
            ->when(!$isAdmin, function ($query) use ($user) {
                $query->whereExists(function ($subquery) use ($user) {
                    $subquery->select(DB::raw(1))
                        ->from('aplikasi.pengguna_akses_ruangan as par')
                        ->whereColumn('par.RUANGAN', 'pk.RUANGAN')
                        ->where('par.PENGGUNA', $user->ID)
                        ->where('par.STATUS', 1);
                });
            })

            ->select([
                'pp.NORM',
                DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                DB::raw('master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                'pp.NOMOR as NOPENDAFTARAN',
                'pp.TANGGAL as TGLDAFTAR',
                'pk.MASUK as TGLMASUK',
                'pk.KELUAR as TGLKELUAR',
                'pk.NOMOR as NOKUNJUNGAN',
                'pk.MASUK as TGLKUNJUNGAN',
                'ru.DESKRIPSI as NAMARUANGAN',
                'ref.ID AS IDPENJAMIN',
                'ref.DESKRIPSI AS NAMAPENJAMIN',
                DB::raw("
                    master.getNamaLengkapPegawai(
                        CASE
                            WHEN dr.NIP IS NULL OR dr.NIP = 0 OR dr.NIP = ''
                            THEN pj.DPJP_LAYANAN
                            ELSE dr.NIP
                        END
                    ) AS NAMADOKTER
                "),
                'pp.STATUS as STATUSDAFTAR',
                'pk.STATUS as STATUSKUNJUNGAN',
            ])
            ->orderByDesc('pk.MASUK')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }


    public function searchByKeyword(Request $request) // SEARCH EMR SIRMED V3
    {
        $keyword = trim((string) $request->input('keyword', ''));

        // Minimal 3 karakter untuk mengurangi query yang terlalu berat
        if (mb_strlen($keyword) < 3) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $user = auth()->user();
        $isAdmin = $user->hasRole('admin');

        // Deteksi apakah keyword berupa angka
        $isNumeric = preg_match('/^\d+$/', $keyword);

        // Escape karakter khusus LIKE
        $escapedKeyword = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $keyword
        );

        // Pencarian nomor: prefix
        $searchKeyword = $escapedKeyword . '%';

        // Pencarian nama: contains
        $searchNameKeyword = '%' . $escapedKeyword . '%';

        $data = DB::table('pendaftaran.pendaftaran as pp')
            ->join('pendaftaran.kunjungan as pk', function ($join) {
                $join->on('pk.NOPEN', '=', 'pp.NOMOR')
                    ->where('pk.STATUS', '!=', 0);
            })
            ->leftJoin('master.pasien as ps', 'ps.NORM', '=', 'pp.NORM')
            ->leftJoin('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
            ->leftJoin('master.ruang_kamar_tidur AS rkt', function ($join) {
                $join->on('rkt.ID', '=', 'pk.RUANG_KAMAR_TIDUR')
                        ->whereIn('rkt.STATUS', [1,2,3]);
            })
            ->leftJoin('master.ruang_kamar AS rk', function ($join) {
                $join->on('rk.ID', '=', 'rkt.RUANG_KAMAR')
                        ->where('rk.STATUS', 1);
            })
            ->leftJoin('pendaftaran.penjamin as pj', 'pj.NOPEN', '=', 'pp.NOMOR')
            ->leftJoin('master.dokter as dr', 'dr.ID', '=', 'pk.DPJP')
            ->leftJoin('master.referensi as ref', function ($join) {
                $join->on('ref.ID', '=', 'pj.JENIS')
                    ->where('ref.STATUS', 1)
                    ->where('ref.JENIS', 10);
            })

            // =============================================
            // PENCARIAN
            // RM / NOMOR KUNJUNGAN / NOMOR ASURANSI / NAMA
            // =============================================
            ->where(function ($q) use ($searchKeyword, $searchNameKeyword) {

                // Nomor Rekam Medis
                $q->where('pp.NORM', 'LIKE', $searchKeyword)

                    // Nomor Pendaftaran
                    ->orWhere('pk.NOPEN', 'LIKE', $searchKeyword)

                    // Nomor Kunjungan
                    ->orWhere('pk.NOMOR', 'LIKE', $searchKeyword)

                    // Nomor Asuransi (BPJS / lainnya, alphanumeric)
                    ->orWhere('pj.NOMOR', 'LIKE', $searchKeyword)

                    // Nama Pasien
                    ->orWhereRaw(
                        'master.getNamaLengkap(ps.NORM) LIKE ?',
                        [$searchNameKeyword]
                    );

            })

            // Status pendaftaran
            ->where('pp.STATUS', '!=', 0)

            // Filter ruangan yang diperbolehkan
            ->where(function ($q) {
                $q->where('pk.RUANGAN', 'LIKE', '10201%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10202%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10203%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '10207%');
            })

            // Hak akses ruangan untuk non-admin
            ->when(!$isAdmin, function ($query) use ($user) {
                $query->whereExists(function ($subquery) use ($user) {
                    $subquery->select(DB::raw(1))
                        ->from('aplikasi.pengguna_akses_ruangan as par')
                        ->whereColumn('par.RUANGAN', 'pk.RUANGAN')
                        ->where('par.PENGGUNA', $user->ID)
                        ->where('par.STATUS', 1);
                });
            })

            // Data yang dikembalikan
            ->select([
                'pp.NORM',

                DB::raw(
                    'master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'
                ),

                DB::raw(
                    'master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'
                ),

                DB::raw(
                    'master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) AS UMURPASIEN'
                ),

                'pp.NOMOR as NOPENDAFTARAN',
                'pp.TANGGAL as TGLDAFTAR',

                'pk.MASUK as TGLMASUK',
                'pk.KELUAR as TGLKELUAR',
                'pk.NOMOR as NOKUNJUNGAN',
                'pk.MASUK as TGLKUNJUNGAN',
                'pk.RUANGAN as RUANGAN',

                'ru.JENIS_KUNJUNGAN as JENISKUNJUNGAN',
                DB::raw("
                    CASE
                        WHEN
                            NULLIF(TRIM(rk.KAMAR), '') IS NOT NULL
                            AND NULLIF(TRIM(rkt.TEMPAT_TIDUR), '') IS NOT NULL
                        THEN CONCAT(
                            ru.DESKRIPSI,
                            ' - ',
                            rk.KAMAR,
                            ' - ',
                            rkt.TEMPAT_TIDUR
                        )
                        ELSE ru.DESKRIPSI
                    END AS NAMARUANGAN
                "),
                'rk.KAMAR AS NAMAKAMAR',
                'rkt.TEMPAT_TIDUR AS NAMATT',

                'pj.NOMOR as NOMORASURANSI',

                'ref.ID AS IDPENJAMIN',
                'ref.DESKRIPSI AS NAMAPENJAMIN',

                DB::raw("
                    master.getNamaLengkapPegawai(
                        CASE
                            WHEN dr.NIP IS NULL
                                OR dr.NIP = 0
                                OR dr.NIP = ''
                            THEN pj.DPJP_LAYANAN
                            ELSE dr.NIP
                        END
                    ) AS NAMADOKTER
                "),

                'pp.STATUS as STATUSDAFTAR',
                'pk.STATUS as STATUSKUNJUNGAN',
            ])

            // Kunjungan terbaru
            ->orderByDesc('pk.MASUK')

            // Batasi hasil
            ->limit(50)

            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    // API
    function getRiwayatKunjungan($NORM)
    {
        // $prefix = '';
        // if ($id == 1) {
        //     $prefix = ['1020101%', '1020702%'];
        // } elseif ($id == 2) {
        //     $prefix = ['1020201%'];
        // } elseif ($id == 3) {
        //     $prefix = ['1020301%'];
        // } else {
        //     return response()->json('Tidak ada Ruangan yang sesuai!', 404);
        // }

        $riwayat = DB::table('pendaftaran.kunjungan AS pk')
            ->select(
                DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                DB::raw('master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                DB::raw("
                    master.getNamaLengkapPegawai(
                        CASE
                            WHEN dr.NIP IS NULL OR dr.NIP = 0 OR dr.NIP = ''
                            THEN pj.DPJP_LAYANAN
                            ELSE dr.NIP
                        END
                    ) AS NAMADOKTER
                "),

                'pk.NOMOR AS NOKUNJUNGAN',
                'pk.RUANGAN AS RUANGAN',
                'pp.TANGGAL AS TGLDAFTAR',
                'pk.MASUK AS TGLMASUK',
                'pk.KELUAR AS TGLKELUAR',

                'kjs.noSEP AS NOSEP',
                'kjs.tglSEP AS TGLSEP',
                'npj.DESKRIPSI AS NAMAASURANSI',
                'pj.JENIS AS IDASURANSI',
                'npj.REF_ID AS REFIDASURANSI',
                'pj.NOMOR AS NOASURANSI',

                'ru.ID AS IDRUANGAN',
                'ru.JENIS_KUNJUNGAN AS JENISKUNJUNGAN',
                'ru.DESKRIPSI AS NAMARUANGAN',
                'rk.KAMAR AS NAMAKAMAR',
                'rkt.TEMPAT_TIDUR AS NAMATT',
                'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',

                'pp.STATUS AS STATUSDAFTAR',
                'pk.STATUS AS STATUSKUNJUNGAN',
            )
            ->leftJoin('pendaftaran.pendaftaran AS pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->leftJoin('pendaftaran.penjamin AS pj', 'pj.NOPEN', '=', 'pp.NOMOR')
            ->leftJoin('master.referensi as npj', function ($join) {
                $join->on('npj.ID', '=', 'pj.JENIS')
                    ->where('npj.JENIS', 10);
            })
            ->leftJoin(
                'bpjs.kunjungan AS kjs',
                'kjs.noSEP',
                '=',
                'pj.NOMOR'
            )
            ->leftJoin('bpjs.peserta AS pjs', function ($join) {
                $join->on('pjs.noKartu', '=', 'kjs.noKartu');
            })
            ->leftJoin(
                'master.pasien AS ps',
                'ps.NORM',
                '=',
                'pp.NORM'
            )
            ->leftJoin(
                'master.kontak_pasien AS kps',
                'ps.NORM',
                '=',
                'kps.NORM'
            )
            ->leftJoin(
                'master.keluarga_pasien AS kgs',
                'ps.NORM',
                '=',
                'kgs.NORM'
            )
            ->leftJoin(
                'master.kartu_identitas_pasien AS kips',
                'ps.NORM',
                '=',
                'kips.NORM'
            )
            ->leftJoin('master.ruangan AS ru', 'ru.ID', '=', 'pk.RUANGAN')
            ->leftJoin('master.ruang_kamar_tidur AS rkt', function ($join) {
                $join->on('rkt.ID', '=', 'pk.RUANG_KAMAR_TIDUR')
                        ->whereIn('rkt.STATUS', [1,2,3]);
            })
            ->leftJoin('master.ruang_kamar AS rk', function ($join) {
                $join->on('rk.ID', '=', 'rkt.RUANG_KAMAR')
                        ->where('rk.STATUS', 1);
            })
            ->leftJoin('master.dokter AS dr', 'dr.ID', '=', 'pk.DPJP')
            ->where(function ($q) {
                $q->where('pk.RUANGAN', 'LIKE', '1020101%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '1020201%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '1020301%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '1020302%')
                    ->orWhere('pk.RUANGAN', 'LIKE', '1020702%');
            })
            ->where('pp.NORM', $NORM)
            ->where('pp.STATUS', '!=', 0)
            ->orderBy('pk.MASUK', 'DESC')
            ->distinct()
            ->get();

        // Modifikasi NAMARUANGAN untuk seluruh data riwayat
        foreach ($riwayat as $show) {
            if (!empty($show->NAMAKAMAR) || !empty($show->NAMATT)) {
                $show->NAMARUANGAN = trim(
                    $show->NAMARUANGAN . ' - ' .
                    $show->NAMAKAMAR . ' ' .
                    $show->NAMATT
                );
            }
        }

        return response()->json([
            'show' => $riwayat,
        ], 200);
    }

    function ruangan($id)
    {
        $prefix = '';
        if ($id == 1) {
            $prefix = ['1020101%', '1020702%'];
        } elseif ($id == 2) {
            $prefix = ['1020201%'];
        } elseif ($id == 3) {
            $prefix = ['1020301%', '1020302%'];
        } elseif ($id == 4) {
            $prefix = ['1020801%'];
        } else {
            return response()->json('Tidak ada Ruangan yang sesuai!', 404);
        }

        $ruangan = DB::table('master.ruangan AS ru')
                ->where('ru.JENIS',5)
                ->where('ru.STATUS',1)
                ->where(function ($q) use ($prefix) {
                    foreach ($prefix as $p) {
                        $q->orWhere('ru.ID', 'LIKE', $p);
                    }
                })
                ->orderBy('ru.ID','ASC')
                ->get();

        return response()->json($ruangan, 200);
    }

    function penjamin()
    {
        $show = DB::table('master.referensi')
                ->where('JENIS',10)
                ->where('STATUS',1)
                ->orderBy('ID','ASC')
                ->get();

        if (!$show) {
            return response()->json('Tidak ada Penjamin yang tersedia!', 404);
        }
        return response()->json($show, 200);
    }

    function dpjp($ruangan)
    {
        $show = DB::table('master.dokter_ruangan AS dru')
                ->join('master.dokter as dr', function($join) {
                    $join->on('dr.ID','=','dru.DOKTER')
                        ->where('dr.STATUS', 1);
                })
                ->join('master.pegawai AS pg', function($join) {
                    $join->on('pg.NIP','=','dr.NIP')
                        ->where('pg.STATUS', 1);
                })
                ->join('master.referensi AS ref', function($join) {
                    $join->on('ref.ID','=','pg.SMF')
                        ->where('ref.JENIS', '26');
                })
                ->select(
                    'dr.ID',
                    'dr.NIP',
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                    DB::raw('MIN(dru.RUANGAN) AS RUANGAN'),
                    'ref.DESKRIPSI'
                )
                ->when($ruangan != 5, function ($query) use ($ruangan) {
                    $query->where('dru.RUANGAN', $ruangan);
                })
                ->where('dru.STATUS',1)
                ->orderBy('ref.DESKRIPSI','ASC')
                ->groupBy('dr.ID','dr.NIP','ref.DESKRIPSI')
                ->get();

        if ($show->isEmpty()) {
            return response()->json('Tidak ada DPJP yang sesuai pada Ruangan Tersebut!', 404);
        }

        $user = Auth::user()->NIP;

        $data = [
            'show' => $show,
            'user' => $user,
        ];

        return response()->json($data, 200);
    }

    function table(Request $request)
    {
        $user = auth()->user();

        // INIT
        $tgls   = $request->tgls;
        $tgle   = $request->tgle;
        $dpjp   = $request->dpjp;
        $ruang   = $request->ruang;
        $status = (int) $request->status;
        $rawat = (int) $request->rawat;
        $penjamin = (int) $request->penjamin;
        // $penjamin = 1;

        // print_r($request->all());
        // die();

        $time = Carbon::now()->isoFormat('YYYY-MM-DD HH:mm:ss');

        // MAIN QUERY
        $show = DB::table('pendaftaran.kunjungan AS pk')
                ->select(
                    'pk.*',
                    'pp.NORM','pp.TANGGAL AS TGLDAFTAR',
                    'ar.POS AS POS_ANTRIAN',
                    'ar.NOMOR AS NOMOR_ANTRIAN',
                    'ar.JENIS AS JENIS_ANTRIAN',
                    'ru.ID AS IDRUANGAN',
                    'ru.JENIS_KUNJUNGAN AS JENISKUNJUNGAN',
                    'ru.DESKRIPSI AS NAMARUANGAN',
                    'rk.KAMAR AS NAMAKAMAR',
                    'rkt.TEMPAT_TIDUR AS NAMATT',
                    'pj.NOMOR AS NOMORPENJAMIN',
                    'pj.JENIS AS JENISPENJAMIN',
                    'ref.REF_ID AS REFJENISPENJAMIN',
                    'ref.DESKRIPSI AS NAMAPENJAMIN',
                    'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',
                    DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                    DB::raw('master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                );
                if (in_array($penjamin,[0,2])) {
                    $show->addSelect(
                        DB::raw('kjs.noSEP AS NOSEP'),
                        DB::raw('kjs.tglSEP AS TGLSEP')
                    );
                } else {
                    $show->addSelect(
                        DB::raw('"" AS NOSEP'),
                        DB::raw('NULL AS TGLSEP')
                    );
                }
        $show = $show->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
                ->when($penjamin != 0, function ($query) use ($penjamin) {
                    $query->join('pendaftaran.penjamin AS pj', function($join) use ($penjamin) {
                        $join->on('pj.NOPEN','=','pp.NOMOR')
                            ->where('pj.JENIS', $penjamin);
                    });
                }, function ($query) {
                    $query->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR');
                })
                ->leftJoin('pendaftaran.antrian_ruangan AS ar', function($join){
                    $join->on('ar.REF','=','pp.NOMOR')
                        ->where('ar.NOMOR', '!=', 0)
                        ->where('ar.STATUS', '!=', 0)
                        ->where('ar.POS', '!=', '')
                        ->where('ar.JENIS', 1); // RAWAT JALAN
                })
                ->join('master.referensi AS ref', function($join){
                    $join->on('ref.ID','=','pj.JENIS')
                        ->where('ref.STATUS', 1)
                        ->where('ref.JENIS', 10);
                })
                ->leftJoin('pembayaran.tagihan_pendaftaran AS tp','tp.PENDAFTARAN','=','pk.NOPEN')
                ->leftJoin('bpjs.kunjungan AS kjs', function($join){
                    $join->on('kjs.noSEP','=','pj.NOMOR')
                        ->where('kjs.STATUS', 1)
                        ->where('kjs.noSEP','!=',''); // di table bpjs.kunjungan ada kolom noSEP yg kosong / ''
                })
                ->leftJoin('master.pasien AS ps','ps.NORM','=','pp.NORM')
                ->leftJoin('aplikasi.pengguna','aplikasi.pengguna.ID','=','pk.DITERIMA_OLEH')
                ->join('master.ruangan AS ru', function($join){
                    $join->on('ru.ID','=','pk.RUANGAN')
                        ->where('ru.STATUS', 1);
                })
                ->leftJoin('master.ruang_kamar_tidur AS rkt', function ($join) {
                    $join->on('rkt.ID', '=', 'pk.RUANG_KAMAR_TIDUR')
                            ->whereIn('rkt.STATUS', [1,2,3]);
                })
                ->leftJoin('master.ruang_kamar AS rk', function ($join) {
                    $join->on('rk.ID', '=', 'rkt.RUANG_KAMAR')
                            ->where('rk.STATUS', 1);
                })
                ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
                ->where(function ($query) use ($tgls, $tgle, $rawat, $status) {
                    if ($status === 2) {
                        // Kunjungan selesai: masa kunjungan beririsan dengan rentang filter.
                        $query->whereNotNull('pk.KELUAR')
                            ->whereDate('pk.MASUK', '<=', $tgle)
                            ->whereDate('pk.KELUAR', '>=', $tgls);

                    } elseif ($status === 1 && $rawat === 3) {
                        // Filter Rawat Inap: pasien masih dirawat.
                        $query->whereNull('pk.KELUAR')
                            ->whereDate('pk.MASUK', '<=', $tgle)
                        // Jika KELUAR terisi, tampilkan bila masa rawat beririsan
                            ->orWhere(function ($q) use ($tgls, $tgle) {
                                $q->whereNotNull('pk.KELUAR')
                                    ->whereDate('pk.MASUK', '<=', $tgle)
                                    ->whereDate('pk.KELUAR', '>=', $tgls);
                            });

                    } elseif ($status === 1 && $rawat === 5) {
                        // Semua Perawatan: Rawat Inap memakai rentang masa rawat,
                        // jenis perawatan lainnya tetap memakai tanggal MASUK.
                        $query->where(function ($q) use ($tgls, $tgle) {
                            $q->where(function ($inap) use ($tgls, $tgle) {
                                $inap->where('pk.RUANGAN', 'LIKE', '10203%')
                                    ->where(function ($masaRawat) use ($tgls, $tgle) {
                                        $masaRawat->where(function ($aktif) use ($tgle) {
                                            $aktif->whereNull('pk.KELUAR')
                                                ->whereDate('pk.MASUK', '<=', $tgle);
                                        })
                                        ->orWhere(function ($selesai) use ($tgls, $tgle) {
                                            $selesai->whereNotNull('pk.KELUAR')
                                                    ->whereDate('pk.MASUK', '<=', $tgle)
                                                    ->whereDate('pk.KELUAR', '>=', $tgls);
                                        });
                                    });
                            })
                            ->orWhere(function ($lainnya) use ($tgls, $tgle) {
                                $lainnya->where('pk.RUANGAN', 'NOT LIKE', '10203%')
                                        ->whereRaw(
                                            'LEFT(pk.MASUK, 10) BETWEEN ? AND ?',
                                            [$tgls, $tgle]
                                        );
                            });
                        });

                    } else {
                        // Jenis perawatan lainnya tetap memakai tanggal MASUK.
                        $query->whereRaw(
                            'LEFT(pk.MASUK, 10) BETWEEN ? AND ?',
                            [$tgls, $tgle]
                        );
                    }
                })

                // FILTER JENIS PERAWATAN
                ->when(in_array($rawat, [1, 2, 3, 4]), function ($query) use ($rawat) {
                    $prefix = [];
                    switch ($rawat) {
                        case 1:
                            $prefix = ['10201%','10207%'];
                            break;
                        case 2:
                            $prefix = ['10202%'];
                            break;
                        case 3:
                            $prefix = ['10203%'];
                            break;
                        case 4:
                            $prefix = ['10208%'];
                            break;
                    }

                    $query->where(function ($q) use ($prefix) {
                        foreach ($prefix as $p) {
                            $q->orWhere('pk.RUANGAN', 'LIKE', $p);
                        }
                    });
                })
                ->when($rawat == 5, function ($query) {
                    $query->where(function ($q) {
                        $q->where('pk.RUANGAN', 'LIKE', '10201%')
                            ->orWhere('pk.RUANGAN', 'LIKE', '10207%')
                            ->orWhere('pk.RUANGAN', 'LIKE', '10202%')
                            ->orWhere('pk.RUANGAN', 'LIKE', '10203%')
                            ->orWhere('pk.RUANGAN', 'LIKE', '10208%');
                    });
                })

                // FILTER RUANGAN
                ->when($ruang != 5, function ($query) use ($ruang) { // 0=BATAL;1=MASIH DILAYANI;2=SELESAI;5=ALL
                    $query->where('pk.RUANGAN', $ruang);
                            // ->where('pp.STATUS', $status);
                })

                // KHUSUS RAWAT DARURAT (TANPA PERENCANAAN RAWAT INAP)
                ->when($rawat == 2, function ($query) use ($rawat) {
                    $query->where(function ($q) {
                        $q->where('tp.UTAMA', 1)
                            ->where('tp.STATUS', 1);
                            // ->whereNull('pri.KUNJUNGAN');
                    });
                })

                // FILTER STATUS KUNJUNGAN
                ->when($status != 5, function ($query) use ($status) { // 0=BATAL;1=MASIH DILAYANI;2=SELESAI;5=ALL
                    $query->where('pk.STATUS', $status);
                            // ->where('pp.STATUS', $status);
                })
                ->when($dpjp != 0 && $dpjp != 5, function ($query) use ($dpjp) {
                    // Hanya menambahkan where jika $dpjp bukan 0 dan bukan 5
                    $query->where('dr.NIP', $dpjp);
                })
                ->orderBy('pk.MASUK','DESC')
                ->distinct()
                ->get();

        // Modifikasi NAMARUANGAN untuk seluruh data riwayat
        foreach ($show as $item) {
            if (!empty($item->NAMAKAMAR) || !empty($item->NAMATT)) {
                $item->NAMARUANGAN = trim(
                    $item->NAMARUANGAN . ' - ' .
                    $item->NAMAKAMAR . ' ' .
                    $item->NAMATT
                );
            }
        }

        $data = [
            'show' => $show,
            'time' => $time,
        ];

        return response()->json($data, 200);
    }

    public function loadFormPengkajian($form, $kunjungan)
    {
        // print_r($kunjungan);
        // die();
        $controllers = [
            'pengkajian-gd'                             => PengkajianGawatDaruratController::class,

            'pengkajian-rajal-dewasa'                   => PengkajianRawatJalanDewasaController::class,
            'pengkajian-rajal-anak'                     => PengkajianRawatJalanAnakController::class,
            'pengkajian-rajal-neonatus'                 => PengkajianRawatJalanNeonatusController::class,
            'pengkajian-rajal-psikiatri'                => PengkajianRawatJalanJiwaController::class,
            'pengkajian-rajal-geriatri'                 => PengkajianRawatJalanGeriatriController::class,
            'pengkajian-rajal-obsgyn'                   => PengkajianRawatJalanObsgynController::class,

            'pengkajian-ranap-dewasa'                   => PengkajianRawatInapDewasaController::class,
            'pengkajian-ranap-anak'                     => PengkajianRawatInapAnakController::class,
            'pengkajian-ranap-neonatus'                 => PengkajianRawatInapNeonatusController::class,
            'pengkajian-ranap-obsgyn'                   => PengkajianRawatInapObsgynController::class,

            'pengkajian-prabedah'                       => PengkajianPraBedahController::class,
            'pengkajian-praanestesiinduksi'             => PengkajianPraAnestesiInduksiController::class,
            'pengkajian-laporananestesi'                => PengkajianLaporanAnestesiController::class,

            'pengkajian-khusus-remaja'                  => PengkajianKhususRemajaController::class,
            'pengkajian-khusus-terminal'                => PengkajianKhususTerminalController::class,
            'pengkajian-khusus-nyerikronik'             => PengkajianKhususNyeriKronikController::class,
            'pengkajian-khusus-sistemimunterganggu'     => PengkajianKhususSistemImunTergangguController::class,
            'pengkajian-khusus-kecanduanobatalkohol'    => PengkajianKhususKecanduanObatAlkoholController::class,
            'pengkajian-khusus-korbankekerasan'         => PengkajianKhususKorbanKekerasanController::class,
            'pengkajian-khusus-penyakitmenular'         => PengkajianKhususPenyakitMenularController::class,
            'pengkajian-khusus-lanjutan'                => PengkajianKhususLanjutanController::class,
            'pengkajian-khusus-risiko'                  => PengkajianRisikoPasienController::class,

            'form-transfer-pasien'                      => LembarTransferPasienInternalController::class,
            'form-discharge-planning'                   => DischargePlanningController::class,
        ];

        abort_unless(isset($controllers[$form]), 404);

        return app($controllers[$form])->index($kunjungan);
    }

    public function loadSubFormPengkajian(
        Request $request,
        string $kunjungan,
        string $formKey
    ) {
        $forms = [
            // Gawat Darurat
                'gd_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.gawat-darurat.form_dokter',
                ],
                'gd_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.gawat-darurat.form_perawat',
                ],

            // Rawat Jalan
                // Dewasa
                'rjd_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.dewasa.form_dokter',
                ],
                'rjd_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.dewasa.form_perawat',
                ],

                // Anak
                'rja_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.anak.form_dokter',
                ],
                'rja_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.anak.form_perawat',
                ],

                // Anak
                'rjn_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.neonatus.form_dokter',
                ],
                'rjn_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.neonatus.form_perawat',
                ],

                // Geriatri
                'rjg_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.geriatri.form_dokter',
                ],
                'rjg_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.geriatri.form_perawat',
                ],

                // Jiwa
                'rjj_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.jiwa.form_dokter',
                ],
                'rjj_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.jiwa.form_perawat',
                ],

                // Obsgyn
                'rjo_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.obsgyn.form_dokter',
                ],
                'rjo_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-jalan.obsgyn.form_perawat',
                ],

            // Rawat Inap
                // Dewasa
                'rid_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.dewasa.form_dokter',
                ],
                'rid_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.dewasa.form_perawat',
                ],

                // Anak
                'ria_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.anak.form_dokter',
                ],
                'ria_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.anak.form_perawat',
                ],

                // Neonatus
                'rin_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.neonatus.form_dokter',
                ],
                'rin_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.neonatus.form_perawat',
                ],

                // Obsgyn
                'rio_dokter' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.obsgyn.form_dokter',
                ],
                'rio_perawat' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.rawat-inap.obsgyn.form_perawat',
                ],

            // BEDAH & ANESTESI
                // LAPORAN ANESTESI
                'lap_anestesi' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.bedahanestesi.laporananestesi.laporananestesi',
                ],
                'lap_pasca_anestesi' => [
                    'view' => 'pages.v2.medicalrecord.detail.form.pengkajian.bedahanestesi.laporananestesi.laporanpascaanestesi',
                ],

        ];

        abort_unless(
            array_key_exists($formKey, $forms),
            404,
            'Form pengkajian tidak ditemukan.'
        );

        /*
         * Tambahkan query kunjungan/pasien Anda di sini bila partial
         * membutuhkan data lain selain kunjungan.
         */
        $getDataKunjungan = DB::table('pendaftaran.kunjungan AS pk')
                ->select(
                    'pk.*',
                    'pp.NORM','pp.TANGGAL AS TGLDAFTAR',
                    'kjs.noSEP AS NOSEP','kjs.tglSEP AS TGLSEP',
                    'kjs.noKartu AS NOBPJS',
                    'ru.ID AS IDRUANGAN',
                    'ru.JENIS_KUNJUNGAN AS JENISKUNJUNGAN',
                    'ru.DESKRIPSI AS NAMARUANGAN',
                    'kips.NOMOR AS NIKPASIEN',
                    'ps.NAMA AS NAMALENGKAPPASIEN',
                    'ps.PANGGILAN AS PANGGILANPASIEN',
                    'ps.TANGGAL_LAHIR AS TGLLAHIRPASIEN',
                    DB::raw("
                        IF(
                            ps.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                ps.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JKPASIEN
                    "),
                    DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN'),
                    DB::raw('master.getAlamatPasienCustom(ps.NORM) AS ALAMATPASIEN'),
                    DB::raw('master.getNamaLengkapPegawai(dr.NIP) AS NAMADOKTER'),
                    DB::raw('master.getCariUmur(pp.TANGGAL,ps.TANGGAL_LAHIR) AS UMURPASIEN'),
                    DB::raw("(
                        SELECT DESKRIPSI
                        FROM master.wilayah AS wil
                        WHERE wil.ID = ps.TEMPAT_LAHIR
                    ) AS TLPASIEN"),
                )
                ->leftJoin('pendaftaran.pendaftaran AS pp','pp.NOMOR','=','pk.NOPEN')
                ->leftJoin('pendaftaran.penjamin AS pj','pj.NOPEN','=','pp.NOMOR')
                ->leftJoin('bpjs.kunjungan AS kjs','kjs.noSEP','=','pj.NOMOR')
                ->leftJoin('master.pasien AS ps','ps.NORM','=','pp.NORM')
                ->leftJoin('master.kartu_identitas_pasien AS kips','ps.NORM','=','kips.NORM')
                ->leftJoin('master.ruangan AS ru','ru.ID','=','pk.RUANGAN')
                ->leftJoin('master.dokter AS dr','dr.ID','=','pk.DPJP')
                ->where('pk.NOMOR',$kunjungan)
                ->first();

        $list = [
            'kunjungan' => $kunjungan,
            'dataKunjungan' => $getDataKunjungan,
        ];

        if (
            in_array(
                $formKey,
                [
                    'gd_dokter',
                    'gd_perawat',

                    'rjd_dokter',
                    'rjd_perawat',
                    'rja_dokter',
                    'rja_perawat',
                    'rjn_dokter',
                    'rjn_perawat',
                    'rjg_dokter',
                    'rjg_perawat',
                    'rjj_dokter',
                    'rjj_perawat',
                    'rjo_dokter',
                    'rjo_perawat',

                    'rio_dokter',
                    'rio_perawat',
                ],
                true
            )
        ) {
            $list = array_merge(
                $list,
                $this->getDataMaster($kunjungan)
            );
        }

        $identification = $this->formInputIdentification($kunjungan);
        $init = [
            'input_date' => $identification['inputdate'],
        ];

        // Kirim status finalisasi bersama partial. Dengan demikian backdrop
        // dan tombol yang tepat sudah dirender pada paint pertama, tidak
        // perlu menunggu request AJAX kedua setelah form terlihat.
        $initialFinalisasi = null;

        try {
            $initialFinalisasi = $this->getStatusFinalisasi(
                $kunjungan,
                $formKey
            );
        } catch (\InvalidArgumentException $e) {
            // Form tanpa konfigurasi finalisasi tetap dapat dimuat seperti biasa.
        }

        return view(
            $forms[$formKey]['view'],
            compact(
                'init',
                'list',
                'kunjungan',
                'formKey',
                'initialFinalisasi'
            )
        );
    }

    private function getFinalisasiFormSub(string $formKey): array
    {
        return FinalisasiMap::get($formKey);
    }

    private function getStatusFinalisasi(
        string $kunjungan,
        string $formKey
    ): array {
        $mapping = $this->getFinalisasiFormSub($formKey);

        $data = DB::table('simrspku_pengkajian.finalisasi as fin')
            ->leftJoin(
                'aplikasi.pengguna as usr1',
                'usr1.ID',
                '=',
                'fin.USER_CREATED'
            )
            ->leftJoin(
                'aplikasi.pengguna as usr2',
                'usr2.ID',
                '=',
                'fin.USER_UPDATED'
            )
            ->select(
                'fin.*',
                DB::raw(
                    'master.getNamaLengkapPegawai(usr1.NIP) AS NAMAUSER_CREATED'
                ),
                DB::raw(
                    'master.getNamaLengkapPegawai(usr2.NIP) AS NAMAUSER_UPDATED'
                ),
            )
            ->where('fin.KUNJUNGAN', $kunjungan)
            ->where('fin.FORM', $mapping['form'])
            ->where('fin.SUB', $mapping['sub'])
            ->first();

        return [
            'status' => $data ? (int) $data->STATUS : 1,
            'is_final' => $data && (int) $data->STATUS === 2,
            'data' => $data,
        ];
    }

    public function statusFinalisasi(
        Request $request,
        string $kunjungan
    ) {
        $formKeys = collect($request->input('formKeys', []))
            ->filter(fn ($formKey) => is_string($formKey))
            ->unique()
            ->values();

        $result = [];

        foreach ($formKeys as $formKey) {
            try {
                $status = $this->getStatusFinalisasi(
                    $kunjungan,
                    $formKey
                );

                $result[$formKey] = [
                    'status' => $status['status'],
                    'is_final' => $status['is_final'],
                ];
            } catch (\InvalidArgumentException $e) {
                // Abaikan form key yang tidak ada di FinalisasiMap.
            }
        }

        return response()
            ->json([
                'status' => true,
                'data' => $result,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function showCPPT($PKUNJUNGAN, $OLD)
    {
        $getInit = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin('pendaftaran.pendaftaran AS pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->leftJoin('master.pasien AS ps', 'ps.NORM', '=', 'pp.NORM')
            ->select(
                'pk.NOPEN',
                'ps.NORM',
                DB::raw('master.getNamaLengkap(ps.NORM) AS NAMAPASIEN')
            )
            ->where('pk.NOMOR', $PKUNJUNGAN)
            ->first();

        if (!$getInit) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        $PNOPEN = $getInit->NOPEN;

        $show = DB::table('medicalrecord.cppt as cp')
            ->leftJoin('master.referensi as ref', function ($join) {
                $join->on('cp.JENIS', '=', 'ref.ID')
                    ->where('ref.JENIS', '=', 32);
            })
            ->leftJoin('medicalrecord.push_cppt as pcp', function ($join) {
                $join->on('pcp.ID_CPPT', '=', 'cp.ID')
                    ->where('pcp.STATUS', '=', 1);
            })
            ->leftJoin('aplikasi.pengguna as pgol', 'cp.OLEH', '=', 'pgol.ID')
            ->leftJoin('aplikasi.pengguna as pg', 'cp.TENAGA_MEDIS', '=', 'pg.ID')
            ->leftJoin('master.pegawai as p', 'cp.TENAGA_MEDIS', '=', 'p.ID')
            ->leftJoin('master.dokter as d', 'cp.TENAGA_MEDIS', '=', 'd.ID')
            ->leftJoin('master.dokter as dc', 'cp.DOKTER_TBAK_OR_SBAR', '=', 'dc.ID')
            ->leftJoin('master.perawat as pr', 'cp.TENAGA_MEDIS', '=', 'pr.ID')
            ->leftJoin('medicalrecord.verifikasi_cppt as vcp', 'cp.VERIFIKASI', '=', 'vcp.ID')
            ->leftJoin('aplikasi.pengguna as vr', 'vcp.OLEH', '=', 'vr.ID')
            ->leftJoin('pendaftaran.kunjungan as pk', 'cp.KUNJUNGAN', '=', 'pk.NOMOR')
            ->leftJoin('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->where('cp.STATUS', '!=', 0)
            ->when((int) $OLD === 0, function ($query) use ($getInit, $PKUNJUNGAN) {
                // Riwayat CPPT dari kunjungan sebelumnya saja
                $query->where('pp.NORM', $getInit->NORM)
                    ->where('cp.KUNJUNGAN', '!=', $PKUNJUNGAN)
                    ->where('pk.MASUK', '<', function ($subquery) use ($PKUNJUNGAN) {
                        $subquery->select('pk2.MASUK')
                            ->from('pendaftaran.kunjungan as pk2')
                            ->where('pk2.NOMOR', $PKUNJUNGAN)
                            ->limit(1);
                    });
            })
            ->when((int) $OLD === 1, function ($query) use ($PNOPEN, $PKUNJUNGAN) {
                // CPPT hanya pada kunjungan saat ini
                $query->where('pk.NOPEN', $PNOPEN)
                    ->where('cp.KUNJUNGAN', $PKUNJUNGAN);
            })
            ->select([
                'cp.ID',
                'pcp.ID_CPPT AS CPPT_SIRMED',
                DB::raw("
                    CONCAT(
                        DATE_FORMAT(cp.TANGGAL, '%d-%m-%Y'),
                        ' ',
                        TIME(cp.TANGGAL)
                    ) AS TANGGAL
                "),

                DB::raw("'' AS CATATAN"),

                DB::raw("
                    master.getReplaceFont(cp.INSTRUKSI) AS INSTRUKSI
                "),

                DB::raw("
                    IF(
                        ref.REF_ID = '4',
                        master.getNamaLengkapPegawai(d.NIP),
                        ''
                    ) AS DOKTER
                "),

                DB::raw("
                    IF(
                        ref.REF_ID = '6',
                        master.getNamaLengkapPegawai(pr.NIP),
                        IF(
                            ref.REF_ID NOT IN ('6', '4'),
                            master.getNamaLengkapPegawai(p.NIP),
                            ''
                        )
                    ) AS PERAWAT
                "),

                'ref.ID as IDJNSPPA',
                'ref.DESKRIPSI as JNSPPA',

                DB::raw("
                    CONCAT(
                        IF(
                            ref.REF_ID = '4',
                            master.getNamaLengkapPegawai(d.NIP),
                            IF(
                                ref.REF_ID = '6',
                                master.getNamaLengkapPegawai(pr.NIP),
                                IF(
                                    ref.REF_ID NOT IN ('6', '4'),
                                    master.getNamaLengkapPegawai(p.NIP),
                                    ''
                                )
                            )
                        ),
                        ' ',
                        IF(
                            cp.STATUS_SBAR = 1,
                            '( SBAR )',
                            IF(
                                cp.STATUS_TBAK = 1,
                                '( TBAK )',
                                ''
                            )
                        )
                    ) AS PPA
                "),

                DB::raw("
                    CONCAT(
                        DATE_FORMAT(vcp.TANGGAL, '%d-%m-%Y'),
                        ' ',
                        TIME(vcp.TANGGAL)
                    ) AS TGLVERIFIKASI
                "),

                DB::raw("
                    master.getNamaLengkapPegawai(vr.NIP) AS VERIFIKATOR
                "),

                DB::raw("
                    CONCAT(
                        master.getNamaLengkapPegawai(vr.NIP),
                        ' ',
                        DATE_FORMAT(vcp.TANGGAL, '%d-%m-%Y'),
                        ' ',
                        TIME(vcp.TANGGAL)
                    ) AS VERIFIKASI
                "),

                DB::raw("
                    IF(
                        cp.STATUS_SBAR = 1,
                        'SBAR',
                        IF(
                            cp.STATUS_TBAK = 1,
                            'TBAK',
                            ''
                        )
                    ) AS TBAK_SBAR
                "),

                // Field internal untuk membangun CATATAN.
                'cp.SUBYEKTIF as _CPPT_SUBYEKTIF',
                'cp.OBYEKTIF as _CPPT_OBYEKTIF',
                'cp.ASSESMENT as _CPPT_ASSESMENT',
                'cp.PLANNING as _CPPT_PLANNING',
                'cp.TULIS as _CPPT_TULIS',
                'cp.BACA as _CPPT_BACA',
                'cp.KONFIRMASI as _CPPT_KONFIRMASI',
                'cp.STATUS_SBAR as _CPPT_STATUS_SBAR',
                'cp.STATUS_TBAK as _CPPT_STATUS_TBAK',

                DB::raw("
                    ref.CONFIG->>'$.dietisen' AS _CPPT_DIETISEN
                "),

                DB::raw("
                    IFNULL(
                        master.getNamaLengkapPegawai(dc.NIP),
                        ''
                    ) AS _CPPT_DOKTER_TBAK
                "),

                'cp.OLEH as CPPT_OLEH_ID',
                DB::raw("
                    master.getNamaLengkapPegawai(pgol.NIP) AS CPPT_OLEH
                "),
            ])
            ->orderBy('cp.TANGGAL', 'DESC')
            ->orderBy('cp.ID', 'DESC')
            ->get();

        $show->transform(function ($item) {

            $subyektif = $this->normalizeCpptHtml($item->_CPPT_SUBYEKTIF);
            $obyektif = $this->normalizeCpptHtml($item->_CPPT_OBYEKTIF);
            $assesment = $this->normalizeCpptHtml($item->_CPPT_ASSESMENT);
            $planning = $this->normalizeCpptHtml($item->_CPPT_PLANNING);
            $tulis = $this->normalizeCpptHtml($item->_CPPT_TULIS);
            $dokterTbak = $item->_CPPT_DOKTER_TBAK ?? '';

            if ($item->_CPPT_DIETISEN === 'true') {

                $item->CATATAN =
                    '<b>A/ :</b> ' . $subyektif .
                    '<br><br>' .
                    '<b>D/ :</b> ' . $obyektif .
                    '<br><br>' .
                    '<b>I/ :</b> ' . $assesment .
                    '<br><br>' .
                    '<b>ME/ :</b> ' . $planning .
                    '<br><br>';

            } elseif ((int) $item->_CPPT_STATUS_SBAR === 1) {

                $item->CATATAN =
                    '<b>S/ :</b> ' . $subyektif .
                    '<br><br>' .
                    '<b>B/ :</b> ' . $obyektif .
                    '<br><br>' .
                    '<b>A/ :</b> ' . $assesment .
                    '<br><br>' .
                    '<b>R/ :</b> ' . $planning .
                    '<br><br>' .
                    '<b>Dokter/ :</b> ' . e($dokterTbak);

            } elseif ((int) $item->_CPPT_STATUS_TBAK === 1) {

                $baca = ((int) $item->_CPPT_BACA === 0)
                    ? 'Belum Baca'
                    : 'Sudah Baca';

                $konfirmasi = ((int) $item->_CPPT_KONFIRMASI === 0)
                    ? 'Belum Konfirmasi'
                    : 'Sudah Konfirmasi';

                $item->CATATAN =
                    '<b>Tulis/ :</b> ' . $tulis .
                    '<br><br>' .
                    '<b>Baca/ :</b> ' . e($baca) .
                    ' ' .
                    '<b>Konfirmasi/ :</b> ' . e($konfirmasi) .
                    ' ' .
                    '<b>Dokter/ :</b> ' . e($dokterTbak);

            } else {

                $item->CATATAN =
                    '<b>S/ :</b> ' . $subyektif .
                    '<br><br>' .
                    '<b>O/ :</b> ' . $obyektif .
                    '<br><br>' .
                    '<b>A/ :</b> ' . $assesment .
                    '<br><br>' .
                    '<b>P/ :</b> ' . $planning .
                    '<br><br>';
            }

            // Hapus field internal sebelum response.
            unset(
                $item->_CPPT_SUBYEKTIF,
                $item->_CPPT_OBYEKTIF,
                $item->_CPPT_ASSESMENT,
                $item->_CPPT_PLANNING,
                $item->_CPPT_TULIS,
                $item->_CPPT_BACA,
                $item->_CPPT_KONFIRMASI,
                $item->_CPPT_STATUS_SBAR,
                $item->_CPPT_STATUS_TBAK,
                $item->_CPPT_DIETISEN,
                $item->_CPPT_DOKTER_TBAK
            );

            return $item;
        });

        $ppa = DB::table('aplikasi.pengguna AS pe')
            ->select(
                'pe.ID',
                'pe.NIP',
                DB::raw('master.getNamaLengkapPegawai(pe.NIP) AS NAMA')
            )
            ->get();

        $dokter = DB::table('aplikasi.pengguna AS pe')
            ->leftJoin('master.pegawai AS peg','peg.NIP','=','pe.NIP')
            ->select(
                'pe.ID',
                'peg.NIP',
                DB::raw('master.getNamaLengkapPegawai(peg.NIP) AS NAMA')
            )
            ->where('peg.PROFESI','=','4')
            ->get();

        $ppaLogin = DB::table('aplikasi.pengguna AS pe')
            ->select(
                'pe.ID',
                'pe.NIP',
                DB::raw('master.getNamaLengkapPegawai(pe.NIP) AS NAMA')
            )
            ->where('pe.ID', auth()->id())
            ->first();

        $data = [
            'norm' => $getInit->NORM,
            'ppa' => $ppa,
            'dokter' => $dokter,
            'ppa_login' => $ppaLogin,
            'namapasien' => $getInit->NAMAPASIEN,
            'count' => $show->count(),
            'show' => $show,
        ];

        return response()->json($data, 200);
    }

    /**
     * Mencari tenaga medis berdasarkan ID aplikasi.pengguna.
     *
     * Mengembalikan ID tenaga medis sesuai tabel sumber:
     * - Dokter   : master.dokter.ID
     * - Perawat  : master.perawat.ID
     * - Lainnya  : master.pegawai.ID
     *
     * @param int|string $penggunaId
     * @return object|null
     */
    private function resolvePPA($penggunaId)
    {
        /*
        |--------------------------------------------------------------------------
        | CARI PENGGUNA DAN PROFESI PPA
        |--------------------------------------------------------------------------
        */

        $penggunaPPA = DB::table('aplikasi.pengguna AS pe')
            ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'pe.NIP')

            // JENIS 36
            ->leftJoin('master.referensi AS ref36', function ($join) {
                $join->on('ref36.ID', '=', 'peg.PROFESI')
                    ->where('ref36.JENIS', '=', 36);
            })

            // JENIS 32
            ->leftJoin('master.referensi AS ref32', function ($join) {
                $join->on('ref32.REF_ID', '=', 'ref36.ID')
                    ->where('ref32.JENIS', '=', 32);
            })

            ->where('pe.ID', $penggunaId)

            ->select([
                'peg.NIP',
                'ref36.ID AS PROFESI_ID',
                'ref36.DESKRIPSI AS PROFESI',
                'ref32.ID AS PROFESI_PPA_ID',
                'ref32.DESKRIPSI AS PROFESI_PPA',
            ])
            ->first();

        if (!$penggunaPPA || !$penggunaPPA->NIP) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | TENTUKAN TABEL TENAGA MEDIS
        |--------------------------------------------------------------------------
        */

        // PERAWAT / PARAMEDIS
        if ((int) $penggunaPPA->PROFESI_PPA_ID === 3) {

            $getPPA = DB::table('master.perawat AS per')
                ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'per.NIP')

                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('per.NIP', $penggunaPPA->NIP)
                ->where('per.STATUS', 1)

                ->select([
                    'per.ID',
                    'per.NIP',
                    'peg.PROFESI AS PROFESI_MASTER_ID',
                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',
                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                ])

                ->first();

        }

        // DOKTER
        elseif ((int) $penggunaPPA->PROFESI_PPA_ID === 1) {

            $getPPA = DB::table('master.dokter AS dr')
                ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'dr.NIP')

                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('dr.NIP', $penggunaPPA->NIP)
                ->where('dr.STATUS', 1)

                ->select([
                    'dr.ID',
                    'dr.NIP',
                    'peg.PROFESI AS PROFESI_MASTER_ID',
                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',
                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                ])

                ->first();

        }

        // PEGAWAI LAINNYA
        else {

            $getPPA = DB::table('master.pegawai AS peg')

                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('peg.NIP', $penggunaPPA->NIP)
                ->where('peg.STATUS', 1)

                ->select([
                    'peg.ID',
                    'peg.NIP',
                    'peg.PROFESI AS PROFESI_MASTER_ID',
                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',
                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                ])

                ->first();
        }

        return $getPPA ?: null;
    }

    public function simpanCPPT(Request $request, $PKUNJUNGAN)
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDASI
        |--------------------------------------------------------------------------
        */

        $request->validate(
            [
                'tanggal' => 'required|date',
                'jam' => 'required',
                'ppa_id' => 'required|integer',

                'mode' => 'required|in:BIASA,SBAR,TBAK',

                'dokter_id' => [
                    'nullable',
                    'integer',
                    Rule::requiredIf(
                        in_array($request->mode, ['SBAR', 'TBAK'])
                    ),
                ],

                's' => 'nullable|string',
                'o' => 'nullable|string',
                'a' => 'nullable|string',
                'p' => 'nullable|string',
                'i' => 'nullable|string',

                'tulis' => 'nullable|string',
                'baca' => 'nullable|integer|in:0,1',
                'konfirmasi' => 'nullable|integer|in:0,1',
            ],
            [
                'tanggal.required' => 'Tanggal CPPT wajib diisi.',
                'tanggal.date' => 'Format tanggal CPPT tidak valid.',

                'jam.required' => 'Jam CPPT wajib diisi.',

                'ppa_id.required' => 'PPA wajib dipilih.',
                'ppa_id.integer' => 'PPA tidak valid.',

                'mode.required' => 'Mode CPPT wajib dipilih.',
                'mode.in' => 'Mode CPPT tidak valid.',

                'dokter_id.required' => 'Dokter yang dihubungi wajib dipilih untuk CPPT SBAR atau TBAK.',
                'dokter_id.integer' => 'Dokter yang dihubungi tidak valid.',

                's.string' => 'Subjective harus berupa teks.',
                'o.string' => 'Objective harus berupa teks.',
                'a.string' => 'Assessment harus berupa teks.',
                'p.string' => 'Planning harus berupa teks.',
                'i.string' => 'Instruksi harus berupa teks.',

                'tulis.string' => 'Catatan TBAK harus berupa teks.',
                'baca.in' => 'Status baca TBAK tidak valid.',
                'konfirmasi.in' => 'Status konfirmasi TBAK tidak valid.',
            ]
        );

        if ($request->mode === 'BIASA') {

            $soap = [
                $request->s,
                $request->o,
                $request->a,
                $request->p,
                $request->i,
            ];

            $adaSOAP = collect($soap)
                ->contains(function ($value) {
                    return filled(trim((string) $value));
                });

            if (!$adaSOAP) {
                return response()->json([
                    'status' => false,
                    'message' => 'CPPT gagal disimpan.',
                    'errors' => [
                        'soap' => [
                            'Minimal salah satu dari Subjective (S), Objective (O), Assessment (A), Planning (P), atau Instruction (I) harus terisi.'
                        ]
                    ]
                ], 422);
            }
        }
        /*
        |--------------------------------------------------------------------------
        | CEK KUNJUNGAN
        |--------------------------------------------------------------------------
        */
        $kunjungan = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin('master.dokter AS dr', function ($join) {
                $join->on('dr.ID','=','pk.DPJP')
                    ->where('dr.STATUS', '=', 1);
            })
            ->leftJoin('aplikasi.pengguna AS pe', function ($join) {
                $join->on('pe.NIP','=','dr.NIP')
                    ->where('dr.STATUS', '=', 1);
            })
            ->where('pk.NOMOR', $PKUNJUNGAN)
            ->select(
                'pk.NOMOR',
                'pk.NOPEN',
                'pk.DPJP',
                'pe.ID as ID_VERIFIKATOR_CPPT'
            )
            ->first();

        if (!$kunjungan) {
            return response()->json([
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        // Jika DPJP null atau 0, ambil dokter dari tujuan_pasien
        if (empty($kunjungan->DPJP)) {
            $pushDPJP = DB::table('pendaftaran.tujuan_pasien AS tp')
                ->where('tp.NOPEN', $kunjungan->NOPEN)
                ->whereIn('tp.STATUS', [1, 2])
                ->select('tp.DOKTER')
                ->first();

            // Masukkan DOKTER ke properti DPJP
            $kunjungan->DPJP = $pushDPJP->DOKTER ?? null;
        }

        /*
        |--------------------------------------------------------------------------
        | CARI TENAGA MEDIS BERDASARKAN NIP
        |--------------------------------------------------------------------------
        */
        $getPPA = DB::table('aplikasi.pengguna AS pe')
                ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'pe.NIP')

                // JENIS 36
                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                // JENIS 32 berdasarkan REF_ID dari JENIS 36
                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('pe.ID', $request->ppa_id)

                ->select(
                    'peg.ID',
                    'peg.NIP',
                    'peg.PROFESI',

                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',

                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                )

                ->orderBy('ref32.ID', 'asc')
                ->first();

        if (!$getPPA) {
            return response()->json([
                'message' => 'Data PPA tersebut tidak ditemukan.'
            ], 422);
        }

        // print_r($getPPA);
        // die();

        if ($getPPA->PROFESI_PPA_ID == 3) { // JIKA PERAWAT / PARAMEDIS
            $getPPA = DB::table('master.perawat as per')
                ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'per.NIP')

                // JENIS 36
                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                // JENIS 32 berdasarkan REF_ID dari JENIS 36
                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('per.NIP', $getPPA->NIP)
                ->where('per.STATUS', 1)
                ->select(
                    'per.ID',
                    'per.NIP',
                    'peg.PROFESI',

                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',

                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                )

                ->orderBy('ref32.ID', 'asc')
                ->first();

        } elseif ($getPPA->PROFESI_PPA_ID == 1) { // JIKA DOKTER

            $getPPA = DB::table('master.dokter as dr')
                ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'dr.NIP')

                // JENIS 36
                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                // JENIS 32 berdasarkan REF_ID dari JENIS 36
                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('dr.NIP', $getPPA->NIP)
                ->where('dr.STATUS', 1)
                ->select(
                    'dr.ID',
                    'dr.NIP',
                    'peg.PROFESI',

                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',

                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                )

                ->orderBy('ref32.ID', 'asc')
                ->first();

        } else { // JIKA BUKAN DOKTER DAN BUKAN PERAWAT / PARAMEDIS

            $getPPA = DB::table('master.pegawai as peg')
                // ->leftJoin('master.pegawai AS peg', 'peg.NIP', '=', 'per.NIP')

                // JENIS 36
                ->leftJoin('master.referensi AS ref36', function ($join) {
                    $join->on('ref36.ID', '=', 'peg.PROFESI')
                        ->where('ref36.JENIS', '=', 36);
                })

                // JENIS 32 berdasarkan REF_ID dari JENIS 36
                ->leftJoin('master.referensi AS ref32', function ($join) {
                    $join->on('ref32.REF_ID', '=', 'ref36.ID')
                        ->where('ref32.JENIS', '=', 32);
                })

                ->where('peg.NIP', $getPPA->NIP)
                ->where('peg.STATUS', 1)
                ->select(
                    'peg.ID',
                    'peg.NIP',
                    'peg.PROFESI',

                    'ref36.ID AS PROFESI_ID',
                    'ref36.DESKRIPSI AS PROFESI',

                    'ref32.ID AS PROFESI_PPA_ID',
                    'ref32.DESKRIPSI AS PROFESI_PPA',
                )

                ->orderBy('ref32.ID', 'asc')
                ->first();
        }

        if ($request->mode != "BIASA") {
            $tenagaMedis = DB::table('aplikasi.pengguna AS pe')
                ->leftJoin('master.pegawai AS peg','peg.NIP','=','pe.NIP')
                ->where('pe.ID', $request->dokter_id)
                ->select(
                    'peg.ID',
                    'peg.NIP',
                    'peg.PROFESI'
                )
                ->first();
        } else {
            $tenagaMedis = DB::table('aplikasi.pengguna AS pe')
                ->leftJoin('master.pegawai AS peg','peg.NIP','=','pe.NIP')
                ->where('pe.ID', auth()->user()->ID)
                ->select(
                    'peg.ID',
                    'peg.NIP',
                    'peg.PROFESI'
                )
                ->first();
        }

        if (!$tenagaMedis) {
            return response()->json([
                'message' => 'Data Dokter '.$request->mode.' tidak ditemukan.'
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | GET VERIFIKASI CPPT
        |--------------------------------------------------------------------------
        */
        $verifikasi = DB::table('medicalrecord.verifikasi_cppt')
                    ->updateOrInsert(
                        [
                            'KUNJUNGAN' => $PKUNJUNGAN,
                        ],
                        [
                            'BATAS_TANGGAL' => now(),
                            'OLEH'          => $kunjungan->ID_VERIFIKATOR_CPPT,
                            'STATUS'        => 1,
                        ]
                    );

        $idVerifikasi = DB::table('medicalrecord.verifikasi_cppt')
                    ->where('KUNJUNGAN', $PKUNJUNGAN)
                    ->value('ID');
        /*
        |--------------------------------------------------------------------------
        | DATA DASAR CPPT
        |--------------------------------------------------------------------------
        */

        $data = [
            'KUNJUNGAN' => $PKUNJUNGAN,

            'TANGGAL' => $request->tanggal . ' ' . $request->jam,

            'SUBYEKTIF' => '',
            'OBYEKTIF' => '',
            'ASSESMENT' => '',
            'PLANNING' => '',
            'INSTRUKSI' => '',

            'JENIS'         => $getPPA->PROFESI_PPA_ID,
            'TENAGA_MEDIS'  => $getPPA->ID,

            'RENCANA_PULANG' => 0,
            'TANGGAL_RENCANA_PULANG' => date('Y-m-d'),
            'SUB_DEVISI' => 0,

            /*
            | User yang membuat CPPT
            */
            'OLEH' => auth()->id(),
            'VERIFIKASI' => $idVerifikasi,
            'STATUS' => 1,
            'TULIS' => '',
            'STATUS_TBAK' => 0,
            'STATUS_SBAR' => 0,
            'BACA' => 0,
            'KONFIRMASI' => 0,
            'ADIME' => 0,
            'DOKTER_TBAK_OR_SBAR' => 0,
            'ISSIRMED' => 1,
        ];


        /*
        |--------------------------------------------------------------------------
        | CPPT BIASA
        |--------------------------------------------------------------------------
        */
        if ($request->mode === 'BIASA') {

            $data['SUBYEKTIF'] = $request->s ?? '';
            $data['OBYEKTIF'] = $request->o ?? '';
            $data['ASSESMENT'] = $request->a ?? '';
            $data['PLANNING'] = $request->p ?? '';
            $data['INSTRUKSI'] = $request->i ?? '';

            $data['STATUS_TBAK_SBAR'] = 0;
            $data['STATUS_SBAR'] = 0;
            $data['STATUS_TBAK'] = 0;
        }


        /*
        |--------------------------------------------------------------------------
        | CPPT SBAR
        |--------------------------------------------------------------------------
        */
        elseif ($request->mode === 'SBAR') {

            /*
            | Situation -> SUBYEKTIF
            | Background -> OBYEKTIF
            | Assessment -> ASSESMENT
            | Recommendation -> PLANNING
            */

            $data['SUBYEKTIF'] = $request->s ?? '';
            $data['OBYEKTIF'] = $request->o ?? '';
            $data['ASSESMENT'] = $request->a ?? '';
            $data['PLANNING'] = $request->p ?? '';

            $data['INSTRUKSI'] = '';
            $data['STATUS_TBAK_SBAR'] = 1;
            $data['STATUS_SBAR'] = 1;
            $data['STATUS_TBAK'] = 0;

            /*
            | Dokter SBAR
            */

            $data['DOKTER_TBAK_OR_SBAR'] =
                $tenagaMedis->ID ?? 0;
        }


        /*
        |--------------------------------------------------------------------------
        | CPPT TBAK
        |--------------------------------------------------------------------------
        */
        elseif ($request->mode === 'TBAK') {

            $data['SUBYEKTIF'] = '';
            $data['OBYEKTIF'] = '';
            $data['ASSESMENT'] = '';
            $data['PLANNING'] = '';
            $data['INSTRUKSI'] = '';

            $data['TULIS'] = $request->tulis ?? '';

            $data['BACA'] =
                (int) ($request->baca ?? 0);

            $data['KONFIRMASI'] =
                (int) ($request->konfirmasi ?? 0);
            $data['STATUS_TBAK_SBAR'] = 1;
            $data['STATUS_SBAR'] = 0;
            $data['STATUS_TBAK'] = 1;

            /*
            | Dokter TBAK
            */

            $data['DOKTER_TBAK_OR_SBAR'] =
                $tenagaMedis->ID ?? 0;
        }


        /*
        |--------------------------------------------------------------------------
        | SIMPAN
        |--------------------------------------------------------------------------
        */
        try {

            DB::table('medicalrecord.cppt')->insert($data);

            return response()->json([
                'status' => true,
                'message' => 'CPPT berhasil ditambahkan.'
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status' => false,
                'message' => 'CPPT gagal disimpan.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function detailCPPT($kunjungan,$id)
    {
        $cppt = DB::table('medicalrecord.cppt as cp')
            ->leftJoin('master.referensi as ref', function ($join) {
                $join->on('cp.JENIS', '=', 'ref.ID')
                    ->where('ref.JENIS', '=', 32);
            })
            ->leftJoin('master.pegawai as p', 'cp.TENAGA_MEDIS', '=', 'p.ID')
            ->leftJoin('master.dokter as d', 'cp.TENAGA_MEDIS', '=', 'd.ID')
            ->leftJoin('master.perawat as pr', 'cp.TENAGA_MEDIS', '=', 'pr.ID')
            ->leftJoin(
                'master.dokter as dokter_tbak',
                'cp.DOKTER_TBAK_OR_SBAR',
                '=',
                'dokter_tbak.ID'
            )
            ->leftJoin(
                'aplikasi.pengguna as pengguna_dokter',
                'dokter_tbak.NIP',
                '=',
                'pengguna_dokter.NIP'
            )
            ->leftJoin('pendaftaran.kunjungan as pk', 'cp.KUNJUNGAN', '=', 'pk.NOMOR')
            ->leftJoin('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
            ->leftJoin('master.pasien as ps', 'pp.NORM', '=', 'ps.NORM')
            ->where('cp.ID', $id)
            // ->where('cp.KUNJUNGAN', $kunjungan)
            ->where('cp.STATUS', '!=', 0)
            ->select([
                'cp.ID',
                'cp.KUNJUNGAN',

                DB::raw("DATE_FORMAT(cp.TANGGAL, '%Y-%m-%d') as TANGGAL"),
                DB::raw("DATE_FORMAT(cp.TANGGAL, '%H:%i') as JAM"),

                'cp.SUBYEKTIF',
                'cp.OBYEKTIF',
                'cp.ASSESMENT',
                'cp.PLANNING',
                'cp.INSTRUKSI',

                'cp.TULIS',
                'cp.BACA',
                'cp.KONFIRMASI',

                'cp.STATUS_TBAK',
                'cp.STATUS_SBAR',

                'cp.TENAGA_MEDIS as CHOICES_PPA_ID',
                // 'cp.TENAGA_MEDIS as PPA_ID',
                'cp.DOKTER_TBAK_OR_SBAR as DOKTER_MASTER_ID',
                'pengguna_dokter.ID as DOKTER_ID',

                DB::raw("
                    IF(
                        cp.STATUS_SBAR = 1,
                        'SBAR',
                        IF(cp.STATUS_TBAK = 1, 'TBAK', '')
                    ) as TBAK_SBAR
                "),

                DB::raw("
                    IFNULL(
                        master.getNamaLengkapPegawai(dokter_tbak.NIP),
                        ''
                    ) as DOKTER
                "),

                DB::raw("
                    IF(
                        ref.REF_ID = '4',
                        master.getNamaLengkapPegawai(d.NIP),
                        IF(
                            ref.REF_ID = '6',
                            master.getNamaLengkapPegawai(pr.NIP),
                            master.getNamaLengkapPegawai(p.NIP)
                        )
                    ) as PPA
                "),

                DB::raw("
                    CASE
                        WHEN ref.REF_ID = '4' THEN d.NIP
                        WHEN ref.REF_ID = '6' THEN pr.NIP
                        ELSE p.NIP
                    END AS PPA_NIP
                "),

                'ps.NORM',
                DB::raw("
                    master.getNamaLengkap(ps.NORM) as NAMAPASIEN
                "),
            ])
            ->first();

        // print_r($cppt.'-'.$kunjungan.'-'.$id); die;

        if (!$cppt) {
            return response()->json([
                'message' => 'Data CPPT tidak ditemukan.'
            ], 404);
        }

        $data_ppa = DB::table('aplikasi.pengguna as pe')
                    ->where('pe.NIP', $cppt->PPA_NIP)
                    ->where('pe.STATUS', 1)
                    ->first();

        // PPA_ID harus menggunakan ID aplikasi.pengguna,
        // karena nilai ini akan dikirim ke resolvePPA().
        $cppt->PPA_ID = $data_ppa->ID ?? null;

        // Identitas PPA berdasarkan pengguna yang sedang login.
        $ppaLogin = DB::table('aplikasi.pengguna as pe')
            ->where('pe.ID', auth()->id())
            ->where('pe.STATUS', 1)
            ->select([
                'pe.ID',
                DB::raw('master.getNamaLengkapPegawai(pe.NIP) AS NAMA'),
            ])
            ->first();

        $cppt->PPA_LOGIN_ID = $ppaLogin->ID ?? null;
        $cppt->PPA_LOGIN = $ppaLogin->NAMA ?? null;

        $cppt->COUNT_CPPT = DB::table('medicalrecord.cppt')
                                ->where('KUNJUNGAN', $cppt->KUNJUNGAN)
                                ->where('STATUS', '!=', 0)
                                ->count();

        // Hindari HTML database masuk mentah ke textarea.
        $cppt->SUBYEKTIF = $this->cpptHtmlKeText($cppt->SUBYEKTIF);
        $cppt->OBYEKTIF = $this->cpptHtmlKeText($cppt->OBYEKTIF);
        $cppt->ASSESMENT = $this->cpptHtmlKeText($cppt->ASSESMENT);
        $cppt->PLANNING = $this->cpptHtmlKeText($cppt->PLANNING);
        $cppt->INSTRUKSI = $this->cpptHtmlKeText($cppt->INSTRUKSI);
        $cppt->TULIS = $this->cpptHtmlKeText($cppt->TULIS);

        return response()->json([
            'data' => $cppt,
            'ppa' => $data_ppa
        ]);
    }

    public function copyCPPT(Request $request, $kunjungan, $id)
    {
        $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'tbak_sbar' => ['nullable', Rule::in(['', 'SBAR', 'TBAK'])],
            'instruksi' => ['nullable', 'string'],
            'ppa_id' => [
                'required',
                'integer',
                'min:1',
            ],

            's' => ['nullable', 'string'],
            'o' => ['nullable', 'string'],
            'a' => ['nullable', 'string'],
            'p' => ['nullable', 'string'],

            'situation' => ['nullable', 'string'],
            'background' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'recommendation' => ['nullable', 'string'],

            'tulis' => ['nullable', 'string'],
            'baca' => ['nullable', 'boolean'],
            'konfirmasi' => ['nullable', 'boolean'],

            'dokter_id' => ['nullable', 'integer'],
        ]);

        try {

            /*
            |--------------------------------------------------------------------------
            | CARI CPPT SUMBER
            |--------------------------------------------------------------------------
            */

            $cppt = DB::table('medicalrecord.cppt')
                ->where('ID', $id)
                // ->where('KUNJUNGAN', $kunjungan)
                ->where('STATUS', '!=', 0)
                ->first();

            if (!$cppt) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data CPPT tidak ditemukan atau bukan milik kunjungan ini.'
                ], 404);
            }

            $modeRequest = strtoupper(trim($request->tbak_sbar ?? ''));

            /*
            |--------------------------------------------------------------------------
            | CARI TENAGA MEDIS BERDASARKAN NIP
            |--------------------------------------------------------------------------
            */
            $getPPA = $this->resolvePPA($request->ppa_id);
            // print_r($getPPA);
            // die();

            if (!$getPPA) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data PPA tersebut tidak ditemukan atau sudah tidak aktif.'
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | SIAPKAN DATA CPPT BARU
            |--------------------------------------------------------------------------
            */

            $data = [
                'KUNJUNGAN' => $kunjungan,
                'TANGGAL' => $request->tanggal . ' ' . $request->jam . ':00',

                'SUBYEKTIF' => '',
                'OBYEKTIF' => '',
                'ASSESMENT' => '',
                'PLANNING' => '',
                'INSTRUKSI' => '',

                'JENIS'         => $getPPA->PROFESI_PPA_ID,
                'TENAGA_MEDIS'  => $getPPA->ID,
                // 'TENAGA_MEDIS'   => $cppt->TENAGA_MEDIS,
                // 'JENIS'          => $cppt->JENIS,
                'RENCANA_PULANG' => $cppt->RENCANA_PULANG ?? 0,
                'TANGGAL_RENCANA_PULANG' => $cppt->TANGGAL_RENCANA_PULANG,
                'SUB_DEVISI' => $cppt->SUB_DEVISI ?? 0,

                'OLEH' => auth()->id(),

                'VERIFIKASI' => $cppt->VERIFIKASI,
                'STATUS' => 1,

                'TULIS' => '',
                'STATUS_TBAK' => 0,
                'STATUS_SBAR' => 0,
                'BACA' => 0,
                'KONFIRMASI' => 0,
                'ADIME' => $cppt->ADIME ?? 0,
                'DOKTER_TBAK_OR_SBAR' => 0,

                'ISSIRMED' => 1,
                'COPIED_AT' => now(),
            ];

            /*
            |--------------------------------------------------------------------------
            | LENGKAPI BERDASARKAN MODE
            |--------------------------------------------------------------------------
            */
            if ($modeRequest === '') {

                $data['SUBYEKTIF'] =
                    $this->cpptTextKeHtml($request->s ?? '');

                $data['OBYEKTIF'] =
                    $this->cpptTextKeHtml($request->o ?? '');

                $data['ASSESMENT'] =
                    $this->cpptTextKeHtml($request->a ?? '');

                $data['PLANNING'] =
                    $this->cpptTextKeHtml($request->p ?? '');

                $data['INSTRUKSI'] =
                    $this->cpptTextKeHtml($request->instruksi ?? '');

            } elseif ($modeRequest === 'SBAR') {

                $data['SUBYEKTIF'] =
                    $this->cpptTextKeHtml($request->situation ?? '');

                $data['OBYEKTIF'] =
                    $this->cpptTextKeHtml($request->background ?? '');

                $data['ASSESMENT'] =
                    $this->cpptTextKeHtml($request->assessment ?? '');

                $data['PLANNING'] =
                    $this->cpptTextKeHtml($request->recommendation ?? '');

                $data['STATUS_TBAK'] = 0;
                $data['STATUS_SBAR'] = 1;

                $data['DOKTER_TBAK_OR_SBAR'] =
                    $this->dokterCpptDariPengguna(
                        $request->dokter_id ?? null
                    );

            } elseif ($modeRequest === 'TBAK') {

                $data['TULIS'] =
                    $this->cpptTextKeHtml($request->tulis ?? '');

                $data['BACA'] =
                    !empty($request->baca) ? 1 : 0;

                $data['KONFIRMASI'] =
                    !empty($request->konfirmasi) ? 1 : 0;

                $data['STATUS_TBAK'] = 1;
                $data['STATUS_SBAR'] = 0;

                $data['DOKTER_TBAK_OR_SBAR'] =
                    $this->dokterCpptDariPengguna(
                        $request->dokter_id ?? null
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | INSERT CPPT BARU
            |--------------------------------------------------------------------------
            */
            $newId = DB::table('medicalrecord.cppt')
                ->insertGetId($data);

            // print_r($newId); die;

            /*
            |--------------------------------------------------------------------------
            | RESPONSE
            |--------------------------------------------------------------------------
            */

            return response()->json([
                'status' => true,
                'message' => 'CPPT berhasil disalin.',
                'data' => [
                    'id' => $newId,
                    'id_lama' => $id,
                    'kunjungan' => $kunjungan,
                ]
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status' => false,
                'message' => 'CPPT gagal disalin.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateCPPT(Request $request, $kunjungan,$id)
    {
        $validated = $request->validate([
            // 'kunjungan' => ['required', 'string'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'tbak_sbar' => ['nullable', Rule::in(['', 'SBAR', 'TBAK'])],
            'instruksi' => ['nullable', 'string'],
            'ppa_id' => [
                'required',
                'integer',
                'min:1',
            ],

            // CPPT Biasa
            's' => ['nullable', 'string'],
            'o' => ['nullable', 'string'],
            'a' => ['nullable', 'string'],
            'p' => ['nullable', 'string'],

            // SBAR
            'situation' => ['nullable', 'string'],
            'background' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'recommendation' => ['nullable', 'string'],

            // TBAK
            'tulis' => ['nullable', 'string'],
            'baca' => ['nullable', 'boolean'],
            'konfirmasi' => ['nullable', 'boolean'],

            // ID aplikasi.pengguna dari autocomplete dokter
            'dokter_id' => ['nullable', 'integer'],
        ]);

        $cppt = DB::table('medicalrecord.cppt')
            ->where('ID', $id)
            // ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', '!=', 0)
            ->first();

        if (!$cppt) {
            return response()->json([
                'message' => 'Data CPPT tidak ditemukan atau bukan milik kunjungan ini.'
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | RESOLVE PPA
        |--------------------------------------------------------------------------
        */
        $getPPA = $this->resolvePPA($validated['ppa_id']);

        if (!$getPPA) {
            return response()->json([
                'message' => 'Data PPA tersebut tidak ditemukan atau sudah tidak aktif.'
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | HAK AKSES EDIT CPPT
        |--------------------------------------------------------------------------
        | Hanya pengguna yang membuat CPPT yang boleh mengedit.
        */
        if ((int) $cppt->OLEH !== (int) auth()->id()) {
            return response()->json([
                'status'  => false,
                'message' => 'Anda tidak berhak mengubah CPPT milik tenaga medis lain. Silakan gunakan fitur Copy CPPT.'
            ], 403);
        }

        /*
        | Aktifkan bila CPPT yang sudah diverifikasi tidak boleh diedit.
        |
        | if (!empty($cppt->VERIFIKASI) && (int) $cppt->VERIFIKASI > 0) {
        |     return response()->json([
        |         'message' => 'CPPT yang sudah diverifikasi tidak dapat diubah.'
        |     ], 422);
        | }
        */

        $modeLama = ((int) $cppt->STATUS_SBAR === 1)
            ? 'SBAR'
            : (((int) $cppt->STATUS_TBAK === 1) ? 'TBAK' : '');

        $modeRequest = strtoupper(trim($validated['tbak_sbar'] ?? ''));

        /*
        | Modal edit tidak mengizinkan jenis CPPT berubah.
        | Ini mencegah record SBAR berubah menjadi TBAK secara tidak sengaja.
        */
        if ($modeLama !== $modeRequest) {
            return response()->json([
                'message' => 'Jenis CPPT tidak boleh diubah saat proses edit.'
            ], 422);
        }

        $tanggal = $validated['tanggal'] . ' ' . $validated['jam'] . ':00';

        $update = [
            'TANGGAL' => $tanggal,

            // PPA hasil resolusi dari aplikasi.pengguna
            'JENIS'         => $getPPA->PROFESI_PPA_ID,
            'TENAGA_MEDIS'  => $getPPA->ID,

            'INSTRUKSI' => $this->cpptTextKeHtml(
                $validated['instruksi'] ?? ''
            ),

            'ISSIRMED'  => 1,
            'UPDATED_OLEH'  => auth()->id(),
            'UPDATED_AT'  => now(),
        ];

        /*
        |--------------------------------------------------------------------------
        | CPPT Biasa
        |--------------------------------------------------------------------------
        */
        if ($modeRequest === '') {
            $update['SUBYEKTIF'] = $this->cpptTextKeHtml($validated['s'] ?? '');
            $update['OBYEKTIF'] = $this->cpptTextKeHtml($validated['o'] ?? '');
            $update['ASSESMENT'] = $this->cpptTextKeHtml($validated['a'] ?? '');
            $update['PLANNING'] = $this->cpptTextKeHtml($validated['p'] ?? '');

            $update['TULIS'] = '';
            $update['BACA'] = 0;
            $update['KONFIRMASI'] = 0;
            $update['DOKTER_TBAK_OR_SBAR'] = 0;
            $update['STATUS_TBAK'] = 0;
            $update['STATUS_SBAR'] = 0;
        }

        /*
        |--------------------------------------------------------------------------
        | SBAR
        |--------------------------------------------------------------------------
        */
        if ($modeRequest === 'SBAR') {
            $update['SUBYEKTIF'] = $this->cpptTextKeHtml($validated['situation'] ?? '');
            $update['OBYEKTIF'] = $this->cpptTextKeHtml($validated['background'] ?? '');
            $update['ASSESMENT'] = $this->cpptTextKeHtml($validated['assessment'] ?? '');
            $update['PLANNING'] = $this->cpptTextKeHtml($validated['recommendation'] ?? '');

            $update['TULIS'] = '';
            $update['BACA'] = 0;
            $update['KONFIRMASI'] = 0;
            $update['STATUS_TBAK'] = 0;
            $update['STATUS_SBAR'] = 1;
            $update['DOKTER_TBAK_OR_SBAR'] = $this->dokterCpptDariPengguna(
                $validated['dokter_id'] ?? null
            );
        }

        /*
        |--------------------------------------------------------------------------
        | TBAK
        |--------------------------------------------------------------------------
        */
        if ($modeRequest === 'TBAK') {
            /*
            | Kolom SOAP tidak dikosongkan: data lama tetap aman.
            | Yang diubah hanya elemen TBAK.
            */
            $update['TULIS'] = $this->cpptTextKeHtml($validated['tulis'] ?? '');
            $update['BACA'] = !empty($validated['baca']) ? 1 : 0;
            $update['KONFIRMASI'] = !empty($validated['konfirmasi']) ? 1 : 0;
            $update['STATUS_TBAK'] = 1;
            $update['STATUS_SBAR'] = 0;
            $update['DOKTER_TBAK_OR_SBAR'] = $this->dokterCpptDariPengguna(
                $validated['dokter_id'] ?? null
            );
        }

        DB::transaction(function () use ($id, $update) {
            DB::table('medicalrecord.cppt')
                ->where('ID', $id)
                ->update($update);
        });

        return response()->json([
            'message' => 'CPPT berhasil diperbarui.'
        ]);
    }

    public function hapusCPPT(Request $request, $id)
    {
        try {

            /*
            |--------------------------------------------------------------------------
            | CARI DATA CPPT
            |--------------------------------------------------------------------------
            */
            $kunjungan = null;
            $cppt = DB::table('medicalrecord.cppt')
                ->where('ID', $id)
                ->first();

            if (!$cppt) {
                return response()->json([
                    'status' => false,
                    'message' => 'Data CPPT tidak ditemukan.'
                ], 404);
            } else {
                $kunjungan = $cppt->KUNJUNGAN;
            }

            /*
            |--------------------------------------------------------------------------
            | HAK AKSES HAPUS CPPT
            |--------------------------------------------------------------------------
            | Hanya pengguna yang membuat CPPT yang boleh menghapus.
            */

            if ((int) $cppt->OLEH !== (int) auth()->id()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Anda tidak berhak menghapus CPPT milik tenaga medis lain.'
                ], 403);
            }

            /*
            |--------------------------------------------------------------------------
            | HAPUS CPPT
            |--------------------------------------------------------------------------
            */

            // DB::table('medicalrecord.cppt')
            //     ->where('ID', $id)
            //     ->delete();
            DB::table('medicalrecord.cppt')
                ->where('ID', $id)
                ->update([
                    'STATUS' => 0,
                    'DELETED_OLEH' => auth()->id(),
                    'DELETED_AT' => now()
                ]);
            DB::table('medicalrecord.verifikasi_cppt')
                ->where('KUNJUNGAN', $kunjungan)
                ->update([
                    'STATUS' => 0
                ]);

            /*
            |--------------------------------------------------------------------------
            | RESPONSE
            |--------------------------------------------------------------------------
            */

            return response()->json([
                'status' => true,
                'message' => 'CPPT berhasil dihapus.'
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'status' => false,
                'message' => 'CPPT gagal dihapus.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

   /**
     * Ubah HTML yang disimpan di database menjadi teks aman untuk textarea.
     */
    private function cpptHtmlKeText(?string $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        // Decode entity TERLEBIH DAHULU.
        // &lt;br&gt; -> <br>
        $value = html_entity_decode(
            $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        // Ubah ordered list menjadi "1. ...", "2. ...", dst.
        $value = preg_replace_callback(
            '/<ol\b[^>]*>(.*?)<\/ol>/is',
            function ($match) {
                preg_match_all(
                    '/<li\b[^>]*>(.*?)<\/li>/is',
                    $match[1],
                    $items
                );

                $hasil = [];

                foreach ($items[1] as $index => $item) {
                    $isi = $this->cpptHtmlKeText($item);

                    if ($isi !== '') {
                        $hasil[] = ($index + 1) . '. ' . $isi;
                    }
                }

                return "\n" . implode("\n", $hasil) . "\n";
            },
            $value
        );

        // Ubah unordered list menjadi "- ..."
        $value = preg_replace_callback(
            '/<ul\b[^>]*>(.*?)<\/ul>/is',
            function ($match) {
                preg_match_all(
                    '/<li\b[^>]*>(.*?)<\/li>/is',
                    $match[1],
                    $items
                );

                $hasil = [];

                foreach ($items[1] as $item) {
                    $isi = $this->cpptHtmlKeText($item);

                    if ($isi !== '') {
                        $hasil[] = '- ' . $isi;
                    }
                }

                return "\n" . implode("\n", $hasil) . "\n";
            },
            $value
        );

        // Normalisasi line ending.
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // <br> menjadi enter.
        $value = preg_replace('/<br\s*\/?>/i', "\n", $value);

        // Tag yang secara visual berarti ganti baris.
        $value = preg_replace(
            '/<\/?(?:div|p)\b[^>]*>/i',
            "\n",
            $value
        );

        $value = preg_replace(
            '/<\/h[1-6]\s*>/i',
            "\n",
            $value
        );

        $value = preg_replace(
            '/<\/tr\s*>/i',
            "\n",
            $value
        );

        // Antisipasi tag li.
        $value = preg_replace(
            '/<li\b[^>]*>/i',
            "\n- ",
            $value
        );

        $value = preg_replace(
            '/<\/li\s*>/i',
            "\n",
            $value
        );

        // Hilangkan tag HTML tersisa.
        $value = strip_tags($value);

        // Bersihkan NBSP.
        $value = str_replace("\xc2\xa0", ' ', $value);

        // Bersihkan spasi di sekitar newline.
        $value = preg_replace("/[ \t]+\n/", "\n", $value);
        $value = preg_replace("/\n[ \t]+/", "\n", $value);

        // Maksimal 1 baris kosong.
        $value = preg_replace("/\n{3,}/", "\n\n", $value);

        return trim($value);
    }

    /**
     * Simpan teks textarea sebagai HTML aman untuk format lama tabel CPPT.
     */
    private function cpptTextKeHtml(?string $value): string
    {
        $value = (string) $value;

        // Normalisasi line ending
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // Decode entity jika ada
        $value = html_entity_decode(
            $value,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        // Jika masih ada <br>, ubah menjadi newline
        $value = preg_replace('/<br\s*\/?>/i', "\n", $value);

        // Bersihkan tag HTML lain
        $value = strip_tags($value);

        // Normalisasi kembali line ending
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // Bersihkan spasi kosong di sekitar newline
        $value = preg_replace("/[ \t]+\n/", "\n", $value);
        $value = preg_replace("/\n[ \t]+/", "\n", $value);

        // Jangan izinkan baris kosong berlebihan
        $value = preg_replace("/\n{2,}/", "\n", $value);

        return trim($value);
    }

    /**
     * Konversi ID aplikasi.pengguna menjadi ID master.dokter.
     *
     * Front-end autocomplete Anda mengirim ID dari aplikasi.pengguna,
     * sementara medicalrecord.cppt.DOKTER_TBAK_OR_SBAR memakai master.dokter.ID.
     */
    private function dokterCpptDariPengguna(?int $penggunaId): int
    {
        if (!$penggunaId) {
            return 0;
        }

        $dokterId = DB::table('aplikasi.pengguna as pe')
            ->join('master.dokter as d', 'd.NIP', '=', 'pe.NIP')
            ->where('pe.ID', $penggunaId)
            ->value('d.ID');

        return (int) ($dokterId ?? 0);
    }

    /**
     * Normalisasi HTML CPPT agar aman ditampilkan di front-end.
     * Hanya tag tertentu yang diperbolehkan, sisanya dihapus.
     * Tag yang diperbolehkan: <b>, <strong>, <i>, <em>, <u>, <br>, <ul>, <ol>, <li>, <sub>, <sup>.
     * Semua tag lain akan dihapus, termasuk atribut HTML.
     * Line break akan dinormalisasi menjadi <br>.
     */
    private function normalizeCpptHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Normalisasi line break dan whitespace.
        $html = str_replace(
            [
                "\r\n",
                "\r",
                "\n",
                '&nbsp;',
            ],
            [
                "\n",
                "\n",
                "\n",
                ' ',
            ],
            $html
        );

        // Newline dari textarea harus menjadi <br>. Jika dibiarkan sebagai
        // whitespace biasa di dalam HTML, browser akan menggabungkannya
        // menjadi satu spasi saat riwayat CPPT ditampilkan.
        $html = str_replace("\n", '<br>', $html);

        // Block element dijadikan line break.
        $html = preg_replace('/<div\b[^>]*>/i', '<br>', $html);
        $html = preg_replace('/<\/div\s*>/i', '', $html);
        $html = preg_replace('/<p\b[^>]*>/i', '<br>', $html);
        $html = preg_replace('/<\/p\s*>/i', '', $html);
        $html = preg_replace('/<br\s*\/?>/i', '<br>', $html);

        // Pertahankan isi font/span tanpa formatting-nya.
        $html = preg_replace('/<font\b[^>]*>/i', '', $html);
        $html = preg_replace('/<\/font\s*>/i', '', $html);
        $html = preg_replace('/<span\b[^>]*>/i', '', $html);
        $html = preg_replace('/<\/span\s*>/i', '', $html);

        $allowedTags = [
            'b',
            'strong',
            'i',
            'em',
            'u',
            'br',
            'ul',
            'ol',
            'li',
            'sub',
            'sup',
        ];

        $dom = new \DOMDocument('1.0', 'UTF-8');

        libxml_use_internal_errors(true);

        $wrappedHtml =
            '<!DOCTYPE html>' .
            '<html>' .
            '<head><meta charset="UTF-8"></head>' .
            '<body>' .
            $html .
            '</body>' .
            '</html>';

        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8" ?>' . $wrappedHtml,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        if (!$loaded) {
            libxml_clear_errors();

            return e(strip_tags($html));
        }

        $sanitizeNode = function (\DOMNode $node) use (
            &$sanitizeNode,
            $allowedTags
        ) {
            if ($node->nodeType === XML_TEXT_NODE) {
                return;
            }

            if ($node->nodeType === XML_COMMENT_NODE) {
                $node->parentNode?->removeChild($node);

                return;
            }

            if ($node->nodeType === XML_ELEMENT_NODE) {

                $tagName = strtolower($node->nodeName);

                if (!in_array($tagName, $allowedTags, true)) {

                    $parent = $node->parentNode;

                    if ($parent) {
                        while ($node->firstChild) {
                            $parent->insertBefore(
                                $node->firstChild,
                                $node
                            );
                        }

                        $parent->removeChild($node);
                    }

                    return;
                }

                // CPPT tidak membutuhkan attribute HTML.
                while ($node->attributes->length > 0) {
                    $node->removeAttributeNode(
                        $node->attributes->item(0)
                    );
                }
            }

            $children = [];

            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }

            foreach ($children as $child) {
                $sanitizeNode($child);
            }
        };

        $body = $dom->getElementsByTagName('body')->item(0);

        if (!$body) {
            libxml_clear_errors();

            return e(strip_tags($html));
        }

        $children = [];

        foreach ($body->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            $sanitizeNode($child);
        }

        $result = '';

        foreach ($body->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        libxml_clear_errors();

        // Rapikan hasil akhir.
        $result = str_replace(
            [
                '&nbsp;',
                "\xc2\xa0",
            ],
            ' ',
            $result
        );

        $result = preg_replace(
            '/(?:\s*<br>\s*){3,}/i',
            '<br><br>',
            $result
        );

        $result = preg_replace(
            '/^(?:\s*<br>\s*)+/i',
            '',
            $result
        );

        $result = preg_replace(
            '/(?:\s*<br>\s*)+$/i',
            '',
            $result
        );

        return trim($result);
    }

    private function getDataMaster($kunjungan)
    {
        $tingkat_kesadaran = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 179)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $pasien = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin(
                'pendaftaran.pendaftaran AS pd',
                'pd.NOMOR',
                '=',
                'pk.NOPEN'
            )
            ->leftJoin(
                'master.pasien AS p',
                'p.NORM',
                '=',
                'pd.NORM'
            )
            ->leftJoin('master.referensi AS ag', function ($join) {
                $join->on('ag.ID', '=', 'p.AGAMA')
                    ->where('ag.JENIS', 1);
            })
            ->leftJoin('master.referensi AS kj', function ($join) {
                $join->on('kj.ID', '=', 'p.PEKERJAAN')
                    ->where('kj.JENIS', 4);
            })
            ->leftJoin(
                'master.dokter AS dok',
                'dok.ID',
                '=',
                'pk.DPJP'
            )
            ->select(
                'pd.TANGGAL AS TGL_KEDATANGAN',
                'dok.ID',
                DB::raw(
                    'master.getNamaLengkapPegawai(dok.NIP) AS NAMADOKTER'
                ),
                'ag.DESKRIPSI AS AGAMA',
                'kj.DESKRIPSI AS PEKERJAAN'
            )
            ->where('pk.NOMOR', $kunjungan)
            ->first();

        $dokter = DB::table('master.dokter AS dok')
                ->select('dok.ID', DB::raw('master.getNamaLengkapPegawai(dok.NIP) AS NAMADOKTER'))
                ->where('dok.STATUS',1)
                ->get();

        $dpjp = DB::table('master.dokter AS dok')
                ->join('master.pegawai as peg', function ($join) {
                    $join->on('peg.NIP', '=', 'dok.NIP')
                        ->where('peg.STATUS', 1)
                        ->where('peg.GELAR_BELAKANG', 'LIKE', 'Sp%')
                        ->orWhere('peg.GELAR_BELAKANG', 'LIKE', 'SP%');
                })
                ->select(
                    'dok.ID',
                    DB::raw('master.getNamaLengkapPegawai(dok.NIP) AS NAMADOKTER')
                )
                ->where('dok.STATUS', 1)
                ->distinct()
                ->get();

        $riwayat_alergi = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 180)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $usia_kehamilan = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 299)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $jenis_persalinan = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 300)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $penyulit = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 301)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $jenis_kelamin = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 2)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $penolong = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 303)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $tempat = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 304)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $keadaan_sat_ini = DB::table('master.referensi')
            ->select('ID', 'DESKRIPSI')
            ->where('JENIS', 302)
            ->where('STATUS', 1)
            ->orderBy('TABEL_ID', 'ASC')
            ->get();

        $usia = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',192)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $usia_epfra = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',199)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $jk = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',193)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $cara_keluar = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',45)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $keadaan_keluar = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',46)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $frekuensi_obat = DB::table('master.frekuensi_aturan_resep')
                ->select('ID','FREKUENSI')
                ->where('STATUS',1)
                ->orderBy('ID','ASC')
                ->get();

        $rute_obat = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',217)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $jenis_ruang = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',242)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $jenis_perawatan = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',243)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $jenis_alergi = DB::table('master.referensi')
                ->select('ID','DESKRIPSI')
                ->where('JENIS',180)
                ->where('STATUS',1)
                ->orderBy('TABEL_ID','ASC')
                ->get();

        $jenisBarthel = [
            232 => 'Mengendalikan rangsang defekasi',
            233 => 'Mengendalikan rangsang berkemih',
            234 => 'Membersihkan diri (seka muka, sisir rambut, sikat gigi)',
            235 => 'Penggunaan jamban, masuk dan keluar',
            236 => 'Makan',
            237 => 'Berubah sikap dari berbaring ke duduk',
            238 => 'Berpindah/berjalan',
            239 => 'Memakai baju',
            240 => 'Naik turun tangga',
            241 => 'Mandi',
        ];

        $referensiBarthel = DB::table('master.referensi')
            ->whereIn('JENIS', array_keys($jenisBarthel))
            ->where('STATUS', 1)
            ->orderBy('JENIS')
            ->orderBy('ID')
            ->get()
            ->groupBy('JENIS');

        return [
            'kunjungan' => $kunjungan,
            'tingkat_kesadaran' => $tingkat_kesadaran,
            'pasien' => $pasien,
            'dokter' => $dokter,
            'dpjp' => $dpjp,
            'riwayat_alergi' => $riwayat_alergi,
            'usia_kehamilan' => $usia_kehamilan,
            'jenis_persalinan' => $jenis_persalinan,
            'penyulit' => $penyulit,
            'jenis_kelamin' => $jenis_kelamin,
            'penolong' => $penolong,
            'tempat' => $tempat,
            'keadaan_sat_ini' => $keadaan_sat_ini,
            'usia' => $usia,
            'usia_epfra' => $usia_epfra,
            'jk' => $jk,
            'cara_keluar' => $cara_keluar,
            'keadaan_keluar' => $keadaan_keluar,
            'frekuensi_obat' => $frekuensi_obat,
            'rute_obat' => $rute_obat,
            'jenis_ruang' => $jenis_ruang,
            'jenis_perawatan' => $jenis_perawatan,
            'jenis_alergi' => $jenis_alergi,
            'jenisBarthel' => $jenisBarthel,
            'referensiBarthel' => $referensiBarthel,
        ];
    }

    private function formInputIdentification($kunjungan)
    {
        $getData = DB::table('pendaftaran.kunjungan AS pk')
            ->select(
                'pk.NOMOR AS NOKUNJUNGAN',
                'pk.MASUK AS TGLMASUK'
            )
            ->where('pk.NOMOR', $kunjungan)
            ->where('pk.STATUS', '!=', 0)
            ->orderBy('pk.MASUK', 'DESC')
            ->first();

        // if (!$getData) {
        //     return null;
        // }

        return [
            'inputdate' => $getData?->TGLMASUK,
        ];
    }

    public function cekKunjungan($KUNJUNGAN)
    {
        // Ambil kunjungan sekarang
        $sekarang = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin('pendaftaran.pendaftaran AS pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->where('pk.NOMOR', $KUNJUNGAN)
            ->select('pk.*', 'pp.NORM')
            ->first();

        // Jika kunjungan tidak ditemukan
        if (!$sekarang) {
            return response()->json([
                'status' => false,
                'notif' => null,
                'message' => 'Data kunjungan tidak ditemukan.'
            ], 404);
        }

        /*
        * Hanya tampilkan notif untuk ruangan
        * yang diawali 10201 atau 10207
        */
        $ruangan = (string) $sekarang->RUANGAN;

        if (
            !str_starts_with($ruangan, '10201') &&
            !str_starts_with($ruangan, '10207')
        ) {
            return response()->json([
                'status' => true,
                'notif' => null
            ]);
        }

        /*
        * Cari kunjungan sebelumnya
        */
        $duluQuery = DB::table('pendaftaran.kunjungan AS pk')
            ->leftJoin('pendaftaran.pendaftaran AS pp', 'pp.NOMOR', '=', 'pk.NOPEN')
            ->where('pk.DPJP', $sekarang->DPJP)
            ->where('pk.NOMOR', '!=', $KUNJUNGAN)
            ->where('pk.MASUK', '<', $sekarang->MASUK)
            ->whereIn('pk.STATUS', [1, 2])
            ->where('pp.NORM', $sekarang->NORM);

        /*
        * Kelompok ruangan harus sama:
        *
        * 10201xxx -> hanya mencari 10201xxx
        * 10207xxx -> hanya mencari 10207xxx
        */
        if (str_starts_with($ruangan, '10201')) {

            $duluQuery->where('pk.RUANGAN', 'like', '10201%');

        } elseif (str_starts_with($ruangan, '10207')) {

            $duluQuery->where('pk.RUANGAN', 'like', '10207%');
        }

        $dulu = $duluQuery
            ->orderBy('pk.MASUK', 'DESC')
            ->first();

        // print_r($dulu);
        // die();

        $btn_style = 'primary';
        $isiCppt = false;

        // Belum pernah ada kunjungan sebelumnya
        if (!$dulu) {
            return response()->json([
                'status' => true,
                'btn_style' => $btn_style,
                'isi_cppt' => $isiCppt,
                'notif' => 'Belum ada riwayat kunjungan sebelumnya di tujuan poliklinik dan dokter yang sama, silahkan mengisi pengkajian awal pasien.'
            ]);
        }

        // Hitung selisih hari
        $tanggalSekarang = Carbon::parse($sekarang->MASUK)->startOfDay();
        $tanggalDulu     = Carbon::parse($dulu->MASUK)->startOfDay();

        $selisihHari = $tanggalDulu->diffInDays($tanggalSekarang);

        $periksaTanggalSebelum = Carbon::parse($dulu->MASUK)->translatedFormat('d F Y');

        if ($selisihHari <= 30) {

            $btn_style = 'warning';
            $isiCppt = true;
            $notif = "Kunjungan pasien kurang dari 30 hari (Periksa Poliklinik sebelumnya pada {$periksaTanggalSebelum}), silahkan melakukan pengisian di CPPT.";

        } else {

            $notif = 'Kunjungan lebih dari 30 hari, silahkan mengisi pengkajian awal pasien.';
        }

        return response()->json([
            'status' => true,
            'notif' => $notif,
            'btn_style' => $btn_style,
            'isi_cppt' => $isiCppt,
            'selisih_hari' => $selisihHari
        ]);
    }
}

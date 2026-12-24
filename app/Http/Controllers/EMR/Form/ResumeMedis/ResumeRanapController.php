<?php

namespace App\Http\Controllers\EMR\Form\ResumeMedis;

use App\Http\Controllers\Controller;
use App\Services\LibreOfficeService;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRGdImagePNG;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Element\TextRun;
use Illuminate\Support\Facades\Log;
use App\Helpers\ImageHelper;
use App\Helpers\FormatTeksDokumen;
use Carbon\Carbon;
use Throwable;
use Storage;

use App\Http\Controllers\EMR\Form\AddOnPengkajianController;

class ResumeRanapController extends Controller
{
    protected LibreOfficeService $libreOffice;

    public function __construct(LibreOfficeService $libreOffice)
    {
        $this->libreOffice = $libreOffice;
    }

    /**
     * Batas maksimal ukuran tanda tangan pada dokumen Word (pixel).
     * Rasio gambar selalu dipertahankan.
     */
    private const TTD_DPJP_MAX_WIDTH  = 80;
    private const TTD_DPJP_MAX_HEIGHT = 45;

    private const TTD_PASIEN_MAX_WIDTH  = 70;
    private const TTD_PASIEN_MAX_HEIGHT = 40;

    private const TTD_QR_SIZE = 60;

    /**
     * Nama tabel Resume Rawat Inap.
     * Jika tabel berada di database/schema tertentu,
     * sesuaikan nama tabel ini.
     */
    private const TABLE = 'simrspku_klaim.resume_rawat_inap';

    /**
     * Field formulir yang disimpan ke database.
     */
    private const FIELDS = [
        'indikasi',
        'rps',
        'rpd',
        'rpm',
        'ra',
        'pemeriksaan_fisik',
        'diagnosa_utama',
        'diagnosa_sekunder',
        'diagnosa_dokter_icd10',
        'diagnosa_perawat',
        'diagnosa_dokter_icd9',
        'terapi',
        'kondisi_keluar',
        'cara_keluar',
        'ku_td_up',
        'ku_td_down',
        'ku_nafas',
        'ku_tk',
        'ku_sn',
        'ku_nadi',
        'ku_suhu',
        'layanan_lanjutan',
        'edukasi',
    ];

    /*
    |--------------------------------------------------------------------------
    | CEK STATUS FINAL RESUME
    |--------------------------------------------------------------------------
    */
    private function pastikanResumeBelumFinal($kunjungan): void
    {
        $resume = DB::table(self::TABLE)
            ->where('kunjungan', $kunjungan)
            ->where('status', 1)
            ->orderByDesc('id')
            ->first();

        abort_if(
            $resume && (int) $resume->final === 1,
            423,
            'Resume Medis sudah difinalisasi. Silakan lakukan Batal Final terlebih dahulu.'
        );
    }

    /**
     * ==========================================================
     * GET TANDA TANGAN PASIEN / KELUARGA
     * ==========================================================
     *
     * GET:
     * /api/v2/emr/resume/ranap/{kunjungan}/ttd-pasien
     */
    public function getTandaTanganPasien($kunjungan)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pengguna tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        try {
            $signature = DB::table('simrspku_klaim.tanda_tangan')
                ->where('kunjungan', $kunjungan)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->first();

            if (!$signature) {
                return response()->json([
                    'success' => true,
                    'exists' => false,
                    'data' => null,
                ]);
            }

            $disk = Storage::disk('public');

            $signatureUrl = $disk->exists($signature->signature_path)
                ? $disk->url($signature->signature_path)
                : null;

            return response()->json([
                'success' => true,
                'exists' => true,
                'data' => [
                    'id' => $signature->id,
                    'kunjungan' => $signature->kunjungan,
                    'nama_pihak' => $signature->nama_pihak ?? '',
                    'signature_path' => $signature->signature_path,
                    'signature' => $signatureUrl,
                    'created_at' => $signature->created_at,
                    'updated_at' => $signature->updated_at,
                ],
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil tanda tangan pasien.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
    /**
     * ==========================================================
     * SIMPAN / UPDATE TANDA TANGAN PASIEN / KELUARGA
     * ==========================================================
     *
     * POST:
     * /api/v2/emr/resume/ranap/{kunjungan}/ttd-pasien
     */
    public function simpanTandaTanganPasien(Request $request, $kunjungan)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pengguna tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $validated = $request->validate([
            'nama_pihak' => 'required|string|max:255',
            'signature' => 'required|string',
        ]);

        /*
        |--------------------------------------------------------------------------
        | 1. CEK RESUME DAN STATUS FINAL
        |--------------------------------------------------------------------------
        */

        $resume = DB::table(self::TABLE)
            ->where('kunjungan', $kunjungan)
            ->where('status', 1)
            ->orderByDesc('id')
            ->first();

        // Resume belum tersedia atau belum dibuat,
        // tanda tangan pasien/keluarga tetap diperbolehkan.

        if ($resume && (int) ($resume->final ?? 0) === 1) {
            return response()->json([
                'success' => false,
                'message' => 'Resume Medis sudah difinalisasi. Batalkan finalisasi terlebih dahulu untuk memperbarui TTE.',
            ], 423);
        }

        /*
        |--------------------------------------------------------------------------
        | 2. VALIDASI BASE64 PNG
        |--------------------------------------------------------------------------
        */

        $signatureData = $validated['signature'];

        if (!preg_match(
            '/^data:image\/png;base64,(.+)$/',
            $signatureData,
            $matches
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Format tanda tangan tidak valid.',
            ], 422);
        }

        $binary = base64_decode($matches[1], true);

        if ($binary === false || strlen($binary) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Data gambar tanda tangan tidak dapat dibaca.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. VALIDASI GAMBAR
        |--------------------------------------------------------------------------
        */

        $imageInfo = @getimagesizefromstring($binary);

        if (
            !$imageInfo ||
            $imageInfo[2] !== IMAGETYPE_PNG
        ) {
            return response()->json([
                'success' => false,
                'message' => 'File tanda tangan harus berupa gambar PNG.',
            ], 422);
        }

        // Batas ukuran gambar 2 MB
        if (strlen($binary) > 2 * 1024 * 1024) {
            return response()->json([
                'success' => false,
                'message' => 'Ukuran gambar tanda tangan terlalu besar.',
            ], 422);
        }

        // Crop otomatis area transparan TTD pasien
        $binary = ImageHelper::trimTransparentPng($binary);

        /*
        |--------------------------------------------------------------------------
        | 4. GENERATE FILE
        |--------------------------------------------------------------------------
        */

        $disk = Storage::disk('public');

        $timestamp = time();
        $userId = Auth::id();

        $filename = "ttd_{$userId}_{$timestamp}.png";
        $path = "signatures/pasien/{$filename}";

        while ($disk->exists($path)) {
            $timestamp++;
            $filename = "ttd_{$userId}_{$timestamp}.png";
            $path = "signatures/pasien/{$filename}";
        }

        $saved = $disk->put($path, $binary);

        if (!$saved) {
            return response()->json([
                'success' => false,
                'message' => 'File tanda tangan gagal disimpan.',
            ], 500);
        }

        /*
        |--------------------------------------------------------------------------
        | 5. DATABASE TRANSACTION
        |--------------------------------------------------------------------------
        */

        try {

            DB::transaction(function () use (
                $kunjungan,
                $path,
                $validated,
                $timestamp,
                $userId
            ) {

                $now = now();

                /*
                * Soft delete TTE aktif sebelumnya.
                * Histori lama tetap dipertahankan.
                */
                DB::table('simrspku_klaim.tanda_tangan')
                    ->where('kunjungan', $kunjungan)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => $now,
                        'updated_at' => $now,
                    ]);

                /*
                * Insert TTE terbaru.
                */
                DB::table('simrspku_klaim.tanda_tangan')
                    ->insert([
                        'kunjungan' => $kunjungan,
                        'signature_path' => $path,
                        'nama_pihak' => trim($validated['nama_pihak']),
                        'created_at' => $now,
                        'updated_at' => $now,
                        'deleted_at' => null,
                        'user' => $userId,
                    ]);
            });

        } catch (Throwable $e) {

            // Database gagal, hapus file yang baru dibuat.
            $disk->delete($path);

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan tanda tangan pasien.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        /*
        |--------------------------------------------------------------------------
        | 6. RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,
            'message' => 'Tanda tangan pasien/keluarga berhasil disimpan.',
            'data' => [
                'kunjungan' => $kunjungan,
                'nama_pihak' => trim($validated['nama_pihak']),
                'signature' => $disk->url($path),
                'signature_path' => $path,
                'signature_tanggal' => now()->format('d-m-Y H:i'),
                'signature_user' => $userId,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DIAGNOSA ICD-10 - RESUME RANAP
    |--------------------------------------------------------------------------
    */
    public function getDiagnosisResume($kunjungan)
    {
        $addOn = app(AddOnPengkajianController::class);

        return $addOn->getDiagnosis($kunjungan);
    }

    public function simpanDiagnosisResume(Request $request, $kunjungan)
    {
        $this->pastikanResumeBelumFinal($kunjungan);

        $addOn = app(AddOnPengkajianController::class);

        return $addOn->simpanDiagnosis($request, $kunjungan);
    }

    public function hapusDiagnosisResume($kunjungan, $id)
    {
        $this->pastikanResumeBelumFinal($kunjungan);

        $addOn = app(AddOnPengkajianController::class);

        return $addOn->hapusDiagnosis($kunjungan, $id);
    }

    /**
     * ==========================================================
     * JADIKAN DIAGNOSIS UTAMA - ICD-10 RESUME RANAP
     * ==========================================================
     */
    public function jadikanDiagnosisUtamaResume($kunjungan, $id)
    {
        $this->pastikanResumeBelumFinal($kunjungan);

        if (!is_numeric($id)) {
            return response()->json([
                'success' => false,
                'message' => 'ID diagnosis tidak valid.',
            ], 422);
        }

        try {

            $result = DB::transaction(function () use ($kunjungan, $id) {

                $nopen = DB::table('pendaftaran.kunjungan')
                    ->where('NOMOR', $kunjungan)
                    ->value('NOPEN');

                if (!$nopen) {
                    abort(404, 'Data kunjungan tidak ditemukan.');
                }

                // Ambil diagnosis yang dipilih
                $diagnosis = DB::table('medicalrecord.diagnosa')
                    ->where('ID', $id)
                    ->where('NOPEN', $nopen)
                    ->where('STATUS', 1)
                    ->where('INA_GROUPER', 1)
                    ->first();

                if (!$diagnosis) {
                    abort(404, 'Diagnosis tidak ditemukan atau tidak aktif.');
                }

                // Kunci seluruh diagnosis INA Grouper aktif
                $diagnosas = DB::table('medicalrecord.diagnosa')
                    ->where('NOPEN', $nopen)
                    ->where('STATUS', 1)
                    ->where('INA_GROUPER', 1)
                    ->lockForUpdate()
                    ->get();

                // Tahap 1: Jadikan diagnosis terpilih sebagai utama terlebih dahulu
                DB::table('medicalrecord.diagnosa')
                    ->where('ID', $id)
                    ->where('NOPEN', $nopen)
                    ->where('STATUS', 1)
                    ->where('INA_GROUPER', 1)
                    ->update([
                        'UTAMA' => 1,
                    ]);

                // Tahap 2: Ubah seluruh diagnosis lainnya menjadi sekunder
                foreach ($diagnosas as $diagnosa) {

                    if ((int) $diagnosa->ID === (int) $id) {
                        continue;
                    }

                    DB::table('medicalrecord.diagnosa')
                        ->where('ID', $diagnosa->ID)
                        ->where('NOPEN', $nopen)
                        ->where('STATUS', 1)
                        ->where('INA_GROUPER', 1)
                        ->update([
                            'UTAMA' => 2,
                        ]);
                }

                // Ambil hasil akhir
                $diagnosasAfter = DB::table('medicalrecord.diagnosa')
                    ->where('NOPEN', $nopen)
                    ->where('STATUS', 1)
                    ->where('INA_GROUPER', 1)
                    ->get();

                $jumlahUtama = $diagnosasAfter
                    ->where('UTAMA', 1)
                    ->count();

                if ($jumlahUtama !== 1) {
                    throw new \RuntimeException(
                        "Validasi gagal. Jumlah diagnosis utama: {$jumlahUtama}"
                    );
                }

                return [
                    'nopen' => $nopen,
                    'id_utama' => (int) $id,
                    'jumlah_utama' => $jumlahUtama,
                    'diagnosas_before' => $diagnosas,
                    'diagnosas_after' => $diagnosasAfter,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Diagnosis utama berhasil diperbarui.',
                'data' => $result,
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah diagnosis utama.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], $e instanceof \Symfony\Component\HttpKernel\Exception\HttpException
                ? $e->getStatusCode()
                : 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | TINDAKAN ICD-9-CM - RESUME RANAP
    |--------------------------------------------------------------------------
    */
    public function getProsedurResume($kunjungan)
    {
        $addOn = app(AddOnPengkajianController::class);

        return $addOn->getProsedur($kunjungan);
    }

    public function simpanProsedurResume(Request $request, $kunjungan)
    {
        $this->pastikanResumeBelumFinal($kunjungan);

        $addOn = app(AddOnPengkajianController::class);

        return $addOn->simpanProsedur($request, $kunjungan);
    }

    public function hapusProsedurResume($kunjungan, $id)
    {
        $this->pastikanResumeBelumFinal($kunjungan);

        $addOn = app(AddOnPengkajianController::class);

        return $addOn->hapusProsedur($kunjungan, $id);
    }

    // GET RESUME RAWAT INAP
    public function getData(Request $request, $kunjungan)
    {
        try {

            // ==========================================================
            // 1. KUNJUNGAN UTAMA / KUNJUNGAN YANG SEDANG DIBUKA
            // ==========================================================

            $kunjunganUtama = DB::table('pendaftaran.kunjungan as pk')
                ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                ->join('master.dokter as dr', function ($join) {
                    $join->on('dr.ID', '=', 'pk.DPJP')
                        ->where('dr.STATUS', 1);
                })
                ->where('pk.NOMOR', $kunjungan)
                ->where('pk.STATUS', '!=', 0)
                ->where('pp.STATUS', '!=', 0)
                ->select(
                    'pk.NOMOR',
                    'pk.NOPEN',
                    'pk.RUANGAN',
                    'pp.NORM',
                    'pp.TANGGAL as TANGGAL_PENDAFTARAN',
                    'dr.NIP as NIP_DOKTER'
                )
                ->first();

            if (!$kunjunganUtama) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data kunjungan Rawat Inap tidak ditemukan.',
                    'data' => null,
                    'old' => collect(),
                    'ref' => [],
                ], 404);
            }

            // ==========================================================
            // 2. IDENTIFIKASI KUNJUNGAN NEONATUS
            // ==========================================================
            $RUANGAN_NICU = '102030203';
            $RUANGAN_KEBIDANAN = '102030106';

            $isKunjunganNICU = (string) $kunjunganUtama->RUANGAN === $RUANGAN_NICU;
            $isKunjunganKebidanan = (string) $kunjunganUtama->RUANGAN === $RUANGAN_KEBIDANAN;

            // Default neonatal hanya untuk kunjungan NICU.
            // Kunjungan Kebidanan akan ditentukan setelah pencarian
            // kunjungan NICU sebelumnya selesai.
            $isNeonatal = $isKunjunganNICU;

            $kunjunganNeonatus = null;
            $kunjunganMutasiKebidanan = null;

            // ==========================================================
            // 3. JIKA KUNJUNGAN NICU, CEK APAKAH SUDAH DIMUTASI KE KEBIDANAN
            // ==========================================================

            if ($isKunjunganNICU) {

                $kunjunganMutasiKebidanan = DB::table('pendaftaran.kunjungan as pk')
                    ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                    ->join('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
                    ->leftJoin('master.dokter as dr', function ($join) {
                        $join->on('dr.ID', '=', 'pk.DPJP')
                            ->where('dr.STATUS', 1);
                    })
                    ->where('pp.NORM', $kunjunganUtama->NORM)
                    ->where('pk.RUANGAN', $RUANGAN_KEBIDANAN)
                    ->where('pk.STATUS', '!=', 0)
                    ->where('pp.STATUS', '!=', 0)
                    ->where('pp.TANGGAL', '>=', $kunjunganUtama->TANGGAL_PENDAFTARAN)
                    ->orderBy('pp.TANGGAL', 'DESC')
                    ->orderBy('pk.NOMOR', 'DESC')
                    ->select(
                        'pk.NOMOR',
                        'pk.RUANGAN',
                        'pp.TANGGAL',
                        'ru.DESKRIPSI as NAMA_RUANGAN',
                        'dr.NIP as NIP_DOKTER',
                        DB::raw('master.getNamaLengkapPegawai(dr.NIP) as NAMADOKTER')
                    )
                    ->first();

                if ($kunjunganMutasiKebidanan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pasien telah dimutasi ke ruangan Kebidanan, pengisian Resume Rawat Inap dilakukan di Kebidanan.',
                        'code' => 'NEONATAL_MUTATED_TO_KEBIDANAN',
                        'kunjungan_kebidanan' => $kunjunganMutasiKebidanan->NOMOR,
                        'detail_kunjungan' => [
                            'ruangan' => $kunjunganMutasiKebidanan->NAMA_RUANGAN,
                            'tanggal' => Carbon::parse($kunjunganMutasiKebidanan->TANGGAL)
                                ->timezone('Asia/Jakarta')
                                ->format('d-m-Y H:i'),
                            'dpjp' => $kunjunganMutasiKebidanan->NAMADOKTER ?? 'DPJP tidak tersedia',
                        ],
                    ], 409);
                }

                // Bayi masih berada di NICU.
                // Semua data sumber neonatus menggunakan kunjungan NICU.
                $kunjunganNeonatus = (object) [
                    'NOMOR' => $kunjunganUtama->NOMOR,
                    'NOPEN' => $kunjunganUtama->NOPEN,
                    'RUANGAN' => $RUANGAN_NICU,
                ];
            }

            // ==========================================================
            // 4. JIKA KUNJUNGAN KEBIDANAN, CEK KUNJUNGAN NICU SEBELUMNYA
            // ==========================================================

            if ($isKunjunganKebidanan) {

                $kunjunganNeonatus = DB::table('pendaftaran.kunjungan as pk')
                    ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                    ->where('pp.NORM', $kunjunganUtama->NORM)
                    ->where('pk.RUANGAN', $RUANGAN_NICU)
                    ->where('pk.STATUS', '!=', 0)
                    ->where('pp.STATUS', '!=', 0)
                    ->where('pp.TANGGAL', '<=', $kunjunganUtama->TANGGAL_PENDAFTARAN)
                    ->orderBy('pp.TANGGAL', 'DESC')
                    ->orderBy('pk.NOMOR', 'DESC')
                    ->select(
                        'pk.NOMOR',
                        'pk.NOPEN',
                        'pk.RUANGAN'
                    )
                    ->first();

                if ($kunjunganNeonatus) {

                    // ==================================================
                    // KASUS 1:
                    // KEBIDANAN DENGAN RIWAYAT NICU
                    // PERTAHANKAN MEKANISME NEONATAL
                    // ==================================================

                    $isNeonatal = true;

                } else {

                    // ==================================================
                    // KASUS 2:
                    // KEBIDANAN TANPA RIWAYAT NICU
                    // GUNAKAN MEKANISME RAWAT INAP BIASA
                    // DARI POLI / RAWAT DARURAT
                    // ==================================================

                    $isNeonatal = false;

                    $kunjunganNeonatus = null;
                }
            }

            // ==========================================================
            // 5. TENTUKAN KUNJUNGAN SUMBER DATA
            // ==========================================================
            $kunjunganPoli = null;
            $kunjunganSumber = null;
            $pilihanKunjunganPoli = [];
            $showSelectorPoli = false;

            // Neonatus: sumber data khusus dari NICU.
            if ($isNeonatal) {

                $kunjunganPoli = $kunjunganNeonatus;
                $kunjunganSumber = $kunjunganNeonatus;

            } else {

                // ======================================================
                // PASIEN UMUM: CARI KUNJUNGAN POLI / IGD
                // ======================================================
                // Ambil kunjungan terakhir antara Poli dan IGD
                // sebelum tanggal Rawat Inap.
                $kunjunganTerakhir = DB::table('pendaftaran.kunjungan as pk')
                    ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                    ->join('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
                    ->leftJoin('master.dokter as dr', function ($join) {
                        $join->on('dr.ID', '=', 'pk.DPJP')
                            ->where('dr.STATUS', 1);
                    })
                    ->where('pp.NORM', $kunjunganUtama->NORM)
                    ->where('pp.STATUS', '!=', 0)
                    ->where('pk.STATUS', '!=', 0)
                    ->whereIn('ru.JENIS_KUNJUNGAN', [1, 2])
                    ->where('pp.TANGGAL', '<=', $kunjunganUtama->TANGGAL_PENDAFTARAN)
                    ->orderBy('pp.TANGGAL', 'DESC')
                    ->orderBy('pk.NOMOR', 'DESC')
                    ->select(
                        'pk.*',
                        'ru.JENIS_KUNJUNGAN',
                        'ru.DESKRIPSI as NAMA_RUANGAN',
                        'dr.NIP as NIP_DOKTER',
                        DB::raw('master.getNamaLengkapPegawai(dr.NIP) as NAMADOKTER'),
                        'pp.TANGGAL as TANGGAL_KUNJUNGAN'
                    )
                    ->first();

                if (!$kunjunganTerakhir) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data kunjungan Poli / Rawat Darurat tidak ditemukan.',
                        'data' => null,
                        'old' => collect(),
                        'ref' => [],
                    ], 404);
                }

                // ======================================================
                // JIKA KUNJUNGAN TERAKHIR ADALAH POLI
                // TAMPILKAN PILIHAN KUNJUNGAN DALAM 30 HARI
                // ======================================================

                if ((int) $kunjunganTerakhir->JENIS_KUNJUNGAN === 1) {

                    // Batas awal pencarian:
                    // 30 hari kalender sebelum tanggal masuk Rawat Inap.
                    $tanggalAwalPoli = Carbon::parse(
                        $kunjunganUtama->TANGGAL_PENDAFTARAN
                    )
                        ->timezone('Asia/Jakarta')
                        ->startOfDay()
                        ->subDays(30);

                    // Ambil kunjungan Poli dalam rentang 30 hari
                    // sebelum tanggal masuk Rawat Inap.
                    $daftarKunjunganPoli = DB::table('pendaftaran.kunjungan as pk')
                        ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                        ->join('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
                        ->leftJoin('master.dokter as dr', function ($join) {
                            $join->on('dr.ID', '=', 'pk.DPJP')
                                ->where('dr.STATUS', 1);
                        })
                        ->where('pp.NORM', $kunjunganUtama->NORM)
                        ->where('pp.STATUS', '!=', 0)
                        ->where('pk.STATUS', '!=', 0)
                        ->where('ru.JENIS_KUNJUNGAN', 1)
                        ->whereBetween('pp.TANGGAL', [
                            $tanggalAwalPoli,
                            Carbon::parse($kunjunganUtama->TANGGAL_PENDAFTARAN)
                                ->timezone('Asia/Jakarta'),
                        ])
                        ->orderBy('pp.TANGGAL', 'DESC')
                        ->orderBy('pk.NOMOR', 'DESC')
                        ->select(
                            'pk.NOMOR',
                            'pk.NOPEN',
                            'pk.RUANGAN',
                            'ru.DESKRIPSI as NAMA_RUANGAN',
                            'dr.NIP as NIP_DOKTER',
                            DB::raw('master.getNamaLengkapPegawai(dr.NIP) as NAMADOKTER'),
                            'pp.TANGGAL as TANGGAL_KUNJUNGAN'
                        )
                        ->get();

                    // ==================================================
                    // TENTUKAN KUNJUNGAN POLI YANG DIGUNAKAN
                    // ==================================================

                    if ($daftarKunjunganPoli->isNotEmpty()) {

                        // Default menggunakan kunjungan Poli paling baru
                        // yang tersedia dalam rentang 30 hari.
                        $nomorPoliDefault = $daftarKunjunganPoli->first()->NOMOR;

                        $nomorPoliTerpilih = $request->query(
                            'kunjungan_poli',
                            $nomorPoliDefault
                        );

                        // Validasi pilihan agar hanya kunjungan Poli
                        // dalam rentang 30 hari yang dapat digunakan.
                        $kunjunganPoli = $daftarKunjunganPoli->first(
                            fn ($item) =>
                                (string) $item->NOMOR === (string) $nomorPoliTerpilih
                        );

                        if (!$kunjunganPoli) {
                            return response()->json([
                                'success' => false,
                                'message' => 'Kunjungan Poli yang dipilih tidak valid atau berada di luar rentang 30 hari sebelum Rawat Inap.',
                                'data' => null,
                                'old' => collect(),
                                'ref' => [],
                            ], 422);
                        }

                        // Siapkan data pilihan untuk Select.
                        $pilihanKunjunganPoli = $daftarKunjunganPoli
                            ->map(fn ($item) => [
                                'nomor' => $item->NOMOR,
                                'ruangan' => $item->NAMA_RUANGAN,
                                'tanggal' => Carbon::parse($item->TANGGAL_KUNJUNGAN)
                                    ->timezone('Asia/Jakarta')
                                    ->format('d-m-Y H:i'),
                            ])
                            ->values()
                            ->all();

                        // Selector hanya muncul jika ada lebih dari satu Poli.
                        $showSelectorPoli = $daftarKunjunganPoli->count() > 1;

                    } else {

                        // Jika tidak ada kunjungan Poli dalam 30 hari,
                        // gunakan kunjungan terakhir yang sudah ditemukan.
                        $kunjunganPoli = $kunjunganTerakhir;

                        $pilihanKunjunganPoli = [];
                        $showSelectorPoli = false;
                    }

                } else {

                    // ==================================================
                    // JIKA KUNJUNGAN TERAKHIR ADALAH IGD
                    // TETAP GUNAKAN OTOMATIS TANPA SELECTOR
                    // ==================================================

                    $kunjunganPoli = $kunjunganTerakhir;

                    $pilihanKunjunganPoli = [];
                    $showSelectorPoli = false;
                }

            }

            // ==========================================================
            // 6. IDENTIFIKASI IGD / POLI
            // ==========================================================

            $isRadar = !$isNeonatal
                && str_starts_with(
                    (string) ($kunjunganPoli->RUANGAN ?? ''),
                    '10202'
                );

            // Kunjungan untuk data RPM.
            // Pada neonatus, RPM tetap dari kunjungan aktif.
            // Pada pasien umum, mengikuti kunjungan sumber sebelumnya.
            $kunjunganRPM = $isNeonatal
                ? $kunjunganUtama
                : $kunjunganPoli;

            // Kunjungan untuk data TTV / kondisi umum.
            // Selalu menggunakan kunjungan aktif.
            $kunjunganTTV = $kunjunganUtama;

            // ==========================================================
            // 7. KOLEKSI DATA RESUME
            // ==========================================================
            $old = collect();

            // ==========================================================
            // INDIKASI RAWAT INAP
            // ==========================================================

            if ($isNeonatal) {

                $indikasiRawatInap = 'Bayi Baru Lahir';

            } else {

                /*
                |--------------------------------------------------------------------------
                | 1. PRIORITAS PERTAMA: PERENCANAAN RAWAT INAP
                |--------------------------------------------------------------------------
                |
                | Ambil indikasi berdasarkan kunjungan Poli / IGD yang dipilih.
                | Jika record ditemukan, gunakan kolom INDIKASI.
                |
                */

                $perencanaan_ri = DB::table('medicalrecord.perencanaan_rawat_inap')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first(['ID', 'INDIKASI']);

                if ($perencanaan_ri) {

                    // Jika record perencanaan tersedia, gunakan INDIKASI
                    // dari perencanaan tersebut.
                    $indikasiRawatInap = trim(
                        (string) ($perencanaan_ri->INDIKASI ?? '')
                    );

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | 2. FALLBACK: KRITERIA TAMBAHAN TRIASE
                    |--------------------------------------------------------------------------
                    |
                    | Hanya digunakan apabila record perencanaan rawat inap
                    | belum tersedia pada kunjungan Poli / IGD.
                    |
                    */

                    $triageATS = DB::table('medicalrecord.triage')
                        ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                        ->whereIn('STATUS', [1, 2])
                        ->orderByDesc('ID')
                        ->first(['KRITERIA_TAMBAHAN']);

                    $mapIndikasiRawatInap = [
                        'ancaman_nyawa' => 'Mengancam nyawa, membahayakan diri dan orang lain/lingkungan',
                        'gangguan_jalan_napas' => 'Adanya gangguan pada jalan napas, pernapasan, dan sirkulasi',
                        'penurunan_kesadaran' => 'Adanya penurunan kesadaran',
                        'gangguan_hemodinamik' => 'Adanya gangguan hemodinamik',
                        'tindakan_segera' => 'Memerlukan tindakan segera',
                        'tidak_memenuhi_kriteria' => 'Tidak memenuhi kriteria Gawat Darurat',
                    ];

                    $rawIndikasi = $triageATS->KRITERIA_TAMBAHAN ?? null;

                    $kodeIndikasiTerpilih = is_array($rawIndikasi)
                        ? $rawIndikasi
                        : json_decode((string) $rawIndikasi, true);

                    $indikasiRawatInap = collect($mapIndikasiRawatInap)
                        ->filter(
                            fn ($label, $kode) =>
                                is_array($kodeIndikasiTerpilih)
                                && in_array($kode, $kodeIndikasiTerpilih, true)
                        )
                        ->values()
                        ->implode(', ');
                }
            }

            // ==========================================================
            // RPS - RIWAYAT PENYAKIT SEKARANG
            // ==========================================================

            if ($isNeonatal) {

                // RPS dari Pengkajian Awal Medis Neonatus.
                // Tabel sesuai controller AnamnesisRI yang Anda lampirkan.
                $anamnesis = DB::table('medicalrecord.anamnesis')
                    ->where('KUNJUNGAN', $kunjunganNeonatus->NOMOR)
                    ->where('PENDAFTARAN', $kunjunganNeonatus->NOPEN)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('DESKRIPSI');

            } elseif ($isRadar) {

                $anamnesis = DB::table('medicalrecord.anamnesis')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('PENDAFTARAN', $kunjunganPoli->NOPEN)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('DESKRIPSI');

            } else {

                $anamnesis = DB::table('medicalrecord.cppt')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('JENIS', 1)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('SUBYEKTIF');
            }

            // ==========================================================
            // RPD - RIWAYAT PENYAKIT DAHULU
            // ==========================================================

            $rpp = DB::table('medicalrecord.rpp')
                ->where('KUNJUNGAN', $isNeonatal
                    ? $kunjunganNeonatus->NOMOR
                    : $kunjunganPoli->NOMOR
                )
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->first();

            // RIWAYAT PENGGUNAAN OBAT
            $rpm = DB::table('medicalrecord.riwayat_pemberian_obat as rpo')
                ->leftJoin('master.frekuensi_aturan_resep as far', function ($join) {
                    $join->on('rpo.FREKUENSI', '=', 'far.ID')
                        ->where('far.STATUS', 1);
                })
                ->leftJoin('master.referensi as ref_rute', function ($join) {
                    $join->on('rpo.RUTE', '=', 'ref_rute.ID')
                        ->where('ref_rute.JENIS', 217)
                        ->where('ref_rute.STATUS', 1);
                })
                ->select(
                    'rpo.*',
                    'far.FREKUENSI as FREKUENSI_NAMA',
                    'far.KETERANGAN as FREKUENSI_KETERANGAN',
                    'ref_rute.DESKRIPSI as RUTE_NAMA'
                )
                ->where('rpo.KUNJUNGAN', $kunjunganRPM->NOMOR)
                ->where('rpo.STATUS', 1)
                ->get();

            $riwayatPenggunaanObatText = $rpm->isNotEmpty()
                ? $rpm->sortBy('ID')
                    ->pluck('OBAT')
                    ->filter(fn($item) => $item !== null && $item !== '')
                    ->implode(', ')
                : '';

            // RIWAYAT ALERGI
            $ra = DB::table('medicalrecord.riwayat_alergi as ra')
                ->leftJoin('master.referensi as ref', function ($join) {
                    $join->on('ra.JENIS', '=', 'ref.ID')
                        ->where('ref.JENIS', 180)
                        ->where('ref.STATUS', 1);
                })
                ->join('pendaftaran.kunjungan as pk', 'ra.KUNJUNGAN', '=', 'pk.NOMOR')
                ->join('pendaftaran.pendaftaran as pp', 'pk.NOPEN', '=', 'pp.NOMOR')
                ->leftJoin('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
                ->leftJoin('aplikasi.pengguna as pe', 'pe.ID', '=', 'ra.OLEH')
                ->select(
                    'ra.*',
                    'ref.DESKRIPSI as JENIS_ALERGI',
                    'ru.DESKRIPSI as NAMA_RUANGAN',
                    DB::raw('master.getNamaLengkapPegawai(pe.NIP) as NAMA_USER')
                )
                ->where('pp.NORM', $kunjunganUtama->NORM)
                ->where('ra.STATUS', 1)
                ->get();

            $riwayatAlergiText = $ra->isNotEmpty()
                ? $ra->sortBy('JENIS')
                    ->map(function ($item) {
                        $jenisAlergi = trim((string) ($item->JENIS_ALERGI ?? ''));
                        $deskripsi = trim((string) ($item->DESKRIPSI ?? ''));

                        if ($jenisAlergi === '' && $deskripsi === '') {
                            return null;
                        }

                        return "{$jenisAlergi}: {$deskripsi}";
                    })
                    ->filter()
                    ->implode("\n")
                : '';

            //STATUS REPRODUKSI
            $statusReproduksiText = '';
            if (!$isNeonatal) {
                $statusReproduksiRow = DB::table('medicalrecord.sirmed_status_reproduksi')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first([
                        'KASUS_OBSTETRI_GINEKOLOGI',
                        'STATUS_REPRODUKSI',
                        'HPHT',
                        'SIKLUS',
                        'KB',
                        'HAMIL_GRAVIDA',
                        'HAMIL_PARITAS',
                        'HAMIL_ABORTUS',
                    ]);
                if (
                    $statusReproduksiRow &&
                    (int) $statusReproduksiRow->KASUS_OBSTETRI_GINEKOLOGI === 2
                ) {
                    $detail = match ((int) $statusReproduksiRow->STATUS_REPRODUKSI) {
                        1 => 'Hamil'
                            . ' (Gravida: ' . ($statusReproduksiRow->HAMIL_GRAVIDA ?: '-')
                            . ', Paritas: ' . ($statusReproduksiRow->HAMIL_PARITAS ?: '-')
                            . ', Abortus: ' . ($statusReproduksiRow->HAMIL_ABORTUS ?: '-') . ')',
                        0 => 'Tidak Hamil',
                        2 => 'HPHT: ' . ($statusReproduksiRow->HPHT ?: '-')
                            . ', Siklus: ' . ($statusReproduksiRow->SIKLUS ?: '-'),
                        3 => 'KB' . (
                            !empty($statusReproduksiRow->KB)
                                ? ': ' . $statusReproduksiRow->KB
                                : ''
                        ),
                        default => '',
                    };
                    $statusReproduksiText = 'Kasus Obstetri Ginekologi'
                        . ($detail !== '' ? '; ' . $detail : '');
                }
            }

            // TANDA VITAL
            $tandaVital = DB::table('medicalrecord.tanda_vital as ttv')
                ->leftJoin('master.referensi as refKesadaran', function ($join) {
                    // $join->on('ttv.TINGKAT_KESADARAN', '=', 'refKesadaran.SCORING')
                    $join->on('ttv.TINGKAT_KESADARAN', '=', 'refKesadaran.ID')
                        ->where('refKesadaran.JENIS', 179)
                        ->where('refKesadaran.STATUS', 1);
                })
                ->select(
                    'ttv.*',
                    'refKesadaran.DESKRIPSI as DESKRIPSI_TINGKAT_KESADARAN'
                )
                // ->where('ttv.KUNJUNGAN', $kunjunganPoli->NOMOR)
                ->where('ttv.KUNJUNGAN', $isNeonatal
                    ? $kunjunganNeonatus->NOMOR
                    : $kunjunganPoli->NOMOR
                )
                ->where('ttv.STATUS', 1)
                // ->orderByDesc('ttv.ID')
                ->orderBy('ttv.ID', 'asc')
                ->first();


            // FORMAT TANDA VITAL
            $ttvText = '';

            if ($tandaVital) {

                $ttv = $tandaVital;

                // ==================================================
                // TTV KHUSUS NEONATUS
                // Sumber: Pengkajian Awal Medis kunjungan NICU
                // ==================================================

                if ($isNeonatal) {

                    $frekuensiNadi = ($ttv->FREKUENSI_NADI ?? null) !== null
                        && $ttv->FREKUENSI_NADI !== ''
                        ? number_format((float) $ttv->FREKUENSI_NADI) . ' x/menit'
                        : '-';

                    $frekuensiNafas = ($ttv->FREKUENSI_NAFAS ?? null) !== null
                        && $ttv->FREKUENSI_NAFAS !== ''
                        ? number_format((float) $ttv->FREKUENSI_NAFAS) . ' x/menit'
                        : '-';

                    $suhu = ($ttv->SUHU ?? null) !== null
                        && $ttv->SUHU !== ''
                        ? $ttv->SUHU . ' °C'
                        : '-';

                    $spo2 = ($ttv->SATURASI_O2 ?? null) !== null
                        && $ttv->SATURASI_O2 !== ''
                        ? number_format((float) $ttv->SATURASI_O2, 0) . ' %'
                        : '-';

                    $ttvText = implode("\n", [
                        "Frekuensi Nadi : {$frekuensiNadi}",
                        "Frekuensi Nafas : {$frekuensiNafas}",
                        "Suhu : {$suhu}",
                        "SpO2 : {$spo2}",
                    ]);

                } else {

                    // ==================================================
                    // TTV PASIEN UMUM: PERTAHANKAN FORMAT SEBELUMNYA
                    // ==================================================

                    $frekuensiNadiCB = match ((int) ($ttv->FREKUENSI_NADI_CB ?? 0)) {
                        1 => 'Reguler',
                        2 => 'Ireguler',
                        default => '',
                    };

                    $frekuensiNafasCB = match ((int) ($ttv->FREKUENSI_NAFAS_CB ?? 0)) {
                        1 => 'Simetris',
                        2 => 'Asimetris',
                        default => '',
                    };

                    $jalanNafas = match ((int) ($ttv->JALAN_NAFAS ?? 0)) {
                        1 => 'Paten',
                        2 => 'Obstruksi Parsial',
                        3 => 'Obstruksi Total',
                        default => '',
                    };

                    $alatBantuNafas = match ((int) ($ttv->ALAT_BANTU_NAFAS ?? -1)) {
                        0 => 'Tidak',
                        1 => 'Ya',
                        default => '',
                    };

                    $kulit = match ((int) ($ttv->KULIT ?? 0)) {
                        1 => 'Normal',
                        2 => 'Jaundice',
                        3 => 'Akral Dingin',
                        4 => 'Sianotik',
                        5 => 'Berkeringat',
                        default => 'Normal',
                    };

                    $pupil = match ((int) ($ttv->PUPIL ?? 0)) {
                        1 => 'Isokor',
                        2 => 'Anisokor',
                        default => '',
                    };

                    $gcs = ($ttv->GCS ?? null) !== null
                        ? rtrim(rtrim(number_format((float) $ttv->GCS, 2, '.', ''), '0'), '.')
                        : '';

                    $eye = $ttv->EYE ?? '';
                    $motorik = $ttv->MOTORIK ?? '';
                    $verbal = $ttv->VERBAL ?? '';

                    $gcsDetail = "E/{$eye} M/{$motorik} V/{$verbal}";

                    $sistolik = $ttv->SISTOLIK ?? null;
                    $distolik = $ttv->DISTOLIK ?? null;

                    $tekananDarah = ($sistolik !== null && $distolik !== null)
                        ? number_format((float) $sistolik, 0) . '/' . number_format((float) $distolik, 0) . ' mmHg'
                        : '';

                    $suhu = ($ttv->SUHU ?? null) !== null
                        ? "{$ttv->SUHU} °C"
                        : '';

                    $spo2 = ($ttv->SATURASI_O2 ?? null) !== null
                        ? number_format((float) $ttv->SATURASI_O2, 0) . ' %'
                        : '';

                    $frekuensiNadi = ($ttv->FREKUENSI_NADI ?? null) !== null
                        ? number_format((float) $ttv->FREKUENSI_NADI) . ' x/menit'
                        : '';

                    if ($frekuensiNadiCB !== '') {
                        $frekuensiNadi .= " ({$frekuensiNadiCB})";
                    }

                    $frekuensiNafas = ($ttv->FREKUENSI_NAFAS ?? null) !== null
                        ? number_format((float) $ttv->FREKUENSI_NAFAS) . ' x/menit'
                        : '';

                    if ($frekuensiNafasCB !== '') {
                        $frekuensiNafas .= " ({$frekuensiNafasCB})";
                    }

                    $diameterPupilUp = $ttv->DIAMETER_PUPIL_UP ?? null;
                    $diameterPupilDown = $ttv->DIAMETER_PUPIL_DOWN ?? null;

                    $diameterPupil = ($diameterPupilUp !== null && $diameterPupilDown !== null)
                        ? "{$diameterPupilUp}mm/{$diameterPupilDown}mm"
                        : '';

                    $rcUp = $ttv->RC_UP ?? null;
                    $rcDown = $ttv->RC_DOWN ?? null;

                    $rc = ($rcUp !== null && $rcDown !== null)
                        ? "{$rcUp}/{$rcDown}"
                        : '';

                    $pupilDetail = implode(', ', array_filter([
                        $pupil,
                        $diameterPupil,
                        $rc !== '' ? "RC : {$rc}" : null,
                    ], fn ($value) => $value !== null && trim((string) $value) !== ''));

                    $keadaanUmum = $ttv->KEADAAN_UMUM ?? '';
                    $deskripsiKesadaran = $tandaVital->DESKRIPSI_TINGKAT_KESADARAN ?? '';
                    $vas = $ttv->VAS ?? '';

                    $ttvLines = [
                        "Keadaan Umum : {$keadaanUmum}",
                        "Tingkat Kesadaran : {$deskripsiKesadaran}",
                        "GCS : {$gcs} ({$gcsDetail}), VAS : {$vas}",
                        "Tekanan Darah : {$tekananDarah}",
                        "Suhu : {$suhu}",
                        "Spo2 : {$spo2}",
                        "Frekuensi Nadi : {$frekuensiNadi}",
                        "Frekuensi Nafas : {$frekuensiNafas}",
                        "Jalan Nafas : {$jalanNafas}",
                        "Pupil : {$pupilDetail}",
                        "Kulit : {$kulit}",
                        "Alat Bantu Nafas : {$alatBantuNafas}",
                    ];

                    $ttvText = implode("\n", $ttvLines);
                }

            } elseif ($isNeonatal) {

                // Tetap tampilkan setiap poin meskipun data TTV belum ada.
                $ttvText = implode("\n", [
                    'Frekuensi Nadi : -',
                    'Frekuensi Nafas : -',
                    'Suhu : -',
                    'SpO2 : -',
                ]);
            }

            // ==========================================================
            // PEMERIKSAAN FISIK
            // ==========================================================

            $pemeriksaanFisikText = $ttvText;

            if ($isNeonatal) {

                // ------------------------------------------------------
                // STATUS NEONATUS
                // ------------------------------------------------------

                $statusNeonatus = DB::table('medicalrecord.sirmed_status_neonatus')
                    ->where('KUNJUNGAN', $kunjunganNeonatus->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                // ------------------------------------------------------
                // PENILAIAN AWAL BAYI: ANTROPOMETRI + APGAR
                // ------------------------------------------------------

                $penilaianBayi = DB::table('medicalrecord.sirmed_penilaian_awal_bayi')
                    ->where('KUNJUNGAN', $kunjunganNeonatus->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                // ------------------------------------------------------
                // PEMERIKSAAN FISIK NEONATUS
                // ------------------------------------------------------

                $fisikNeonatus = DB::table('medicalrecord.sirmed_pemeriksaan_fisik_neonatus')
                    ->where('KUNJUNGAN', $kunjunganNeonatus->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                // ------------------------------------------------------
                // FORMAT STATUS NEONATUS
                // ------------------------------------------------------

                $neonatalLines = [];

                $neonatalLines[] = 'STATUS NEONATUS';

                if ($statusNeonatus) {
                    $neonatalLines[] = 'Jenis Kelamin : ' . ($statusNeonatus->JENIS_KELAMIN ?? '-');
                }

                $antropometri = [
                    'BB Lahir' => [
                        $penilaianBayi?->BBL ?? $statusNeonatus?->BB_LAHIR,
                        'gram',
                    ],
                    'PB Lahir' => [
                        $penilaianBayi?->PBL ?? $statusNeonatus?->PB_LAHIR,
                        'cm',
                    ],
                    'LK' => [
                        $penilaianBayi?->LK ?? $statusNeonatus?->LK,
                        'cm',
                    ],
                    'LP' => [
                        $penilaianBayi?->LP ?? $statusNeonatus?->LP,
                        'cm',
                    ],
                    'LD' => [
                        $penilaianBayi?->LD ?? $statusNeonatus?->LD,
                        'cm',
                    ],
                    'LILA' => [
                        $penilaianBayi?->LILA ?? $statusNeonatus?->LILA,
                        'cm',
                    ],
                ];

                foreach ($antropometri as $label => [$value, $unit]) {

                    $value = ($value !== null && $value !== '')
                        ? number_format((float) $value, 0, ',', '.') . " {$unit}"
                        : '-';

                    $neonatalLines[] = "{$label} : {$value}";
                }

                // ------------------------------------------------------
                // APGAR
                // ------------------------------------------------------

                $apgarLines = [];

                if ($penilaianBayi) {

                    $statusBayi = (string) ($penilaianBayi->APGAR_STATUS_BAYI ?? '');

                    if ($statusBayi !== '') {
                        $apgarLines[] = 'Status Bayi: '
                            . ($statusBayi === 'bugar'
                                ? 'Bugar'
                                : ($statusBayi === 'tidak_bugar' ? 'Tidak Bugar' : $statusBayi));
                    }

                    if ($statusBayi === 'bugar') {

                        foreach ([1, 5, 10] as $menit) {
                            $total = $penilaianBayi->{'APGAR_TOTAL_' . $menit . '_MENIT'} ?? null;

                            $nilai = ($total !== null && $total !== '')
                                ? $total
                                : '-';

                            $apgarLines[] = "Nilai APGAR {$menit} menit: {$nilai}";
                        }

                    } elseif ($statusBayi === 'tidak_bugar') {

                        $resusitasi = $penilaianBayi->APGAR_RESUSITASI ?? null;

                        if ($resusitasi !== null && $resusitasi !== '') {
                            $apgarLines[] = 'Resusitasi: ' . $resusitasi;
                        }

                        $langkahAwal = (int) ($penilaianBayi->APGAR_LANGKAH_AWAL ?? 0);
                        $vtp = (int) ($penilaianBayi->APGAR_VTP ?? 0);
                        $kompresi = (int) ($penilaianBayi->APGAR_KOMPRESI_DADA ?? 0);
                        $ett = (int) ($penilaianBayi->APGAR_ETT ?? 0);

                        $tindakanResusitasi = [];

                        if ($langkahAwal === 1) {
                            $tindakanResusitasi[] = 'Langkah awal';
                        }

                        if ($vtp === 1) {
                            $tindakanResusitasi[] = 'VTP';
                        }

                        if ($kompresi === 1) {
                            $tindakanResusitasi[] = 'Kompresi dada';
                        }

                        if ($ett === 1) {
                            $tindakanResusitasi[] = 'ETT';
                        }

                        if ($tindakanResusitasi) {
                            $apgarLines[] = 'Tindakan resusitasi: '
                                . implode(', ', $tindakanResusitasi) . '.';
                        }
                    }
                }

                $neonatalLines[] = '';
                $neonatalLines[] = 'APGAR SCORE';

                if ($apgarLines) {
                    $neonatalLines = array_merge($neonatalLines, $apgarLines);
                } else {
                    $neonatalLines[] = '-';
                }

                // ------------------------------------------------------
                // TTV
                // ------------------------------------------------------

                if ($ttvText !== '') {
                    $neonatalLines[] = '';
                    $neonatalLines[] = 'TTV MEDIS';
                    $neonatalLines[] = $ttvText;
                }

                // PEMERIKSAAN FISIK DETAIL
                // ------------------------------------------------------
                // PEMERIKSAAN FISIK DETAIL NEONATUS
                // Tampilkan seluruh poin dari Kepala sampai Kulit.
                // Jika belum diisi, tampilkan tanda "-".
                // ------------------------------------------------------

                $neonatalLines[] = '';
                $neonatalLines[] = 'PEMERIKSAAN FISIK';

                $fisikMap = [
                    'BENTUK' => 'Kepala',
                    'SUTURAE' => 'Suturae',
                    'FONTANELLA' => 'Fontanella',
                    'MATA' => 'Mata',
                    'HIDUNG' => 'Hidung',
                    'CAPUT_SUCCEDANEUM' => 'Caput Succedaneum',
                    'CEPHAL_HEMATOM' => 'Cephal Hematom',
                    'TELINGA' => 'Telinga',
                    'MULUT' => 'Mulut',
                    'LEHER' => 'Leher',
                    'PARU' => 'Paru',
                    'JANTUNG' => 'Jantung',
                    'ABDOMEN' => 'Abdomen',
                    'EKSTREMITAS' => 'Ekstremitas',
                ];

                foreach ($fisikMap as $field => $label) {

                    $value = $fisikNeonatus->{$field} ?? null;

                    $value = ($value !== null && trim((string) $value) !== '')
                        ? trim((string) $value)
                        : '-';

                    $neonatalLines[] = "{$label} : {$value}";
                }

                // ------------------------------------------------------
                // NEUROLOGI
                // ------------------------------------------------------

                $neonatalLines[] = '';
                $neonatalLines[] = 'NEUROLOGI';

                $neurologiMap = [
                    'ROOTING' => 'Rooting',
                    'SUCKING' => 'Sucking',
                    'MORO' => 'Moro',
                    'ASYMMETRIC_TONIC_NECK' => 'Asymmetric Tonic Neck',
                    'BABINSKI' => 'Babinski',
                    'MENGGENGGAM' => 'Menggenggam',
                ];

                foreach ($neurologiMap as $field => $label) {

                    $value = $fisikNeonatus->{$field} ?? null;

                    if ($value === null || $value === '') {
                        $hasil = '-';
                    } else {
                        $hasil = (int) $value === 1 ? 'Ya' : 'Tidak';
                    }

                    $neonatalLines[] = "{$label} : {$hasil}";
                }

                // ------------------------------------------------------
                // SUARA
                // ------------------------------------------------------

                $suara = [];

                if ((int) ($fisikNeonatus->SUARA_DIAM ?? 0) === 1) {
                    $suara[] = 'Diam';
                }

                if ((int) ($fisikNeonatus->SUARA_MERINTIH ?? 0) === 1) {
                    $suara[] = 'Merintih';
                }

                if ((int) ($fisikNeonatus->SUARA_KUAT ?? 0) === 1) {
                    $suara[] = 'Kuat';
                }

                $neonatalLines[] = 'Suara : '
                    . ($suara ? implode(', ', $suara) : '-');

                // ------------------------------------------------------
                // KULIT
                // ------------------------------------------------------

                $ikrenik = $fisikNeonatus->IKRENIK ?? null;

                $neonatalLines[] = 'Ikrenik : '
                    . ($ikrenik === null || $ikrenik === ''
                        ? '-'
                        : ((int) $ikrenik === 1 ? 'Ya' : 'Tidak'));

                $kulitKeterangan = trim(
                    (string) ($fisikNeonatus->KULIT_KETERANGAN ?? '')
                );

                $neonatalLines[] = 'Kulit : '
                    . ($kulitKeterangan !== '' ? $kulitKeterangan : '-');


                $pemeriksaanFisikText = implode("\n", $neonatalLines);

            } elseif ($isRadar) {

                $pemeriksaanFisik = DB::table('medicalrecord.pemeriksaan_fisik')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('PENDAFTARAN', $kunjunganPoli->NOPEN)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                if ($pemeriksaanFisik) {
                    $fisikText = collect((array) $pemeriksaanFisik)
                        ->except([
                            'ID',
                            'KUNJUNGAN',
                            'PENDAFTARAN',
                            'TANGGAL',
                            'OLEH',
                            'STATUS',
                        ])
                        ->filter(fn ($value) => $value !== null && $value !== '')
                        ->map(fn ($value) => "{$value}")
                        ->implode("\n");

                    if ($fisikText !== '') {
                        $pemeriksaanFisikText .= ($pemeriksaanFisikText !== '' ? "\n\n" : '')
                            . "PEMERIKSAAN FISIK\n"
                            . $fisikText;
                    }
                }

            } else {

                $pemeriksaanFisikText = DB::table('medicalrecord.cppt')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('JENIS', 1)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('OBYEKTIF');
            }

            // GET DIAGNOSA DOKTER
            $getDiagnosa = DB::table('medicalrecord.diagnosa as diag')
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

                            // PRIORITAS ICD10_2020
                            $q->where('mrc.SAB', 'ICD10_2020')

                                // FALLBACK ICD10_1998
                                // hanya jika ICD10_2020 tidak ada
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
                ->where('diag.NOPEN', $kunjunganUtama->NOPEN)
                ->where('diag.STATUS', 1)
                ->where('diag.INA_GROUPER', 1)
                ->get();

            // DIAGNOSA UTAMA
            $diagUtamaText = $getDiagnosa
                ->where('UTAMA', 'UTAMA')
                ->sortBy('ID')
                ->map(function ($item) {
                    $kode = trim((string) ($item->KODE_DIAGNOSA ?? ''));
                    $nama = trim((string) ($item->NAMA_DIAGNOSA ?? ''));

                    if ($kode === '' && $nama === '') {
                        return null;
                    }

                    return "{$nama} ({$kode})";
                })
                ->filter()
                ->implode("\n");

            // DIAGNOSA SEKUNDER
            $diagSekunderText = $getDiagnosa
                ->where('UTAMA', 'SEKUNDER')
                ->sortBy('ID')
                ->map(function ($item) {
                    $kode = trim((string) ($item->KODE_DIAGNOSA ?? ''));
                    $nama = trim((string) ($item->NAMA_DIAGNOSA ?? ''));

                    if ($kode === '' && $nama === '') {
                        return null;
                    }

                    return "{$nama} ({$kode})";
                })
                ->filter()
                ->implode("\n");

            // KETERANGAN ICD-10
            $ketICD10Text = $getDiagnosa
                ->sortBy('ID')
                ->map(function ($item) {
                    $diagnosa = trim((string) ($item->DIAGNOSA ?? ''));

                    return $diagnosa !== ''
                        ? "{$diagnosa}"
                        : null;
                })
                ->filter()
                ->implode(", ");

            // DIAGNOSA PERAWAT
            $getDiagPerawat = DB::table('medicalrecord.prosedur as prs')
                ->select(
                    'prs.ID',
                    'prs.TINDAKAN',
                    'prs.KODE as KODE_DIAGNOSA',
                    'mrc.STR as NAMA_DIAGNOSA'
                )
                ->leftJoin('master.mrconso as mrc', function ($join) {
                    $join->on('prs.KODE', '=', 'mrc.CODE')
                        ->whereNotIn('mrc.TTY', ['HT', 'PS'])
                        ->where(function ($q) {

                            // PRIORITAS ICD9CM_2020
                            $q->where('mrc.SAB', 'ICD9CM_2020')

                                // FALLBACK ICD_9CM_2010
                                // hanya jika ICD9CM_2020 tidak ada
                                ->orWhere(function ($q) {
                                    $q->where('mrc.SAB', 'ICD_9CM_2010')
                                        ->whereNotExists(function ($sub) {
                                            $sub->select(DB::raw(1))
                                                ->from('master.mrconso as mrc2020')
                                                ->whereColumn('mrc2020.CODE', 'prs.KODE')
                                                ->where('mrc2020.SAB', 'ICD9CM_2020')
                                                ->whereNotIn('mrc2020.TTY', ['HT', 'PS']);
                                        });
                                });
                        });
                })
                ->where('prs.NOPEN', $kunjunganUtama->NOPEN)
                ->where('prs.STATUS', 1)
                ->where('prs.INA_GROUPER', 1)
                ->get();

            // DIAGNOSA / TINDAKAN PERAWAT
            $diagnosaPerawatText = $getDiagPerawat
                ->map(function ($item) {
                    $kode = trim((string) ($item->KODE_DIAGNOSA ?? ''));
                    $nama = trim((string) ($item->NAMA_DIAGNOSA ?? ''));

                    if ($kode === '' && $nama === '') {
                        return null;
                    }

                    return "{$nama} ({$kode})";
                })
                ->filter()
                ->implode("\n");

            // DIAGNOSA DOKTER ICD-9
            $diagnosaDokterICD9Text = $getDiagPerawat
                ->pluck('TINDAKAN')
                ->filter(fn($item) => !empty(trim((string) ($item ?? ''))))
                ->map(fn($item) => "{$item}")
                ->implode(", ");

            // ==========================================================
            // TERAPI DAN TINDAKAN
            // ==========================================================

            if ($isNeonatal) {

                // Data Tata Laksana Terapi dari kunjungan NICU.
                $terapiText = DB::table('medicalrecord.sirmed_tata_laksana_terapi')
                    ->where('KUNJUNGAN', $kunjunganNeonatus->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('DESKRIPSI') ?? '';

            } elseif ($isRadar) {

                $pt = DB::table('medicalrecord.rencana_terapi')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                $hld = DB::table('medicalrecord.hasil_lapor_dpjp')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->first();

                $perencanaanTerapi = trim((string) ($pt->DESKRIPSI ?? ''));
                $hasilLaporDPJP = trim((string) ($hld->DESKRIPSI ?? ''));

                $terapiText = implode("\n", array_filter([
                    $perencanaanTerapi,
                    $hasilLaporDPJP,
                ]));

            } else {

                $terapiText = DB::table('medicalrecord.cppt')
                    ->where('KUNJUNGAN', $kunjunganPoli->NOMOR)
                    ->where('JENIS', 1)
                    ->where('STATUS', 1)
                    ->orderByDesc('ID')
                    ->value('PLANNING') ?? '';
            }

            // KONDISI SAAT KELUAR RS & CARA KELUAR / PASIEN PULANG
            $kondisi_cara_keluar = DB::table('layanan.pasien_pulang')
                ->where('KUNJUNGAN', $kunjunganUtama->NOMOR)
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->first();

            // KONDISI UMUM (TTV RANAP TERAKHIR SEBELUM PASIEN PULANG)
            $kondisi_umum = DB::table('medicalrecord.tanda_vital')
                ->where('KUNJUNGAN', $kunjunganUtama->NOMOR)
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->first();

            // SKALA NYERI
            $nyeri = DB::table('medicalrecord.penilaian_nyeri AS pn')
                // ->join('pendaftaran.kunjungan AS pkrp', 'pkrp.NOMOR', '=', 'pn.KUNJUNGAN')
                ->leftJoin('master.referensi AS mny', function ($join) {
                    $join->on('pn.METODE', '=', 'mny.ID')
                        ->where('mny.JENIS', 71);
                })
                ->select('pn.NYERI', 'mny.DESKRIPSI AS METODE')
                ->where('pn.KUNJUNGAN', $kunjunganUtama->NOMOR)
                ->where('pn.STATUS', 1)
                // ->where('pkrp.NOPEN', $kunjunganUtama)
                ->orderByDesc('pn.ID')
                ->first();

            $nyeriText = '';

            if ($nyeri) {
                if (($nyeri->NYERI ?? null) == 0) {
                    $nyeriText = 'Tidak Ada';
                } elseif (($nyeri->NYERI ?? null) == 1) {
                    $nyeriText = 'Ada, ' . ($nyeri->METODE ?? '');
                }
            } else {
                $nyeriText = 'Tidak Ada';
            }

            // EDUKASI
            $edukasiText = DB::table('medicalrecord.edukasi_emergency')
                ->where('KUNJUNGAN', $kunjunganUtama->NOMOR)
                ->where('STATUS', 1)
                ->orderByDesc('ID')
                ->value('EDUKASI');

            /*
            * PUSH VALUE INTO $OLD
            */
            // $old->put('indikasi', $perencanaan_ri->INDIKASI ?? '');
            $old->put('indikasi', $indikasiRawatInap);
            $rpsText = trim((string) ($anamnesis ?? ''));

            if (!$isNeonatal && $statusReproduksiText !== '') {
                $rpsText .= ($rpsText !== '' ? "\n\n" : '')
                    . 'STATUS REPRODUKSI' . "\n"
                    . $statusReproduksiText;
            }

            $old->put('rps', $rpsText);
            $old->put('rpd', $rpp->DESKRIPSI ?? '');
            $old->put('rpm', $riwayatPenggunaanObatText);
            $old->put('ra', $riwayatAlergiText);
            $old->put('pemeriksaan_fisik', $pemeriksaanFisikText);
            $old->put('diagnosa_utama', $diagUtamaText);
            $old->put('diagnosa_sekunder', $diagSekunderText);
            $old->put('diagnosa_dokter_icd10', $ketICD10Text);
            $old->put('diagnosa_perawat', $diagnosaPerawatText);
            $old->put('diagnosa_dokter_icd9', $diagnosaDokterICD9Text);
            $old->put('terapi', $terapiText);

            // Pengamanan kondisi pasien pulang
            $old->put('kondisi_keluar', $kondisi_cara_keluar->KEADAAN ?? '');
            $old->put('cara_keluar', $kondisi_cara_keluar->CARA ?? '');

            // Pengamanan nilai TTV rawat inap
            $old->put('ku_td_up', isset($kondisi_umum->SISTOLIK) ? (int) $kondisi_umum->SISTOLIK : '');
            $old->put('ku_td_down', isset($kondisi_umum->DISTOLIK) ? (int) $kondisi_umum->DISTOLIK : '');
            $old->put('ku_nafas', isset($kondisi_umum->FREKUENSI_NAFAS) ? (int) $kondisi_umum->FREKUENSI_NAFAS : '');
            $old->put('ku_tk', isset($kondisi_umum->TINGKAT_KESADARAN) ? (int) $kondisi_umum->TINGKAT_KESADARAN : '');
            $old->put('ku_sn', $nyeriText);
            $old->put('ku_nadi', isset($kondisi_umum->FREKUENSI_NADI) ? (int) $kondisi_umum->FREKUENSI_NADI : '');
            $old->put('ku_suhu', $kondisi_umum->SUHU ?? '');
            $old->put('edukasi', $edukasiText ?? '');

            // $old->put('perawat', $prosedurText);
            // $old->put('ket_icd9', $ketICD9Text);

            // if (empty($old->get('indikasi'))) {
            // indikasi kosong
            // }

            // print_r($old->get('riwayat_alergi'));
            // die();

            // REFERENSI TINGKAT KESADARAN
            $refTingkatKesadaran = DB::table('master.referensi as ref')
                ->select('ID', 'DESKRIPSI', 'SCORING')
                ->where('ref.JENIS', 179)
                ->where('ref.STATUS', 1)
                ->get();

            /*
            * Push ke Referensi
            */
            $ref = [
                'tingkat_kesadaran' => $refTingkatKesadaran
            ];

            /*
            * Pengambilan Data Tahap Final Resume Medis
            */
            $record = DB::table(self::TABLE)
                ->where('kunjungan', $kunjungan)
                ->where('status', 1)
                ->orderByDesc('id')
                ->first();

            $meta = [
                'is_neonatal' => $isNeonatal,
                'is_nicu' => $isKunjunganNICU,
                'is_kebidanan' => $isKunjunganKebidanan,
                'kunjungan_utama' => $kunjunganUtama->NOMOR,
                'kunjungan_neonatus' => $kunjunganNeonatus->NOMOR ?? null,
                'kunjungan_sumber' => $kunjunganSumber->NOMOR ?? null,
                'kunjungan_poli' => $isNeonatal ? null : ($kunjunganPoli->NOMOR ?? null),
                'pilihan_kunjungan_poli' => $pilihanKunjunganPoli,
                'show_selector_poli' => $showSelectorPoli,
                'sumber_ruangan' => $isNeonatal
                    ? null
                    : ($kunjunganPoli->NAMA_RUANGAN ?? null),
                'sumber_tanggal' => (!$isNeonatal && !empty($kunjunganPoli->TANGGAL_KUNJUNGAN))
                    ? Carbon::parse($kunjunganPoli->TANGGAL_KUNJUNGAN)
                        ->timezone('Asia/Jakarta')
                        ->format('d-m-Y H:i')
                    : null,
                'sumber_dpjp' => $isNeonatal
                    ? null
                    : ($kunjunganPoli->NAMADOKTER ?? 'DPJP tidak tersedia'),
            ];

            // Jika data Resume Medis belum tersedia
            if (!$record) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data Resume Medis belum tersedia.',
                    'meta' => $meta,
                    'data' => null,
                    'old' => $old,
                    'ref' => $ref,
                    'status_final' => 0,
                    'tgl_difinal' => null,
                    'tgl_difinal_text' => null,
                    'oleh' => null,
                    'oleh_nama' => null,
                ]);
            }

            // ==========================================
            // INFORMASI FINALISASI
            // ==========================================

            $olehNama = null;

            if (!empty($record->oleh)) {

                $olehNama = DB::table('aplikasi.pengguna as pe')
                    ->where('pe.ID', $record->oleh)
                    ->selectRaw(
                        'master.getNamaLengkapPegawai(pe.NIP) AS NAMA'
                    )
                    ->value('NAMA');
            }

            $tglDifinalText = !empty($record->tgl_difinal)
                ? Carbon::parse($record->tgl_difinal)
                    ->timezone('Asia/Jakarta')
                    ->format('d-m-Y H:i') . ' WIB'
                : null;

            $data = [];

            // ID record wajib dikirim untuk kebutuhan kontrol tombol Hapus Resume.
            $data['id'] = $record->id;

            foreach (self::FIELDS as $field) {
                $data[$field] = $record->{$field} ?? null;
            }

            /*
            * Status finalisasi.
            * Disesuaikan dengan nama kolom final pada tabel.
            * status_final digunakan oleh JavaScript Blade.
            */
            $data['status_final'] = (int) ($record->final ?? 0);
            $data['final_at'] = $record->tgl_difinal ?? null;
            $data['final_by'] = $record->oleh ?? null;

            return response()->json([
                'success' => true,
                'message' => 'Data Resume Medis berhasil diambil.',
                'meta' => $meta,
                'data' => $data,
                'old' => $old,
                'ref' => $ref,
                'status_final' => (int) ($record->final ?? 0),
                'tgl_difinal' => $record->tgl_difinal ?? null,
                'tgl_difinal_text' => $tglDifinalText,
                'oleh' => $record->oleh ?? null,
                'oleh_nama' => $olehNama,
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data Resume Medis.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    // verif tingkat kesadaran
    public function verifTingkatKesadaran()
    {
        // =========================================================
        // 1. AMBIL SELURUH RESUME RAWAT INAP AKTIF
        // =========================================================
        $resumeRanapList = DB::table(self::TABLE)
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get();

        $hasilTidakSesuai = [];
        $totalDiperiksa = 0;
        $totalSesuai = 0;
        $totalTidakSesuai = 0;

        // Normalisasi teks untuk perbandingan
        $normalize = function ($value) {
            if ($value === null) {
                return null;
            }

            $value = trim((string) $value);
            $value = preg_replace('/\s+/', ' ', $value);

            return mb_strtolower($value);
        };

        // =========================================================
        // 2. LOOPING SELURUH RESUME RAWAT INAP
        // =========================================================
        foreach ($resumeRanapList as $resumeRanap) {

            $totalDiperiksa++;

            $kunjungan = $resumeRanap->kunjungan;

            // -----------------------------------------------------
            // 2A. DATA KUNJUNGAN UTAMA RAWAT INAP
            // -----------------------------------------------------
            $kunjunganUtama = DB::table('pendaftaran.kunjungan as pk')
                ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                ->where('pk.NOMOR', (string)$kunjungan)
                ->where('pk.STATUS', '!=', 0)
                ->where('pp.STATUS', '!=', 0)
                ->select(
                    'pk.NOMOR',
                    'pk.NOPEN',
                    'pk.RUANGAN',
                    'pp.NORM',
                    'pp.TANGGAL as TANGGAL_PENDAFTARAN'
                )
                ->first();

            // Kunjungan utama tidak ditemukan
            if (!$kunjunganUtama) {
                $totalTidakSesuai++;

                $hasilTidakSesuai[] = [
                    'id_resume' => $resumeRanap->id,
                    'kunjungan' => (string) $kunjungan,
                    'norm' => null,
                    'tanggal_ranap' => null,
                    'kunjungan_poli_igd' => null,
                    'ttv_id' => null,
                    'tingkat_kesadaran_resume' => null,
                    'tingkat_kesadaran_ttv' => null,
                    'sesuai' => false,
                    'alasan' => 'Kunjungan Rawat Inap tidak ditemukan',
                    'pemeriksaan_fisik' => $resumeRanap->pemeriksaan_fisik,
                ];

                continue;
            }


            // -----------------------------------------------------
            // 2B. CARI KUNJUNGAN POLI / IGD H-1
            // -----------------------------------------------------
            $kunjunganPoli = null;

            if (!empty($kunjunganUtama->TANGGAL_PENDAFTARAN)) {

                $tanggalUtama = Carbon::parse(
                    $kunjunganUtama->TANGGAL_PENDAFTARAN
                );

                $tanggalAwal = $tanggalUtama->copy()->subDay();

                $kunjunganPoli = DB::table('pendaftaran.kunjungan as pk')
                    ->join('pendaftaran.pendaftaran as pp', 'pp.NOMOR', '=', 'pk.NOPEN')
                    ->join('master.ruangan as ru', 'ru.ID', '=', 'pk.RUANGAN')
                    ->select('pk.*', 'pp.TANGGAL as TANGGAL_PENDAFTARAN')
                    ->where('pp.NORM', (string) $kunjunganUtama->NORM)
                    ->where('pp.STATUS', '!=', 0)
                    ->where('pk.STATUS', '!=', 0)
                    ->whereIn('ru.JENIS_KUNJUNGAN', [1, 2])
                    ->whereBetween('pp.TANGGAL', [
                        $tanggalAwal->format('Y-m-d H:i:s'),
                        $tanggalUtama->format('Y-m-d H:i:s'),
                    ])
                    ->orderBy('pp.TANGGAL', 'DESC')
                    ->orderBy('pk.NOMOR', 'DESC')
                    ->first();
            }

            // Kunjungan Poli / IGD tidak ditemukan
            if (!$kunjunganPoli) {

                $totalTidakSesuai++;

                $hasilTidakSesuai[] = [
                    'id_resume' => $resumeRanap->id,
                    'kunjungan' => (string)$kunjungan,
                    'norm' => $kunjunganUtama->NORM,
                    'tanggal_ranap' => $kunjunganUtama->TANGGAL_PENDAFTARAN,
                    'kunjungan_poli_igd' => null,
                    'ttv_id' => null,
                    'tingkat_kesadaran_resume' => null,
                    'tingkat_kesadaran_ttv' => null,
                    'sesuai' => false,
                    'alasan' => 'Kunjungan Poli / IGD H-1 tidak ditemukan',
                    'pemeriksaan_fisik' => $resumeRanap->pemeriksaan_fisik,
                ];

                continue;
            }


            // -----------------------------------------------------
            // 2C. AMBIL TTV PERTAMA (ID ASC, STATUS = 1)
            // -----------------------------------------------------
            $tandaVital = DB::table('medicalrecord.tanda_vital as ttv')
                ->leftJoin('master.referensi as refKesadaran', function ($join) {
                    $join->on(
                        'ttv.TINGKAT_KESADARAN',
                        '=',
                        'refKesadaran.ID'
                    )
                        ->where('refKesadaran.JENIS', 179)
                        ->where('refKesadaran.STATUS', 1);
                })
                ->select(
                    'ttv.ID',
                    'ttv.KUNJUNGAN',
                    'ttv.TINGKAT_KESADARAN',
                    'refKesadaran.DESKRIPSI as DESKRIPSI_TINGKAT_KESADARAN'
                )
                ->where('ttv.KUNJUNGAN', (string) $kunjunganPoli->NOMOR)
                ->where('ttv.STATUS', 1)
                ->orderBy('ttv.ID', 'ASC')
                ->first();


            // -----------------------------------------------------
            // 2D. EKSTRAK TINGKAT KESADARAN DARI RESUME
            // -----------------------------------------------------
            $tingkatKesadaranResume = null;

            $pemeriksaanFisik = (string) (
                $resumeRanap->pemeriksaan_fisik ?? ''
            );

            if (preg_match(
                '/Tingkat\s*Kesadaran\s*:\s*(.*?)(?:\r?\n|$)/i',
                $pemeriksaanFisik,
                $matches
            )) {
                $tingkatKesadaranResume = trim($matches[1]);
            }


            // -----------------------------------------------------
            // 2E. NILAI TINGKAT KESADARAN DARI TTV
            // -----------------------------------------------------
            $tingkatKesadaranTTV =
                $tandaVital->DESKRIPSI_TINGKAT_KESADARAN ?? null;


            // -----------------------------------------------------
            // 2F. BANDINGKAN
            // -----------------------------------------------------
            $nilaiResume = $normalize($tingkatKesadaranResume);
            $nilaiTTV = $normalize($tingkatKesadaranTTV);

            $sesuai = (
                $nilaiResume !== null &&
                $nilaiTTV !== null &&
                $nilaiResume === $nilaiTTV
            );


            // -----------------------------------------------------
            // 2G. SIMPAN YANG TIDAK SESUAI SAJA
            // -----------------------------------------------------
            if ($sesuai) {

                $totalSesuai++;

            } else {

                $totalTidakSesuai++;

                $alasan = 'Tingkat Kesadaran tidak sesuai';

                if (!$tingkatKesadaranResume) {
                    $alasan = 'Tingkat Kesadaran tidak ditemukan pada Resume';
                } elseif (!$tingkatKesadaranTTV) {
                    $alasan = 'Tingkat Kesadaran TTV tidak ditemukan';
                }

                $hasilTidakSesuai[] = [
                    'id_resume' => $resumeRanap->id,
                    'kunjungan' => (string)$kunjungan,
                    'norm' => $kunjunganUtama->NORM,
                    'tanggal_ranap' => $kunjunganUtama->TANGGAL_PENDAFTARAN,

                    'kunjungan_poli_igd' => (string) $kunjunganPoli->NOMOR,

                    'ttv_id' => $tandaVital->ID ?? null,
                    'tingkat_kesadaran_id_ttv' =>
                        $tandaVital->TINGKAT_KESADARAN ?? null,

                    'tingkat_kesadaran_resume' => $tingkatKesadaranResume,
                    'tingkat_kesadaran_ttv' => $tingkatKesadaranTTV,

                    'sesuai' => false,
                    'alasan' => $alasan,

                    'pemeriksaan_fisik' => $pemeriksaanFisik,
                ];
            }
        }


        // =========================================================
        // 3. RESPONSE HASIL AUDIT
        // =========================================================
        return response()->json([
            'success' => true,

            'summary' => [
                'total_resume_diperiksa' => $totalDiperiksa,
                'total_sesuai' => $totalSesuai,
                'total_tidak_sesuai' => $totalTidakSesuai,
            ],

            'data' => $hasilTidakSesuai,
        ]);
    }

    /**
     * Sinkronisasi data Resume Ranap ke tabel medicalrecord.
     *
     * Semua penyimpanan menggunakan kunjungan Rawat Inap utama,
     * bukan kunjungan sumber Poli/IGD.
     */
    private function sinkronisasiMedicalRecord(
        string $kunjungan,
        string $nopen,
        array $data,
        int $userId,
        Carbon $now
    ): void {

        /*
        |--------------------------------------------------------------------------
        | 1. ANAMNESIS / RPS
        |--------------------------------------------------------------------------
        | Unique: KUNJUNGAN + PENDAFTARAN
        */

        DB::table('medicalrecord.anamnesis')->updateOrInsert(
            [
                'KUNJUNGAN' => $kunjungan,
                'PENDAFTARAN' => $nopen,
            ],
            [
                'SNOMED_CT_ID' => 0,
                'DESKRIPSI' => trim((string) ($data['rps'] ?? '')),
                'TANGGAL' => $now,
                'OLEH' => $userId,
                'STATUS' => 1,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 2. RIWAYAT PENYAKIT DAHULU / RPD
        |--------------------------------------------------------------------------
        | Tabel rpp tidak memiliki unique index KUNJUNGAN.
        | Nonaktifkan catatan aktif sebelumnya, lalu insert baru.
        */

        DB::table('medicalrecord.rpp')
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->update([
                'STATUS' => 0,
            ]);

        $rpd = trim((string) ($data['rpd'] ?? ''));

        if ($rpd !== '') {
            DB::table('medicalrecord.rpp')->insert([
                'KUNJUNGAN' => $kunjungan,
                'SNOMED_CT_ID' => 0,
                'DESKRIPSI' => $rpd,
                'TANGGAL' => $now,
                'OLEH' => $userId,
                'STATUS' => 1,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | 3. PEMERIKSAAN FISIK
        |--------------------------------------------------------------------------
        | Unique: KUNJUNGAN + PENDAFTARAN
        */

        DB::table('medicalrecord.pemeriksaan_fisik')->updateOrInsert(
            [
                'KUNJUNGAN' => $kunjungan,
                'PENDAFTARAN' => $nopen,
            ],
            [
                'DESKRIPSI' => trim(
                    (string) ($data['pemeriksaan_fisik'] ?? '')
                ),
                'TANGGAL' => $now,
                'OLEH' => $userId,
                'STATUS' => 1,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 4. RENCANA TERAPI
        |--------------------------------------------------------------------------
        | Unique: KUNJUNGAN
        */

        DB::table('medicalrecord.rencana_terapi')->updateOrInsert(
            [
                'KUNJUNGAN' => $kunjungan,
            ],
            [
                'DESKRIPSI' => trim((string) ($data['terapi'] ?? '')),
                'TANGGAL' => $now,
                'OLEH' => $userId,
                'STATUS' => 1,
            ]
        );

        // /*
        // |--------------------------------------------------------------------------
        // | 5. RIWAYAT PENGGUNAAN OBAT (RPM)
        // |--------------------------------------------------------------------------
        // | Sumber: textarea rpm pada Resume Ranap.
        // |
        // | Tabel:
        // | medicalrecord.riwayat_pemberian_obat
        // |
        // | Karena kolom DOSIS, FREKUENSI, RUTE, dan LAMA_PENGGUNAAN
        // | wajib diisi, untuk input ringkasan textarea digunakan nilai
        // | kosong dan 0 sebagai nilai awal.
        // |
        // | Data aktif sebelumnya hanya dinonaktifkan pada kunjungan
        // | Rawat Inap utama ini.
        // */

        // DB::table('medicalrecord.riwayat_pemberian_obat')
        //     ->where('KUNJUNGAN', $kunjungan)
        //     ->where('STATUS', 1)
        //     ->update([
        //         'STATUS' => 0,
        //     ]);

        // $rpm = trim((string) ($data['rpm'] ?? ''));

        // if ($rpm !== '') {

        //     // Pisahkan obat berdasarkan baris atau koma.
        //     $daftarObat = preg_split('/[\r\n,]+/', $rpm);

        //     $daftarObat = collect($daftarObat)
        //         ->map(fn ($item) => trim($item))
        //         ->filter()
        //         ->unique()
        //         ->values();

        //     foreach ($daftarObat as $namaObat) {

        //         DB::table('medicalrecord.riwayat_pemberian_obat')
        //             ->insert([
        //                 'KUNJUNGAN' => $kunjungan,
        //                 'OBAT' => mb_substr($namaObat, 0, 150),

        //                 // Nilai awal karena formulir masih berupa textarea.
        //                 'DOSIS' => '',
        //                 'FREKUENSI' => 0,
        //                 'RUTE' => 0,
        //                 'LAMA_PENGGUNAAN' => '',

        //                 'TANGGAL' => $now,
        //                 'OLEH' => $userId,
        //                 'STATUS' => 1,
        //             ]);
        //     }
        // }

        // /*
        // |--------------------------------------------------------------------------
        // | 6. RIWAYAT ALERGI (RA)
        // |--------------------------------------------------------------------------
        // | Format textarea:
        // |
        // | Makanan: Udang
        // | Obat: Amoxicillin
        // | Lainnya: Debu
        // |
        // | Jenis alergi dicocokkan dengan master.referensi
        // | JENIS = 180.
        // */

        // DB::table('medicalrecord.riwayat_alergi')
        //     ->where('KUNJUNGAN', $kunjungan)
        //     ->where('STATUS', 1)
        //     ->update([
        //         'STATUS' => 0,
        //     ]);

        // $ra = trim((string) ($data['ra'] ?? ''));

        // if ($ra !== '') {

        //     $daftarAlergi = preg_split('/\r\n|\r|\n/', $ra);

        //     foreach ($daftarAlergi as $barisAlergi) {

        //         $barisAlergi = trim($barisAlergi);

        //         if ($barisAlergi === '') {
        //             continue;
        //         }

        //         /*
        //         * Format:
        //         * Jenis Alergi: Deskripsi
        //         */

        //         $jenisNama = null;
        //         $deskripsi = $barisAlergi;

        //         if (str_contains($barisAlergi, ':')) {

        //             [$jenisNama, $deskripsi] = explode(
        //                 ':',
        //                 $barisAlergi,
        //                 2
        //             );

        //             $jenisNama = trim($jenisNama);
        //             $deskripsi = trim($deskripsi);
        //         }

        //         if ($deskripsi === '') {
        //             continue;
        //         }

        //         /*
        //         * Cari ID jenis alergi berdasarkan referensi.
        //         */

        //         $jenisId = null;

        //         if ($jenisNama !== null && $jenisNama !== '') {

        //             $jenisId = DB::table('master.referensi')
        //                 ->where('JENIS', 180)
        //                 ->where('STATUS', 1)
        //                 ->whereRaw(
        //                     'LOWER(TRIM(DESKRIPSI)) = ?',
        //                     [mb_strtolower($jenisNama)]
        //                 )
        //                 ->value('ID');
        //         }

        //         DB::table('medicalrecord.riwayat_alergi')
        //             ->insert([
        //                 'KUNJUNGAN' => $kunjungan,
        //                 'JENIS' => $jenisId,
        //                 'DESKRIPSI' => $deskripsi,
        //                 'KODE_REFERENSI' => null,
        //                 'TANGGAL' => $now,
        //                 'OLEH' => $userId,
        //                 'STATUS' => 1,
        //             ]);
        //     }
        // }
    }

    /**
     * ==========================================================
     * SIMPAN DATA / FINALISASI RESUME MEDIS
     * ==========================================================
     *
     * POST:
     * /api/v2/emr/resume/ranap/{kunjungan}/simpan
     *
     * finalisasi = 0 -> Simpan biasa
     * finalisasi = 1 -> Simpan sekaligus finalisasi
     */
    public function simpanData(Request $request, $kunjungan)
    {
        /*
         * Pengguna yang melakukan penyimpanan harus terautentikasi.
         * Kolom oleh pada tabel tidak boleh NULL.
         */
        $userId = Auth::id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pengguna tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        /*
         * Validasi data.
         * Aturan disesuaikan dengan tipe kolom tabel.
         */
        $validated = $request->validate([

            'indikasi' => 'nullable|string',
            'rps' => 'nullable|string',
            'rpd' => 'nullable|string',
            'rpm' => 'nullable|string',
            'ra' => 'nullable|string',
            'pemeriksaan_fisik' => 'nullable|string',

            // 'diagnosis_items' => 'nullable|string',
            // 'prosedur_items' => 'nullable|string',

            'diagnosa_utama' => 'nullable|string',
            'diagnosa_sekunder' => 'nullable|string',
            'diagnosa_dokter_icd10' => 'nullable|string',
            'diagnosa_perawat' => 'nullable|string',
            'diagnosa_dokter_icd9' => 'nullable|string',

            'terapi' => 'nullable|string',

            'kondisi_keluar' => 'nullable|integer|in:1,2,3,4,5,6,7',
            'cara_keluar' => 'nullable|integer|in:1,2,3,4,5,6,7',

            'ku_td_up' => 'nullable|integer|min:0',
            'ku_td_down' => 'nullable|integer|min:0',
            'ku_nafas' => 'nullable|integer|min:0',
            'ku_tk' => 'nullable|integer|min:0',
            'ku_sn' => 'nullable|string',
            'ku_nadi' => 'nullable|integer|min:0',
            'ku_suhu' => 'nullable|numeric',

            'layanan_lanjutan' => 'nullable|integer|in:1,2,3,4,5',

            'edukasi' => 'nullable|string',

            'finalisasi' => 'nullable|boolean',

        ]);

        $finalisasi = $request->boolean('finalisasi');

        // $diagnosisItems = [];
        // $prosedurItems = [];

        // if ($finalisasi) {

        //     $diagnosisItems = json_decode(
        //         $request->input('diagnosis_items', '[]'),
        //         true
        //     );

        //     $prosedurItems = json_decode(
        //         $request->input('prosedur_items', '[]'),
        //         true
        //     );

        //     if (
        //         !is_array($diagnosisItems)
        //         || !is_array($prosedurItems)
        //     ) {
        //         return response()->json([
        //             'success' => false,
        //             'message' => 'Format data diagnosis atau prosedur tidak valid.',
        //         ], 422);
        //     }
        // }

        $now = Carbon::now('Asia/Jakarta');

        /*
         * Ambil hanya field yang memang ada pada tabel.
         */
        $payload = [];

        foreach (self::FIELDS as $field) {
            $payload[$field] = $validated[$field] ?? null;
        }

        /*
        |--------------------------------------------------------------------------
        | FIELD SNAPSHOT DIAGNOSIS DAN PROSEDUR
        |--------------------------------------------------------------------------
        |
        | Lima kolom ini tidak boleh ikut diperbarui ketika simpan biasa.
        | Snapshot hanya diperbarui ketika finalisasi.
        |
        */

        $snapshotFields = [
            'diagnosa_utama',
            'diagnosa_sekunder',
            'diagnosa_dokter_icd10',
            'diagnosa_perawat',
            'diagnosa_dokter_icd9',
        ];

        // Keluarkan field snapshot dari payload utama.
        // Tujuannya agar simpan biasa tidak mengosongkan snapshot sebelumnya.
        foreach ($snapshotFields as $field) {
            unset($payload[$field]);
        }

        try {

            $result = DB::transaction(function () use (
                $kunjungan,
                $payload,
                $finalisasi,
                $now,
                $userId
            ) {

                /*
                 * Cari data berdasarkan kunjungan.
                 * Lock data agar tidak terjadi perubahan bersamaan.
                 */
                $record = DB::table(self::TABLE)
                    ->where('kunjungan', $kunjungan)
                    ->where('status', 1)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                /*
                 * Jika sudah final, tidak boleh disimpan ulang.
                 * Harus melalui Batal Final terlebih dahulu.
                 */
                if ($record && (int) $record->final === 1) {
                    return 'locked';
                }

                /*
                |--------------------------------------------------------------------------
                | FINALISASI DIAGNOSIS DAN PROSEDUR
                |--------------------------------------------------------------------------
                |
                | Semua perubahan diagnosis dan prosedur baru disimpan ketika finalisasi.
                |
                | Alur:
                | 1. Ambil NOPEN berdasarkan KUNJUNGAN.
                | 2. Sinkronisasi diagnosis.
                | 3. Sinkronisasi prosedur.
                | 4. Ambil kembali data terbaru melalui AddOnPengkajianController.
                | 5. Susun snapshot Resume Ranap.
                |
                */

                if ($finalisasi) {

                    /*
                    |--------------------------------------------------------------------------
                    | AMBIL DATA DIAGNOSIS DAN PROSEDUR TERBARU
                    |--------------------------------------------------------------------------
                    |
                    | Diagnosis dan prosedur sudah disimpan langsung ke database
                    | ketika petugas menambahkan atau menghapus data.
                    |
                    | Pada tahap finalisasi, sistem hanya membaca data aktif
                    | untuk menyusun snapshot Resume Rawat Inap.
                    |
                    | Tidak ada INSERT atau UPDATE diagnosis/prosedur di sini.
                    |
                    */
                    $addOn = app(AddOnPengkajianController::class);

                    // ==========================================================
                    // AMBIL DIAGNOSIS ICD-10
                    // ==========================================================

                    $responseDiagnosis = $addOn->getDiagnosis($kunjungan);

                    if (
                        !$responseDiagnosis instanceof \Illuminate\Http\JsonResponse
                        || $responseDiagnosis->getStatusCode() >= 400
                    ) {
                        throw new \RuntimeException(
                            'Gagal mengambil data diagnosis ICD-10.'
                        );
                    }

                    $diagnosisRows = $responseDiagnosis->getData(true);

                    // ==========================================================
                    // AMBIL PROSEDUR ICD-9-CM
                    // ==========================================================

                    $responseProsedur = $addOn->getProsedur($kunjungan);

                    if (
                        !$responseProsedur instanceof \Illuminate\Http\JsonResponse
                        || $responseProsedur->getStatusCode() >= 400
                    ) {
                        throw new \RuntimeException(
                            'Gagal mengambil data prosedur ICD-9-CM.'
                        );
                    }

                    $prosedurRows = $responseProsedur->getData(true);

                    if (
                        !is_array($diagnosisRows)
                        || !is_array($prosedurRows)
                    ) {
                        throw new \RuntimeException(
                            'Format data diagnosis atau prosedur tidak valid.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | 5. SUSUN SNAPSHOT DIAGNOSIS ICD-10
                    |--------------------------------------------------------------------------
                    */

                    // Urutkan diagnosis utama terlebih dahulu.
                    // Diagnosis sekunder mengikuti urutan ID dari API.
                    usort($diagnosisRows, function ($a, $b) {
                        $utamaA = ($a['UTAMA'] ?? '') === 'UTAMA' ? 0 : 1;
                        $utamaB = ($b['UTAMA'] ?? '') === 'UTAMA' ? 0 : 1;

                        if ($utamaA !== $utamaB) {
                            return $utamaA <=> $utamaB;
                        }

                        return ((int) ($a['ID'] ?? 0)) <=> ((int) ($b['ID'] ?? 0));
                    });

                    $diagnosisUtama = [];
                    $diagnosisSekunder = [];
                    $diagnosisDokterICD10 = [];

                    foreach ($diagnosisRows as $row) {

                        if (!is_array($row)) {
                            continue;
                        }

                        $namaICD = trim((string) ($row['NAMA_DIAGNOSA'] ?? ''));
                        $diagnosaDokter = trim((string) ($row['DIAGNOSA'] ?? ''));
                        $kode = trim((string) ($row['KODE_DIAGNOSA'] ?? ''));
                        $utama = $row['UTAMA'] ?? '';

                        // ======================================================
                        // DIAGNOSA UTAMA / SEKUNDER ICD-10
                        // ======================================================

                        // Jangan membuang diagnosis hanya karena KODE kosong.
                        // Gunakan teks DIAGNOSA sebagai fallback.
                        $teksICD = '';

                        if ($kode !== '' && $namaICD !== '') {
                            $teksICD = "{$kode} - {$namaICD}";
                        } elseif ($kode !== '') {
                            $teksICD = $kode;
                        } elseif ($namaICD !== '') {
                            $teksICD = $namaICD;
                        } elseif ($diagnosaDokter !== '') {
                            $teksICD = $diagnosaDokter;
                        }

                        if ($teksICD !== '') {

                            if ($utama === 'UTAMA') {
                                $diagnosisUtama[] = $teksICD;
                            } else {
                                $diagnosisSekunder[] = $teksICD;
                            }
                        }

                        // ======================================================
                        // KETERANGAN ICD-10 / DIAGNOSA DOKTER
                        // ======================================================

                        if ($diagnosaDokter !== '') {
                            $diagnosisDokterICD10[] = $diagnosaDokter;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | 6. SUSUN SNAPSHOT PROSEDUR ICD-9-CM
                    |--------------------------------------------------------------------------
                    */

                    // Urutkan berdasarkan ID agar urutannya konsisten
                    // dengan data prosedur yang dikembalikan API.
                    usort($prosedurRows, function ($a, $b) {
                        return ((int) ($a['ID'] ?? 0)) <=> ((int) ($b['ID'] ?? 0));
                    });

                    $diagnosaPerawat = [];
                    $diagnosaDokterICD9 = [];

                    foreach ($prosedurRows as $row) {

                        $namaICD = trim((string) ($row['NAMA_TINDAKAN'] ?? ''));
                        $tindakanDokter = trim((string) ($row['TINDAKAN'] ?? ''));
                        $kode = trim((string) ($row['KODE_TINDAKAN'] ?? ''));

                        // DIAGNOSA PERAWAT
                        if ($namaICD !== '') {

                            $diagnosaPerawat[] = $kode !== ''
                                ? "{$kode} - {$namaICD}"
                                : $namaICD;
                        }

                        // DIAGNOSA DOKTER ICD-9
                        // Mengikuti urutan ID prosedur yang sama.
                        if ($tindakanDokter !== '') {
                            $diagnosaDokterICD9[] = $tindakanDokter;
                        }
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | 7. SIMPAN LIMA SNAPSHOT KE RESUME RANAP
                    |--------------------------------------------------------------------------
                    */

                    $payload['diagnosa_utama'] = implode("\n", $diagnosisUtama);
                    $payload['diagnosa_sekunder'] = implode("\n", $diagnosisSekunder);
                    $payload['diagnosa_perawat'] = implode("\n", $diagnosaPerawat);
                    $payload['diagnosa_dokter_icd10'] = implode(
                        "\n",
                        $diagnosisDokterICD10
                    );
                    $payload['diagnosa_dokter_icd9'] = implode(
                        "\n",
                        $diagnosaDokterICD9
                    );

                }

                /*
                 * Data yang akan disimpan.
                 */
                $saveData = array_merge($payload, [

                    'final' => $finalisasi ? 1 : 0,

                    'tgl_difinal' => $finalisasi
                        ? $now
                        : null,

                ]);

                /*
                 * INSERT jika belum ada.
                 */
                if (!$record) {

                    $saveData['kunjungan'] = $kunjungan;
                    $saveData['tgl_dibuat'] = $now;
                    $saveData['oleh'] = $userId;
                    $saveData['status'] = 1;

                    DB::table(self::TABLE)->insert($saveData);

                } else {

                    /*
                     * UPDATE jika sudah tersedia.
                     *
                     * oleh dan tgl_dibuat tidak diubah.
                     * Keduanya tetap mencatat pembuat awal.
                     */
                    DB::table(self::TABLE)
                        ->where('id', $record->id)
                        ->update($saveData);
                }

                /*
                |--------------------------------------------------------------------------
                | SINKRONISASI MEDICAL RECORD
                |--------------------------------------------------------------------------
                | Nomor kunjungan yang digunakan adalah kunjungan utama
                | Rawat Inap yang sedang dibuka.
                */

                $nopenUtama = DB::table('pendaftaran.kunjungan')
                    ->where('NOMOR', $kunjungan)
                    ->value('NOPEN');

                if (!$nopenUtama) {
                    throw new \RuntimeException(
                        'NOPEN Rawat Inap utama tidak ditemukan.'
                    );
                }

                $this->sinkronisasiMedicalRecord(
                    (string) $kunjungan,
                    (string) $nopenUtama,
                    $payload,
                    (int) $userId,
                    $now
                );

                return 'success';
            });

            /*
             * Penanganan hasil transaksi.
             */
            if ($result === 'inactive') {

                return response()->json([
                    'success' => false,
                    'message' => 'Data Resume Medis sudah tidak aktif.',
                ], 409);
            }

            if ($result === 'locked') {

                return response()->json([
                    'success' => false,
                    'message' => 'Resume Medis sudah difinalisasi. Silakan lakukan Batal Final terlebih dahulu.',
                ], 423);
            }

            // ======================================================
            // INFORMASI PETUGAS FINALISASI
            // ======================================================

            $olehNama = null;

            if ($finalisasi) {

                $nip = DB::table('aplikasi.pengguna')
                    ->where('ID', $userId)
                    ->where('STATUS', 1)
                    ->value('NIP');

                if ($nip) {
                    $olehNama = DB::table('master.pegawai')
                        ->where('NIP', $nip)
                        ->selectRaw(
                            'master.getNamaLengkapPegawai(NIP) AS NAMA'
                        )
                        ->value('NAMA');
                }
            }

            // ======================================================
            // RESPONSE
            // ======================================================

            return response()->json([
                'success' => true,

                'message' => $finalisasi
                    ? 'Resume Medis berhasil difinalisasi.'
                    : 'Data Resume Medis berhasil disimpan.',

                'data' => [
                    'kunjungan' => $kunjungan,

                    'status_final' => $finalisasi ? 1 : 0,

                    'oleh' => $finalisasi ? $userId : null,

                    'oleh_nama' => $olehNama,

                    'tgl_difinal' => $finalisasi
                        ? $now->toDateTimeString()
                        : null,

                    'tgl_difinal_text' => $finalisasi
                        ? $now->copy()->timezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB'
                        : null,
                ],
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan Resume Medis.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }


    /**
     * ==========================================================
     * BATAL FINAL RESUME MEDIS
     * ==========================================================
     *
     * POST:
     * /api/v2/emr/resume/ranap/{kunjungan}/batal-final
     */
    public function batalFinal(Request $request, $kunjungan)
    {
        $userId = Auth::id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pengguna tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $validated = $request->validate([
            'alasan_batal_final' => 'required|string|min:3|max:255',
        ], [
            'alasan_batal_final.required' => 'Alasan Batal Final wajib diisi.',
            'alasan_batal_final.min' => 'Alasan Batal Final minimal 3 karakter.',
            'alasan_batal_final.max' => 'Alasan Batal Final maksimal 255 karakter.',
        ]);

        try {
            $result = DB::transaction(function () use (
                $kunjungan,
                $validated,
                $userId
            ) {
                $record = DB::table(self::TABLE)
                    ->where('kunjungan', $kunjungan)
                    ->where('status', 1)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    return 'not_found';
                }

                if ((int) $record->final !== 1) {
                    return 'not_final';
                }

                DB::table(self::TABLE)
                    ->where('id', $record->id)
                    ->update([
                        'final' => 0,
                        'tgl_batal_final' => Carbon::now('Asia/Jakarta'),
                        'alasan_batal_final' => trim($validated['alasan_batal_final']),
                        'batal_final_oleh' => $userId,
                        'tgl_difinal' => null,
                    ]);

                return 'success';
            });

            if ($result === 'not_found') {
                return response()->json([
                    'success' => false,
                    'message' => 'Data Resume Medis tidak ditemukan atau sudah dihapus.',
                ], 404);
            }

            if ($result === 'not_final') {
                return response()->json([
                    'success' => false,
                    'message' => 'Resume Medis belum difinalisasi.',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Finalisasi Resume Medis berhasil dibatalkan.',
                'data' => [
                    'kunjungan' => $kunjungan,
                    'status_final' => 0,
                ],
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan finalisasi Resume Medis.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * ==========================================================
     * HAPUS RESUME MEDIS RAWAT INAP
     * ==========================================================
     *
     * POST:
     * /api/v2/emr/resume/ranap/{kunjungan}/hapus
     *
     * Soft delete hanya pada tabel resume_rawat_inap.
     */
    public function hapusResume(Request $request, $kunjungan)
    {
        $userId = Auth::id();

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pengguna tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $validated = $request->validate([
            'alasan_hapus' => 'required|string|min:3|max:255',
        ], [
            'alasan_hapus.required' => 'Alasan penghapusan wajib diisi.',
            'alasan_hapus.min' => 'Alasan penghapusan minimal 3 karakter.',
            'alasan_hapus.max' => 'Alasan penghapusan maksimal 255 karakter.',
        ]);

        try {
            $result = DB::transaction(function () use (
                $kunjungan,
                $validated,
                $userId
            ) {
                $record = DB::table(self::TABLE)
                    ->where('kunjungan', $kunjungan)
                    ->where('status', 1)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    return 'not_found';
                }

                DB::table(self::TABLE)
                    ->where('id', $record->id)
                    ->where('status', 1)
                    ->update([
                        'status' => 0,
                        'tgl_dihapus' => Carbon::now('Asia/Jakarta'),
                        'alasan_hapus' => trim($validated['alasan_hapus']),
                        'hapus_oleh' => $userId,
                    ]);

                return 'success';
            });

            if ($result === 'not_found') {
                return response()->json([
                    'success' => false,
                    'message' => 'Data Resume Medis tidak ditemukan atau sudah dihapus.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Resume Medis berhasil dihapus.',
                'data' => [
                    'kunjungan' => $kunjungan,
                    'status' => 0,
                ],
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus Resume Medis.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * ========================================================================
     * PRINT PREVIEW RESUME MEDIS RAWAT INAP
     * ========================================================================
     *
     * Word Template:
     * public/doc/klaim/resumemedis/rawatinap.docx
     *
     * Output PDF:
     * storage/app/public/files/klaim/resumemedis/preview/{kunjungan}/
     */
    public function printPreview($kunjungan, bool $returnPath = false)
    {
        $temporaryWord = null;
        $temporaryQr = null;

        try {
            /*
            |--------------------------------------------------------------------------
            | 1. AMBIL DATA RESUME MEDIS
            |--------------------------------------------------------------------------
            */

            $record = DB::table(self::TABLE)
                ->where('kunjungan', $kunjungan)
                ->where('status', 1)
                ->orderByDesc('id')
                ->first();

            if (!$record) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data Resume Medis Rawat Inap belum tersedia.',
                ], 404);
            }

            if ((int) $record->final !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data Resume Medis Rawat Inap belum difinalkan.',
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. IDENTITAS PASIEN DAN DPJP KUNJUNGAN UTAMA
            |--------------------------------------------------------------------------
            */

            $kunjunganUtama = DB::table('pendaftaran.kunjungan as pk')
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
                ->leftJoin(
                    'master.ruangan as ru',
                    'ru.ID',
                    '=',
                    'pk.RUANGAN'
                )
                ->leftJoin('ruang_kamar_tidur as rkt', function ($join) {
                    $join->on('pk.RUANG_KAMAR_TIDUR', '=', 'rkt.ID')
                        ->whereIn('rkt.STATUS', [1,2,3]);
                })
                ->leftJoin('master.ruang_kamar as rk', function ($join) {
                    $join->on('rkt.RUANG_KAMAR', '=', 'rk.ID')
                        ->where('rk.STATUS', 1);
                })
                ->join('master.dokter as dr', function ($join) {
                    $join->on('dr.ID', '=', 'pk.DPJP')
                        ->where('dr.STATUS', 1);
                })
                ->leftJoin('pendaftaran.penjamin as pj', 'pk.NOPEN', '=', 'pj.NOPEN')
                ->leftJoin('master.referensi as rf', function ($join) {
                    $join->on('pj.JENIS', '=', 'rf.ID')->where('rf.JENIS', '=', 10);
                })
                ->select([
                    'pk.NOMOR as KUNJUNGAN',
                    'pk.NOPEN',
                    'pk.MASUK as TGLMASUK',
                    'pk.KELUAR as TGLKELUAR',
                    'pk.DPJP',
                    'ps.TANGGAL_LAHIR AS TGLLAHIR',
                    DB::raw("
                        IF(
                            ps.JENIS_KELAMIN = 1,
                            'LAKI-LAKI',
                            IF(
                                ps.JENIS_KELAMIN = 2,
                                'PEREMPUAN',
                                'TIDAK DIKETAHUI'
                            )
                        ) AS JK
                    "),

                    'pp.NORM',
                    'pp.TANGGAL as TANGGAL_PENDAFTARAN',
                    'rf.DESKRIPSI as CARABAYAR',

                    'ps.*',

                    'ru.DESKRIPSI as NAMARUANGAN',
                    'rk.KAMAR as NAMAKAMAR',
                    'rkt.TEMPAT_TIDUR as NAMATT',

                    'dr.NIP as NIP_DOKTER',

                    DB::raw(
                        'master.getNamaLengkap(ps.NORM) as NAMALENGKAP'
                    ),

                    DB::raw(
                        'master.getAlamatPasienCustom(ps.NORM) as ALAMAT'
                    ),

                    DB::raw(
                        'master.getCariUmur(pp.TANGGAL, ps.TANGGAL_LAHIR) as UMUR'
                    ),

                    DB::raw(
                        'master.getNamaLengkapPegawai(dr.NIP) as NAMADOKTER'
                    ),
                ])
                ->where('pk.NOMOR', $kunjungan)
                ->where('pk.STATUS', '!=', 0)
                ->where('pp.STATUS', '!=', 0)
                ->first();

            if (!$kunjunganUtama) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data kunjungan utama atau DPJP tidak ditemukan.',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | 3. AMBIL TANDA TANGAN DPJP
            |--------------------------------------------------------------------------
            */

            $ttd_pegawai = DB::table(
                'simrspku_klaim.tanda_tangan_pegawai as ttp'
            )
                ->where('ttp.nip', $kunjunganUtama->NIP_DOKTER)
                ->where('ttp.status', 1)
                ->whereNull('ttp.deleted_at')
                ->inRandomOrder()
                ->first();

            $ttdDpjpPath = $ttd_pegawai->signature_path ?? null;

            /*
            |--------------------------------------------------------------------------
            | AMBIL TANDA TANGAN PASIEN / KELUARGA
            |--------------------------------------------------------------------------
            */
            $ttdPasien = DB::table('simrspku_klaim.tanda_tangan')
                ->where('kunjungan', $kunjungan)
                ->where('signature_path', 'LIKE', 'signatures/pasien/%')
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->first();

            $ttdPasienPath = $ttdPasien->signature_path ?? null;

            $getNamaKeluargaPasien = DB::table('master.keluarga_pasien')
                ->where('NORM', $kunjunganUtama->NORM)
                ->orderByDesc('id')
                ->first();

            $namaPihak = trim(
                $ttdPasien->nama_pihak
                    ?? $getNamaKeluargaPasien->NAMA
                    ?? $kunjunganUtama->NAMALENGKAP
                    ?? ''
            );

            /*
            |--------------------------------------------------------------------------
            | 4. MAPPING KONDISI KELUAR
            |--------------------------------------------------------------------------
            */

            $kondisiKeluar = [
                1 => 'Sembuh',
                2 => 'Membaik',
                3 => 'Belum Sembuh',
                4 => 'Meninggal <= 48 Jam',
                5 => 'Meninggal > 48 Jam',
                6 => 'DOA',
                7 => 'Rujuk RS Lain',
            ];

            $caraKeluar = [
                1 => 'Diijinkan Pulang',
                2 => 'Pulang Atas Permintaan Sendiri',
                3 => 'Dirujuk ke Rumah Sakit Lain',
                4 => 'Lari',
                5 => 'Pindah RS <Lain></Lain>',
                6 => 'Meninggal',
                7 => 'Dead On Arrival (DOA)',
                8 => 'Lain-lain',
            ];

            $layananLanjutan = [
                1 => 'Poliklinik RS',
                2 => 'RS Lain',
                3 => 'Faskes Pertama',
                4 => 'Dokter Luar',
                5 => 'Komunitas',
            ];

            $tingkatKesadaran = DB::table('master.referensi as ref')
                                ->select('ID','DESKRIPSI','SCORING')
                                ->where('ref.JENIS', 179)
                                ->where('ref.STATUS', 1)
                                ->pluck('DESKRIPSI', 'ID')
                                ->toArray();
            // $tingkatKesadaran = [
            //     1 => 'Sadar Baik / Alert',
            //     2 => 'Berespon dengan kata-kata / Voice',
            //     3 => 'Hanya berespons jika dirangsang nyeri / Pain',
            //     4 => 'Pasien tidak sadar / Unresponsive',
            // ];

            /*
            |--------------------------------------------------------------------------
            | 5. HELPER FORMAT TANGGAL
            |--------------------------------------------------------------------------
            */

            $formatTanggal = function ($tanggal) {
                if (empty($tanggal)) {
                    return '-';
                }

                try {
                    return Carbon::parse($tanggal)
                        ->timezone('Asia/Jakarta')
                        ->locale('id')
                        ->translatedFormat('d F Y');
                } catch (\Throwable $e) {
                    return (string) $tanggal;
                }
            };

            $formatTanggalJam = function ($tanggal) {
                if (empty($tanggal)) {
                    return '-';
                }

                try {
                    return Carbon::parse($tanggal)
                        ->timezone('Asia/Jakarta')
                        ->format('d-m-Y H:i') . ' WIB';
                } catch (\Throwable $e) {
                    return (string) $tanggal;
                }
            };

            /*
            |--------------------------------------------------------------------------
            | 6. TEMPLATE WORD
            |--------------------------------------------------------------------------
            */

            $templatePath = public_path(
                'doc/klaim/resumemedis/rawatinap.docx'
            );

            if (!File::exists($templatePath)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template Word Resume Medis Rawat Inap tidak ditemukan.',
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | 7. OUTPUT DIRECTORY
            |--------------------------------------------------------------------------
            */

            $outputDir = storage_path(
                'app/public/files/klaim/resumemedis/preview/' . $kunjungan
            );

            if (!File::exists($outputDir)) {
                File::makeDirectory(
                    $outputDir,
                    0755,
                    true
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 8. NAMA FILE
            |--------------------------------------------------------------------------
            */

            $fileName = 'resume_ranap_' . $kunjungan;

            $temporaryWord = $outputDir
                . DIRECTORY_SEPARATOR
                . $fileName
                . '.docx';

            $finalPdf = $outputDir
                . DIRECTORY_SEPARATOR
                . $fileName
                . '.pdf';

            /*
            |--------------------------------------------------------------------------
            | 9. HAPUS FILE LAMA
            |--------------------------------------------------------------------------
            */

            if (File::exists($temporaryWord)) {
                File::delete($temporaryWord);
            }

            if (File::exists($finalPdf)) {
                File::delete($finalPdf);
            }

            $addOn = app(AddOnPengkajianController::class);

            // ==========================================================
            // DIAGNOSIS ICD-10 DARI ADDON PENGKAJIAN
            // ==========================================================

            $responseDiagnosis = $addOn->getDiagnosis($kunjungan);

            if (
                !$responseDiagnosis instanceof \Illuminate\Http\JsonResponse
                || $responseDiagnosis->getStatusCode() >= 400
            ) {
                throw new \RuntimeException(
                    'Gagal mengambil data diagnosis ICD-10 untuk cetak Resume Ranap.'
                );
            }

            $diagnosisRows = $responseDiagnosis->getData(true);

            if (!is_array($diagnosisRows)) {
                throw new \RuntimeException(
                    'Format data diagnosis ICD-10 tidak valid.'
                );
            }

            // UTAMA terlebih dahulu, kemudian SEKUNDER berdasarkan ID.
            usort($diagnosisRows, function ($a, $b) {
                $utamaA = ($a['UTAMA'] ?? '') === 'UTAMA' ? 0 : 1;
                $utamaB = ($b['UTAMA'] ?? '') === 'UTAMA' ? 0 : 1;

                if ($utamaA !== $utamaB) {
                    return $utamaA <=> $utamaB;
                }

                return ((int) ($a['ID'] ?? 0)) <=> ((int) ($b['ID'] ?? 0));
            });

            $diagnosisUtama = [];
            $diagnosisSekunder = [];
            $diagnosisDokterICD10 = [];

            foreach ($diagnosisRows as $row) {
                $kode = trim((string) ($row['KODE_DIAGNOSA'] ?? ''));
                $namaICD = trim((string) ($row['NAMA_DIAGNOSA'] ?? ''));
                $diagnosaDokter = trim((string) ($row['DIAGNOSA'] ?? ''));
                $utama = ($row['UTAMA'] ?? '') === 'UTAMA';

                // Format diagnosis berdasarkan kode ICD-10
                $teksICD = '';

                if ($kode !== '' && $namaICD !== '') {
                    $teksICD = "{$kode} - {$namaICD}";
                } elseif ($kode !== '') {
                    $teksICD = $kode;
                } elseif ($namaICD !== '') {
                    $teksICD = $namaICD;
                }

                // Diagnosis utama dan sekunder hanya menggunakan data ICD-10
                if ($teksICD !== '') {
                    if ($utama) {
                        $diagnosisUtama[] = $teksICD;
                    } else {
                        $diagnosisSekunder[] = $teksICD;
                    }
                }

                // Diagnosis dokter mengambil kolom DIAGNOSA secara langsung
                if ($diagnosaDokter !== '') {
                    $diagnosisDokterICD10[] = $diagnosaDokter;
                }
            }

            // ==========================================================
            // PROSEDUR ICD-9-CM DARI ADDON PENGKAJIAN
            // ==========================================================

            $responseProsedur = $addOn->getProsedur($kunjungan);

            if (
                !$responseProsedur instanceof \Illuminate\Http\JsonResponse
                || $responseProsedur->getStatusCode() >= 400
            ) {
                throw new \RuntimeException(
                    'Gagal mengambil data prosedur ICD-9-CM untuk cetak Resume Ranap.'
                );
            }

            $prosedurRows = $responseProsedur->getData(true);

            if (!is_array($prosedurRows)) {
                throw new \RuntimeException(
                    'Format data prosedur ICD-9-CM tidak valid.'
                );
            }

            // Urutkan berdasarkan ID prosedur.
            usort($prosedurRows, function ($a, $b) {
                return ((int) ($a['ID'] ?? 0)) <=> ((int) ($b['ID'] ?? 0));
            });

            $diagnosaPerawat = [];
            $diagnosaDokterICD9 = [];

            foreach ($prosedurRows as $row) {

                if (!is_array($row)) {
                    continue;
                }

                $namaICD = trim((string) ($row['NAMA_TINDAKAN'] ?? ''));
                $tindakanDokter = trim((string) ($row['TINDAKAN'] ?? ''));
                $kode = trim((string) ($row['KODE_TINDAKAN'] ?? ''));

                // Diagnosis / tindakan perawat ICD-9-CM.
                $teksICD9 = '';

                if ($kode !== '' && $namaICD !== '') {
                    $teksICD9 = "{$kode} - {$namaICD}";
                } elseif ($kode !== '') {
                    $teksICD9 = $kode;
                } elseif ($namaICD !== '') {
                    $teksICD9 = $namaICD;
                } elseif ($tindakanDokter !== '') {
                    $teksICD9 = $tindakanDokter;
                }

                if ($teksICD9 !== '') {
                    $diagnosaPerawat[] = $teksICD9;
                }

                // Tindakan dokter.
                if ($tindakanDokter !== '') {
                    $diagnosaDokterICD9[] = $tindakanDokter;
                }
            }

            // ==========================================================
            // KONVERSI KE STRING UNTUK TEMPLATE WORD
            // ==========================================================

            $diagnosaUtamaText = implode("\n", $diagnosisUtama);
            $diagnosaSekunderText = implode("\n", $diagnosisSekunder);
            $diagnosaDokterICD10Text = implode("\n", $diagnosisDokterICD10);
            $diagnosaPerawatText = implode("\n", $diagnosaPerawat);
            $diagnosaDokterICD9Text = implode("\n", $diagnosaDokterICD9);

            /*
            |--------------------------------------------------------------------------
            | PEMERIKSAAN PENUNJANG
            |--------------------------------------------------------------------------
            */

            // RIWAYAT LABORATORIUM
            $labRows = collect(
                $addOn->getRiwayatLaborat($kunjungan)
            )->values();

            // RIWAYAT RADIOLOGI
            $radRows = collect(
                $addOn->getRiwayatRadiologi($kunjungan)
            )->values();

            // PENUNJANG LAIN
            $penunjangResponse = $addOn->getPenunjangLain($kunjungan);

            $penunjangData = $penunjangResponse->getData(true)['data'] ?? [];

            if ($penunjangData['HASIL']) {
                $penunjangText = implode("\n", [
                    ($penunjangData['HASIL'] ? 'HASIL : ' . $penunjangData['HASIL'] : ''),
                    ($penunjangData['KESIMPULAN'] ? 'KESIMPULAN : ' . $penunjangData['KESIMPULAN'] : ''),
                    ($penunjangData['DESKRIPSI'] ? 'DESKRIPSI : ' . $penunjangData['DESKRIPSI'] : ''),
                ]);
            } else {
                $penunjangText = 'Tidak Ada';
            }

            // ==========================================
            // TERAPI OBAT PULANG
            // ==========================================
            $obatRows = DB::table('layanan.farmasi AS lf')
                ->join('pendaftaran.kunjungan AS pk', 'lf.KUNJUNGAN', '=', 'pk.NOMOR')
                ->join('inventory.barang AS ib', 'lf.FARMASI', '=', 'ib.ID')
                ->join('layanan.order_resep AS o', 'o.NOMOR', '=', 'pk.REF')
                ->leftJoin('master.frekuensi_aturan_resep AS f', function ($join) {
                    $join->on('lf.FREKUENSI', '=', 'f.ID')
                        ->where('f.STATUS', '!=', 0);
                })
                ->where('lf.STATUS', '!=', 0)
                ->whereIn('pk.STATUS', [1, 2])
                ->where('pk.NOPEN', $kunjunganUtama->NOPEN)
                ->whereExists(function ($q) {
                    $q->select('rt.REF_ID')
                        ->from('pembayaran.rincian_tagihan AS rt')
                        ->whereColumn('rt.REF_ID', 'lf.ID')
                        ->where('rt.JENIS', 4);
                })
                ->where('o.RESEP_PASIEN_PULANG', 1)
                ->where(function ($q) {
                    $q->where('ib.KATEGORI', 'like', '101%')
                        ->orWhere('ib.KATEGORI', 'like', '102%');
                })
                ->orderBy('lf.RACIKAN')
                ->orderBy('lf.GROUP_RACIKAN')
                ->select(
                    'ib.NAMA AS NAMAOBAT',
                    'lf.JUMLAH',
                    'f.FREKUENSI',
                    'lf.DOSIS',
                    'lf.KETERANGAN',
                    'lf.PETUNJUK_RACIKAN',
                    'lf.RACIKAN AS RACIKAN_DASAR',
                    'lf.GROUP_RACIKAN AS GROUP_RACIKAN'
                )
                ->get();

            // Format informasi racikan
            $obatRows->transform(function ($item) {

                $racikanDasar = trim((string) ($item->RACIKAN_DASAR ?? ''));
                $groupRacikan = trim((string) ($item->GROUP_RACIKAN ?? ''));
                $petunjuk = trim((string) ($item->PETUNJUK_RACIKAN ?? ''));

                $racikanParts = collect([
                    $racikanDasar,
                    $groupRacikan,
                    $petunjuk,
                ])
                    ->filter(function ($value) {
                        // Abaikan kosong, 0, 00, 000, dan seterusnya
                        return $value !== '' && !preg_match('/^0+$/', $value);
                    })
                    ->values();

                $item->OBAT_RACIKAN = $racikanParts->implode(' | ');

                return $item;
            });

            // Helper untuk membuat isi kolom obat dengan baris baru
            $formatObatColumn = function ($column) use ($obatRows) {

                $textRun = new TextRun();

                if ($obatRows->isEmpty()) {
                    $textRun->addText('-');
                    return $textRun;
                }

                foreach ($obatRows as $index => $item) {

                    $value = trim((string) ($item->{$column} ?? ''));

                    if ($index > 0) {
                        $textRun->addTextBreak();
                    }

                    // Kolom racikan kosong tetap kosong, bukan tanda -
                    if ($column === 'OBAT_RACIKAN') {
                        $textRun->addText($value);
                    } else {
                        $textRun->addText($value !== '' ? $value : '-');
                    }
                }

                return $textRun;
            };

            // ==========================================
            // TANGGAL DAN RUANG KONTROL
            // ==========================================

            // Ambil data pasien pulang
            $pasienPulang = DB::table('layanan.pasien_pulang')
                ->where('NOPEN', $kunjunganUtama->NOPEN)
                ->where('STATUS', 1)
                ->first();

            // Ambil kunjungan saat pasien pulang
            $kunjunganPulang = $pasienPulang
                ? DB::table('pendaftaran.kunjungan')
                    ->where('NOMOR', $pasienPulang->KUNJUNGAN)
                    ->where('STATUS', '!=', 0)
                    ->first()
                : null;

            // Ambil jadwal kontrol
            $jadwalKontrol = $kunjunganPulang
                ? DB::table('medicalrecord.jadwal_kontrol')
                    ->where('KUNJUNGAN', $kunjunganPulang->NOMOR)
                    ->where('STATUS', '!=', 0)
                    ->first()
                : null;

            // Ambil nama ruangan kontrol
            $ruangKontrol = $jadwalKontrol
                ? DB::table('master.ruangan')
                    ->where('ID', $jadwalKontrol->RUANGAN)
                    ->where('STATUS', '!=', 0)
                    ->value('DESKRIPSI')
                : null;

            /*
            |--------------------------------------------------------------------------
            | 10. TEMPLATE PROCESSOR
            |--------------------------------------------------------------------------
            */
            Settings::setOutputEscapingEnabled(true);

            $templateProcessor = new TemplateProcessor($templatePath);

            // ==========================================
            // ISI TERAPI OBAT PULANG
            // ==========================================

            $templateProcessor->setComplexValue(
                'OBAT_NAMA',
                $formatObatColumn('NAMAOBAT')
            );

            $templateProcessor->setComplexValue(
                'OBAT_JUMLAH',
                $formatObatColumn('JUMLAH')
            );

            $templateProcessor->setComplexValue(
                'OBAT_DOSIS',
                $formatObatColumn('DOSIS')
            );

            $templateProcessor->setComplexValue(
                'OBAT_FREKUENSI',
                $formatObatColumn('FREKUENSI')
            );

            $templateProcessor->setComplexValue(
                'OBAT_CARA',
                $formatObatColumn('KETERANGAN')
            );

            $templateProcessor->setComplexValue(
                'OBAT_RACIKAN',
                $formatObatColumn('OBAT_RACIKAN')
            );

            /*
            |--------------------------------------------------------------------------
            | 11. DATA TEMPLATE
            |--------------------------------------------------------------------------
            */

            $data = [

                // INSTANSI
                'TITLE' => 'RESUME MEDIS RAWAT INAP',

                'NAMAINSTANSI' => 'RS PKU MUHAMMADIYAH SUKOHARJO',

                'ALAMATINST' => 'Jl. Mayor Sunaryo No.37, Gawanan, Sukoharjo',

                // IDENTITAS PASIEN
                'NORM' => str_pad(
                    (string) ($kunjunganUtama->NORM ?? ''),
                    8,
                    '0',
                    STR_PAD_LEFT
                ),

                'NAMALENGKAP' => $kunjunganUtama->NAMALENGKAP ?? '',
                'NAMA_PIHAK' => $namaPihak,

                'JENISKELAMIN' => (
                    $kunjunganUtama->JENIS_KELAMIN
                    ?? $kunjunganUtama->JK
                    ?? ''
                ),

                'TGLLAHIR' => $formatTanggal(
                    $kunjunganUtama->TGLLAHIR ?? null
                ),

                'JK' => $kunjunganUtama->JK ?? '',

                'UMUR' => $kunjunganUtama->UMUR ?? '',

                'ALAMAT' => $kunjunganUtama->ALAMAT ?? '',

                // KUNJUNGAN
                'KUNJUNGAN' => $kunjungan,
                'CARA_BAYAR' => $kunjunganUtama->CARABAYAR,

                'TGLDAFTAR' => $formatTanggalJam(
                    $kunjunganUtama->TANGGAL_PENDAFTARAN
                ),

                'TGLMASUK' => $formatTanggalJam(
                    $kunjunganUtama->TGLMASUK
                ),

                'TGLKELUAR' => $formatTanggalJam(
                    $kunjunganUtama->TGLKELUAR
                ),

                'RUANG_RAWAT' =>
                    $kunjunganUtama->NAMATT ? trim($kunjunganUtama->NAMARUANGAN . ' (' . $kunjunganUtama->NAMATT . ' - ' . $kunjunganUtama->NAMAKAMAR . ')') : '',

                // INFORMASI RAWAT INAP
                'INDIKASI_RANAP' => $record->indikasi ?? 'Tidak Ada',

                // RIWAYAT PENYAKIT
                'RPS' => FormatTeksDokumen::plainText($record->rps) ?: 'Tidak Ada',

                'RPD' => $record->rpd ?? 'Tidak Ada',

                'RA' => $record->ra ?? 'Tidak Ada',

                'RPM' => $record->rpm ?? 'Tidak Ada',

                'PEMERIKSAAN_FISIK' => FormatTeksDokumen::plainText($record->pemeriksaan_fisik) ?: 'Tidak Ada',

                // RIWAYAT LAB DAN RADIOLOGI FUNCTION ADA DIBAWAH
                'PENUNJANG_LAIN' => $penunjangText,

                // DIAGNOSIS DAN TERAPI
                'DIAGNOSA_UTAMA' => $diagnosaUtamaText,
                'DIAGNOSA_SEKUNDER' => $diagnosaSekunderText,
                'DIAGNOSA_DOKTER_ICD10' => $diagnosaDokterICD10Text,
                'DIAGNOSA_PERAWAT' => $diagnosaPerawatText,
                'DIAGNOSA_DOKTER_ICD9' => $diagnosaDokterICD9Text,

                'TERAPI' => FormatTeksDokumen::plainText($record->terapi) ?: 'Tidak Ada',

                // KONDISI KELUAR
                'KK_1' => $record->kondisi_keluar == 1 ? '☑' : '☐',
                'KK_2' => $record->kondisi_keluar == 2 ? '☑' : '☐',
                'KK_3' => $record->kondisi_keluar == 3 ? '☑' : '☐',
                'KK_4' => $record->kondisi_keluar == 4 ? '☑' : '☐',
                'KK_5' => $record->kondisi_keluar == 5 ? '☑' : '☐',
                'KK_6' => $record->kondisi_keluar == 6 ? '☑' : '☐',
                'KK_7' => $record->kondisi_keluar == 7 ? '☑' : '☐',
                'KK_8' => $record->kondisi_keluar == 8 ? '☑' : '☐',

                // CARA KELUAR
                'CK_1' => $record->cara_keluar == 1 ? '☑' : '☐',
                'CK_2' => $record->cara_keluar == 2 ? '☑' : '☐',
                'CK_3' => $record->cara_keluar == 3 ? '☑' : '☐',
                'CK_4' => $record->cara_keluar == 4 ? '☑' : '☐',
                'CK_5' => $record->cara_keluar == 5 ? '☑' : '☐',
                'CK_6' => $record->cara_keluar == 6 ? '☑' : '☐',
                'CK_7' => $record->cara_keluar == 7 ? '☑' : '☐',
                'CK_8' => $record->cara_keluar == 8 ? '☑' : '☐',
                'CK_9' => $record->cara_keluar == 9 ? '☑' : '☐',

                // KONDISI UMUM
                'KU_TD_UP' => $record->ku_td_up !== null
                    ? (int) $record->ku_td_up
                    : '',

                'KU_TD_DOWN' => $record->ku_td_down !== null
                    ? ' / ' . (int) $record->ku_td_down . ' mmHg'
                    : '',

                'KU_NAFAS' => $record->ku_nafas !== null
                    ? (int) $record->ku_nafas . ' x/Menit'
                    : '',

                'KU_TK' => $tingkatKesadaran[$record->ku_tk] ?? '',

                'KU_SN' => $record->ku_sn ?? '',

                'KU_NADI' => $record->ku_nadi !== null
                    ? (int) $record->ku_nadi . ' x/Menit'
                    : '',

                'KU_SUHU' => $record->ku_suhu !== null
                    ? $record->ku_suhu . ' °C'
                    : '',

                // 'LAYANAN_LANJUTAN' => $record->layanan_lanjutan ? '☑' : '☐',
                'LL_1' => $record->layanan_lanjutan == 1 ? '☑' : '☐',
                'LL_2' => $record->layanan_lanjutan == 2 ? '☑' : '☐',
                'LL_3' => $record->layanan_lanjutan == 3 ? '☑' : '☐',
                'LL_4' => $record->layanan_lanjutan == 4 ? '☑' : '☐',
                'LL_5' => $record->layanan_lanjutan == 5 ? '☑' : '☐',
                'EDUKASI' => $record->edukasi ?? '',

                // OBAT PULANG
                // 'OBAT_NAMA' => $formatObatColumn('NAMAOBAT'),
                // 'OBAT_JUMLAH' => $formatObatColumn('JUMLAH'),
                // 'OBAT_DOSIS' => $formatObatColumn('DOSIS'),
                // 'OBAT_FREKUENSI' => $formatObatColumn('FREKUENSI'),
                // 'OBAT_CARA' => $formatObatColumn('KETERANGAN'),
                // 'OBAT_RACIKAN' => $formatObatColumn('OBAT_RACIKAN'),

                // JADWAL KONTROL
                'TANGGAL_KONTROL' => !empty($jadwalKontrol->TANGGAL)
                    ? $formatTanggal($jadwalKontrol->TANGGAL)
                    : 'Tidak Ada',
                'RUANG_KONTROL' => $ruangKontrol ?: 'Tidak Ada',
                'NOMOR_KONTROL' => $jadwalKontrol->NOMOR ?? 'Tidak Ada',
                'NOMOR_REFERENSI' => $jadwalKontrol->NOMOR_REFERENSI ?? 'Tidak Ada',

                // DPJP
                'NAMA_DPJP' => $kunjunganUtama->NAMADOKTER  ?? '',
                'NIP_DPJP' => $kunjunganUtama->NIP_DOKTER ?? '',

                'TGL_FINAL' => $record->tgl_difinal ? $formatTanggalJam($record->tgl_difinal) : '',
                'TGL_SURAT' => $kunjunganUtama->TGLKELUAR ? $formatTanggal($kunjunganUtama->TGLKELUAR) : ($record->tgl_difinal ? $formatTanggal($record->tgl_difinal) : ''),
                // TANGGAL CETAK
                'TANGGAL_CETAK' => now('Asia/Jakarta')
                    ->locale('id')
                    ->isoFormat('D MMMM YYYY [Pukul] HH:mm:ss')
                    . ' WIB',
            ];

            /*
            |--------------------------------------------------------------------------
            | ADD LOGO RS
            |--------------------------------------------------------------------------
            */
            $logoPath = public_path('doc/klaim/resumemedis/logo-pku.png');
            if (is_file($logoPath)) {
                self::setImgWord($templateProcessor, 'LOGO_RS', $logoPath, 52);
            } else {
                $templateProcessor->setValue('LOGO_RS', '');
            }

            /*
            |--------------------------------------------------------------------------
            | 12. ISI PLACEHOLDER TEKS
            |--------------------------------------------------------------------------
            */
            foreach ($data as $key => $value) {
                $templateProcessor->setValue(
                    $key,
                    (string) ($value ?? '')
                );
            }

            // ==========================================
            // HELPER ISI TABEL WORD (CLONE ROW)
            // ==========================================
            $fillTableRows = function (
                string $marker,
                $rows,
                array $fields
            ) use ($templateProcessor) {

                $rows = collect($rows)->values();

                // Minimal satu baris agar tabel tetap tampil meskipun data kosong
                $templateProcessor->cloneRow(
                    $marker,
                    max(1, $rows->count())
                );

                // Jika tidak ada data, buat satu baris kosong
                if ($rows->isEmpty()) {
                    $rows = collect([null]);
                }

                foreach ($rows as $index => $row) {

                    $suffix = '#' . ($index + 1);

                    foreach ($fields as $placeholder => $resolver) {

                        $value = is_callable($resolver)
                            ? $resolver($row, $index)
                            : data_get($row, $resolver);

                        $value = ($value === null || trim((string) $value) === '')
                            ? '-'
                            : (string) $value;

                        $templateProcessor->setValue(
                            $placeholder . $suffix,
                            $value
                        );
                    }
                }
            };

            // ==========================================
            // TABEL LABORATORIUM
            // ==========================================
            $fillTableRows('LAB_NO', $labRows, [
                'LAB_NO' => fn($row, $i) => $row !== null ? $i + 1 : '-',

                'LAB_UNITPENGANTAR' => 'UNITPENGANTAR',
                'LAB_TANGGALHASIL' => 'TANGGALHASIL',
                'LAB_NAMATINDAKAN' => 'NAMATINDAKAN',
                'LAB_PARAMETER' => 'PARAMETER',
                'LAB_HASIL' => 'HASIL',
                'LAB_SATUAN' => 'SATUAN',
                'LAB_NILAI_RUJUKAN' => 'NILAI_RUJUKAN',
                'LAB_KETERANGAN' => 'KETERANGAN',
            ]);

            // ==========================================
            // TABEL RADIOLOGI
            // ==========================================
            $fillTableRows('RAD_NO', $radRows, [
                'RAD_NO' => fn($row, $i) => $row !== null ? $i + 1 : '-',

                'RAD_UNITPENGANTAR' => 'UNITPENGANTAR',
                'RAD_TANGGALHASIL' => 'TANGGAL',
                'RAD_NAMATINDAKAN' => 'NAMATINDAKAN',
                'RAD_KLINIS' => 'KLINIS',
                'RAD_KESAN' => 'KESAN',
                'RAD_USUL' => 'USUL',
                'RAD_HASIL' => 'HASIL',
                'RAD_BTK' => 'BTK',
                'RAD_DOKTER' => 'DOKTER',
            ]);

            /*
            |--------------------------------------------------------------------------
            | 13. MASUKKAN GAMBAR TANDA TANGAN DPJP
            |--------------------------------------------------------------------------
            */

            if (
                $ttdDpjpPath &&
                Storage::disk('public')->exists($ttdDpjpPath)
            ) {
                $imagePath = Storage::disk('public')->path(
                    $ttdDpjpPath
                );

                self::setImgWord(
                    $templateProcessor,
                    'TTD_DPJP',
                    $imagePath,
                    self::TTD_DPJP_MAX_WIDTH,
                    self::TTD_DPJP_MAX_HEIGHT
                );

            } else {
                // Jika TTD belum tersedia, placeholder dikosongkan.
                $templateProcessor->setValue('TTD_DPJP', '');
            }

            /*
            |--------------------------------------------------------------------------
            | 14. MASUKKAN TANDA TANGAN PASIEN / KELUARGA
            |--------------------------------------------------------------------------
            |
            | Jika tanda tangan tersedia:
            |   Gunakan gambar tanda tangan asli.
            |
            | Jika tanda tangan belum tersedia:
            |   Generate QR Code berisi nama pihak.
            |
            */

            $disk = Storage::disk('public');

            if (
                $ttdPasienPath &&
                $disk->exists($ttdPasienPath)
            ) {
                /*
                |--------------------------------------------------------------------------
                | A. TANDA TANGAN ASLI
                |--------------------------------------------------------------------------
                */

                $imagePath = $disk->path($ttdPasienPath);

                $imageInfo = @getimagesize($imagePath);

                if (
                    $imageInfo &&
                    $imageInfo[0] > 0 &&
                    $imageInfo[1] > 0
                ) {
                    self::setImgWord(
                        $templateProcessor,
                        'TTD_PASIEN',
                        $imagePath,
                        self::TTD_PASIEN_MAX_WIDTH,
                        self::TTD_PASIEN_MAX_HEIGHT
                    );

                } else {
                    $templateProcessor->setValue('TTD_PASIEN', '');
                }

            } else {

                /*
                |--------------------------------------------------------------------------
                | B. QR CODE NAMA PASIEN / KELUARGA
                |--------------------------------------------------------------------------
                */
                if ($namaPihak !== '') {

                    $temporaryQr = $outputDir
                        . DIRECTORY_SEPARATOR
                        . 'qr_ttd_pasien_' . uniqid() . '.png';

                    $options = new QROptions([
                        'outputInterface' => QRGdImagePNG::class,
                        'outputBase64'    => false,
                        'scale'            => 8,
                        'quietzoneSize'    => 4,
                    ]);

                    $qrCode = new QRCode($options);

                    // Generate QR Code berisi nama pasien / keluarga
                    $qrImage = $qrCode->render($namaPihak);

                    // Simpan file PNG secara fisik
                    File::put($temporaryQr, $qrImage);

                    if (File::exists($temporaryQr)) {

                        self::setImgWord(
                            $templateProcessor,
                            'TTD_PASIEN',
                            $temporaryQr,
                            self::TTD_QR_SIZE,
                            self::TTD_QR_SIZE
                        );

                    } else {
                        $templateProcessor->setValue('TTD_PASIEN', '');
                    }

                } else {
                    $templateProcessor->setValue('TTD_PASIEN', '');
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 14. SAVE DOCX
            |--------------------------------------------------------------------------
            */

            $templateProcessor->saveAs($temporaryWord);

            if (!File::exists($temporaryWord)) {
                throw new \Exception(
                    'Gagal membuat file DOCX Resume Medis Rawat Inap.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 15. CONVERT DOCX -> PDF MENGGUNAKAN LIBREOFFICE
            |--------------------------------------------------------------------------
            */

            [$success, $convertLog, $exitCode] =
                $this->libreOffice->generatePdf(
                    $temporaryWord,
                    $outputDir
                );

            clearstatcache(true, $finalPdf);

            if (
                !$success ||
                !File::exists($finalPdf) ||
                File::size($finalPdf) === 0
            ) {
                Log::error('Print Preview Resume Ranap gagal generate PDF', [
                    'kunjungan' => $kunjungan,
                    'temporaryWord' => $temporaryWord,
                    'finalPdf' => $finalPdf,
                    'exitCode' => $exitCode,
                    'convertLog' => $convertLog,
                ]);

                throw new \Exception(
                    'Gagal generate PDF Resume Medis Rawat Inap.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 16. HAPUS DOCX TEMPORARY
            |--------------------------------------------------------------------------
            */
            if (File::exists($temporaryWord)) {
                File::delete($temporaryWord);
            }

            /*
            |--------------------------------------------------------------------------
            | CLEANUP QR TEMPORARY
            |--------------------------------------------------------------------------
            */
            if ($temporaryQr && File::exists($temporaryQr)) {
                File::delete($temporaryQr);
                $temporaryQr = null;
            }

            /*
            |--------------------------------------------------------------------------
            | 17. RETURN PDF
            |--------------------------------------------------------------------------
            */
            if ($returnPath) {
                return $finalPdf;
            }
            return response()->file($finalPdf, [
                'Content-Type'              => 'application/pdf',
                'Content-Disposition'       => 'inline; filename="' . $fileName . '.pdf"',
                'Cache-Control'             => 'private, no-store, no-cache, must-revalidate, max-age=0',
                'Pragma'                   => 'no-cache',
                'Expires'                  => '0',
                'X-Content-Type-Options'   => 'nosniff',
            ]);
        } catch (\Throwable $e) {

            // Bersihkan QR temporary jika terjadi error
            if ($temporaryQr && File::exists($temporaryQr)) {
                try {
                    File::delete($temporaryQr);
                } catch (\Throwable $cleanupError) {
                    Log::warning('Gagal menghapus QR temporary Resume Ranap', [
                        'file' => $temporaryQr,
                        'message' => $cleanupError->getMessage(),
                    ]);
                }
            }
            Log::error('Print Preview Resume Ranap Exception', [
                'kunjungan' => $kunjungan,
                'message'   => $e->getMessage(),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
            ]);

            // Bersihkan DOCX temporary jika terjadi error
            if ($temporaryWord && File::exists($temporaryWord)) {
                try {
                    File::delete($temporaryWord);
                } catch (\Throwable $cleanupError) {
                    Log::warning('Gagal menghapus DOCX temporary Resume Ranap', [
                        'file' => $temporaryWord,
                        'message' => $cleanupError->getMessage(),
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyiapkan Preview Resume Medis Rawat Inap.',
            ], 500);
        }
    }

    // ====================================================================================================================================
    // =============================================================  ADD ONS  ============================================================
    // ====================================================================================================================================
    // public static function setImgWord(TemplateProcessor $templateProcessor, string $key, string $imagePath, int $targetWidth)
    // {
    //     if (!file_exists($imagePath)) {
    //         throw new \Exception("Gambar TTE tidak ditemukan: {$imagePath}");
    //     }

    //     [$originalWidth, $originalHeight] = getimagesize($imagePath);

    //     if ($originalWidth === 0) {
    //         throw new \Exception("Lebar gambar 0: {$imagePath}");
    //     }

    //     $ratio = $originalHeight / $originalWidth;
    //     $targetHeight = $targetWidth * $ratio;

    //     $templateProcessor->setImageValue($key, [
    //         'path' => $imagePath,
    //         'width' => $targetWidth,
    //         'height' => $targetHeight,
    //     ]);
    // }
    public static function setImgWord(
        TemplateProcessor $templateProcessor,
        string $key,
        string $imagePath,
        int $maxWidth = 70,
        int $maxHeight = 45
    ) {
        if (!file_exists($imagePath)) {
            throw new \Exception("Gambar TTE tidak ditemukan: {$imagePath}");
        }

        $imageInfo = @getimagesize($imagePath);

        if (
            !$imageInfo ||
            $imageInfo[0] <= 0 ||
            $imageInfo[1] <= 0
        ) {
            throw new \Exception("Dimensi gambar tidak valid: {$imagePath}");
        }

        [$originalWidth, $originalHeight] = $imageInfo;

        // Hitung skala berdasarkan batas lebar dan tinggi.
        // Nilai 1 mencegah gambar kecil diperbesar.
        $scale = min(
            $maxWidth / $originalWidth,
            $maxHeight / $originalHeight,
            1
        );

        // Pertahankan rasio asli gambar.
        $targetWidth = max(
            1,
            (int) round($originalWidth * $scale)
        );

        $targetHeight = max(
            1,
            (int) round($originalHeight * $scale)
        );

        $templateProcessor->setImageValue($key, [
            'path'   => $imagePath,
            'width'  => $targetWidth,
            'height' => $targetHeight,
        ]);
    }
}

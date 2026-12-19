<?php

namespace App\Http\Controllers\EMR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use Throwable;

class ApiUploadController extends Controller
{
    private const JENIS_FILE = 10;
    private const FOLDER_UPLOAD = 'files/upload';
    private const TEMP_FOLDER = 'app/temp/upload-emr';

    /**
     * Batas upload maksimal 20 MB.
     */
    // private const MAX_FILE_SIZE = 20480;

    /**
     * Batas upload maksimal 10 MB.
     */
    private const MAX_FILE_SIZE = 10240;

    /**
     * Pengaturan optimasi gambar.
     */
    private const IMAGE_MAX_WIDTH = 1800;
    private const IMAGE_MAX_HEIGHT = 2400;
    private const IMAGE_QUALITY = 78;

    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index($nomor)
    {
        $kunjungan = $this->getKunjungan($nomor);

        abort_unless(
            $kunjungan,
            404,
            'Data kunjungan tidak ditemukan.'
        );

        $files = $this->queryFilesByKunjungan($nomor)->get();

        $list = [
            'KUNJUNGAN' => $nomor,
            'NORM' => $kunjungan->NORM,
        ];

        return view('emr.file-upload', compact('files', 'list'));
    }

    /*
    |--------------------------------------------------------------------------
    | DATA KUNJUNGAN
    |--------------------------------------------------------------------------
    */

    private function getKunjungan($nomor)
    {
        return DB::table('pendaftaran.kunjungan as pk')
            ->join(
                'pendaftaran.pendaftaran as pp',
                'pp.NOMOR',
                '=',
                'pk.NOPEN'
            )
            ->where('pk.NOMOR', $nomor)
            ->select(
                'pk.NOMOR',
                'pk.NOPEN',
                'pk.MASUK',
                'pp.NORM'
            )
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY FILE KUNJUNGAN
    |--------------------------------------------------------------------------
    */

    private function queryFilesByKunjungan($nomor)
    {
        return DB::table('simrspku_klaim.klaim_file as kf')
            ->leftJoin(
                'aplikasi.pengguna as pe',
                'pe.ID',
                '=',
                'kf.user'
            )
            ->where('kf.nomor', $nomor)
            ->where('kf.jenis', self::JENIS_FILE)
            ->whereNull('kf.deleted_at')
            ->select(
                'kf.*',
                'pe.NAMA as nama_user'
            )
            ->orderByDesc('kf.created_at')
            ->orderByDesc('kf.id');
    }

    /*
    |--------------------------------------------------------------------------
    | LIST FILE KUNJUNGAN DAN RIWAYAT RM
    |--------------------------------------------------------------------------
    */

    public function listFiles($nomor)
    {
        $kunjungan = $this->getKunjungan($nomor);

        if (!$kunjungan) {
            return response()->json([
                'success' => false,
                'message' => 'Data kunjungan tidak ditemukan.',
            ], 404);
        }

        // File kunjungan saat ini.
        $filesCurrent = $this->queryFilesByKunjungan($nomor)
            ->get()
            ->map(function ($file) {
                $file->is_current = true;

                $file->preview_url = route(
                    'file.tambahan.preview',
                    [$file->nomor, $file->id]
                );

                return $file;
            });

        // Cari seluruh nomor kunjungan pasien dengan RM yang sama.
        $nomorKunjungan = DB::table('pendaftaran.pendaftaran as pp')
            ->join(
                'pendaftaran.kunjungan as pk',
                'pk.NOPEN',
                '=',
                'pp.NOMOR'
            )
            ->where('pp.NORM', $kunjungan->NORM)
            ->pluck('pk.NOMOR')
            ->unique()
            ->values()
            ->all();

        // Jangan tampilkan kunjungan aktif dua kali di bagian riwayat.
        $nomorRiwayat = array_values(array_filter(
            $nomorKunjungan,
            fn ($item) => (string) $item !== (string) $nomor
        ));

        $history = collect();

        if (!empty($nomorRiwayat)) {
            $history = DB::table('simrspku_klaim.klaim_file as kf')
                ->leftJoin(
                    'pendaftaran.kunjungan as pk',
                    'pk.NOMOR',
                    '=',
                    'kf.nomor'
                )
                ->leftJoin(
                    'pendaftaran.pendaftaran as pp',
                    'pp.NOMOR',
                    '=',
                    'pk.NOPEN'
                )
                ->leftJoin(
                    'aplikasi.pengguna as pe',
                    'pe.ID',
                    '=',
                    'kf.user'
                )
                ->whereIn('kf.nomor', $nomorRiwayat)
                ->where('kf.jenis', self::JENIS_FILE)
                ->whereNull('kf.deleted_at')
                ->select(
                    'kf.*',
                    'pp.NORM',
                    'pk.MASUK as tanggal_kunjungan',
                    'pe.NAMA as nama_user'
                )
                ->orderByDesc('kf.created_at')
                ->orderByDesc('kf.id')
                ->get()
                ->map(function ($file) {
                    $file->is_current = false;

                    // Gunakan nomor kunjungan asal file.
                    $file->preview_url = route(
                        'file.tambahan.preview',
                        [$file->nomor, $file->id]
                    );

                    return $file;
                });
        }

        return response()->json([
            'success' => true,
            'kunjungan' => $nomor,
            'norm' => $kunjungan->NORM,
            'count_current' => $filesCurrent->count(),
            'count_history' => $history->count(),
            'files' => $filesCurrent,
            'history' => $history,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI MIME FILE
    |--------------------------------------------------------------------------
    */

    private function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return $finfo->file($path) ?: '';
    }

    private function validateFileType(string $path): string
    {
        $mime = $this->detectMime($path);

        $allowed = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        if (!in_array($mime, $allowed, true)) {
            throw new \RuntimeException(
                'File hanya boleh berupa PDF, JPG, JPEG, atau PNG.'
            );
        }

        return $mime;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI SIGNATURE PDF
    |--------------------------------------------------------------------------
    */

    private function validatePdf(string $path): void
    {
        $handle = fopen($path, 'rb');

        if (!$handle) {
            throw new \RuntimeException(
                'File PDF tidak dapat dibaca.'
            );
        }

        try {
            // Header PDF secara teknis dapat berada dalam 1024 byte awal.
            $header = fread($handle, 1024);
        } finally {
            fclose($handle);
        }

        if ($header === false || strpos($header, '%PDF-') === false) {
            throw new \RuntimeException(
                'Struktur file PDF tidak valid.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | OPTIMASI GAMBAR MENGGUNAKAN GD
    |--------------------------------------------------------------------------
    |
    | JPG dan PNG akan:
    | - Dibaca menggunakan GD.
    | - Di-resize jika melebihi batas dimensi.
    | - Diubah menjadi JPEG.
    | - Menggunakan kualitas kompresi 78.
    | - Background transparan PNG diubah menjadi putih.
    |
    */

    private function optimizeImage(
        string $source,
        string $destination,
        string $mime
    ): void {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException(
                'Ekstensi PHP GD belum tersedia pada server.'
            );
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            default => false,
        };

        if (!$image) {
            throw new \RuntimeException(
                'Gambar tidak dapat dibaca atau format gambar rusak.'
            );
        }

        try {
            $originalWidth = imagesx($image);
            $originalHeight = imagesy($image);

            if ($originalWidth <= 0 || $originalHeight <= 0) {
                throw new \RuntimeException(
                    'Dimensi gambar tidak valid.'
                );
            }

            $ratio = min(
                self::IMAGE_MAX_WIDTH / $originalWidth,
                self::IMAGE_MAX_HEIGHT / $originalHeight,
                1
            );

            $newWidth = max(
                1,
                (int) round($originalWidth * $ratio)
            );

            $newHeight = max(
                1,
                (int) round($originalHeight * $ratio)
            );

            $optimized = imagecreatetruecolor(
                $newWidth,
                $newHeight
            );

            if (!$optimized) {
                throw new \RuntimeException(
                    'Gagal membuat gambar hasil optimasi.'
                );
            }

            try {
                // Background putih untuk menangani transparansi PNG.
                $white = imagecolorallocate(
                    $optimized,
                    255,
                    255,
                    255
                );

                imagefill($optimized, 0, 0, $white);

                imagecopyresampled(
                    $optimized,
                    $image,
                    0,
                    0,
                    0,
                    0,
                    $newWidth,
                    $newHeight,
                    $originalWidth,
                    $originalHeight
                );

                if (!imagejpeg(
                    $optimized,
                    $destination,
                    self::IMAGE_QUALITY
                )) {
                    throw new \RuntimeException(
                        'Gagal menyimpan gambar hasil optimasi.'
                    );
                }
            } finally {
                imagedestroy($optimized);
            }
        } finally {
            imagedestroy($image);
        }

        if (
            !File::exists($destination) ||
            File::size($destination) <= 0
        ) {
            throw new \RuntimeException(
                'Hasil optimasi gambar tidak valid.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONVERSI GAMBAR KE PDF MENGGUNAKAN FPDI
    |--------------------------------------------------------------------------
    */

    private function imageToPdf(
        string $source,
        string $destination
    ): void {
        $imageInfo = getimagesize($source);

        if (!$imageInfo) {
            throw new \RuntimeException(
                'Informasi gambar tidak valid.'
            );
        }

        $widthPx = $imageInfo[0];
        $heightPx = $imageInfo[1];

        // Konversi pixel ke milimeter.
        $widthMm = $widthPx * 0.264583;
        $heightMm = $heightPx * 0.264583;

        // Pilih orientasi berdasarkan proporsi gambar.
        $orientation = $widthPx > $heightPx ? 'L' : 'P';

        $pdf = new Fpdi($orientation, 'mm', 'A4');

        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // Ukuran kertas A4.
        $pageWidth = $orientation === 'L' ? 297 : 210;
        $pageHeight = $orientation === 'L' ? 210 : 297;

        // Margin 8 mm.
        $margin = 8;

        $availableWidth = $pageWidth - ($margin * 2);
        $availableHeight = $pageHeight - ($margin * 2);

        // Gambar disesuaikan agar tidak keluar dari halaman.
        $scale = min(
            $availableWidth / $widthMm,
            $availableHeight / $heightMm,
            1
        );

        $finalWidth = $widthMm * $scale;
        $finalHeight = $heightMm * $scale;

        // Posisi gambar di tengah halaman.
        $x = ($pageWidth - $finalWidth) / 2;
        $y = ($pageHeight - $finalHeight) / 2;

        $pdf->Image(
            $source,
            $x,
            $y,
            $finalWidth,
            $finalHeight,
            'JPG'
        );

        $pdf->Output('F', $destination);

        if (
            !File::exists($destination) ||
            File::size($destination) <= 0
        ) {
            throw new \RuntimeException(
                'Gagal mengonversi gambar menjadi PDF.'
            );
        }

        $this->validatePdf($destination);
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD
    |--------------------------------------------------------------------------
    */

    public function store(Request $request, $nomor)
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:' . self::MAX_FILE_SIZE,
            ],
            'nama_tambahan' => [
                'required',
                'string',
                'max:255',
            ],
        ], [
            'file.required' => 'Silakan pilih file terlebih dahulu.',
            'file.max' => 'Ukuran file melebihi batas ketentuan Upload.',
            'nama_tambahan.required' => 'Nama dokumen wajib diisi.',
        ]);

        $kunjungan = $this->getKunjungan($nomor);

        if (!$kunjungan) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor kunjungan tidak ditemukan.',
            ], 404);
        }

        $uploadedFile = $request->file('file');

        // if ($uploadedFile && !$uploadedFile->isValid()) {
        //     logger()->error('EMR UPLOAD ERROR', [
        //         'error_code' => $uploadedFile->getError(),
        //         'error_message' => $uploadedFile->getErrorMessage(),
        //         'upload_max_filesize' => ini_get('upload_max_filesize'),
        //         'post_max_size' => ini_get('post_max_size'),
        //         'upload_tmp_dir' => ini_get('upload_tmp_dir'),
        //         'sys_temp_dir' => sys_get_temp_dir(),
        //     ]);

        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Upload gagal pada PHP.',
        //         'debug' => config('app.debug') ? [
        //             'error_code' => $uploadedFile->getError(),
        //             'error_message' => $uploadedFile->getErrorMessage(),
        //             'upload_max_filesize' => ini_get('upload_max_filesize'),
        //             'post_max_size' => ini_get('post_max_size'),
        //         ] : null,
        //     ], 422);
        // }

        $temporaryFiles = [];
        $storedPath = null;

        try {
            $sourcePath = $uploadedFile->getPathname();

            // Validasi berdasarkan MIME aktual, bukan ekstensi saja.
            $mime = $this->validateFileType($sourcePath);

            $tempDir = storage_path(self::TEMP_FOLDER);

            File::ensureDirectoryExists($tempDir);

            $tempPdf = $tempDir . '/' . Str::uuid() . '.pdf';

            $temporaryFiles[] = $tempPdf;

            if ($mime === 'application/pdf') {
                // PDF disimpan dalam bentuk aslinya.
                $this->validatePdf($sourcePath);

                if (!copy($sourcePath, $tempPdf)) {
                    throw new \RuntimeException(
                        'Gagal memproses file PDF.'
                    );
                }
            } else {
                // Optimasi gambar terlebih dahulu.
                $optimizedImage = $tempDir . '/' . Str::uuid() . '.jpg';

                $temporaryFiles[] = $optimizedImage;

                $this->optimizeImage(
                    $sourcePath,
                    $optimizedImage,
                    $mime
                );

                // Konversi gambar hasil optimasi menjadi PDF.
                $this->imageToPdf(
                    $optimizedImage,
                    $tempPdf
                );
            }

            $this->validatePdf($tempPdf);

            /*
             * Simpan file.
             *
             * Gunakan transaksi agar nomor sub_jenis dan insert
             * klaim_file dikelola dalam satu proses.
             */
            $storedPath = DB::transaction(function () use (
                $nomor,
                $request,
                $tempPdf
            ) {
                $subJenis = ((int) DB::table(
                    'simrspku_klaim.klaim_file'
                )
                    ->where('nomor', $nomor)
                    ->where('jenis', self::JENIS_FILE)
                    ->lockForUpdate()
                    ->max('sub_jenis')) + 1;

                $filename = $nomor
                    . '-'
                    . str_pad($subJenis, 2, '0', STR_PAD_LEFT)
                    . '-'
                    . Str::lower(Str::random(8))
                    . '.pdf';

                $path = self::FOLDER_UPLOAD . '/' . $filename;

                $stored = Storage::disk('public')->put(
                    $path,
                    File::get($tempPdf)
                );

                if (!$stored) {
                    throw new \RuntimeException(
                        'Gagal menyimpan file ke storage.'
                    );
                }

                try {
                    $user = auth()->user();

                    $userId = $user->ID ?? auth()->id();

                    DB::table('simrspku_klaim.klaim_file')
                        ->insert([
                            'jenis' => self::JENIS_FILE,
                            'sub_jenis' => $subJenis,
                            'nomor' => $nomor,
                            'title' => $filename,
                            'filename' => $path,
                            'nama_tambahan' => $request->input(
                                'nama_tambahan'
                            ),
                            'user' => $userId,
                            'status' => 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                } catch (Throwable $e) {
                    Storage::disk('public')->delete($path);

                    throw $e;
                }

                return $path;
            });

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil diunggah.',
                'filename' => basename($storedPath),
                'path' => $storedPath,
                'size' => Storage::disk('public')->size(
                    $storedPath
                ),
            ]);
        } catch (Throwable $e) {
            report($e);

            // Bersihkan file jika penyimpanan gagal.
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? $e->getMessage()
                    : 'Terjadi kesalahan saat memproses dokumen.',
            ], 422);
        } finally {
            foreach ($temporaryFiles as $file) {
                if (File::exists($file)) {
                    File::delete($file);
                }
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW FILE
    |--------------------------------------------------------------------------
    */

    public function preview($nomor, $id)
    {
        $file = DB::table('simrspku_klaim.klaim_file')
            ->where('id', $id)
            ->where('nomor', $nomor)
            ->where('jenis', self::JENIS_FILE)
            ->whereNull('deleted_at')
            ->first();

        abort_unless(
            $file,
            404,
            'File tidak ditemukan.'
        );

        abort_unless(
            Storage::disk('public')->exists($file->filename),
            404,
            'File fisik tidak ditemukan.'
        );

        $absolutePath = Storage::disk('public')->path(
            $file->filename
        );

        $this->validatePdf($absolutePath);

        return response()->file(
            $absolutePath,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' =>
                    'inline; filename="' .
                    basename($file->filename) .
                    '"',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE FILE
    |--------------------------------------------------------------------------
    */

    public function destroy($nomor, $id)
    {
        $file = DB::table('simrspku_klaim.klaim_file')
            ->where('id', $id)
            ->where('nomor', $nomor)
            ->where('jenis', self::JENIS_FILE)
            ->whereNull('deleted_at')
            ->first();

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak ditemukan.',
            ], 404);
        }

        DB::table('simrspku_klaim.klaim_file')
            ->where('id', $file->id)
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => now(),
                'status' => 0,
                'updated_at' => now(),
            ]);

        // Hapus file fisik setelah soft delete berhasil.
        Storage::disk('public')->delete($file->filename);

        return response()->json([
            'success' => true,
            'message' => 'File berhasil dihapus.',
        ]);
    }
}

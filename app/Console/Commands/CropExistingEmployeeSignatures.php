<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CropExistingEmployeeSignatures extends Command
{
    /**
     * Simulasi:
     * php artisan signature:crop-existing
     *
     * Eksekusi:
     * php artisan signature:crop-existing --apply
     */
    protected $signature = 'signature:crop-existing
                            {--apply : Terapkan crop dan simpan perubahan}';

    protected $description = 'Crop PNG tanda tangan pegawai dan pasien yang sudah tersimpan';

    public function handle(): int
    {
        if (!extension_loaded('gd')) {
            $this->error('Ekstensi PHP GD belum tersedia.');
            return self::FAILURE;
        }

        $apply = $this->option('apply');

        if (!$apply) {
            $this->warn('MODE SIMULASI: file tidak akan diubah.');
            $this->info('Jalankan dengan --apply untuk menerapkan crop.');
        }

        $disk = Storage::disk('public');

        $tables = [
            'simrspku_klaim.tanda_tangan_pegawai' => 'Tanda Tangan Pegawai',
            'simrspku_klaim.tanda_tangan' => 'Tanda Tangan Pasien',
        ];

        $total = [
            'processed' => 0,
            'cropped' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($tables as $table => $label) {
            $this->newLine();
            $this->info("Memproses: {$label} ({$table})");
            $this->line(str_repeat('-', 70));

            DB::table($table)
                ->whereNull('deleted_at')
                ->whereNotNull('signature_path')
                ->where('signature_path', '<>', '')
                ->orderBy('id')
                ->chunkById(100, function ($rows) use (
                    $disk,
                    $apply,
                    $table,
                    $label,
                    &$total
                ) {
                    foreach ($rows as $row) {
                        $total['processed']++;

                        $path = trim($row->signature_path);

                        try {
                            if (!$disk->exists($path)) {
                                $this->warn(
                                    "[TIDAK DITEMUKAN] [{$label}] {$path}"
                                );

                                $total['skipped']++;
                                continue;
                            }

                            $original = $disk->get($path);

                            $result = $this->cropPng($original);

                            if ($result === null) {
                                $this->warn(
                                    "[PNG TIDAK VALID] [{$label}] {$path}"
                                );

                                $total['failed']++;
                                continue;
                            }

                            // Tidak ada perubahan ukuran / area crop.
                            if ($result === $original) {
                                $total['skipped']++;
                                continue;
                            }

                            if (!$apply) {
                                $this->info(
                                    "[SIMULASI] [{$label}] {$path}"
                                );

                                $total['cropped']++;
                                continue;
                            }

                            /*
                             * Backup berdasarkan tabel dan ID.
                             * Mencegah bentrok apabila ID sama
                             * pada kedua tabel.
                             */
                            $tableName = str_contains($table, '.')
                                ? substr($table, strrpos($table, '.') + 1)
                                : $table;

                            $backupPath = 'signatures/pegawai/backup-crop/'
                                . $tableName . '/'
                                . $row->id . '_'
                                . basename($path);

                            // Backup file asli sebelum ditimpa.
                            if (!$disk->exists($backupPath)) {
                                $backupSaved = $disk->copy(
                                    $path,
                                    $backupPath
                                );

                                if (!$backupSaved) {
                                    throw new \RuntimeException(
                                        "Gagal membuat backup: {$backupPath}"
                                    );
                                }
                            }

                            // Simpan hasil crop ke file asli.
                            $saved = $disk->put($path, $result);

                            if (!$saved) {
                                throw new \RuntimeException(
                                    "Gagal menyimpan hasil crop: {$path}"
                                );
                            }

                            $this->info(
                                "[BERHASIL] [{$label}] {$path}"
                            );

                            $total['cropped']++;

                        } catch (\Throwable $e) {
                            $this->error(
                                "[GAGAL] [{$label}] {$path}: "
                                . $e->getMessage()
                            );

                            $total['failed']++;
                        }
                    }
                }, 'id');
        }

        $this->newLine();
        $this->info('========== HASIL PROSES ==========');

        $this->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Total diperiksa', $total['processed']],
                ['Berhasil / perlu crop', $total['cropped']],
                ['Dilewati', $total['skipped']],
                ['Gagal', $total['failed']],
            ]
        );

        return $total['failed'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * Crop ruang transparan di sekitar tanda tangan.
     *
     * Mengembalikan:
     * - String PNG hasil crop jika berhasil.
     * - Data asli jika tidak perlu crop.
     * - Null jika PNG tidak valid atau proses gagal.
     */
    private function cropPng(string $data): ?string
    {
        $image = @imagecreatefromstring($data);

        if (!$image) {
            return null;
        }

        // Pastikan truecolor agar pembacaan alpha konsisten.
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($image, $x, $y);

                // Alpha GD: 0 = opaque, 127 = transparan.
                $alpha = ($rgba >> 24) & 0x7F;

                // Abaikan piksel yang hampir transparan.
                if ($alpha >= 126) {
                    continue;
                }

                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        // Tidak ada goresan yang terdeteksi.
        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($image);
            return $data;
        }

        $padding = 8;

        $cropX = max(0, $minX - $padding);
        $cropY = max(0, $minY - $padding);

        $cropRight = min($width - 1, $maxX + $padding);
        $cropBottom = min($height - 1, $maxY + $padding);

        $cropWidth = $cropRight - $cropX + 1;
        $cropHeight = $cropBottom - $cropY + 1;

        // Jika ukuran tidak berubah, tidak perlu menulis ulang.
        if ($cropWidth === $width && $cropHeight === $height) {
            imagedestroy($image);
            return $data;
        }

        $cropped = imagecrop($image, [
            'x' => $cropX,
            'y' => $cropY,
            'width' => $cropWidth,
            'height' => $cropHeight,
        ]);

        imagedestroy($image);

        if (!$cropped) {
            return null;
        }

        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);

        ob_start();

        $pngSaved = imagepng($cropped, null, 6);

        $result = ob_get_clean();

        imagedestroy($cropped);

        if (!$pngSaved || !is_string($result) || $result === '') {
            return null;
        }

        $this->line(sprintf(
            'Ukuran asli: %dx%d | Area tanda tangan: (%d,%d)-(%d,%d) | Ukuran crop: %dx%d',
            $width,
            $height,
            $cropX,
            $cropY,
            $cropRight,
            $cropBottom,
            $cropWidth,
            $cropHeight
        ));

        return $result;
    }
}

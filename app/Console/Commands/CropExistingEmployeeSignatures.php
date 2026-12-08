<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CropExistingEmployeeSignatures extends Command
{
    // Untuk Memeriksa File
    // php artisan signature:crop-existing

    // Eksekusi Crop dan Simpan Perubahan
    // php artisan signature:crop-existing --apply

    // Hasilnya:
    // - PNG lama akan ditimpa dengan PNG yang sudah di-crop.
    // - Nama file dan signature_path tetap sama.
    // - Database tidak perlu diubah.
    // - File asli dicadangkan di folder storage/app/public/signatures/pegawai/backup-crop/.
    // - TTE yang sudah ada tetap bisa digunakan tanpa pengguna melakukan tanda tangan ulang.

    protected $signature = 'signature:crop-existing
                            {--apply : Terapkan crop dan simpan perubahan}';

    protected $description = 'Crop PNG tanda tangan pegawai yang sudah tersimpan';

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

        $processed = 0;
        $cropped = 0;
        $skipped = 0;
        $failed = 0;

        DB::table('simrspku_klaim.tanda_tangan_pegawai')
            ->whereNull('deleted_at')
            ->whereNotNull('signature_path')
            ->where('signature_path', '<>', '')
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (
                $disk,
                $apply,
                &$processed,
                &$cropped,
                &$skipped,
                &$failed
            ) {
                foreach ($rows as $row) {
                    $processed++;

                    $path = $row->signature_path;

                    try {
                        if (!$disk->exists($path)) {
                            $this->warn("File tidak ditemukan: {$path}");
                            $skipped++;
                            continue;
                        }

                        $original = $disk->get($path);
                        $result = $this->cropPng($original);

                        if ($result === null) {
                            $this->warn("Gagal membaca PNG: {$path}");
                            $failed++;
                            continue;
                        }

                        // Hanya proses file yang benar-benar berubah setelah crop.
                        if ($result === $original) {
                            $skipped++;
                            continue;
                        }

                        $cropped++;

                        if (!$apply) {
                            $this->info("[SIMULASI] Perlu crop: {$path}");
                            continue;
                        }

                        // Backup file asli sebelum ditimpa.
                        $backupPath = 'signatures/pegawai/backup-crop/'
                            . $row->id . '_'
                            . basename($path);

                        if (!$disk->exists($backupPath)) {
                            $disk->copy($path, $backupPath);
                        }

                        // Simpan hanya file yang perlu crop.
                        $disk->put($path, $result);

                        $this->info("[BERHASIL] {$path}");

                    } catch (\Throwable $e) {
                        $this->error("Gagal {$path}: " . $e->getMessage());
                        $failed++;
                    }

                }
            }, 'id');

        $this->newLine();
        $this->info('=== HASIL PROSES ===');
        $this->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Total diperiksa', $processed],
                ['Berhasil / perlu crop', $cropped],
                ['Dilewati', $skipped],
                ['Gagal', $failed],
            ]
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Crop ruang transparan di sekitar tanda tangan.
     * Mengembalikan null jika file bukan PNG valid.
     */
    private function cropPng(string $data): ?string
    {
        $image = @imagecreatefromstring($data);

        if (!$image) {
            return null;
        }

        // Pastikan format truecolor agar pembacaan alpha konsisten.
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
        imagepng($cropped, null, 6);
        $result = ob_get_clean();

        imagedestroy($cropped);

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

        return is_string($result) && $result !== ''
            ? $result
            : null;
    }
}

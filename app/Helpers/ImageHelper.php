<?php

namespace App\Helpers;

class ImageHelper
{
    /**
     * Memotong area transparan di sekitar tanda tangan PNG.
     *
     * - Mendeteksi batas piksel tanda tangan.
     * - Menghilangkan ruang transparan.
     * - Mempertahankan transparansi PNG.
     * - Mempertahankan rasio gambar.
     * - Memberikan padding agar goresan tidak terpotong.
     */
    public static function trimTransparentPng(string $imageData): string
    {
        $image = @imagecreatefromstring($imageData);

        if (!$image) {
            return $imageData;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        // Cari batas piksel yang berisi tinta tanda tangan.
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {

                $rgba = imagecolorat($image, $x, $y);

                // Alpha GD: 0 = opaque, 127 = transparan.
                $alpha = ($rgba >> 24) & 0x7F;

                // Abaikan piksel yang hampir sepenuhnya transparan.
                if ($alpha >= 126) {
                    continue;
                }

                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        // Tidak ditemukan tinta.
        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($image);

            return $imageData;
        }

        // Padding agar goresan tidak terpotong.
        $padding = 8;

        $cropX = max(0, $minX - $padding);
        $cropY = max(0, $minY - $padding);

        $cropRight = min($width - 1, $maxX + $padding);
        $cropBottom = min($height - 1, $maxY + $padding);

        $cropWidth = $cropRight - $cropX + 1;
        $cropHeight = $cropBottom - $cropY + 1;

        $cropped = imagecrop($image, [
            'x' => $cropX,
            'y' => $cropY,
            'width' => $cropWidth,
            'height' => $cropHeight,
        ]);

        imagedestroy($image);

        if (!$cropped) {
            return $imageData;
        }

        // Pertahankan background transparan PNG.
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);

        ob_start();

        imagepng($cropped, null, 6);

        $croppedData = ob_get_clean();

        imagedestroy($cropped);

        return is_string($croppedData) && $croppedData !== ''
            ? $croppedData
            : $imageData;
    }
}

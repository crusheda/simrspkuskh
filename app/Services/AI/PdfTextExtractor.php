<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfTextExtractor
{
    /**
     * Mengekstrak teks dari PDF pada Laravel Storage.
     *
     * @param string $relativePath Path relatif pada disk public.
     */
    public function extract(string $relativePath): array
    {
        $disk = Storage::disk('public');

        if (!$disk->exists($relativePath)) {
            throw new RuntimeException(
                "File PDF tidak ditemukan: {$relativePath}"
            );
        }

        $absolutePath = $disk->path($relativePath);

        try {
            $parser = new Parser();

            $pdf = $parser->parseFile($absolutePath);

            $text = trim($pdf->getText());

            $details = $pdf->getDetails();

            return [
                'text' => $text,
                'pages' => (int) ($details['Pages'] ?? 0),
                'characters' => mb_strlen($text),
                'has_text' => $text !== '',
            ];

        } catch (Throwable $e) {
            throw new RuntimeException(
                'Gagal mengekstrak isi PDF.',
                0,
                $e
            );
        }
    }
}

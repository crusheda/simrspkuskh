<?php

namespace App\Helpers;

/**
 * Membersihkan teks dari editor HTML sebelum dimasukkan ke dokumen.
 */
final class FormatTeksDokumen
{
    /**
     * Mengubah HTML sederhana menjadi teks biasa dan mempertahankan jeda baris.
     */
    public static function plainText($value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;

        // Ubah tag yang biasanya menandai paragraf/baris menjadi newline.
        $text = preg_replace(
            '~<\s*(?:br\s*/?|/\s*(?:div|p|li|tr|h[1-6])\s*|(?:div|p|li|tr|h[1-6])\b[^>]*)>~i',
            "\n",
            $text
        );

        // Hapus tag HTML yang tersisa, lalu decode entity seperti &nbsp;.
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);

        // Rapikan spasi setiap baris dan buang baris kosong di awal/akhir.
        $lines = array_map(static function ($line): string {
            return trim((string) preg_replace('/[\t ]+/u', ' ', $line));
        }, explode("\n", $text));

        return trim(preg_replace('/\n{2,}/', "\n", implode("\n", $lines)));
    }
}

<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ClaimDocumentService
{
    /**
     * Mapping jenis dokumen klaim.
     *
     * Mengacu pada mapping jenis berkas di ApiSmartKlaimController.
     */
    protected array $documentTypes = [
        1  => 'SEP',
        2  => 'Resume Medis',
        3  => 'SKDP',
        4  => 'Dokumen Individual',
        5  => 'Billing',
        6  => 'Laboratorium',
        7  => 'Radiologi',
        8  => 'Triage',
        9  => 'Laporan Operasi',
        10 => 'Berkas Tambahan',
        11 => 'Berkas Rehabilitasi',
        12 => 'Kwitansi Resep',
    ];

    /**
     * Jenis dokumen yang digunakan untuk klaim reguler.
     */
    protected array $regularDocumentTypes = [
        1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11,
    ];

    /**
     * Jenis dokumen yang digunakan untuk klaim Farmasi.
     */
    protected array $pharmacyDocumentTypes = [
        1, 2, 6, 12,
    ];

    public function __construct(
        protected PdfTextExtractor $pdfTextExtractor
    ) {}

    /**
     * Mengambil dan mengekstrak dokumen klaim.
     *
     * @param string $nomor Nomor kunjungan/nomor klaim
     * @param string $mode regular atau farmasi
     */
    public function getDocuments(
        string $nomor,
        string $mode = 'regular'
    ): array {
        if (!in_array($mode, ['regular', 'farmasi'], true)) {
            throw new RuntimeException('Mode analisis klaim tidak valid.');
        }

        $jenisDokumen = $mode === 'farmasi'
            ? $this->pharmacyDocumentTypes
            : $this->regularDocumentTypes;

        $files = DB::table('simrspku_klaim.klaim_file')
            ->where('nomor', $nomor)
            ->where('status', true)
            ->whereNull('deleted_at')
            ->whereIn('jenis', $jenisDokumen)
            ->orderBy('jenis')
            ->orderBy('id')
            ->get();

        $documents = [];

        foreach ($files as $file) {
            $jenis = (int) $file->jenis;

            $document = [
                'id'         => $file->id,
                'nomor'      => $file->nomor,
                'jenis'      => $jenis,
                'jenis_nama' => $this->documentTypes[$jenis] ?? 'Dokumen Lainnya',
                'title'      => $file->title ?? null,
                'filename'   => $file->filename,
                'text'       => '',
                'pages'      => 0,
                'characters' => 0,
                'has_text'   => false,
                'status'     => 'pending',
                'error'      => null,
            ];

            try {
                $extracted = $this->pdfTextExtractor->extract(
                    $file->filename
                );

                $document['text'] = $extracted['text'];
                $document['pages'] = $extracted['pages'];
                $document['characters'] = $extracted['characters'];
                $document['has_text'] = $extracted['has_text'];

                $document['status'] = $extracted['has_text']
                    ? 'success'
                    : 'empty_text';

            } catch (Throwable $e) {
                $document['status'] = 'failed';
                $document['error'] = $e->getMessage();

                Log::warning('AI Smart Claim: gagal membaca dokumen.', [
                    'nomor' => $nomor,
                    'file_id' => $file->id,
                    'filename' => $file->filename,
                    'error' => $e->getMessage(),
                ]);
            }

            $documents[] = $document;
        }

        return [
            'nomor' => $nomor,
            'mode' => $mode,
            'total' => count($documents),
            'success' => count(array_filter(
                $documents,
                fn ($item) => $item['status'] === 'success'
            )),
            'empty_text' => count(array_filter(
                $documents,
                fn ($item) => $item['status'] === 'empty_text'
            )),
            'failed' => count(array_filter(
                $documents,
                fn ($item) => $item['status'] === 'failed'
            )),
            'documents' => $documents,
        ];
    }

    /**
     * Menyusun teks seluruh dokumen menjadi satu konteks AI.
     */
    public function buildContext(array $result): string
    {
        $context = [];

        foreach ($result['documents'] as $document) {
            if (!$document['has_text']) {
                continue;
            }

            $context[] = implode("\n", [
                '========================================',
                'JENIS DOKUMEN: ' . $document['jenis_nama'],
                'JUDUL: ' . ($document['title'] ?: '-'),
                'JUMLAH HALAMAN: ' . $document['pages'],
                '========================================',
                $document['text'],
            ]);
        }

        return implode("\n\n", $context);
    }
}

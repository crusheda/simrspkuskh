<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ClaimAnalysisService
{
    /**
     * Batas karakter konteks dokumen yang dikirim ke model.
     *
     * Nilai ini merupakan pembatas awal untuk menghindari
     * pengiriman dokumen yang terlalu besar ke model lokal.
     */
    protected int $maxContextCharacters = 30000;

    public function __construct(
        protected AIManager $ai,
        protected ClaimDocumentService $documents
    ) {}

    /**
     * Menjalankan analisis klaim.
     */
    public function analyze(
        string $nomor,
        string $mode = 'regular'
    ): array {
        $nomor = trim($nomor);

        if ($nomor === '') {
            throw new RuntimeException(
                'Nomor kunjungan tidak boleh kosong.'
            );
        }

        if (!in_array($mode, ['regular', 'farmasi'], true)) {
            throw new RuntimeException(
                'Mode analisis klaim tidak valid.'
            );
        }

        /*
         * 1. Ambil dokumen klaim.
         */
        $documentResult = $this->documents->getDocuments(
            $nomor,
            $mode
        );

        if ($documentResult['total'] === 0) {
            throw new RuntimeException(
                'Tidak ditemukan dokumen klaim aktif untuk dianalisis.'
            );
        }

        /*
         * 2. Susun konteks dokumen.
         */
        $context = $this->documents->buildContext(
            $documentResult
        );

        if (trim($context) === '') {
            throw new RuntimeException(
                'Tidak ada teks PDF yang dapat dibaca. '
                . 'Dokumen mungkin berupa hasil scan dan memerlukan OCR.'
            );
        }

        /*
         * 3. Batasi panjang konteks.
         */
        $contextTruncated = mb_strlen($context) >
            $this->maxContextCharacters;

        if ($contextTruncated) {
            $context = mb_substr(
                $context,
                0,
                $this->maxContextCharacters
            );
        }

        /*
         * 4. Buat system prompt.
         */
        $systemPrompt = $this->buildSystemPrompt($mode);

        /*
         * 5. Buat user prompt.
         */
        $userPrompt = $this->buildUserPrompt(
            $nomor,
            $mode,
            $documentResult,
            $context,
            $contextTruncated
        );

        /*
         * 6. Kirim ke Ollama dalam JSON mode.
         */
        try {
            $response = $this->ai->chat(
                [
                    [
                        'role' => 'system',
                        'content' => $systemPrompt,
                    ],
                    [
                        'role' => 'user',
                        'content' => $userPrompt,
                    ],
                ],
                [
                    'temperature' => 0.1,
                    'num_ctx' => 8192,
                ],
                'json'
            );

            $rawContent = trim(
                $response['message']['content'] ?? ''
            );

            if ($rawContent === '') {
                throw new RuntimeException(
                    'AI tidak memberikan hasil analisis.'
                );
            }

            /*
             * 7. Parse dan normalisasi JSON.
             */
            $analysis = $this->parseResponse($rawContent);

            /*
             * 8. Tambahkan metadata proses.
             */
            return [
                'success' => true,
                'nomor' => $nomor,
                'mode' => $mode,
                'model' => config('ai.ollama.model'),
                'documents' => [
                    'total' => $documentResult['total'],
                    'success' => $documentResult['success'],
                    'empty_text' => $documentResult['empty_text'],
                    'failed' => $documentResult['failed'],
                    'details' => array_map(
                        fn ($document) => [
                            'jenis' => $document['jenis_nama'],
                            'status' => $document['status'],
                            'pages' => $document['pages'],
                            'characters' => $document['characters'],
                        ],
                        $documentResult['documents']
                    ),
                ],
                'context_truncated' => $contextTruncated,
                'analysis' => $analysis,
                'generated_at' => now()->toDateTimeString(),
            ];

        } catch (Throwable $e) {
            Log::error('AI Smart Claim: analisis gagal.', [
                'nomor' => $nomor,
                'mode' => $mode,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                'Analisis AI Smart Claim gagal: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * System prompt khusus analisis administrasi klaim.
     */
    protected function buildSystemPrompt(string $mode): string
    {
        $jenisAnalisis = $mode === 'farmasi'
            ? 'klaim pelayanan farmasi'
            : 'klaim pelayanan rumah sakit';

        return <<<PROMPT
Anda adalah AI Assistant untuk membantu petugas verifikator
dalam melakukan telaah administratif dokumen BPJS Kesehatan.

Fokus analisis adalah {$jenisAnalisis}.

ATURAN WAJIB:

1. Anda hanya bertugas sebagai asisten analisis dokumen.
2. Jangan pernah menganggap hasil analisis sebagai keputusan final klaim.
3. Jangan menyatakan klaim pasti layak atau pasti tidak layak.
4. Jangan membuat data pasien, diagnosis, tindakan, tanggal, nomor SEP,
   tarif, hasil pemeriksaan, atau informasi lain yang tidak tertulis.
5. Jika informasi tidak ditemukan, tulis "Tidak ditemukan dalam dokumen".
6. Bedakan fakta yang tertulis dengan dugaan atau indikasi ketidaksesuaian.
7. Setiap temuan harus menyebutkan dokumen sumber.
8. Jika memungkinkan, sertakan kutipan singkat sebagai bukti.
9. Jangan menyimpulkan bahwa dokumen tidak ada hanya karena teksnya
   tidak dapat dibaca. Dokumen scan harus ditandai perlu pemeriksaan manual.
10. Jangan memberikan diagnosis medis baru.
11. Jangan memberikan rekomendasi perubahan data rekam medis.
12. Jangan mengarang ketentuan BPJS atau regulasi yang tidak tersedia
    dalam dokumen masukan.
13. Jika menemukan perbedaan antar dokumen, jelaskan kedua informasi
    yang berbeda tanpa memilih salah satunya sebagai kebenaran.
14. Gunakan bahasa Indonesia yang jelas, profesional, dan mudah dipahami.
15. Keluarkan respons JSON yang valid sesuai struktur yang diminta.

TINGKAT PRIORITAS TEMUAN:

- tinggi: terdapat indikasi perbedaan atau kekurangan penting yang
  perlu segera ditelaah petugas.
- sedang: terdapat informasi yang belum lengkap atau perlu dicocokkan.
- rendah: catatan administratif atau saran pemeriksaan tambahan.
- informasi: informasi yang berhasil ditemukan dan tidak menunjukkan
  masalah berdasarkan dokumen yang tersedia.

PENTING:
Anda tidak memiliki akses ke database rumah sakit, database BPJS,
atau sumber eksternal. Analisis hanya berdasarkan teks dokumen
yang diberikan dalam percakapan ini.
PROMPT;
    }

    /**
     * Menyusun prompt berdasarkan dokumen yang tersedia.
     */
    protected function buildUserPrompt(
        string $nomor,
        string $mode,
        array $documentResult,
        string $context,
        bool $contextTruncated
    ): string {
        $documentList = [];

        foreach ($documentResult['documents'] as $document) {
            $documentList[] = [
                'jenis' => $document['jenis_nama'],
                'status' => $document['status'],
                'jumlah_halaman' => $document['pages'],
                'jumlah_karakter' => $document['characters'],
            ];
        }

        $metadata = json_encode(
            [
                'nomor_kunjungan' => $nomor,
                'jenis_klaim' => $mode,
                'daftar_dokumen' => $documentList,
                'konteks_dipotong' => $contextTruncated,
            ],
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE
        );

        return <<<PROMPT
Lakukan analisis administratif dokumen klaim berikut.

METADATA KLAIM:
{$metadata}

INSTRUKSI ANALISIS:

A. Ringkasan
Jelaskan gambaran umum dokumen yang tersedia.

B. Pemeriksaan kelengkapan
Identifikasi dokumen yang dapat dibaca, tidak memiliki teks,
atau gagal dibaca. Jangan menyamakan dokumen yang gagal dibaca
dengan dokumen yang tidak tersedia.

C. Konsistensi informasi
Bandingkan informasi yang benar-benar ditemukan, seperti:
- Identitas atau nomor rekam medis jika tercantum.
- Nomor SEP.
- Tanggal pelayanan.
- Diagnosis.
- Tindakan.
- Informasi penunjang.
- Informasi lain yang relevan dengan jenis klaim.

Jangan membuat perbandingan jika salah satu informasi tidak tersedia.

D. Temuan
Tuliskan temuan yang membutuhkan perhatian petugas.
Setiap temuan harus memiliki:
- Judul.
- Prioritas.
- Penjelasan.
- Dokumen sumber.
- Bukti kutipan jika tersedia.
- Tindakan pemeriksaan manual yang disarankan.

E. Rekomendasi
Berikan saran pemeriksaan administratif untuk verifikator.
Jangan memutuskan kelayakan klaim.

F. Keterbatasan
Jelaskan bagian yang tidak dapat dinilai karena dokumen kosong,
gagal dibaca, atau konteks terpotong.

FORMAT JSON WAJIB:

{
  "ringkasan": "string",
  "status_telaah": "perlu_telaah_manual",
  "kelengkapan": [
    {
      "dokumen": "string",
      "status": "terbaca|teks_kosong|gagal_dibaca",
      "catatan": "string"
    }
  ],
  "konsistensi": [
    {
      "aspek": "string",
      "status": "sesuai|berbeda|tidak_dapat_dinilai",
      "informasi": "string",
      "dokumen_sumber": ["string"]
    }
  ],
  "temuan": [
    {
      "judul": "string",
      "prioritas": "tinggi|sedang|rendah|informasi",
      "kategori": "kelengkapan|konsistensi|administratif|lainnya",
      "penjelasan": "string",
      "dokumen_sumber": ["string"],
      "bukti": "string",
      "rekomendasi": "string"
    }
  ],
  "rekomendasi_umum": ["string"],
  "keterbatasan": ["string"],
  "catatan_verifikator": "Hasil ini merupakan rekomendasi AI dan wajib ditelaah petugas."
}

Jika tidak ada temuan, gunakan array kosong.
Jangan menambahkan markdown atau teks di luar JSON.

DOKUMEN KLAIM:

{$context}
PROMPT;
    }

    /**
     * Parse respons JSON dari model.
     */
    protected function parseResponse(string $content): array
    {
        $content = trim($content);

        // Menghapus markdown code fence jika muncul.
        $content = preg_replace(
            '/^```(?:json)?\s*|\s*```$/i',
            '',
            $content
        );

        $decoded = json_decode($content, true);

        if (!is_array($decoded)) {
            // Ambil blok JSON pertama jika model menambahkan teks.
            $start = strpos($content, '{');
            $end = strrpos($content, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $json = substr(
                    $content,
                    $start,
                    $end - $start + 1
                );

                $decoded = json_decode($json, true);
            }
        }

        if (!is_array($decoded)) {
            throw new RuntimeException(
                'Format hasil analisis AI bukan JSON yang valid.'
            );
        }

        return $this->normalizeAnalysis($decoded);
    }

    /**
     * Menjamin struktur respons konsisten untuk frontend.
     */
    protected function normalizeAnalysis(array $data): array
    {
        $validPriorities = [
            'tinggi',
            'sedang',
            'rendah',
            'informasi',
        ];

        $validConsistency = [
            'sesuai',
            'berbeda',
            'tidak_dapat_dinilai',
        ];

        $validDocumentStatus = [
            'terbaca',
            'teks_kosong',
            'gagal_dibaca',
        ];

        $kelengkapan = [];

        foreach (($data['kelengkapan'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $status = $item['status'] ?? 'teks_kosong';

            $kelengkapan[] = [
                'dokumen' => (string) ($item['dokumen'] ?? '-'),
                'status' => in_array(
                    $status,
                    $validDocumentStatus,
                    true
                ) ? $status : 'teks_kosong',
                'catatan' => (string) ($item['catatan'] ?? ''),
            ];
        }

        $konsistensi = [];

        foreach (($data['konsistensi'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $status = $item['status'] ?? 'tidak_dapat_dinilai';

            $konsistensi[] = [
                'aspek' => (string) ($item['aspek'] ?? '-'),
                'status' => in_array(
                    $status,
                    $validConsistency,
                    true
                ) ? $status : 'tidak_dapat_dinilai',
                'informasi' => (string) ($item['informasi'] ?? ''),
                'dokumen_sumber' => $this->normalizeStringArray(
                    $item['dokumen_sumber'] ?? []
                ),
            ];
        }

        $temuan = [];

        foreach (($data['temuan'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $priority = $item['prioritas'] ?? 'informasi';

            $temuan[] = [
                'judul' => (string) ($item['judul'] ?? 'Temuan AI'),
                'prioritas' => in_array(
                    $priority,
                    $validPriorities,
                    true
                ) ? $priority : 'informasi',
                'kategori' => (string) ($item['kategori'] ?? 'lainnya'),
                'penjelasan' => (string) ($item['penjelasan'] ?? ''),
                'dokumen_sumber' => $this->normalizeStringArray(
                    $item['dokumen_sumber'] ?? []
                ),
                'bukti' => (string) ($item['bukti'] ?? ''),
                'rekomendasi' => (string) ($item['rekomendasi'] ?? ''),
            ];
        }

        return [
            'ringkasan' => (string) ($data['ringkasan'] ?? ''),
            'status_telaah' => 'perlu_telaah_manual',
            'kelengkapan' => $kelengkapan,
            'konsistensi' => $konsistensi,
            'temuan' => $temuan,
            'rekomendasi_umum' => $this->normalizeStringArray(
                $data['rekomendasi_umum'] ?? []
            ),
            'keterbatasan' => $this->normalizeStringArray(
                $data['keterbatasan'] ?? []
            ),
            'catatan_verifikator' => (string) (
                $data['catatan_verifikator']
                ?? 'Hasil ini merupakan rekomendasi AI dan wajib ditelaah petugas.'
            ),
        ];
    }

    protected function normalizeStringArray(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(
                fn ($item) => is_scalar($item)
                    ? trim((string) $item)
                    : '',
                $value
            ),
            fn ($item) => $item !== ''
        ));
    }
}

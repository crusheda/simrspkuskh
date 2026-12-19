<?php

namespace App\Http\Controllers\EMR\Form\Khusus;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PengkajianRisikoPasienController extends Controller
{
    private const TABLE = 'simrspku_pengkajian.pengkajian_risiko_pasien';

    /** Tampilkan partial form di workspace Medical Record. */
    public function index(string $kunjungan)
    {
        return view(
            'pages.v2.medicalrecord.detail.form.pengkajian.khusus.pengkajianrisiko.index',
            ['kunjungan' => $kunjungan]
        );
    }

    /** Ambil state form untuk satu kunjungan. */
    public function getFormKhusus(string $kunjungan)
    {
        $row = DB::table(self::TABLE)
            ->where('KUNJUNGAN', $kunjungan)
            ->where('STATUS', 1)
            ->first(['DATA']);

        return response()->json([
            'data' => $row ? ['STATE' => $row->DATA] : null,
        ]);
    }

    /** Simpan seluruh state asesmen, termasuk pilihan bagian yang ditampilkan. */
    public function simpanFormKhusus(Request $request, string $kunjungan)
    {
        $validator = Validator::make($request->all(), [
            'state' => ['required', 'string', 'json', 'max:200000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengkajian tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $state = json_decode($request->input('state'), true);
        if (!is_array($state)) {
            return response()->json([
                'success' => false,
                'message' => 'Format data pengkajian tidak valid.',
            ], 422);
        }

        $allowedSections = ['bunuh_diri', 'kekerasan_fisik', 'melarikan_diri'];
        $selected = $state['selected'] ?? [];
        $answers = $state['answers'] ?? [];

        if (!is_array($selected) || array_diff($selected, $allowedSections)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilihan hasil asesmen tidak valid.',
            ], 422);
        }

        if (!is_array($answers)) {
            return response()->json([
                'success' => false,
                'message' => 'Jawaban faktor risiko tidak valid.',
            ], 422);
        }

        $factorCounts = [
            'bunuh_diri' => ['static' => 7, 'dynamic' => 7],
            'kekerasan_fisik' => ['static' => 9, 'dynamic' => 9],
            'melarikan_diri' => ['static' => 9, 'dynamic' => 8],
        ];
        foreach ($answers as $key => $answer) {
            if (!preg_match('/^(bunuh_diri|kekerasan_fisik|melarikan_diri)\.(static|dynamic)\.(\d+)$/', (string) $key, $match)
                || (int) $match[3] >= $factorCounts[$match[1]][$match[2]]
                || !in_array($answer, ['ya', 'tidak', 'tidak_tahu'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ada jawaban faktor risiko yang tidak valid.',
                ], 422);
            }
        }

        $normalized = [
            'selected' => array_values(array_unique($selected)),
            'answers' => $answers,
            'faktor_pencegahan' => mb_substr((string) ($state['faktor_pencegahan'] ?? ''), 0, 5000),
            'faktor_lainnya' => mb_substr((string) ($state['faktor_lainnya'] ?? ''), 0, 5000),
            'tanggal' => mb_substr((string) ($state['tanggal'] ?? ''), 0, 10),
            'jam' => mb_substr((string) ($state['jam'] ?? ''), 0, 5),
            'nama_petugas' => mb_substr((string) ($state['nama_petugas'] ?? ''), 0, 255),
        ];

        $existing = DB::table(self::TABLE)
            ->where('KUNJUNGAN', $kunjungan)
            ->first(['ID']);

        $data = [
            'DATA' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'OLEH' => auth()->id(),
            'STATUS' => 1,
            'TANGGAL' => now(),
        ];

        if ($existing) {
            DB::table(self::TABLE)->where('ID', $existing->ID)->update($data);
        } else {
            DB::table(self::TABLE)->insert(['KUNJUNGAN' => $kunjungan] + $data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pengkajian risiko berhasil disimpan.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Klaim;

use App\Http\Controllers\Controller;
use App\Services\AI\ClaimAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class SmartClaimAIController extends Controller
{
    public function __construct(
        protected ClaimAnalysisService $analysisService
    ) {}

    /**
     * Analisis dokumen Smart Claim.
     *
     * Endpoint ini hanya membaca dokumen dan menghasilkan
     * rekomendasi AI. Tidak mengubah data klaim.
     */
    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nomor' => [
                'required',
                'string',
                'max:100',
            ],
            'mode' => [
                'required',
                'string',
                Rule::in(['regular', 'farmasi']),
            ],
        ], [
            'nomor.required' => 'Nomor kunjungan wajib diisi.',
            'nomor.string' => 'Nomor kunjungan tidak valid.',
            'nomor.max' => 'Nomor kunjungan terlalu panjang.',
            'mode.required' => 'Mode klaim wajib diisi.',
            'mode.in' => 'Mode klaim tidak valid.',
        ]);

        try {
            $result = $this->analysisService->analyze(
                $validated['nomor'],
                $validated['mode']
            );

            return response()->json([
                'success' => true,
                'message' => 'Analisis AI berhasil diselesaikan.',
                'data' => $result,
            ]);

        } catch (Throwable $e) {
            Log::error('Smart Claim AI Controller Error', [
                'nomor' => $validated['nomor'],
                'mode' => $validated['mode'],
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => app()->environment('production')
                    ? 'Analisis AI gagal diproses. Silakan coba kembali atau hubungi Unit IT.'
                    : $e->getMessage(),
            ], 502);
        }
    }
}

<?php

namespace App\Livewire\Display;

use Livewire\Component;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\rating as ratingModel;
use setasign\Fpdi\Fpdi;
use Carbon\Carbon;

class Rating extends Component
{
    public array $rating = [];
    public string $bulanLaporan = '';
    public bool $isGeneratingReport = false;

    public function mount(): void
    {
        $this->refreshRating();
    }

    /**
     * Ambil jumlah rating berdasarkan nilai rating.
     */
    public function refreshRating(): void
    {
        $data = ratingModel::selectRaw('rating, COUNT(*) AS total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $this->rating = [
            1 => (int) ($data[1] ?? 0),
            2 => (int) ($data[2] ?? 0),
            3 => (int) ($data[3] ?? 0),
            4 => (int) ($data[4] ?? 0),
            5 => (int) ($data[5] ?? 0),
        ];
    }

    public function render()
    {
        return view('pages.v3.display.rating.rating')->layout('layouts.v3.app');
    }

    /**
     * Generate laporan rating PDF.
     */
    public function laporan()
    {
        $bulan = (int) $this->bulanLaporan;

        if ($bulan < 0 || $bulan > 12) {
            return;
        }

        if ($bulan === 0) {
            $query = ratingModel::query()
                ->whereYear('created_at', now()->year);

            $namaBulan = 'Semua Bulan';
        } else {
            $query = ratingModel::query()
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', $bulan);

            $namaBulan = Carbon::create()
                ->month($bulan)
                ->locale('id')
                ->translatedFormat('F');
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->dispatch(
                'rating-report-error',
                message: 'Data rating tidak ditemukan.'
            );

            return;
        }

        $perChunk = 1500;
        $jumlahFile = (int) ceil($total / $perChunk);

        $tempDir = storage_path('app/temp-rating');

        if (!File::exists($tempDir)) {
            File::makeDirectory($tempDir, 0775, true);
        }

        $pdfFiles = [];

        try {

            /*
            |--------------------------------------------------------------------------
            | GENERATE PDF PER BAGIAN
            |--------------------------------------------------------------------------
            */

            for ($page = 0; $page < $jumlahFile; $page++) {

                $data = (clone $query)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->offset($page * $perChunk)
                    ->limit($perChunk)
                    ->get();

                $pdf = Pdf::loadView('pages.v3.display.rating.pdf', [
                    'rating'        => $data,
                    'bulan'         => $namaBulan,
                    'bagian'        => $page + 1,
                    'total_bagian'  => $jumlahFile,
                    'nomor_awal'    => ($page * $perChunk) + 1,
                ])->setPaper('F4', 'portrait');

                $pdfPath = $tempDir . '/rating_bagian_' . uniqid('', true) . '.pdf';

                File::put($pdfPath, $pdf->output());

                $pdfFiles[] = $pdfPath;

                unset($pdf, $data);

                gc_collect_cycles();
            }

            /*
            |--------------------------------------------------------------------------
            | JIKA HANYA 1 BAGIAN
            |--------------------------------------------------------------------------
            */

            $finalName = 'rekap_rating_pkuskh_' . now()->format('YmdHis') . '_' . uniqid() . '.pdf';
            $finalPath = $tempDir . '/' . $finalName;

            if ($jumlahFile === 1) {

                File::move($pdfFiles[0], $finalPath);

                $pdfFiles = [];

                return response()
                    ->download($finalPath)
                    ->deleteFileAfterSend(true);
            }

            /*
            |--------------------------------------------------------------------------
            | GABUNG PDF MENGGUNAKAN FPDI
            |--------------------------------------------------------------------------
            */

            $fpdi = new Fpdi();

            foreach ($pdfFiles as $pdfPath) {

                $pageCount = $fpdi->setSourceFile($pdfPath);

                for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {

                    $template = $fpdi->importPage($pageNo);
                    $size = $fpdi->getTemplateSize($template);

                    $fpdi->AddPage(
                        $size['orientation'],
                        [
                            $size['width'],
                            $size['height'],
                        ]
                    );

                    $fpdi->useTemplate($template);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | SIMPAN PDF FINAL
            |--------------------------------------------------------------------------
            */

            $fpdi->Output('F', $finalPath);

            unset($fpdi);

            /*
            |--------------------------------------------------------------------------
            | HAPUS PDF BAGIAN
            |--------------------------------------------------------------------------
            */

            foreach ($pdfFiles as $pdfPath) {
                if (File::exists($pdfPath)) {
                    File::delete($pdfPath);
                }
            }

            $pdfFiles = [];

            gc_collect_cycles();

            /*
            |--------------------------------------------------------------------------
            | DOWNLOAD PDF FINAL
            |--------------------------------------------------------------------------
            */

            return response()
                ->download($finalPath)
                ->deleteFileAfterSend(true);

        } catch (\Throwable $e) {

            foreach ($pdfFiles as $pdfPath) {
                if (File::exists($pdfPath)) {
                    File::delete($pdfPath);
                }
            }

            Log::error('Generate Laporan Rating gagal', [
                'bulan' => $bulan,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $this->dispatch(
                'rating-report-error',
                message: 'Gagal membuat laporan rating: ' . $e->getMessage()
            );

            return;
        }
    }
}

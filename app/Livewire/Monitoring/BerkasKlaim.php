<?php

namespace App\Livewire\Monitoring;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\simrspku_klaim\klaim_file;
use Carbon\Carbon;

class BerkasKlaim extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $filterJenis = '';
    public string $sortField = 'updated_at';
    public string $sortDirection = 'desc';

    public int $perPage = 30;

    public array $stats = [];

    public ?int $selectedFileId = null;
    public ?int $deleteFileId = null;

    public bool $deleteConfirmation = false;
    public bool $previewOpen = false;

    public string $previewUrl = '';
    public string $previewTitle = '';

    public string $updatedAtLabel = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'filterJenis' => ['except' => ''],
    ];

    protected $listeners = [
        'refreshLogBerkas' => 'refreshData',
    ];

    /**
     * Mapping jenis berkas.
     */
    public array $jenisMap = [
        1  => 'SEP',
        2  => 'Resume Medis',
        3  => 'SKDP',
        4  => 'Individual',
        5  => 'Billing',
        6  => 'Laboratorium',
        7  => 'Radiologi',
        8  => 'Triage',
        9  => 'Operasi',
        10 => 'Berkas Tambahan',
        11 => 'Berkas Rehab',
        12 => 'Konsul',
    ];

    public function mount(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->can('monitoring_berkas_klaim'),
            403,
            'Anda tidak memiliki izin untuk melihat halaman ini.'
        );

        $this->loadStatistics();
    }

    /**
     * =========================
     * DATA STATISTIK STORAGE
     * =========================
     */
    public function loadStatistics(): void
    {
        $storagePath = storage_path();

        $diskTotal = 0;
        $diskFree = 0;
        $diskUsed = 0;

        try {
            if (is_readable($storagePath)) {
                $diskTotal = disk_total_space($storagePath) ?: 0;
                $diskFree = disk_free_space($storagePath) ?: 0;
                $diskUsed = max(0, $diskTotal - $diskFree);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $publicStorage = storage_path('app/public');

        try {
            $publicStorageSize = $this->folderSize($publicStorage);
        } catch (\Throwable $e) {
            $publicStorageSize = 0;
            report($e);
        }

        $this->stats = [
            'disk_total' => $this->formatSize($diskTotal),
            'disk_used' => $this->formatSize($diskUsed),
            'disk_free' => $this->formatSize($diskFree),
            'size_storage' => $this->formatSize($publicStorageSize),
            'disk_total_bytes' => $diskTotal,
            'disk_used_bytes' => $diskUsed,
            'disk_free_bytes' => $diskFree,
            'size_storage_bytes' => $publicStorageSize,
        ];

        $this->updatedAtLabel = Carbon::now()
            ->translatedFormat('l, d F Y H:i:s');
    }

    /**
     * =========================
     * SIZE FOLDER RECURSIVE
     * =========================
     */
    protected function folderSize(string $dir): int
    {
        $size = 0;

        if (!is_dir($dir) || !is_readable($dir)) {
            return 0;
        }

        $files = @scandir($dir);

        if (!$files) {
            return 0;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $file;

            try {
                if (is_file($path)) {
                    $size += filesize($path) ?: 0;
                } elseif (is_dir($path)) {
                    $size += $this->folderSize($path);
                }
            } catch (\Throwable $e) {
                // File yang gagal dibaca tidak menghentikan proses.
            }
        }

        return $size;
    }

    /**
     * =========================
     * FORMAT SIZE
     * =========================
     */
    protected function formatSize(int|float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' bytes';
    }

    /**
     * =========================
     * REFRESH DATA
     * =========================
     */
    public function refreshData(): void
    {
        $this->resetPage();

        $this->loadStatistics();

        $this->dispatch('log-berkas-refreshed');
    }

    /**
     * =========================
     * SEARCH / FILTER
     * =========================
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterJenis(): void
    {
        $this->resetPage();
    }

    public function clearFilter(): void
    {
        $this->search = '';
        $this->filterJenis = '';

        $this->resetPage();
    }

    /**
     * =========================
     * SORT TABLE
     * =========================
     */
    public function sortBy(string $field): void
    {
        $allowedFields = [
            'id',
            'jenis',
            'nomor',
            'title',
            'filename',
            'updated_at',
        ];

        if (!in_array($field, $allowedFields)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection =
                $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    /**
     * =========================
     * DATA FILE
     * =========================
     */
    public function getFilesProperty()
    {
        $query = klaim_file::query()
            ->whereNull('deleted_at')
            ->where('status', 1);

        if ($this->filterJenis !== '') {
            $query->where('jenis', $this->filterJenis);
        }

        if (trim($this->search) !== '') {
            $keyword = trim($this->search);

            $query->where(function ($q) use ($keyword) {
                $q->where('nomor', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%")
                    ->orWhere('filename', 'like', "%{$keyword}%")
                    ->orWhere('id', 'like', "%{$keyword}%")
                    ->orWhere('sub_jenis', 'like', "%{$keyword}%")
                    ->orWhere('kode', 'like', "%{$keyword}%")
                    ->orWhere('ref', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $files = $query->paginate($this->perPage);

        $files->getCollection()->transform(function ($item) {
            $path = storage_path('app/public/' . $item->filename);

            if (File::exists($path)) {
                try {
                    $item->size = $this->formatSize(File::size($path));
                    $item->file_exists = true;
                } catch (\Throwable $e) {
                    $item->size = 'Tidak bisa membaca ukuran';
                    $item->file_exists = false;
                }
            } else {
                $item->size = 'File tidak ditemukan!';
                $item->file_exists = false;
            }

            $item->jenis_label = $this->jenisMap[$item->jenis] ?? 'Tidak Diketahui';

            return $item;
        });

        return $files;
    }

    /**
     * =========================
     * PREVIEW PDF
     * =========================
     */
    public function lihat(int $id): void
    {
        $file = klaim_file::where('id', $id)
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->first();

        if (!$file) {
            $this->dispatch(
                'log-berkas-toast',
                type: 'error',
                message: 'Berkas tidak ditemukan atau sudah tidak aktif.'
            );

            return;
        }

        $path = storage_path('app/public/' . $file->filename);

        if (!File::exists($path)) {
            $this->dispatch(
                'log-berkas-toast',
            type: 'error',
                message: 'File tidak ditemukan di storage.'
            );

            return;
        }

        $this->selectedFileId = $file->id;
        $this->previewTitle = $file->title ?: basename($file->filename);

        // Menggunakan endpoint existing untuk streaming PDF.
        $this->previewUrl = url('/api/log/berkas/' . $file->id . '/show');

        $this->previewOpen = true;

        $this->dispatch('open-log-berkas-preview');
    }

    public function closePreview(): void
    {
        $this->previewOpen = false;
        $this->previewUrl = '';
        $this->previewTitle = '';
        $this->selectedFileId = null;

        $this->dispatch('close-log-berkas-preview');
    }

    /**
     * =========================
     * MODAL HAPUS
     * =========================
     */
    public function konfirmasiHapus(int $id): void
    {
        $file = klaim_file::where('id', $id)
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->first();

        if (!$file) {
            $this->dispatch(
                'log-berkas-toast',
                type: 'error',
                message: 'Berkas tidak ditemukan.'
            );

            return;
        }

        $this->deleteFileId = $file->id;
        $this->deleteConfirmation = false;

        $this->dispatch('open-log-berkas-delete');
    }

    public function cancelHapus(): void
    {
        $this->deleteFileId = null;
        $this->deleteConfirmation = false;

        $this->dispatch('close-log-berkas-delete');
    }

    /**
     * =========================
     * PROSES HAPUS
     * =========================
     */
    public function prosesHapus(): void
    {
        if (!$this->deleteConfirmation) {
            $this->dispatch(
                'log-berkas-toast',
                type: 'error',
                message: 'Mohon centang persetujuan sebelum menghapus berkas.'
            );

            return;
        }

        if (!$this->deleteFileId) {
            return;
        }

        $file = klaim_file::where('id', $this->deleteFileId)
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->first();

        if (!$file) {
            $this->cancelHapus();

            $this->dispatch(
                'log-berkas-toast',
                type: 'error',
                message: 'Berkas sudah tidak ditemukan.'
            );

            return;
        }

        try {
            DB::transaction(function () use ($file) {
                $file->status = 0;
                $file->user_deleted = Auth::user()->ID;
                $file->save();

                $file->delete();
            });

            $time = Carbon::now()->translatedFormat('d F Y, H:i:s');

            $this->cancelHapus();
            $this->refreshData();

            $this->dispatch(
                'log-berkas-toast',
                type: 'success',
                message: "Berkas berhasil dihapus pada {$time}."
            );
        } catch (\Throwable $e) {
            report($e);

            $this->dispatch(
                'log-berkas-toast',
                type: 'error',
                message: 'Terjadi kesalahan saat menghapus berkas.'
            );
        }
    }

    /**
     * =========================
     * RENDER
     * =========================
     */
    public function render()
    {
        return view('pages.v3.monitoring.berkasklaim.index', [
            'files' => $this->files,
        ])->layout('layouts.v3.app');
    }
}

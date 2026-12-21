<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAppReleaseRequest;
use App\Http\Requests\Admin\UploadGuidePdfRequest;
use App\Models\AppConfig;
use App\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReleaseController extends Controller
{
    public function index(Request $request): View
    {
        $platformFilter = strtolower(trim((string) $request->query('platform', '')));
        if (! in_array($platformFilter, [AppRelease::PLATFORM_ANDROID, AppRelease::PLATFORM_WINDOWS], true)) {
            $platformFilter = '';
        }

        $releases = AppRelease::query()
            ->when($platformFilter !== '', fn ($query) => $query->forPlatform($platformFilter))
            ->orderByDesc('is_latest')
            ->orderByDesc('version_code')
            ->get();

        $appConfig = AppConfig::current();
        $guidePdf = $this->resolveGuidePdfMetadata();

        $nextVersionCodes = [
            AppRelease::PLATFORM_ANDROID => ((int) (AppRelease::query()->forPlatform(AppRelease::PLATFORM_ANDROID)->max('version_code') ?? 1)) + 1,
            AppRelease::PLATFORM_WINDOWS => ((int) (AppRelease::query()->forPlatform(AppRelease::PLATFORM_WINDOWS)->max('version_code') ?? 0)) + 1,
        ];

        return view('admin.releases.index', [
            'releases' => $releases,
            'appConfig' => $appConfig,
            'guidePdf' => $guidePdf,
            'platformFilter' => $platformFilter,
            'nextVersionCodes' => $nextVersionCodes,
        ]);
    }

    public function store(StoreAppReleaseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $platform = (string) $validated['platform'];
        $versionName = (string) $validated['version_name'];
        $versionCode = (int) $validated['version_code'];
        $externalDownloadUrl = $validated['external_download_url'] ?? null;

        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $request->file('apk_file');

        $storedPath = null;
        $fileSizeBytes = null;
        $sha256Checksum = $validated['sha256_checksum'] ?? null;

        if ($uploadedFile instanceof UploadedFile) {
            $diskName = (string) config('arcmove.releases_disk', 'releases');
            $releasesDir = trim((string) config('arcmove.releases_dir', 'releases'), '/');
            $extension = strtolower($uploadedFile->getClientOriginalExtension());
            $prefix = $platform === AppRelease::PLATFORM_WINDOWS ? 'ArcMove-Windows' : 'ArcMove';
            $fileName = "{$prefix}-v{$versionName}-c{$versionCode}.{$extension}";

            $fileSizeBytes = (int) $uploadedFile->getSize();
            $sha256Checksum = (string) hash_file('sha256', (string) $uploadedFile->getRealPath());

            $storedPath = $uploadedFile->storeAs($releasesDir, $fileName, $diskName);
            if (! is_string($storedPath) || $storedPath === '') {
                return back()->with('error', 'Gagal menyimpan file rilis ke direktori penyimpanan privat.');
            }
        }

        $shouldBeLatest = (bool) $validated['set_as_latest']
            || ! AppRelease::query()->forPlatform($platform)->where('is_latest', true)->exists();

        DB::transaction(function () use (
            $platform,
            $versionCode,
            $versionName,
            $storedPath,
            $externalDownloadUrl,
            $fileSizeBytes,
            $sha256Checksum,
            $validated,
            $shouldBeLatest,
        ): void {
            if ($shouldBeLatest) {
                AppRelease::query()
                    ->forPlatform($platform)
                    ->where('is_latest', true)
                    ->update(['is_latest' => false]);
            }

            AppRelease::query()->create([
                'platform' => $platform,
                'version_code' => $versionCode,
                'version_name' => $versionName,
                'file_path' => $storedPath,
                'external_download_url' => $externalDownloadUrl,
                'file_size_bytes' => $fileSizeBytes,
                'sha256_checksum' => $sha256Checksum,
                'release_notes' => $validated['release_notes'] ?? null,
                'is_latest' => $shouldBeLatest,
            ]);
        });

        $platformLabel = $platform === AppRelease::PLATFORM_WINDOWS ? 'Windows' : 'Android';

        return redirect()->route('admin.releases.index')
            ->with('success', "Rilis {$platformLabel} v{$versionName} (code {$versionCode}) berhasil disimpan.");
    }

    public function setLatest(AppRelease $release): RedirectResponse
    {
        DB::transaction(function () use ($release): void {
            AppRelease::query()
                ->forPlatform($release->platform)
                ->where('is_latest', true)
                ->update(['is_latest' => false]);

            $release->forceFill(['is_latest' => true])->save();
        });

        $platformLabel = $release->platform === AppRelease::PLATFORM_WINDOWS ? 'Windows' : 'Android';

        return back()->with('success', "Rilis {$platformLabel} v{$release->version_name} ditetapkan sebagai versi unduhan terbaru.");
    }

    public function destroy(AppRelease $release): RedirectResponse
    {
        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $wasLatest = (bool) $release->is_latest;
        $platform = $release->platform;
        $versionName = $release->version_name;
        $filePath = $release->file_path;

        DB::transaction(function () use ($release, $wasLatest, $platform): void {
            $release->delete();

            if ($wasLatest) {
                $fallback = AppRelease::query()
                    ->forPlatform($platform)
                    ->orderByDesc('version_code')
                    ->first();
                $fallback?->forceFill(['is_latest' => true])->save();
            }
        });

        if (filled($filePath) && Storage::disk($diskName)->exists($filePath)) {
            Storage::disk($diskName)->delete($filePath);
        }

        $platformLabel = $platform === AppRelease::PLATFORM_WINDOWS ? 'Windows' : 'Android';

        return redirect()->route('admin.releases.index')
            ->with('success', "Rilis {$platformLabel} v{$versionName} telah dihapus.");
    }

    public function storeGuide(UploadGuidePdfRequest $request): RedirectResponse
    {
        /** @var UploadedFile $pdfFile */
        $pdfFile = $request->file('guide_pdf');

        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $guidePath = ltrim((string) config('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf'), '/');
        $directory = dirname($guidePath);
        $fileName = basename($guidePath);

        $storedPath = $pdfFile->storeAs($directory === '.' ? '' : $directory, $fileName, $diskName);
        if (! is_string($storedPath) || $storedPath === '') {
            return back()->with('error', 'Gagal menyimpan file PDF panduan penggunaan.');
        }

        return redirect()->route('admin.releases.index')
            ->with('success', 'File PDF panduan penggunaan berhasil diunggah dan aktif di halaman pesanan.');
    }

    public function destroyGuide(): RedirectResponse
    {
        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $guidePath = ltrim((string) config('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf'), '/');

        if (Storage::disk($diskName)->exists($guidePath)) {
            Storage::disk($diskName)->delete($guidePath);
        }

        return redirect()->route('admin.releases.index')
            ->with('success', 'File PDF panduan penggunaan berhasil dihapus.');
    }

    /**
     * @return array{size_bytes: int, formatted_size: string, updated_at: Carbon}|null
     */
    private function resolveGuidePdfMetadata(): ?array
    {
        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $guidePath = ltrim((string) config('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf'), '/');

        if (! Storage::disk($diskName)->exists($guidePath)) {
            return null;
        }

        $sizeBytes = (int) Storage::disk($diskName)->size($guidePath);
        $lastModified = Storage::disk($diskName)->lastModified($guidePath);

        return [
            'size_bytes' => $sizeBytes,
            'formatted_size' => $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 2).' MB'
                : max(1, (int) round($sizeBytes / 1024)).' KB',
            'updated_at' => Carbon::createFromTimestamp($lastModified),
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAppReleaseRequest;
use App\Http\Requests\Admin\UploadGuidePdfRequest;
use App\Models\AppConfig;
use App\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReleaseController extends Controller
{
    public function index(): View
    {
        $releases = AppRelease::query()
            ->orderByDesc('version_code')
            ->get();

        $appConfig = AppConfig::current();
        $guidePdf = $this->resolveGuidePdfMetadata();

        return view('admin.releases.index', [
            'releases' => $releases,
            'appConfig' => $appConfig,
            'guidePdf' => $guidePdf,
        ]);
    }

    public function store(StoreAppReleaseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        /** @var UploadedFile $apkFile */
        $apkFile = $request->file('apk_file');

        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $releasesDir = trim((string) config('arcmove.releases_dir', 'releases'), '/');
        $versionName = $validated['version_name'];
        $versionCode = (int) $validated['version_code'];

        $fileSizeBytes = (int) $apkFile->getSize();
        $sha256Checksum = (string) hash_file('sha256', (string) $apkFile->getRealPath());
        $fileName = "ArcMove-v{$versionName}-c{$versionCode}.apk";

        $storedPath = $apkFile->storeAs($releasesDir, $fileName, $diskName);
        if (! is_string($storedPath) || $storedPath === '') {
            return back()->with('error', 'Gagal menyimpan file APK ke direktori penyimpanan privat.');
        }

        $shouldBeLatest = (bool) $validated['set_as_latest'] || ! AppRelease::query()->where('is_latest', true)->exists();

        DB::transaction(function () use (
            $versionCode,
            $versionName,
            $storedPath,
            $fileSizeBytes,
            $sha256Checksum,
            $validated,
            $shouldBeLatest,
        ): void {
            if ($shouldBeLatest) {
                AppRelease::query()->where('is_latest', true)->update(['is_latest' => false]);
            }

            AppRelease::query()->create([
                'version_code' => $versionCode,
                'version_name' => $versionName,
                'file_path' => $storedPath,
                'file_size_bytes' => $fileSizeBytes,
                'sha256_checksum' => $sha256Checksum,
                'release_notes' => $validated['release_notes'] ?? null,
                'is_latest' => $shouldBeLatest,
            ]);
        });

        return redirect()->route('admin.releases.index')
            ->with('success', "Rilis APK v{$versionName} (code {$versionCode}) berhasil diunggah.");
    }

    public function setLatest(AppRelease $release): RedirectResponse
    {
        DB::transaction(function () use ($release): void {
            AppRelease::query()->where('is_latest', true)->update(['is_latest' => false]);
            $release->forceFill(['is_latest' => true])->save();
        });

        return back()->with('success', "Rilis v{$release->version_name} ditetapkan sebagai versi unduhan terbaru.");
    }

    public function destroy(AppRelease $release): RedirectResponse
    {
        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $wasLatest = (bool) $release->is_latest;
        $versionName = $release->version_name;
        $filePath = $release->file_path;

        DB::transaction(function () use ($release, $wasLatest): void {
            $release->delete();

            if ($wasLatest) {
                $fallback = AppRelease::query()->orderByDesc('version_code')->first();
                $fallback?->forceFill(['is_latest' => true])->save();
            }
        });

        if (Storage::disk($diskName)->exists($filePath)) {
            Storage::disk($diskName)->delete($filePath);
        }

        return redirect()->route('admin.releases.index')
            ->with('success', "Rilis v{$versionName} beserta file APK-nya telah dihapus.");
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

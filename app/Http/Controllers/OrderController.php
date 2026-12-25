<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Models\Order;
use App\Services\MidtransWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly MidtransWebhookService $webhookService,
    ) {}

    public function show(string $accessToken): View
    {
        $order = Order::query()
            ->with(['package', 'license'])
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if ($order->isPending()) {
            $order = $this->webhookService->syncOrderStatus($order, throttleSeconds: 0);
        }

        $latestRelease = AppRelease::latestRelease(AppRelease::PLATFORM_ANDROID);
        $latestWindowsRelease = AppRelease::latestRelease(AppRelease::PLATFORM_WINDOWS);
        $guidePdf = $this->resolveGuidePdfMetadata();

        return view('storefront.order', [
            'order' => $order,
            'latestRelease' => $latestRelease,
            'latestWindowsRelease' => $latestWindowsRelease,
            'guidePdf' => $guidePdf,
        ]);
    }

    public function status(Request $request, string $accessToken): JsonResponse
    {
        $order = Order::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if ($order->isPending()) {
            $throttleSeconds = $request->boolean('sync') ? 0 : 4;
            $order = $this->webhookService->syncOrderStatus($order, throttleSeconds: $throttleSeconds);
        }

        return response()->json([
            'status' => $order->status,
            'is_paid' => $order->isPaid(),
            'has_license' => $order->license_id !== null,
        ]);
    }

    public function download(Request $request, string $accessToken): StreamedResponse|RedirectResponse
    {
        $rawPlatform = $request->query('platform');
        $platform = is_string($rawPlatform) && trim($rawPlatform) !== ''
            ? strtolower(trim($rawPlatform))
            : AppRelease::PLATFORM_ANDROID;

        return $this->downloadForPlatform($accessToken, $platform);
    }

    public function downloadWindows(string $accessToken): StreamedResponse|RedirectResponse
    {
        return $this->downloadForPlatform($accessToken, AppRelease::PLATFORM_WINDOWS);
    }

    private function downloadForPlatform(string $accessToken, string $platform): StreamedResponse|RedirectResponse
    {
        if (! in_array($platform, [AppRelease::PLATFORM_ANDROID, AppRelease::PLATFORM_WINDOWS], true)) {
            abort(Response::HTTP_NOT_FOUND, 'Platform unduhan tidak dikenal.');
        }

        $order = Order::query()
            ->with('license')
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if (! $order->isPaid() || $order->license === null || $order->license->isRevoked()) {
            abort(Response::HTTP_FORBIDDEN, 'Unduhan aplikasi hanya tersedia untuk pesanan lunas dengan lisensi aktif.');
        }

        $release = AppRelease::latestRelease($platform);

        if ($release === null) {
            abort(Response::HTTP_NOT_FOUND, 'File rilis aplikasi terbaru belum tersedia. Silakan hubungi tim dukungan.');
        }

        if ($release->hasExternalDownloadUrl()) {
            $externalUrl = (string) $release->external_download_url;
            if (! str_starts_with($externalUrl, 'https://')) {
                abort(Response::HTTP_NOT_FOUND, 'Tautan unduhan rilis tidak valid.');
            }

            return redirect()->away($externalUrl);
        }

        $diskName = (string) config('arcmove.releases_disk', 'releases');

        if (! filled($release->file_path) || ! Storage::disk($diskName)->exists($release->file_path)) {
            abort(Response::HTTP_NOT_FOUND, 'File rilis aplikasi terbaru belum tersedia. Silakan hubungi tim dukungan.');
        }

        if ($platform === AppRelease::PLATFORM_WINDOWS) {
            $ext = strtolower(pathinfo($release->file_path, PATHINFO_EXTENSION)) ?: 'exe';
            $downloadName = "ArcMove-Windows-v{$release->version_name}-Setup.{$ext}";

            return Storage::disk($diskName)->download($release->file_path, $downloadName, [
                'Content-Type' => 'application/octet-stream',
            ]);
        }

        $downloadName = "ArcMove-v{$release->version_name}.apk";

        return Storage::disk($diskName)->download($release->file_path, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    public function downloadGuide(string $accessToken): StreamedResponse
    {
        $order = Order::query()
            ->with('license')
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if (! $order->isPaid() || $order->license === null || $order->license->isRevoked()) {
            abort(Response::HTTP_FORBIDDEN, 'Unduhan panduan PDF hanya tersedia untuk pesanan lunas dengan lisensi aktif.');
        }

        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $guidePath = ltrim((string) config('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf'), '/');

        if (! Storage::disk($diskName)->exists($guidePath)) {
            abort(Response::HTTP_NOT_FOUND, 'File PDF panduan penggunaan belum tersedia. Silakan hubungi tim dukungan.');
        }

        return Storage::disk($diskName)->download($guidePath, 'Panduan-Penggunaan-ArcMove.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * @return array{size_bytes: int, formatted_size: string}|null
     */
    private function resolveGuidePdfMetadata(): ?array
    {
        $diskName = (string) config('arcmove.releases_disk', 'releases');
        $guidePath = ltrim((string) config('arcmove.guide_pdf_path', 'releases/Panduan-Penggunaan-ArcMove.pdf'), '/');

        if (! Storage::disk($diskName)->exists($guidePath)) {
            return null;
        }

        $sizeBytes = (int) Storage::disk($diskName)->size($guidePath);

        return [
            'size_bytes' => $sizeBytes,
            'formatted_size' => $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 2).' MB'
                : max(1, (int) round($sizeBytes / 1024)).' KB',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use App\Models\Order;
use App\Services\MidtransWebhookService;
use Illuminate\Http\JsonResponse;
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

        $latestRelease = AppRelease::latestRelease();

        return view('storefront.order', [
            'order' => $order,
            'latestRelease' => $latestRelease,
        ]);
    }

    public function status(Request $request, string $accessToken): JsonResponse
    {
        $order = Order::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if ($order->isPending()) {
            $throttleSeconds = $request->boolean('sync') ? 0 : 5;
            $order = $this->webhookService->syncOrderStatus($order, throttleSeconds: $throttleSeconds);
        }

        return response()->json([
            'status' => $order->status,
            'is_paid' => $order->isPaid(),
            'has_license' => $order->license_id !== null,
        ]);
    }

    public function download(string $accessToken): StreamedResponse
    {
        $order = Order::query()
            ->with('license')
            ->where('access_token', $accessToken)
            ->firstOrFail();

        if (! $order->isPaid() || $order->license === null || $order->license->isRevoked()) {
            abort(Response::HTTP_FORBIDDEN, 'Unduhan APK hanya tersedia untuk pesanan lunas dengan lisensi aktif.');
        }

        $release = AppRelease::latestRelease();
        $diskName = (string) config('arcmove.releases_disk', 'releases');

        if ($release === null || ! Storage::disk($diskName)->exists($release->file_path)) {
            abort(Response::HTTP_NOT_FOUND, 'File rilis APK terbaru belum tersedia. Silakan hubungi tim dukungan.');
        }

        $downloadName = "ArcMove-v{$release->version_name}.apk";

        return Storage::disk($diskName)->download($release->file_path, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}

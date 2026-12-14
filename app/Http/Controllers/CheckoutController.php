<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Order;
use App\Models\Package;
use App\Services\MidtransService;
use App\Services\OrderCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly MidtransService $midtransService,
        private readonly OrderCodeGenerator $orderCodeGenerator,
    ) {}

    public function show(Package $package): View
    {
        abort_unless($package->is_active, Response::HTTP_NOT_FOUND);

        return view('storefront.checkout', [
            'package' => $package,
        ]);
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $package = Package::query()
            ->active()
            ->find($validated['package_id']);

        if ($package === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Paket yang dipilih tidak tersedia atau sedang nonaktif.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $order = Order::query()->create([
            'order_code' => $this->orderCodeGenerator->generate(),
            'access_token' => (string) Str::uuid(),
            'package_id' => $package->id,
            'buyer_name' => $validated['buyer_name'] ?? null,
            'buyer_email' => $validated['buyer_email'],
            'buyer_whatsapp' => $validated['buyer_whatsapp'],
            'amount_idr' => (int) $package->price_idr,
            'status' => Order::STATUS_PENDING,
        ]);

        try {
            $snapToken = $this->midtransService->createSnapToken($order, $package);

            $order->forceFill([
                'midtrans_snap_token' => $snapToken,
            ])->save();
        } catch (Throwable $exception) {
            $order->delete();

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memproses sesi pembayaran Midtrans. Silakan coba beberapa saat lagi.',
                'detail' => config('app.debug') ? $exception->getMessage() : null,
            ], Response::HTTP_BAD_GATEWAY);
        }

        return response()->json([
            'status' => 'ok',
            'order_code' => $order->order_code,
            'access_token' => $order->access_token,
            'snap_token' => $snapToken,
            'redirect_url' => route('order.show', ['accessToken' => $order->access_token]),
        ], Response::HTTP_CREATED);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storefront\LookupOrderRequest;
use App\Models\Order;
use App\Services\MidtransWebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderLookupController extends Controller
{
    public function __construct(
        private readonly MidtransWebhookService $webhookService,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $rawOrderId = $request->query('order_id');
        $orderId = is_string($rawOrderId) ? strtoupper(trim($rawOrderId)) : '';

        if ($orderId !== '') {
            $order = Order::query()
                ->whereRaw('UPPER(TRIM(order_code)) = ?', [$orderId])
                ->first();

            if ($order !== null) {
                if ($order->isPending()) {
                    $this->webhookService->syncOrderStatus($order, throttleSeconds: 0);
                }

                return redirect()->route('order.show', ['accessToken' => $order->access_token]);
            }
        }

        return view('storefront.lookup');
    }

    public function search(LookupOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $code = $validated['order_code'];
        $email = $validated['buyer_email'];

        $order = Order::query()
            ->whereRaw('LOWER(TRIM(buyer_email)) = ?', [$email])
            ->where(function ($query) use ($code): void {
                $query->whereRaw('UPPER(TRIM(order_code)) = ?', [$code])
                    ->orWhereHas('license', function ($licenseQuery) use ($code): void {
                        $licenseQuery->whereRaw('UPPER(TRIM(license_key)) = ?', [$code]);
                    });
            })
            ->latest('id')
            ->first();

        if ($order === null) {
            return back()
                ->withInput($request->only('order_code', 'buyer_email'))
                ->withErrors([
                    'order_code' => 'Pesanan tidak ditemukan. Pastikan Nomor Pesanan / License Key dan Email pembeli sesuai.',
                ]);
        }

        return redirect()->route('order.show', ['accessToken' => $order->access_token]);
    }
}

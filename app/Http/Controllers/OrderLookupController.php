<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storefront\LookupOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderLookupController extends Controller
{
    public function show(): View
    {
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

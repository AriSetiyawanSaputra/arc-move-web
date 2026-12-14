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

        $order = Order::query()
            ->where('order_code', $validated['order_code'])
            ->whereRaw('LOWER(buyer_email) = ?', [$validated['buyer_email']])
            ->first();

        if ($order === null) {
            return back()
                ->withInput($request->only('order_code', 'buyer_email'))
                ->withErrors([
                    'order_code' => 'Pesanan tidak ditemukan. Pastikan Nomor Pesanan dan Email pembeli sesuai.',
                ]);
        }

        return redirect()->route('order.show', ['accessToken' => $order->access_token]);
    }
}

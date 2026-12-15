<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderFulfilledMail;
use App\Models\Order;
use App\Services\MidtransWebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly MidtransWebhookService $webhookService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $allowedStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_PAID,
            Order::STATUS_EXPIRED,
            Order::STATUS_FAILED,
            Order::STATUS_REFUNDED,
        ];

        $orders = Order::query()
            ->with(['package', 'license'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('order_code', 'like', "%{$search}%")
                        ->orWhere('buyer_email', 'like', "%{$search}%")
                        ->orWhere('buyer_whatsapp', 'like', "%{$search}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, $allowedStatuses, true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['package', 'license']);

        return view('admin.orders.show', [
            'order' => $order,
        ]);
    }

    public function syncStatus(Order $order): RedirectResponse
    {
        $previousStatus = $order->status;

        $syncedOrder = $this->webhookService->syncOrderStatus(
            order: $order,
            throttleSeconds: 0,
            requireSnapToken: false,
            onlyWhenPending: false,
        );

        if ($syncedOrder->status !== $previousStatus) {
            return back()->with('success', "Status pesanan {$order->order_code} diperbarui dari {$previousStatus} menjadi {$syncedOrder->status}.");
        }

        return back()->with('success', "Sinkronisasi Midtrans selesai. Status pesanan {$order->order_code} saat ini: {$syncedOrder->status}.");
    }

    public function resendEmail(Order $order): RedirectResponse
    {
        $order->load(['package', 'license']);

        if (! $order->isPaid() || $order->license === null) {
            return back()->with('error', 'Email License Key hanya dapat dikirim ulang untuk pesanan berstatus lunas yang sudah memiliki lisensi.');
        }

        try {
            Mail::to($order->buyer_email)->send(new OrderFulfilledMail($order));

            $order->forceFill([
                'email_sent_at' => now(),
                'email_error' => null,
            ])->save();

            return back()->with('success', "Email License Key berhasil dikirim ulang ke {$order->buyer_email}.");
        } catch (Throwable $exception) {
            $order->forceFill([
                'email_error' => mb_substr($exception->getMessage(), 0, 2000),
            ])->save();

            return back()->with('error', "Gagal mengirim email ke {$order->buyer_email}: {$exception->getMessage()}");
        }
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->load('license');

        $orderCode = $order->order_code;
        $license = $order->license;
        $licenseKey = $license?->license_key;

        DB::transaction(function () use ($order, $license): void {
            $order->delete();

            if ($license !== null) {
                $license->delete();
            }
        });

        $message = $licenseKey !== null
            ? "Pesanan {$orderCode} beserta lisensi terkait ({$licenseKey}) berhasil dihapus."
            : "Pesanan {$orderCode} berhasil dihapus.";

        return redirect()->route('admin.orders.index')
            ->with('success', $message);
    }
}

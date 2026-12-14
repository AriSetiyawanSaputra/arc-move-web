<?php

namespace App\Mail;

use App\Models\AppConfig;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderFulfilledMail extends Mailable
{
    use Queueable, SerializesModels;

    public AppConfig $appConfig;

    public string $orderUrl;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing(['package', 'license']);
        $this->appConfig = AppConfig::current();
        $this->orderUrl = route('order.show', ['accessToken' => $this->order->access_token]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "License Key ArcMove Anda — Pesanan {$this->order->order_code}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-fulfilled',
        );
    }
}

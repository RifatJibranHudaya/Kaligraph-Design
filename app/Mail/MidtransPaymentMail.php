<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MidtransPaymentMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public Payment $payment;
    public int $sisaTagihan;
    public string $detailUrl;

    public function __construct(Order $order, Payment $payment)
    {
        $this->order = $order;
        $this->payment = $payment;
        $this->sisaTagihan = (int) $order->sisa_tagihan;
        $this->detailUrl = route('customer.order.detail', $order->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bukti Pembayaran Midtrans - Order #' . $this->order->id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.midtrans-payment',
        );
    }
}

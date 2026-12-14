<?php

namespace Tests\Feature;

use App\Mail\MidtransPaymentMail;
use App\Models\Order;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MidtransEmailTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(?string $email = null): User
    {
        return User::create([
            'username'  => 'midtrans_mail_' . uniqid(),
            'email'     => $email ?? ('midtrans_' . uniqid() . '@example.com'),
            'password'  => bcrypt('password'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);
    }

    private function makeOrder(User $customer, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id'        => $customer->id,
            'nama_pelanggan' => $customer->username,
            'no_hp'          => '081234567890',
            'alamat'         => 'Jl. Midtrans No. 1',
            'total'          => 100000,
            'status'         => Order::STATUS_ORDER,
            'payment_method' => 'midtrans',
        ], $overrides));
    }

    private function payload(Order $order, string $status, int $grossAmount, string $transactionId): array
    {
        $orderId = 'ORDER-' . $order->id;
        $statusCode = '200';
        $serverKey = config('services.midtrans.server_key');

        return [
            'order_id'           => $orderId,
            'status_code'        => $statusCode,
            'gross_amount'       => (string) $grossAmount,
            'signature_key'      => hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey),
            'transaction_status' => $status,
            'transaction_id'     => $transactionId,
            'payment_type'       => 'qris',
            'fraud_status'       => 'accept',
        ];
    }

    public function test_settlement_sends_one_payment_email(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        Mail::fake();

        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer);

        (new MidtransService)->handleNotification($this->payload($order, 'settlement', 100000, 'tx-mail-1'));

        Mail::assertSent(MidtransPaymentMail::class, 1);
        Mail::assertSent(MidtransPaymentMail::class, function (MidtransPaymentMail $mail) use ($customer) {
            return $mail->hasTo($customer->email);
        });
    }

    public function test_duplicate_webhook_does_not_send_duplicate_email(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        Mail::fake();

        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer);
        $payload = $this->payload($order, 'settlement', 100000, 'tx-mail-dup');

        $service = new MidtransService;
        $service->handleNotification($payload);
        $service->handleNotification($payload);

        Mail::assertSent(MidtransPaymentMail::class, 1);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_partial_payment_sends_email_without_marking_order_paid(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        Mail::fake();

        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer);

        (new MidtransService)->handleNotification($this->payload($order, 'settlement', 40000, 'tx-mail-partial'));

        Mail::assertSent(MidtransPaymentMail::class, function (MidtransPaymentMail $mail) {
            return (int) $mail->payment->jumlah === 40000;
        });

        $order->refresh();
        $this->assertSame(Order::STATUS_ORDER, $order->status);
        $this->assertNotSame('verified', $order->payment_status);
    }

    public function test_no_email_when_customer_has_no_email(): void
    {
        config(['services.midtrans.server_key' => 'test-key']);
        Mail::fake();

        $customer = User::create([
            'username'  => 'tanpa_email_' . uniqid(),
            'email'     => null,
            'password'  => bcrypt('password'),
            'level'     => 'customer',
            'user_type' => 'customer',
        ]);

        $order = $this->makeOrder($customer);

        (new MidtransService)->handleNotification($this->payload($order, 'settlement', 100000, 'tx-mail-noemail'));

        Mail::assertNothingSent();
    }
}

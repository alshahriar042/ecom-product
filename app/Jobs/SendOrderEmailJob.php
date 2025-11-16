<?php

namespace App\Jobs;

use App\Models\Order;
use App\Mail\OrderStatusChangedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendOrderEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $type
    ) {}

    public function handle(): void
    {
        $order = $this->order->load(['customer', 'items.product']);

        Mail::to($order->customer->email)
            ->send(new OrderStatusChangedMail($order, $this->type));

        \Log::info("Order email sent: {$this->type}", [
            'order_number' => $order->order_number,
            'customer_email' => $order->customer->email
        ]);
    }
}

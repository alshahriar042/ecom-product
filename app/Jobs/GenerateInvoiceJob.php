<?php

namespace App\Jobs;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class GenerateInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Order $order
    ) {}

    public function handle(): void
    {
        $order = $this->order->load(['customer', 'items.product', 'items.productVariant']);

        $pdf = Pdf::loadView('invoices.template', ['order' => $order]);

        $filename = "invoice-{$order->order_number}.pdf";
        $path = "invoices/{$order->customer_id}/{$filename}";

        Storage::disk('private')->put($path, $pdf->output());

        \Log::info("Invoice generated for order: {$order->order_number}", [
            'path' => $path
        ]);
    }
}

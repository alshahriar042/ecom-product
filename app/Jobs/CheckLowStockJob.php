<?php

namespace App\Jobs;

use App\Models\Product;
use App\Notifications\LowStockNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CheckLowStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Product $product
    ) {}

    public function handle(): void
    {
        if ($this->product->hasLowStock()) {
            // Notify vendor
            $this->product->vendor->notify(new LowStockNotification($this->product));

            // Log the alert
            \Log::warning("Low stock alert for product: {$this->product->name} (ID: {$this->product->id})", [
                'available_quantity' => $this->product->getAvailableQuantity(),
                'threshold' => $this->product->low_stock_threshold,
            ]);
        }
    }
}

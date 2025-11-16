<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Product $product
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Low Stock Alert: ' . $this->product->name)
            ->line('The product "' . $this->product->name . '" is running low on stock.')
            ->line('Available Quantity: ' . $this->product->getAvailableQuantity())
            ->line('Threshold: ' . $this->product->low_stock_threshold)
            ->action('View Product', url('/products/' . $this->product->id))
            ->line('Please restock this product soon.');
    }

    public function toArray($notifiable): array
    {
        return [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'available_quantity' => $this->product->getAvailableQuantity(),
            'threshold' => $this->product->low_stock_threshold,
        ];
    }
}

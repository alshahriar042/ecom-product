<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f44336; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .footer { text-align: center; padding: 20px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Order Cancelled</h1>
        </div>
        <div class="content">
            <p>Dear {{ $order->customer->name }},</p>
            <p>Your order has been cancelled as requested.</p>
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Cancelled Date:</strong> {{ $order->cancelled_at->format('F d, Y') }}</p>
            <p><strong>Refund Amount:</strong> ${{ number_format($order->total, 2) }}</p>
            <p>Your refund will be processed within 5-7 business days.</p>
        </div>
        <div class="footer">
            <p>We're sorry to see you go. We hope to serve you again soon.</p>
        </div>
    </div>
</body>
</html>

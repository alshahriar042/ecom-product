<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #2196F3; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .footer { text-align: center; padding: 20px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Order Shipped</h1>
        </div>
        <div class="content">
            <p>Dear {{ $order->customer->name }},</p>
            <p>Great news! Your order has been shipped.</p>
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Shipped Date:</strong> {{ $order->shipped_at->format('F d, Y') }}</p>
            <p>Your order will arrive soon. Track your shipment for updates.</p>
        </div>
        <div class="footer">
            <p>Thank you for shopping with us!</p>
        </div>
    </div>
</body>
</html>

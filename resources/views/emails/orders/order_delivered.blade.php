<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #4CAF50; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .footer { text-align: center; padding: 20px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Order Delivered</h1>
        </div>
        <div class="content">
            <p>Dear {{ $order->customer->name }},</p>
            <p>Your order has been successfully delivered!</p>
            <p><strong>Order Number:</strong> {{ $order->order_number }}</p>
            <p><strong>Delivered Date:</strong> {{ $order->delivered_at->format('F d, Y') }}</p>
            <p>We hope you enjoy your purchase. If you have any issues, please contact our support team.</p>
        </div>
        <div class="footer">
            <p>Thank you for your business!</p>
        </div>
    </div>
</body>
</html>

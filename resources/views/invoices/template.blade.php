<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .invoice { max-width: 800px; margin: 0 auto; padding: 40px; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { margin: 0; color: #333; }
        .info-section { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .info-block { flex: 1; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background-color: #f0f0f0; padding: 12px; text-align: left; border-bottom: 2px solid #ddd; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .totals { text-align: right; margin-top: 20px; }
        .totals table { width: 300px; margin-left: auto; }
        .totals td { padding: 8px; }
        .total-row { font-weight: bold; font-size: 1.2em; border-top: 2px solid #333; }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <h1>INVOICE</h1>
            <p>Order #{{ $order->order_number }}</p>
            <p>Date: {{ $order->created_at->format('F d, Y') }}</p>
        </div>

        <div class="info-section">
            <div class="info-block">
                <h3>Bill To:</h3>
                <p><strong>{{ $order->customer->name }}</strong></p>
                <p>{{ $order->customer->email }}</p>
                <p style="white-space: pre-line;">{{ $order->billing_address }}</p>
            </div>
            <div class="info-block">
                <h3>Ship To:</h3>
                <p style="white-space: pre-line;">{{ $order->shipping_address }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Variant</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->variant_name ?? '-' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>${{ number_format($item->price, 2) }}</td>
                    <td>${{ number_format($item->subtotal, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <table>
                <tr>
                    <td>Subtotal:</td>
                    <td>${{ number_format($order->subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td>Tax:</td>
                    <td>${{ number_format($order->tax, 2) }}</td>
                </tr>
                <tr>
                    <td>Shipping:</td>
                    <td>${{ number_format($order->shipping, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total:</td>
                    <td>${{ number_format($order->total, 2) }}</td>
                </tr>
            </table>
        </div>

        @if($order->notes)
        <div style="margin-top: 40px;">
            <h3>Notes:</h3>
            <p>{{ $order->notes }}</p>
        </div>
        @endif
    </div>
</body>
</html>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation</title>
</head>
<body>
    <h2>Thank you for your purchase, {{ $order->customer_name }}!</h2>

    <p>Your order <strong>#{{ $order->id }}</strong> has been confirmed.</p>

    <p>Total Amount: <strong>₹{{ $order->total_amount }}</strong></p>

    <p>Payment Method: {{ $order->payment_method }}</p>

    <h3>Items Ordered:</h3>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item['name'] }} (x{{ $item['quantity'] }}) - ₹{{ $item['price'] }}</li>
        @endforeach
    </ul>

    <br>
    <p>We’ll notify you when your order is shipped 🚚</p>

    <p>— Team Fast_Comm</p>
</body>
</html>

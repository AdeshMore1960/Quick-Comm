<!DOCTYPE html>
<html>
<body>
    <h2>Your Order #{{ $order->id }} Has Shipped 🚚</h2>
    <p>Hello {{ optional($order->user)->name ?? 'Customer' }},</p>
    <p>Your order is on the way! You can track it in your account.</p>
</body>
</html>

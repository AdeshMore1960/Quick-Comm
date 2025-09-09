<!DOCTYPE html>
<html>
<body>
    <h2>Your Order #{{ $order->id }} Has Shipped 🚚</h2>
    <p>Hello {{ $order->user->name }},</p>
    <p>Your order is on the way! You can track it in your account.</p>
</body>
</html>

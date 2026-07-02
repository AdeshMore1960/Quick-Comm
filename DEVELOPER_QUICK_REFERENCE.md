# Fast-Comm Integration - Developer Quick Reference

## Overview
This document provides quick reference for developers working with the newly integrated Fast-Comm features.

---

## Getting Started (First Time Setup)

### 1. Environment Configuration
```bash
# Copy environment template
cp .env.example .env

# Generate app key
php artisan key:generate

# Set database credentials
# Edit .env:
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fastcomm
DB_USERNAME=root
DB_PASSWORD=

# Set up payment gateway (test keys)
RAZORPAY_KEY=rzp_test_xxxxxxxxxxxxx
RAZORPAY_SECRET=xxxxxxxxxxxxxx

# Set up queue
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### 2. Database Setup
```bash
# Create database
php artisan migrate

# Seed with test data (optional)
php artisan db:seed

# Verify migrations
php artisan migrate:status
```

### 3. Start Services
```bash
# Terminal 1: Development server
php artisan serve

# Terminal 2: Queue worker
php artisan queue:work

# Terminal 3: Watch for asset changes
npm run dev
```

---

## Feature Overview

### 🛒 Checkout with Coupons & Shipping

**Flow:**
1. User adds items to cart
2. Initiates checkout with postal code
3. System calculates:
   - Shipping fees (based on zone)
   - Coupon discount (if applicable)
   - Total amount
4. Creates invoice for audit trail
5. Runs fraud detection
6. Generates payment order

**API Endpoint:**
```bash
POST /api/checkout
Authorization: Bearer {token}

{
  "fullName": "John Doe",
  "email": "john@example.com",
  "phone": "9876543210",
  "address": "123 Main St",
  "postal_code": "110001",
  "coupon_code": "WELCOME10"  # Optional
}

# Response:
{
  "order": {
    "id": "ORDER-123",
    "total_amount": 900,
    "discount": 100,
    "shipping": 50,
    "subtotal": 950
  },
  "razorpay_order_id": "order_xxxx"
}
```

**Related Models:**
- `App\Models\Order`
- `App\Models\Coupon`
- `App\Models\ShippingZone`
- `App\Models\Invoice`

---

### 💳 Payment Processing with Fraud Detection

**Flow:**
1. Frontend gets payment ID from Razorpay
2. Sends to backend with signature
3. Backend verifies signature
4. Runs fraud detection
5. Processes payment atomically
6. Updates order status
7. Queues confirmation email

**API Endpoint:**
```bash
POST /api/payment/{orderId}
Authorization: Bearer {token}

{
  "razorpay_payment_id": "pay_xxxxx",
  "razorpay_order_id": "order_xxxxx",
  "razorpay_signature": "xxxxx",
  "idempotency_key": "unique-key-123"
}

# Response (Success):
{
  "success": true,
  "order": {
    "id": "ORDER-123",
    "payment_status": "completed",
    "status": "confirmed"
  }
}

# Response (Fraud):
{
  "success": false,
  "message": "Order flagged for review",
  "fraud_flags": ["rapid_orders", "high_amount"]
}
```

**Fraud Detection Flags:**
- `rapid_orders`: >5 orders in 5 minutes
- `high_amount`: Order >₹50,000
- `high_risk_location`: Suspicious postal code
- `repeat_failures`: Failed payments before
- `velocity_check`: >10 orders/hour

---

### 📋 Returns & Refunds Workflow

**Admin Return Flow:**
```
User creates return (30-day window)
  ↓
Admin reviews (can approve/reject)
  ↓
User ships back (admin assigns tracking)
  ↓
Admin receives return
  ↓
Admin initiates refund
  ↓
Refund processes to original payment method (5-7 days)
```

**API Endpoints:**

```bash
# User creates return
POST /api/orders/{orderId}/return
Authorization: Bearer {token}

{
  "reason": "Product defective",
  "description": "Item arrived damaged"
}

# User lists returns
GET /api/returns
Authorization: Bearer {token}

# Admin approves
PUT /api/admin/returns/{id}/approve
Authorization: Bearer {admin_token}

# Admin assigns tracking
PUT /api/admin/returns/{id}/shipped-back
Authorization: Bearer {admin_token}

{
  "tracking_number": "ABC123456789",
  "courier": "FedEx"
}

# Admin completes return (creates refund)
PUT /api/admin/returns/{id}/complete
Authorization: Bearer {admin_token}

{
  "refund_amount": 900
}
```

**Related Models:**
- `App\Models\ReturnRequest`
- `App\Models\Refund`
- `App\Models\ReturnMessage`

---

### 🎟️ Coupon Management

**Coupon Validation:**
```bash
POST /api/coupons/validate

{
  "code": "WELCOME10",
  "order_total": 1000
}

# Response:
{
  "valid": true,
  "discount_type": "percentage",
  "discount_value": 10,
  "discount_amount": 100,
  "final_total": 900,
  "coupon": {
    "code": "WELCOME10",
    "min_purchase": 500,
    "max_uses": 100,
    "used_count": 45,
    "expires_at": "2024-12-31T23:59:59Z"
  }
}
```

**Admin Coupon Management:**
```bash
# Create coupon
POST /api/admin/coupons

{
  "code": "SUMMER20",
  "discount_type": "percentage",
  "discount_value": 20,
  "min_purchase": 1000,
  "max_uses": 1000,
  "valid_from": "2024-06-01T00:00:00Z",
  "valid_until": "2024-08-31T23:59:59Z"
}

# Update coupon
PUT /api/admin/coupons/{id}

# Delete coupon
DELETE /api/admin/coupons/{id}

# List coupons
GET /api/admin/coupons
```

**Related Models:**
- `App\Models\Coupon`
- `App\Models\CouponRedemption`

---

### 📄 Invoice Management

**User Invoice View:**
```bash
# List invoices
GET /api/invoices
Authorization: Bearer {token}

# Get specific invoice
GET /api/invoices/{orderId}
Authorization: Bearer {token}

# Download PDF
GET /api/invoices/{orderId}/download
Authorization: Bearer {token}
```

**Admin Invoice Management:**
```bash
# Admin list all invoices
GET /api/admin/invoices

# Mark invoice as sent
PUT /api/admin/invoices/{id}/send

# Mark invoice as paid
PUT /api/admin/invoices/{id}/mark-paid
```

**Related Models:**
- `App\Models\Invoice`

---

## Queue System & Scheduled Jobs

### Email Queue
```bash
# Start queue worker (development)
php artisan queue:work

# Start with verbose output (debugging)
php artisan queue:work --verbose

# Check failed jobs
php artisan queue:failed

# Retry failed job
php artisan queue:retry {id}

# Purge failed jobs
php artisan queue:flush
```

**Jobs:**
- `SendOrderConfirmationEmail`: Sent after order placed
- `SendPaymentConfirmation`: Sent after payment processed
- `SendReturnApprovalEmail`: Sent when return approved
- `SendRefundProcessedEmail`: Sent when refund initiated

### Scheduled Commands
```bash
# List scheduled commands
php artisan schedule:list

# Run scheduler (typically via cron)
php artisan schedule:run

# Run scheduler in background
php artisan schedule:work
```

**Scheduled Tasks:**
- `webhook:retry` (every 5 minutes) - Retries failed webhooks
- `queue:work --once` (every minute) - Processes queue jobs

---

## Common Development Tasks

### Creating a Test Coupon
```bash
php artisan tinker

# In tinker:
>>> $coupon = App\Models\Coupon::create([
...   'code' => 'TEST50',
...   'discount_type' => 'percentage',
...   'discount_value' => 50,
...   'min_purchase' => 100,
...   'max_uses' => 10,
...   'is_active' => true
... ])

>>> $coupon->save()
```

### Testing Fraud Detection
```bash
php artisan tinker

>>> $order = App\Models\Order::find(1)
>>> $result = App\Services\FraudDetectionService::checkOrder($order)
>>> dd($result)

# Expected output:
# Array: ['has_flags' => true, 'risk_level' => 'high', 'flags' => [...]]
```

### Manually Processing Queue
```bash
# Process specific job
php artisan queue:work --once

# Force retry of failed jobs
php artisan queue:retry all

# Monitor queue
watch -n 1 'php artisan queue:failed'
```

### Checking Webhook Status
```bash
php artisan tinker

>>> App\Models\Webhook::latest()->take(10)->get()
>>> App\Models\Webhook::where('status', 'failed')->get()
```

---

## Testing

### Run Load Tests
```bash
# HTTP-based load test (requires running server)
php tests/LoadTest/http_load_test.php http://localhost:8000

# Expected output:
# Checkout Performance: 150-300ms average
# Payment Processing: <1s
# Coupon Validation: <100ms
```

### Run Unit Tests
```bash
# Run all tests
php artisan test

# Run specific test
php artisan test tests/Feature/CheckoutTest.php

# Run with coverage
php artisan test --coverage
```

---

## Debugging

### Enable Query Logging
```php
// In your controller or service
use Illuminate\Support\Facades\DB;

DB::enableQueryLog();

// ... your code ...

$queries = DB::getQueryLog();
dd($queries);
```

### Debug Fraud Flags
```php
$order = Order::find($id);
$fraudCheck = FraudDetectionService::checkOrder($order);

Log::info('Fraud Check Result', [
    'order_id' => $order->id,
    'has_flags' => $fraudCheck['has_flags'],
    'risk_level' => $fraudCheck['risk_level'],
    'flags' => $fraudCheck['flags'],
]);
```

### Monitor Database Queries
```bash
# In .env, enable query logging
APP_DEBUG=true
LOG_CHANNEL=stack

# View logs
tail -f storage/logs/laravel.log | grep "Query"
```

---

## Common Errors & Solutions

### "Coupon not found"
**Check:**
- Coupon code exists in database
- Coupon `is_active = 1`
- Coupon not expired
- Order total meets minimum purchase

**Fix:**
```bash
php artisan tinker
>>> App\Models\Coupon::where('code', 'TEST50')->first()
```

### "Order flagged for fraud review"
**Check:**
- View fraud flags in order
- Admin needs to approve in `/api/admin/fraud-flags`

**Fix:**
```bash
php artisan tinker
>>> $order = App\Models\Order::find($id)
>>> $order->fraudFlags()->get()
```

### "Email not sending"
**Check:**
- Queue worker running: `php artisan queue:work`
- Mail config in .env correct
- Check queue_failed table

**Fix:**
```bash
php artisan queue:retry all
php artisan queue:work
tail -f storage/logs/laravel.log | grep -i mail
```

### "Payment idempotency failed"
**Check:**
- Unique idempotency_key provided
- Same key sent for duplicate request

**Fix:**
```bash
# Generate new key each time
$idempotency_key = 'order-' . $order->id . '-' . time();
```

---

## Performance Optimization Tips

1. **Eager Load Relationships**
   ```php
   // Good
   Order::with('items', 'coupon', 'invoice')->get()
   
   // Bad (N+1 query)
   Order::all()->each(fn($o) => $o->items)
   ```

2. **Index Database Columns**
   ```php
   // Add to migration
   $table->index('postal_code');
   $table->index('coupon_id');
   ```

3. **Cache Coupon Lists**
   ```php
   Coupon::active()->remember('active_coupons', 3600)->get()
   ```

4. **Use Database Transactions**
   ```php
   DB::transaction(function () {
       // Atomic operations
   });
   ```

---

## Reference Documentation

- [PRODUCTION_TESTING_GUIDE.md](PRODUCTION_TESTING_GUIDE.md) - Complete testing procedures
- [INTEGRATION_COMPLETION_REPORT.md](INTEGRATION_COMPLETION_REPORT.md) - Full integration details
- [Laravel Documentation](https://laravel.com/docs/9.x)
- [Razorpay API](https://razorpay.com/docs/api/)

---

## Support & Questions

For issues or questions:
1. Check this guide first
2. Review PRODUCTION_TESTING_GUIDE.md
3. Check application logs: `storage/logs/laravel.log`
4. Run tests: `php artisan test`
5. Contact team lead for escalation

---

*Last Updated: June 7, 2026*

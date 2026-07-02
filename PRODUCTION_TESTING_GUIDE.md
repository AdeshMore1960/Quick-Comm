# Production Testing Guide - Fast-Comm E-Commerce Platform

## Overview
This guide covers comprehensive testing procedures for the Fast-Comm e-commerce platform before production deployment, including payment gateway integration, security verification, and operational readiness checks.

---

## 1. Payment Gateway Setup & Testing

### 1.1 Razorpay Integration Testing

#### Prerequisites
- Razorpay account with test API keys
- Test cards provided by Razorpay
- Webhook configuration in Razorpay dashboard

#### Step 1: Verify Razorpay Configuration
```bash
# Check .env file contains test keys
grep -E "RAZORPAY_KEY|RAZORPAY_SECRET" .env

# Expected output:
# RAZORPAY_KEY=rzp_test_xxxxxxxxxxxxx
# RAZORPAY_SECRET=xxxxxxxxxxxxxxxxxxx
```

#### Step 2: Test Card Transactions
```
Test Card Details (from Razorpay Dashboard):
- Card Number: 4111 1111 1111 1111
- Expiry: 12/25
- CVV: 123
- Name: TEST USER
- Amount: Any (e.g., ₹100)

Payment Methods to Test:
1. Credit Card (Mastercard): 5555 5555 5555 4444
2. Debit Card (Visa): 4111 1111 1111 1111
3. UPI (Test): razorpaytestmerchant@okhdfcbank
4. Netbanking (Test): Select test banks in dashboard
5. Wallet (Test): PayZapp or MobiKwik test accounts
```

#### Step 3: Test Checkout Flow
```bash
# Using API client (Postman/Insomnia):

POST /api/checkout
Authorization: Bearer {user_token}
Content-Type: application/json

{
  "fullName": "Test Customer",
  "email": "test@example.com",
  "phone": "9876543210",
  "address": "123 Test Street",
  "postal_code": "110001",
  "coupon_code": "WELCOME10"
}

Response Expected:
{
  "success": true,
  "order": {
    "id": "ORDER-123",
    "total_amount": 900,
    "discount_amount": 100,
    "status": "pending",
    "payment_status": "pending"
  },
  "razorpay_order_id": "order_1234567890abcde"
}
```

#### Step 4: Test Payment Processing
```bash
POST /api/payment/{orderId}
Authorization: Bearer {user_token}
Content-Type: application/json

{
  "razorpay_payment_id": "pay_1234567890abcde",
  "razorpay_order_id": "order_1234567890abcde",
  "razorpay_signature": "abcdef1234567890",
  "idempotency_key": "unique-key-{timestamp}"
}

Response Expected (Success):
{
  "success": true,
  "message": "Payment processed successfully",
  "order": {
    "id": "ORDER-123",
    "payment_status": "completed"
  }
}

Response Expected (Fraud Detected):
{
  "success": false,
  "message": "Order flagged for review",
  "fraud_flags": ["rapid_orders", "high_amount"]
}
```

#### Step 5: Verify Webhook Handling
```bash
# Configure webhook in Razorpay Dashboard:
# Webhook URL: https://yourdomain.com/api/webhook/razorpay
# Events: payment.authorized, payment.failed, refund.created

# Test webhook reception:
tail -f storage/logs/laravel.log | grep -i webhook

# Expected log:
# [timestamp] local.INFO: Webhook received: payment.authorized for pay_xxxxx
# [timestamp] local.INFO: Order updated to paid status
```

---

## 2. Stripe Integration Testing (if applicable)

### 2.1 Setup Test Keys
```bash
# Update .env with Stripe test keys
STRIPE_PUBLIC_KEY=pk_test_xxxxxxxxxxxxxxxx
STRIPE_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxx
STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxx
```

### 2.2 Test Cards
```
Test Card Numbers:
- Success: 4242 4242 4242 4242
- Decline: 4000 0000 0000 0002
- 3D Secure: 4000 0025 0000 3155
- Card Declined (lost/stolen): 4000 0000 0000 9995

Expiry: Any future date (e.g., 12/25)
CVC: Any 3-digit number
```

### 2.3 Process Test Payment
```bash
POST /api/payment/{orderId}
Authorization: Bearer {user_token}

{
  "payment_method": "stripe",
  "stripe_token": "tok_visa",
  "idempotency_key": "unique-key"
}
```

---

## 3. Security & Fraud Detection Testing

### 3.1 Test Idempotency (Duplicate Payment Prevention)
```bash
# Send same payment request twice
orderId="ORDER-123"
idempotency_key="test-key-$(date +%s)"

# First request
curl -X POST http://localhost:8000/api/payment/$orderId \
  -H "Authorization: Bearer {token}" \
  -H "Idempotency-Key: $idempotency_key" \
  -d '{...payment data...}'

# Second request (identical)
curl -X POST http://localhost:8000/api/payment/$orderId \
  -H "Authorization: Bearer {token}" \
  -H "Idempotency-Key: $idempotency_key" \
  -d '{...payment data...}'

# Expected: Both return same successful response (no double charge)
```

### 3.2 Test Fraud Detection System
```bash
# Scenario 1: Rapid orders
curl -X POST http://localhost:8000/api/checkout \
  -H "Authorization: Bearer {token}" \
  -d '{...order...}'

# Wait 5 seconds, repeat 5 times rapidly
# Expected: 5th order should be flagged with "rapid_orders" flag

# Scenario 2: High amount
curl -X POST http://localhost:8000/api/checkout \
  -H "Authorization: Bearer {token}" \
  -d '{"total_amount": 500000, ...}'

# Expected: Flagged with "high_amount" flag if exceeds threshold

# Scenario 3: High risk location
curl -X POST http://localhost:8000/api/checkout \
  -H "Authorization: Bearer {token}" \
  -d '{"postal_code": "999999", "country": "XX", ...}'

# Expected: May be flagged based on geolocation settings
```

### 3.3 Verify Signature Validation
```php
// Test in tinker (php artisan tinker)

// Simulate Razorpay webhook
$webhookData = [
    'payment' => ['id' => 'pay_123', 'amount' => 10000],
    'order' => ['id' => 'order_123'],
];

// Correct signature (should validate)
$correctSig = hash_hmac('sha256', 
    json_encode($webhookData), 
    config('razorpay.secret')
);

// Wrong signature (should fail)
$wrongSig = 'invalid_signature_123';

// Verify in controller
$valid = hash_verify($correctSig, $webhookData);
$invalid = hash_verify($wrongSig, $webhookData);
```

---

## 4. Coupon & Discount Testing

### 4.1 Validate Coupon System
```bash
# Test coupon validation endpoint
POST /api/coupons/validate
{
  "code": "WELCOME10",
  "order_total": 1000
}

# Expected responses:
# Success: {"valid": true, "discount": 100, "final_total": 900}
# Invalid: {"valid": false, "reason": "Coupon not found"}
# Expired: {"valid": false, "reason": "Coupon expired"}
# Minimum not met: {"valid": false, "reason": "Minimum order ₹500 required"}
```

### 4.2 Test Coupon Redemption Tracking
```bash
# After order with coupon
GET /api/orders/{orderId}

# Expected: Order should contain:
{
  "coupon_applied": {
    "code": "WELCOME10",
    "discount": 100
  },
  "items": [...],
  "total_amount": 900
}
```

### 4.3 Verify Redemption Limits
```bash
# Create coupon with usage limit: 100 uses
# Apply coupon to orders until limit reached

for i in {1..101}; do
  curl -X POST http://localhost:8000/api/checkout \
    -H "Authorization: Bearer {token}" \
    -d '{"coupon_code": "LIMITED10", ...}'
done

# Expected: 100 succeed, 101st fails with "Coupon usage limit exceeded"
```

---

## 5. Returns & Refunds Testing

### 5.1 Test Return Creation (30-day window)
```bash
# Create order and test return window

# Immediate return (should succeed)
POST /api/orders/{orderId}/return
{
  "reason": "Product quality issue",
  "description": "Item is damaged"
}
# Expected: 201 Created

# After 31 days (should fail)
# Expected: 400 Bad Request - "Return window expired"
```

### 5.2 Test Refund Workflow
```bash
# Admin approves return
PUT /api/admin/returns/{returnId}/approve

# Admin verifies return received
PUT /api/admin/returns/{returnId}/received

# Admin completes return (creates refund)
PUT /api/admin/returns/{returnId}/complete
{
  "refund_amount": 900
}

# Expected: Refund initiated to original payment method
# Timeline: 5-7 business days (Razorpay)
```

### 5.3 Verify Refund Status Tracking
```bash
# Get order refund status
GET /api/orders/{orderId}/refund-status

# Expected:
{
  "order_id": "ORDER-123",
  "total_refunded": 900,
  "pending_refunds": 0,
  "refund_transactions": [{
    "id": "REF-123",
    "amount": 900,
    "status": "processing",
    "initiated_at": "2024-06-07T10:00:00Z"
  }]
}
```

---

## 6. Invoice & Documentation Testing

### 6.1 Test Invoice Generation
```bash
# Get invoice for order
GET /api/invoices/{orderId}

# Expected: Invoice PDF should contain
# - Order number, date
# - Customer details
# - Item list with prices
# - Discounts applied
# - Total amount
# - Payment method
```

### 6.2 Test Invoice Download
```bash
# Download invoice PDF
GET /api/invoices/{orderId}/download

# Expected:
# - Content-Type: application/pdf
# - File downloads successfully
# - PDF is readable and complete
```

### 6.3 Verify Invoice Tracking
```bash
# Admin marks invoice as sent
PUT /api/admin/invoices/{orderId}/send

# User can see invoice status
GET /api/invoices

# Expected:
{
  "invoices": [{
    "id": "INV-123",
    "order_id": "ORDER-123",
    "status": "sent",
    "sent_at": "2024-06-07T10:30:00Z"
  }]
}
```

---

## 7. Performance & Load Testing

### 7.1 Run Load Tests
```bash
# Navigate to project root
cd /path/to/fast-comm

# Test checkout performance
php tests/LoadTest/http_load_test.php http://localhost:8000

# Expected output:
# Checkout Performance:
#   • Average: 150-300ms
#   • Throughput: 5-10 req/s
#   • P95: <500ms
```

### 7.2 Database Query Analysis
```bash
# Enable query logging
# In .env: APP_DEBUG=true, DB_QUERY_LOG=true

tail -f storage/logs/laravel.log | grep "Query"

# Expected: Each checkout should execute <20 queries
# Watch for N+1 query problems (multiple queries per item)
```

### 7.3 Memory Usage Monitoring
```bash
# Monitor memory during checkout
php artisan tinker

# In tinker:
> \Memory::startMonitoring()
> // Simulate checkout
> \Memory::getUsage()

# Expected: <50MB peak memory per request
```

---

## 8. Queue & Async Processing Testing

### 8.1 Verify Email Queue
```bash
# Start queue worker
php artisan queue:work --verbose

# Process checkout (should queue email)
POST /api/checkout

# Expected logs:
# [timestamp] Processing: SendOrderConfirmationEmail
# [timestamp] Processed: SendOrderConfirmationEmail
```

### 8.2 Test Webhook Retry Queue
```bash
# Check scheduled jobs
php artisan schedule:list

# Expected:
# webhook:retry    Every 5 minutes

# Simulate failed webhook
php artisan tinker

# In tinker:
> DB::table('webhooks')->insert([
>   'gateway' => 'razorpay',
>   'status' => 'failed',
>   'retry_count' => 0
> ])

# Wait 5 minutes or trigger manually
> \App\Services\WebhookService::retryFailedWebhooks()

# Expected: Failed webhook should be retried
```

### 8.3 Queue Performance Test
```bash
# Send 100 orders rapidly
for i in {1..100}; do
  curl -X POST http://localhost:8000/api/checkout \
    -H "Authorization: Bearer {token}" \
    -d '{...order...}' &
done

# Monitor queue
php artisan queue:work --verbose

# Expected: All 100 emails should process within 2 minutes
# No errors or failed jobs in queue_failed table
```

---

## 9. Security Checks

### 9.1 Authentication & Authorization
```bash
# Test unauthenticated access
GET /api/orders
# Expected: 401 Unauthorized

# Test wrong role access
GET /api/admin/users (as regular user)
# Expected: 403 Forbidden

# Test coupon access (should be public)
POST /api/coupons/validate (without auth)
# Expected: 200 OK
```

### 9.2 HTTPS Verification
```bash
# Ensure all endpoints use HTTPS
openssl s_client -connect yourdomain.com:443

# Expected: Certificate valid and up to date
```

### 9.3 SQL Injection Testing
```bash
# Attempt SQL injection in coupon code
POST /api/coupons/validate
{
  "code": "WELCOME10' OR '1'='1",
  "order_total": 1000
}

# Expected: Sanitized/parameterized query prevents injection
# Response: {"valid": false, "reason": "Coupon not found"}
```

---

## 10. Production Checklist

- [ ] All API keys using production values
- [ ] HTTPS enforced on all endpoints
- [ ] Payment gateway webhook URLs configured
- [ ] Error logging configured (not exposing sensitive data)
- [ ] Rate limiting enabled
- [ ] Database backups scheduled
- [ ] Monitoring & alerting set up
- [ ] Email service production-ready
- [ ] Queue workers running in production
- [ ] Scheduled jobs (webhook retry) configured via cron
- [ ] Load testing completed (target: 100+ concurrent users)
- [ ] Security headers configured (CORS, CSP, etc.)
- [ ] 2FA enabled for admin accounts
- [ ] Audit logging configured for sensitive operations
- [ ] Documentation generated for API endpoints
- [ ] Team trained on incident response procedures

---

## 11. Post-Deployment Monitoring

### Real-time Alerts to Configure
- Payment processing failures
- High fraud flag rates (>10% of orders)
- API response time degradation
- Queue processing delays
- Database connection issues
- Webhook delivery failures

### Daily Checks
- Review fraud flags and adjust thresholds if needed
- Check refund processing status
- Monitor email delivery rates
- Review error logs for patterns

### Weekly Reviews
- Payment gateway reconciliation
- Order fulfillment metrics
- Customer return rates
- Load test results trending

---

## 12. Troubleshooting

### Payment Not Processing
```
1. Check Razorpay API keys in .env
2. Verify webhook signature validation logic
3. Check order status in database (should be 'pending')
4. Review logs for fraud detection blocks
5. Verify payment gateway connectivity
```

### Emails Not Sending
```
1. Check queue worker is running: php artisan queue:work
2. Verify mail configuration in .env
3. Check queue_jobs table for failed jobs
4. Review storage/logs/laravel.log for SMTP errors
```

### Coupons Not Applying
```
1. Verify coupon is active: is_active = 1
2. Check expiry date hasn't passed
3. Verify order total meets minimum
4. Check coupon usage limit not exceeded
5. Review CouponRedemption records
```

### Returns Not Creating
```
1. Verify order exists and is completed
2. Check order date (30-day window enforcement)
3. Review ReturnRequest table for conflicts
4. Check user authorization (owns the order)
```

---

## Contacts & Support

- **Payment Gateway Support**: Razorpay (support@razorpay.com)
- **Email Service Support**: [Your Email Provider]
- **Database**: MySQL support team
- **Infrastructure**: Your hosting provider
- **Internal Escalation**: Team lead / DevOps team

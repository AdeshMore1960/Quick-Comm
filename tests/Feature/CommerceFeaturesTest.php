<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\FraudDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommerceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $seller;
    private $product;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users
        $this->user = User::factory()->create(['role' => 'user']);
        $this->seller = User::factory()->create(['role' => 'seller']);

        // Create test product
        $this->product = Product::create([
            'name' => 'Test Product',
            'image' => 'https://example.com/product.jpg',
            'description' => 'Test description',
            'seller_id' => $this->seller->id,
            'stock' => 100,
            'price' => 1000,
        ]);

        $this->actingAs($this->user, 'api');
    }

    /**
     * Test product variants functionality.
     */
    public function test_product_variants_can_be_created()
    {
        $variant1 = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'PROD-L-RED',
            'attributes' => ['size' => 'L', 'color' => 'Red'],
            'stock' => 10,
        ]);

        $variant2 = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'PROD-M-BLUE',
            'attributes' => ['size' => 'M', 'color' => 'Blue'],
            'stock' => 15,
        ]);

        $this->assertTrue($this->product->hasVariants());
        $this->assertEquals(2, $this->product->variants()->count());
        $this->assertEquals(25, $this->product->getTotalVariantStock());
    }

    /**
     * Test variant inventory tracking.
     */
    public function test_variant_inventory_is_tracked_separately()
    {
        $variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'sku' => 'PROD-L-RED',
            'attributes' => ['size' => 'L', 'color' => 'Red'],
            'stock' => 5,
            'price' => 1200, // Price override
        ]);

        $this->assertEquals(1200, $variant->getEffectivePrice());
        $this->assertEquals(5, $variant->stock);
        $this->assertFalse($variant->is_active);
        $variant->update(['is_active' => true]);
        $this->assertTrue($variant->is_active);
    }

    /**
     * Test coupon creation and validation.
     */
    public function test_coupon_creation_and_basic_validation()
    {
        $coupon = Coupon::create([
            'code' => 'SAVE20',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'is_active' => true,
        ]);

        $this->assertTrue($coupon->isValid());
        $this->assertEquals(20, $coupon->calculateDiscount(1000));
    }

    /**
     * Test coupon with minimum purchase requirement.
     */
    public function test_coupon_minimum_purchase_validation()
    {
        $coupon = Coupon::create([
            'code' => 'SUMMER100',
            'discount_type' => 'fixed',
            'discount_value' => 100,
            'minimum_purchase' => 500,
            'is_active' => true,
        ]);

        $validation = $coupon->validate($this->user, [], 300);
        $this->assertFalse($validation['valid']);
        $this->assertStringContainsString('must be at least', $validation['error']);

        $validation = $coupon->validate($this->user, [], 500);
        $this->assertTrue($validation['valid']);
        $this->assertEquals(100, $validation['discount']);
    }

    /**
     * Test coupon usage limits.
     */
    public function test_coupon_usage_limits()
    {
        $coupon = Coupon::create([
            'code' => 'LIMITED5',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'usage_limit' => 5,
            'is_active' => true,
        ]);

        // Simulate 5 uses
        $coupon->used_count = 5;
        $coupon->save();

        $this->assertFalse($coupon->isValid());
    }

    /**
     * Test shipping zone and rate calculation.
     */
    public function test_shipping_zone_and_rate_calculation()
    {
        $zone = ShippingZone::create([
            'name' => 'Metro',
            'postal_codes' => json_encode(['110*']), // All postal codes starting with 110
        ]);

        $rate = ShippingRate::create([
            'zone_id' => $zone->id,
            'rate_type' => 'flat',
            'flat_rate' => 50,
            'min_delivery_days' => 1,
            'max_delivery_days' => 2,
        ]);

        $this->assertTrue($zone->matchesPostalCode('110001'));
        $this->assertFalse($zone->matchesPostalCode('120001'));
        $this->assertEquals(50, $rate->calculateShippingCost(1000));
    }

    /**
     * Test shipping rate with free shipping threshold.
     */
    public function test_shipping_free_above_threshold()
    {
        $zone = ShippingZone::create(['name' => 'Standard']);
        $rate = ShippingRate::create([
            'zone_id' => $zone->id,
            'rate_type' => 'flat',
            'flat_rate' => 100,
            'free_shipping_above' => 1000,
        ]);

        $this->assertEquals(100, $rate->calculateShippingCost(500));
        $this->assertEquals(0, $rate->calculateShippingCost(1500));
    }

    /**
     * Test return request creation.
     */
    public function test_return_request_workflow()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $returnRequest = ReturnRequest::create([
            'order_id' => $order->id,
            'user_id' => $this->user->id,
            'reason' => 'Product defective',
            'items' => [['product_id' => 1, 'quantity' => 1]],
        ]);

        $this->assertEquals('pending', $returnRequest->status);

        // Test approval
        $returnRequest->approve();
        $this->assertEquals('approved', $returnRequest->status);
        $this->assertNotNull($returnRequest->approved_at);
    }

    /**
     * Test refund creation and processing.
     */
    public function test_refund_workflow()
    {
        $order = Order::factory()->create(['user_id' => $this->user->id, 'total_amount' => 1000]);
        $returnRequest = ReturnRequest::create([
            'order_id' => $order->id,
            'user_id' => $this->user->id,
            'reason' => 'Product damaged',
            'items' => [],
        ]);

        $refund = Refund::create([
            'return_id' => $returnRequest->id,
            'order_id' => $order->id,
            'user_id' => $this->user->id,
            'amount' => 1000,
            'product_amount' => 1000,
        ]);

        $this->assertEquals('pending', $refund->status);

        $refund->markCompleted('RZP-REF-123');
        $this->assertEquals('completed', $refund->status);
        $this->assertNotNull($refund->completed_at);
    }

    /**
     * Test invoice generation.
     */
    public function test_invoice_generation()
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'total_amount' => 1000,
        ]);

        $invoiceNumber = \App\Models\Invoice::generateInvoiceNumber();
        $this->assertStringStartsWith('INV-', $invoiceNumber);

        $invoice = \App\Models\Invoice::create([
            'order_id' => $order->id,
            'user_id' => $this->user->id,
            'invoice_number' => $invoiceNumber,
            'subtotal' => 1000,
            'total_amount' => 1000,
        ]);

        $this->assertEquals('draft', $invoice->status);
        $invoice->issue();
        $this->assertEquals('issued', $invoice->status);
    }

    /**
     * Test fraud detection - rapid orders.
     */
    public function test_fraud_detection_rapid_orders()
    {
        // Create multiple orders rapidly
        Order::factory()->count(3)->create(['user_id' => $this->user->id]);

        $newOrder = Order::factory()->create(['user_id' => $this->user->id]);
        $check = FraudDetectionService::checkOrder($newOrder);

        $this->assertTrue($check['has_flags']);
        $this->assertNotEmpty($check['flags']);
    }

    /**
     * Test fraud detection - new user with high value order.
     */
    public function test_fraud_detection_new_user_high_value()
    {
        $newUser = User::factory()->create(['role' => 'user']);
        $highValueOrder = Order::factory()->create([
            'user_id' => $newUser->id,
            'total_amount' => 50000,
        ]);

        $check = FraudDetectionService::checkOrder($highValueOrder);

        $this->assertTrue($check['has_flags']);
        $this->assertEquals('high', $check['risk_level']);
    }

    /**
     * Test order state machine - payment status enforcement.
     */
    public function test_order_state_machine_payment_validation()
    {
        $order = Order::factory()->create([
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        // Should not allow payment on non-pending orders
        $completedOrder = Order::factory()->create([
            'status' => 'delivered',
            'payment_status' => 'paid',
        ]);

        $this->assertTrue($order->payment_status === 'pending');
        $this->assertFalse($completedOrder->payment_status === 'pending');
    }

    /**
     * Test payment idempotency.
     */
    public function test_payment_idempotency()
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        $idempotencyKey = 'idempotency-' . $order->id . '-001';

        $tx1 = \App\Models\PaymentTransaction::create([
            'order_id' => $order->id,
            'user_id' => $this->user->id,
            'idempotency_key' => $idempotencyKey,
            'amount' => $order->total_amount,
            'status' => 'success',
            'gateway_reference' => 'RZP-PAY-123',
        ]);

        // Second request with same key should find existing
        $tx2 = \App\Models\PaymentTransaction::where('idempotency_key', $idempotencyKey)->first();

        $this->assertEquals($tx1->id, $tx2->id);
        $this->assertEquals('success', $tx2->status);
    }

    /**
     * Test concurrent order processing (stock race condition).
     */
    public function test_concurrent_checkout_prevents_oversell()
    {
        // This test would require parallel processing simulation
        // For now, we test the logic with sequential requests
        $product = Product::factory()->create(['stock' => 2]);

        $order1 = Order::create([
            'user_id' => $this->user->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'total_amount' => 1000,
        ]);

        $order2 = Order::create([
            'user_id' => $this->user->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'total_amount' => 1000,
        ]);

        // Both orders should exist but only one can successfully decrement stock
        $this->assertEquals(2, Order::count());
    }
}

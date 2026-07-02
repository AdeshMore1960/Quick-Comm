<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityAndNegativeCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_oversell_is_blocked_during_payment_when_stock_was_already_consumed(): void
    {
        Mail::fake();

        $seller = $this->createUser('seller-over', 'seller');
        $buyerA = $this->createUser('buyer-a', 'user');
        $buyerB = $this->createUser('buyer-b', 'user');

        $product = Product::create([
            'name' => 'Single Stock Device',
            'image' => 'https://example.com/device.jpg',
            'description' => 'Only one left',
            'price' => 999,
            'stock' => 1,
            'seller_id' => $seller->id,
            'category_id' => 1,
            'subcategory_id' => 101,
            'specifications' => ['color' => 'black'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $orderA = $this->createPendingOrderFromCart($buyerA, $product->id, 1);
        $orderB = $this->createPendingOrderFromCart($buyerB, $product->id, 1);

        $this->postJson("/api/payment/{$orderA}", [
            'method' => 'cod',
            'idempotency_key' => 'oversell-a-1',
        ], $this->loginHeaders($buyerA->email))
            ->assertOk();

        $this->postJson("/api/payment/{$orderB}", [
            'method' => 'cod',
            'idempotency_key' => 'oversell-b-1',
        ], $this->loginHeaders($buyerB->email))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Insufficient stock for one or more items.')
            ->assertJsonPath('product_id', $product->id)
            ->assertJsonPath('available_stock', 0)
            ->assertJsonPath('requested_quantity', 1);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 0,
        ]);
    }

    public function test_duplicate_payment_with_same_idempotency_key_is_safe_and_does_not_double_decrement_stock(): void
    {
        Mail::fake();

        $seller = $this->createUser('seller-dup', 'seller');
        $buyer = $this->createUser('buyer-dup', 'user');

        $product = Product::create([
            'name' => 'Idempotent Product',
            'image' => 'https://example.com/item.jpg',
            'description' => 'Idempotency test item',
            'price' => 100,
            'stock' => 5,
            'seller_id' => $seller->id,
            'category_id' => 1,
            'subcategory_id' => 101,
            'specifications' => ['size' => 'm'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $orderId = $this->createPendingOrderFromCart($buyer, $product->id, 2);
        $headers = $this->loginHeaders($buyer->email);

        $this->postJson("/api/payment/{$orderId}", [
            'method' => 'cod',
            'idempotency_key' => 'duplicate-key-1',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('idempotency_key', 'duplicate-key-1');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);

        $this->postJson("/api/payment/{$orderId}", [
            'method' => 'cod',
            'idempotency_key' => 'duplicate-key-1',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Payment already processed (idempotent retry).');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);

        $this->assertSame(1, PaymentTransaction::where('idempotency_key', 'duplicate-key-1')->count());
    }

    public function test_non_admin_and_non_seller_users_are_forbidden_from_role_protected_routes(): void
    {
        $regularUser = $this->createUser('regular-user', 'user');
        $headers = $this->loginHeaders($regularUser->email);

        $this->getJson('/api/admin/orders', $headers)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Forbidden: admin only');

        $this->getJson('/api/seller/orders', $headers)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Forbidden: seller only');
    }

    public function test_forgot_password_returns_same_response_for_existing_and_non_existing_email(): void
    {
        Mail::fake();

        $existing = $this->createUser('known-account', 'user');

        $knownResponse = $this->postJson('/api/forgot-password', [
            'email' => $existing->email,
        ]);

        $unknownResponse = $this->postJson('/api/forgot-password', [
            'email' => 'does-not-exist@example.com',
        ]);

        $knownResponse->assertOk();
        $unknownResponse->assertOk();

        $this->assertSame(
            $knownResponse->json(),
            $unknownResponse->json(),
            'Forgot-password response should be identical to prevent user enumeration.'
        );

        $this->assertDatabaseHas('password_resets', ['email' => $existing->email]);
        $this->assertDatabaseMissing('password_resets', ['email' => 'does-not-exist@example.com']);
    }

    public function test_cart_quantity_stays_consistent_under_rapid_add_and_update_attempts(): void
    {
        $seller = $this->createUser('seller-cart', 'seller');
        $buyer = $this->createUser('buyer-cart', 'user');

        $product = Product::create([
            'name' => 'Cart Consistency Item',
            'image' => 'https://example.com/cart.jpg',
            'description' => 'Cart consistency test',
            'price' => 50,
            'stock' => 3,
            'seller_id' => $seller->id,
            'category_id' => 1,
            'subcategory_id' => 101,
            'specifications' => ['test' => 'yes'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $headers = $this->loginHeaders($buyer->email);

        $first = $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
        ], $headers)->assertOk();

        $cartItemId = $first->json('item.id');

        $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
        ], $headers)->assertOk();

        $this->putJson("/api/cart/{$cartItemId}", [
            'quantity' => 3,
        ], $headers)->assertOk();

        $this->putJson("/api/cart/{$cartItemId}", [
            'quantity' => 4,
        ], $headers)
            ->assertStatus(400)
            ->assertJsonPath('message', 'Not enough stock available');

        $this->assertDatabaseHas('cart_items', [
            'id' => $cartItemId,
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->assertSame(
            1,
            CartItem::where('user_id', $buyer->id)->where('product_id', $product->id)->count(),
            'Only one cart row should exist for a given user/product pair.'
        );
    }

    private function createUser(string $prefix, string $role): User
    {
        return User::create([
            'name' => ucfirst($prefix),
            'email' => $prefix . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function loginHeaders(string $email): array
    {
        $login = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'password123',
        ])->assertOk();

        return [
            'Authorization' => 'Bearer ' . $login->json('token'),
        ];
    }

    private function createPendingOrderFromCart(User $buyer, int $productId, int $qty): int
    {
        $headers = $this->loginHeaders($buyer->email);

        $this->postJson('/api/cart', [
            'product_id' => $productId,
            'quantity' => $qty,
        ], $headers)->assertOk();

        $checkout = $this->postJson('/api/checkout', [
            'fullName' => $buyer->name,
            'email' => $buyer->email,
            'phone' => '1234567890',
            'address' => 'Test Address 1',
            'postal_code' => '110001',
        ], $headers)->assertCreated();

        return (int) $checkout->json('order.id');
    }
}

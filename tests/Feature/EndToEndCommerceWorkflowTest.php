<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductRequest;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EndToEndCommerceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_login_checkout_pay_and_see_order_data(): void
    {
        Mail::fake();

        $seller = User::create([
            'name' => 'Seller One',
            'email' => 'seller@example.com',
            'password' => Hash::make('password123'),
            'role' => 'seller',
        ]);

        $product = Product::create([
            'name' => 'Fast Phone',
            'image' => 'https://example.com/phone.jpg',
            'description' => 'A test product',
            'price' => 500,
            'stock' => 10,
            'seller_id' => $seller->id,
            'category_id' => 1,
            'subcategory_id' => 11,
            'specifications' => ['ram' => '8GB'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $registerResponse = $this->postJson('/api/register', [
            'name' => 'Buyer One',
            'email' => 'buyer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonPath('message', 'User registered successfully')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure(['token', 'user']);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'buyer@example.com',
            'password' => 'password123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);

        $token = $loginResponse->json('token');
        $headers = $this->bearerHeaders($token);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['id' => $product->id]);

        $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 2,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Product added to cart');

        $this->getJson('/api/cart', $headers)
            ->assertOk()
            ->assertJsonPath('total', 1000)
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.quantity', 2);

        $checkoutResponse = $this->postJson('/api/checkout', [
            'fullName' => 'Buyer One',
            'email' => 'buyer@example.com',
            'phone' => '1234567890',
            'address' => 'Street 123',
            'postal_code' => '110001',
        ], $headers);

        $checkoutResponse
            ->assertCreated()
            ->assertJsonPath('message', 'Order created successfully. Proceed to payment.')
            ->assertJsonPath('order.total_amount', 1000);

        $orderId = $checkoutResponse->json('order.id');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'user_id' => User::where('email', 'buyer@example.com')->first()->id,
            'payment_status' => 'pending',
            'status' => 'pending',
            'seller_approval_status' => 'pending',
        ]);

        $this->postJson("/api/payment/{$orderId}", [
            'method' => 'cod',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('order.payment_status', 'pending')
            ->assertJsonPath('order.payment_method', 'cod');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => User::where('email', 'buyer@example.com')->first()->id,
        ]);

        $this->getJson('/api/orders', $headers)
            ->assertOk()
            ->assertJsonFragment(['id' => $orderId]);

        $this->getJson("/api/orders/{$orderId}", $headers)
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('items_details.0.product_id', $product->id)
            ->assertJsonPath('delivery_status', 'Pending');

        $otherUser = User::create([
            'name' => 'Another User',
            'email' => 'other@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $otherLogin = $this->postJson('/api/login', [
            'email' => $otherUser->email,
            'password' => 'password123',
        ])->assertOk();

        $otherHeaders = $this->bearerHeaders($otherLogin->json('token'));

        $this->getJson("/api/orders/{$orderId}", $otherHeaders)
            ->assertNotFound();
    }

    public function test_admin_and_seller_workflows_cover_crud_and_order_visibility(): void
    {
        Mail::fake();

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $seller = User::create([
            'name' => 'Seller User',
            'email' => 'seller2@example.com',
            'password' => Hash::make('password123'),
            'role' => 'seller',
        ]);

        SellerProfile::create([
            'user_id' => $seller->id,
            'store_name' => 'Seller Store',
            'seller_name' => 'Seller User',
        ]);

        $buyer = User::create([
            'name' => 'Buyer User',
            'email' => 'buyer2@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $sellerProduct = Product::create([
            'name' => 'Seller Laptop',
            'image' => 'https://example.com/laptop.jpg',
            'description' => 'Sold by seller',
            'price' => 1200,
            'stock' => 20,
            'seller_id' => $seller->id,
            'category_id' => 2,
            'subcategory_id' => 21,
            'specifications' => ['cpu' => 'i7'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $buyerLogin = $this->postJson('/api/login', [
            'email' => $buyer->email,
            'password' => 'password123',
        ])->assertOk();

        $buyerHeaders = $this->bearerHeaders($buyerLogin->json('token'));

        $this->postJson('/api/cart', [
            'product_id' => $sellerProduct->id,
            'quantity' => 1,
        ], $buyerHeaders)->assertOk();

        $checkout = $this->postJson('/api/checkout', [
            'fullName' => 'Buyer User',
            'email' => $buyer->email,
            'phone' => '9999999999',
            'address' => 'Buyer Address',
            'postal_code' => '110001',
        ], $buyerHeaders)->assertCreated();

        $orderId = $checkout->json('order.id');

        $this->postJson("/api/payment/{$orderId}", [
            'method' => 'cod',
        ], $buyerHeaders)
            ->assertOk()
            ->assertJsonPath('order.payment_status', 'pending');

        $adminLogin = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertOk();

        $adminHeaders = $this->bearerHeaders($adminLogin->json('token'));

        $this->getJson('/api/admin/orders', $adminHeaders)
            ->assertOk()
            ->assertJsonFragment(['id' => $orderId])
            ->assertJsonFragment(['email' => $buyer->email]);

        $this->getJson("/api/admin/orders/{$orderId}", $adminHeaders)
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('items_details.0.product_id', $sellerProduct->id);

        $sellerLogin = $this->postJson('/api/login', [
            'email' => $seller->email,
            'password' => 'password123',
        ])->assertOk();

        $sellerHeaders = $this->bearerHeaders($sellerLogin->json('token'));

        $this->getJson('/api/seller/orders', $sellerHeaders)
            ->assertOk()
            ->assertJsonPath('orders.0.id', $orderId)
            ->assertJsonPath('orders.0.items_details.0.product_id', $sellerProduct->id)
            ->assertJsonPath('orders.0.seller_total', 1200);

        $this->putJson("/api/seller/orders/{$orderId}/status", [
            'status' => 'processing',
        ], $sellerHeaders)
            ->assertOk()
            ->assertJsonPath('message', 'Order status updated successfully.');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'processing',
            'seller_approval_status' => 'approved',
        ]);

        $adminHeaders = $this->bearerHeaders(
            $this->postJson('/api/login', [
                'email' => $admin->email,
                'password' => 'password123',
            ])->assertOk()->json('token')
        );

        $this->putJson("/api/admin/orders/{$orderId}/status", [
            'status' => 'shipped',
        ], $adminHeaders)
            ->assertOk()
            ->assertJsonPath('message', 'Order updated');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'shipped',
        ]);

        $createProduct = $this->postJson('/api/admin/products', [
            'name' => 'Admin Product',
            'image' => 'https://example.com/admin-product.jpg',
            'description' => 'Created by admin',
            'price' => 350,
            'stock' => 15,
            'category_id' => 3,
            'subcategory_id' => 303,
            'specifications' => ['color' => 'black'],
        ], $adminHeaders)->assertCreated();

        $adminProductId = $createProduct->json('product.id');

        $this->getJson("/api/admin/products/{$adminProductId}", $adminHeaders)
            ->assertOk()
            ->assertJsonPath('id', $adminProductId)
            ->assertJsonPath('name', 'Admin Product');

        $this->putJson("/api/admin/products/{$adminProductId}", [
            'name' => 'Admin Product Updated',
            'stock' => 99,
            'status' => 'inactive',
        ], $adminHeaders)
            ->assertOk()
            ->assertJsonPath('message', 'Product updated');

        $this->assertDatabaseHas('products', [
            'id' => $adminProductId,
            'name' => 'Admin Product Updated',
            'stock' => 99,
            'status' => 'inactive',
        ]);

        $sellerHeaders = $this->bearerHeaders(
            $this->postJson('/api/login', [
                'email' => $seller->email,
                'password' => 'password123',
            ])->assertOk()->json('token')
        );

        $productRequestResponse = $this->postJson('/api/seller/product-request', [
            'name' => 'Seller Requested Product',
            'description' => 'Needs approval',
            'price' => 450,
            'stock' => 8,
            'category_id' => 5,
            'subcategory_id' => 501,
            'image' => 'https://example.com/requested.jpg',
            'specifications' => [
                ['key' => 'size', 'value' => 'large'],
            ],
        ], $sellerHeaders)
            ->assertCreated()
            ->assertJsonPath('message', 'Product request submitted successfully.');

        $requestId = $productRequestResponse->json('request.id');

        $adminHeaders = $this->bearerHeaders(
            $this->postJson('/api/login', [
                'email' => $admin->email,
                'password' => 'password123',
            ])->assertOk()->json('token')
        );

        $this->putJson("/api/admin/product-requests/{$requestId}/status", [
            'status' => 'approved',
            'admin_comment' => 'Approved for sale',
        ], $adminHeaders)
            ->assertOk()
            ->assertJsonPath('message', 'Product request processed successfully');

        $productRequest = ProductRequest::findOrFail($requestId);
        $this->assertSame('approved', $productRequest->status);
        $this->assertNotNull($productRequest->product_id);

        $this->assertDatabaseHas('products', [
            'id' => $productRequest->product_id,
            'seller_id' => $seller->id,
            'source' => 'seller',
            'status' => 'active',
            'name' => 'Seller Requested Product',
        ]);

        $this->deleteJson("/api/admin/products/{$adminProductId}", [], $adminHeaders)
            ->assertOk()
            ->assertJsonPath('message', 'Product deleted');

        $this->assertDatabaseMissing('products', [
            'id' => $adminProductId,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['id' => $productRequest->product_id]);

        $buyerHeaders = $this->bearerHeaders(
            $this->postJson('/api/login', [
                'email' => $buyer->email,
                'password' => 'password123',
            ])->assertOk()->json('token')
        );

        $this->getJson('/api/orders', $buyerHeaders)
            ->assertOk()
            ->assertJsonPath('0.id', $orderId)
            ->assertJsonPath('0.status', 'shipped');

        $this->getJson("/api/orders/{$orderId}", $buyerHeaders)
            ->assertOk()
            ->assertJsonPath('id', $orderId)
            ->assertJsonPath('status', 'shipped');
    }

    public function test_cart_quantity_cannot_exceed_available_stock(): void
    {
        $seller = User::create([
            'name' => 'Stock Seller',
            'email' => 'stock-seller@example.com',
            'password' => Hash::make('password123'),
            'role' => 'seller',
        ]);

        $buyer = User::create([
            'name' => 'Stock Buyer',
            'email' => 'stock-buyer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $product = Product::create([
            'name' => 'Limited Stock Product',
            'image' => 'https://example.com/limited.jpg',
            'description' => 'Limited stock item',
            'price' => 250,
            'stock' => 5,
            'seller_id' => $seller->id,
            'category_id' => 4,
            'subcategory_id' => 41,
            'specifications' => ['material' => 'alloy'],
            'source' => 'seller',
            'status' => 'active',
        ]);

        $buyerHeaders = $this->bearerHeaders(
            $this->postJson('/api/login', [
                'email' => $buyer->email,
                'password' => 'password123',
            ])->assertOk()->json('token')
        );

        $firstAdd = $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 3,
        ], $buyerHeaders)->assertOk();

        $cartItemId = $firstAdd->json('item.id');

        $this->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 3,
        ], $buyerHeaders)
            ->assertStatus(400)
            ->assertJsonPath('message', 'Not enough stock available');

        $this->putJson("/api/cart/{$cartItemId}", [
            'quantity' => 6,
        ], $buyerHeaders)
            ->assertStatus(400)
            ->assertJsonPath('message', 'Not enough stock available');

        $this->getJson('/api/cart', $buyerHeaders)
            ->assertOk()
            ->assertJsonPath('items.0.quantity', 3);
    }

    private function bearerHeaders(string $token): array
    {
        return [
            'Authorization' => 'Bearer ' . $token,
        ];
    }
}

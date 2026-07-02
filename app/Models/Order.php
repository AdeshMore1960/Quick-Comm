<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Order extends Model
{
    protected $fillable = [
        'customer_name',
        'items',
        'total_amount',
        'payment_status',
        'status',
        'seller_approval_status',
        'payment_method',
        'gateway_order_id',
        'shipping_address',
        'tracking_number',
        'courier_name',
        'estimated_delivery',
        'seller_approved_at',
        'processing_at',
        'shipped_at',
        'out_for_delivery_at',
        'delivered_at',
        'user_id',
        'coupon_id',
        'discount_amount',
        'shipping_zone_id',
        'shipping_fee',
        'invoice_id',
    ];

    protected $casts = [
        'items' => 'array',
        'estimated_delivery' => 'datetime',
        'seller_approved_at' => 'datetime',
        'processing_at' => 'datetime',
        'shipped_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
        'discount_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $order) {
            $status = strtolower((string) ($order->status ?? ''));
            $paymentMethod = strtolower((string) ($order->payment_method ?? ''));
            $paymentStatus = strtolower((string) ($order->payment_status ?? ''));

            if ($status === 'delivered' && $paymentMethod === 'cod' && $paymentStatus === 'pending') {
                $order->payment_status = 'paid';
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /**
     * Get the most recent payment transaction for this order
     */
    public function latestPaymentTransaction()
    {
        return $this->hasOne(PaymentTransaction::class)->latest();
    }

    /**
     * Relationship to Coupon.
     */
    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Relationship to ShippingZone.
     */
    public function shippingZone()
    {
        return $this->belongsTo(ShippingZone::class);
    }

    /**
     * Relationship to Invoice.
     */
    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Relationship to Returns.
     */
    public function returns()
    {
        return $this->hasMany(ReturnRequest::class);
    }

    /**
     * Relationship to CouponRedemption.
     */
    public function couponRedemption()
    {
        return $this->hasOne(CouponRedemption::class);
    }

    /**
     * Normalized order items (from order_items table)
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function itemProductIds(): array
    {
        return collect($this->items ?? [])
            ->pluck('product_id')
            ->filter(fn($id) => !is_null($id))
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function enrichedItems(): Collection
    {
        $items = collect($this->items ?? []);
        $productIds = $items->pluck('product_id')->filter()->map(fn($id) => (int) $id)->unique()->values();

        if ($productIds->isEmpty()) {
            return $items;
        }

        $products = Product::whereIn('id', $productIds)
            ->select('id', 'name', 'image', 'price', 'description', 'specifications', 'category_id', 'subcategory_id', 'seller_id', 'status')
            ->with([
                'seller:id,name,email,phone',
                'seller.sellerProfile'
            ])
            ->get()
            ->keyBy('id');

        return $items->map(function ($item) use ($products) {
            $productId = (int) ($item['product_id'] ?? 0);
            $item['product'] = $products->get($productId);
            return $item;
        });
    }

    public function statusLabel(): string
    {
        $status = strtolower((string) ($this->status ?? 'pending'));

        return match ($status) {
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'out_for_delivery' => 'Out for delivery',
            'out for delivery' => 'Out for delivery',
            'delivered' => 'Delivered',
            'cancelled', 'canceled' => 'Cancelled',
            default => 'Pending',
        };
    }

    public function ensureTrackingDefaults(): void
    {
        $dirty = false;

        if (empty($this->status)) {
            $this->status = 'pending';
            $dirty = true;
        }

        if (empty($this->seller_approval_status)) {
            $this->seller_approval_status = 'pending';
            $dirty = true;
        }

        if (!$this->estimated_delivery) {
            $this->estimated_delivery = Carbon::parse($this->created_at ?? now())->addDays(5);
            $dirty = true;
        }

        $status = strtolower((string) ($this->status ?? 'pending'));
        $shippingStarted = in_array($status, ['shipped', 'out_for_delivery', 'out for delivery', 'delivered'], true);

        if ($shippingStarted && empty($this->tracking_number)) {
            $this->tracking_number = self::generateTrackingNumber($this->id);
            $dirty = true;
        }

        if ($dirty) {
            $this->save();
        }
    }

    public static function generateTrackingNumber(?int $orderId = null): string
    {
        do {
            $date = now()->format('ymd');
            $idPart = str_pad((string) ($orderId ?? 0), 6, '0', STR_PAD_LEFT);
            $random = strtoupper(bin2hex(random_bytes(2)));
            $tracking = "FC{$date}{$idPart}{$random}";
        } while (self::where('tracking_number', $tracking)->exists());

        return $tracking;
    }

    public function trackingTimeline(): array
    {
        $status = strtolower((string) ($this->status ?? 'pending'));
        $sellerApproval = strtolower((string) ($this->seller_approval_status ?? 'pending'));

        $done = fn (string $stage): bool => match ($stage) {
            'ordered' => true,
            'seller_approved' => $sellerApproval === 'approved' || !empty($this->seller_approved_at) || in_array($status, ['processing', 'shipped', 'out_for_delivery', 'out for delivery', 'delivered'], true),
            'processing' => in_array($status, ['processing', 'shipped', 'out_for_delivery', 'out for delivery', 'delivered'], true) || !empty($this->processing_at),
            'shipped' => in_array($status, ['shipped', 'out_for_delivery', 'out for delivery', 'delivered'], true) || !empty($this->shipped_at),
            'out_for_delivery' => in_array($status, ['out_for_delivery', 'out for delivery', 'delivered'], true) || !empty($this->out_for_delivery_at),
            'delivered' => $status === 'delivered' || !empty($this->delivered_at),
            default => false,
        };

        return [
            [
                'key' => 'ordered',
                'label' => 'Order placed',
                'completed' => $done('ordered'),
                'at' => $this->created_at,
            ],
            [
                'key' => 'seller_approved',
                'label' => 'Seller approved',
                'completed' => $done('seller_approved'),
                'at' => $this->seller_approved_at,
            ],
            [
                'key' => 'processing',
                'label' => 'Processing',
                'completed' => $done('processing'),
                'at' => $this->processing_at,
            ],
            [
                'key' => 'shipped',
                'label' => 'Shipped',
                'completed' => $done('shipped'),
                'at' => $this->shipped_at,
            ],
            [
                'key' => 'out_for_delivery',
                'label' => 'Out for delivery',
                'completed' => $done('out_for_delivery'),
                'at' => $this->out_for_delivery_at,
            ],
            [
                'key' => 'delivered',
                'label' => 'Delivered',
                'completed' => $done('delivered'),
                'at' => $this->delivered_at,
            ],
        ];
    }

    public function returnContext(): array
    {
        $referenceDate = Carbon::parse($this->delivered_at ?? $this->created_at ?? now());
        $returnWindowEndsAt = $referenceDate->copy()->addDays(30);
        $status = strtolower((string) ($this->status ?? 'pending'));
        $paymentStatus = strtolower((string) ($this->payment_status ?? 'pending'));

        $isCancelled = in_array($status, ['cancelled', 'canceled'], true);
        $isDelivered = $status === 'delivered' || !empty($this->delivered_at);
        $isPaid = $paymentStatus === 'paid';
        $isWindowOpen = $returnWindowEndsAt->isFuture();
        $canReturn = !$isCancelled && $isDelivered && $isPaid && $isWindowOpen;

        $message = match (true) {
            $isCancelled => 'This order was cancelled and is not eligible for return.',
            !$isDelivered => 'This order is not delivered yet. Return is available only after delivery.',
            !$isPaid => 'Payment is not completed for this order. Return is available only after payment is done.',
            !$isWindowOpen => 'The return window for this order has expired.',
            default => 'Return request can be raised from this order.',
        };

        return [
            'can_return' => $canReturn,
            'return_window_days' => 30,
            'reference_date' => $referenceDate->toDateTimeString(),
            'return_window_ends_at' => $returnWindowEndsAt->toDateTimeString(),
            'days_left' => $isWindowOpen ? now()->diffInDays($returnWindowEndsAt) : 0,
            'is_window_open' => $isWindowOpen,
            'is_delivered' => $isDelivered,
            'is_paid' => $isPaid,
            'status_label' => $this->statusLabel(),
            'message' => $message,
        ];
    }
}

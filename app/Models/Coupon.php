<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'description',
        'discount_type',
        'discount_value',
        'max_discount',
        'usage_limit',
        'usage_per_customer',
        'used_count',
        'valid_from',
        'valid_until',
        'minimum_purchase',
        'applicable_categories',
        'applicable_sellers',
        'for_first_purchase_only',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'minimum_purchase' => 'decimal:2',
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'applicable_categories' => 'array',
        'applicable_sellers' => 'array',
        'is_active' => 'boolean',
        'for_first_purchase_only' => 'boolean',
    ];

    /**
     * Relationship to creator admin user.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all redemptions for this coupon.
     */
    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Check if coupon code is valid and can be applied.
     */
    public function isValid(): bool
    {
        return $this->invalidReason() === null;
    }

    public function invalidReason(): ?string
    {
        if (!$this->is_active) {
            return 'This coupon is currently inactive';
        }

        if ($this->valid_from && now()->isBefore($this->valid_from)) {
            return 'This coupon will be active from ' . $this->valid_from->format('d M Y, h:i A');
        }

        if ($this->valid_until && now()->isAfter($this->valid_until)) {
            return 'This coupon has expired';
        }

        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return 'This coupon usage limit has been reached';
        }

        return null;
    }

    /**
     * Validate coupon for a specific user and order context.
     * Returns: ['valid' => bool, 'error' => string|null, 'discount' => float]
     */
    public function validate($user, $orderItems, $orderTotal)
    {
        $normalizedItems = $this->normalizeOrderItems($orderItems);

        // Basic validity
        $invalidReason = $this->invalidReason();
        if ($invalidReason) {
            return ['valid' => false, 'error' => $invalidReason];
        }

        // Check if user has reached per-customer limit
        $userRedemptions = $this->redemptions()
            ->where('user_id', $user->id)
            ->where('status', 'applied')
            ->count();

        if ($userRedemptions >= $this->usage_per_customer) {
            return ['valid' => false, 'error' => 'You have already used this coupon the maximum number of times'];
        }

        // Check minimum purchase
        if ($this->minimum_purchase && $orderTotal < $this->minimum_purchase) {
            return [
                'valid' => false,
                'error' => 'Order total must be at least ' . $this->minimum_purchase . ' to use this coupon'
            ];
        }

        // Check first purchase only
        if ($this->for_first_purchase_only) {
            $userOrderCount = Order::where('user_id', $user->id)->count();
            if ($userOrderCount > 0) {
                return ['valid' => false, 'error' => 'This coupon is only valid for your first purchase'];
            }
        }

        // Check applicable categories
        if ($this->applicable_categories) {
            $categories = $this->normalizeConstraintIds($this->applicable_categories);
            $itemCategories = collect($normalizedItems)->pluck('category_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            $applicableToOrder = count(array_intersect($categories, $itemCategories)) > 0;

            if (!$applicableToOrder) {
                return ['valid' => false, 'error' => 'This coupon is not applicable to items in your cart'];
            }
        }

        if ($this->applicable_sellers) {
            $sellers = $this->normalizeConstraintIds($this->applicable_sellers);
            $itemSellers = collect($normalizedItems)->pluck('seller_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
            $applicableToSeller = count(array_intersect($sellers, $itemSellers)) > 0;

            if (!$applicableToSeller) {
                return ['valid' => false, 'error' => 'This coupon is not applicable to sellers in your cart'];
            }
        }

        // Calculate discount
        $discount = $this->calculateDiscount($orderTotal);

        return ['valid' => true, 'error' => null, 'discount' => $discount];
    }

    /**
     * Calculate the discount amount based on type.
     */
    public function calculateDiscount(float $orderTotal): float
    {
        if ($this->discount_type === 'percentage') {
            $discount = ($orderTotal * $this->discount_value) / 100;

            // Apply max discount cap if set
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }

            return $discount;
        }

        // Fixed discount
        return min($this->discount_value, $orderTotal);
    }

    /**
     * Apply coupon to an order (increment used_count).
     */
    public function apply(): void
    {
        $this->increment('used_count');
    }

    /**
     * Scope to active coupons only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to currently valid coupons.
     */
    public function scopeValid($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('usage_limit')->orWhereRaw('used_count < usage_limit');
            });
    }

    private function normalizeOrderItems($orderItems): array
    {
        return collect($orderItems ?? [])->map(function ($item) {
            if (is_array($item)) {
                return [
                    'category_id' => isset($item['category_id']) ? (int) $item['category_id'] : null,
                    'seller_id' => isset($item['seller_id']) ? (int) $item['seller_id'] : null,
                ];
            }

            if (is_numeric($item)) {
                return [
                    'category_id' => (int) $item,
                    'seller_id' => null,
                ];
            }

            return [
                'category_id' => null,
                'seller_id' => null,
            ];
        })->all();
    }

    private function normalizeConstraintIds($source): array
    {
        if (is_string($source)) {
            $decoded = json_decode($source, true);
            $source = json_last_error() === JSON_ERROR_NONE ? $decoded : array_map('trim', explode(',', $source));
        }

        return collect(is_array($source) ? $source : [])
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => (int) $value)
            ->filter(fn ($value) => $value > 0)
            ->unique()
            ->values()
            ->all();
    }
}

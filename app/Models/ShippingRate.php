<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = [
        'zone_id',
        'rate_type',
        'flat_rate',
        'weight_rate',
        'base_weight_fee',
        'value_percentage',
        'min_value_fee',
        'max_value_fee',
        'free_shipping_above',
        'min_delivery_days',
        'max_delivery_days',
        'is_active',
    ];

    protected $casts = [
        'flat_rate' => 'decimal:2',
        'weight_rate' => 'decimal:2',
        'base_weight_fee' => 'decimal:2',
        'value_percentage' => 'decimal:2',
        'min_value_fee' => 'decimal:2',
        'max_value_fee' => 'decimal:2',
        'free_shipping_above' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relationship to ShippingZone.
     */
    public function zone()
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }

    /**
     * Calculate shipping cost.
     */
    public function calculateShippingCost($orderTotal, $weight = null)
    {
        // Check free shipping threshold
        if ($this->free_shipping_above && $orderTotal >= $this->free_shipping_above) {
            return 0;
        }

        switch ($this->rate_type) {
            case 'flat':
                return $this->flat_rate ?? 0;

            case 'weight_based':
                if (!$weight) {
                    return $this->base_weight_fee ?? 0;
                }
                return ($this->base_weight_fee ?? 0) + ($weight * $this->weight_rate);

            case 'value_based':
                $cost = ($orderTotal * $this->value_percentage) / 100;
                if ($this->min_value_fee) {
                    $cost = max($cost, $this->min_value_fee);
                }
                if ($this->max_value_fee) {
                    $cost = min($cost, $this->max_value_fee);
                }
                return $cost;

            case 'tiered':
                // Tiered rates could use additional config
                // For now, use flat_rate as default
                return $this->flat_rate ?? 0;

            default:
                return 0;
        }
    }

    /**
     * Get estimated delivery date range.
     */
    public function getEstimatedDeliveryDates()
    {
        return [
            'min' => now()->addDays($this->min_delivery_days),
            'max' => now()->addDays($this->max_delivery_days),
        ];
    }

    /**
     * Scope to active rates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

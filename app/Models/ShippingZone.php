<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = [
        'name',
        'description',
        'postal_codes',
        'states',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get shipping rates for this zone.
     */
    public function rates()
    {
        return $this->hasMany(ShippingRate::class, 'zone_id');
    }

    /**
     * Get active shipping rates.
     */
    public function activeRates()
    {
        return $this->rates()->where('is_active', true);
    }

    /**
     * Check if postal code matches this zone.
     */
    public function matchesPostalCode(string $postalCode): bool
    {
        if (!$this->postal_codes) {
            return false;
        }

        $codes = json_decode($this->postal_codes, true);
        if (!is_array($codes)) {
            return false;
        }

        foreach ($codes as $code) {
            // Support range: "110001-110050" or prefix: "110*"
            if (strpos($code, '-') !== false) {
                [$start, $end] = explode('-', $code);
                if ($postalCode >= $start && $postalCode <= $end) {
                    return true;
                }
            } elseif (str_ends_with($code, '*')) {
                $prefix = substr($code, 0, -1);
                if (str_starts_with($postalCode, $prefix)) {
                    return true;
                }
            } else {
                if ($postalCode === $code) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Scope to active zones only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

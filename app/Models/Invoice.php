<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'order_id',
        'user_id',
        'invoice_number',
        'type',
        'subtotal',
        'tax_amount',
        'shipping_fee',
        'discount_amount',
        'total_amount',
        'status',
        'invoice_date',
        'due_date',
        'issued_at',
        'sent_at',
        'viewed_at',
        'paid_at',
        'file_path',
        'file_name',
        'notes',
        'terms',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'issued_at' => 'datetime',
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Relationship to Order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relationship to User (customer).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate invoice number automatically.
     * Format: INV-YYYY-XXXXXX
     */
    public static function generateInvoiceNumber(): string
    {
        $year = now()->year;
        $count = self::whereYear('created_at', $year)->count() + 1;
        return sprintf('INV-%d-%06d', $year, $count);
    }

    /**
     * Issue invoice (mark as issued).
     */
    public function issue()
    {
        $this->update([
            'status' => 'issued',
            'issued_at' => now(),
        ]);
    }

    /**
     * Mark invoice as sent to customer.
     */
    public function markSent()
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Mark invoice as viewed by customer.
     */
    public function markViewed()
    {
        if ($this->status === 'sent') {
            $this->update([
                'status' => 'viewed',
                'viewed_at' => now(),
            ]);
        }
    }

    /**
     * Mark invoice as paid.
     */
    public function markPaid()
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    /**
     * Cancel invoice.
     */
    public function cancel()
    {
        $this->update([
            'status' => 'cancelled',
        ]);
    }

    /**
     * Check if invoice is overdue.
     */
    public function isOverdue(): bool
    {
        if (!$this->due_date || $this->status === 'paid' || $this->status === 'cancelled') {
            return false;
        }
        return now()->isAfter($this->due_date);
    }

    /**
     * Get days until due.
     */
    public function daysUntilDue(): ?int
    {
        if (!$this->due_date) {
            return null;
        }
        return now()->diffInDays($this->due_date, false);
    }

    /**
     * Scope to draft invoices.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope to issued/sent invoices.
     */
    public function scopeIssued($query)
    {
        return $query->whereIn('status', ['issued', 'sent', 'viewed']);
    }

    /**
     * Scope to overdue invoices.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->where('due_date', '<', now());
    }
}

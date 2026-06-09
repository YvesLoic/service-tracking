<?php

namespace App\Models;

use App\Enums\WarrantyStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warranty extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_item_id', 'product_id', 'client_id',
        'start_date', 'end_date', 'status',
    ];

    protected $casts = [
        'status' => WarrantyStatus::class,
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function savTickets(): HasMany
    {
        return $this->hasMany(SavTicket::class);
    }

    public function isActive(): bool
    {
        return $this->end_date->isFuture();
    }

    public function getDaysRemainingAttribute(): int
    {
        return max(0, (int) now()->diffInDays($this->end_date, false));
    }
}

<?php

namespace App\Models;

use App\Enums\ProductCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'reference', 'description', 'category',
        'purchase_price', 'selling_price', 'warranty_duration_months',
        'stock_quantity', 'stock_alert_threshold', 'is_active',
    ];

    protected $casts = [
        'category' => ProductCategory::class,
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function getMarginAttribute(): float
    {
        return $this->selling_price - $this->purchase_price;
    }

    public function getMarginPercentAttribute(): float
    {
        if ($this->selling_price == 0) return 0;
        return round(($this->margin / $this->selling_price) * 100, 2);
    }

    public function isLowStock(): bool
    {
        if (is_null($this->stock_quantity) || is_null($this->stock_alert_threshold)) return false;
        return $this->stock_quantity <= $this->stock_alert_threshold;
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }

    public function savTickets(): HasMany
    {
        return $this->hasMany(SavTicket::class);
    }
}

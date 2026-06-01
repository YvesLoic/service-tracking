<?php

namespace App\Models;

use App\Enums\ClientType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'raison_sociale', 'type', 'adresse', 'ville',
        'email', 'telephone', 'contact_name', 'notes',
    ];

    protected $casts = [
        'type' => ClientType::class,
    ];

    public function setTelephoneAttribute(?string $value): void
    {
        $this->attributes['telephone'] = $value ? preg_replace('/[^+\d]/', '', $value) : null;
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Invoice::class);
    }

    public function savTickets(): HasMany
    {
        return $this->hasMany(SavTicket::class);
    }
}

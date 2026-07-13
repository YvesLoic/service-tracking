<?php

namespace App\Models;

use App\Enums\FaultType;
use App\Models\SlaConfig;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'warranty_id', 'client_id', 'product_id', 'assigned_to', 'created_by',
        'ticket_number', 'fault_type', 'description', 'priority', 'status',
        'is_under_warranty', 'labor_hours', 'labor_cost', 'parts_cost', 'total_cost',
        'opened_at', 'assigned_at', 'resolved_at', 'closed_at', 'resolution_notes',
    ];

    protected $casts = [
        'fault_type' => FaultType::class,
        'priority' => TicketPriority::class,
        'status' => TicketStatus::class,
        'is_under_warranty' => 'boolean',
        'labor_hours' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'parts_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'opened_at' => 'datetime',
        'assigned_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function slaConfig()
    {
        return $this->hasOne(SlaConfig::class, 'priority', 'priority');
    }

    public function getResolutionTimeHoursAttribute(): ?float
    {
        if (!$this->resolved_at || !$this->opened_at) return null;
        return round($this->opened_at->diffInHours($this->resolved_at), 1);
    }
}

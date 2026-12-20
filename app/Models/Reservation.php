<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $primaryKey = 'reservation_id';

    protected $fillable = ['user_id', 'service_id', 'reservation_at', 'estimated_pickup_at', 'estimated_kg', 'status', 'notes', 'reference_number'];

    protected function casts(): array
    {
        return ['reservation_at' => 'datetime', 'estimated_pickup_at' => 'datetime', 'estimated_kg' => 'decimal:2'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(LaundryService::class, 'service_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'reservation_id', 'reservation_id');
    }
}

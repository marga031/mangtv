<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaundryService extends Model
{
    protected $fillable = ['name', 'description', 'price_per_kg', 'is_active'];

    protected function casts(): array
    {
        return ['price_per_kg' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'service_id');
    }
}

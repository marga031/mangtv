<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Customer extends Model
{
    protected $table = 'customers';

    protected $primaryKey = 'customer_id';

    protected $fillable = ['full_name', 'phone', 'email', 'address', 'profile_picture_path'];

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->full_name), -1, PREG_SPLIT_NO_EMPTY);

        return Str::upper(collect($parts)->take(2)->map(fn (string $part): string => Str::substr($part, 0, 1))->implode('')) ?: '?';
    }
}

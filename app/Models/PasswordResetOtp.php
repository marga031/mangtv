<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetOtp extends Model
{
    protected $fillable = ['user_id', 'email', 'otp_hash', 'attempts', 'expires_at',        'verified_at', 'reset_expires_at', 'consumed_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime',            'verified_at' => 'datetime',            'reset_expires_at' => 'datetime',            'consumed_at' => 'datetime'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MillPriceOffer extends Model
{
    protected $fillable = [
        'mill_name', 'contact_name', 'phone', 'governorate', 'souk_name',
        'variety', 'quality', 'price', 'unit', 'display_mill_name',
        'status', 'verified_at', 'expires_at',
    ];

    protected $casts = [
        'price' => 'decimal:3',
        'display_mill_name' => 'boolean',
        'verified_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}

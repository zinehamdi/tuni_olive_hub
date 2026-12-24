<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProMembershipRequest extends Model
{
    protected $fillable = ['user_id', 'plan', 'amount_tnd', 'contact_phone', 'bank_reference', 'receipt_path', 'status', 'activated_at', 'expires_at'];

    protected $casts = ['activated_at' => 'datetime', 'expires_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

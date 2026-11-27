<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['reference_code', 'category', 'party_label', 'description', 'amount_tk', 'method', 'payment_date', 'recorded_by_user_id'];

    protected $casts = ['amount_tk' => 'decimal:2'];
}

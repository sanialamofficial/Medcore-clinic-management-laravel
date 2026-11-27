<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = ['code', 'name', 'generic_name', 'unit', 'status', 'added_by_user_id'];
}

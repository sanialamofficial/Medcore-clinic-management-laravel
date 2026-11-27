<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicHoliday extends Model
{
    protected $fillable = ['holiday_date', 'title', 'target_scope'];
}

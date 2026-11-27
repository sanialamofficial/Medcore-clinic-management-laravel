<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    protected $fillable = [
        'staff_type', 'applicant_id', 'applicant_name', 'applicant_role',
        'leave_date', 'reason', 'approver_role', 'status', 'decided_by_user_id',
    ];
}

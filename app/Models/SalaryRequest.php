<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryRequest extends Model
{
    protected $fillable = [
        'payroll_month', 'staff_type', 'target_id', 'employee_name', 'role_label',
        'base_salary_tk', 'deduction_tk', 'deduction_reason', 'net_salary_tk',
        'status', 'paid_method', 'paid_at', 'requested_by_user_id', 'approved_by_user_id',
    ];

    protected $casts = [
        'base_salary_tk' => 'decimal:2',
        'deduction_tk' => 'decimal:2',
        'net_salary_tk' => 'decimal:2',
    ];
}

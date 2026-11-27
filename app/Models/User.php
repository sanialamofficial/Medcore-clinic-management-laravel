<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'code', 'role', 'name', 'age', 'gender', 'education', 'experience_years',
        'department_id', 'phone', 'email', 'password', 'consultation_fee_tk', 'consultation_fee_share_percent',
        'test_commission_percent', 'monthly_salary_tk', 'nid_number',
        'home_address', 'emergency_contact', 'blood_group', 'approval_status', 'leave_dates',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'consultation_fee_tk' => 'decimal:2',
        'consultation_fee_share_percent' => 'decimal:2',
        'test_commission_percent' => 'decimal:2',
        'monthly_salary_tk' => 'decimal:2',
        'leave_dates' => 'array',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function scopeActive($query)
    {
        return $query->where('approval_status', 'active');
    }

    public function toSafeArray(string $viewerRole): array
    {
        $data = $this->toArray();
        if (!in_array($viewerRole, ['administrator', 'supervisor'], true)) {
            unset($data['nid_number'], $data['home_address'], $data['emergency_contact']);
        }
        return $data;
    }
}

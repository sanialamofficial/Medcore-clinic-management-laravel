<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NonSystemUser extends Model
{
    public const ALLOWED_ROLES = ['Nurse', 'Staff', 'Security Guard', 'Helper'];

    protected $fillable = [
        'code', 'role', 'name', 'age', 'gender', 'education', 'phone',
        'monthly_salary_tk', 'nid_number', 'home_address', 'emergency_contact',
        'blood_group', 'approval_status', 'created_by_user_id',
    ];

    protected $casts = ['monthly_salary_tk' => 'decimal:2'];

    public function toSafeArray(string $viewerRole): array
    {
        $data = $this->toArray();
        if (!in_array($viewerRole, ['administrator', 'supervisor'], true)) {
            unset($data['nid_number'], $data['home_address'], $data['emergency_contact']);
        }
        return $data;
    }
}

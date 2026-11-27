<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'code', 'token_number', 'patient_id', 'doctor_id', 'department_id',
        'appointment_date', 'time_slot', 'visit_type', 'probable_cause',
        'fee_tk', 'deduction_tk', 'paid_amount_tk', 'payment_status', 'status',
    ];

    protected $casts = [
        'fee_tk' => 'decimal:2',
        'deduction_tk' => 'decimal:2',
        'paid_amount_tk' => 'decimal:2',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}

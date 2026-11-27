<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabTestOrder extends Model
{
    protected $fillable = [
        'code', 'patient_id', 'doctor_id', 'lab_test_catalog_id', 'template_key',
        'test_name', 'price_tk', 'deduction_tk', 'paid_amount_tk', 'payment_status',
        'lab_status', 'report_uploaded', 'report_values', 'delivery_status', 'order_date',
    ];

    protected $casts = [
        'price_tk' => 'decimal:2',
        'deduction_tk' => 'decimal:2',
        'paid_amount_tk' => 'decimal:2',
        'report_uploaded' => 'boolean',
        'report_values' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }
}

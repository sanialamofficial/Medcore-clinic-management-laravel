<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = ['code', 'name', 'age', 'gender', 'phone', 'address'];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function testOrders()
    {
        return $this->hasMany(LabTestOrder::class);
    }
}

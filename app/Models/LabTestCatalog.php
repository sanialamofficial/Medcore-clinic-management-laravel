<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabTestCatalog extends Model
{
    protected $table = 'lab_test_catalog';

    protected $fillable = ['template_key', 'category', 'name', 'price_tk', 'fields_schema', 'is_active'];

    protected $casts = [
        'price_tk' => 'decimal:2',
        'fields_schema' => 'array',
        'is_active' => 'boolean',
    ];
}

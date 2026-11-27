<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicNotification extends Model
{
    protected $fillable = ['title', 'message', 'target_roles', 'is_read'];

    protected $casts = [
        'target_roles' => 'array',
        'is_read' => 'boolean',
    ];

    public static function notifyRoles(string $title, string $message, array $roles): self
    {
        return self::create([
            'title' => $title,
            'message' => $message,
            'target_roles' => $roles,
            'is_read' => false,
        ]);
    }
}

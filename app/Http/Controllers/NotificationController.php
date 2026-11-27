<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ClinicNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $role = $request->user()->role;
        $items = ClinicNotification::whereJsonContains('target_roles', $role)->latest()->limit(50)->get();
        return response()->json(['notifications' => $items]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $role = $request->user()->role;
        ClinicNotification::whereJsonContains('target_roles', $role)->update(['is_read' => true]);
        return response()->json(['message' => 'Marked all read.']);
    }
}

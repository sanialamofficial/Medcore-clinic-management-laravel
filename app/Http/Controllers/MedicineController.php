<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\Medicine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['medicines' => Medicine::latest()->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'generic_name' => ['required', 'string', 'max:120'],
            'unit' => ['required', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $isDoc = $user->role === 'doctor';
        $med = Medicine::create([
            ...$data,
            'code' => sprintf('MED-%04d', Medicine::count() + 1),
            'status' => $isDoc ? 'pending_approval' : 'active',
            'added_by_user_id' => $user->id,
        ]);

        if ($isDoc) {
            ClinicNotification::notifyRoles('New Medicine Pending Approval', "{$user->name} proposed {$med->name}.", ['administrator']);
        } else {
            ClinicNotification::notifyRoles('New Medicine Added', "{$med->name} ({$med->generic_name}) is now live.", ['doctor']);
        }
        AuditLog::record($user, 'medicine.created', "Added {$med->name} ({$med->status}).");

        return response()->json(['medicine' => $med], 201);
    }

    public function approve(Request $request, Medicine $medicine): JsonResponse
    {
        $medicine->update(['status' => 'active']);
        ClinicNotification::notifyRoles('Medicine Approved & Live', "{$medicine->name} is now live in the catalog.", ['doctor']);
        AuditLog::record($request->user(), 'medicine.approved', "Approved {$medicine->name}.");
        return response()->json(['medicine' => $medicine]);
    }

    public function destroy(Medicine $medicine): JsonResponse
    {
        $medicine->delete();
        return response()->json(['message' => 'Medicine deleted.']);
    }
}

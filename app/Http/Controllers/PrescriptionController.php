<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $list = Prescription::with(['patient', 'doctor'])
            ->when($user->role === 'doctor', fn ($q) => $q->where('doctor_id', $user->id))
            ->latest()
            ->get();

        return response()->json(['prescriptions' => $list]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'advice' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine' => ['required', 'string'],
            'items.*.dose' => ['required', 'string'],
            'items.*.meal' => ['required', 'string'],
            'items.*.stomach' => ['required', 'string'],
            'items.*.duration' => ['required', 'string'],
        ]);

        $doctor = $request->user();
        $hasVisited = Appointment::where('doctor_id', $doctor->id)
            ->where('patient_id', $data['patient_id'])
            ->where('status', 'visited')
            ->exists();

        if (!$hasVisited) {
            return response()->json(['message' => 'Mark the patient as Visited first before prescribing.'], 422);
        }

        $rx = Prescription::create([
            'code' => sprintf('RX-%05d', Prescription::count() + 1),
            'patient_id' => $data['patient_id'],
            'doctor_id' => $doctor->id,
            'prescription_date' => now()->toDateString(),
            'advice' => $data['advice'] ?? '',
            'items' => $data['items'],
        ])->load(['patient', 'doctor']);

        ClinicNotification::notifyRoles("New Prescription by {$doctor->name}", "Issued {$rx->code} for {$rx->patient->name}.", ['accountant']);
        AuditLog::record($doctor, 'prescription.created', "Issued {$rx->code}.");

        return response()->json(['prescription' => $rx], 201);
    }
}

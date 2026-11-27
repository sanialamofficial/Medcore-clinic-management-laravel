<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $patients = Patient::when($q !== '', function ($query) use ($q) {
            $query->where('name', 'LIKE', "%{$q}%")
                ->orWhere('code', 'LIKE', "%{$q}%")
                ->orWhere('phone', 'LIKE', "%{$q}%");
        })->latest()->get();

        return response()->json(['patients' => $patients]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'age' => ['required', 'integer', 'min:1', 'max:120'],
            'gender' => ['required', 'in:Male,Female,Other'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
        ]);

        $seq = Patient::count() + 1;
        $data['code'] = sprintf('PAT-%s-%05d', now()->format('Y'), $seq);
        $patient = Patient::create($data);

        AuditLog::record($request->user(), 'patient.created', "Created customer ID {$patient->code} ({$patient->name}).");
        return response()->json(['patient' => $patient], 201);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Appointment::with(['patient', 'doctor', 'department'])->latest();

        if ($user->role === 'doctor') {
            $query->where('doctor_id', $user->id)->where('payment_status', 'paid');
        } elseif ($request->boolean('paid_only')) {
            $query->where('payment_status', 'paid');
        }

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'LIKE', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'LIKE', "%{$q}%")->orWhere('code', 'LIKE', "%{$q}%"));
            });
        }

        return response()->json(['appointments' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:users,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'appointment_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:30'],
            'visit_type' => ['required', 'in:normal_visit,report_showing'],
            'probable_cause' => ['required', 'string', 'max:255'],
        ]);

        $doctor = User::where('id', $data['doctor_id'])->where('role', 'doctor')->firstOrFail();
        if (in_array($data['appointment_date'], $doctor->leave_dates ?? [], true)) {
            return response()->json(['message' => "{$doctor->name} is On Leave on {$data['appointment_date']}."], 422);
        }

        // Stackable first-booked-first-served serial token for the same doctor + date + slot
        $token = Appointment::where('doctor_id', $doctor->id)
            ->where('appointment_date', $data['appointment_date'])
            ->where('time_slot', $data['time_slot'])
            ->count() + 1;

        $feeTk = $data['visit_type'] === 'report_showing' ? 0 : (float) $doctor->consultation_fee_tk;
        $code = sprintf('APT-%04d', Appointment::count() + 1);

        $apt = Appointment::create([
            ...$data,
            'code' => $code,
            'token_number' => $token,
            'fee_tk' => $feeTk,
            'deduction_tk' => 0,
            'paid_amount_tk' => 0,
            'payment_status' => 'unpaid',
            'status' => 'pending_payment',
        ])->load(['patient', 'doctor', 'department']);

        ClinicNotification::notifyRoles(
            'New Booking Pending Billing',
            "{$apt->patient->name} booked {$doctor->name} (Token #{$token}, Tk {$feeTk}).",
            ['accountant']
        );
        AuditLog::record($request->user(), 'appointment.booked', "Booked {$code} (Token #{$token}).");

        return response()->json(['appointment' => $apt], 201);
    }

    public function markPaid(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate([
            'deduction_tk' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:Cash,Card,Mobile Banking,Bank'],
        ]);

        DB::transaction(function () use ($request, $appointment, $data) {
            $ded = (float) ($data['deduction_tk'] ?? 0);
            $net = $appointment->visit_type === 'report_showing' ? 0 : max(0, (float) $appointment->fee_tk - $ded);

            $appointment->update([
                'deduction_tk' => $ded,
                'paid_amount_tk' => $net,
                'payment_status' => 'paid',
                'status' => 'booked',
            ]);

            if ($net > 0) {
                Payment::create([
                    'reference_code' => sprintf('PAY-%05d', Payment::count() + 1),
                    'category' => 'consulting_fee',
                    'party_label' => "{$appointment->patient->name} ({$appointment->patient->code})",
                    'description' => "Consultation — {$appointment->doctor->name} ({$appointment->code})",
                    'amount_tk' => $net,
                    'method' => $data['method'],
                    'payment_date' => now()->toDateString(),
                    'recorded_by_user_id' => $request->user()->id,
                ]);
            }

            ClinicNotification::notifyRoles('New Paid Appointment', "New appointment by {$appointment->patient->name} (Token #{$appointment->token_number}).", ['doctor']);
            ClinicNotification::notifyRoles('Appointment Approved', "{$appointment->code} ({$appointment->patient->name}) is PAID.", ['receptionist']);
            AuditLog::record($request->user(), 'appointment.paid', "Marked {$appointment->code} PAID (Tk {$net}).");
        });

        return response()->json(['appointment' => $appointment->fresh(['patient', 'doctor'])]);
    }

    public function markVisited(Request $request, Appointment $appointment): JsonResponse
    {
        if ($appointment->doctor_id !== $request->user()->id) {
            return response()->json(['message' => '403 Forbidden: not your appointment.'], 403);
        }
        $appointment->update(['status' => 'visited']);
        AuditLog::record($request->user(), 'appointment.visited', "Doctor marked {$appointment->code} as Visited.");
        return response()->json(['appointment' => $appointment]);
    }
}

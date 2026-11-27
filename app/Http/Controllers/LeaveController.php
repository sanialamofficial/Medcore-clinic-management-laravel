<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ClinicNotification;
use App\Models\LeaveApplication;
use App\Models\NonSystemUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = trim((string) $request->query('date', ''));

        $query = LeaveApplication::latest();
        if (!in_array($user->role, ['administrator', 'hr'], true)) {
            if ($user->role === 'supervisor') {
                $query->where(fn ($q) => $q->where('applicant_id', $user->id)->orWhere('staff_type', 'non_system'));
            } else {
                $query->where('applicant_id', $user->id)->where('staff_type', 'system');
            }
        }
        if ($date !== '') {
            $query->whereDate('leave_date', $date);
        }

        return response()->json(['leaves' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'leave_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'in:leave,available'],
            'non_system_user_id' => ['nullable', 'exists:non_system_users,id'],
        ]);

        // Doctors auto-approve leave/availability and notify Receptionist
        if ($user->role === 'doctor') {
            $dates = $user->leave_dates ?? [];
            $mode = $data['mode'] ?? 'leave';
            if ($mode === 'leave') {
                $dates = array_values(array_unique([...$dates, $data['leave_date']]));
                LeaveApplication::create([
                    'staff_type' => 'system',
                    'applicant_id' => $user->id,
                    'applicant_name' => $user->name,
                    'applicant_role' => 'doctor',
                    'leave_date' => $data['leave_date'],
                    'reason' => 'Doctor marked On Leave (Auto-approved)',
                    'approver_role' => 'auto',
                    'status' => 'approved',
                ]);
                ClinicNotification::notifyRoles('Doctor On Leave', "{$user->name} marked {$data['leave_date']} as On Leave.", ['receptionist', 'administrator']);
            } else {
                $dates = array_values(array_filter($dates, fn ($d) => $d !== $data['leave_date']));
                ClinicNotification::notifyRoles('Doctor Available', "{$user->name} marked {$data['leave_date']} as Available.", ['receptionist']);
            }
            $user->update(['leave_dates' => $dates]);
            return response()->json(['leave_dates' => $dates]);
        }

        // Supervisor submitting for Non-System Staff -> HR approves
        if ($user->role === 'supervisor' && !empty($data['non_system_user_id'])) {
            $ns = NonSystemUser::findOrFail($data['non_system_user_id']);
            $lv = LeaveApplication::create([
                'staff_type' => 'non_system',
                'applicant_id' => $ns->id,
                'applicant_name' => "{$ns->name} ({$ns->role})",
                'applicant_role' => 'non_system',
                'leave_date' => $data['leave_date'],
                'reason' => ($data['reason'] ?? 'Leave') . ' (via Supervisor)',
                'approver_role' => 'hr',
                'status' => 'pending',
            ]);
            ClinicNotification::notifyRoles('Non-System Staff Leave', "Supervisor submitted leave for {$ns->name} on {$data['leave_date']}.", ['hr']);
            return response()->json(['leave' => $lv], 201);
        }

        // Standard staff leave -> HR approves; HR leave -> Super Admin approves
        $approver = $user->role === 'hr' ? 'administrator' : 'hr';
        $lv = LeaveApplication::create([
            'staff_type' => 'system',
            'applicant_id' => $user->id,
            'applicant_name' => $user->name,
            'applicant_role' => $user->role,
            'leave_date' => $data['leave_date'],
            'reason' => $data['reason'] ?? 'Personal leave',
            'approver_role' => $approver,
            'status' => 'pending',
        ]);
        ClinicNotification::notifyRoles('Leave Application Submitted', "{$user->name} applied for leave on {$data['leave_date']}.", [$approver]);
        return response()->json(['leave' => $lv], 201);
    }

    public function decide(Request $request, LeaveApplication $leave): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        if ($leave->approver_role !== $request->user()->role) {
            return response()->json(['message' => '403 Forbidden: wrong approver role.'], 403);
        }
        $leave->update(['status' => $data['status'], 'decided_by_user_id' => $request->user()->id]);
        $target = $leave->applicant_role === 'non_system' ? 'supervisor' : $leave->applicant_role;
        ClinicNotification::notifyRoles("Leave {$data['status']}", "Leave for {$leave->applicant_name} ({$leave->leave_date}) was {$data['status']}.", [$target]);
        return response()->json(['leave' => $leave]);
    }
}

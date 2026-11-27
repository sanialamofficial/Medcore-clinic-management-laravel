<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\NonSystemUser;
use App\Models\Payment;
use App\Models\SalaryRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'salary_requests' => SalaryRequest::latest()->get(),
            'system_users' => User::active()->where('role', '!=', 'administrator')->get()->map(function (User $u) {
                $base = $u->role === 'doctor'
                    ? DoctorEarningsController::calculate($u, 'month')['total_earnings_tk']
                    : (float) $u->monthly_salary_tk;
                return ['id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'role' => $u->role, 'base_salary_tk' => $base];
            }),
            'non_system_users' => NonSystemUser::where('approval_status', 'active')->get(['id', 'code', 'name', 'role', 'monthly_salary_tk']),
        ]);
    }

    public function requestGrant(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payroll_month' => ['required', 'string', 'max:7'],
            'staff_type' => ['required', 'in:system,non_system'],
            'target_id' => ['required', 'integer'],
            'deduction_tk' => ['nullable', 'numeric', 'min:0'],
            'deduction_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $ded = (float) ($data['deduction_tk'] ?? 0);
        if ($ded > 0 && empty($data['deduction_reason'])) {
            return response()->json(['message' => 'A deduction reason is required when deduction > 0 Tk.'], 422);
        }

        if ($data['staff_type'] === 'system') {
            $u = User::findOrFail($data['target_id']);
            $base = $u->role === 'doctor' ? DoctorEarningsController::calculate($u, 'month')['total_earnings_tk'] : (float) $u->monthly_salary_tk;
            $name = $u->name;
            $roleLabel = ucfirst(str_replace('_', ' ', $u->role));
        } else {
            $ns = NonSystemUser::findOrFail($data['target_id']);
            $base = (float) $ns->monthly_salary_tk;
            $name = $ns->name;
            $roleLabel = "{$ns->role} (Non-System)";
        }

        $net = max(0, $base - $ded);
        $sr = SalaryRequest::create([
            'payroll_month' => $data['payroll_month'],
            'staff_type' => $data['staff_type'],
            'target_id' => $data['target_id'],
            'employee_name' => $name,
            'role_label' => $roleLabel,
            'base_salary_tk' => $base,
            'deduction_tk' => $ded,
            'deduction_reason' => $data['deduction_reason'] ?? null,
            'net_salary_tk' => $net,
            'status' => 'pending_admin',
            'requested_by_user_id' => $request->user()->id,
        ]);

        ClinicNotification::notifyRoles('Monthly Salary Approval Request', "HR requested Tk {$net} for {$name}.", ['administrator']);
        AuditLog::record($request->user(), 'salary.requested', "Requested Tk {$net} for {$name} (Deduction Tk {$ded}).");

        return response()->json(['salary_request' => $sr], 201);
    }

    public function decide(Request $request, SalaryRequest $salaryRequest): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $salaryRequest->update([
            'status' => $data['status'],
            'approved_by_user_id' => $request->user()->id,
        ]);

        ClinicNotification::notifyRoles("Salary {$data['status']}", "Super Admin {$data['status']} {$salaryRequest->employee_name}'s salary.", ['accountant', 'hr']);
        AuditLog::record($request->user(), "salary.{$data['status']}", "Decided {$salaryRequest->employee_name} salary.");

        return response()->json(['salary_request' => $salaryRequest]);
    }

    public function pay(Request $request, SalaryRequest $salaryRequest): JsonResponse
    {
        if ($salaryRequest->status !== 'approved') {
            return response()->json(['message' => 'Super Admin approval is required before salary release.'], 422);
        }
        $data = $request->validate(['paid_method' => ['required', 'in:Cash,Bank']]);

        DB::transaction(function () use ($request, $salaryRequest, $data) {
            $salaryRequest->update([
                'status' => 'paid',
                'paid_method' => $data['paid_method'],
                'paid_at' => now(),
            ]);

            Payment::create([
                'reference_code' => sprintf('PAY-%05d', Payment::count() + 1),
                'category' => 'salary',
                'party_label' => "{$salaryRequest->employee_name} ({$salaryRequest->role_label})",
                'description' => "Monthly Salary ({$salaryRequest->payroll_month}) via {$data['paid_method']}",
                'amount_tk' => $salaryRequest->net_salary_tk,
                'method' => $data['paid_method'],
                'payment_date' => now()->toDateString(),
                'recorded_by_user_id' => $request->user()->id,
            ]);

            ClinicNotification::notifyRoles('Salary Released', "Accountant paid Tk {$salaryRequest->net_salary_tk} to {$salaryRequest->employee_name} via {$data['paid_method']}.", ['administrator', 'hr']);
            AuditLog::record($request->user(), 'salary.paid', "Released Tk {$salaryRequest->net_salary_tk} to {$salaryRequest->employee_name}.");
        });

        return response()->json(['salary_request' => $salaryRequest->fresh()]);
    }
}

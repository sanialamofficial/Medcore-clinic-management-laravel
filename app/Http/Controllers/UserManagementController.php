<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\NonSystemUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $role = $request->user()->role;
        $sys = User::with('department')->latest()->get()->map(fn (User $u) => $u->toSafeArray($role));
        $nonSys = NonSystemUser::latest()->get()->map(fn (NonSystemUser $n) => $n->toSafeArray($role));

        return response()->json(['system_users' => $sys, 'non_system_users' => $nonSys]);
    }

    public function storeSystemUser(Request $request): JsonResponse
    {
        $actor = $request->user();
        $allowedRoles = $actor->role === 'administrator'
            ? ['hr', 'doctor', 'accountant', 'lab_staff', 'receptionist', 'supervisor']
            : ['doctor', 'accountant', 'lab_staff', 'receptionist', 'supervisor'];

        $data = $request->validate([
            'role' => ['required', Rule::in($allowedRoles)],
            'name' => ['required', 'string', 'max:120'],
            'age' => ['required', 'integer', 'min:18', 'max:80'],
            'gender' => ['required', 'in:Male,Female,Other'],
            'education' => ['required', 'string', 'max:150'],
            'experience_years' => ['nullable', 'integer', 'min:0'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'consultation_fee_tk' => ['nullable', 'numeric', 'min:0'],
            'consultation_fee_share_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'monthly_salary_tk' => ['nullable', 'numeric', 'min:0'],
            'nid_number' => ['required', 'string', 'max:50'],
            'home_address' => ['required', 'string', 'max:255'],
            'emergency_contact' => ['required', 'string', 'max:120'],
            'blood_group' => ['required', 'string', 'max:10'],
        ]);

        $user = User::create([
            ...$data,
            'code' => sprintf('%s-%04d', strtoupper(substr($data['role'], 0, 3)), User::count() + 1),
            'password' => Hash::make($data['password']),
            'approval_status' => $actor->role === 'administrator' ? 'active' : 'pending_approval',
        ]);

        if ($actor->role === 'hr') {
            ClinicNotification::notifyRoles('System User Pending Approval', "HR created {$user->name} ({$user->role}).", ['administrator']);
        }
        AuditLog::record($actor, 'user.created', "Created {$user->role} {$user->name}.");

        return response()->json(['user' => $user->toSafeArray($actor->role)], 201);
    }

    public function approveSystemUser(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);
        if ($data['decision'] === 'approved') {
            $user->update(['approval_status' => 'active']);
            ClinicNotification::notifyRoles('System User Approved', "Super Admin approved {$user->name}.", ['hr']);
            return response()->json(['user' => $user->toSafeArray('administrator')]);
        }
        $user->delete();
        ClinicNotification::notifyRoles('System User Rejected', "Super Admin rejected {$user->name}.", ['hr']);
        return response()->json(['message' => 'User rejected and removed.']);
    }

    public function destroySystemUser(Request $request, User $user): JsonResponse
    {
        if ($user->role === 'administrator') {
            return response()->json(['message' => 'Cannot delete Super Admin.'], 422);
        }
        $name = $user->name;
        $user->delete();
        if ($request->user()->role === 'hr') {
            ClinicNotification::notifyRoles('User Deleted by HR', "HR deleted system user {$name}.", ['administrator']);
        }
        AuditLog::record($request->user(), 'user.deleted', "Deleted system user {$name}.");
        return response()->json(['message' => 'Deleted.']);
    }

    public function storeNonSystemUser(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(NonSystemUser::ALLOWED_ROLES)],
            'name' => ['required', 'string', 'max:120'],
            'age' => ['required', 'integer', 'min:18', 'max:75'],
            'gender' => ['required', 'in:Male,Female,Other'],
            'education' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'monthly_salary_tk' => ['required', 'numeric', 'min:0'],
            'nid_number' => ['required', 'string', 'max:50'],
            'home_address' => ['required', 'string', 'max:255'],
            'emergency_contact' => ['required', 'string', 'max:120'],
            'blood_group' => ['required', 'string', 'max:10'],
        ]);

        $ns = NonSystemUser::create([
            ...$data,
            'code' => sprintf('NSU-%04d', NonSystemUser::count() + 1),
            'approval_status' => 'pending_hr_approval',
            'created_by_user_id' => $request->user()->id,
        ]);

        ClinicNotification::notifyRoles('Non-System User Pending HR Approval', "Supervisor created {$ns->role} {$ns->name} (Tk {$ns->monthly_salary_tk}/mo).", ['hr']);
        AuditLog::record($request->user(), 'nonsys.created', "Supervisor created {$ns->name} ({$ns->role}).");

        return response()->json(['non_system_user' => $ns->toSafeArray($request->user()->role)], 201);
    }

    public function approveNonSystemUser(Request $request, NonSystemUser $nonSystemUser): JsonResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected']]);
        if ($data['decision'] === 'approved') {
            $nonSystemUser->update(['approval_status' => 'active']);
            ClinicNotification::notifyRoles('Non-System User Approved', "HR approved {$nonSystemUser->name} ({$nonSystemUser->role}).", ['supervisor']);
            return response()->json(['non_system_user' => $nonSystemUser]);
        }
        $nonSystemUser->delete();
        ClinicNotification::notifyRoles('Non-System User Rejected', "HR rejected {$nonSystemUser->name}.", ['supervisor']);
        return response()->json(['message' => 'Rejected.']);
    }

    public function updateSalary(Request $request): JsonResponse
    {
        $data = $request->validate([
            'staff_type' => ['required', 'in:system,non_system'],
            'id' => ['required', 'integer'],
            'monthly_salary_tk' => ['required', 'numeric', 'min:0'],
        ]);

        if ($data['staff_type'] === 'system') {
            $u = User::findOrFail($data['id']);
            if ($u->role === 'doctor') {
                return response()->json(['message' => 'Doctor salary auto-calculates from 80% fee + test commission.'], 422);
            }
            $u->update(['monthly_salary_tk' => $data['monthly_salary_tk']]);
        } else {
            NonSystemUser::where('id', $data['id'])->update(['monthly_salary_tk' => $data['monthly_salary_tk']]);
        }
        return response()->json(['message' => 'Salary updated.']);
    }
}

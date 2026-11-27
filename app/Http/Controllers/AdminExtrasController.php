<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClinicHoliday;
use App\Models\ClinicSetting;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminExtrasController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json([
            'departments' => Department::orderBy('name')->get(),
            'holidays' => ClinicHoliday::orderBy('holiday_date')->get(),
            'audit_logs' => AuditLog::latest()->limit(100)->get(),
            'settings' => ClinicSetting::pluck('value', 'key'),
        ]);
    }

    public function storeDepartment(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20', 'unique:departments,code'], 'name' => ['required', 'string', 'max:120']]);
        return response()->json(['department' => Department::create($data)], 201);
    }

    public function destroyDepartment(Department $department): JsonResponse
    {
        $department->delete();
        return response()->json(['message' => 'Department deleted.']);
    }

    public function storeHoliday(Request $request): JsonResponse
    {
        $data = $request->validate(['holiday_date' => ['required', 'date'], 'title' => ['required', 'string', 'max:120'], 'target_scope' => ['nullable', 'string']]);
        return response()->json(['holiday' => ClinicHoliday::create($data)], 201);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        foreach ($request->only(['clinic_name', 'tagline', 'clinic_phone', 'clinic_email', 'clinic_address']) as $k => $v) {
            ClinicSetting::updateOrCreate(['key' => $k], ['value' => (string) $v]);
        }
        return response()->json(['settings' => ClinicSetting::pluck('value', 'key')]);
    }
}

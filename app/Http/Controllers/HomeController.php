<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ClinicSetting;
use App\Models\LabTestCatalog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('app');
    }

    public function publicSummary(): JsonResponse
    {
        return response()->json([
            'settings' => ClinicSetting::pluck('value', 'key'),
            'doctors' => User::active()
                ->where('role', 'doctor')
                ->with('department')
                ->get(['id', 'code', 'name', 'education', 'experience_years', 'department_id', 'consultation_fee_tk', 'leave_dates']),
            'lab_catalog' => LabTestCatalog::where('is_active', true)->orderBy('category')->get(),
        ]);
    }
}

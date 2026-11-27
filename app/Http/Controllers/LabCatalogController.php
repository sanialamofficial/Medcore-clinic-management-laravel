<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LabTestCatalog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LabCatalogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'tests' => LabTestCatalog::orderBy('category')->get(),
            'doctors' => User::active()->where('role', 'doctor')->get(['id', 'code', 'name', 'consultation_fee_tk', 'test_commission_percent']),
        ]);
    }

    public function updatePrice(Request $request, LabTestCatalog $test): JsonResponse
    {
        $data = $request->validate(['price_tk' => ['required', 'numeric', 'min:0']]);
        $test->update(['price_tk' => $data['price_tk']]);
        return response()->json(['test' => $test]);
    }

    public function updateDoctorCommission(Request $request, User $doctor): JsonResponse
    {
        $data = $request->validate(['test_commission_percent' => ['required', 'numeric', 'min:0', 'max:50']]);
        $doctor->update(['test_commission_percent' => $data['test_commission_percent']]);
        return response()->json(['doctor' => $doctor]);
    }
}

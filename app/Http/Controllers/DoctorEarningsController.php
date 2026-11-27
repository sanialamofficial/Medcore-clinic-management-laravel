<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LabTestOrder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorEarningsController extends Controller
{
    public static function calculate(User $doctor, string $period = 'month'): array
    {
        $since = match ($period) {
            'day' => now()->toDateString(),
            'week' => now()->subDays(7)->toDateString(),
            default => now()->startOfMonth()->toDateString(),
        };

        $visited = Appointment::where('doctor_id', $doctor->id)
            ->where('status', 'visited')
            ->whereDate('appointment_date', '>=', $since)
            ->get();

        $feeShare = (float) $visited
            ->where('visit_type', 'normal_visit')
            ->where('payment_status', 'paid')
            ->sum('paid_amount_tk') * (((float) ($doctor->consultation_fee_share_percent ?? 80)) / 100.0);

        $paidTests = LabTestOrder::where('doctor_id', $doctor->id)
            ->where('payment_status', 'paid')
            ->whereDate('order_date', '>=', $since)
            ->get();

        $commPct = ((float) $doctor->test_commission_percent) / 100.0;
        $testCommission = (float) $paidTests->sum('paid_amount_tk') * $commPct;

        return [
            'period' => $period,
            'consultations' => $visited->count(),
            'clinic_days_attended' => $visited->pluck('appointment_date')->unique()->count(),
            'fee_share_percent' => (float) ($doctor->consultation_fee_share_percent ?? 80),
            'fee_share_tk' => round($feeShare, 2),
            'test_count' => $paidTests->count(),
            'test_commission_percent' => (float) $doctor->test_commission_percent,
            'test_commission_tk' => round($testCommission, 2),
            'total_earnings_tk' => round($feeShare + $testCommission, 2),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $period = (string) $request->query('period', 'month');
        return response()->json(self::calculate($request->user(), $period));
    }
}

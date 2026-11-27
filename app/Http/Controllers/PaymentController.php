<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $category = (string) $request->query('category', 'all');
        $period = (string) $request->query('period', 'all');
        $q = trim((string) $request->query('q', ''));
        $date = trim((string) $request->query('date', ''));

        $query = Payment::latest();
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        if ($period === 'day') {
            $query->whereDate('payment_date', now()->toDateString());
        } elseif ($period === 'week') {
            $query->whereDate('payment_date', '>=', now()->subDays(7)->toDateString());
        } elseif ($period === 'month') {
            $query->whereYear('payment_date', now()->year)->whereMonth('payment_date', now()->month);
        }
        if ($date !== '') {
            $query->whereDate('payment_date', $date);
        }
        if ($q !== '') {
            $query->where(fn ($sub) => $sub->where('party_label', 'LIKE', "%{$q}%")->orWhere('reference_code', 'LIKE', "%{$q}%")->orWhere('description', 'LIKE', "%{$q}%"));
        }

        $items = $query->get();
        return response()->json([
            'payments' => $items,
            'total_count' => $items->count(),
            'total_tk' => (float) $items->sum('amount_tk'),
        ]);
    }
}

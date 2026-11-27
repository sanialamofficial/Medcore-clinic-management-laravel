<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\ClinicNotification;
use App\Models\LabTestCatalog;
use App\Models\LabTestOrder;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = LabTestOrder::with(['patient', 'doctor'])->latest();

        if ($user->role === 'lab_staff') {
            $query->where('payment_status', 'paid');
        } elseif ($user->role === 'administrator') {
            $query->where('payment_status', 'paid');
        }

        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('test_name', 'LIKE', "%{$q}%")
                    ->orWhere('code', 'LIKE', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'LIKE', "%{$q}%")->orWhere('code', 'LIKE', "%{$q}%")->orWhere('phone', 'LIKE', "%{$q}%")->orWhere('address', 'LIKE', "%{$q}%"));
            });
        }

        return response()->json(['orders' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'template_keys' => ['required', 'array', 'min:1'],
            'template_keys.*' => ['required', 'string', 'exists:lab_test_catalog,template_key'],
        ]);

        $doctor = $request->user();
        $hasVisited = Appointment::where('doctor_id', $doctor->id)
            ->where('patient_id', $data['patient_id'])
            ->where('status', 'visited')
            ->exists();

        if (!$hasVisited) {
            return response()->json(['message' => 'Mark the patient as Visited first before prescribing tests.'], 422);
        }

        $created = [];
        foreach ($data['template_keys'] as $key) {
            $cat = LabTestCatalog::where('template_key', $key)->firstOrFail();
            $created[] = LabTestOrder::create([
                'code' => sprintf('TST-%05d', LabTestOrder::count() + 1),
                'patient_id' => $data['patient_id'],
                'doctor_id' => $doctor->id,
                'lab_test_catalog_id' => $cat->id,
                'template_key' => $cat->template_key,
                'test_name' => $cat->name,
                'price_tk' => $cat->price_tk,
                'deduction_tk' => 0,
                'paid_amount_tk' => 0,
                'payment_status' => 'unpaid',
                'lab_status' => 'pending',
                'report_uploaded' => false,
                'delivery_status' => 'pending',
                'order_date' => now()->toDateString(),
            ])->load('patient');
        }

        ClinicNotification::notifyRoles("New Test Prescription by {$doctor->name}", count($created) . ' test(s) prescribed.', ['accountant']);
        AuditLog::record($doctor, 'lab_order.created', 'Prescribed ' . count($created) . ' diagnostic test(s).');

        return response()->json(['orders' => $created], 201);
    }

    public function markPaid(Request $request, LabTestOrder $order): JsonResponse
    {
        $data = $request->validate([
            'deduction_tk' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:Cash,Card,Mobile Banking,Bank'],
        ]);

        DB::transaction(function () use ($request, $order, $data) {
            $ded = (float) ($data['deduction_tk'] ?? 0);
            $net = max(0, (float) $order->price_tk - $ded);

            $order->update([
                'deduction_tk' => $ded,
                'paid_amount_tk' => $net,
                'payment_status' => 'paid',
            ]);

            Payment::create([
                'reference_code' => sprintf('PAY-%05d', Payment::count() + 1),
                'category' => 'test_payment',
                'party_label' => "{$order->patient->name} ({$order->patient->code})",
                'description' => "Lab Test: {$order->test_name} ({$order->code})",
                'amount_tk' => $net,
                'method' => $data['method'],
                'payment_date' => now()->toDateString(),
                'recorded_by_user_id' => $request->user()->id,
            ]);

            ClinicNotification::notifyRoles('New Paid Test Request', "{$order->test_name} ({$order->code}) is PAID and ready for Lab Staff.", ['lab_staff']);
            AuditLog::record($request->user(), 'lab_order.paid', "Marked {$order->code} PAID (Tk {$net}).");
        });

        return response()->json(['order' => $order->fresh('patient')]);
    }

    public function updateLabStatus(Request $request, LabTestOrder $order): JsonResponse
    {
        if ($order->payment_status !== 'paid') {
            return response()->json(['message' => 'Cannot process an unpaid lab test.'], 422);
        }
        $data = $request->validate(['lab_status' => ['required', 'in:pending,done']]);
        $order->update(['lab_status' => $data['lab_status']]);
        if ($data['lab_status'] === 'done') {
            ClinicNotification::notifyRoles('Lab Test Done', "{$order->code} ({$order->test_name}) marked Done.", ['receptionist']);
        }
        return response()->json(['order' => $order]);
    }

    public function uploadReport(Request $request, LabTestOrder $order): JsonResponse
    {
        if ($order->lab_status !== 'done') {
            return response()->json(['message' => 'Test must be marked Done before uploading report.'], 422);
        }
        $data = $request->validate(['report_values' => ['required', 'array']]);
        $order->update([
            'report_values' => $data['report_values'],
            'report_uploaded' => true,
        ]);

        ClinicNotification::notifyRoles('Lab Soft-Copy Report Uploaded', "{$order->test_name} report for {$order->patient->name} is ready.", ['doctor']);
        ClinicNotification::notifyRoles('Lab Report Ready for Shelf Delivery', "{$order->code} for {$order->patient->code} is ready for delivery.", ['receptionist']);
        AuditLog::record($request->user(), 'lab_report.uploaded', "Uploaded report for {$order->code}.");

        return response()->json(['order' => $order]);
    }

    public function markDelivered(Request $request, LabTestOrder $order): JsonResponse
    {
        $order->update(['delivery_status' => 'delivered']);
        AuditLog::record($request->user(), 'lab_report.delivered', "Receptionist delivered {$order->code} report.");
        return response()->json(['order' => $order]);
    }
}

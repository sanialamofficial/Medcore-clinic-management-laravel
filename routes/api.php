<?php

declare(strict_types=1);

use App\Http\Controllers\AdminExtrasController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorEarningsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LabCatalogController;
use App\Http\Controllers\LabOrderController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\SalaryController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Public endpoints
Route::get('/public/summary', [HomeController::class, 'publicSummary']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/auth/me', [AuthController::class, 'me']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/profile', [AuthController::class, 'updateProfile']);

    // Role-isolated Notifications & Leaves
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::post('/leaves/{leave}/decide', [LeaveController::class, 'decide'])->middleware('role:administrator,hr');

    // Patients & Bookings
    Route::get('/patients', [PatientController::class, 'index']);
    Route::post('/patients', [PatientController::class, 'store'])->middleware('role:receptionist,administrator');
    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments', [AppointmentController::class, 'store'])->middleware('role:receptionist');
    Route::post('/appointments/{appointment}/pay', [AppointmentController::class, 'markPaid'])->middleware('role:accountant');
    Route::post('/appointments/{appointment}/visited', [AppointmentController::class, 'markVisited'])->middleware('role:doctor');

    // Prescriptions, Medicines & Doctor Earnings
    Route::get('/prescriptions', [PrescriptionController::class, 'index'])->middleware('role:doctor,administrator');
    Route::post('/prescriptions', [PrescriptionController::class, 'store'])->middleware('role:doctor');
    Route::get('/medicines', [MedicineController::class, 'index'])->middleware('role:doctor,administrator');
    Route::post('/medicines', [MedicineController::class, 'store'])->middleware('role:doctor,administrator');
    Route::post('/medicines/{medicine}/approve', [MedicineController::class, 'approve'])->middleware('role:administrator');
    Route::delete('/medicines/{medicine}', [MedicineController::class, 'destroy'])->middleware('role:administrator');
    Route::get('/doctor/earnings', [DoctorEarningsController::class, 'index'])->middleware('role:doctor');

    // Lab Orders & Dynamic Reports
    Route::get('/lab-orders', [LabOrderController::class, 'index']);
    Route::post('/lab-orders', [LabOrderController::class, 'store'])->middleware('role:doctor');
    Route::post('/lab-orders/{order}/pay', [LabOrderController::class, 'markPaid'])->middleware('role:accountant');
    Route::post('/lab-orders/{order}/lab-status', [LabOrderController::class, 'updateLabStatus'])->middleware('role:lab_staff');
    Route::post('/lab-orders/{order}/report', [LabOrderController::class, 'uploadReport'])->middleware('role:lab_staff');
    Route::post('/lab-orders/{order}/deliver', [LabOrderController::class, 'markDelivered'])->middleware('role:receptionist');

    // Payments (Strictly Accountant & Super Admin Only)
    Route::get('/payments', [PaymentController::class, 'index'])->middleware('role:administrator,accountant');

    // Salaries (HR requests w/ deductions -> Super Admin approves -> Accountant pays Cash/Bank)
    Route::get('/salaries', [SalaryController::class, 'index'])->middleware('role:administrator,accountant,hr');
    Route::post('/salaries/request', [SalaryController::class, 'requestGrant'])->middleware('role:hr');
    Route::post('/salaries/{salaryRequest}/decide', [SalaryController::class, 'decide'])->middleware('role:administrator');
    Route::post('/salaries/{salaryRequest}/pay', [SalaryController::class, 'pay'])->middleware('role:accountant');

    // Workforce & Approvals
    Route::get('/users', [UserManagementController::class, 'index'])->middleware('role:administrator,hr,supervisor');
    Route::post('/users/system', [UserManagementController::class, 'storeSystemUser'])->middleware('role:administrator,hr');
    Route::post('/users/system/{user}/approve', [UserManagementController::class, 'approveSystemUser'])->middleware('role:administrator');
    Route::delete('/users/system/{user}', [UserManagementController::class, 'destroySystemUser'])->middleware('role:administrator,hr');
    Route::post('/users/non-system', [UserManagementController::class, 'storeNonSystemUser'])->middleware('role:supervisor');
    Route::post('/users/non-system/{nonSystemUser}/approve', [UserManagementController::class, 'approveNonSystemUser'])->middleware('role:hr');
    Route::post('/users/salary', [UserManagementController::class, 'updateSalary'])->middleware('role:hr');

    // Super Admin Catalog, Departments, Holidays, Settings & Audit
    Route::get('/lab-catalog', [LabCatalogController::class, 'index'])->middleware('role:administrator,doctor,lab_staff');
    Route::post('/lab-catalog/{test}/price', [LabCatalogController::class, 'updatePrice'])->middleware('role:administrator');
    Route::post('/lab-catalog/doctor/{doctor}/commission', [LabCatalogController::class, 'updateDoctorCommission'])->middleware('role:administrator');
    Route::get('/admin/extras', [AdminExtrasController::class, 'overview'])->middleware('role:administrator');
    Route::post('/admin/departments', [AdminExtrasController::class, 'storeDepartment'])->middleware('role:administrator');
    Route::delete('/admin/departments/{department}', [AdminExtrasController::class, 'destroyDepartment'])->middleware('role:administrator');
    Route::post('/admin/holidays', [AdminExtrasController::class, 'storeHoliday'])->middleware('role:administrator');
    Route::post('/admin/settings', [AdminExtrasController::class, 'updateSettings'])->middleware('role:administrator');
});

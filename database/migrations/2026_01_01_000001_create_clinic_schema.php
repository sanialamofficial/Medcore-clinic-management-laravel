<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('role', 30); // administrator, doctor, hr, accountant, lab_staff, receptionist, supervisor
            $table->string('name', 120);
            $table->unsignedSmallInteger('age')->default(30);
            $table->string('gender', 20)->default('Male');
            $table->string('education', 150)->nullable();
            $table->unsignedSmallInteger('experience_years')->default(0);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 30);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->decimal('consultation_fee_tk', 10, 2)->default(0);
            $table->decimal('consultation_fee_share_percent', 5, 2)->default(80);
            $table->decimal('test_commission_percent', 5, 2)->default(10);
            $table->decimal('monthly_salary_tk', 12, 2)->default(0);
            $table->string('nid_number', 50)->nullable();
            $table->string('home_address', 255)->nullable();
            $table->string('emergency_contact', 120)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('approval_status', 30)->default('active');
            $table->jsonb('leave_dates')->default('[]');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('non_system_users', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('role', 40); // Nurse, Staff, Security Guard, Helper
            $table->string('name', 120);
            $table->unsignedSmallInteger('age')->default(30);
            $table->string('gender', 20)->default('Male');
            $table->string('education', 120)->nullable();
            $table->string('phone', 30);
            $table->decimal('monthly_salary_tk', 12, 2)->default(0);
            $table->string('nid_number', 50);
            $table->string('home_address', 255);
            $table->string('emergency_contact', 120);
            $table->string('blood_group', 10)->nullable();
            $table->string('approval_status', 30)->default('pending_hr_approval');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->unsignedSmallInteger('age');
            $table->string('gender', 20);
            $table->string('phone', 30);
            $table->string('address', 255);
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedInteger('token_number')->default(1);
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->date('appointment_date');
            $table->string('time_slot', 30);
            $table->string('visit_type', 30)->default('normal_visit');
            $table->string('probable_cause', 255);
            $table->decimal('fee_tk', 10, 2)->default(0);
            $table->decimal('deduction_tk', 10, 2)->default(0);
            $table->decimal('paid_amount_tk', 10, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('status', 30)->default('pending_payment');
            $table->timestamps();
        });

        Schema::create('lab_test_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('template_key', 60)->unique();
            $table->string('category', 80);
            $table->string('name', 150);
            $table->decimal('price_tk', 10, 2);
            $table->jsonb('fields_schema');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lab_test_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lab_test_catalog_id')->constrained('lab_test_catalog');
            $table->string('template_key', 60);
            $table->string('test_name', 150);
            $table->decimal('price_tk', 10, 2);
            $table->decimal('deduction_tk', 10, 2)->default(0);
            $table->decimal('paid_amount_tk', 10, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('lab_status', 20)->default('pending');
            $table->boolean('report_uploaded')->default(false);
            $table->jsonb('report_values')->nullable();
            $table->string('delivery_status', 20)->default('pending');
            $table->date('order_date');
            $table->timestamps();
        });

        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('generic_name', 120);
            $table->string('unit', 40);
            $table->string('status', 30)->default('active');
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->date('prescription_date');
            $table->text('advice')->nullable();
            $table->jsonb('items');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 30)->unique();
            $table->string('category', 30); // consulting_fee, test_payment, salary
            $table->string('party_label', 180);
            $table->string('description', 255);
            $table->decimal('amount_tk', 12, 2);
            $table->string('method', 30);
            $table->date('payment_date');
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('salary_requests', function (Blueprint $table) {
            $table->id();
            $table->string('payroll_month', 7);
            $table->string('staff_type', 20);
            $table->unsignedBigInteger('target_id');
            $table->string('employee_name', 120);
            $table->string('role_label', 80);
            $table->decimal('base_salary_tk', 12, 2);
            $table->decimal('deduction_tk', 12, 2)->default(0);
            $table->string('deduction_reason', 255)->nullable();
            $table->decimal('net_salary_tk', 12, 2);
            $table->string('status', 30)->default('pending_admin');
            $table->string('paid_method', 20)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->string('staff_type', 20);
            $table->unsignedBigInteger('applicant_id');
            $table->string('applicant_name', 120);
            $table->string('applicant_role', 30);
            $table->date('leave_date');
            $table->string('reason', 255);
            $table->string('approver_role', 30);
            $table->string('status', 20)->default('pending');
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('clinic_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('message');
            $table->jsonb('target_roles');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('clinic_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date');
            $table->string('title', 120);
            $table->string('target_scope', 60)->default('All Staff');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name', 120);
            $table->string('action', 80);
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('clinic_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'clinic_settings', 'audit_logs', 'clinic_holidays', 'clinic_notifications',
            'leave_applications', 'salary_requests', 'payments', 'prescriptions',
            'medicines', 'lab_test_orders', 'lab_test_catalog', 'appointments',
            'patients', 'non_system_users', 'users', 'departments',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

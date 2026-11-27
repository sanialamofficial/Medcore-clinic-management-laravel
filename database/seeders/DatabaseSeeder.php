<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ClinicHoliday;
use App\Models\ClinicSetting;
use App\Models\Department;
use App\Models\LabTestCatalog;
use App\Models\Medicine;
use App\Models\NonSystemUser;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $med = Department::create(['code' => 'MED', 'name' => 'General Medicine']);
        $card = Department::create(['code' => 'CARD', 'name' => 'Cardiology']);
        Department::create(['code' => 'DERM', 'name' => 'Dermatology & Allergy']);
        Department::create(['code' => 'LAB', 'name' => 'Pathology & Lab']);

        $users = [
            ['ADM-001', 'administrator', 'Super Administrator', 'admin@example.com', 'Admin@12345', null, 0, 0, 60000],
            ['DOC-001', 'doctor', 'Dr. Tariqul Islam', 'doctor1@example.com', 'Doctor@123', $med->id, 1000, 10, 0],
            ['DOC-002', 'doctor', 'Dr. Nusrat Jahan', 'doctor2@example.com', 'Doctor@123', $card->id, 1200, 12, 0],
            ['HR-001', 'hr', 'Nadia Sultana', 'hr@example.com', 'Hr@12345', null, 0, 0, 38000],
            ['ACC-001', 'accountant', 'Mahmudul Hasan', 'accountant@example.com', 'Accountant@123', null, 0, 0, 35000],
            ['LAB-001', 'lab_staff', 'Tanvir Ahmed', 'lab@example.com', 'Lab@12345', null, 0, 0, 28000],
            ['REC-001', 'receptionist', 'Farhana Akter', 'reception@example.com', 'Reception@123', null, 0, 0, 22000],
            ['SUP-001', 'supervisor', 'Rafiqul Alam', 'supervisor@example.com', 'Supervisor@123', null, 0, 0, 26000],
        ];
        foreach ($users as [$code, $role, $name, $email, $pass, $deptId, $fee, $comm, $sal]) {
            User::create([
                'code' => $code, 'role' => $role, 'name' => $name, 'email' => $email,
                'password' => Hash::make($pass), 'phone' => '01700-000000',
                'department_id' => $deptId, 'consultation_fee_tk' => $fee,
                'test_commission_percent' => $comm, 'monthly_salary_tk' => $sal,
                'approval_status' => 'active',
            ]);
        }

        NonSystemUser::create(['code' => 'NSU-001', 'role' => 'Nurse', 'name' => 'Roksana Begum', 'age' => 30, 'gender' => 'Female', 'education' => 'Diploma in Nursing', 'phone' => '01715-111222', 'monthly_salary_tk' => 18000, 'nid_number' => '1996269101122', 'home_address' => 'Rampura, Dhaka', 'emergency_contact' => 'Mina (01719-111000)', 'blood_group' => 'A+', 'approval_status' => 'active']);
        NonSystemUser::create(['code' => 'NSU-002', 'role' => 'Security Guard', 'name' => 'Kamal Uddin', 'age' => 40, 'gender' => 'Male', 'education' => 'SSC', 'phone' => '01715-333444', 'monthly_salary_tk' => 14000, 'nid_number' => '1986269101100', 'home_address' => 'Badda, Dhaka', 'emergency_contact' => 'Jamal (01719-222000)', 'blood_group' => 'O+', 'approval_status' => 'active']);

        Patient::create(['code' => 'PAT-2026-00001', 'name' => 'Ahmed Rahman', 'age' => 35, 'gender' => 'Male', 'phone' => '01711-223344', 'address' => 'Dhanmondi, Dhaka']);
        Patient::create(['code' => 'PAT-2026-00002', 'name' => 'Sadia Karim', 'age' => 40, 'gender' => 'Female', 'phone' => '01711-556677', 'address' => 'Uttara, Dhaka']);

        $catalog = [
            ['allergy_ige', 'Immunology & Allergy', 'Blood Allergy Panel (IgE)', 1800, ['Total Serum IgE (kU/L)', 'Specific Allergen', 'Specific IgE (kU/L)', 'Sensitisation Grade (Class 0-6)', 'Eosinophil Count (%)']],
            ['cbc', 'Hematology', 'Complete Blood Count (CBC)', 600, ['Hemoglobin (g/dL)', 'RBC', 'WBC', 'Platelets', 'HCT (%)', 'MCV', 'MCH', 'MCHC', 'RDW (%)']],
            ['lft', 'Biochemistry', 'Liver Function Test (LFT)', 1200, ['ALT (U/L)', 'AST (U/L)', 'ALP (U/L)', 'Total Bilirubin', 'Direct Bilirubin', 'Albumin']],
            ['lipid', 'Biochemistry', 'Lipid Profile', 1100, ['Total Cholesterol', 'LDL', 'HDL', 'Triglycerides']],
            ['rft', 'Biochemistry', 'Kidney Function Test (RFT)', 1000, ['Serum Creatinine', 'Blood Urea', 'Uric Acid', 'eGFR']],
            ['diabetes', 'Biochemistry', 'Blood Sugar & Diabetes', 900, ['Fasting Blood Sugar (FBS)', 'PPBS', 'HbA1c (%)']],
            ['thyroid', 'Endocrinology', 'Thyroid Profile', 1500, ['TSH', 'Free T3', 'Free T4']],
            ['urine_rme', 'Microbiology & Urinalysis', 'Urine Routine (R/M/E)', 400, ['Color', 'Appearance', 'pH', 'Specific Gravity', 'Glucose', 'Protein', 'Pus Cells', 'RBCs']],
        ];
        foreach ($catalog as [$key, $cat, $name, $price, $fields]) {
            LabTestCatalog::create(['template_key' => $key, 'category' => $cat, 'name' => $name, 'price_tk' => $price, 'fields_schema' => $fields]);
        }

        Medicine::create(['code' => 'MED-001', 'name' => 'Napa 500mg', 'generic_name' => 'Paracetamol', 'unit' => 'Tablet', 'status' => 'active']);
        Medicine::create(['code' => 'MED-002', 'name' => 'Fexo 120mg', 'generic_name' => 'Fexofenadine', 'unit' => 'Tablet', 'status' => 'active']);
        Medicine::create(['code' => 'MED-003', 'name' => 'Seclo 20mg', 'generic_name' => 'Omeprazole', 'unit' => 'Capsule', 'status' => 'active']);

        ClinicHoliday::create(['holiday_date' => '2026-12-16', 'title' => 'Victory Day Holiday', 'target_scope' => 'All Staff']);
        foreach ([
            'clinic_name' => 'MedCore Specialist Clinic',
            'tagline' => 'Modern Outpatient & Diagnostic Care',
            'clinic_phone' => '+880-2-55012345',
            'clinic_email' => 'care@medcoreclinic.local',
            'clinic_address' => 'House 42, Road 11, Banani, Dhaka',
        ] as $k => $v) {
            ClinicSetting::create(['key' => $k, 'value' => $v]);
        }
    }
}

# MedCore — Clinic & Diagnostic Management System

A full-stack **Clinic & Diagnostic Management System** built with **Laravel 12 (PHP 8.2+)**, **Vue.js 3 (Composition API + Vite)**, **Bootstrap 5.3**, and **PostgreSQL 14+** (with a zero-setup SQLite fallback for instant local testing) following a **strict MVC architecture**.

Designed for real-world outpatient clinics in Bangladesh (**BDT / Tk** currency), MedCore unifies front-desk token-stacked bookings, print-ready billing, 8 dynamic pathology report templates, automated doctor earnings, approval-gated workforce onboarding, and monthly payroll with deductions across **7 dedicated system roles**.

---

## Tech Stack & Strict MVC Architecture

| Layer | Technology |
| :--- | :--- |
| **Backend** | Laravel 12 (PHP 8.2+), Sanctum Session Auth, Custom `RoleMiddleware` |
| **Frontend** | Vue.js 3 (Composition API SFCs), Bootstrap 5.3, Axios, Vite |
| **Database** | PostgreSQL 14+ (`pdo_pgsql`, `jsonb` columns) + Zero-Setup SQLite fallback |
| **Architecture** | Strict MVC (`app/Models/`, `app/Http/Controllers/`, `resources/views/` & `resources/js/`) |

### Folder Structure
```text
clinic-management-laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # 15 strict MVC controllers (Auth, Appointments, LabOrders, Salaries, etc.)
│   │   └── Middleware/       # RoleMiddleware (server-side 401/403 RBAC enforcement)
│   ├── Models/               # 16 Eloquent models (User, NonSystemUser, Patient, Appointment, etc.)
│   └── Providers/            # AppServiceProvider (auto-migrates & seeds on first boot)
├── config/                   # App & PostgreSQL/SQLite database configuration
├── database/
│   ├── migrations/           # Complete PostgreSQL/SQLite schema migration
│   └── seeders/              # 7-role demo accounts, 8 lab test templates, medicines, settings
├── resources/
│   ├── css/app.css           # Bootstrap 5.3 & custom clinic styles + print CSS
│   ├── js/                   # Vue 3 SPA (App.vue, HomePage.vue, LoginPage.vue)
│   └── views/app.blade.php   # Single Vite-powered Blade entry point
├── routes/
│   ├── web.php               # SPA catch-all entry route
│   └── api.php               # Role-protected REST API endpoints
├── start.bat                 # One-click Windows localhost launcher
└── start.sh                  # One-click macOS / Linux localhost launcher
```

---

## 7 System Roles & 4 Non-System Roles

### System Login Roles
1. **Super Admin** — Executive dashboard, clinic info updates, creates HR accounts, approves HR-created system user IDs, sets Lab Test Pricing (Tk) & per-doctor Test Commission %, approves doctor-proposed medicines, approves monthly salary grants (with HR deductions) & HR leaves, oversees all Tk payment records, visited customers, paid test records, departments, holidays, and audit logs.
2. **Doctor** — Sees only their own paid appointments, marks patients **Visited** (unlocking Prescriptions & Lab Tests), creates & prints multi-medicine prescriptions (dosage, meal timing, full/empty stomach, duration), prescribes single/multiple lab tests, views structured soft-copy lab reports, proposes new medicines, toggles **Available / On Leave** without waiting for approval (auto-notifies Receptionist), updates own consultation fee, and tracks Day/Week/Month earnings (**HR-configured % of Consultation Fee + Admin-configured % Test Commission**).
3. **Receptionist** — Registers Customer IDs (`PAT-2026-00001`), books **first-booked-first-served token-stacked appointments** (`Token #1, #2, #3...`) for **Normal Visits** or **0 Tk Report-Showing Visits**, searches paid appointments, checks live doctor availability by date, and delivers completed lab reports from the shelf.
4. **Accountant** — Generates print-ready Tk bills with deductions for Receptionist bookings and Doctor test prescriptions (verifying Phone/Address when duplicate patient names exist), manages categorized **Records of Payment** (`Consulting Fees`, `Test Payments`, `Salary` — restricted strictly to Accountant & Super Admin), and releases Admin-approved salaries via **Cash** or **Bank** with date & time.
5. **Lab Staff** — Works strictly from Accountant-verified **Paid** test requests, marks tests **Done / Pending**, uploads structured soft-copy reports via **8 auto-loading test-specific templates**, and searches completed test records.
6. **HR** — Creates System User IDs (setting Doctor experience, consultation fee, and permitted **Fee Share %**) for Super Admin approval, approves/rejects Supervisor-created Non-System Users, edits staff salaries, sends monthly salary grant requests to Super Admin with optional **Deductions (Tk) & Reason**, and approves/rejects staff leave applications.
7. **Supervisor** — Creates and manages **Non-System Users** (**Nurse, Staff, Security Guard, Helper**) with monthly Tk salary for HR approval, holds view access to non-system sensitive identity fields (NID, Home Address, Emergency Contact), and submits non-system staff leave requests to HR.

---

## Core Engineering Highlights
- **8 Dynamic Lab Report Templates (`jsonb`)**: Selecting a patient and their Done-marked test auto-loads only that test's structured fields: **Blood Allergy Panel (IgE)**, **Complete Blood Count (CBC)**, **Liver Function Test (LFT)**, **Lipid Profile**, **Kidney Function Test (RFT)**, **Blood Sugar & HbA1c**, **Thyroid Profile**, and **Urine Routine (R/M/E)**.
- **Token-Stacked Scheduling**: Multiple patients can share a doctor's time slot with sequential serial tokens (`#1, #2, #3...`), while blocking bookings on dates a doctor marked On Leave.
- **Role-Isolated Notifications**: Every role receives only notifications targeted to its workflow.
- **Strict Privacy Controls**: Total clinic payment records (Tk) are accessible only by **Accountant** and **Super Admin**; sensitive identity records (NID, Address, Emergency Contact) are restricted to **Super Admin** and **Supervisor**.
- **Print-Ready Clinical & Billing Documents**: Dedicated print window support for multi-medicine prescriptions, appointment bills, test bills, and full user profiles.

---

## Quick Start (Run on Localhost)

### Prerequisites
- **PHP 8.2+** (with `pdo_pgsql` and/or `pdo_sqlite` enabled in `php.ini`)
- **Composer**
- **Node.js 18+** & **npm**
- **PostgreSQL 14+** *(optional — defaults to zero-setup SQLite out of the box)*

### Option 1: One-Click Localhost Launch (Zero-Setup SQLite)
**Windows (PowerShell / CMD):**
```powershell
cd clinic-management-laravel
.\start.bat
```
**macOS / Linux:**
```bash
cd clinic-management-laravel
chmod +x start.sh
./start.sh
```
The script automatically creates `.env` and `database/database.sqlite`, installs PHP & JS dependencies, generates `APP_KEY`, runs migrations and demo seeds, builds the Vue 3 + Bootstrap 5 assets, and launches **`http://127.0.0.1:8000`**.

### Option 2: Run with PostgreSQL 14+
1. Create an empty PostgreSQL database named `clinic_management`.
2. Copy `.env.example` to `.env`, comment out `DB_CONNECTION=sqlite`, and uncomment the `pgsql` block:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=clinic_management
   DB_USERNAME=postgres
   DB_PASSWORD=your_password
   ```
3. Run:
   ```bash
   composer install --no-dev
   php artisan key:generate
   php artisan migrate --seed
   npm install && npm run build
   php artisan serve
   ```
4. Open **`http://127.0.0.1:8000`**.

---

## Demo Login Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin** | `admin@example.com` | `Admin@12345` |
| **Doctor 1 (General Medicine)** | `doctor1@example.com` | `Doctor@123` |
| **Doctor 2 (Cardiology)** | `doctor2@example.com` | `Doctor@123` |
| **HR** | `hr@example.com` | `Hr@12345` |
| **Accountant** | `accountant@example.com` | `Accountant@123` |
| **Lab Staff** | `lab@example.com` | `Lab@12345` |
| **Receptionist** | `reception@example.com` | `Reception@123` |
| **Supervisor** | `supervisor@example.com` | `Supervisor@123` |

---

## Screenshots
<img width="1912" height="757" alt="image" src="https://github.com/user-attachments/assets/9157058e-7fa3-4955-8ca5-a747194183d9" />
<img width="1918" height="775" alt="image" src="https://github.com/user-attachments/assets/59fddab0-d5a7-428b-a5ce-7d8503b43d4c" />
<img width="1918" height="744" alt="image" src="https://github.com/user-attachments/assets/9f6c340a-597b-42c9-9b7e-81736e7a959a" />
<img width="1918" height="744" alt="image" src="https://github.com/user-attachments/assets/c2a74a05-c3fc-455c-b851-55a633e82f9d" />
<img width="1918" height="745" alt="image" src="https://github.com/user-attachments/assets/a4517b55-d3ba-4f5b-8a6b-e02689711bcd" />
<img width="1918" height="741" alt="image" src="https://github.com/user-attachments/assets/ef7c3af7-23a0-4dca-847d-170e540388fa" />
<img width="1918" height="739" alt="image" src="https://github.com/user-attachments/assets/63ba3cdf-f076-46d0-9917-a18b462df3a6" />
<img width="1918" height="742" alt="image" src="https://github.com/user-attachments/assets/7cde8e0e-0029-4632-bb5a-c75d1ebdf89a" />
<img width="1918" height="733" alt="image" src="https://github.com/user-attachments/assets/cb94a6e1-efa5-4e09-a0aa-a182e7732c3f" />



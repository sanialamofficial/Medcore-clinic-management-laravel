<template>
  <div>
    <nav class="navbar navbar-expand-md bg-white border-bottom sticky-top">
      <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="#">
          <span class="badge bg-info text-white fs-6 px-2.5 py-2 rounded-3">+</span>
          <span>{{ settings.clinic_name || 'MedCore Specialist Clinic' }}</span>
        </a>
        <div class="d-none d-md-flex gap-4 small fw-semibold">
          <a href="#roles" class="text-decoration-none text-secondary">7 Staff Roles</a>
          <a href="#workflow" class="text-decoration-none text-secondary">How It Works</a>
          <a href="#doctors" class="text-decoration-none text-secondary">Doctors</a>
          <a href="#tests" class="text-decoration-none text-secondary">Lab Tests (Tk)</a>
          <a href="#faq" class="text-decoration-none text-secondary">FAQ</a>
        </div>
        <button class="btn btn-primary btn-sm fw-semibold px-3" @click="$emit('go-login')">Staff Login &rarr;</button>
      </div>
    </nav>

    <section class="mc-hero text-white py-5">
      <div class="container py-4 text-center">
        <span class="badge rounded-pill bg-info bg-opacity-25 text-info border border-info border-opacity-25 mb-3">
          Laravel 11 &bull; Vue.js 3 &bull; Bootstrap 5 &bull; PostgreSQL 14+ &bull; BDT (Tk)
        </span>
        <h1 class="display-5 fw-bold mb-3">Complete Clinic &amp; Diagnostic Management System</h1>
        <p class="lead text-white-50 mx-auto mb-4" style="max-width: 720px;">
          Unified strict-MVC platform for Super Admin, Doctors, HR, Accountant, Lab Staff, Receptionist, and Supervisor — with token-stacked bookings, print-ready Tk bills, 8 dynamic lab report templates, and 80% + commission doctor earnings.
        </p>
        <div class="d-flex justify-content-center gap-2 flex-wrap mb-4">
          <button class="btn btn-info fw-bold px-4 py-2 text-dark" @click="$emit('go-login')">Login to Staff Portal &rarr;</button>
          <a href="#roles" class="btn btn-outline-light px-4 py-2">Explore 7 Roles</a>
        </div>
        <div class="row g-3 justify-content-center mt-2">
          <div class="col-6 col-md-3"><div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10 text-start"><div class="fs-4 fw-bold text-info">7</div><small class="text-white-50">System Login Roles</small></div></div>
          <div class="col-6 col-md-3"><div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10 text-start"><div class="fs-4 fw-bold text-info">8</div><small class="text-white-50">Dynamic Lab Templates</small></div></div>
          <div class="col-6 col-md-3"><div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10 text-start"><div class="fs-4 fw-bold text-success">0 Tk</div><small class="text-white-50">Report-Showing Visit</small></div></div>
          <div class="col-6 col-md-3"><div class="p-3 rounded-3 bg-white bg-opacity-10 border border-white border-opacity-10 text-start"><div class="fs-4 fw-bold text-warning">80%+</div><small class="text-white-50">Doctor Fee &amp; Share</small></div></div>
        </div>
      </div>
    </section>

    <section id="roles" class="container py-5">
      <div class="text-center mb-4">
        <h2 class="fw-bold">Explore All 7 Staff Portals</h2>
        <p class="text-muted small">Click any role tab to view permissions and jump to login.</p>
      </div>
      <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
        <button v-for="r in rolesInfo" :key="r.id" class="btn btn-sm fw-semibold"
                :class="activeRole === r.id ? 'btn-primary' : 'btn-outline-secondary'"
                @click="activeRole = r.id">{{ r.name }}</button>
      </div>
      <div class="card shadow-sm border-0 rounded-4 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
          <div>
            <span class="badge bg-primary-subtle text-primary mb-2">{{ currentRoleInfo.tag }}</span>
            <h4 class="fw-bold">{{ currentRoleInfo.name }} Portal</h4>
            <p class="text-muted small mb-0">{{ currentRoleInfo.desc }}</p>
          </div>
          <button class="btn btn-dark btn-sm fw-semibold" @click="$emit('go-login')">Sign In &rarr;</button>
        </div>
        <hr>
        <div class="row g-2 small">
          <div v-for="(b, idx) in currentRoleInfo.bullets" :key="idx" class="col-md-6">
            <span class="badge bg-success-subtle text-success me-2">&check;</span>{{ b }}
          </div>
        </div>
      </div>
    </section>

    <section id="workflow" class="bg-white border-top border-bottom py-5">
      <div class="container">
        <div class="text-center mb-4">
          <h2 class="fw-bold">End-to-End Clinic Workflow</h2>
          <p class="text-muted small">Select each stage to see how every department coordinates.</p>
        </div>
        <div class="row g-3 mb-3">
          <div v-for="(s, idx) in steps" :key="s.num" class="col-md-3">
            <button class="w-100 text-start p-3 rounded-3 border"
                    :class="activeStep === idx ? 'bg-primary text-white border-primary' : 'bg-light text-dark'"
                    @click="activeStep = idx">
              <div class="small fw-bold opacity-75">STEP {{ s.num }}</div>
              <div class="fw-bold">{{ s.title }}</div>
            </button>
          </div>
        </div>
        <div class="p-4 rounded-3 bg-light border">
          <h5 class="fw-bold">{{ steps[activeStep].title }}</h5>
          <p class="text-muted mb-0 small">{{ steps[activeStep].desc }}</p>
        </div>
      </div>
    </section>

    <section id="doctors" class="container py-5">
      <h2 class="fw-bold mb-3">Specialist Doctors &amp; Fees (Tk)</h2>
      <div class="row g-3">
        <div v-for="d in doctors" :key="d.id" class="col-md-6">
          <div class="card border-0 shadow-sm rounded-4 p-3 d-flex flex-row justify-content-between align-items-center">
            <div>
              <div class="fw-bold">{{ d.name }}</div>
              <div class="text-muted small">{{ d.department?.name || 'Clinic' }} &bull; {{ d.education }}</div>
              <div class="text-success fw-semibold small mt-1">Fee: Tk {{ Number(d.consultation_fee_tk).toLocaleString() }}</div>
            </div>
            <span class="badge bg-success-subtle text-success">Active</span>
          </div>
        </div>
      </div>
    </section>

    <section id="tests" class="bg-white border-top border-bottom py-5">
      <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
          <div>
            <h2 class="fw-bold mb-1">Diagnostic Lab Catalog &amp; Pricing (Tk)</h2>
            <p class="text-muted small mb-0">Filter by category to view structured report templates.</p>
          </div>
          <div class="d-flex flex-wrap gap-1">
            <button v-for="c in labCategories" :key="c" class="btn btn-sm"
                    :class="activeCat === c ? 'btn-success' : 'btn-outline-secondary'"
                    @click="activeCat = c">{{ c }}</button>
          </div>
        </div>
        <div class="row g-3">
          <div v-for="t in filteredCatalog" :key="t.template_key" class="col-md-6 col-lg-3">
            <div class="card h-100 border rounded-4 p-3 d-flex flex-column justify-content-between">
              <div>
                <span class="badge bg-info-subtle text-info-emphasis mb-2">{{ t.category }}</span>
                <h6 class="fw-bold">{{ t.name }}</h6>
                <p class="text-muted" style="font-size: 0.78rem;">Fields: {{ (t.fields_schema || []).join(', ') }}</p>
              </div>
              <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                <small class="text-muted">Standard Fee</small>
                <strong class="text-success">Tk {{ Number(t.price_tk).toLocaleString() }}</strong>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="faq" class="container py-5" style="max-width: 780px;">
      <h2 class="fw-bold text-center mb-4">Frequently Asked Questions</h2>
      <div class="accordion" id="homeFaqAccordion">
        <div v-for="(f, i) in faqs" :key="i" class="accordion-item">
          <h2 class="accordion-header">
            <button class="accordion-button fw-semibold" :class="{ collapsed: openFaq !== i }" type="button" @click="openFaq = openFaq === i ? -1 : i">
              {{ f.q }}
            </button>
          </h2>
          <div class="accordion-collapse collapse" :class="{ show: openFaq === i }">
            <div class="accordion-body small text-muted">{{ f.a }}</div>
          </div>
        </div>
      </div>
    </section>

    <footer class="bg-dark text-light py-4">
      <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3 small">
        <div>
          <strong>{{ settings.clinic_name || 'MedCore Specialist Clinic' }}</strong>
          <div class="text-white-50">{{ settings.clinic_address || 'House 42, Road 11, Banani, Dhaka' }} &bull; {{ settings.clinic_phone || '+880-2-55012345' }}</div>
        </div>
        <button class="btn btn-primary btn-sm" @click="$emit('go-login')">Staff Login &rarr;</button>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  settings: { type: Object, default: () => ({}) },
  doctors: { type: Array, default: () => [] },
  labCatalog: { type: Array, default: () => [] },
});
defineEmits(['go-login']);

const activeRole = ref('administrator');
const activeStep = ref(0);
const activeCat = ref('All');
const openFaq = ref(0);

const rolesInfo = [
  { id: 'administrator', name: 'Super Admin', tag: 'Executive Control', desc: 'Approves HR-created system users, creates HR accounts, sets lab test prices (Tk) & doctor test commission %, approves medicines, monthly salaries & HR leaves.', bullets: ['Approve HR-submitted system users & create HR logins', 'Manage Lab Test Pricing (Tk) & Doctor Commission %', 'Approve monthly salaries (with HR deductions) & HR leaves', 'Full oversight of paid tests, visited customers, departments, holidays & audit logs'] },
  { id: 'doctor', name: 'Doctor', tag: 'Clinical & Earnings', desc: 'Views only their own paid appointments, marks Visited to unlock print prescriptions & lab test orders, views soft-copy lab reports, toggles leave instantly, and tracks 80% fee + commission earnings.', bullets: ['Individual paid appointment queue with Visited gate', 'Multi-medicine print prescriptions (meal & stomach instructions)', 'Auto-approved leave/availability toggle notifying Receptionist', 'Real-time Day/Week/Month Tk earnings (80% fee + % test commission)'] },
  { id: 'receptionist', name: 'Receptionist', tag: 'Front Desk & Tokens', desc: 'Creates Customer IDs, books token-stacked appointments (Normal Visit or 0 Tk Report-Showing Visit), searches paid appointments, checks doctor availability, and delivers reports.', bullets: ['Create Customer IDs (Name, Age, Gender, Phone, Address)', 'First-booked-first-served slot stacking (Token #1, #2, #3...)', 'Live doctor availability lookup by date', 'Deliver completed lab reports from shelf by Customer ID'] },
  { id: 'accountant', name: 'Accountant', tag: 'Billing & Payroll (Tk)', desc: 'Generates print-ready Tk bills with deductions for appointments & test prescriptions (verifying phone/address on duplicate names), manages categorized payment records, and pays salaries via Cash/Bank.', bullets: ['Print-ready appointment & test bills with deduction support', 'Duplicate patient name verification via Phone & Address', 'Categorized Payment Records (Consulting Fees, Tests, Salary)', 'Release Admin-approved salaries via Cash or Bank with timestamp'] },
  { id: 'lab_staff', name: 'Lab Staff', tag: 'Pathology & Reports', desc: 'Processes paid test requests (Done/Pending) and uploads structured soft-copy reports using 8 auto-loading test-specific templates.', bullets: ['Only Accountant-verified Paid test requests appear', 'Mark tests Done/Pending for report upload & delivery', '8 dynamic report templates (Allergy IgE, CBC, LFT, Lipid, RFT, Sugar, Thyroid, Urine)', 'Searchable archive of completed tests'] },
  { id: 'hr', name: 'HR', tag: 'Workforce & Approvals', desc: 'Creates System User IDs for Super Admin approval, approves Supervisor-created Non-System Users, edits staff salaries, sends monthly salary requests with deductions, and approves staff leaves.', bullets: ['Create Doctors, Accountant, Lab Staff, Receptionist & Supervisor IDs', 'Approve/Reject Nurse, Staff, Security Guard & Helper IDs', 'Submit monthly salary requests with optional Tk deductions & reason', 'Approve/Reject staff & non-system leave applications'] },
  { id: 'supervisor', name: 'Supervisor', tag: 'Non-System Staff', desc: 'Creates & supervises Nurse, Staff, Security Guard, and Helper records, holds view access to non-system sensitive details, and submits non-system leave requests to HR.', bullets: ['Create Non-System User IDs with Tk salary', 'Dedicated view access to non-system NID, Address & Emergency Contact', 'Searchable approved non-system directory', 'Submit own & non-system staff leave requests to HR'] },
];

const currentRoleInfo = computed(() => rolesInfo.find(r => r.id === activeRole.value) || rolesInfo[0]);
const steps = [
  { num: '01', title: 'Receptionist Books Token', desc: 'Creates Customer ID, selects Department, Doctor, Date, stackable Time Slot (Token #1, #2...), and Normal or 0 Tk Report-Showing Visit.' },
  { num: '02', title: 'Accountant Bills (Tk)', desc: 'Verifies customer Phone/Address on duplicate names, applies any deduction, prints Tk bill, and marks Paid.' },
  { num: '03', title: 'Doctor Consults & Orders', desc: 'Marks paid appointment Visited, prints multi-medicine Rx, and prescribes single or multiple lab tests.' },
  { num: '04', title: 'Lab Report & 0 Tk Visit', desc: 'Lab Staff fills test-specific template boxes; Doctor views soft copy on 0 Tk follow-up while Receptionist delivers printed report.' },
];
const faqs = [
  { q: 'How does first-booked-first-served slot stacking work?', a: 'Multiple patients can share the same time slot and automatically receive sequential serial numbers (Token #1, #2, #3...) in booking order.' },
  { q: 'Is there any fee for a Report-Showing (2nd) Visit?', a: 'No — Report-Showing visits carry a 0 Tk consultation fee once prescribed lab tests are paid.' },
  { q: 'How are Doctor monthly earnings calculated?', a: '80% of paid consultation fees (20% clinic share) plus a Super Admin-configured percentage commission on paid prescribed lab tests.' },
  { q: 'Who can view total clinic income and sensitive employee info?', a: 'Records of Payment (Tk) are restricted strictly to Accountant and Super Admin. Sensitive NID/Address/Emergency fields are visible only to Super Admin and Supervisor.' },
];

const labCategories = computed(() => ['All', ...new Set(props.labCatalog.map(t => t.category))]);
const filteredCatalog = computed(() => activeCat.value === 'All' ? props.labCatalog : props.labCatalog.filter(t => t.category === activeCat.value));
</script>

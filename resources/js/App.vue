<template>
  <div>
    <HomePage v-if="surface === 'home'" :settings="publicData.settings" :doctors="publicData.doctors" :lab-catalog="publicData.lab_catalog" @go-login="surface = 'login'" />
    <LoginPage v-else-if="surface === 'login'" @logged-in="onLoggedIn" @go-home="surface = 'home'" />
    <div v-else class="d-flex">
      <aside class="mc-sidebar p-3 d-flex flex-column no-print">
        <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom border-secondary">
          <span class="badge bg-info text-white fs-6 px-2 py-2">+</span>
          <div>
            <div class="fw-bold text-white small">{{ publicData.settings.clinic_name || 'MedCore Clinic' }}</div>
            <div class="text-info" style="font-size: 0.72rem;">{{ roleLabel(user.role) }}</div>
          </div>
        </div>
        <div class="flex-grow-1 overflow-auto">
          <div v-for="grp in filteredNav" :key="grp.group" class="mb-3">
            <div class="text-uppercase text-secondary fw-bold px-2 mb-1" style="font-size: 0.65rem;">{{ grp.group }}</div>
            <ul class="nav flex-column gap-1">
              <li v-for="item in grp.items" :key="item.id" class="nav-item">
                <a href="#" class="nav-link d-flex justify-content-between align-items-center" :class="{ active: page === item.id }" @click.prevent="switchPage(item.id)">
                  <span>{{ item.label }}</span>
                  <span v-if="item.id === 'notifications' && unreadCount > 0" class="badge rounded-pill bg-danger">{{ unreadCount }}</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
        <button class="btn btn-outline-danger btn-sm w-100 mt-2" @click="logout">Log Out</button>
      </aside>

      <div class="flex-grow-1 d-flex flex-column min-vh-100">
        <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center no-print">
          <h6 class="mb-0 fw-bold text-uppercase">{{ roleLabel(user.role) }} &mdash; {{ page.replace(/_/g, ' ') }}</h6>
          <div class="d-flex align-items-center gap-3 small">
            <div><strong>{{ user.name }}</strong> <span class="text-muted">({{ user.email }})</span></div>
            <button class="btn btn-outline-danger btn-sm" @click="logout">Logout</button>
          </div>
        </header>
        <main class="p-4 container-fluid">
          <div class="alert alert-info small d-flex justify-content-between align-items-center">
            <span>Connected to Laravel 11 REST API (<code>/api/*</code>) &amp; PostgreSQL 14+ Strict MVC Backend for <strong>{{ roleLabel(user.role) }}</strong>.</span>
            <button class="btn btn-sm btn-outline-primary" @click="refreshModule">Refresh Live Data</button>
          </div>
          <div v-if="page === 'dashboard'" class="row g-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><small class="text-muted text-uppercase fw-bold">Active Role</small><h4 class="fw-bold mt-1">{{ roleLabel(user.role) }}</h4></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><small class="text-muted text-uppercase fw-bold">Unread Notifications</small><h4 class="fw-bold text-primary mt-1">{{ unreadCount }}</h4></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><small class="text-muted text-uppercase fw-bold">Currency</small><h4 class="fw-bold text-success mt-1">BDT (Tk)</h4></div></div>
          </div>
          <div v-else class="card border-0 shadow-sm p-4">
            <h5 class="fw-bold text-capitalize mb-3">{{ page.replace(/_/g, ' ') }}</h5>
            <pre class="bg-light p-3 rounded small mb-0" style="max-height: 460px; overflow: auto;">{{ JSON.stringify(moduleData, null, 2) }}</pre>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import HomePage from './components/HomePage.vue';
import LoginPage from './components/LoginPage.vue';

const surface = ref('home');
const user = ref(null);
const page = ref('dashboard');
const publicData = ref({ settings: {}, doctors: [], lab_catalog: [] });
const notifications = ref([]);
const moduleData = ref({});

const ROLE_LABELS = {
  administrator: 'Super Admin', doctor: 'Doctor', hr: 'HR', accountant: 'Accountant',
  lab_staff: 'Lab Staff', receptionist: 'Receptionist', supervisor: 'Supervisor',
};
const roleLabel = (r) => ROLE_LABELS[r] || r;

const NAV = [
  { group: 'Overview', items: [{ id: 'dashboard', label: 'Dashboard', roles: Object.keys(ROLE_LABELS) }] },
  { group: 'Front Desk & Patients', items: [
    { id: 'patients', label: 'Patients (Customer ID)', roles: ['receptionist'] },
    { id: 'appointments', label: 'Appointments & Bookings', roles: ['receptionist', 'doctor', 'accountant'] },
    { id: 'lab_orders', label: 'Lab Orders & Reports', roles: ['administrator', 'doctor', 'receptionist', 'accountant', 'lab_staff'] },
  ]},
  { group: 'Clinical & Earnings', items: [
    { id: 'prescriptions', label: 'Prescriptions (Print)', roles: ['doctor'] },
    { id: 'medicines', label: 'Medicine Catalog', roles: ['administrator', 'doctor'] },
    { id: 'doctor_earnings', label: 'My Earnings (Tk)', roles: ['doctor'] },
  ]},
  { group: 'Billing & Payroll (Tk)', items: [
    { id: 'payments', label: 'Records of Payment (Tk)', roles: ['administrator', 'accountant'] },
    { id: 'salaries', label: 'Salary Management', roles: ['administrator', 'accountant', 'hr'] },
    { id: 'lab_catalog', label: 'Test Pricing & Commission %', roles: ['administrator'] },
  ]},
  { group: 'HR, Workforce & Leaves', items: [
    { id: 'users', label: 'Users & Approvals', roles: ['administrator', 'hr', 'supervisor'] },
    { id: 'leaves', label: 'Leave & Availability', roles: Object.keys(ROLE_LABELS) },
    { id: 'admin_extras', label: 'Departments, Holidays & Audit', roles: ['administrator'] },
  ]},
  { group: 'Account', items: [
    { id: 'notifications', label: 'Notifications', roles: Object.keys(ROLE_LABELS) },
  ]},
];

const filteredNav = computed(() => !user.value ? [] : NAV.map(g => ({ ...g, items: g.items.filter(i => i.roles.includes(user.value.role)) })).filter(g => g.items.length));
const unreadCount = computed(() => notifications.value.filter(n => !n.is_read).length);

async function loadPublic() {
  try {
    const { data } = await axios.get('/api/public/summary');
    publicData.value = data;
  } catch (_) {}
}

async function onLoggedIn(u) {
  user.value = u;
  surface.value = 'app';
  page.value = 'dashboard';
  await fetchNotifications();
}

async function fetchNotifications() {
  try {
    const { data } = await axios.get('/api/notifications');
    notifications.value = data.notifications || [];
  } catch (_) {}
}

async function switchPage(id) {
  page.value = id;
  await refreshModule();
}

async function refreshModule() {
  const map = {
    patients: '/api/patients',
    appointments: '/api/appointments',
    lab_orders: '/api/lab-orders',
    prescriptions: '/api/prescriptions',
    medicines: '/api/medicines',
    doctor_earnings: '/api/doctor/earnings',
    payments: '/api/payments',
    salaries: '/api/salaries',
    lab_catalog: '/api/lab-catalog',
    users: '/api/users',
    leaves: '/api/leaves',
    notifications: '/api/notifications',
    admin_extras: '/api/admin/extras',
  };
  if (!map[page.value]) return;
  try {
    const { data } = await axios.get(map[page.value]);
    moduleData.value = data;
  } catch (e) {
    moduleData.value = { error: e.response?.data?.message || 'Request failed' };
  }
}

async function logout() {
  await axios.post('/api/auth/logout');
  user.value = null;
  surface.value = 'login';
}

onMounted(async () => {
  await loadPublic();
  try {
    const { data } = await axios.get('/api/auth/me');
    if (data.user) onLoggedIn(data.user);
  } catch (_) {}
});
</script>

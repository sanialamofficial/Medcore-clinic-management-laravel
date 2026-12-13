<template>
  <div>
    <HomePage
      v-if="surface === 'home'"
      :settings="publicData.settings"
      :doctors="publicData.doctors"
      :lab-catalog="publicData.lab_catalog"
      @go-login="surface = 'login'"
    />
    <LoginPage
      v-else-if="surface === 'login'"
      @logged-in="onLoggedIn"
      @go-home="surface = 'home'"
    />
    <div v-else class="d-flex">
      <!-- Sidebar -->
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
                <a
                  href="#"
                  class="nav-link d-flex justify-content-between align-items-center"
                  :class="{ active: page === item.id }"
                  @click.prevent="switchPage(item.id)"
                >
                  <span>{{ item.label }}</span>
                  <span v-if="item.id === 'notifications' && unreadCount > 0" class="badge rounded-pill bg-danger">{{ unreadCount }}</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
        <button class="btn btn-outline-danger btn-sm w-100 mt-2" @click="logout">Log Out</button>
      </aside>

      <!-- Main Workspace -->
      <div class="flex-grow-1 d-flex flex-column min-vh-100 bg-light">
        <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center no-print">
          <h6 class="mb-0 fw-bold text-uppercase">{{ roleLabel(user.role) }} &mdash; {{ pageTitle }}</h6>
          <div class="d-flex align-items-center gap-3 small">
            <div><strong>{{ user.name }}</strong> <span class="text-muted">({{ user.email }})</span></div>
            <button class="btn btn-outline-secondary btn-sm" @click="refreshModule">Refresh</button>
            <button class="btn btn-outline-danger btn-sm" @click="logout">Logout</button>
          </div>
        </header>

        <main class="p-4 container-fluid">
          <div v-if="toast.text" :class="['alert py-2 small d-flex justify-content-between align-items-center no-print', toast.type === 'error' ? 'alert-danger' : 'alert-success']">
            <span>{{ toast.text }}</span>
            <button type="button" class="btn-close btn-sm" @click="toast.text = ''"></button>
          </div>

          <div v-if="loading" class="text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm me-2"></div>Loading live data...
          </div>

          <!-- 1. DASHBOARD -->
          <div v-else-if="page === 'dashboard'">
            <div class="row g-3 mb-4">
              <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3">
                  <small class="text-muted text-uppercase fw-bold">Active Role</small>
                  <h4 class="fw-bold mt-1 mb-0">{{ roleLabel(user.role) }}</h4>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3">
                  <small class="text-muted text-uppercase fw-bold">Unread Alerts</small>
                  <h4 class="fw-bold text-primary mt-1 mb-0">{{ unreadCount }}</h4>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3">
                  <small class="text-muted text-uppercase fw-bold">Clinic Doctors</small>
                  <h4 class="fw-bold text-info mt-1 mb-0">{{ (publicData.doctors || []).length }}</h4>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card border-0 shadow-sm p-3">
                  <small class="text-muted text-uppercase fw-bold">Currency</small>
                  <h4 class="fw-bold text-success mt-1 mb-0">BDT (Tk)</h4>
                </div>
              </div>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Quick Navigation</h6>
              <div class="d-flex flex-wrap gap-2">
                <button
                  v-for="item in flatNav.filter(i => i.id !== 'dashboard')"
                  :key="item.id"
                  class="btn btn-outline-primary btn-sm"
                  @click="switchPage(item.id)"
                >
                  {{ item.label }}
                </button>
              </div>
            </div>
          </div>

          <!-- 2. PATIENTS -->
          <div v-else-if="page === 'patients'">
            <div class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">Register New Patient (Customer ID)</h6>
              <form class="row g-2" @submit.prevent="createPatient">
                <div class="col-md-3"><input v-model="forms.patient.name" class="form-control form-control-sm" placeholder="Full Name *" required /></div>
                <div class="col-md-1"><input v-model.number="forms.patient.age" type="number" min="1" max="120" class="form-control form-control-sm" placeholder="Age *" required /></div>
                <div class="col-md-2">
                  <select v-model="forms.patient.gender" class="form-select form-select-sm">
                    <option>Male</option><option>Female</option><option>Other</option>
                  </select>
                </div>
                <div class="col-md-2"><input v-model="forms.patient.phone" class="form-control form-control-sm" placeholder="Phone *" required /></div>
                <div class="col-md-3"><input v-model="forms.patient.address" class="form-control form-control-sm" placeholder="Address *" required /></div>
                <div class="col-md-1"><button class="btn btn-primary btn-sm w-100">Add</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Registered Patients ({{ (moduleData.patients || []).length }})</h6>
                <input v-model="searchQ" @keyup.enter="refreshModule" class="form-control form-control-sm w-25" placeholder="Search name, ID, phone..." />
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Customer ID</th><th>Name</th><th>Age / Gender</th><th>Phone</th><th>Address</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="p in (moduleData.patients || [])" :key="p.id">
                      <td><span class="badge bg-secondary">{{ p.code }}</span></td>
                      <td class="fw-semibold">{{ p.name }}</td>
                      <td>{{ p.age }} / {{ p.gender }}</td>
                      <td>{{ p.phone }}</td>
                      <td>{{ p.address }}</td>
                    </tr>
                    <tr v-if="!(moduleData.patients || []).length"><td colspan="5" class="text-center text-muted py-3">No patients found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 3. APPOINTMENTS -->
          <div v-else-if="page === 'appointments'">
            <div v-if="user.role === 'receptionist'" class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">Book Appointment (Token-Stacked)</h6>
              <form class="row g-2" @submit.prevent="createAppointment">
                <div class="col-md-3">
                  <select v-model.number="forms.apt.patient_id" class="form-select form-select-sm" required>
                    <option value="">Select Patient *</option>
                    <option v-for="p in helperData.patients" :key="p.id" :value="p.id">{{ p.code }} — {{ p.name }}</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <select v-model.number="forms.apt.doctor_id" class="form-select form-select-sm" required>
                    <option value="">Select Doctor *</option>
                    <option v-for="d in (publicData.doctors || [])" :key="d.id" :value="d.id">{{ d.name }} (Tk {{ d.consultation_fee_tk }})</option>
                  </select>
                </div>
                <div class="col-md-2"><input v-model="forms.apt.appointment_date" type="date" class="form-control form-control-sm" required /></div>
                <div class="col-md-2">
                  <select v-model="forms.apt.time_slot" class="form-select form-select-sm">
                    <option>09:00 AM - 12:00 PM</option>
                    <option>04:00 PM - 07:00 PM</option>
                    <option>07:00 PM - 10:00 PM</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <select v-model="forms.apt.visit_type" class="form-select form-select-sm">
                    <option value="normal_visit">Normal Visit</option>
                    <option value="report_showing">Report Showing (0 Tk)</option>
                  </select>
                </div>
                <div class="col-md-10"><input v-model="forms.apt.probable_cause" class="form-control form-control-sm" placeholder="Probable cause / symptoms *" required /></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Book Token</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Appointments ({{ (moduleData.appointments || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Code / Token</th><th>Patient</th><th>Doctor</th><th>Date &amp; Slot</th><th>Type</th><th>Fee (Tk)</th><th>Payment</th><th>Status</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="a in (moduleData.appointments || [])" :key="a.id">
                      <td><strong>{{ a.code }}</strong> <span class="badge bg-dark">#{{ a.token_number }}</span></td>
                      <td>{{ a.patient?.name }} <small class="text-muted d-block">{{ a.patient?.code }}</small></td>
                      <td>{{ a.doctor?.name }}</td>
                      <td>{{ a.appointment_date }} <small class="text-muted d-block">{{ a.time_slot }}</small></td>
                      <td><span class="badge bg-light text-dark border">{{ a.visit_type === 'report_showing' ? 'Report (0 Tk)' : 'Normal' }}</span></td>
                      <td>Tk {{ a.paid_amount_tk || a.fee_tk }}</td>
                      <td><span :class="['badge', a.payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark']">{{ a.payment_status }}</span></td>
                      <td><span :class="['badge', a.status === 'visited' ? 'bg-info' : 'bg-secondary']">{{ a.status }}</span></td>
                      <td>
                        <button v-if="user.role === 'accountant' && a.payment_status !== 'paid'" class="btn btn-success btn-sm" @click="payAppointment(a)">Mark Paid</button>
                        <button v-if="user.role === 'doctor' && a.status !== 'visited'" class="btn btn-primary btn-sm" @click="visitAppointment(a)">Mark Visited</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.appointments || []).length"><td colspan="9" class="text-center text-muted py-3">No appointments found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 4. LAB ORDERS & REPORTS -->
          <div v-else-if="page === 'lab_orders'">
            <div v-if="user.role === 'doctor'" class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">Prescribe Diagnostic Lab Test (Visited Patients Only)</h6>
              <form class="row g-2" @submit.prevent="createLabOrder">
                <div class="col-md-4">
                  <select v-model.number="forms.labOrder.patient_id" class="form-select form-select-sm" required>
                    <option value="">Select Patient *</option>
                    <option v-for="a in helperData.visitedPatients" :key="a.id" :value="a.id">{{ a.code }} — {{ a.name }}</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <select v-model="forms.labOrder.template_key" class="form-select form-select-sm" required>
                    <option value="">Select Diagnostic Test *</option>
                    <option v-for="t in (publicData.lab_catalog || [])" :key="t.template_key" :value="t.template_key">{{ t.name }} (Tk {{ t.price_tk }})</option>
                  </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Prescribe Test</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Lab Orders &amp; Reports ({{ (moduleData.orders || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Order ID</th><th>Patient</th><th>Test</th><th>Price (Tk)</th><th>Payment</th><th>Lab Status</th><th>Report</th><th>Delivery</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="o in (moduleData.orders || [])" :key="o.id">
                      <td><strong>{{ o.code }}</strong></td>
                      <td>{{ o.patient?.name }} <small class="text-muted d-block">{{ o.patient?.code }}</small></td>
                      <td>{{ o.test_name }}</td>
                      <td>Tk {{ o.paid_amount_tk || o.price_tk }}</td>
                      <td><span :class="['badge', o.payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark']">{{ o.payment_status }}</span></td>
                      <td><span :class="['badge', o.lab_status === 'done' ? 'bg-info' : 'bg-secondary']">{{ o.lab_status }}</span></td>
                      <td><span :class="['badge', o.report_uploaded ? 'bg-success' : 'bg-light text-dark border']">{{ o.report_uploaded ? 'Uploaded' : 'Pending' }}</span></td>
                      <td><span :class="['badge', o.delivery_status === 'delivered' ? 'bg-success' : 'bg-secondary']">{{ o.delivery_status }}</span></td>
                      <td class="d-flex gap-1 flex-wrap">
                        <button v-if="user.role === 'accountant' && o.payment_status !== 'paid'" class="btn btn-success btn-sm" @click="payLabOrder(o)">Mark Paid</button>
                        <button v-if="user.role === 'lab_staff' && o.lab_status !== 'done'" class="btn btn-info btn-sm text-white" @click="markLabDone(o)">Mark Done</button>
                        <button v-if="user.role === 'lab_staff' && o.lab_status === 'done' && !o.report_uploaded" class="btn btn-primary btn-sm" @click="uploadLabReport(o)">Upload Report</button>
                        <button v-if="user.role === 'receptionist' && o.report_uploaded && o.delivery_status !== 'delivered'" class="btn btn-success btn-sm" @click="deliverLabReport(o)">Deliver</button>
                        <button v-if="o.report_uploaded" class="btn btn-outline-secondary btn-sm" @click="printSimple('Lab Report — ' + o.code, `${o.test_name}\nPatient: ${o.patient?.name} (${o.patient?.code})\nResults:\n${JSON.stringify(o.report_values, null, 2)}`)">Print</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.orders || []).length"><td colspan="9" class="text-center text-muted py-3">No lab orders yet.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 5. PRESCRIPTIONS -->
          <div v-else-if="page === 'prescriptions'">
            <div v-if="user.role === 'doctor'" class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">Write Prescription (Visited Patients Only)</h6>
              <form class="row g-2" @submit.prevent="createPrescription">
                <div class="col-md-3">
                  <select v-model.number="forms.rx.patient_id" class="form-select form-select-sm" required>
                    <option value="">Select Visited Patient *</option>
                    <option v-for="p in helperData.visitedPatients" :key="p.id" :value="p.id">{{ p.code }} — {{ p.name }}</option>
                  </select>
                </div>
                <div class="col-md-3"><input v-model="forms.rx.medicine" class="form-control form-control-sm" placeholder="Medicine Name *" required /></div>
                <div class="col-md-2"><input v-model="forms.rx.dose" class="form-control form-control-sm" placeholder="Dose (1+0+1) *" required /></div>
                <div class="col-md-2"><input v-model="forms.rx.duration" class="form-control form-control-sm" placeholder="Duration (7 days) *" required /></div>
                <div class="col-md-2">
                  <select v-model="forms.rx.meal" class="form-select form-select-sm">
                    <option>After Meal</option><option>Before Meal</option>
                  </select>
                </div>
                <div class="col-md-10"><input v-model="forms.rx.advice" class="form-control form-control-sm" placeholder="Clinical advice / follow-up note" /></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Issue Rx</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Issued Prescriptions ({{ (moduleData.prescriptions || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Rx Code</th><th>Patient</th><th>Date</th><th>Medicines</th><th>Advice</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="rx in (moduleData.prescriptions || [])" :key="rx.id">
                      <td><strong>{{ rx.code }}</strong></td>
                      <td>{{ rx.patient?.name }}</td>
                      <td>{{ rx.prescription_date }}</td>
                      <td>
                        <div v-for="(it, idx) in (rx.items || [])" :key="idx" class="small">
                          {{ it.medicine }} — {{ it.dose }} ({{ it.meal }}, {{ it.duration }})
                        </div>
                      </td>
                      <td>{{ rx.advice || '—' }}</td>
                      <td>
                        <button class="btn btn-outline-primary btn-sm" @click="printSimple('Prescription — ' + rx.code, `Patient: ${rx.patient?.name}\nDoctor: ${rx.doctor?.name}\nDate: ${rx.prescription_date}\n\nMedicines:\n` + (rx.items || []).map(i => `- ${i.medicine} | ${i.dose} | ${i.meal} | ${i.duration}`).join('\n') + `\n\nAdvice: ${rx.advice || ''}`)">Print</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.prescriptions || []).length"><td colspan="6" class="text-center text-muted py-3">No prescriptions issued yet.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 6. MEDICINE CATALOG -->
          <div v-else-if="page === 'medicines'">
            <div class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">{{ user.role === 'doctor' ? 'Propose New Medicine' : 'Add Medicine to Catalog' }}</h6>
              <form class="row g-2" @submit.prevent="createMedicine">
                <div class="col-md-4"><input v-model="forms.med.name" class="form-control form-control-sm" placeholder="Brand Name (e.g. Napa 500mg) *" required /></div>
                <div class="col-md-4"><input v-model="forms.med.generic_name" class="form-control form-control-sm" placeholder="Generic Name (e.g. Paracetamol) *" required /></div>
                <div class="col-md-2"><input v-model="forms.med.unit" class="form-control form-control-sm" placeholder="Unit (Tablet) *" required /></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Add Medicine</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Medicine Catalog ({{ (moduleData.medicines || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Code</th><th>Brand Name</th><th>Generic Name</th><th>Unit</th><th>Status</th><th v-if="user.role === 'administrator'">Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="m in (moduleData.medicines || [])" :key="m.id">
                      <td><span class="badge bg-secondary">{{ m.code }}</span></td>
                      <td class="fw-semibold">{{ m.name }}</td>
                      <td>{{ m.generic_name }}</td>
                      <td>{{ m.unit }}</td>
                      <td><span :class="['badge', m.status === 'active' ? 'bg-success' : 'bg-warning text-dark']">{{ m.status }}</span></td>
                      <td v-if="user.role === 'administrator'" class="d-flex gap-1">
                        <button v-if="m.status !== 'active'" class="btn btn-success btn-sm" @click="approveMedicine(m)">Approve</button>
                        <button class="btn btn-outline-danger btn-sm" @click="deleteMedicine(m)">Delete</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.medicines || []).length"><td colspan="6" class="text-center text-muted py-3">No medicines found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 7. DOCTOR EARNINGS -->
          <div v-else-if="page === 'doctor_earnings'">
            <div class="d-flex gap-2 mb-3">
              <button v-for="p in ['day', 'week', 'month']" :key="p" :class="['btn btn-sm', earningsPeriod === p ? 'btn-primary' : 'btn-outline-primary']" @click="earningsPeriod = p; refreshModule()">
                This {{ p.charAt(0).toUpperCase() + p.slice(1) }}
              </button>
            </div>
            <div class="row g-3">
              <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted fw-bold">CONSULTATIONS</small><h4 class="fw-bold mt-1">{{ moduleData.consultations || 0 }}</h4><small class="text-muted">{{ moduleData.clinic_days_attended || 0 }} clinic days</small></div></div>
              <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted fw-bold">FEE SHARE ({{ moduleData.fee_share_percent || 80 }}%)</small><h4 class="fw-bold text-primary mt-1">Tk {{ moduleData.fee_share_tk || 0 }}</h4></div></div>
              <div class="col-md-3"><div class="card border-0 shadow-sm p-3"><small class="text-muted fw-bold">TEST COMMISSION ({{ moduleData.test_commission_percent || 0 }}%)</small><h4 class="fw-bold text-info mt-1">Tk {{ moduleData.test_commission_tk || 0 }}</h4><small class="text-muted">{{ moduleData.test_count || 0 }} paid tests</small></div></div>
              <div class="col-md-3"><div class="card border-0 shadow-sm p-3 bg-success text-white"><small class="fw-bold">TOTAL EARNINGS</small><h4 class="fw-bold mt-1">Tk {{ moduleData.total_earnings_tk || 0 }}</h4></div></div>
            </div>
          </div>

          <!-- 8. RECORDS OF PAYMENT -->
          <div v-else-if="page === 'payments'">
            <div class="row g-3 mb-4">
              <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><small class="text-muted fw-bold">TOTAL TRANSACTIONS</small><h4 class="fw-bold mt-1 mb-0">{{ moduleData.total_count || 0 }}</h4></div></div>
              <div class="col-md-4"><div class="card border-0 shadow-sm p-3"><small class="text-muted fw-bold">TOTAL AMOUNT (BDT)</small><h4 class="fw-bold text-success mt-1 mb-0">Tk {{ moduleData.total_tk || 0 }}</h4></div></div>
              <div class="col-md-4 d-flex align-items-center justify-content-end">
                <button class="btn btn-outline-primary btn-sm" @click="windowPrint">Print Payment Ledger</button>
              </div>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <div class="d-flex flex-wrap gap-2 mb-3">
                <select v-model="paymentFilter.category" @change="refreshModule" class="form-select form-select-sm w-auto">
                  <option value="all">All Categories</option>
                  <option value="consulting_fee">Consulting Fee</option>
                  <option value="test_payment">Test Payment</option>
                  <option value="salary">Salary</option>
                </select>
                <select v-model="paymentFilter.period" @change="refreshModule" class="form-select form-select-sm w-auto">
                  <option value="all">All Time</option>
                  <option value="day">Today</option>
                  <option value="week">Last 7 Days</option>
                  <option value="month">This Month</option>
                </select>
              </div>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Ref</th><th>Date</th><th>Category</th><th>Party</th><th>Description</th><th>Method</th><th class="text-end">Amount (Tk)</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="p in (moduleData.payments || [])" :key="p.id">
                      <td><strong>{{ p.reference_code }}</strong></td>
                      <td>{{ p.payment_date }}</td>
                      <td><span class="badge bg-light text-dark border">{{ p.category }}</span></td>
                      <td>{{ p.party_label }}</td>
                      <td>{{ p.description }}</td>
                      <td>{{ p.method }}</td>
                      <td class="text-end fw-bold">Tk {{ p.amount_tk }}</td>
                    </tr>
                    <tr v-if="!(moduleData.payments || []).length"><td colspan="7" class="text-center text-muted py-3">No payment records found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 9. SALARY MANAGEMENT -->
          <div v-else-if="page === 'salaries'">
            <div v-if="user.role === 'hr'" class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">Request Monthly Salary Grant</h6>
              <form class="row g-2" @submit.prevent="createSalaryRequest">
                <div class="col-md-2"><input v-model="forms.salary.payroll_month" type="month" class="form-control form-control-sm" required /></div>
                <div class="col-md-2">
                  <select v-model="forms.salary.staff_type" class="form-select form-select-sm">
                    <option value="system">System Staff</option>
                    <option value="non_system">Non-System Staff</option>
                  </select>
                </div>
                <div class="col-md-3">
                  <select v-model.number="forms.salary.target_id" class="form-select form-select-sm" required>
                    <option value="">Select Employee *</option>
                    <option v-for="u in (forms.salary.staff_type === 'system' ? (moduleData.system_users || []) : (moduleData.non_system_users || []))" :key="u.id" :value="u.id">
                      {{ u.name }} (Tk {{ u.base_salary_tk ?? u.monthly_salary_tk }})
                    </option>
                  </select>
                </div>
                <div class="col-md-2"><input v-model.number="forms.salary.deduction_tk" type="number" min="0" class="form-control form-control-sm" placeholder="Deduction (Tk)" /></div>
                <div class="col-md-2"><input v-model="forms.salary.deduction_reason" class="form-control form-control-sm" placeholder="Deduction reason" /></div>
                <div class="col-md-1"><button class="btn btn-primary btn-sm w-100">Send</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Salary Requests ({{ (moduleData.salary_requests || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Month</th><th>Employee</th><th>Role</th><th>Base (Tk)</th><th>Deduction</th><th>Net (Tk)</th><th>Status</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="sr in (moduleData.salary_requests || [])" :key="sr.id">
                      <td>{{ sr.payroll_month }}</td>
                      <td class="fw-semibold">{{ sr.employee_name }}</td>
                      <td>{{ sr.role_label }}</td>
                      <td>Tk {{ sr.base_salary_tk }}</td>
                      <td>Tk {{ sr.deduction_tk }} <small v-if="sr.deduction_reason" class="text-muted d-block">{{ sr.deduction_reason }}</small></td>
                      <td class="fw-bold">Tk {{ sr.net_salary_tk }}</td>
                      <td><span :class="['badge', sr.status === 'paid' ? 'bg-success' : sr.status === 'approved' ? 'bg-info' : sr.status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark']">{{ sr.status }}</span></td>
                      <td class="d-flex gap-1">
                        <button v-if="user.role === 'administrator' && sr.status === 'pending_admin'" class="btn btn-success btn-sm" @click="decideSalary(sr, 'approved')">Approve</button>
                        <button v-if="user.role === 'administrator' && sr.status === 'pending_admin'" class="btn btn-outline-danger btn-sm" @click="decideSalary(sr, 'rejected')">Reject</button>
                        <button v-if="user.role === 'accountant' && sr.status === 'approved'" class="btn btn-primary btn-sm" @click="paySalary(sr, 'Cash')">Pay Cash</button>
                        <button v-if="user.role === 'accountant' && sr.status === 'approved'" class="btn btn-outline-primary btn-sm" @click="paySalary(sr, 'Bank')">Pay Bank</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.salary_requests || []).length"><td colspan="8" class="text-center text-muted py-3">No salary requests yet.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 10. TEST PRICING & COMMISSION % -->
          <div v-else-if="page === 'lab_catalog'">
            <div class="row g-4">
              <div class="col-lg-7">
                <div class="card border-0 shadow-sm p-4">
                  <h6 class="fw-bold mb-3">Diagnostic Test Prices (Tk)</h6>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                      <thead class="table-light"><tr><th>Test</th><th>Category</th><th style="width:130px;">Price (Tk)</th><th>Action</th></tr></thead>
                      <tbody>
                        <tr v-for="t in (moduleData.tests || [])" :key="t.id">
                          <td class="fw-semibold">{{ t.name }}</td>
                          <td><span class="badge bg-light text-dark border">{{ t.category }}</span></td>
                          <td><input v-model.number="t.price_tk" type="number" min="0" class="form-control form-control-sm" /></td>
                          <td><button class="btn btn-primary btn-sm" @click="updateTestPrice(t)">Save</button></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div class="col-lg-5">
                <div class="card border-0 shadow-sm p-4">
                  <h6 class="fw-bold mb-3">Doctor Test Commission %</h6>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                      <thead class="table-light"><tr><th>Doctor</th><th style="width:110px;">Comm %</th><th>Action</th></tr></thead>
                      <tbody>
                        <tr v-for="d in (moduleData.doctors || [])" :key="d.id">
                          <td class="fw-semibold">{{ d.name }} <small class="text-muted d-block">Fee: Tk {{ d.consultation_fee_tk }}</small></td>
                          <td><input v-model.number="d.test_commission_percent" type="number" min="0" max="50" class="form-control form-control-sm" /></td>
                          <td><button class="btn btn-primary btn-sm" @click="updateDoctorCommission(d)">Save</button></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 11. USERS & APPROVALS -->
          <div v-else-if="page === 'users'">
            <div class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">System Users ({{ (moduleData.system_users || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Code</th><th>Name &amp; Email</th><th>Role</th><th>Phone</th><th>Salary / Fee</th><th>Status</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="u in (moduleData.system_users || [])" :key="u.id">
                      <td><span class="badge bg-secondary">{{ u.code }}</span></td>
                      <td><strong>{{ u.name }}</strong> <small class="text-muted d-block">{{ u.email }}</small></td>
                      <td><span class="badge bg-info text-dark">{{ roleLabel(u.role) }}</span></td>
                      <td>{{ u.phone }}</td>
                      <td>{{ u.role === 'doctor' ? `Fee: Tk ${u.consultation_fee_tk} (${u.consultation_fee_share_percent ?? 80}%)` : `Tk ${u.monthly_salary_tk || 0}/mo` }}</td>
                      <td><span :class="['badge', u.approval_status === 'active' ? 'bg-success' : 'bg-warning text-dark']">{{ u.approval_status }}</span></td>
                      <td class="d-flex gap-1">
                        <button v-if="user.role === 'administrator' && u.approval_status !== 'active'" class="btn btn-success btn-sm" @click="approveSystemUser(u, 'approved')">Approve</button>
                        <button v-if="user.role === 'administrator' && u.approval_status !== 'active'" class="btn btn-outline-danger btn-sm" @click="approveSystemUser(u, 'rejected')">Reject</button>
                        <button v-if="['administrator', 'hr'].includes(user.role) && u.role !== 'administrator'" class="btn btn-outline-danger btn-sm" @click="deleteSystemUser(u)">Delete</button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Non-System Staff ({{ (moduleData.non_system_users || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Code</th><th>Name</th><th>Role</th><th>Phone</th><th>Salary (Tk/mo)</th><th>Status</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="n in (moduleData.non_system_users || [])" :key="n.id">
                      <td><span class="badge bg-secondary">{{ n.code }}</span></td>
                      <td class="fw-semibold">{{ n.name }}</td>
                      <td>{{ n.role }}</td>
                      <td>{{ n.phone }}</td>
                      <td>Tk {{ n.monthly_salary_tk }}</td>
                      <td><span :class="['badge', n.approval_status === 'active' ? 'bg-success' : 'bg-warning text-dark']">{{ n.approval_status }}</span></td>
                      <td class="d-flex gap-1">
                        <button v-if="user.role === 'hr' && n.approval_status !== 'active'" class="btn btn-success btn-sm" @click="approveNonSystemUser(n, 'approved')">Approve</button>
                        <button v-if="user.role === 'hr' && n.approval_status !== 'active'" class="btn btn-outline-danger btn-sm" @click="approveNonSystemUser(n, 'rejected')">Reject</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.non_system_users || []).length"><td colspan="7" class="text-center text-muted py-3">No non-system staff found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 12. LEAVE & AVAILABILITY -->
          <div v-else-if="page === 'leaves'">
            <div class="card border-0 shadow-sm p-4 mb-4">
              <h6 class="fw-bold mb-3">{{ user.role === 'doctor' ? 'Mark Leave / Availability Date' : 'Apply for Leave' }}</h6>
              <form class="row g-2" @submit.prevent="submitLeave">
                <div class="col-md-3"><input v-model="forms.leave.leave_date" type="date" class="form-control form-control-sm" required /></div>
                <div v-if="user.role === 'doctor'" class="col-md-3">
                  <select v-model="forms.leave.mode" class="form-select form-select-sm">
                    <option value="leave">Mark On Leave</option>
                    <option value="available">Mark Available</option>
                  </select>
                </div>
                <div v-else class="col-md-7"><input v-model="forms.leave.reason" class="form-control form-control-sm" placeholder="Reason for leave *" required /></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Submit</button></div>
              </form>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Leave Records ({{ (moduleData.leaves || []).length }})</h6>
              <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr><th>Applicant</th><th>Role</th><th>Date</th><th>Reason</th><th>Status</th><th>Action</th></tr>
                  </thead>
                  <tbody>
                    <tr v-for="lv in (moduleData.leaves || [])" :key="lv.id">
                      <td class="fw-semibold">{{ lv.applicant_name }}</td>
                      <td>{{ roleLabel(lv.applicant_role) }}</td>
                      <td>{{ lv.leave_date }}</td>
                      <td>{{ lv.reason }}</td>
                      <td><span :class="['badge', lv.status === 'approved' ? 'bg-success' : lv.status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark']">{{ lv.status }}</span></td>
                      <td class="d-flex gap-1">
                        <button v-if="lv.status === 'pending' && lv.approver_role === user.role" class="btn btn-success btn-sm" @click="decideLeave(lv, 'approved')">Approve</button>
                        <button v-if="lv.status === 'pending' && lv.approver_role === user.role" class="btn btn-outline-danger btn-sm" @click="decideLeave(lv, 'rejected')">Reject</button>
                      </td>
                    </tr>
                    <tr v-if="!(moduleData.leaves || []).length"><td colspan="6" class="text-center text-muted py-3">No leave applications found.</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 13. ADMIN EXTRAS: DEPARTMENTS, HOLIDAYS & AUDIT -->
          <div v-else-if="page === 'admin_extras'">
            <div class="row g-4 mb-4">
              <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                  <h6 class="fw-bold mb-3">Departments ({{ (moduleData.departments || []).length }})</h6>
                  <form class="row g-2 mb-3" @submit.prevent="addDepartment">
                    <div class="col-4"><input v-model="forms.dept.code" class="form-control form-control-sm" placeholder="Code (CARD)" required /></div>
                    <div class="col-6"><input v-model="forms.dept.name" class="form-control form-control-sm" placeholder="Department Name" required /></div>
                    <div class="col-2"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                  </form>
                  <ul class="list-group list-group-flush small">
                    <li v-for="d in (moduleData.departments || [])" :key="d.id" class="list-group-item d-flex justify-content-between align-items-center px-0">
                      <span><strong>{{ d.code }}</strong> — {{ d.name }}</span>
                      <button class="btn btn-outline-danger btn-sm py-0" @click="deleteDepartment(d)">Delete</button>
                    </li>
                  </ul>
                </div>
              </div>
              <div class="col-lg-6">
                <div class="card border-0 shadow-sm p-4 h-100">
                  <h6 class="fw-bold mb-3">Clinic Holidays ({{ (moduleData.holidays || []).length }})</h6>
                  <form class="row g-2 mb-3" @submit.prevent="addHoliday">
                    <div class="col-4"><input v-model="forms.holiday.holiday_date" type="date" class="form-control form-control-sm" required /></div>
                    <div class="col-6"><input v-model="forms.holiday.title" class="form-control form-control-sm" placeholder="Holiday Title" required /></div>
                    <div class="col-2"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                  </form>
                  <ul class="list-group list-group-flush small">
                    <li v-for="h in (moduleData.holidays || [])" :key="h.id" class="list-group-item px-0">
                      <strong>{{ h.holiday_date }}</strong> — {{ h.title }}
                    </li>
                    <li v-if="!(moduleData.holidays || []).length" class="list-group-item text-muted px-0">No holidays added.</li>
                  </ul>
                </div>
              </div>
            </div>
            <div class="card border-0 shadow-sm p-4">
              <h6 class="fw-bold mb-3">Recent Audit Logs</h6>
              <div class="table-responsive" style="max-height: 360px;">
                <table class="table table-sm align-middle mb-0 small">
                  <thead class="table-light"><tr><th>Action</th><th>Details</th><th>Time</th></tr></thead>
                  <tbody>
                    <tr v-for="log in (moduleData.audit_logs || [])" :key="log.id">
                      <td><span class="badge bg-light text-dark border">{{ log.action }}</span></td>
                      <td>{{ log.details }}</td>
                      <td class="text-muted">{{ (log.created_at || '').slice(0, 19).replace('T', ' ') }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 14. NOTIFICATIONS -->
          <div v-else-if="page === 'notifications'">
            <div class="card border-0 shadow-sm p-4">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Notifications ({{ (moduleData.notifications || []).length }})</h6>
                <button class="btn btn-outline-primary btn-sm" @click="markAllRead">Mark All Read</button>
              </div>
              <div v-for="n in (moduleData.notifications || [])" :key="n.id" :class="['p-3 rounded mb-2 border', n.is_read ? 'bg-white' : 'bg-info-subtle border-info']">
                <div class="fw-bold small">{{ n.title }}</div>
                <div class="small text-muted">{{ n.message }}</div>
              </div>
              <div v-if="!(moduleData.notifications || []).length" class="text-center text-muted py-3">No notifications yet.</div>
            </div>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import axios from 'axios';
import HomePage from './components/HomePage.vue';
import LoginPage from './components/LoginPage.vue';

const surface = ref('home');
const user = ref(null);
const page = ref('dashboard');
const loading = ref(false);
const searchQ = ref('');
const earningsPeriod = ref('month');
const paymentFilter = reactive({ category: 'all', period: 'all' });
const toast = reactive({ text: '', type: 'success' });

const publicData = ref({ settings: {}, doctors: [], lab_catalog: [] });
const notifications = ref([]);
const moduleData = ref({});
const helperData = reactive({ patients: [], visitedPatients: [] });

const today = new Date().toISOString().slice(0, 10);
const forms = reactive({
  patient: { name: '', age: 30, gender: 'Male', phone: '', address: '' },
  apt: { patient_id: '', doctor_id: '', department_id: 1, appointment_date: today, time_slot: '09:00 AM - 12:00 PM', visit_type: 'normal_visit', probable_cause: '' },
  labOrder: { patient_id: '', template_key: '' },
  rx: { patient_id: '', medicine: '', dose: '1+0+1', meal: 'After Meal', stomach: 'Full Stomach', duration: '7 days', advice: '' },
  med: { name: '', generic_name: '', unit: 'Tablet' },
  salary: { payroll_month: today.slice(0, 7), staff_type: 'system', target_id: '', deduction_tk: 0, deduction_reason: '' },
  leave: { leave_date: today, reason: '', mode: 'leave' },
  dept: { code: '', name: '' },
  holiday: { holiday_date: today, title: '' },
});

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
const flatNav = computed(() => filteredNav.value.flatMap(g => g.items));
const pageTitle = computed(() => flatNav.value.find(i => i.id === page.value)?.label || page.value.replace(/_/g, ' '));
const unreadCount = computed(() => notifications.value.filter(n => !n.is_read).length);

function notify(text, type = 'success') {
  toast.text = text;
  toast.type = type;
}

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
  searchQ.value = '';
  toast.text = '';
  await refreshModule();
}

async function refreshModule() {
  const map = {
    patients: `/api/patients?q=${encodeURIComponent(searchQ.value)}`,
    appointments: '/api/appointments',
    lab_orders: '/api/lab-orders',
    prescriptions: '/api/prescriptions',
    medicines: '/api/medicines',
    doctor_earnings: `/api/doctor/earnings?period=${earningsPeriod.value}`,
    payments: `/api/payments?category=${paymentFilter.category}&period=${paymentFilter.period}`,
    salaries: '/api/salaries',
    lab_catalog: '/api/lab-catalog',
    users: '/api/users',
    leaves: '/api/leaves',
    notifications: '/api/notifications',
    admin_extras: '/api/admin/extras',
  };
  if (!map[page.value]) return;
  loading.value = true;
  try {
    const { data } = await axios.get(map[page.value]);
    moduleData.value = data;
    if (page.value === 'notifications') notifications.value = data.notifications || [];
    if (page.value === 'appointments' && user.value.role === 'receptionist') {
      const pRes = await axios.get('/api/patients');
      helperData.patients = pRes.data.patients || [];
    }
    if (['lab_orders', 'prescriptions'].includes(page.value) && user.value.role === 'doctor') {
      const aRes = await axios.get('/api/appointments');
      const seen = new Map();
      (aRes.data.appointments || []).filter(a => a.status === 'visited' && a.patient).forEach(a => seen.set(a.patient.id, a.patient));
      helperData.visitedPatients = Array.from(seen.values());
    }
  } catch (e) {
    notify(e.response?.data?.message || 'Failed to load data', 'error');
  } finally {
    loading.value = false;
  }
}

async function runAction(fn, successMsg) {
  try {
    await fn();
    notify(successMsg);
    await refreshModule();
    await fetchNotifications();
  } catch (e) {
    notify(e.response?.data?.message || 'Action failed', 'error');
  }
}

const createPatient = () => runAction(async () => {
  await axios.post('/api/patients', forms.patient);
  forms.patient = { name: '', age: 30, gender: 'Male', phone: '', address: '' };
}, 'Patient registered.');

const createAppointment = () => runAction(async () => {
  const doc = (publicData.value.doctors || []).find(d => d.id === forms.apt.doctor_id);
  await axios.post('/api/appointments', { ...forms.apt, department_id: doc?.department_id || 1 });
  forms.apt.probable_cause = '';
}, 'Appointment booked.');

const payAppointment = (a) => runAction(() => axios.post(`/api/appointments/${a.id}/pay`, { method: 'Cash', deduction_tk: 0 }), `${a.code} marked PAID.`);
const visitAppointment = (a) => runAction(() => axios.post(`/api/appointments/${a.id}/visited`), `${a.code} marked Visited.`);

const createLabOrder = () => runAction(async () => {
  await axios.post('/api/lab-orders', { patient_id: forms.labOrder.patient_id, template_keys: [forms.labOrder.template_key] });
  forms.labOrder.template_key = '';
}, 'Lab test prescribed.');

const payLabOrder = (o) => runAction(() => axios.post(`/api/lab-orders/${o.id}/pay`, { method: 'Cash', deduction_tk: 0 }), `${o.code} marked PAID.`);
const markLabDone = (o) => runAction(() => axios.post(`/api/lab-orders/${o.id}/lab-status`, { lab_status: 'done' }), `${o.code} marked Done.`);
const uploadLabReport = (o) => runAction(() => axios.post(`/api/lab-orders/${o.id}/report`, { report_values: { result: 'Normal / Within Reference Range', verified_by: user.value.name, date: today } }), `Report uploaded for ${o.code}.`);
const deliverLabReport = (o) => runAction(() => axios.post(`/api/lab-orders/${o.id}/deliver`), `${o.code} delivered.`);

const createPrescription = () => runAction(async () => {
  await axios.post('/api/prescriptions', {
    patient_id: forms.rx.patient_id,
    advice: forms.rx.advice,
    items: [{ medicine: forms.rx.medicine, dose: forms.rx.dose, meal: forms.rx.meal, stomach: forms.rx.stomach, duration: forms.rx.duration }],
  });
  forms.rx.medicine = '';
  forms.rx.advice = '';
}, 'Prescription issued.');

const createMedicine = () => runAction(async () => {
  await axios.post('/api/medicines', forms.med);
  forms.med = { name: '', generic_name: '', unit: 'Tablet' };
}, 'Medicine submitted.');
const approveMedicine = (m) => runAction(() => axios.post(`/api/medicines/${m.id}/approve`), `${m.name} approved.`);
const deleteMedicine = (m) => runAction(() => axios.delete(`/api/medicines/${m.id}`), `${m.name} deleted.`);

const createSalaryRequest = () => runAction(() => axios.post('/api/salaries/request', forms.salary), 'Salary request sent.');
const decideSalary = (sr, status) => runAction(() => axios.post(`/api/salaries/${sr.id}/decide`, { status }), `Salary ${status}.`);
const paySalary = (sr, paid_method) => runAction(() => axios.post(`/api/salaries/${sr.id}/pay`, { paid_method }), `Salary paid via ${paid_method}.`);

const updateTestPrice = (t) => runAction(() => axios.post(`/api/lab-catalog/${t.id}/price`, { price_tk: t.price_tk }), `Updated ${t.name} price.`);
const updateDoctorCommission = (d) => runAction(() => axios.post(`/api/lab-catalog/doctor/${d.id}/commission`, { test_commission_percent: d.test_commission_percent }), `Updated ${d.name} commission.`);

const approveSystemUser = (u, decision) => runAction(() => axios.post(`/api/users/system/${u.id}/approve`, { decision }), `User ${decision}.`);
const deleteSystemUser = (u) => runAction(() => axios.delete(`/api/users/system/${u.id}`), `Deleted ${u.name}.`);
const approveNonSystemUser = (n, decision) => runAction(() => axios.post(`/api/users/non-system/${n.id}/approve`, { decision }), `Staff ${decision}.`);

const submitLeave = () => runAction(async () => {
  await axios.post('/api/leaves', forms.leave);
  forms.leave.reason = '';
}, 'Leave updated.');
const decideLeave = (lv, status) => runAction(() => axios.post(`/api/leaves/${lv.id}/decide`, { status }), `Leave ${status}.`);

const addDepartment = () => runAction(async () => {
  await axios.post('/api/admin/departments', forms.dept);
  forms.dept = { code: '', name: '' };
}, 'Department added.');
const deleteDepartment = (d) => runAction(() => axios.delete(`/api/admin/departments/${d.id}`), 'Department deleted.');
const addHoliday = () => runAction(async () => {
  await axios.post('/api/admin/holidays', forms.holiday);
  forms.holiday.title = '';
}, 'Holiday added.');
const markAllRead = () => runAction(() => axios.post('/api/notifications/read-all'), 'All notifications marked read.');

function windowPrint() {
  window.print();
}

function printSimple(title, body) {
  const w = window.open('', '_blank', 'width=720,height=600');
  if (!w) return;
  w.document.write(`<html><head><title>${title}</title></head><body style="font-family:sans-serif;padding:24px;"><h2>${title}</h2><pre style="white-space:pre-wrap;font-size:14px;">${body}</pre></body></html>`);
  w.document.close();
  w.print();
}

async function logout() {
  try {
    await axios.post('/api/auth/logout');
  } catch (_) {}
  user.value = null;
  notifications.value = [];
  moduleData.value = {};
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

<template>
  <div class="min-vh-100 d-flex align-items-center justify-content-center bg-light p-3">
    <div class="card shadow-sm border-0 rounded-4 p-4 w-100" style="max-width: 440px;">
      <div class="text-center mb-4">
        <span class="badge bg-primary fs-4 px-3 py-2 rounded-3">+</span>
        <h4 class="fw-bold mt-3 mb-1">System Staff Login</h4>
        <p class="text-muted small mb-0">Sign in with your approved Email &amp; Password</p>
      </div>
      <div v-if="error" class="alert alert-danger py-2 small">{{ error }}</div>
      <form @submit.prevent="submit">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Login Email *</label>
          <input v-model="email" type="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Password *</label>
          <input v-model="password" type="password" class="form-control" required>
        </div>
        <button class="btn btn-primary w-100 fw-semibold" :disabled="loading">{{ loading ? 'Signing in...' : 'Sign In' }}</button>
      </form>
      <hr>
      <p class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.7rem;">Quick-Fill Demo Accounts (7 Roles)</p>
      <div class="row g-2">
        <div v-for="acc in demoAccounts" :key="acc.email" class="col-6">
          <button type="button" class="btn btn-outline-secondary btn-sm w-100 text-start" @click="fillAndLogin(acc)">
            <div class="fw-semibold">{{ acc.label }}</div>
            <div class="text-truncate opacity-75" style="font-size: 0.7rem;">{{ acc.email }}</div>
          </button>
        </div>
      </div>
      <div class="text-center mt-3">
        <button type="button" class="btn btn-link btn-sm text-decoration-none" @click="$emit('go-home')">&larr; Back to Home Page</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['logged-in', 'go-home']);
const email = ref('admin@example.com');
const password = ref('Admin@12345');
const error = ref('');
const loading = ref(false);

const demoAccounts = [
  { label: 'Super Admin', email: 'admin@example.com', pass: 'Admin@12345' },
  { label: 'Doctor', email: 'doctor1@example.com', pass: 'Doctor@123' },
  { label: 'HR', email: 'hr@example.com', pass: 'Hr@12345' },
  { label: 'Accountant', email: 'accountant@example.com', pass: 'Accountant@123' },
  { label: 'Lab Staff', email: 'lab@example.com', pass: 'Lab@12345' },
  { label: 'Receptionist', email: 'reception@example.com', pass: 'Reception@123' },
  { label: 'Supervisor', email: 'supervisor@example.com', pass: 'Supervisor@123' },
];

async function submit() {
  error.value = '';
  loading.value = true;
  try {
    const { data } = await axios.post('/api/auth/login', { email: email.value, password: password.value });
    emit('logged-in', data.user);
  } catch (e) {
    error.value = e.response?.data?.message || 'Login failed.';
  } finally {
    loading.value = false;
  }
}

function fillAndLogin(acc) {
  email.value = acc.email;
  password.value = acc.pass;
  submit();
}
</script>

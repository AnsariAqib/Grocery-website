<template>
  <Teleport to="body">
    <Transition name="auth-modal-fade">
      <div
        v-if="isAuthModalOpen"
        class="fl-auth-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="fl-auth-title"
        @click.self="closeAuthModal"
      >
        <div class="fl-auth-card">
          <button
            type="button"
            class="fl-auth-close"
            aria-label="Close login popup"
            @click="closeAuthModal"
          >
            <i class="fa-solid fa-xmark"></i>
          </button>

          <!-- Signed-in Account View -->
          <template v-if="currentUser">
            <div class="fl-auth-hero">
              <div class="fl-auth-avatar">{{ userInitials }}</div>
              <span class="fl-auth-verified">
                <i class="fa-solid fa-circle-check"></i> Signed In
              </span>
              <h2 id="fl-auth-title" class="fl-auth-title">{{ currentUser.name }}</h2>
              <p class="fl-auth-sub">{{ currentUser.email }}</p>
            </div>

            <div class="fl-auth-body">
              <div class="fl-account-summary">
                <div class="fl-account-row">
                  <span>Account Status</span>
                  <strong class="fl-status-active">Active</strong>
                </div>
                <div class="fl-account-row">
                  <span>Storefront</span>
                  <strong>{{ siteName }}</strong>
                </div>
              </div>

              <button
                type="button"
                class="fl-auth-submit fl-auth-logout-btn"
                :disabled="submitting"
                @click="handleLogout"
              >
                <i v-if="submitting" class="fa-solid fa-spinner fa-spin"></i>
                <i v-else class="fa-solid fa-right-from-bracket"></i>
                <span>{{ submitting ? 'Signing out...' : 'Sign Out' }}</span>
              </button>
            </div>
          </template>

          <!-- Guest Login / Register View -->
          <template v-else>
            <div class="fl-auth-hero">
              <div class="fl-auth-icon-badge">
                <i class="fa-solid fa-user-check"></i>
              </div>
              <h2 id="fl-auth-title" class="fl-auth-title">
                {{ activeTab === 'login' ? 'Welcome Back' : 'Create Account' }}
              </h2>
              <p class="fl-auth-sub">
                {{
                  activeTab === 'login'
                    ? 'Sign in to access your orders, saved addresses & faster checkout.'
                    : 'Join us for fresh farm groceries & exclusive member offers.'
                }}
              </p>

              <div class="fl-auth-tabs" role="tablist">
                <button
                  type="button"
                  role="tab"
                  :aria-selected="activeTab === 'login'"
                  class="fl-auth-tab"
                  :class="{ active: activeTab === 'login' }"
                  @click="switchTab('login')"
                >
                  Sign In
                </button>
                <button
                  type="button"
                  role="tab"
                  :aria-selected="activeTab === 'register'"
                  class="fl-auth-tab"
                  :class="{ active: activeTab === 'register' }"
                  @click="switchTab('register')"
                >
                  Register
                </button>
              </div>
            </div>

            <form class="fl-auth-body" autocomplete="off" @submit.prevent="handleSubmit">
              <div v-if="errorMessage" class="fl-auth-alert" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ errorMessage }}</span>
              </div>

              <div v-if="activeTab === 'register'" class="fl-auth-field">
                <label for="fl-auth-name">Full Name</label>
                <div class="fl-auth-input-wrap">
                  <i class="fa-regular fa-user"></i>
                  <input
                    id="fl-auth-name"
                    v-model.trim="form.name"
                    type="text"
                    name="vizora_full_name"
                    placeholder="Enter your full name"
                    autocomplete="off"
                    required
                  >
                </div>
              </div>

              <div class="fl-auth-field">
                <label for="fl-auth-email">Email Address</label>
                <div class="fl-auth-input-wrap">
                  <i class="fa-regular fa-envelope"></i>
                  <input
                    id="fl-auth-email"
                    v-model.trim="form.email"
                    type="email"
                    name="vizora_user_email"
                    placeholder="you@example.com"
                    autocomplete="off"
                    :readonly="!emailUnlocked"
                    @focus="emailUnlocked = true"
                    required
                  >
                </div>
              </div>

              <div class="fl-auth-field">
                <label for="fl-auth-password">Password</label>
                <div class="fl-auth-input-wrap">
                  <i class="fa-solid fa-lock"></i>
                  <input
                    id="fl-auth-password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    name="vizora_user_pass"
                    :placeholder="activeTab === 'register' ? 'Minimum 6 characters' : 'Enter your password'"
                    autocomplete="new-password"
                    :readonly="!passwordUnlocked"
                    @focus="passwordUnlocked = true"
                    required
                  >
                  <button
                    type="button"
                    class="fl-auth-eye"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    @click="showPassword = !showPassword"
                  >
                    <i :class="showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'"></i>
                  </button>
                </div>
              </div>

              <div v-if="activeTab === 'login'" class="fl-auth-meta">
                <label class="fl-auth-remember">
                  <input v-model="form.remember" type="checkbox">
                  <span>Keep me signed in</span>
                </label>
              </div>

              <button type="submit" class="fl-auth-submit" :disabled="submitting">
                <i v-if="submitting" class="fa-solid fa-spinner fa-spin"></i>
                <i v-else :class="activeTab === 'login' ? 'fa-solid fa-arrow-right-to-bracket' : 'fa-solid fa-user-plus'"></i>
                <span>
                  {{
                    submitting
                      ? (activeTab === 'login' ? 'Signing in...' : 'Creating account...')
                      : (activeTab === 'login' ? 'Sign In' : 'Create Account')
                  }}
                </span>
              </button>

              <p class="fl-auth-switch-hint">
                <template v-if="activeTab === 'login'">
                  New here?
                  <button type="button" @click="switchTab('register')">Create an account</button>
                </template>
                <template v-else>
                  Already have an account?
                  <button type="button" @click="switchTab('login')">Sign in</button>
                </template>
              </p>
            </form>
          </template>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { useAuthModal } from '@/composables/useAuthModal';
import { useSite } from '@/composables/useSite';

const page = usePage();
const { siteName } = useSite();
const { isAuthModalOpen, initialTab, closeAuthModal } = useAuthModal();

const activeTab = ref('login');
const showPassword = ref(false);
const submitting = ref(false);
const errorMessage = ref('');
const emailUnlocked = ref(false);
const passwordUnlocked = ref(false);

const form = reactive({
  name: '',
  email: '',
  password: '',
  remember: true,
});

function resetFormFields() {
  form.name = '';
  form.email = '';
  form.password = '';
  errorMessage.value = '';
  showPassword.value = false;
  emailUnlocked.value = false;
  passwordUnlocked.value = false;
}

const currentUser = computed(() => page.props.auth?.user || null);

const userInitials = computed(() => {
  const name = currentUser.value?.name || '';
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'U';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});

watch(isAuthModalOpen, (open) => {
  if (open) {
    activeTab.value = initialTab.value;
    resetFormFields();
  }
});

function switchTab(tab) {
  activeTab.value = tab;
  resetFormFields();
}

async function handleSubmit() {
  errorMessage.value = '';
  submitting.value = true;

  try {
    if (activeTab.value === 'login') {
      await axios.post('/auth/login', {
        email: form.email,
        password: form.password,
        remember: form.remember,
      });
    } else {
      await axios.post('/auth/register', {
        name: form.name,
        email: form.email,
        password: form.password,
      });
    }

    form.password = '';
    router.reload({ only: ['auth'] });
    closeAuthModal();
  } catch (err) {
    const errors = err?.response?.data?.errors;
    if (errors) {
      const firstKey = Object.keys(errors)[0];
      errorMessage.value = errors[firstKey]?.[0] || 'Please check your details and try again.';
    } else {
      errorMessage.value = err?.response?.data?.message || 'Unable to sign in right now. Please try again.';
    }
  } finally {
    submitting.value = false;
  }
}

async function handleLogout() {
  submitting.value = true;
  try {
    await axios.post('/auth/logout');
    router.reload({ only: ['auth'] });
    closeAuthModal();
  } finally {
    submitting.value = false;
  }
}

function onKeyDown(e) {
  if (e.key === 'Escape' && isAuthModalOpen.value) {
    closeAuthModal();
  }
}

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));
</script>

<style scoped>
.fl-auth-backdrop {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(26, 14, 7, 0.56);
  backdrop-filter: blur(6px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  font-family: 'Plus Jakarta Sans', var(--font-main, sans-serif);
}

.fl-auth-card {
  position: relative;
  width: 100%;
  max-width: 430px;
  background: #ffffff;
  border-radius: 22px;
  box-shadow: 0 24px 60px rgba(26, 14, 7, 0.28);
  border: 1px solid #e2ece0;
  overflow: hidden;
}

.fl-auth-close {
  position: absolute;
  top: 14px;
  right: 14px;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  font-size: 16px;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: background-color 0.2s ease, transform 0.2s ease;
  z-index: 2;
}

.fl-auth-close:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

.fl-auth-hero {
  background: linear-gradient(135deg, #1A0E07 0%, #2B160B 60%, #EB6B24 100%);
  color: #ffffff;
  padding: 28px 26px 22px;
  text-align: center;
}

.fl-auth-icon-badge {
  width: 54px;
  height: 54px;
  margin: 0 auto 12px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.16);
  border: 1px solid rgba(255, 255, 255, 0.25);
  display: grid;
  place-items: center;
  font-size: 22px;
  color: #FEF0C7;
}

.fl-auth-avatar {
  width: 64px;
  height: 64px;
  margin: 0 auto 10px;
  border-radius: 50%;
  background: #ffffff;
  color: #1A0E07;
  font-size: 22px;
  font-weight: 800;
  display: grid;
  place-items: center;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.16);
}

.fl-auth-verified {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: rgba(255, 255, 255, 0.18);
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  margin-bottom: 8px;
}

.fl-auth-title {
  margin: 0 0 6px;
  font-size: 23px;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: #ffffff;
}

.fl-auth-sub {
  margin: 0;
  font-size: 13.5px;
  line-height: 1.45;
  color: rgba(255, 255, 255, 0.86);
}

.fl-auth-tabs {
  margin-top: 18px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  background: rgba(0, 0, 0, 0.18);
  padding: 4px;
  border-radius: 12px;
  gap: 4px;
}

.fl-auth-tab {
  border: none;
  background: transparent;
  color: rgba(255, 255, 255, 0.82);
  font-size: 13.5px;
  font-weight: 700;
  padding: 9px 12px;
  border-radius: 9px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.fl-auth-tab.active {
  background: #ffffff;
  color: #1A0E07;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.fl-auth-body {
  padding: 22px 24px 24px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.fl-auth-alert {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  border-radius: 11px;
  padding: 10px 12px;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
}

.fl-auth-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.fl-auth-field label {
  font-size: 13px;
  font-weight: 700;
  color: #1f2937;
}

.fl-auth-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.fl-auth-input-wrap > i {
  position: absolute;
  left: 14px;
  color: #6b7280;
  font-size: 14px;
  pointer-events: none;
}

.fl-auth-input-wrap input {
  width: 100%;
  height: 44px;
  padding: 0 40px 0 40px;
  border-radius: 11px;
  border: 1.5px solid #dbe5d8;
  background: #f8fbf7;
  font-size: 14px;
  color: #111827;
  outline: none;
  transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}

.fl-auth-input-wrap input:focus {
  border-color: #EB6B24;
  background: #ffffff;
  box-shadow: 0 0 0 3px rgba(235, 107, 36, 0.14);
}

.fl-auth-eye {
  position: absolute;
  right: 10px;
  width: 30px;
  height: 30px;
  border: none;
  background: transparent;
  color: #6b7280;
  cursor: pointer;
  display: grid;
  place-items: center;
  border-radius: 8px;
}

.fl-auth-eye:hover {
  color: #1A0E07;
  background: #eef5ec;
}

.fl-auth-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.fl-auth-remember {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #4b5563;
  cursor: pointer;
  user-select: none;
}

.fl-auth-remember input {
  accent-color: #1A0E07;
  width: 15px;
  height: 15px;
}

.fl-auth-submit {
  margin-top: 2px;
  height: 46px;
  border: none;
  border-radius: 12px;
  background: linear-gradient(135deg, #1A0E07 0%, #EB6B24 100%);
  color: #ffffff;
  font-size: 14.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(26, 14, 7, 0.22);
  transition: transform 0.15s ease, box-shadow 0.2s ease, opacity 0.2s ease;
}

.fl-auth-submit:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 10px 22px rgba(26, 14, 7, 0.28);
}

.fl-auth-submit:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.fl-auth-logout-btn {
  background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%);
  box-shadow: 0 8px 18px rgba(185, 28, 28, 0.2);
}

.fl-auth-switch-hint {
  margin: 2px 0 0;
  text-align: center;
  font-size: 13px;
  color: #6b7280;
}

.fl-auth-switch-hint button {
  border: none;
  background: none;
  padding: 0;
  margin-left: 4px;
  color: #1A0E07;
  font-weight: 700;
  cursor: pointer;
  text-decoration: underline;
}

.fl-account-summary {
  background: #FBF5EB;
  border: 1px solid #e2ece0;
  border-radius: 12px;
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.fl-account-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13.5px;
  color: #4b5563;
}

.fl-account-row strong {
  color: #111827;
}

.fl-status-active {
  color: #C94D12 !important;
}

.auth-modal-fade-enter-active,
.auth-modal-fade-leave-active {
  transition: opacity 0.2s ease;
}

.auth-modal-fade-enter-active .fl-auth-card,
.auth-modal-fade-leave-active .fl-auth-card {
  transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.2s ease;
}

.auth-modal-fade-enter-from,
.auth-modal-fade-leave-to {
  opacity: 0;
}

.auth-modal-fade-enter-from .fl-auth-card,
.auth-modal-fade-leave-to .fl-auth-card {
  transform: scale(0.94) translateY(10px);
  opacity: 0;
}
</style>

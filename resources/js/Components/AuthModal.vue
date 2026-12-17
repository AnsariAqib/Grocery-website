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
          <svg class="fl-auth-watermark" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M98 18C62 22 36 48 32 84c36-4 62-30 66-66z"/>
            <path d="M98 18L32 84M62 54l18-4M50 66l18-4M74 42l4-18"/>
          </svg>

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
            <div class="fl-auth-head">
              <div class="fl-auth-emblem">
                <svg viewBox="0 0 64 48" fill="currentColor" aria-hidden="true">
                  <path d="M31.5 42C24 42 15 36 10 24c8 1 16 6 20 14C26 26 24 14 32 4c8 10 6 22 2 34 4-8 12-13 20-14-5 12-14 18-21.5 18h-1z"/>
                </svg>
              </div>
              <div class="fl-auth-avatar">{{ userInitials }}</div>
              <h2 id="fl-auth-title" class="fl-auth-title">{{ currentUser.name }}</h2>
              <p class="fl-auth-sub">{{ currentUser.email }}</p>
            </div>

            <div class="fl-auth-body">
              <div class="fl-account-summary">
                <div class="fl-account-row">
                  <span>Account Status</span>
                  <strong class="fl-status-active">Verified &amp; Active</strong>
                </div>
                <div class="fl-account-row">
                  <span>Storefront</span>
                  <strong>{{ site.brandName || site.businessLegalName || 'Store' }}</strong>
                </div>
              </div>

              <button
                type="button"
                class="fl-auth-submit"
                style="margin-bottom: 10px;"
                @click="goToDashboard"
              >
                <i class="fa-solid fa-gauge-high"></i>
                <span>My Dashboard &amp; Orders</span>
              </button>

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

          <!-- Guest Login / Register / Forgot Password View -->
          <template v-else>
            <div class="fl-auth-head">
              <div class="fl-auth-emblem">
                <svg viewBox="0 0 64 48" fill="currentColor" aria-hidden="true">
                  <path d="M31.5 42C24 42 15 36 10 24c8 1 16 6 20 14C26 26 24 14 32 4c8 10 6 22 2 34 4-8 12-13 20-14-5 12-14 18-21.5 18h-1z"/>
                </svg>
              </div>

              <h2 id="fl-auth-title" class="fl-auth-title">
                {{
                  activeTab === 'login'
                    ? 'Sign In'
                    : (activeTab === 'register' ? 'Create Account' : 'Reset Password')
                }}
              </h2>
              <p class="fl-auth-sub">
                {{
                  activeTab === 'login'
                    ? 'Welcome back! Please enter your account credentials.'
                    : (activeTab === 'register'
                      ? 'Create your account with email OTP verification.'
                      : (forgotOtpSent
                        ? 'Enter the 6-digit OTP sent to your email and set a new password.'
                        : 'Enter your registered email address to receive a reset OTP.'))
                }}
              </p>

              <div v-if="activeTab !== 'forgot'" class="fl-auth-tabs" role="tablist">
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

              <div v-if="infoMessage" class="fl-auth-info" role="status">
                <i class="fa-solid fa-envelope-circle-check"></i>
                <span>{{ infoMessage }}</span>
              </div>

              <!-- FORGOT PASSWORD FLOW -->
              <template v-if="activeTab === 'forgot'">
                <template v-if="!forgotOtpSent">
                  <div class="fl-auth-field">
                    <label for="fl-forgot-email">Email address <span class="fl-req">*</span></label>
                    <div class="fl-auth-input-wrap">
                      <input
                        id="fl-forgot-email"
                        v-model.trim="form.email"
                        type="email"
                        placeholder="Enter your email address"
                        autocomplete="off"
                        required
                      >
                    </div>
                  </div>
                </template>

                <template v-else>
                  <div class="fl-auth-field">
                    <label for="fl-forgot-otp">6-Digit Reset OTP <span class="fl-req">*</span></label>
                    <div class="fl-auth-input-wrap">
                      <input
                        id="fl-forgot-otp"
                        v-model.trim="form.otp"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="Enter 6-digit OTP"
                        autocomplete="one-time-code"
                        required
                      >
                    </div>
                  </div>

                  <div class="fl-auth-field">
                    <label for="fl-forgot-pass">New Password <span class="fl-req">*</span></label>
                    <div class="fl-auth-input-wrap is-password">
                      <input
                        id="fl-forgot-pass"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        placeholder="Min 8 characters, letters &amp; numbers"
                        minlength="8"
                        autocomplete="new-password"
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

                  <div class="fl-auth-field">
                    <label for="fl-forgot-pass-confirm">Confirm New Password <span class="fl-req">*</span></label>
                    <div class="fl-auth-input-wrap">
                      <input
                        id="fl-forgot-pass-confirm"
                        v-model="form.passwordConfirmation"
                        :type="showPassword ? 'text' : 'password'"
                        placeholder="Re-enter new password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                      >
                    </div>
                  </div>

                  <div class="fl-auth-otp-actions">
                    <button
                      type="button"
                      class="fl-auth-link-btn"
                      :disabled="resendCooldown > 0 || submitting"
                      @click="sendForgotOtp"
                    >
                      {{ resendCooldown > 0 ? `Resend OTP in ${resendCooldown}s` : 'Resend OTP' }}
                    </button>
                    <button
                      type="button"
                      class="fl-auth-link-btn"
                      :disabled="submitting"
                      @click="resetOtpStep"
                    >
                      Change Email
                    </button>
                  </div>
                </template>
              </template>

              <!-- REGISTER OTP STEP 2 -->
              <template v-else-if="activeTab === 'register' && otpSent">
                <div class="fl-auth-field">
                  <label for="fl-auth-otp">6-Digit Email OTP <span class="fl-req">*</span></label>
                  <div class="fl-auth-input-wrap">
                    <input
                      id="fl-auth-otp"
                      v-model.trim="form.otp"
                      type="text"
                      inputmode="numeric"
                      pattern="[0-9]{6}"
                      maxlength="6"
                      placeholder="Enter 6-digit OTP"
                      autocomplete="one-time-code"
                      required
                    >
                  </div>
                </div>

                <div class="fl-auth-otp-actions">
                  <button
                    type="button"
                    class="fl-auth-link-btn"
                    :disabled="resendCooldown > 0 || submitting"
                    @click="sendOtp"
                  >
                    {{ resendCooldown > 0 ? `Resend OTP in ${resendCooldown}s` : 'Resend OTP' }}
                  </button>
                  <button
                    type="button"
                    class="fl-auth-link-btn"
                    :disabled="submitting"
                    @click="resetOtpStep"
                  >
                    Change Details
                  </button>
                </div>
              </template>

              <!-- LOGIN OR REGISTER STEP 1 -->
              <template v-else>
                <div v-if="activeTab === 'register'" class="fl-auth-field">
                  <label for="fl-auth-name">Full Name <span class="fl-req">*</span></label>
                  <div class="fl-auth-input-wrap">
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
                  <label for="fl-auth-email">Email address <span class="fl-req">*</span></label>
                  <div class="fl-auth-input-wrap">
                    <input
                      id="fl-auth-email"
                      v-model.trim="form.email"
                      type="email"
                      name="vizora_user_email"
                      placeholder="Enter your email address"
                      autocomplete="off"
                      :readonly="!emailUnlocked"
                      @focus="emailUnlocked = true"
                      required
                    >
                  </div>
                </div>

                <div class="fl-auth-field">
                  <label for="fl-auth-password">Password <span class="fl-req">*</span></label>
                  <div class="fl-auth-input-wrap is-password">
                    <input
                      id="fl-auth-password"
                      v-model="form.password"
                      :type="showPassword ? 'text' : 'password'"
                      name="vizora_user_pass"
                      :placeholder="activeTab === 'register' ? 'Min 8 characters, letters & numbers' : 'Enter your password'"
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
                    <span>Remember me</span>
                  </label>
                  <button type="button" class="fl-auth-forgot-btn" @click="openForgotPassword">
                    Forgot Password?
                  </button>
                </div>
              </template>

              <button type="submit" class="fl-auth-submit" :disabled="submitting">
                <i v-if="submitting" class="fa-solid fa-spinner fa-spin"></i>
                <span>
                  {{
                    submitting
                      ? (activeTab === 'login'
                        ? 'Signing in...'
                        : (activeTab === 'register'
                          ? (otpSent ? 'Verifying & creating...' : 'Sending OTP...')
                          : (forgotOtpSent ? 'Resetting password...' : 'Sending reset OTP...')))
                      : (activeTab === 'login'
                        ? 'Sign in'
                        : (activeTab === 'register'
                          ? (otpSent ? 'Verify & Create Account' : 'Send Verification OTP')
                          : (forgotOtpSent ? 'Reset Password' : 'Send Reset OTP')))
                  }}
                </span>
              </button>

              <div class="fl-auth-footer">
                <template v-if="activeTab === 'login'">
                  <span>New to {{ site.brandName || site.businessLegalName || 'us' }}?</span>
                  <button type="button" @click="switchTab('register')">Create Account &rarr;</button>
                </template>
                <template v-else-if="activeTab === 'register'">
                  <span>Already have an account?</span>
                  <button type="button" @click="switchTab('login')">Sign In &rarr;</button>
                </template>
                <template v-else>
                  <span>Remembered your password?</span>
                  <button type="button" @click="switchTab('login')">&larr; Back to Sign In</button>
                </template>
              </div>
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
const { site } = useSite();
const { isAuthModalOpen, initialTab, redirectTo, prefillEmail, openAuthModal, closeAuthModal } = useAuthModal();

const activeTab = ref('login');
const showPassword = ref(false);
const submitting = ref(false);
const errorMessage = ref('');
const infoMessage = ref('');
const emailUnlocked = ref(false);
const passwordUnlocked = ref(false);
const otpSent = ref(false);
const forgotOtpSent = ref(false);
const resendCooldown = ref(0);
let cooldownTimer = null;

const form = reactive({
  name: '',
  email: '',
  password: '',
  passwordConfirmation: '',
  otp: '',
  remember: true,
});

function startCooldown() {
  resendCooldown.value = 30;
  if (cooldownTimer) clearInterval(cooldownTimer);
  cooldownTimer = setInterval(() => {
    if (resendCooldown.value <= 1) {
      resendCooldown.value = 0;
      clearInterval(cooldownTimer);
      cooldownTimer = null;
    } else {
      resendCooldown.value -= 1;
    }
  }, 1000);
}

function resetOtpStep() {
  otpSent.value = false;
  forgotOtpSent.value = false;
  form.otp = '';
  form.password = '';
  form.passwordConfirmation = '';
  errorMessage.value = '';
  infoMessage.value = '';
}

function resetFormFields(preserveEmail = false) {
  form.name = '';
  if (!preserveEmail) {
    form.email = '';
  }
  form.password = '';
  form.passwordConfirmation = '';
  form.otp = '';
  errorMessage.value = '';
  infoMessage.value = '';
  otpSent.value = false;
  forgotOtpSent.value = false;
  resendCooldown.value = 0;
  if (cooldownTimer) {
    clearInterval(cooldownTimer);
    cooldownTimer = null;
  }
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
    if (prefillEmail.value) {
      form.email = prefillEmail.value;
    }
  }
});

function switchTab(tab) {
  activeTab.value = tab;
  resetFormFields();
}

function openForgotPassword() {
  const existingEmail = form.email;
  activeTab.value = 'forgot';
  resetFormFields(true);
  form.email = existingEmail;
}

function goToDashboard() {
  closeAuthModal();
  router.visit('/account');
}

function extractError(err, fallback) {
  const errors = err?.response?.data?.errors;
  if (errors) {
    const firstKey = Object.keys(errors)[0];
    if (errors[firstKey]?.[0]) return errors[firstKey][0];
  }
  return err?.response?.data?.message || fallback;
}

async function sendOtp() {
  errorMessage.value = '';
  infoMessage.value = '';
  submitting.value = true;

  try {
    const { data } = await axios.post('/auth/register/send-otp', {
      name: form.name,
      email: form.email,
      password: form.password,
    });
    otpSent.value = true;
    form.otp = '';
    infoMessage.value = data.message || `Verification OTP sent to ${form.email}`;
    startCooldown();
  } catch (err) {
    errorMessage.value = extractError(err, 'Unable to send OTP right now. Please try again.');
  } finally {
    submitting.value = false;
  }
}

async function sendForgotOtp() {
  errorMessage.value = '';
  infoMessage.value = '';
  submitting.value = true;

  try {
    const { data } = await axios.post('/auth/forgot-password/send-otp', {
      email: form.email,
    });
    forgotOtpSent.value = true;
    form.otp = '';
    form.password = '';
    form.passwordConfirmation = '';
    infoMessage.value = data.message || `Reset OTP sent to ${form.email}`;
    startCooldown();
  } catch (err) {
    errorMessage.value = extractError(err, 'Unable to send reset OTP right now. Please try again.');
  } finally {
    submitting.value = false;
  }
}

async function handleSubmit() {
  errorMessage.value = '';

  if (activeTab.value === 'register' && !otpSent.value) {
    await sendOtp();
    return;
  }

  if (activeTab.value === 'forgot' && !forgotOtpSent.value) {
    await sendForgotOtp();
    return;
  }

  submitting.value = true;

  try {
    if (activeTab.value === 'login') {
      await axios.post('/auth/login', {
        email: form.email,
        password: form.password,
        remember: form.remember,
      });
      form.password = '';
      const target = redirectTo.value;
      closeAuthModal();
      if (target) {
        router.visit(target);
      } else {
        router.reload({ only: ['auth'] });
      }
    } else if (activeTab.value === 'register') {
      await axios.post('/auth/register', {
        name: form.name,
        email: form.email,
        password: form.password,
        otp: form.otp,
      });
      form.password = '';
      form.otp = '';
      otpSent.value = false;
      const target = redirectTo.value;
      closeAuthModal();
      if (target) {
        router.visit(target);
      } else {
        router.reload({ only: ['auth'] });
      }
    } else {
      const { data } = await axios.post('/auth/forgot-password/reset', {
        email: form.email,
        otp: form.otp,
        password: form.password,
        password_confirmation: form.passwordConfirmation,
      });
      const resetEmail = form.email;
      activeTab.value = 'login';
      resetFormFields(true);
      form.email = resetEmail;
      infoMessage.value = data.message || 'Password reset successfully! Please sign in.';
    }
  } catch (err) {
    errorMessage.value = extractError(err, 'Unable to complete request. Please try again.');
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

onMounted(() => {
  window.addEventListener('keydown', onKeyDown);
  if (!currentUser.value && typeof window !== 'undefined') {
    const params = new URLSearchParams(window.location.search);
    if (params.get('login') === '1') {
      openAuthModal('login');
    }
  }
});
onUnmounted(() => {
  window.removeEventListener('keydown', onKeyDown);
  closeAuthModal();
});
</script>

<style scoped>
.fl-auth-backdrop {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(20, 10, 5, 0.62);
  backdrop-filter: blur(6px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-auth-card {
  position: relative;
  width: 100%;
  max-width: 440px;
  max-height: 92vh;
  overflow-x: hidden;
  overflow-y: auto;
  background: #FBF6EE;
  border-radius: 26px;
  padding: 34px 32px 26px;
  box-shadow: 0 28px 70px rgba(10, 5, 2, 0.42), 0 0 0 1px rgba(255, 255, 255, 0.45) inset;
  box-sizing: border-box;
}

.fl-auth-watermark {
  position: absolute;
  top: -10px;
  right: -10px;
  width: 118px;
  height: 118px;
  color: #E8DCCB;
  opacity: 0.55;
  pointer-events: none;
}

.fl-auth-close {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 3;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid #E5D9C8;
  background: #FFFFFF;
  color: #2A160C;
  font-size: 15px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.16s ease, color 0.16s ease;
}

.fl-auth-close:hover {
  background: #2A160C;
  color: #FFFFFF;
}

.fl-auth-head {
  position: relative;
  text-align: center;
  margin-bottom: 22px;
}

.fl-auth-emblem {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 8px;
}

.fl-auth-emblem::before,
.fl-auth-emblem::after {
  content: '';
  width: 28px;
  height: 1.5px;
  background: #D9A76A;
}

.fl-auth-emblem svg {
  width: 28px;
  height: 22px;
  color: #7D3314;
}

.fl-auth-avatar {
  width: 60px;
  height: 60px;
  margin: 4px auto 10px;
  border-radius: 50%;
  background: #2A160C;
  color: #FFFFFF;
  font-size: 20px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
}

.fl-auth-title {
  margin: 0 0 6px;
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 32px;
  font-weight: 700;
  color: #2A160C;
  line-height: 1.15;
}

.fl-auth-sub {
  margin: 0 auto;
  max-width: 310px;
  font-size: 13.5px;
  line-height: 1.5;
  color: #6B5748;
}

.fl-auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  margin-top: 18px;
  padding: 4px;
  border-radius: 999px;
  background: #EFE6D8;
  border: 1px solid #E3D6C3;
}

.fl-auth-tab {
  border: none;
  background: transparent;
  padding: 8px 12px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 700;
  color: #6B5748;
  cursor: pointer;
  transition: background 0.16s ease, color 0.16s ease;
}

.fl-auth-tab.active {
  background: #2A160C;
  color: #FFFFFF;
}

.fl-auth-body {
  position: relative;
}

.fl-auth-alert {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  margin-bottom: 14px;
  border-radius: 12px;
  background: #FEF2F2;
  border: 1px solid #FECACA;
  color: #B91C1C;
  font-size: 12.5px;
  font-weight: 600;
}

.fl-auth-info {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 12px;
  background: #ECFDF3;
  border: 1px solid #ABEFC6;
  color: #067647;
  font-size: 12.5px;
  font-weight: 600;
  margin-bottom: 14px;
}

.fl-auth-field {
  margin-bottom: 14px;
}

.fl-auth-field label {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 700;
  color: #2A160C;
}

.fl-req {
  color: #DC2626;
}

.fl-auth-input-wrap {
  display: flex;
  align-items: center;
  background: #FFFFFF;
  border: 1.5px solid #E5D9C8;
  border-radius: 999px;
  overflow: hidden;
  transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.fl-auth-input-wrap:focus-within {
  border-color: #C97A2B;
  box-shadow: 0 0 0 3px rgba(232, 130, 42, 0.18);
}

.fl-auth-input-wrap input {
  width: 100%;
  height: 44px;
  padding: 0 18px;
  border: none;
  outline: none;
  background: transparent;
  font-family: inherit;
  font-size: 13.5px;
  color: #2A160C;
}

.fl-auth-input-wrap input::placeholder {
  color: #9C8A7A;
}

.fl-auth-eye {
  border: none;
  border-left: 1px solid #EFE6D8;
  background: transparent;
  height: 44px;
  padding: 0 16px;
  color: #5C4838;
  font-size: 14px;
  cursor: pointer;
  flex-shrink: 0;
}

.fl-auth-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin: 4px 0 18px;
}

.fl-auth-remember {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
  color: #2A160C;
  cursor: pointer;
}

.fl-auth-remember input {
  width: 16px;
  height: 16px;
  accent-color: #2A160C;
  border-radius: 4px;
}

.fl-auth-forgot-btn {
  background: none;
  border: none;
  padding: 0;
  font-size: 13px;
  font-weight: 700;
  color: #B45309;
  cursor: pointer;
}

.fl-auth-forgot-btn:hover {
  text-decoration: underline;
}

.fl-auth-otp-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: -2px 0 16px;
}

.fl-auth-link-btn {
  background: none;
  border: none;
  padding: 0;
  font-size: 12.5px;
  font-weight: 700;
  color: #B45309;
  cursor: pointer;
}

.fl-auth-link-btn:disabled {
  color: #9C8A7A;
  cursor: not-allowed;
}

.fl-auth-submit {
  width: 100%;
  height: 46px;
  border: none;
  border-radius: 999px;
  background: #F2A33C;
  color: #2A160C;
  font-family: inherit;
  font-size: 14.5px;
  font-weight: 800;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  box-shadow: 0 8px 20px rgba(242, 163, 60, 0.28);
  transition: background 0.16s ease, transform 0.15s ease;
}

.fl-auth-submit:hover:not(:disabled) {
  background: #E8962B;
  transform: translateY(-1px);
}

.fl-auth-submit:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.fl-auth-logout-btn {
  background: #2A160C;
  color: #FFFFFF;
  box-shadow: 0 8px 20px rgba(42, 22, 12, 0.2);
}

.fl-auth-logout-btn:hover:not(:disabled) {
  background: #422415;
}

.fl-auth-footer {
  margin-top: 18px;
  padding-top: 14px;
  border-top: 1px solid #EAE0D2;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12.5px;
  color: #6B5748;
}

.fl-auth-footer button {
  background: none;
  border: none;
  padding: 0;
  font-size: 12.5px;
  font-weight: 700;
  color: #B45309;
  cursor: pointer;
}

.fl-auth-footer button:hover {
  text-decoration: underline;
}

.fl-account-summary {
  background: #FFFFFF;
  border: 1px solid #EAE0D2;
  border-radius: 16px;
  padding: 14px 16px;
  margin-bottom: 16px;
}

.fl-account-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  color: #6B5748;
  padding: 6px 0;
}

.fl-account-row + .fl-account-row {
  border-top: 1px solid #F3ECE2;
}

.fl-account-row strong {
  color: #2A160C;
}

.fl-status-active {
  color: #15803D !important;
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

@media (max-width: 480px) {
  .fl-auth-card {
    padding: 28px 20px 22px;
    border-radius: 22px;
  }
}
</style>

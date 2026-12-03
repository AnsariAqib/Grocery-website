<template>
  <div class="vizora-contact-page">
    <TopBar />
    <Navbar activePage="contact" />

    <main>
      <!-- 1. Hero Banner -->
      <section class="vc-hero">
        <div class="container vc-hero-inner">
          <div class="vc-hero-copy">
            <span class="vc-hero-eyebrow">
              <span class="vc-eyebrow-line"></span> CONTACT US
            </span>
            <h1 class="vc-hero-title">
              Contact <span>Us</span>
            </h1>
            <p class="vc-hero-sub">
              We'd love to hear from you. Reach out for questions, feedback or business inquiries.
            </p>
          </div>
        </div>
      </section>

      <!-- 2. Let's Talk with Us + Contact Form -->
      <section class="vc-main-section">
        <div class="container">
          <div class="vc-grid">
            <!-- Left Info Column -->
            <div class="vc-info-col">
              <h2 class="vc-heading">
                Let's Talk <span>with Us</span>
              </h2>
              <p class="vc-lead">
                Questions, comments or suggestions?<br>
                Simply fill in the form and we'll be in touch shortly.
              </p>

              <div class="vc-info-list">
                <div class="vc-info-item">
                  <div class="vc-info-icon">
                    <i class="fa-solid fa-location-dot"></i>
                  </div>
                  <div class="vc-info-text">
                    <strong>Our Address</strong>
                    <span>{{ site.addressShort || business.address || site.address || 'Mumbai, Maharashtra, India' }}</span>
                  </div>
                </div>

                <a :href="`tel:${primaryPhoneLink}`" class="vc-info-item vc-info-link">
                  <div class="vc-info-icon">
                    <i class="fa-solid fa-phone"></i>
                  </div>
                  <div class="vc-info-text">
                    <strong>Call Us</strong>
                    <span>{{ site.phoneDisplay || '+91 98765 43210' }}</span>
                  </div>
                </a>

                <a :href="`mailto:${site.emailPrimary || 'support@vizora.in'}`" class="vc-info-item vc-info-link">
                  <div class="vc-info-icon">
                    <i class="fa-solid fa-envelope"></i>
                  </div>
                  <div class="vc-info-text">
                    <strong>Email Us</strong>
                    <span>{{ site.emailPrimary || 'support@vizora.in' }}</span>
                  </div>
                </a>
              </div>
            </div>

            <!-- Right Form Card -->
            <div class="vc-form-card">
              <form @submit.prevent="handleSubmit" novalidate>
                <div class="vc-form-row-2">
                  <div class="vc-input-group" :class="{ 'is-invalid': errors.name }">
                    <i class="fa-regular fa-user vc-input-icon"></i>
                    <input
                      v-model="form.name"
                      type="text"
                      placeholder="Your Name *"
                      aria-label="Your Name"
                    >
                  </div>

                  <div class="vc-input-group">
                    <i class="fa-regular fa-envelope vc-input-icon"></i>
                    <input
                      v-model="form.email"
                      type="email"
                      placeholder="Your Email *"
                      aria-label="Your Email"
                    >
                  </div>
                </div>

                <div class="vc-input-group" :class="{ 'is-invalid': errors.phone }">
                  <i class="fa-solid fa-phone vc-input-icon"></i>
                  <input
                    v-model="form.phone"
                    type="tel"
                    inputmode="numeric"
                    maxlength="10"
                    placeholder="Phone Number *"
                    aria-label="Phone Number"
                    @input="handlePhoneInput"
                  >
                </div>

                <div class="vc-input-group vc-select-group">
                  <i class="fa-solid fa-tag vc-input-icon"></i>
                  <select v-model="form.inquiryType" aria-label="Inquiry Type">
                    <option value="retail">Retail Store Inquiry</option>
                    <option value="b2b">B2B Business Supply Inquiry</option>
                    <option value="dealership">Brand / Dealership Inquiry</option>
                  </select>
                </div>

                <div class="vc-input-group vc-textarea-group">
                  <i class="fa-regular fa-comment-dots vc-input-icon"></i>
                  <textarea
                    v-model="form.message"
                    rows="4"
                    placeholder="Your Message *"
                    aria-label="Your Message"
                  ></textarea>
                </div>

                <button type="submit" class="vc-submit-btn" :disabled="sending">
                  <span>{{ sending ? 'Sending...' : 'Send Message' }}</span>
                  <i class="fa-solid fa-arrow-right"></i>
                </button>

                <p v-if="sent" class="vc-sent-note">
                  <i class="fa-solid fa-circle-check"></i> Thank you — your inquiry has reached our team.
                </p>
              </form>
            </div>
          </div>
        </div>
      </section>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import axios from 'axios';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import { useSite } from '@/composables/useSite';
import { useCustomAlert } from '@/composables/useCustomAlert';

defineProps({
  stores: { type: Array, default: () => [] },
  business: { type: Object, default: () => ({}) },
  meta: Object,
});

const { site } = useSite();
const { showSuccess, showError, showWarning } = useCustomAlert();

const sending = ref(false);
const sent = ref(false);

const primaryPhoneLink = computed(() => (site.value.phonePrimary || '919876543210').replace(/[^\d]/g, ''));

const form = reactive({
  name: '',
  email: '',
  phone: '',
  inquiryType: 'retail',
  message: '',
});

const errors = reactive({ name: false, phone: false });

function validateName() {
  const nameRegex = /^[a-zA-Z\s]{2,}$/;
  errors.name = !form.name.trim() || !nameRegex.test(form.name.trim());
  return !errors.name;
}

function validatePhone() {
  const phoneRegex = /^[6-9]\d{9}$/;
  errors.phone = !form.phone.trim() || !phoneRegex.test(form.phone.trim());
  return !errors.phone;
}

function handlePhoneInput() {
  form.phone = form.phone.replace(/\D/g, '').slice(0, 10);
  validatePhone();
}

function handleSubmit() {
  const isNameValid = validateName();
  const isPhoneValid = validatePhone();

  if (!isNameValid || !isPhoneValid) {
    showWarning('Please enter a valid Name and 10-digit Mobile Number starting with 6-9.', 'Validation Error');
    return;
  }

  if (sending.value) return;

  sending.value = true;
  sent.value = false;

  axios.post('/inquiry', {
    name: form.name,
    phone: form.phone,
    email: form.email,
    inquiry_type: form.inquiryType,
    message: form.message,
  })
    .then(response => {
      if (!response.data.success) return;

      sent.value = true;

      Object.assign(form, {
        name: '', email: '', phone: '', message: '',
      });
    })
    .catch(() => {
      showError('Something went wrong. Please try again, or call us directly.', 'Submission Error');
    })
    .finally(() => {
      sending.value = false;
    });
}
</script>

<style scoped>
.vizora-contact-page {
  background-color: #FBF5EB;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

/* 1. Hero Banner */
.vc-hero {
  position: relative;
  min-height: 240px;
  background: linear-gradient(135deg, #1A0E07 0%, #3A1E10 60%, #4E2714 100%);
  border-bottom: 1px solid rgba(245, 166, 0, 0.25);
  overflow: hidden;
  display: flex;
  align-items: center;
}

.vc-hero-inner {
  position: relative;
  z-index: 2;
  display: flex;
  justify-content: flex-start;
  padding-top: 44px;
  padding-bottom: 44px;
}

.vc-hero-copy {
  max-width: 470px;
  width: 100%;
}

.vc-hero-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: #F5E9D6;
  margin-bottom: 10px;
}

.vc-eyebrow-line {
  width: 24px;
  height: 1.5px;
  background: rgba(245, 233, 214, 0.7);
  display: inline-block;
}

.vc-hero-title {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(36px, 4.2vw, 52px);
  font-weight: 700;
  color: #FFFFFF;
  margin: 0 0 10px 0;
  line-height: 1.08;
}

.vc-hero-title span {
  color: #F5A600;
}

.vc-hero-sub {
  font-size: 15px;
  line-height: 1.55;
  color: rgba(245, 233, 214, 0.88);
  margin: 0;
}

/* 2. Main Split Section */
.vc-main-section {
  padding: 58px 0 72px;
  background: #FBF5EB;
}

.vc-grid {
  display: grid;
  grid-template-columns: 0.95fr 1.15fr;
  gap: 48px;
  align-items: start;
}

.vc-heading {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(30px, 3.2vw, 40px);
  font-weight: 700;
  color: #1A0E07;
  margin: 0 0 12px 0;
  line-height: 1.15;
}

.vc-heading span {
  color: #D97706;
}

.vc-lead {
  font-size: 15px;
  line-height: 1.65;
  color: #5C3B28;
  margin: 0 0 28px 0;
}

.vc-info-list {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.vc-info-item {
  display: flex;
  align-items: center;
  gap: 14px;
  text-decoration: none;
  color: inherit;
}

.vc-info-link:hover .vc-info-text strong {
  color: #EB6B24;
}

.vc-info-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #F5E2C8;
  color: #6B3410;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  flex-shrink: 0;
}

.vc-info-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.vc-info-text strong {
  font-size: 15px;
  font-weight: 700;
  color: #1A0E07;
  transition: color 0.2s ease;
}

.vc-info-text span {
  font-size: 14px;
  color: #5C3B28;
}

/* Right Form Card */
.vc-form-card {
  background: #FFFFFF;
  border-radius: 20px;
  padding: 28px;
  border: 1px solid #EAE0D0;
  box-shadow: 0 16px 38px rgba(26, 14, 7, 0.08);
}

.vc-form-card form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.vc-form-row-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}

.vc-input-group {
  position: relative;
  display: flex;
  align-items: center;
  background: #FCF9F4;
  border: 1px solid #E5D9C8;
  border-radius: 10px;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.vc-input-group:focus-within {
  border-color: #EB6B24;
  box-shadow: 0 0 0 3px rgba(235, 107, 36, 0.14);
}

.vc-input-group.is-invalid {
  border-color: #DC2626;
}

.vc-input-icon {
  position: absolute;
  left: 14px;
  color: #D97706;
  font-size: 14px;
  pointer-events: none;
}

.vc-textarea-group .vc-input-icon {
  top: 15px;
}

.vc-input-group input,
.vc-input-group select,
.vc-input-group textarea {
  width: 100%;
  border: none;
  background: transparent;
  padding: 12px 14px 12px 40px;
  font-size: 14px;
  font-family: inherit;
  color: #1A0E07;
  outline: none;
}

.vc-input-group input::placeholder,
.vc-input-group textarea::placeholder {
  color: #8C7362;
}

.vc-submit-btn {
  width: 100%;
  border: none;
  border-radius: 10px;
  padding: 14px 20px;
  background: linear-gradient(135deg, #4A1E07 0%, #6B2D0C 100%);
  color: #FFFFFF;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  box-shadow: 0 8px 20px rgba(74, 30, 7, 0.25);
}

.vc-submit-btn:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 12px 24px rgba(74, 30, 7, 0.32);
}

.vc-submit-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.vc-sent-note {
  margin: 12px 0 0;
  padding: 12px 16px;
  border-radius: 12px;
  background: #FFF8EB;
  border: 1px solid #F5A600;
  font-size: 13.5px;
  font-weight: 600;
  color: #2B1810;
  display: flex;
  align-items: center;
  gap: 8px;
}

.vc-sent-note i {
  color: #D97706;
  font-size: 16px;
  flex-shrink: 0;
}

@media (max-width: 900px) {
  .vc-grid {
    grid-template-columns: 1fr;
    gap: 32px;
  }
  .vc-hero-inner {
    justify-content: flex-start;
  }
  .vc-hero-overlay {
    background: rgba(26, 14, 7, 0.78);
  }
}

@media (max-width: 600px) {
  .vc-form-row-2 {
    grid-template-columns: 1fr;
  }
  .vc-form-card {
    padding: 20px;
  }
  .vc-main-section {
    padding: 36px 0 48px;
  }
}
</style>

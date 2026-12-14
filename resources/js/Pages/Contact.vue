<template>
  <div class="vizora-contact-page">
    <TopBar />
    <Navbar activePage="contact" />

    <main class="vc-page-main">
      <section class="vc-centered-section">
        <div class="container vc-centered-wrap">
          <!-- Decorative Leaf Divider -->
          <div class="vc-leaf-divider" aria-hidden="true">
            <span class="vc-div-line"></span>
            <i class="fa-solid fa-seedling vc-div-leaf"></i>
            <span class="vc-div-line"></span>
          </div>

          <!-- Centered Headings -->
          <h1 class="vc-main-title">
            Contact <span>Us</span>
          </h1>
          <h2 class="vc-sub-heading">
            Let’s Talk <span>with Us</span>
          </h2>
          <p class="vc-lead-text">
            Questions, comments or suggestions?<br>
            Simply fill in the form and we'll be in touch shortly.
          </p>

          <!-- Centered Form Card -->
          <div class="vc-form-card">
            <form @submit.prevent="handleSubmit" novalidate>
              <input
                v-model="form.websiteUrlHp"
                type="text"
                name="website_url_hp"
                class="vc-hp-field"
                tabindex="-1"
                autocomplete="off"
                aria-hidden="true"
              >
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

              <div class="vc-form-row-2">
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
                <i class="fa-solid fa-paper-plane"></i>
              </button>

              <p v-if="sent" class="vc-sent-note">
                <i class="fa-solid fa-circle-check"></i> Thank you — your inquiry has reached our team.
              </p>
            </form>
          </div>

          <!-- Bottom 3-Column Contact Info Strip -->
          <div class="vc-bottom-info">
            <div v-if="site.addressShort || site.addressFull" class="vc-info-item">
              <div class="vc-info-icon">
                <i class="fa-solid fa-location-dot"></i>
              </div>
              <div class="vc-info-text">
                <strong>Our Address</strong>
                <span>{{ site.addressShort || site.addressFull }}</span>
              </div>
            </div>

            <a v-if="site.phoneDisplay || site.phonePrimary" :href="`tel:${primaryPhoneLink}`" class="vc-info-item vc-info-link">
              <div class="vc-info-icon">
                <i class="fa-solid fa-phone"></i>
              </div>
              <div class="vc-info-text">
                <strong>Call Us</strong>
                <span>{{ site.phoneDisplay || site.phonePrimary }}</span>
              </div>
            </a>

            <a v-if="site.emailPrimary" :href="`mailto:${site.emailPrimary}`" class="vc-info-item vc-info-link">
              <div class="vc-info-icon">
                <i class="fa-solid fa-envelope"></i>
              </div>
              <div class="vc-info-text">
                <strong>Email Us</strong>
                <span>{{ site.emailPrimary }}</span>
              </div>
            </a>
          </div>
        </div>

        <!-- Subtle Bottom Wave Accent -->
        <svg class="vc-bottom-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
          <path d="M0,44 C360,88 1080,0 1440,36 L1440,80 L0,80 Z" fill="#C97E2A" opacity="0.88" />
          <path d="M0,56 C420,92 1060,16 1440,52 L1440,80 L0,80 Z" fill="#5A2306" />
        </svg>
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
const formRenderedAt = Date.now();

const primaryPhoneLink = computed(() => (site.value.phonePrimary || '919876543210').replace(/[^\d]/g, ''));

const form = reactive({
  name: '',
  email: '',
  phone: '',
  inquiryType: 'retail',
  message: '',
  websiteUrlHp: '',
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
    website_url_hp: form.websiteUrlHp,
    form_rendered_at: formRenderedAt,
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
  background: linear-gradient(180deg, #FBF6EE 0%, #F5EBDD 100%);
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.vc-hp-field {
  position: absolute;
  left: -9999px;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.vc-centered-section {
  position: relative;
  padding: 46px 0 96px;
  background:
    radial-gradient(circle at 12% 18%, rgba(217, 119, 6, 0.08) 0%, transparent 40%),
    radial-gradient(circle at 88% 22%, rgba(90, 35, 6, 0.07) 0%, transparent 42%),
    linear-gradient(180deg, #FBF6EE 0%, #F5EBDD 100%);
  overflow: hidden;
}

.vc-centered-wrap {
  position: relative;
  z-index: 2;
  max-width: 820px;
  margin: 0 auto;
  text-align: center;
}

/* Leaf Divider */
.vc-leaf-divider {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
  margin-bottom: 10px;
}

.vc-div-line {
  width: 72px;
  height: 1.5px;
  background: linear-gradient(90deg, transparent, #8C5E3C);
}

.vc-leaf-divider .vc-div-line:last-child {
  background: linear-gradient(90deg, #8C5E3C, transparent);
}

.vc-div-leaf {
  font-size: 16px;
  color: #6B4423;
}

/* Headings */
.vc-main-title {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(30px, 3.4vw, 40px);
  font-weight: 700;
  color: #3A1808;
  margin: 0 0 6px 0;
  line-height: 1.1;
}

.vc-main-title span {
  color: #D4822A;
}

.vc-sub-heading {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(20px, 2.2vw, 26px);
  font-weight: 700;
  color: #3A1808;
  margin: 0 0 8px 0;
  line-height: 1.2;
}

.vc-sub-heading span {
  color: #D4822A;
}

.vc-lead-text {
  font-size: 13.5px;
  line-height: 1.55;
  color: #5C3B28;
  margin: 0 auto 24px;
  max-width: 480px;
}

/* Centered Form Card */
.vc-form-card {
  background: #FFFFFF;
  border-radius: 22px;
  padding: 28px 30px;
  border: 1px solid #EAE0D0;
  box-shadow: 0 20px 50px rgba(48, 20, 2, 0.09);
  text-align: left;
  margin-bottom: 36px;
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
  border-color: #D97706;
  box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.14);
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
  padding: 11px 14px 11px 38px;
  font-size: 13px;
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
  padding: 13px 20px;
  background: linear-gradient(135deg, #5A2306 0%, #8B3F0E 55%, #5A2306 100%);
  color: #FFFFFF;
  font-size: 14px;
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
  box-shadow: 0 12px 24px rgba(74, 30, 7, 0.34);
}

.vc-submit-btn:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.vc-sent-note {
  margin: 6px 0 0;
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

/* Bottom 3-Column Contact Info Strip */
.vc-bottom-info {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 28px 44px;
  text-align: left;
}

.vc-info-item {
  display: flex;
  align-items: center;
  gap: 13px;
  text-decoration: none;
  color: inherit;
}

.vc-info-link:hover .vc-info-text strong {
  color: #D4822A;
}

.vc-info-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #F5E2C8;
  color: #8B4513;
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
  font-size: 13.5px;
  font-weight: 700;
  color: #1A0E07;
  transition: color 0.2s ease;
}

.vc-info-text span {
  font-size: 12.5px;
  color: #5C3B28;
}

.vc-bottom-wave {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  width: 100%;
  height: 44px;
  pointer-events: none;
  z-index: 1;
}

@media (max-width: 700px) {
  .vc-centered-section {
    padding: 32px 0 72px;
  }
  .vc-form-row-2 {
    grid-template-columns: 1fr;
  }
  .vc-form-card {
    padding: 20px;
  }
  .vc-bottom-info {
    flex-direction: column;
    align-items: flex-start;
    gap: 18px;
    max-width: 340px;
    margin: 0 auto;
  }
}
</style>

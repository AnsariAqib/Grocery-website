<template>
  <footer class="fl-footer">
    <div class="container">
      <div class="fl-footer-grid">
        <!-- Col 1: Brand + Social Icons -->
        <div class="fl-footer-brand">
          <Link
            href="/"
            class="fl-footer-logo"
            :class="{ 'is-custom-logo': site.showLogoImage && site.logoUrl }"
          >
            <img
              :src="(site.showLogoImage && site.logoUrl) ? site.logoUrl : '/assets/vizora-logo-white.png'"
              :alt="brandLabel"
              class="fl-footer-logo-img"
            >
          </Link>

          <p v-if="site.footerTagline" class="fl-footer-desc">
            {{ site.footerTagline }}
          </p>

          <div class="fl-social-row">
            <a
              v-if="site.social?.youtube"
              :href="site.social.youtube"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="YouTube"
            >
              <i class="fa-brands fa-youtube"></i>
            </a>
            <a
              v-if="site.social?.facebook"
              :href="site.social.facebook"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Facebook"
            >
              <i class="fa-brands fa-facebook-f"></i>
            </a>
            <a
              v-if="whatsapp?.url"
              :href="whatsapp.url"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="WhatsApp"
            >
              <i class="fa-brands fa-whatsapp"></i>
            </a>
            <a
              v-if="site.social?.instagram"
              :href="site.social.instagram"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Instagram"
              title="Instagram"
            >
              <i class="fa-brands fa-instagram"></i>
            </a>
            <a
              v-if="site.social?.linkedin"
              :href="site.social.linkedin"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="LinkedIn"
            >
              <i class="fa-brands fa-linkedin-in"></i>
            </a>
          </div>
        </div>

        <!-- Col 2: About Us -->
        <div class="fl-footer-col">
          <h2 class="fl-footer-heading">About Us</h2>
          <ul class="fl-footer-links">
            <li v-if="brandLabel"><Link href="/about">{{ brandLabel }}</Link></li>
            <li><Link href="/contact">Contact Us</Link></li>
            <li><Link href="/track-order">Track Order</Link></li>
            <li><Link href="/about">About Us</Link></li>
          </ul>
        </div>

        <!-- Col 3: Shop -->
        <div class="fl-footer-col">
          <h2 class="fl-footer-heading">Shop</h2>
          <ul class="fl-footer-links">
            <li><Link href="/categories">All Categories</Link></li>
            <li><Link href="/products">Shop Products</Link></li>
            <li v-for="cat in footerCategories.store.slice(0, 4)" :key="cat.name">
              <Link :href="cat.href">{{ cat.name }}</Link>
            </li>
          </ul>
        </div>

        <!-- Col 4: Contact & Visit -->
        <div class="fl-footer-col">
          <h2 class="fl-footer-heading">Contact &amp; Visit</h2>
          <ul class="fl-footer-contact-list">
            <li v-if="site.emailPrimary">
              <a :href="`mailto:${site.emailPrimary}`" class="fl-footer-contact-item">
                <span class="fl-footer-contact-icon" aria-hidden="true">
                  <i class="fa-solid fa-envelope"></i>
                </span>
                <span class="fl-footer-contact-text">{{ site.emailPrimary }}</span>
              </a>
            </li>
            <li v-if="displayAddress">
              <div class="fl-footer-contact-item">
                <span class="fl-footer-contact-icon fl-footer-contact-icon--address" aria-hidden="true">
                  <i class="fa-solid fa-location-dot"></i>
                </span>
                <span class="fl-footer-contact-text">{{ displayAddress }}</span>
              </div>
            </li>
            <li v-if="displayPhone">
              <a :href="phoneHref" class="fl-footer-contact-item">
                <span class="fl-footer-contact-icon" aria-hidden="true">
                  <i class="fa-solid fa-phone"></i>
                </span>
                <span class="fl-footer-contact-text">{{ displayPhone }}</span>
              </a>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom Legal Bar -->
      <div class="fl-footer-bottom">
        <p>&copy; {{ year }} {{ site.businessLegalName || brandLabel || 'Store' }}. All rights reserved.</p>
        <div class="fl-footer-legal">
          <Link href="/privacy-policy">Privacy Policy</Link>
          <span>|</span>
          <Link href="/terms-and-conditions">Terms &amp; Conditions</Link>
          <span>|</span>
          <Link href="/return-refund-policy">Return &amp; Refund Policy</Link>
        </div>
      </div>

      <div class="fl-footer-credit">
        <a
          :href="AGENCY_URL"
          target="_blank"
          rel="noopener noreferrer"
          :title="AGENCY_NAME"
          class="fl-footer-credit-link"
        >{{ AGENCY_CREDIT_TEXT }}</a>
      </div>
    </div>
  </footer>
  <MobileBottomNav />
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useSite } from '@/composables/useSite';
import MobileBottomNav from '@/Components/MobileBottomNav.vue';
import { AGENCY_NAME, AGENCY_CREDIT_TEXT, AGENCY_URL } from '@/constants/BrandingConstants';

const { site, whatsapp, footerCategories } = useSite();
const year = new Date().getFullYear();

const brandLabel = computed(() => site.value.brandName || site.value.businessLegalName || '');
const displayAddress = computed(() => site.value.addressFooter || site.value.addressShort || site.value.addressFull || '');
const displayPhone = computed(() => site.value.phoneDisplay || site.value.phonePrimary || '');
const phoneHref = computed(() => {
  const digits = String(site.value.phonePrimary || displayPhone.value).replace(/[^0-9+]/g, '');
  return digits ? `tel:${digits}` : '#';
});
</script>

<style scoped>
.fl-footer {
  background-color: #1A0E07;
  color: #F5E9D6;
  padding: 52px 0 26px;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-footer-grid {
  display: grid;
  grid-template-columns: 1.3fr 0.85fr 0.95fr 1.35fr;
  gap: 32px;
  align-items: start;
}

.fl-footer-logo {
  display: inline-flex;
  align-items: center;
  text-decoration: none;
  margin-bottom: 14px;
}

.fl-footer-logo.is-custom-logo {
  background: #FFFFFF;
  padding: 6px 12px;
  border-radius: 10px;
}

.fl-footer-logo-img {
  height: 50px;
  width: auto;
  object-fit: contain;
  display: block;
}

.fl-footer-logo.is-custom-logo .fl-footer-logo-img {
  height: 44px;
}

.fl-footer-brand-text {
  font-size: 18px;
  font-weight: 800;
  color: #1A0E07;
  letter-spacing: 0.02em;
}

.fl-footer-desc {
  font-size: 13.5px;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.85);
  max-width: 285px;
  margin: 0 0 18px 0;
}

.fl-social-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-social-row a {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  border: 1px solid rgba(245, 166, 0, 0.35);
  background: rgba(255, 255, 255, 0.04);
  color: #F5E9D6;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  text-decoration: none;
  transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}

.fl-social-row a:hover {
  background-color: #F5A600;
  border-color: #F5A600;
  color: #120904;
}

.fl-footer-col {
  border-left: 1px solid rgba(245, 166, 0, 0.25);
  padding-left: 34px;
  min-height: 150px;
}

.fl-footer-heading {
  position: relative;
  display: inline-block;
  font-size: 17px;
  font-weight: 700;
  color: #F5A600;
  margin: 0 0 18px 0;
  padding-bottom: 8px;
}

.fl-footer-heading::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: 0;
  width: 55%;
  height: 2.5px;
  border-radius: 999px;
  background: linear-gradient(90deg, #F5A600 0%, rgba(245, 166, 0, 0.25) 100%);
}

.fl-footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 11px;
}

.fl-footer-links a {
  color: rgba(255, 255, 255, 0.86);
  font-size: 14px;
  font-weight: 400;
  text-decoration: none;
  transition: color 0.15s ease;
}

.fl-footer-links a:hover {
  color: #F5A600;
}

.fl-footer-contact-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.fl-footer-contact-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  color: rgba(255, 255, 255, 0.88);
  font-size: 13.5px;
  line-height: 1.45;
  text-decoration: none;
  transition: color 0.15s ease;
}

a.fl-footer-contact-item:hover {
  color: #F5A600;
}

a.fl-footer-contact-item:hover .fl-footer-contact-icon {
  background-color: #F5A600;
  border-color: #F5A600;
  color: #120904;
}

.fl-footer-contact-icon {
  flex-shrink: 0;
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: 1px solid rgba(245, 166, 0, 0.35);
  background: rgba(245, 166, 0, 0.1);
  color: #F5A600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  margin-top: 2px;
  transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}

.fl-footer-contact-icon--address {
  margin-top: 7px;
}

.fl-footer-contact-text {
  word-break: break-word;
  padding-top: 1px;
}

.fl-footer-bottom {
  margin-top: 40px;
  padding-top: 20px;
  border-top: 1px solid rgba(255, 255, 255, 0.24);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  font-size: 13px;
  color: rgba(255, 255, 255, 0.85);
}

.fl-footer-bottom p {
  margin: 0;
}

.fl-footer-credit {
  margin-top: 16px;
  text-align: center;
  font-size: 13px;
}

.fl-footer-credit-link {
  color: rgba(255, 255, 255, 0.85);
  text-decoration: none;
  transition: color 0.15s ease;
}

.fl-footer-credit-link:hover {
  color: #F5A600;
}

.fl-footer-legal {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.fl-footer-legal a {
  color: rgba(255, 255, 255, 0.85);
  text-decoration: none;
  transition: color 0.15s ease;
}

.fl-footer-legal a:hover {
  color: #F5A600;
}

.fl-footer-legal span {
  opacity: 0.45;
}

@media (max-width: 960px) {
  .fl-footer {
    padding-bottom: calc(128px + env(safe-area-inset-bottom, 0px));
  }
  .fl-footer-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .fl-footer-col {
    border-left: none;
    padding-left: 0;
    min-height: auto;
  }
}

@media (max-width: 600px) {
  .fl-footer-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }
  .fl-footer-bottom {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>

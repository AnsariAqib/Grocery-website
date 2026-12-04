<template>
  <footer class="fl-footer">
    <div class="container">
      <div class="fl-footer-grid">
        <!-- Col 1: Brand + Social Icons -->
        <div class="fl-footer-brand">
          <Link href="/" class="fl-footer-logo">
            <img
              src="/assets/vizora-logo.jpg"
              alt="VIZORA - Crafted for Flavour"
              class="fl-footer-logo-img"
            >
          </Link>

          <p class="fl-footer-desc">
            Fresh groceries, daily essentials and farm-fresh produce, straight from trusted sources to your home.
          </p>

          <div
            v-if="site.social?.instagram || site.social?.youtube || site.social?.facebook || whatsapp?.url"
            class="fl-social-row"
          >
            <a
              v-if="site.social?.instagram"
              :href="site.social.instagram"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Instagram"
            >
              <i class="fa-brands fa-instagram"></i>
            </a>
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
          </div>
        </div>

        <!-- Col 2: About Us -->
        <div class="fl-footer-col">
          <h4 class="fl-footer-heading">About Us</h4>
          <ul class="fl-footer-links">
            <li><Link href="/about">VIZORA FOODS</Link></li>
            <li><Link href="/contact">Contact Us</Link></li>
          </ul>
        </div>

        <!-- Col 3: Shop -->
        <div class="fl-footer-col">
          <h4 class="fl-footer-heading">Shop</h4>
          <ul class="fl-footer-links">
            <li><Link href="/categories">All Categories</Link></li>
            <li><Link href="/products">Shop Products</Link></li>
            <li><a href="/#marination-masala">Marination Masala</a></li>
            <li><a href="/#dehydrated-masala">Dehydrated Masala</a></li>
          </ul>
        </div>

        <!-- Col 4: Help -->
        <div class="fl-footer-col">
          <h4 class="fl-footer-heading">Help</h4>
          <ul class="fl-footer-links">
            <li><Link href="/return-refund-policy">Returns &amp; Refunds</Link></li>
            <li><Link href="/stores">Cancellation Policy</Link></li>
            <li><a href="/#faq">FAQ</a></li>
          </ul>
        </div>
      </div>

      <!-- Bottom Legal Bar -->
      <div class="fl-footer-bottom">
        <p>&copy; {{ year }} VIZORA FOODS. All rights reserved.</p>
        <div class="fl-footer-legal">
          <Link href="/privacy-policy">Privacy Policy</Link>
          <span>|</span>
          <Link href="/terms-and-conditions">Terms &amp; Conditions</Link>
          <span>|</span>
          <Link href="/about">About Us</Link>
          <span>|</span>
          <Link href="/return-refund-policy">Return &amp; Refund Policy</Link>
        </div>
      </div>
    </div>
  </footer>
  <MobileBottomNav />
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { useSite } from '@/composables/useSite';
import MobileBottomNav from '@/Components/MobileBottomNav.vue';

const { site, whatsapp } = useSite();
const year = new Date().getFullYear();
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
  grid-template-columns: 1.4fr 1fr 1fr 1fr;
  gap: 32px;
  align-items: start;
}

.fl-footer-logo {
  display: inline-flex;
  align-items: center;
  text-decoration: none;
  margin-bottom: 14px;
  background: #FFFFFF;
  padding: 6px 12px;
  border-radius: 10px;
}

.fl-footer-logo-img {
  height: 44px;
  width: auto;
  object-fit: contain;
  display: block;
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
  font-size: 17px;
  font-weight: 700;
  color: #F5A600;
  margin: 0 0 16px 0;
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

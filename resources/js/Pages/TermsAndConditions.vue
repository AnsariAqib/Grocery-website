<template>
  <div class="fl-legal-page">
    <TopBar />
    <Navbar activePage="about" />

    <main class="fl-legal-main">
      <div class="container">
        <!-- 1. Centered VIZORA Theme Banner -->
        <section class="fl-legal-hero">
          <div class="fl-legal-hero-copy">
            <h1 class="fl-legal-hero-title">Terms &amp; Conditions</h1>
            <p class="fl-legal-hero-sub">
              Clear and fair guidelines for ordering VIZORA FOODS spices, masalas, and pantry essentials.
            </p>
          </div>
        </section>

        <!-- 2. Clean Editorial Terms & Conditions -->
        <article class="fl-legal-prose">
          <p class="fl-legal-updated">Last updated: December 2026</p>

          <p>
            Welcome to <strong>VIZORA FOODS</strong>. By accessing our website or placing an order for our spices, masalas, and daily essentials, you agree to the following Terms &amp; Conditions.
          </p>

          <h2>1. Orders, Pricing &amp; Product Availability</h2>
          <p>
            All product prices, pack sizes, and promotional offers listed on VIZORA FOODS are displayed in Indian Rupees (INR) and are subject to availability. We take great care to ensure accurate product descriptions, weights, and pricing, though minor variations in natural spice harvests and packaging batches may occur.
          </p>
          <p>
            Once an order is placed, we reserve the right to verify delivery details or limit quantities on promotional items before dispatch.
          </p>

          <h2>2. Payments, Delivery &amp; Cancellations</h2>
          <p>
            You may pay for your order using Cash on Delivery (COD), UPI, or supported debit/credit cards. Please ensure your delivery address and 10-digit mobile number are accurate so our delivery team can reach you without delay.
          </p>
          <p>
            Orders can be modified or cancelled before they are packed and dispatched. If you receive a damaged, expired, or incorrect spice pack, please contact our support team within 24 hours of delivery for a quick replacement or refund.
          </p>

          <h2>3. Intellectual Property &amp; Contact</h2>
          <p>
            All VIZORA brand names, logos, product labels, and website content belong exclusively to VIZORA FOODS and may not be copied or reused without written permission. For any questions regarding these Terms &amp; Conditions, please reach out via our Contact page.
          </p>
        </article>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
</script>

<style scoped>
.fl-legal-page {
  background-color: #FFFFFF;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-legal-main {
  padding: 20px 0 68px;
}

.fl-legal-hero {
  position: relative;
  height: 250px;
  border-radius: 20px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 0 32px;
  background: linear-gradient(135deg, #1A0E07 0%, #3A1E10 60%, #4E2714 100%);
  border: 1px solid rgba(245, 166, 0, 0.25);
  box-shadow: 0 12px 28px rgba(26, 14, 7, 0.14);
}

.fl-legal-hero-copy {
  position: relative;
  z-index: 2;
  max-width: 640px;
}

.fl-legal-hero-title {
  font-size: 50px;
  font-weight: 800;
  color: #FFFFFF;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-legal-hero-sub {
  font-size: 16.5px;
  color: rgba(255, 255, 255, 0.88);
  margin: 0;
  line-height: 1.5;
}

.fl-legal-prose {
  max-width: 920px;
  margin: 44px auto 0;
  padding: 0 8px;
}

.fl-legal-updated {
  font-size: 13px;
  font-weight: 600;
  color: #EB6B24;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin: 0 0 18px 0;
}

.fl-legal-prose h2 {
  font-size: 24px;
  font-weight: 800;
  color: #1A0E07;
  margin: 34px 0 12px 0;
  letter-spacing: -0.02em;
}

.fl-legal-prose p {
  font-size: 16.5px;
  line-height: 1.8;
  color: #374151;
  margin: 0 0 16px 0;
  font-weight: 400;
}

@media (max-width: 768px) {
  .fl-legal-hero { height: 210px; padding: 0 20px; }
  .fl-legal-hero-title { font-size: 32px; }
  .fl-legal-hero-sub { font-size: 14px; }
  .fl-legal-prose { margin-top: 32px; }
  .fl-legal-prose h2 { font-size: 20px; }
  .fl-legal-prose p { font-size: 15px; line-height: 1.7; }
}
</style>

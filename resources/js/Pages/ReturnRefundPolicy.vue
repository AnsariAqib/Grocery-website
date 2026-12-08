<template>
  <div class="fl-legal-page">
    <TopBar />
    <Navbar activePage="about" />

    <main class="fl-legal-main">
      <div class="container">
        <!-- 1. Centered VIZORA Theme Banner -->
        <section class="fl-legal-hero">
          <div class="fl-legal-hero-copy">
            <span class="fl-legal-eyebrow">VIZORA QUALITY PROMISE</span>
            <h1 class="fl-legal-hero-title">Return &amp; Refund Policy</h1>
            <p class="fl-legal-hero-sub">
              Hassle-free replacements and transparent refunds on every VIZORA FOODS spice &amp; masala order.
            </p>
          </div>
        </section>

        <!-- 2. Three Elegant Highlight Cards -->
        <section class="fl-policy-highlights">
          <div class="fl-highlight-card">
            <div class="fl-highlight-icon">
              <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <h2>24-Hour Reporting</h2>
            <p>Report damaged, leaked, or wrong items within 24 hours of delivery for instant support.</p>
          </div>

          <div class="fl-highlight-card">
            <div class="fl-highlight-icon">
              <i class="fa-solid fa-box-open"></i>
            </div>
            <h2>Sealed &amp; Fresh Check</h2>
            <p>Unopened spice jars and masala pouches with intact seals qualify for easy returns.</p>
          </div>

          <div class="fl-highlight-card">
            <div class="fl-highlight-icon">
              <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
            <h2>Fast 5–7 Day Refunds</h2>
            <p>Approved refunds are credited straight back to your original UPI, card, or bank account.</p>
          </div>
        </section>

        <!-- 3. Clean Editorial Return & Refund Policy -->
        <article class="fl-legal-prose">
          <p class="fl-legal-updated">Last updated: December 2026</p>

          <p>
            At <strong>VIZORA FOODS</strong>, every spice jar and masala blend is packed with strict hygiene and quality checks. If something in your order does not meet our promise, we are here to make it right quickly and transparently.
          </p>

          <h2>1. Eligible Return &amp; Replacement Cases</h2>
          <p>
            You may request a free replacement or full refund within <strong>24 hours of delivery</strong> if you receive a damaged or broken jar, a torn or unsealed masala pouch, an expired batch, or an item that differs from what you ordered.
          </p>
          <p>
            For hygiene and food safety reasons, opened or partially used spice packs cannot be returned unless there is a verified quality defect or packaging issue at the time of delivery.
          </p>

          <h2>2. How to Request a Return or Refund</h2>
          <p>
            Simply reach out to our customer care team via the Contact page with your order number and a clear photo of the product and batch label. Once verified, we will schedule a pickup or arrange an immediate replacement at no extra cost.
          </p>

          <h2>3. Refund Timeline &amp; Mode</h2>
          <p>
            For prepaid orders (UPI, debit/credit card, or net banking), approved refunds are initiated within <strong>48 hours</strong> and typically reflect in your account within <strong>5–7 business days</strong>. For Cash on Delivery (COD) orders, refunds are transferred directly via UPI or bank transfer once confirmed.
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
  max-width: 680px;
}

.fl-legal-eyebrow {
  display: inline-block;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: #F5A600;
  margin-bottom: 10px;
}

.fl-legal-hero-title {
  font-size: 46px;
  font-weight: 800;
  color: #FFFFFF;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-legal-hero-sub {
  font-size: 16px;
  color: rgba(245, 233, 214, 0.9);
  margin: 0;
  line-height: 1.5;
}

.fl-policy-highlights {
  max-width: 920px;
  margin: 32px auto 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 20px;
}

.fl-highlight-card {
  background: #FBF5EB;
  border: 1px solid #EAE0D0;
  border-radius: 16px;
  padding: 22px 20px;
  box-shadow: 0 6px 18px rgba(26, 14, 7, 0.05);
}

.fl-highlight-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #1A0E07;
  color: #F5A600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  margin-bottom: 14px;
}

.fl-highlight-card h2 {
  font-size: 17px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 6px 0;
}

.fl-highlight-card p {
  font-size: 13.5px;
  line-height: 1.55;
  color: #5C3B28;
  margin: 0;
}

.fl-legal-prose {
  max-width: 920px;
  margin: 40px auto 0;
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
  .fl-legal-hero { height: 220px; padding: 0 20px; }
  .fl-legal-hero-title { font-size: 30px; }
  .fl-legal-hero-sub { font-size: 14px; }
  .fl-policy-highlights { grid-template-columns: 1fr; gap: 14px; }
  .fl-legal-prose { margin-top: 28px; }
  .fl-legal-prose h2 { font-size: 20px; }
  .fl-legal-prose p { font-size: 15px; line-height: 1.7; }
}
</style>

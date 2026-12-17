<template>
  <div class="fl-about-page">
    <TopBar />
    <Navbar activePage="about" @openModal="isModalOpen = true" />

    <main class="fl-about-main">
      <div class="container">
        <!-- 1. Centered VIZORA Theme Banner -->
        <section class="fl-about-hero">
          <div class="fl-about-hero-copy">
            <h1 class="fl-about-hero-title">About Us</h1>
            <p class="fl-about-hero-sub">
              Premium masala powders, marination masalas and whole spices, crafted for flavour and packed with care.
            </p>
          </div>
        </section>

        <!-- 2. Clean ~200-Word About Us Text -->
        <section class="fl-about-prose">
          <h2>Who We Are</h2>
          <p>
            VIZORA FOODS is an Indian spice brand built around one idea: every dish deserves masala that tastes the way it should. Many packaged spices lose their colour and aroma long before they reach your kitchen. We started VIZORA to offer honest, full-flavoured masalas that home cooks and professional kitchens can rely on, batch after batch, without compromising on taste.
          </p>
          <p>
            Our range covers ready-to-use marination masalas, dehydrated vegetable powders such as onion, garlic, tomato, ginger and mint, everyday spices like red chilli and coriander powder, and whole spices including black pepper, cumin and garam masala. Every batch starts with carefully selected ingredients and is hygienically packed to lock in natural colour and aroma.
          </p>
          <p>
            Whether you are marinating chicken for a family dinner or cooking for a busy restaurant, VIZORA helps you get consistent, restaurant-style flavour with less effort. Order online for doorstep delivery, or contact us for bulk quantities for restaurants, caterers and retailers.
          </p>
        </section>

        <!-- 3. Visual Feature 1 (Image Left + Story Right) -->
        <section class="fl-about-feature">
          <div class="fl-feature-img">
            <img src="/assets/vizora-faq-spices.webp" alt="VIZORA Pure Spices &amp; Masalas" loading="lazy">
          </div>
          <div class="fl-feature-copy">
            <h3>Carefully Selected &amp; Finely Ground</h3>
            <p>
              We choose our spices and vegetables for their colour, aroma and pungency, then clean, dry and grind them with care so the flavour stays bright. Our marination blends are balanced to coat evenly and cook into a rich, authentic taste.
            </p>
            <p>
              The result is masala that blends smoothly into marinades and gravies and gives every dish a deep, even colour.
            </p>
          </div>
        </section>

        <!-- 4. Visual Feature 2 (Text Only) -->
        <section class="fl-about-feature is-text-only">
          <div class="fl-feature-copy">
            <h3>Quality Checked, Hygienically Packed &amp; Delivered Fast</h3>
            <p>
              From marination masalas like Mirch Mastani and Shaan-e-Nawabi Awadhi to everyday red chilli and coriander powder, every pack is checked for quality and weight before it leaves us.
            </p>
            <p>
              Pay by Cash on Delivery or secure online payment, track your parcel at every step, and keep your kitchen stocked with flavour you can trust.
            </p>
          </div>
        </section>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import WhatsAppFloat from '@/Components/WhatsAppFloat.vue';

const isModalOpen = ref(false);
</script>

<style scoped>
.fl-about-page {
  background-color: #FFFFFF;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-about-main {
  padding: 20px 0 68px;
}

/* 1. Hero Banner matching VIZORA Theme */
.fl-about-hero {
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

.fl-about-hero-copy {
  position: relative;
  z-index: 2;
  max-width: 640px;
}

.fl-about-hero-title {
  font-size: 50px;
  font-weight: 800;
  color: #FFFFFF;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-about-hero-sub {
  font-size: 16.5px;
  color: rgba(255, 255, 255, 0.88);
  margin: 0;
  line-height: 1.5;
}

/* 2. Clean ~200-Word Editorial Prose */
.fl-about-prose {
  max-width: 920px;
  margin: 44px auto 12px;
  padding: 0 8px;
}

.fl-about-prose h2 {
  font-size: 28px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 18px 0;
  letter-spacing: -0.02em;
}

.fl-about-prose p {
  font-size: 16.5px;
  line-height: 1.8;
  color: #374151;
  margin: 0 0 18px 0;
  font-weight: 400;
}

.fl-about-prose p:last-child {
  margin-bottom: 0;
}

/* 3 & 4. Visual Feature Rows */
.fl-about-feature {
  max-width: 960px;
  margin: 48px auto 0;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 38px;
  align-items: center;
}

.fl-about-feature.is-text-only {
  grid-template-columns: 1fr;
  max-width: 920px;
}

.fl-feature-img {
  border-radius: 18px;
  overflow: hidden;
  height: 290px;
  padding: 18px;
  background: linear-gradient(135deg, #FDF9F2 0%, #F5E9D6 100%);
  border: 1px solid #EAE0D0;
  box-shadow: 0 10px 26px rgba(26, 14, 7, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
}

.fl-feature-img img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.fl-feature-copy h3 {
  font-size: 24px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.25;
  margin: 0 0 12px 0;
  letter-spacing: -0.02em;
}

.fl-feature-copy p {
  font-size: 15px;
  line-height: 1.7;
  color: #5C3B28;
  margin: 0 0 12px 0;
}

.fl-feature-copy p:last-child {
  margin-bottom: 0;
}

@media (max-width: 900px) {
  .fl-about-feature {
    grid-template-columns: 1fr;
    gap: 22px;
  }
  .fl-about-feature.is-reverse .fl-feature-img {
    order: -1;
  }
  .fl-about-hero {
    padding: 0 28px;
    height: 220px;
  }
  .fl-about-hero-overlay {
    background: linear-gradient(112deg, rgba(26, 14, 7, 0.94) 0%, rgba(26, 14, 7, 0.55) 100%);
  }
  .fl-about-hero-title {
    font-size: 38px;
  }
  .fl-about-split {
    grid-template-columns: 1fr;
    gap: 24px;
  }
  .fl-about-metrics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>

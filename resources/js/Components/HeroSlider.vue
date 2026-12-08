<template>
  <section class="hero-section">
    <div class="container">
      <div
        class="hero-slider-wrapper"
        @mouseenter="pauseAutoplay"
        @mouseleave="startAutoplay"
      >
        <div class="hero-banner-card hero-banner-card--image">
          <img
            v-for="(slide, idx) in heroSlides"
            :key="slide.image"
            :src="slide.image"
            :alt="slide.alt"
            width="1440"
            height="540"
            :loading="idx === 0 ? 'eager' : 'lazy'"
            :fetchpriority="idx === 0 ? 'high' : 'auto'"
            decoding="async"
            class="hero-bg-img"
            :class="{
              'is-active': activeIndex === idx,
              'hero-bg-img--top': slide.alignTop,
            }"
          >

          <div class="hero-content hero-masala-content">
            <span class="hero-masala-eyebrow">
              <span class="hero-eyebrow-part">{{ eyebrowParts[0] }}</span>
              <span v-if="eyebrowParts[1]" class="hero-eyebrow-sep"> &bull; </span>
              <span v-if="eyebrowParts[1]" class="hero-eyebrow-part">{{ eyebrowParts[1] }}</span>
            </span>
            <h1 class="hero-masala-title">
              <span class="hero-title-desktop">
                {{ currentSlide.titleLine1 }}<br>
                {{ currentSlide.titleLine2 }} <span class="hero-masala-accent">{{ currentSlide.titleAccent }}</span>
              </span>
              <span class="hero-title-mobile">
                <span
                  v-for="(word, wIdx) in currentSlide.mobileWords"
                  :key="wIdx"
                  class="hero-word-row"
                  :class="{ 'hero-masala-accent': wIdx === currentSlide.mobileWords.length - 1 }"
                >{{ word }}</span>
              </span>
            </h1>
            <p class="hero-masala-subtext">
              {{ currentSlide.subtextLine1 }}<br>
              {{ currentSlide.subtextLine2 }}
            </p>
            <div class="hero-cta-group">
              <Link href="/products" class="hero-btn-primary hero-masala-btn">
                {{ currentSlide.cta }} <i class="fa-solid fa-arrow-right"></i>
              </Link>
            </div>
          </div>
        </div>

        <!-- Prev / Next Arrows -->
        <button
          type="button"
          class="hero-edge-btn prev"
          aria-label="Previous slide"
          @click="prevSlide"
        >
          <i class="fa-solid fa-chevron-left"></i>
        </button>
        <button
          type="button"
          class="hero-edge-btn next"
          aria-label="Next slide"
          @click="nextSlide"
        >
          <i class="fa-solid fa-chevron-right"></i>
        </button>

        <!-- Bottom Pagination Dashes -->
        <div class="hero-pagination-bar">
          <div class="hero-dashes-track">
            <button
              v-for="(_, idx) in heroSlides"
              :key="idx"
              type="button"
              class="hero-dash-pill"
              :class="{ active: activeIndex === idx }"
              :aria-label="`Go to slide ${idx + 1}`"
              @click="goToSlide(idx)"
            ></button>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';

defineProps({
  slides: {
    type: Array,
    default: () => []
  }
});

const heroSlides = [
  {
    image: '/assets/hero/vizora-mirch-e-azam.webp',
    alt: 'VIZORA Mirch E Azam',
    eyebrow: 'Pure Indian Spices • Crafted for Flavour',
    titleLine1: 'Authentic Spices.',
    titleLine2: 'Unforgettable',
    titleAccent: 'Taste.',
    mobileWords: ['Authentic', 'Spices.', 'Unforgettable', 'Taste.'],
    subtextLine1: 'Slow-roasted, aromatic masalas & signature spice blends',
    subtextLine2: 'crafted to elevate every meal.',
    cta: 'Explore Masalas',
  },
  {
    image: '/assets/hero/section 2.webp',
    alt: 'VIZORA Chicken Masala',
    eyebrow: 'Signature Chicken Masala • Bold Indian Flavour',
    titleLine1: 'Rich Chicken Masala.',
    titleLine2: 'Crafted for',
    titleAccent: 'Perfection.',
    mobileWords: ['Rich &', 'Bold Chicken', 'Crafted Masala.', 'Perfection.'],
    subtextLine1: 'Aromatic roasted spices & slow-ground blends made',
    subtextLine2: 'for juicy, smoky, restaurant-style chicken dishes.',
    cta: 'Shop Chicken Masala',
  },
  {
    image: '/assets/hero/section 3.webp?v=2',
    alt: 'VIZORA Whole Spices & Dehydrated Powders',
    eyebrow: '100% Pure & Natural • Farm to Kitchen',
    titleLine1: 'Pure Whole Spices.',
    titleLine2: 'Sealed in',
    titleAccent: 'Freshness.',
    mobileWords: ['Pure', 'Whole Spices.', 'Sealed in', 'Freshness.'],
    subtextLine1: 'Sun-dried dehydrated powders & handpicked whole masalas',
    subtextLine2: 'for authentic aroma in every Indian kitchen.',
    cta: 'Explore All Spices',
  },
];

const activeIndex = ref(0);
const currentSlide = computed(() => heroSlides[activeIndex.value]);
const eyebrowParts = computed(() =>
  String(currentSlide.value?.eyebrow || '')
    .split('•')
    .map((s) => s.trim())
    .filter(Boolean)
);
let autoplayTimer = null;

function nextSlide() {
  activeIndex.value = (activeIndex.value + 1) % heroSlides.length;
}

function prevSlide() {
  activeIndex.value = (activeIndex.value - 1 + heroSlides.length) % heroSlides.length;
}

function goToSlide(index) {
  activeIndex.value = index;
}

function startAutoplay() {
  pauseAutoplay();
  autoplayTimer = setInterval(nextSlide, 3000);
}

function pauseAutoplay() {
  if (autoplayTimer) {
    clearInterval(autoplayTimer);
    autoplayTimer = null;
  }
}

onMounted(startAutoplay);
onUnmounted(pauseAutoplay);
</script>

<style scoped>
.hero-slider-wrapper {
  position: relative;
}

.hero-banner-card--image {
  background: #190d06;
}

.hero-bg-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
  z-index: 0;
  opacity: 0;
  transition: opacity 0.5s ease;
  pointer-events: none;
}

.hero-bg-img.is-active {
  opacity: 1;
}

.hero-bg-img--top {
  object-position: center top;
}

.hero-masala-content {
  position: relative;
  z-index: 2;
  max-width: 470px;
  padding-left: 16px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.hero-masala-eyebrow {
  font-family: var(--font-main), 'Plus Jakarta Sans', sans-serif;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: #FCD34D;
  margin-bottom: 10px;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.55);
}

.hero-masala-title {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(28px, 3.6vw, 48px);
  font-weight: 700;
  line-height: 1.08;
  letter-spacing: -0.015em;
  color: #FFFBF4;
  margin: 0 0 12px 0;
  text-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
}

.hero-masala-accent {
  font-style: italic;
  font-weight: 700;
  color: #FBBF24;
}

.hero-masala-subtext {
  font-family: var(--font-main), 'Plus Jakarta Sans', sans-serif;
  font-size: 14.5px;
  font-weight: 400;
  line-height: 1.55;
  color: rgba(255, 248, 238, 0.9);
  margin: 0 0 20px 0;
  text-shadow: 0 2px 12px rgba(0, 0, 0, 0.55);
}

.hero-masala-btn {
  background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
  color: #1A0F07;
  font-weight: 700;
  box-shadow: 0 10px 24px rgba(217, 119, 6, 0.38);
}

.hero-masala-btn:hover {
  background: linear-gradient(135deg, #FBBF24 0%, #EA580C 100%);
  color: #FFFFFF;
}

/* Hero Action Row (Arrows + CTA) */
.hero-action-row {
  display: flex;
  align-items: center;
  gap: 24px;
  margin-top: 32px;
}

/* Slide arrows sit on the extreme left and right edges of the banner rather
   than beside the CTAs, so they read as banner controls and leave the copy
   block uncluttered. */
.hero-edge-btn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 6;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: rgba(26, 14, 7, 0.82);
  border: 1.5px solid rgba(245, 166, 0, 0.45);
  -webkit-backdrop-filter: blur(8px);
  backdrop-filter: blur(8px);
  color: #FFFFFF;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.28);
  transition: background-color 0.3s cubic-bezier(0.4, 0, 0.2, 1),
              border-color 0.3s cubic-bezier(0.4, 0, 0.2, 1),
              box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.hero-edge-btn.prev { left: 0; }
.hero-edge-btn.next { right: 0; }

.hero-edge-btn:hover {
  background-color: #EB6B24;
  border-color: #F5A600;
  box-shadow: 0 8px 22px rgba(235, 107, 36, 0.4);
}

.hero-edge-btn:focus-visible {
  outline: 2px solid #F5A600;
  outline-offset: 2px;
}

/* Pagination at Bottom Center */
.hero-pagination-bar {
  position: absolute;
  bottom: 18px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 10;
}

.hero-dashes-track {
  display: flex;
  align-items: center;
  gap: 8px;
}

.hero-dash-pill {
  border: none;
  padding: 0;
  width: 24px;
  height: 4px;
  border-radius: 2px;
  background-color: rgba(5, 0, 0, 0.35);
  cursor: pointer;
  transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

.hero-dash-pill:hover {
  background-color: rgba(5, 0, 0, 0.7);
}

.hero-dash-pill.active {
  width: 36px;
  background: #050000;
  box-shadow: none;
}

.hero-title-mobile {
  display: none;
}

@media (max-width: 768px) {
  .hero-action-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }

  /* Hide carousel arrows & pagination bars on mobile so they never overlap the CTA button */
  .hero-edge-btn,
  .hero-pagination-bar {
    display: none;
  }

  .hero-banner-card--image {
    height: 164px;
    min-height: 164px;
    padding: 12px 14px;
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
  }

  .hero-bg-img {
    -webkit-mask-image: none;
    mask-image: none;
    object-fit: cover;
    object-position: 76% center;
  }

  .hero-masala-content {
    flex: 0 0 48%;
    max-width: 48%;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    text-align: left;
    gap: 5px;
  }

  .hero-masala-eyebrow {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 1px;
    font-size: 7px;
    letter-spacing: 0.06em;
    line-height: 1.2;
    margin: 0;
    text-align: left;
  }

  .hero-eyebrow-sep {
    display: none;
  }

  .hero-masala-title {
    font-size: 14.5px;
    line-height: 1.08;
    margin: 0;
    text-align: left;
  }

  .hero-title-desktop {
    display: none;
  }

  .hero-title-mobile {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
  }

  .hero-word-row {
    display: block;
  }

  /* Keep mobile hero concise: eyebrow + 4-row headline + CTA only */
  .hero-masala-subtext {
    display: none;
  }

  .hero-cta-group {
    margin: 2px 0 0;
    justify-content: flex-start;
    width: auto;
  }

  .hero-masala-btn {
    padding: 6px 12px;
    font-size: 10px;
    min-height: 26px;
    line-height: 1;
    white-space: nowrap;
  }
}
</style>

<template>
  <div>
    <!-- 1. Promotional Offer & Sale Dual-Wheel Section -->
    <section
      v-if="offersEnabled && visibleOffers.length"
      ref="offersSectionRef"
      class="fl-offers-section"
      @mouseenter="offersPaused = true"
      @mouseleave="offersPaused = false"
      @touchstart.passive="offersPaused = true"
      @touchend.passive="offersPaused = false"
      @touchcancel.passive="offersPaused = false"
    >
      <div class="container">
        <div
          class="fl-wheel-stage"
          :class="[`is-theme-${currentOfferTheme}`, { 'is-paused': offersPaused }]"
          :style="{ background: currentOffer.bg }"
        >
          <!-- Ambient glow -->
          <div class="fl-wheel-glow"></div>

          <!-- Theme-matched falling particles (start only once section is in view) -->
          <div v-if="offersInView" class="fl-wheel-particles" aria-hidden="true">
            <span
              v-for="p in fallingParticles"
              :key="`${currentOfferTheme}-${p.id}`"
              class="fl-wheel-particle"
              :style="{
                left: p.left,
                animationDelay: p.delay,
                animationDuration: p.duration,
                '--sway': p.sway,
                '--p-scale': p.scale,
              }"
            >
              <!-- Snow -->
              <svg v-if="currentOfferTheme === 'snow'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07" />
                <path d="M9.5 4.5L12 7l2.5-2.5M9.5 19.5L12 17l2.5 2.5M4.5 9.5L7 12l-2.5 2.5M19.5 9.5L17 12l2.5 2.5" stroke-width="1.6" />
              </svg>
              <!-- Leaf (Patti) -->
              <svg v-else-if="currentOfferTheme === 'leaf'" viewBox="0 0 24 24" fill="currentColor">
                <path d="M19.5 3.5c-6.5.5-11.5 3.5-14 9-1.1 2.4-1.3 5.1-.5 7.5 2.4.8 5.1.6 7.5-.5 5.5-2.5 8.5-7.5 9-14 .1-1.1-.9-2.1-2-2zm-3.8 5.2c-2.6 2.2-5 5-7 8.1-.4.6-1.3.2-1-.5 1.9-3.4 4.5-6.4 7.4-8.7.6-.5 1.2.5.6 1.1z" />
              </svg>
              <!-- Chili (Mirch) -->
              <svg v-else viewBox="0 0 24 24" fill="none">
                <path d="M15.5 3.5c.8-.9 2.2-1.1 3-.4.4.4.5 1 .2 1.5-.6.9-1.6 1.3-2.5 1.1" stroke="#2F7D20" stroke-width="2" stroke-linecap="round" />
                <path d="M15.6 5.6c-1.3-.3-2.9.5-3.7 1.9-1.5 2.7-2.6 6.2-5.4 9.5-1.1 1.3-2.2 2.4-1.5 3.2.7.8 2.4.3 4.3-.7 4.3-2.3 7.5-6.7 8.4-10.7.4-1.6-.6-2.9-2.1-3.2z" fill="#DC2626" />
                <path d="M14.3 8.2c-.6 1.8-1.5 3.8-2.9 5.6" stroke="#FCA5A5" stroke-width="1.3" stroke-linecap="round" opacity="0.7" />
              </svg>
            </span>
          </div>

          <!-- Left Side -> Clean Offer Text (no left plate) -->
          <div class="fl-wheel-side fl-wheel-side--left">

            <div class="fl-wheel-content fl-wheel-content--left">
              <Transition name="fl-wheel-text" mode="out-in">
                <div
                  :key="'text-' + (currentOffer.id || currentOffer.title) + '-' + activeOfferIdx"
                  class="fl-wheel-text-inner"
                >
                  <h2 class="fl-offer-title">
                    {{ currentOffer.title }}
                  </h2>
                  <p
                    v-if="currentOffer.subtitle"
                    class="fl-offer-sub"
                  >
                    {{ currentOffer.subtitle }}
                  </p>
                  <Link
                    :href="currentOffer.href"
                    class="fl-offer-btn"
                  >
                    {{ currentOffer.buttonText }} <i class="fa-solid fa-arrow-right"></i>
                  </Link>
                </div>
              </Transition>
            </div>
          </div>

          <!-- Bottom Wheel Progress Bars -->
          <div v-if="visibleOffers.length > 1" class="fl-wheel-center">
            <div class="fl-wheel-dots" role="tablist" aria-label="Offer slides">
              <button
                v-for="(offer, oIdx) in visibleOffers"
                :key="'dot-' + (offer.id || offer.title) + '-' + oIdx"
                type="button"
                class="fl-wheel-nav-dot"
                :class="{ 'is-active': oIdx === activeOfferIdx }"
                :aria-label="`Show offer ${oIdx + 1}: ${offer.title}`"
                @click="selectOffer(oIdx)"
              >
                <span
                  v-if="oIdx === activeOfferIdx"
                  :key="'prog-' + activeOfferIdx"
                  class="fl-wheel-nav-progress"
                ></span>
              </button>
            </div>
          </div>

          <!-- Right Circle (Left half visible) -> Offer Image -->
          <div class="fl-wheel-side fl-wheel-side--right">
            <div
              class="fl-wheel-disc fl-wheel-disc--right"
              :style="{ transform: `translateY(-50%) rotate(${-wheelAngle}deg)` }"
            >
              <span class="fl-wheel-ring"></span>
              <span class="fl-wheel-ticks"></span>
            </div>

            <div class="fl-wheel-content fl-wheel-content--right">
              <Transition name="fl-wheel-art">
                <div
                  :key="'art-' + (currentOffer.id || currentOffer.title) + '-' + activeOfferIdx"
                  class="fl-wheel-art-frame"
                >
                  <img :src="currentOffer.image" :alt="currentOffer.title" decoding="async">
                </div>
              </Transition>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. Featured Products + Mega Grocery Sale Banner + Our Best Sellers -->
    <template v-for="(section, sIdx) in productSections" :key="section.titleLead + section.titleAccent">
      <section
        :id="sectionId(section)"
        class="fl-showcase-section"
        :class="{ 'is-alt': section.altBg }"
      >
        <div class="container">
          <div class="fl-showcase-header">
            <div>
              <div class="fl-showcase-title-row">
                <h2 class="fl-showcase-title">
                  {{ section.titleLead }}<template v-if="section.stackTitle"><br></template><template v-else-if="section.titleLead">&nbsp;</template><span>{{ section.titleAccent }}</span>
                </h2>
                <span v-if="section.badge" class="fl-showcase-badge">
                  <i class="fa-solid fa-bolt"></i> {{ section.badge }}
                </span>
              </div>
              <p v-if="section.subtitle" class="fl-showcase-sub">{{ section.subtitle }}</p>
            </div>
            <Link :href="section.viewAllHref" class="fl-showcase-view-all">
              View All <i class="fa-solid fa-arrow-right"></i>
            </Link>
          </div>

          <div
            class="fl-showcase-grid"
            :class="{ 'fl-showcase-grid--5': section.items.length === 5 }"
          >
            <div
              v-for="product in section.items"
              :key="product.id"
              class="fl-showcase-card"
            >
              <Link :href="productHref(product)" class="fl-card-link">
                <div class="fl-card-img-box" :class="{ 'is-contain': product.contain }">
                  <img :src="product.image" :alt="product.name" loading="lazy">
                </div>

                <div class="fl-card-info">
                  <h3 class="fl-card-title">{{ product.name }}</h3>
                  <p class="fl-card-unit">{{ product.unit }}</p>

                  <div class="fl-card-price-row">
                    <span class="fl-card-price">₹{{ product.price }}</span>
                    <span class="fl-card-old">₹{{ product.oldPrice }}</span>
                    <span class="fl-card-off">{{ product.off }}</span>
                  </div>

                  <div class="fl-card-rating">
                    <i class="fa-solid fa-star"></i>
                    <strong>{{ product.rating }}</strong>
                    <span>({{ product.reviews }} reviews)</span>
                  </div>
                </div>
              </Link>

              <div class="fl-card-body">
                <button
                  type="button"
                  class="fl-card-cart-btn"
                  @click="addToCart(product)"
                >
                  <i class="fa-solid fa-cart-shopping"></i>
                  {{ addedId === product.id ? 'Added!' : 'Add to Cart' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- How to Use (4 Reels, Hover to Play) -->
      <section v-if="section.titleLead === 'Dehydrated'" id="how-to-use" class="fl-mandi-section">
        <div class="container">
          <div class="fl-mandi-header">
            <h2 class="fl-mandi-title">How to <span>Use</span></h2>
          </div>

          <div
            class="fl-mandi-grid"
            :style="{ '--reels-cols': Math.min(displayReels.length, 6) }"
          >
            <div
              v-for="(reel, idx) in displayReels"
              :key="reel.id"
              class="fl-mandi-card"
              :class="{ 'is-playing': playingReelIdx === idx || activeEmbedIdx === idx }"
              @mouseenter="playReel(idx)"
              @mouseleave="pauseReel(idx)"
              @click="handleReelClick(idx, reel)"
            >
              <template v-if="reel.sourceType === 'youtube'">
                <iframe
                  v-if="(playingReelIdx === idx || activeEmbedIdx === idx) && (reel.watchUrl || reel.embedUrl)"
                  :src="activeEmbedIdx === idx ? reel.watchUrl : reel.embedUrl"
                  class="fl-mandi-video fl-mandi-iframe is-chromeless"
                  allow="autoplay; encrypted-media; picture-in-picture"
                ></iframe>
                <img v-else :src="reel.image" :alt="reel.title" class="fl-mandi-video" loading="lazy">
              </template>

              <template v-else>
                <video
                  v-if="playingReelIdx === idx && reel.video"
                  :ref="(el) => setReelVideoRef(idx, el)"
                  :src="reel.video"
                  :poster="reel.image"
                  autoplay
                  muted
                  loop
                  playsinline
                  preload="none"
                  class="fl-mandi-video"
                ></video>
                <img v-else :src="reel.image" :alt="reel.title" class="fl-mandi-video" loading="lazy">
              </template>

              <div class="fl-mandi-caption">
                <span>{{ reel.title }}</span>
              </div>
            </div>
          </div>
        </div>
      </section>
    </template>

    <!-- 5. Customer Reviews Section -->
    <section class="fl-reviews-section">
      <div class="container">
        <div class="fl-reviews-top">
          <h2 class="fl-reviews-heading">
            Read reviews,<br>
            ride with <span class="fl-rev-accent">confidence.</span>
          </h2>
          <div class="fl-reviews-trust">
            <span>4.8/5</span>
            <span class="fl-rev-sep">|</span>
            <span class="fl-tp-badge"><i class="fa-solid fa-star"></i> Trustpilot</span>
            <span class="fl-rev-sep">|</span>
            <span>Based on 5210 reviews</span>
          </div>
        </div>

        <div class="fl-reviews-grid">
          <!-- Left Intro & Arrows -->
          <div class="fl-rev-left">
            <div class="fl-rev-big-quote"><i class="fa-solid fa-quote-left"></i></div>
            <h3 class="fl-rev-left-title">
              What our<br>
              customers are<br>
              <span>saying</span>
            </h3>
            <span class="fl-rev-line"></span>
            <div class="fl-rev-arrows">
              <button type="button" class="fl-rev-arrow prev" aria-label="Previous review" @click="shiftReviews(-1)">
                <i class="fa-solid fa-arrow-left"></i>
              </button>
              <button type="button" class="fl-rev-arrow next" aria-label="Next review" @click="shiftReviews(1)">
                <i class="fa-solid fa-arrow-right"></i>
              </button>
            </div>
          </div>

          <!-- Review Cards -->
          <div class="fl-rev-cards-track">
            <article
              v-for="(rev, idx) in visibleReviews"
              :key="rev.id || (rev.name + idx)"
              class="fl-rev-card"
              :class="{ 'is-mint': idx === 1 }"
            >
              <div class="fl-rev-card-quote"><i class="fa-solid fa-quote-left"></i></div>
              <p class="fl-rev-text">{{ rev.text }}</p>
              <div class="fl-rev-stars">
                <i v-for="n in (rev.rating || 5)" :key="n" class="fa-solid fa-star"></i>
              </div>
              <div class="fl-rev-author">
                <div v-if="rev.icon" class="fl-rev-avatar-icon">
                  <i class="fa-solid" :class="rev.icon"></i>
                </div>
                <img v-else :src="rev.avatar" :alt="rev.name" loading="lazy">
                <div>
                  <strong>{{ rev.name }}</strong>
                  <span>{{ rev.location }}</span>
                </div>
              </div>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. FAQ Section -->
    <section v-if="faqsList.length" id="faq" class="fl-faq-section">
      <div class="container">
        <div class="fl-faq-grid">
          <!-- Left Intro + Basket PNG -->
          <div class="fl-faq-left">
            <span class="fl-faq-pill">
              <i class="fa-solid fa-leaf"></i> FAQ
            </span>
            <h2 class="fl-faq-title">
              Frequently Asked<br>
              <span>Questions</span>
            </h2>
            <div class="fl-faq-art">
              <img src="/assets/vizora-faq-spices.webp" alt="VIZORA Coriander Powder & Garam Masala" loading="lazy">
            </div>
          </div>

          <!-- Right Accordion List -->
          <div class="fl-faq-list">
            <div
              v-for="(item, idx) in faqsList"
              :key="item.id || item.q"
              class="fl-faq-item"
              :class="{ open: openFaqIdx === idx }"
            >
              <button
                type="button"
                class="fl-faq-q"
                :aria-expanded="openFaqIdx === idx"
                @click="openFaqIdx = openFaqIdx === idx ? -1 : idx"
              >
                <span>{{ item.q }}</span>
                <i class="fa-solid" :class="openFaqIdx === idx ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
              </button>
              <div v-show="openFaqIdx === idx" class="fl-faq-a">
                {{ item.a }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onBeforeUnmount, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useCart } from '@/composables/useCart';

const props = defineProps({
  offerConfig: {
    type: Object,
    default: () => null,
  },
  homeProductSections: {
    type: Object,
    default: () => ({}),
  },
  testimonials: {
    type: Array,
    default: () => [],
  },
  reels: {
    type: Array,
    default: () => [],
  },
  faqs: {
    type: Array,
    default: () => [],
  },
});

const { addItem } = useCart();
const addedId = ref(null);
const reviewOffset = ref(0);
const openFaqIdx = ref(0);
const playingReelIdx = ref(null);
const activeEmbedIdx = ref(null);
const reelVideoRefs = ref([]);

function sectionId(section) {
  if (section.titleLead === 'Marination') return 'marination-masala';
  if (section.titleLead === 'Dehydrated') return 'dehydrated-masala';
  if (section.titleLead === 'Best Spices') return 'best-spices';
  return undefined;
}

function setReelVideoRef(idx, el) {
  reelVideoRefs.value[idx] = el;
}

function playReel(idx) {
  playingReelIdx.value = idx;
  nextTick(() => {
    const video = reelVideoRefs.value[idx];
    if (video && video.getAttribute('src')) {
      video.play().catch(() => {});
    }
  });
}

function pauseReel(idx) {
  if (playingReelIdx.value === idx) {
    playingReelIdx.value = null;
  }
  const video = reelVideoRefs.value[idx];
  if (video) {
    video.pause();
    video.currentTime = 0;
  }
}

function handleReelClick(idx, reel) {
  if (reel.sourceType === 'youtube') {
    activeEmbedIdx.value = activeEmbedIdx.value === idx ? null : idx;
    return;
  }
  if (!reel.video) return;
  if (playingReelIdx.value !== idx) {
    playingReelIdx.value = idx;
    nextTick(() => {
      const video = reelVideoRefs.value[idx];
      if (video) {
        video.play().catch(() => {});
      }
    });
    return;
  }
  const video = reelVideoRefs.value[idx];
  if (video) {
    if (video.paused) {
      video.play().catch(() => {});
    } else {
      video.muted = !video.muted;
    }
  }
}

const offers = [
  {
    badge: 'Seasonal Fresh',
    icon: 'fa-leaf',
    iconColor: '#120904',
    badgeBg: '#F5A600',
    badgeColor: '#120904',
    titleColor: '#FFFBF4',
    subColor: '#F5E9D6',
    btnBg: '#F5A600',
    btnColor: '#120904',
    title: 'Up to 30% OFF',
    subtitle: 'on Fresh Fruits',
    href: '/products',
    image: '/assets/fruits and veggies.webp',
    bg: 'linear-gradient(135deg, #1E1008 0%, #3A1E10 100%)',
  },
  {
    badge: 'Pantry Savings',
    icon: 'fa-tag',
    iconColor: '#EB6B24',
    badgeBg: '#FFFFFF',
    badgeColor: '#1A0E07',
    titleColor: '#1A0E07',
    subColor: '#4A2E1B',
    btnBg: '#1A0E07',
    btnColor: '#FFFFFF',
    title: 'Up to 25% OFF',
    subtitle: 'on Everyday Staples',
    href: '/products',
    image: '/assets/store-categories-products.webp',
    bg: 'linear-gradient(135deg, #FBF4E9 0%, #F5E9D6 100%)',
  },
  {
    badge: 'Snack Bonanza',
    icon: 'fa-gift',
    iconColor: '#B83D0E',
    badgeBg: '#FFFBF4',
    badgeColor: '#1A0E07',
    titleColor: '#FFFFFF',
    subColor: '#FFF5EB',
    btnBg: '#1A0E07',
    btnColor: '#FFFFFF',
    title: 'Buy 1 Get 1 FREE',
    subtitle: 'on Selected Snacks',
    href: '/promotions',
    image: '/assets/cat-7.webp',
    bg: 'linear-gradient(135deg, #D9531E 0%, #B83D0E 100%)',
  },
];

const offerPalettes = [
  {
    bg: 'linear-gradient(135deg, #E8F5DF 0%, #D4ECC4 100%)',
    icon: 'fa-leaf',
    iconColor: '#3F9C1E',
    theme: 'leaf',
  },
  {
    bg: 'linear-gradient(135deg, #FDF4E1 0%, #F9E6BF 100%)',
    icon: 'fa-tag',
    iconColor: '#D97706',
    theme: 'chili',
  },
  {
    bg: 'linear-gradient(135deg, #E4F0FB 0%, #CEE2F7 100%)',
    icon: 'fa-gift',
    iconColor: '#0D9488',
    theme: 'snow',
  },
];

const fallingParticles = Array.from({ length: 24 }, (_, i) => ({
  id: i,
  left: `${2 + ((i * 4.1) % 94)}%`,
  delay: `${((i * 0.28) % 3.2).toFixed(2)}s`,
  duration: `${(3.6 + (i % 5) * 0.65).toFixed(2)}s`,
  sway: `${(i % 2 === 0 ? 1 : -1) * (10 + (i % 4) * 6)}px`,
  scale: (0.75 + (i % 4) * 0.16).toFixed(2),
}));

const offersPaused = ref(false);
const offersInView = ref(false);
const offersSectionRef = ref(null);
let offersObserver = null;
const offersEnabled = computed(() => props.offerConfig?.enabled !== false);

const offerMasalaPlateImages = [
  '/assets/offer-marinated-paneer.png',
  '/assets/offer-marinated-chicken.png',
  '/assets/offer-marinated-mutton.png',
];

const visibleOffers = computed(() => {
  const list = Array.isArray(props.offerConfig?.cards) && props.offerConfig.cards.length
    ? props.offerConfig.cards
    : offers;
  return list
    .filter((item) => item?.enabled !== false)
    .map((item, idx) => {
      const palette = offerPalettes[idx % 3];
      return {
        ...item,
        image: offerMasalaPlateImages[idx % offerMasalaPlateImages.length],
        bg: palette.bg,
        theme: palette.theme,
        icon: item.icon || palette.icon,
        iconColor: item.iconColor || palette.iconColor,
        buttonText: String(item.buttonText || '').trim() || 'Shop Now',
        href: String(item.href || '').trim() || '/products',
      };
    });
});

const activeOfferIdx = ref(0);
const wheelAngle = ref(0);
const OFFER_DURATION_MS = 5000;
let offerWheelTimer = null;
let offerRemainingMs = OFFER_DURATION_MS;
let offerLastTickAt = 0;

const stepAngle = computed(() => 360 / Math.max(visibleOffers.value.length, 3));

const currentOffer = computed(() => {
  const list = visibleOffers.value;
  if (!list.length) return offers[0];
  return list[activeOfferIdx.value % list.length] || list[0];
});

const currentOfferTheme = computed(() => currentOffer.value?.theme || 'leaf');

function rotateToNextOffer() {
  const total = visibleOffers.value.length;
  if (total <= 1) return;
  activeOfferIdx.value = (activeOfferIdx.value + 1) % total;
  wheelAngle.value += stepAngle.value;
}

function stopOfferTimer() {
  if (offerWheelTimer) {
    clearTimeout(offerWheelTimer);
    offerWheelTimer = null;
  }
}

function scheduleOfferAdvance(delay = OFFER_DURATION_MS) {
  stopOfferTimer();
  if (visibleOffers.value.length <= 1) return;
  offerRemainingMs = delay;
  if (offersPaused.value) return;
  offerLastTickAt = Date.now();
  offerWheelTimer = setTimeout(() => {
    rotateToNextOffer();
    scheduleOfferAdvance(OFFER_DURATION_MS);
  }, delay);
}

function startOfferTimer() {
  scheduleOfferAdvance(OFFER_DURATION_MS);
}

watch(offersPaused, (paused) => {
  if (paused) {
    if (offerLastTickAt) {
      offerRemainingMs = Math.max(200, offerRemainingMs - (Date.now() - offerLastTickAt));
    }
    stopOfferTimer();
  } else {
    scheduleOfferAdvance(offerRemainingMs);
  }
});

function selectOffer(idx) {
  const total = visibleOffers.value.length;
  if (!total || idx === activeOfferIdx.value) return;
  const diff = (idx - activeOfferIdx.value + total) % total;
  activeOfferIdx.value = idx;
  wheelAngle.value += diff * stepAngle.value;
  startOfferTimer();
}

watch(
  () => visibleOffers.value.length,
  (len) => {
    if (activeOfferIdx.value >= len) {
      activeOfferIdx.value = 0;
    }
    startOfferTimer();
  }
);

onMounted(() => {
  // Preload all offer plate images so slide transitions never flash or stall.
  offerMasalaPlateImages.forEach((src) => {
    const img = new Image();
    img.src = src;
  });

  startOfferTimer();

  if (typeof IntersectionObserver !== 'undefined' && offersSectionRef.value) {
    offersObserver = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting) {
          offersInView.value = true;
          offersObserver?.disconnect();
          offersObserver = null;
        }
      },
      { threshold: 0.45 },
    );
    offersObserver.observe(offersSectionRef.value);
  } else {
    offersInView.value = true;
  }
});

onBeforeUnmount(() => {
  stopOfferTimer();
  offersObserver?.disconnect();
  offersObserver = null;
});

const defaultProductSections = [
  {
    key: 'marination',
    titleLead: 'Marination',
    titleAccent: 'Masala',
    badge: 'Ready to Use',
    subtitle: '',
    viewAllHref: '/products',
    altBg: false,
    items: [
      { id: 'f1', name: 'Fresh Vegetables', unit: '1 kg', rating: '4.8', reviews: '2,426', price: 149, oldPrice: 179, off: '17% OFF', image: '/assets/vizora-garam-masala.webp', contain: true },
      { id: 'f2', name: 'Organic Milk', unit: '1 L', rating: '4.7', reviews: '1,920', price: 79, oldPrice: 89, off: '11% OFF', image: '/assets/vizora-tomato-powder.webp', contain: true },
      { id: 'f3', name: 'Grocery Essentials', unit: '500 g', rating: '4.5', reviews: '1,348', price: 149, oldPrice: 169, off: '12% OFF', image: '/assets/vizora-black-pepper.webp', contain: true },
      { id: 'f4', name: 'Daily Snacks Pack', unit: '400 g', rating: '4.6', reviews: '1,072', price: 229, oldPrice: 259, off: '12% OFF', image: '/assets/vizora-onion-powder.webp', contain: true },
      { id: 'f5', name: 'Dry Fruits Mix', unit: '250 g', rating: '4.7', reviews: '892', price: 249, oldPrice: 299, off: '17% OFF', image: '/assets/vizora-green-cardamom.webp', contain: true },
    ],
  },
  {
    key: 'dehydrated',
    titleLead: 'Dehydrated',
    titleAccent: 'Masala Powder',
    stackTitle: true,
    subtitle: '',
    viewAllHref: '/products',
    altBg: true,
    items: [
      { id: 'n2', name: 'Raw Forest Honey', unit: '500 g', rating: '4.9', reviews: '428', price: 349, oldPrice: 420, off: '17% OFF', image: '/assets/new-2.webp' },
      { id: 'n3', name: 'Organic Brown Chana', unit: '1 kg', rating: '4.6', reviews: '245', price: 115, oldPrice: 140, off: '18% OFF', image: '/uploads/products/6.webp' },
      { id: 'n4', name: 'A2 Cow Ghee', unit: '500 ml', rating: '4.9', reviews: '519', price: 599, oldPrice: 720, off: '17% OFF', image: '/assets/cat-3.webp' },
      { id: 'n5', name: 'Himalayan Pink Salt', unit: '1 kg', rating: '4.7', reviews: '384', price: 89, oldPrice: 115, off: '23% OFF', image: '/uploads/products/8.webp' },
    ],
  },
  {
    key: 'best_spices',
    titleLead: 'Best Spices',
    titleAccent: 'Masala',
    stackTitle: true,
    subtitle: '',
    viewAllHref: '/products',
    altBg: true,
    items: [
      { id: 'b1', name: 'Fresh Red Apples', unit: '1 kg', rating: '4.6', reviews: '1,248', price: 149, oldPrice: 209, off: '29% OFF', image: '/assets/best-1.webp' },
      { id: 'b2', name: 'Fresh Bananas', unit: '1 kg', rating: '4.5', reviews: '862', price: 59, oldPrice: 79, off: '23% OFF', image: '/assets/best-2.webp' },
      { id: 'b3', name: 'Fresh Tomatoes', unit: '1 kg', rating: '4.7', reviews: '1,356', price: 39, oldPrice: 54, off: '28% OFF', image: '/assets/best-3.webp' },
      { id: 'b4', name: 'Fresh Potatoes', unit: '2 kg', rating: '4.5', reviews: '983', price: 69, oldPrice: 99, off: '29% OFF', image: '/assets/best-4.webp' },
      { id: 'b5', name: 'Onions', unit: '1 kg', rating: '4.6', reviews: '1,142', price: 45, oldPrice: 65, off: '30% OFF', image: '/assets/best-5.webp' },
    ],
  },
];

const productSections = computed(() => defaultProductSections.map((section) => {
  const dynamicItems = props.homeProductSections?.[section.key];
  const list = Array.isArray(dynamicItems) && dynamicItems.length ? dynamicItems : section.items;
  return {
    ...section,
    items: list.slice(0, 5),
  };
}));

const mandiReels = [
  { id: 1, title: 'Marination Prep', sourceType: 'upload', image: '/assets/mandi-1.webp', video: '' },
  { id: 2, title: 'Slow-Roasted Blend', sourceType: 'upload', image: '/assets/mandi-2.webp', video: '' },
  { id: 3, title: 'Smoky Grill Finish', sourceType: 'upload', image: '/assets/mandi-3.webp', video: '' },
  { id: 4, title: 'Serve & Enjoy', sourceType: 'upload', image: '/assets/mandi-4.webp', video: '' },
];

const displayReels = computed(() => {
  const list = Array.isArray(props.reels) && props.reels.length ? props.reels : mandiReels;
  return list.slice(0, 6);
});

const reviews = [
  {
    name: 'Kiran',
    location: 'Bareilly, UP',
    avatar: '/assets/reviewer-1.webp',
    text: 'The produce is always fresh and the quality is very good. Delivery is on time and packaging is neat.',
  },
  {
    name: 'Sana Parveen',
    location: 'Rampur, UP',
    avatar: '/assets/reviewer-2.webp',
    text: 'I love the farm-fresh quality. The vegetables and fruits stay fresh for longer.',
  },
  {
    name: 'Mohd. Faizan',
    location: 'Lucknow, UP',
    avatar: '/assets/reviewer-3.webp',
    text: 'Great experience! Easy to order, fair prices and a good variety of daily groceries.',
  },
];

const activeReviews = computed(() => {
  if (Array.isArray(props.testimonials) && props.testimonials.length > 0) {
    return props.testimonials.map((item, idx) => ({
      id: item.id || `rev-${idx}`,
      name: item.name,
      location: item.role || item.tag || 'Verified Customer',
      text: item.quote,
      rating: item.rating || 5,
      icon: item.icon || 'fa-user-tie',
      avatar: `/assets/reviewer-${(idx % 3) + 1}.webp`,
    }));
  }

  return reviews;
});

const visibleReviews = computed(() => {
  const list = activeReviews.value;
  if (!list.length) return [];
  const count = Math.min(3, list.length);
  return Array.from({ length: count }, (_, i) => list[(i + reviewOffset.value) % list.length]);
});

function shiftReviews(dir) {
  const len = activeReviews.value.length;
  if (!len) return;
  reviewOffset.value = (reviewOffset.value + dir + len) % len;
}

const faqsList = computed(() => (Array.isArray(props.faqs) ? props.faqs : []));

function slugify(name) {
  return String(name || '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}

function productHref(product) {
  const slug = slugify(product.name);
  const params = new URLSearchParams({
    name: product.name,
    image: product.image,
    price: String(product.price),
    oldPrice: String(product.oldPrice),
    unit: product.unit,
    off: product.off,
    rating: product.rating,
    reviews: product.reviews,
  });

  return `/products/${slug}?${params.toString()}`;
}

function addToCart(product) {
  addItem(product);
  addedId.value = product.id;
  setTimeout(() => {
    if (addedId.value === product.id) addedId.value = null;
  }, 1200);
}
</script>

<style scoped>
.fl-offers-section {
  padding: 20px 0 28px;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-wheel-stage {
  position: relative;
  min-height: 430px;
  border-radius: 28px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border: 1px solid rgba(28, 16, 8, 0.08);
  box-shadow: 0 18px 44px rgba(28, 16, 8, 0.08);
  transition: background 0.8s cubic-bezier(0.22, 1, 0.36, 1);
}

.fl-wheel-glow {
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.45) 0%, transparent 65%);
  pointer-events: none;
  z-index: 1;
}

/* Falling theme particles (Snow on blue, Leaves on green, Chilies on orange) */
.fl-wheel-particles {
  position: absolute;
  inset: 0;
  overflow: hidden;
  pointer-events: none;
  z-index: 1;
}

.fl-wheel-particle {
  position: absolute;
  top: -36px;
  width: 22px;
  height: 22px;
  opacity: 0;
  will-change: transform, opacity;
  animation: flWheelFall 5.5s linear infinite;
}

.fl-wheel-particle svg {
  width: 100%;
  height: 100%;
  display: block;
}

.fl-wheel-stage.is-theme-snow .fl-wheel-particle {
  color: #FFFFFF;
  filter: drop-shadow(0 2px 6px rgba(37, 99, 235, 0.42)) drop-shadow(0 0 3px rgba(96, 165, 250, 0.65));
}

.fl-wheel-stage.is-theme-leaf .fl-wheel-particle {
  color: rgba(46, 125, 50, 0.65);
  filter: drop-shadow(0 2px 4px rgba(22, 101, 52, 0.14));
}

.fl-wheel-stage.is-theme-chili .fl-wheel-particle {
  filter: drop-shadow(0 2px 4px rgba(185, 28, 28, 0.18));
}

@keyframes flWheelFall {
  0% {
    transform: translate3d(0, -10px, 0) rotate(0deg) scale(var(--p-scale, 1));
    opacity: 0;
  }
  12% {
    opacity: 0.88;
  }
  85% {
    opacity: 0.85;
  }
  100% {
    transform: translate3d(var(--sway, 16px), 440px, 0) rotate(220deg) scale(var(--p-scale, 1));
    opacity: 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .fl-wheel-particles {
    display: none;
  }
}

.fl-wheel-side {
  position: relative;
  height: 430px;
  flex: 1 1 44%;
  display: flex;
  align-items: center;
  z-index: 2;
}

.fl-wheel-side--left {
  flex: 1 1 62%;
  justify-content: flex-start;
  padding-left: 56px;
  padding-bottom: 36px;
}

.fl-wheel-side--right {
  flex: 0 0 auto;
  justify-content: flex-end;
  padding-right: 44px;
  padding-bottom: 20px;
}

/* Right half-circle wheel: centered on the right edge so exactly half stays visible */
.fl-wheel-disc {
  position: absolute;
  top: 50%;
  width: 580px;
  height: 580px;
  border-radius: 50%;
  background: radial-gradient(circle at center, rgba(255, 255, 255, 0.88) 0%, rgba(255, 255, 255, 0.62) 64%, rgba(255, 255, 255, 0.25) 100%);
  border: 2px solid rgba(255, 255, 255, 0.9);
  box-shadow:
    0 12px 36px rgba(28, 16, 8, 0.08),
    inset 0 0 32px rgba(255, 255, 255, 0.7);
  transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1);
  will-change: transform;
  pointer-events: none;
}

.fl-wheel-disc--right {
  right: -290px;
}

.fl-wheel-ring {
  position: absolute;
  inset: 16px;
  border-radius: 50%;
  border: 2px dashed rgba(28, 16, 8, 0.14);
}

.fl-wheel-ticks {
  position: absolute;
  inset: 34px;
  border-radius: 50%;
  border: 1px solid rgba(235, 107, 36, 0.22);
}

.fl-wheel-content {
  position: relative;
  z-index: 3;
}

.fl-wheel-content--left {
  max-width: 680px;
}

.fl-wheel-text-inner {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  will-change: transform, opacity;
}

.fl-wheel-content--right {
  position: relative;
  width: 290px;
  height: 290px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.fl-wheel-art-frame {
  width: 290px;
  height: 290px;
  background: transparent;
  border: none;
  box-shadow: none;
  display: flex;
  align-items: center;
  justify-content: center;
  transform-origin: calc(100% + 44px) 50%;
  will-change: transform, opacity;
}

.fl-wheel-art-frame img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
  filter: drop-shadow(0 16px 26px rgba(28, 16, 8, 0.22));
}

/* Text reveals smoothly from the left (no circle rotation) */
.fl-wheel-text-enter-active,
.fl-wheel-text-leave-active {
  transition:
    transform 0.45s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.36s ease;
}

/* Image travels all the way along the right plate's circular radius:
   enters from below the bottom edge (-110deg) and exits past the top edge (+110deg). */
.fl-wheel-art-enter-active,
.fl-wheel-art-leave-active {
  transition:
    transform 0.9s cubic-bezier(0.22, 1, 0.36, 1),
    opacity 0.25s ease;
}

.fl-wheel-art-leave-active {
  position: absolute;
  inset: 0;
}

.fl-wheel-text-enter-from {
  opacity: 0;
  transform: translateX(-38px);
}

.fl-wheel-text-leave-to {
  opacity: 0;
  transform: translateX(18px);
}

.fl-wheel-art-enter-from {
  opacity: 0.4;
  transform: rotate(-110deg);
}

.fl-wheel-art-leave-to {
  opacity: 0.4;
  transform: rotate(110deg);
}

/* Bottom Wheel Counter & Progress Bars */
.fl-wheel-center {
  position: absolute;
  bottom: 16px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 4;
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 10px;
  padding: 0;
  flex-shrink: 0;
}

.fl-wheel-counter {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: #4A3525;
  background: rgba(255, 255, 255, 0.78);
  padding: 5px 12px;
  border-radius: 9999px;
  border: 1px solid rgba(28, 16, 8, 0.08);
  backdrop-filter: blur(6px);
}

.fl-wheel-counter-sep {
  margin: 0 4px;
  opacity: 0.45;
}

.fl-wheel-dots {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(255, 255, 255, 0.72);
  padding: 7px 11px;
  border-radius: 9999px;
  border: 1px solid rgba(28, 16, 8, 0.08);
}

.fl-wheel-nav-dot {
  position: relative;
  width: 10px;
  height: 10px;
  border-radius: 9999px;
  border: none;
  padding: 0;
  background: rgba(28, 16, 8, 0.2);
  cursor: pointer;
  overflow: hidden;
  transition: width 0.3s ease, background-color 0.3s ease;
}

.fl-wheel-nav-dot.is-active {
  width: 34px;
  background: rgba(28, 16, 8, 0.14);
}

.fl-wheel-nav-progress {
  position: absolute;
  inset: 0;
  background: #1A0E07;
  border-radius: 9999px;
  transform-origin: left center;
  animation: flWheelProgress 5s linear forwards;
}

.fl-wheel-stage.is-paused .fl-wheel-nav-progress {
  animation-play-state: paused;
}

@keyframes flWheelProgress {
  from {
    transform: scaleX(0);
  }
  to {
    transform: scaleX(1);
  }
}

.fl-offer-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(255, 255, 255, 0.92);
  color: #1C1008;
  font-size: 13px;
  font-weight: 600;
  padding: 6px 14px;
  border-radius: 9999px;
  margin-bottom: 14px;
  box-shadow: 0 2px 8px rgba(28, 16, 8, 0.06);
}

.fl-offer-title {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: clamp(50px, 5.4vw, 76px);
  font-weight: 700;
  color: #1C1008;
  line-height: 1.04;
  margin: 0 0 14px 0;
  letter-spacing: -0.02em;
}

.fl-offer-sub {
  font-family: var(--font-main), 'Plus Jakarta Sans', sans-serif;
  font-size: clamp(22px, 2.2vw, 30px);
  font-weight: 400;
  line-height: 1.4;
  color: #4A3525;
  margin: 0 0 28px 0;
}

.fl-offer-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  background-color: #1A0E07;
  color: #FFFFFF;
  font-family: var(--font-main), 'Plus Jakarta Sans', sans-serif;
  font-size: 17px;
  font-weight: 700;
  padding: 15px 34px;
  border-radius: 9999px;
  text-decoration: none;
  box-shadow: 0 8px 20px rgba(26, 14, 7, 0.18);
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.fl-offer-btn:hover {
  background-color: #2B160B;
  transform: translateY(-1px);
}

/* Featured Products & Best Sellers Shared Showcase Design */
.fl-showcase-section {
  padding: 40px 0;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-showcase-section.is-alt {
  background: #FFFFFF;
}

.fl-showcase-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 24px;
}

.fl-eyebrow-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 4px;
}

.fl-eyebrow {
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: #EB6B24;
  text-transform: uppercase;
}

.fl-eyebrow-line {
  width: 52px;
  height: 1px;
  background-color: #F5A600;
  display: inline-block;
}

.fl-showcase-title {
  font-size: 34px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.15;
  margin: 0 0 4px 0;
  letter-spacing: -0.025em;
}

.fl-showcase-title-row {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: 4px;
}

.fl-showcase-title-row .fl-showcase-title {
  margin: 0;
}

.fl-showcase-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #1A0E07;
  color: #FFFFFF;
  border: 1px solid rgba(245, 166, 0, 0.45);
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 5px 12px;
  border-radius: 9999px;
}

.fl-showcase-badge i {
  color: #F5A600;
}

.fl-showcase-title span {
  color: #EB6B24;
}

.fl-showcase-sub {
  font-size: 14px;
  color: #5C3B28;
  margin: 0;
  font-weight: 400;
}

.fl-showcase-view-all {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: transparent;
  border: 1.5px solid #1A0E07;
  border-radius: 9999px;
  padding: 9px 20px;
  font-size: 13.5px;
  font-weight: 700;
  color: #1A0E07;
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.fl-showcase-view-all:hover {
  background-color: #1A0E07;
  color: #F5A600;
}

.fl-showcase-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 16px;
}

.fl-showcase-grid--5 {
  grid-template-columns: repeat(5, minmax(0, 1fr));
}

.fl-showcase-card {
  background: #FFFFFF;
  border: 1px solid #EFE6D8;
  border-radius: 8px;
  padding: 10px;
  box-shadow: 0 2px 12px rgba(26, 14, 7, 0.05);
  display: flex;
  flex-direction: column;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.fl-showcase-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(26, 14, 7, 0.1);
}

.fl-card-img-box {
  background-color: #FBF5EB;
  border-radius: 6px;
  height: 210px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  overflow: hidden;
}

.fl-card-img-box img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.fl-card-img-box.is-contain {
  background-color: #F6F0E6;
  padding: 6px;
}

.fl-card-img-box.is-contain img {
  object-fit: contain;
  mix-blend-mode: multiply;
}

.fl-card-link {
  display: flex;
  flex-direction: column;
  flex: 1;
  text-decoration: none;
  color: inherit;
  cursor: pointer;
}

.fl-card-link:hover .fl-card-title {
  color: #1A0E07;
}

.fl-card-info {
  padding: 8px 4px 0;
  display: flex;
  flex-direction: column;
  flex: 1;
}

.fl-card-body {
  padding: 0 4px 2px;
  display: flex;
  flex-direction: column;
}

.fl-card-title {
  font-size: 14px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 2px 0;
  line-height: 1.3;
}

.fl-card-unit {
  font-size: 12px;
  color: #6B7280;
  margin: 0 0 6px 0;
}

.fl-card-rating {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  margin-top: auto;
  margin-bottom: 10px;
}

.fl-card-rating i {
  color: #F59E0B;
  font-size: 12px;
}

.fl-card-rating strong {
  color: #111827;
  font-weight: 700;
}

.fl-card-rating span {
  color: #6B7280;
  font-size: 11.5px;
}

.fl-card-price-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  margin-bottom: 6px;
}

.fl-card-price {
  font-size: 16px;
  font-weight: 800;
  color: #111827;
}

.fl-card-old {
  font-size: 12px;
  color: #9CA3AF;
  text-decoration: line-through;
}

.fl-card-off {
  background-color: #FEF0C7;
  color: #92400E;
  color: #1A0E07;
  font-size: 10.5px;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 9999px;
}

.fl-card-cart-btn {
  width: 100%;
  height: 36px;
  border: none;
  border-radius: 8px;
  background-color: #1A0E07;
  color: #FFFFFF;
  font-family: inherit;
  font-size: 12.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

.fl-card-cart-btn:hover {
  background-color: #2B160B;
}

/* Mega Grocery Sale Full-Bleed Photographic Banner */
.fl-mega-sale-section {
  padding: 40px 0 32px;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-mega-sale-card {
  position: relative;
  border-radius: 20px;
  height: 275px;
  min-height: 275px;
  padding: 36px 48px;
  display: flex;
  align-items: center;
  overflow: hidden;
  background-color: #1A0E07;
  background-image: url('/assets/mega-sale-banner-bg.webp');
  background-size: cover;
  background-position: right center;
  box-shadow: 0 12px 30px rgba(26, 14, 7, 0.14);
}

.fl-mega-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(95deg, rgba(26, 14, 7, 0.96) 0%, rgba(26, 14, 7, 0.88) 44%, rgba(26, 14, 7, 0.18) 74%, rgba(26, 14, 7, 0) 100%);
  pointer-events: none;
}

.fl-mega-left {
  position: relative;
  z-index: 2;
  max-width: 560px;
}

.fl-deal-pill {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background-color: rgba(245, 166, 0, 0.18);
  border: 1px solid rgba(245, 166, 0, 0.35);
  color: #FEF0C7;
  font-size: 13.5px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  margin-bottom: 12px;
}

.fl-mega-title {
  font-size: 46px;
  font-weight: 800;
  color: #FFFFFF;
  line-height: 1.08;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-mega-sub {
  font-size: 17px;
  color: rgba(255, 255, 255, 0.88);
  margin: 0 0 20px 0;
}

.fl-mega-meta {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 24px;
}

.fl-mega-off-pill {
  background-color: #FEF0C7;
  color: #1A0E07;
  font-size: 16px;
  font-weight: 700;
  padding: 6px 16px;
  border-radius: 9999px;
}

.fl-mega-off-pill strong {
  font-weight: 800;
  font-size: 18px;
}

.fl-mega-sep {
  width: 1px;
  height: 22px;
  background-color: rgba(255, 255, 255, 0.28);
}

.fl-mega-date {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 16px;
  font-weight: 700;
  color: #FFFFFF;
}

.fl-mega-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  background-color: #EB6B24;
  color: #FFFFFF;
  font-size: 14.5px;
  font-weight: 700;
  padding: 12px 28px;
  border-radius: 9999px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(235, 107, 36, 0.35);
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.fl-mega-btn:hover {
  background-color: #C94D12;
  transform: translateY(-1px);
}

/* Organic & Pesticide-Free Banner */
.fl-organic-banner-section {
  padding: 24px 0 36px;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-organic-banner-card {
  position: relative;
  border-radius: 20px;
  height: 275px;
  min-height: 275px;
  padding: 36px 48px;
  display: flex;
  align-items: center;
  overflow: hidden;
  background-color: #1A0E07;
  background-image: url('/assets/organic-banner-bg.webp');
  background-size: cover;
  background-position: right center;
  box-shadow: 0 12px 30px rgba(26, 14, 7, 0.14);
}

.fl-organic-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(95deg, rgba(26, 14, 7, 0.96) 0%, rgba(26, 14, 7, 0.88) 42%, rgba(26, 14, 7, 0.18) 72%, rgba(26, 14, 7, 0) 100%);
  pointer-events: none;
}

.fl-organic-copy {
  position: relative;
  z-index: 2;
  max-width: 580px;
}

.fl-organic-title {
  font-size: 46px;
  font-weight: 800;
  color: #FFFFFF;
  line-height: 1.08;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-organic-sub {
  font-size: 17px;
  color: rgba(255, 255, 255, 0.88);
  margin: 0 0 24px 0;
}

.fl-organic-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  background: #EB6B24;
  color: #FFFFFF;
  font-size: 14.5px;
  font-weight: 700;
  padding: 12px 28px;
  border-radius: 9999px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(235, 107, 36, 0.35);
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.fl-organic-btn:hover {
  background: #C94D12;
  transform: translateY(-1px);
}

@media (max-width: 768px) {
  .fl-mega-sale-card,
  .fl-organic-banner-card {
    height: auto;
    min-height: 210px;
    padding: 24px 20px;
    background-position: right center;
  }
  .fl-mega-overlay,
  .fl-organic-overlay {
    background: linear-gradient(95deg, rgba(26, 14, 7, 0.94) 0%, rgba(26, 14, 7, 0.78) 58%, rgba(26, 14, 7, 0.22) 100%);
  }
  .fl-mega-title,
  .fl-organic-title {
    font-size: 25px;
  }
  .fl-mega-sub,
  .fl-organic-sub {
    font-size: 13.5px;
    margin-bottom: 14px;
  }
  .fl-mega-meta {
    gap: 10px;
    margin-bottom: 16px;
  }
  .fl-mega-off-pill {
    font-size: 13px;
    padding: 5px 12px;
  }
  .fl-mega-off-pill strong {
    font-size: 14.5px;
  }
  .fl-mega-date {
    font-size: 13px;
  }
  .fl-mega-btn,
  .fl-organic-btn {
    padding: 10px 20px;
    font-size: 13px;
  }
}

@media (max-width: 900px) {
  .fl-mega-sale-card {
    flex-direction: column;
    align-items: flex-start;
    padding: 24px 20px;
  }
  .fl-mega-right {
    width: 100%;
    justify-content: center;
  }
  .fl-mega-title {
    font-size: 28px;
  }
}

/* Meet Our Popular Farmers Section */
.fl-farmers-section {
  padding: 52px 0;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-farmers-header {
  text-align: center;
  margin-bottom: 34px;
}

.fl-farmers-title {
  font-size: 34px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 12px 0;
  letter-spacing: -0.025em;
}

.fl-farmers-sub {
  font-size: 16px;
  line-height: 1.6;
  color: #5C3B28;
  max-width: 650px;
  margin: 0 auto;
  font-weight: 400;
}

.fl-farmers-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 18px;
}

.fl-farmer-card {
  position: relative;
  border-radius: 16px;
  overflow: hidden;
  height: 345px;
  background: #1A241E;
  box-shadow: 0 8px 22px rgba(26, 14, 7, 0.12);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.fl-farmer-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 14px 30px rgba(26, 14, 7, 0.2);
}

.fl-farmer-bg {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top center;
  display: block;
  transition: transform 0.35s ease;
}

.fl-farmer-card:hover .fl-farmer-bg {
  transform: scale(1.04);
}

.fl-farmer-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(0, 0, 0, 0) 62%, rgba(0, 0, 0, 0.72) 100%);
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  align-items: center;
  text-align: center;
  padding: 18px 14px;
}

.fl-farmer-name {
  font-size: 16.5px;
  font-weight: 800;
  color: #FFFFFF;
  margin: 0 0 4px 0;
}

.fl-farmer-loc {
  font-size: 12.5px;
  color: #FEF0C7;
  font-weight: 500;
  margin: 0;
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.fl-farmer-loc i {
  color: #F5A600;
  font-size: 11.5px;
}

/* How to Use (4 Reels) Section */
.fl-mandi-section {
  padding: 40px 0;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-mandi-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 20px;
}

.fl-mandi-title {
  font-size: 32px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0;
  letter-spacing: -0.025em;
  line-height: 1.15;
}

.fl-mandi-title span {
  color: #EB6B24;
}

.fl-mandi-grid {
  display: grid;
  grid-template-columns: repeat(var(--reels-cols, 4), minmax(165px, 210px));
  justify-content: space-evenly;
  gap: 18px;
}

.fl-mandi-card {
  position: relative;
  display: block;
  width: 100%;
  max-width: 210px;
  aspect-ratio: 9 / 16;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 22px rgba(26, 14, 7, 0.1);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
  background: #1A0E07;
  cursor: pointer;
}

.fl-mandi-iframe {
  border: 0;
}

.fl-mandi-iframe.is-chromeless {
  pointer-events: none;
}

.fl-mandi-source-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  width: 30px;
  height: 30px;
  border-radius: 9999px;
  background: rgba(26, 14, 7, 0.72);
  color: #FFFFFF;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
  backdrop-filter: blur(4px);
}

.fl-mandi-card:hover,
.fl-mandi-card.is-playing {
  transform: translateY(-4px);
  box-shadow: 0 14px 32px rgba(26, 14, 7, 0.18);
}

.fl-mandi-video {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.fl-mandi-caption {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 28px 14px 14px;
  background: linear-gradient(180deg, rgba(26, 14, 7, 0) 0%, rgba(26, 14, 7, 0.88) 100%);
  color: #FFFBF4;
  font-size: 14px;
  font-weight: 700;
  letter-spacing: -0.01em;
  pointer-events: none;
}

/* Customer Reviews Section */
.fl-reviews-section {
  padding: 56px 0 64px;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-reviews-top {
  text-align: center;
  margin-bottom: 40px;
}

.fl-reviews-heading {
  font-size: 38px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.15;
  margin: 0 0 16px 0;
  letter-spacing: -0.025em;
}

.fl-rev-accent {
  color: #EB6B24;
  position: relative;
  display: inline-block;
}

.fl-rev-accent::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -4px;
  height: 4px;
  background-color: #F5A600;
  border-radius: 9999px;
}

.fl-reviews-trust {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  font-size: 13.5px;
  font-weight: 600;
  color: #374151;
  flex-wrap: wrap;
  justify-content: center;
}

.fl-rev-sep {
  color: #D1D5DB;
}

.fl-tp-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-weight: 700;
  color: #111827;
}

.fl-tp-badge i {
  color: #EB6B24;
}

.fl-reviews-grid {
  display: grid;
  grid-template-columns: 0.72fr 1fr 1fr 1fr;
  gap: 20px;
  align-items: center;
}

.fl-rev-big-quote {
  font-size: 42px;
  color: #EAE0D0;
  line-height: 1;
  margin-bottom: 10px;
}

.fl-rev-left-title {
  font-size: 24px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.2;
  margin: 0;
}

.fl-rev-left-title span {
  color: #EB6B24;
}

.fl-rev-line {
  display: block;
  width: 68px;
  height: 2px;
  background-color: #F5A600;
  margin: 16px 0 18px;
}

.fl-rev-arrows {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-rev-arrow {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: 1px solid #D5E4CE;
  background: #FFFFFF;
  color: #1A0E07;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 13px;
  transition: transform 0.15s ease;
}

.fl-rev-arrow.next {
  background: #1A0E07;
  border-color: #1A0E07;
  color: #FFFFFF;
}

.fl-rev-arrow:hover {
  transform: scale(1.06);
}

.fl-rev-card {
  background: #FFFFFF;
  border: 1px solid #EDF2EA;
  border-radius: 16px;
  padding: 24px 22px;
  box-shadow: 0 6px 22px rgba(26, 14, 7, 0.06);
  display: flex;
  flex-direction: column;
  min-height: 250px;
}

.fl-rev-card.is-mint {
  background: #FDF9F2;
  border-color: #F1E6D6;
}

.fl-rev-card-quote {
  font-size: 24px;
  color: #EAE0D0;
  line-height: 1;
  margin-bottom: 12px;
}

.fl-rev-text {
  font-size: 13.5px;
  line-height: 1.6;
  color: #1F2937;
  margin: 0 0 20px 0;
  flex: 1;
}

.fl-rev-stars {
  display: flex;
  gap: 4px;
  color: #EB6B24;
  font-size: 14px;
  margin-bottom: 14px;
}

.fl-rev-author {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-rev-author img,
.fl-rev-avatar-icon {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.fl-rev-avatar-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(20, 83, 45, 0.12);
  color: #14532D;
  font-size: 16px;
}

.fl-rev-author strong {
  display: block;
  font-size: 14px;
  font-weight: 800;
  color: #111827;
}

.fl-rev-author span {
  display: block;
  font-size: 12px;
  color: #6B7280;
}

/* FAQ Section */
.fl-faq-section {
  padding: 60px 0 64px;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-faq-grid {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 44px;
  align-items: start;
}

.fl-faq-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 12.5px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  margin-bottom: 14px;
}

.fl-faq-pill i {
  color: #EB6B24;
}

.fl-faq-title {
  font-size: 40px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.08;
  margin: 0 0 14px 0;
  letter-spacing: -0.025em;
}

.fl-faq-title span {
  color: #1A0E07;
}

.fl-faq-sub {
  font-size: 14.5px;
  line-height: 1.55;
  color: #5C3B28;
  max-width: 290px;
  margin: 0 0 24px 0;
}

.fl-faq-art {
  position: relative;
  max-width: 440px;
  width: 100%;
  margin-top: 20px;
  padding-bottom: 0;
}

.fl-faq-art::after {
  content: '';
  position: absolute;
  left: 4%;
  right: 4%;
  bottom: 14px;
  height: 16px;
  background: radial-gradient(ellipse at center, rgba(26, 14, 7, 0.36) 0%, rgba(26, 14, 7, 0) 72%);
  pointer-events: none;
  z-index: 0;
}

.fl-faq-art img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}

.fl-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.fl-faq-item {
  background: #FFFFFF;
  border: 1px solid #EAE0D0;
  border-radius: 12px;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.fl-faq-item.open {
  background: #FFFFFF;
  border-color: #EAE0D0;
}

.fl-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 17px 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  text-align: left;
  font-family: inherit;
  font-size: 15.5px;
  font-weight: 700;
  color: #1A0E07;
  cursor: pointer;
}

.fl-faq-q i {
  font-size: 12px;
  color: #1A0E07;
  flex-shrink: 0;
}

.fl-faq-a {
  padding: 0 22px 18px;
  font-size: 14px;
  line-height: 1.6;
  color: #374151;
}

@media (max-width: 960px) {
  .fl-faq-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }
  .fl-faq-art {
    display: none;
  }
  .fl-faq-title {
    font-size: 30px;
  }
}

.fl-rev-cards-track {
  display: contents;
}

@media (max-width: 1024px) {
  .fl-reviews-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .fl-rev-left {
    grid-column: 1 / -1;
  }
}

@media (max-width: 768px) {
  .fl-reviews-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  .fl-reviews-heading {
    font-size: 28px;
  }
  .fl-rev-arrows {
    display: none;
  }
  .fl-rev-cards-track {
    display: flex;
    gap: 14px;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 6px;
    scrollbar-width: none;
  }
  .fl-rev-cards-track::-webkit-scrollbar {
    display: none;
  }
  .fl-rev-cards-track .fl-rev-card {
    flex: 0 0 84%;
    scroll-snap-align: start;
  }
}

/* FAQ Section */
.fl-faq-section {
  padding: 60px 0 64px;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-faq-grid {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 44px;
  align-items: start;
}

.fl-faq-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 12.5px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  margin-bottom: 14px;
}

.fl-faq-pill i {
  color: #EB6B24;
}

.fl-faq-title {
  font-size: 40px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.08;
  margin: 0 0 14px 0;
  letter-spacing: -0.025em;
}

.fl-faq-title span {
  color: #1A0E07;
}

.fl-faq-sub {
  font-size: 14.5px;
  line-height: 1.55;
  color: #5C3B28;
  max-width: 290px;
  margin: 0 0 24px 0;
}

.fl-faq-art {
  position: relative;
  max-width: 440px;
  width: 100%;
  margin-top: 20px;
  padding-bottom: 0;
}

.fl-faq-art::after {
  content: '';
  position: absolute;
  left: 4%;
  right: 4%;
  bottom: 14px;
  height: 16px;
  background: radial-gradient(ellipse at center, rgba(26, 14, 7, 0.36) 0%, rgba(26, 14, 7, 0) 72%);
  pointer-events: none;
  z-index: 0;
}

.fl-faq-art img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}

.fl-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.fl-faq-item {
  background: #FFFFFF;
  border: 1px solid #EAE0D0;
  border-radius: 12px;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.fl-faq-item.open {
  background: #FFFFFF;
  border-color: #EAE0D0;
}

.fl-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 17px 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  text-align: left;
  font-family: inherit;
  font-size: 15.5px;
  font-weight: 700;
  color: #1A0E07;
  cursor: pointer;
}

.fl-faq-q i {
  font-size: 12px;
  color: #1A0E07;
  flex-shrink: 0;
}

.fl-faq-a {
  padding: 0 22px 18px;
  font-size: 14px;
  line-height: 1.6;
  color: #374151;
}

@media (max-width: 960px) {
  .fl-faq-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }
  .fl-faq-art {
    display: none;
  }
  .fl-faq-title {
    font-size: 30px;
  }
}

@media (max-width: 1024px) {
  .fl-mandi-grid {
    grid-template-columns: repeat(2, 210px);
    gap: 20px;
  }
}

@media (max-width: 640px) {
  .fl-mandi-grid {
    display: flex;
    justify-content: flex-start;
    overflow-x: auto;
    gap: 12px;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }
  .fl-mandi-grid::-webkit-scrollbar {
    display: none;
  }
  .fl-mandi-grid > * {
    flex: 0 0 48%;
    width: auto;
    min-width: 160px;
  }
  .fl-mandi-video {
    height: 100%;
  }
  .fl-mandi-title {
    font-size: 22px;
  }
}

/* Customer Reviews Section */
.fl-reviews-section {
  padding: 56px 0 64px;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-reviews-top {
  text-align: center;
  margin-bottom: 40px;
}

.fl-reviews-heading {
  font-size: 38px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.15;
  margin: 0 0 16px 0;
  letter-spacing: -0.025em;
}

.fl-rev-accent {
  color: #EB6B24;
  position: relative;
  display: inline-block;
}

.fl-rev-accent::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -4px;
  height: 4px;
  background-color: #F5A600;
  border-radius: 9999px;
}

.fl-reviews-trust {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  font-size: 13.5px;
  font-weight: 600;
  color: #374151;
  flex-wrap: wrap;
  justify-content: center;
}

.fl-rev-sep {
  color: #D1D5DB;
}

.fl-tp-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-weight: 700;
  color: #111827;
}

.fl-tp-badge i {
  color: #EB6B24;
}

.fl-reviews-grid {
  display: grid;
  grid-template-columns: 0.72fr 1fr 1fr 1fr;
  gap: 20px;
  align-items: center;
}

.fl-rev-big-quote {
  font-size: 42px;
  color: #EAE0D0;
  line-height: 1;
  margin-bottom: 10px;
}

.fl-rev-left-title {
  font-size: 24px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.2;
  margin: 0;
}

.fl-rev-left-title span {
  color: #EB6B24;
}

.fl-rev-line {
  display: block;
  width: 68px;
  height: 2px;
  background-color: #F5A600;
  margin: 16px 0 18px;
}

.fl-rev-arrows {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-rev-arrow {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  border: 1px solid #D5E4CE;
  background: #FFFFFF;
  color: #1A0E07;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 13px;
  transition: transform 0.15s ease;
}

.fl-rev-arrow.next {
  background: #1A0E07;
  border-color: #1A0E07;
  color: #FFFFFF;
}

.fl-rev-arrow:hover {
  transform: scale(1.06);
}

.fl-rev-card {
  background: #FFFFFF;
  border: 1px solid #EDF2EA;
  border-radius: 16px;
  padding: 24px 22px;
  box-shadow: 0 6px 22px rgba(26, 14, 7, 0.06);
  display: flex;
  flex-direction: column;
  min-height: 250px;
}

.fl-rev-card.is-mint {
  background: #FDF9F2;
  border-color: #F1E6D6;
}

.fl-rev-card-quote {
  font-size: 24px;
  color: #EAE0D0;
  line-height: 1;
  margin-bottom: 12px;
}

.fl-rev-text {
  font-size: 13.5px;
  line-height: 1.6;
  color: #1F2937;
  margin: 0 0 20px 0;
  flex: 1;
}

.fl-rev-stars {
  display: flex;
  gap: 4px;
  color: #EB6B24;
  font-size: 14px;
  margin-bottom: 14px;
}

.fl-rev-author {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-rev-author img,
.fl-rev-avatar-icon {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.fl-rev-avatar-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(20, 83, 45, 0.12);
  color: #14532D;
  font-size: 16px;
}

.fl-rev-author strong {
  display: block;
  font-size: 14px;
  font-weight: 800;
  color: #111827;
}

.fl-rev-author span {
  display: block;
  font-size: 12px;
  color: #6B7280;
}

/* FAQ Section */
.fl-faq-section {
  padding: 60px 0 64px;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-faq-grid {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 44px;
  align-items: start;
}

.fl-faq-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 12.5px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  margin-bottom: 14px;
}

.fl-faq-pill i {
  color: #EB6B24;
}

.fl-faq-title {
  font-size: 40px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.08;
  margin: 0 0 14px 0;
  letter-spacing: -0.025em;
}

.fl-faq-title span {
  color: #1A0E07;
}

.fl-faq-sub {
  font-size: 14.5px;
  line-height: 1.55;
  color: #5C3B28;
  max-width: 290px;
  margin: 0 0 24px 0;
}

.fl-faq-art {
  position: relative;
  max-width: 440px;
  width: 100%;
  margin-top: 20px;
  padding-bottom: 0;
}

.fl-faq-art::after {
  content: '';
  position: absolute;
  left: 4%;
  right: 4%;
  bottom: 14px;
  height: 16px;
  background: radial-gradient(ellipse at center, rgba(26, 14, 7, 0.36) 0%, rgba(26, 14, 7, 0) 72%);
  pointer-events: none;
  z-index: 0;
}

.fl-faq-art img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}

.fl-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.fl-faq-item {
  background: #FFFFFF;
  border: 1px solid #EAE0D0;
  border-radius: 12px;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.fl-faq-item.open {
  background: #FFFFFF;
  border-color: #EAE0D0;
}

.fl-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 17px 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  text-align: left;
  font-family: inherit;
  font-size: 15.5px;
  font-weight: 700;
  color: #1A0E07;
  cursor: pointer;
}

.fl-faq-q i {
  font-size: 12px;
  color: #1A0E07;
  flex-shrink: 0;
}

.fl-faq-a {
  padding: 0 22px 18px;
  font-size: 14px;
  line-height: 1.6;
  color: #374151;
}

@media (max-width: 960px) {
  .fl-faq-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }
  .fl-faq-art {
    display: none;
  }
  .fl-faq-title {
    font-size: 30px;
  }
}

.fl-rev-cards-track {
  display: contents;
}

@media (max-width: 1024px) {
  .fl-reviews-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .fl-rev-left {
    grid-column: 1 / -1;
  }
}

@media (max-width: 768px) {
  .fl-reviews-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
  .fl-reviews-heading {
    font-size: 28px;
  }
  .fl-rev-arrows {
    display: none;
  }
  .fl-rev-cards-track {
    display: flex;
    gap: 14px;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 6px;
    scrollbar-width: none;
  }
  .fl-rev-cards-track::-webkit-scrollbar {
    display: none;
  }
  .fl-rev-cards-track .fl-rev-card {
    flex: 0 0 84%;
    scroll-snap-align: start;
  }
}

/* FAQ Section */
.fl-faq-section {
  padding: 60px 0 64px;
  background: #FBF5EB;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  scroll-margin-top: 120px;
}

.fl-faq-grid {
  display: grid;
  grid-template-columns: 0.9fr 1.1fr;
  gap: 44px;
  align-items: start;
}

.fl-faq-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 12.5px;
  font-weight: 700;
  padding: 5px 14px;
  border-radius: 9999px;
  margin-bottom: 14px;
}

.fl-faq-pill i {
  color: #EB6B24;
}

.fl-faq-title {
  font-size: 40px;
  font-weight: 800;
  color: #1A0E07;
  line-height: 1.08;
  margin: 0 0 14px 0;
  letter-spacing: -0.025em;
}

.fl-faq-title span {
  color: #1A0E07;
}

.fl-faq-sub {
  font-size: 14.5px;
  line-height: 1.55;
  color: #5C3B28;
  max-width: 290px;
  margin: 0 0 24px 0;
}

.fl-faq-art {
  position: relative;
  max-width: 440px;
  width: 100%;
  margin-top: 20px;
  padding-bottom: 0;
}

.fl-faq-art::after {
  content: '';
  position: absolute;
  left: 4%;
  right: 4%;
  bottom: 14px;
  height: 16px;
  background: radial-gradient(ellipse at center, rgba(26, 14, 7, 0.36) 0%, rgba(26, 14, 7, 0) 72%);
  pointer-events: none;
  z-index: 0;
}

.fl-faq-art img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}

.fl-faq-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.fl-faq-item {
  background: #FFFFFF;
  border: 1px solid #EAE0D0;
  border-radius: 12px;
  transition: background-color 0.2s ease, border-color 0.2s ease;
}

.fl-faq-item.open {
  background: #FFFFFF;
  border-color: #EAE0D0;
}

.fl-faq-q {
  width: 100%;
  background: transparent;
  border: none;
  padding: 17px 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  text-align: left;
  font-family: inherit;
  font-size: 15.5px;
  font-weight: 700;
  color: #1A0E07;
  cursor: pointer;
}

.fl-faq-q i {
  font-size: 12px;
  color: #1A0E07;
  flex-shrink: 0;
}

.fl-faq-a {
  padding: 0 22px 18px;
  font-size: 14px;
  line-height: 1.6;
  color: #374151;
}

@media (max-width: 960px) {
  .fl-faq-grid {
    grid-template-columns: 1fr;
    gap: 28px;
  }
  .fl-faq-art {
    display: none;
  }
  .fl-faq-title {
    font-size: 30px;
  }
}

@media (max-width: 1024px) {
  .fl-farmers-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .fl-farmers-section {
    padding: 28px 0;
  }
  .fl-farmers-grid {
    display: flex;
    overflow-x: auto;
    gap: 10px;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }
  .fl-farmers-grid::-webkit-scrollbar {
    display: none;
  }
  .fl-farmers-grid > * {
    flex: 0 0 38%;
    min-width: 136px;
    height: 165px;
  }
  .fl-farmers-title {
    font-size: 18px;
  }
  .fl-farmers-sub {
    font-size: 12.5px;
  }
}

@media (max-width: 1140px) {
  .fl-showcase-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

/* Organic & Pesticide-Free Banner */
.fl-organic-banner-section {
  padding: 24px 0 36px;
  background: #FFFFFF;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-organic-banner-card {
  position: relative;
  border-radius: 20px;
  height: 275px;
  min-height: 275px;
  padding: 36px 48px;
  display: flex;
  align-items: center;
  overflow: hidden;
  background-color: #1A0E07;
  background-image: url('/assets/organic-banner-bg.webp');
  background-size: cover;
  background-position: right center;
  box-shadow: 0 12px 30px rgba(26, 14, 7, 0.14);
}

.fl-organic-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(95deg, rgba(26, 14, 7, 0.96) 0%, rgba(26, 14, 7, 0.88) 42%, rgba(26, 14, 7, 0.18) 72%, rgba(26, 14, 7, 0) 100%);
  pointer-events: none;
}

.fl-organic-copy {
  position: relative;
  z-index: 2;
  max-width: 580px;
}

.fl-organic-title {
  font-size: 46px;
  font-weight: 800;
  color: #FFFFFF;
  line-height: 1.08;
  margin: 0 0 10px 0;
  letter-spacing: -0.025em;
}

.fl-organic-sub {
  font-size: 17px;
  color: rgba(255, 255, 255, 0.88);
  margin: 0 0 24px 0;
}

.fl-organic-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  background: #EB6B24;
  color: #FFFFFF;
  font-size: 14.5px;
  font-weight: 700;
  padding: 12px 28px;
  border-radius: 9999px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(235, 107, 36, 0.35);
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.fl-organic-btn:hover {
  background: #C94D12;
  transform: translateY(-1px);
}

@media (max-width: 768px) {
  .fl-mega-sale-card,
  .fl-organic-banner-card {
    height: auto;
    min-height: 240px;
    padding: 28px 24px;
    background-position: center;
  }
  .fl-organic-overlay {
    background: linear-gradient(180deg, rgba(26, 14, 7, 0.92) 0%, rgba(26, 14, 7, 0.72) 100%);
  }
  .fl-organic-title {
    font-size: 26px;
  }
}

@media (max-width: 900px) {
  .fl-wheel-stage {
    min-height: 330px;
  }
  .fl-wheel-side {
    height: 330px;
  }
  .fl-wheel-side--left {
    padding-left: 26px;
  }
  .fl-wheel-side--right {
    padding-right: 26px;
  }
  .fl-wheel-disc {
    width: 460px;
    height: 460px;
  }
  .fl-wheel-disc--right {
    right: -230px;
  }
  .fl-wheel-content--right {
    width: 210px;
    height: 210px;
  }
  .fl-wheel-art-frame {
    width: 210px;
    height: 210px;
    transform-origin: calc(100% + 26px) 50%;
  }
  .fl-offer-title {
    font-size: 46px;
  }
  .fl-offer-sub {
    font-size: 20px;
  }
}

@media (max-width: 640px) {
  .fl-offers-section {
    padding: 12px 0 16px;
  }
  .fl-wheel-stage {
    min-height: 265px;
    border-radius: 20px;
    padding-bottom: 34px;
  }
  .fl-wheel-side {
    height: 235px;
  }
  .fl-wheel-side--left {
    padding-left: 16px;
    flex: 1 1 56%;
  }
  .fl-wheel-side--right {
    padding-right: 14px;
    flex: 1 1 44%;
  }
  .fl-wheel-disc {
    width: 320px;
    height: 320px;
  }
  .fl-wheel-disc--right {
    right: -160px;
  }
  .fl-wheel-center {
    position: absolute;
    bottom: 8px;
    left: 50%;
    transform: translateX(-50%);
    flex-direction: row;
    gap: 8px;
  }
  .fl-wheel-content--right {
    width: 136px;
    height: 136px;
  }
  .fl-wheel-art-frame {
    width: 136px;
    height: 136px;
    transform-origin: calc(100% + 14px) 50%;
  }
  .fl-offer-title {
    font-size: 32px;
    line-height: 1.08;
    margin-bottom: 6px;
  }
  .fl-offer-sub {
    font-size: 16px;
    margin-bottom: 16px;
  }
  .fl-offer-btn {
    white-space: nowrap;
    padding: 11px 22px;
    font-size: 14px;
  }
  .fl-showcase-section {
    padding: 22px 0;
  }
  .fl-showcase-header {
    margin-bottom: 14px;
  }
  .fl-showcase-sub {
    font-size: 12.5px;
  }
  .fl-showcase-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }
  .fl-showcase-grid .fl-showcase-card:nth-child(n + 5) {
    display: none;
  }
  .fl-showcase-card {
    padding: 8px;
    border-radius: 12px;
  }
  .fl-card-img-box {
    height: 118px;
    border-radius: 9px;
  }
  .fl-card-info {
    padding: 8px 2px 0;
  }
  .fl-card-title {
    font-size: 13px;
    line-height: 1.25;
  }
  .fl-card-unit {
    font-size: 11px;
    margin-bottom: 5px;
  }
  .fl-card-rating {
    font-size: 11px;
    margin-bottom: 6px;
  }
  .fl-card-price-row {
    gap: 6px;
    margin-bottom: 9px;
  }
  .fl-card-price {
    font-size: 15px;
  }
  .fl-card-old {
    font-size: 11.5px;
  }
  .fl-card-off {
    font-size: 9.5px;
    padding: 2px 6px;
  }
  .fl-card-body {
    padding: 0 2px 2px;
  }
  .fl-card-cart-btn {
    height: 34px;
    font-size: 12.5px;
    border-radius: 8px;
    gap: 6px;
  }
  .fl-showcase-title {
    font-size: 20px;
  }
  .fl-showcase-view-all {
    font-size: 12.5px;
  }
}
</style>

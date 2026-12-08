<template>
  <section class="fl-cat-strip">
    <div class="container">
      <div class="fl-cat-mobile-head">
        <span>CATEGORIES</span>
        <Link href="/categories">See All <i class="fa-solid fa-chevron-right"></i></Link>
      </div>
      <div
        class="fl-cat-strip-grid"
        :class="{ 'is-few-mobile': displayCategories.length + 1 <= 4 }"
        :style="{
          '--cat-cols': Math.min(displayCategories.length + 1, 9),
          '--cat-cols-tablet': Math.min(displayCategories.length + 1, 5),
        }"
      >
        <Link
          v-for="item in displayCategories"
          :key="item.id || item.name"
          :href="item.href || `/products?category=${encodeURIComponent(item.name)}`"
          class="fl-cat-tile"
        >
          <div class="fl-cat-thumb">
            <img :src="item.image" :alt="item.name" loading="lazy">
          </div>
          <span class="fl-cat-label">{{ item.name }}</span>
        </Link>

        <Link href="/categories" class="fl-cat-tile fl-cat-view-all">
          <div class="fl-cat-grid-icon">
            <i class="fa-solid fa-border-all"></i>
          </div>
          <span class="fl-cat-label">View All<br>Categories</span>
        </Link>
      </div>

      <!-- Mobile/Tablet 4-Item Trust Strip -->
      <div class="fl-mobile-trust-bar">
        <div class="fl-trust-item">
          <i class="fa-solid fa-truck-fast"></i>
          <span>Fresh &amp;<br>Hygienic</span>
        </div>
        <div class="fl-trust-item">
          <i class="fa-regular fa-circle-check"></i>
          <span>Quality<br>Assured</span>
        </div>
        <div class="fl-trust-item">
          <i class="fa-solid fa-hand-holding-dollar"></i>
          <span>Fair<br>Prices</span>
        </div>
        <div class="fl-trust-item">
          <i class="fa-solid fa-seedling"></i>
          <span>Direct from<br>Farmers</span>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  stats: {
    type: Array,
    default: () => []
  },
  categories: {
    type: Array,
    default: () => []
  }
});

const defaultCategories = [
  { id: 'cat-1', name: 'Dal & Pulses', image: '/assets/cat-1.webp', href: '/products?category=Dal' },
  { id: 'cat-2', name: 'Masala & Spices', image: '/assets/cat-2.webp', href: '/products?category=Spices' },
  { id: 'cat-3', name: 'Oils & Ghee', image: '/assets/cat-3.webp', href: '/products?category=Oils' },
  { id: 'cat-4', name: 'Dry Fruits', image: '/assets/cat-4.webp', href: '/products?category=Dry+Fruits' },
  { id: 'cat-5', name: 'Tea & Coffee', image: '/assets/cat-5.webp', href: '/products?category=Beverages' },
  { id: 'cat-6', name: 'Sauces & Spreads', image: '/assets/cat-6.webp', href: '/products?category=Sauces' },
  { id: 'cat-7', name: 'Snacks', image: '/assets/cat-7.webp', href: '/products?category=Snacks' },
  { id: 'cat-8', name: 'Pickles', image: '/assets/cat-8.webp', href: '/products?category=Pickles' },
];

const displayCategories = computed(() =>
  Array.isArray(props.categories) && props.categories.length ? props.categories : defaultCategories,
);
</script>

<style scoped>
.fl-cat-strip {
  padding: 18px 0 18px;
  background: #FFFFFF;
}

.fl-cat-strip-grid {
  display: grid;
  grid-template-columns: repeat(var(--cat-cols, 9), minmax(0, 1fr));
  gap: 14px;
}

.fl-cat-tile {
  background: transparent;
  border: none;
  border-radius: 0;
  padding: 6px 4px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: flex-start;
  text-align: center;
  text-decoration: none;
  transition: transform 0.2s ease;
}

.fl-cat-tile:hover {
  transform: translateY(-3px);
}

.fl-cat-tile:hover .fl-cat-label {
  color: #1A0E07;
}

.fl-cat-thumb {
  width: 86px;
  height: 86px;
  border-radius: 50%;
  background: #F3F8EF;
  border: 1.5px solid #EAE0D0;
  box-shadow: 0 4px 12px rgba(26, 14, 7, 0.07);
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  margin-bottom: 10px;
}

.fl-cat-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.fl-cat-label {
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  font-size: 14px;
  font-weight: 700;
  line-height: 1.28;
  color: #111827;
  transition: color 0.2s ease;
}

.fl-cat-view-all {
  background: transparent;
  border: none;
  justify-content: flex-start;
}

.fl-cat-grid-icon {
  width: 86px;
  height: 86px;
  border-radius: 50%;
  background: #EFF7EA;
  border: 1.5px solid #EAE0D0;
  box-shadow: 0 4px 12px rgba(26, 14, 7, 0.07);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #1A0E07;
  font-size: 30px;
  margin-bottom: 10px;
}

.fl-cat-mobile-head,
.fl-mobile-trust-bar {
  display: none;
}

@media (max-width: 960px) {
  .fl-mobile-trust-bar {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 4px;
    background: #F1F9EB;
    border: 1px solid #EAE0D0;
    border-radius: 12px;
    padding: 9px 6px;
    margin-top: 10px;
  }
  .fl-trust-item {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: 9.5px;
    font-weight: 700;
    line-height: 1.2;
    color: #1A0E07;
    text-align: left;
  }
  .fl-trust-item i {
    font-size: 13px;
    color: #EB6B24;
    flex-shrink: 0;
  }
}

@media (max-width: 1024px) {
  .fl-cat-strip-grid {
    grid-template-columns: repeat(var(--cat-cols-tablet, 5), minmax(0, 1fr));
    gap: 12px;
  }
  .fl-cat-thumb,
  .fl-cat-grid-icon {
    width: 76px;
    height: 76px;
  }
  .fl-cat-label {
    font-size: 13px;
  }
}

@media (max-width: 640px) {
  .fl-cat-strip {
    padding: 12px 0 10px;
  }
  .fl-cat-mobile-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
  }
  .fl-cat-mobile-head span {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.08em;
    color: #4B5563;
  }
  .fl-cat-mobile-head a {
    font-size: 12px;
    font-weight: 700;
    color: #EB6B24;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .fl-cat-strip-grid {
    display: flex;
    overflow-x: auto;
    gap: 12px;
    padding-bottom: 4px;
    scrollbar-width: none;
    -webkit-overflow-scrolling: touch;
  }
  .fl-cat-strip-grid::-webkit-scrollbar {
    display: none;
  }
  .fl-cat-strip-grid.is-few-mobile {
    overflow-x: visible;
    justify-content: space-around;
  }
  .fl-cat-strip-grid.is-few-mobile .fl-cat-tile {
    flex: 1 1 0;
  }
  .fl-cat-tile {
    flex: 0 0 74px;
    padding: 0;
  }
  .fl-cat-thumb {
    width: 66px;
    height: 66px;
    border-radius: 50%;
    padding: 0;
    margin-bottom: 6px;
  }
  .fl-cat-grid-icon {
    width: 66px;
    height: 66px;
    border-radius: 50%;
    font-size: 22px;
    margin-bottom: 6px;
  }
  .fl-cat-label {
    font-size: 11.5px;
    line-height: 1.2;
  }
}
</style>

<template>
  <div
    v-if="announcement.enabled && announcement.items.length"
    class="fl-top-bar"
    :style="{ backgroundColor: announcement.bgColor }"
  >
    <div class="container fl-top-bar-inner">
      <i class="fa-solid fa-leaf fl-top-leaf"></i>
      <template v-for="(item, idx) in announcement.items" :key="idx">
        <span v-if="idx > 0" class="fl-top-sep">|</span>
        <span>{{ item }}</span>
      </template>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useSite } from '@/composables/useSite';

const { site } = useSite();

const announcement = computed(() => {
  const cfg = site.value?.announcement || {};
  const items = Array.isArray(cfg.items) ? cfg.items : [];

  return {
    enabled: cfg.enabled !== false,
    bgColor: cfg.bgColor || '#1A0E07',
    items,
  };
});
</script>

<style scoped>
.fl-top-bar {
  background-color: #1A0E07;
  color: #FFFFFF;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  max-width: 100%;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
  font-size: 12.5px;
  font-weight: 500;
}

.fl-top-bar-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 100%;
}

.fl-top-leaf {
  color: #F5A600;
  font-size: 12px;
}

.fl-top-sep {
  opacity: 0.45;
}

@media (max-width: 640px) {
  .fl-top-bar {
    font-size: 11px;
    height: 30px;
  }
  .fl-top-bar-inner {
    gap: 6px;
  }
}
</style>

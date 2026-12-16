<template>
  <div class="fl-track-page">
    <TopBar />
    <Navbar activePage="" @openModal="isModalOpen = true" />

    <main class="fl-track-main">
      <div class="container">
        <div class="fl-track-card">
          <h1>Track Your Order</h1>
          <p class="fl-track-sub">Enter your Order Number (e.g. VZ-123456) or Delhivery AWB along with your phone number.</p>

          <form class="fl-track-form" @submit.prevent="lookup">
            <input v-model="query" type="text" required placeholder="Order Number or AWB">
            <input v-model="phone" type="tel" required inputmode="numeric" minlength="10" maxlength="15" placeholder="10-digit mobile number">
            <button type="submit" :disabled="loading">
              {{ loading ? 'Checking...' : 'Track Order' }}
            </button>
          </form>

          <p v-if="error" class="fl-track-err">{{ error }}</p>

          <div v-if="order" class="fl-track-result">
            <div class="fl-track-head">
              <div>
                <strong>#{{ order.order_number }}</strong>
                <span>Placed {{ order.created_at }}</span>
              </div>
              <span class="fl-status-pill" :class="`is-${order.status}`">{{ order.status_label }}</span>
            </div>

            <div class="fl-track-meta">
              <p><strong>Destination:</strong> {{ order.city }}, {{ order.state }} - {{ order.pincode }}</p>
              <p v-if="order.awb_number">
                <strong>{{ order.courier_name }} AWB:</strong> {{ order.awb_number }}
                <a v-if="order.tracking_url" :href="order.tracking_url" target="_blank" rel="noopener noreferrer">
                  Track on Delhivery &rarr;
                </a>
              </p>
              <p v-if="order.delhivery_status">
                <strong>Latest Courier Status:</strong> {{ order.delhivery_status }}
                <span v-if="order.delhivery_location"> ({{ order.delhivery_location }})</span>
              </p>
            </div>

            <div v-if="order.tracking_scans?.length" class="fl-track-scans">
              <h3>Shipment Timeline</h3>
              <div v-for="(s, idx) in order.tracking_scans" :key="idx" class="fl-scan-row">
                <span class="fl-scan-dot"></span>
                <div>
                  <strong>{{ s.scan }}</strong>
                  <span v-if="s.location"> — {{ s.location }}</span>
                  <div class="fl-scan-time">{{ s.time }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';

const isModalOpen = ref(false);
const query = ref('');
const phone = ref('');
const loading = ref(false);
const error = ref('');
const order = ref(null);

async function lookup() {
  if (loading.value) return;
  loading.value = true;
  error.value = '';
  order.value = null;
  try {
    const { data } = await axios.post('/track-order/lookup', {
      query: query.value,
      phone: phone.value,
    });
    order.value = data.order;
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to find order details.';
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.fl-track-page {
  min-height: 100vh;
  background: #FAF5EE;
  display: flex;
  flex-direction: column;
}
.fl-track-main {
  flex: 1;
  padding: 36px 0 64px;
}
.fl-track-card {
  max-width: 720px;
  margin: 0 auto;
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 28px;
}
.fl-track-card h1 {
  margin: 0 0 6px;
  font-size: 26px;
  color: #1A0E07;
}
.fl-track-sub {
  margin: 0 0 18px;
  color: #6E5A49;
  font-size: 14px;
}
.fl-track-form {
  display: grid;
  grid-template-columns: 1fr 1fr auto;
  gap: 10px;
}
.fl-track-form input {
  height: 42px;
  border: 1px solid #DDD0C0;
  border-radius: 10px;
  padding: 0 12px;
  font-size: 14px;
}
.fl-track-form button {
  height: 42px;
  padding: 0 18px;
  border: none;
  border-radius: 10px;
  background: #1A0E07;
  color: #FFFFFF;
  font-weight: 700;
  cursor: pointer;
}
.fl-track-err {
  margin: 12px 0 0;
  color: #DC2626;
  font-weight: 600;
  font-size: 13.5px;
}
.fl-track-result {
  margin-top: 22px;
  padding-top: 18px;
  border-top: 1px solid #EFE5D8;
}
.fl-track-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.fl-track-head strong {
  font-size: 18px;
  color: #1A0E07;
  margin-right: 10px;
}
.fl-track-head span {
  font-size: 13px;
  color: #7C6A5B;
}
.fl-status-pill {
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 800;
  background: #FEF3C7;
  color: #B45309;
}
.fl-status-pill.is-delivered { background: #DCFCE7; color: #15803D; }
.fl-status-pill.is-cancelled { background: #FEE2E2; color: #B91C1C; }
.fl-track-meta {
  margin-top: 12px;
  font-size: 13.5px;
  color: #4A372B;
}
.fl-track-meta p {
  margin: 6px 0;
}
.fl-track-scans {
  margin-top: 16px;
}
.fl-track-scans h3 {
  font-size: 14px;
  margin: 0 0 10px;
}
.fl-scan-row {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
  font-size: 13px;
}
.fl-scan-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #1A0E07;
  margin-top: 5px;
  flex-shrink: 0;
}
.fl-scan-time {
  font-size: 11.5px;
  color: #7C6A5B;
}
@media (max-width: 640px) {
  .fl-track-form {
    grid-template-columns: 1fr;
  }
}
</style>

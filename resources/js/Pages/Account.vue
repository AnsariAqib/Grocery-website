<template>
  <div class="fl-account-page">
    <TopBar />
    <Navbar activePage="" @openModal="isCatalogueOpen = true" />

    <main class="fl-acc-main">
      <div class="container">
        <!-- Top Profile Hero Card -->
        <section class="fl-acc-hero">
          <div class="fl-acc-hero-left">
            <div class="fl-acc-avatar">{{ userInitials }}</div>
            <div>
              <div class="fl-acc-badges">
                <span class="fl-acc-id-pill">User ID: #USR-{{ user.id }}</span>
                <span v-if="user.joined_at" class="fl-acc-joined">Member since {{ user.joined_at }}</span>
              </div>
              <h1 class="fl-acc-name">{{ user.name }}</h1>
              <p class="fl-acc-email">
                <i class="fa-regular fa-envelope"></i> {{ user.email }}
              </p>
            </div>
          </div>

          <div class="fl-acc-hero-actions">
            <Link href="/products" class="fl-acc-btn-outline">
              <i class="fa-solid fa-bag-shopping"></i> Shop Products
            </Link>
            <button
              type="button"
              class="fl-acc-btn-logout"
              :disabled="loggingOut"
              @click="handleLogout"
            >
              <i :class="loggingOut ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-right-from-bracket'"></i>
              <span>{{ loggingOut ? 'Signing out...' : 'Sign Out' }}</span>
            </button>
          </div>
        </section>

        <!-- Summary Stats -->
        <section class="fl-acc-stats">
          <div class="fl-stat-card">
            <div class="fl-stat-icon is-brown"><i class="fa-solid fa-box"></i></div>
            <div>
              <span class="fl-stat-label">Total Orders</span>
              <strong class="fl-stat-val">{{ localStats.total_orders }}</strong>
            </div>
          </div>
          <div class="fl-stat-card">
            <div class="fl-stat-icon is-amber"><i class="fa-solid fa-clock"></i></div>
            <div>
              <span class="fl-stat-label">Pending Orders</span>
              <strong class="fl-stat-val">{{ localStats.pending_orders }}</strong>
            </div>
          </div>
          <div class="fl-stat-card">
            <div class="fl-stat-icon is-green"><i class="fa-solid fa-circle-check"></i></div>
            <div>
              <span class="fl-stat-label">Delivered</span>
              <strong class="fl-stat-val">{{ localStats.delivered_orders }}</strong>
            </div>
          </div>
          <div class="fl-stat-card">
            <div class="fl-stat-icon is-terracotta"><i class="fa-solid fa-indian-rupee-sign"></i></div>
            <div>
              <span class="fl-stat-label">Total Spent</span>
              <strong class="fl-stat-val">₹{{ formatPrice(localStats.total_spent) }}</strong>
            </div>
          </div>
        </section>

        <!-- Navigation Tabs -->
        <div class="fl-acc-tabs">
          <button
            type="button"
            class="fl-acc-tab"
            :class="{ active: activeTab === 'orders' }"
            @click="activeTab = 'orders'"
          >
            <i class="fa-solid fa-receipt"></i>
            <span>My Orders ({{ localOrders.length }})</span>
          </button>
          <button
            type="button"
            class="fl-acc-tab"
            :class="{ active: activeTab === 'profile' }"
            @click="activeTab = 'profile'"
          >
            <i class="fa-solid fa-user-gear"></i>
            <span>Profile &amp; Security</span>
          </button>
        </div>

        <!-- TAB 1: MY ORDERS -->
        <section v-if="activeTab === 'orders'" class="fl-orders-wrap">
          <div v-if="orderNotice" class="fl-acc-alert is-success" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ orderNotice }}</span>
          </div>
          <div v-if="orderError" class="fl-acc-alert is-error" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ orderError }}</span>
          </div>

          <div v-if="localOrders.length === 0" class="fl-acc-empty">
            <i class="fa-solid fa-box-open"></i>
            <h2>No orders yet</h2>
            <p>Once you place an order, you can track its live status and history right here.</p>
            <Link href="/products" class="fl-acc-btn-primary">
              Browse Products <i class="fa-solid fa-arrow-right"></i>
            </Link>
          </div>

          <div v-else class="fl-orders-list">
            <article v-for="order in localOrders" :key="order.id" class="fl-order-card">
              <div class="fl-order-top">
                <div class="fl-order-id-group">
                  <strong class="fl-order-no">#{{ order.order_number }}</strong>
                  <span class="fl-order-date">{{ order.created_at }}</span>
                </div>

                <div class="fl-order-status-group">
                  <span class="fl-status-pill" :class="`is-${order.status}`">
                    {{ order.status_label }}
                  </span>
                  <strong class="fl-order-total">₹{{ formatPrice(order.total_amount) }}</strong>
                </div>
              </div>

              <div v-if="order.status_reason" class="fl-order-note">
                <i class="fa-solid fa-circle-info"></i>
                <span><strong>Note:</strong> {{ order.status_reason }}</span>
              </div>

              <!-- Items -->
              <div class="fl-order-items">
                <div v-for="(item, idx) in order.items" :key="idx" class="fl-order-item">
                  <img
                    :src="item.image || '/assets/fruits and veggies.webp'"
                    :alt="item.name"
                    class="fl-order-item-img"
                  >
                  <div class="fl-order-item-info">
                    <strong>{{ item.name }}</strong>
                    <span>{{ item.weight || 'Pack' }} × {{ item.qty }}</span>
                  </div>
                  <strong class="fl-order-item-price">₹{{ formatPrice(item.price * item.qty) }}</strong>
                </div>
              </div>

              <!-- Delivery & Payment Footer -->
              <div class="fl-order-bottom">
                <div class="fl-order-meta">
                  <div>
                    <i class="fa-solid fa-location-dot"></i>
                    <span>
                      {{ order.customer_name }} ({{ order.phone }}) —
                      {{ order.address }}<template v-if="order.landmark">, Near {{ order.landmark }}</template>,
                      {{ order.city }}<template v-if="order.state">, {{ order.state }}</template> - {{ order.pincode }}
                    </span>
                  </div>
                  <div>
                    <i class="fa-solid fa-wallet"></i>
                    <span>Payment: <strong>{{ order.payment_label }}</strong></span>
                  </div>
                </div>

                <div class="fl-order-actions">
                  <button
                    type="button"
                    class="fl-order-btn is-reorder"
                    @click="reorder(order)"
                  >
                    <i class="fa-solid fa-rotate-right"></i> Reorder
                  </button>

                  <button
                    v-if="order.can_cancel"
                    type="button"
                    class="fl-order-btn is-cancel"
                    :disabled="cancellingId === order.id"
                    @click="cancelOrder(order)"
                  >
                    <i :class="cancellingId === order.id ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-xmark'"></i>
                    <span>{{ cancellingId === order.id ? 'Cancelling...' : 'Cancel Order' }}</span>
                  </button>
                </div>
              </div>
            </article>
          </div>
        </section>

        <!-- TAB 2: PROFILE & SECURITY -->
        <section v-else class="fl-profile-grid">
          <!-- Profile Info Form -->
          <form class="fl-acc-card" @submit.prevent="saveProfile">
            <h2 class="fl-acc-card-title">
              <i class="fa-regular fa-id-card"></i> Account Details
            </h2>
            <p class="fl-acc-card-sub">Your email acts as your unique login ID for placing and tracking orders.</p>

            <div v-if="profileSuccess" class="fl-acc-alert is-success">
              <i class="fa-solid fa-circle-check"></i><span>{{ profileSuccess }}</span>
            </div>
            <div v-if="profileError" class="fl-acc-alert is-error">
              <i class="fa-solid fa-circle-exclamation"></i><span>{{ profileError }}</span>
            </div>

            <div class="fl-acc-form-fields">
              <label class="fl-acc-field">
                <span>User ID</span>
                <input type="text" :value="`#USR-${user.id}`" disabled>
              </label>

              <label class="fl-acc-field">
                <span>Full Name *</span>
                <input v-model="profileForm.name" type="text" required minlength="2" maxlength="120">
              </label>

              <label class="fl-acc-field">
                <span>Email Address (Unique Login ID) *</span>
                <input v-model="profileForm.email" type="email" required maxlength="255">
              </label>
            </div>

            <button type="submit" class="fl-acc-btn-primary" :disabled="savingProfile">
              <i :class="savingProfile ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check'"></i>
              <span>{{ savingProfile ? 'Saving...' : 'Save Profile' }}</span>
            </button>
          </form>

          <!-- Password Change Form -->
          <form class="fl-acc-card" @submit.prevent="savePassword">
            <h2 class="fl-acc-card-title">
              <i class="fa-solid fa-shield-halved"></i> Change Password
            </h2>
            <p class="fl-acc-card-sub">Keep your account secure with a strong password (minimum 6 characters).</p>

            <div v-if="passwordSuccess" class="fl-acc-alert is-success">
              <i class="fa-solid fa-circle-check"></i><span>{{ passwordSuccess }}</span>
            </div>
            <div v-if="passwordError" class="fl-acc-alert is-error">
              <i class="fa-solid fa-circle-exclamation"></i><span>{{ passwordError }}</span>
            </div>

            <div class="fl-acc-form-fields">
              <label class="fl-acc-field">
                <span>Current Password *</span>
                <input v-model="passwordForm.current_password" type="password" required>
              </label>

              <label class="fl-acc-field">
                <span>New Password *</span>
                <input v-model="passwordForm.password" type="password" required minlength="6">
              </label>

              <label class="fl-acc-field">
                <span>Confirm New Password *</span>
                <input v-model="passwordForm.password_confirmation" type="password" required minlength="6">
              </label>
            </div>

            <button type="submit" class="fl-acc-btn-primary" :disabled="savingPassword">
              <i :class="savingPassword ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-key'"></i>
              <span>{{ savingPassword ? 'Updating...' : 'Update Password' }}</span>
            </button>
          </form>
        </section>
      </div>
    </main>

    <Footer />
    <WhatsAppFloat />
    <CatalogueModal :isOpen="isCatalogueOpen" @close="isCatalogueOpen = false" />
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import WhatsAppFloat from '@/Components/WhatsAppFloat.vue';
import CatalogueModal from '@/Components/CatalogueModal.vue';
import { useCart } from '@/composables/useCart';

const props = defineProps({
  user: { type: Object, required: true },
  orders: { type: Array, default: () => [] },
  stats: { type: Object, required: true },
});

const { addItem } = useCart();

const isCatalogueOpen = ref(false);
const activeTab = ref('orders');
const loggingOut = ref(false);
const cancellingId = ref(null);
const orderNotice = ref('');
const orderError = ref('');

const localOrders = ref(props.orders.map((o) => ({ ...o })));

const localStats = computed(() => {
  const list = localOrders.value;
  return {
    total_orders: list.length,
    pending_orders: list.filter((o) => o.status === 'pending').length,
    delivered_orders: list.filter((o) => o.status === 'delivered').length,
    total_spent: list
      .filter((o) => o.status !== 'cancelled')
      .reduce((sum, o) => sum + Number(o.total_amount || 0), 0),
  };
});

const userInitials = computed(() => {
  const name = props.user?.name || '';
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'U';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
});

const profileForm = reactive({
  name: props.user.name || '',
  email: props.user.email || '',
});
const savingProfile = ref(false);
const profileSuccess = ref('');
const profileError = ref('');

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
});
const savingPassword = ref(false);
const passwordSuccess = ref('');
const passwordError = ref('');

function formatPrice(val) {
  return Number(val || 0).toLocaleString('en-IN');
}

function firstError(err, fallback) {
  const errors = err?.response?.data?.errors;
  if (errors && typeof errors === 'object') {
    const first = Object.values(errors)[0];
    if (Array.isArray(first) && first[0]) return first[0];
  }
  return err?.response?.data?.message || fallback;
}

async function cancelOrder(order) {
  if (!order.can_cancel || cancellingId.value) return;
  if (!window.confirm(`Cancel Order #${order.order_number}? This action cannot be undone.`)) {
    return;
  }

  orderNotice.value = '';
  orderError.value = '';
  cancellingId.value = order.id;

  try {
    const { data } = await axios.post(`/account/orders/${order.id}/cancel`);
    order.status = data.status || 'cancelled';
    order.status_label = data.status_label || 'Cancelled / Rejected';
    order.status_reason = data.status_reason || 'Cancelled by customer';
    order.can_cancel = false;
    orderNotice.value = `Order #${order.order_number} has been cancelled.`;
  } catch (err) {
    orderError.value = firstError(err, 'Could not cancel this order.');
  } finally {
    cancellingId.value = null;
  }
}

function reorder(order) {
  if (!Array.isArray(order.items)) return;
  order.items.forEach((item) => {
    addItem({
      id: item.product_id ? `${item.product_id}-${item.weight || 'pack'}` : `reorder-${item.name}`,
      productId: item.product_id ? Number(item.product_id) : null,
      name: item.name,
      subtitle: item.weight ? `VIZORA FOODS • ${item.weight}` : 'VIZORA FOODS',
      price: Number(item.price) || 99,
      oldPrice: Number(item.mrp) || Number(item.price) || 99,
      qty: Number(item.qty) || 1,
      image: item.image || '/assets/fruits and veggies.webp',
    });
  });
  router.visit('/cart');
}

async function saveProfile() {
  profileSuccess.value = '';
  profileError.value = '';
  savingProfile.value = true;

  try {
    const { data } = await axios.patch('/account/profile', profileForm);
    profileSuccess.value = data.message || 'Profile updated.';
    router.reload({ only: ['auth', 'user'] });
  } catch (err) {
    profileError.value = firstError(err, 'Could not update profile.');
  } finally {
    savingProfile.value = false;
  }
}

async function savePassword() {
  passwordSuccess.value = '';
  passwordError.value = '';
  savingPassword.value = true;

  try {
    const { data } = await axios.patch('/account/password', passwordForm);
    passwordSuccess.value = data.message || 'Password updated.';
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
  } catch (err) {
    passwordError.value = firstError(err, 'Could not update password.');
  } finally {
    savingPassword.value = false;
  }
}

async function handleLogout() {
  loggingOut.value = true;
  try {
    await axios.post('/auth/logout');
    router.visit('/');
  } finally {
    loggingOut.value = false;
  }
}
</script>

<style scoped>
.fl-account-page {
  min-height: 100vh;
  background: var(--bg-cream, #FAF5EE);
  display: flex;
  flex-direction: column;
}

.fl-acc-main {
  flex: 1;
  padding: 28px 0 64px;
}

.fl-acc-hero {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 20px;
  padding: 24px 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
  box-shadow: 0 8px 28px rgba(43, 24, 16, 0.05);
}

.fl-acc-hero-left {
  display: flex;
  align-items: center;
  gap: 18px;
}

.fl-acc-avatar {
  width: 66px;
  height: 66px;
  border-radius: 50%;
  background: linear-gradient(135deg, #2B1810, #6B4423);
  color: #FFFFFF;
  display: grid;
  place-items: center;
  font-size: 22px;
  font-weight: 800;
  flex-shrink: 0;
}

.fl-acc-badges {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

.fl-acc-id-pill {
  display: inline-flex;
  align-items: center;
  padding: 3px 10px;
  border-radius: 999px;
  background: #FAF5EE;
  border: 1px solid #E5D7C6;
  color: #6B4423;
  font-size: 11.5px;
  font-weight: 800;
}

.fl-acc-joined {
  font-size: 12px;
  color: #7C6A5B;
}

.fl-acc-name {
  margin: 0;
  font-size: 24px;
  font-weight: 800;
  color: #2B1810;
}

.fl-acc-email {
  margin: 3px 0 0;
  font-size: 13.5px;
  color: #6E5A49;
  display: flex;
  align-items: center;
  gap: 6px;
}

.fl-acc-hero-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.fl-acc-btn-outline,
.fl-acc-btn-logout,
.fl-acc-btn-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  text-decoration: none;
  transition: transform 0.15s ease, background 0.15s ease;
}

.fl-acc-btn-outline {
  background: #FAF5EE;
  color: #2B1810;
  border: 1px solid #E0D3C3;
}

.fl-acc-btn-logout {
  background: #FFF1F0;
  color: #B42318;
  border: 1px solid #FECDCA;
}

.fl-acc-btn-primary {
  background: #2B1810;
  color: #FFFFFF;
  border: none;
}

.fl-acc-btn-primary:hover {
  background: #47281B;
}

.fl-acc-stats {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
  margin-top: 20px;
}

.fl-stat-card {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 16px;
  padding: 16px 18px;
  display: flex;
  align-items: center;
  gap: 14px;
}

.fl-stat-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  font-size: 17px;
  flex-shrink: 0;
}

.fl-stat-icon.is-brown { background: #F5EBE0; color: #5C3A21; }
.fl-stat-icon.is-amber { background: #FEF3C7; color: #B45309; }
.fl-stat-icon.is-green { background: #DCFCE7; color: #15803D; }
.fl-stat-icon.is-terracotta { background: #FDECE6; color: #C2410C; }

.fl-stat-label {
  display: block;
  font-size: 12px;
  color: #7C6A5B;
  font-weight: 600;
}

.fl-stat-val {
  font-size: 20px;
  font-weight: 800;
  color: #2B1810;
}

.fl-acc-tabs {
  display: flex;
  gap: 10px;
  margin: 24px 0 18px;
  border-bottom: 1px solid #E6D9CA;
  padding-bottom: 12px;
}

.fl-acc-tab {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 12px;
  border: 1px solid transparent;
  background: transparent;
  color: #6E5A49;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.fl-acc-tab.active {
  background: #2B1810;
  color: #FFFFFF;
}

.fl-acc-alert {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
  margin-bottom: 16px;
}

.fl-acc-alert.is-success {
  background: #ECFDF3;
  border: 1px solid #ABEFC6;
  color: #067647;
}

.fl-acc-alert.is-error {
  background: #FEF3F2;
  border: 1px solid #FECDCA;
  color: #B42318;
}

.fl-acc-empty {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 48px 24px;
  text-align: center;
}

.fl-acc-empty i {
  font-size: 42px;
  color: #C4A98B;
  margin-bottom: 12px;
}

.fl-acc-empty h2 {
  margin: 0 0 6px;
  color: #2B1810;
}

.fl-acc-empty p {
  margin: 0 0 20px;
  color: #7C6A5B;
}

.fl-orders-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.fl-order-card {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 20px 22px;
  box-shadow: 0 4px 16px rgba(43, 24, 16, 0.03);
}

.fl-order-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  padding-bottom: 14px;
  border-bottom: 1px solid #F1E8DD;
}

.fl-order-id-group {
  display: flex;
  align-items: baseline;
  gap: 12px;
  flex-wrap: wrap;
}

.fl-order-no {
  font-size: 16px;
  font-weight: 800;
  color: #2B1810;
}

.fl-order-date {
  font-size: 12.5px;
  color: #7C6A5B;
}

.fl-order-status-group {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-status-pill {
  padding: 4px 12px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 800;
}

.fl-status-pill.is-pending { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
.fl-status-pill.is-confirmed { background: #DBEAFE; color: #1D4ED8; border: 1px solid #BFDBFE; }
.fl-status-pill.is-packed { background: #EDE9FE; color: #6D28D9; border: 1px solid #DDD6FE; }
.fl-status-pill.is-shipped { background: #E0E7FF; color: #4338CA; border: 1px solid #C7D2FE; }
.fl-status-pill.is-delivered { background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0; }
.fl-status-pill.is-cancelled { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; }

.fl-order-total {
  font-size: 17px;
  font-weight: 800;
  color: #2B1810;
}

.fl-order-note {
  margin-top: 12px;
  padding: 10px 14px;
  border-radius: 10px;
  background: #FAF5EE;
  border: 1px solid #EAE0D5;
  font-size: 13px;
  color: #4A372B;
  display: flex;
  align-items: center;
  gap: 8px;
}

.fl-order-items {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 14px;
}

.fl-order-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-order-item-img {
  width: 48px;
  height: 48px;
  border-radius: 10px;
  object-fit: cover;
  border: 1px solid #EEE4D8;
  background: #FAF5EE;
  flex-shrink: 0;
}

.fl-order-item-info {
  flex: 1;
  min-width: 0;
}

.fl-order-item-info strong {
  display: block;
  font-size: 14px;
  color: #2B1810;
}

.fl-order-item-info span {
  font-size: 12.5px;
  color: #7C6A5B;
}

.fl-order-item-price {
  font-size: 14px;
  font-weight: 800;
  color: #2B1810;
}

.fl-order-bottom {
  margin-top: 16px;
  padding-top: 14px;
  border-top: 1px solid #F1E8DD;
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.fl-order-meta {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 12.5px;
  color: #6E5A49;
  max-width: 680px;
}

.fl-order-meta > div {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.fl-order-meta i {
  margin-top: 3px;
  color: #8B6F56;
}

.fl-order-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-order-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.fl-order-btn.is-reorder {
  background: #FAF5EE;
  border: 1px solid #E0D3C3;
  color: #2B1810;
}

.fl-order-btn.is-cancel {
  background: #FFF1F0;
  border: 1px solid #FECDCA;
  color: #B42318;
}

.fl-profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.fl-acc-card {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 24px;
}

.fl-acc-card-title {
  margin: 0 0 4px;
  font-size: 18px;
  font-weight: 800;
  color: #2B1810;
  display: flex;
  align-items: center;
  gap: 8px;
}

.fl-acc-card-sub {
  margin: 0 0 18px;
  font-size: 13px;
  color: #7C6A5B;
}

.fl-acc-form-fields {
  display: flex;
  flex-direction: column;
  gap: 14px;
  margin-bottom: 18px;
}

.fl-acc-field span {
  display: block;
  font-size: 12.5px;
  font-weight: 700;
  color: #4A372B;
  margin-bottom: 6px;
}

.fl-acc-field input {
  width: 100%;
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid #DDD0C0;
  font-size: 14px;
  color: #2B1810;
  background: #FFFFFF;
}

.fl-acc-field input:disabled {
  background: #FAF5EE;
  color: #7C6A5B;
}

@media (max-width: 900px) {
  .fl-acc-stats {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .fl-profile-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .fl-acc-hero {
    padding: 18px;
  }
  .fl-acc-stats {
    grid-template-columns: 1fr;
  }
}
</style>


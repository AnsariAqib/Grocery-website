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
              <span class="fl-stat-label">Active / Total Orders</span>
              <strong class="fl-stat-val">{{ localStats.pending_orders }} / {{ localStats.total_orders }}</strong>
            </div>
          </div>
          <div class="fl-stat-card">
            <div class="fl-stat-icon is-amber"><i class="fa-solid fa-truck-fast"></i></div>
            <div>
              <span class="fl-stat-label">In Progress</span>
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

              <!-- Exception Banner (Cancelled / Delivery Failed / RTO) OR 4-Step Live Tracking Stepper -->
              <div
                v-if="isExceptionStatus(order.status)"
                class="fl-track-banner"
                :class="`is-${order.status}`"
              >
                <div class="fl-track-banner-head">
                  <i class="fa-solid" :class="exceptionIcon(order.status)"></i>
                  <div>
                    <strong>{{ exceptionTitle(order.status) }}</strong>
                    <span v-if="order.status === 'cancelled' && order.cancelled_at" class="fl-track-banner-time">
                      · {{ order.cancelled_at }}
                    </span>
                    <span v-else-if="order.delhivery_location" class="fl-track-banner-time">
                      · {{ order.delhivery_location }}
                    </span>
                  </div>
                </div>
                <p v-if="order.status_reason" class="fl-track-banner-reason">{{ order.status_reason }}</p>
              </div>

              <div v-else class="fl-stepper" aria-label="Order tracking progress">
                <div
                  v-for="(step, sIdx) in trackingSteps"
                  :key="step.key"
                  class="fl-step"
                  :class="`is-${stepState(order, step.key)}`"
                >
                  <div class="fl-step-track">
                    <div class="fl-step-dot">
                      <i v-if="stepState(order, step.key) === 'done'" class="fa-solid fa-check"></i>
                      <i v-else class="fa-solid" :class="step.icon"></i>
                    </div>
                    <div v-if="sIdx < trackingSteps.length - 1" class="fl-step-line"></div>
                  </div>
                  <div class="fl-step-copy">
                    <span class="fl-step-label">{{ step.label }}</span>
                    <span class="fl-step-time">{{ stepTime(order, step.key) || (stepState(order, step.key) === 'upcoming' ? 'Pending' : '') }}</span>
                  </div>
                </div>
              </div>

              <!-- Customer Note (if not already shown inside exception banner) -->
              <div v-if="order.status_reason && !isExceptionStatus(order.status)" class="fl-order-note">
                <i class="fa-solid fa-circle-info"></i>
                <span><strong>Note:</strong> {{ order.status_reason }}</span>
              </div>

              <!-- Refund Notice for Prepaid Cancelled / RTO -->
              <div v-if="order.refund_message" class="fl-refund-note">
                <i class="fa-solid fa-rotate-left"></i>
                <span>{{ order.refund_message }}</span>
              </div>

              <!-- Courier & Live Tracking Panel -->
              <div v-if="order.awb_number" class="fl-courier-box">
                <div class="fl-courier-top">
                  <div class="fl-courier-meta">
                    <span class="fl-courier-chip">
                      <i class="fa-solid fa-truck"></i>
                      {{ order.courier_name || 'Delhivery' }}
                    </span>
                    <div class="fl-awb-wrap">
                      <span class="fl-awb-label">AWB:</span>
                      <code class="fl-awb-code">{{ order.awb_number }}</code>
                      <button
                        type="button"
                        class="fl-copy-awb-btn"
                        @click="copyAwb(order)"
                      >
                        <i :class="copiedAwbId === order.id ? 'fa-solid fa-check' : 'fa-regular fa-copy'"></i>
                        <span>{{ copiedAwbId === order.id ? 'Copied' : 'Copy' }}</span>
                      </button>
                    </div>
                  </div>

                  <div class="fl-courier-actions">
                    <button
                      v-if="order.can_refresh"
                      type="button"
                      class="fl-refresh-btn"
                      :disabled="syncingId === order.id"
                      @click="refreshOrderStatus(order)"
                    >
                      <i :class="syncingId === order.id ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-arrows-rotate'"></i>
                      <span>{{ syncingId === order.id ? 'Refreshing...' : 'Refresh Status' }}</span>
                    </button>

                    <a
                      v-if="order.tracking_url"
                      :href="order.tracking_url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="fl-track-link-btn"
                    >
                      <span>Track on Delhivery</span>
                      <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    </a>
                  </div>
                </div>

                <div class="fl-courier-scan-summary">
                  <span v-if="order.delhivery_status">
                    <strong>Latest Scan:</strong> {{ order.delhivery_status }}
                    <template v-if="order.delhivery_location"> — {{ order.delhivery_location }}</template>
                  </span>
                  <span v-else>
                    <strong>Shipment Created:</strong> Ready for courier pickup
                  </span>
                  <span v-if="order.last_tracked_at" class="fl-last-synced">
                    · Last updated {{ order.last_tracked_at }}
                  </span>
                </div>

                <p
                  v-if="syncFeedback[order.id]"
                  class="fl-sync-feedback"
                  :class="{ 'is-warn': syncFeedback[order.id].isWarn }"
                >
                  {{ syncFeedback[order.id].text }}
                </p>

                <!-- Expandable Scan Timeline (latest 30 scans, newest first) -->
                <div v-if="order.tracking_scans && order.tracking_scans.length > 0" class="fl-scans-wrap">
                  <button
                    type="button"
                    class="fl-scans-toggle"
                    @click="toggleScans(order.id)"
                  >
                    <i :class="expandedScans[order.id] ? 'fa-solid fa-chevron-up' : 'fa-solid fa-chevron-down'"></i>
                    <span>{{ expandedScans[order.id] ? 'Hide' : 'View' }} scan history ({{ order.tracking_scans.length }})</span>
                  </button>

                  <div v-if="expandedScans[order.id]" class="fl-scans-list">
                    <div
                      v-for="(scan, idx) in order.tracking_scans"
                      :key="idx"
                      class="fl-scan-item"
                    >
                      <span class="fl-scan-dot"></span>
                      <div class="fl-scan-body">
                        <div class="fl-scan-title">
                          <strong>{{ scan.scan || 'Shipment Update' }}</strong>
                          <span v-if="scan.location" class="fl-scan-loc">· {{ scan.location }}</span>
                        </div>
                        <div v-if="scan.instructions" class="fl-scan-inst">{{ scan.instructions }}</div>
                        <div v-if="scan.time" class="fl-scan-time">{{ formatScanTime(scan.time) }}</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-else-if="['pending', 'confirmed'].includes(order.status)"
                class="fl-courier-preparing"
              >
                <i class="fa-solid fa-box-archive"></i>
                <span>Shipment is being prepared — AWB and live tracking details will appear here shortly.</span>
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
                    <span>{{ item.unit || item.weight || 'Pack' }} × {{ item.qty }}</span>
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
                  <div class="fl-payment-row">
                    <i class="fa-solid fa-wallet"></i>
                    <span>Payment: <strong>{{ order.payment_label }}</strong></span>
                    <span class="fl-pay-badge" :class="`is-${order.payment_status}`">
                      {{ order.payment_status_label }}
                    </span>
                  </div>
                  <div class="fl-order-breakdown">
                    <span>Subtotal: ₹{{ formatPrice(order.subtotal) }}</span>
                    <span v-if="order.coupon_discount > 0">· Coupon ({{ order.coupon_code }}): −₹{{ formatPrice(order.coupon_discount) }}</span>
                    <span v-if="order.gst_type === 'intra' && order.gst_total > 0">· CGST ₹{{ Number(order.cgst_amount).toFixed(2) }} + SGST ₹{{ Number(order.sgst_amount).toFixed(2) }}</span>
                    <span v-else-if="order.gst_type === 'inter' && order.gst_total > 0">· IGST ₹{{ Number(order.igst_amount).toFixed(2) }}</span>
                    <span>· Delivery: {{ order.delivery_fee > 0 ? `₹${formatPrice(order.delivery_fee)}` : 'FREE' }}</span>
                  </div>
                </div>

                <div class="fl-order-actions">
                  <a
                    v-if="order.invoice_url"
                    :href="order.invoice_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="fl-order-btn is-invoice"
                  >
                    <i class="fa-solid fa-file-invoice"></i> Download Invoice
                  </a>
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

              <label v-if="emailChanged" class="fl-acc-field">
                <span>Current Password * <small>(required to change your login email)</small></span>
                <input v-model="profileForm.current_password" type="password" required autocomplete="current-password">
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
            <p class="fl-acc-card-sub">Keep your account secure with a strong password (minimum 8 characters with letters and numbers).</p>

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
                <input v-model="passwordForm.password" type="password" required minlength="8">
              </label>

              <label class="fl-acc-field">
                <span>Confirm New Password *</span>
                <input v-model="passwordForm.password_confirmation" type="password" required minlength="8">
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

const props = defineProps({
  user: { type: Object, required: true },
  orders: { type: Array, default: () => [] },
  stats: { type: Object, required: true },
});

const isCatalogueOpen = ref(false);
const activeTab = ref('orders');
const loggingOut = ref(false);
const syncingId = ref(null);
const copiedAwbId = ref(null);
const orderNotice = ref('');
const orderError = ref('');
const expandedScans = reactive({});
const syncFeedback = reactive({});

const localOrders = ref(props.orders.map((o) => ({ ...o })));

const trackingSteps = [
  { key: 'confirmed', label: 'Confirmed', icon: 'fa-check' },
  { key: 'packed', label: 'Packed', icon: 'fa-box' },
  { key: 'shipped', label: 'Out for Delivery', icon: 'fa-truck-fast' },
  { key: 'delivered', label: 'Delivered', icon: 'fa-house-circle-check' },
];

const stepRank = {
  pending: 0,
  confirmed: 1,
  packed: 2,
  shipped: 3,
  delivered: 4,
};

function isExceptionStatus(status) {
  return ['cancelled', 'delivery_failed', 'rto'].includes(status);
}

function exceptionIcon(status) {
  if (status === 'delivery_failed') return 'fa-triangle-exclamation';
  if (status === 'rto') return 'fa-rotate-left';
  return 'fa-ban';
}

function exceptionTitle(status) {
  if (status === 'delivery_failed') return 'Delivery Attempt Failed';
  if (status === 'rto') return 'Returned to Origin (RTO)';
  return 'Order Cancelled';
}

function stepState(order, stepKey) {
  const currentRank = stepRank[order.status] ?? 0;
  const targetRank = stepRank[stepKey] ?? 0;

  if (order.status === 'delivered') {
    return 'done';
  }
  if (currentRank > targetRank) {
    return 'done';
  }
  if (currentRank === targetRank) {
    return 'active';
  }
  return 'upcoming';
}

function stepTime(order, stepKey) {
  if (stepKey === 'confirmed') return order.confirmed_at || '';
  if (stepKey === 'packed') return order.packed_at || '';
  if (stepKey === 'shipped') return order.shipped_at || '';
  if (stepKey === 'delivered') return order.delivered_at || '';
  return '';
}

function toggleScans(orderId) {
  expandedScans[orderId] = !expandedScans[orderId];
}

function copyAwb(order) {
  if (!order.awb_number || typeof navigator === 'undefined' || !navigator.clipboard) return;
  navigator.clipboard.writeText(order.awb_number).then(() => {
    copiedAwbId.value = order.id;
    setTimeout(() => {
      if (copiedAwbId.value === order.id) {
        copiedAwbId.value = null;
      }
    }, 2000);
  }).catch(() => {});
}

function formatScanTime(raw) {
  if (!raw) return '';
  const dt = new Date(raw);
  if (Number.isNaN(dt.getTime())) return raw;
  return dt.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function replaceOrderInList(updatedOrder) {
  if (!updatedOrder || !updatedOrder.id) return;
  const idx = localOrders.value.findIndex((o) => o.id === updatedOrder.id);
  if (idx !== -1) {
    localOrders.value[idx] = { ...updatedOrder };
  }
}

const localStats = computed(() => {
  const list = localOrders.value;
  return {
    total_orders: list.length,
    pending_orders: list.filter((o) =>
      ['pending', 'confirmed', 'packed', 'shipped', 'delivery_failed'].includes(o.status)
    ).length,
    delivered_orders: list.filter((o) => o.status === 'delivered').length,
    total_spent: list
      .filter((o) => !['cancelled', 'rto'].includes(o.status))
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
  current_password: '',
});
// Changing the login email is as good as taking the account, so it asks for
// the password the same way the server does.
const emailChanged = computed(() =>
  profileForm.email.trim().toLowerCase() !== String(props.user.email || '').trim().toLowerCase()
);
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

async function refreshOrderStatus(order) {
  if (!order.can_refresh || syncingId.value) return;
  syncingId.value = order.id;
  syncFeedback[order.id] = null;

  try {
    const { data } = await axios.post(`/account/orders/${order.id}/sync`);
    if (data.order) {
      replaceOrderInList(data.order);
    }
    syncFeedback[order.id] = {
      text: data.message || 'Tracking refreshed.',
      isWarn: data.ok === false,
    };
  } catch (err) {
    if (err?.response?.data?.order) {
      replaceOrderInList(err.response.data.order);
    }
    const msg = err?.response?.status === 429
      ? (err?.response?.data?.message || 'Tracking was checked recently. Please try again in a few minutes.')
      : firstError(err, 'Could not refresh tracking right now.');
    syncFeedback[order.id] = {
      text: msg,
      isWarn: err?.response?.status !== 429,
    };
  } finally {
    syncingId.value = null;
  }
}

async function saveProfile() {
  profileSuccess.value = '';
  profileError.value = '';
  savingProfile.value = true;

  try {
    const { data } = await axios.patch('/account/profile', profileForm);
    profileSuccess.value = data.message || 'Profile updated.';
    profileForm.current_password = '';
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
  width: 100%;
  max-width: 100%;
  overflow-x: clip;
  background: var(--bg-cream, #FAF5EE);
  display: flex;
  flex-direction: column;
}

.fl-acc-main {
  flex: 1;
  width: 100%;
  max-width: 100%;
  overflow-x: clip;
  padding: 28px 0 64px;
}

.fl-orders-wrap {
  width: 100%;
  max-width: 100%;
  min-width: 0;
  overflow-x: clip;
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
  max-width: 100%;
  box-shadow: 0 8px 28px rgba(43, 24, 16, 0.05);
}

.fl-acc-hero-left {
  display: flex;
  align-items: center;
  gap: 18px;
  min-width: 0;
  max-width: 100%;
  flex: 1 1 280px;
}

.fl-acc-hero-left > div {
  min-width: 0;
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
  min-width: 0;
  overflow-wrap: anywhere;
  word-break: break-word;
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
  min-width: 0;
  max-width: 100%;
}

.fl-stat-card > div {
  min-width: 0;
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
  flex-wrap: wrap;
  gap: 10px;
  margin: 24px 0 18px;
  border-bottom: 1px solid #E6D9CA;
  padding-bottom: 12px;
  max-width: 100%;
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

.fl-acc-empty > i {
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
  gap: 18px;
}

.fl-order-card {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 20px 22px;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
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
.fl-status-pill.is-delivery_failed { background: #FFEDD5; color: #C2410C; border: 1px solid #FED7AA; }
.fl-status-pill.is-delivered { background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0; }
.fl-status-pill.is-rto { background: #FCE7F3; color: #9D174D; border: 1px solid #FBCFE8; }
.fl-status-pill.is-cancelled { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; }

.fl-order-total {
  font-size: 17px;
  font-weight: 800;
  color: #2B1810;
}

/* Live Tracking Stepper */
.fl-stepper {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 8px;
  margin-top: 16px;
  padding: 14px 16px;
  border-radius: 14px;
  background: #FCF9F5;
  border: 1px solid #EFE5D8;
}

.fl-step {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.fl-step-track {
  display: flex;
  align-items: center;
}

.fl-step-dot {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 12px;
  flex-shrink: 0;
  background: #EFE7DC;
  color: #8C7A6B;
  border: 2px solid #E5D7C6;
}

.fl-step.is-done .fl-step-dot {
  background: #15803D;
  border-color: #15803D;
  color: #FFFFFF;
}

.fl-step.is-active .fl-step-dot {
  background: #2B1810;
  border-color: #F5A60A;
  color: #FFFFFF;
  box-shadow: 0 0 0 3px rgba(245, 166, 10, 0.25);
}

.fl-step-line {
  flex: 1;
  height: 3px;
  background: #E5D7C6;
  margin-left: 6px;
  border-radius: 999px;
}

.fl-step.is-done .fl-step-line {
  background: #15803D;
}

.fl-step-copy {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.fl-step-label {
  font-size: 12.5px;
  font-weight: 800;
  color: #2B1810;
}

.fl-step.is-upcoming .fl-step-label {
  color: #8C7A6B;
  font-weight: 600;
}

.fl-step-time {
  font-size: 11px;
  color: #7C6A5B;
}

/* Exception Banner */
.fl-track-banner {
  margin-top: 14px;
  padding: 12px 14px;
  border-radius: 12px;
  border: 1px solid #FECACA;
  background: #FEF2F2;
  color: #991B1B;
}

.fl-track-banner.is-delivery_failed {
  border-color: #FED7AA;
  background: #FFF7ED;
  color: #9A3412;
}

.fl-track-banner.is-rto {
  border-color: #FBCFE8;
  background: #FDF2F8;
  color: #9D174D;
}

.fl-track-banner-head {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
}

.fl-track-banner-time {
  font-size: 12px;
  opacity: 0.85;
}

.fl-track-banner-reason {
  margin: 4px 0 0 22px;
  font-size: 12.5px;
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

.fl-refund-note {
  margin-top: 10px;
  padding: 10px 14px;
  border-radius: 10px;
  background: #FFFBEB;
  border: 1px solid #FDE68A;
  font-size: 13px;
  font-weight: 600;
  color: #92400E;
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Courier & Tracking Details */
.fl-courier-box {
  margin-top: 12px;
  padding: 12px 14px;
  border-radius: 12px;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
}

.fl-courier-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.fl-courier-meta {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.fl-courier-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 999px;
  background: #2B1810;
  color: #FFFFFF;
  font-size: 11.5px;
  font-weight: 700;
}

.fl-awb-wrap {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.fl-awb-label {
  font-size: 12px;
  color: #64748B;
  font-weight: 700;
}

.fl-awb-code {
  padding: 2px 8px;
  border-radius: 6px;
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  font-size: 12px;
  font-weight: 700;
  color: #0F172A;
  max-width: 100%;
  word-break: break-all;
  overflow-wrap: anywhere;
}

.fl-copy-awb-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  border-radius: 6px;
  border: 1px solid #CBD5E1;
  background: #FFFFFF;
  color: #334155;
  font-size: 11px;
  font-weight: 700;
  cursor: pointer;
}

.fl-courier-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.fl-refresh-btn,
.fl-track-link-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  text-decoration: none;
}

.fl-refresh-btn {
  background: #EFF6FF;
  border: 1px solid #BFDBFE;
  color: #1D4ED8;
}

.fl-refresh-btn:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.fl-track-link-btn {
  background: #FFFFFF;
  border: 1px solid #CBD5E1;
  color: #0F172A;
}

.fl-courier-scan-summary {
  margin-top: 8px;
  font-size: 12.5px;
  color: #334155;
}

.fl-last-synced {
  color: #64748B;
}

.fl-sync-feedback {
  margin: 6px 0 0;
  font-size: 12px;
  font-weight: 600;
  color: #1D4ED8;
}

.fl-sync-feedback.is-warn {
  color: #B45309;
}

.fl-scans-wrap {
  margin-top: 10px;
  padding-top: 8px;
  border-top: 1px dashed #CBD5E1;
}

.fl-scans-toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  background: transparent;
  padding: 0;
  color: #2B1810;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}

.fl-scans-list {
  margin-top: 10px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-left: 4px;
}

.fl-scan-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.fl-scan-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #2B1810;
  margin-top: 5px;
  flex-shrink: 0;
}

.fl-scan-title {
  font-size: 12.5px;
  color: #0F172A;
}

.fl-scan-loc {
  color: #475569;
  font-weight: 600;
}

.fl-scan-inst {
  font-size: 11.5px;
  color: #475569;
}

.fl-scan-time {
  font-size: 11px;
  color: #64748B;
}

.fl-courier-preparing {
  margin-top: 12px;
  padding: 10px 14px;
  border-radius: 10px;
  background: #FAF5EE;
  border: 1px dashed #D8C7B2;
  font-size: 12.5px;
  color: #6E5A49;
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
  min-width: 0;
  max-width: 100%;
  flex: 1 1 280px;
  overflow-wrap: anywhere;
}

.fl-order-meta > div {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  min-width: 0;
  max-width: 100%;
}

.fl-order-meta > div > span {
  min-width: 0;
  overflow-wrap: anywhere;
  word-break: break-word;
}

.fl-order-meta i {
  margin-top: 3px;
  color: #8B6F56;
}

.fl-payment-row {
  align-items: center !important;
  flex-wrap: wrap;
}

.fl-pay-badge {
  display: inline-flex;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 800;
}

.fl-pay-badge.is-paid { background: #DCFCE7; color: #15803D; }
.fl-pay-badge.is-refunded { background: #DBEAFE; color: #1D4ED8; }
.fl-pay-badge.is-failed,
.fl-pay-badge.is-expired { background: #FEE2E2; color: #B91C1C; }
.fl-pay-badge.is-unpaid { background: #F3F4F6; color: #4B5563; }

.fl-order-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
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
  text-decoration: none;
}

.fl-order-btn.is-invoice {
  background: #FAF5EE;
  border: 1px solid #E0D3C3;
  color: #2B1810;
}

.fl-order-btn.is-invoice:hover {
  background: #F5A60A;
  border-color: #F5A60A;
  color: #1A0E07;
}

.fl-order-breakdown {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 12px;
  color: #7C6A5B;
}

.fl-profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  width: 100%;
  max-width: 100%;
}

.fl-acc-card {
  background: #FFFFFF;
  border: 1px solid #EAE0D5;
  border-radius: 18px;
  padding: 24px;
  min-width: 0;
  max-width: 100%;
  box-sizing: border-box;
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
  min-width: 0;
  max-width: 100%;
}

.fl-acc-field {
  min-width: 0;
  max-width: 100%;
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
    grid-template-columns: minmax(0, 1fr);
  }
}

@media (max-width: 640px) {
  .fl-acc-tabs {
    gap: 8px;
  }
  .fl-acc-tab {
    padding: 8px 12px;
    font-size: 13px;
  }
  .fl-acc-card {
    padding: 18px;
  }
  .fl-stepper {
    grid-template-columns: 1fr;
    gap: 10px;
  }
  .fl-step {
    flex-direction: row;
    align-items: flex-start;
    gap: 12px;
  }
  .fl-step-track {
    flex-direction: column;
    align-items: center;
  }
  .fl-step-line {
    width: 3px;
    height: 18px;
    margin-left: 0;
    margin-top: 4px;
    flex: none;
  }
}

@media (max-width: 560px) {
  .fl-acc-hero {
    padding: 18px;
  }
  .fl-order-card {
    padding: 16px;
  }
  .fl-acc-stats {
    grid-template-columns: 1fr;
  }
}
</style>

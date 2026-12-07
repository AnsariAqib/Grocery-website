<template>
  <div class="fl-checkout-page">
    <TopBar />
    <Navbar activePage="cart" @openModal="isModalOpen = true" />

    <main class="fl-co-main">
      <div class="container">
        <!-- Header Row -->
        <div class="fl-co-header">
          <div class="fl-co-title-wrap">
            <i class="fa-solid fa-lock fl-co-head-icon"></i>
            <h1 class="fl-co-title">Checkout</h1>
          </div>

          <Link href="/cart" class="fl-back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Cart
          </Link>
        </div>

        <!-- Order Placed Confirmation State -->
        <div v-if="orderPlaced" class="fl-order-success">
          <div class="fl-success-icon">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <h2>Order Placed Successfully!</h2>
          <p>
            Thank you, <strong>{{ form.name || 'Customer' }}</strong>! Your order
            <strong>#{{ orderId }}</strong> has been confirmed for
            <strong>{{ form.slot }}</strong>.
          </p>
          <div class="fl-success-actions">
            <Link href="/account" class="fl-place-btn" style="width:auto; padding:0 28px; text-decoration:none;">
              View My Orders <i class="fa-solid fa-arrow-right"></i>
            </Link>
            <Link href="/products" class="fl-outline-btn">
              Continue Shopping
            </Link>
          </div>
        </div>

        <!-- Login Required Gate (No Guest Checkout) -->
        <div v-else-if="!currentUser" class="fl-co-grid">
          <div class="fl-co-card fl-co-auth-gate">
            <div class="fl-co-auth-icon">
              <i class="fa-solid fa-user-lock"></i>
            </div>
            <h2>Login Required to Place Order</h2>
            <p>
              Please sign in or create an account with your email ID to complete your order and track its live status in your dashboard.
            </p>
            <div class="fl-co-auth-actions">
              <button type="button" class="fl-place-btn" style="width:auto; padding:0 26px;" @click="openAuthModal('login')">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In with Email
              </button>
              <button type="button" class="fl-outline-btn" @click="openAuthModal('register')">
                Create Account
              </button>
            </div>
          </div>

          <aside class="fl-co-summary-card">
            <h2 class="fl-summary-title">Order Summary</h2>
            <div class="fl-summary-rows">
              <div class="fl-summary-line">
                <span>Items ({{ totalCount }})</span>
                <strong>₹{{ mrpTotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Item Discount</span>
                <strong class="fl-discount-text">− ₹{{ discountTotal }}</strong>
              </div>
              <div class="fl-summary-divider"></div>
              <div class="fl-summary-line is-bold">
                <span>Subtotal</span>
                <strong>₹{{ subtotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Delivery Fee</span>
                <strong>₹{{ deliveryFee }}</strong>
              </div>
            </div>
            <div class="fl-total-payable-bar">
              <span>Total Payable</span>
              <strong>₹{{ subtotal + deliveryFee }}</strong>
            </div>
          </aside>
        </div>

        <!-- 2-Column Checkout Form + Order Summary -->
        <form v-else class="fl-co-grid" @submit.prevent="placeOrder">
          <!-- LEFT COLUMN: Address, Delivery Slot, Payment -->
          <div class="fl-co-left">
            <!-- 1. Delivery Address -->
            <section class="fl-co-card">
              <div class="fl-co-card-head">
                <span class="fl-step-num">1</span>
                <h2>Delivery Address</h2>
              </div>

              <div class="fl-form-grid">
                <label class="fl-field">
                  <span>Full Name *</span>
                  <input v-model="form.name" type="text" required placeholder="e.g. Aarav Patel">
                </label>

                <label class="fl-field">
                  <span>Phone Number *</span>
                  <input v-model="form.phone" type="tel" required placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}">
                </label>

                <label class="fl-field fl-span-2">
                  <span>Street Address / House No. *</span>
                  <input v-model="form.address" type="text" required placeholder="Flat / House No., Building, Street">
                </label>

                <label class="fl-field">
                  <span>Landmark *</span>
                  <input v-model="form.landmark" type="text" required placeholder="Near school, temple, main road...">
                </label>

                <label class="fl-field">
                  <span>City *</span>
                  <input v-model="form.city" type="text" required placeholder="e.g. Surat">
                </label>

                <label class="fl-field">
                  <span>State *</span>
                  <input v-model="form.state" type="text" required placeholder="e.g. Gujarat">
                </label>

                <label class="fl-field">
                  <span>Pincode *</span>
                  <input v-model="form.pincode" type="text" required placeholder="6-digit pincode" pattern="[0-9]{6}">
                </label>
              </div>
            </section>

            <!-- 2. Payment Method -->
            <section class="fl-co-card">
              <div class="fl-co-card-head">
                <span class="fl-step-num">2</span>
                <h2>Payment Method</h2>
              </div>

              <div class="fl-pay-list">
                <label
                  v-for="method in paymentMethods"
                  :key="method.id"
                  class="fl-pay-option"
                  :class="{ active: form.payment === method.id }"
                >
                  <input type="radio" name="payment" :value="method.id" v-model="form.payment">
                  <i class="fa-solid" :class="method.icon"></i>
                  <div class="fl-pay-copy">
                    <strong>{{ method.title }}</strong>
                    <span>{{ method.sub }}</span>
                  </div>
                </label>
              </div>
            </section>
          </div>

          <!-- RIGHT COLUMN: Order Summary -->
          <aside class="fl-co-summary-card">
            <h2 class="fl-summary-title">Order Summary ({{ totalCount }} Items)</h2>

            <div class="fl-co-items-mini">
              <div v-for="item in cartItems" :key="item.id" class="fl-co-mini-row">
                <div class="fl-co-mini-thumb">
                  <img :src="item.image" :alt="item.name">
                </div>
                <div class="fl-co-mini-info">
                  <strong>{{ item.name }}</strong>
                  <span>Qty: {{ item.qty }}{{ item.unitLabel ? ` ${item.unitLabel}` : '' }}</span>
                </div>
                <span class="fl-co-mini-price">₹{{ item.price * item.qty }}</span>
              </div>
            </div>

            <div class="fl-summary-divider"></div>

            <div class="fl-summary-rows">
              <div class="fl-summary-line">
                <span>Items Total</span>
                <strong>₹{{ mrpTotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Item Discount</span>
                <strong class="fl-discount-text">− ₹{{ discountTotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Delivery Fee</span>
                <strong>₹{{ deliveryFee }}</strong>
              </div>
            </div>

            <div class="fl-total-payable-bar">
              <span>Total Payable</span>
              <strong>₹{{ subtotal + deliveryFee }}</strong>
            </div>

            <p v-if="orderError" style="color: #DC2626; font-size: 13px; font-weight: 600; margin: 10px 0 0; line-height: 1.45;">
              {{ orderError }}
            </p>

            <button
              v-if="pendingRazorpayOrder && form.payment === 'razorpay'"
              type="button"
              class="fl-place-btn"
              style="margin-top: 10px; background: #0B3D2E;"
              :disabled="submitting"
              @click="retryRazorpayPayment"
            >
              <i class="fa-solid fa-rotate-right"></i>
              <span>{{ submitting ? 'Opening Razorpay...' : 'Retry Payment' }}</span>
            </button>

            <button type="submit" class="fl-place-btn" :disabled="submitting">
              <i class="fa-solid fa-circle-check"></i>
              <span>
                {{
                  form.payment === 'razorpay'
                    ? (submitting ? 'Processing...' : 'Pay Now')
                    : (submitting ? 'Placing Order...' : 'Place Order')
                }}
              </span>
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </aside>
        </form>

        <!-- Bottom 3-Column Trust Strip (matching Cart page) -->
        <div class="fl-co-trust-strip">
          <div class="fl-trust-item">
            <i class="fa-solid fa-leaf"></i>
            <span>Farm Fresh<br>Produce</span>
          </div>
          <div class="fl-trust-item">
            <i class="fa-solid fa-truck-fast"></i>
            <span>Reliable<br>Delivery</span>
          </div>
          <div class="fl-trust-item">
            <i class="fa-solid fa-shield-halved"></i>
            <span>Safe &amp;<br>Quality Assured</span>
          </div>
        </div>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import WhatsAppFloat from '@/Components/WhatsAppFloat.vue';
import { useCart } from '@/composables/useCart';
import { useAuthModal } from '@/composables/useAuthModal';

const {
  cartItems,
  totalCount,
  mrpTotal,
  subtotal,
  discountTotal,
  deliveryFee,
  clearCart,
} = useCart();

const props = defineProps({
  razorpayEnabled: {
    type: Boolean,
    default: false,
  },
});

const page = usePage();
const { openAuthModal } = useAuthModal();
const currentUser = computed(() => page.props.auth?.user || null);

const isModalOpen = ref(false);
const submitting = ref(false);
const orderPlaced = ref(false);
const orderId = ref('');
const orderError = ref('');
const pendingRazorpayOrder = ref(null);
let razorpayScriptPromise = null;

const form = reactive({
  name: currentUser.value?.name || '',
  phone: '',
  address: '',
  landmark: '',
  city: 'Surat',
  state: '',
  pincode: '',
  payment: 'cod',
});

watch(currentUser, (u) => {
  if (u && !form.name) {
    form.name = u.name || '';
  }
});

const paymentMethods = computed(() => {
  const methods = [
    { id: 'cod', title: 'Cash on Delivery', sub: 'Pay with cash at your doorstep', icon: 'fa-money-bill-wave' },
  ];

  if (props.razorpayEnabled) {
    methods.push({
      id: 'razorpay',
      title: 'Online Payment (Razorpay)',
      sub: 'UPI, Cards, NetBanking & Wallets',
      icon: 'fa-credit-card',
    });
  }

  return methods;
});

const cartSignature = computed(() =>
  JSON.stringify(
    cartItems.value.map((item) => ({
      id: item.id,
      qty: item.qty,
      unit: item.unit || '',
    }))
  )
);

watch(cartSignature, () => {
  // Cart changed: clear pending Razorpay order so a fresh order is created next time
  pendingRazorpayOrder.value = null;
});

watch(
  () => form.payment,
  (method) => {
    if (method === 'razorpay') {
      loadRazorpayScript().catch(() => {});
    }
  }
);

function loadRazorpayScript() {
  if (typeof window !== 'undefined' && window.Razorpay) {
    return Promise.resolve();
  }

  if (razorpayScriptPromise) {
    return razorpayScriptPromise;
  }

  razorpayScriptPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://checkout.razorpay.com/v1/checkout.js';
    script.async = true;
    script.onload = () => resolve();
    script.onerror = () => {
      razorpayScriptPromise = null;
      reject(new Error('Unable to load Razorpay Checkout. Please check your internet connection and try again.'));
    };
    document.head.appendChild(script);
  });

  return razorpayScriptPromise;
}

async function recordPaymentFailure(razorpayOrderId, reason) {
  try {
    await axios.post('/checkout/payment/failed', {
      razorpay_order_id: razorpayOrderId,
      reason: reason || null,
    });
  } catch {
    // Best-effort logging only
  }
}

async function openRazorpayCheckout(paymentPayload) {
  await loadRazorpayScript();

  if (typeof window.Razorpay !== 'function') {
    throw new Error('Razorpay Checkout failed to initialize. Please refresh and try again.');
  }

  return new Promise((resolve) => {
    let settled = false;

    const rzp = new window.Razorpay({
      key: paymentPayload.key_id,
      amount: paymentPayload.amount,
      currency: paymentPayload.currency || 'INR',
      name: 'Jay Tulsi Agency & Vinayak Stores',
      description: `Order ${paymentPayload.order_number}`,
      order_id: paymentPayload.razorpay_order_id,
      prefill: {
        name: form.name,
        contact: form.phone,
        email: currentUser.value?.email || '',
      },
      theme: {
        color: '#0B3D2E',
      },
      handler: async (response) => {
        settled = true;
        submitting.value = true;
        orderError.value = '';

        try {
          const { data: verifyData } = await axios.post('/checkout/payment/verify', {
            razorpay_order_id: response.razorpay_order_id,
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_signature: response.razorpay_signature,
          });

          pendingRazorpayOrder.value = null;
          orderId.value = verifyData.order_number || paymentPayload.order_number;
          orderPlaced.value = true;
          clearCart();
        } catch (err) {
          const ordNum = paymentPayload.order_number;
          if (err?.response?.status === 422) {
            orderError.value = `Agar paisa kat gaya ho to support se contact karo, order number ye hai: ${ordNum}`;
          } else {
            orderError.value = `${err?.response?.data?.message || 'Payment verification failed.'} Order number: ${ordNum}`;
          }
        } finally {
          submitting.value = false;
          resolve();
        }
      },
      modal: {
        ondismiss: async () => {
          if (settled) return;
          settled = true;
          await recordPaymentFailure(paymentPayload.razorpay_order_id, 'Checkout modal dismissed by user');
          orderError.value = 'Payment nahi hui, dobara try karo.';
          submitting.value = false;
          resolve();
        },
      },
    });

    rzp.on('payment.failed', async (response) => {
      if (settled) return;
      settled = true;
      const reason = response?.error?.description || response?.error?.reason || 'Payment failed';
      await recordPaymentFailure(paymentPayload.razorpay_order_id, reason);
      orderError.value = 'Payment nahi hui, dobara try karo.';
      submitting.value = false;
      resolve();
    });

    rzp.open();
  });
}

async function retryRazorpayPayment() {
  if (submitting.value || !pendingRazorpayOrder.value) return;
  submitting.value = true;
  orderError.value = '';

  try {
    await openRazorpayCheckout(pendingRazorpayOrder.value);
  } catch (err) {
    orderError.value = err?.message || 'Unable to open Razorpay Checkout. Please try again.';
    submitting.value = false;
  }
}

async function placeOrder() {
  if (submitting.value) return;
  submitting.value = true;
  orderError.value = '';

  try {
    // Reuse existing Razorpay order if cart has not changed
    if (
      form.payment === 'razorpay' &&
      pendingRazorpayOrder.value &&
      pendingRazorpayOrder.value.cartSignature === cartSignature.value
    ) {
      await openRazorpayCheckout(pendingRazorpayOrder.value);
      return;
    }

    const { data } = await axios.post('/checkout/order', {
      name: form.name,
      phone: form.phone,
      address: form.address,
      landmark: form.landmark,
      city: form.city,
      state: form.state,
      pincode: form.pincode,
      payment: form.payment,
      items: cartItems.value.map((item) => ({
        id: Number(item.productId) || parseInt(String(item.id), 10),
        name: item.name,
        unit: item.unit || '',
        qty: item.qty || 1,
        price: Number(item.price || 0),
        image: item.image || '',
      })),
      mrp_total: mrpTotal.value,
      subtotal: subtotal.value,
      discount_total: discountTotal.value,
      delivery_fee: deliveryFee.value,
      total_amount: subtotal.value + deliveryFee.value,
    });

    if (data.payment_required) {
      pendingRazorpayOrder.value = {
        ...data,
        cartSignature: cartSignature.value,
      };
      await openRazorpayCheckout(pendingRazorpayOrder.value);
      return;
    }

    // COD flow (untouched)
    orderId.value = data.order_number;
    orderPlaced.value = true;
    clearCart();
  } catch (err) {
    if (err?.response?.status === 401) {
      orderError.value = 'Please login to place your order.';
      openAuthModal('login');
      return;
    }
    orderError.value = err?.response?.data?.message || err?.message || 'Unable to place order right now. Please check your details and try again.';
  } finally {
    submitting.value = false;
  }
}
</script>

<style scoped>
.fl-checkout-page {
  background-color: #FBF5EB;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-co-main {
  padding: 28px 0 64px;
}

.fl-co-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 22px;
  gap: 16px;
}

.fl-co-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-co-head-icon {
  font-size: 22px;
  color: #1A0E07;
}

.fl-co-title {
  font-size: 28px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0;
  letter-spacing: -0.02em;
}

.fl-back-link {
  font-size: 14px;
  font-weight: 600;
  color: #1A0E07;
  text-decoration: underline;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.fl-co-grid {
  display: grid;
  grid-template-columns: 1.5fr 0.9fr;
  gap: 24px;
  align-items: start;
}

.fl-co-left {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.fl-co-card,
.fl-co-summary-card {
  background: #FFFFFF;
  border: 1px solid #E2ECD9;
  border-radius: 16px;
  padding: 22px 24px;
  box-shadow: 6px 10px 26px rgba(26, 14, 7, 0.1), -4px -2px 14px rgba(26, 14, 7, 0.05);
}

.fl-co-summary-card {
  position: sticky;
  top: 120px;
}

.fl-co-card-head {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 18px;
}

.fl-step-num {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #1A0E07;
  color: #FFFFFF;
  font-size: 13px;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.fl-co-card-head h2 {
  font-size: 18px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0;
}

.fl-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.fl-span-2 {
  grid-column: 1 / -1;
}

.fl-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.fl-field span {
  font-size: 12.5px;
  font-weight: 700;
  color: #374151;
}

.fl-field input {
  height: 42px;
  border: 1px solid #D5E4CE;
  border-radius: 10px;
  padding: 0 14px;
  font-size: 14px;
  color: #111827;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease;
}

.fl-field input:focus {
  border-color: #1A0E07;
}

/* Delivery Slots */
.fl-slot-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.fl-slot-pill {
  border: 1.5px solid #D5E4CE;
  background: #FFFFFF;
  border-radius: 12px;
  padding: 12px 14px;
  display: flex;
  align-items: center;
  gap: 10px;
  text-align: left;
  cursor: pointer;
  font-family: inherit;
  transition: border-color 0.2s ease, background-color 0.2s ease;
}

.fl-slot-pill i {
  font-size: 16px;
  color: #EB6B24;
}

.fl-slot-pill strong {
  display: block;
  font-size: 13px;
  color: #111827;
}

.fl-slot-pill span {
  display: block;
  font-size: 11.5px;
  color: #6B7280;
}

.fl-slot-pill.active {
  background: #EBF7E3;
  border-color: #1A0E07;
}

/* Payment Options */
.fl-pay-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.fl-pay-option {
  border: 1.5px solid #EAE0D0;
  border-radius: 12px;
  padding: 12px 16px;
  display: flex;
  align-items: center;
  gap: 14px;
  cursor: pointer;
  transition: border-color 0.2s ease, background-color 0.2s ease;
}

.fl-pay-option input {
  accent-color: #1A0E07;
  width: 16px;
  height: 16px;
}

.fl-pay-option i {
  font-size: 18px;
  color: #1A0E07;
}

.fl-pay-copy strong {
  display: block;
  font-size: 14px;
  color: #111827;
}

.fl-pay-copy span {
  display: block;
  font-size: 12px;
  color: #6B7280;
}

.fl-pay-option.active {
  background: #EBF7E3;
  border-color: #1A0E07;
}

/* Summary Card */
.fl-summary-title {
  font-size: 19px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 16px 0;
}

.fl-co-items-mini {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-height: 240px;
  overflow-y: auto;
  margin-bottom: 14px;
}

.fl-co-mini-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-co-mini-thumb {
  width: 44px;
  height: 44px;
  border-radius: 8px;
  background: #F4F5EF;
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.fl-co-mini-thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.fl-co-mini-info {
  flex: 1;
  min-width: 0;
}

.fl-co-mini-info strong {
  display: block;
  font-size: 13px;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.fl-co-mini-info span {
  font-size: 11.5px;
  color: #6B7280;
}

.fl-co-mini-price {
  font-size: 13.5px;
  font-weight: 700;
  color: #1A0E07;
}

.fl-summary-divider {
  height: 1px;
  background: #EEF2EC;
  margin: 12px 0;
}

.fl-summary-rows {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 14px;
}

.fl-summary-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 14px;
  color: #374151;
}

.fl-discount-text {
  color: #EB6B24;
}

.fl-total-payable-bar {
  background: #FEF0C7;
  border-radius: 10px;
  padding: 12px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 16px;
  font-weight: 800;
  color: #1A0E07;
  margin-bottom: 16px;
}

.fl-place-btn {
  width: 100%;
  height: 44px;
  border: none;
  border-radius: 10px;
  background: #1A0E07;
  color: #FFFFFF;
  font-size: 14.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  cursor: pointer;
  font-family: inherit;
  transition: background-color 0.2s ease;
}

.fl-place-btn:hover {
  background: #2B160B;
}

.fl-outline-btn {
  height: 44px;
  padding: 0 24px;
  border: 1.5px solid #1A0E07;
  border-radius: 10px;
  color: #1A0E07;
  font-size: 14px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  text-decoration: none;
}

.fl-order-success {
  background: #FFFFFF;
  border: 1px solid #E2ECD9;
  border-radius: 18px;
  padding: 52px 24px;
  text-align: center;
  box-shadow: 6px 10px 26px rgba(26, 14, 7, 0.1), -4px -2px 14px rgba(26, 14, 7, 0.05);
}

.fl-success-icon {
  font-size: 52px;
  color: #EB6B24;
  margin-bottom: 14px;
}

.fl-order-success h2 {
  font-size: 26px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 8px;
}

.fl-order-success p {
  font-size: 15px;
  color: #5C3B28;
  margin: 0 0 24px;
}

.fl-success-actions {
  display: flex;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}

.fl-co-trust-strip {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin-top: 28px;
  padding-top: 20px;
  border-top: 1px solid #EAE0D0;
}

.fl-trust-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 6px;
  padding: 6px 8px;
  font-size: 12.5px;
  font-weight: 700;
  line-height: 1.3;
  color: #1A0E07;
}

.fl-trust-item + .fl-trust-item {
  border-left: 1px solid #EAE0D0;
}

.fl-trust-item i {
  font-size: 20px;
  color: #EB6B24;
}

@media (max-width: 960px) {
  .fl-co-grid {
    grid-template-columns: 1fr;
    gap: 18px;
  }
  .fl-co-summary-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .fl-co-main {
    padding: 18px 0 28px;
  }
  .fl-co-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    margin-bottom: 16px;
  }
  .fl-co-title {
    font-size: 22px;
  }
  .fl-co-head-icon {
    font-size: 19px;
  }
  .fl-co-card,
  .fl-co-summary-card {
    padding: 16px 15px;
    border-radius: 14px;
  }
  .fl-co-card-head {
    margin-bottom: 14px;
    gap: 10px;
  }
  .fl-co-card-head h2 {
    font-size: 16px;
  }
  .fl-form-grid,
  .fl-slot-grid {
    grid-template-columns: 1fr;
    gap: 11px;
  }
  .fl-slot-pill,
  .fl-pay-option {
    padding: 11px 12px;
  }
  .fl-trust-item {
    font-size: 11.5px;
  }
}

.fl-co-auth-gate {
  text-align: center;
  padding: 40px 28px;
}

.fl-co-auth-icon {
  width: 64px;
  height: 64px;
  margin: 0 auto 16px;
  border-radius: 50%;
  background: #FAF5EE;
  border: 1px solid #E5D7C6;
  color: #6B4423;
  display: grid;
  place-items: center;
  font-size: 26px;
}

.fl-co-auth-gate h2 {
  margin: 0 0 8px;
  font-size: 22px;
  font-weight: 800;
  color: #2B1810;
}

.fl-co-auth-gate p {
  margin: 0 auto 22px;
  max-width: 440px;
  font-size: 14px;
  color: #6E5A49;
  line-height: 1.55;
}

.fl-co-auth-actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}
</style>


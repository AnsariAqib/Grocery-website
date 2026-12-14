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
          <h2>Order Confirmed!</h2>
          <p>
            Thank you, <strong>{{ form.name || 'Customer' }}</strong>! Your order
            <strong>#{{ orderId }}</strong> has been confirmed and is being prepared for dispatch.
          </p>
          <div class="fl-success-actions">
            <a
              v-if="invoiceUrl"
              :href="invoiceUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="fl-place-btn"
              style="width:auto; padding:0 24px; text-decoration:none; background:#EB6B24;"
            >
              <i class="fa-solid fa-file-invoice"></i> Download Invoice (PDF)
            </a>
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
              <div v-if="couponDiscount > 0" class="fl-summary-line">
                <span>Coupon ({{ appliedCoupon?.code }})</span>
                <strong class="fl-discount-text">− ₹{{ couponDiscount }}</strong>
              </div>
              <div class="fl-summary-divider"></div>
              <div class="fl-summary-line is-bold">
                <span>Subtotal</span>
                <strong>₹{{ netSubtotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Delivery Fee</span>
                <strong :class="{ 'fl-free-del': taxSummary.deliveryFee === 0 && netSubtotal > 0 }">
                  {{ taxSummary.deliveryFee === 0 && netSubtotal > 0 ? 'FREE' : `₹${taxSummary.deliveryFee}` }}
                </strong>
              </div>
            </div>
            <div class="fl-total-payable-bar">
              <span>Total Payable</span>
              <strong>₹{{ taxSummary.grandTotal }}</strong>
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
                  <input v-model="form.name" type="text" required placeholder="e.g. Aarav Patel" @input="fieldErrors.name = ''">
                  <small v-if="fieldErrors.name" class="fl-field-error">{{ fieldErrors.name }}</small>
                </label>

                <label class="fl-field">
                  <span>Phone Number *</span>
                  <input v-model="form.phone" type="tel" required placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}" @input="fieldErrors.phone = ''">
                  <small v-if="fieldErrors.phone" class="fl-field-error">{{ fieldErrors.phone }}</small>
                </label>

                <label class="fl-field fl-span-2">
                  <span>Street Address / House No. *</span>
                  <input v-model="form.address" type="text" required placeholder="Flat / House No., Building, Street" @input="fieldErrors.address = ''">
                  <small v-if="fieldErrors.address" class="fl-field-error">{{ fieldErrors.address }}</small>
                </label>

                <label class="fl-field">
                  <span>Landmark *</span>
                  <input v-model="form.landmark" type="text" required placeholder="Near school, temple, main road..." @input="fieldErrors.landmark = ''">
                  <small v-if="fieldErrors.landmark" class="fl-field-error">{{ fieldErrors.landmark }}</small>
                </label>

                <div class="fl-field">
                  <span>State *</span>
                  <select
                    v-model="selectedState"
                    required
                    @change="onStateChange"
                  >
                    <option value="" disabled>Select State</option>
                    <option v-for="st in INDIAN_STATES" :key="st" :value="st">{{ st }}</option>
                    <option :value="CUSTOM_LOCATION_VALUE">Other / Custom State...</option>
                  </select>
                  <input
                    v-if="selectedState === CUSTOM_LOCATION_VALUE"
                    v-model="customState"
                    type="text"
                    required
                    placeholder="Enter custom state name"
                    class="fl-custom-loc-input"
                    @input="syncCustomLocation"
                  >
                  <small v-if="fieldErrors.state" class="fl-field-error">{{ fieldErrors.state }}</small>
                </div>

                <div class="fl-field">
                  <span>City *</span>
                  <template v-if="selectedState === CUSTOM_LOCATION_VALUE">
                    <input
                      v-model="customCity"
                      type="text"
                      required
                      placeholder="Enter custom city name"
                      @input="syncCustomLocation"
                    >
                  </template>
                  <template v-else>
                    <select
                      v-model="selectedCity"
                      required
                      :disabled="!selectedState"
                      @change="onCityChange"
                    >
                      <option value="" disabled>{{ selectedState ? 'Select City' : 'Select State first' }}</option>
                      <option v-for="ct in availableCities" :key="ct" :value="ct">{{ ct }}</option>
                      <option v-if="selectedState" :value="CUSTOM_LOCATION_VALUE">Other / Custom City...</option>
                    </select>
                    <input
                      v-if="selectedCity === CUSTOM_LOCATION_VALUE"
                      v-model="customCity"
                      type="text"
                      required
                      placeholder="Enter custom city name"
                      class="fl-custom-loc-input"
                      @input="syncCustomLocation"
                    >
                  </template>
                  <small v-if="fieldErrors.city" class="fl-field-error">{{ fieldErrors.city }}</small>
                </div>

                <label class="fl-field">
                  <span>Pincode *</span>
                  <input
                    v-model="form.pincode"
                    type="text"
                    required
                    placeholder="6-digit pincode"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    @input="onPincodeInput"
                  >
                  <small v-if="fieldErrors.pincode" class="fl-field-error">{{ fieldErrors.pincode }}</small>
                  <small v-else-if="pincodeStatus.checking" class="fl-pin-status">Checking delivery availability...</small>
                  <small v-else-if="pincodeStatus.checked && pincodeStatus.serviceable" class="fl-pin-status is-ok">
                    Delivery available{{ !pincodeStatus.cod && !pincodeStatus.fail_open ? ' (Prepaid only — COD unavailable)' : ' (COD & Online available)' }}
                  </small>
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
                  :class="{ active: form.payment === method.id, 'is-disabled': method.disabled }"
                >
                  <input type="radio" name="payment" :value="method.id" v-model="form.payment" :disabled="method.disabled">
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
                  <span>Qty: {{ item.qty }}{{ (item.unitLabel || item.unit) ? ` ${item.unitLabel || item.unit}` : '' }}</span>
                </div>
                <span class="fl-co-mini-price">₹{{ item.price * item.qty }}</span>
              </div>
            </div>

            <div class="fl-summary-divider"></div>

            <!-- Coupon Input -->
            <div v-if="appliedCoupon" class="fl-applied-coupon-bar">
              <div>
                <strong><i class="fa-solid fa-ticket"></i> {{ appliedCoupon.code }}</strong>
                <span v-if="couponDiscount > 0">− ₹{{ couponDiscount }}</span>
                <span v-else style="color:#B45309;">Min ₹{{ appliedCoupon.min_order_amount }} required</span>
              </div>
              <button type="button" class="fl-coupon-remove-btn" @click="handleRemoveCoupon">Remove</button>
            </div>
            <div v-else class="fl-co-coupon-row">
              <input v-model="couponInput" type="text" placeholder="Coupon code" @keyup.enter.prevent="handleApplyCoupon">
              <button type="button" :disabled="applyingCoupon" @click="handleApplyCoupon">
                {{ applyingCoupon ? '...' : 'Apply' }}
              </button>
            </div>
            <p v-if="couponError" class="fl-field-error" style="margin: 4px 0 8px;">{{ couponError }}</p>
            <p v-else-if="couponSuccess" class="fl-pin-status is-ok" style="margin: 4px 0 8px;">{{ couponSuccess }}</p>

            <div class="fl-summary-rows">
              <div class="fl-summary-line">
                <span>Items Total (MRP)</span>
                <strong>₹{{ mrpTotal }}</strong>
              </div>
              <div class="fl-summary-line">
                <span>Item Discount</span>
                <strong class="fl-discount-text">− ₹{{ discountTotal }}</strong>
              </div>
              <div v-if="couponDiscount > 0" class="fl-summary-line">
                <span>Coupon ({{ appliedCoupon?.code }})</span>
                <strong class="fl-discount-text">− ₹{{ couponDiscount }}</strong>
              </div>
              <div class="fl-summary-line is-bold">
                <span>Subtotal</span>
                <strong>₹{{ netSubtotal }}</strong>
              </div>

              <!-- GST Breakdown (Intra-State CGST+SGST vs Inter-State IGST) -->
              <template v-if="taxSummary.gstEnabled && taxSummary.gstTotal > 0">
                <div class="fl-summary-line fl-gst-sub">
                  <span>Taxable Value</span>
                  <strong>₹{{ taxSummary.taxableAmount.toFixed(2) }}</strong>
                </div>
                <template v-if="taxSummary.gstType === 'intra'">
                  <div class="fl-summary-line fl-gst-sub">
                    <span>CGST ({{ Number(taxSummary.cgstRate ?? (taxSummary.gstRate / 2)).toFixed(2).replace(/\.?0+$/, '') }}%)</span>
                    <strong>₹{{ taxSummary.cgstAmount.toFixed(2) }}</strong>
                  </div>
                  <div class="fl-summary-line fl-gst-sub">
                    <span>SGST ({{ Number(taxSummary.sgstRate ?? (taxSummary.gstRate / 2)).toFixed(2).replace(/\.?0+$/, '') }}%)</span>
                    <strong>₹{{ taxSummary.sgstAmount.toFixed(2) }}</strong>
                  </div>
                </template>
                <div v-else-if="taxSummary.gstType === 'inter'" class="fl-summary-line fl-gst-sub">
                  <span>IGST ({{ Number(taxSummary.igstRate ?? taxSummary.gstRate).toFixed(2).replace(/\.?0+$/, '') }}%)</span>
                  <strong>₹{{ taxSummary.igstAmount.toFixed(2) }}</strong>
                </div>
                <div v-else class="fl-summary-line fl-gst-sub">
                  <span>Est. GST ({{ taxSummary.gstPriceInclusive ? 'Included' : 'Extra' }})</span>
                  <strong>₹{{ taxSummary.gstTotal.toFixed(2) }}</strong>
                </div>
              </template>

              <div class="fl-summary-line">
                <span>
                  Delivery Fee
                  <small v-if="taxSummary.deliveryZone === 'intra'" style="color:#6B7280;">(Intra-State)</small>
                  <small v-else-if="taxSummary.deliveryZone === 'inter'" style="color:#6B7280;">(Inter-State)</small>
                  <small v-if="taxSummary.freeShippingThreshold > 0" style="color:#6B7280;"> · Free ≥ ₹{{ taxSummary.freeShippingThreshold }}</small>
                </span>
                <strong :class="{ 'fl-free-del': taxSummary.deliveryFee === 0 && netSubtotal > 0 }">
                  {{ taxSummary.deliveryFee === 0 && netSubtotal > 0 ? 'FREE' : `₹${taxSummary.deliveryFee}` }}
                </strong>
              </div>
            </div>

            <p v-if="taxSummary.freeShippingRemaining > 0" class="fl-free-ship-note">
              Add <strong>₹{{ taxSummary.freeShippingRemaining }}</strong> more for FREE delivery!
            </p>

            <div class="fl-total-payable-bar">
              <span>Total Payable</span>
              <strong>₹{{ taxSummary.grandTotal }}</strong>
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
import { useCart } from '@/composables/useCart';
import { useAuthModal } from '@/composables/useAuthModal';
import { CUSTOM_LOCATION_VALUE, INDIAN_STATES, INDIAN_STATES_CITIES } from '@/constants/indianLocations';

const {
  cartItems,
  pricingConfig,
  appliedCoupon,
  totalCount,
  mrpTotal,
  subtotal,
  discountTotal,
  couponDiscount,
  netSubtotal,
  deliveryFee,
  freeShippingRemaining,
  calculateTaxSummary,
  applyCoupon,
  removeCoupon,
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
const invoiceUrl = ref('');
const orderError = ref('');
const couponInput = ref('');
const applyingCoupon = ref(false);
const couponError = ref('');
const couponSuccess = ref('');
const pincodeStatus = reactive({
  checking: false,
  checked: false,
  serviceable: true,
  cod: true,
  prepaid: true,
  fail_open: false,
  reason: '',
});
let pincodeTimer = null;
const fieldErrors = reactive({
  name: '',
  phone: '',
  address: '',
  landmark: '',
  city: '',
  state: '',
  pincode: '',
});
const pendingRazorpayOrder = ref(null);
let razorpayScriptPromise = null;

const selectedState = ref('');
const selectedCity = ref('');
const customState = ref('');
const customCity = ref('');

const availableCities = computed(() => {
  if (!selectedState.value || selectedState.value === CUSTOM_LOCATION_VALUE) return [];
  return INDIAN_STATES_CITIES[selectedState.value] || [];
});

const form = reactive({
  name: currentUser.value?.name || '',
  phone: '',
  address: '',
  landmark: '',
  city: '',
  state: '',
  pincode: '',
  payment: 'cod',
});

function onStateChange() {
  fieldErrors.state = '';
  fieldErrors.city = '';
  selectedCity.value = '';
  customCity.value = '';
  if (selectedState.value === CUSTOM_LOCATION_VALUE) {
    form.state = customState.value.trim();
    form.city = '';
  } else {
    customState.value = '';
    form.state = selectedState.value;
    form.city = '';
  }
}

function onCityChange() {
  fieldErrors.city = '';
  if (selectedCity.value === CUSTOM_LOCATION_VALUE) {
    form.city = customCity.value.trim();
  } else {
    customCity.value = '';
    form.city = selectedCity.value;
  }
}

function syncCustomLocation() {
  fieldErrors.state = '';
  fieldErrors.city = '';
  if (selectedState.value === CUSTOM_LOCATION_VALUE) {
    form.state = customState.value.trim();
    form.city = customCity.value.trim();
  } else if (selectedCity.value === CUSTOM_LOCATION_VALUE) {
    form.city = customCity.value.trim();
  }
}

watch(currentUser, (u) => {
  if (u && !form.name) {
    form.name = u.name || '';
  }
});

const taxSummary = computed(() => calculateTaxSummary(form.state));

const paymentMethods = computed(() => {
  const codDisabled = pincodeStatus.checked && !pincodeStatus.fail_open && (!pincodeStatus.serviceable || !pincodeStatus.cod);
  const methods = [
    {
      id: 'cod',
      title: 'Cash on Delivery',
      sub: codDisabled ? 'Not available for this pincode' : 'Pay with cash at your doorstep',
      icon: 'fa-money-bill-wave',
      disabled: codDisabled,
    },
  ];

  if (props.razorpayEnabled) {
    methods.push({
      id: 'razorpay',
      title: 'Online Payment (Razorpay)',
      sub: 'UPI, Cards, NetBanking & Wallets',
      icon: 'fa-credit-card',
      disabled: false,
    });
  }

  return methods;
});

function onPincodeInput() {
  fieldErrors.pincode = '';
  const pin = String(form.pincode || '').replace(/\D+/g, '');
  if (pin !== form.pincode) form.pincode = pin;
  pincodeStatus.checked = false;
  pincodeStatus.reason = '';
  if (pincodeTimer) clearTimeout(pincodeTimer);
  if (pin.length !== 6) return;

  pincodeTimer = setTimeout(async () => {
    pincodeStatus.checking = true;
    try {
      const { data } = await axios.get('/checkout/pincode-check', { params: { pincode: pin } });
      pincodeStatus.checked = true;
      pincodeStatus.serviceable = Boolean(data.serviceable);
      pincodeStatus.cod = Boolean(data.cod);
      pincodeStatus.prepaid = Boolean(data.prepaid);
      pincodeStatus.fail_open = Boolean(data.fail_open);
      pincodeStatus.reason = data.reason || '';
      if (!pincodeStatus.serviceable && pincodeStatus.reason) {
        fieldErrors.pincode = pincodeStatus.reason;
      } else if (!pincodeStatus.cod && !pincodeStatus.fail_open && form.payment === 'cod' && props.razorpayEnabled) {
        form.payment = 'razorpay';
      }
    } catch {
      pincodeStatus.checked = false;
    } finally {
      pincodeStatus.checking = false;
    }
  }, 350);
}

async function handleApplyCoupon() {
  if (applyingCoupon.value) return;
  couponError.value = '';
  couponSuccess.value = '';
  applyingCoupon.value = true;
  try {
    const res = await applyCoupon(couponInput.value, form.phone);
    couponSuccess.value = res.message || 'Coupon applied!';
    couponInput.value = '';
    pendingRazorpayOrder.value = null;
  } catch (err) {
    couponError.value = err?.response?.data?.errors?.coupon_code?.[0] || err?.response?.data?.message || err?.message || 'Invalid coupon code.';
  } finally {
    applyingCoupon.value = false;
  }
}

function handleRemoveCoupon() {
  removeCoupon();
  couponError.value = '';
  couponSuccess.value = '';
  pendingRazorpayOrder.value = null;
}

const cartSignature = computed(() =>
  JSON.stringify({
    items: cartItems.value.map((item) => ({
      id: item.id,
      qty: item.qty,
      unit: item.unit || item.unitLabel || '',
    })),
    address: form.address,
    city: form.city,
    state: form.state,
    pincode: form.pincode,
    payment: form.payment,
    coupon: appliedCoupon.value?.code || '',
    total: taxSummary.value.grandTotal,
  })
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
      name: 'Vizora',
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
          invoiceUrl.value = verifyData.invoice_url || paymentPayload.invoice_url || '';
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
  Object.keys(fieldErrors).forEach((k) => { fieldErrors[k] = ''; });
  syncCustomLocation();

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
      coupon_code: appliedCoupon.value?.code || null,
      items: cartItems.value.map((item) => ({
        id: Number(item.productId) || parseInt(String(item.id), 10),
        name: item.name,
        unit: item.unit || item.unitLabel || '',
        qty: item.qty || 1,
        price: Number(item.price || 0),
        image: item.image || '',
      })),
      mrp_total: mrpTotal.value,
      subtotal: subtotal.value,
      discount_total: discountTotal.value,
      coupon_discount: couponDiscount.value,
      delivery_fee: taxSummary.value.deliveryFee,
      total_amount: taxSummary.value.grandTotal,
    });

    if (data.payment_required) {
      pendingRazorpayOrder.value = {
        ...data,
        cartSignature: cartSignature.value,
      };
      await openRazorpayCheckout(pendingRazorpayOrder.value);
      return;
    }

    // COD flow
    orderId.value = data.order_number;
    invoiceUrl.value = data.invoice_url || '';
    orderPlaced.value = true;
    clearCart();
  } catch (err) {
    if (err?.response?.status === 401) {
      orderError.value = 'Please login to place your order.';
      openAuthModal('login');
      return;
    }
    const errors = err?.response?.data?.errors || {};
    Object.keys(fieldErrors).forEach((key) => {
      if (errors[key]?.[0]) {
        fieldErrors[key] = errors[key][0];
      }
    });
    const firstFieldErr = Object.values(fieldErrors).find(Boolean);
    orderError.value = firstFieldErr || err?.response?.data?.message || err?.message || 'Unable to place order right now. Please check your details and try again.';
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

.fl-field input,
.fl-field select {
  height: 42px;
  border: 1px solid #D5E4CE;
  border-radius: 10px;
  padding: 0 14px;
  font-size: 14px;
  color: #111827;
  background: #FFFFFF;
  font-family: inherit;
  outline: none;
  transition: border-color 0.2s ease;
  width: 100%;
  box-sizing: border-box;
}

.fl-field input:focus,
.fl-field select:focus {
  border-color: #1A0E07;
}

.fl-field select:disabled {
  background: #F4EFE6;
  color: #7C6A5B;
  cursor: not-allowed;
}

.fl-custom-loc-input {
  margin-top: 6px;
}

.fl-field-error {
  color: #DC2626;
  font-size: 12px;
  font-weight: 600;
}

.fl-pin-status {
  font-size: 12px;
  font-weight: 600;
  color: #6B7280;
}

.fl-pin-status.is-ok {
  color: #15803D;
}

.fl-pay-option.is-disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.fl-co-coupon-row {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
}

.fl-co-coupon-row input {
  flex: 1;
  height: 36px;
  border: 1px solid #D5E4CE;
  border-radius: 8px;
  padding: 0 10px;
  font-size: 13px;
}

.fl-co-coupon-row button {
  height: 36px;
  padding: 0 14px;
  border-radius: 8px;
  border: 1px solid #EAE0D0;
  background: #EBF7E3;
  color: #1A0E07;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}

.fl-applied-coupon-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 8px 10px;
  border-radius: 8px;
  background: #ECFDF3;
  border: 1px solid #ABEFC6;
  margin-bottom: 10px;
  font-size: 12.5px;
}

.fl-applied-coupon-bar strong {
  color: #067647;
  margin-right: 6px;
}

.fl-coupon-remove-btn {
  border: none;
  background: transparent;
  color: #B42318;
  font-weight: 700;
  font-size: 12px;
  cursor: pointer;
}

.fl-gst-sub {
  font-size: 12.5px;
  color: #6B7280;
}

.fl-free-del {
  color: #15803D;
}

.fl-free-ship-note {
  margin: 8px 0 10px;
  padding: 7px 10px;
  border-radius: 8px;
  background: #FEF3C7;
  color: #92400E;
  font-size: 12px;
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
  .fl-form-grid {
    grid-template-columns: 1fr;
    gap: 11px;
  }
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

.fl-field-error {
  color: #DC2626;
  font-size: 12px;
  font-weight: 600;
  line-height: 1.35;
}
</style>


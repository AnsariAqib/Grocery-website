<template>
  <div class="fl-cart-page">
    <TopBar />
    <Navbar activePage="cart" @openModal="isModalOpen = true" />

    <main class="fl-cart-main">
      <div class="container">
        <!-- Top Header Row -->
        <div class="fl-cart-header">
          <div class="fl-cart-title-wrap">
            <i class="fa-solid fa-cart-shopping fl-cart-head-icon"></i>
            <h1 class="fl-cart-title">Your Cart</h1>
            <span class="fl-cart-count">({{ totalCount }} Items)</span>
          </div>

          <Link href="/products" class="fl-continue-link">
            <i class="fa-solid fa-arrow-left"></i> Continue Shopping
          </Link>
        </div>

        <!-- Empty Cart State -->
        <div v-if="cartItems.length === 0" class="fl-cart-empty">
          <i class="fa-solid fa-basket-shopping"></i>
          <h2>Your cart is empty</h2>
          <p>Looks like you haven't added any farm-fresh groceries yet.</p>
          <Link href="/products" class="fl-checkout-btn fl-empty-browse-btn">
            Browse Products <i class="fa-solid fa-arrow-right"></i>
          </Link>
        </div>

        <!-- 2-Column Cart Layout -->
        <div v-else class="fl-cart-grid">
          <!-- LEFT: Cart Items List Card -->
          <div class="fl-cart-items-card">
            <div
              v-for="item in cartItems"
              :key="item.id"
              class="fl-cart-row"
            >
              <div class="fl-cart-thumb">
                <img :src="item.image" :alt="item.name" loading="lazy" decoding="async">
              </div>

              <div class="fl-cart-item-info">
                <h3 class="fl-cart-item-name">{{ item.name }}</h3>
                <p class="fl-cart-item-sub">{{ item.subtitle }}</p>
              </div>

              <div class="fl-cart-price-col">
                <div class="fl-cart-price-line">
                  <strong class="fl-cart-price">₹{{ item.price * item.qty }}</strong>
                  <span v-if="item.oldPrice > item.price" class="fl-cart-old">₹{{ item.oldPrice * item.qty }}</span>
                </div>
              </div>

              <div class="fl-cart-controls">
                <div class="fl-cart-stepper">
                  <button type="button" aria-label="Decrease quantity" @click="updateQty(item.id, -1)">
                    <i class="fa-solid fa-minus"></i>
                  </button>
                  <span>{{ item.qty }}</span>
                  <button type="button" aria-label="Increase quantity" @click="updateQty(item.id, 1)">
                    <i class="fa-solid fa-plus"></i>
                  </button>
                </div>

                <button
                  type="button"
                  class="fl-cart-del-btn"
                  aria-label="Remove item"
                  @click="removeItem(item.id)"
                >
                  <i class="fa-regular fa-trash-can"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- RIGHT: Order Summary Card -->
          <aside class="fl-summary-card">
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
                <span>
                  Delivery Fee
                  <i
                    class="fa-solid fa-circle-info fl-info-icon"
                    :title="pricingConfig.freeShippingThreshold > 0 ? `Free delivery on orders above ₹${pricingConfig.freeShippingThreshold}` : 'Standard doorstep delivery charge'"
                  ></i>
                </span>
                <strong :class="{ 'fl-free-del': deliveryFee === 0 && netSubtotal > 0 }">
                  {{ deliveryFee === 0 && netSubtotal > 0 ? 'FREE' : `₹${deliveryFee}` }}
                </strong>
              </div>
            </div>

            <p v-if="freeShippingRemaining > 0" class="fl-free-ship-note">
              <i class="fa-solid fa-truck-fast"></i>
              Add <strong>₹{{ freeShippingRemaining }}</strong> more for <strong>FREE Delivery</strong>!
            </p>
            <p v-else-if="deliveryFee === 0 && netSubtotal > 0 && pricingConfig.freeShippingThreshold > 0" class="fl-free-ship-note is-unlocked">
              <i class="fa-solid fa-circle-check"></i>
              Yay! You unlocked <strong>FREE Delivery</strong>!
            </p>

            <!-- Coupon Code Box -->
            <div v-if="appliedCoupon" class="fl-applied-coupon-bar">
              <div>
                <strong><i class="fa-solid fa-ticket"></i> {{ appliedCoupon.code }}</strong>
                <span v-if="couponDiscount > 0">Saved ₹{{ couponDiscount }}</span>
                <span v-else style="color:#B45309;">Min order ₹{{ appliedCoupon.min_order_amount }} required</span>
              </div>
              <button type="button" class="fl-coupon-remove-btn" @click="handleRemoveCoupon">Remove</button>
            </div>
            <form v-else class="fl-coupon-form" @submit.prevent="handleApplyCoupon">
              <div class="fl-coupon-input-wrap">
                <i class="fa-solid fa-ticket"></i>
                <input v-model="couponInput" type="text" placeholder="Have a coupon code?" autocomplete="off">
              </div>
              <button type="submit" class="fl-coupon-apply-btn" :disabled="applyingCoupon">
                {{ applyingCoupon ? '...' : 'Apply' }}
              </button>
            </form>
            <p v-if="couponError" class="fl-coupon-msg is-err">{{ couponError }}</p>
            <p v-else-if="couponSuccess" class="fl-coupon-msg is-ok">{{ couponSuccess }}</p>

            <div class="fl-total-payable-bar">
              <span>Total Payable</span>
              <strong>₹{{ finalPayable }}</strong>
            </div>

            <button type="button" class="fl-checkout-btn" @click="handleProceedToCheckout">
              <i class="fa-solid fa-lock"></i>
              <span>Proceed to Checkout</span>
              <i class="fa-solid fa-arrow-right"></i>
            </button>
          </aside>
        </div>
      </div>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import TopBar from '@/Components/TopBar.vue';
import Navbar from '@/Components/Navbar.vue';
import Footer from '@/Components/Footer.vue';
import WhatsAppFloat from '@/Components/WhatsAppFloat.vue';
import { useCart } from '@/composables/useCart';
import { useAuthModal } from '@/composables/useAuthModal';

const page = usePage();
const { openAuthModal } = useAuthModal();
const currentUser = computed(() => page.props.auth?.user || null);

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
  updateQty,
  removeItem,
} = useCart();

const isModalOpen = ref(false);
const couponInput = ref('');
const applyingCoupon = ref(false);
const couponError = ref('');
const couponSuccess = ref('');

const taxSummary = computed(() => calculateTaxSummary(''));
const finalPayable = computed(() => taxSummary.value.grandTotal);

async function handleApplyCoupon() {
  if (applyingCoupon.value) return;
  couponError.value = '';
  couponSuccess.value = '';
  applyingCoupon.value = true;
  try {
    const res = await applyCoupon(couponInput.value);
    couponSuccess.value = res.message || 'Coupon applied!';
    couponInput.value = '';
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
}

const checkoutPrefill = computed(() => {
  const lines = cartItems.value.map(
    (item) => `- ${item.name} (${item.qty}${item.unitLabel ? ` ${item.unitLabel}` : ''}) = ₹${item.price * item.qty}`,
  );
  return {
    inquiryType: 'retail',
    productName: `Cart Order (${totalCount.value} Items)`,
    message: `Order Summary:\n${lines.join('\n')}\n\nTotal Payable: ₹${finalPayable.value}`,
  };
});

function handleProceedToCheckout() {
  if (currentUser.value) {
    router.visit('/checkout');
    return;
  }
  openAuthModal('login', '/checkout');
}

function proceedCheckout() {
  isModalOpen.value = true;
}
</script>

<style scoped>
.fl-cart-page {
  background-color: #FBF5EB;
  min-height: 100vh;
  font-family: 'Plus Jakarta Sans', var(--font-main), sans-serif;
}

.fl-cart-main {
  padding: 28px 0 64px;
}

.fl-cart-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 22px;
  gap: 16px;
  flex-wrap: wrap;
}

.fl-cart-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.fl-cart-head-icon {
  font-size: 24px;
  color: #1A0E07;
}

.fl-cart-title {
  font-size: 28px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0;
  letter-spacing: -0.02em;
}

.fl-cart-count {
  font-size: 16px;
  font-weight: 500;
  color: #5C3B28;
}

.fl-continue-link {
  font-size: 14px;
  font-weight: 600;
  color: #1A0E07;
  text-decoration: underline;
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

/* 2-Column Grid */
.fl-cart-grid {
  display: grid;
  grid-template-columns: 1.55fr 0.85fr;
  gap: 24px;
  align-items: start;
}

/* Left Items Card */
.fl-cart-items-card {
  background: #FFFFFF;
  border: 1px solid #E2ECD9;
  border-radius: 16px;
  padding: 6px 24px;
  box-shadow: 6px 10px 26px rgba(26, 14, 7, 0.1), -4px -2px 14px rgba(26, 14, 7, 0.05);
}

.fl-cart-row {
  display: grid;
  grid-template-columns: 78px 1.3fr 0.8fr auto;
  align-items: center;
  gap: 18px;
  padding: 18px 0;
  border-bottom: 1px solid #EEF2EC;
}

.fl-cart-row:last-child {
  border-bottom: none;
}

.fl-cart-thumb {
  width: 78px;
  height: 78px;
  border-radius: 12px;
  background: #F4F5EF;
  padding: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.fl-cart-thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.fl-cart-item-name {
  font-size: 16px;
  font-weight: 800;
  color: #111827;
  margin: 0 0 3px 0;
}

.fl-cart-item-sub {
  font-size: 13px;
  color: #5C3B28;
  margin: 0 0 8px 0;
}

.fl-farmer-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 11.5px;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 9999px;
}

.fl-cart-price-col {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 5px;
}

.fl-cart-price-line {
  display: flex;
  align-items: baseline;
  gap: 7px;
}

.fl-cart-price {
  font-size: 18px;
  font-weight: 800;
  color: #1A0E07;
}

.fl-cart-old {
  font-size: 13px;
  color: #9CA3AF;
  text-decoration: line-through;
}

.fl-cart-off-pill {
  background: #FEF0C7;
  color: #1A0E07;
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 6px;
}

.fl-cart-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.fl-cart-stepper {
  display: inline-flex;
  align-items: center;
  border: 1px solid #D5E4CE;
  border-radius: 8px;
  height: 36px;
  padding: 0 6px;
  gap: 12px;
  background: #FFFFFF;
}

.fl-cart-stepper button {
  width: 24px;
  height: 24px;
  border: none;
  background: transparent;
  color: #111827;
  cursor: pointer;
  font-size: 11px;
}

.fl-cart-stepper span {
  font-size: 13.5px;
  font-weight: 700;
  color: #111827;
  min-width: 34px;
  text-align: center;
}

.fl-cart-del-btn {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  border: 1px solid #EAE0D0;
  background: #FFFFFF;
  color: #4B5563;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: color 0.15s ease, border-color 0.15s ease;
}

.fl-cart-del-btn:hover {
  color: #DC2626;
  border-color: #FCA5A5;
}

/* Right Summary Card */
.fl-summary-card {
  background: #FFFFFF;
  border: 1px solid #E2ECD9;
  border-radius: 16px;
  padding: 22px;
  box-shadow: 6px 10px 26px rgba(26, 14, 7, 0.1), -4px -2px 14px rgba(26, 14, 7, 0.05);
  position: sticky;
  top: 120px;
}

.fl-summary-title {
  font-size: 20px;
  font-weight: 800;
  color: #1A0E07;
  margin: 0 0 18px 0;
}

.fl-summary-rows {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 16px;
}

.fl-summary-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 14px;
  color: #374151;
}

.fl-summary-line.is-bold {
  font-weight: 700;
  color: #111827;
}

.fl-discount-text {
  color: #EB6B24;
}

.fl-info-icon {
  font-size: 12px;
  color: #9CA3AF;
  margin-left: 4px;
}

.fl-summary-divider {
  height: 1px;
  background: #EEF2EC;
  margin: 2px 0;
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

.fl-coupon-form {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 16px;
}

.fl-coupon-input-wrap {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
  border: 1px solid #D5E4CE;
  border-radius: 8px;
  padding: 0 12px;
  height: 40px;
  background: #FFFFFF;
}

.fl-coupon-input-wrap i {
  color: #6B7280;
  font-size: 13px;
}

.fl-coupon-input-wrap input {
  width: 100%;
  border: none;
  outline: none;
  font-size: 13px;
  color: #111827;
  font-family: inherit;
}

.fl-coupon-apply-btn {
  height: 40px;
  padding: 0 16px;
  border-radius: 8px;
  border: 1px solid #EAE0D0;
  background: #EBF7E3;
  color: #1A0E07;
  font-size: 13.5px;
  font-weight: 700;
  cursor: pointer;
  font-family: inherit;
}

.fl-checkout-btn {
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

.fl-checkout-btn:hover {
  background: #2B160B;
}

.fl-free-del {
  color: #15803D;
}

.fl-free-ship-note {
  margin: 0 0 12px;
  padding: 8px 12px;
  border-radius: 8px;
  background: #FEF3C7;
  color: #92400E;
  font-size: 12.5px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.fl-free-ship-note.is-unlocked {
  background: #DCFCE7;
  color: #166534;
}

.fl-applied-coupon-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 12px;
  border-radius: 8px;
  background: #ECFDF3;
  border: 1px solid #ABEFC6;
  margin-bottom: 12px;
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

.fl-coupon-msg {
  margin: -10px 0 12px;
  font-size: 12px;
  font-weight: 600;
}

.fl-coupon-msg.is-err { color: #DC2626; }
.fl-coupon-msg.is-ok { color: #15803D; }

.fl-cart-empty {
  background: #FFFFFF;
  border: 1px solid #EAE0D0;
  border-radius: 16px;
  padding: 56px 24px;
  text-align: center;
}

.fl-cart-empty > i {
  font-size: 44px;
  color: #EB6B24;
  margin-bottom: 12px;
}

.fl-empty-browse-btn {
  width: auto;
  height: 42px;
  padding: 0 22px;
  font-size: 14px;
  text-decoration: none;
}

.fl-cart-empty h2 {
  color: #1A0E07;
  margin: 0 0 6px;
}

.fl-cart-empty p {
  color: #6B7280;
  margin: 0 0 20px;
}

@media (max-width: 960px) {
  .fl-cart-grid {
    grid-template-columns: 1fr;
    gap: 18px;
  }
  .fl-summary-card {
    position: static;
  }
}

@media (max-width: 640px) {
  .fl-cart-main {
    padding: 18px 0 28px;
  }
  .fl-cart-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
    margin-bottom: 16px;
  }
  .fl-cart-title {
    font-size: 22px;
  }
  .fl-cart-items-card,
  .fl-summary-card {
    padding: 14px;
    border-radius: 14px;
  }
  .fl-cart-row {
    grid-template-columns: 58px 1fr auto;
    grid-template-rows: auto auto;
    gap: 4px 10px;
    padding: 12px 0;
  }
  .fl-cart-thumb {
    grid-column: 1;
    grid-row: 1 / 3;
    width: 58px;
    height: 58px;
    align-self: center;
  }
  .fl-cart-item-info {
    grid-column: 2;
    grid-row: 1;
    min-width: 0;
  }
  .fl-cart-item-name {
    font-size: 13.5px;
    line-height: 1.25;
  }
  .fl-cart-item-sub {
    font-size: 11px;
    margin-bottom: 0;
  }
  .fl-cart-price-col {
    grid-column: 2;
    grid-row: 2;
    text-align: left;
  }
  .fl-cart-price-line {
    justify-content: flex-start;
    gap: 6px;
  }
  .fl-cart-price {
    font-size: 13.5px;
  }
  .fl-cart-old {
    font-size: 11.5px;
  }
  .fl-cart-controls {
    grid-column: 3;
    grid-row: 1 / 3;
    align-self: center;
    gap: 6px;
  }
  .fl-cart-stepper {
    height: 30px;
    padding: 0 4px;
    gap: 4px;
  }
  .fl-cart-stepper button {
    width: 22px;
    height: 22px;
    font-size: 10px;
  }
  .fl-cart-stepper span {
    font-size: 12px;
    min-width: 18px;
  }
  .fl-cart-del-btn {
    width: 30px;
    height: 30px;
    font-size: 13px;
  }
  .fl-cart-empty {
    padding: 36px 18px;
  }
  .fl-cart-empty > i {
    font-size: 36px;
  }
  .fl-cart-empty h2 {
    font-size: 19px;
  }
  .fl-cart-empty p {
    font-size: 13.5px;
    margin-bottom: 16px;
  }
  .fl-empty-browse-btn {
    height: 36px;
    padding: 0 16px;
    font-size: 13px;
    border-radius: 9px;
    gap: 7px;
  }
}
</style>


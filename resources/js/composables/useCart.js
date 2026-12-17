import { ref, computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

const STORAGE_KEY = 'farmlokal_cart_v1';
const COUPON_STORAGE_KEY = 'farmlokal_coupon_v1';

const defaultItems = [];

function resolveProductId(item) {
  const pid = Number(item?.productId ?? item?.id);
  if (Number.isInteger(pid) && pid > 0) return pid;
  const parsed = parseInt(String(item?.id ?? ''), 10);
  return Number.isInteger(parsed) && parsed > 0 ? parsed : null;
}

function sanitizeStoredItems(rawList) {
  if (!Array.isArray(rawList)) return defaultItems;

  return rawList
    .map((item) => {
      if (!item || String(item.id ?? '').startsWith('cart-')) return null;
      const productId = resolveProductId(item);
      if (!productId) return null;
      const unit = String(item.unit || item.unitLabel || '').trim();
      const unitLabel = String(item.unitLabel || unit).trim();
      const qty = Math.min(99, Math.max(1, parseInt(String(item.qty ?? 1), 10) || 1));

      // Never trust or persist prices/GST in localStorage; backend DB quote is authoritative.
      return {
        id: String(item.id || `${productId}-${unit || 'pack'}`),
        productId,
        name: String(item.name || ''),
        subtitle: String(item.subtitle || (unitLabel ? `Fresh • ${unitLabel}` : '')),
        unit,
        unitLabel,
        qty,
        image: String(item.image || ''),
        price: 0,
        oldPrice: 0,
        gstRate: null,
      };
    })
    .filter(Boolean);
}

function toStorageCartPayload(items) {
  return items.map((item) => ({
    id: item.id,
    productId: item.productId,
    unit: item.unit || '',
    unitLabel: item.unitLabel || item.unit || '',
    qty: Math.min(99, Math.max(1, parseInt(String(item.qty ?? 1), 10) || 1)),
    name: item.name || '',
    subtitle: item.subtitle || '',
    image: item.image || '',
  }));
}

function loadInitialCart() {
  if (typeof window === 'undefined') return defaultItems;
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) return defaultItems;
    return sanitizeStoredItems(JSON.parse(raw));
  } catch {
    return defaultItems;
  }
}

function loadInitialCoupon() {
  if (typeof window === 'undefined') return null;
  try {
    const raw = window.localStorage.getItem(COUPON_STORAGE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    const code = String(parsed?.code || '').trim().toUpperCase();
    return code ? { code } : null;
  } catch {
    return null;
  }
}

const cartItems = ref(loadInitialCart());
const appliedCoupon = ref(loadInitialCoupon());
const serverQuote = ref(null);
const quoteLoading = ref(false);
const quoteCouponError = ref('');
const quoteContext = ref({
  state: '',
  phone: '',
  email: '',
});

let quoteTimer = null;
let quoteSequence = 0;

function persistCart(items) {
  if (typeof window === 'undefined') return;
  window.localStorage.setItem(STORAGE_KEY, JSON.stringify(toStorageCartPayload(items)));
}

function persistCoupon(coupon) {
  if (typeof window === 'undefined') return;
  const code = String(coupon?.code || '').trim().toUpperCase();
  if (code) {
    window.localStorage.setItem(COUPON_STORAGE_KEY, JSON.stringify({ code }));
  } else {
    window.localStorage.removeItem(COUPON_STORAGE_KEY);
  }
}

const cartItemsKey = computed(() =>
  JSON.stringify(
    cartItems.value.map((i) => ({
      id: i.productId,
      unit: i.unit || i.unitLabel || '',
      qty: i.qty || 1,
    })),
  ),
);

watch(
  cartItems,
  (val) => {
    persistCart(val);
  },
  { deep: true },
);

watch(
  appliedCoupon,
  (val) => {
    persistCoupon(val);
  },
  { deep: true },
);

async function refreshQuote(overrides = {}) {
  if (overrides && typeof overrides === 'object') {
    if (overrides.state !== undefined) quoteContext.value.state = String(overrides.state || '');
    if (overrides.phone !== undefined) quoteContext.value.phone = String(overrides.phone || '');
    if (overrides.email !== undefined) quoteContext.value.email = String(overrides.email || '');
  }

  if (quoteTimer) {
    clearTimeout(quoteTimer);
    quoteTimer = null;
  }

  const seq = ++quoteSequence;

  if (cartItems.value.length === 0) {
    serverQuote.value = null;
    quoteCouponError.value = '';
    quoteLoading.value = false;
    return null;
  }

  quoteLoading.value = true;

  try {
    const { data } = await axios.post('/checkout/quote', {
      items: cartItems.value.map((item) => ({
        id: item.productId,
        qty: item.qty || 1,
        unit: item.unit || item.unitLabel || '',
      })),
      state: quoteContext.value.state || '',
      coupon_code: appliedCoupon.value?.code || null,
      phone: quoteContext.value.phone || null,
      email: quoteContext.value.email || null,
    });

    if (seq !== quoteSequence) return null;

    const unavailableSet = new Set((data.unavailable_ids || []).map((id) => Number(id)));
    if (unavailableSet.size > 0) {
      cartItems.value = cartItems.value.filter((item) => !unavailableSet.has(Number(item.productId)));
    }

    const resolvedList = Array.isArray(data.items) ? data.items : [];
    const hydrated = [];

    for (let idx = 0; idx < cartItems.value.length; idx += 1) {
      const localItem = cartItems.value[idx];
      const match =
        resolvedList[idx] && Number(resolvedList[idx].id) === Number(localItem.productId)
          ? resolvedList[idx]
          : resolvedList.find(
              (r) =>
                Number(r.id) === Number(localItem.productId) &&
                String(r.unit || '').trim().toLowerCase() === String(localItem.unit || '').trim().toLowerCase(),
            ) || resolvedList.find((r) => Number(r.id) === Number(localItem.productId));

      if (!match) {
        continue;
      }

      const unitLabel = String(match.unit || localItem.unitLabel || '').trim();
      hydrated.push({
        ...localItem,
        name: match.name || localItem.name,
        unit: unitLabel,
        unitLabel,
        subtitle: unitLabel ? `Fresh • ${unitLabel}` : localItem.subtitle,
        qty: Number(match.qty || localItem.qty || 1),
        price: Number(match.price || 0),
        oldPrice: Number(match.mrp || match.price || 0),
        gstRate: match.gst_rate !== undefined && match.gst_rate !== null ? Number(match.gst_rate) : null,
        image: match.image || localItem.image || '',
      });
    }

    cartItems.value = hydrated;
    serverQuote.value = data;
    quoteCouponError.value = data.coupon_error || '';

    if (data.coupon) {
      appliedCoupon.value = data.coupon;
    } else if (data.coupon_error && appliedCoupon.value) {
      appliedCoupon.value = null;
    }

    return data;
  } catch {
    return null;
  } finally {
    if (seq === quoteSequence) {
      quoteLoading.value = false;
    }
  }
}

function scheduleQuoteRefresh(overrides = {}, delay = 100) {
  if (overrides && typeof overrides === 'object') {
    if (overrides.state !== undefined) quoteContext.value.state = String(overrides.state || '');
    if (overrides.phone !== undefined) quoteContext.value.phone = String(overrides.phone || '');
    if (overrides.email !== undefined) quoteContext.value.email = String(overrides.email || '');
  }

  if (quoteTimer) clearTimeout(quoteTimer);
  quoteTimer = setTimeout(() => {
    refreshQuote();
  }, delay);
}

watch(cartItemsKey, () => {
  scheduleQuoteRefresh({}, 80);
});

if (typeof window !== 'undefined') {
  if (cartItems.value.length > 0) {
    refreshQuote();
  }

  window.addEventListener('storage', (e) => {
    if (e.key === STORAGE_KEY) {
      cartItems.value = loadInitialCart();
      refreshQuote();
    } else if (e.key === COUPON_STORAGE_KEY) {
      appliedCoupon.value = loadInitialCoupon();
      refreshQuote();
    }
  });
}

export function useCart() {
  const page = usePage();

  const pricingConfig = computed(() => ({
    deliveryChargesEnabled: true,
    shippingFee: 20,
    freeShippingThreshold: 499,
    intraShippingFee: 20,
    intraFreeShippingThreshold: 499,
    interShippingFee: 20,
    interFreeShippingThreshold: 499,
    gstEnabled: true,
    gstIntraEnabled: true,
    gstInterEnabled: true,
    gstDefaultRate: 5,
    gstIgstRate: 5,
    gstCgstRate: 2.5,
    gstSgstRate: 2.5,
    gstPriceInclusive: true,
    sellerState: 'Gujarat',
    ...(page?.props?.pricing || {}),
  }));

  const totalCount = computed(() =>
    cartItems.value.reduce((sum, item) => sum + (item.qty || 1), 0),
  );

  const mrpTotal = computed(() => Number(serverQuote.value?.mrp_total ?? 0));
  const subtotal = computed(() => Number(serverQuote.value?.subtotal ?? 0));
  const discountTotal = computed(() => Number(serverQuote.value?.discount_total ?? 0));
  const couponDiscount = computed(() => Number(serverQuote.value?.coupon_discount ?? 0));
  const netSubtotal = computed(() => Number(serverQuote.value?.net_subtotal ?? 0));

  const emptyTaxSummary = computed(() => ({
    gstEnabled: false,
    gstPriceInclusive: Boolean(pricingConfig.value.gstPriceInclusive),
    gstType: 'none',
    gstRate: 0,
    cgstRate: 0,
    sgstRate: 0,
    igstRate: 0,
    taxableAmount: 0,
    cgstAmount: 0,
    sgstAmount: 0,
    igstAmount: 0,
    gstTotal: 0,
    deliveryFee: 0,
    freeShippingThreshold: Number(pricingConfig.value.freeShippingThreshold ?? 0),
    freeShippingRemaining: 0,
    deliveryZone: 'default',
    grandTotal: 0,
  }));

  const deliveryFee = computed(() => Number(serverQuote.value?.tax_summary?.deliveryFee ?? 0));
  const freeShippingRemaining = computed(() =>
    Number(serverQuote.value?.tax_summary?.freeShippingRemaining ?? 0),
  );

  function calculateTaxSummary() {
    if (cartItems.value.length === 0 || !serverQuote.value?.tax_summary) {
      return emptyTaxSummary.value;
    }

    return serverQuote.value.tax_summary;
  }

  async function applyCoupon(code, phone = '', email = '') {
    const trimmed = String(code || '').trim();
    if (!trimmed) {
      throw new Error('Please enter a coupon code.');
    }

    const { data } = await axios.post('/checkout/coupon/apply', {
      code: trimmed,
      items: cartItems.value.map((item) => ({
        id: item.productId,
        qty: item.qty || 1,
        unit: item.unit || item.unitLabel || '',
      })),
      phone: phone || null,
      email: email || null,
    });

    appliedCoupon.value = data.coupon;
    quoteCouponError.value = '';
    await refreshQuote({ phone, email });
    return data;
  }

  function removeCoupon() {
    appliedCoupon.value = null;
    quoteCouponError.value = '';
    refreshQuote();
  }

  function addItem(product) {
    const productId = resolveProductId(product);
    if (!productId) {
      return false;
    }

    const unit = String(product?.unit || product?.unitLabel || '').trim();
    const unitLabel = String(product?.unitLabel || unit).trim();
    const qtyToAdd = Math.max(1, parseInt(String(product?.qty ?? 1), 10) || 1);
    const key = String(product?.id || `${productId}-${unit || 'pack'}`);

    const existing = cartItems.value.find(
      (i) => i.id === key || (i.productId === productId && (i.unit || '') === unit),
    );
    if (existing) {
      existing.qty = Math.min(99, existing.qty + qtyToAdd);
      return true;
    }

    cartItems.value.push({
      id: key,
      productId,
      name: product.name || '',
      subtitle: product.subtitle || (unitLabel ? `Fresh • ${unitLabel}` : ''),
      unit,
      unitLabel,
      price: 0,
      oldPrice: 0,
      gstRate: null,
      qty: qtyToAdd,
      image: product.image || '',
    });
    return true;
  }

  function findCartItem(productId, unit = '') {
    const pid = Number(productId);
    if (!Number.isInteger(pid) || pid <= 0) return null;
    const normalizedUnit = String(unit || '').trim().toLowerCase();
    return (
      cartItems.value.find(
        (i) => i.productId === pid && String(i.unit || i.unitLabel || '').trim().toLowerCase() === normalizedUnit,
      ) || null
    );
  }

  function getItemQty(productId, unit = '') {
    return findCartItem(productId, unit)?.qty || 0;
  }

  function updateItemQty(productId, unit = '', delta = 1) {
    const item = findCartItem(productId, unit);
    if (!item) return;
    updateQty(item.id, delta);
  }

  function updateQty(id, delta) {
    const item = cartItems.value.find((i) => i.id === id);
    if (!item) return;
    const next = item.qty + delta;
    if (next <= 0) {
      removeItem(id);
    } else {
      item.qty = Math.min(99, next);
    }
  }

  function removeItem(id) {
    cartItems.value = cartItems.value.filter((i) => i.id !== id);
  }

  function clearCart() {
    cartItems.value = [];
    appliedCoupon.value = null;
    serverQuote.value = null;
    quoteCouponError.value = '';
  }

  return {
    cartItems,
    pricingConfig,
    appliedCoupon,
    quoteLoading,
    quoteCouponError,
    totalCount,
    mrpTotal,
    subtotal,
    discountTotal,
    couponDiscount,
    netSubtotal,
    deliveryFee,
    freeShippingRemaining,
    calculateTaxSummary,
    refreshQuote,
    scheduleQuoteRefresh,
    applyCoupon,
    removeCoupon,
    addItem,
    getItemQty,
    updateItemQty,
    updateQty,
    removeItem,
    clearCart,
  };
}

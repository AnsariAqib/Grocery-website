import { ref, computed, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

const STORAGE_KEY = 'farmlokal_cart_v1';
const COUPON_STORAGE_KEY = 'farmlokal_coupon_v1';

const defaultItems = [];

function resolveProductId(item) {
  const pid = Number(item?.productId);
  if (Number.isInteger(pid) && pid > 0) return pid;
  const parsed = parseInt(String(item?.id ?? ''), 10);
  return Number.isInteger(parsed) && parsed > 0 ? parsed : null;
}

function normalizePrice(val) {
  const num = Number(String(val ?? '').replace(/[^0-9.]/g, ''));
  return Number.isFinite(num) && num > 0 ? Math.round(num) : 0;
}

function loadInitialCart() {
  if (typeof window === 'undefined') return defaultItems;
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) return defaultItems;
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) return defaultItems;
    return parsed
      .map((item) => {
        if (!item || String(item.id ?? '').startsWith('cart-')) return null;
        const productId = resolveProductId(item);
        const price = normalizePrice(item.price);
        if (!productId || price <= 0) return null;
        const unit = String(item.unit || item.unitLabel || '').trim();
        const oldPrice = Math.max(price, normalizePrice(item.oldPrice) || price);
        return {
          ...item,
          productId,
          unit,
          unitLabel: String(item.unitLabel || unit).trim(),
          price,
          oldPrice,
          gstRate: item.gstRate !== undefined && item.gstRate !== null ? Number(item.gstRate) : null,
          qty: Math.max(1, parseInt(String(item.qty ?? 1), 10) || 1),
        };
      })
      .filter(Boolean);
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
    return parsed && parsed.code ? parsed : null;
  } catch {
    return null;
  }
}

const cartItems = ref(loadInitialCart());
const appliedCoupon = ref(loadInitialCoupon());

watch(
  cartItems,
  (val) => {
    if (typeof window !== 'undefined') {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(val));
    }
  },
  { deep: true },
);

watch(
  appliedCoupon,
  (val) => {
    if (typeof window !== 'undefined') {
      if (val) {
        window.localStorage.setItem(COUPON_STORAGE_KEY, JSON.stringify(val));
      } else {
        window.localStorage.removeItem(COUPON_STORAGE_KEY);
      }
    }
  },
  { deep: true },
);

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

  const mrpTotal = computed(() =>
    cartItems.value.reduce((sum, item) => sum + Math.max(item.oldPrice || item.price, item.price) * (item.qty || 1), 0),
  );

  const subtotal = computed(() =>
    cartItems.value.reduce((sum, item) => sum + item.price * (item.qty || 1), 0),
  );

  const discountTotal = computed(() => Math.max(0, mrpTotal.value - subtotal.value));

  const couponDiscount = computed(() => {
    const c = appliedCoupon.value;
    if (!c || subtotal.value <= 0) return 0;
    const minAmt = Number(c.min_order_amount) || 0;
    if (subtotal.value < minAmt) return 0;

    let discount = 0;
    if (c.type === 'percent') {
      discount = Math.round((subtotal.value * (Number(c.value) || 0)) / 100);
      const maxCap = Number(c.max_discount) || 0;
      if (maxCap > 0) discount = Math.min(discount, maxCap);
    } else {
      discount = Number(c.value) || 0;
    }

    return Math.max(0, Math.min(subtotal.value, discount));
  });

  const netSubtotal = computed(() => Math.max(0, subtotal.value - couponDiscount.value));

  function getDeliveryInfo(customerState = '') {
    const cfg = pricingConfig.value;
    const net = netSubtotal.value;
    const seller = String(cfg.sellerState || '').trim().toLowerCase();
    const cust = String(customerState || '').trim().toLowerCase();
    const hasCust = cust !== '';
    const isIntra = seller !== '' && hasCust && seller === cust;

    const fee = hasCust
      ? (isIntra ? Number(cfg.intraShippingFee ?? cfg.shippingFee ?? 0) : Number(cfg.interShippingFee ?? cfg.shippingFee ?? 0))
      : Number(cfg.intraShippingFee ?? cfg.shippingFee ?? 0);

    const threshold = hasCust
      ? (isIntra ? Number(cfg.intraFreeShippingThreshold ?? cfg.freeShippingThreshold ?? 0) : Number(cfg.interFreeShippingThreshold ?? cfg.freeShippingThreshold ?? 0))
      : Number(cfg.intraFreeShippingThreshold ?? cfg.freeShippingThreshold ?? 0);

    if (!cfg.deliveryChargesEnabled || net <= 0) {
      return {
        deliveryFee: 0,
        freeShippingThreshold: threshold,
        freeShippingRemaining: 0,
        zone: hasCust ? (isIntra ? 'intra' : 'inter') : 'default',
      };
    }

    if (threshold > 0 && net >= threshold) {
      return {
        deliveryFee: 0,
        freeShippingThreshold: threshold,
        freeShippingRemaining: 0,
        zone: hasCust ? (isIntra ? 'intra' : 'inter') : 'default',
      };
    }

    return {
      deliveryFee: Math.max(0, fee),
      freeShippingThreshold: threshold,
      freeShippingRemaining: threshold > 0 ? threshold - net : 0,
      zone: hasCust ? (isIntra ? 'intra' : 'inter') : 'default',
    };
  }

  const deliveryFee = computed(() => getDeliveryInfo('').deliveryFee);

  const freeShippingRemaining = computed(() => getDeliveryInfo('').freeShippingRemaining);

  function calculateTaxSummary(customerState = '') {
    const cfg = pricingConfig.value;
    const net = netSubtotal.value;
    const delivery = getDeliveryInfo(customerState);
    const fee = delivery.deliveryFee;

    const seller = String(cfg.sellerState || '').trim().toLowerCase();
    const cust = String(customerState || '').trim().toLowerCase();
    const isIntra = seller !== '' && cust !== '' && seller === cust;
    const taxApplicable = Boolean(cfg.gstEnabled)
      && net > 0
      && (!cust || (isIntra ? Boolean(cfg.gstIntraEnabled) : Boolean(cfg.gstInterEnabled)));

    if (!taxApplicable) {
      return {
        gstEnabled: false,
        gstType: 'none',
        gstRate: 0,
        taxableAmount: net,
        cgstAmount: 0,
        sgstAmount: 0,
        igstAmount: 0,
        gstTotal: 0,
        deliveryFee: fee,
        freeShippingThreshold: delivery.freeShippingThreshold,
        freeShippingRemaining: delivery.freeShippingRemaining,
        deliveryZone: delivery.zone,
        grandTotal: net + fee,
      };
    }

    let taxableSum = 0;
    let gstSum = 0;
    let cgstSum = 0;
    let sgstSum = 0;
    let weightedRate = 0;
    const sub = subtotal.value;

    const cfgCgst = Number(cfg.gstCgstRate ?? (Number(cfg.gstDefaultRate || 0) / 2));
    const cfgSgst = Number(cfg.gstSgstRate ?? (Number(cfg.gstDefaultRate || 0) / 2));
    const cfgIgst = Number(cfg.gstIgstRate ?? (cfg.gstDefaultRate || 0));
    const cfgIntraTotal = Math.max(0, Math.min(28, cfgCgst + cfgSgst));

    for (const item of cartItems.value) {
      const lineSub = item.price * (item.qty || 1);
      if (lineSub <= 0) continue;
      const lineShare = sub > 0 ? lineSub / sub : 0;
      const lineNet = Math.max(0, lineSub - couponDiscount.value * lineShare);

      let rate = 0;
      let cgstShare = 0.5;
      if (item.gstRate !== null && item.gstRate !== undefined) {
        rate = Math.max(0, Math.min(28, Number(item.gstRate)));
      } else if (isIntra) {
        rate = cfgIntraTotal;
        cgstShare = rate > 0 ? cfgCgst / rate : 0.5;
      } else {
        rate = Math.max(0, Math.min(28, cfgIgst));
      }

      weightedRate += rate * lineNet;
      if (rate <= 0) {
        taxableSum += lineNet;
        continue;
      }

      let lineTaxable = 0;
      let lineGst = 0;
      if (cfg.gstPriceInclusive) {
        lineTaxable = lineNet / (1 + rate / 100);
        lineGst = lineNet - lineTaxable;
      } else {
        lineTaxable = lineNet;
        lineGst = lineNet * (rate / 100);
      }

      taxableSum += lineTaxable;
      gstSum += lineGst;
      if (isIntra) {
        const lineCgst = lineGst * cgstShare;
        cgstSum += lineCgst;
        sgstSum += lineGst - lineCgst;
      }
    }

    const taxableAmount = Number(taxableSum.toFixed(2));
    const gstTotal = Number(gstSum.toFixed(2));
    const gstRate = net > 0
      ? Number((weightedRate / net).toFixed(2))
      : (isIntra ? cfgIntraTotal : cfgIgst);

    let gstType = 'none';
    let cgstAmount = 0;
    let sgstAmount = 0;
    let igstAmount = 0;

    if (gstTotal > 0) {
      if (!cust) {
        gstType = 'pending';
      } else if (isIntra) {
        gstType = 'intra';
        cgstAmount = Number(cgstSum.toFixed(2));
        sgstAmount = Number((gstTotal - cgstAmount).toFixed(2));
      } else {
        gstType = 'inter';
        igstAmount = gstTotal;
      }
    }

    const cgstRate = taxableAmount > 0 && isIntra
      ? Number(((cgstAmount / taxableAmount) * 100).toFixed(2))
      : Number((gstRate / 2).toFixed(2));
    const sgstRate = taxableAmount > 0 && isIntra
      ? Number(((sgstAmount / taxableAmount) * 100).toFixed(2))
      : Number((gstRate - cgstRate).toFixed(2));
    const igstRate = gstRate;

    const grandTotal = cfg.gstPriceInclusive
      ? net + fee
      : Math.round(net + gstTotal + fee);

    return {
      gstEnabled: true,
      gstPriceInclusive: Boolean(cfg.gstPriceInclusive),
      gstType,
      gstRate,
      cgstRate,
      sgstRate,
      igstRate,
      taxableAmount,
      cgstAmount,
      sgstAmount,
      igstAmount,
      gstTotal,
      deliveryFee: fee,
      freeShippingThreshold: delivery.freeShippingThreshold,
      freeShippingRemaining: delivery.freeShippingRemaining,
      deliveryZone: delivery.zone,
      grandTotal,
    };
  }

  async function applyCoupon(code, phone = '') {
    const trimmed = String(code || '').trim();
    if (!trimmed) {
      throw new Error('Please enter a coupon code.');
    }
    const { data } = await axios.post('/checkout/coupon/apply', {
      code: trimmed,
      subtotal: subtotal.value,
      phone: phone || null,
    });
    appliedCoupon.value = data.coupon;
    return data;
  }

  function removeCoupon() {
    appliedCoupon.value = null;
  }

  function addItem(product) {
    const productId = resolveProductId(product);
    const price = normalizePrice(product?.price);
    if (!productId || price <= 0) {
      return false;
    }

    const unit = String(product?.unit || product?.unitLabel || '').trim();
    const unitLabel = String(product?.unitLabel || unit).trim();
    const oldPrice = Math.max(price, normalizePrice(product?.oldPrice) || price);
    const qtyToAdd = Math.max(1, parseInt(String(product?.qty ?? 1), 10) || 1);
    const key = String(product?.id || `${productId}-${unit || 'pack'}`);
    const gstRate = product?.gstRate !== undefined && product?.gstRate !== null ? Number(product.gstRate) : null;

    const existing = cartItems.value.find(
      (i) => i.id === key || (i.productId === productId && (i.unit || '') === unit),
    );
    if (existing) {
      existing.qty += qtyToAdd;
      existing.price = price;
      existing.oldPrice = oldPrice;
      existing.gstRate = gstRate;
      return true;
    }

    cartItems.value.push({
      id: key,
      productId,
      name: product.name,
      subtitle: product.subtitle || (unitLabel ? `Fresh • ${unitLabel}` : ''),
      unit,
      unitLabel,
      price,
      oldPrice,
      gstRate,
      off: product.off || '',
      qty: qtyToAdd,
      image: product.image || '',
    });
    return true;
  }

  function findCartItem(productId, unit = '') {
    const pid = Number(productId);
    if (!Number.isInteger(pid) || pid <= 0) return null;
    const normalizedUnit = String(unit || '').trim().toLowerCase();
    return cartItems.value.find(
      (i) => i.productId === pid && String(i.unit || i.unitLabel || '').trim().toLowerCase() === normalizedUnit,
    ) || null;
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
      item.qty = next;
    }
  }

  function removeItem(id) {
    cartItems.value = cartItems.value.filter((i) => i.id !== id);
  }

  function clearCart() {
    cartItems.value = [];
    appliedCoupon.value = null;
  }

  return {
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
    addItem,
    getItemQty,
    updateItemQty,
    updateQty,
    removeItem,
    clearCart,
  };
}

export const PASS_TYPES = {
  single: {
    label: "Single",
    price: 400,
    capacity: 200,
  },
  couple: {
    label: "Couple",
    price: 700,
    capacity: 100,
  },
  kids: {
    label: "Kids (<12)",
    price: 150,
    capacity: 8,
  },
};

export const PRICING_RULES = {
  maxPerSale: 6,
  discountMinQty: 5,
  discountRate: 0.10, // 10% off on 5 or more passes
  parkingFee: 100,    // Rs. 100 per sale, added after discount
  cancelFeePerPass: 50, // Rs. 50 kept per pass on cancellation
  startingSaleId: 101,
};

export function calculateBill(type, qty, parking = false) {
  const pass = PASS_TYPES[type];
  if (!pass) {
    throw new Error(`Unknown pass type: ${type}`);
  }

  const quantity = Number(qty);
  const unitPrice = pass.price;
  const subtotal = unitPrice * quantity;
  const discount =
    quantity >= PRICING_RULES.discountMinQty
      ? Math.round(subtotal * PRICING_RULES.discountRate)
      : 0;
  const afterDiscount = subtotal - discount;
  const parkingCharge = parking ? PRICING_RULES.parkingFee : 0;
  const total = afterDiscount + parkingCharge;

  return {
    unitPrice,
    subtotal,
    discount,
    parkingCharge,
    total,
  };
}

export function calculateCancellation(qty, totalPaid) {
  const keptFee = Math.min(qty * PRICING_RULES.cancelFeePerPass, totalPaid);
  const refundAmount = totalPaid - keptFee;

  return {
    keptFee,
    refundAmount,
  };
}

export function formatRs(amount) {
  return `Rs. ${Number(amount).toLocaleString("en-IN")}`;
}

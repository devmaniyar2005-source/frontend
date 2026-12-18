export const PASS_CATEGORIES = {
  single: {
    key: "single",
    label: "Single",
    price: 400,
    places: 200,
  },
  couple: {
    key: "couple",
    label: "Couple",
    price: 700,
    places: 100,
  },
  kids: {
    key: "kids",
    label: "Kids",
    price: 150,
    places: 8,
  },
};

export const PRICING_CONFIG = {
  maxPassesPerSale: 6,
  discountMinPasses: 5,
  discountRate: 0.10,
  parkingCharge: 100,
  cancelFeePerPass: 50,
  startingId: 101,
};

export function calculatePrice(category, passes, parking = false) {
  const info = PASS_CATEGORIES[category];
  if (!info) {
    throw new Error("Please choose a valid category.");
  }

  const base = passes * info.price;
  const hasDiscount = passes >= PRICING_CONFIG.discountMinPasses;
  const discount = hasDiscount ? base * PRICING_CONFIG.discountRate : 0;
  const afterDiscount = base - discount;
  const parkingFee = parking ? PRICING_CONFIG.parkingCharge : 0;
  const payable = afterDiscount + parkingFee;

  const parts = [`${passes} × ${info.price} = ${base.toFixed(2)}`];
  if (hasDiscount) {
    parts.push(`less 10% (5+ passes) = ${afterDiscount.toFixed(2)}`);
  }
  if (parking) {
    parts.push(`+ parking ${parkingFee.toFixed(2)}`);
  }
  const working = `${parts.join(", ")} = Rs. ${payable.toFixed(2)}`;

  return {
    unitPrice: info.price,
    base,
    discount,
    parkingFee,
    payable,
    working,
  };
}

export function calculateCancelFee(passes, payable) {
  const fee = passes * PRICING_CONFIG.cancelFeePerPass;
  const refund = payable - fee;
  return { fee, refund };
}

export function formatRs(amount) {
  return `Rs. ${Number(amount).toFixed(2)}`;
}

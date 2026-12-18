import {
  PASS_TYPES,
  PRICING_RULES,
  calculateBill,
  calculateCancellation,
} from "./pricing.js";

export class PassDesk {
  constructor(savedState = null) {
    this.sales = [];
    this.nextId = PRICING_RULES.startingSaleId;

    if (savedState && Array.isArray(savedState.sales)) {
      this.sales = savedState.sales;
      this.nextId =
        typeof savedState.nextId === "number" &&
        savedState.nextId >= PRICING_RULES.startingSaleId
          ? savedState.nextId
          : this.computeNextId();
    }
  }

  computeNextId() {
    if (this.sales.length === 0) {
      return PRICING_RULES.startingSaleId;
    }
    const maxId = Math.max(...this.sales.map((sale) => sale.id));
    return Math.max(maxId + 1, PRICING_RULES.startingSaleId);
  }

  getSoldCount(type) {
    return this.sales
      .filter((sale) => sale.status === "active" && sale.type === type)
      .reduce((sum, sale) => sum + sale.qty, 0);
  }

  getRemaining(type) {
    const pass = PASS_TYPES[type];
    if (!pass) return 0;
    return pass.capacity - this.getSoldCount(type);
  }

  sellPass({ buyerName, phone, type, qty, parking }) {
    const cleanName = String(buyerName || "").trim();
    const cleanPhone = String(phone || "").trim();
    const quantity = Number(qty);

    if (!cleanName) {
      return { ok: false, error: "Please enter the visitor's name." };
    }

    if (!/^\d{10}$/.test(cleanPhone)) {
      return {
        ok: false,
        error: "Please enter a valid 10-digit mobile number.",
      };
    }

    if (!PASS_TYPES[type]) {
      return { ok: false, error: "Please select a valid pass type." };
    }

    if (!Number.isInteger(quantity) || quantity < 1) {
      return { ok: false, error: "Quantity must be at least 1 pass." };
    }

    if (quantity > PRICING_RULES.maxPerSale) {
      return {
        ok: false,
        error: `At most ${PRICING_RULES.maxPerSale} passes are allowed in one sale.`,
      };
    }

    const remaining = this.getRemaining(type);
    if (quantity > remaining) {
      return {
        ok: false,
        error: `Only ${remaining} ${PASS_TYPES[type].label} pass(es) left tonight.`,
      };
    }

    const bill = calculateBill(type, quantity, Boolean(parking));
    const sale = {
      id: this.nextId++,
      buyerName: cleanName,
      phone: cleanPhone,
      type,
      qty: quantity,
      parking: Boolean(parking),
      ...bill,
      status: "active",
      keptFee: 0,
      refundAmount: 0,
      createdAt: new Date().toLocaleTimeString("en-IN", {
        hour: "2-digit",
        minute: "2-digit",
      }),
    };

    this.sales.unshift(sale);
    return { ok: true, sale };
  }

  cancelPass(saleId) {
    const id = Number(saleId);
    const sale = this.sales.find((item) => item.id === id);

    if (!sale) {
      return { ok: false, error: `Sale #${id} was not found.` };
    }

    if (sale.status === "cancelled") {
      return { ok: false, error: `Sale #${id} is already cancelled.` };
    }

    const { keptFee, refundAmount } = calculateCancellation(
      sale.qty,
      sale.total
    );

    sale.status = "cancelled";
    sale.keptFee = keptFee;
    sale.refundAmount = refundAmount;

    return { ok: true, sale };
  }

  getSummary() {
    const byType = {};
    for (const [key, config] of Object.entries(PASS_TYPES)) {
      const sold = this.getSoldCount(key);
      byType[key] = {
        label: config.label,
        price: config.price,
        capacity: config.capacity,
        sold,
        remaining: config.capacity - sold,
      };
    }

    let activeSales = 0;
    let cancelledSales = 0;
    let activePasses = 0;
    let activeRevenue = 0;
    let cancellationKept = 0;
    let totalRefunded = 0;
    let totalDiscount = 0;

    for (const sale of this.sales) {
      if (sale.status === "active") {
        activeSales += 1;
        activePasses += sale.qty;
        activeRevenue += sale.total;
        totalDiscount += sale.discount;
      } else {
        cancelledSales += 1;
        cancellationKept += sale.keptFee;
        totalRefunded += sale.refundAmount;
      }
    }

    return {
      byType,
      activeSales,
      cancelledSales,
      activePasses,
      activeRevenue,
      cancellationKept,
      totalRefunded,
      totalDiscount,
      netCollection: activeRevenue + cancellationKept,
    };
  }

  reset() {
    this.sales = [];
    this.nextId = PRICING_RULES.startingSaleId;
  }

  toJSON() {
    return {
      nextId: this.nextId,
      sales: this.sales,
    };
  }
}

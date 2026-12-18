import {
  PASS_CATEGORIES,
  PRICING_CONFIG,
  calculatePrice,
  calculateCancelFee,
} from "./pricing.js";

export class PassDesk {
  constructor(initialSales = []) {
    this.sales = Array.isArray(initialSales) ? initialSales : [];
    this.nextId = this.computeNextId();
  }

  computeNextId() {
    if (this.sales.length === 0) {
      return PRICING_CONFIG.startingId;
    }
    const maxId = Math.max(...this.sales.map((sale) => sale.id));
    return Math.max(maxId + 1, PRICING_CONFIG.startingId);
  }

  getSoldCount(category) {
    return this.sales
      .filter((sale) => sale.status === "Active" && sale.category === category)
      .reduce((sum, sale) => sum + sale.passes, 0);
  }

  getLeftCount(category) {
    const info = PASS_CATEGORIES[category];
    if (!info) return 0;
    return info.places - this.getSoldCount(category);
  }

  getCategoriesStatus() {
    return Object.values(PASS_CATEGORIES).map((cat) => {
      const sold = this.getSoldCount(cat.key);
      const left = cat.places - sold;
      return {
        ...cat,
        sold,
        left,
      };
    });
  }

  sell({ name, phone, category, passes, parking }) {
    if (passes > PRICING_CONFIG.maxPassesPerSale) {
      throw new Error(
        `At most ${PRICING_CONFIG.maxPassesPerSale} passes in one sale.`
      );
    }

    const left = this.getLeftCount(category);
    const label = PASS_CATEGORIES[category].label;
    if (passes > left) {
      throw new Error(`Only ${left} places left in ${label}.`);
    }

    const priceDetails = calculatePrice(category, passes, Boolean(parking));

    const sale = {
      id: this.nextId,
      name,
      phone,
      category,
      categoryLabel: label,
      passes,
      parking: Boolean(parking),
      base: priceDetails.base,
      discount: priceDetails.discount,
      parkingFee: priceDetails.parkingFee,
      payable: priceDetails.payable,
      working: priceDetails.working,
      status: "Active",
      cancelFee: 0,
      refund: 0,
    };

    this.nextId += 1;
    this.sales.push(sale);
    return sale;
  }

  cancel(saleId) {
    const id = Number(saleId);
    const sale = this.sales.find((item) => item.id === id);

    if (!sale) {
      throw new Error(`Sale ${id} not found.`);
    }
    if (sale.status === "Cancelled") {
      throw new Error(`Sale ${id} is already cancelled.`);
    }

    const { fee, refund } = calculateCancelFee(sale.passes, sale.payable);
    sale.status = "Cancelled";
    sale.cancelFee = fee;
    sale.refund = refund;
    return sale;
  }

  search(query) {
    const clean = String(query || "").trim().toLowerCase();
    if (!clean) {
      return [...this.sales];
    }

    return this.sales.filter(
      (sale) =>
        sale.name.toLowerCase().includes(clean) ||
        sale.phone.includes(clean)
    );
  }

  report() {
    const categories = Object.values(PASS_CATEGORIES).map((cat) => {
      const activeForCat = this.sales.filter(
        (sale) => sale.status === "Active" && sale.category === cat.key
      );

      const sold = activeForCat.reduce((sum, sale) => sum + sale.passes, 0);
      const collection = activeForCat.reduce(
        (sum, sale) => sum + sale.payable,
        0
      );
      const percentFilled = (sold / cat.places) * 100;

      return {
        key: cat.key,
        label: cat.label,
        sold,
        places: cat.places,
        percentFilled,
        collection,
      };
    });

    const totalCollection = this.sales
      .filter((sale) => sale.status === "Active")
      .reduce((sum, sale) => sum + sale.payable, 0);

    const feesKept = this.sales
      .filter((sale) => sale.status === "Cancelled")
      .reduce((sum, sale) => sum + sale.cancelFee, 0);

    return {
      categories,
      totalCollection,
      feesKept,
    };
  }

  reset() {
    this.sales = [];
    this.nextId = PRICING_CONFIG.startingId;
  }
}

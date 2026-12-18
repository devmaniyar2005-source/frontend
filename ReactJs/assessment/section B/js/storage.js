const STORAGE_KEY = "rangtaliSales";

function isValidSaleRecord(item) {
  return (
    item !== null &&
    typeof item === "object" &&
    typeof item.id === "number" &&
    typeof item.name === "string" &&
    typeof item.phone === "string" &&
    typeof item.category === "string" &&
    typeof item.passes === "number" &&
    typeof item.payable === "number" &&
    (item.status === "Active" || item.status === "Cancelled")
  );
}

export function saveSales(sales) {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(sales));
}

export function loadSales() {
  const raw = localStorage.getItem(STORAGE_KEY);
  if (raw === null) {
    return { sales: [], damaged: false };
  }

  try {
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed) || !parsed.every(isValidSaleRecord)) {
      return { sales: [], damaged: true };
    }
    return { sales: parsed, damaged: false };
  } catch {
    return { sales: [], damaged: true };
  }
}

export function clearSales() {
  localStorage.removeItem(STORAGE_KEY);
}

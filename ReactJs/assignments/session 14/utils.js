export function formatRupees(amount) {
  return "₹" + Number(amount);
}

export function sumAmounts(amounts) {
  let total = 0;
  for (let i = 0; i < amounts.length; i++) {
    total += Number(amounts[i]);
  }
  return total;
}

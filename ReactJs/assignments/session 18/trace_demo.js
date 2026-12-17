const rates = {
  1: { price: 400 },
  2: { price: 550 },
  3: { price: 700 }
};

function getRate(zone) {
  // For Task 4 stack trace test, temporarily remove this `if` check
  // so `rates[zone].price` throws a TypeError for zone 5:
  if (!rates[zone]) {
    return 0;
  }
  return rates[zone].price;
}

function applyDiscount(zone, isStudent) {
  const basePrice = getRate(zone);
  return isStudent ? basePrice * 0.75 : basePrice;
}

function calculate(zone, isStudent) {
  const total = applyDiscount(zone, isStudent);
  console.log(`trace_demo calculate(zone=${zone}, student=${isStudent}) -> ₹${total.toFixed(2)}`);
  return total;
}

// Call with zone 5 (returns ₹0.00 after fix; throws TypeError before fix)
calculate(5, true);

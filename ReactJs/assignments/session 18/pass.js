const zoneRates = [
  { zone: 1, monthlyRate: 400 },
  { zone: 2, monthlyRate: 550 },
  { zone: 3, monthlyRate: 700 }
];

// Task 1: Log all three zone rates as a table on page load
console.table(zoneRates);

const passForm = document.getElementById("passForm");
const zoneInput = document.getElementById("zoneInput");
const daysInput = document.getElementById("daysInput");
const studentCheckbox = document.getElementById("studentCheckbox");
const resultEl = document.getElementById("result");

const rateMap = {
  1: 400,
  2: 550,
  3: 700
};

passForm.addEventListener("submit", function (event) {
  event.preventDefault();

  const zone = Number(zoneInput.value);
  const travelDays = Number(daysInput.value);
  const isStudent = studentCheckbox.checked;

  // Task 1: Console checkpoint for inputs
  console.log("Inputs:", { zone, travelDays, isStudent });

  // Task 2: Warn when travel days are fewer than 10
  if (travelDays < 10) {
    console.warn("Daily tickets may be cheaper");
  }

  // Task 2: Error when zone is not 1, 2, or 3
  if (![1, 2, 3].includes(zone)) {
    console.error("Invalid zone entered:", zone);
    resultEl.textContent = "Invalid zone";
    resultEl.className = "error";
    return;
  }

  const rate = rateMap[zone];

  // Bug: Temporarily changing this line to `const discount = rate * 25` gave 13750 for Zone 2 (rate 550) instead of 137.5.
  const discount = isStudent ? rate * 0.25 : 0;
  const finalPrice = rate - discount;

  const formattedPrice = "₹" + finalPrice.toFixed(2);

  // Task 1: Console checkpoint for result
  console.log("Calculation result:", { rate, discount, finalPrice: formattedPrice });

  resultEl.textContent = "Monthly Pass Price: " + formattedPrice;
  resultEl.className = "success";
});

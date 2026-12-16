const outputEl = document.getElementById("output");

// Helpers to display results on the main screen
function createCard(title) {
    const card = document.createElement("div");
    card.className = "card";
    card.innerHTML = `<h2>${title}</h2>`;
    outputEl.appendChild(card);
    return card;
}

function addLine(card, text, isReceipt) {
    const row = document.createElement("div");
    row.className = isReceipt ? "line receipt" : "line";
    row.textContent = text;
    card.appendChild(row);
}

// ==========================================
// TASK 1: Function Declaration (no default parameters)
// ==========================================
function calcNetFee(months, monthlyFee, discountPercent) {
    const grossFee = months * monthlyFee;
    const discountAmount = grossFee * (discountPercent / 100);
    return grossFee - discountAmount;
}

const netTest1 = calcNetFee(6, 1800, 10);
const netTest2 = calcNetFee(3, 2200, 0);

console.log("calcNetFee(6, 1800, 10):", netTest1);
console.log("calcNetFee(3, 2200, 0):", netTest2);

const card1 = createCard("Task 1: calcNetFee (Function Declaration)");
addLine(card1, `calcNetFee(6, 1800, 10) → ${netTest1}`, false);
addLine(card1, `calcNetFee(3, 2200, 0) → ${netTest2}`, false);

// ==========================================
// TASK 2: Function Expression (₹50/day first 5 days, ₹100/day after)
// ==========================================
const lateFee = function (days) {
    if (days <= 5) {
        return days * 50;
    }
    return 5 * 50 + (days - 5) * 100;
};

const lateTest1 = lateFee(3);
const lateTest2 = lateFee(5);
const lateTest3 = lateFee(8);

console.log("lateFee(3):", lateTest1);
console.log("lateFee(5):", lateTest2);
console.log("lateFee(8):", lateTest3);

const card2 = createCard("Task 2: lateFee (Function Expression)");
addLine(card2, `lateFee(3) → ${lateTest1}`, false);
addLine(card2, `lateFee(5) → ${lateTest2}`, false);
addLine(card2, `lateFee(8) → ${lateTest3}`, false);

// ==========================================
// TASK 3: Arrow Function (₹ symbol + Indian digit grouping)
// ==========================================
const formatRupees = amount => `₹${amount.toLocaleString("en-IN")}`;

const fmtTest1 = formatRupees(950);
const fmtTest2 = formatRupees(9720);
const fmtTest3 = formatRupees(125000);

console.log("formatRupees(950):", fmtTest1);
console.log("formatRupees(9720):", fmtTest2);
console.log("formatRupees(125000):", fmtTest3);

const card3 = createCard("Task 3: formatRupees (Arrow Function)");
addLine(card3, `formatRupees(950) → ${fmtTest1}`, false);
addLine(card3, `formatRupees(9720) → ${fmtTest2}`, false);
addLine(card3, `formatRupees(125000) → ${fmtTest3}`, false);

// ==========================================
// TASK 4: buildReceipt (reuses the 3 functions above without repeating formulas)
// ==========================================
function buildReceipt(name, months, monthlyFee, discountPercent, lateDays) {
    const netFee = calcNetFee(months, monthlyFee, discountPercent);
    const penalty = lateFee(lateDays);
    const total = netFee + penalty;

    return `${name} | Fee ${formatRupees(netFee)} | Late ${formatRupees(penalty)} | Total ${formatRupees(total)}`;
}

const receipt1 = buildReceipt("dev", 6, 1800, 10, 3);
const receipt2 = buildReceipt("param", 3, 2200, 0, 0);
const receipt3 = buildReceipt("Kabir", 6, 2000, 5, 8);

console.log(receipt1);
console.log(receipt2);
console.log(receipt3);

const card4 = createCard("Task 4: Student Receipts (buildReceipt)");
addLine(card4, receipt1, true);
addLine(card4, receipt2, true);
addLine(card4, receipt3, true);

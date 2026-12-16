const outputEl = document.getElementById("output");

// Helper to create a section card on the main screen
function createCard(title) {
    const card = document.createElement("div");
    card.className = "card";
    card.innerHTML = `<h2>${title}</h2>`;
    outputEl.appendChild(card);
    return card;
}

function addLine(card, label, value) {
    const row = document.createElement("div");
    row.className = "line";
    row.innerHTML = `<span class="label">${label}:</span> ${value}`;
    card.appendChild(row);
}

// ==========================================
// TASK 1: Arithmetic (months = 6, ₹1800/month, 10% sibling discount, ₹50 x 4 lateDays)
// ==========================================
let monthlyFee = 1800;
let months = 6;
let lateDays = 4;

let grossFee = monthlyFee * months;        // 10800
let siblingDiscount = grossFee * 0.10;     // 1080
let lateFee = lateDays * 50;               // 200
let netPayable = grossFee - siblingDiscount + lateFee; // 9920

console.log("Net Payable:", netPayable);

const card1 = createCard("Task 1: Fee Arithmetic");
addLine(card1, "Gross Fee (6 months × ₹1800)", `₹${grossFee}`);
addLine(card1, "Sibling Discount (10%)", `-₹${siblingDiscount}`);
addLine(card1, "Late Fee (4 days × ₹50)", `+₹${lateFee}`);
addLine(card1, "Net Payable", `₹${netPayable}`);

// ==========================================
// TASK 2: Logical & Comparison Operators (reassign same variables, no arrays or loops)
// ==========================================
const card2 = createCard("Task 2: Test Eligibility");

// Student 1: 80%, paid, no permission
let attendancePercent = 80;
let feePaid = true;
let hasPermission = false;
let canWriteTest = (attendancePercent >= 75 && feePaid === true) || hasPermission;
console.log("Student 1 (80%, paid, no permission) - canWriteTest:", canWriteTest);
addLine(card2, "Student 1 (80%, paid, no permission)", canWriteTest);

// Student 2: 70%, unpaid, permission
attendancePercent = 70;
feePaid = false;
hasPermission = true;
canWriteTest = (attendancePercent >= 75 && feePaid === true) || hasPermission;
console.log("Student 2 (70%, unpaid, permission) - canWriteTest:", canWriteTest);
addLine(card2, "Student 2 (70%, unpaid, permission)", canWriteTest);

// Student 3: 60%, paid, no permission
attendancePercent = 60;
feePaid = true;
hasPermission = false;
canWriteTest = (attendancePercent >= 75 && feePaid === true) || hasPermission;
console.log("Student 3 (60%, paid, no permission) - canWriteTest:", canWriteTest);
addLine(card2, "Student 3 (60%, paid, no permission)", canWriteTest);

// ==========================================
// TASK 3: Fee Band Label (if / else if / else, no switch) + Ternary ('Paid' or 'Due')
// ==========================================
const card3 = createCard("Task 3: Fee Bands & Payment Status");

function checkFeeBand(fee, isPaid) {
    let band;
    if (fee < 1500) {
        band = "Basic";
    } else if (fee <= 2500) {
        band = "Standard";
    } else {
        band = "Premium";
    }

    let status = isPaid ? "Paid" : "Due";
    console.log(`Fee ₹${fee}: ${band} | ${status}`);
    addLine(card3, `Fee ₹${fee}`, `${band} — ${status}`);
}

checkFeeBand(1200, true);
checkFeeBand(1800, false);
checkFeeBand(2500, true);
checkFeeBand(3000, false);

// ==========================================
// TASK 4: Truthy / Falsy Check (8 separate console.log lines, no loops)
// ==========================================
const card4 = createCard("Task 4: Truthy / Falsy Check (5 falsy, 3 truthy)");

console.log('0 ->', 0 ? "truthy" : "falsy");
console.log('"" ->', "" ? "truthy" : "falsy");
console.log('"0" ->', "0" ? "truthy" : "falsy");
console.log('null ->', null ? "truthy" : "falsy");
console.log('undefined ->', undefined ? "truthy" : "falsy");
console.log('NaN ->', NaN ? "truthy" : "falsy");
console.log('[] ->', [] ? "truthy" : "falsy");
console.log('"Aarav" ->', "Aarav" ? "truthy" : "falsy");

addLine(card4, "0", 0 ? "truthy" : "falsy");
addLine(card4, '""', "" ? "truthy" : "falsy");
addLine(card4, '"0"', "0" ? "truthy" : "falsy");
addLine(card4, "null", null ? "truthy" : "falsy");
addLine(card4, "undefined", undefined ? "truthy" : "falsy");
addLine(card4, "NaN", NaN ? "truthy" : "falsy");
addLine(card4, "[]", [] ? "truthy" : "falsy");
addLine(card4, '"Aarav"', "Aarav" ? "truthy" : "falsy");

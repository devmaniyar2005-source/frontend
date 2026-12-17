const outputEl = document.getElementById("output");

// Helpers to display results on the main screen
function createCard(title) {
    const card = document.createElement("div");
    card.className = "card";
    card.innerHTML = `<h2>${title}</h2>`;
    outputEl.appendChild(card);
    return card;
}

function addLine(card, text, isHighlight = false) {
    const row = document.createElement("div");
    row.className = isHighlight ? "line highlight" : "line";
    row.textContent = text;
    card.appendChild(row);
}

// ==========================================
// TASK 1: for loop with index + total (must be 16000)
// ==========================================
const fees = [1800, 2200, 1500, 2500, 1800, 3000, 1200, 2000];
let total = 0;

const card1 = createCard("Task 1: Monthly Fees (for loop)");

for (let i = 0; i < fees.length; i++) {
    const line = `Student ${i + 1}: ₹${fees[i]}`;
    console.log(line);
    addLine(card1, line);
    total += fees[i];
}

console.log(`Total: ${total}`);
addLine(card1, `Total: ₹${total}`, true);

// ==========================================
// TASK 2: while loop subtracting ₹3000 instalments from ₹16000
// ==========================================
const card2 = createCard("Task 2: Instalment Deduction (while loop)");

let due = 16000;
let instalmentNo = 1;

while (due > 0) {
    due = Math.max(due - 3000, 0);
    console.log(due);
    addLine(card2, `Instalment ${instalmentNo} — Remaining Due: ₹${due}`);
    instalmentNo++;
}

// ==========================================
// TASK 3: do...while payment retries (stops on success or after 5 attempts)
// ==========================================
const card3 = createCard("Task 3: Payment Retries (do...while loop)");

let attempt = 1;
let successAttempt = 3; // Change to 7 to verify it stops after 5 failed lines
let paid = false;

do {
    if (attempt === successAttempt) {
        paid = true;
        const msg = `Attempt ${attempt}: paid`;
        console.log(msg);
        addLine(card3, msg, true);
    } else {
        const msg = `Attempt ${attempt}: failed`;
        console.log(msg);
        addLine(card3, msg);
    }
    attempt++;
} while (!paid && attempt <= 5);

// ==========================================
// TASK 4: for...of (with continue) & forEach (with return), skipping fees < ₹1500
// ==========================================
const card4a = createCard("Task 4A: Fees ≥ ₹1500 (for...of)");

for (const fee of fees) {
    if (fee < 1500) {
        continue;
    }
    console.log(`for...of: ₹${fee}`);
    addLine(card4a, `₹${fee}`);
}

const card4b = createCard("Task 4B: Fees ≥ ₹1500 (forEach)");

fees.forEach((fee) => {
    if (fee < 1500) {
        return;
    }
    console.log(`forEach: ₹${fee}`);
    addLine(card4b, `₹${fee}`);
});

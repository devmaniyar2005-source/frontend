const outputEl = document.getElementById("output");

// Helper to create a titled section card on the main screen
function addSection(title, lines) {
    const card = document.createElement("div");
    card.className = "card";

    const heading = document.createElement("h2");
    heading.textContent = title;
    card.appendChild(heading);

    lines.forEach(([label, value]) => {
        const row = document.createElement("div");
        row.className = "line";
        row.innerHTML = `<span class="label">${label}:</span> ${value}`;
        card.appendChild(row);
    });

    outputEl.appendChild(card);
}

// Task 1: Store institute name in const and remaining four details in let (no var)
const instituteName = "Bright Future Academy";
let studentName = "Dev";
let monthlyFee = 1800;
let batchName = "Morning Batch";
let isPaid = true;

addSection("Task 1: Student & Institute Details", [
    ["Institute Name", instituteName],
    ["Student Name", studentName],
    ["Monthly Fee", monthlyFee],
    ["Batch Name", batchName],
    ["Paid", isPaid]
]);

// Task 2: Scope test (var vs let) & reassignment
{
    var batchCode = "M9";
    let seatNo = 12;
}

monthlyFee = 2000;

addSection("Task 2: Scope Test & Reassignment", [
    ["Batch Code (after block)", batchCode],
    ["typeof seatNo (after block)", typeof seatNo],
    ["Updated Monthly Fee", monthlyFee]
]);

// Task 3: Primitive copy vs Reference copy
let feeB = monthlyFee;
feeB = 2500;

const student1 = { name: "Aarav", fee: 1800 };
const student2 = student1;
student2.fee = 2200;

addSection("Task 3: Primitive Copy vs Reference Copy", [
    ["primitive copy", `monthlyFee = ${monthlyFee}, feeB = ${feeB}`],
    ["reference copy", `student1.fee = ${student1.fee}, student2.fee = ${student2.fee}`]
]);

// Task 4: Dynamic typing (declare feeStatus once with let, only reassign afterwards)
let feeStatus = 1800;
const type1 = typeof feeStatus;

feeStatus = "1800";
const type2 = typeof feeStatus;

feeStatus = false;
const type3 = typeof feeStatus;

addSection("Task 4: Dynamic Typing (feeStatus)", [
    ["typeof feeStatus (1800)", type1],
    ['typeof feeStatus ("1800")', type2],
    ["typeof feeStatus (false)", type3]
]);

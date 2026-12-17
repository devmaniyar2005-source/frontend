import { formatRupees, sumAmounts } from "./utils.js";
import categories, { CATEGORY_COLORS } from "./categories.js";
import { loadExpenses, saveExpenses } from "./storage.js";
import { checkBudget } from "./budget.js";

const BUDGET_LIMIT = 10000;

// 6 sample expenses (₹40 to ₹5000 each) totaling ₹9500
const SAMPLE_EXPENSES = [
  { title: "Tea & Snacks", amount: 40, category: "Food" },
  { title: "Auto Fare", amount: 160, category: "Travel" },
  { title: "Mobile Recharge", amount: 300, category: "Recharge" },
  { title: "Monthly Rent", amount: 5000, category: "Rent" },
  { title: "Groceries", amount: 2500, category: "Food" },
  { title: "Books & Stationery", amount: 1500, category: "Other" }
];

const categorySelect = document.getElementById("category");
const expenseForm = document.getElementById("expenseForm");
const titleInput = document.getElementById("title");
const amountInput = document.getElementById("amount");
const expenseRows = document.getElementById("expenseRows");
const totalEl = document.getElementById("total");
const budgetStatusEl = document.getElementById("budgetStatus");

function populateCategories() {
  categories.forEach((cat) => {
    const option = document.createElement("option");
    option.value = cat;
    option.textContent = cat;
    option.style.color = CATEGORY_COLORS[cat];
    categorySelect.appendChild(option);
  });
}

let expenses = loadExpenses();
if (expenses.length === 0) {
  expenses = [...SAMPLE_EXPENSES];
  saveExpenses(expenses);
}

function renderExpenses() {
  expenseRows.innerHTML = "";

  expenses.forEach((expense) => {
    const tr = document.createElement("tr");

    const titleTd = document.createElement("td");
    titleTd.textContent = expense.title;

    const categoryTd = document.createElement("td");
    categoryTd.textContent = expense.category;
    categoryTd.style.color = CATEGORY_COLORS[expense.category] || "#334155";
    categoryTd.style.fontWeight = "bold";

    const amountTd = document.createElement("td");
    amountTd.textContent = formatRupees(expense.amount);

    tr.appendChild(titleTd);
    tr.appendChild(categoryTd);
    tr.appendChild(amountTd);
    expenseRows.appendChild(tr);
  });

  const amounts = expenses.map((expense) => expense.amount);
  const total = sumAmounts(amounts);
  totalEl.textContent = "Total: " + formatRupees(total);

  const statusText = checkBudget(total, BUDGET_LIMIT);
  budgetStatusEl.textContent = statusText;
  budgetStatusEl.className =
    statusText === "Within budget" ? "within-budget" : "over-budget";
}

expenseForm.addEventListener("submit", (event) => {
  event.preventDefault();

  const title = titleInput.value.trim();
  const amount = Number(amountInput.value);
  const category = categorySelect.value;

  if (!title || amount <= 0) {
    return;
  }

  expenses.push({ title, amount, category });
  saveExpenses(expenses);
  renderExpenses();

  expenseForm.reset();
  titleInput.focus();
});

populateCategories();
renderExpenses();

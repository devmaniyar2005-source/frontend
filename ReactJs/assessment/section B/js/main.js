import { PASS_CATEGORIES, calculateCancelFee, formatRs } from "./pricing.js";
import { PassDesk } from "./desk.js";
import { saveSales, loadSales, clearSales } from "./storage.js";

// Load saved state on startup
const loaded = loadSales();
const desk = new PassDesk(loaded.sales);

// DOM references
const storageWarning = document.getElementById("storage-warning");
const resetDayBtn = document.getElementById("reset-day-btn");
const navMenu = document.getElementById("nav-menu");
const sections = {
  passes: document.getElementById("section-passes"),
  "new-sale": document.getElementById("section-new-sale"),
  sales: document.getElementById("section-sales"),
  report: document.getElementById("section-report"),
  schedule: document.getElementById("section-schedule"),
};

const passesGrid = document.getElementById("passes-grid");
const saleForm = document.getElementById("sale-form");
const buyerNameInput = document.getElementById("buyer-name");
const buyerPhoneInput = document.getElementById("buyer-phone");
const passCategorySelect = document.getElementById("pass-category");
const passCountInput = document.getElementById("pass-count");
const parkingCheck = document.getElementById("parking-check");
const saleError = document.getElementById("sale-error");
const saleReceipt = document.getElementById("sale-receipt");

const salesSearchInput = document.getElementById("sales-search");
const cancelMessage = document.getElementById("cancel-message");
const salesTable = document.getElementById("sales-table");
const salesBody = document.getElementById("sales-body");

const reportBody = document.getElementById("report-body");
const reportTotals = document.getElementById("report-totals");
const scheduleContainer = document.getElementById("schedule-container");

function escapeHtml(text) {
  return String(text)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

// Step 2 of new-sale flow: validateSale(data)
function validateSale(data) {
  const name = String(data.name || "").trim();
  const phone = String(data.phone || "").trim();
  const category = String(data.category || "").trim();
  const rawPasses = String(data.passes || "").trim();

  if (name.length < 2 || name.length > 40) {
    throw new Error("Name must be 2 to 40 characters.");
  }

  if (!/^\d{10}$/.test(phone)) {
    throw new Error("Phone must be 10 digits.");
  }

  if (!category || !PASS_CATEGORIES[category]) {
    throw new Error("Please choose a pass category.");
  }

  if (!/^\d+$/.test(rawPasses) || Number(rawPasses) < 1) {
    throw new Error("Number of passes must be a whole number from 1.");
  }

  return {
    name,
    phone,
    category,
    passes: Number(rawPasses),
    parking: Boolean(data.parking),
  };
}

// Drawing helpers
function drawPasses() {
  const categories = desk.getCategoriesStatus();

  passesGrid.innerHTML = categories
    .map(
      (cat) => `
      <article class="pass-card">
        <div class="pass-card-top">
          <h3>${escapeHtml(cat.label)}</h3>
          ${cat.left === 0 ? `<span class="sold-out-tag">Sold out</span>` : ""}
        </div>
        <div class="pass-price">${formatRs(cat.price)}</div>
        <ul class="pass-stats">
          <li><span>Places</span><strong>${cat.places}</strong></li>
          <li><span>Sold</span><strong>${cat.sold}</strong></li>
          <li><span>Left</span><strong>${cat.left}</strong></li>
        </ul>
      </article>
    `
    )
    .join("");
}

function drawReceipt(sale) {
  const left = desk.getLeftCount(sale.category);

  saleReceipt.innerHTML = `
    <h3>Receipt — Sale ${sale.id}</h3>
    <p><strong>Name:</strong> ${escapeHtml(sale.name)}</p>
    <p><strong>Phone:</strong> ${escapeHtml(sale.phone)}</p>
    <p><strong>Category:</strong> ${escapeHtml(sale.categoryLabel)} (${left} places left)</p>
    <p><strong>Passes:</strong> ${sale.passes}</p>
    <p><strong>Parking:</strong> ${sale.parking ? "Yes" : "No"}</p>
    <p><strong>Working:</strong> ${escapeHtml(sale.working)}</p>
    <p class="receipt-payable">Payable: ${formatRs(sale.payable)}</p>
  `;
  saleReceipt.hidden = false;
}

function drawSales() {
  const filtered = desk.search(salesSearchInput.value);

  if (filtered.length === 0) {
    salesBody.innerHTML = `
      <tr>
        <td colspan="9" class="empty-cell">No sale found</td>
      </tr>
    `;
    return;
  }

  salesBody.innerHTML = filtered
    .map((sale) => {
      const isCancelled = sale.status === "Cancelled";
      return `
        <tr>
          <td><strong>${sale.id}</strong></td>
          <td>${escapeHtml(sale.name)}</td>
          <td>${escapeHtml(sale.phone)}</td>
          <td>${escapeHtml(sale.categoryLabel)}</td>
          <td>${sale.passes}</td>
          <td>${sale.parking ? "Yes" : "No"}</td>
          <td>${formatRs(sale.payable)}</td>
          <td>
            <span class="badge ${isCancelled ? "badge-cancelled" : "badge-active"}">
              ${sale.status}
            </span>
          </td>
          <td>
            ${
              isCancelled
                ? `<div class="refund-info">Fee: ${formatRs(sale.cancelFee)}<br />Refund: ${formatRs(sale.refund)}</div>`
                : `<button type="button" class="btn btn-cancel" data-action="cancel" data-id="${sale.id}">Cancel</button>`
            }
          </td>
        </tr>
      `;
    })
    .join("");
}

function drawReport() {
  const data = desk.report();

  reportBody.innerHTML = data.categories
    .map(
      (row) => `
      <tr>
        <td><strong>${escapeHtml(row.label)}</strong></td>
        <td>${row.sold} of ${row.places}</td>
        <td>${row.percentFilled.toFixed(1)}%</td>
        <td>${formatRs(row.collection)}</td>
      </tr>
    `
    )
    .join("");

  reportTotals.innerHTML = `
    <div class="total-box highlight">
      <div class="total-label">Total Collection</div>
      <div class="total-value">${formatRs(data.totalCollection)}</div>
    </div>
    <div class="total-box">
      <div class="total-label">Cancellation Fees Kept</div>
      <div class="total-value">${formatRs(data.feesKept)}</div>
    </div>
  `;
}

// Step 5 of new-sale flow: redraw()
function redraw() {
  drawPasses();
  drawSales();
  drawReport();
}

// Section 5: Schedule loader with fetch() and async/await
async function loadSchedule() {
  scheduleContainer.innerHTML = `<p class="muted">Loading schedule...</p>`;

  try {
    const response = await fetch("./schedule.json");
    if (!response.ok) {
      scheduleContainer.innerHTML = `
        <p class="msg msg-error">Could not load schedule (status ${response.status})</p>
      `;
      return;
    }

    const entries = await response.json();
    scheduleContainer.innerHTML = `
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Time</th>
              <th>What happens</th>
            </tr>
          </thead>
          <tbody>
            ${entries
              .map(
                (entry) => `
                <tr>
                  <td><strong>${escapeHtml(entry.time)}</strong></td>
                  <td>${escapeHtml(entry.whatHappens)}</td>
                </tr>
              `
              )
              .join("")}
          </tbody>
        </table>
      </div>
    `;
  } catch {
    scheduleContainer.innerHTML = `
      <p class="msg msg-error">Could not load schedule (status 404)</p>
    `;
  }
}

// Show only the selected menu section
function showSection(sectionKey) {
  Object.entries(sections).forEach(([key, el]) => {
    el.hidden = key !== sectionKey;
  });

  navMenu.querySelectorAll(".nav-btn").forEach((btn) => {
    btn.classList.toggle("active", btn.dataset.section === sectionKey);
  });

  if (sectionKey === "schedule") {
    loadSchedule();
  }
}

// Event Listeners (no inline onclick in HTML)
navMenu.addEventListener("click", (event) => {
  const btn = event.target.closest("button[data-section]");
  if (!btn) return;
  showSection(btn.dataset.section);
});

// New Sale form submission: form -> validateSale -> PassDesk -> save -> redraw
saleForm.addEventListener("submit", (event) => {
  event.preventDefault();
  saleError.hidden = true;
  saleError.textContent = "";

  try {
    const cleanData = validateSale({
      name: buyerNameInput.value,
      phone: buyerPhoneInput.value,
      category: passCategorySelect.value,
      passes: passCountInput.value,
      parking: parkingCheck.checked,
    });

    const sale = desk.sell(cleanData);
    saveSales(desk.sales);
    redraw();
    drawReceipt(sale);
    saleForm.reset();
  } catch (err) {
    saleReceipt.hidden = true;
    saleError.textContent = err.message;
    saleError.hidden = false;
  }
});

// Event delegation: one click listener on the Sales table
salesTable.addEventListener("click", (event) => {
  const cancelBtn = event.target.closest('button[data-action="cancel"]');
  if (!cancelBtn) return;

  const id = Number(cancelBtn.dataset.id);
  const targetSale = desk.sales.find((s) => s.id === id);
  if (!targetSale || targetSale.status === "Cancelled") return;

  const preview = calculateCancelFee(targetSale.passes, targetSale.payable);
  const confirmed = window.confirm(
    `Cancel Sale ${targetSale.id} (${targetSale.name})?\nFee: ${formatRs(preview.fee)}\nRefund: ${formatRs(preview.refund)}`
  );
  if (!confirmed) return;

  const cancelled = desk.cancel(id);
  saveSales(desk.sales);
  redraw();

  cancelMessage.textContent = `Sale ${cancelled.id} cancelled. Fee ${cancelled.passes} × 50 = ${formatRs(cancelled.cancelFee)}, refund ${cancelled.payable.toFixed(2)} - ${cancelled.cancelFee.toFixed(2)} = ${formatRs(cancelled.refund)}. Its ${cancelled.passes} places in ${cancelled.categoryLabel} are free again.`;
  cancelMessage.hidden = false;
});

// Live search in Sales section
salesSearchInput.addEventListener("input", () => {
  drawSales();
});

// Reset day removes only the rangtaliSales key
resetDayBtn.addEventListener("click", () => {
  clearSales();
  desk.reset();
  storageWarning.hidden = true;
  saleError.hidden = true;
  saleReceipt.hidden = true;
  cancelMessage.hidden = true;
  salesSearchInput.value = "";
  saleForm.reset();
  redraw();
});

// Startup warning if localStorage was damaged
if (loaded.damaged) {
  storageWarning.textContent = "Saved data was damaged; starting fresh.";
  storageWarning.hidden = false;
}

// Initial render
redraw();
showSection("passes");

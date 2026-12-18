import { PASS_TYPES, calculateBill, formatRs } from "./pricing.js";
import { PassDesk } from "./desk.js";
import { saveState, loadState, clearState } from "./storage.js";

const desk = new PassDesk(loadState());
let currentFilter = "all";

// DOM references
const capacityGrid = document.getElementById("capacity-grid");
const totalsGrid = document.getElementById("totals-grid");
const saleForm = document.getElementById("sale-form");
const buyerNameInput = document.getElementById("buyer-name");
const buyerPhoneInput = document.getElementById("buyer-phone");
const passTypeSelect = document.getElementById("pass-type");
const passQtyInput = document.getElementById("pass-qty");
const carParkingInput = document.getElementById("car-parking");
const billPreview = document.getElementById("bill-preview");
const formError = document.getElementById("form-error");
const formSuccess = document.getElementById("form-success");
const cancelNotice = document.getElementById("cancel-notice");
const salesBody = document.getElementById("sales-body");
const statusFilters = document.getElementById("status-filters");
const scheduleList = document.getElementById("schedule-list");
const resetBtn = document.getElementById("reset-btn");

function escapeHtml(text) {
  return String(text)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function showMessage(el, text) {
  el.textContent = text;
  el.hidden = !text;
}

function renderBillPreview() {
  const type = passTypeSelect.value;
  const qty = Math.max(1, Math.min(6, Number(passQtyInput.value) || 1));
  const parking = carParkingInput.checked;
  const bill = calculateBill(type, qty, parking);

  billPreview.innerHTML = `
    <div class="bill-line">
      <span>Subtotal (${qty} × ${formatRs(bill.unitPrice)})</span>
      <span>${formatRs(bill.subtotal)}</span>
    </div>
    <div class="bill-line">
      <span>Group Discount (10% on 5+)</span>
      <span>- ${formatRs(bill.discount)}</span>
    </div>
    <div class="bill-line">
      <span>Car Parking</span>
      <span>+ ${formatRs(bill.parkingCharge)}</span>
    </div>
    <div class="bill-line bill-total">
      <span>Total Payable</span>
      <span>${formatRs(bill.total)}</span>
    </div>
  `;
}

function renderSummary() {
  const summary = desk.getSummary();

  capacityGrid.innerHTML = Object.values(summary.byType)
    .map(
      (item) => `
      <div class="stat-card ${item.remaining === 0 ? "sold-out" : ""}">
        <div class="stat-label">${item.label} (${formatRs(item.price)})</div>
        <div class="stat-value">${item.remaining} left</div>
        <div class="stat-sub">Sold: ${item.sold} / ${item.capacity}</div>
      </div>
    `
    )
    .join("");

  totalsGrid.innerHTML = `
    <div class="stat-card highlight">
      <div class="stat-label">Net Cash Collected</div>
      <div class="stat-value">${formatRs(summary.netCollection)}</div>
      <div class="stat-sub">Active + Cancel fees kept</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Active Passes</div>
      <div class="stat-value">${summary.activePasses}</div>
      <div class="stat-sub">${summary.activeSales} active sale(s)</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Cancellation Fees Kept</div>
      <div class="stat-value">${formatRs(summary.cancellationKept)}</div>
      <div class="stat-sub">${summary.cancelledSales} cancelled sale(s)</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Refunded</div>
      <div class="stat-value">${formatRs(summary.totalRefunded)}</div>
      <div class="stat-sub">Discounts given: ${formatRs(summary.totalDiscount)}</div>
    </div>
  `;
}

function renderSales() {
  const visibleSales = desk.sales.filter((sale) => {
    if (currentFilter === "all") return true;
    return sale.status === currentFilter;
  });

  if (visibleSales.length === 0) {
    salesBody.innerHTML = `
      <tr>
        <td colspan="9" class="empty-row">No pass sales recorded yet.</td>
      </tr>
    `;
    return;
  }

  salesBody.innerHTML = visibleSales
    .map((sale) => {
      const passLabel = PASS_TYPES[sale.type]?.label || sale.type;
      const isCancelled = sale.status === "cancelled";

      return `
        <tr>
          <td><strong>#${sale.id}</strong></td>
          <td>
            <div>${escapeHtml(sale.buyerName)}</div>
            <div class="muted">${escapeHtml(sale.phone)} · ${escapeHtml(sale.createdAt)}</div>
          </td>
          <td>${passLabel}</td>
          <td>${sale.qty}</td>
          <td>${sale.parking ? formatRs(sale.parkingCharge) : "—"}</td>
          <td>${sale.discount > 0 ? `- ${formatRs(sale.discount)}` : "—"}</td>
          <td>
            <strong>${formatRs(sale.total)}</strong>
            ${
              isCancelled
                ? `<div class="muted">Kept ${formatRs(sale.keptFee)} · Refund ${formatRs(sale.refundAmount)}</div>`
                : ""
            }
          </td>
          <td>
            <span class="badge ${isCancelled ? "badge-cancelled" : "badge-active"}">
              ${isCancelled ? "Cancelled" : "Active"}
            </span>
          </td>
          <td>
            ${
              isCancelled
                ? `<span class="muted">—</span>`
                : `<button type="button" class="btn btn-cancel" data-action="cancel" data-id="${sale.id}">Cancel</button>`
            }
          </td>
        </tr>
      `;
    })
    .join("");
}

async function loadSchedule() {
  try {
    const response = await fetch("./schedule.json");
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();

    scheduleList.innerHTML = data.events
      .map(
        (event) => `
        <article class="schedule-item">
          <div class="schedule-time">${escapeHtml(event.time)}</div>
          <div class="schedule-title">${escapeHtml(event.title)}</div>
          <p class="schedule-detail">${escapeHtml(event.detail)}</p>
        </article>
      `
      )
      .join("");
  } catch (err) {
    scheduleList.innerHTML = `
      <p class="msg msg-error">
        Could not load schedule. Run this project with Live Server or GitHub Pages.
      </p>
    `;
    console.error("Schedule load error:", err);
  }
}

function renderAll() {
  renderSummary();
  renderSales();
  renderBillPreview();
}

// Form submission
saleForm.addEventListener("submit", (event) => {
  event.preventDefault();
  showMessage(formError, "");
  showMessage(formSuccess, "");
  showMessage(cancelNotice, "");

  const result = desk.sellPass({
    buyerName: buyerNameInput.value,
    phone: buyerPhoneInput.value,
    type: passTypeSelect.value,
    qty: passQtyInput.value,
    parking: carParkingInput.checked,
  });

  if (!result.ok) {
    showMessage(formError, result.error);
    return;
  }

  saveState(desk.toJSON());
  saleForm.reset();
  passQtyInput.value = "1";
  renderAll();
  showMessage(
    formSuccess,
    `Sale #${result.sale.id} issued for ${result.sale.buyerName} — Total ${formatRs(result.sale.total)}.`
  );
});

// Live bill preview updates
[passTypeSelect, passQtyInput, carParkingInput].forEach((el) => {
  el.addEventListener("input", renderBillPreview);
  el.addEventListener("change", renderBillPreview);
});

// Event delegation for Cancel buttons
salesBody.addEventListener("click", (event) => {
  const cancelBtn = event.target.closest('button[data-action="cancel"]');
  if (!cancelBtn) return;

  const saleId = Number(cancelBtn.dataset.id);
  const result = desk.cancelPass(saleId);

  if (!result.ok) {
    showMessage(cancelNotice, result.error);
    return;
  }

  saveState(desk.toJSON());
  renderAll();
  showMessage(
    cancelNotice,
    `Sale #${result.sale.id} cancelled: ${formatRs(result.sale.keptFee)} kept, ${formatRs(result.sale.refundAmount)} refunded.`
  );
});

// Event delegation for status filter chips
statusFilters.addEventListener("click", (event) => {
  const chip = event.target.closest("button[data-filter]");
  if (!chip) return;

  currentFilter = chip.dataset.filter;
  statusFilters
    .querySelectorAll(".chip")
    .forEach((btn) => btn.classList.toggle("active", btn === chip));
  renderSales();
});

// Reset day button
resetBtn.addEventListener("click", () => {
  const confirmed = window.confirm(
    "Reset all sales for tonight and start IDs back at 101?"
  );
  if (!confirmed) return;

  desk.reset();
  clearState();
  showMessage(formError, "");
  showMessage(formSuccess, "");
  showMessage(cancelNotice, "Desk cleared for a new night.");
  renderAll();
});

// Initial render
renderAll();
loadSchedule();

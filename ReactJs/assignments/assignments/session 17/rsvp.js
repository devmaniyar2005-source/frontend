const rsvpForm = document.getElementById("rsvpForm");
const guestNameInput = document.getElementById("guestName");
const guestSeatsSelect = document.getElementById("guestSeats");
const guestList = document.getElementById("guestList");
const countsEl = document.getElementById("counts");
const eventLog = document.getElementById("eventLog");
const clearLogBtn = document.getElementById("clearLogBtn");

function addLogLine(text) {
  const line = document.createElement("div");
  line.textContent = text;
  eventLog.appendChild(line);
  eventLog.scrollTop = eventLog.scrollHeight;
}

function updateCounts() {
  const statusButtons = guestList.querySelectorAll(".status-btn");
  let goingCount = 0;
  let maybeCount = 0;

  statusButtons.forEach((btn) => {
    if (btn.dataset.status === "Going") {
      goingCount++;
    } else {
      maybeCount++;
    }
  });

  countsEl.textContent = `Going: ${goingCount} | Maybe: ${maybeCount}`;
}

// Task 1: Add guest row without attaching click listeners to the new buttons
rsvpForm.addEventListener("submit", (event) => {
  event.preventDefault();

  const name = guestNameInput.value.trim();
  const seats = Number(guestSeatsSelect.value);

  if (!name || seats < 1 || seats > 4) {
    return;
  }

  const li = document.createElement("li");

  const infoSpan = document.createElement("span");
  infoSpan.className = "guest-info";
  infoSpan.textContent = `${name} — ${seats} ${seats === 1 ? "seat" : "seats"}`;

  const actionsDiv = document.createElement("div");
  actionsDiv.className = "actions";

  const statusBtn = document.createElement("button");
  statusBtn.type = "button";
  statusBtn.className = "status-btn";
  statusBtn.dataset.status = "Maybe";
  statusBtn.textContent = "Maybe";

  const removeBtn = document.createElement("button");
  removeBtn.type = "button";
  removeBtn.className = "remove-btn";
  removeBtn.textContent = "X";

  actionsDiv.appendChild(statusBtn);
  actionsDiv.appendChild(removeBtn);

  li.appendChild(infoSpan);
  li.appendChild(actionsDiv);
  guestList.appendChild(li);

  updateCounts();

  rsvpForm.reset();
  guestNameInput.focus();
});

// Task 3: Capturing click listener on document.body (third argument = true)
document.body.addEventListener(
  "click",
  () => {
    addLogLine("capture: body");
  },
  true
);

// Tasks 2, 3 & 4: Single delegated bubbling click listener on guestList
guestList.addEventListener("click", (event) => {
  addLogLine("bubble: list");

  if (event.target.classList.contains("remove-btn")) {
    event.target.closest("li").remove();
    updateCounts();
    return;
  }

  if (event.target.classList.contains("status-btn")) {
    const nextStatus =
      event.target.dataset.status === "Maybe" ? "Going" : "Maybe";
    event.target.dataset.status = nextStatus;
    event.target.textContent = nextStatus;
    event.target.classList.toggle("going", nextStatus === "Going");
    updateCounts();
  }
});

// Task 3: Clear log button
clearLogBtn.addEventListener("click", () => {
  eventLog.innerHTML = "";
});

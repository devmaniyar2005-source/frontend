const MAX_SLOTS = 5;
const parkedVehicles = [];
let attempts = 0;

const vehicleInput = document.getElementById("vehicleInput");
const parkBtn = document.getElementById("parkBtn");
const msgEl = document.getElementById("msg");
const attemptsEl = document.getElementById("attempts");
const slotCountEl = document.getElementById("slotCount");
const parkedListEl = document.getElementById("parkedList");

// Task 1: Validate vehicle number (exactly 10 characters, starts with "GJ")
function validateVehicleNo(no) {
  if (no.length !== 10 || !no.startsWith("GJ")) {
    throw new Error("Invalid vehicle number");
  }
}

// Task 2: Park vehicle with custom error names (no `class` used)
function parkVehicle(no) {
  if (parkedVehicles.includes(no)) {
    const err = new Error("Vehicle already parked");
    err.name = "DuplicateError";
    throw err;
  }

  if (parkedVehicles.length >= MAX_SLOTS) {
    const err = new Error("Parking full");
    err.name = "ParkingFullError";
    throw err;
  }

  // Bug fixed: Replaced misspelled variable name with parkedVehicles so the array reference is valid.
  parkedVehicles.push(no);
}

function renderParkedList() {
  parkedListEl.innerHTML = "";
  slotCountEl.textContent = parkedVehicles.length;

  for (let i = 0; i < parkedVehicles.length; i++) {
    const li = document.createElement("li");
    li.textContent = "Slot " + (i + 1) + ": " + parkedVehicles[i];
    parkedListEl.appendChild(li);
  }
}

// Tasks 1, 2, & 3: Handle Park button click with try...catch...finally
parkBtn.addEventListener("click", function () {
  const vehicleNo = vehicleInput.value.trim();

  try {
    validateVehicleNo(vehicleNo);
    parkVehicle(vehicleNo);

    msgEl.textContent = "Vehicle " + vehicleNo + " parked successfully.";
    msgEl.className = "success";
    renderParkedList();
  } catch (error) {
    msgEl.className = "error";

    if (error.name === "ParkingFullError") {
      msgEl.textContent = "Parking full: All 5 slots are already occupied.";
    } else if (error.name === "DuplicateError") {
      msgEl.textContent = "Duplicate vehicle: " + vehicleNo + " is already parked.";
    } else {
      msgEl.textContent = error.message + " (must be 10 characters starting with GJ).";
    }
  } finally {
    vehicleInput.value = "";
    vehicleInput.focus();
    attempts++;
    attemptsEl.textContent = attempts;
  }
});

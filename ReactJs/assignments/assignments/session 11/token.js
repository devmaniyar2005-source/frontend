const statusEl = document.getElementById("status");
const button = document.getElementById("orderBtn");

let tokenNumber = 42;

function wait(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function runOrder() {
  button.disabled = true;

  statusEl.textContent = "Preparing your Masala Dosa...";
  console.log("Order placed");

  await wait(1000);
  statusEl.textContent = `Token ${tokenNumber}: Cooking`;

  await wait(1000);
  statusEl.textContent = `Token ${tokenNumber}: Packing`;

  await wait(1000);
  statusEl.textContent = `Token ${tokenNumber}: Ready - Masala Dosa is ready`;

  tokenNumber++;
  button.disabled = false;
}

button.addEventListener("click", runOrder);

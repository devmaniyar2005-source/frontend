const STORAGE_KEY = "kiranaItems";

// Fresh copy of the 6 default items so resets never carry over mutated stock values
function getDefaultItems() {
    return [
        { name: "Toor Dal", unit: "1 kg", price: 165, stock: { shelf: 10, godown: 30 } },
        { name: "Basmati Rice", unit: "5 kg", price: 540, stock: { shelf: 3, godown: 20 } },
        { name: "Wheat Flour", unit: "5 kg", price: 230, stock: { shelf: 8, godown: 25 } },
        { name: "Sugar", unit: "1 kg", price: 48, stock: { shelf: 2, godown: 40 } },
        { name: "Tea Powder", unit: "250 g", price: 135, stock: { shelf: 4, godown: 15 } },
        { name: "Mustard Oil", unit: "1 L", price: 170, stock: { shelf: 9, godown: 18 } }
    ];
}

// Load from localStorage on startup; use defaults only when getItem() returns null
function loadItems() {
    const savedData = localStorage.getItem(STORAGE_KEY);
    if (savedData === null) {
        return getDefaultItems();
    }
    return JSON.parse(savedData);
}

let items = loadItems();

// DOM Elements
const priceListEl = document.getElementById("priceList");
const messageEl = document.getElementById("message");
const addItemBtn = document.getElementById("addItemBtn");
const removeLastBtn = document.getElementById("removeLastBtn");
const resetPricesBtn = document.getElementById("resetPricesBtn");
const removeNameInput = document.getElementById("removeName");
const deleteItemBtn = document.getElementById("deleteItemBtn");
const updateStockForm = document.getElementById("updateStockForm");
const stockItemNameInput = document.getElementById("stockItemName");
const newShelfQtyInput = document.getElementById("newShelfQty");

// Save whole items array to localStorage under "kiranaItems"
function saveItems() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
}

// Render cards using for...of
function renderItems() {
    priceListEl.innerHTML = "";

    if (items.length === 0) {
        priceListEl.innerHTML = '<p class="empty-text">No items left</p>';
        return;
    }

    for (const item of items) {
        const card = document.createElement("div");
        card.className = "card";

        const lowStockTag = item.stock.shelf < 5
            ? '<span class="low-stock">Low stock</span>'
            : "";

        card.innerHTML = `
            <h3>${item.name}</h3>
            <div class="unit">${item.unit}</div>
            <div class="price">₹${item.price}</div>
            <div class="stock-info">Shelf: ${item.stock.shelf} | Godown: ${item.stock.godown}</div>
            ${lowStockTag}
        `;

        priceListEl.appendChild(card);
    }
}

// Add Item (push + save + redraw)
addItemBtn.addEventListener("click", function () {
    items.push({
        name: "Sunflower Oil",
        unit: "1 L",
        price: 155,
        stock: { shelf: 6, godown: 14 }
    });
    saveItems();
    messageEl.textContent = "Added Sunflower Oil.";
    renderItems();
});

// Remove Last (pop + save + redraw)
removeLastBtn.addEventListener("click", function () {
    if (items.length === 0) {
        messageEl.textContent = "No items left";
        renderItems();
        return;
    }

    const removed = items.pop();
    saveItems();
    messageEl.textContent = items.length === 0
        ? "No items left"
        : `Removed ${removed.name}.`;
    renderItems();
});

// Delete Item by name (loop + splice + save + redraw)
deleteItemBtn.addEventListener("click", function () {
    const targetName = removeNameInput.value.trim().toLowerCase();
    let foundIndex = -1;

    for (let i = 0; i < items.length; i++) {
        if (items[i].name.toLowerCase() === targetName) {
            foundIndex = i;
            break;
        }
    }

    if (foundIndex === -1) {
        messageEl.textContent = "Item not found";
        return;
    }

    const removedItem = items.splice(foundIndex, 1)[0];
    saveItems();
    messageEl.textContent = `Deleted ${removedItem.name}.`;
    removeNameInput.value = "";
    renderItems();
});

// Update Stock (dot notation + save + redraw)
updateStockForm.addEventListener("submit", function (event) {
    event.preventDefault();

    const targetName = stockItemNameInput.value.trim().toLowerCase();
    const newQty = Number(newShelfQtyInput.value);

    let matchedItem = null;
    for (const item of items) {
        if (item.name.toLowerCase() === targetName) {
            matchedItem = item;
            break;
        }
    }

    if (!matchedItem) {
        messageEl.textContent = "Item not found";
        return;
    }

    matchedItem.stock.shelf = newQty;
    saveItems();
    messageEl.textContent = `Updated ${matchedItem.name} shelf stock to ${newQty}.`;
    stockItemNameInput.value = "";
    newShelfQtyInput.value = "";
    renderItems();
});

// Reset Prices using removeItem() only (no localStorage.clear())
resetPricesBtn.addEventListener("click", function () {
    localStorage.removeItem(STORAGE_KEY);
    items = getDefaultItems();
    messageEl.textContent = "Prices reset to the 6 default items.";
    renderItems();
});

// Initial render on page load
renderItems();

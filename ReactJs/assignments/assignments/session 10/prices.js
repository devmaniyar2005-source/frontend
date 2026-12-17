const STORAGE_KEY = "kiranaItems";

// Separate defaultItems array (kept untouched for immutability check)
const defaultItems = [
    { name: "Toor Dal", unit: "1 kg", price: 165, stock: { shelf: 10, godown: 30 } },
    { name: "Basmati Rice", unit: "5 kg", price: 540, stock: { shelf: 3, godown: 20 } },
    { name: "Poha", unit: "1 kg", price: 60, stock: { shelf: 8, godown: 25 } },
    { name: "Chana Dal", unit: "1 kg", price: 110, stock: { shelf: 2, godown: 40 } },
    { name: "Tea Powder", unit: "250 g", price: 135, stock: { shelf: 4, godown: 15 } },
    { name: "Mustard Oil", unit: "1 L", price: 170, stock: { shelf: 9, godown: 18 } }
];

// DOM Elements
const priceListEl = document.getElementById("priceList");
const basketTotalEl = document.getElementById("basketTotal");
const messageEl = document.getElementById("message");
const addItemBtn = document.getElementById("addItemBtn");
const removeLastBtn = document.getElementById("removeLastBtn");
const resetPricesBtn = document.getElementById("resetPricesBtn");
const updatePriceForm = document.getElementById("updatePriceForm");
const priceItemNameInput = document.getElementById("priceItemName");
const newItemPriceInput = document.getElementById("newItemPrice");
const removeNameInput = document.getElementById("removeName");
const deleteItemBtn = document.getElementById("deleteItemBtn");
const updateStockForm = document.getElementById("updateStockForm");
const stockItemNameInput = document.getElementById("stockItemName");
const newShelfQtyInput = document.getElementById("newShelfQty");

// Start with a shallow copy of defaultItems
let items = [...defaultItems];

const saveItems = () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
};

// Destructured parameter + template literal only
const buildCard = ({ name, unit, price, stock }) => {
    const lowStockTag = stock.shelf < 5
        ? `<span class="low-stock">Low stock</span>`
        : ``;

    return `
        <div class="card">
            <h3>${name} - ₹${price}</h3>
            <div class="unit">${unit}</div>
            <div class="price">₹${price}</div>
            <div class="stock-info">Shelf: ${stock.shelf} | Godown: ${stock.godown}</div>
            ${lowStockTag}
        </div>
    `;
};

// Arrow function with rest parameter to sum prices
const basketTotal = (...prices) => {
    let sum = 0;
    for (const price of prices) {
        sum += price;
    }
    return sum;
};

// Pass the first 3 item prices using the spread operator
const renderBasketTotal = () => {
    const firstThreePrices = [];
    for (let i = 0; i < Math.min(3, items.length); i++) {
        firstThreePrices.push(items[i].price);
    }
    const total = basketTotal(...firstThreePrices);
    basketTotalEl.textContent = `Basket total: ₹${total}`;
};

const renderItems = () => {
    if (items.length === 0) {
        priceListEl.innerHTML = `<p class="empty-text">No items left</p>`;
    } else {
        let html = ``;
        for (const item of items) {
            html = `${html}${buildCard(item)}`;
        }
        priceListEl.innerHTML = html;
    }

    renderBasketTotal();
};

// Default parameters + immutable add with spread syntax
const addItem = (name, price, unit = "1 kg", shelf = 10) => {
    const newItem = {
        name,
        unit,
        price,
        stock: { shelf, godown: 20 }
    };
    items = [...items, newItem];
    saveItems();
    renderItems();
};

// Immutable price update using a for...of loop and object spread
const updatePrice = (targetName, newPrice) => {
    const updatedItems = [];
    let found = false;

    for (const item of items) {
        if (item.name.toLowerCase() === targetName.toLowerCase()) {
            updatedItems.push({ ...item, price: newPrice });
            found = true;
        } else {
            updatedItems.push(item);
        }
    }

    if (found) {
        items = updatedItems;
        saveItems();
        renderItems();
    }
    return found;
};

// Immutable stock update using a for...of loop and nested object spread
const updateStock = (targetName, newShelf) => {
    const updatedItems = [];
    let found = false;

    for (const item of items) {
        if (item.name.toLowerCase() === targetName.toLowerCase()) {
            updatedItems.push({
                ...item,
                stock: { ...item.stock, shelf: newShelf }
            });
            found = true;
        } else {
            updatedItems.push(item);
        }
    }

    if (found) {
        items = updatedItems;
        saveItems();
        renderItems();
    }
    return found;
};

// Button & Form Listeners
addItemBtn.addEventListener("click", () => {
    addItem("Sunflower Oil", 155, "1 L", 6);
    messageEl.textContent = `Added Sunflower Oil.`;
});

removeLastBtn.addEventListener("click", () => {
    if (items.length === 0) {
        messageEl.textContent = `No items left`;
        renderItems();
        return;
    }
    const removed = items[items.length - 1];
    items = items.slice(0, -1);
    saveItems();
    messageEl.textContent = items.length === 0
        ? `No items left`
        : `Removed ${removed.name}.`;
    renderItems();
});

updatePriceForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const targetName = priceItemNameInput.value.trim();
    const newPrice = Number(newItemPriceInput.value);

    const updated = updatePrice(targetName, newPrice);
    messageEl.textContent = updated
        ? `Updated ${targetName} price to ₹${newPrice}.`
        : `Item not found`;

    priceItemNameInput.value = "";
    newItemPriceInput.value = "";
});

deleteItemBtn.addEventListener("click", () => {
    const targetName = removeNameInput.value.trim().toLowerCase();
    const nextItems = [];
    let removedName = "";

    for (const item of items) {
        if (!removedName && item.name.toLowerCase() === targetName) {
            removedName = item.name;
        } else {
            nextItems.push(item);
        }
    }

    if (!removedName) {
        messageEl.textContent = `Item not found`;
        return;
    }

    items = nextItems;
    saveItems();
    messageEl.textContent = `Deleted ${removedName}.`;
    removeNameInput.value = "";
    renderItems();
});

updateStockForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const targetName = stockItemNameInput.value.trim();
    const newQty = Number(newShelfQtyInput.value);

    const updated = updateStock(targetName, newQty);
    messageEl.textContent = updated
        ? `Updated ${targetName} shelf stock to ${newQty}.`
        : `Item not found`;

    stockItemNameInput.value = "";
    newShelfQtyInput.value = "";
});

resetPricesBtn.addEventListener("click", () => {
    localStorage.removeItem(STORAGE_KEY);
    items = [...defaultItems];
    messageEl.textContent = `Prices reset to defaultItems.`;
    renderItems();
});

// Startup: Run Session 10 Task 2 & Task 3 checks
const savedData = localStorage.getItem(STORAGE_KEY);
if (savedData !== null) {
    items = JSON.parse(savedData);
    renderItems();
} else {
    addItem("Sugar", 48);
    addItem("Atta", 420, "5 kg", 3);
    updatePrice("Toor Dal", 170);
}

console.log("defaultItems (unchanged):", defaultItems);
console.log(`defaultItems Toor Dal price: ₹${defaultItems[0].price}`);

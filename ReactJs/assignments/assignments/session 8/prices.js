const items = [
    { name: "Toor Dal", unit: "1 kg", price: 165, stock: { shelf: 10, godown: 30 } },
    { name: "Basmati Rice", unit: "5 kg", price: 540, stock: { shelf: 3, godown: 20 } },
    { name: "Wheat Flour", unit: "5 kg", price: 230, stock: { shelf: 8, godown: 25 } },
    { name: "Sugar", unit: "1 kg", price: 48, stock: { shelf: 2, godown: 40 } },
    { name: "Tea Powder", unit: "250 g", price: 135, stock: { shelf: 4, godown: 15 } },
    { name: "Mustard Oil", unit: "1 L", price: 170, stock: { shelf: 9, godown: 18 } }
];

const priceListEl = document.getElementById("priceList");
const messageEl = document.getElementById("message");
const addItemBtn = document.getElementById("addItemBtn");
const removeLastBtn = document.getElementById("removeLastBtn");
const removeNameInput = document.getElementById("removeName");
const deleteItemBtn = document.getElementById("deleteItemBtn");
const updateStockForm = document.getElementById("updateStockForm");
const stockItemNameInput = document.getElementById("stockItemName");
const newShelfQtyInput = document.getElementById("newShelfQty");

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

addItemBtn.addEventListener("click", function () {
    items.push({
        name: "Sunflower Oil",
        unit: "1 L",
        price: 155,
        stock: { shelf: 6, godown: 14 }
    });
    messageEl.textContent = "Added Sunflower Oil.";
    renderItems();
});

removeLastBtn.addEventListener("click", function () {
    if (items.length === 0) {
        messageEl.textContent = "No items left";
        renderItems();
        return;
    }

    const removed = items.pop();
    messageEl.textContent = items.length === 0
        ? "No items left"
        : `Removed ${removed.name}.`;
    renderItems();
});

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
    messageEl.textContent = `Deleted ${removedItem.name}.`;
    removeNameInput.value = "";
    renderItems();
});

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
    messageEl.textContent = `Updated ${matchedItem.name} shelf stock to ${newQty}.`;
    stockItemNameInput.value = "";
    newShelfQtyInput.value = "";
    renderItems();
});

renderItems();

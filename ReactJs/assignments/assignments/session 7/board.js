// DOM Elements
const boardTitle = document.getElementById("boardTitle");
const boardDate = document.getElementById("boardDate");
const noticeList = document.getElementById("noticeList");
const noticeCountEl = document.getElementById("noticeCount");
const newNoticeInput = document.getElementById("newNotice");
const categorySelect = document.getElementById("category");
const addBtn = document.getElementById("addBtn");
const clearBtn = document.getElementById("clearBtn");
const charCountEl = document.getElementById("charCount");

// Initial board setup (from Session 6, with load-time notice addition removed)
boardTitle.innerHTML = "<span>Greenview Heights Society</span>";
boardDate.innerHTML = "Updated: 12 Nov";

const urgentNotice = document.querySelector("li.urgent");
if (urgentNotice) {
    urgentNotice.style.color = "red";
    urgentNotice.style.fontWeight = "bold";
    urgentNotice.style.backgroundColor = "lightyellow";
}

let count = noticeList.children.length;
let borderColor = "orange"; // Default for Maintenance

function updateCountDisplay() {
    noticeCountEl.textContent = "Total notices: " + count;
    boardTitle.style.color = count > 3 ? "red" : "";
}

updateCountDisplay();

// Task 2: Use onchange on <select id="category"> to pick the left border colour
categorySelect.onchange = function () {
    if (categorySelect.value === "Maintenance") {
        borderColor = "orange";
    } else if (categorySelect.value === "Event") {
        borderColor = "green";
    } else if (categorySelect.value === "Security") {
        borderColor = "red";
    }
};

// Tasks 1, 2 & 4: Shared function to validate and add a notice
function addNotice() {
    const text = newNoticeInput.value.trim();

    if (text === "") {
        alert("Write a notice first");
        return;
    }

    const li = document.createElement("li");
    li.textContent = text;
    li.style.borderLeft = "5px solid " + borderColor;
    noticeList.appendChild(li);

    count += 1;
    updateCountDisplay();

    newNoticeInput.value = "";
    charCountEl.textContent = "0";
}

// Task 1: Add Notice button click listener
addBtn.addEventListener("click", addNotice);

// Task 3: Interactive keyup listener reusing addNotice() on Enter
newNoticeInput.addEventListener("keyup", function (event) {
    if (event.key === "Enter") {
        addNotice();
    } else {
        charCountEl.textContent = event.target.value.length;
    }
});

// Task 4: Clear All button using onclick
clearBtn.onclick = function () {
    noticeList.innerHTML = "";
    count = 0;
    updateCountDisplay();
};

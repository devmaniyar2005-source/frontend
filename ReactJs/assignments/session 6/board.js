// Task 1: Replace heading with an invented society name wrapped in <span> and set the date
const boardTitle = document.getElementById("boardTitle");
const boardDate = document.getElementById("boardDate");

boardTitle.innerHTML = "<span>Greenview Heights Society</span>";
boardDate.innerHTML = "Updated: 12 Nov";

// Task 2: Style the urgent notice using JS only (no CSS file)
const urgentNotice = document.querySelector("li.urgent");
urgentNotice.style.color = "red";
urgentNotice.style.fontWeight = "bold";
urgentNotice.style.backgroundColor = "lightyellow";

// Task 3 & 4: Read input value, append as 4th notice, update count, and turn heading red if > 3
const noticeList = document.getElementById("noticeList");
const newNoticeInput = document.getElementById("newNotice");
const noticeCountEl = document.getElementById("noticeCount");

let count = 3;

const text = newNoticeInput.value;
noticeList.innerHTML += "<li>" + text + "</li>";
count += 1;

noticeCountEl.innerHTML = "Total notices: " + count;

if (count > 3) {
    boardTitle.style.color = "red";
}

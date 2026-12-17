const GET_URL = "https://jsonplaceholder.typicode.com/todos?userId=3";
const POST_URL = "https://jsonplaceholder.typicode.com/todos";

const messageEl = document.getElementById("message");
const taskListEl = document.getElementById("taskList");
const taskForm = document.getElementById("taskForm");
const taskInput = document.getElementById("taskInput");

const btnAll = document.getElementById("btnAll");
const btnDone = document.getElementById("btnDone");
const btnPending = document.getElementById("btnPending");

let allTasks = [];
let currentFilter = "all";

// Update filter button counts using a loop
function updateCounts() {
  let doneCount = 0;
  let pendingCount = 0;

  for (let i = 0; i < allTasks.length; i++) {
    if (allTasks[i].completed) {
      doneCount++;
    } else {
      pendingCount++;
    }
  }

  btnAll.textContent = "All (" + allTasks.length + ")";
  btnDone.textContent = "Done (" + doneCount + ")";
  btnPending.textContent = "Pending (" + pendingCount + ")";
}

// Highlight the active filter button
function updateActiveButton(filterType) {
  btnAll.classList.remove("active");
  btnDone.classList.remove("active");
  btnPending.classList.remove("active");

  if (filterType === "all") {
    btnAll.classList.add("active");
  } else if (filterType === "done") {
    btnDone.classList.add("active");
  } else if (filterType === "pending") {
    btnPending.classList.add("active");
  }
}

// Filter with a loop and render <li> items without sending a new request
function renderTasks(filterType) {
  currentFilter = filterType;
  updateActiveButton(filterType);
  updateCounts();

  taskListEl.innerHTML = "";

  const filteredTasks = [];
  for (let i = 0; i < allTasks.length; i++) {
    const task = allTasks[i];
    if (filterType === "all") {
      filteredTasks.push(task);
    } else if (filterType === "done" && task.completed === true) {
      filteredTasks.push(task);
    } else if (filterType === "pending" && task.completed === false) {
      filteredTasks.push(task);
    }
  }

  for (let i = 0; i < filteredTasks.length; i++) {
    const task = filteredTasks[i];
    const li = document.createElement("li");

    const titleSpan = document.createElement("span");
    titleSpan.textContent = task.title;

    const statusSpan = document.createElement("span");
    statusSpan.textContent = task.completed ? "Done" : "Pending";
    statusSpan.className = task.completed ? "badge done" : "badge pending";

    li.appendChild(titleSpan);
    li.appendChild(statusSpan);
    taskListEl.appendChild(li);
  }
}

// Tasks 1 & 2: Fetch first 10 todos with .then() chaining and response.ok check
function loadChecklist() {
  messageEl.textContent = "Loading checklist...";

  fetch(GET_URL)
    .then(function (response) {
      if (!response.ok) {
        messageEl.textContent =
          "Could not load checklist (status " + response.status + ")";
        return null;
      }
      return response.json();
    })
    .then(function (data) {
      if (!data) {
        return;
      }

      allTasks = [];
      const limit = data.length < 10 ? data.length : 10;
      for (let i = 0; i < limit; i++) {
        allTasks.push(data[i]);
      }

      messageEl.textContent = "Checklist loaded.";
      renderTasks("all");
    })
    .catch(function () {
      messageEl.textContent = "Could not load checklist (network error)";
    });
}

// Task 3: Add Task via POST request
taskForm.addEventListener("submit", function (event) {
  event.preventDefault();

  const newTitle = taskInput.value.trim();
  if (!newTitle) {
    return;
  }

  messageEl.textContent = "Saving task...";

  fetch(POST_URL, {
    method: "POST",
    headers: { "Content-Type": "application/json; charset=UTF-8" },
    body: JSON.stringify({
      title: newTitle,
      completed: false,
      userId: 3
    })
  })
    .then(function (response) {
      if (!response.ok) {
        messageEl.textContent =
          "Could not save task (status " + response.status + ")";
        return null;
      }
      return response.json();
    })
    .then(function (savedTask) {
      if (!savedTask) {
        return;
      }

      allTasks.push({
        id: savedTask.id,
        title: savedTask.title,
        completed: false,
        userId: 3
      });

      messageEl.textContent = "Saved with id " + savedTask.id;
      taskInput.value = "";

      if (currentFilter === "done") {
        renderTasks("all");
      } else {
        renderTasks(currentFilter);
      }
    })
    .catch(function () {
      messageEl.textContent = "Could not save task (network error)";
    });
});

// Task 4: Filter button click handlers
btnAll.addEventListener("click", function () {
  renderTasks("all");
});

btnDone.addEventListener("click", function () {
  renderTasks("done");
});

btnPending.addEventListener("click", function () {
  renderTasks("pending");
});

loadChecklist();

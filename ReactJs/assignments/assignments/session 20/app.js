class ResourceStore {
  constructor(storageKey = "resourceShelfData") {
    this.storageKey = storageKey;
    this.wasDamaged = false;
    this.resources = this.loadResources();
  }

  // Task 3: Safe loading with try...catch
  loadResources() {
    const saved = localStorage.getItem(this.storageKey);

    if (saved === null || saved === "") {
      return [];
    }

    try {
      const parsed = JSON.parse(saved);

      if (parsed === null) {
        return [];
      }

      if (!Array.isArray(parsed)) {
        this.wasDamaged = true;
        localStorage.removeItem(this.storageKey);
        return [];
      }

      return parsed;
    } catch (error) {
      this.wasDamaged = true;
      localStorage.removeItem(this.storageKey);
      return [];
    }
  }

  saveResources() {
    localStorage.setItem(this.storageKey, JSON.stringify(this.resources));
  }

  // Task 2: Check duplicates ignoring capital letters using some()
  isDuplicate(title, subject) {
    const normalizedTitle = title.trim().toLowerCase();
    const normalizedSubject = subject.trim().toLowerCase();

    return this.resources.some(
      (item) =>
        item.title.trim().toLowerCase() === normalizedTitle &&
        item.subject.trim().toLowerCase() === normalizedSubject
    );
  }

  add(resource) {
    this.resources.push(resource);
    this.saveResources();
  }

  remove(id) {
    this.resources = this.resources.filter((item) => item.id !== id);
    this.saveResources();
  }

  getAll() {
    return this.resources;
  }
}

const store = new ResourceStore();

const resourceForm = document.getElementById("resourceForm");
const titleInput = document.getElementById("titleInput");
const urlInput = document.getElementById("urlInput");
const subjectSelect = document.getElementById("subjectSelect");
const formErrorEl = document.getElementById("formError");
const shelfEl = document.getElementById("shelf");

function escapeHTML(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function readForm() {
  return {
    id: Date.now(),
    title: titleInput.value.trim(),
    url: urlInput.value.trim(),
    subject: subjectSelect.value
  };
}

function renderResources() {
  const items = store.getAll();

  if (items.length === 0) {
    shelfEl.innerHTML = `<p class="empty-state">No resources saved yet. Add one above!</p>`;
    return;
  }

  const cardsHTML = items
    .map((resource) => {
      const linkMarkup = resource.url
        ? `<a class="card-link" href="${escapeHTML(resource.url)}" target="_blank" rel="noopener noreferrer">Open Resource ↗</a>`
        : "";

      return `
        <article class="card">
          <div class="card-header">
            <span class="badge">${escapeHTML(resource.subject)}</span>
            <h3 class="card-title">${escapeHTML(resource.title)}</h3>
            ${linkMarkup}
          </div>
          <div class="card-actions">
            <button type="button" class="delete-btn" data-id="${resource.id}">Delete</button>
          </div>
        </article>
      `;
    })
    .join("");

  shelfEl.innerHTML = cardsHTML;
}

function deleteResource(id) {
  store.remove(id);
  renderResources();
}

resourceForm.addEventListener("submit", (event) => {
  event.preventDefault();

  const newResource = readForm();

  // Task 1: Validate title (3-60 chars trimmed) and subject
  const errorMessage = validateForm(newResource);
  if (errorMessage) {
    formErrorEl.textContent = errorMessage;
    return;
  }

  // Task 2: Reject case-insensitive duplicate (same title + same subject)
  if (store.isDuplicate(newResource.title, newResource.subject)) {
    formErrorEl.textContent = "Already on your shelf";
    return;
  }

  // Clear error on success
  formErrorEl.textContent = "";
  store.add(newResource);
  renderResources();

  resourceForm.reset();
  titleInput.focus();
});

shelfEl.addEventListener("click", (event) => {
  if (event.target.classList.contains("delete-btn")) {
    const id = Number(event.target.dataset.id);
    deleteResource(id);
  }
});

// Show damaged-data notice if corrupted localStorage was detected on load
if (store.wasDamaged) {
  formErrorEl.textContent = "Saved data was damaged; starting fresh";
}

renderResources();

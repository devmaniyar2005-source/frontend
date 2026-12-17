// Task 4: Data layer encapsulated in ResourceStore
class ResourceStore {
  constructor(storageKey = "resourceShelfData") {
    this.storageKey = storageKey;
    this.resources = this.loadResources();
  }

  loadResources() {
    const saved = localStorage.getItem(this.storageKey);
    return saved ? JSON.parse(saved) : [];
  }

  saveResources() {
    localStorage.setItem(this.storageKey, JSON.stringify(this.resources));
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

// Single store instance used by all UI functions
const store = new ResourceStore();

const resourceForm = document.getElementById("resourceForm");
const titleInput = document.getElementById("titleInput");
const urlInput = document.getElementById("urlInput");
const subjectSelect = document.getElementById("subjectSelect");
const shelfEl = document.getElementById("shelf");

// Escape text to keep template literal rendering safe
function escapeHTML(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

// Tasks 1 & 2: Read form values and return a new resource object with a unique numeric id
function readForm() {
  return {
    id: Date.now(),
    title: titleInput.value.trim(),
    url: urlInput.value.trim(),
    subject: subjectSelect.value
  };
}

// Task 3: Render cards using map() and template literals
function renderResources() {
  const items = store.getAll();

  if (items.length === 0) {
    shelfEl.innerHTML = `<p class="empty-state">No resources saved yet. Add one above!</p>`;
    return;
  }

  const cardsHTML = items
    .map(
      (resource) => `
      <article class="card">
        <div class="card-header">
          <span class="badge">${escapeHTML(resource.subject)}</span>
          <h3 class="card-title">${escapeHTML(resource.title)}</h3>
          <a class="card-link" href="${escapeHTML(resource.url)}" target="_blank" rel="noopener noreferrer">
            Open Resource ↗
          </a>
        </div>
        <div class="card-actions">
          <button type="button" class="delete-btn" data-id="${resource.id}">Delete</button>
        </div>
      </article>
    `
    )
    .join("");

  shelfEl.innerHTML = cardsHTML;
}

// Tasks 3 & 4: Remove resource via store and re-render
function deleteResource(id) {
  store.remove(id);
  renderResources();
}

// Form submit handler
resourceForm.addEventListener("submit", (event) => {
  event.preventDefault();

  const newResource = readForm();
  if (!newResource.title || !newResource.url) {
    return;
  }

  store.add(newResource);
  renderResources();

  resourceForm.reset();
  titleInput.focus();
});

// Task 3: Single delegated click listener on #shelf
shelfEl.addEventListener("click", (event) => {
  if (event.target.classList.contains("delete-btn")) {
    const id = Number(event.target.dataset.id);
    deleteResource(id);
  }
});

// Initial render on page load
renderResources();

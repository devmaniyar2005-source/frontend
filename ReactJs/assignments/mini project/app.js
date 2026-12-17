import { validateForm } from "./validate.js";
import { initTheme } from "./theme.js";

class ResourceStore {
  constructor(storageKey = "resourceShelfData") {
    this.storageKey = storageKey;
    this.wasDamaged = false;
    this.resources = this.loadResources();
  }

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

  findById(id) {
    return this.resources.find((item) => item.id === id);
  }

  // Ignores the current item's id when checking duplicates during an edit
  isDuplicate(title, subject, ignoreId = null) {
    const normalizedTitle = title.trim().toLowerCase();
    const normalizedSubject = subject.trim().toLowerCase();

    return this.resources.some(
      (item) =>
        item.id !== ignoreId &&
        item.title.trim().toLowerCase() === normalizedTitle &&
        item.subject.trim().toLowerCase() === normalizedSubject
    );
  }

  add(resource) {
    this.resources.push(resource);
    this.saveResources();
  }

  update(updatedResource) {
    this.resources = this.resources.map((item) =>
      item.id === updatedResource.id ? updatedResource : item
    );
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
const addBtn = document.getElementById("addBtn");
const formErrorEl = document.getElementById("formError");
const shelfEl = document.getElementById("shelf");
const themeToggleBtn = document.getElementById("themeToggle");

let editingId = null;

function escapeHTML(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

function readForm() {
  return {
    id: editingId !== null ? editingId : Date.now(),
    title: titleInput.value.trim(),
    url: urlInput.value.trim(),
    subject: subjectSelect.value
  };
}

function resetEditState() {
  editingId = null;
  addBtn.textContent = "Add";
  resourceForm.reset();
}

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
          <button type="button" class="edit-btn" data-id="${resource.id}">Edit</button>
          <button type="button" class="delete-btn" data-id="${resource.id}">Delete</button>
        </div>
      </article>
    `
    )
    .join("");

  shelfEl.innerHTML = cardsHTML;
}

function startEdit(id) {
  const resource = store.findById(id);
  if (!resource) {
    return;
  }

  titleInput.value = resource.title;
  urlInput.value = resource.url;
  subjectSelect.value = resource.subject;
  editingId = resource.id;
  addBtn.textContent = "Update";
  formErrorEl.textContent = "";
  titleInput.focus();
}

function deleteResource(id) {
  store.remove(id);

  if (editingId === id) {
    resetEditState();
  }

  renderResources();
}

resourceForm.addEventListener("submit", (event) => {
  event.preventDefault();

  const resourceData = readForm();

  const errorMessage = validateForm(resourceData);
  if (errorMessage) {
    formErrorEl.textContent = errorMessage;
    return;
  }

  if (store.isDuplicate(resourceData.title, resourceData.subject, editingId)) {
    formErrorEl.textContent = "Already on your shelf";
    return;
  }

  formErrorEl.textContent = "";

  if (editingId !== null) {
    store.update(resourceData);
  } else {
    store.add(resourceData);
  }

  resetEditState();
  renderResources();
  titleInput.focus();
});

// Single delegated click listener on #shelf handling both Edit and Delete
shelfEl.addEventListener("click", (event) => {
  if (event.target.classList.contains("edit-btn")) {
    const id = Number(event.target.dataset.id);
    startEdit(id);
    return;
  }

  if (event.target.classList.contains("delete-btn")) {
    const id = Number(event.target.dataset.id);
    deleteResource(id);
  }
});

initTheme(themeToggleBtn);

if (store.wasDamaged) {
  formErrorEl.textContent = "Saved data was damaged; starting fresh";
}

renderResources();

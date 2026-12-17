const THEME_STORAGE_KEY = "shelfTheme";

function updateButtonLabel(toggleBtn, isDark) {
  if (!toggleBtn) {
    return;
  }
  toggleBtn.textContent = isDark ? "Light Mode" : "Dark Mode";
}

export function toggleTheme(toggleBtn) {
  const isDark = document.body.classList.toggle("dark");
  localStorage.setItem(THEME_STORAGE_KEY, isDark ? "dark" : "light");
  updateButtonLabel(toggleBtn, isDark);
}

export function initTheme(toggleBtn) {
  const savedTheme = localStorage.getItem(THEME_STORAGE_KEY);
  const isDark = savedTheme === "dark";

  if (isDark) {
    document.body.classList.add("dark");
  } else {
    document.body.classList.remove("dark");
  }

  updateButtonLabel(toggleBtn, isDark);

  if (toggleBtn) {
    toggleBtn.addEventListener("click", () => toggleTheme(toggleBtn));
  }
}

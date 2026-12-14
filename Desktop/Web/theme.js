const root = document.documentElement;
const toggle = document.querySelector(".theme-toggle");
const themeColor = document.querySelector('meta[name="theme-color"]');
const themeKey = "portfolio-theme";
const allowedThemes = new Set(["light", "dark"]);
const colorScheme = window.matchMedia("(prefers-color-scheme: dark)");

function readSavedTheme() {
  try {
    const value = localStorage.getItem(themeKey);
    return allowedThemes.has(value) ? value : null;
  } catch {
    return null;
  }
}

function updateThemeButton(theme) {
  if (!toggle) return;
  const dark = theme === "dark";
  toggle.textContent = dark ? "Light mode" : "Dark mode";
  toggle.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
  toggle.setAttribute("aria-pressed", String(dark));
}

function applyTheme(theme, save = false) {
  const nextTheme = allowedThemes.has(theme) ? theme : "light";
  root.dataset.theme = nextTheme;

  if (themeColor) {
    themeColor.content = nextTheme === "dark" ? "#121918" : "#f5f4ef";
  }

  if (save) {
    try {
      localStorage.setItem(themeKey, nextTheme);
    } catch {
      // The theme still changes for this page if storage is unavailable.
    }
  }

  updateThemeButton(nextTheme);
}

const savedTheme = readSavedTheme();
let userSelectedTheme = savedTheme !== null;
applyTheme(savedTheme || (colorScheme.matches ? "dark" : "light"));

if (toggle) {
  toggle.addEventListener("click", () => {
    userSelectedTheme = true;
    const nextTheme = root.dataset.theme === "dark" ? "light" : "dark";
    applyTheme(nextTheme, true);
  });
}

if (typeof colorScheme.addEventListener === "function") {
  colorScheme.addEventListener("change", (event) => {
    if (!userSelectedTheme) applyTheme(event.matches ? "dark" : "light");
  });
}

const copyEmailButton = document.querySelector("[data-copy-email]");
const copyStatus = document.querySelector("#email-copy-status");

if (copyEmailButton && copyStatus) {
  copyEmailButton.addEventListener("click", async () => {
    const address = copyEmailButton.dataset.copyEmail;
    if (!address) return;

    try {
      await navigator.clipboard.writeText(address);
      copyStatus.textContent = "Copied " + address + " to clipboard.";
    } catch {
      copyStatus.textContent = "Copy was blocked. The email address is " + address + ".";
    }
  });
}

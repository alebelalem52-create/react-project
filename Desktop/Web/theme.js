const root = document.documentElement;
const toggle = document.querySelector(".theme-toggle");
const allowedThemes = new Set(["light", "dark"]);

function readSavedTheme() {
  try {
    const value = localStorage.getItem("portfolio-theme");
    return allowedThemes.has(value) ? value : null;
  } catch {
    return null;
  }
}

function isDarkMode() {
  if (root.dataset.theme) {
    return root.dataset.theme === "dark";
  }
  return window.matchMedia("(prefers-color-scheme: dark)").matches;
}

function updateThemeButton() {
  if (!toggle) return;
  const dark = isDarkMode();
  toggle.textContent = dark ? "Light mode" : "Dark mode";
  toggle.setAttribute("aria-label", dark ? "Switch to light mode" : "Switch to dark mode");
  toggle.setAttribute("aria-pressed", String(dark));
}

const savedTheme = readSavedTheme();
if (savedTheme) root.dataset.theme = savedTheme;

if (toggle) {
  toggle.addEventListener("click", () => {
    const nextTheme = isDarkMode() ? "light" : "dark";
    root.dataset.theme = nextTheme;
    try {
      localStorage.setItem("portfolio-theme", nextTheme);
    } catch {
      // The theme still changes for the current page if storage is unavailable.
    }
    updateThemeButton();
  });
}

updateThemeButton();

const copyEmailButton = document.querySelector("[data-copy-email]");
const copyStatus = document.querySelector("#email-copy-status");

if (copyEmailButton && copyStatus) {
  copyEmailButton.addEventListener("click", async () => {
    const address = copyEmailButton.dataset.copyEmail;
    if (!address) return;

    try {
      await navigator.clipboard.writeText(address);
      copyStatus.textContent = `Copied ${address} to clipboard.`;
    } catch {
      copyStatus.textContent = `Copy was blocked. The email address is ${address}.`;
    }
  });
}

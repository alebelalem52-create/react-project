const root = document.documentElement;
const toggle = document.querySelector(".theme-toggle");
const savedTheme = localStorage.getItem("portfolio-theme");

if (savedTheme) {
  root.dataset.theme = savedTheme;
}

function isDarkMode() {
  if (root.dataset.theme) {
    return root.dataset.theme === "dark";
  }
  return window.matchMedia("(prefers-color-scheme: dark)").matches;
}

function updateThemeButton() {
  const dark = isDarkMode();
  toggle.textContent = dark ? "Light mode" : "Dark mode";
  toggle.setAttribute(
    "aria-label",
    dark ? "Switch to light mode" : "Switch to dark mode",
  );
  toggle.setAttribute("aria-pressed", String(dark));
}

toggle.addEventListener("click", () => {
  const nextTheme = isDarkMode() ? "light" : "dark";
  root.dataset.theme = nextTheme;
  localStorage.setItem("portfolio-theme", nextTheme);
  updateThemeButton();
});

updateThemeButton();

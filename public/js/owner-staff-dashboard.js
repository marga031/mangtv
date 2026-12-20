const dashboard = document.querySelector(".dashboard");
const sidebar = document.getElementById("sidebar");
const sidebarCollapseToggle = document.getElementById("sidebarCollapseToggle");
const menuToggle = document.getElementById("menuToggle");
const themeToggle = document.getElementById("themeToggle");

function setTheme(theme, persist = true) {
    const isDark = theme === "dark";
    document.body.classList.toggle("dark", isDark);

    if (themeToggle) {
        themeToggle.innerHTML = `<i class="bi ${isDark ? "bi-sun" : "bi-moon-stars"}" aria-hidden="true"></i>`;
        themeToggle.setAttribute(
            "aria-label",
            `Switch to ${isDark ? "light" : "dark"} mode`,
        );
        themeToggle.setAttribute("aria-pressed", String(isDark));
    }

    if (persist) {
        try {
            localStorage.setItem("ownerTheme", theme);
        } catch {}
    }
}

function setSidebarCollapsed(isCollapsed, persist = true) {
    if (!dashboard || !sidebarCollapseToggle) {
        return;
    }

    dashboard.classList.toggle("sidebar-collapsed", isCollapsed);
    sidebarCollapseToggle.setAttribute("aria-expanded", String(!isCollapsed));

    const label = isCollapsed ? "Expand sidebar" : "Collapse sidebar";
    sidebarCollapseToggle.setAttribute("aria-label", label);
    sidebarCollapseToggle.setAttribute("title", label);

    if (persist) {
        try {
            localStorage.setItem("ownerSidebarCollapsed", String(isCollapsed));
        } catch {}
    }
}

let savedTheme = "light";
let savedSidebarState = "false";

try {
    savedTheme = localStorage.getItem("ownerTheme") || savedTheme;
    savedSidebarState =
        localStorage.getItem("ownerSidebarCollapsed") || savedSidebarState;
} catch {}

setTheme(savedTheme, false);
setSidebarCollapsed(savedSidebarState === "true", false);

themeToggle?.addEventListener("click", () => {
    const nextTheme = document.body.classList.contains("dark")
        ? "light"
        : "dark";
    setTheme(nextTheme);
});

sidebarCollapseToggle?.addEventListener("click", () => {
    const isCollapsed =
        dashboard?.classList.contains("sidebar-collapsed") ?? false;
    setSidebarCollapsed(!isCollapsed);
});

menuToggle?.addEventListener("click", () => {
    if (!sidebar) {
        return;
    }

    setMobileSidebarOpen(!sidebar.classList.contains("show"));
});

const mobileSidebarQuery = window.matchMedia("(max-width: 991px)");
const sidebarBackdrop = document.createElement("button");
sidebarBackdrop.type = "button";
sidebarBackdrop.className = "sidebar-backdrop";
sidebarBackdrop.setAttribute("aria-label", "Close navigation menu");
sidebarBackdrop.setAttribute("tabindex", "-1");
document.body.append(sidebarBackdrop);

function setMobileSidebarOpen(isOpen) {
    if (!sidebar || !menuToggle) return;

    sidebar.classList.toggle("show", isOpen);
    sidebar.inert = mobileSidebarQuery.matches && !isOpen;
    if (mainContent) mainContent.inert = mobileSidebarQuery.matches && isOpen;
    sidebarBackdrop.classList.toggle("visible", isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
    menuToggle.setAttribute(
        "aria-label",
        isOpen ? "Close navigation" : "Open navigation",
    );
    document.body.classList.toggle("navigation-open", isOpen);

    if (isOpen) {
        sidebar.querySelector("a.nav-item")?.focus();
    } else {
        menuToggle.focus();
    }
}

sidebarBackdrop.addEventListener("click", () => setMobileSidebarOpen(false));
sidebar?.querySelectorAll("a.nav-item").forEach((link) => {
    link.addEventListener("click", () => {
        if (mobileSidebarQuery.matches) setMobileSidebarOpen(false);
    });
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar?.classList.contains("show")) {
        setMobileSidebarOpen(false);
        return;
    }

    if (event.key !== "Tab" || !sidebar?.classList.contains("show")) {
        return;
    }

    const focusable = sidebar.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
    );
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
    }
});

mobileSidebarQuery.addEventListener("change", (event) => {
    setMobileSidebarOpen(false);
    sidebar.inert = event.matches;
});

if (sidebar) sidebar.inert = mobileSidebarQuery.matches;
const mainContent = document.querySelector(".main-content");
if (mainContent) mainContent.inert = false;

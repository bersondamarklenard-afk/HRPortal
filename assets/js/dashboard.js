const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("sidebarOverlay");
const menu = document.getElementById("menuButton");

if (menu && sidebar) {
    menu.addEventListener("click", () => {
        sidebar.classList.toggle("active");
        if (overlay) {
            overlay.classList.toggle("active");
        }
    });
}

if (overlay && sidebar) {
    overlay.addEventListener("click", () => {
        sidebar.classList.remove("active");
        overlay.classList.remove("active");
    });
}

// Workspace switch: brief busy state while redirecting.
document.querySelectorAll("[data-workspace-switch] form").forEach((form) => {
    form.addEventListener("submit", () => {
        const btn = form.querySelector("button[type='submit']");
        if (btn) {
            btn.disabled = true;
            btn.classList.add("is-switching");
        }
        form.closest("[data-workspace-switch]")?.classList.add("is-switching");
    });
});

const toggleButton = document.getElementById("toggleSidebar");
const sidebar = document.getElementById("sidebar");

if (toggleButton && sidebar) {
    toggleButton.addEventListener("click", function () {
        sidebar.classList.toggle("closed");
    });
}
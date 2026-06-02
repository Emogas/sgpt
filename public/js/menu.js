// ===================================================================
// MENU.JS - Controle do Menu Lateral (Standalone)
// ===================================================================

document.addEventListener("DOMContentLoaded", () => {
    const btn = document.getElementById("menuBtn") || document.querySelector(".menu-toggle");
    const sidebar = document.querySelector(".sidebar");
    const overlay = document.querySelector(".sidebar-overlay");
    
    if (!btn || !sidebar) {
        console.warn("Menu elements not found");
        return;
    }

    // Função de toggle standalone (não depende de Utils)
    function toggleSidebar() {
        sidebar.classList.toggle("open");
        
        // Gerenciar overlay
        if (!overlay) {
            const newOverlay = document.createElement('div');
            newOverlay.className = 'sidebar-overlay';
            newOverlay.onclick = toggleSidebar;
            document.body.appendChild(newOverlay);
            setTimeout(() => newOverlay.classList.add('visible'), 10);
        } else {
            overlay.classList.toggle('visible');
        }
    }

    // Event listener no botão
    btn.addEventListener("click", (e) => {
        e.preventDefault();
        toggleSidebar();
    });

    // Fechar ao clicar no overlay
    if (overlay) {
        overlay.addEventListener("click", toggleSidebar);
    }

    // Fechar sidebar ao clicar em links (UX: Ocultar automaticamente)
    sidebar.querySelectorAll(".nav-link").forEach(link => {
        link.addEventListener("click", () => {
            sidebar.classList.remove("open");
            const currentOverlay = document.querySelector(".sidebar-overlay");
            if (currentOverlay) currentOverlay.classList.remove("visible");
        });
    });

    console.log("✅ Menu lateral inicializado com sucesso!");
});

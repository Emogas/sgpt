<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bem-vindo | SGPT - IMTLA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/styles.min.css?v=1.1">
</head>
<body>
    <!-- Botão de alternância de tema -->
    <button class="theme-toggle-inicio" onclick="toggleTheme()" title="Alternar Tema">
        <span id="theme-icon">🌙</span>
    </button>

    <!-- Background Animation -->
    <div class="bg-animation">
        <img src="public/imagens/1.jpeg" class="bg-image" alt="">
        <img src="public/imagens/2.jpeg" class="bg-image" alt="">
        <img src="public/imagens/3.jpeg" class="bg-image" alt="">
        <img src="public/imagens/4.jpeg" class="bg-image" alt="">
    </div>

    <div class="login-container">
        <div class="welcome-card animate-fade-in">
            <img src="logo.PNG" class="welcome-logo" onerror="this.src='https://via.placeholder.com/120?text=LOGO'">
            
            <div class="institution-name">Luiza Andaluz Escola Técnica</div>
            <h1 class="system-title">SGPT</h1>
            <p class="welcome-text">Sistema de Gestão de Projectos Tecnológicos e Trabalhos Académicos. A excelência na gestão educacional.</p>

            <div class="action-area">
                <button class="btn btn-primary start-btn" onclick="window.location.href='login'">
                    <span>Aceder ao Sistema</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="M12 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>

            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon">⚡</div>
                    <span class="feature-text">Rápido</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">🛡️</div>
                    <span class="feature-text">Seguro</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">✨</div>
                    <span class="feature-text">Moderno</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ===================================================================
        // INICIALIZAÇÃO DO TEMA - Define modo escuro como padrão
        // ===================================================================
        
        /**
         * Inicializa o tema ao carregar a página
         * Se não houver preferência salva, usa modo escuro como padrão
         */
        function initTheme() {
            // Busca tema salvo no localStorage, padrão é 'dark'
            const savedTheme = localStorage.getItem('theme') || 'dark';
            
            // Aplica o tema ao documento
            document.documentElement.setAttribute('data-theme', savedTheme);
            
            // Atualiza o ícone do botão
            updateThemeIcon(savedTheme);
        }

        /**
         * Alterna entre modo claro e escuro
         */
        function toggleTheme() {
            // Obtém tema atual
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
            
            // Alterna para o tema oposto
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Aplica novo tema
            document.documentElement.setAttribute('data-theme', newTheme);
            
            // Salva preferência
            localStorage.setItem('theme', newTheme);
            
            // Atualiza ícone
            updateThemeIcon(newTheme);
        }

        /**
         * Atualiza o ícone do botão de tema
         * @param {string} theme - 'dark' ou 'light'
         */
        function updateThemeIcon(theme) {
            const icon = document.getElementById('theme-icon');
            // Lua para modo escuro, Sol para modo claro
            icon.textContent = theme === 'dark' ? '🌙' : '☀️';
        }

        // Inicializa tema ao carregar a página
        initTheme();
    </script>
</body>
</html>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A sair... | SGPT - IMTLA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/styles.min.css">
    <style>
        .welcome-card {
            background: var(--bg-card-glass);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            padding: 3rem;
            border-radius: 2rem;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: var(--shadow-glow);
        }

        .logout-icon {
            font-size: 3rem;
            color: var(--warning);
            margin-bottom: 1.5rem;
            animation: pulse 2s infinite;
        }

        .logout-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-main);
        }

        .logout-text {
            color: var(--text-muted);
            margin-bottom: 2rem;
        }

        .loader-bar {
            width: 100%;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
            overflow: hidden;
        }

        .loader-progress {
            width: 0%;
            height: 100%;
            background: var(--gradient-primary);
            border-radius: 4px;
            animation: progress 2s ease-in-out forwards;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes progress {
            0% { width: 0%; }
            100% { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="welcome-card animate-fade-in">
            <div class="logout-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </div>
            
            <h1 class="logout-title">A terminar sessão</h1>
            <p class="logout-text">Por favor aguarde enquanto encerramos a sua sessão de forma segura.</p>

            <div class="loader-bar">
                <div class="loader-progress"></div>
            </div>
        </div>
    </div>

    <script src="public/js/utils.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Clear Authentication Data
            localStorage.removeItem('sgpt_current_user');
            // Optional: Clear other session data if necessary
            // localStorage.clear(); 

            // Initialize theme for consistency during the short wait
            if (window.Utils && window.Utils.initTheme) {
                window.Utils.initTheme();
            }

            // Redirect after animation
            setTimeout(() => {
                window.location.href = 'inicio';
            }, 2000);
        });
    </script>
</body>
</html>

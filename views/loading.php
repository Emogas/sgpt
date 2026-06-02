<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A Carregar | SGPT</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="public/css/styles.min.css">
    <style>
        .loading-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: var(--bg-body);
        }

        .loader-ring {
            width: 80px;
            height: 80px;
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-left-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 2rem;
            box-shadow: 0 0 20px var(--primary-glow);
        }

        .loading-text {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            animation: pulse 2s infinite;
        }

        .loading-subtext {
            color: var(--text-muted);
            font-size: 1rem;
        }

        .tips-container {
            margin-top: 3rem;
            padding: 1.5rem;
            background: var(--bg-card-glass);
            border: 1px solid var(--glass-border);
            border-radius: 1rem;
            max-width: 400px;
            text-align: center;
            opacity: 0;
            animation: slideUp 0.5s ease-out 0.5s forwards;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes pulse {
            0% { opacity: 0.6; }
            50% { opacity: 1; }
            100% { opacity: 0.6; }
        }

        @keyframes slideUp {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body class="loading-body">
    <!-- Tela de Carregamento: Exibida durante transições de login -->
    <div class="loading-container">
        <!-- Animação do Spinner -->
        <div class="loader-ring"></div>
        <h2 class="loading-text">A Iniciar Sessão...</h2>
        <p class="loading-subtext">Estamos a preparar o seu ambiente de trabalho.</p>

        <div class="tips-container">
            <p id="tip-text" style="color: var(--text-muted); font-size: 0.9rem; font-style: italic;">
                "Dica: Mantenha os seus dados sempre atualizados."
            </p>
        </div>
    </div>

    <script src="public/js/utils.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Inicializa o tema (Claro/Escuro)
            if (window.Utils) window.Utils.initTheme();

            // Lógica de Dicas Aleatórias
            const tips = [
                "Dica: Pode alternar entre modo claro e escuro no seu perfil.",
                "Dica: Mantenha os seus projetos organizados por data.",
                "Dica: Consulte os seus avisos regularmente.",
                "Sabia que? O sistema ajusta a cor consoante o seu curso.",
                "A carregar módulos do sistema...",
                "A sincronizar dados..."
            ];
            const randomTip = tips[Math.floor(Math.random() * tips.length)];
            document.getElementById('tip-text').innerText = randomTip;

            // Obtém a URL de destino dos parâmetros
            const urlParams = new URLSearchParams(window.location.search);
            const target = urlParams.get('target') || 'index';

            // Simula tempo de carregamento antes de redirecionar
            // Randomiza ligeiramente entre 1.8s e 2.6s para realismo
            const loadingTime =  1800 + Math.random() * 800; 

            setTimeout(() => {
                window.location.href = target;
            }, loadingTime);
        });
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Saída | SGPT</title>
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
            max-width: 480px;
            width: 90%;
            box-shadow: var(--shadow-glow);
            animation: zoomIn 0.3s cubic-bezier(0.18, 0.89, 0.32, 1.28);
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            font-size: 2.5rem;
        }

        .confirm-title {
            font-size: 1.75rem;
            margin-bottom: 0.75rem;
            color: var(--text-main);
        }

        .confirm-text {
            color: var(--text-muted);
            margin-bottom: 2rem;
            font-size: 1rem;
            line-height: 1.5;
        }

        .btn-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .btn-cancel {
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-main);
        }
        
        .btn-confirm {
            background: var(--danger);
            color: white;
            border: none;
            box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.5);
        }

        .btn-confirm:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.4);
        }

        @keyframes zoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body>
    <!-- Container de Confirmação de Saída -->
    <div class="login-container">
        <!-- Cartão de Alerta -->
        <div class="welcome-card">
            <div class="icon-circle">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                    <line x1="12" y1="2" x2="12" y2="12"></line>
                </svg>
            </div>
            
            <h2 class="confirm-title">Deseja mesmo sair?</h2>
            <p class="confirm-text">A sua sessão será terminada e você retornará para a tela inicial. Certifique-se de ter salvo o seu trabalho.</p>

            <!-- Botões de Ação -->
            <div class="btn-group">
                <!-- Botão Cancelar: Retorna à página anterior -->
                <button class="btn btn-cancel" onclick="window.history.back()">
                    Cancelar
                </button>
                <!-- Botão Confirmar: Redireciona para logout -->
                <button class="btn btn-confirm" onclick="window.location.href='logout'">
                    Sim, Sair
                </button>
            </div>
        </div>
    </div>
    <script src="public/js/utils.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
             Utils.initTheme();
        });
    </script>
</body>
</html>

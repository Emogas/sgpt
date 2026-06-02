<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página Não Encontrada | SGPT - IMTLA</title>
    <link rel="stylesheet" href="public/css/styles.min.css?v=1.1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="flex items-center justify-center" style="min-height: 100vh; background: var(--bg-body);">
    
    <div class="card animate-fade-in" style="max-width: 600px; width: 90%; text-align: center; padding: 3rem;">
        <!-- Ícone de Erro -->
        <div style="font-size: 6rem; margin-bottom: 1.5rem; animation: pulse 2s ease-in-out infinite;">
            🔍
        </div>
        
        <!-- Título -->
        <h1 style="font-size: 3rem; margin-bottom: 1rem; color: var(--primary);">
            404
        </h1>
        
        <!-- Mensagem -->
        <h2 style="margin-bottom: 1rem;">Página Não Encontrada</h2>
        <p style="color: var(--text-muted); margin-bottom: 2rem; line-height: 1.6;">
            Desculpe, a página que você está procurando não existe ou foi movida.
            Verifique o endereço digitado ou volte à página inicial.
        </p>
        
        <!-- Ações -->
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="inicio" class="btn btn-primary">
                🏠 Página Inicial
            </a>
            <button onclick="history.back()" class="btn btn-outline">
                ← Voltar
            </button>
        </div>
        
        <!-- Informação Adicional -->
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border);">
            <p style="font-size: 0.875rem; color: var(--text-muted);">
                Se você acredita que isso é um erro, entre em contato com o suporte técnico.
            </p>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="public/js/utils.min.js"></script>
    <script>
        // Inicializa o tema
        Utils.initTheme();
    </script>
    
</body>
</html>

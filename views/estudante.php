<!DOCTYPE html>
<html lang="pt-AO">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do Estudante | SGPT - IMTLA</title>
    <link rel="stylesheet" href="public/css/styles.min.css?v=1.1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">


    <!-- Injeção de Sessão PHP para JS -->
    <script>
        const SESSION_USER = <?php echo json_encode($_SESSION['user'] ?? null); ?>;
        if (!SESSION_USER) window.location.href = 'login';
        window._csrfToken = "<?= \App\Core\CSRF::token() ?>";
    </script>
</head>

<body class="dashboard-body">

    <!-- Toast Notifications Container -->
    <div id="toast-container" style="position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; display: flex; flex-direction: column; gap: 0.5rem;"></div>





    <!-- Modal: Editar Projecto -->
    <div id="editProjectModal" class="modal-overlay" style="display: none;">
        <div class="card animate-slide-up" style="max-width: 700px; width: 90%; background: var(--bg-card); padding: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0;">Editar Detalhes do Projecto</h3>
                <button onclick="const m=document.getElementById('editProjectModal'); m.style.display='none'; m.classList.remove('open');" style="background: none; border: none; color: var(--text-main); font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <form id="editProjectForm" onsubmit="saveProjectDetails(event)">
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Área Tecnológica</label>
                    <input type="text" id="editProjArea" class="input-field" placeholder="Ex: Web / Mobile / IoT">
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Descrição / Resumo</label>
                    <textarea id="editProjDesc" class="input-field" rows="4" placeholder="Breve resumo do projecto..."></textarea>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Escopo</label>
                    <textarea id="editProjScope" class="input-field" rows="4" placeholder="O que o projecto abrange..."></textarea>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Objetivos</label>
                    <textarea id="editProjObj" class="input-field" rows="4" placeholder="Objectivos gerais e específicos..."></textarea>
                </div>
                <div style="text-align: right; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary">Guardar Alterações</button>
                </div>
            </form>
        </div>
    </div>

    <div class="dashboard-layout">
        <!-- Sidebar (Barra Lateral): Navegação principal para o Estudante -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-area">
                    <span class="logo-icon" style="font-size: 1.5rem; margin-right: 0.5rem;">🎓</span>
                    <h2 class="label" style="font-size: 1.1rem; font-weight: 800; margin: 0; color: var(--accent);">Portal Aluno</h2>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-link active" onclick="switchView('project')">
                    <span class="icon">🚀</span>
                    <span class="label">Meu Projecto</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('docs')">
                    <span class="icon">📄</span>
                    <span class="label">Documentos</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('schedule')">
                    <span class="icon">📅</span>
                    <span class="label">Cronograma</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('library')">
                    <span class="icon">🏛️</span>
                    <span class="label">Biblioteca Virtual</span>
                </a>
            </nav>

            <div class="sidebar-footer" style="padding: 1rem; border-top: 1px solid var(--border);">
                <a href="#" class="nav-link" id="logoutBtn" style="color: var(--danger);">
                    <span class="icon">🚪</span>
                    <span class="label">Sair do SGPT</span>
                </a>
            </div>
        </aside>

        <!-- Overlay para fechar sidebar no mobile -->
        <div class="sidebar-overlay"></div>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Cabeçalho: Saudação e Perfil -->
            <header class="header">
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <button class="menu-toggle" id="menuBtn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="header-title-area">
                        <h1 style="font-size: 1.25rem; margin-bottom: 0;">Área do Estudante</h1>
                    </div>
                </div>

                <div class="search-container">
                    <span class="search-icon">🔍</span>
                    <input type="text" class="search-input" placeholder="Pesquisar no meu projecto..." onkeyup="Utils.globalSearch(this.value)">
                </div>

                <div class="header-actions">
                    <!-- Notification Bell -->
                    <div class="notification-wrapper" id="notif-bell" title="Notificações">
                        <span style="font-size: 1.2rem;">🔔</span>
                        <span id="notif-count" class="notification-badge" style="display: none;">0</span>
                        
                        <div class="notification-dropdown shadow-lg" id="notif-dropdown">
                            <div class="notif-header">
                                <h4>Notificações</h4>
                                <button class="btn-text" onclick="Utils.markAllAsRead(SESSION_USER.id).then(()=>{Utils.renderNotifications(Utils.currentNotifFilter); Utils.updateNotifBadge();}); event.stopPropagation();" style="font-size: 0.75rem; color: var(--primary); background: none; border: none; cursor: pointer; font-weight: 600;">Limpar tudo</button>
                            </div>
                            <div class="notif-body" id="notif-body">
                                <!-- Carregado via JS -->
                            </div>
                            <div class="notif-footer">
                                <a href="javascript:void(0)" onclick="switchView('notifications'); document.getElementById('notif-dropdown').classList.remove('show'); event.stopPropagation();">Ver todas as notificações</a>
                            </div>
                        </div>
                    </div>
                    <button class="action-btn" onclick="switchView('settings')" title="Configurações">
                        <span>⚙️</span>
                    </button>
                    <button class="action-btn" onclick="Utils.toggleThemeModel()" title="Alternar Tema">
                        <span>🌗</span>
                    </button>
                    
                    <div class="user-profile-header">
                        <div style="text-align: right; line-height: 1.2; margin-right: 0.5rem;" class="hidden-mobile">
                            <div style="font-weight: 600; font-size: 0.85rem;" id="studentNameHeader">Estudante</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">Estudante</div>
                        </div>
                        <div class="avatar-sm" style="background: var(--accent);">E</div>
                    </div>
                </div>
            </header>

            <!-- VISÃO: PROJECTO (Detalhes do Projecto) -->
            <div id="view-project" class="view-section animate-fade-in">
                <div id="projectContent">
                    <!-- Content injected via JS -->
                </div>
            </div>

            <!-- VISÃO: DASHBOARD (Resumo) -->
            <div id="view-dashboard" class="view-section animate-fade-in hidden">
                <!-- Cartão de Status do Projecto -->
                <div class="card" style="margin-bottom: 2rem;">
                    <h3>Gestão de Documentos</h3>
                    <p style="margin-bottom: 1.5rem; color: var(--text-muted);">Faça upload dos relatórios de progresso.</p>
                    <div style="border: 2px dashed var(--border); padding: 3rem; text-align: center; border-radius: 1rem; cursor: pointer;">
                        <span style="font-size: 2rem;">📂</span>
                        <p>Arraste arquivos ou clique para fazer upload</p>
                    </div>
                </div>
            </div>

            <!-- VISÃO: DOCUMENTOS (Upload e Gestão de Documentos) -->
            <div id="view-docs" class="view-section hidden animate-fade-in">
                <div class="card" style="margin-bottom: 2rem;">
                    <h3>Gestão de Documentos</h3>
                    <p style="margin-bottom: 1.5rem; color: var(--text-muted);">Faça upload dos relatórios de progresso e documentos do projecto.</p>

                    <div style="margin-bottom: 1rem;">
                        <input type="file" id="fileInput" class="input-field" accept=".pdf,.doc,.docx,.zip,.rar" multiple>
                        <button class="btn btn-primary" onclick="uploadFile()" style="margin-top: 0.5rem;">📤 Enviar Arquivo</button>
                    </div>
                </div>

                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border);">
                        <h3>Arquivos Enviados</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Data</th>
                                <th>Tamanho</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="filesTableBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div> <!-- close table-container -->
            </div> <!-- close view-docs -->

            <!-- VIEW: NOTIFICATIONS -->
            <div id="view-notifications" class="view-section hidden animate-fade-in">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3>Suas Notificações</h3>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn btn-outline" onclick="markAllRead()">Marcar todas como lidas</button>
                            <button class="btn btn-outline" style="color: var(--danger, #ef4444); border-color: var(--danger, #ef4444);" onclick="clearNotificationHistory()" title="Limpar histórico de notificações">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4h6v2"></path></svg>
                                Limpar Histórico
                            </button>
                        </div>
                    </div>
                    <div id="notifications-list" style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <!-- JS Populated -->
                        <p style="color: var(--text-muted); text-align: center; padding: 2rem;">Nenhuma notificação.</p>
                    </div>
                </div>
            </div>

            <!-- VIEW: SCHEDULE -->
            <div id="view-schedule" class="view-section hidden animate-fade-in">
                <div class="card" style="margin-bottom: 2rem;">
                    <h3>Novo Item de Cronograma</h3>
                    <form id="scheduleForm" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                        <div class="input-group">
                            <label class="input-label">Fase / Tarefa</label>
                            <input type="text" id="schedTask" class="input-field" placeholder="Ex: Revisão Bibliográfica" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Início</label>
                            <input type="date" id="schedStart" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Fim</label>
                            <input type="date" id="schedEnd" class="input-field" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="height: 42px;">Adicionar</button>
                    </form>
                </div>

                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border);">
                        <h3>Cronograma do Projecto</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Tarefa</th>
                                <th>Início</th>
                                <th>Fim</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="scheduleTableBody">
                            <!-- JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: BIBLIOTECA VIRTUAL -->
            <div id="view-library" class="view-section hidden animate-fade-in">
                <div class="header-section mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h2>🏛️ Biblioteca Virtual</h2>
                        <p>Aceda a manuais, normas e projectos aprovados para apoiar a sua pesquisa.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openLibraryUploadModal()">+ Publicar Projecto (ZIP)</button>
                </div>

                <div class="library-filters mb-4">
                    <button class="btn btn-outline active" onclick="Utils.loadLibrary('all')">Todos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Projeto')">Projectos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('TCC')">TCC</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Trabalho')">Trabalhos</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Manual')">Manuais</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Norma')">Normas</button>
                    <button class="btn btn-outline" onclick="Utils.loadLibrary('Outro')">Outros</button>
                </div>

                <div id="library-grid" class="library-grid">
                    <!-- Carregado via JS -->
                </div>
            </div>

            <!-- VIEW: SETTINGS -->
            <div id="view-settings" class="view-section hidden">
                <div class="settings-layout">
                    <!-- Config Sidebar -->
                    <aside class="settings-sidebar-nav">
                        <div class="settings-sidebar-header">
                            <h3>Definições</h3>
                            <p>Configure a sua conta</p>
                        </div>
                        <nav class="settings-menu">
                            <a href="#" class="settings-menu-item active" onclick="switchSettingsTab('profile')">
                                <span class="icon">👤</span>
                                <div class="text-content">
                                    <span class="title">Perfil & Conta</span>
                                    <span class="desc">Dados pessoais</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('academic')">
                                <span class="icon">🎓</span>
                                <div class="text-content">
                                    <span class="title">Académico</span>
                                    <span class="desc">Curso e turma</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('security')">
                                <span class="icon">🔒</span>
                                <div class="text-content">
                                    <span class="title">Segurança</span>
                                    <span class="desc">Palavra-passe</span>
                                </div>
                            </a>
                        </nav>
                    </aside>

                    <!-- Config Content Pane -->
                    <main class="settings-content-pane">
                        <form id="settingsForm">
                            <!-- Perfil -->
                            <div class="settings-card active-tab" id="tab-profile">
                                <div class="card-header">
                                    <h3>👤 Perfil do Estudante</h3>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Nome Completo</label>
                                    <input type="text" id="set-name" class="input-field" required>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Email</label>
                                    <input type="email" id="set-email" class="input-field" required readonly>
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Salvar Perfil</button>
                                </div>
                            </div>

                            <!-- Académico -->
                            <div class="settings-card" id="tab-academic">
                                <div class="card-header">
                                    <h3>🎓 Informação Académica</h3>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Curso</label>
                                    <input type="text" id="set-course" class="input-field" disabled>
                                </div>
                                <p class="text-muted">Outros dados académicos são geridos pelo administrador.</p>
                            </div>

                            <!-- Segurança -->
                            <div class="settings-card" id="tab-security">
                                <div class="card-header">
                                    <h3>🔒 Segurança</h3>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Nova Palavra-passe</label>
                                    <input type="password" id="set-pass" class="input-field" placeholder="Mínimo 6 caracteres">
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Atualizar Palavra-passe</button>
                                </div>
                            </div>
                        </form>
                    </main>
                </div> <!-- close settings-layout -->
            </div> <!-- close view-settings -->
        </main>
    </div> <!-- close dashboard-layout -->

    <!-- Templates -->
    <template id="noProjectTemplate">
        <div class="card" style="text-align: center; padding: 3rem;">
            <div style="font-size: 3rem; margin-bottom: 1rem;">📝</div>
            <h2>Nenhum Projecto Encontrado</h2>
            <p style="margin-bottom: 2rem;">Você ainda não submeteu uma proposta de projecto. Inicie o processo agora.</p>
            <button class="btn btn-primary" onclick="showProposalForm()">+ Submeter Nova Proposta</button>
        </div>
    </template>

    <template id="proposalFormTemplate">
        <div class="card animate-fade-in">
            <h2 style="margin-bottom: 1.5rem;">Nova Proposta de Projecto</h2>
            <form id="proposalForm">
                <div class="input-group">
                    <label class="input-label">Título do Projecto</label>
                    <input type="text" id="propTitle" class="input-field" required>
                </div>
                <div class="input-group">
                    <label class="input-label">Descrição Resumida</label>
                    <textarea id="propDesc" class="input-field" rows="4" required></textarea>
                </div>
                <div class="input-group">
                    <label class="input-label">Curso</label>
                    <select id="propCourse" class="input-field" required>
                        <!-- Options generated -->
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn btn-outline" onclick="location.reload()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Submeter Proposta</button>
                </div>
            </form>
        </div>
    </template>

    <template id="activeProjectTemplate">
        <div class="card animate-fade-in" style="background: linear-gradient(145deg, var(--bg-card) 0%, rgba(99, 102, 241, 0.05) 100%);">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1.5rem;">
                <div>
                    <span class="badge badge-warning" id="projStatus">STATUS</span>
                    <h1 id="projTitle" style="margin-top: 0.5rem; font-size: 2rem;">Título do Projecto</h1>
                    <p id="projDesc">Descrição...</p>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-outline btn-sm" onclick="openEditProjectModal()">✏️ Editar Detalhes</button>
                    <button class="btn btn-outline btn-sm" onclick="downloadReport()">📄 Baixar PDF</button>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; border-top: 1px solid var(--border); padding-top: 1.5rem;">
                <div>
                    <h4 style="color: var(--text-muted); font-size: 0.875rem;">Orientador</h4>
                    <p id="projAdvisor" style="font-weight: 600;">A aguardar definição...</p>
                </div>
                <div>
                    <h4 style="color: var(--text-muted); font-size: 0.875rem;">Curso</h4>
                    <p id="projCourse">Curso...</p>
                </div>
            </div>

            <div style="margin-top: 2rem;">
                <div style="display: grid; gap: 1rem; margin-bottom: 2rem;">
                    <div>
                        <strong>Escopo:</strong>
                        <p id="projScope" class="text-muted"></p>
                    </div>
                    <div>
                        <strong>Objetivos:</strong>
                        <p id="projObj" class="text-muted"></p>
                    </div>
                </div>

                <h3>Plano de Trabalho</h3>
                <div class="kanban-board" id="kanbanBoard">
                    <div class="kanban-column" id="col-todo">
                        <h5>Pendente <span class="badge" id="count-todo">0</span></h5>
                        <div class="kanban-cards" id="cards-todo" ondrop="drop(event, 'todo')" ondragover="allowDrop(event)"></div>
                    </div>
                    <div class="kanban-column" id="col-doing">
                        <h5>Em Curso <span class="badge" id="count-doing">0</span></h5>
                        <div class="kanban-cards" id="cards-doing" ondrop="drop(event, 'doing')" ondragover="allowDrop(event)"></div>
                    </div>
                    <div class="kanban-column" id="col-done">
                        <h5>Concluído <span class="badge" id="count-done">0</span></h5>
                        <div class="kanban-cards" id="cards-done" ondrop="drop(event, 'done')" ondragover="allowDrop(event)"></div>
                    </div>
                </div>

                <div id="evalSection" class="hidden" style="margin-top: 2rem; padding: 1.5rem; background: var(--primary-glow); border-radius: var(--radius); border: 1px solid var(--primary);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3 style="margin: 0;">📊 Avaliação do Orientador</h3>
                        <div class="badge badge-primary" style="font-size: 1.2rem; padding: 0.5rem 1rem;">Nota: <span id="evalScore">0</span>/100</div>
                    </div>
                    
                    <div id="evalRubrics" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                        <!-- Rubrics go here -->
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <strong>Feedback do Professor:</strong>
                        <p id="evalFeedbackDisplay" class="text-muted" style="margin-top: 0.5rem; font-style: italic;"></p>
                    </div>

                    <div id="recommendationsSection" class="hidden" style="padding: 1rem; background: var(--bg-card); border-left: 4px solid var(--accent); border-radius: 0 0.5rem 0.5rem 0;">
                        <strong style="color: var(--accent);">📌 Recomendações de Melhoria:</strong>
                        <p id="evalRecommendationsDisplay" style="margin-top: 0.5rem;"></p>
                    </div>
                </div>

                <h3 style="margin-top: 2rem;">Feedback & Comunicação</h3>
                <div id="projFeedback" style="margin-top: 1rem; background: rgba(0,0,0,0.05); padding: 1rem; border-radius: 0.5rem; max-height: 300px; overflow-y: auto;">
                    <!-- Comments injected via API -->
                    <p class="text-muted">Carregando comentários...</p>
                </div>
                <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                    <input type="text" id="newComment" class="input-field" placeholder="Escreva uma mensagem...">
                    <button class="btn btn-primary" onclick="sendComment()">Enviar</button>
                </div>
            </div>
        </div>
    </template>

    <!-- Scripts do Sistema -->
    <script src="public/js/data.js?v=1.1"></script>
    <script src="public/js/utils.min.js?v=1.1"></script>
    <script>
        // ===================================================================
        // FUNÇÕES GLOBAIS (Disponíveis antes do DOMContentLoaded)
        // ===================================================================

        /**
         * Alterna entre diferentes views/seções do dashboard
         */
        window.switchView = function(viewName) {
            document.querySelectorAll('.view-section').forEach(el => el.classList.add('hidden'));
            const target = document.getElementById(`view-${viewName}`);
            if (target) {
                target.classList.remove('hidden');
            } else {
                console.warn(`View "view-${viewName}" não encontrada`);
            }

            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
                const onclick = link.getAttribute('onclick');
                if (onclick && onclick.includes(viewName)) {
                    link.classList.add('active');
                }
            });

            if (viewName === 'project') {
                if (typeof loadProjectData === 'function') loadProjectData();
            } else if (viewName === 'notifications') {
                if (typeof loadNotifications === 'function') loadNotifications();
            } else if (viewName === 'library') {
                Utils.loadLibrary();
            }
        };

        window.openEditProjectModal = function() {
            const modal = document.getElementById('editProjectModal');
            if (window.currentProject) {
                document.getElementById('editProjArea').value = window.currentProject.area || '';
                document.getElementById('editProjDesc').value = window.currentProject.description || '';
                document.getElementById('editProjScope').value = window.currentProject.scope || '';
                document.getElementById('editProjObj').value = window.currentProject.objectives || '';
            }
            modal.classList.add('open');
            modal.style.display = 'flex'; // Mantemos o flex para centralização se necessário
        };

        // Initialize form listener after DOM content loaded inside the script tag or here
        // I will place it inside the DOMContentLoaded later or keep it global if IDs are unique.
        window.saveProjectDetails = async function(e) {
            if(e) e.preventDefault();
            if (!window.currentProject) return;

            const updatedData = {
                id: window.currentProject.id,
                title: window.currentProject.title,
                area: document.getElementById('editProjArea').value,
                description: document.getElementById('editProjDesc').value,
                scope: document.getElementById('editProjScope').value,
                objectives: document.getElementById('editProjObj').value,
                techStack: window.currentProject.techStack || ''
            };

            const result = await Utils.postData('api/project/save', updatedData);
            if (result && result.success) {
                Utils.showToast("Detalhes do projecto actualizados!");
                const m = document.getElementById('editProjectModal');
                m.style.display = 'none';
                m.classList.remove('open');
                if (typeof loadProjectData === 'function') loadProjectData();
            } else {
                Utils.showToast("Erro ao guardar alterações.", "error");
            }
        };

        document.addEventListener("DOMContentLoaded", async () => {
            Utils.init();
            // --- AUTH CHECK (validates session and role) ---
            Utils.checkAuth('estudante');

            const user = Utils.getCurrentUser();
            if (!user) return;

            // Wire up logout button
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    Utils.logout();
                });
            }

            // Populate user info in header
            const nameEl = document.getElementById('studentNameHeader');
            if (nameEl) nameEl.textContent = user.name || 'Estudante';
            const avatarEl = document.getElementById('user-avatar');
            if (avatarEl) avatarEl.textContent = (user.name || 'E')[0].toUpperCase();

            // --- Data Loaders ---
        window.loadProjectData = async function() {
            const projects = await Utils.fetchData('api/projects');
            if (!projects) return;

            const user = Utils.getCurrentUser();
            if (!user) return;

            // Encontrar projeto onde o usuário é o dono (studentId) ou membro do grupo (memberStudentId)
            const myProject = projects.find(p => {
                const isOwner = parseInt(p.studentId) === parseInt(user.id);
                const isMember = p.memberIds && p.memberIds.split(',').map(id => parseInt(id.trim())).includes(parseInt(user.id));
                return isOwner || isMember;
            });

            if (myProject) {
                renderProject(myProject);
            } else {
                renderNoProject();
            }
        };

        window.loadDashboard = async function() {
            await window.loadProjectData();
            await loadNotifications();
            await loadSchedule();
            await loadSettings();
            loadFiles();
        };
            

            // --- Schedule Form (must be inside DOMContentLoaded) ---
            document.getElementById('scheduleForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const projects = await Utils.fetchData('api/projects') || [];
                const user = Utils.getCurrentUser();
                const myProject = projects.find(p => {
                    const isOwner = parseInt(p.studentId) === parseInt(user.id);
                    const isMember = p.memberIds && p.memberIds.split(',').map(id => parseInt(id.trim())).includes(parseInt(user.id));
                    return isOwner || isMember;
                });

                if (!myProject) {
                    Utils.showToast("Crie um projecto antes de definir cronograma!", "error");
                    return;
                }

                const title = document.getElementById('schedTask').value;
                const startDate = document.getElementById('schedStart').value;
                const deadline = document.getElementById('schedEnd').value;

                const taskData = {
                    projectId: myProject.id,
                    title: title,
                    startDate: startDate,
                    deadline: deadline,
                    status: 'todo',
                    priority: 'medium'
                };

                const result = await Utils.postData('api/task/save', taskData);
                if (result && result.success) {
                    Utils.showToast("Item adicionado ao cronograma e plano de trabalho!");
                    document.getElementById('scheduleForm').reset();
                    loadSchedule();
                    // If we are in project view, refresh tasks too
                    if (window.currentProjectId === myProject.id) loadProjectTasks(myProject.id);
                } else {
                    Utils.showToast(result.message || "Erro ao salvar item.", "error");
                }
            });

            // --- Settings Form (must be inside DOMContentLoaded) ---
            document.getElementById('settingsForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const currentUser = Utils.getCurrentUser();

                const updateData = {
                    id: currentUser.id,
                    name: document.getElementById('set-name').value,
                    email: document.getElementById('set-email').value,
                    role: currentUser.role
                };

                const newPass = document.getElementById('set-pass').value;
                if (newPass) updateData.password = newPass;

                const result = await Utils.postData('api/settings/profile/save', updateData);
                if (result && result.success) {
                    Utils.showToast("Configurações salvas com sucesso!");
                    document.getElementById('studentName').textContent = updateData.name;
                    // Reload page to refresh server session data
                    setTimeout(() => window.location.reload(), 1500);
                }
            });

            loadDashboard();
        });

        function renderNoProject() {
            const template = document.getElementById('noProjectTemplate');
            const content = document.getElementById('projectContent');
            content.innerHTML = '';
            content.appendChild(template.content.cloneNode(true));
        }

        function renderProject(project) {
            const template = document.getElementById('activeProjectTemplate');
            const content = document.getElementById('projectContent');
            content.innerHTML = '';

            const clone = template.content.cloneNode(true);
            clone.getElementById('projTitle').textContent = project.title;
            clone.getElementById('projDesc').textContent = project.description;
            clone.getElementById('projStatus').textContent = project.status;
            clone.getElementById('projScope').textContent = project.scope || 'Não definido.';
            clone.getElementById('projObj').textContent = project.objectives || 'Não definidos.';

            if (project.advisorName) clone.getElementById('projAdvisor').textContent = project.advisorName;
            if (project.courseName) clone.getElementById('projCourse').textContent = project.courseName;

            // Render Evaluation if exists
            if (project.evaluation) {
                const ev = project.evaluation;
                const evalSec = clone.getElementById('evalSection');
                if (evalSec) {
                    evalSec.classList.remove('hidden');
                    clone.getElementById('evalScore').textContent = ev.score || 0;
                    clone.getElementById('evalFeedbackDisplay').textContent = ev.feedback || 'Sem observações adicionais.';
                    
                    if (ev.recommendations) {
                        clone.getElementById('recommendationsSection').classList.remove('hidden');
                        clone.getElementById('evalRecommendationsDisplay').textContent = ev.recommendations;
                    }

                    if (ev.rubrics) {
                        const rubricsCont = clone.getElementById('evalRubrics');
                        rubricsCont.innerHTML = ev.rubrics.map(r => `
                            <div style="padding: 0.5rem; background: rgba(0,0,0,0.05); border-radius: 0.25rem;">
                                <small style="display: block; color: var(--text-muted);">${r.criterion}</small>
                                <strong>${r.score}/${r.max_score}</strong>
                            </div>
                        `).join('');
                    }
                }
            }

            content.appendChild(clone);
            
            // Load Dynamic Data
            window.currentProject = project;
            window.currentProjectId = project.id;
            loadProjectTasks(project.id);
            loadProjectComments(project.id);
        }

        // KANBAN (Fase 3)
        window.allowDrop = function(ev) { ev.preventDefault(); };
        window.drag = function(ev) { ev.dataTransfer.setData("taskId", ev.target.id.replace('task-', '')); };
        window.drop = async function(ev, newStatus) {
            ev.preventDefault();
            const taskId = ev.dataTransfer.getData("taskId");
            const result = await Utils.postData('api/task/status/update', { id: taskId, status: newStatus });
            if (result && result.success) loadProjectTasks(window.currentProjectId);
        };

        async function loadProjectTasks(projectId) {
            const columns = {
                todo: document.getElementById('cards-todo'),
                doing: document.getElementById('cards-doing'),
                done: document.getElementById('cards-done')
            };
            if (!columns.todo) return; // Not in project view

            Object.values(columns).forEach(c => c.innerHTML = '');
            const tasks = await Utils.fetchData(`api/tasks?projectId=${projectId}`) || [];
            const counts = { todo: 0, doing: 0, done: 0 };

            tasks.forEach(t => {
                const status = t.status || 'todo';
                counts[status]++;
                const card = document.createElement('div');
                card.className = `kanban-card priority-${t.priority || 'medium'}`;
                card.id = `task-${t.id}`;
                card.draggable = true;
                card.ondragstart = window.drag;
                card.onclick = () => Utils.showTaskHistory(t.id);
                card.innerHTML = `
                    <h6>${t.title}</h6>
                    <div class="meta">
                        <span>📅 ${t.deadline || 'S/D'}</span>
                    </div>
                `;
                if (columns[status]) columns[status].appendChild(card);
            });

            document.getElementById('count-todo').textContent = counts.todo;
            document.getElementById('count-doing').textContent = counts.doing;
            document.getElementById('count-done').textContent = counts.done;
        }

        async function loadProjectComments(projectId) {
            const container = document.getElementById('projFeedback');
            const comments = await Utils.fetchData(`api/comments?projectId=${projectId}`) || [];
            
            if (comments.length === 0) {
                container.innerHTML = '<p class="text-muted">Sem mensagens.</p>';
                return;
            }
            
            container.innerHTML = comments.map(c => `
                <div style="margin-bottom:0.5rem; padding:0.5rem; background:var(--bg-card); border-radius:var(--radius);">
                     <strong>${c.authorName}:</strong> <span>${c.body}</span>
                     <div style="font-size: 0.7rem; color: var(--text-muted); text-align: right;">${c.created_at}</div>
                </div>
            `).join('');
        }

        window.toggleTask = async function(taskId, currentStatus) {
            const newStatus = currentStatus === 'done' ? 'todo' : 'done';
            const result = await Utils.postData('api/task/status/update', {
                id: taskId,
                status: newStatus
            });
            if (result && result.success) {
                Utils.showToast("Estado da tarefa atualizado!");
                if (window.currentProjectId) loadProjectTasks(window.currentProjectId);
            }
        };

        window.sendComment = async function() {
            const text = document.getElementById('newComment').value;
            if (!text.trim() || !window.currentProjectId) return;

            const res = await Utils.postData('api/comment/save', {
                projectId: window.currentProjectId,
                body: text
            });
            
            if (res && res.success) {
                document.getElementById('newComment').value = '';
                Utils.showToast("Mensagem enviada!");
                loadProjectComments(window.currentProjectId);
            }
        };

        window.downloadReport = function() {
            if (!window.currentProjectId) return;
            Utils.showToast("Gerando relatório PDF...", "info");
            window.location.href = `api/project/report?projectId=${window.currentProjectId}`;
        };

        window.showProposalForm = async function() {
            const template = document.getElementById('proposalFormTemplate');
            const content = document.getElementById('projectContent');
            content.innerHTML = '';
            const clone = template.content.cloneNode(true);

            // Populate Courses
            const select = clone.getElementById('propCourse');
            let allCourses = await Utils.fetchData('api/courses') || [];
            allCourses.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                select.appendChild(opt);
            });

            // Handle Submit
            clone.getElementById('proposalForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const title = document.getElementById('propTitle').value;
                const desc = document.getElementById('propDesc').value;
                const courseId = parseInt(document.getElementById('propCourse').value);
                const user = Utils.getCurrentUser();

                const newProject = {
                    title,
                    description: desc,
                    status: 'Pendente',
                    studentId: user.id,
                    advisorId: null,
                    courseId
                };

                const result = await Utils.postData('api/project/save', newProject);
                if (result && result.success) {
                    alert('Proposta submetida com sucesso! Aguarde aprovação.');
                    loadDashboard();
                }
            });

            content.appendChild(clone);
        }

        // Schedule Logic — moved inside DOMContentLoaded (see below)

        async function loadSchedule() {
            const projects = await Utils.fetchData('api/projects') || [];
            const user = Utils.getCurrentUser();
            const myProject = projects.find(p => {
                const isOwner = parseInt(p.studentId) === parseInt(user.id);
                const isMember = p.memberIds && p.memberIds.split(',').map(id => parseInt(id.trim())).includes(parseInt(user.id));
                return isOwner || isMember;
            });
            
            const tbody = document.getElementById('scheduleTableBody');
            tbody.innerHTML = '';

            if (myProject) {
                const tasks = await Utils.fetchData(`api/tasks?projectId=${myProject.id}`) || [];
                // Only show tasks that have at least one date defined
                const scheduleTasks = tasks.filter(t => t.startDate || t.deadline);

                if (scheduleTasks.length > 0) {
                    scheduleTasks.forEach(s => {
                        const tr = document.createElement('tr');
                        const statusLabel = s.status === 'done' ? 'Concluído' : (s.status === 'doing' ? 'Em Curso' : 'Pendente');
                        const statusClass = s.status === 'done' ? 'badge-success' : (s.status === 'doing' ? 'badge-primary' : 'badge-warning');
                        
                        tr.innerHTML = `
                            <td>${s.title}</td>
                            <td>${s.startDate || '-'}</td>
                            <td>${s.deadline || '-'}</td>
                            <td><span class="badge ${statusClass}">${statusLabel}</span></td>
                        `;
                        tbody.appendChild(tr);
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Nenhum item definido no cronograma.</td></tr>';
                }
            } else {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Nenhum projecto encontrado.</td></tr>';
            }
        }

        // --- FILE UPLOAD/DOWNLOAD LOGIC ---
        window.uploadFile = async function() {
            const fileInput = document.getElementById('fileInput');
            if (!fileInput.files.length || !window.currentProjectId) {
                Utils.showToast("Selecione um arquivo e verifique se possui projecto ativo.", "warning");
                return;
            }
            
            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            formData.append('projectId', window.currentProjectId);
            
            try {
                const res = await fetch('api/document/upload', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': window._csrfToken },
                    body: formData
                }).then(r => r.json());
                
                if (res.success) {
                    Utils.showToast('Arquivo enviado com sucesso!');
                    fileInput.value = '';
                    loadFiles();
                } else {
                    Utils.showToast(res.error || 'Erro no upload', 'error');
                }
            } catch (e) {
                Utils.showToast('Erro ao enviar', 'error');
            }
        };

        async function loadNotifications() {
            const user = Utils.getCurrentUser();
            if (!user) return;

            const notifs = await Utils.getNotifications(user.id);
            const list = document.getElementById('notifications-list');
            const badge = document.getElementById('notif-count');

            if (!list) return;
            list.innerHTML = '';

            const unread = notifs.filter(n => !n.is_read).length;
            if (badge) {
                badge.textContent = unread;
                badge.style.display = unread > 0 ? 'flex' : 'none';
            }

            if (notifs.length === 0) {
                list.innerHTML = '<p class="text-muted" style="text-align: center; padding: 1rem;">Nenhuma notificação.</p>';
                return;
            }

            const escapeHtml = (unsafe) => {
                return (unsafe || '').toString()
                     .replace(/&/g, "&amp;")
                     .replace(/</g, "&lt;")
                     .replace(/>/g, "&gt;")
                     .replace(/"/g, "&quot;")
                     .replace(/'/g, "&#039;");
            };

            notifs.forEach(n => {
                const el = document.createElement('div');
                el.className = `card ${n.is_read ? '' : 'glass-panel'}`;
                el.style.padding = '1rem';
                el.style.marginBottom = '1rem';
                el.style.borderLeft = `4px solid var(--${n.type || 'primary'})`;
                el.innerHTML = `
                    <div style="display: flex; justify-content: space-between;">
                        <strong>${escapeHtml(n.title)}</strong>
                        <small class="text-muted">${escapeHtml(new Date(n.date).toLocaleDateString())}</small>
                    </div>
                    <p style="margin-top: 0.5rem; font-size: 0.9rem;">${escapeHtml(n.message)}</p>
                `;
                list.appendChild(el);
            });
        }

        window.markAllRead = async function() {
            const user = Utils.getCurrentUser();
            await Utils.markAllAsRead(user.id);
            await loadNotifications();
            Utils.showToast("Todas as notificações marcadas como lidas.");
        };

        window.clearNotificationHistory = async function() {
            if (!confirm('Tem a certeza que deseja limpar todo o histórico de notificações? Esta ação não pode ser revertida.')) return;
            const result = await Utils.clearNotifications();
            if (result && result.success) {
                await loadNotifications();
                // Also refresh the topbar badge
                const user = Utils.getCurrentUser();
                if (user) Utils.loadNotifications(user.id);
                Utils.showToast('Histórico de notificações limpo com sucesso.');
            } else {
                Utils.showToast('Erro ao limpar o histórico.', 'error');
            }
        };

        async function loadFiles() {
            if (!window.currentProjectId) return;
            const tbody = document.getElementById('filesTableBody');
            const docs = await Utils.fetchData(`api/documents?projectId=${window.currentProjectId}`) || [];
            
            if (docs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Nenhum documento anexado.</td></tr>';
                return;
            }
            
            tbody.innerHTML = docs.map(d => `
                <tr>
                    <td>${d.original_name}</td>
                    <td>${d.uploaded_at}</td>
                    <td>${Math.round(d.size / 1024)} KB</td>
                    <td><a href="api/document/download?id=${d.id}" class="btn btn-outline btn-sm" target="_blank">Baixar</a></td>
                </tr>
            `).join('');
        }

        window.loadSettings = async function() {
            const user = Utils.getCurrentUser();
            if (!user) return;

            document.getElementById('set-name').value = user.name;
            document.getElementById('set-email').value = user.email;

            const courses = await Utils.fetchData('api/courses') || [];
            let courseName = "Não definido";
            if (user.cursoId) {
                const c = courses.find(co => co.id === user.cursoId);
                if (c) courseName = c.name;
            }
            document.getElementById('set-course').value = courseName;
        };

        window.switchSettingsTab = function(tabId) {
            // Update menu
            document.querySelectorAll('.settings-menu-item').forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('onclick').includes(`'${tabId}'`)) {
                    item.classList.add('active');
                }
            });

            // Update panels
            document.querySelectorAll('.settings-card').forEach(panel => {
                panel.classList.remove('active-tab');
            });

            const target = document.getElementById(`tab-${tabId}`);
            if (target) {
                target.classList.add('active-tab');
            }
        };

        window.openLibraryUploadModal = function() {
            const modal = document.getElementById('libraryUploadModal');
            if (modal) {
                modal.style.display = 'flex';
                modal.classList.add('open');
            }
        };

        window.closeLibraryModal = function() {
            const modal = document.getElementById('libraryUploadModal');
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('open');
                const form = document.getElementById('libraryForm');
                if (form) form.reset();
            }
        };

        window.handleLibraryUpload = async function(e) {
            if (e) e.preventDefault();
            
            const fileInput = document.getElementById('libFile');
            const titleInput = document.getElementById('libTitle');
            const descInput = document.getElementById('libDescription');
            const catInput = document.getElementById('libCategory');

            if (!fileInput.files.length) {
                Utils.showToast("Selecione um arquivo", "warning");
                return;
            }

            const file = fileInput.files[0];
            const category = catInput.value;
            if (category === 'Projeto' && !fileInput.files[0].name.toLowerCase().endsWith('.zip')) {
                Utils.showToast("A categoria Projectos apenas aceita ficheiros no formato ZIP.", "error");
                return;
            }

            const formData = new FormData();
            formData.append('file', file);
            formData.append('title', titleInput.value);
            formData.append('description', descInput.value);
            formData.append('category', catInput.value);
            const vis = document.getElementById('libVisibility');
            if (vis) formData.append('visibility', vis.value);
            const pId = document.getElementById('libProjectId');
            if (pId && pId.value) formData.append('projectId', pId.value);
            formData.append('_token', window._csrfToken);
            formData.append('_token', window._csrfToken);

            try {
                Utils.showToast("A publicar...", "info");
                const response = await fetch('api/library/upload', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': window._csrfToken
                    },
                    body: formData
                }).then(r => r.json());

                if (response.success) {
                    Utils.showToast("Projecto publicado com sucesso!");
                    closeLibraryModal();
                    Utils.loadLibrary();
                } else {
                    Utils.showToast(response.message || "Erro ao publicar", "error");
                }
            } catch (error) {
                console.error("Library upload error:", error);
                Utils.showToast("Erro de conexão ao publicar", "error");
            }
        };
    </script>

    <!-- MODAL: UPLOAD BIBLIOTECA (Estudante) -->
    <div id="libraryUploadModal" class="modal-overlay" style="display: none;">
        <div class="modal" style="max-width: 500px; padding: 2rem; background: var(--bg-card); border-radius: var(--radius);">
            <h3>Publicar Projecto (ZIP) na Biblioteca</h3>
            <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1.5rem;">Como estudante, você pode publicar o seu projecto final no formato ZIP. Este ficheiro estará protegido e só poderá ser acedido por si e pela administração.</p>
            <form id="libraryForm" onsubmit="handleLibraryUpload(event)">
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Categoria</label>
                    <select id="libCategory" class="input-field" required>
                        <option value="Projeto">Projecto</option>
                        <option value="TCC">Trabalho de Conclusão de Curso (TCC)</option>
                        <option value="Trabalho">Trabalho Académico</option>
                    </select>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Título do Projecto</label>
                    <input type="text" id="libTitle" class="input-field" placeholder="Ex: Sistema de Gestão Escolar" required>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Descrição / Resumo</label>
                    <textarea id="libDescription" class="input-field" rows="3" placeholder="Breve descrição do projecto..." required></textarea>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Visibilidade</label>
                    <select id="libVisibility" class="input-field" required>
                        <option value="group">Apenas Grupo (Requer Projecto Associado)</option>
                        <option value="advisor">Grupo + Orientador (Requer Projecto Associado)</option>
                        <option value="public" selected>Público (Sujeito a aprovação)</option>
                    </select>
                </div>
                <div class="input-group" style="margin-bottom: 1rem;">
                    <label class="input-label">Projecto Associado (Opcional)</label>
                    <select id="libProjectId" class="input-field">
                        <option value="">Nenhum</option>
                    </select>
                </div>
                <div class="input-group" style="margin-bottom: 1.5rem;">
                    <label class="input-label">Ficheiro do Projecto (.ZIP)</label>
                    <input type="file" id="libFile" class="input-field" accept=".zip" required>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" class="btn btn-outline" onclick="closeLibraryModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Publicar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="public/js/menu.js"></script>
</body>

</html>
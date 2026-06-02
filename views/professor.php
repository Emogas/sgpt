<!DOCTYPE html>
<html lang="pt-AO">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do Professor | SGPT - IMTLA</title>
    <link rel="stylesheet" href="public/css/styles.min.css?v=1.1">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdn.dhtmlx.com/gantt/edge/dhtmlxgantt.css">
    <script src="https://cdn.dhtmlx.com/gantt/edge/dhtmlxgantt.js"></script>


    <!-- Injeção de Sessão PHP para JS -->
    <script>
        const SESSION_USER = <?php echo json_encode($_SESSION['user'] ?? null); ?>;
        if (!SESSION_USER) window.location.href = 'login';
        window._csrfToken = "<?= \App\Core\CSRF::token() ?>";
    </script>
</head>

<body class="dashboard-body">

    <div class="dashboard-layout">

        <!-- Sidebar (Barra Lateral): Navegação principal para o Professor -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-area">
                    <span class="logo-icon" style="font-size: 1.5rem; margin-right: 0.5rem;">👨‍🏫</span>
                    <h2 class="label" style="font-size: 1.1rem; font-weight: 800; margin: 0; color: var(--success);">Portal Docente</h2>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-link active" onclick="switchView('dashboard')">
                    <span class="icon">📊</span>
                    <span class="label">Resumo</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('projects')">
                    <span class="icon">🚀</span>
                    <span class="label">Meus Projectos</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('evaluations')">
                    <span class="icon">📝</span>
                    <span class="label">Avaliações</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('library')">
                    <span class="icon">🏛️</span>
                    <span class="label">Biblioteca Virtual</span>
                </a>
            </nav>

            <div class="sidebar-footer" style="padding: 1rem; border-top: 1px solid var(--border);">
                <a href="#" class="nav-link" id="logoutBtn" style="color: var(--danger);">
                    <span class="icon">🚪</span>
                    <span class="label">Sair do Portal</span>
                </a>
            </div>
        </aside>

        <!-- Overlay para fechar sidebar no mobile -->
        <div class="sidebar-overlay"></div>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Cabeçalho: Título e Perfil -->
            <header class="header">
                <div class="header-left">
                    <button class="menu-toggle" id="menuBtn" title="Menu Lateral">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    <div class="header-title-area">
                        <h1>Pedagógico</h1>
                    </div>
                </div>

                <div class="search-container">
                    <span class="search-icon">🔍</span>
                    <input type="text" class="search-input" placeholder="Pesquisar projectos ou orientandos..." onkeyup="Utils.globalSearch(this.value)">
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
                    
                    <div class="user-profile-header dropdown">
                        <div class="user-info-text hidden-mobile">
                            <span class="user-name" id="profNameHeader">Professor</span>
                            <span class="user-role">Docente</span>
                        </div>
                        <div class="avatar-sm" style="background: var(--success);">P</div>
                    </div>
                </div>
            </header>

            <!-- VISÃO: DASHBOARD (Resumo) -->
            <div id="view-dashboard" class="view-section animate-fade-in">
                <!-- Grade de Estatísticas -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-label">Projectos sob Orientação</span>
                        <span class="stat-value" id="totalMentoring">0</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-label">Defesas Agendadas</span>
                        <span class="stat-value">0</span>
                    </div>
                </div>

                <!-- Gráficos do Professor -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(400px,1fr)); gap:1.5rem; margin-top:2rem;">
                    <div class="card" style="padding:1.5rem; display: flex; flex-direction: column; background: var(--bg-card); border-radius: var(--radius); border: 1px solid var(--border);">
                        <h3 style="margin-bottom:1rem;">📊 Estado dos Meus Orientandos</h3>
                        <div style="height: 300px; position: relative; width: 100%;">
                            <canvas id="chartProjectsStatus"></canvas>
                        </div>
                    </div>
                    
                    <div class="card" style="padding:1.5rem; display: flex; flex-direction: column; background: var(--bg-card); border-radius: var(--radius); border: 1px solid var(--border);">
                        <h3 style="margin-bottom:1rem;">📈 Progresso dos Projectos (%)</h3>
                        <div style="height: 300px; position: relative; width: 100%;">
                            <canvas id="chartProjectsProgress"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- VIEW: PROJECTS -->
            <div id="view-projects" class="view-section hidden animate-fade-in">
                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                        <h3>Meus Projectos / Orientandos</h3>
                        <button class="btn btn-primary" onclick="openProposalModal()">+ Propor Novo Projecto</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Título do Projecto</th>
                                <th>Estudante</th>
                                <th>Curso</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="projectsTableBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: EVALUATIONS -->
            <div id="view-evaluations" class="view-section hidden animate-fade-in">
                <div class="card" style="text-align: center; padding: 3rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📝</div>
                    <h3>Sem Avaliações Pendentes</h3>
                    <p>Você não tem defesas agendadas para esta semana.</p>
                </div>
            </div>

            <!-- VIEW: NOTIFICATIONS -->
            <div id="view-notifications" class="view-section hidden animate-fade-in">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3>Suas Notificações</h3>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn btn-outline" onclick="markAllRead()">Marcar todas como lidas</button>
                            <button class="btn btn-outline" onclick="clearNotificationHistory()" style="color: var(--danger); border-color: var(--danger);">Limpar Histórico</button>
                        </div>
                    </div>
                <div id="notifications-list" style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <!-- JS Populated -->
                        <p style="color: var(--text-muted); text-align: center; padding: 2rem;">Nenhuma notificação.</p>
                    </div>
                </div>
            </div>

            <!-- VIEW: BIBLIOTECA VIRTUAL -->
            <div id="view-library" class="view-section hidden animate-fade-in">
                <div class="header-section mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h2>🏛️ Biblioteca Virtual</h2>
                        <p>Aceda a manuais, normas e projectos aprovados da instituição.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openLibraryUploadModal()">+ Publicar Documento</button>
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

            <!-- MODAL: UPLOAD BIBLIOTECA -->
            <div id="libraryUploadModal" class="modal-overlay">
                <div class="modal" style="max-width: 500px;">
                    <h3>Publicar na Biblioteca</h3>
                    <form id="libraryForm" onsubmit="handleLibraryUpload(event)">
                        <div class="input-group">
                            <label class="input-label">Título do Documento</label>
                            <input type="text" id="libTitle" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Categoria</label>
                            <select id="libCategory" class="input-field" required>
                                <option value="Manual">Manual Didático</option>
                                <option value="Norma">Normas & Regulamentos</option>
                                <option value="Projeto">Projecto</option>
                                <option value="TCC">Trabalho de Conclusão de Curso (TCC)</option>
                                <option value="Trabalho">Trabalho Académico</option>
                                <option value="Outro">Outro</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Descrição (Opcional)</label>
                            <textarea id="libDescription" class="input-field" rows="3"></textarea>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Visibilidade</label>
                            <select id="libVisibility" class="input-field" required>
                                <option value="public" selected>Público</option>
                                <option value="group">Apenas Grupo (Requer Projecto Associado)</option>
                                <option value="advisor">Grupo + Orientador (Requer Projecto Associado)</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Projecto Associado (Opcional)</label>
                            <select id="libProjectId" class="input-field">
                                <option value="">Nenhum</option>
                            </select>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Arquivo (PDF, DOCX, ZIP)</label>
                            <input type="file" id="libFile" class="input-field" required>
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                            <button type="button" class="btn btn-outline" onclick="closeLibraryModal()">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Publicar</button>
                        </div>
                    </form>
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
                                    <span class="title">Carreira</span>
                                    <span class="desc">Especialização e orientações</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('notifications')">
                                <span class="icon">🔔</span>
                                <div class="text-content">
                                    <span class="title">Notificações</span>
                                    <span class="desc">Preferências de alerta</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('security')">
                                <span class="icon">🔒</span>
                                <div class="text-content">
                                    <span class="title">Segurança</span>
                                    <span class="desc">Alterar palavra-passe</span>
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
                                    <h3>👤 Perfil do Professor</h3>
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
                                    <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                </div>
                            </div>

                            <!-- Académico / Carreira -->
                            <div class="settings-card" id="tab-academic">
                                <div class="card-header">
                                    <h3>🎓 Perfil Profissional</h3>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Área de Especialização</label>
                                    <input type="text" id="set-specialty" class="input-field" placeholder="Ex: Engenharia de Software">
                                </div>
                                <div class="input-group">
                                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                        <input type="checkbox" id="set-available">
                                        <span>Disponível para Orientação de Projectos</span>
                                    </label>
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Salvar Carreira</button>
                                </div>
                            </div>

                            <!-- Notificações -->
                            <div class="settings-card" id="tab-notifications">
                                <div class="card-header">
                                    <h3>🔔 Notificações</h3>
                                </div>
                                <div class="input-group">
                                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                        <input type="checkbox" id="set-notif-email" checked>
                                        <span>Receber alertas por email</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Segurança -->
                            <div class="settings-card" id="tab-security">
                                <div class="card-header">
                                    <h3>🔒 Segurança</h3>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Nova Palavra-passe</label>
                                    <input type="password" id="set-pass" class="input-field" placeholder="Deixe vazio para manter">
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Atualizar Senha</button>
                                </div>
                            </div>
                        </form>
                    </main>
                </div>
            </div>

            <!-- Details Modal -->
            <div id="projectModal" class="modal-overlay">
                <div class="modal" style="max-width: 800px;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <h2 id="modalTitle">Título</h2>
                        <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer;">&times;</button>
                    </div>

                    <div class="tabs" style="display: flex; gap: 1rem; border-bottom: 1px solid var(--border); margin-bottom: 1rem;">
                        <button class="tab-btn active" onclick="switchModalTab('details')">Detalhes</button>
                        <button class="tab-btn" onclick="switchModalTab('tasks')">Tarefas</button>
                        <button class="tab-btn" onclick="switchModalTab('gantt')">Gantt</button>
                        <button class="tab-btn" onclick="switchModalTab('reports')">Relatórios</button>
                        <button class="tab-btn" onclick="switchModalTab('eval')">Avaliação</button>
                    </div>

                    <!-- TAB: DETAILS -->
                    <div id="modal-tab-details" class="modal-tab-content">
                        <div style="margin-bottom: 1.5rem;">
                            <span class="badge badge-primary" id="modalStatus">STATUS</span>
                            <p id="modalDesc" style="margin-top: 1rem; color: var(--text-muted); line-height: 1.6;">Descrição...</p>
                            <div style="margin-top: 1rem;">
                                <strong>Escopo:</strong>
                                <p id="modalScope" class="text-muted"></p>
                            </div>
                            <div style="margin-top: 1rem;">
                                <strong>Objetivos:</strong>
                                <p id="modalObj" class="text-muted"></p>
                            </div>
                        </div>

                        <!-- Comentários -->
                        <div class="comments-section" id="comments-projectId" style="margin-top: 2rem; border-top: 1px solid var(--border); padding-top: 1rem;">
                            <h4>💬 Comentários</h4>
                            <div id="comments-list" style="max-height: 300px; overflow-y: auto; margin-bottom: 1rem;"></div>
                            <div style="display:flex; gap:0.5rem; margin-top:1rem;">
                                <textarea id="commentInput" class="input-field" placeholder="Escrever comentário..." rows="2" style="flex:1;"></textarea>
                                <button class="btn btn-primary" onclick="postComment()">Enviar</button>
                            </div>
                        </div>
                    </div>

                    <!-- TAB: TASKS -->
                    <div id="modal-tab-tasks" class="modal-tab-content hidden">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h4>Plano de Trabalho</h4>
                            <button class="btn btn-primary" style="font-size: 0.8rem;" onclick="toggleTaskForm()">+ Nova Tarefa</button>
                        </div>

                        <div id="taskForm" class="hidden" style="background: var(--bg-main); padding: 1rem; margin-bottom: 1rem; border-radius: var(--radius);">
                            <input type="text" id="newTaskTitle" class="input-field mb-2" placeholder="Título da Tarefa">
                            <div style="display: flex; gap: 0.5rem;" class="mb-2">
                                <div style="flex: 1;">
                                    <label style="font-size: 0.75rem; color: var(--text-muted);">Início</label>
                                    <input type="date" id="newTaskStart" class="input-field">
                                </div>
                                <div style="flex: 1;">
                                    <label style="font-size: 0.75rem; color: var(--text-muted);">Fim (Prazo)</label>
                                    <input type="date" id="newTaskDead" class="input-field">
                                </div>
                            </div>
                            <button class="btn btn-success w-full" onclick="addTask()">Salvar Tarefa</button>
                        </div>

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
                    </div>

                    <!-- TAB: GANTT -->
                    <div id="modal-tab-gantt" class="modal-tab-content hidden" style="width: 100%; max-width: 100%; overflow: hidden; min-width: 0; box-sizing: border-box;">
                        <h4>Cronograma (Gantt)</h4>
                        <div id="gantt_here" style="width:100%; height:400px; border-radius: var(--radius); margin-top: 1rem; border: 1px solid var(--border);"></div>
                    </div>

                    <!-- TAB: REPORTS -->
                    <div id="modal-tab-reports" class="modal-tab-content hidden">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h4>Relatórios e Documentos</h4>
                            <button class="btn btn-outline" onclick="generatePDF()">⬇️ Baixar Relatório (PDF)</button>
                        </div>
                        
                        <div class="card" style="margin-bottom: 1rem;">
                            <h4>Anexar Documento</h4>
                            <input type="file" id="docUpload" class="input-field mb-2">
                            <button class="btn btn-primary" onclick="uploadDoc()">Fazer Upload</button>
                        </div>

                        <ul id="documentsList" style="list-style: none; padding: 0;">
                            <!-- JS Populated -->
                        </ul>
                    </div>

                    <!-- TAB: EVALUATION -->
                    <div id="modal-tab-eval" class="modal-tab-content hidden">
                        <div style="margin-bottom: 1.5rem;">
                            <h4 style="margin-bottom: 0.5rem;">📊 Avaliação por Rubrica</h4>
                            
                            <div id="rubrics-form" style="display: grid; gap: 1rem;">
                                <div class="rubric-item animate-slide-up delay-100">
                                    <label>
                                        <span>🛠️ Qualidade Técnica</span>
                                        <span class="text-muted" style="font-size: 0.8rem;">Peso: 25%</span>
                                    </label>
                                    <input type="range" id="rubric-technical" min="0" max="25" value="0" oninput="updateRubricDisplay(this)">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-top: 0.5rem;">
                                        <span class="text-muted">Insuficiente</span>
                                        <span class="font-bold"><span id="rubric-technical-val">0</span>/25</span>
                                        <span class="text-muted">Excelente</span>
                                    </div>
                                </div>

                                <div class="rubric-item animate-slide-up delay-200">
                                    <label>
                                        <span>📄 Documentação</span>
                                        <span class="text-muted" style="font-size: 0.8rem;">Peso: 25%</span>
                                    </label>
                                    <input type="range" id="rubric-docs" min="0" max="25" value="0" oninput="updateRubricDisplay(this)">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-top: 0.5rem;">
                                        <span class="text-muted">Pobre</span>
                                        <span class="font-bold"><span id="rubric-docs-val">0</span>/25</span>
                                        <span class="text-muted">Completa</span>
                                    </div>
                                </div>

                                <div class="rubric-item animate-slide-up delay-300">
                                    <label>
                                        <span>🎤 Apresentação</span>
                                        <span class="text-muted" style="font-size: 0.8rem;">Peso: 25%</span>
                                    </label>
                                    <input type="range" id="rubric-presentation" min="0" max="25" value="0" oninput="updateRubricDisplay(this)">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-top: 0.5rem;">
                                        <span class="text-muted">Inseguro</span>
                                        <span class="font-bold"><span id="rubric-presentation-val">0</span>/25</span>
                                        <span class="text-muted">Eloquente</span>
                                    </div>
                                </div>

                                <div class="rubric-item animate-slide-up delay-400">
                                    <label>
                                        <span>💡 Inovação</span>
                                        <span class="text-muted" style="font-size: 0.8rem;">Peso: 25%</span>
                                    </label>
                                    <input type="range" id="rubric-innovation" min="0" max="25" value="0" oninput="updateRubricDisplay(this)">
                                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-top: 0.5rem;">
                                        <span class="text-muted">Comum</span>
                                        <span class="font-bold"><span id="rubric-innovation-val">0</span>/25</span>
                                        <span class="text-muted">Criativo</span>
                                    </div>
                                </div>
                            </div>

                            <div class="total-score-banner animate-scale-in">
                                Nota Final: <span id="rubric-total">0</span> / 100
                            </div>

                            <div class="input-group">
                                <label class="input-label">Observações / Feedback Final</label>
                                <textarea id="evalFeedback" class="input-field" rows="2" placeholder="Escreva aqui as considerações sobre o desempenho..."></textarea>
                            </div>

                            <div class="input-group" style="margin-top: 1rem;">
                                <label class="input-label">📌 Recomendações de Melhoria (Para o Estudante)</label>
                                <textarea id="evalRecommendations" class="input-field" rows="3" placeholder="Sugestões específicas para o estudante melhorar o projecto..."></textarea>
                            </div>

                            <div style="text-align: right; margin-top: 1.5rem;">
                                <button class="btn btn-primary" onclick="saveEvaluation()">Finalizar Avaliação</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PROPOSAL MODAL -->
            <div id="proposalModal" class="modal-overlay">
                <div class="modal">
                    <h3>Nova Proposta de Projecto</h3>
                    <form id="proposalForm" style="margin-top: 1rem;">
                        <input type="text" id="propTitle" class="input-field mb-2" placeholder="Título do Projecto" required>
                        <textarea id="propDesc" class="input-field mb-2" rows="3" placeholder="Descrição" required></textarea>
                        <input type="text" id="propArea" class="input-field mb-2" placeholder="Área Tecnológica" required>
                        <select id="propCourse" class="input-field mb-2" required>
                            <!-- JS Loaded -->
                        </select>
                        <div style="text-align: right; margin-top: 1rem;">
                            <button type="button" class="btn btn-outline" onclick="closeProposalModal()">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Submeter Proposta</button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </div>

    <!-- Scripts do Sistema -->
    <script src="public/js/data.js"></script>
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

            if (viewName === 'notifications') {
                if (typeof loadNotifications === 'function') loadNotifications();
            }
            if (viewName === 'dashboard') {
                Utils.loadDashboardStats();
            }
        };

        // ===================================================================
        // INICIALIZAÇÃO
        // ===================================================================

        document.addEventListener('DOMContentLoaded', () => {
            Utils.init();
            Utils.checkAuth('professor');

            const user = Utils.getCurrentUser();
            if (user) {
                const nameDisplay = document.getElementById('profNameHeader');
                if (nameDisplay) nameDisplay.textContent = user.name;
            }

            document.getElementById('logoutBtn').addEventListener('click', Utils.logout);

            async function loadMyProjects() {
                const projects = await Utils.fetchData('api/projects');
                if (!projects) return;

                // Filter projects where current user is the advisor
                const myProjects = projects.filter(p => p.advisorId === user.id);

                document.getElementById('totalMentoring').textContent = myProjects.length;

                const tbody = document.getElementById('projectsTableBody');
                tbody.innerHTML = '';

                if (myProjects.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center p-8">Nenhum projecto atribuído.</td></tr>';
                } else {
                    myProjects.forEach(p => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${p.title}</td>
                            <td>${p.studentName || (p.groupId ? 'Grupo' : 'Desc.')}</td>
                            <td>${p.courseName || 'N/A'}</td>
                            <td><span class="badge badge-warning">${p.status}</span></td>
                            <td>
                                <div class="table-actions-container">
                                    <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                        <span>Ações</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="actions-dropdown">
                                        <button onclick="openProject(${p.id})">🔍 Ver Detalhes</button>
                                        <button onclick="openProject(${p.id}, 'tasks')">📜 Plano de Trabalho</button>
                                        <button onclick="openProject(${p.id}, 'reports')">📄 Relatórios</button>
                                        <button onclick="openProject(${p.id}, 'eval')" class="text-primary">📊 Avaliar</button>
                                    </div>
                                </div>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
            }

            loadMyProjects();
            Utils.loadDashboardStats();

        // TABS SYSTEM
            window.switchModalTab = function(tab) {
                document.querySelectorAll('.modal-tab-content').forEach(el => el.classList.add('hidden'));
                const target = document.getElementById(`modal-tab-${tab}`);
                if (target) {
                    target.classList.remove('hidden');
                    // Add scrolling if it's the evaluation or tasks tab
                    target.style.maxHeight = '65vh';
                    target.style.overflowY = 'auto';
                    target.style.paddingRight = '10px';
                }

                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                
                // Active button based on tab name
                const tabNames = { 'details': 'Detalhes', 'tasks': 'Tarefas', 'gantt': 'Gantt', 'reports': 'Relatórios', 'eval': 'Avaliação' };
                const label = tabNames[tab];
                document.querySelectorAll('.tab-btn').forEach(b => {
                    if (b.textContent === label) b.classList.add('active');
                });
            };

            window.toggleTaskForm = function() {
                const form = document.getElementById('taskForm');
                form.classList.toggle('hidden');
            };

            window.addTask = async function() {
                const title = document.getElementById('newTaskTitle').value;
                const deadline = document.getElementById('newTaskDead').value;
                
                if (!title) {
                    Utils.showToast("Título é obrigatório", "error");
                    return;
                }

                const data = {
                    projectId: window.currentProjectId,
                    title: title,
                    deadline: deadline,
                    status: 'todo',
                    priority: 'medium'
                };

                const result = await Utils.postData('api/task/save', data);
                if (result && result.success) {
                    Utils.showToast("Tarefa adicionada!");
                    document.getElementById('newTaskTitle').value = '';
                    document.getElementById('newTaskDead').value = '';
                    toggleTaskForm();
                    loadTasks(window.currentProjectId);
                } else {
                    Utils.showToast(result.message || "Erro ao adicionar tarefa", "error");
                }
            };

            window.openProject = async function(id, tab = 'details') {
                const projects = await Utils.fetchData('api/projects') || [];
                const project = projects.find(p => p.id === id);
                if (!project) return;

                window.currentProjectId = id;
                document.getElementById('modalTitle').textContent = project.title;
                document.getElementById('modalDesc').textContent = project.description || 'Sem descrição.';
                document.getElementById('modalScope').textContent = project.scope || 'N/A';
                document.getElementById('modalObj').textContent = project.objectives || 'N/A';
                document.getElementById('modalStatus').textContent = project.status;

                // Load Eval Data
                if (project.evaluation) {
                    const ev = project.evaluation;
                    document.getElementById('evalFeedback').value = ev.feedback || '';
                    document.getElementById('evalRecommendations').value = ev.recommendations || '';
                    if (ev.rubrics) {
                        ev.rubrics.forEach(r => {
                            const crit = r.criterion;
                            let rid = '';
                            if (crit === 'Qualidade Técnica') rid = 'rubric-technical';
                            else if (crit === 'Documentação') rid = 'rubric-docs';
                            else if (crit === 'Apresentação') rid = 'rubric-presentation';
                            else if (crit === 'Inovação') rid = 'rubric-innovation';
                            
                            if (rid) {
                                document.getElementById(rid).value = r.score;
                                document.getElementById(`${rid}-val`).textContent = r.score;
                            }
                        });
                        document.getElementById('rubric-total').textContent = ev.score || 0;
                    }
                } else {
                    document.getElementById('evalFeedback').value = '';
                    document.getElementById('evalRecommendations').value = '';
                    ['rubric-technical', 'rubric-docs', 'rubric-presentation', 'rubric-innovation'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el) {
                            el.value = 0;
                            document.getElementById(`${id}-val`).textContent = 0;
                        }
                    });
                    document.getElementById('rubric-total').textContent = 0;
                }

                loadTasks(id);
                loadComments(id);
                loadDocuments(id);

                document.getElementById('projectModal').classList.add('open');
                switchModalTab(tab);
            };

            window.updateRubricDisplay = function(el) {
                const id = el.id;
                document.getElementById(`${id}-val`).textContent = el.value;
                
                const tech = parseInt(document.getElementById('rubric-technical').value) || 0;
                const docs = parseInt(document.getElementById('rubric-docs').value) || 0;
                const pres = parseInt(document.getElementById('rubric-presentation').value) || 0;
                const innov = parseInt(document.getElementById('rubric-innovation').value) || 0;
                
                const total = tech + docs + pres + innov;
                const totalEl = document.getElementById('rubric-total');
                const banner = totalEl.closest('.total-score-banner');
                
                totalEl.textContent = total;
                
                // Dynamic color feedback
                if (banner) {
                    if (total >= 85) {
                        banner.style.background = 'linear-gradient(135deg, #10b981 0%, #059669 100%)'; // Emerald
                    } else if (total >= 50) {
                        banner.style.background = 'var(--gradient-primary)'; // Blue
                    } else if (total > 0) {
                        banner.style.background = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)'; // Amber
                    } else {
                        banner.style.background = 'linear-gradient(135deg, #64748b 0%, #475569 100%)'; // Slate/Grey
                    }
                }
            };

            window.saveEvaluation = async function() {
                if (!window.currentProjectId) return;
                
                const data = {
                    projectId: window.currentProjectId,
                    evaluatorId: Utils.getCurrentUser().id,
                    score: parseInt(document.getElementById('rubric-total').textContent),
                    feedback: document.getElementById('evalFeedback').value,
                    recommendations: document.getElementById('evalRecommendations').value,
                    rubrics: [
                        { criterion: 'Qualidade Técnica', score: parseInt(document.getElementById('rubric-technical').value), max_score: 25 },
                        { criterion: 'Documentação', score: parseInt(document.getElementById('rubric-docs').value), max_score: 25 },
                        { criterion: 'Apresentação', score: parseInt(document.getElementById('rubric-presentation').value), max_score: 25 },
                        { criterion: 'Inovação', score: parseInt(document.getElementById('rubric-innovation').value), max_score: 25 }
                    ]
                };
                
                const res = await Utils.postData('api/evaluation/save', data);
                if (res && res.success) {
                    Utils.showToast("Avaliação guardada com sucesso!");
                    loadMyProjects();
                    closeModal();
                } else {
                    Utils.showToast(res.message || "Erro ao guardar avaliação.", "error");
                }
            };

            window.closeModal = function() {
                document.getElementById('projectModal').classList.remove('open');
            };

            // KANBAN (Fase 3)
            window.allowDrop = function(ev) {
                ev.preventDefault();
            };

            window.drag = function(ev) {
                ev.dataTransfer.setData("taskId", ev.target.id.replace('task-', ''));
            };

            window.drop = async function(ev, newStatus) {
                ev.preventDefault();
                const taskId = ev.dataTransfer.getData("taskId");
                
                const result = await Utils.postData('api/task/status/update', {
                    id: taskId,
                    status: newStatus
                });

                if (result && result.success) {
                    loadTasks(window.currentProjectId);
                }
            };

            async function loadTasks(projectId) {
                const board = document.getElementById('kanbanBoard');
                const columns = {
                    todo: document.getElementById('cards-todo'),
                    doing: document.getElementById('cards-doing'),
                    done: document.getElementById('cards-done')
                };
                
                // Clear all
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
                            <span>👤 ${t.assigneeName || '---'}</span>
                        </div>
                    `;
                    
                    if (columns[status]) {
                        columns[status].appendChild(card);
                    }
                });

                // Update counters
                document.getElementById('count-todo').textContent = counts.todo;
                document.getElementById('count-doing').textContent = counts.doing;
                document.getElementById('count-done').textContent = counts.done;

                // Init Gantt (Fase 3.2)
                initGantt(tasks);
            }

            function initGantt(tasks) {
                if (!window.gantt) return;
                
                function flattenTasks(list) {
                    let flat = [];
                    list.forEach(t => {
                        flat.push(t);
                        if (t.subtasks && t.subtasks.length > 0) {
                            flat = flat.concat(flattenTasks(t.subtasks));
                        }
                    });
                    return flat;
                }
                
                const allTasks = flattenTasks(tasks);
                
                gantt.config.date_format = "%Y-%m-%d";
                gantt.config.readonly = true; // Só visualização para o Gantt básico
                gantt.config.columns = [
                    { name: "text", label: "Tarefa", tree: true, width: 200 },
                    { name: "start_date", label: "Início", align: "center", width: 90 },
                    { name: "duration", label: "Dias", align: "center", width: 60 }
                ];
                
                gantt.init("gantt_here");
                
                const ganttData = {
                    data: allTasks.map(t => ({
                        id: t.id,
                        text: t.title,
                        start_date: t.startDate || t.deadline || t.created_at || new Date().toISOString().split('T')[0],
                        duration: t.duration || 3, // Duração mockada já que não temos duration real
                        progress: t.progress ? (t.progress / 100) : (t.status === 'Concluído' || t.status === 'done' ? 1 : (t.status === 'Em Curso' || t.status === 'doing' ? 0.5 : 0)),
                        parent: t.parentTaskId || 0
                    })),
                    links: []
                };
                gantt.parse(ganttData);
            }

            window.updateRubricDisplay = function(input) {
                document.getElementById(`${input.id}-val`).textContent = input.value;
                const total = ['technical','docs','presentation','innovation']
                    .reduce((sum, key) => sum + parseInt(document.getElementById(`rubric-${key}`).value), 0);
                document.getElementById('rubric-total').textContent = total;
            };

            window.saveEvaluation = async function() {
                const rubrics = [
                    { criterion: 'Qualidade Técnica', score: parseInt(document.getElementById('rubric-technical').value), max_score: 25 },
                    { criterion: 'Documentação',      score: parseInt(document.getElementById('rubric-docs').value),         max_score: 25 },
                    { criterion: 'Apresentação',      score: parseInt(document.getElementById('rubric-presentation').value), max_score: 25 },
                    { criterion: 'Inovação',          score: parseInt(document.getElementById('rubric-innovation').value),   max_score: 25 },
                ];
                const score = rubrics.reduce((s, r) => s + r.score, 0);
                const feedback = document.getElementById('evalFeedback').value;
                
                const result = await Utils.postData('api/evaluation/save', {
                    projectId: window.currentProjectId,
                    evaluatorId: SESSION_USER.id,
                    score,
                    feedback,
                    rubrics
                });

                if (result && result.success) {
                    Utils.showToast('✅ Avaliação guardada com sucesso!');
                    closeModal();
                }
            };

            window.addTask = async function() {
                const title = document.getElementById('newTaskTitle').value;
                const start = document.getElementById('newTaskStart').value;
                const dead = document.getElementById('newTaskDead').value;
                if (!title || !window.currentProjectId) return;

                const result = await Utils.postData('api/task/save', {
                    projectId: window.currentProjectId,
                    title: title,
                    startDate: start,
                    deadline: dead,
                    status: 'todo',
                    assignedTo: null
                });

                if (result && result.success) {
                    Utils.showToast("Tarefa adicionada!");
                    loadTasks(window.currentProjectId);
                    document.getElementById('newTaskTitle').value = '';
                    document.getElementById('newTaskStart').value = '';
                    document.getElementById('newTaskDead').value = '';
                    toggleTaskForm();
                }
            };

            // COMMENTS (Fase 2 API)
            async function loadComments(projectId) {
                const list = document.getElementById('comments-list');
                const comments = await Utils.fetchData(`api/comments?projectId=${projectId}`) || [];
                list.innerHTML = comments.length === 0 
                    ? '<p class="text-muted">Nenhum comentário.</p>' 
                    : comments.map(c => `
                        <div style="background:var(--bg-main); padding:0.5rem; margin-bottom:0.5rem; border-radius:var(--radius);">
                            <strong>${c.authorName}:</strong> <span>${c.body}</span>
                            <div style="font-size:0.75rem; color:var(--text-muted);">${c.created_at}</div>
                        </div>
                    `).join('');
            }

            window.postComment = async function() {
                const body = document.getElementById('commentInput').value;
                if (!body.trim() || !window.currentProjectId) return;
                
                const res = await Utils.postData('api/comment/save', {
                    projectId: window.currentProjectId,
                    body: body
                });
                
                if (res && res.success) {
                    document.getElementById('commentInput').value = '';
                    loadComments(window.currentProjectId);
                }
            };

            // DOCUMENTS (Fase 2 API)
            async function loadDocuments(projectId) {
                const list = document.getElementById('documentsList');
                const docs = await Utils.fetchData(`api/documents?projectId=${projectId}`) || [];
                list.innerHTML = docs.length === 0 
                    ? '<p class="text-muted">Nenhum documento anexado.</p>'
                    : docs.map(d => `
                        <li class="card mb-2 p-2" style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <strong>📄 ${d.original_name}</strong>
                                <small class="text-muted d-block">Por: ${d.uploaderName} em ${d.uploaded_at}</small>
                            </div>
                            <a href="api/document/download?id=${d.id}" class="btn btn-outline btn-sm" target="_blank">Baixar</a>
                        </li>
                    `).join('');
            }

            window.uploadDoc = async function() {
                const fileInput = document.getElementById('docUpload');
                if (!fileInput.files.length || !window.currentProjectId) return;
                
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
                        Utils.showToast('Documento enviado!');
                        fileInput.value = '';
                        loadDocuments(window.currentProjectId);
                    } else {
                        Utils.showToast(res.error || 'Erro no upload', 'error');
                    }
                } catch (e) {
                    Utils.showToast('Erro ao enviar', 'error');
                }
            };

            // REPORTS (Fase 3)
            window.generatePDF = function() {
                if (!window.currentProjectId) return;
                Utils.showToast("Gerando relatório PDF...", "info");
                window.location.href = `api/project/report?id=${window.currentProjectId}`;
            };

            // PROPOSAL
            window.openProposalModal = async function() {
                const courses = await Utils.fetchData('api/courses') || [];
                const sel = document.getElementById('propCourse');
                sel.innerHTML = '<option value="">Selecione o Curso...</option>';
                courses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name;
                    sel.appendChild(opt);
                });
                document.getElementById('proposalModal').classList.add('open');
            };

            document.getElementById('proposalForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const user = Utils.getCurrentUser();
                const projectData = {
                    title: document.getElementById('propTitle').value,
                    description: document.getElementById('propDesc').value,
                    courseId: parseInt(document.getElementById('propCourse').value),
                    area: document.getElementById('propArea').value,
                    advisorId: user.id,
                    status: 'Ofertado'
                };

                const result = await Utils.postData('api/project/save', projectData);
                if (result && result.success) {
                    Utils.showToast("Tema proposto com sucesso!");
                    document.getElementById('proposalModal').classList.remove('open');
                    document.getElementById('proposalForm').reset();
                    loadMyProjects();
                }
            });


            window.closeProposalModal = function() {
                document.getElementById('proposalModal').classList.remove('open');
            };

            window.updateProjectStatus = async function(newStatus) {
                if (!window.currentProjectId) return;

                const projects = await Utils.fetchData('api/projects') || [];
                const project = projects.find(p => p.id === window.currentProjectId);
                if (project) {
                    project.status = newStatus;

                    // Save Evaluation Data
                    const feedback = document.getElementById('evalFeedback').value;
                    const score = document.getElementById('evalScore').value;

                    if (feedback || score) {
                        project.evaluation = {
                            feedback: feedback || "Sem parecer.",
                            score: score || "N/A",
                            date: new Date().toLocaleDateString()
                        };
                    }

                    const result = await Utils.postData('api/project/save', project);
                    if (result && result.success) {
                        Utils.showToast(`Estado alterado para: ${newStatus}`);
                        closeModal();
                        loadMyProjects();
                    }
                }
            };

            // --- NOTIFICATIONS & SETTINGS ---
            window.loadNotifications = async function() {
                const user = Utils.getCurrentUser();
                if (!user) return;

                const notifs = await Utils.getNotifications(user.id);
                const list = document.getElementById('notifications-list');
                const badge = document.getElementById('notif-count');
                const unread = notifs.filter(n => !n.is_read).length;

                if (list) list.innerHTML = '';
                if (badge) {
                    badge.textContent = unread;
                    badge.style.display = unread > 0 ? 'flex' : 'none';
                }

                if (notifs.length === 0) {
                    list.innerHTML = '<p class="text-muted text-center p-4">Nenhuma notificação.</p>';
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
                    el.className = `card mb-4 p-4 ${n.is_read ? '' : 'glass-panel'}`; // Highlight unread
                    el.style.borderLeft = `4px solid var(--${n.type || 'primary'})`;
                    el.innerHTML = `
                        <div class="flex justify-between items-center">
                            <strong>${escapeHtml(n.title)}</strong>
                            <small class="text-muted">${escapeHtml(new Date(n.date).toLocaleDateString())}</small>
                        </div>
                        <p style="margin-top: 0.5rem; font-size: 0.9rem;">${escapeHtml(n.message)}</p>
                    `;
                    list.appendChild(el);
                });
            };

            window.markAllRead = async function() {
                const user = Utils.getCurrentUser();
                await Utils.markAllAsRead(user.id);
                await loadNotifications();
                Utils.showToast("Todas as notificações marcadas como lidas.");
            };

            window.clearNotificationHistory = async function() {
                if (confirm("Deseja realmente limpar todo o histórico de notificações? Esta ação não pode ser desfeita.")) {
                    const user = Utils.getCurrentUser();
                    const res = await Utils.clearNotifications(user.id);
                    if (res && res.success) {
                        await loadNotifications();
                        Utils.showToast("Histórico de notificações limpo com sucesso.");
                    } else {
                        Utils.showToast("Erro ao limpar histórico de notificações.", "error");
                    }
                }
            };

            window.loadSettings = function() {
                const user = Utils.getCurrentUser();
                if (!user) return;

                document.getElementById('set-name').value = user.name;
                document.getElementById('set-email').value = user.email;
                document.getElementById('set-specialty').value = user.specialty || '';
                document.getElementById('set-available').checked = user.available !== false; // Default true
                document.getElementById('set-notif-email').checked = user.emailNotif !== false; // Default true
            };

            document.getElementById('settingsForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const currentUser = Utils.getCurrentUser();

                const updateData = {
                    id: currentUser.id,
                    name: document.getElementById('set-name').value,
                    email: document.getElementById('set-email').value,
                    password: document.getElementById('set-pass').value,
                    specialty: document.getElementById('set-specialty').value,
                    available: document.getElementById('set-available').checked,
                    emailNotif: document.getElementById('set-notif-email').checked,
                    role: 'professor'
                };

                const result = await Utils.postData('api/settings/profile/save', updateData);
                if (result && result.success) {
                    Utils.showToast("Configurações atualizadas!");
                    // Update session
                    currentUser.name = updateData.name;
                    currentUser.specialty = updateData.specialty;
                    currentUser.available = updateData.available;
                    localStorage.setItem('sgpt_current_user', JSON.stringify(currentUser));
                    document.getElementById('profName').textContent = currentUser.name;
                }
            });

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

            // Hook switchView
            const originalSwitchView = window.switchView;
            window.switchView = function(view) {
                if (view === 'library') {
                    Utils.loadLibrary();
                }
                if (typeof originalSwitchView === 'function') {
                    originalSwitchView(view);
                }
            };

            // Initial Load
            loadNotifications();
            loadSettings();
        });

        // --- LIBRARY LOGIC (Global Scope) ---
        window.openLibraryUploadModal = function() {
            const modal = document.getElementById('libraryUploadModal');
            if (modal) modal.classList.add('open');
        };

        window.closeLibraryModal = function() {
            const modal = document.getElementById('libraryUploadModal');
            if (modal) {
                modal.classList.remove('open');
                const form = document.getElementById('libraryForm');
                if (form) form.reset();
            }
        };

        window.handleLibraryUpload = async function(e) {
            e.preventDefault();
            console.log("Iniciando upload para biblioteca...");
            
            const title = document.getElementById('libTitle').value;
            const category = document.getElementById('libCategory').value;
            const fileInput = document.getElementById('libFile');
            const file = fileInput.files[0];

            if (!file) {
                Utils.showToast("Selecione um arquivo para publicar.", "error");
                return;
            }

            const formData = new FormData();
            formData.append('title', title);
            formData.append('category', category);
            formData.append('description', document.getElementById('libDescription').value);
            formData.append('file', file);
            const vis = document.getElementById('libVisibility');
            if (vis) formData.append('visibility', vis.value);
            const pId = document.getElementById('libProjectId');
            if (pId && pId.value) formData.append('projectId', pId.value);
            formData.append('_token', window._csrfToken || '');

            const btn = e.target.querySelector('button[type="submit"]');
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = "Publicando...";

            try {
                console.log("Enviando requisição para api/library/upload...");
                const response = await fetch('api/library/upload', {
                    method: 'POST',
                    body: formData
                });
                
                console.log("Resposta recebida:", response.status);
                const result = await response.json();
                console.log("Dados do resultado:", result);

                if (result.success) {
                    Utils.showToast("Documento publicado com sucesso!");
                    closeLibraryModal();
                    Utils.loadLibrary();
                } else {
                    Utils.showToast(result.message || "Erro ao publicar arquivo", "error");
                }
            } catch (error) {
                console.error("Library upload error:", error);
                Utils.showToast("Erro na conexão com o servidor ou arquivo muito grande.", "error");
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        };

        window.deleteLibraryItem = async function(id) {
            if (!confirm("Deseja remover este documento da biblioteca?")) return;
            const result = await Utils.postData('api/library/delete', { id });
            if (result && result.success) {
                Utils.showToast("Documento removido.");
                Utils.loadLibrary();
            }
        };
    </script>
    <script src="public/js/menu.js"></script>
</body>

</html>
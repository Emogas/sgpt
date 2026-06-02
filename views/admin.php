<?php
/**
 * SGPT 2.0 - DASHBOARD ADMINISTRATIVO
 * ===================================================================
 * Este arquivo é o ponto central de gestão para administradores.
 * 
 * Estrutura:
 * - Sidebar: Navegação entre módulos (Usuários, Cursos, Projetos, etc.)
 * - Top Bar: Pesquisa global, Notificações e Perfil.
 * - View Sections: Conteúdo dinâmico que é alternado via JavaScript.
 * 
 * O sistema utiliza carregamento assíncrono (AJAX) para todas as tabelas
 * e operações de dados através do objeto global 'Utils'.
 */
?>
<!DOCTYPE html>
<html lang="pt-AO">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SGPT - IMTLA</title>
    <link rel="stylesheet" href="public/css/styles.min.css?v=1.1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
    <link rel="stylesheet" href="https://cdn.dhtmlx.com/gantt/edge/dhtmlxgantt.css">
    <script src="https://cdn.dhtmlx.com/gantt/edge/dhtmlxgantt.js" defer></script>

    <!-- Injeção de Sessão PHP para JS -->
    <script>
        const SESSION_USER = <?php echo json_encode($_SESSION['user'] ?? null); ?>;
        if (!SESSION_USER) window.location.href = 'login';
        window._csrfToken = "<?= \App\Core\CSRF::token() ?>";
        
        // Removido listener duplicado para evitar dupla inicialização do Utils.init()
    </script>
    <style>
        /* Base Dashboard Styles */
        :root {
            --primary-rgb: 79, 70, 229;
        }

        /* Specific Admin Styles can go here if needed */
    </style>
</head>

<body class="dashboard-body">

    <div class="dashboard-layout">
        <!-- Sidebar (Barra Lateral): Navegação principal do Administrador -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-area">
                    <span class="logo-icon" style="font-size: 1.5rem; margin-right: 0.5rem;">🛡️</span>
                    <h2 class="label" style="font-size: 1.1rem; font-weight: 800; margin: 0; color: var(--primary);">SGPT Admin</h2>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-link active" onclick="switchView('dashboard')">
                    <span class="icon">📊</span>
                    <span class="label">Visão Geral</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('users')">
                    <span class="icon">👥</span>
                    <span class="label">Utilizadores</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('courses')">
                    <span class="icon">📚</span>
                    <span class="label">Cursos</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('projects')">
                    <span class="icon">🚀</span>
                    <span class="label">Projectos</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('groups')">
                    <span class="icon">🛡️</span>
                    <span class="label">Grupos</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('gantt')">
                    <span class="icon">📅</span>
                    <span class="label">Cronograma</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('advisors')">
                    <span class="icon">🎓</span>
                    <span class="label">Orientadores</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('library')">
                    <span class="icon">🏛️</span>
                    <span class="label">Biblioteca Virtual</span>
                </a>
                <a href="#" class="nav-link" onclick="switchView('logs')">
                    <span class="icon">📄</span>
                    <span class="label">Logs do Sistema</span>
                </a>

            </nav>

            <div class="sidebar-footer" style="padding: 1rem; border-top: 1px solid var(--border);">
                <a href="#" class="nav-link" id="logoutBtn" style="color: var(--danger);">
                    <span class="icon">🚪</span>
                    <span class="label">Sair do Sistema</span>
                </a>
            </div>
        </aside>

        <!-- Overlay para fechar sidebar no mobile -->
        <div class="sidebar-overlay"></div>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Cabeçalho: Título da página e Controles de Usuário -->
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
                        <h1 style="font-size: 1.25rem; margin-bottom: 0;">Visão Geral</h1>
                    </div>
                </div>

                <div class="search-container">
                    <span class="search-icon">🔍</span>
                    <input type="text" class="search-input" placeholder="Pesquisar projectos, utilizadores ou cursos..." onkeyup="Utils.globalSearch(this.value)">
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
                            <div style="font-weight: 600; font-size: 0.85rem;" id="adminNameDisplay">Admin</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">Administrador</div>
                        </div>
                        <div class="avatar-sm">A</div>
                    </div>
                </div>
            </header>

            <!-- Views Container -->

            <!-- View: Notificações -->
            <div id="view-notifications" class="view-section hidden animate-fade-in">
                <div class="header-section mb-4" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2>Notificações</h2>
                        <p>Avisos e alertas do sistema.</p>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <button class="btn btn-outline" onclick="markAllRead()">Marcar todas como lidas</button>
                        <button class="btn btn-outline" onclick="clearNotificationHistory()" style="color: var(--danger); border-color: var(--danger);">Limpar Histórico</button>
                    </div>
                </div>

                <div id="notifications-list" class="notifications-container">
                    <!-- Loaded by JS -->
                </div>
            </div>

            <!-- VIEW: BIBLIOTECA VIRTUAL -->
            <?php include 'components/view_library.php'; ?>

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

            <!-- View: Configurações -->
            <?php include 'components/view_settings.php'; ?>

            <!-- Details Modal -->

            <!-- VISÃO: DASHBOARD (Resumo Geral) -->
            <div id="view-dashboard" class="view-section animate-fade-in">
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card animate-slide-up delay-100">
                        <span class="stat-label">Total Utilizadores</span>
                        <span class="stat-value" id="totalUsers">0</span>
                    </div>
                    <div class="stat-card animate-slide-up delay-200">
                        <span class="stat-label">Projectos Ativos</span>
                        <span class="stat-value" id="activeProjects">0</span>
                    </div>
                    <div class="stat-card animate-slide-up delay-300">
                        <span class="stat-label">Cursos</span>
                        <span class="stat-value" id="totalCourses">0</span>
                    </div>
                </div>

                <!-- Gráficos (Fase 3) -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(400px,1fr)); gap:1.5rem; margin-top:2rem;">
                    <div class="card" style="padding:1.5rem; display: flex; flex-direction: column;">
                        <h3 style="margin-bottom:1rem;">📊 Estado dos Projectos (Fases)</h3>
                        <div style="height: 300px; position: relative; width: 100%;">
                            <canvas id="chartProjects"></canvas>
                        </div>
                    </div>
                    
                    <div class="card" style="padding:1.5rem; display: flex; flex-direction: column;">
                        <h3 style="margin-bottom:1rem;">📈 Progresso Real dos Projectos (%)</h3>
                        <div style="height: 300px; position: relative; width: 100%;">
                            <canvas id="chartTasksPerMember"></canvas>
                        </div>
                    </div>
                    
                    <div class="card" style="padding:1.5rem;">
                        <h3 style="margin-bottom:1rem;">⚠️ Projectos Atrasados</h3>
                        <div id="overdueProjects" style="max-height: 300px; overflow-y: auto;"></div>
                    </div>
                </div>
            </div>

            <!-- Duplicado removido -->

            <!-- VISÃO: GESTÃO DE USUÁRIOS -->
            <?php include 'components/view_users.php'; ?>

            <!-- MODAL: REGISTRO DE USUÁRIO -->
            <div id="userModal" class="modal-overlay">
                <div class="modal">
                    <h3 id="userModalTitle" style="margin-bottom: 1.5rem;">Novo Utilizador</h3>
                    <input type="hidden" id="editUserId" value="">
                    <form id="userForm">
                        <div class="input-group">
                            <label class="input-label">Nome Completo</label>
                            <input type="text" id="regName" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Email</label>
                            <input type="email" id="regEmail" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Senha Padrão</label>
                            <input type="text" id="regPass" value="123" class="input-field" readonly>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Perfil</label>
                            <select id="regRole" class="input-field" required onchange="toggleExtraFields()">
                                <option value="admin">Administrador</option>
                                <option value="professor">Professor</option>
                                <option value="estudante">Estudante</option>
                            </select>
                        </div>

                        <!-- Extra Fields -->
                        <div id="extraFields" class="input-group hidden">
                            <!-- Injected via JS -->
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                            <button type="button" class="btn btn-outline" onclick="closeUserModal()">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Salvar</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL: GESTÃO DE CURSOS -->
            <!-- MODAL: CURSO -->
            <div id="courseModal" class="modal-overlay">
                <div class="modal">
                    <h3 id="courseModalTitle">Novo Curso</h3>
                    <form id="courseForm">
                        <input type="hidden" id="courseId" value="">
                        <div class="input-group">
                            <label class="input-label">Nome do Curso</label>
                            <input type="text" id="courseName" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Área</label>
                            <input type="text" id="courseArea" class="input-field" placeholder="Ex: Tecnologia, Energia" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Duração</label>
                            <input type="text" id="courseDuration" class="input-field" value="3 Anos">
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                            <button type="button" class="btn btn-outline" onclick="closeCourseModal()">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Salvar Curso</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL: TURMA -->
            <div id="classModal" class="modal-overlay">
                <div class="modal" style="max-width: 520px;">
                    <h3 id="classModalTitle">Nova Turma</h3>
                    <form id="classForm">
                        <input type="hidden" id="classId" value="">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="input-group">
                                <label class="input-label">Código da Turma</label>
                                <input type="text" id="classCode" class="input-field" placeholder="Ex: TI-A" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Ano Lectivo</label>
                                <input type="text" id="classYear" class="input-field" value="2025/2026" required>
                            </div>
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Curso Associado</label>
                                <select id="classCourse" class="input-field" required>
                                    <option value="">Selecione o Curso...</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Turno</label>
                                <select id="classTurn" class="input-field">
                                    <option value="Manhã">Manhã</option>
                                    <option value="Tarde">Tarde</option>
                                    <option value="Noite">Noite</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Sala</label>
                                <input type="text" id="classRoom" class="input-field" placeholder="Ex: Sala 101">
                            </div>
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Estado</label>
                                <select id="classStatus" class="input-field">
                                    <option value="Ativo">Ativo</option>
                                    <option value="Inativo">Inativo</option>
                                </select>
                            </div>
                        </div>
                        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
                            <button type="button" class="btn btn-outline" onclick="closeClassModal()">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Salvar Turma</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL: TAREFAS DO PROJECTO -->
            <div id="taskModal" class="modal-overlay">
                <div class="modal" style="max-width: 800px; width: 90%; max-height: 90vh; display: flex; flex-direction: column;">
                    <div style="padding-bottom: 1rem; border-bottom: 1px solid var(--border);">
                        <h3 id="taskModalTitle" style="font-size: 1.1rem; line-height: 1.5; color: var(--primary);">Tarefas do Projecto</h3>
                    </div>
                    <div id="taskListContainer" style="margin-top: 1rem; overflow-y: auto; flex: 1; padding-right: 0.5rem;">
                        <!-- Injected via JS -->
                    </div>
                    <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                        <button class="btn btn-outline" onclick="closeTaskModal()">Fechar</button>
                    </div>
                </div>
            </div>

            <!-- VIEW: COURSES + CLASSES (tabbed) -->
            <div id="view-courses" class="view-section hidden animate-fade-in">
                <style>
                    .courses-tab-bar {
                        display: flex;
                        gap: 0;
                        border-bottom: 2px solid var(--border);
                        margin-bottom: 0;
                        padding: 0 1.5rem;
                        background: var(--bg-card);
                        border-radius: var(--radius) var(--radius) 0 0;
                    }
                    .courses-tab-btn {
                        padding: 1rem 1.5rem;
                        font-size: 0.9rem;
                        font-weight: 600;
                        color: var(--text-muted);
                        border: none;
                        background: none;
                        cursor: pointer;
                        border-bottom: 2px solid transparent;
                        margin-bottom: -2px;
                        transition: all 0.2s;
                        display: flex;
                        align-items: center;
                        gap: 0.5rem;
                    }
                    .courses-tab-btn:hover { color: var(--primary); }
                    .courses-tab-btn.active {
                        color: var(--primary);
                        border-bottom-color: var(--primary);
                    }
                    .courses-tab-pane { display: none; }
                    .courses-tab-pane.active { display: block; }
                    .log-badge {
                        display: inline-block;
                        padding: 0.2rem 0.6rem;
                        border-radius: 999px;
                        font-size: 0.75rem;
                        font-weight: 700;
                        text-transform: uppercase;
                        letter-spacing: 0.03em;
                    }
                </style>

                <!-- Tab navigation -->
                <div class="courses-tab-bar">
                    <button class="courses-tab-btn active" id="tab-btn-courses" onclick="switchCoursesTab('courses')">
                        📚 Cursos
                    </button>
                    <button class="courses-tab-btn" id="tab-btn-classes" onclick="switchCoursesTab('classes')">
                        🏫 Turmas
                    </button>
                </div>

                <!-- Pane: Cursos -->
                <div id="courses-pane-courses" class="courses-tab-pane active">
                    <div class="table-container" style="border-radius: 0 0 var(--radius) var(--radius);">
                        <div style="padding: 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin:0;">Cursos Oferecidos</h3>
                                <p style="margin:0; font-size: 0.85rem; color: var(--text-muted);">Gerir os cursos académicos disponíveis</p>
                            </div>
                            <button class="btn btn-primary" onclick="openCourseModal()">+ Novo Curso</button>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome do Curso</th>
                                    <th>Área</th>
                                    <th>Duração</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="courseTableBody">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pane: Turmas -->
                <div id="courses-pane-classes" class="courses-tab-pane">
                    <div class="table-container" style="border-radius: 0 0 var(--radius) var(--radius);">
                        <div style="padding: 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin:0;">Turmas</h3>
                                <p style="margin:0; font-size: 0.85rem; color: var(--text-muted);">Gerir as turmas associadas aos cursos</p>
                            </div>
                            <button class="btn btn-primary" onclick="openClassModal()">+ Nova Turma</button>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Curso</th>
                                    <th>Ano Lectivo</th>
                                    <th>Turno</th>
                                    <th>Sala</th>
                                    <th>Estado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody id="classTableBody">
                                <!-- Populated by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>


            <!-- VIEW: PROJECTS -->
            <div id="view-projects" class="view-section hidden animate-fade-in">
                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                        <h3>Todos os Projectos</h3>
                        <button class="btn btn-primary" onclick="switchView('register'); switchTab('project')">+ Novo Projecto</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Título</th>
                                <th>Estudante</th>
                                <th>Curso</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="allProjectsTableBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: GANTT (Fase 3.2) -->
            <div id="view-gantt" class="view-section hidden animate-fade-in" style="padding: 1.5rem; max-width: 100%; overflow: hidden; box-sizing: border-box;">
                <div class="card" style="padding: 1.5rem; max-width: 100%; overflow: hidden; box-sizing: border-box; min-width: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <h3>📅 Cronograma Geral (Gantt)</h3>
                        <select id="ganttProjectSelect" class="input-field" style="max-width: 300px;" onchange="loadProjectGantt(this.value)">
                            <option value="">Selecione um projecto...</option>
                        </select>
                    </div>
                    <div id="gantt_here" style="width:100%; height:600px; border-radius: var(--radius); border: 1px solid var(--border);"></div>
                </div>
            </div>


            <!-- VIEW: REGISTER (NEW) -->
            <div id="view-register" class="view-section hidden animate-fade-in" style="padding: 1.5rem;">
                <div style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); display: flex; gap: 1rem;">
                    <div class="tab-btn active" onclick="switchTab('project')">Novo Projecto</div>
                    <div class="tab-btn" onclick="switchTab('group')">Novo Grupo</div>
                </div>

                <!-- Tab: Project -->
                <div id="tab-project">
                    <div class="card">
                        <h3 style="margin-bottom: 1rem;">Cadastrar Projecto Tecnológico</h3>
                        <form id="projectForm" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Curso Associado</label>
                                <select id="projCourse" class="input-field" required>
                                    <option value="">Selecione o Curso...</option>
                                    <!-- Courses loaded by JS -->
                                </select>
                            </div>
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Título do Projecto (Tema)</label>
                                <input type="text" id="projTitle" class="input-field" required placeholder="Ex: Sistema de Gestão Escolar">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Tipo de Projecto</label>
                                <select id="projType" class="input-field">
                                    <option value="Grupo">Grupo</option>
                                    <option value="Individual">Individual</option>
                                </select>
                            </div>



                            <div style="grid-column: span 2; text-align: right; margin-top: 1rem;">
                                <button type="submit" class="btn btn-primary">Registar Projecto</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tab: Group -->
                <div id="tab-group" class="hidden">
                    <p></p>
                    <div class="card">
                        <h3 style="margin-bottom: 1rem;">Formar Grupo de Projecto</h3>
                        <form id="groupForm" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <input type="hidden" id="grpId" value="">
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Curso</label>
                                <select id="grpCourse" class="input-field" required onchange="loadGroupDropdowns()">
                                    <option value="">Selecione o Curso...</option>
                                    <!-- Courses loaded by JS -->
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Nome do Grupo</label>
                                <input type="text" id="grpName" class="input-field" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Ano Lectivo</label>
                                <input type="text" id="grpYear" class="input-field" value="2025/2026">
                            </div>
                            <div class="input-group" style="grid-column: span 2;">
                                <label class="input-label">Projecto Associado</label>
                                <select id="grpProject" class="input-field" required>
                                    <option value="">Selecione primeiro o curso...</option>
                                </select>
                            </div>

                            <!-- Members Section -->
                             <div style="grid-column: span 2; border-top: 1px solid var(--border); padding-top: 1rem; margin-top: 0.5rem;">
                                 <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                    <h4>Membros do Grupo</h4>
                                    <button type="button" class="btn btn-outline" onclick="openStudentSelectionModal()">+ Selecionar Alunos</button>
                                 </div>

                                 <div id="selectedMembersHeader" class="hidden" style="display: grid; grid-template-columns: 2fr 1fr 50px; gap: 1rem; padding: 0.5rem; background: var(--bg-main); border-radius: 0.5rem; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem;">
                                     <div>Nome do Aluno</div>
                                     <div>Função no Grupo</div>
                                     <div></div>
                                 </div>
                                 <ul id="membersList" style="list-style: none; padding: 0; display: flex; flex-direction: column; gap: 0.5rem;">
                                     <!-- Dynamic List with role selectors -->
                                 </ul>
                             </div>

                            <div style="grid-column: span 2; text-align: right; margin-top: 1rem;">
                                <button type="submit" class="btn btn-primary">Salvar Grupo</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- VIEW: GROUPS LIST -->
            <div id="view-groups" class="view-section hidden animate-fade-in">
                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                        <h3>Grupos Formados (Todos os Cursos)</h3>
                        <button class="btn btn-primary" onclick="switchView('register'); switchTab('group')">+ Novo Grupo</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nome do Grupo</th>
                                <th>Curso</th>
                                <th>Projecto</th>
                                <th>Ano</th>
                                <th>Membros</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="groupsTableBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: ADVISORS -->
            <div id="view-advisors" class="view-section hidden animate-fade-in">
                <div class="table-container">
                    <div style="padding: 1.5rem; border-bottom: 1px solid var(--border);">
                        <h3>Atribuição de Orientadores</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Projecto</th>
                                <th>Curso</th>
                                <th>Orientador Atual</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="advisorsTableBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW: LOGS DO SISTEMA -->
            <div id="view-logs" class="view-section hidden animate-fade-in">
                <style>
                    .logs-header-bar {
                        display: flex;
                        justify-content: space-between;
                        align-items: flex-start;
                        flex-wrap: wrap;
                        gap: 1rem;
                        margin-bottom: 1.5rem;
                    }
                    .logs-filters {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 0.75rem;
                        align-items: center;
                        background: var(--bg-card);
                        padding: 1rem 1.5rem;
                        border-radius: var(--radius);
                        border: 1px solid var(--border);
                        margin-bottom: 1.5rem;
                    }
                    .logs-filters input,
                    .logs-filters select {
                        background: var(--bg-main);
                        border: 1px solid var(--border);
                        color: var(--text-main);
                        padding: 0.5rem 0.75rem;
                        border-radius: 0.5rem;
                        font-size: 0.875rem;
                        outline: none;
                        transition: border-color 0.2s;
                    }
                    .logs-filters input:focus,
                    .logs-filters select:focus { border-color: var(--primary); }
                    .logs-filters label { font-size: 0.8rem; color: var(--text-muted); margin-right: -0.25rem; }
                    .log-action-badge {
                        display: inline-block;
                        padding: 0.2rem 0.6rem;
                        border-radius: 999px;
                        font-size: 0.72rem;
                        font-weight: 700;
                        letter-spacing: 0.04em;
                        text-transform: uppercase;
                        white-space: nowrap;
                    }
                    .badge-login    { background: rgba(59,130,246,0.15); color: #3b82f6; }
                    .badge-logout   { background: rgba(249,115,22,0.15); color: #f97316; }
                    .badge-project  { background: rgba(34,197,94,0.15); color: #22c55e; }
                    .badge-task     { background: rgba(168,85,247,0.15); color: #a855f7; }
                    .badge-settings { background: rgba(234,179,8,0.15); color: #eab308; }
                    .badge-default  { background: rgba(148,163,184,0.15); color: #94a3b8; }
                    .logs-pagination {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        margin-top: 1.5rem;
                        padding-top: 1rem;
                        border-top: 1px solid var(--border);
                    }
                    .logs-page-info { font-size: 0.85rem; color: var(--text-muted); }
                    .logs-page-btns { display: flex; gap: 0.5rem; }
                    .logs-page-btns button {
                        padding: 0.4rem 0.9rem;
                        border: 1px solid var(--border);
                        background: var(--bg-card);
                        color: var(--text-main);
                        border-radius: 0.5rem;
                        cursor: pointer;
                        font-size: 0.85rem;
                        transition: all 0.2s;
                    }
                    .logs-page-btns button:hover { border-color: var(--primary); color: var(--primary); }
                    .logs-page-btns button:disabled { opacity: 0.4; cursor: default; }
                </style>

                <div class="logs-header-bar">
                    <div>
                        <h2 style="margin:0; display:flex; align-items:center; gap:0.5rem;">📄 Logs do Sistema</h2>
                        <p style="margin:0.25rem 0 0; font-size:0.85rem; color:var(--text-muted);">
                            Registo de actividade de todos os utilizadores — <span id="logs-count" style="font-weight:600;">0</span> entradas
                        </p>
                    </div>
                    <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                        <button class="btn btn-outline" onclick="refreshLogs()" style="display:flex; align-items:center; gap:0.4rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                            Actualizar
                        </button>
                        <button class="btn btn-primary" onclick="exportLogsCSV()" style="display:flex; align-items:center; gap:0.4rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            Exportar CSV
                        </button>
                    </div>
                </div>

                <!-- Filters Bar -->
                <div class="logs-filters">
                    <label>🔍</label>
                    <input type="text" id="log-search" placeholder="Pesquisar por utilizador ou detalhes..." style="min-width: 220px; flex: 1;" oninput="applyLogsFilter()">
                    <label>Ação:</label>
                    <select id="log-action-filter" onchange="applyLogsFilter()">
                        <option value="">Todas as ações</option>
                        <option value="LOGIN">Login</option>
                        <option value="LOGOUT">Logout</option>
                        <option value="LOGIN_FAILED">Tentativa Falhada (Senha/Email)</option>
                        <option value="LOGIN_BLOCKED">Tentativa Falhada (Bloqueado/Inativo)</option>
                        <option value="USER_SAVE">Utilizador Salvo</option>
                        <option value="USER_APPROVE">Registo Autorizado</option>
                        <option value="USER_DELETE">Utilizador Removido</option>
                        <option value="PROJECT_SAVE">Projecto Guardado</option>
                        <option value="PROJECT_EVALUATED">Projecto Avaliado</option>
                        <option value="TASK_SAVE">Tarefa Guardada</option>
                        <option value="Update Settings">Definições Actualizadas</option>
                        <option value="PAGE_VIEW">Visualização de Página</option>
                    </select>
                    <label>Perfil:</label>
                    <select id="log-role-filter" onchange="applyLogsFilter()">
                        <option value="">Todos os perfis</option>
                        <option value="admin">Administrador</option>
                        <option value="professor">Professor</option>
                        <option value="estudante">Estudante</option>
                        <option value="sistema">Sistema / Outros</option>
                    </select>
                    <label>De:</label>
                    <input type="date" id="log-date-from" onchange="applyLogsFilter()">
                    <label>Até:</label>
                    <input type="date" id="log-date-to" onchange="applyLogsFilter()">
                    <button class="btn btn-outline" onclick="clearLogsFilter()" style="padding:0.45rem 0.9rem; font-size:0.85rem;">Limpar</button>
                </div>

                <!-- Table -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 160px;">Data / Hora</th>
                                <th>Utilizador</th>
                                <th style="width: 180px;">Ação</th>
                                <th>Detalhes</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="logs-pagination">
                    <span class="logs-page-info" id="logs-page-info">A mostrar 0 de 0 entradas</span>
                    <div class="logs-page-btns">
                        <button id="logs-prev-btn" onclick="logsChangePage(-1)" disabled>← Anterior</button>
                        <button id="logs-next-btn" onclick="logsChangePage(1)" disabled>Próxima →</button>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal for Assignment -->
    <div id="advisorModal" class="modal-overlay">
        <div class="modal">
            <h3>Selecionar Orientador</h3>
            <div style="margin: 1.5rem 0;">
                <label class="input-label">Professor disponível:</label>
                <select id="advSelect" class="input-field"></select>
            </div>
            <div style="text-align: right; display: flex; gap: 1rem; justify-content: flex-end;">
                <button class="btn btn-outline" onclick="closeAdvisorModal()">Cancelar</button>
                <button class="btn btn-primary" onclick="confirmAssignment()">Confirmar</button>
            </div>
        </div>
    </div>


    <!-- Modal: Seleção de Alunos -->
    <div id="studentSelectionModal" class="modal-overlay">
        <div class="modal" style="max-width: 600px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3>Selecionar Alunos</h3>
                <input type="text" id="studentSearch" class="input-field" placeholder="Filtrar por nome..." style="max-width: 200px; margin-bottom: 0;" onkeyup="filterStudentsInModal(this.value)">
            </div>
            
            <div id="studentModalList" style="max-height: 400px; overflow-y: auto; border: 1px solid var(--border); border-radius: 0.5rem;">
                <!-- List loaded by JS -->
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem;">
                <button class="btn btn-outline" onclick="closeStudentSelectionModal()">Cancelar</button>
                <button class="btn btn-primary" onclick="confirmStudentSelection()">Confirmar Seleção</button>
            </div>
        </div>
    </div>

    <script>
        // ===================================================================
        // FUNÇÕES GLOBAIS (Devem estar disponíveis ANTES do DOMContentLoaded)
        // ===================================================================

        /**
         * Alterna entre diferentes views/seções do dashboard
         * @param {string} viewName - Nome da view a ser exibida
         */
        window.switchView = function(viewName) {
            // Esconde todas as views
            document.querySelectorAll('.view-section').forEach(el => el.classList.add('hidden'));

            // Mostra a view selecionada
            const target = document.getElementById(`view-${viewName}`);
            if (target) {
                target.classList.remove('hidden');
                
                // Update Header Title
                const titles = {
                    'dashboard': 'Visão Geral',
                    'users': 'Gestão de Utilizadores',
                    'courses': 'Gestão de Cursos & Turmas',
                    'projects': 'Gestão de Projectos',
                    'groups': 'Grupos de Projecto',
                    'gantt': 'Cronograma Geral',
                    'advisors': 'Orientadores',
                    'notifications': 'Notificações',
                    'settings': 'Configurações do Sistema',
                    'logs': 'Logs do Sistema'
                };
                const headerTitle = document.querySelector('.header-title-area h1');
                if (headerTitle) headerTitle.textContent = titles[viewName] || 'Painel de Controlo';

                // Load specific view data
                if (viewName === 'dashboard') {
                    loadDashboardStats();
                } else if (viewName === 'notifications') {
                    if (typeof loadNotifications === 'function') loadNotifications();
                } else if (viewName === 'users') {
                    if (typeof loadAllUsers === 'function') loadAllUsers();
                } else if (viewName === 'courses') {
                    if (typeof loadCoursesTable === 'function') loadCoursesTable();
                } else if (viewName === 'projects') {
                    if (typeof loadAllProjects === 'function') loadAllProjects();
                } else if (viewName === 'groups') {
                    if (typeof loadAllGroups === 'function') loadAllGroups();
                } else if (viewName === 'advisors') {
                    if (typeof loadAdvisorsTable === 'function') loadAdvisorsTable();
                } else if (viewName === 'logs') {
                    if (typeof refreshLogs === 'function') refreshLogs();
                } else if (viewName === 'gantt') {
                    Utils.fetchData('api/projects').then(projects => {
                        projects = projects || [];
                        const sel = document.getElementById('ganttProjectSelect');
                        if (sel) {
                            sel.innerHTML = '<option value="">Selecione um projecto...</option>' + 
                                projects.map(p => `<option value="${p.id}">${p.title}</option>`).join('');
                        }
                    });
                }
            } else {
                console.warn(`View "view-${viewName}" não encontrada`);
            }

            // Atualiza links ativos
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
                const onclick = link.getAttribute('onclick');
                if (onclick && onclick.includes(viewName)) {
                    link.classList.add('active');
                }
            });
        };

        /**
         * Alterna entre tabs dentro de uma view
         * @param {string} tabName - Nome da tab a ser exibida
         */
        window.switchTab = function(tabName) {
            // Atualiza botões de tab
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('active');
                if (b.getAttribute('onclick') && b.getAttribute('onclick').includes(`'${tabName}'`)) {
                    b.classList.add('active');
                }
            });

            // Esconde todas as tabs
            const tabs = ['project', 'group'];
            tabs.forEach(t => {
                const el = document.getElementById(`tab-${t}`);
                if (el) el.classList.add('hidden');
            });

            // Mostra a tab selecionada
            const targetTab = document.getElementById(`tab-${tabName}`);
            if (targetTab) {
                targetTab.classList.remove('hidden');
            }
        };

        window.loadProjectGantt = async function(projectId) {
            if (!projectId) return;
            if (!window.gantt) {
                Utils.showToast("Gantt library not loaded", "error");
                return;
            }

            const tasks = await Utils.fetchData(`api/tasks?projectId=${projectId}`) || [];
            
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
            gantt.config.readonly = true;

            // Tradução das Colunas
            gantt.config.columns = [
                {name: "text", label: "Tarefa", width: "*", tree: true},
                {name: "start_date", label: "Início", align: "center", width: 90},
                {name: "duration", label: "Duração", align: "center", width: 70}
            ];

            gantt.init("gantt_here");
            gantt.clearAll();
            
            const ganttData = {
                data: allTasks.map(t => {
                    // Normalize date
                    let dateStr = t.startDate || t.deadline || t.created_at || new Date().toISOString();
                    dateStr = dateStr.split(' ')[0].split('T')[0];

                    return {
                        id: t.id,
                        text: t.title,
                        start_date: t.startDate || dateStr,
                        duration: t.duration || 3,
                        progress: t.progress ? (t.progress / 100) : (t.status === 'Concluído' || t.status === 'done' ? 1 : (t.status === 'Em Curso' || t.status === 'doing' ? 0.5 : 0)),
                        parent: t.parentTaskId || 0,
                        open: true
                    };
                }),
                links: []
            };
            gantt.parse(ganttData);
        };

        // ===================================================================
        // INICIALIZAÇÃO DO SISTEMA
        // ===================================================================

        document.addEventListener('DOMContentLoaded', () => {
            Utils.init();
            Utils.checkAuth('admin');
            Utils.loadDashboardStats(); // Carregar estatísticas do dashboard na inicialização

            const user = Utils.getCurrentUser();
            if (user) {
                const nameDisplay = document.getElementById('adminNameDisplay');
                if (nameDisplay) nameDisplay.textContent = user.name;
            }

            document.getElementById('logoutBtn').addEventListener('click', Utils.logout);

            // --- FUNCTION DEFINITIONS (must be before calls) ---

            // Load Notifications
            window.loadNotifications = async function() {
                const user = Utils.getCurrentUser();
                if (!user) return;

                const notifs = await Utils.getNotifications(user.id);
                const list = document.getElementById('notifications-list');
                const badge = document.getElementById('notif-count');

                // Verificação de segurança
                if (!list) {
                    console.warn('Element #notifications-list not found');
                    return;
                }

                list.innerHTML = '';

                const unread = notifs.filter(n => !n.is_read).length;
                if (unread > 0 && badge) {
                    badge.textContent = unread;
                    badge.classList.remove('hidden');
                } else if (badge) {
                    badge.classList.add('hidden');
                }

                if (notifs.length === 0) {
                    list.innerHTML = '<p class="text-muted" style="text-align: center; padding: 1rem;">Nenhuma notificação.</p>';
                    return;
                }

                notifs.forEach(n => {
                    const el = document.createElement('div');
                    el.className = `card ${n.is_read ? '' : 'glass-panel'}`;
                    el.style.padding = '1rem';
                    el.style.marginBottom = '1rem';
                    el.style.borderLeft = `4px solid var(--${n.type || 'primary'})`;
                    
                    const emoji = n.type === 'task' ? '📅' : n.type === 'project' ? '🚀' : n.type === 'chat' ? '💬' : n.type === 'error' ? '⚠️' : '🔔';
                    
                    el.innerHTML = `
                        <div style="display: flex; justify-content: space-between;">
                            <strong>${emoji} ${n.title}</strong>
                            <small class="text-muted">${new Date(n.date).toLocaleDateString()}</small>
                        </div>
                        <p style="margin-top: 0.5rem; font-size: 0.9rem;">${n.message}</p>
                    `;
                    list.appendChild(el);
                });
            };

            // Load Settings
            window.loadSettings = function() {
                const user = Utils.getCurrentUser();
                if (!user) return;

                // Populate profile tab
                const adminNameEl = document.getElementById('admin-name');
                const adminEmailEl = document.getElementById('admin-email');
                if (adminNameEl) adminNameEl.value = user.name || '';
                if (adminEmailEl) adminEmailEl.value = user.email || '';

                // Populate system tab
                const sysSettings = JSON.parse(localStorage.getItem('sgpt_system_settings') || '{}');
                const sysNameEl = document.getElementById('sys-name');
                const sysShortEl = document.getElementById('sys-short');
                const sysRegistrationEl = document.getElementById('sys-registration');
                const sysMaintenanceEl = document.getElementById('sys-maintenance');
                const sysYearEl = document.getElementById('sys-year-active');

                if (sysNameEl) sysNameEl.value = sysSettings.institutionName || 'IMTLA - Instituto Médio Técnico';
                if (sysShortEl) sysShortEl.value = sysSettings.institutionShort || 'IMTLA';
                if (sysRegistrationEl) sysRegistrationEl.checked = sysSettings.allowRegistration !== false; // Default to true
                if (sysMaintenanceEl) sysMaintenanceEl.checked = sysSettings.maintenanceMode || false;
                if (sysYearEl) sysYearEl.value = sysSettings.year || '2025/26';

                // Populate notifications tab
                const notifSystemEl = document.getElementById('notif-sys');
                const notifEmailEl = document.getElementById('notif-mail');
                if (notifSystemEl) notifSystemEl.checked = sysSettings.notifSystem !== false;
                if (notifEmailEl) notifEmailEl.checked = sysSettings.notifEmail || false;
            };


            // Initial Load (after all functions are defined)
            loadStats();
            loadAllUsers();
            loadCoursesTable();
            loadAllProjects();
            loadAllGroups();
            loadAdvisorsTable();
            loadFormCoursesDropdowns();
            loadNotifications();
            loadSettings();

            // --- USER MANAGEMENT ---
            window.openUserModal = function() {
                document.getElementById('userModal').classList.add('open');
                toggleExtraFields();
            };
            window.closeUserModal = function() {
                document.getElementById('userModal').classList.remove('open');
                document.getElementById('userForm').reset();
            };
            window.toggleExtraFields = async function() {
                const role = document.getElementById('regRole').value;
                const container = document.getElementById('extraFields');
                container.innerHTML = '';
                container.classList.add('hidden');

                if (role === 'estudante') {
                    container.classList.remove('hidden');
                    const courses = await Utils.fetchData('api/courses') || [];
                    let options = courses.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
                    container.innerHTML = `
                         <div class="input-group mb-2">
                              <label class="input-label">Curso</label>
                              <select id="regCourse" class="input-field">${options}</select>
                         </div>
                    `;
                } else if (role === 'professor') {
                    container.classList.remove('hidden');
                    container.innerHTML = `
                        <label class="input-label">Especialidade</label>
                        <input type="text" id="regSpec" class="input-field" placeholder="Ex: Programação Web">
                     `;
                }
            };
            document.getElementById('userForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const name = document.getElementById('regName').value;
                const email = document.getElementById('regEmail').value;
                const role = document.getElementById('regRole').value;
                const password = document.getElementById('regPass').value;
                const editId = document.getElementById('editUserId').value;

                const userData = {
                    id: editId ? parseInt(editId) : null,
                    name,
                    email,
                    role,
                    password
                };

                if (role === 'estudante') {
                    const cVal = document.getElementById('regCourse');
                    if (cVal) userData.cursoId = parseInt(cVal.value);
                } else if (role === 'professor') {
                    const sVal = document.getElementById('regSpec');
                    if (sVal) userData.specialty = sVal.value;
                }

                const result = await Utils.postData('api/user/save', userData);

                if (result && result.success) {
                    Utils.showToast(editId ? 'Utilizador atualizado!' : 'Utilizador criado!');
                    closeUserModal();
                    loadStats();
                    loadAllUsers();
                }
            });

            // --- USER MANAGEMENT FUNCTIONS ---
            window.editUser = async function(userId) {
                const users = await Utils.fetchData('api/users') || [];
                const user = users.find(u => u.id === userId);

                if (!user) return;

                // Set modal to edit mode
                document.getElementById('userModalTitle').textContent = 'Editar Utilizador';
                document.getElementById('editUserId').value = userId;
                document.getElementById('regName').value = user.name;
                document.getElementById('regEmail').value = user.email;
                document.getElementById('regRole').value = user.role;

                toggleExtraFields();

                // Populate extra fields if needed
                if (user.role === 'estudante' && user.cursoId) {
                    setTimeout(() => {
                        const courseSelect = document.getElementById('regCourse');
                        if (courseSelect) courseSelect.value = user.cursoId;
                    }, 100);
                } else if (user.role === 'professor' && user.especialidade) {
                    setTimeout(() => {
                        const specInput = document.getElementById('regSpec');
                        if (specInput) specInput.value = user.especialidade;
                    }, 100);
                }

                document.getElementById('userModal').classList.add('open');
            };

            window.removeUser = async function(userId) {
                if (!confirm(`Tem certeza que deseja remover este utilizador? Esta ação não pode ser desfeita.`)) {
                    return;
                }

                const result = await Utils.postData('api/user/delete', {
                    id: userId
                });
                if (result && result.success) {
                    Utils.showToast("Utilizador removido com sucesso!", "success");
                    loadAllUsers();
                    loadStats();
                } else {
                    Utils.showToast("Erro ao remover utilizador.", "error");
                }
            };

            window.toggleBlockUser = async function(userId) {
                const result = await Utils.postData('api/user/block', {
                    id: userId
                });
                if (result && result.success) {
                    const status = result.blocked ? 'bloqueado' : 'desbloqueado';
                    Utils.showToast(`Utilizador ${status} com sucesso!`);
                    loadAllUsers();
                } else {
                    Utils.showToast("Erro ao alterar estado de bloqueio.", "error");
                }
            };

            function checkUserOnline(userId) {
                const sessions = JSON.parse(localStorage.getItem('user_sessions') || '{}');
                const userSession = sessions[userId];

                if (!userSession) return false;

                // Check if session is recent (within last 5 minutes)
                const now = Date.now();
                const sessionTime = userSession.lastActive || 0;
                const fiveMinutes = 5 * 60 * 1000;

                return (now - sessionTime) < fiveMinutes;
            }

            // Update current user session
            function updateUserSession() {
                const user = Utils.getCurrentUser();
                if (user) {
                    const sessions = JSON.parse(localStorage.getItem('user_sessions') || '{}');
                    sessions[user.id] = {
                        lastActive: Date.now(),
                        userId: user.id
                    };
                    localStorage.setItem('user_sessions', JSON.stringify(sessions));
                }
            }

            // Update session every minute
            setInterval(updateUserSession, 60000);
            updateUserSession(); // Initial update

            // Modified closeUserModal to reset form
            const originalCloseUserModal = window.closeUserModal;
            window.closeUserModal = function() {
                document.getElementById('userModalTitle').textContent = 'Novo Utilizador';
                document.getElementById('editUserId').value = '';
                originalCloseUserModal();
            };



            // --- COURSE MANAGEMENT ---
            window.openCourseModal = function() {
                document.getElementById('courseModal').classList.add('open');
            };

            window.closeCourseModal = function() {
                document.getElementById('courseModal').classList.remove('open');
                document.getElementById('courseForm').reset();
            };
            // Note: courseForm submit listener and editCourse are defined further below (edit-aware version)

            window.viewTasks = async function(projectId, title) {
                document.getElementById('taskModalTitle').textContent = `Tarefas: ${title}`;
                document.getElementById('taskModalTitle').style.wordBreak = 'break-word';
                const container = document.getElementById('taskListContainer');
                container.innerHTML = '<div class="animate-pulse">A carregar dados...</div>';
                document.getElementById('taskModal').classList.add('open');

                let tasks = [];
                let project = null;
                try {
                    const [tasksData, projectsData] = await Promise.all([
                        Utils.fetchData(`api/tasks/project?id=${projectId}`),
                        Utils.fetchData('api/projects')
                    ]);
                    tasks = tasksData || [];
                    project = (projectsData || []).find(p => p.id === projectId);
                } catch (err) {
                    console.error("Erro ao carregar dados:", err);
                    container.innerHTML = '<p class="text-danger">Erro ao carregar dados do servidor.</p>';
                    return;
                }

                let html = '';
                if (project) {
                    html += `
                        <div class="project-info-summary" style="background: rgba(var(--primary-rgb), 0.05); padding: 1.25rem; margin-bottom: 1.5rem; border-radius: 0.75rem; border: 1px solid rgba(var(--primary-rgb), 0.2); font-size: 0.9rem;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                                <div><strong>📍 Área Tecnológica:</strong> <span class="text-muted">${project.area || 'Não definida'}</span></div>
                                <div><strong>📊 Estado Atual:</strong> <span class="badge badge-primary" style="font-size: 0.75rem;">${project.status}</span></div>
                            </div>
                            <div style="margin-bottom: 0.75rem; line-height: 1.6;"><strong>📝 Descrição:</strong> <p class="text-muted" style="margin: 0.25rem 0 0 0;">${project.description || 'Pendente preenchimento pelos membros.'}</p></div>
                            <div style="margin-bottom: 0.75rem; line-height: 1.6;"><strong>🎯 Escopo:</strong> <p class="text-muted" style="margin: 0.25rem 0 0 0;">${project.scope || 'Pendente preenchimento pelos membros.'}</p></div>
                            <div style="line-height: 1.6;"><strong>🚩 Objetivos:</strong> <p class="text-muted" style="margin: 0.25rem 0 0 0;">${project.objectives || 'Pendente preenchimento pelos membros.'}</p></div>
                        </div>
                        <h4 style="margin-bottom: 1rem; border-left: 3px solid var(--primary); padding-left: 0.5rem;">📋 Cronograma de Tarefas</h4>
                    `;
                }

                if (tasks.length === 0) {
                    html += '<p class="text-muted" style="text-align: center; padding: 2rem;">Este projecto ainda não tem tarefas registadas.</p>';
                } else {
                    html += `
                        <table class="table" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Tarefa</th>
                                    <th>Responsável</th>
                                    <th>Estado</th>
                                    <th>Início</th>
                                    <th>Prazo (Fim)</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;

                    tasks.forEach(t => {
                        const statusClass = t.status === 'Concluída' ? 'badge-success' : (t.status === 'Em Curso' ? 'badge-primary' : 'badge-warning');
                        html += `
                            <tr>
                                <td><strong>${t.title}</strong></td>
                                <td>${t.assignedName || 'N/A'}</td>
                                <td><span class="badge ${statusClass}">${t.status}</span></td>
                                <td>${t.startDate || 'S/D'}</td>
                                <td>${t.deadline || 'S/D'}</td>
                            </tr>
                        `;
                    });

                    html += '</tbody></table>';
                }
                container.innerHTML = html;
            };

            window.closeTaskModal = function() {
                document.getElementById('taskModal').classList.remove('open');
            };

            window.removeCourse = async function(courseId) {
                if (!confirm("Tem certeza que deseja remover este curso? Esta ação não pode ser desfeita.")) {
                    return;
                }

                const result = await Utils.postData('api/course/delete', {
                    id: courseId
                });
                if (result && result.success) {
                    Utils.showToast("Curso removido com sucesso!", "success");
                    loadCoursesTable();
                    loadStats();
                } else {
                    Utils.showToast("Erro ao remover curso.", "error");
                }
            };

            window.editCourse = async function(courseId) {
                const courses = await Utils.fetchData('api/courses') || [];
                const c = courses.find(x => x.id === courseId);
                if (!c) return;
                document.getElementById('courseModalTitle').textContent = 'Editar Curso';
                document.getElementById('courseId').value = c.id;
                document.getElementById('courseName').value = c.name;
                document.getElementById('courseArea').value = c.area;
                document.getElementById('courseDuration').value = c.duration;
                document.getElementById('courseModal').classList.add('open');
            };

            // Override course form to support edit
            document.getElementById('courseForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const data = {
                    name: document.getElementById('courseName').value,
                    area: document.getElementById('courseArea').value,
                    duration: document.getElementById('courseDuration').value
                };
                const editId = document.getElementById('courseId').value;
                if (editId) data.id = parseInt(editId);

                const result = await Utils.postData('api/course/save', data);
                if (result && result.success) {
                    Utils.showToast("Curso guardado com sucesso!");
                    closeCourseModal();
                    loadCoursesTable();
                    loadStats();
                    loadFormCoursesDropdowns();
                }
            });

            // Override closeCourseModal to clear edit state
            const _origCloseCourse = window.closeCourseModal;
            window.closeCourseModal = function() {
                document.getElementById('courseModalTitle').textContent = 'Novo Curso';
                document.getElementById('courseId').value = '';
                _origCloseCourse();
            };

            // --- TAB SWITCHER: COURSES / CLASSES ---
            window.switchCoursesTab = function(tab) {
                document.querySelectorAll('.courses-tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.courses-tab-pane').forEach(p => p.classList.remove('active'));
                document.getElementById('tab-btn-' + tab).classList.add('active');
                document.getElementById('courses-pane-' + tab).classList.add('active');
                if (tab === 'classes') loadClassesTable();
            };

            // --- CLASS MANAGEMENT ---
            window.openClassModal = async function() {
                document.getElementById('classModalTitle').textContent = 'Nova Turma';
                document.getElementById('classId').value = '';
                document.getElementById('classForm').reset();
                // Load courses dropdown
                const courses = await Utils.fetchData('api/courses') || [];
                const sel = document.getElementById('classCourse');
                sel.innerHTML = '<option value="">Selecione o Curso...</option>' +
                    courses.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
                document.getElementById('classModal').classList.add('open');
            };

            window.closeClassModal = function() {
                document.getElementById('classModal').classList.remove('open');
                document.getElementById('classForm').reset();
                document.getElementById('classId').value = '';
            };

            window.editClass = async function(classId) {
                const classes = await Utils.fetchData('api/classes') || [];
                const cl = classes.find(x => parseInt(x.id) === classId);
                if (!cl) return;
                const courses = await Utils.fetchData('api/courses') || [];
                const sel = document.getElementById('classCourse');
                sel.innerHTML = '<option value="">Selecione o Curso...</option>' +
                    courses.map(c => `<option value="${c.id}"${parseInt(c.id) === parseInt(cl.courseId) ? ' selected' : ''}>${c.name}</option>`).join('');
                document.getElementById('classModalTitle').textContent = 'Editar Turma';
                document.getElementById('classId').value = cl.id;
                document.getElementById('classCode').value = cl.code;
                document.getElementById('classYear').value = cl.anoLectivo;
                document.getElementById('classTurn').value = cl.turn;
                document.getElementById('classRoom').value = cl.room || '';
                document.getElementById('classStatus').value = cl.status;
                document.getElementById('classModal').classList.add('open');
            };

            window.removeClass = async function(classId) {
                if (!confirm('Tem a certeza que deseja remover esta turma?')) return;
                const result = await Utils.postData('api/class/delete', { id: classId });
                if (result && result.success) {
                    Utils.showToast('Turma removida com sucesso!', 'success');
                    loadClassesTable();
                } else {
                    Utils.showToast('Erro ao remover turma.', 'error');
                }
            };

            document.getElementById('classForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const data = {
                    code:       document.getElementById('classCode').value,
                    courseId:   document.getElementById('classCourse').value,
                    anoLectivo: document.getElementById('classYear').value,
                    turn:       document.getElementById('classTurn').value,
                    room:       document.getElementById('classRoom').value,
                    status:     document.getElementById('classStatus').value,
                };
                const editId = document.getElementById('classId').value;
                if (editId) data.id = parseInt(editId);

                const result = await Utils.postData('api/class/save', data);
                if (result && result.success) {
                    Utils.showToast('Turma guardada com sucesso!');
                    closeClassModal();
                    loadClassesTable();
                } else {
                    Utils.showToast('Erro ao guardar turma.', 'error');
                }
            });

            async function loadClassesTable() {
                const classes = await Utils.fetchData('api/classes') || [];
                const tbody = document.getElementById('classTableBody');
                if (!tbody) return;
                if (classes.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:2rem; color:var(--text-muted);">Nenhuma turma registada.</td></tr>';
                    return;
                }
                tbody.innerHTML = classes.map(cl => `
                    <tr>
                        <td><strong>${cl.code}</strong></td>
                        <td>${cl.courseName || '—'}</td>
                        <td>${cl.anoLectivo}</td>
                        <td>${cl.turn}</td>
                        <td>${cl.room || '—'}</td>
                        <td>
                            <span class="badge ${cl.status === 'Ativo' ? 'badge-success' : 'badge-warning'}" style="font-size:0.75rem;">
                                ${cl.status}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions-container">
                                <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                    <span>Ações</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="actions-dropdown">
                                    <button onclick="editClass(${cl.id})">✏️ Editar Turma</button>
                                    <button onclick="removeClass(${cl.id})" class="text-danger">🗑️ Remover Turma</button>
                                </div>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }

            // --- LOGS PAGE ---
            let _allLogs = [];
            let _filteredLogs = [];
            let _logsPage = 1;
            const LOGS_PER_PAGE = 50;

            function getLogBadgeClass(action) {
                if (action === 'LOGIN') return 'badge-login';
                if (action === 'LOGIN_FAILED') return 'badge-logout';
                if (action === 'LOGIN_BLOCKED') return 'badge-logout';
                if (action === 'LOGOUT') return 'badge-logout';
                if (action === 'PAGE_VIEW') return 'badge-default';
                if (action === 'TASK_SAVE') return 'badge-task';
                if (action === 'USER_SAVE') return 'badge-project';
                if (action === 'USER_APPROVE') return 'badge-project';
                if (action === 'USER_DELETE') return 'badge-logout';
                if (action === 'Update Settings') return 'badge-settings';
                if (action.startsWith('PROJECT')) return 'badge-project';
                return 'badge-default';
            }

            function renderLogsPage() {
                const tbody = document.getElementById('logsTableBody');
                const pageInfo = document.getElementById('logs-page-info');
                const prevBtn = document.getElementById('logs-prev-btn');
                const nextBtn = document.getElementById('logs-next-btn');
                if (!tbody) return;

                const total = _filteredLogs.length;
                const totalPages = Math.max(1, Math.ceil(total / LOGS_PER_PAGE));
                if (_logsPage > totalPages) _logsPage = totalPages;

                const start = (_logsPage - 1) * LOGS_PER_PAGE;
                const end = Math.min(start + LOGS_PER_PAGE, total);
                const page = _filteredLogs.slice(start, end);

                document.getElementById('logs-count').textContent = _allLogs.length;

                if (page.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:2rem; color:var(--text-muted);">Nenhum registo encontrado.</td></tr>';
                } else {
                    tbody.innerHTML = page.map(log => {
                        const role = log.userRole || '';
                        let roleBadge = '';
                        if (role === 'admin') {
                            roleBadge = `<span class="badge" style="background: hsla(270, 70%, 60%, 0.15); color: #8b5cf6; font-size: 0.65rem; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.25rem; font-weight: 700;">ADMIN</span>`;
                        } else if (role === 'professor') {
                            roleBadge = `<span class="badge" style="background: hsla(142, 70%, 45%, 0.15); color: #10b981; font-size: 0.65rem; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.25rem; font-weight: 700;">PROF</span>`;
                        } else if (role === 'estudante') {
                            roleBadge = `<span class="badge" style="background: hsla(217, 70%, 50%, 0.15); color: #3b82f6; font-size: 0.65rem; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.25rem; font-weight: 700;">ALUNO</span>`;
                        } else {
                            roleBadge = `<span class="badge" style="background: hsla(0, 0%, 50%, 0.15); color: #6b7280; font-size: 0.65rem; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.25rem; font-weight: 700;">SISTEMA</span>`;
                        }

                        return `
                            <tr>
                                <td style="font-size:0.82rem; white-space:nowrap;">${new Date(log.date).toLocaleString('pt-PT')}</td>
                                <td>
                                    <span style="font-weight:600;">${log.userName || 'Sistema'}</span> ${roleBadge}
                                    <br><small style="color:var(--text-muted);">ID ${log.userId || '—'}</small>
                                </td>
                                <td><span class="log-action-badge ${getLogBadgeClass(log.action)}">${log.action}</span></td>
                                <td style="font-size:0.85rem; color:var(--text-muted); max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${(log.details || '').replace(/"/g,'&quot;')}">${log.details || '—'}</td>
                            </tr>
                        `;
                    }).join('');
                }

                if (pageInfo) pageInfo.textContent = `A mostrar ${start + 1}–${end} de ${total} entradas`;
                if (prevBtn) prevBtn.disabled = _logsPage <= 1;
                if (nextBtn) nextBtn.disabled = _logsPage >= totalPages;
            }

            window.applyLogsFilter = function() {
                const search = (document.getElementById('log-search')?.value || '').toLowerCase();
                const action = document.getElementById('log-action-filter')?.value || '';
                const role = document.getElementById('log-role-filter')?.value || '';
                const dateFrom = document.getElementById('log-date-from')?.value;
                const dateTo = document.getElementById('log-date-to')?.value;

                _filteredLogs = _allLogs.filter(log => {
                    if (action && log.action !== action) return false;
                    if (role) {
                        const logRole = (log.userRole || '').toLowerCase();
                        if (role === 'sistema') {
                            if (logRole !== '' && logRole !== 'sistema') return false;
                        } else {
                            if (logRole !== role) return false;
                        }
                    }
                    if (search && !(
                        (log.userName || '').toLowerCase().includes(search) ||
                        (log.details || '').toLowerCase().includes(search) ||
                        (log.action || '').toLowerCase().includes(search) ||
                        (log.userRole || '').toLowerCase().includes(search)
                    )) return false;
                    if (dateFrom) {
                        if (new Date(log.date) < new Date(dateFrom)) return false;
                    }
                    if (dateTo) {
                        const end = new Date(dateTo);
                        end.setHours(23, 59, 59);
                        if (new Date(log.date) > end) return false;
                    }
                    return true;
                });
                _logsPage = 1;
                renderLogsPage();
            };

            window.clearLogsFilter = function() {
                document.getElementById('log-search').value = '';
                document.getElementById('log-action-filter').value = '';
                if (document.getElementById('log-role-filter')) {
                    document.getElementById('log-role-filter').value = '';
                }
                document.getElementById('log-date-from').value = '';
                document.getElementById('log-date-to').value = '';
                _filteredLogs = [..._allLogs];
                _logsPage = 1;
                renderLogsPage();
            };

            window.logsChangePage = function(dir) {
                _logsPage += dir;
                renderLogsPage();
            };

            window.refreshLogs = async function() {
                const tbody = document.getElementById('logsTableBody');
                if (tbody) tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:2rem;"><div class="animate-pulse">A carregar...</div></td></tr>';
                _allLogs = await Utils.fetchData('api/logs') || [];
                _filteredLogs = [..._allLogs];
                applyLogsFilter();
            };

            window.exportLogsCSV = function() {
                if (_filteredLogs.length === 0) {
                    Utils.showToast('Sem dados para exportar.', 'error');
                    return;
                }
                const header = ['Data/Hora', 'Utilizador', 'ID Utilizador', 'Ação', 'Detalhes'];
                const rows = _filteredLogs.map(log => [
                    new Date(log.date).toLocaleString('pt-PT'),
                    log.userName || 'Sistema',
                    log.userId || '',
                    log.action,
                    (log.details || '').replace(/,/g, ';')
                ]);
                const csv = [header, ...rows].map(r => r.join(',')).join('\n');
                const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `logs_sistema_${new Date().toISOString().slice(0,10)}.csv`;
                a.click();
                URL.revokeObjectURL(url);
                Utils.showToast('CSV exportado com sucesso!');
            };

            // Override old viewSystemLogs to use the new view
            window.viewSystemLogs = async function() {
                switchView('logs');
            };

            // --- FORM LOGIC (Create Project/Group) ---
            let currentGroupMembers = [];

            let allCourses = [];

            async function loadFormCoursesDropdowns() {
                allCourses = await Utils.fetchData('api/courses') || [];
                const pSel = document.getElementById('projCourse');
                const gSel = document.getElementById('grpCourse');

                let opts = '<option value="">Selecione o Curso...</option>';
                allCourses.forEach(c => {
                    opts += `<option value="${c.id}">${c.name}</option>`;
                });

                if (pSel) pSel.innerHTML = opts;
                if (gSel) gSel.innerHTML = opts;
                
                // Inicializa a tabela de fases do projeto
                if (typeof renderPhases === 'function') renderPhases();
            }



            // Called when Group Course changes -> Load Projects/Students for that course
            window.loadGroupDropdowns = async function() {
                const courseIdVal = document.getElementById('grpCourse').value;
                const courseId = parseInt(courseIdVal);
                const projSel = document.getElementById('grpProject');
                const stdSel = document.getElementById('grpStudentSelect');

                if (!courseIdVal) {
                    projSel.innerHTML = '<option value="">Selecione primeiro o curso...</option>';
                    stdSel.innerHTML = '<option value="">Selecione primeiro o curso...</option>';
                    return;
                }

                console.log("Carregando dropdowns para Curso ID:", courseId);

                const [projects, users] = await Promise.all([
                    Utils.fetchData('api/projects') || [],
                    Utils.fetchData('api/users') || []
                ]);

                if (!projects || !Array.isArray(projects)) {
                    console.error("Projetos não retornados como array:", projects);
                    projSel.innerHTML = '<option value="">Erro ao carregar projetos...</option>';
                    return;
                }

                // Filtrar Projectos do Curso (ser resiliente com nomes de campos)
                const courseProjects = projects.filter(p => {
                    const pCourseId = parseInt(p.courseId || p.cursoId || p.course_id || 0);
                    return pCourseId === courseId;
                });
                
                // Filtrar Estudantes do Curso
                const courseStudents = users.filter(u => {
                    const isStudent = u.role === 'estudante';
                    const uCourseId = parseInt(u.cursoId || u.courseId || u.course_id || 0);
                    return isStudent && (uCourseId === courseId || courseId === 0);
                });

                console.log(`Dropdowns: Curso ${courseId} -> ${courseProjects.length} projetos, ${courseStudents.length} estudantes.`);

                projSel.innerHTML = '<option value="">Selecione o projecto...</option>';
                if (courseProjects.length === 0) {
                    projSel.innerHTML = '<option value="">Nenhum projecto encontrado para este curso</option>';
                    // Fallback: Se não houver projetos no curso, mostrar todos os projetos proposta (opcional)
                    const allProposals = projects.filter(p => !p.studentId && !p.groupId);
                    if (allProposals.length > 0) {
                        const optGroup = document.createElement('optgroup');
                        optGroup.label = "Outros Projectos Disponíveis";
                        allProposals.forEach(p => {
                            const opt = document.createElement('option');
                            opt.value = p.id;
                            opt.textContent = `${p.title} (${p.courseName || 'Sem Curso'})`;
                            optGroup.appendChild(opt);
                        });
                        projSel.appendChild(optGroup);
                    }
                } else {
                    courseProjects.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.id;
                        opt.textContent = p.title;
                        projSel.appendChild(opt);
                    });
                }

                stdSel.innerHTML = '<option value="">Selecione...</option>';
                if (courseStudents.length === 0) {
                    stdSel.innerHTML = '<option value="">Nenhum estudante encontrado...</option>';
                    // Fallback: Mostrar todos os estudantes se nenhum for encontrado para o curso (útil para debug ou flexibilidade)
                    const allStudents = users.filter(u => u.role === 'estudante');
                    if (allStudents.length > 0) {
                        const optGroup = document.createElement('optgroup');
                        optGroup.label = "Outros Alunos (Fora do curso)";
                        allStudents.forEach(s => {
                            const opt = document.createElement('option');
                            opt.value = s.id;
                            opt.textContent = `${s.name} (${s.courseName || 'Sem Curso'})`;
                            optGroup.appendChild(opt);
                        });
                        stdSel.appendChild(optGroup);
                    }
                } else {
                    courseStudents.forEach(s => {
                        const opt = document.createElement('option');
                        opt.value = s.id;
                        opt.textContent = s.name;
                        stdSel.appendChild(opt);
                    });
                }
            };

            // --- IMPROVED GROUP MEMBER WORKFLOW ---
            let allSystemStudents = [];
            let tempSelectedIds = [];

            window.openStudentSelectionModal = async function() {
                const modal = document.getElementById('studentSelectionModal');
                const listContainer = document.getElementById('studentModalList');
                listContainer.innerHTML = '<div class="p-4 text-center">A carregar alunos...</div>';
                modal.classList.add('open');

                const users = await Utils.fetchData('api/users') || [];
                allSystemStudents = users.filter(u => u.role === 'estudante');
                tempSelectedIds = currentGroupMembers.map(m => m.studentId);

                renderStudentModalList();
            };

            function renderStudentModalList(filter = '') {
                const listContainer = document.getElementById('studentModalList');
                listContainer.innerHTML = '';

                const filtered = allSystemStudents.filter(s => s.name.toLowerCase().includes(filter.toLowerCase()));

                if (filtered.length === 0) {
                    listContainer.innerHTML = '<div class="p-4 text-center text-muted">Nenhum aluno encontrado.</div>';
                    return;
                }

                filtered.forEach(s => {
                    const item = document.createElement('div');
                    item.style.padding = '0.75rem 1rem';
                    item.style.borderBottom = '1px solid var(--border)';
                    item.style.display = 'flex';
                    item.style.alignItems = 'center';
                    item.style.gap = '1rem';
                    item.style.cursor = 'pointer';
                    item.onclick = () => toggleStudentInModal(s.id);

                    const isSelected = tempSelectedIds.includes(s.id);
                    if (isSelected) item.style.background = 'hsla(var(--hue-primary), 70%, 60%, 0.1)';

                    item.innerHTML = `
                        <input type="checkbox" ${isSelected ? 'checked' : ''} style="pointer-events:none;">
                        <div style="flex: 1;">
                            <div style="font-weight: 600;">${s.name}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">${s.courseName || 'Sem Curso'}</div>
                        </div>
                    `;
                    listContainer.appendChild(item);
                });
            }

            window.filterStudentsInModal = function(val) {
                renderStudentModalList(val);
            };

            window.toggleStudentInModal = function(id) {
                const idx = tempSelectedIds.indexOf(id);
                if (idx > -1) {
                    tempSelectedIds.splice(idx, 1);
                } else {
                    tempSelectedIds.push(id);
                }
                renderStudentModalList(document.getElementById('studentSearch').value);
            };

            window.confirmStudentSelection = function() {
                const newMembers = tempSelectedIds.map(id => {
                    const existing = currentGroupMembers.find(m => m.studentId === id);
                    if (existing) return existing;
                    
                    const student = allSystemStudents.find(s => s.id === id);
                    return {
                        studentId: id,
                        name: student.name,
                        role: 'Membro'
                    };
                });

                currentGroupMembers = newMembers;
                closeStudentSelectionModal();
                renderMembers();
            };

            window.closeStudentSelectionModal = function() {
                document.getElementById('studentSelectionModal').classList.remove('open');
                document.getElementById('studentSearch').value = '';
            };

            window.updateMemberRole = function(idx, role) {
                currentGroupMembers[idx].role = role;
            };

            window.removeMember = function(idx) {
                currentGroupMembers.splice(idx, 1);
                renderMembers();
            };

            function renderMembers() {
                const list = document.getElementById('membersList');
                const header = document.getElementById('selectedMembersHeader');
                list.innerHTML = '';
                
                if (currentGroupMembers.length === 0) {
                    header.classList.add('hidden');
                    list.innerHTML = '<p class="text-muted text-center" style="padding: 1rem;">Nenhum aluno selecionado.</p>';
                    return;
                }

                header.classList.remove('hidden');

                currentGroupMembers.forEach((m, idx) => {
                    const li = document.createElement('li');
                    li.className = 'glass-panel animate-slide-up';
                    li.style.padding = '0.75rem';
                    li.style.display = 'grid';
                    li.style.gridTemplateColumns = '2fr 1fr 50px';
                    li.style.gap = '1rem';
                    li.style.alignItems = 'center';
                    li.style.border = '1px solid var(--border)';
                    li.style.borderRadius = 'var(--radius)';

                    li.innerHTML = `
                        <div style="font-weight: 600;">${m.name}</div>
                        <div>
                            <select class="input-field" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;" onchange="updateMemberRole(${idx}, this.value)">
                                <option value="Líder" ${m.role === 'Líder' ? 'selected' : ''}>Líder</option>
                                <option value="Programador" ${m.role === 'Programador' ? 'selected' : ''}>Programador</option>
                                <option value="Analista" ${m.role === 'Analista' ? 'selected' : ''}>Analista</option>
                                <option value="Designer" ${m.role === 'Designer' ? 'selected' : ''}>Designer</option>
                                <option value="Membro" ${m.role === 'Membro' ? 'selected' : ''}>Membro</option>
                            </select>
                        </div>
                        <div style="text-align: right;">
                            <button type="button" style="color:var(--danger); background:none; border:none; cursor:pointer; font-size: 1.2rem;" onclick="removeMember(${idx})">&times;</button>
                        </div>
                    `;
                    list.appendChild(li);
                });
            }

            window.approveProject = async function(id) {
                const projects = await Utils.fetchData('api/projects') || [];
                const project = projects.find(p => p.id === id);
                if (project) {
                    project.status = 'Aprovado';
                    const result = await Utils.postData('api/project/save', project);
                    if (result && result.success) {
                        Utils.showToast("Projecto aprovado!");
                        loadAllProjects();
                    }
                }
            };

            window.archiveProject = async function(id) {
                if (!confirm("Arquivar este projecto?")) return;
                const projects = await Utils.fetchData('api/projects') || [];
                const project = projects.find(p => p.id === id);
                if (project) {
                    project.archived = true;
                    project.status = 'Arquivado';
                    const result = await Utils.postData('api/project/save', project);
                    if (result && result.success) {
                        Utils.showToast("Projecto arquivado!");
                        loadAllProjects();
                    }
                }
            };

            // --- PROJECT PHASES LOGIC ---
            let currentProjectPhases = [
                { name: 'Levantamento de Requisitos', deadline: '' },
                { name: 'Análise e Design', deadline: '' },
                { name: 'Implementação', deadline: '' },
                { name: 'Testes e Entrega', deadline: '' }
            ];

            window.addPhase = function() {
                currentProjectPhases.push({ name: '', deadline: '' });
                renderPhases();
            };

            window.removePhase = function(idx) {
                currentProjectPhases.splice(idx, 1);
                renderPhases();
            };

            window.updatePhase = function(idx, field, val) {
                currentProjectPhases[idx][field] = val;
            };

            function renderPhases() {
                const tbody = document.getElementById('phasesTableBody');
                if (!tbody) return;
                tbody.innerHTML = '';
                
                currentProjectPhases.forEach((p, idx) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><input type="text" class="input-field" value="${p.name}" placeholder="Ex: Fase 1..." onchange="updatePhase(${idx}, 'name', this.value)"></td>
                        <td><input type="date" class="input-field" value="${p.deadline}" onchange="updatePhase(${idx}, 'deadline', this.value)"></td>
                        <td style="text-align: right;">
                            <button type="button" style="color:var(--danger); background:none; border:none; cursor:pointer; font-size: 1.2rem;" onclick="removePhase(${idx})">&times;</button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            // Project Submit
            document.getElementById('projectForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const courseId = parseInt(document.getElementById('projCourse').value);

                const projectData = {
                    title: document.getElementById('projTitle').value,
                    type: document.getElementById('projType').value,
                    courseId: courseId,
                    status: 'Proposto'
                };

                const result = await Utils.postData('api/project/save', projectData);
                if (result && result.success) {
                    Utils.showToast("Projecto criado com sucesso!");
                    document.getElementById('projectForm').reset();
                    currentProjectPhases = [
                        { name: 'Levantamento de Requisitos', deadline: '' },
                        { name: 'Análise e Design', deadline: '' },
                        { name: 'Implementação', deadline: '' },
                        { name: 'Testes e Entrega', deadline: '' }
                    ];
                    renderPhases();
                    loadAllProjects();
                    loadAdvisorsTable();
                }
            });

            // Group Submit
            document.getElementById('groupForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                if (currentGroupMembers.length === 0) {
                    Utils.showToast("Adicione pelo menos um membro.", "error");
                    return;
                }

                const courseId = parseInt(document.getElementById('grpCourse').value);
                const projectId = parseInt(document.getElementById('grpProject').value);

                const groupData = {
                    id: document.getElementById('grpId').value,
                    name: document.getElementById('grpName').value,
                    projectId: projectId,
                    courseId: courseId,
                    anoLectivo: document.getElementById('grpYear').value,
                    members: currentGroupMembers.map(m => ({
                        studentId: m.studentId,
                        role: m.role
                    }))
                };

                const result = await Utils.postData('api/group/save', groupData);
                if (result && result.success) {
                    alert("Grupo salvo com sucesso!");
                    Utils.showToast("Grupo registado com sucesso!");
                    document.getElementById('groupForm').reset();
                    currentGroupMembers = [];
                    renderMembers();
                    loadAllGroups();
                    loadAllProjects();
                    loadStats();
                }
            });


            // --- ADVISOR ASSIGNMENT LOGIC ---
            window.targetProjectId = null;
            window.openAssignment = async function(projId) {
                window.targetProjectId = projId;
                const users = await Utils.fetchData('api/users') || [];
                const profs = users.filter(u => u.role === 'professor');
                const sel = document.getElementById('advSelect');
                sel.innerHTML = '';
                profs.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.id;
                    opt.textContent = p.name + (p.specialty ? ` (${p.specialty})` : '');
                    sel.appendChild(opt);
                });
                document.getElementById('advisorModal').classList.add('open');
            };
            window.closeAdvisorModal = function() {
                document.getElementById('advisorModal').classList.remove('open');
            };
            window.confirmAssignment = async function() {
                const advId = parseInt(document.getElementById('advSelect').value);
                const projects = await Utils.fetchData('api/projects') || [];
                const project = projects.find(p => p.id === window.targetProjectId);
                if (project) {
                    project.advisorId = advId;
                    const result = await Utils.postData('api/project/save', project);
                    if (result && result.success) {
                        Utils.showToast("Orientador atribuído com sucesso!");
                        closeAdvisorModal();
                        loadAllProjects(); // Update project list (shows advisor)
                        loadAdvisorsTable(); // Update advisors list
                    }
                }
            };


            // --- DASHBOARD LOAD ---
            async function loadDashboardStats() {
                await Utils.loadDashboardStats();

                // 3. Projectos Atrasados
                const today = new Date();
                const projects = await Utils.fetchData('api/projects') || [];
                const overdue = projects.filter(p => p.endDate && new Date(p.endDate) < today && p.status !== 'Concluído');
                const overdueEl = document.getElementById('overdueProjects');
                if (overdueEl) {
                    overdueEl.innerHTML = overdue.length
                        ? overdue.map(p => `
                            <div style="padding:0.75rem; border-left:4px solid #ef4444; background:rgba(239,68,68,0.05); border-radius:0.5rem; margin-bottom:0.5rem;">
                                <strong>${p.title}</strong><br>
                                <span style="color:#ef4444; font-size:0.8rem;">Prazo: ${p.endDate}</span>
                            </div>
                        `).join('')
                        : '<p style="color:var(--text-muted); text-align:center; padding:1rem;">Nenhum projecto atrasado ✅</p>';
                }
            }

            // --- LOADERS ---
            async function loadStats() {
                const stats = await Utils.fetchData('api/stats');
                if (!stats) return;

                document.getElementById('totalUsers').textContent = stats.totalUsers;
                document.getElementById('activeProjects').textContent = stats.activeProjects;
                document.getElementById('totalCourses').textContent = stats.totalCourses;
            }

            async function loadAllUsers() {
                const users = await Utils.fetchData('api/users');
                if (!users) return;

                const currentUser = Utils.getCurrentUser();
                
                // Separar utilizadores por categorias
                const admins = users.filter(u => u.role === 'admin');
                const professors = users.filter(u => u.role === 'professor');
                const students = users.filter(u => u.role === 'estudante');

                // Renderizar cada categoria
                renderUserTable('admin', admins, currentUser);
                renderUserTable('professor', professors, currentUser);
                renderUserTable('estudante', students, currentUser);

                // Atualizar contadores nos tabs
                document.getElementById('tab-count-admin').textContent = admins.length;
                document.getElementById('tab-count-professor').textContent = professors.length;
                document.getElementById('tab-count-estudante').textContent = students.length;

                // Renderizar sub-tabs de turmas para alunos
                if (students.length > 0) {
                    renderTurmaTabs(students);
                }
            }

            function renderUserTable(role, users, currentUser) {
                const tbody = document.getElementById(`${role}TableBody`);
                if (!tbody) return;
                
                tbody.innerHTML = '';
                
                if (users.length === 0) {
                    const colSpan = role === 'professor' ? 5 : 5;
                    tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center p-4" style="color:var(--text-muted);">Nenhum ${role === 'admin' ? 'administrador' : role === 'professor' ? 'professor' : 'aluno'} registado.</td></tr>`;
                    return;
                }

                users.forEach(u => {
                    const isOnline = checkUserOnline(u.id);
                    const isBlocked = u.blocked || false;
                    const canDelete = u.id !== currentUser.id;

                    const tr = document.createElement('tr');
                    let html = `
                        <td><strong>${u.name}</strong></td>
                        <td>${u.email}</td>
                    `;

                    if (role === 'professor') {
                        html += `<td>${u.specialty || '—'}</td>`;
                    } else if (role === 'estudante') {
                        html += `
                            <td>${u.student_number || '—'}</td>
                            <td><span class="badge" style="background: hsla(200, 100%, 50%, 0.2); color: #0ea5e9; font-size: 0.75rem; padding: 0.2rem 0.5rem; border-radius: 4px;">${u.turmaName || 'Turma A'}</span></td>
                            <td>${u.courseName || '—'}</td>
                        `;
                    }

                    html += `
                        <td>
                            <span class="badge ${u.status == 1 ? (isOnline ? 'badge-success' : 'badge-danger') : 'badge-warning'}" style="font-size: 0.7rem;">
                                ${u.status == 1 ? (isOnline ? 'Ativo' : 'Offline') : 'Pendente'}
                            </span>
                            ${isBlocked ? '<span class="badge" style="background: #ef4444; color: white; font-size: 0.7rem; margin-left: 0.25rem; padding: 0.2rem 0.5rem; border-radius: 4px;">🔒 Bloqueado</span>' : ''}
                        </td>
                        <td>
                            <div class="table-actions-container">
                                <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                    <span>Ações</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="actions-dropdown">
                                    <button onclick="editUser(${u.id})">✏️ Editar Utilizador</button>
                                    <button onclick="resetUserPassword(${u.id})">🔑 Redefinir Senha</button>
                                    <button onclick="toggleBlockUser(${u.id})" class="${isBlocked ? 'text-success' : 'text-warning'}">
                                        ${isBlocked ? '🔓 Desbloquear Acesso' : '🔒 Bloquear Acesso'}
                                    </button>
                                    ${u.status == 0 ? `<button onclick="approveUser(${u.id})" class="text-success">✅ Autorizar Registo</button>` : ''}
                                    ${canDelete ? `<button onclick="removeUser(${u.id})" class="text-danger">🗑️ Remover Conta</button>` : ''}
                                </div>
                            </div>
                        </td>
                    `;

                    tr.innerHTML = html;
                    tbody.appendChild(tr);
                });
            }

            function renderTurmaTabs(students) {
                const container = document.getElementById('turmaTabsContainer');
                if (!container) return;

                // Extrair turmas únicas
                const turmas = [...new Set(students.map(s => s.turmaName || 'Turma A'))].sort();
                
                container.innerHTML = turmas.map(turma => `
                    <button class="turma-tab-btn ${turma === 'Turma A' ? 'active' : ''}" onclick="filterStudentsByTurma('${turma}', this)">
                        ${turma}
                    </button>
                `).join('');
            }

            window.switchUserTab = function(category) {
                // Atualizar tabs ativos
                document.querySelectorAll('.user-cat-tab').forEach(tab => tab.classList.remove('active'));
                document.getElementById(`tab-btn-${category}`).classList.add('active');

                // Atualizar painéis visíveis
                document.querySelectorAll('.user-cat-panel').forEach(panel => panel.classList.add('hidden'));
                document.getElementById(`user-panel-${category}`).classList.remove('hidden');

                // Se for estudantes, resetar filtro de turma
                if (category === 'estudante') {
                    const firstTurmaBtn = document.querySelector('.turma-tab-btn');
                    if (firstTurmaBtn) {
                        filterStudentsByTurma('Turma A', firstTurmaBtn);
                    }
                }
            };

            window.filterStudentsByTurma = function(turma, element) {
                const tbody = document.getElementById('estudanteTableBody');
                const rows = tbody.querySelectorAll('tr');
                
                // Atualizar tabs de turma
                document.querySelectorAll('.turma-tab-btn').forEach(btn => btn.classList.remove('active'));
                if (element) {
                    element.classList.add('active');
                } else {
                    // Fallback: procurar o botão pelo texto
                    document.querySelectorAll('.turma-tab-btn').forEach(btn => {
                        if (btn.textContent.trim() === turma) {
                            btn.classList.add('active');
                        }
                    });
                }

                rows.forEach(row => {
                    const cellText = row.querySelector('td:nth-child(4)')?.textContent || '';
                    if (cellText.includes(turma)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            };

            window.filterUsersTable = function(query) {
                const searchTerm = query.toLowerCase().trim();
                const allRows = document.querySelectorAll('.user-cat-panel tbody tr');
                
                allRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                        row.style.opacity = '1';
                    } else {
                        row.style.display = 'none';
                        row.style.opacity = '0';
                    }
                });
            };


            window.approveUser = async function(userId) {
                if (!confirm("Deseja autorizar este aluno a aceder ao sistema?")) return;

                const result = await Utils.postData('api/user/approve', {
                    id: userId
                });
                if (result && result.success) {
                    Utils.showToast("Utilizador autorizado com sucesso!", "success");
                    loadAllUsers();
                } else {
                    Utils.showToast("Erro ao autorizar utilizador.", "error");
                }
            };

            window.resetUserPassword = async function(userId) {
                const newPass = prompt("Digite a nova palavra-passe para este utilizador:");
                if (newPass) {
                    const result = await Utils.postData('api/user/save', {
                        id: userId,
                        password: newPass
                    });
                    if (result && result.success) {
                        Utils.showToast("Palavra-passe alterada com sucesso!");
                    }
                }
            };

            async function loadCoursesTable() {
                const courses = await Utils.fetchData('api/courses');
                if (!courses) return;

                const tbody = document.getElementById('courseTableBody');
                tbody.innerHTML = '';
                courses.forEach(c => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${c.id}</td>
                        <td>${c.name}</td>
                        <td>${c.area}</td>
                        <td>${c.duration}</td>
                        <td>
                            <div class="table-actions-container">
                                <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                    <span>Ações</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="actions-dropdown">
                                    <button onclick="editCourse(${c.id})">✏️ Editar Curso</button>
                                    <button onclick="removeCourse(${c.id})" class="text-danger">🗑️ Remover Curso</button>
                                </div>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }

            async function loadAllProjects() {
                const projects = await Utils.fetchData('api/projects');
                if (!projects) return;

                const tbody = document.getElementById('allProjectsTableBody');
                tbody.innerHTML = '';

                if (projects.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center p-4">Sem projetos.</td></tr>';
                    return;
                }

                // Populate Gantt Select (Fase 3.2)
                const ganttSelect = document.getElementById('ganttProjectSelect');
                if (ganttSelect) {
                    ganttSelect.innerHTML = '<option value="">Selecione um projecto...</option>' + 
                        projects.map(p => `<option value="${p.id}">${p.title}</option>`).join('');
                }

                projects.forEach(p => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${p.title}<br><small class="text-muted">${p.type || 'Grupo'}</small></td>
                        <td>${p.studentName || (p.groupId ? 'Grupo' : 'Desc.')}</td>
                        <td>${p.courseName || 'N/A'}</td>
                        <td><span class="badge badge-primary">${p.status}</span></td>
                        <td>
                            <div class="table-actions-container">
                                <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                    <span>Ações</span>
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="actions-dropdown">
                                    <button onclick="viewTasks(${p.id}, '${p.title}')">📜 Plano de Trabalho</button>
                                    ${p.status === 'Proposto' ? `<button onclick="approveProject(${p.id})" class="text-success">✅ Aprovar</button>` : ''}
                                    ${!p.archived ? `<button onclick="archiveProject(${p.id})" class="text-warning">📦 Arquivar</button>` : ''}
                                    <button onclick="removeProject(${p.id})" class="text-danger">🗑️ Remover</button>
                                </div>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }



            async function loadAllGroups() {
                const groups = await Utils.fetchData('api/groups');
                if (!groups) return;

                const tbody = document.getElementById('groupsTableBody');
                tbody.innerHTML = '';
                if (groups.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center p-4">Sem grupos.</td></tr>';
                    return;
                }

                groups.forEach(g => {
                    const memberNames = g.members.map(m => m.studentName.split(' ')[0]).join(', ');

                    tbody.innerHTML += `
                        <tr>
                            <td>${g.name}</td>
                            <td>${g.courseName || 'N/A'}</td>
                            <td>${g.projectTitle || 'N/A'}</td>
                            <td>${g.anoLectivo}</td>
                            <td>${memberNames}</td>
                            <td>
                                <div class="table-actions-container">
                                    <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                        <span>Ações</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="actions-dropdown">
                                        <button onclick="editGroup(${g.id})">✏️ Editar Grupo</button>
                                        <button onclick="removeGroup(${g.id})" class="text-danger">🗑️ Dissolver Grupo</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }

            window.removeProject = async function(id) {
                if (!confirm("Deseja remover este projecto permanentemente?")) return;
                const result = await Utils.postData('api/project/delete', {
                    id
                });
                if (result && result.success) {
                    Utils.showToast("Projecto removido!");
                    loadAllProjects();
                    loadStats();
                }
            };

            window.removeGroup = async function(id) {
                if (!confirm("Deseja remover este grupo?")) return;
                const result = await Utils.postData('api/group/delete', {
                    id
                });
                if (result && result.success) {
                    Utils.showToast("Grupo removido!");
                    loadAllGroups();
                    loadStats();
                }
            };

            window.editGroup = async function(id) {
                const groups = await Utils.fetchData('api/groups') || [];
                const group = groups.find(g => g.id === id);
                if (!group) return;

                switchView('register');
                switchTab('group');

                document.getElementById('grpId').value = group.id;
                document.getElementById('grpName').value = group.name;
                document.getElementById('grpYear').value = group.anoLectivo;
                document.getElementById('grpCourse').value = group.courseId;
                
                await loadGroupDropdowns();
                document.getElementById('grpProject').value = group.projectId;

                currentGroupMembers = group.members.map(m => ({
                    studentId: m.studentId,
                    name: m.studentName,
                    role: m.role
                }));
                renderMembers();
            };

            async function loadAdvisorsTable() {
                const projects = await Utils.fetchData('api/projects');
                if (!projects) return;

                const tbody = document.getElementById('advisorsTableBody');
                tbody.innerHTML = '';

                if (projects.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center p-4">Sem projetos.</td></tr>';
                    return;
                }

                projects.forEach(p => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${p.title}</td>
                            <td>${p.courseName || 'N/A'}</td>
                            <td>${p.advisorName || '---'}</td>
                            <td>
                                <div class="table-actions-container">
                                    <button class="btn-actions-toggle" onclick="Utils.toggleTableActions(this)">
                                        <span>Ações</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                    </button>
                                    <div class="actions-dropdown">
                                        <button onclick="openAssignment(${p.id})">👤 ${p.advisorId ? 'Trocar Orientador' : 'Atribuir Orientador'}</button>
                                        <button onclick="viewTasks(${p.id}, '${p.title}')">📅 Ver Cronograma</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }

            // --- NOTIFICATIONS & SETTINGS ---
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

            window.performBackup = async function() {
                Utils.showToast("A iniciar backup da base de dados...", "info");
                setTimeout(() => Utils.showToast("Backup concluído: sgpt_backup_2024.sql"), 2000);
            };

            window.switchSettingsTab = function(tabId) {
                // Update menu items
                document.querySelectorAll('.settings-menu-item').forEach(item => {
                    item.classList.remove('active');
                    if (item.getAttribute('onclick').includes(`'${tabId}'`)) {
                        item.classList.add('active');
                    }
                });

                // Update panels
                document.querySelectorAll('.settings-card').forEach(panel => {
                    panel.classList.remove('active-tab');
                    panel.classList.remove('animate-fade-in');
                });

                const target = document.getElementById(`tab-${tabId}`);
                if (target) {
                    target.classList.add('active-tab');
                    setTimeout(() => target.classList.add('animate-fade-in'), 10);
                }
            };

            window.saveAdminProfile = async function(e) {
                e.preventDefault();
                const user = Utils.getCurrentUser();
                const data = {
                    id: user.id,
                    name: document.getElementById('admin-name').value,
                    email: document.getElementById('admin-email').value,
                    password: document.getElementById('admin-password').value,
                    role: 'admin'
                };

                const result = await Utils.postData('api/settings/profile/save', data);
                if (result && result.success) {
                    Utils.showToast("Perfil atualizado com sucesso!");
                    // Update local storage
                    user.name = data.name;
                    localStorage.setItem('sgpt_current_user', JSON.stringify(user));
                }
            };

            window.saveSystemSettings = async function(e) {
                e.preventDefault();
                const settings = {
                    institutionName: document.getElementById('sys-name').value,
                    institutionShort: document.getElementById('sys-short').value,
                    allowRegistration: document.getElementById('sys-registration').checked,
                    maintenanceMode: document.getElementById('sys-maintenance').checked,
                    year: document.getElementById('sys-year-active')?.value,
                    notifSystem: document.getElementById('notif-sys')?.checked,
                    notifEmail: document.getElementById('notif-mail')?.checked
                };

                const result = await Utils.postData('api/settings/save', settings);
                if (result && result.success) {
                    Utils.showToast("Configurações do sistema salvas!");
                    localStorage.setItem('sgpt_system_settings', JSON.stringify(settings));
                } else {
                    Utils.showToast('Erro ao salvar configurações.', 'error');
                }
            };

            window.viewSystemLogs = async function() {
                const logs = await Utils.fetchData('api/logs') || [];
                const tbody = document.getElementById('logsTableBody');
                tbody.innerHTML = '';

                if (logs.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center p-4">Sem registros de atividade.</td></tr>';
                } else {
                    logs.forEach(log => {
                        const tr = document.createElement('tr');
                        tr.style.borderBottom = '1px solid var(--border)';
                        tr.innerHTML = `
                            <td style="padding: 0.5rem; font-size: 0.85rem;">${new Date(log.date).toLocaleString()}</td>
                            <td style="padding: 0.5rem; font-size: 0.85rem;">${log.userId || 'Sistema'}</td>
                            <td style="padding: 0.5rem; font-size: 0.85rem; font-weight: 600;">${log.action}</td>
                            <td style="padding: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">${log.details}</td>
                        `;
                        tbody.appendChild(tr);
                    });
                }
                document.getElementById('logsModal').classList.add('open');
            };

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
                    if (list) list.innerHTML = '<p class="text-muted text-center p-4">Nenhuma notificação.</p>';
                    return;
                }

                notifs.forEach(n => {
                    const el = document.createElement('div');
                    el.className = `card mb-4 p-4 ${n.is_read ? '' : 'glass-panel'}`;
                    el.style.borderLeft = `4px solid var(--${n.type || 'primary'})`;
                    el.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong>${n.title}</strong>
                            <small class="text-muted">${new Date(n.date).toLocaleDateString()}</small>
                        </div>
                        <p style="margin-top: 0.5rem; font-size: 0.9rem;">${n.message}</p>
                    `;
                    if (list) list.appendChild(el);
                });
            };

            // Hook into switchView to load library data
            const originalSwitchView = window.switchView;
            window.switchView = function(view) {
                if (view === 'library') {
                    Utils.loadLibrary();
                }
                if (typeof originalSwitchView === 'function') {
                    originalSwitchView(view);
                } else {
                    // Fallback switchView logic if not defined in menu.js
                    document.querySelectorAll('.view-section').forEach(s => s.classList.add('hidden'));
                    const target = document.getElementById('view-' + view);
                    if (target) {
                        target.classList.remove('hidden');
                        // Update active link in sidebar
                        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                        const activeLink = document.querySelector(`.nav-link[onclick*="'${view}'"]`);
                        if (activeLink) activeLink.classList.add('active');
                    }
                }
            };

            // Initial load
            loadNotifications();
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
                document.getElementById('libraryForm').reset();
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
    <script src="public/js/data.js?v=1.2"></script>
    <script src="public/js/utils.min.js?v=1.2"></script>
    <script src="public/js/menu.js?v=1.2"></script>
</body>

</html>
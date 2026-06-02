/**
 * SGPT CORE UTILS
 * ===================================================================
 * Este objeto centraliza todas as funções utilitárias do frontend.
 * Abstrai chamadas de API, gestão de UI, autenticação e estados globais.
 * 
 * @namespace Utils
 */
const Utils = {
    // ===================================================================
    // THEME MANAGEMENT - Gerenciamento de temas
    // ===================================================================
    
    /**
     * Aplica tema específico do curso ao body
     * @param {string} courseName - Nome do curso (ex: "Informática", "Electricidade")
     */
    applyTheme(courseName) {
        const body = document.body;
        
        // Remove atributo de curso anterior
        body.removeAttribute('data-course');
        
        if (!courseName) return;
        
        const lowerName = courseName.toLowerCase();
        
        // Aplica tema azul para Informática
        if (lowerName.includes('informática') || lowerName.includes('informatica')) {
            body.setAttribute('data-course', 'informatica');
        } 
        // Aplica tema verde para Electricidade
        else if (lowerName.includes('energia') || lowerName.includes('elétrica') || lowerName.includes('electricidade')) {
            body.setAttribute('data-course', 'electricidade');
        }
    },

    /**
     * Alterna entre modo claro e escuro
     * Salva preferência no localStorage
     */
    toggleThemeModel() {
        const html = document.documentElement;
        const currentTheme = html.getAttribute('data-theme');
        
        // Alterna entre 'light' e 'dark'
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        // Aplica novo tema
        html.setAttribute('data-theme', newTheme);
        
        // Salva preferência no localStorage
        localStorage.setItem('theme', newTheme);
    },

    /**
     * Inicializa o tema ao carregar a página
     * Usa modo escuro como padrão se não houver preferência salva
     * Aplica tema do curso se o usuário estiver logado
     */
    initTheme() {
        // Busca preferência salva, padrão é 'dark'
        const savedTheme = localStorage.getItem('theme') || 'dark';
        
        // Aplica tema ao elemento HTML (não body)
        document.documentElement.setAttribute('data-theme', savedTheme);

        // Aplica tema do curso se usuário estiver logado
        const user = this.getCurrentUser();
        if (user && user.cursoId) {
            // Busca informações do curso no localStorage
            const courses = JSON.parse(localStorage.getItem('sgpt_courses') || '[]');
            const course = courses.find(c => c.id === user.cursoId);
            
            if (course) {
                this.applyTheme(course.name);
            }
        }
    },

    // ===================================================================
    // TOAST NOTIFICATIONS - Notificações toast
    // ===================================================================
    
    /**
     * Exibe uma notificação toast
     * @param {string} message - Mensagem a exibir
     * @param {string} type - Tipo da mensagem ('success' ou 'error')
     */
    showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container) return;

        // Cria elemento toast
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span>${type === 'success' ? '✅' : '⚠️'}</span>
            <span>${message}</span>
        `;

        container.appendChild(toast);

        // Remove toast após 3 segundos
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    },

    // API COMMUNICATION moved to consolidated section below

    // ===================================================================
    // USER MANAGEMENT - Gerenciamento de usuário
    // ===================================================================
    
    /**
     * Obtém o usuário atualmente logado
     * @returns {Object|null} Objeto do usuário ou null se não estiver logado
     */
    getCurrentUser() {
        // Prioridade 1: Sessão injetada via PHP
        if (typeof SESSION_USER !== 'undefined' && SESSION_USER) {
            return SESSION_USER;
        }
        
        // Prioridade 2: LocalStorage (Fallback/Legado)
        const user = localStorage.getItem('sgpt_current_user');
        return user ? JSON.parse(user) : null;
    },

    /**
     * Redireciona para página de confirmação de logout
     */
    logout() {
        window.location.href = 'confirmar_saida';
    },

    /**
     * Verifica autenticação e permissões do usuário
     * Redireciona para login se não autenticado
     * @param {string} requiredRole - Papel necessário para acessar a página
     */
    checkAuth(requiredRole) {
        // Inicializa tema ao carregar página
        this.initTheme();

        // Verifica se usuário está logado
        const user = this.getCurrentUser();
        if (!user) {
            window.location.href = 'login';
            return;
        }
        
        // Verifica permissões (admin tem acesso a tudo)
        if (requiredRole && user.role !== requiredRole && user.role !== 'admin') {
            alert("Acesso não autorizado perante seu nível de permissão.");
            window.location.href = 'inicio';
        }
    },

    // ===================================================================
    // SIDEBAR MANAGEMENT - Gerenciamento da barra lateral
    // ===================================================================
    
    /**
     * Alterna visibilidade da sidebar (mobile)
     * Cria overlay se necessário
     */
    toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        const isMobile = window.innerWidth <= 992;
        
        if (sidebar) {
            if (isMobile) {
                // Modo Mobile: Drawer com Overlay
                sidebar.classList.toggle('open');
                
                if (!overlay) {
                    const newOverlay = document.createElement('div');
                    newOverlay.className = 'sidebar-overlay';
                    newOverlay.onclick = () => Utils.toggleSidebar();
                    document.body.appendChild(newOverlay);
                    setTimeout(() => newOverlay.classList.add('visible'), 10);
                } else {
                    overlay.classList.toggle('visible');
                }
            } else {
                // Modo Desktop: Collapsible
                sidebar.classList.toggle('collapsed');
                
                // Salvar preferência
                localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
            }
        }
    },

    // ===================================================================
    // NOTIFICATION SYSTEM - Sistema de Notificações Avançado
    // ===================================================================

    /**
     * Inicia o sistema de notificações
     */
    initNotifications() {
        const user = this.getCurrentUser();
        if (!user) return;

        this.currentNotifFilter = 'all';

        // Toggle dropdown
        const wrapper = document.querySelector('.notification-wrapper');
        if (wrapper) {
            wrapper.addEventListener('click', (e) => {
                e.stopPropagation();
                const dropdown = document.getElementById('notif-dropdown');
                if (dropdown) {
                    dropdown.classList.toggle('show');
                    if (dropdown.classList.contains('show')) {
                        this.renderNotifications(this.currentNotifFilter);
                    }
                }
            });
        }

        // Impedir que cliques dentro do dropdown se propaguem para o wrapper (evita fechar)
        const dropdown = document.getElementById('notif-dropdown');
        if (dropdown) {
            dropdown.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }

        // Fechar dropdown ao clicar fora
        document.addEventListener('click', (e) => {
            const dropdown = document.getElementById('notif-dropdown');
            if (dropdown && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Iniciar polling
        this.startNotificationPolling();
    },

    /**
     * Renderiza as notificações no dropdown
     */
    async renderNotifications(type = 'all') {
        this.currentNotifFilter = type;
        const user = this.getCurrentUser();
        const container = document.getElementById('notif-body');
        if (!container || !user) return;

        // Garantir que os filtros existem no cabeçalho
        this.ensureNotifFilters();

        container.innerHTML = '<div class="p-4 text-center"><i class="fas fa-spinner fa-spin"></i></div>';

        const notifs = await this.getNotifications(user.id, type);
        
        if (!notifs || notifs.length === 0) {
            container.innerHTML = `
                <div class="empty-notif">
                    <i class="fas fa-bell-slash"></i>
                    <p>Sem notificações ${type !== 'all' ? 'deste tipo' : ''}</p>
                </div>`;
            return;
        }

        container.innerHTML = '';
        notifs.slice(0, 10).forEach(n => {
            const isRead = n.is_read || n.read;
            const item = document.createElement('div');
            item.className = `notification-item notif-${n.type || 'system'} ${isRead ? '' : 'unread'}`;
            
            const emoji = n.type === 'task' ? '📅' : n.type === 'project' ? '🚀' : n.type === 'chat' ? '💬' : n.type === 'error' ? '⚠️' : '🔔';
            
            item.innerHTML = `
                <div class="notif-icon">${emoji}</div>
                <div class="notif-content">
                    <span class="notif-title">${n.title || 'Notificação'}</span>
                    <span class="notif-msg">${n.message}</span>
                    <span class="notif-time">${this.timeAgo(n.date)}</span>
                </div>
            `;

            if (!isRead) {
                item.addEventListener('click', async (e) => {
                    e.preventDefault();
                    await this.markNotificationRead(n.id);
                    this.renderNotifications(this.currentNotifFilter);
                    this.updateNotifBadge();
                });
            }

            container.appendChild(item);
        });
    },

    /**
     * Injeta filtros de notificação se ainda não existirem
     */
    ensureNotifFilters() {
        const header = document.querySelector('.notif-header');
        if (!header || header.querySelector('.notif-filters')) return;

        const filters = document.createElement('div');
        filters.className = 'notif-filters';
        filters.innerHTML = `
            <button class="filter-btn ${this.currentNotifFilter === 'all' ? 'active' : ''}" data-type="all">Tudo</button>
            <button class="filter-btn ${this.currentNotifFilter === 'task' ? 'active' : ''}" data-type="task">Tarefas</button>
            <button class="filter-btn ${this.currentNotifFilter === 'project' ? 'active' : ''}" data-type="project">Projetos</button>
            <button class="filter-btn ${this.currentNotifFilter === 'chat' ? 'active' : ''}" data-type="chat">Chat</button>
        `;

        // Adicionar eventos aos botões
        filters.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const type = btn.getAttribute('data-type');
                this.renderNotifications(type);
                
                // Atualizar classe active
                filters.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });

        // Inserir após o título
        const title = header.querySelector('h4');
        if (title) title.after(filters);
    },

    getNotifIcon(type) {
        switch(type) {
            case 'task': return 'fas fa-tasks';
            case 'project': return 'fas fa-project-diagram';
            case 'chat': return 'fas fa-comment';
            case 'error': return 'fas fa-exclamation-circle';
            default: return 'fas fa-bell';
        }
    },

    /**
     * Obtém notificações de um usuário
     */
    async getNotifications(userId, type = 'all') {
        let url = `api/notifications?userId=${userId}`;
        if (type && type !== 'all') url += `&type=${type}`;
        return await this.fetchData(url) || [];
    },

    /**
     * Inicia o polling de notificações
     */
    startNotificationPolling() {
        this.updateNotifBadge();
        setInterval(() => this.updateNotifBadge(), 15000); // 15s poll
    },

    async updateNotifBadge() {
        const user = this.getCurrentUser();
        if (!user) return;

        const notifs = await this.getNotifications(user.id);
        const unread = notifs.filter(n => !n.is_read && !n.read).length;
        
        const badge = document.getElementById('notif-count');
        if (badge) {
            badge.textContent = unread;
            badge.style.display = unread > 0 ? 'flex' : 'none';
        }
        
        // Also update the full view if open
        const list = document.getElementById('notifications-list');
        if (list && !list.closest('.hidden')) {
            if (typeof loadNotifications === 'function') loadNotifications();
        }
    },

    async markNotificationRead(id) {
        return await this.postData('api/notifications/read', { id });
    },

    async markAllAsRead(userId) {
        return await this.postData('api/notifications/read-all', { userId });
    },

    async clearNotifications(userId) {
        return await this.postData('api/notifications/clear', { userId });
    },

    timeAgo(date) {
        if (!date) return '';
        const seconds = Math.floor((new Date() - new Date(date)) / 1000);
        let interval = seconds / 31536000;
        if (interval > 1) return Math.floor(interval) + " anos atrás";
        interval = seconds / 2592000;
        if (interval > 1) return Math.floor(interval) + " meses atrás";
        interval = seconds / 86400;
        if (interval > 1) return Math.floor(interval) + " dias atrás";
        interval = seconds / 3600;
        if (interval > 1) return Math.floor(interval) + " horas atrás";
        interval = seconds / 60;
        if (interval > 1) return Math.floor(interval) + " min atrás";
        return "agora mesmo";
    },

    // ===================================================================
    // SECURITY SETTINGS - Configurações de Segurança
    // ===================================================================

    /**
     * Simula a ativação/desativação de 2FA
     * @param {boolean} status - Novo estado
     */
    async toggle2FA(status) {
        const user = this.getCurrentUser();
        if (user) {
            user.twoFactorEnabled = status;
            await this.postData('api/user/save', user);
            console.log(`2FA ${status ? 'ativado' : 'desativado'}`);
        }
    },

    /**
     * Encerra todas as outras sessões
     */
    logoutAllSessions() {
        // Mock implementation
        const user = this.getCurrentUser();
        if(user) {
            this.showToast("Outras sessões encerradas com sucesso!", "success");
        }
    },

    // ===================================================================
    // LOGGING
    // ===================================================================

    async logActivity(action, details) {
        const user = this.getCurrentUser();
        if (!user) return;

        await this.postData('api/log/add', {
            userId: user.id,
            action: action,
            details: details
        });
    },

    // ===================================================================
    // SYSTEM RESET - Restauração do Sistema
    // ===================================================================

    /**
     * Reseta o sistema completamente aos valores iniciais
     * Remove todos os dados do localStorage exceto preferências de tema
     * Recarrega a página para aplicar mudanças
     */
    resetSystem() {
        if (confirm("⚠️ ATENÇÃO: Isto irá apagar TODOS os dados do sistema e restaurar aos valores iniciais.\n\nDeseja continuar?")) {
            if (confirm("Tem certeza absoluta? Esta ação NÃO pode ser desfeita!")) {
                // Salva preferência de tema
                const savedTheme = localStorage.getItem('theme');
                
                // Limpa TUDO do localStorage
                localStorage.clear();
                
                // Restaura tema
                if (savedTheme) {
                    localStorage.setItem('theme', savedTheme);
                }
                
                // Reinicializa DB com dados iniciais
                if (typeof DB !== 'undefined' && typeof DB.reset === 'function') {
                    DB.reset();
                }
                
                this.showToast("Sistema restaurado! Redirecionando...", "success");
                
                // Redireciona para página inicial após 2 segundos
                setTimeout(() => {
                    window.location.href = 'inicio';
                }, 2000);
            }
        }
    },

    // ===================================================================
    // API COMMUNICATION - Comunicação com o Backend
    // ===================================================================

    /**
     * Realiza uma requisição GET para a API
     * @param {string} url - Endpoint da API
     * @returns {Promise<any>} Dados retornados ou null em caso de erro
     */
    async fetchData(url) {
        try {
            const response = await fetch(url);
            if (!response.ok) {
                console.error(`Status erro: ${response.status}`);
                return null;
            }
            return await response.json();
        } catch (error) {
            console.error(`Erro ao buscar dados de ${url}:`, error);
            return null;
        }
    },

    /**
     * Realiza uma requisição POST para a API
     * @param {string} url - Endpoint da API
     * @param {Object} data - Dados a serem enviados
     * @returns {Promise<Object>} Resultado da operação
     */
    async postData(url, data) {
        const csrfToken = window._csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(data)
            });
            if (!response.ok) {
                const errorData = await response.json().catch(() => ({}));
                console.error('Erro na requisição POST:', response.status, errorData);
                return { success: false, message: errorData.message || 'Erro no servidor' };
            }
            return await response.json();
        } catch (error) {
            console.error(`Erro de conexão ao enviar para ${url}:`, error);
            this.showToast("Erro de conexão com o servidor.", "error");
            return { success: false, message: 'Erro de conexão' };
        }
    },

    /**
     * Pesquisa global no sistema
     * Filtra linhas em todas as tabelas visíveis na página
     * @param {string} query - Termo de pesquisa
     */
    /**
     * PESQUISA GLOBAL (Real-time)
     * Filtra dinamicamente as linhas de todas as tabelas na página atual.
     * Suporta destaque visual de termos e animação de entrada/saída.
     * 
     * @param {string} query - O termo de pesquisa
     */
    globalSearch(query) {
        const searchTerm = query.toLowerCase().trim();
        const tables = document.querySelectorAll('table');
        
        tables.forEach(table => {
            const rows = table.querySelectorAll('tbody tr');
            let hasResults = false;
            
            rows.forEach(row => {
                // Não filtrar a linha de "Nenhum resultado" se ela existir
                if (row.cells.length === 1 && row.cells[0].getAttribute('colspan')) return;

                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.classList.remove('search-hidden');
                    row.style.opacity = '1';
                    row.style.transform = 'scale(1)';
                    hasResults = true;
                } else {
                    row.classList.add('search-hidden');
                    row.style.opacity = '0';
                    row.style.transform = 'scale(0.98)';
                }
            });

            // Gerenciar mensagem de "Sem resultados"
            let noResultsRow = table.querySelector('.no-search-results');
            if (!hasResults && searchTerm !== '') {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.className = 'no-search-results';
                    const cell = document.createElement('td');
                    cell.colSpan = table.querySelector('thead tr').cells.length;
                    cell.style.textAlign = 'center';
                    cell.style.padding = '2rem';
                    cell.style.color = 'var(--text-muted)';
                    cell.textContent = 'Nenhum resultado encontrado para "' + query + '"';
                    noResultsRow.appendChild(cell);
                    table.querySelector('tbody').appendChild(noResultsRow);
                }
            } else if (noResultsRow) {
                noResultsRow.remove();
            }
        });
    },

    /**
     * Alterna a visibilidade do menu de ações em tabelas
     * @param {HTMLElement} btn - O botão que foi clicado
     */
    /**
     * MENU DE AÇÕES EM TABELAS
     * Controla a exibição dos menus suspensos em cada linha da tabela.
     * Implementa lógica de "clique fora" para fechar menus abertos.
     * 
     * @param {HTMLElement} btn - O botão que disparou a ação
     */
    toggleTableActions(btn) {
        const dropdown = btn.nextElementSibling;
        
        // Fechar outros dropdowns abertos
        document.querySelectorAll('.actions-dropdown.show').forEach(d => {
            if (d !== dropdown) d.classList.remove('show');
        });
        
        dropdown.classList.toggle('show');
        
        // Fechar ao clicar fora
        const closeDropdown = (e) => {
            if (!btn.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
                document.removeEventListener('click', closeDropdown);
            }
        };
        
        if (dropdown.classList.contains('show')) {
            setTimeout(() => document.addEventListener('click', closeDropdown), 10);
        }
    },

    /**
     * Mantém a sessão ativa e atualiza o estado online
     */
    startHeartbeat() {
        // Envia um "ping" a cada 2 minutos
        setInterval(async () => {
            if (this.getCurrentUser()) {
                await this.fetchData('api/dashboard/stats'); // Reutiliza um endpoint leve
            }
        }, 120000);
    },

    /**
     * Inicializa estados salvos (Sidebar, Tema, etc.)
     */
    init() {
        const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
        const sidebar = document.querySelector('.sidebar');
        if (sidebar && isCollapsed && window.innerWidth > 992) {
            sidebar.classList.add('collapsed');
        }

        // Aplicar tema salvo se necessário (embora o script no head já faça isso)
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);

        // Inicializar Notificações
        this.initNotifications();

        // Iniciar batimento cardíaco para estado online
        this.startHeartbeat();
    },

    // ===================================================================
    // DASHBOARD & CHARTS
    // ===================================================================

    async loadDashboardStats() {
        const stats = await this.fetchData('api/stats');
        if (!stats) return;

        // Atualiza os contadores
        const totalUsersEl = document.getElementById('totalUsers');
        if (totalUsersEl) totalUsersEl.textContent = stats.totalUsers || 0;

        const activeProjectsEl = document.getElementById('activeProjects');
        if (activeProjectsEl) activeProjectsEl.textContent = stats.activeProjects || 0;

        const totalCoursesEl = document.getElementById('totalCourses');
        if (totalCoursesEl) totalCoursesEl.textContent = stats.totalCourses || 0;

        const totalMentoringEl = document.getElementById('totalMentoring');
        if (totalMentoringEl) totalMentoringEl.textContent = stats.totalMentoring || 0;

        this.loadDashboardCharts(stats);
    },

    loadDashboardCharts(stats) {
        if (!stats) {
            console.warn("Dashboard stats not available for charts.");
            return;
        }

        if (typeof Chart === 'undefined') {
            console.warn("Chart.js library is not loaded.");
            return;
        }

        // Helper function to render a Projects Status Chart (Doughnut)
        const renderStatusChart = (canvasId) => {
            const ctx = document.getElementById(canvasId);
            if (!ctx) return;

            const labels = stats.projectsByStatus ? stats.projectsByStatus.map(s => s.status || 'Pendente') : [];
            const data = stats.projectsByStatus ? stats.projectsByStatus.map(s => s.count || 0) : [];

            // If instances already exist, destroy them to avoid render glitch
            if (window[canvasId + 'Instance']) {
                window[canvasId + 'Instance'].destroy();
            }

            window[canvasId + 'Instance'] = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: [
                            '#4f46e5', // Primary indigo
                            '#10b981', // Success green
                            '#f59e0b', // Warning amber
                            '#ef4444', // Danger red
                            '#8b5cf6', // Violet
                            '#3b82f6', // Blue
                            '#6b7280'  // Gray
                        ],
                        borderWidth: 2,
                        borderColor: 'var(--bg-card, #fff)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: 'var(--text-main, #333)',
                                font: { family: 'Inter, sans-serif', size: 11 }
                            }
                        }
                    }
                }
            });
        };

        // Helper function to render Projects Progress Chart (Horizontal Bar Chart)
        const renderProgressChart = (canvasId) => {
            const ctx = document.getElementById(canvasId);
            if (!ctx) return;

            const progressData = stats.projectsProgress || [];
            
            // Format labels as 'Student Name - Shortened Project Title'
            const labels = progressData.map(p => {
                const title = p.title.length > 25 ? p.title.substring(0, 22) + '...' : p.title;
                const student = p.studentName ? p.studentName.split(' ')[0] : 'Estudante';
                return `${student} - ${title}`;
            });

            // Calculate progress percentage for each project
            const data = progressData.map(p => {
                const total = parseInt(p.total_tasks) || 0;
                const completed = parseInt(p.completed_tasks) || 0;
                return total > 0 ? Math.round((completed / total) * 100) : 0;
            });

            if (window[canvasId + 'Instance']) {
                window[canvasId + 'Instance'].destroy();
            }

            window[canvasId + 'Instance'] = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Progresso (%)',
                        data: data,
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderColor: '#4f46e5',
                        borderWidth: 1,
                        borderRadius: 6,
                        barThickness: 12
                    }]
                },
                options: {
                    indexAxis: 'y', // Sleek Horizontal Bar Chart
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                color: 'var(--text-muted, #666)',
                                font: { family: 'Inter, sans-serif' },
                                callback: function(value) { return value + "%" }
                            },
                            grid: { color: 'rgba(255, 255, 255, 0.05)' }
                        },
                        y: {
                            ticks: {
                                color: 'var(--text-main, #333)',
                                font: { family: 'Inter, sans-serif', size: 10 }
                            },
                            grid: { display: false }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `Progresso: ${context.parsed.x}%`;
                                }
                            }
                        }
                    }
                }
            });
        };

        // Render charts on admin canvas elements
        renderStatusChart('chartProjects');
        renderProgressChart('chartTasksPerMember');

        // Render charts on professor canvas elements
        renderStatusChart('chartProjectsStatus');
        renderProgressChart('chartProjectsProgress');
    },

    /**
     * Busca e exibe o histórico de uma tarefa em um modal
     * @param {number} taskId - ID da tarefa
     */
    async showTaskHistory(taskId) {
        const history = await this.fetchData(`api/tasks/history?taskId=${taskId}`);
        if (!history) return;

        let modal = document.getElementById('taskHistoryModal');
        if (!modal) {
            // Cria modal se não existir
            modal = document.createElement('div');
            modal.id = 'taskHistoryModal';
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal" style="max-width: 600px;">
                    <h3>📜 Histórico da Tarefa</h3>
                    <div id="taskHistoryContent" style="margin-top: 1.5rem; max-height: 400px; overflow-y: auto;"></div>
                    <div style="display: flex; justify-content: flex-end; margin-top: 2rem;">
                        <button class="btn btn-outline" onclick="document.getElementById('taskHistoryModal').classList.remove('open')">Fechar</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        const content = modal.querySelector('#taskHistoryContent');
        if (history.length === 0) {
            content.innerHTML = '<p class="text-muted text-center">Nenhuma alteração registrada.</p>';
        } else {
            content.innerHTML = `
                <div class="history-timeline" style="display: flex; flex-direction: column; gap: 1rem; padding-left: 1rem; border-left: 2px solid var(--border);">
                    ${history.map(h => `
                        <div class="history-item" style="position: relative;">
                            <div style="position: absolute; left: -1.45rem; top: 0.25rem; width: 12px; height: 12px; border-radius: 50%; background: var(--primary); border: 2px solid var(--bg-card);"></div>
                            <div style="font-size: 0.85rem; font-weight: 600;">${h.action}</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">${new Date(h.created_at).toLocaleString()} por ${h.userName || 'Usuário'}</div>
                            ${h.previous_state || h.new_state ? `
                                <div style="font-size: 0.75rem; margin-top: 0.25rem;">
                                    <span style="text-decoration: line-through; color: var(--danger);">${h.previous_state || ''}</span> 
                                    <span>➔</span> 
                                    <span style="color: var(--success); font-weight: 600;">${h.new_state || ''}</span>
                                </div>
                            ` : ''}
                        </div>
                    `).join('')}
                </div>
            `;
        }

        modal.classList.add('open');
    },

    // ===================================================================
    // LIBRARY MANAGEMENT - Biblioteca Virtual
    // ===================================================================

    async loadLibrary(category = 'all') {
        const url = category === 'all' ? 'api/library' : `api/library?category=${category}`;
        const items = await this.fetchData(url) || [];
        const container = document.getElementById('library-grid');
        if (!container) return;

        // Update active filter button
        document.querySelectorAll('.library-filters .btn').forEach(btn => {
            btn.classList.remove('active');
            if (btn.getAttribute('onclick')?.includes(`'${category}'`)) {
                btn.classList.add('active');
            }
        });

        if (items.length === 0) {
            container.innerHTML = `
                <div style="grid-column: 1/-1; padding: 4rem; text-align: center; background: var(--bg-card); border-radius: var(--radius); border: 2px dashed var(--border);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🕳️</div>
                    <h3 style="color: var(--text-main);">Biblioteca Vazia</h3>
                    <p style="color: var(--text-muted);">Nenhum documento disponível nesta categoria.</p>
                </div>`;
            return;
        }

        const user = this.getCurrentUser();

        container.innerHTML = items.map(item => {
            const ext = item.file_path ? item.file_path.split('.').pop().toLowerCase() : '';
            const isZipProject = item.category === 'Projeto' && ext === 'zip';
            const protectionBadge = isZipProject ? `<span class="badge badge-warning" style="font-size: 0.7rem; padding: 0.2rem 0.5rem; display: inline-flex; align-items: center; gap: 0.25rem; background-color: var(--warning); color: #000; border-radius: 4px; font-weight: bold; margin-left: 0.5rem;">🔒 Privado</span>` : '';
            
            return `
            <div class="library-card animate-fade-in" style="${isZipProject ? 'border-left: 4px solid var(--warning);' : ''}">
                <div class="library-card-header" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <div style="display: flex; align-items: center; flex-wrap: wrap;">
                        <span class="category-badge ${item.category.toLowerCase()}">${item.category}</span>
                        ${protectionBadge}
                    </div>
                    ${(user.role === 'admin' || user.role === 'professor') ? 
                        `<button onclick="deleteLibraryItem(${item.id})" class="btn-delete" title="Eliminar" style="background: none; border: none; color: var(--danger); font-size: 1.2rem; cursor: pointer; line-height: 1;">&times;</button>` : ''}
                </div>
                <div class="library-card-body">
                    <h3>${item.title}</h3>
                    <p>${item.description || 'Sem descrição.'}</p>
                    <div class="item-meta">
                        <span>👤 ${item.uploaderName}</span>
                        <span>📅 ${new Date(item.created_at).toLocaleDateString()}</span>
                    </div>
                </div>
                <div class="library-card-footer" style="display: flex; gap: 0.5rem;">
                    ${item.file_path ? 
                        `<a href="api/library/download?id=${item.id}" class="btn btn-primary btn-sm" style="font-size: 0.75rem; padding: 0.5rem 1rem; flex: 1; text-align: center;">Download</a>
                         <a href="api/library/view?id=${item.id}" target="_blank" class="btn btn-outline btn-sm" style="font-size: 0.75rem; padding: 0.5rem 1rem; flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem;">📖 Ler</a>` : 
                        `<button class="btn btn-outline btn-sm" disabled style="font-size: 0.75rem; padding: 0.5rem 1rem; width: 100%;">Sem arquivo</button>`}
                </div>
            </div>
            `;
        }).join('');
    }
};

// Event listener global para fechar dropdowns ao redimensionar ou rolar (opcional)
window.addEventListener('resize', () => {
    document.querySelectorAll('.actions-dropdown.show').forEach(d => d.classList.remove('show'));
});

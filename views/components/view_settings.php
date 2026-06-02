            <div id="view-settings" class="view-section hidden">
                <div class="settings-layout">
                    <!-- Config Sidebar -->
                    <aside class="settings-sidebar-nav">
                        <div class="settings-sidebar-header">
                            <h3>Menu de Definições</h3>
                            <p>Personalize o seu painel</p>
                        </div>
                        <nav class="settings-menu">
                            <a href="#" class="settings-menu-item active" onclick="switchSettingsTab('profile')">
                                <span class="icon">👤</span>
                                <div class="text-content">
                                    <span class="title">Perfil & Conta</span>
                                    <span class="desc">Gerir os seus dados</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('system')">
                                <span class="icon">🖥️</span>
                                <div class="text-content">
                                    <span class="title">Sistema</span>
                                    <span class="desc">Configurações globais</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('users')">
                                <span class="icon">👥</span>
                                <div class="text-content">
                                    <span class="title">Utilizadores</span>
                                    <span class="desc">Acessos e níveis</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('academic')">
                                <span class="icon">📚</span>
                                <div class="text-content">
                                    <span class="title">Académico</span>
                                    <span class="desc">Cursos e anos letivos</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('notifications')">
                                <span class="icon">🔔</span>
                                <div class="text-content">
                                    <span class="title">Notificações</span>
                                    <span class="desc">Alertas e emails</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('security')">
                                <span class="icon">🔒</span>
                                <div class="text-content">
                                    <span class="title">Segurança</span>
                                    <span class="desc">Backup e auditoria</span>
                                </div>
                            </a>
                            <a href="#" class="settings-menu-item" onclick="switchSettingsTab('appearance')">
                                <span class="icon">🎨</span>
                                <div class="text-content">
                                    <span class="title">Aparência</span>
                                    <span class="desc">Temas e visual</span>
                                </div>
                            </a>
                        </nav>
                    </aside>

                    <!-- Config Content Pane -->
                    <main class="settings-content-pane">
                        <!-- Perfil -->
                        <div class="settings-card active-tab" id="tab-profile">
                            <div class="card-header">
                                <h3>👤 Perfil do Administrador</h3>
                            </div>
                            <form onsubmit="saveAdminProfile(event)">
                                <div class="input-group">
                                    <label class="input-label">Nome Completo</label>
                                    <input type="text" id="admin-name" class="input-field" required>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Email Institucional</label>
                                    <input type="email" id="admin-email" class="input-field" readonly>
                                </div>
                                <div class="input-group">
                                    <label class="input-label">Nova Palavra-passe</label>
                                    <input type="password" id="admin-password" class="input-field" placeholder="Deixe vazio para manter">
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Atualizar Dados</button>
                                </div>
                            </form>
                        </div>

                        <!-- Sistema -->
                        <div class="settings-card" id="tab-system">
                            <div class="card-header">
                                <h3>🖥️ Definições do Sistema</h3>
                            </div>
                            <form onsubmit="saveSystemSettings(event)">
                                <div class="settings-grid-2">
                                    <div class="input-group">
                                        <label class="input-label">Nome da Instituição</label>
                                        <input type="text" id="sys-name" class="input-field" value="IMTLA" required>
                                    </div>
                                    <div class="input-group">
                                        <label class="input-label">Sigla do Sistema</label>
                                        <input type="text" id="sys-short" class="input-field" value="SGPT">
                                    </div>
                                </div>
                                <div class="input-group">
                                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                        <input type="checkbox" id="sys-registration" checked>
                                        <span>Permitir Auto-registo de Alunos</span>
                                    </label>
                                </div>
                                <div class="input-group">
                                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                        <input type="checkbox" id="sys-maintenance">
                                        <span style="color:var(--danger)">Ativar Modo de Manutenção</span>
                                    </label>
                                </div>
                                <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                    <button type="submit" class="btn btn-primary">Salvar Configurações</button>
                                </div>
                            </form>
                        </div>

                        <!-- Usuários -->
                        <div class="settings-card" id="tab-users">
                            <div class="card-header">
                                <h3>👥 Utilizadores & Acessos</h3>
                            </div>
                            <div style="background: var(--bg-main); padding: 1.5rem; border-radius: var(--radius);">
                                <p>Gerencie quem pode aceder e as permissões atribuídas.</p>
                                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                                    <button class="btn btn-outline" onclick="viewRoles()">Gestão de Roles</button>
                                    <button class="btn btn-outline" onclick="viewPermissions()">Permissões Granulares</button>
                                </div>
                            </div>
                        </div>

                        <!-- Académico -->
                        <div class="settings-card" id="tab-academic">
                            <div class="card-header">
                                <h3>📚 Parâmetros Académicos</h3>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Ano Letivo Ativo</label>
                                <select id="sys-year-active" class="input-field">
                                    <option value="2024/25">2024 / 2025</option>
                                    <option value="2025/26" selected>2025 / 2026</option>
                                </select>
                            </div>
                            <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                                <button class="btn btn-primary" onclick="Utils.showToast('Ano letivo atualizado!')">Confirmar</button>
                            </div>
                        </div>

                        <!-- Notificações -->
                        <div class="settings-card" id="tab-notifications">
                            <div class="card-header">
                                <h3>🔔 Notificações</h3>
                            </div>
                            <div class="input-group">
                                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                    <input type="checkbox" id="notif-sys" checked>
                                    <span>Ativar alertas no sistema</span>
                                </label>
                            </div>
                            <div class="input-group">
                                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                                    <input type="checkbox" id="notif-mail">
                                    <span>Notificar por email</span>
                                </label>
                            </div>
                        </div>

                        <!-- Segurança -->
                        <div class="settings-card" id="tab-security">
                            <div class="card-header">
                                <h3>🔒 Segurança & Auditoria</h3>
                            </div>
                            <div class="settings-grid-2">
                                <div class="action-card" onclick="viewSystemLogs()">
                                    <span class="icon">📄</span>
                                    <h4>Logs do Sistema</h4>
                                    <p>Histórico de atividades</p>
                                </div>
                                <div class="action-card" onclick="performBackup()">
                                    <span class="icon">💾</span>
                                    <h4>Base de Dados</h4>
                                    <p>Backup / Exportação</p>
                                </div>
                            </div>
                        </div>

                        <!-- Aparência -->
                        <div class="settings-card" id="tab-appearance">
                            <div class="card-header">
                                <h3>🎨 Aparência</h3>
                            </div>
                            <p>Personalize o visual da plataforma.</p>
                            <button class="btn btn-outline" style="margin-top: 1rem;" onclick="Utils.toggleThemeModel()">Mudar Tema (Claro/Escuro)</button>
                        </div>
                    </main>
                </div>
            </div>

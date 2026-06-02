<!DOCTYPE html>
<html lang="pt-AO">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Acesso | SGPT - IMTLA</title>
  <!-- Google Fonts: Inter para um visual moderno -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <script>
        // Inicialização rápida do tema para evitar flash de luz branca
        const savedTheme = localStorage.getItem('theme') || 'dark';
        document.documentElement.setAttribute('data-theme', savedTheme);
    </script>
    <style>
    /* Reset e Estilos Base */
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    :root {
      /* Paleta do Sistema — Profissional */
      --auth-dark: #0f172a;
      --auth-mid: #2563eb;
      --auth-light: #3b82f6;
      --auth-accent: #10b981;

      --white: #ffffff;
      --gray-light: #f8fafc;
      --gray-mid: #e2e8f0;

      --text-dark: #1e293b;
      --text-muted: #64748b;

      --danger: #ef4444;
      --success: #10b981;
      
      --bg-gradient: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      --card-bg: #ffffff;
    }

    [data-theme="dark"] {
      --auth-dark: #020617;
      --auth-mid: #3b82f6;
      --auth-light: #60a5fa;
      --auth-accent: #34d399;

      --white: #1e293b;
      --gray-light: #0f172a;
      --gray-mid: #334155;

      --text-dark: #f1f5f9;
      --text-muted: #94a3b8;
      
      --bg-gradient: linear-gradient(135deg, #020617 0%, #0f172a 100%);
      --card-bg: #1e293b;
    }

    body {
      font-family: 'Inter', sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--bg-gradient);
      overflow: hidden;
      transition: background 0.3s ease;
    }

    /* ── CARD EXTERNO ── 
       O contentor principal para a interface de autenticação em painéis
    */
    .auth-box {
      display: flex;
      width: 720px;
      height: 460px;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
      position: relative;
      background: var(--card-bg);
      transition: background 0.3s ease;
    }

    /* ── PAINEL ESQUERDO ── 
       Barra lateral visual com navegação por abas
    */
    .auth-left {
      width: 240px;
      flex-shrink: 0;
      background: linear-gradient(145deg, var(--auth-dark) 0%, var(--auth-mid) 60%, var(--auth-light) 100%);
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      z-index: 1;
    }

    /* Formas Geométricas decorativas para a barra lateral */
    .auth-left::before,
    .auth-left::after {
      content: '';
      position: absolute;
      border-radius: 30px;
      transform: rotate(-45deg);
    }

    .auth-left::before {
      width: 220px;
      height: 220px;
      background: rgba(255, 255, 255, 0.07);
      top: -60px;
      left: -80px;
    }

    .auth-left::after {
      width: 180px;
      height: 180px;
      background: rgba(255, 255, 255, 0.07);
      bottom: -50px;
      right: -70px;
    }

    .shape-extra {
      position: absolute;
      width: 160px;
      height: 160px;
      background: rgba(255, 255, 255, 0.06);
      border-radius: 26px;
      transform: rotate(-45deg);
      bottom: 30px;
      left: -50px;
    }

    /* Contentores de Navegação da Barra Lateral */
    .left-tabs {
      position: relative;
      z-index: 2;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 1rem;
      padding: 0 1.5rem;
      width: 100%;
    }

    /* Botões de Aba Individuais */
    .left-tab {
      display: block;
      padding: 0.6rem 1.4rem;
      border-radius: 30px;
      font-weight: 700;
      font-size: 0.85rem;
      letter-spacing: 0.05em;
      cursor: pointer;
      text-align: center;
      transition: all 0.3s;
      min-width: 110px;
      border: none;
      outline: none;
    }

    .left-tab.active {
      background: var(--white);
      color: var(--auth-mid);
      /* Ajustado de rosa para auth-mid */
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }

    .left-tab.inactive {
      background: transparent;
      color: rgba(255, 255, 255, 0.7);
      font-size: 0.8rem;
    }

    .left-tab.inactive:hover {
      color: #fff;
    }

    /* ── PAINEL DIREITO ── 
       Contentor do formulário com animações de deslize
    */
    .auth-right {
      flex: 1;
      background: var(--card-bg);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2.5rem 2.8rem;
      position: relative;
      overflow: hidden;
      transition: background 0.3s ease;
    }

    /* Wrapper dos painéis de formulário para transições */
    .form-panel {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 2.5rem 2.8rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: transform 0.45s cubic-bezier(0.77, 0, 0.175, 1), opacity 0.45s;
      backface-visibility: hidden;
    }

    /* Estado inicial: Login visível, Registo oculto à direita */
    .form-panel.login-panel {
      transform: translateX(0);
      opacity: 1;
    }

    .form-panel.register-panel {
      transform: translateX(110%);
      opacity: 0;
    }

    /* Estados de animação controlados via classes JavaScript no .auth-box */
    .auth-box.show-register .form-panel.login-panel {
      transform: translateX(-110%);
      opacity: 0;
    }

    .auth-box.show-register .form-panel.register-panel {
      transform: translateX(0);
      opacity: 1;
    }

    /* Círculo do Avatar Superior */
    .avatar-icon {
      width: 70px;
      height: 70px;
      background: linear-gradient(135deg, var(--auth-light), var(--auth-mid));
      /* Cores ajustadas */
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 0.8rem;
    }

    .avatar-icon svg {
      color: #fff;
    }

    .form-title {
      font-size: 1.4rem;
      font-weight: 800;
      color: var(--text-dark);
      /* Cor ajustada para garantir legibilidade no modo escuro */
      letter-spacing: 0.12em;
      text-transform: uppercase;
      margin-bottom: 1.4rem;
    }

    /* Estilização dos Campos de Entrada */
    .field-wrap {
      display: flex;
      align-items: center;
      gap: 0.7rem;
      border-bottom: 1.5px solid var(--gray-mid);
      padding: 0.5rem 0;
      margin-bottom: 0.8rem;
      width: 100%;
      transition: border-color 0.3s;
    }

    .field-wrap:focus-within {
      border-color: var(--auth-mid);
      /* Cor ajustada */
    }

    .field-icon {
      color: var(--text-muted);
      flex-shrink: 0;
    }

    .field-wrap input,
    .field-wrap select {
      border: none;
      outline: none;
      background: transparent;
      font-size: 0.9rem;
      color: var(--text-dark);
      flex: 1;
      font-family: inherit;
    }

    .field-wrap select option {
      color: var(--text-dark);
    }

    .field-wrap input::placeholder {
      color: var(--text-muted);
    }

    /* Correção do fundo de preenchimento automático (autocomplete) do navegador para manter o tema */
    input:-webkit-autofill,
    input:-webkit-autofill:hover, 
    input:-webkit-autofill:focus, 
    input:-webkit-autofill:active{
        -webkit-box-shadow: 0 0 0 30px var(--card-bg) inset !important;
        -webkit-text-fill-color: var(--text-dark) !important;
        transition: background-color 5000s ease-in-out 0s;
    }

    /* Área de Ações do Formulário */
    .form-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      width: 100%;
      margin-top: 0.4rem;
      margin-bottom: 1.2rem;
    }

    .forgot-link {
      font-size: 0.78rem;
      color: var(--auth-mid);
      /* Cor ajustada */
      text-decoration: none;
      cursor: pointer;
    }

    /* Botão de Ação Principal */
    .btn-submit {
      background: linear-gradient(135deg, var(--auth-light), var(--auth-mid));
      /* Cores ajustadas */
      color: #fff;
      border: none;
      padding: 0.65rem 1.8rem;
      border-radius: 30px;
      font-weight: 700;
      font-size: 0.85rem;
      letter-spacing: 0.05em;
      cursor: pointer;
      transition: transform 0.2s, box-shadow 0.2s;
      box-shadow: 0 4px 15px rgba(24, 119, 242, 0.35);
      /* Cor da sombra ajustada */
    }

    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 22px rgba(24, 119, 242, 0.45);
    }

    .btn-submit:active {
      transform: translateY(0);
    }

    /* Área de Login Social */
    .social-row {
      width: 100%;
      text-align: center;
      font-size: 0.78rem;
      color: var(--text-muted);
    }

    .social-icons {
      display: flex;
      gap: 1.5rem;
      justify-content: center;
      margin-top: 0.5rem;
    }

    .social-btn {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.82rem;
      color: var(--text-dark);
      cursor: pointer;
      padding: 0.35rem 0.7rem;
      border-radius: 8px;
      border: 1px solid var(--gray-mid);
      background: var(--card-bg);
      transition: background 0.2s;
    }

    .theme-toggle-login {
        position: fixed;
        top: 1.5rem;
        right: 1.5rem;
        z-index: 100;
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        color: #fff;
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .theme-toggle-login:hover {
        background: rgba(255,255,255,0.2);
        transform: scale(1.1);
    }

    .social-btn:hover {
      background: var(--gray-light);
    }

    /* Contentores de mensagem para validação/erros */
    .form-msg {
      font-size: 0.8rem;
      margin-top: 0.5rem;
      text-align: center;
      min-height: 1.2em;
    }

    .form-msg.error {
      color: var(--danger);
    }

    .form-msg.success {
      color: var(--success);
    }

    /* Estado de carregamento para o botão */
    .btn-submit.loading {
      opacity: 0.7;
      cursor: wait;
    }

    /* Ajustes Responsivos para Telemóveis */
    @media (max-width: 700px) {
      .auth-box {
        width: 95vw;
        height: auto;
        flex-direction: column;
      }

      .auth-left {
        width: 100%;
        height: 120px;
        flex-direction: row;
        justify-content: center;
        gap: 1rem;
      }

      .left-tabs {
        flex-direction: row;
        justify-content: center;
      }

      .form-panel {
        position: relative;
        transform: none !important;
        opacity: 1 !important;
        padding: 1.5rem;
      }

      .auth-box.show-register .form-panel.login-panel {
        display: none;
      }

      .auth-box:not(.show-register) .form-panel.register-panel {
        display: none;
      }
    }
  </style>
</head>

<body>
  <button class="theme-toggle-login" id="themeToggle" onclick="toggleTheme()" title="Alternar Tema">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
    </svg>
  </button>

  <!-- Container Principal -->
  <div class="auth-box" id="authBox">

    <!-- PAINEL ESQUERDO: Abas de Navegação -->
    <div class="auth-left">
      <div class="shape-extra"></div>
      <div class="left-tabs">
        <button class="left-tab active" id="tabLoginBtn" onclick="showPanel('login')">LOGIN</button>
        <button class="left-tab inactive" id="tabRegisterBtn" onclick="showPanel('register')">CRIAR CONTA</button>
      </div>
    </div>

    <!-- PAINEL DIREITO: CONTEÚDO DOS FORMULÁRIOS -->
    <div class="auth-right">

      <!-- FORMULÁRIO DE LOGIN -->
      <div class="form-panel login-panel">
        <div class="avatar-icon">
          <!-- Ícone de Utilizador -->
          <svg width="34" height="34" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
        </div>
        <div class="form-title">ACESSO</div>

        <form id="loginForm" style="width:100%">
          <!-- Campo Email -->
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
            </span>
            <input type="email" id="login-email" placeholder="Endereço de Email" required autocomplete="email" />
          </div>
          <!-- Campo Senha -->
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
            </span>
            <input type="password" id="login-password" placeholder="Palavra-passe" required autocomplete="current-password" />
          </div>
          <!-- Rodapé do Form: Esqueceu senha + Botão Login -->
          <div class="form-footer">
            <span class="forgot-link">Esqueceu a senha?</span>
            <button type="submit" class="btn-submit" id="loginSubmitBtn">ENTRAR</button>
          </div>
          <!-- Mensagens de erro/sucesso -->
          <div class="form-msg" id="loginMsg"></div>
        </form>

        <!-- Divisor Social -->
        <div class="social-row">
          <span>Ou aceda com</span>
          <div class="social-icons">
            <div class="social-btn">
              <svg width="16" height="16" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" />
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
              </svg>
              Google
            </div>
            <div class="social-btn">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="#1877F2">
                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
              </svg>
              Facebook
            </div>
          </div>
        </div>
      </div>

      <!-- FORMULÁRIO DE CADASTRO -->
      <div class="form-panel register-panel">
        <div class="avatar-icon">
          <!-- Ícone de Registo com indicador "+" -->
          <svg width="34" height="34" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="8.5" cy="7" r="4" />
            <line x1="20" y1="8" x2="20" y2="14" />
            <line x1="23" y1="11" x2="17" y2="11" />
          </svg>
        </div>
        <div class="form-title">NOVO REGISTO</div>

        <form id="registerForm" style="width:100%">
          <!-- Campo Nome -->
          <div class="field-wrap">
            <span class="field-icon">
              <!-- User Icon -->
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
            </span>
            <input type="text" id="reg-name" placeholder="Nome Completo" required />
          </div>
          <!-- Campo Email -->
          <div class="field-wrap">
            <span class="field-icon">
              <!-- Ícone de envelope para email -->
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                <polyline points="22,6 12,13 2,6" />
              </svg>
            </span>
            <input type="email" id="reg-email" placeholder="Endereço de Email" required autocomplete="email" />
          </div>
          <!-- Campo Senha -->
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
            </span>
            <input type="password" id="reg-password" placeholder="Palavra-passe" required autocomplete="new-password" />
          </div>
          <!-- Seleção de Cargo/Nível de Acesso -->
          <div class="field-wrap">
            <span class="field-icon">
              <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
              </svg>
            </span>
            <select id="reg-role" onchange="toggleAcademicFields(this.value)">
              <option value="estudante">Sou Estudante</option>
              <option value="professor">Sou Professor</option>
            </select>
          </div>

          <!-- Academic Fields (Only for Students) -->
          <div id="academic-fields">
              <div class="field-wrap">
                <span class="field-icon">#</span>
                <input type="text" id="reg-student-number" placeholder="Número de Estudante (ID)" />
              </div>
              
              <div class="field-wrap">
                <span class="field-icon">🎓</span>
                <select id="reg-course">
                  <option value="">Selecione o Curso</option>
                </select>
              </div>

              <div class="field-wrap">
                <span class="field-icon">🏫</span>
                <select id="reg-class">
                  <option value="">Selecione a Turma</option>
                </select>
              </div>
          </div>
          <!-- Botão de Cadastro -->
          <div class="form-footer">
            <span></span>
            <button type="submit" class="btn-submit" id="registerSubmitBtn">CRIAR CONTA</button>
          </div>
          <!-- Mensagens de erro/sucesso -->
          <div class="form-msg" id="registerMsg"></div>
        </form>
      </div>
    </div>

  </div>

  <!-- Sistema de Toast para notificações flutuantes -->
  <div id="toast-container" style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:0.5rem;"></div>

  <!-- Utilitários Externos -->
  <script src="public/js/utils.min.js?v=1.1"></script>

  <script>
    function toggleTheme() {
        const html = document.documentElement;
        const currentTheme = html.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        
        html.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        
        // Opcional: atualizar ícone
        const icon = document.querySelector('#themeToggle svg');
        if (newTheme === 'dark') {
            icon.innerHTML = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>';
        } else {
            icon.innerHTML = '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>';
        }
    }
    /**
     * Alterna entre os painéis de Login e Cadastro com animações de deslize.
     * @param {string} panel - 'login' ou 'register'
     */
    function showPanel(panel) {
      const box = document.getElementById('authBox');
      const loginTab = document.getElementById('tabLoginBtn');
      const regTab = document.getElementById('tabRegisterBtn');

      if (panel === 'register') {
        box.classList.add('show-register');
        loginTab.classList.remove('active');
        loginTab.classList.add('inactive');
        regTab.classList.add('active');
        regTab.classList.remove('inactive');
      } else {
        box.classList.remove('show-register');
        regTab.classList.remove('active');
        regTab.classList.add('inactive');
        loginTab.classList.add('active');
        loginTab.classList.remove('inactive');
      }
    }

    /**
     * Exibe mensagens de feedback dentro dos formulários.
     * @param {string} id - ID do elemento onde a mensagem será exibida
     * @param {string} msg - O texto da mensagem
     * @param {string} type - 'success' ou 'error' para estilização CSS
     */
    function showMsg(id, msg, type) {
      const el = document.getElementById(id);
      el.textContent = msg;
      el.className = 'form-msg ' + type;
    }

    // ─── LÓGICA DE LOGIN ───────────────────────────────────────────────────
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('loginSubmitBtn');
      btn.classList.add('loading');
      btn.textContent = '...'; // Feedback visual de processamento
      showMsg('loginMsg', '', '');

      const email = document.getElementById('login-email').value.trim();
      const password = document.getElementById('login-password').value;

      try {
        // Chamada assíncrona para a API de Login
        const res = await fetch('api/auth/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            email,
            password
          })
        });
        const data = await res.json();

        if (data.success) {
          showMsg('loginMsg', '✅ Login com sucesso! A redirecionar...', 'success');
          // Atraso para mostrar a mensagem de sucesso antes do redirecionamento
          setTimeout(() => {
            window.location.href = data.redirect;
          }, 900);
        } else {
          showMsg('loginMsg', '⚠️ ' + (data.message || 'Credenciais inválidas'), 'error');
          btn.classList.remove('loading');
          btn.textContent = 'ENTRAR';
        }
      } catch (err) {
        showMsg('loginMsg', '⚠️ Erro de conexão. Tente novamente.', 'error');
        btn.classList.remove('loading');
        btn.textContent = 'ENTRAR';
      }
    });


    /**
     * Mostra/Oculta campos académicos baseado no cargo selecionado
     */
    function toggleAcademicFields(role) {
        const fields = document.getElementById('academic-fields');
        if (role === 'estudante') {
            fields.style.display = 'block';
            loadAcademicData();
        } else {
            fields.style.display = 'none';
        }
    }

    async function loadAcademicData() {
        const courseSelect = document.getElementById('reg-course');
        const classSelect = document.getElementById('reg-class');
        
        // Evitar recarregar se já tiver dados
        if (courseSelect.options.length > 1) return;

        try {
            const [courses, classes] = await Promise.all([
                fetch('api/courses').then(r => r.json()),
                fetch('api/classes').then(r => r.json())
            ]);

            courses.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                courseSelect.appendChild(opt);
            });

            classes.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.code || c.name;
                classSelect.appendChild(opt);
            });
        } catch (e) {
            console.error('Erro ao carregar dados académicos:', e);
        }
    }

    // Inicializar estado dos campos
    document.addEventListener('DOMContentLoaded', () => {
        toggleAcademicFields(document.getElementById('reg-role').value);
    });

    /**
     * Auto ativação do painel de cadastro se houver ?cadastro=1 na URL.
     */
    if (new URLSearchParams(window.location.search).get('cadastro') === '1') {
      showPanel('register');
    }

    // Update the register form listener to include academic fields
    document.getElementById('registerForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('registerSubmitBtn');
      btn.classList.add('loading');
      btn.textContent = '...';
      showMsg('registerMsg', '', '');

      const payload = {
        name: document.getElementById('reg-name').value.trim(),
        email: document.getElementById('reg-email').value.trim(),
        password: document.getElementById('reg-password').value,
        role: document.getElementById('reg-role').value
      };

      if (payload.role === 'estudante') {
          payload.student_number = document.getElementById('reg-student-number').value.trim();
          payload.cursoId = document.getElementById('reg-course').value;
          payload.turmaId = document.getElementById('reg-class').value;
      }

      try {
        const res = await fetch('api/auth/register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();

        if (data.success) {
          showMsg('registerMsg', '✅ Conta criada! Aguarde aprovação do administrador.', 'success');
          document.getElementById('registerForm').reset();
          setTimeout(() => showPanel('login'), 3000);
        } else {
          showMsg('registerMsg', '⚠️ ' + (data.message || 'Erro ao criar conta'), 'error');
        }
      } catch (err) {
        showMsg('registerMsg', '⚠️ Erro de conexão. Tente novamente.', 'error');
      }

      btn.classList.remove('loading');
      btn.textContent = 'CRIAR CONTA';
    });
  </script>
</body>

</html>
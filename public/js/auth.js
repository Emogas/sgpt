document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");

  if (loginForm) {
    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      const email = document.getElementById("email").value;
      const password = document.getElementById("password").value;

      // Desabilita botão durante o login
      const submitBtn = loginForm.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span>Autenticando...</span>';

      try {
        // Faz requisição ao endpoint PHP via API local (Router)
        const response = await fetch('api/auth/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ email, password })
        });

        const data = await response.json();

        if (data.success) {
          // Salva no localStorage também (para compatibilidade com código existente)
          localStorage.setItem("sgpt_current_user", JSON.stringify(data.user));

          Utils.showToast(
            "Login realizado com sucesso! Redirecionando...",
            "success"
          );

          setTimeout(() => {
            // Redireciona para o dashboard apropriado
            window.location.href = `loading?target=${data.redirect}`;
          }, 1000);
        } else {
          // Mostra erro
          Utils.showToast(data.message, "error");
          
          // Reabilita botão
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalText;
        }
      } catch (error) {
        console.error('Erro no login:', error);
        Utils.showToast("Erro de conexão com o servidor.", "error");
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      }
    });
  }

  // Initialize Theme System
  Utils.initTheme();
});

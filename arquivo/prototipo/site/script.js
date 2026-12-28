document.addEventListener('DOMContentLoaded', () => {
  const btnPix = document.querySelector('.btn-pix');
  if (btnPix) {
    btnPix.addEventListener('click', () => {
      alert('Pagamento Pix selecionado. Envie o valor para a chave Pix e confirme a compra.');
    });
  }

  const memberLoginButton = document.getElementById('member-login');
  if (memberLoginButton) {
    memberLoginButton.addEventListener('click', () => {
      const email = document.getElementById('member-email')?.value.trim().toLowerCase();
      const password = document.getElementById('member-password')?.value.trim();
      const feedback = document.getElementById('member-feedback');

      if (!email || !password) {
        if (feedback) {
          feedback.textContent = 'Informe e-mail e senha para entrar.';
          feedback.className = 'member-feedback';
        }
        return;
      }

      const validMember = email === 'membro@ebd-dinamica.com.br' && password === 'membro123';
      if (validMember) {
        if (feedback) {
          feedback.textContent = 'Login realizado com sucesso.';
          feedback.className = 'member-feedback success';
        }

        const memberDashboard = document.createElement('section');
        memberDashboard.className = 'member-dashboard active';
        memberDashboard.innerHTML = `
          <div class="dashboard-card">
            <h3>Área de membro</h3>
            <p class="lead-small">Bem-vindo(a) ao painel de aulas da EBD Dinâmica.</p>
            <div class="lesson-list">
              <div class="lesson-row">
                <span>Lição 01 · O propósito da vida</span>
                <span>Adultos</span>
                <a href="#">Abrir aula</a>
              </div>
              <div class="lesson-row">
                <span>Lição 02 · Comunidade de fé</span>
                <span>Adultos</span>
                <a href="#">Abrir aula</a>
              </div>
              <div class="lesson-row">
                <span>Lição 03 · O trabalho missionário</span>
                <span>Jovens</span>
                <a href="#">Abrir aula</a>
              </div>
              <div class="lesson-row">
                <span>Lição 04 · Crescimento espiritual</span>
                <span>Adolescentes</span>
                <a href="#">Abrir aula</a>
              </div>
            </div>
          </div>
        `;

        const memberPanel = document.querySelector('#membros .member-layout');
        if (memberPanel && !document.querySelector('#membros .member-dashboard')) {
          memberPanel.appendChild(memberDashboard);
        }
      } else {
        if (feedback) {
          feedback.textContent = 'Credenciais inválidas. Use o login de teste.';
          feedback.className = 'member-feedback';
        }
      }
    });
  }

  const adminLogin = document.getElementById('admin-login');
  if (adminLogin) {
    adminLogin.addEventListener('click', () => {
      const user = document.getElementById('admin-user')?.value.trim().toLowerCase();
      const password = document.getElementById('admin-password')?.value.trim();

      if (user === 'admin' && password === 'admin123') {
        alert('Acesso administrativo liberado.');
      } else {
        alert('Credenciais inválidas. Use usuário: admin e senha: admin123');
      }
    });
  }
});

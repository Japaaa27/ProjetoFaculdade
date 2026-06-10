const form    = document.getElementById('login-form');
const alertBox = document.getElementById('alert-box');
const btnText  = document.getElementById('btn-text');
const btnIcon  = document.getElementById('btn-icon');
const btnSubmit = document.getElementById('btn-submit');
const toggleSenha = document.getElementById('toggle-senha');
const senhaInput  = document.getElementById('senha');
const eyeIcon     = document.getElementById('eye-icon');

toggleSenha.addEventListener('click', () => {
  const isHidden = senhaInput.type === 'password';
  senhaInput.type = isHidden ? 'text' : 'password';
  eyeIcon.className = isHidden ? 'ph ph-eye-slash' : 'ph ph-eye';
});

form.addEventListener('submit', async e => {
  e.preventDefault();
  alertBox.innerHTML = '';

  const email = document.getElementById('email').value.trim();
  const senha = senhaInput.value;

  if (!email || !senha) {
    showAlert('Preencha todos os campos.', 'error');
    return;
  }

  setLoading(true);

  try {
    const res = await fetch('login-back.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ email, senha })
    });

    const data = await res.json();

    if (data.ok) {
      btnText.textContent = 'Redirecionando...';
      btnIcon.className = 'ph ph-spinner';
      window.location.href = data.redirect;
    } else {
      showAlert(data.msg, 'error');
      setLoading(false);
    }
  } catch {
    showAlert('Erro de conexão. Tente novamente.', 'error');
    setLoading(false);
  }
});

function setLoading(on) {
  btnSubmit.disabled = on;
  btnText.textContent = on ? 'Verificando...' : 'Entrar';
  btnIcon.className = on ? 'ph ph-circle-notch' : 'ph ph-arrow-right';
}

function showAlert(msg, type) {
  alertBox.innerHTML = `
    <div class="alert ${type}">
      <i class="ph ${type === 'error' ? 'ph-x-circle' : 'ph-check-circle'}"></i>
      <span>${msg}</span>
    </div>`;
}

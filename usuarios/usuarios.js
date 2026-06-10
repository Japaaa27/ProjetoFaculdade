let idParaExcluir = null;

function confirmarExclusao(id, nome) {
  idParaExcluir = id;
  document.getElementById('nome-usuario').textContent = nome;
  openModal('modal-excluir');
}

const btnConfirmar = document.getElementById('btn-confirmar-excluir');
if (btnConfirmar) {
  btnConfirmar.addEventListener('click', async () => {
    if (!idParaExcluir) return;
    btnConfirmar.disabled = true;
    btnConfirmar.textContent = 'Excluindo...';

    try {
      const res = await fetch('usuarios-back.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ acao: 'excluir', id: idParaExcluir })
      });
      const data = await res.json();
      closeModal('modal-excluir');

      if (data.ok) {
        toast('Usuário excluído com sucesso.', 'success');
        setTimeout(() => location.reload(), 800);
      } else {
        toast(data.msg, 'error');
      }
    } catch {
      toast('Erro ao excluir. Tente novamente.', 'error');
    }
    btnConfirmar.disabled = false;
    btnConfirmar.textContent = 'Excluir';
  });
}

const formUsuario = document.getElementById('form-usuario');
if (formUsuario) {
  formUsuario.addEventListener('submit', async e => {
    e.preventDefault();
    const alertBox = document.getElementById('alert-box');
    alertBox.innerHTML = '';

    const acao = formUsuario.dataset.acao || 'cadastrar';
    const dados = new FormData(formUsuario);
    dados.append('acao', acao);

    const senha = dados.get('senha');
    const confirmar = dados.get('confirmar_senha');

    if (acao === 'cadastrar') {
      if (!dados.get('nome') || !dados.get('email') || !senha) {
        alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>Preencha todos os campos obrigatórios.</span></div>';
        return;
      }
      if (senha !== confirmar) {
        alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>As senhas não coincidem.</span></div>';
        return;
      }
      if (senha.length < 6) {
        alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>A senha deve ter ao menos 6 caracteres.</span></div>';
        return;
      }
    }

    const submitBtn = formUsuario.querySelector('[type="submit"]');
    submitBtn.disabled = true;

    try {
      const res = await fetch('usuarios-back.php', {
        method: 'POST',
        body: new URLSearchParams(dados)
      });
      const data = await res.json();

      if (data.ok) {
        toast(data.msg, 'success');
        setTimeout(() => window.location.href = 'listausuarios.php', 900);
      } else {
        alertBox.innerHTML = `<div class="alert error"><i class="ph ph-x-circle"></i><span>${data.msg}</span></div>`;
      }
    } catch {
      alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>Erro de conexão.</span></div>';
    }
    submitBtn.disabled = false;
  });
}

let idParaExcluir = null;

function confirmarExclusao(id, titulo) {
  idParaExcluir = id;
  const el = document.getElementById('titulo-chamado');
  if (el) el.textContent = titulo;
  openModal('modal-excluir');
}

const btnConfirmar = document.getElementById('btn-confirmar-excluir');
if (btnConfirmar) {
  btnConfirmar.addEventListener('click', async () => {
    if (!idParaExcluir) return;
    btnConfirmar.disabled = true;
    btnConfirmar.textContent = 'Excluindo...';

    try {
      const res  = await fetch('chamados-back.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ acao: 'excluir', id: idParaExcluir })
      });
      const data = await res.json();
      closeModal('modal-excluir');

      if (data.ok) {
        toast('Chamado excluído.', 'success');
        setTimeout(() => location.reload(), 800);
      } else {
        toast(data.msg, 'error');
      }
    } catch {
      toast('Erro ao excluir.', 'error');
    }
    btnConfirmar.disabled = false;
    btnConfirmar.textContent = 'Excluir';
  });
}

const formChamado = document.getElementById('form-chamado');
if (formChamado) {
  formChamado.addEventListener('submit', async e => {
    e.preventDefault();
    const alertBox = document.getElementById('alert-box');
    if (alertBox) alertBox.innerHTML = '';

    const acao  = formChamado.dataset.acao || 'criar';
    const dados = new FormData(formChamado);
    dados.append('acao', acao);

    if (!dados.get('titulo')?.trim()) {
      if (alertBox) alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>O título é obrigatório.</span></div>';
      return;
    }

    const submitBtn = formChamado.querySelector('[type="submit"]');
    submitBtn.disabled = true;

    try {
      const res  = await fetch('chamados-back.php', {
        method: 'POST',
        body: new URLSearchParams(dados)
      });
      const data = await res.json();

      if (data.ok) {
        toast(data.msg, 'success');
        setTimeout(() => window.location.href = data.redirect || 'listachamados.php', 900);
      } else {
        if (alertBox) alertBox.innerHTML = `<div class="alert error"><i class="ph ph-x-circle"></i><span>${data.msg}</span></div>`;
      }
    } catch {
      if (alertBox) alertBox.innerHTML = '<div class="alert error"><i class="ph ph-x-circle"></i><span>Erro de conexão.</span></div>';
    }
    submitBtn.disabled = false;
  });
}

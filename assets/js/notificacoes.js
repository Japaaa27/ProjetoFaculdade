document.addEventListener('DOMContentLoaded', () => {
  const bellBtn = document.querySelector('.icon-btn i.ph-bell')?.closest('.icon-btn');
  if (!bellBtn) return;

  const wrapper = document.createElement('div');
  wrapper.className = 'notif-wrapper';
  bellBtn.parentNode.insertBefore(wrapper, bellBtn);
  wrapper.appendChild(bellBtn);

  const badge = document.createElement('span');
  badge.className = 'notif-badge';
  badge.style.display = 'none';
  bellBtn.appendChild(badge);

  const dropdown = document.createElement('div');
  dropdown.className = 'notif-dropdown';
  dropdown.innerHTML = `
    <div class="notif-dd-header">
      <span class="notif-dd-title">Notificações</span>
      <button class="notif-marcar-todas" id="marcar-todas-btn">Marcar tudo como lido</button>
    </div>
    <div class="notif-list" id="notif-list">
      <div class="notif-loading"><i class="ph ph-circle-notch"></i> Carregando...</div>
    </div>
  `;
  wrapper.appendChild(dropdown);

  bellBtn.addEventListener('click', e => {
    e.stopPropagation();
    const open = dropdown.classList.toggle('open');
    if (open) carregar();
  });

  document.addEventListener('click', () => dropdown.classList.remove('open'));
  dropdown.addEventListener('click', e => e.stopPropagation());

  document.getElementById('marcar-todas-btn').addEventListener('click', async () => {
    await post({ acao: 'marcar_todas' });
    badge.style.display = 'none';
    badge.textContent = '';
    carregar();
  });

  async function carregar() {
    try {
      const res  = await fetch('../notificacoes/notificacoes-back.php?acao=buscar');
      const data = await res.json();
      if (!data.ok) return;

      atualizarBadge(data.nao_lidas);
      renderLista(data.notifs);
    } catch {}
  }

  function atualizarBadge(count) {
    if (count > 0) {
      badge.textContent = count > 9 ? '9+' : count;
      if (badge.style.display === 'none') {
        badge.style.display = 'flex';
        badge.style.animation = 'none';
        void badge.offsetWidth;
        badge.style.animation = '';
      }
    } else {
      badge.style.display = 'none';
    }
  }

  function renderLista(notifs) {
    const list = document.getElementById('notif-list');

    if (!notifs.length) {
      list.innerHTML = `
        <div class="notif-empty">
          <i class="ph ph-bell-slash"></i>
          <p>Nenhuma notificação</p>
        </div>`;
      return;
    }

    list.innerHTML = notifs.map(n => `
      <div class="notif-item ${n.lida ? '' : 'unread'}" data-id="${n.id}" data-link="${n.link || ''}">
        <div class="notif-dot"></div>
        <div class="notif-content">
          <p class="notif-titulo">${esc(n.titulo)}</p>
          <p class="notif-msg">${esc(n.mensagem || '')}</p>
          <span class="notif-time">${tempo(n.criado_em)}</span>
        </div>
      </div>`).join('');

    list.querySelectorAll('.notif-item').forEach(item => {
      item.addEventListener('click', async () => {
        const id   = item.dataset.id;
        const link = item.dataset.link;

        item.classList.remove('unread');
        item.querySelector('.notif-dot').style.background = '';
        await post({ acao: 'marcar_lida', id });
        await carregar();

        if (link) window.location.href = '../' + link;
      });
    });
  }

  async function post(params) {
    return fetch('../notificacoes/notificacoes-back.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(params)
    });
  }

  function tempo(str) {
    const d    = new Date(str);
    const diff = Math.floor((Date.now() - d) / 1000);
    if (diff < 60)    return 'agora';
    if (diff < 3600)  return `${Math.floor(diff / 60)}min atrás`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h atrás`;
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
  }

  function esc(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }

  carregar();
  setInterval(carregar, 30000);
});

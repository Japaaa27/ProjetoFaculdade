<?php
$pagina = basename($_SERVER['PHP_SELF']);
$pasta  = basename(dirname($_SERVER['PHP_SELF']));

function navAtivo(string $p, string $pasta_atual, string $pasta_alvo): string {
    return $pasta_atual === $pasta_alvo ? ' active' : '';
}

$iniciais = '';
if (isset($_SESSION['usuario_nome'])) {
    $partes = explode(' ', $_SESSION['usuario_nome']);
    $iniciais = strtoupper(substr($partes[0], 0, 1) . (isset($partes[1]) ? substr($partes[1], 0, 1) : ''));
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon">
      <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
      </svg>
    </div>
    <span class="sidebar-brand-name">NEX<span>US</span></span>
  </div>

  <nav class="sidebar-nav">
    <span class="nav-section-label">Principal</span>

    <a href="../dashboard/dashboard.php"
       class="nav-item<?= navAtivo($pagina, $pasta, 'dashboard') ?>">
      <i class="ph ph-squares-four"></i>
      Painel
    </a>

    <a href="../chamados/listachamados.php"
       class="nav-item<?= navAtivo($pagina, $pasta, 'chamados') ?>">
      <i class="ph ph-ticket"></i>
      Chamados
    </a>

    <?php if (($_SESSION['usuario_acesso'] ?? '') === 'admin'): ?>
    <a href="../usuarios/listausuarios.php"
       class="nav-item<?= navAtivo($pagina, $pasta, 'usuarios') ?>">
      <i class="ph ph-users"></i>
      Usuários
    </a>
    <?php endif; ?>

    <a href="../relatorios/relatorios.php"
       class="nav-item<?= navAtivo($pagina, $pasta, 'relatorios') ?>">
      <i class="ph ph-chart-bar"></i>
      Relatórios
    </a>
  </nav>

  <div class="sidebar-bottom">
    <a href="../sair.php" class="sidebar-user">
      <div class="avatar"><?= htmlspecialchars($iniciais) ?></div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($_SESSION['usuario_nome'] ?? '') ?></div>
        <div class="user-role"><?= htmlspecialchars(ucfirst($_SESSION['usuario_acesso'] ?? '')) ?></div>
      </div>
      <i class="ph ph-sign-out" style="color:var(--text-3);font-size:16px;flex-shrink:0;"></i>
    </a>
  </div>
</aside>
<script src="../assets/js/notificacoes.js"></script>

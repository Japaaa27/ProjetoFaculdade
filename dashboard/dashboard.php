<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once '../conexao.php';

$pdo = db();

$total    = $pdo->query("SELECT COUNT(*) FROM chamados")->fetchColumn();
$abertos  = $pdo->query("SELECT COUNT(*) FROM chamados WHERE status = 'aberto'")->fetchColumn();
$andamento = $pdo->query("SELECT COUNT(*) FROM chamados WHERE status = 'em_andamento'")->fetchColumn();
$resolvidos = $pdo->query("SELECT COUNT(*) FROM chamados WHERE status = 'resolvido' AND fechado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();

$recentes = $pdo->query("
    SELECT c.id, c.titulo, c.prioridade, c.status, c.criado_em,
           u.nome AS solicitante, cat.nome AS categoria
    FROM chamados c
    JOIN usuarios u   ON u.id = c.id_solicitante
    LEFT JOIN categorias cat ON cat.id = c.id_categoria
    ORDER BY c.criado_em DESC
    LIMIT 8
")->fetchAll();

$labelStatus = [
    'aberto'       => 'Aberto',
    'em_andamento' => 'Em andamento',
    'aguardando'   => 'Aguardando',
    'resolvido'    => 'Resolvido',
    'fechado'      => 'Fechado',
];

$labelPrio = [
    'baixa'   => 'Baixa',
    'media'   => 'Média',
    'alta'    => 'Alta',
    'critica' => 'Crítica',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Painel</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="dashboard.css">
  <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
</head>
<body>
<div class="layout-shell">
  <?php require_once '../_includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="top-bar">
      <button class="icon-btn" id="menu-toggle"><i class="ph ph-list"></i></button>
      <span class="page-title">Painel</span>
      <div class="search-bar">
        <i class="ph ph-magnifying-glass"></i>
        <input type="text" placeholder="Buscar chamados...">
      </div>
      <div class="top-bar-actions">
        <button class="icon-btn"><i class="ph ph-bell"></i></button>
      </div>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Bom dia, <?= htmlspecialchars(explode(' ', $_SESSION['usuario_nome'])[0]) ?> 👋</h1>
          <p class="page-subheading">Aqui está o resumo dos chamados de hoje.</p>
        </div>
        <a href="../chamados/novochamado.php" class="btn btn-primary">
          <i class="ph ph-plus"></i> Novo chamado
        </a>
      </div>

      <div class="kpi-grid">
        <div class="kpi-card fire">
          <div class="kpi-label">Total de chamados</div>
          <div class="kpi-value"><?= $total ?></div>
          <div class="kpi-meta"><i class="ph ph-ticket"></i> Todos os registros</div>
          <i class="ph ph-ticket kpi-icon"></i>
        </div>
        <div class="kpi-card blue">
          <div class="kpi-label">Em aberto</div>
          <div class="kpi-value"><?= $abertos ?></div>
          <div class="kpi-meta"><i class="ph ph-clock"></i> Aguardando atendimento</div>
          <i class="ph ph-clock kpi-icon"></i>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Em andamento</div>
          <div class="kpi-value"><?= $andamento ?></div>
          <div class="kpi-meta"><i class="ph ph-gear"></i> Sendo tratados</div>
          <i class="ph ph-gear kpi-icon"></i>
        </div>
        <div class="kpi-card green">
          <div class="kpi-label">Resolvidos (30d)</div>
          <div class="kpi-value"><?= $resolvidos ?></div>
          <div class="kpi-meta"><i class="ph ph-check-circle"></i> Nos últimos 30 dias</div>
          <i class="ph ph-check-circle kpi-icon"></i>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Chamados recentes</h2>
          <a href="../chamados/listachamados.php" class="btn btn-ghost btn-sm">
            Ver todos <i class="ph ph-arrow-right"></i>
          </a>
        </div>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Título</th>
                <th>Categoria</th>
                <th>Prioridade</th>
                <th>Status</th>
                <th>Solicitante</th>
                <th>Aberto em</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recentes)): ?>
              <tr><td colspan="7">
                <div class="empty-state">
                  <i class="ph ph-ticket"></i>
                  <p>Nenhum chamado encontrado.</p>
                </div>
              </td></tr>
              <?php else: foreach ($recentes as $c): ?>
              <tr>
                <td class="id-col">#<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></td>
                <td>
                  <a href="../chamados/editarchamado.php?id=<?= $c['id'] ?>" class="chamado-link">
                    <?= htmlspecialchars($c['titulo']) ?>
                  </a>
                </td>
                <td><?= htmlspecialchars($c['categoria'] ?? '—') ?></td>
                <td><span class="badge badge-<?= $c['prioridade'] ?>"><?= $labelPrio[$c['prioridade']] ?></span></td>
                <td><span class="badge badge-<?= $c['status'] ?>"><?= $labelStatus[$c['status']] ?></span></td>
                <td><?= htmlspecialchars($c['solicitante']) ?></td>
                <td style="color:var(--text-2);font-size:12.5px;">
                  <?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/global.js"></script>
<script src="dashboard.js"></script>
</body>
</html>

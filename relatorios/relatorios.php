<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once '../conexao.php';

$pdo = db();

$de  = $_GET['de']  ?? date('Y-m-01');
$ate = $_GET['ate'] ?? date('Y-m-d');

$porStatus = $pdo->prepare("
    SELECT status, COUNT(*) AS total FROM chamados
    WHERE DATE(criado_em) BETWEEN ? AND ?
    GROUP BY status
");
$porStatus->execute([$de, $ate]);
$porStatus = $porStatus->fetchAll(PDO::FETCH_KEY_PAIR);

$porPrioridade = $pdo->prepare("
    SELECT prioridade, COUNT(*) AS total FROM chamados
    WHERE DATE(criado_em) BETWEEN ? AND ?
    GROUP BY prioridade
");
$porPrioridade->execute([$de, $ate]);
$porPrioridade = $porPrioridade->fetchAll(PDO::FETCH_KEY_PAIR);

$porCategoria = $pdo->prepare("
    SELECT COALESCE(cat.nome, 'Sem categoria') AS nome, COUNT(*) AS total
    FROM chamados c
    LEFT JOIN categorias cat ON cat.id = c.id_categoria
    WHERE DATE(c.criado_em) BETWEEN ? AND ?
    GROUP BY cat.nome
    ORDER BY total DESC
    LIMIT 8
");
$porCategoria->execute([$de, $ate]);
$porCategoria = $porCategoria->fetchAll();

$porMes = $pdo->prepare("
    SELECT DATE_FORMAT(criado_em, '%m/%Y') AS mes, COUNT(*) AS total
    FROM chamados
    WHERE DATE(criado_em) >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(criado_em, '%Y-%m')
    ORDER BY criado_em
");
$porMes->execute();
$porMes = $porMes->fetchAll();

$totalPeriodo = array_sum($porStatus);
$maxCat = $porCategoria ? max(array_column($porCategoria, 'total')) : 1;
$maxMes = $porMes ? max(array_column($porMes, 'total')) : 1;

$labelStatus = ['aberto'=>'Aberto','em_andamento'=>'Em andamento','aguardando'=>'Aguardando','resolvido'=>'Resolvido','fechado'=>'Fechado'];
$labelPrio   = ['baixa'=>'Baixa','media'=>'Média','alta'=>'Alta','critica'=>'Crítica'];
$coresPrio   = ['baixa'=>'var(--green)','media'=>'var(--blue)','alta'=>'var(--amber)','critica'=>'var(--red)'];
$coresStatus = ['aberto'=>'var(--blue)','em_andamento'=>'var(--amber)','aguardando'=>'var(--purple)','resolvido'=>'var(--green)','fechado'=>'var(--text-3)'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Relatórios</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="relatorios.css">
  <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
</head>
<body>
<div class="layout-shell">
  <?php require_once '../_includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="top-bar">
      <button class="icon-btn" id="menu-toggle"><i class="ph ph-list"></i></button>
      <span class="page-title">Relatórios</span>
      <div class="top-bar-actions">
        <button class="icon-btn" onclick="window.print()" title="Imprimir">
          <i class="ph ph-printer"></i>
        </button>
      </div>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Relatórios</h1>
          <p class="page-subheading">Visão geral dos chamados por período.</p>
        </div>
      </div>

      <form method="GET" class="filter-bar" style="margin-bottom:24px;">
        <label style="font-size:12.5px;color:var(--text-2);font-weight:500;">De</label>
        <input type="date" name="de" value="<?= htmlspecialchars($de) ?>"
               style="background:var(--bg-3);border:1px solid var(--border);border-radius:6px;color:var(--text);padding:7px 12px;font-size:13px;outline:none;">
        <label style="font-size:12.5px;color:var(--text-2);font-weight:500;">Até</label>
        <input type="date" name="ate" value="<?= htmlspecialchars($ate) ?>"
               style="background:var(--bg-3);border:1px solid var(--border);border-radius:6px;color:var(--text);padding:7px 12px;font-size:13px;outline:none;">
        <button type="submit" class="btn btn-secondary btn-sm">
          <i class="ph ph-magnifying-glass"></i> Consultar
        </button>
      </form>

      <div class="kpi-grid" style="margin-bottom:24px;">
        <div class="kpi-card fire">
          <div class="kpi-label">Total no período</div>
          <div class="kpi-value"><?= $totalPeriodo ?></div>
          <div class="kpi-meta"><i class="ph ph-calendar"></i> <?= date('d/m/Y', strtotime($de)) ?> – <?= date('d/m/Y', strtotime($ate)) ?></div>
          <i class="ph ph-ticket kpi-icon"></i>
        </div>
        <div class="kpi-card blue">
          <div class="kpi-label">Em aberto</div>
          <div class="kpi-value"><?= $porStatus['aberto'] ?? 0 ?></div>
          <div class="kpi-meta"><i class="ph ph-clock"></i> Aguardam atendimento</div>
          <i class="ph ph-clock kpi-icon"></i>
        </div>
        <div class="kpi-card green">
          <div class="kpi-label">Resolvidos</div>
          <div class="kpi-value"><?= $porStatus['resolvido'] ?? 0 ?></div>
          <div class="kpi-meta"><i class="ph ph-check-circle"></i> No período</div>
          <i class="ph ph-check-circle kpi-icon"></i>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Críticos</div>
          <div class="kpi-value"><?= $porPrioridade['critica'] ?? 0 ?></div>
          <div class="kpi-meta"><i class="ph ph-warning"></i> Alta prioridade</div>
          <i class="ph ph-warning kpi-icon"></i>
        </div>
      </div>

      <div class="relat-grid">
        <div class="card">
          <div class="card-header"><h2 class="card-title">Por status</h2></div>
          <div class="card-body">
            <?php foreach ($labelStatus as $v => $l): ?>
            <?php $n = $porStatus[$v] ?? 0; $pct = $totalPeriodo ? round($n / $totalPeriodo * 100) : 0; ?>
            <div class="stat-row">
              <div class="stat-label"><?= $l ?></div>
              <div class="stat-bar">
                <div class="stat-bar-fill" style="width:<?= $pct ?>%;background:<?= $coresStatus[$v] ?>;"></div>
              </div>
              <div class="stat-count"><?= $n ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Por prioridade</h2></div>
          <div class="card-body">
            <?php $totalPrio = array_sum($porPrioridade); ?>
            <?php foreach ($labelPrio as $v => $l): ?>
            <?php $n = $porPrioridade[$v] ?? 0; $pct = $totalPrio ? round($n / $totalPrio * 100) : 0; ?>
            <div class="stat-row">
              <div class="stat-label"><?= $l ?></div>
              <div class="stat-bar">
                <div class="stat-bar-fill" style="width:<?= $pct ?>%;background:<?= $coresPrio[$v] ?>;"></div>
              </div>
              <div class="stat-count"><?= $n ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Por categoria</h2></div>
          <div class="card-body">
            <?php foreach ($porCategoria as $row): ?>
            <?php $pct = round($row['total'] / $maxCat * 100); ?>
            <div class="stat-row">
              <div class="stat-label"><?= htmlspecialchars($row['nome']) ?></div>
              <div class="stat-bar">
                <div class="stat-bar-fill" style="width:<?= $pct ?>%;background:var(--fire);"></div>
              </div>
              <div class="stat-count"><?= $row['total'] ?></div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($porCategoria)): ?>
            <p style="color:var(--text-3);font-size:13px;text-align:center;padding:20px 0;">Sem dados no período.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Últimos 6 meses</h2></div>
          <div class="card-body">
            <div class="bar-chart">
              <?php foreach ($porMes as $row): ?>
              <?php $h = $maxMes ? round($row['total'] / $maxMes * 100) : 0; ?>
              <div class="bar-col">
                <div class="bar-wrap">
                  <div class="bar-fill" style="height:<?= $h ?>%;" data-val="<?= $row['total'] ?>"></div>
                </div>
                <span class="bar-label"><?= $row['mes'] ?></span>
              </div>
              <?php endforeach; ?>
              <?php if (empty($porMes)): ?>
              <p style="color:var(--text-3);font-size:13px;text-align:center;width:100%;padding:20px 0;">Sem dados.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/global.js"></script>
<script src="relatorios.js"></script>
</body>
</html>

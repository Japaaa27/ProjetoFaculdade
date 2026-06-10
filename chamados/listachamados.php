<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once '../conexao.php';

$pdo    = db();
$status = $_GET['status']    ?? '';
$prio   = $_GET['prioridade'] ?? '';
$cat    = $_GET['categoria']  ?? '';
$busca  = trim($_GET['busca'] ?? '');

$where  = [];
$params = [];

if ($_SESSION['usuario_acesso'] === 'usuario') {
    $where[]  = 'c.id_solicitante = ?';
    $params[] = $_SESSION['usuario_id'];
}

if ($status) { $where[] = 'c.status = ?'; $params[] = $status; }
if ($prio)   { $where[] = 'c.prioridade = ?'; $params[] = $prio; }
if ($cat)    { $where[] = 'c.id_categoria = ?'; $params[] = $cat; }
if ($busca)  { $where[] = '(c.titulo LIKE ? OR c.descricao LIKE ?)'; $params[] = "%$busca%"; $params[] = "%$busca%"; }

$sql = "
    SELECT c.id, c.titulo, c.prioridade, c.status, c.criado_em,
           u.nome AS solicitante, r.nome AS responsavel, cat.nome AS categoria
    FROM chamados c
    JOIN usuarios u ON u.id = c.id_solicitante
    LEFT JOIN usuarios r   ON r.id = c.id_responsavel
    LEFT JOIN categorias cat ON cat.id = c.id_categoria
";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY c.criado_em DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$chamados = $stmt->fetchAll();

$categorias = $pdo->query('SELECT * FROM categorias ORDER BY nome')->fetchAll();

$labelStatus = ['aberto'=>'Aberto','em_andamento'=>'Em andamento','aguardando'=>'Aguardando','resolvido'=>'Resolvido','fechado'=>'Fechado'];
$labelPrio   = ['baixa'=>'Baixa','media'=>'Média','alta'=>'Alta','critica'=>'Crítica'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Chamados</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="chamados.css">
  <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
</head>
<body>
<div class="layout-shell">
  <?php require_once '../_includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="top-bar">
      <button class="icon-btn" id="menu-toggle"><i class="ph ph-list"></i></button>
      <span class="page-title">Chamados</span>
      <div class="top-bar-actions">
        <button class="icon-btn"><i class="ph ph-bell"></i></button>
      </div>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Chamados</h1>
          <p class="page-subheading"><?= count($chamados) ?> chamado(s) encontrado(s)</p>
        </div>
        <a href="novochamado.php" class="btn btn-primary">
          <i class="ph ph-plus"></i> Novo chamado
        </a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Buscar...">

        <select name="status">
          <option value="">Todos os status</option>
          <?php foreach ($labelStatus as $v => $l): ?>
          <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>

        <select name="prioridade">
          <option value="">Todas as prioridades</option>
          <?php foreach ($labelPrio as $v => $l): ?>
          <option value="<?= $v ?>" <?= $prio === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>

        <select name="categoria">
          <option value="">Todas as categorias</option>
          <?php foreach ($categorias as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (int)$cat === $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nome']) ?></option>
          <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-secondary btn-sm">
          <i class="ph ph-funnel"></i> Filtrar
        </button>
        <?php if ($status || $prio || $cat || $busca): ?>
        <a href="listachamados.php" class="btn btn-ghost btn-sm"><i class="ph ph-x"></i> Limpar</a>
        <?php endif; ?>
      </form>

      <div class="card">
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
                <th>Responsável</th>
                <th>Aberto em</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($chamados)): ?>
              <tr><td colspan="9">
                <div class="empty-state">
                  <i class="ph ph-ticket"></i>
                  <p>Nenhum chamado encontrado.</p>
                </div>
              </td></tr>
              <?php else: foreach ($chamados as $c): ?>
              <tr class="row-<?= $c['status'] ?>">
                <td class="id-col">#<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></td>
                <td class="titulo-col">
                  <a href="editarchamado.php?id=<?= $c['id'] ?>" class="chamado-link">
                    <?= htmlspecialchars($c['titulo']) ?>
                  </a>
                </td>
                <td style="color:var(--text-2);font-size:13px;"><?= htmlspecialchars($c['categoria'] ?? '—') ?></td>
                <td><span class="badge badge-<?= $c['prioridade'] ?>"><?= $labelPrio[$c['prioridade']] ?></span></td>
                <td><span class="badge badge-<?= $c['status'] ?>"><?= $labelStatus[$c['status']] ?></span></td>
                <td style="font-size:13px;"><?= htmlspecialchars($c['solicitante']) ?></td>
                <td style="font-size:13px;color:var(--text-2);"><?= htmlspecialchars($c['responsavel'] ?? '—') ?></td>
                <td style="color:var(--text-2);font-size:12.5px;"><?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?></td>
                <td>
                  <div class="actions-cell">
                    <a href="editarchamado.php?id=<?= $c['id'] ?>" class="btn btn-ghost btn-sm" title="Editar">
                      <i class="ph ph-pencil"></i>
                    </a>
                    <?php if ($_SESSION['usuario_acesso'] !== 'usuario'): ?>
                    <button class="btn btn-danger btn-sm"
                            onclick="confirmarExclusao(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['titulo'])) ?>')"
                            title="Excluir">
                      <i class="ph ph-trash"></i>
                    </button>
                    <?php endif; ?>
                  </div>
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

<div class="modal-overlay" id="modal-excluir">
  <div class="modal">
    <div class="modal-header">
      <div class="modal-icon danger"><i class="ph ph-trash"></i></div>
      <div><div class="modal-title">Excluir chamado</div></div>
    </div>
    <div class="modal-body">
      Tem certeza que deseja excluir o chamado <strong id="titulo-chamado"></strong>?
      O histórico também será apagado.
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-excluir')">Cancelar</button>
      <button class="btn btn-danger" id="btn-confirmar-excluir">Excluir</button>
    </div>
  </div>
</div>

<script src="../assets/js/global.js"></script>
<script src="chamados.js"></script>
</body>
</html>

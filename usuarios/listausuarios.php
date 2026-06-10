<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_acesso'] !== 'admin') {
    header('Location: ../dashboard/dashboard.php');
    exit;
}
require_once '../conexao.php';

$busca  = trim($_GET['busca'] ?? '');
$acesso = $_GET['acesso'] ?? '';

$where  = [];
$params = [];

if ($busca) {
    $where[]  = '(u.nome LIKE ? OR u.email LIKE ? OR u.cargo LIKE ?)';
    $params[] = "%$busca%";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

if ($acesso) {
    $where[]  = 'u.acesso = ?';
    $params[] = $acesso;
}

$sql  = 'SELECT u.*, (SELECT COUNT(*) FROM chamados c WHERE c.id_solicitante = u.id) AS total_chamados FROM usuarios u';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY u.criado_em DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$labelAcesso = ['admin' => 'Admin', 'tecnico' => 'Técnico', 'usuario' => 'Usuário'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Usuários</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="usuarios.css">
  <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
</head>
<body>
<div class="layout-shell">
  <?php require_once '../_includes/sidebar.php'; ?>

  <main class="main-content">
    <header class="top-bar">
      <button class="icon-btn" id="menu-toggle"><i class="ph ph-list"></i></button>
      <span class="page-title">Usuários</span>
      <div class="top-bar-actions">
        <button class="icon-btn"><i class="ph ph-bell"></i></button>
      </div>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Usuários</h1>
          <p class="page-subheading"><?= count($usuarios) ?> usuário(s) cadastrado(s)</p>
        </div>
        <a href="cadastrousuario.php" class="btn btn-primary">
          <i class="ph ph-user-plus"></i> Novo usuário
        </a>
      </div>

      <form method="GET" class="filter-bar">
        <input type="text" name="busca" value="<?= htmlspecialchars($busca) ?>"
               placeholder="Buscar por nome, e-mail ou cargo...">
        <select name="acesso">
          <option value="">Todos os níveis</option>
          <option value="admin"   <?= $acesso === 'admin'   ? 'selected' : '' ?>>Admin</option>
          <option value="tecnico" <?= $acesso === 'tecnico' ? 'selected' : '' ?>>Técnico</option>
          <option value="usuario" <?= $acesso === 'usuario' ? 'selected' : '' ?>>Usuário</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">
          <i class="ph ph-funnel"></i> Filtrar
        </button>
        <?php if ($busca || $acesso): ?>
        <a href="listausuarios.php" class="btn btn-ghost btn-sm">
          <i class="ph ph-x"></i> Limpar
        </a>
        <?php endif; ?>
      </form>

      <div class="card">
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Usuário</th>
                <th>Cargo</th>
                <th>Nível</th>
                <th>Chamados</th>
                <th>Status</th>
                <th>Cadastrado em</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($usuarios)): ?>
              <tr><td colspan="8">
                <div class="empty-state">
                  <i class="ph ph-users"></i>
                  <p>Nenhum usuário encontrado.</p>
                </div>
              </td></tr>
              <?php else: foreach ($usuarios as $u): ?>
              <tr>
                <td class="id-col">#<?= str_pad($u['id'], 3, '0', STR_PAD_LEFT) ?></td>
                <td>
                  <div class="user-row">
                    <div class="avatar"><?= strtoupper(substr($u['nome'], 0, 1)) ?></div>
                    <div>
                      <div class="user-row-name"><?= htmlspecialchars($u['nome']) ?></div>
                      <div class="user-row-email"><?= htmlspecialchars($u['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><?= htmlspecialchars($u['cargo'] ?: '—') ?></td>
                <td><span class="badge badge-<?= $u['acesso'] ?>"><?= $labelAcesso[$u['acesso']] ?></span></td>
                <td class="id-col"><?= $u['total_chamados'] ?></td>
                <td>
                  <span class="badge <?= $u['ativo'] ? 'badge-ativo' : 'badge-inativo' ?>">
                    <?= $u['ativo'] ? 'Ativo' : 'Inativo' ?>
                  </span>
                </td>
                <td style="color:var(--text-2);font-size:12.5px;">
                  <?= date('d/m/Y', strtotime($u['criado_em'])) ?>
                </td>
                <td>
                  <div class="actions-cell">
                    <a href="editarusuario.php?id=<?= $u['id'] ?>" class="btn btn-ghost btn-sm" title="Editar">
                      <i class="ph ph-pencil"></i>
                    </a>
                    <?php if ($u['id'] != $_SESSION['usuario_id']): ?>
                    <button class="btn btn-danger btn-sm" onclick="confirmarExclusao(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nome'])) ?>')" title="Excluir">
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
      <div>
        <div class="modal-title">Excluir usuário</div>
      </div>
    </div>
    <div class="modal-body">
      Tem certeza que deseja excluir o usuário <strong id="nome-usuario"></strong>?
      Esta ação não pode ser desfeita.
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="closeModal('modal-excluir')">Cancelar</button>
      <button class="btn btn-danger" id="btn-confirmar-excluir">Excluir</button>
    </div>
  </div>
</div>

<script src="../assets/js/global.js"></script>
<script src="usuarios.js"></script>
</body>
</html>

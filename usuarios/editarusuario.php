<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_acesso'] !== 'admin') {
    header('Location: ../dashboard/dashboard.php');
    exit;
}
require_once '../conexao.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: listausuarios.php');
    exit;
}

$stmt = db()->prepare('SELECT * FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();

if (!$u) {
    header('Location: listausuarios.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Editar Usuário</title>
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
      <span class="page-title">Editar Usuário</span>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Editar Usuário</h1>
          <p class="page-subheading">Atualize os dados de <?= htmlspecialchars($u['nome']) ?>.</p>
        </div>
        <a href="listausuarios.php" class="btn btn-secondary">
          <i class="ph ph-arrow-left"></i> Voltar
        </a>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Dados do usuário</h2>
        </div>
        <div class="card-body">
          <div id="alert-box"></div>
          <form id="form-usuario" data-id="<?= $u['id'] ?>" data-acao="editar" novalidate>
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label" for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" class="form-control"
                       value="<?= htmlspecialchars($u['nome']) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($u['email']) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="cargo">Cargo</label>
                <input type="text" id="cargo" name="cargo" class="form-control"
                       value="<?= htmlspecialchars($u['cargo']) ?>">
              </div>
              <div class="form-group">
                <label class="form-label" for="acesso">Nível de acesso</label>
                <select id="acesso" name="acesso" class="form-control">
                  <option value="usuario"  <?= $u['acesso'] === 'usuario'  ? 'selected' : '' ?>>Usuário</option>
                  <option value="tecnico"  <?= $u['acesso'] === 'tecnico'  ? 'selected' : '' ?>>Técnico</option>
                  <option value="admin"    <?= $u['acesso'] === 'admin'    ? 'selected' : '' ?>>Administrador</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="ativo">Status</label>
                <select id="ativo" name="ativo" class="form-control">
                  <option value="1" <?= $u['ativo'] ? 'selected' : '' ?>>Ativo</option>
                  <option value="0" <?= !$u['ativo'] ? 'selected' : '' ?>>Inativo</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="senha">Nova senha</label>
                <input type="password" id="senha" name="senha" class="form-control"
                       placeholder="Deixe em branco para manter a atual">
                <span class="form-hint">Preencha apenas se quiser alterar a senha.</span>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                <i class="ph ph-floppy-disk"></i> Salvar alterações
              </button>
              <a href="listausuarios.php" class="btn btn-secondary">Cancelar</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/global.js"></script>
<script src="usuarios.js"></script>
</body>
</html>

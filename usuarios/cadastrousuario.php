<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_acesso'] !== 'admin') {
    header('Location: ../dashboard/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Novo Usuário</title>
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
      <span class="page-title">Novo Usuário</span>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Novo Usuário</h1>
          <p class="page-subheading">Preencha os dados do novo usuário do sistema.</p>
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
          <form id="form-usuario" novalidate>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label" for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" class="form-control" placeholder="Ex: João da Silva" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="joao@empresa.com" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="cargo">Cargo</label>
                <input type="text" id="cargo" name="cargo" class="form-control" placeholder="Ex: Analista de TI">
              </div>
              <div class="form-group">
                <label class="form-label" for="acesso">Nível de acesso</label>
                <select id="acesso" name="acesso" class="form-control">
                  <option value="usuario">Usuário</option>
                  <option value="tecnico">Técnico</option>
                  <option value="admin">Administrador</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="senha">Senha</label>
                <input type="password" id="senha" name="senha" class="form-control"
                       placeholder="Mínimo 6 caracteres" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="confirmar_senha">Confirmar senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control"
                       placeholder="Repita a senha" required>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                <i class="ph ph-user-plus"></i> Cadastrar usuário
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

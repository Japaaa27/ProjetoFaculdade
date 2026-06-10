<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once '../conexao.php';

$categorias = db()->query('SELECT * FROM categorias ORDER BY nome')->fetchAll();
$tecnicos   = db()->query("SELECT id, nome FROM usuarios WHERE acesso IN ('admin','tecnico') AND ativo = 1 ORDER BY nome")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Novo Chamado</title>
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
      <span class="page-title">Novo Chamado</span>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading">Novo Chamado</h1>
          <p class="page-subheading">Descreva o problema ou solicitação com o máximo de detalhes.</p>
        </div>
        <a href="listachamados.php" class="btn btn-secondary">
          <i class="ph ph-arrow-left"></i> Voltar
        </a>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Dados do chamado</h2>
        </div>
        <div class="card-body">
          <div id="alert-box"></div>
          <form id="form-chamado" data-acao="criar" novalidate>
            <div class="form-grid">
              <div class="form-group full">
                <label class="form-label" for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" class="form-control"
                       placeholder="Descreva o problema em uma linha" required>
              </div>
              <div class="form-group full">
                <label class="form-label" for="descricao">Descrição detalhada</label>
                <textarea id="descricao" name="descricao" class="form-control" rows="5"
                          placeholder="Informe o máximo de detalhes: quando começou, mensagens de erro, equipamento afetado..."></textarea>
              </div>
              <div class="form-group">
                <label class="form-label" for="id_categoria">Categoria</label>
                <select id="id_categoria" name="id_categoria" class="form-control">
                  <option value="">Selecione...</option>
                  <?php foreach ($categorias as $c): ?>
                  <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="prioridade">Prioridade</label>
                <select id="prioridade" name="prioridade" class="form-control">
                  <option value="baixa">Baixa</option>
                  <option value="media" selected>Média</option>
                  <option value="alta">Alta</option>
                  <option value="critica">Crítica</option>
                </select>
              </div>
              <?php if ($_SESSION['usuario_acesso'] !== 'usuario'): ?>
              <div class="form-group">
                <label class="form-label" for="id_responsavel">Responsável</label>
                <select id="id_responsavel" name="id_responsavel" class="form-control">
                  <option value="">Sem responsável</option>
                  <?php foreach ($tecnicos as $t): ?>
                  <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nome']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="status">Status inicial</label>
                <select id="status" name="status" class="form-control">
                  <option value="aberto">Aberto</option>
                  <option value="em_andamento">Em andamento</option>
                </select>
              </div>
              <?php endif; ?>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                <i class="ph ph-paper-plane-tilt"></i> Abrir chamado
              </button>
              <a href="listachamados.php" class="btn btn-secondary">Cancelar</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/global.js"></script>
<script src="chamados.js"></script>
</body>
</html>

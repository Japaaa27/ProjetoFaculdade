<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.php');
    exit;
}
require_once '../conexao.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: listachamados.php'); exit; }

$stmt = db()->prepare("
    SELECT c.*, u.nome AS solicitante_nome, r.nome AS responsavel_nome, cat.nome AS categoria_nome
    FROM chamados c
    JOIN usuarios u ON u.id = c.id_solicitante
    LEFT JOIN usuarios r ON r.id = c.id_responsavel
    LEFT JOIN categorias cat ON cat.id = c.id_categoria
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c = $stmt->fetch();

if (!$c) { header('Location: listachamados.php'); exit; }

if ($_SESSION['usuario_acesso'] === 'usuario' && $c['id_solicitante'] != $_SESSION['usuario_id']) {
    header('Location: listachamados.php'); exit;
}

$categorias = db()->query('SELECT * FROM categorias ORDER BY nome')->fetchAll();
$tecnicos   = db()->query("SELECT id, nome FROM usuarios WHERE acesso IN ('admin','tecnico') AND ativo = 1 ORDER BY nome")->fetchAll();

$historico  = db()->prepare("
    SELECT h.*, u.nome AS autor FROM historico h
    JOIN usuarios u ON u.id = h.id_usuario
    WHERE h.id_chamado = ? ORDER BY h.criado_em DESC
");
$historico->execute([$id]);
$historico = $historico->fetchAll();

$labelStatus = ['aberto'=>'Aberto','em_andamento'=>'Em andamento','aguardando'=>'Aguardando','resolvido'=>'Resolvido','fechado'=>'Fechado'];
$labelPrio   = ['baixa'=>'Baixa','media'=>'Média','alta'=>'Alta','critica'=>'Crítica'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Chamado #<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></title>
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
      <span class="page-title">Chamado #<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></span>
    </header>

    <div class="page-body">
      <div class="page-header">
        <div>
          <h1 class="page-heading"><?= htmlspecialchars($c['titulo']) ?></h1>
          <div style="display:flex;gap:8px;margin-top:6px;align-items:center;">
            <span class="badge badge-<?= $c['status'] ?>"><?= $labelStatus[$c['status']] ?></span>
            <span class="badge badge-<?= $c['prioridade'] ?>"><?= $labelPrio[$c['prioridade']] ?></span>
          </div>
        </div>
        <a href="listachamados.php" class="btn btn-secondary">
          <i class="ph ph-arrow-left"></i> Voltar
        </a>
      </div>

      <div class="chamado-layout">
        <div class="chamado-main">
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header"><h2 class="card-title">Editar chamado</h2></div>
            <div class="card-body">
              <div id="alert-box"></div>
              <form id="form-chamado" data-acao="editar" novalidate>
                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                <div class="form-grid">
                  <div class="form-group full">
                    <label class="form-label">Título</label>
                    <input type="text" name="titulo" class="form-control"
                           value="<?= htmlspecialchars($c['titulo']) ?>"
                           <?= $_SESSION['usuario_acesso'] === 'usuario' ? 'readonly' : '' ?> required>
                  </div>
                  <div class="form-group full">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" class="form-control" rows="4"
                              <?= $_SESSION['usuario_acesso'] === 'usuario' ? 'readonly' : '' ?>><?= htmlspecialchars($c['descricao']) ?></textarea>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Categoria</label>
                    <select name="id_categoria" class="form-control" <?= $_SESSION['usuario_acesso'] === 'usuario' ? 'disabled' : '' ?>>
                      <option value="">Selecione...</option>
                      <?php foreach ($categorias as $cat): ?>
                      <option value="<?= $cat['id'] ?>" <?= $c['id_categoria'] == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nome']) ?>
                      </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Prioridade</label>
                    <select name="prioridade" class="form-control" <?= $_SESSION['usuario_acesso'] === 'usuario' ? 'disabled' : '' ?>>
                      <?php foreach ($labelPrio as $v => $l): ?>
                      <option value="<?= $v ?>" <?= $c['prioridade'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <?php if ($_SESSION['usuario_acesso'] !== 'usuario'): ?>
                  <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                      <?php foreach ($labelStatus as $v => $l): ?>
                      <option value="<?= $v ?>" <?= $c['status'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Responsável</label>
                    <select name="id_responsavel" class="form-control">
                      <option value="">Sem responsável</option>
                      <?php foreach ($tecnicos as $t): ?>
                      <option value="<?= $t['id'] ?>" <?= $c['id_responsavel'] == $t['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['nome']) ?>
                      </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group full">
                    <label class="form-label">Observação (adicionada ao histórico)</label>
                    <textarea name="observacao" class="form-control" rows="3"
                              placeholder="Descreva a ação realizada..."></textarea>
                  </div>
                  <?php endif; ?>
                </div>
                <div class="form-actions">
                  <button type="submit" class="btn btn-primary">
                    <i class="ph ph-floppy-disk"></i> Salvar alterações
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="chamado-side">
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header"><h2 class="card-title">Informações</h2></div>
            <div class="card-body" style="padding:16px 20px;">
              <div class="info-row">
                <span class="info-label">Solicitante</span>
                <span class="info-val"><?= htmlspecialchars($c['solicitante_nome']) ?></span>
              </div>
              <div class="info-row">
                <span class="info-label">Responsável</span>
                <span class="info-val"><?= htmlspecialchars($c['responsavel_nome'] ?? '—') ?></span>
              </div>
              <div class="info-row">
                <span class="info-label">Categoria</span>
                <span class="info-val"><?= htmlspecialchars($c['categoria_nome'] ?? '—') ?></span>
              </div>
              <div class="info-row">
                <span class="info-label">Aberto em</span>
                <span class="info-val"><?= date('d/m/Y H:i', strtotime($c['criado_em'])) ?></span>
              </div>
              <div class="info-row">
                <span class="info-label">Última atualização</span>
                <span class="info-val"><?= date('d/m/Y H:i', strtotime($c['atualizado_em'])) ?></span>
              </div>
              <?php if ($c['fechado_em']): ?>
              <div class="info-row">
                <span class="info-label">Fechado em</span>
                <span class="info-val"><?= date('d/m/Y H:i', strtotime($c['fechado_em'])) ?></span>
              </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h2 class="card-title">Histórico</h2></div>
            <div class="card-body" style="padding:0;">
              <?php if (empty($historico)): ?>
              <div style="padding:20px;text-align:center;color:var(--text-3);font-size:13px;">Sem registros.</div>
              <?php else: foreach ($historico as $h): ?>
              <div class="hist-item">
                <div class="hist-header">
                  <strong><?= htmlspecialchars($h['autor']) ?></strong>
                  <span><?= htmlspecialchars($h['acao'] ?? '') ?></span>
                </div>
                <?php if ($h['observacao']): ?>
                <p class="hist-obs"><?= nl2br(htmlspecialchars($h['observacao'])) ?></p>
                <?php endif; ?>
                <div class="hist-time"><?= date('d/m/Y H:i', strtotime($h['criado_em'])) ?></div>
              </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="../assets/js/global.js"></script>
<script src="chamados.js"></script>
</body>
</html>

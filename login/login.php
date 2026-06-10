<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nexus — Acesso</title>
  <link rel="stylesheet" href="../assets/css/global.css">
  <link rel="stylesheet" href="login.css">
  <script src="https://unpkg.com/@phosphor-icons/web@2.1.1/src/index.js" defer></script>
</head>
<body class="login-page">

  <div class="login-shell">
    <div class="login-brand">
      <div class="brand-content">
        <div class="brand-logo">
          <svg viewBox="0 0 24 24" fill="white">
            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
          </svg>
        </div>
        <h1 class="brand-title">NEXUS</h1>
        <p class="brand-sub">Sistema de Gestão<br>de Chamados</p>

        <div class="brand-stats">
          <div class="brand-stat"><span>99.9%</span><em>Disponibilidade</em></div>
          <div class="brand-stat"><span>< 4h</span><em>Tempo médio</em></div>
          <div class="brand-stat"><span>24/7</span><em>Suporte</em></div>
        </div>
      </div>
      <div class="brand-grid"></div>
    </div>

    <div class="login-form-side">
      <div class="login-form-wrap">
        <div class="login-form-header">
          <p class="login-welcome">Bem-vindo de volta</p>
          <h2 class="login-title">Acessar o sistema</h2>
          <p class="login-desc">Informe suas credenciais para continuar.</p>
        </div>

        <div id="alert-box"></div>

        <form id="login-form" novalidate>
          <div class="form-group" style="margin-bottom:18px;">
            <label class="form-label" for="email">E-mail</label>
            <div class="input-wrap">
              <i class="ph ph-envelope input-icon"></i>
              <input type="email" id="email" name="email" class="form-control has-icon"
                     placeholder="seu@email.com" autocomplete="email" required>
            </div>
          </div>

          <div class="form-group" style="margin-bottom:24px;">
            <label class="form-label" for="senha">Senha</label>
            <div class="input-wrap">
              <i class="ph ph-lock input-icon"></i>
              <input type="password" id="senha" name="senha" class="form-control has-icon"
                     placeholder="••••••••" autocomplete="current-password" required>
              <button type="button" id="toggle-senha" class="input-toggle" tabindex="-1">
                <i class="ph ph-eye" id="eye-icon"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-login" id="btn-submit">
            <span id="btn-text">Entrar</span>
            <i class="ph ph-arrow-right" id="btn-icon"></i>
          </button>
        </form>

        <p class="login-hint">
          Credenciais de teste: <code>admin@empresa.com</code> / <code>password</code>
        </p>
      </div>
    </div>
  </div>

  <script src="login.js"></script>
</body>
</html>

<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../conexao.php';

function json(bool $ok, string $msg): void {
    echo json_encode(['ok' => $ok, 'msg' => $msg]);
    exit;
}

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_acesso'] !== 'admin') {
    json(false, 'Acesso não autorizado.');
}

$acao = $_POST['acao'] ?? '';

if ($acao === 'cadastrar') {
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $cargo = trim($_POST['cargo'] ?? '');
    $acesso = $_POST['acesso'] ?? 'usuario';

    if (!$nome || !$email || !$senha) json(false, 'Campos obrigatórios em falta.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json(false, 'E-mail inválido.');
    if (strlen($senha) < 6) json(false, 'Senha deve ter ao menos 6 caracteres.');
    if (!in_array($acesso, ['admin','tecnico','usuario'])) json(false, 'Nível de acesso inválido.');

    $check = db()->prepare('SELECT id FROM usuarios WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) json(false, 'Este e-mail já está cadastrado.');

    $hash = password_hash($senha, PASSWORD_BCRYPT);
    $stmt = db()->prepare('INSERT INTO usuarios (nome, email, senha, cargo, acesso) VALUES (?,?,?,?,?)');
    $stmt->execute([$nome, $email, $hash, $cargo, $acesso]);

    json(true, 'Usuário cadastrado com sucesso!');
}

if ($acao === 'editar') {
    $id    = (int)($_POST['id'] ?? 0);
    $nome  = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cargo = trim($_POST['cargo'] ?? '');
    $acesso = $_POST['acesso'] ?? 'usuario';
    $ativo  = (int)($_POST['ativo'] ?? 1);
    $senha  = $_POST['senha'] ?? '';

    if (!$id || !$nome || !$email) json(false, 'Campos obrigatórios em falta.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json(false, 'E-mail inválido.');
    if (!in_array($acesso, ['admin','tecnico','usuario'])) json(false, 'Nível de acesso inválido.');

    $check = db()->prepare('SELECT id FROM usuarios WHERE email = ? AND id != ?');
    $check->execute([$email, $id]);
    if ($check->fetch()) json(false, 'Este e-mail já está em uso por outro usuário.');

    if ($senha) {
        if (strlen($senha) < 6) json(false, 'A nova senha deve ter ao menos 6 caracteres.');
        $hash = password_hash($senha, PASSWORD_BCRYPT);
        $stmt = db()->prepare('UPDATE usuarios SET nome=?, email=?, cargo=?, acesso=?, ativo=?, senha=? WHERE id=?');
        $stmt->execute([$nome, $email, $cargo, $acesso, $ativo, $hash, $id]);
    } else {
        $stmt = db()->prepare('UPDATE usuarios SET nome=?, email=?, cargo=?, acesso=?, ativo=? WHERE id=?');
        $stmt->execute([$nome, $email, $cargo, $acesso, $ativo, $id]);
    }

    json(true, 'Usuário atualizado com sucesso!');
}

if ($acao === 'excluir') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) json(false, 'ID inválido.');
    if ($id === (int)$_SESSION['usuario_id']) json(false, 'Você não pode excluir seu próprio usuário.');

    $stmt = db()->prepare('DELETE FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);

    json(true, 'Usuário excluído.');
}

json(false, 'Ação inválida.');

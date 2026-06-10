<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../conexao.php';

function json(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json(false, 'Método inválido.');
}

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if (!$email || !$senha) {
    json(false, 'Preencha todos os campos.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json(false, 'E-mail inválido.');
}

try {
    $stmt = db()->prepare('SELECT id, nome, senha, acesso, ativo FROM usuarios WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    json(false, 'Erro interno. Tente novamente.');
}

if (!$usuario || !password_verify($senha, $usuario['senha'])) {
    json(false, 'E-mail ou senha incorretos.');
}

if (!$usuario['ativo']) {
    json(false, 'Usuário inativo. Contate o administrador.');
}

$_SESSION['usuario_id']     = $usuario['id'];
$_SESSION['usuario_nome']   = $usuario['nome'];
$_SESSION['usuario_acesso'] = $usuario['acesso'];

json(true, 'Login realizado.', ['redirect' => '../dashboard/dashboard.php']);

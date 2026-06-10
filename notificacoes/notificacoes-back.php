<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['ok' => false]);
    exit;
}

$uid  = (int)$_SESSION['usuario_id'];
$acao = $_POST['acao'] ?? $_GET['acao'] ?? 'buscar';

if ($acao === 'buscar') {
    $stmt = db()->prepare("
        SELECT id, titulo, mensagem, link, lida,
               DATE_FORMAT(criado_em, '%Y-%m-%d %H:%i:%s') AS criado_em
        FROM notificacoes
        WHERE id_usuario = ?
        ORDER BY criado_em DESC
        LIMIT 25
    ");
    $stmt->execute([$uid]);
    $notifs = $stmt->fetchAll();

    $nao_lidas = 0;
    foreach ($notifs as $n) {
        if (!$n['lida']) $nao_lidas++;
    }

    echo json_encode(['ok' => true, 'notifs' => $notifs, 'nao_lidas' => $nao_lidas]);
    exit;
}

if ($acao === 'marcar_lida') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id) {
        $stmt = db()->prepare('UPDATE notificacoes SET lida = 1 WHERE id = ? AND id_usuario = ?');
        $stmt->execute([$id, $uid]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

if ($acao === 'marcar_todas') {
    $stmt = db()->prepare('UPDATE notificacoes SET lida = 1 WHERE id_usuario = ?');
    $stmt->execute([$uid]);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false]);

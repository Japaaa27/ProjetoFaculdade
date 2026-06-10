<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../conexao.php';

function json(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra));
    exit;
}

if (!isset($_SESSION['usuario_id'])) {
    json(false, 'Acesso não autorizado.');
}

$acao       = $_POST['acao'] ?? '';
$uid        = (int)$_SESSION['usuario_id'];
$acesso     = $_SESSION['usuario_acesso'] ?? 'usuario';

if ($acao === 'criar') {
    $titulo        = trim($_POST['titulo'] ?? '');
    $descricao     = trim($_POST['descricao'] ?? '');
    $id_categoria  = (int)($_POST['id_categoria'] ?? 0) ?: null;
    $prioridade    = $_POST['prioridade'] ?? 'media';
    $id_resp       = (int)($_POST['id_responsavel'] ?? 0) ?: null;
    $status        = ($acesso !== 'usuario') ? ($_POST['status'] ?? 'aberto') : 'aberto';

    if (!$titulo) json(false, 'O título é obrigatório.');
    if (!in_array($prioridade, ['baixa','media','alta','critica'])) json(false, 'Prioridade inválida.');

    $stmt = db()->prepare("
        INSERT INTO chamados (titulo, descricao, id_categoria, prioridade, status, id_solicitante, id_responsavel)
        VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->execute([$titulo, $descricao, $id_categoria, $prioridade, $status, $uid, $id_resp]);
    $novoId = db()->lastInsertId();

    $hist = db()->prepare("INSERT INTO historico (id_chamado, id_usuario, acao) VALUES (?,?,'Chamado aberto')");
    $hist->execute([$novoId, $uid]);

    $labelPrio = ['baixa'=>'Baixa','media'=>'Média','alta'=>'Alta','critica'=>'Crítica'];
    $prioLabel = $labelPrio[$prioridade] ?? $prioridade;
    $idFormatado = '#' . str_pad($novoId, 4, '0', STR_PAD_LEFT);

    $destinatarios = db()->query(
        "SELECT id FROM usuarios WHERE acesso IN ('admin','tecnico') AND ativo = 1"
    )->fetchAll();

    $stmtNotif = db()->prepare(
        "INSERT INTO notificacoes (id_usuario, titulo, mensagem, link) VALUES (?,?,?,?)"
    );
    foreach ($destinatarios as $dest) {
        $stmtNotif->execute([
            $dest['id'],
            'Novo chamado aberto',
            $idFormatado . ' — ' . $titulo . ' [' . $prioLabel . ']',
            'chamados/editarchamado.php?id=' . $novoId,
        ]);
    }

    json(true, 'Chamado aberto com sucesso!', ['redirect' => 'editarchamado.php?id=' . $novoId]);
}

if ($acao === 'editar') {
    $id        = (int)($_POST['id'] ?? 0);
    $titulo    = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $obs       = trim($_POST['observacao'] ?? '');

    if (!$id || !$titulo) json(false, 'Dados inválidos.');

    $stmt = db()->prepare('SELECT id, id_solicitante FROM chamados WHERE id = ?');
    $stmt->execute([$id]);
    $chamado = $stmt->fetch();

    if (!$chamado) json(false, 'Chamado não encontrado.');
    if ($acesso === 'usuario' && $chamado['id_solicitante'] != $uid) json(false, 'Acesso negado.');

    if ($acesso !== 'usuario') {
        $id_categoria = (int)($_POST['id_categoria'] ?? 0) ?: null;
        $prioridade   = $_POST['prioridade'] ?? 'media';
        $status       = $_POST['status'] ?? 'aberto';
        $id_resp      = (int)($_POST['id_responsavel'] ?? 0) ?: null;
        $fechado_em   = in_array($status, ['resolvido','fechado']) ? date('Y-m-d H:i:s') : null;

        $stmt = db()->prepare("
            UPDATE chamados
            SET titulo=?, descricao=?, id_categoria=?, prioridade=?, status=?,
                id_responsavel=?, fechado_em=COALESCE(?, fechado_em)
            WHERE id=?
        ");
        $stmt->execute([$titulo, $descricao, $id_categoria, $prioridade, $status, $id_resp, $fechado_em, $id]);

        $hist = db()->prepare("INSERT INTO historico (id_chamado, id_usuario, acao, observacao) VALUES (?,?,?,?)");
        $acao_hist = 'Chamado atualizado';
        $hist->execute([$id, $uid, $acao_hist, $obs ?: null]);
    } else {
        $stmt = db()->prepare('UPDATE chamados SET titulo=?, descricao=? WHERE id=?');
        $stmt->execute([$titulo, $descricao, $id]);
    }

    json(true, 'Chamado atualizado com sucesso!');
}

if ($acao === 'excluir') {
    if ($acesso === 'usuario') json(false, 'Sem permissão para excluir chamados.');
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) json(false, 'ID inválido.');

    $stmt = db()->prepare('DELETE FROM chamados WHERE id = ?');
    $stmt->execute([$id]);

    json(true, 'Chamado excluído.');
}

json(false, 'Ação inválida.');

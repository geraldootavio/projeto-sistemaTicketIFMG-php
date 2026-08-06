<?php
/**
 * Exclusão de Ticket (CRUD - Delete)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: listar.php?erro=" . urlencode("Ticket inválido."));
    exit;
}

try {
    // 1. Verifica se o ticket foi entregue
    $stmt_check = $pdo->prepare("SELECT status FROM tickets WHERE id = :id LIMIT 1");
    $stmt_check->bindValue(":id", $id);
    $stmt_check->execute();
    $status = $stmt_check->fetchColumn();

    if ($status === 'Entregue') {
        header("Location: listar.php?erro=" . urlencode("Tickets com status ENTREGUE não podem ser excluídos por segurança auditável."));
        exit;
    }

    // 2. Remove o ticket
    $stmt_del = $pdo->prepare("DELETE FROM tickets WHERE id = :id");
    $stmt_del->bindValue(":id", $id);
    $stmt_del->execute();

    header("Location: listar.php?sucesso=1");
    exit;

} catch (PDOException $e) {
    header("Location: listar.php?erro=" . urlencode("Erro ao excluir ticket: " . $e->getMessage()));
    exit;
}

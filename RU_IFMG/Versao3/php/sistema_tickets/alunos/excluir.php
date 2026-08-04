<?php
/**
 * Exclusão ou Inativação de Aluno (CRUD - Delete)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: listar.php?erro=" . urlencode("ID do aluno inválido."));
    exit;
}

try {
    // 1. Verifica se o aluno já possui entregas de tickets registradas
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM entregas WHERE aluno_id = :id");
    $stmt_check->bindValue(":id", $id);
    $stmt_check->execute();
    $qtd_entregas = $stmt_check->fetchColumn();

    if ($qtd_entregas > 0) {
        // Se já recebeu tickets, altera o status para Inativo para preservar o histórico financeiro/auditável
        $stmt_inativa = $pdo->prepare("UPDATE alunos SET status = 'Inativo' WHERE id = :id");
        $stmt_inativa->bindValue(":id", $id);
        $stmt_inativa->execute();

        header("Location: listar.php?sucesso=1&msg=" . urlencode("Aluno inativado com sucesso (possuía histórico de entregas)."));
        exit;
    } else {
        // Se nunca recebeu tickets, remove o registro
        $stmt_del = $pdo->prepare("DELETE FROM alunos WHERE id = :id");
        $stmt_del->bindValue(":id", $id);
        $stmt_del->execute();

        header("Location: listar.php?sucesso=1");
        exit;
    }

} catch (PDOException $e) {
    header("Location: listar.php?erro=" . urlencode("Erro ao excluir aluno: " . $e->getMessage()));
    exit;
}

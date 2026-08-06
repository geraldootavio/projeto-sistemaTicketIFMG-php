<?php
/**
 * Edição de Ticket (CRUD - Update)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Editar Ticket";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: listar.php?erro=" . urlencode("Ticket inválido."));
    exit;
}

$erro = "";

try {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = :id LIMIT 1");
    $stmt->bindValue(":id", $id);
    $stmt->execute();
    $ticket = $stmt->fetch();

    if (!$ticket) {
        header("Location: listar.php?erro=" . urlencode("Ticket não encontrado."));
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao buscar ticket: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $codigo_ticket = trim($_POST["codigo_ticket"] ?? "");
    $tipo_refeicao = $_POST["tipo_refeicao"] ?? "Almoço";
    $valor = filter_input(INPUT_POST, 'valor', FILTER_VALIDATE_FLOAT) ?: 15.00;
    $data_validade = $_POST["data_validade"] ?? "";
    $status = $_POST["status"] ?? "Disponível";

    if (empty($codigo_ticket) || empty($data_validade)) {
        $erro = "Preencha todos os campos obrigatórios.";
    } else {
        try {
            // Valida duplicidade de código com outro ticket
            $stmt_check = $pdo->prepare("SELECT id FROM tickets WHERE codigo_ticket = :codigo AND id != :id LIMIT 1");
            $stmt_check->bindValue(":codigo", $codigo_ticket);
            $stmt_check->bindValue(":id", $id);
            $stmt_check->execute();

            if ($stmt_check->rowCount() > 0) {
                $erro = "O código <strong>" . htmlspecialchars($codigo_ticket) . "</strong> já pertence a outro ticket.";
            } else {
                $sql = "UPDATE tickets SET 
                            codigo_ticket = :codigo,
                            tipo_refeicao = :tipo,
                            valor = :valor,
                            data_validade = :validade,
                            status = :status
                        WHERE id = :id";
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(":codigo", $codigo_ticket);
                $stmt->bindValue(":tipo", $tipo_refeicao);
                $stmt->bindValue(":valor", $valor);
                $stmt->bindValue(":validade", $data_validade);
                $stmt->bindValue(":status", $status);
                $stmt->bindValue(":id", $id);

                if ($stmt->execute()) {
                    header("Location: listar.php?sucesso=1");
                    exit;
                } else {
                    $erro = "Erro ao atualizar ticket.";
                }
            }
        } catch (PDOException $e) {
            $erro = "Erro no banco de dados: " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Editar Ticket #<?= $ticket['id'] ?></h3>
            <a href="listar.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $erro ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card form-card p-4">
            <form method="POST">
                
                <div class="mb-3">
                    <label for="codigo_ticket" class="form-label">Código do Ticket <span class="text-danger">*</span></label>
                    <input type="text" name="codigo_ticket" id="codigo_ticket" class="form-control" 
                           value="<?= htmlspecialchars($_POST['codigo_ticket'] ?? $ticket['codigo_ticket']) ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tipo_refeicao" class="form-label">Tipo de Refeição</label>
                        <?php $tipo_atual = $_POST['tipo_refeicao'] ?? $ticket['tipo_refeicao']; ?>
                        <select name="tipo_refeicao" id="tipo_refeicao" class="form-select">
                            <option value="Almoço" <?= ($tipo_atual == 'Almoço') ? 'selected' : '' ?>>Almoço</option>
                            <option value="Jantar" <?= ($tipo_atual == 'Jantar') ? 'selected' : '' ?>>Jantar</option>
                            <option value="Lanche" <?= ($tipo_atual == 'Lanche') ? 'selected' : '' ?>>Lanche</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="valor" class="form-label">Valor (R$)</label>
                        <input type="number" step="0.50" name="valor" id="valor" class="form-control" 
                               value="<?= htmlspecialchars($_POST['valor'] ?? $ticket['valor']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="data_validade" class="form-label">Data de Validade</label>
                        <input type="date" name="data_validade" id="data_validade" class="form-control" 
                               value="<?= htmlspecialchars($_POST['data_validade'] ?? $ticket['data_validade']) ?>" required>
                    </div>

                    <div class="col-md-6 mb-4">
                        <label for="status" class="form-label">Status</label>
                        <?php $status_atual = $_POST['status'] ?? $ticket['status']; ?>
                        <select name="status" id="status" class="form-select">
                            <option value="Disponível" <?= ($status_atual == 'Disponível') ? 'selected' : '' ?>>Disponível</option>
                            <option value="Entregue" <?= ($status_atual == 'Entregue') ? 'selected' : '' ?>>Entregue</option>
                            <option value="Cancelado" <?= ($status_atual == 'Cancelado') ? 'selected' : '' ?>>Cancelado</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                        <i class="bi bi-save me-1"></i> Salvar Alterações
                    </button>
                    <a href="listar.php" class="btn btn-light border px-4 py-2">Cancelar</a>
                </div>

            </form>
        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

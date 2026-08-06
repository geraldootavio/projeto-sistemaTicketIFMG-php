<?php
/**
 * Realizar Entrega de Ticket de Alimentação
 * Valida se aluno está Ativo e Ticket está Disponível e Válido.
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Realizar Entrega de Ticket";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$erro = "";
$sucesso_msg = "";

$ticket_id_param = filter_input(INPUT_GET, 'ticket_id', FILTER_VALIDATE_INT);
$matricula_param = trim($_GET['matricula'] ?? '');

// Carregar Alunos Ativos para o select
try {
    $stmt_alunos = $pdo->query("SELECT id, matricula, nome, curso FROM alunos WHERE status = 'Ativo' ORDER BY nome ASC");
    $alunos_ativos = $stmt_alunos->fetchAll();

    // Carregar Tickets Disponíveis e não Vencidos
    $stmt_tickets = $pdo->query("SELECT id, codigo_ticket, tipo_refeicao, valor, data_validade 
                                FROM tickets 
                                WHERE status = 'Disponível' AND data_validade >= CURDATE() 
                                ORDER BY tipo_refeicao ASC, data_validade ASC");
    $tickets_disponiveis = $stmt_tickets->fetchAll();

} catch (PDOException $e) {
    $erro = "Erro ao carregar dados para entrega: " . $e->getMessage();
}

// Processa o envio da Entrega
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aluno_id = filter_input(INPUT_POST, 'aluno_id', FILTER_VALIDATE_INT);
    $ticket_id = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT);
    $observacao = trim($_POST['observacao'] ?? '');
    $usuario_id = $_SESSION['usuario_id'];

    if (!$aluno_id || !$ticket_id) {
        $erro = "Por favor, selecione o Aluno e o Ticket de Alimentação.";
    } else {
        try {
            // Inicia transação PDO para segurança total
            $pdo->beginTransaction();

            // 1. Valida se o aluno está ativo
            $stmt_aluno = $pdo->prepare("SELECT id, nome, status FROM alunos WHERE id = :id FOR UPDATE");
            $stmt_aluno->bindValue(":id", $aluno_id);
            $stmt_aluno->execute();
            $aluno_db = $stmt_aluno->fetch();

            if (!$aluno_db || $aluno_db['status'] !== 'Ativo') {
                $pdo->rollBack();
                $erro = "O aluno selecionado não está ativo ou não foi encontrado.";
            } else {
                // 2. Valida se o ticket está disponível e válido
                $stmt_tck = $pdo->prepare("SELECT id, codigo_ticket, status, data_validade FROM tickets WHERE id = :id FOR UPDATE");
                $stmt_tck->bindValue(":id", $ticket_id);
                $stmt_tck->execute();
                $ticket_db = $stmt_tck->fetch();

                if (!$ticket_db || $ticket_db['status'] !== 'Disponível') {
                    $pdo->rollBack();
                    $erro = "O ticket selecionado já foi entregue ou está indisponível.";
                } elseif (strtotime($ticket_db['data_validade']) < strtotime(date('Y-m-d'))) {
                    $pdo->rollBack();
                    $erro = "O ticket selecionado está vencido (Validade: " . date('d/m/Y', strtotime($ticket_db['data_validade'])) . ").";
                } else {
                    // 3. Registra a entrega na tabela `entregas`
                    $sql_entrega = "INSERT INTO entregas (aluno_id, ticket_id, usuario_id, data_entrega, observacao)
                                    VALUES (:aluno_id, :ticket_id, :usuario_id, NOW(), :observacao)";
                    $stmt_ins = $pdo->prepare($sql_entrega);
                    $stmt_ins->bindValue(":aluno_id", $aluno_id);
                    $stmt_ins->bindValue(":ticket_id", $ticket_id);
                    $stmt_ins->bindValue(":usuario_id", $usuario_id);
                    $stmt_ins->bindValue(":observacao", $observacao);
                    $stmt_ins->execute();

                    // 4. Atualiza o status do ticket para 'Entregue'
                    $stmt_upd = $pdo->prepare("UPDATE tickets SET status = 'Entregue' WHERE id = :id");
                    $stmt_upd->bindValue(":id", $ticket_id);
                    $stmt_upd->execute();

                    // Confirma a transação
                    $pdo->commit();

                    header("Location: historico.php?sucesso=1&msg=" . urlencode("Ticket " . $ticket_db['codigo_ticket'] . " entregue com sucesso para " . $aluno_db['nome']));
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erro = "Erro ao registrar a entrega: " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-9 col-lg-7">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold mb-0 text-success"><i class="bi bi-ticket-perforated-fill me-2"></i>Realizar Entrega de Ticket</h3>
            <a href="historico.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Ver Histórico</a>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $erro ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card form-card p-4">
            <form method="POST" action="entregar.php">

                <!-- Seleção do Aluno -->
                <div class="mb-4">
                    <label for="aluno_id" class="form-label">Selecionar Aluno (Ativo) <span class="text-danger">*</span></label>
                    <select name="aluno_id" id="aluno_id" class="form-select form-select-lg" required>
                        <option value="">-- Escolha o aluno por Nome ou Matrícula --</option>
                        <?php foreach ($alunos_ativos as $aluno): ?>
                            <?php 
                                $selected = ($matricula_param != '' && $aluno['matricula'] == $matricula_param) ? 'selected' : '';
                            ?>
                            <option value="<?= $aluno['id'] ?>" <?= $selected ?>>
                                [Matrícula: <?= htmlspecialchars($aluno['matricula']) ?>] - <?= htmlspecialchars($aluno['nome']) ?> (<?= htmlspecialchars($aluno['curso']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($alunos_ativos)): ?>
                        <div class="form-text text-danger">Nenhum aluno ativo encontrado. Cadastre um aluno antes de entregar tickets.</div>
                    <?php endif; ?>
                </div>

                <!-- Seleção do Ticket Disponível -->
                <div class="mb-4">
                    <label for="ticket_id" class="form-label">Selecionar Ticket Disponível <span class="text-danger">*</span></label>
                    <select name="ticket_id" id="ticket_id" class="form-select form-select-lg" required>
                        <option value="">-- Escolha o ticket disponível --</option>
                        <?php foreach ($tickets_disponiveis as $ticket): ?>
                            <?php 
                                $selected = ($ticket_id_param && $ticket['id'] == $ticket_id_param) ? 'selected' : '';
                            ?>
                            <option value="<?= $ticket['id'] ?>" <?= $selected ?>>
                                Código: <?= htmlspecialchars($ticket['codigo_ticket']) ?> | Refeição: <?= htmlspecialchars($ticket['tipo_refeicao']) ?> | Validade: <?= date('d/m/Y', strtotime($ticket['data_validade'])) ?> | Valor: R$ <?= number_format($ticket['valor'], 2, ',', '.') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($tickets_disponiveis)): ?>
                        <div class="form-text text-danger">Nenhum ticket disponível no momento. <a href="../tickets/cadastrar.php">Clique aqui para cadastrar novos tickets</a>.</div>
                    <?php endif; ?>
                </div>

                <!-- Observação Opcional -->
                <div class="mb-4">
                    <label for="observacao" class="form-label">Observações sobre a Entrega (Opcional)</label>
                    <textarea name="observacao" id="observacao" class="form-control" rows="2" 
                              placeholder="Ex: Entrega realizada no turno noturno, entregue no balcão 2..."></textarea>
                </div>

                <!-- Operador Responsável -->
                <div class="mb-4 p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small d-block">Operador do Sistema</span>
                        <strong class="text-dark"><i class="bi bi-person-check me-1 text-primary"></i><?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['username']) ?></strong>
                    </div>
                    <span class="badge bg-secondary">Data: <?= date('d/m/Y H:i') ?></span>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm" <?= (empty($alunos_ativos) || empty($tickets_disponiveis)) ? 'disabled' : '' ?>>
                        <i class="bi bi-check-circle-fill me-2"></i> Confirmar e Registrar Entrega
                    </button>
                    <a href="../dashboard.php" class="btn btn-light border">Cancelar</a>
                </div>

            </form>
        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

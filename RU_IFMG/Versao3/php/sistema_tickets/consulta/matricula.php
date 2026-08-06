<?php
/**
 * Consulta por Matrícula do Aluno
 * Exibe perfil completo e todo o histórico de tickets recebidos.
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Consulta por Matrícula";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$matricula = trim($_GET['matricula'] ?? '');
$aluno = null;
$historico = [];
$total_tickets = 0;
$valor_total = 0;
$erro = "";

if (!empty($matricula)) {
    try {
        // 1. Busca os dados do aluno pela matrícula
        $stmt_aluno = $pdo->prepare("SELECT * FROM alunos WHERE matricula = :matricula LIMIT 1");
        $stmt_aluno->bindValue(":matricula", $matricula);
        $stmt_aluno->execute();
        $aluno = $stmt_aluno->fetch();

        if (!$aluno) {
            $erro = "Nenhum aluno foi encontrado com a matrícula <strong>" . htmlspecialchars($matricula) . "</strong>.";
        } else {
            // 2. Busca o histórico de tickets entregues a este aluno
            $sql_hist = "SELECT e.id, e.data_entrega, e.observacao, 
                                t.codigo_ticket, t.tipo_refeicao, t.valor,
                                u.name AS operador_nome
                         FROM entregas e
                         JOIN tickets t ON e.ticket_id = t.id
                         JOIN usuarios u ON e.usuario_id = u.id
                         WHERE e.aluno_id = :aluno_id
                         ORDER BY e.data_entrega DESC";
            
            $stmt_hist = $pdo->prepare($sql_hist);
            $stmt_hist->bindValue(":aluno_id", $aluno['id']);
            $stmt_hist->execute();
            $historico = $stmt_hist->fetchAll();

            $total_tickets = count($historico);
            foreach ($historico as $h) {
                $valor_total += $h['valor'];
            }
        }
    } catch (PDOException $e) {
        $erro = "Erro ao realizar consulta: " . $e->getMessage();
    }
}

require_once "../includes/header.php";
?>

<div class="row justify-content-center mb-4">
    <div class="col-md-9 col-lg-8 text-center">
        <h2 class="fw-bold mb-2"><i class="bi bi-search text-primary me-2"></i>Consulta de Tickets por Matrícula</h2>
        <p class="text-muted">Digite a matrícula do aluno para visualizar seu perfil e histórico de entregas.</p>
        
        <!-- Formulário de Busca por Matrícula -->
        <form method="GET" action="matricula.php" class="row g-2 justify-content-center mt-3 no-print">
            <div class="col-md-7 col-lg-6">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white"><i class="bi bi-person-vcard"></i></span>
                    <input type="text" name="matricula" class="form-control" 
                           placeholder="Digite a matrícula (Ex: 2024001)" 
                           value="<?= htmlspecialchars($matricula) ?>" required autofocus>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-search me-1"></i> Consultar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($erro)): ?>
    <div class="alert alert-warning text-center mx-auto" style="max-width: 600px;">
        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i> <?= $erro ?>
    </div>
<?php endif; ?>

<?php if ($aluno): ?>

    <!-- Card de Dados do Aluno -->
    <div class="card form-card mb-4 p-4 border-start border-4 border-primary">
        <div class="row align-items-center">
            
            <div class="col-md-8 mb-3 mb-md-0">
                <div class="d-flex align-items-center mb-2">
                    <span class="badge bg-dark fs-6 me-3">Matrícula: <?= htmlspecialchars($aluno['matricula']) ?></span>
                    <?php if ($aluno['status'] == 'Ativo'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">Ativo</span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">Inativo</span>
                    <?php endif; ?>
                </div>
                
                <h3 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($aluno['nome']) ?></h3>
                <p class="text-muted mb-2"><i class="bi bi-journal-bookmark me-1"></i><strong>Curso:</strong> <?= htmlspecialchars($aluno['curso']) ?> | <strong>Turno:</strong> <?= htmlspecialchars($aluno['turno']) ?></p>
                <p class="text-muted small mb-0"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($aluno['email'] ?? 'E-mail não cadastrado') ?></p>
            </div>

            <div class="col-md-4 text-md-end border-start-md ps-md-4">
                <div class="bg-light p-3 rounded text-center">
                    <span class="text-muted small fw-bold text-uppercase d-block mb-1">Total de Tickets Recebidos</span>
                    <h2 class="fw-bold text-primary mb-0"><?= number_format($total_tickets) ?></h2>
                    <small class="text-muted">Valor total: R$ <?= number_format($valor_total, 2, ',', '.') ?></small>
                </div>
                
                <?php if ($aluno['status'] == 'Ativo'): ?>
                    <a href="../entregas/entregar.php?matricula=<?= urlencode($aluno['matricula']) ?>" class="btn btn-success w-100 fw-bold mt-3 no-print">
                        <i class="bi bi-plus-circle me-1"></i> Entregar Novo Ticket
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Tabela de Histórico de Entregas do Aluno -->
    <div class="card custom-table-card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-ticket-detailed me-2 text-primary"></i>Histórico de Tickets Recebidos por <?= htmlspecialchars($aluno['nome']) ?></h5>
            <button onclick="window.print();" class="btn btn-outline-secondary btn-sm no-print">
                <i class="bi bi-printer me-1"></i> Imprimir
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Data e Hora</th>
                            <th>Código do Ticket</th>
                            <th>Tipo de Refeição</th>
                            <th>Valor (R$)</th>
                            <th>Operador Responsável</th>
                            <th>Observação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historico)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Este aluno ainda não recebeu nenhum ticket de alimentação.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($historico as $h): ?>
                                <tr>
                                    <td><i class="bi bi-calendar-check me-1 text-muted"></i><?= date('d/m/Y H:i', strtotime($h['data_entrega'])) ?></td>
                                    <td><code><?= htmlspecialchars($h['codigo_ticket']) ?></code></td>
                                    <td>
                                        <?php if ($h['tipo_refeicao'] == 'Almoço'): ?>
                                            <span class="badge bg-primary">Almoço</span>
                                        <?php elseif ($h['tipo_refeicao'] == 'Jantar'): ?>
                                            <span class="badge bg-dark">Jantar</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Lanche</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold">R$ <?= number_format($h['valor'], 2, ',', '.') ?></td>
                                    <td><small class="text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($h['operador_nome']) ?></small></td>
                                    <td><small class="text-muted"><?= htmlspecialchars($h['observacao'] ?? '-') ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php require_once "../includes/footer.php"; ?>

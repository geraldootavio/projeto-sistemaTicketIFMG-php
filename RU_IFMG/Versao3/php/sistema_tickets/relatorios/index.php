<?php
/**
 * Relatórios e Estatísticas do Sistema
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Relatórios & Estatísticas";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

try {
    // 1. Estatísticas Gerais
    $total_alunos = $pdo->query("SELECT COUNT(*) FROM alunos")->fetchColumn();
    $alunos_ativos = $pdo->query("SELECT COUNT(*) FROM alunos WHERE status = 'Ativo'")->fetchColumn();

    $total_tickets = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
    $tickets_disponiveis = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'Disponível'")->fetchColumn();
    $tickets_entregues = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'Entregue'")->fetchColumn();

    $valor_total_entregue = $pdo->query("SELECT SUM(t.valor) FROM entregas e JOIN tickets t ON e.ticket_id = t.id")->fetchColumn() ?: 0.00;

    // 2. Distribuição por Tipo de Refeição nas Entregas
    $sql_refeicao = "SELECT t.tipo_refeicao, COUNT(e.id) as total, SUM(t.valor) as subtotal
                     FROM entregas e
                     JOIN tickets t ON e.ticket_id = t.id
                     GROUP BY t.tipo_refeicao";
    $distribuicao_refeicao = $pdo->query($sql_refeicao)->fetchAll();

    // 3. Top 5 Alunos que mais receberam tickets
    $sql_top_alunos = "SELECT a.matricula, a.nome, a.curso, COUNT(e.id) AS qtd_tickets, SUM(t.valor) AS valor_total
                       FROM entregas e
                       JOIN alunos a ON e.aluno_id = a.id
                       JOIN tickets t ON e.ticket_id = t.id
                       GROUP BY a.id
                       ORDER BY qtd_tickets DESC
                       LIMIT 5";
    $top_alunos = $pdo->query($sql_top_alunos)->fetchAll();

    // 4. Entregas por data (Últimos 7 dias com registros)
    $sql_dias = "SELECT DATE(e.data_entrega) AS data_dia, COUNT(e.id) AS qtd
                 FROM entregas e
                 GROUP BY DATE(e.data_entrega)
                 ORDER BY data_dia DESC
                 LIMIT 7";
    $entregas_dias = $pdo->query($sql_dias)->fetchAll();

} catch (PDOException $e) {
    $erro = "Erro ao gerar relatórios: " . $e->getMessage();
}

require_once "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-bar-chart-line-fill me-2 text-primary"></i>Relatórios & Estatísticas</h2>
        <p class="text-muted mb-0">Resumo executivo do uso de tickets de alimentação na instituição.</p>
    </div>
    <button onclick="window.print();" class="btn btn-outline-secondary fw-semibold no-print">
        <i class="bi bi-printer me-1"></i> Imprimir Relatório
    </button>
</div>

<!-- Cards de Indicadores Gerais (KPIs) -->
<div class="row g-3 mb-4">
    
    <div class="col-12 col-sm-6 col-md-3">
        <div class="card stat-card p-3 bg-white border-start border-4 border-primary">
            <span class="text-muted small fw-semibold">Alunos Registrados</span>
            <h3 class="fw-bold text-dark mb-0"><?= number_format($total_alunos) ?></h3>
            <small class="text-success"><i class="bi bi-check-circle me-1"></i><?= number_format($alunos_ativos) ?> ativos</small>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="card stat-card p-3 bg-white border-start border-4 border-warning">
            <span class="text-muted small fw-semibold">Total de Tickets</span>
            <h3 class="fw-bold text-dark mb-0"><?= number_format($total_tickets) ?></h3>
            <small class="text-muted"><?= number_format($tickets_disponiveis) ?> disponíveis</small>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="card stat-card p-3 bg-white border-start border-4 border-success">
            <span class="text-muted small fw-semibold">Tickets Entregues</span>
            <h3 class="fw-bold text-dark mb-0"><?= number_format($tickets_entregues) ?></h3>
            <small class="text-success">Taxa: <?= ($total_tickets > 0) ? round(($tickets_entregues / $total_tickets) * 100, 1) : 0 ?>% distribuído</small>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-md-3">
        <div class="card stat-card p-3 bg-white border-start border-4 border-info">
            <span class="text-muted small fw-semibold">Investimento Entregue</span>
            <h3 class="fw-bold text-dark mb-0">R$ <?= number_format($valor_total_entregue, 2, ',', '.') ?></h3>
            <small class="text-muted">Valor total repassado aos alunos</small>
        </div>
    </div>

</div>

<div class="row g-4 mb-4">
    
    <!-- Distribuição por Tipo de Refeição -->
    <div class="col-md-6">
        <div class="card form-card h-100 p-4">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Distribuição por Tipo de Refeição</h5>
            
            <?php if (empty($distribuicao_refeicao)): ?>
                <p class="text-muted text-center py-4">Nenhuma entrega realizada ainda.</p>
            <?php else: ?>
                <div class="mb-3">
                    <?php foreach ($distribuicao_refeicao as $ref): ?>
                        <?php 
                            $porcentagem = ($tickets_entregues > 0) ? round(($ref['total'] / $tickets_entregues) * 100, 1) : 0;
                            $cor = ($ref['tipo_refeicao'] == 'Almoço') ? 'bg-primary' : (($ref['tipo_refeicao'] == 'Jantar') ? 'bg-dark' : 'bg-warning text-dark');
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark"><?= htmlspecialchars($ref['tipo_refeicao']) ?></span>
                                <span class="small fw-semibold"><?= $ref['total'] ?> entregas (<?= $porcentagem ?>%) - R$ <?= number_format($ref['subtotal'], 2, ',', '.') ?></span>
                            </div>
                            <div class="progress" style="height: 12px;">
                                <div class="progress-bar <?= $cor ?>" role="progressbar" style="width: <?= $porcentagem ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Resumo de Entregas por Dia -->
    <div class="col-md-6">
        <div class="card form-card h-100 p-4">
            <h5 class="fw-bold text-dark mb-3"><i class="bi bi-calendar-range me-2 text-primary"></i>Volume de Entregas por Dia (Últimos Dias)</h5>
            
            <?php if (empty($entregas_dias)): ?>
                <p class="text-muted text-center py-4">Sem dados de entregas recentes.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($entregas_dias as $d): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <i class="bi bi-calendar-event me-2 text-primary"></i>
                                <span class="fw-semibold"><?= date('d/m/Y', strtotime($d['data_dia'])) ?></span>
                            </div>
                            <span class="badge bg-primary rounded-pill px-3 py-2"><?= $d['qtd'] ?> tickets entregues</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Top Alunos Atendidos -->
<div class="card custom-table-card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-award me-2 text-warning"></i>Alunos com Maior Número de Tickets Recebidos</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Posição</th>
                        <th>Matrícula</th>
                        <th>Nome do Aluno</th>
                        <th>Curso</th>
                        <th>Tickets Recebidos</th>
                        <th>Valor Recebido (R$)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($top_alunos)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Sem dados de atendimento.</td>
                        </tr>
                    <?php else: ?>
                        <?php $pos = 1; foreach ($top_alunos as $top): ?>
                            <tr>
                                <td class="fw-bold text-center" style="width: 80px;">
                                    <?php if ($pos == 1): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill"></i> 1º</span>
                                    <?php elseif ($pos == 2): ?>
                                        <span class="badge bg-secondary">2º</span>
                                    <?php elseif ($pos == 3): ?>
                                        <span class="badge bg-danger bg-opacity-75">3º</span>
                                    <?php else: ?>
                                        <span class="text-muted"><?= $pos ?>º</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-dark"><?= htmlspecialchars($top['matricula']) ?></span></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($top['nome']) ?></td>
                                <td><?= htmlspecialchars($top['curso']) ?></td>
                                <td><span class="badge bg-success fs-6"><?= $top['qtd_tickets'] ?></span></td>
                                <td class="fw-bold">R$ <?= number_format($top['valor_total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php $pos++; endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

<?php
/**
 * Dashboard Principal do Sistema
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Dashboard";
require_once "includes/verifica_login.php";
require_once "includes/conexao.php";

// Buscar Estatísticas do Banco de Dados
try {
    // 1. Total de alunos ativos
    $total_alunos = $pdo->query("SELECT COUNT(*) FROM alunos WHERE status = 'Ativo'")->fetchColumn();

    // 2. Tickets disponíveis
    $tickets_disponiveis = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'Disponível'")->fetchColumn();

    // 3. Total de entregas realizadas
    $total_entregas = $pdo->query("SELECT COUNT(*) FROM entregas")->fetchColumn();

    // 4. Entregas realizadas HOJE
    $entregas_hoje = $pdo->query("SELECT COUNT(*) FROM entregas WHERE DATE(data_entrega) = CURDATE()")->fetchColumn();

    // 5. Últimas 5 entregas para a tabela de resumo
    $sql_ultimas = "SELECT e.id, e.data_entrega, a.nome AS aluno_nome, a.matricula, t.codigo_ticket, t.tipo_refeicao, u.name AS operador
                    FROM entregas e
                    JOIN alunos a ON e.aluno_id = a.id
                    JOIN tickets t ON e.ticket_id = t.id
                    JOIN usuarios u ON e.usuario_id = u.id
                    ORDER BY e.data_entrega DESC LIMIT 5";
    $ultimas_entregas = $pdo->query($sql_ultimas)->fetchAll();

} catch (PDOException $e) {
    $erro_db = $e->getMessage();
}

require_once "includes/header.php";
?>

<div class="row mb-4 align-items-center">
    <div class="col">
        <h2 class="fw-bold mb-1">Painel Principal</h2>
        <p class="text-muted mb-0">Visão geral do controle e distribuição de tickets de alimentação.</p>
    </div>
    <div class="col-auto">
        <a href="entregas/entregar.php" class="btn btn-success btn-lg fw-bold shadow-sm">
            <i class="bi bi-ticket-perforated-fill me-2"></i> Realizar Nova Entrega
        </a>
    </div>
</div>

<!-- Cards de Estatísticas -->
<div class="row g-3 mb-4">
    
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-3">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <span class="text-muted small fw-semibold">Alunos Ativos</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_alunos ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-3">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                    <i class="bi bi-ticket-detailed-fill"></i>
                </div>
                <div>
                    <span class="text-muted small fw-semibold">Tickets Disponíveis</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($tickets_disponiveis ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-3">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <span class="text-muted small fw-semibold">Entregas Hoje</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($entregas_hoje ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card bg-white p-3">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div>
                    <span class="text-muted small fw-semibold">Total de Entregas</span>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format($total_entregas ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Atalhos de Ação Rápida -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6 col-lg-3">
        <div class="card form-card text-center p-3 h-100">
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-person-plus text-primary fs-1 mb-2"></i>
                <h5 class="fw-bold mb-1">Cadastrar Aluno</h5>
                <p class="text-muted small mb-3">Adicionar novos alunos ao sistema</p>
                <a href="alunos/cadastrar.php" class="btn btn-outline-primary btn-sm w-100 fw-semibold mt-auto">Acessar</a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="card form-card text-center p-3 h-100">
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-ticket text-warning fs-1 mb-2"></i>
                <h5 class="fw-bold mb-1">Cadastrar Tickets</h5>
                <p class="text-muted small mb-3">Gerar e disponibilizar novos tickets</p>
                <a href="tickets/cadastrar.php" class="btn btn-outline-warning btn-sm w-100 fw-semibold mt-auto text-dark">Acessar</a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="card form-card text-center p-3 h-100">
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-search text-info fs-1 mb-2"></i>
                <h5 class="fw-bold mb-1">Consulta por Matrícula</h5>
                <p class="text-muted small mb-3">Buscar histórico individual do aluno</p>
                <a href="consulta/matricula.php" class="btn btn-outline-info btn-sm w-100 fw-semibold mt-auto">Acessar</a>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="card form-card text-center p-3 h-100">
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <i class="bi bi-pie-chart text-success fs-1 mb-2"></i>
                <h5 class="fw-bold mb-1">Relatórios</h5>
                <p class="text-muted small mb-3">Estatísticas e gráficos de uso</p>
                <a href="relatorios/index.php" class="btn btn-outline-success btn-sm w-100 fw-semibold mt-auto">Acessar</a>
            </div>
        </div>
    </div>
</div>

<!-- Tabela de Últimas Entregas Realizadas -->
<div class="card custom-table-card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>Últimas Entregas Realizadas</h5>
        <a href="entregas/historico.php" class="btn btn-link btn-sm text-decoration-none fw-semibold">Ver Histórico Completo &rarr;</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Data / Hora</th>
                        <th>Matrícula</th>
                        <th>Aluno</th>
                        <th>Código do Ticket</th>
                        <th>Refeição</th>
                        <th>Operador</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ultimas_entregas)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Nenhuma entrega registrada até o momento.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ultimas_entregas as $entrega): ?>
                            <tr>
                                <td><i class="bi bi-calendar-event me-1 text-muted"></i><?= date('d/m/Y H:i', strtotime($entrega['data_entrega'])) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($entrega['matricula']) ?></span></td>
                                <td class="fw-semibold"><?= htmlspecialchars($entrega['aluno_nome']) ?></td>
                                <td><code><?= htmlspecialchars($entrega['codigo_ticket']) ?></code></td>
                                <td>
                                    <?php if ($entrega['tipo_refeicao'] == 'Almoço'): ?>
                                        <span class="badge bg-primary">Almoço</span>
                                    <?php elseif ($entrega['tipo_refeicao'] == 'Jantar'): ?>
                                        <span class="badge bg-dark">Jantar</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Lanche</span>
                                    <?php endif; ?>
                                </td>
                                <td><small class="text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($entrega['operador']) ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>

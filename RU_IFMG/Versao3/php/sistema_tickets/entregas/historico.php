<?php
/**
 * Histórico de Entregas de Tickets de Alimentação
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Histórico de Entregas";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$busca = trim($_GET['busca'] ?? '');
$data_inicio = $_GET['data_inicio'] ?? '';
$data_fim = $_GET['data_fim'] ?? '';
$tipo_filter = $_GET['tipo'] ?? '';

try {
    $sql = "SELECT e.id, e.data_entrega, e.observacao, 
                   a.nome AS aluno_nome, a.matricula, a.curso,
                   t.codigo_ticket, t.tipo_refeicao, t.valor,
                   u.name AS operador_nome
            FROM entregas e
            JOIN alunos a ON e.aluno_id = a.id
            JOIN tickets t ON e.ticket_id = t.id
            JOIN usuarios u ON e.usuario_id = u.id
            WHERE 1=1";
    
    $params = [];

    if (!empty($busca)) {
        $sql .= " AND (a.nome LIKE :busca OR a.matricula LIKE :busca OR t.codigo_ticket LIKE :busca)";
        $params[':busca'] = "%{$busca}%";
    }

    if (!empty($data_inicio)) {
        $sql .= " AND DATE(e.data_entrega) >= :data_inicio";
        $params[':data_inicio'] = $data_inicio;
    }

    if (!empty($data_fim)) {
        $sql .= " AND DATE(e.data_entrega) <= :data_fim";
        $params[':data_fim'] = $data_fim;
    }

    if (!empty($tipo_filter)) {
        $sql .= " AND t.tipo_refeicao = :tipo";
        $params[':tipo'] = $tipo_filter;
    }

    $sql .= " ORDER BY e.data_entrega DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $entregas = $stmt->fetchAll();

} catch (PDOException $e) {
    $erro = "Erro ao buscar histórico de entregas: " . $e->getMessage();
}

require_once "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-clock-history me-2 text-primary"></i>Histórico de Entregas</h2>
        <p class="text-muted mb-0">Consulta detalhada de todos os tickets entregues aos alunos.</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print();" class="btn btn-outline-secondary fw-semibold no-print">
            <i class="bi bi-printer me-1"></i> Imprimir Histórico
        </button>
        <a href="entregar.php" class="btn btn-success fw-bold">
            <i class="bi bi-plus-lg me-1"></i> Nova Entrega
        </a>
    </div>
</div>

<?php if (isset($_GET['sucesso'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($_GET['msg'] ?? 'Operação realizada com sucesso!') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Formulário de Filtro -->
<div class="card form-card mb-4 p-3 no-print">
    <form method="GET" class="row g-3 align-items-center">
        <div class="col-md-4">
            <label class="form-label small fw-bold">Buscar Aluno ou Ticket</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="busca" class="form-control" placeholder="Nome, Matrícula ou Código..." value="<?= htmlspecialchars($busca) ?>">
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold">Data Início</label>
            <input type="date" name="data_inicio" class="form-control" value="<?= htmlspecialchars($data_inicio) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold">Data Fim</label>
            <input type="date" name="data_fim" class="form-control" value="<?= htmlspecialchars($data_fim) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold">Tipo Refeição</label>
            <select name="tipo" class="form-select">
                <option value="">-- Todos --</option>
                <option value="Almoço" <?= ($tipo_filter == 'Almoço') ? 'selected' : '' ?>>Almoço</option>
                <option value="Jantar" <?= ($tipo_filter == 'Jantar') ? 'selected' : '' ?>>Jantar</option>
                <option value="Lanche" <?= ($tipo_filter == 'Lanche') ? 'selected' : '' ?>>Lanche</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2" style="margin-top: 31px;">
            <button type="submit" class="btn btn-secondary w-100 fw-semibold">Filtrar</button>
            <?php if (!empty($busca) || !empty($data_inicio) || !empty($data_fim) || !empty($tipo_filter)): ?>
                <a href="historico.php" class="btn btn-outline-secondary" title="Limpar"><i class="bi bi-x-circle"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabela de Histórico -->
<div class="card custom-table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Data / Hora</th>
                        <th>Matrícula</th>
                        <th>Aluno</th>
                        <th>Curso</th>
                        <th>Código Ticket</th>
                        <th>Refeição</th>
                        <th>Operador</th>
                        <th>Obs</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entregas)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                <i class="bi bi-calendar-x fs-3 d-block mb-2 text-secondary"></i>
                                Nenhuma entrega encontrada para os filtros selecionados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($entregas as $entrega): ?>
                            <tr>
                                <td>#<?= $entrega['id'] ?></td>
                                <td><i class="bi bi-clock me-1 text-muted"></i><?= date('d/m/Y H:i', strtotime($entrega['data_entrega'])) ?></td>
                                <td><span class="badge bg-dark"><?= htmlspecialchars($entrega['matricula']) ?></span></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($entrega['aluno_nome']) ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($entrega['curso']) ?></small></td>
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
                                <td><small><i class="bi bi-person me-1"></i><?= htmlspecialchars($entrega['operador_nome']) ?></small></td>
                                <td>
                                    <?php if (!empty($entrega['observacao'])): ?>
                                        <span class="text-truncate d-inline-block" style="max-width: 150px;" title="<?= htmlspecialchars($entrega['observacao']) ?>">
                                            <i class="bi bi-chat-text me-1 text-info"></i><?= htmlspecialchars($entrega['observacao']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

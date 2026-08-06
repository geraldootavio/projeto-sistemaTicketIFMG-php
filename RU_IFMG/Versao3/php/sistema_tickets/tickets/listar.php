<?php
/**
 * Listagem de Tickets de Alimentação (CRUD - Read)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Listar Tickets";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$busca = trim($_GET['busca'] ?? '');
$status_filter = $_GET['status'] ?? '';
$tipo_filter = $_GET['tipo'] ?? '';

try {
    $sql = "SELECT * FROM tickets WHERE 1=1";
    $params = [];

    if (!empty($busca)) {
        $sql .= " AND codigo_ticket LIKE :busca";
        $params[':busca'] = "%{$busca}%";
    }

    if (!empty($status_filter)) {
        $sql .= " AND status = :status";
        $params[':status'] = $status_filter;
    }

    if (!empty($tipo_filter)) {
        $sql .= " AND tipo_refeicao = :tipo";
        $params[':tipo'] = $tipo_filter;
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();

} catch (PDOException $e) {
    $erro = "Erro ao carregar tickets: " . $e->getMessage();
}

require_once "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-ticket-detailed me-2 text-primary"></i>Gestão de Tickets</h2>
        <p class="text-muted mb-0">Controle o estoque de tickets de alimentação cadastrados.</p>
    </div>
    <a href="cadastrar.php" class="btn btn-warning fw-bold text-dark">
        <i class="bi bi-plus-square-fill me-1"></i> Cadastrar Novos Tickets
    </a>
</div>

<?php if (isset($_GET['sucesso'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> Operação realizada com sucesso!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['erro'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($_GET['erro']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filtro de Busca -->
<div class="card form-card mb-4 p-3">
    <form method="GET" class="row g-3 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="busca" class="form-control" placeholder="Código do ticket..." value="<?= htmlspecialchars($busca) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">-- Todos os Status --</option>
                <option value="Disponível" <?= ($status_filter == 'Disponível') ? 'selected' : '' ?>>Disponível</option>
                <option value="Entregue" <?= ($status_filter == 'Entregue') ? 'selected' : '' ?>>Entregue</option>
                <option value="Cancelado" <?= ($status_filter == 'Cancelado') ? 'selected' : '' ?>>Cancelado</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="tipo" class="form-select">
                <option value="">-- Tipo de Refeição --</option>
                <option value="Almoço" <?= ($tipo_filter == 'Almoço') ? 'selected' : '' ?>>Almoço</option>
                <option value="Jantar" <?= ($tipo_filter == 'Jantar') ? 'selected' : '' ?>>Jantar</option>
                <option value="Lanche" <?= ($tipo_filter == 'Lanche') ? 'selected' : '' ?>>Lanche</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary w-100 fw-semibold">Filtrar</button>
            <?php if (!empty($busca) || !empty($status_filter) || !empty($tipo_filter)): ?>
                <a href="listar.php" class="btn btn-outline-secondary" title="Limpar"><i class="bi bi-x-circle"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabela de Tickets -->
<div class="card custom-table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Código do Ticket</th>
                        <th>Tipo de Refeição</th>
                        <th>Valor (R$)</th>
                        <th>Data de Validade</th>
                        <th>Status</th>
                        <th class="text-end px-4">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tickets)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-ticket-perforated fs-3 d-block mb-2 text-secondary"></i>
                                Nenhum ticket cadastrado ou encontrado na busca.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td>#<?= $ticket['id'] ?></td>
                                <td><code><?= htmlspecialchars($ticket['codigo_ticket']) ?></code></td>
                                <td>
                                    <?php if ($ticket['tipo_refeicao'] == 'Almoço'): ?>
                                        <span class="badge bg-primary">Almoço</span>
                                    <?php elseif ($ticket['tipo_refeicao'] == 'Jantar'): ?>
                                        <span class="badge bg-dark">Jantar</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Lanche</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold">R$ <?= number_format($ticket['valor'], 2, ',', '.') ?></td>
                                <td>
                                    <?php 
                                        $validade = strtotime($ticket['data_validade']);
                                        $hoje = strtotime(date('Y-m-d'));
                                        $vencido = ($validade < $hoje && $ticket['status'] == 'Disponível');
                                    ?>
                                    <span class="<?= $vencido ? 'text-danger fw-bold' : '' ?>">
                                        <i class="bi bi-calendar-event me-1"></i><?= date('d/m/Y', $validade) ?>
                                        <?= $vencido ? ' (Vencido)' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ticket['status'] == 'Disponível'): ?>
                                        <span class="badge bg-success">Disponível</span>
                                    <?php elseif ($ticket['status'] == 'Entregue'): ?>
                                        <span class="badge bg-info text-dark">Entregue</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Cancelado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end px-4">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($ticket['status'] == 'Disponível'): ?>
                                            <a href="../entregas/entregar.php?ticket_id=<?= $ticket['id'] ?>" 
                                               class="btn btn-outline-success" title="Entregar Ticket a Aluno">
                                                <i class="bi bi-check2-circle"></i> Entregar
                                            </a>
                                        <?php endif; ?>
                                        <a href="editar.php?id=<?= $ticket['id'] ?>" class="btn btn-outline-primary" title="Editar Ticket">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($ticket['status'] != 'Entregue'): ?>
                                            <a href="excluir.php?id=<?= $ticket['id'] ?>" 
                                               class="btn btn-outline-danger" 
                                               onclick="return confirm('Excluir ticket <?= htmlspecialchars($ticket['codigo_ticket']) ?>?');"
                                               title="Excluir Ticket">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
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

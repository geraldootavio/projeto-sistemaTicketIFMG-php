<?php
/**
 * Listagem de Alunos (CRUD - Read)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Listar Alunos";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$busca = trim($_GET['busca'] ?? '');
$status_filter = $_GET['status'] ?? '';

try {
    // Monta a consulta com Prepared Statements e filtros dinâmicos
    $sql = "SELECT * FROM alunos WHERE 1=1";
    $params = [];

    if (!empty($busca)) {
        $sql .= " AND (nome LIKE :busca OR matricula LIKE :busca OR curso LIKE :busca)";
        $params[':busca'] = "%{$busca}%";
    }

    if (!empty($status_filter)) {
        $sql .= " AND status = :status";
        $params[':status'] = $status_filter;
    }

    $sql .= " ORDER BY nome ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $alunos = $stmt->fetchAll();

} catch (PDOException $e) {
    $erro = "Erro ao buscar alunos: " . $e->getMessage();
}

require_once "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-people me-2 text-primary"></i>Gestão de Alunos</h2>
        <p class="text-muted mb-0">Visualize, pesquise e gerencie os alunos cadastrados no sistema.</p>
    </div>
    <a href="cadastrar.php" class="btn btn-primary fw-semibold">
        <i class="bi bi-person-plus-fill me-1"></i> Cadastrar Novo Aluno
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

<!-- Formulário de Filtro e Busca -->
<div class="card form-card mb-4 p-3">
    <form method="GET" class="row g-3 align-items-center">
        <div class="col-md-7">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="busca" class="form-control" placeholder="Buscar por Nome, Matrícula ou Curso..." value="<?= htmlspecialchars($busca) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">-- Todos os Status --</option>
                <option value="Ativo" <?= ($status_filter == 'Ativo') ? 'selected' : '' ?>>Ativos</option>
                <option value="Inativo" <?= ($status_filter == 'Inativo') ? 'selected' : '' ?>>Inativos</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-secondary w-100 fw-semibold">Filtrar</button>
            <?php if (!empty($busca) || !empty($status_filter)): ?>
                <a href="listar.php" class="btn btn-outline-secondary" title="Limpar Filtro"><i class="bi bi-x-circle"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabela de Alunos -->
<div class="card custom-table-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Nome do Aluno</th>
                        <th>Curso</th>
                        <th>Turno</th>
                        <th>E-mail</th>
                        <th>Status</th>
                        <th class="text-end px-4">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alunos)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2 text-secondary"></i>
                                Nenhum aluno encontrado para os critérios pesquisados.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alunos as $aluno): ?>
                            <tr>
                                <td><span class="badge bg-dark fs-6"><?= htmlspecialchars($aluno['matricula']) ?></span></td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($aluno['nome']) ?></td>
                                <td><?= htmlspecialchars($aluno['curso']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($aluno['turno']) ?></span></td>
                                <td><small class="text-muted"><?= htmlspecialchars($aluno['email'] ?? 'Não informado') ?></small></td>
                                <td>
                                    <?php if ($aluno['status'] == 'Ativo'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">Ativo</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill">Inativo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end px-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="../consulta/matricula.php?matricula=<?= urlencode($aluno['matricula']) ?>" 
                                           class="btn btn-outline-info" title="Consultar Histórico de Tickets">
                                            <i class="bi bi-ticket-perforated"></i>
                                        </a>
                                        <a href="editar.php?id=<?= $aluno['id'] ?>" class="btn btn-outline-primary" title="Editar Aluno">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="excluir.php?id=<?= $aluno['id'] ?>" 
                                           class="btn btn-outline-danger" 
                                           onclick="return confirm('Tem certeza que deseja excluir/inativar o aluno <?= htmlspecialchars(addslashes($aluno['nome'])) ?>?');"
                                           title="Excluir Aluno">
                                            <i class="bi bi-trash"></i>
                                        </a>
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

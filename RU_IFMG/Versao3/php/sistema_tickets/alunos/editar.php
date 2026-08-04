<?php
/**
 * Edição de Aluno (CRUD - Update)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Editar Aluno";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: listar.php?erro=" . urlencode("Aluno inválido."));
    exit;
}

$erro = "";

// Carrega os dados atuais do aluno
try {
    $stmt = $pdo->prepare("SELECT * FROM alunos WHERE id = :id LIMIT 1");
    $stmt->bindValue(":id", $id);
    $stmt->execute();
    $aluno = $stmt->fetch();

    if (!$aluno) {
        header("Location: listar.php?erro=" . urlencode("Aluno não encontrado."));
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao carregar aluno: " . $e->getMessage());
}

// Processa o envio do formulário de alteração
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $matricula = trim($_POST["matricula"] ?? "");
    $nome = trim($_POST["nome"] ?? "");
    $curso = trim($_POST["curso"] ?? "");
    $turno = trim($_POST["turno"] ?? "Matutino");
    $email = trim($_POST["email"] ?? "");
    $status = $_POST["status"] ?? "Ativo";

    if (empty($matricula) || empty($nome) || empty($curso)) {
        $erro = "Preencha todos os campos obrigatórios.";
    } else {
        try {
            // Verifica se a matrícula pertence a OUTRO aluno
            $sql_verfica = "SELECT id FROM alunos WHERE matricula = :matricula AND id != :id LIMIT 1";
            $stmt = $pdo->prepare($sql_verfica);
            $stmt->bindValue(":matricula", $matricula);
            $stmt->bindValue(":id", $id);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $erro = "A matrícula <strong>" . htmlspecialchars($matricula) . "</strong> já pertence a outro aluno.";
            } else {
                // Atualiza o aluno
                $sql = "UPDATE alunos SET 
                            matricula = :matricula,
                            nome = :nome,
                            curso = :curso,
                            turno = :turno,
                            email = :email,
                            status = :status
                        WHERE id = :id";

                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(":matricula", $matricula);
                $stmt->bindValue(":nome", $nome);
                $stmt->bindValue(":curso", $curso);
                $stmt->bindValue(":turno", $turno);
                $stmt->bindValue(":email", $email);
                $stmt->bindValue(":status", $status);
                $stmt->bindValue(":id", $id);

                if ($stmt->execute()) {
                    header("Location: listar.php?sucesso=1");
                    exit;
                } else {
                    $erro = "Erro ao atualizar dados do aluno.";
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
            <h3 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Editar Aluno</h3>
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
                    <label for="matricula" class="form-label">Matrícula do Aluno <span class="text-danger">*</span></label>
                    <input type="text" name="matricula" id="matricula" class="form-control" 
                           value="<?= htmlspecialchars($_POST['matricula'] ?? $aluno['matricula']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="nome" class="form-label">Nome Completo <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="nome" class="form-control" 
                           value="<?= htmlspecialchars($_POST['nome'] ?? $aluno['nome']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="curso" class="form-label">Curso <span class="text-danger">*</span></label>
                    <input type="text" name="curso" id="curso" class="form-control" 
                           value="<?= htmlspecialchars($_POST['curso'] ?? $aluno['curso']) ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="turno" class="form-label">Turno / Período</label>
                        <?php $turno_atual = $_POST['turno'] ?? $aluno['turno']; ?>
                        <select name="turno" id="turno" class="form-select">
                            <option value="Matutino" <?= ($turno_atual == 'Matutino') ? 'selected' : '' ?>>Matutino</option>
                            <option value="Vespertino" <?= ($turno_atual == 'Vespertino') ? 'selected' : '' ?>>Vespertino</option>
                            <option value="Noturno" <?= ($turno_atual == 'Noturno') ? 'selected' : '' ?>>Noturno</option>
                            <option value="Integral" <?= ($turno_atual == 'Integral') ? 'selected' : '' ?>>Integral</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status do Aluno</label>
                        <?php $status_atual = $_POST['status'] ?? $aluno['status']; ?>
                        <select name="status" id="status" class="form-select">
                            <option value="Ativo" <?= ($status_atual == 'Ativo') ? 'selected' : '' ?>>Ativo</option>
                            <option value="Inativo" <?= ($status_atual == 'Inativo') ? 'selected' : '' ?>>Inativo</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="email" class="form-label">E-mail de Contato</label>
                    <input type="email" name="email" id="email" class="form-control" 
                           value="<?= htmlspecialchars($_POST['email'] ?? $aluno['email']) ?>">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                        <i class="bi bi-save me-1"></i> Atualizar Dados
                    </button>
                    <a href="listar.php" class="btn btn-light border px-4 py-2">Cancelar</a>
                </div>

            </form>
        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

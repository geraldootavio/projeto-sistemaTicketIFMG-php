<?php
/**
 * Cadastro de Novo Aluno (CRUD - Create)
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

$page_title = "Cadastrar Aluno";
require_once "../includes/verifica_login.php";
require_once "../includes/conexao.php";

$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $matricula = trim($_POST["matricula"] ?? "");
    $nome = trim($_POST["nome"] ?? "");
    $curso = trim($_POST["curso"] ?? "");
    $turno = trim($_POST["turno"] ?? "Matutino");
    $email = trim($_POST["email"] ?? "");
    $status = $_POST["status"] ?? "Ativo";

    // Validações básicas
    if (empty($matricula) || empty($nome) || empty($curso)) {
        $erro = "Por favor, preencha todos os campos obrigatórios (Matrícula, Nome e Curso).";
    } else {
        try {
            // Verifica se a matrícula já existe no banco
            $sql_verfica = "SELECT id FROM alunos WHERE matricula = :matricula LIMIT 1";
            $stmt = $pdo->prepare($sql_verfica);
            $stmt->bindValue(":matricula", $matricula);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $erro = "Já existe um aluno cadastrado com a matrícula <strong>" . htmlspecialchars($matricula) . "</strong>.";
            } else {
                // Insere o novo aluno usando Prepared Statement
                $sql = "INSERT INTO alunos (matricula, nome, curso, turno, email, status) 
                        VALUES (:matricula, :nome, :curso, :turno, :email, :status)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(":matricula", $matricula);
                $stmt->bindValue(":nome", $nome);
                $stmt->bindValue(":curso", $curso);
                $stmt->bindValue(":turno", $turno);
                $stmt->bindValue(":email", $email);
                $stmt->bindValue(":status", $status);

                if ($stmt->execute()) {
                    header("Location: listar.php?sucesso=1");
                    exit;
                } else {
                    $erro = "Erro ao cadastrar o aluno no sistema.";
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
            <h3 class="fw-bold mb-0"><i class="bi bi-person-plus text-primary me-2"></i>Cadastrar Aluno</h3>
            <a href="listar.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
        </div>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $erro ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card form-card p-4">
            <form method="POST" action="cadastrar.php">
                
                <div class="mb-3">
                    <label for="matricula" class="form-label">Matrícula do Aluno <span class="text-danger">*</span></label>
                    <input type="text" name="matricula" id="matricula" class="form-control" 
                           placeholder="Ex: 2026001" value="<?= htmlspecialchars($_POST['matricula'] ?? '') ?>" required>
                    <div class="form-text">Código único de identificação do aluno.</div>
                </div>

                <div class="mb-3">
                    <label for="nome" class="form-label">Nome Completo <span class="text-danger">*</span></label>
                    <input type="text" name="nome" id="nome" class="form-control" 
                           placeholder="Ex: João da Silva" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="curso" class="form-label">Curso <span class="text-danger">*</span></label>
                    <input type="text" name="curso" id="curso" class="form-control" 
                           placeholder="Ex: Análise e Desenvolvimento de Sistemas" value="<?= htmlspecialchars($_POST['curso'] ?? '') ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="turno" class="form-label">Turno / Período</label>
                        <select name="turno" id="turno" class="form-select">
                            <option value="Matutino" <?= (($_POST['turno'] ?? '') == 'Matutino') ? 'selected' : '' ?>>Matutino</option>
                            <option value="Vespertino" <?= (($_POST['turno'] ?? '') == 'Vespertino') ? 'selected' : '' ?>>Vespertino</option>
                            <option value="Noturno" <?= (($_POST['turno'] ?? '') == 'Noturno') ? 'selected' : '' ?>>Noturno</option>
                            <option value="Integral" <?= (($_POST['turno'] ?? '') == 'Integral') ? 'selected' : '' ?>>Integral</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status do Aluno</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Ativo" selected>Ativo</option>
                            <option value="Inativo">Inativo</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="email" class="form-label">E-mail de Contato (Opcional)</label>
                    <input type="email" name="email" id="email" class="form-control" 
                           placeholder="Ex: aluno@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                        <i class="bi bi-save me-1"></i> Salvar Aluno
                    </button>
                    <a href="listar.php" class="btn btn-light border px-4 py-2">Cancelar</a>
                </div>

            </form>
        </div>

    </div>
</div>

<?php require_once "../includes/footer.php"; ?>

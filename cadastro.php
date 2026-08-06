<?php
session_start();
require_once 'config/db.php';

$erro = '';
$step = isset($_POST['step']) ? intval($_POST['step']) : 1;

$nome = trim($_POST['nome'] ?? '');
$matricula = trim($_POST['matricula'] ?? '');
$cpf = trim($_POST['cpf'] ?? '');
$email = trim($_POST['email'] ?? '');
$tipo_usuario = trim($_POST['tipo_usuario'] ?? 'aluno');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (isset($_POST['action_step1'])) {
        if (!empty($nome) && !empty($matricula) && !empty($cpf) && !empty($email)) {
            $step = 2;
        } else {
            $erro = "Por favor, preencha todos os campos do Passo 1.";
        }
    } elseif (isset($_POST['action_finalizar'])) {
        $nascimento = trim($_POST['data_nascimento'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if (!empty($nome) && !empty($email) && !empty($matricula) && !empty($cpf) && !empty($nascimento) && !empty($senha)) {
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, matricula, cpf, data_nascimento, senha, tipo_usuario) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nome, $email, $matricula, $cpf, $nascimento, $senha_hash, $tipo_usuario]);

                header("Location: index.php?cadastrado=1");
                exit();
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $erro = "Erro: Este E-mail, CPF ou Matrícula já está cadastrado no sistema.";
                } else {
                    $erro = "Erro ao cadastrar: " . $e->getMessage();
                }
                $step = 1;
            }
        } else {
            $erro = "Todos os campos são obrigatórios.";
            $step = 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Criar conta — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="auth-wrapper">
        <div class="brand-header">
            <div class="logo-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
                    <path d="M15 2v16"></path>
                    <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
                    <path d="M9 2v20"></path>
                </svg>
            </div>
            <h1 class="brand-title">Restaurante Universitário</h1>
            <p class="brand-subtitle">IFMG · Sistema de Gestão</p>
        </div>

        <div class="auth-card">
            <div class="auth-card-header">
                <div class="auth-card-title-group">
                    <a href="index.php" class="back-btn" title="Voltar ao Login">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                    </a>
                    <div>
                        <h2 class="auth-card-title">Criar conta</h2>
                        <div class="auth-card-step">Passo <?php echo $step; ?> de 2</div>
                    </div>
                </div>

                <div class="step-indicator">
                    <div class="step-bar active"></div>
                    <div class="step-bar <?php echo $step === 2 ? 'active' : ''; ?>"></div>
                </div>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form action="cadastro.php" method="post">
                <input type="hidden" name="step" value="<?php echo $step; ?>" />

                <?php if ($step === 1): ?>
                    <div class="form-group">
                        <label for="nome" class="form-label">Nome completo</label>
                        <input type="text" id="nome" name="nome" class="form-control" placeholder="Ex: Matheus Carvalho Ribeiro" value="<?php echo htmlspecialchars($nome); ?>" required />
                    </div>

                    <div class="form-group">
                        <label for="matricula" class="form-label">Número de Matrícula</label>
                        <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Ex: 202310045" value="<?php echo htmlspecialchars($matricula); ?>" required />
                    </div>

                    <div class="form-group">
                        <label for="cpf" class="form-label">CPF</label>
                        <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" value="<?php echo htmlspecialchars($cpf); ?>" required />
                    </div>

                    <div class="form-group">
                        <label for="tipo_usuario" class="form-label">Categoria de Usuário</label>
                        <select id="tipo_usuario" name="tipo_usuario" class="form-control" required>
                            <option value="aluno" <?php echo $tipo_usuario === 'aluno' ? 'selected' : ''; ?>>Estudante / Aluno (R$ 5,00/refeição)</option>
                            <option value="servidor" <?php echo $tipo_usuario === 'servidor' ? 'selected' : ''; ?>>Servidor / Docente (R$ 16,00/refeição)</option>
                            <option value="visitante" <?php echo $tipo_usuario === 'visitante' ? 'selected' : ''; ?>>Visitante (R$ 25,00/refeição)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">E-mail institucional</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="nome@ifmg.edu.br" value="<?php echo htmlspecialchars($email); ?>" required />
                    </div>

                    <button type="submit" name="action_step1" class="btn-primary">Continuar</button>

                <?php else: ?>
                    <!-- Retém dados do Passo 1 -->
                    <input type="hidden" name="nome" value="<?php echo htmlspecialchars($nome); ?>" />
                    <input type="hidden" name="matricula" value="<?php echo htmlspecialchars($matricula); ?>" />
                    <input type="hidden" name="cpf" value="<?php echo htmlspecialchars($cpf); ?>" />
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>" />
                    <input type="hidden" name="tipo_usuario" value="<?php echo htmlspecialchars($tipo_usuario); ?>" />

                    <div class="form-group">
                        <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" required />
                    </div>

                    <div class="form-group">
                        <label for="senha" class="form-label">Crie uma Senha</label>
                        <input type="password" id="senha" name="senha" class="form-control" placeholder="Mínimo de 6 caracteres" required />
                    </div>

                    <button type="submit" name="action_finalizar" class="btn-primary">Finalizar Cadastro</button>
                <?php endif; ?>
            </form>

            <div class="auth-card-footer">
                Já tem cadastro? <a href="index.php">Entrar</a>
            </div>
        </div>

        <footer class="auth-footer">
            IFMG © 2026 · Restaurante Universitário
        </footer>
    </div>
</body>
</html>
<?php
session_start();
require_once 'config/db.php';
require_once 'config/funcoes.php';

// Se o usuário já estiver logado, redireciona para o painel correto (Admin ou Aluno)
if (!empty($_SESSION['usuario_id'])) {
    if (!empty($_SESSION['is_admin'])) {
        header("Location: admin.php");
    } else {
        header("Location: painel.php");
    }
    exit();
}

$erro = '';
$sucesso = '';

if (isset($_GET['cadastrado'])) {
    $sucesso = "Cadastro realizado com sucesso! Faça login para acessar sua conta.";
} elseif (isset($_GET['logout'])) {
    $sucesso = "Sua sessão foi encerrada com segurança.";
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($login) && !empty($senha)) {
        try {
            // Permite login por E-mail, Matrícula ou CPF
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? OR matricula = ? OR cpf = ? LIMIT 1");
            $stmt->execute([$login, $login, $login]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                $senhaValida = false;

                // Verifica se a senha corresponde ao hash seguro ou se é a senha legada do BD em texto puro
                if (password_verify($senha, $usuario['senha'])) {
                    $senhaValida = true;
                } elseif ($usuario['senha'] === $senha) {
                    $senhaValida = true;
                    // Atualiza a senha legada em texto puro para hash seguro
                    $novoHash = password_hash($senha, PASSWORD_DEFAULT);
                    $updStmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                    $updStmt->execute([$novoHash, $usuario['id']]);
                }

                if ($senhaValida) {
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['nome'] = $usuario['nome'];
                    $_SESSION['matricula'] = $usuario['matricula'];
                    $_SESSION['is_admin'] = intval($usuario['is_admin'] ?? 0);

                    if ($_SESSION['is_admin'] === 1) {
                        header("Location: admin.php");
                    } else {
                        header("Location: painel.php");
                    }
                    exit();
                } else {
                    $erro = "Senha incorreta. Por favor, tente novamente.";
                }
            } else {
                $erro = "Usuário não encontrado. Verifique seu e-mail, matrícula ou CPF.";
            }
        } catch (PDOException $e) {
            $erro = "Erro de conexão ao autenticar: " . $e->getMessage();
        }
    } else {
        $erro = "Por favor, preencha todos os campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login — RU IFMG</title>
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
            <p class="brand-subtitle">IFMG · Sistema de Ticket Alimentação</p>
        </div>

        <div class="auth-card">
            <div class="auth-card-header">
                <h2 class="auth-card-title">Acessar Conta</h2>
            </div>

            <?php if (!empty($sucesso)): ?>
                <div class="alerta alerta-sucesso"><?php echo htmlspecialchars($sucesso); ?></div>
            <?php endif; ?>

            <?php if (!empty($erro)): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form action="index.php" method="post">
                <div class="form-group">
                    <label for="login" class="form-label">Matrícula, E-mail ou CPF</label>
                    <input type="text" id="login" name="login" class="form-control" placeholder="Ex: 202310045, admin@ifmg.edu.br ou CPF" value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>" required autofocus />
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="senha" class="form-label">Senha</label>
                    </div>
                    <div class="input-container">
                        <input type="password" id="senha" name="senha" class="form-control" placeholder="Sua senha de acesso" required />
                    </div>
                </div>

                <button type="submit" class="btn-primary">Entrar no Sistema</button>
            </form>

            <div class="auth-card-footer">
                Não tem uma conta? <a href="cadastro.php">Cadastre-se aqui</a>
            </div>
        </div>

        <footer class="auth-footer">
            IFMG © 2026 · Restaurante Universitário
        </footer>
    </div>
</body>
</html>
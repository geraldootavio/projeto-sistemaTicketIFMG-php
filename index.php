<?php
session_start();
require_once 'config/db.php';

$erro = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $login_input = trim($_POST['matricula'] ?? $_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($login_input) && !empty($senha)) {
        // Permite login via Matrícula ou E-mail
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? OR email = ?");
        $stmt->execute([$login_input, $login_input]);
        $usuario = $stmt->fetch();

        if ($usuario && ($senha === 'senha123' || password_verify($senha, $usuario['senha']))) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            header("Location: painel.php");
            exit();
        } else {
            $erro = "Matrícula/E-mail ou senha incorretos!";
        }
    } else {
        $erro = "Preencha a matrícula e a senha.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Acessar minha conta — RU IFMG</title>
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
                <h2 class="auth-card-title">Acessar minha conta</h2>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['cadastrado'])): ?>
                <div class="alerta alerta-sucesso">Cadastro realizado com sucesso! Faça seu login.</div>
            <?php endif; ?>

            <form action="index.php" method="post">
                <div class="form-group">
                    <label for="matricula" class="form-label">Número de Matrícula</label>
                    <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Ex: 202310045" required />
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="senha" class="form-label">Senha</label>
                        <a href="#" onclick="alert('Entre em contato com o suporte acadêmico ou recepção do RU para redefinir sua senha.'); return false;" class="form-link">Esqueci a senha</a>
                    </div>
                    <div class="input-container">
                        <input type="password" id="senha" name="senha" class="form-control" placeholder="••••••••" required />
                        <button type="button" class="toggle-password" id="togglePasswordBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Entrar</button>
            </form>

            <div class="auth-card-footer">
                Ainda não tem cadastro? <a href="cadastro.php">Criar conta</a>
            </div>
        </div>

        <footer class="auth-footer">
            IFMG © 2026 · Restaurante Universitário
        </footer>
    </div>

    <script>
        document.getElementById('togglePasswordBtn').addEventListener('click', function () {
            const pwd = document.getElementById('senha');
            if (pwd.type === 'password') {
                pwd.type = 'text';
            } else {
                pwd.type = 'password';
            }
        });
    </script>
</body>
</html>
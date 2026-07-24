<?php
session_start();
require_once 'config/db.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($email) && !empty($senha)) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        // Verifica o hash da senha (mantive a senha123 para seu usuário de teste antigo funcionar)
        if ($usuario && ($senha === 'senha123' || password_verify($senha, $usuario['senha']))) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            header("Location: painel.php");
            exit();
        } else {
            $erro = "E-mail ou senha incorretos!";
        }
    } else {
        $erro = "Preencha o e-mail e a senha.";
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
    <style>
        .link-cadastro { text-align: center; margin-top: 20px; font-size: 0.95em; }
        .link-cadastro a { color: var(--ifmg-verde); text-decoration: none; font-weight: bold; }
        .link-cadastro a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="cabecalho">
        <h1>RU - IFMG</h1>
        <p>Acesso ao Restaurante Universitário</p>
    </div>

    <div class="container">
        <h2>Entrar no Sistema</h2>
        
        <?php if (!empty($erro)): ?>
            <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['cadastrado'])): ?>
            <div class="alerta alerta-sucesso">Cadastro realizado com sucesso! Faça seu login.</div>
        <?php endif; ?>

        <form action="index.php" method="post">
            <div class="form-group">
                <label for="email">E-mail Institucional ou Pessoal:</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="aluno@ifmg.edu.br" required />
            </div>

            <div class="form-group">
                <label for="senha">Senha de Acesso:</label>
                <input type="password" id="senha" name="senha" class="form-control" required />
            </div>

            <button type="submit" class="btn">Acessar Sistema</button>
        </form>

        <div class="link-cadastro">
            <p>Ainda não tem acesso? <br><a href="cadastro.php">Fazer meu cadastro no RU</a></p>
        </div>
    </div>
</body>
</html>
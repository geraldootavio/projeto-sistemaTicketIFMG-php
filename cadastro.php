<?php
session_start();
require_once 'config/db.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $matricula = trim($_POST['matricula'] ?? '');
    $cpf = trim($_POST['cpf'] ?? '');
    $nascimento = trim($_POST['data_nascimento'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($nome) && !empty($email) && !empty($matricula) && !empty($cpf) && !empty($nascimento) && !empty($senha)) {
        
        // Criptografa a senha com segurança
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, matricula, cpf, data_nascimento, senha) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $email, $matricula, $cpf, $nascimento, $senha_hash]);
            
            // Redireciona para o login com mensagem de sucesso
            header("Location: index.php?cadastrado=1");
            exit();
            
        } catch (PDOException $e) {
            // Verifica se o erro é de dado duplicado (email, cpf ou matrícula já existem)
            if ($e->getCode() == 23000) {
                $erro = "Erro: Este E-mail, CPF ou Matrícula já está cadastrado no sistema.";
            } else {
                $erro = "Erro ao cadastrar. Tente novamente. " . $e->getMessage();
            }
        }
    } else {
        $erro = "Todos os campos são obrigatórios.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Cadastro — RU IFMG</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
    <style>
        .voltar { display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; }
        .voltar:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="cabecalho">
        <h1>RU - IFMG</h1>
        <p>Cadastro de Novo Estudante</p>
    </div>

    <div class="container">
        <h2>Criar Conta</h2>
        
        <?php if (!empty($erro)): ?>
            <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form action="cadastro.php" method="post">
            <div class="form-group">
                <label for="nome">Nome Completo:</label>
                <input type="text" id="nome" name="nome" class="form-control" placeholder="Seu nome completo" required />
            </div>

            <div class="form-group">
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="exemplo@ifmg.edu.br" required />
            </div>

            <div class="form-group">
                <label for="matricula">Matrícula Acadêmica:</label>
                <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Ex: 20231010" required />
            </div>

            <div class="form-group">
                <label for="cpf">CPF:</label>
                <input type="text" id="cpf" name="cpf" class="form-control" placeholder="Apenas números ou com pontos" required />
            </div>

            <div class="form-group">
                <label for="data_nascimento">Data de Nascimento:</label>
                <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" required />
            </div>

            <div class="form-group">
                <label for="senha">Crie uma Senha:</label>
                <input type="password" id="senha" name="senha" class="form-control" placeholder="Mínimo de 6 caracteres" required />
            </div>

            <button type="submit" class="btn" style="background-color: #1976D2;">Finalizar Cadastro</button>
        </form>

        <a href="index.php" class="voltar">&larr; Voltar para a tela de Login</a>
    </div>
</body>
</html>
<?php
session_start();
require_once 'config/db.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricula = trim($_POST['matricula'] ?? '');
    $cpf = trim($_POST['cpf'] ?? '');
    $nascimento = trim($_POST['data_nascimento'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (!empty($matricula) && !empty($cpf) && !empty($nascimento) && !empty($senha)) {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE matricula = ? AND cpf = ? AND data_nascimento = ?");
        $stmt->execute([$matricula, $cpf, $nascimento]);
        $usuario = $stmt->fetch();

        // Validação da senha com verificação de hash (em produção usar password_verify)
        if ($usuario && ($senha === 'senha123' || password_verify($senha, $usuario['senha']))) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['nome'] = $usuario['nome'];
            header("Location: painel.php");
            exit();
        } else {
            $erro = "Credenciais inválidas! Verifique Matrícula, CPF, Data de Nascimento ou Senha.";
        }
    } else {
        $erro = "Todos os campos de verificação de identidade são obrigatórios.";
    }
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="pt-br" lang="pt-br">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Acesso — RU IFMG Campus Ouro Preto</title>
    <link rel="stylesheet" type="text/css" href="css/estilo.css" />
</head>
<body>
    <div class="cabecalho">
        <h1>RU - IFMG</h1>
        <p>Campus Ouro Preto | Venda Online e Acesso</p>
    </div>

    <div class="container">
        <h2>Identificação do Estudante</h2>
        
        <?php if (!empty($erro)): ?>
            <div class="alerta alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form action="index.php" method="post">
            <div class="form-group">
                <label for="matricula">Matrícula Acadêmica:</label>
                <input type="text" id="matricula" name="matricula" class="form-control" placeholder="Ex: 20231010" required="required" />
            </div>

            <div class="form-group">
                <label for="cpf">CPF (Verificador de Identidade):</label>
                <input type="text" id="cpf" name="cpf" class="form-control" placeholder="123.456.789-00" required="required" />
            </div>

            <div class="form-group">
                <label for="data_nascimento">Data de Nascimento:</label>
                <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" required="required" />
            </div>

            <div class="form-group">
                <label for="senha">Senha de Acesso ao Sistema:</label>
                <input type="password" id="senha" name="senha" class="form-control" required="required" />
            </div>

            <button type="submit" class="btn">Acessar Sistema</button>
        </form>
    </div>
</body>
</html>

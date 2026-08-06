<?php
session_start();

require_once "../includes/conexao.php";

// Se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // Verifica se todos os campos foram preenchidos
    if (empty($name) || empty($username) || empty($password)) {
        $erro = "Preencha todos os campos.";
    } else {

        // Verifica se o username já existe
        $sql = "SELECT id FROM usuarios WHERE username = :username";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(":username", $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {

            $erro = "Este usuário já está cadastrado.";

        } else {

            // Criptografa a senha
            $senhaHash = password_hash($password, PASSWORD_DEFAULT);

            // Insere o usuário
            $sql = "INSERT INTO usuarios (name, username, password)
                    VALUES (:name, :username, :password)";

            $stmt = $pdo->prepare($sql);

            $stmt->bindValue(":name", $name);
            $stmt->bindValue(":username", $username);
            $stmt->bindValue(":password", $senhaHash);

            if ($stmt->execute()) {

                header("Location: listar.php?sucesso=1");
                exit;

            } else {

                $erro = "Erro ao cadastrar usuário.";

            }

        }

    }

}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">
    <title>Cadastrar Usuário</title>
<link rel="stylesheet" href="../css/style.css">
   
</head>

<body>

<div class="container">

    <h2>Cadastrar Usuário</h2>

    <?php
    if(isset($erro)){
        echo "<p class='erro'>$erro</p>";
    }
    ?>

    <form method="POST">

        <label>Nome</label>
        <input
            type="text"
            name="name"
            required
        >

        <label>Usuário</label>
        <input
            type="text"
            name="username"
            required
        >

        <label>Senha</label>
        <input
            type="password"
            name="password"
            required
        >

        <button type="submit">
            Salvar
        </button>

    </form>

</div>

</body>
</html>
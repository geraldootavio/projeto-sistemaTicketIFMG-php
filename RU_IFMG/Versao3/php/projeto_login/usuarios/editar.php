<?php

session_start();

if (!isset($_SESSION["id"])) {
    header("Location: ../index.php");
    exit;
}

require_once "../includes/conexao.php";

// Verifica se o ID foi informado
if (!isset($_GET["id"])) {
    header("Location: listar.php");
    exit;
}

$id = (int) $_GET["id"];

// Busca o usuário
$sql = "SELECT * FROM usuarios WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(":id", $id, PDO::PARAM_INT);
$stmt->execute();

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    die("Usuário não encontrado.");
}

// Atualiza os dados
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Verifica se já existe outro usuário com o mesmo username
    $sql = "SELECT id
            FROM usuarios
            WHERE username = :username
            AND id <> :id";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(":username", $username);
    $stmt->bindValue(":id", $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {

        $erro = "Este nome de usuário já está sendo utilizado.";

    } else {

        if (!empty($password)) {

            $senhaHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "UPDATE usuarios
                    SET
                        name = :name,
                        username = :username,
                        password = :password
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->bindValue(":password", $senhaHash);

        } else {

            $sql = "UPDATE usuarios
                    SET
                        name = :name,
                        username = :username
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

        }

        $stmt->bindValue(":name", $name);
        $stmt->bindValue(":username", $username);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        $stmt->execute();

        header("Location: listar.php");
        exit;

    }

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

<meta charset="UTF-8">
<title>Editar Usuário</title>

<link rel="stylesheet" href="../css/style.css">
</head>

<body>

<div class="container">

<h2>Editar Usuário</h2>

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
    value="<?= htmlspecialchars($usuario["name"]) ?>"
    required
>

<label>Usuário</label>

<input
    type="text"
    name="username"
    value="<?= htmlspecialchars($usuario["username"]) ?>"
    required
>

<label>Nova Senha</label>

<input
    type="password"
    name="password"
    placeholder="Deixe em branco para manter a senha atual"
>

<button type="submit">
    Atualizar
</button>

</form>

<a href="listar.php">
    ← Voltar
</a>

</div>

</body>
</html>
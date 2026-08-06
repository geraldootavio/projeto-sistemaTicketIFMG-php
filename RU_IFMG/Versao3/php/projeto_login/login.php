<?php
session_start();

require_once "includes/conexao.php";

// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$username = trim($_POST["username"]);
$password = $_POST["password"];

// Busca o usuário pelo username
$sql = "SELECT * FROM usuarios WHERE username = :username LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(":username", $username);
$stmt->execute();

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario) {

    // Verifica a senha
    if (password_verify($password, $usuario["password"])) {

        // Cria a sessão
        $_SESSION["id"] = $usuario["id"];
        $_SESSION["username"] = $usuario["username"];
        $_SESSION["name"] = $usuario["name"];

        header("Location: dashboard.php");
        exit;

    }
}

// Login inválido
header("Location: index.php?erro=1");
exit;
<?php
/**
 * Processamento do Login do Usuário
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

session_start();
require_once "includes/conexao.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($username) || empty($password)) {
        header("Location: index.php?erro=campos");
        exit;
    }

    try {
        // Consulta o usuário utilizando Prepared Statements (PDO)
        $sql = "SELECT id, username, name, password FROM usuarios WHERE username = :username LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(":username", $username);
        $stmt->execute();

        $usuario = $stmt->fetch();

        if ($usuario) {
            // Verifica a senha enviada comparando com o hash ou texto simples (para flexibilidade)
            if (password_verify($password, $usuario["password"]) || $password === $usuario["password"]) {
                // Autenticação com sucesso: inicia as variáveis da sessão
                $_SESSION["usuario_id"] = $usuario["id"];
                $_SESSION["username"] = $usuario["username"];
                $_SESSION["name"] = $usuario["name"];

                header("Location: dashboard.php");
                exit;
            }
        }

        // Se falhar o login ou usuário não existir
        header("Location: index.php?erro=invalido");
        exit;

    } catch (PDOException $e) {
        header("Location: index.php?erro=db");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}

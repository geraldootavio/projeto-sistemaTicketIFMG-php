<?php
/**
 * Arquivo de Verificação de Autenticação
 * Garante que apenas usuários logados acessem a página.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"]) || empty($_SESSION["usuario_id"])) {
    // Redireciona para a tela de login se a sessão não existir
    $path_to_login = (file_exists("index.php")) ? "index.php" : "../index.php";
    header("Location: " . $path_to_login . "?erro=sessao_expirada");
    exit;
}

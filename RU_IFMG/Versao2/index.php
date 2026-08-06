<?php
/**
 * ===================================================================
 * Pacote Raiz: index.php
 * Roteador Inteligente Principal (Main Entry Point)
 * ===================================================================
 */

require_once __DIR__ . '/config/config.php';

// Se não estiver logado, vai para o login do pacote auth
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

// Se estiver logado, redireciona pelo perfil
$user = get_logged_user();

if ($user && ($user['perfil'] ?? 'aluno') === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: student/index.php");
}
exit;

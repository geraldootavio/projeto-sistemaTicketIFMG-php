<?php
/**
 * Logout do Usuário
 * Encerra a sessão atual e redireciona para a tela de login.
 */

session_start();
session_unset();
session_destroy();

header("Location: index.php?logout=1");
exit;

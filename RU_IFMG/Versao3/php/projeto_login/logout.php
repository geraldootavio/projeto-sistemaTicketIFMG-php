<?php

session_start();

// Remove todas as variáveis da sessão
$_SESSION = [];

// Destrói a sessão
session_destroy();

// Volta para a tela de login
header("Location: index.php");
exit;
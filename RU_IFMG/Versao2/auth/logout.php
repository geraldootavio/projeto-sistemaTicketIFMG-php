<?php
/**
 * Pacote: auth/logout.php
 * Encerramento Seguro de Sessão
 */

require_once __DIR__ . '/../config/config.php';

session_unset();
session_destroy();

header("Location: login.php");
exit;

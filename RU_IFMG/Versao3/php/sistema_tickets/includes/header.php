<?php
/**
 * Header e Menu de Navegação Global
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define o caminho base de acordo com o diretório do arquivo atual
$base_url = (file_exists("css/style.css")) ? "./" : "../";

$page_name = basename($_SERVER['PHP_SELF']);
$dir_name = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . " - " : "" ?>Gestão de Tickets</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $base_url ?>css/style.css">
</head>
<body>

<header class="no-print">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom py-2">
        <div class="container-fluid px-4">
            <a class="navbar-brand d-flex align-items-center" href="<?= $base_url ?>dashboard.php">
                <span class="brand-icon me-2"><i class="bi bi-ticket-perforated-fill">
</i></span>
                <span>TicketGestão</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= ($page_name == 'dashboard.php') ? 'active' : '' ?>" 
                           href="<?= $base_url ?>dashboard.php">
                           <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= ($dir_name == 'alunos') ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-people me-1"></i> Alunos
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base_url ?>alunos/listar.php"><i class="bi bi-list-ul me-2"></i>Listar Alunos</a></li>
                            <li><a class="dropdown-item" href="<?= $base_url ?>alunos/cadastrar.php"><i class="bi bi-person-plus me-2"></i>Novo Aluno</a></li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= ($dir_name == 'tickets') ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-ticket-detailed me-1"></i> Tickets
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base_url ?>tickets/listar.php"><i class="bi bi-list-stars me-2"></i>Listar Tickets</a></li>
                            <li><a class="dropdown-item" href="<?= $base_url ?>tickets/cadastrar.php"><i class="bi bi-plus-square me-2"></i>Cadastrar Tickets</a></li>
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link btn btn-success btn-sm text-white px-3 mx-lg-2 my-1 my-lg-0 fw-semibold" 
                           href="<?= $base_url ?>entregas/entregar.php">
                           <i class="bi bi-check2-circle me-1"></i> Realizar Entrega
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= ($dir_name == 'entregas' && $page_name == 'historico.php') ? 'active' : '' ?>" 
                           href="<?= $base_url ?>entregas/historico.php">
                           <i class="bi bi-clock-history me-1"></i> Histórico
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= ($dir_name == 'consulta') ? 'active' : '' ?>" 
                           href="<?= $base_url ?>consulta/matricula.php">
                           <i class="bi bi-search me-1"></i> Consulta Matrícula
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= ($dir_name == 'relatorios') ? 'active' : '' ?>" 
                           href="<?= $base_url ?>relatorios/index.php">
                           <i class="bi bi-bar-chart-line me-1"></i> Relatórios
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center text-light">
                    <div class="me-3 text-end d-none d-md-block">
                        <small class="d-block text-secondary" style="font-size: 0.75rem;">Operador Logado</small>
                        <span class="fw-semibold"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['username'] ?? 'Usuário') ?></span>
                    </div>
                    <a href="<?= $base_url ?>logout.php" class="btn btn-outline-danger btn-sm" title="Sair do sistema">
                        <i class="bi bi-box-arrow-right"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>

<main class="py-4">
    <div class="container-fluid px-4">

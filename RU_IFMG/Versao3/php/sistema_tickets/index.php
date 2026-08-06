<?php
/**
 * Tela de Login do Sistema
 * Sistema de Gestão de Tickets de Alimentação
 * Dupla: Alessandro e Geraldo
 */

session_start();

// Se o usuário já estiver logado, redireciona direto para o Dashboard
if (isset($_SESSION["usuario_id"]) && !empty($_SESSION["usuario_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gestão de Tickets de Alimentação</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            
            <div class="card login-card p-4">
                <div class="card-body">
                    
                    <div class="text-center mb-4">
                        <div class="brand-icon d-inline-block mb-3 p-3 rounded-circle bg-primary text-white" style="font-size: 2.5rem;">
                            <i class="bi bi-ticket-perforated"></i>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">TicketGestão</h3>
                        <p class="text-muted small">Sistema de Gestão de Tickets de Alimentação<br><strong>Alessandro & Geraldo</strong></p>
                    </div>

                    <?php if (isset($_GET['erro'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php 
                                if ($_GET['erro'] == 'invalido') {
                                    echo "Usuário ou senha incorretos.";
                                } elseif ($_GET['erro'] == 'campos') {
                                    echo "Preencha todos os campos.";
                                } elseif ($_GET['erro'] == 'sessao_expirada') {
                                    echo "Sua sessão expirou. Faça login novamente.";
                                } else {
                                    echo "Erro ao realizar login.";
                                }
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['logout'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i> Você saiu do sistema com sucesso.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="username" class="form-label">Usuário</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" id="username" class="form-control" placeholder="Digite seu usuário" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Senha</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Digite sua senha" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Acessar Sistema
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top text-center text-muted small">
                        <p class="mb-0">Usuários de teste padrão:<br>
                           <code>alessandro</code> / <code>123</code> ou <code>geraldo</code> / <code>123</code>
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

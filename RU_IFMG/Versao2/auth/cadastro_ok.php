<?php
/**
 * Pacote: auth/cadastro_ok.php
 * Tela de Confirmação de Cadastro
 */

require_once __DIR__ . '/../config/config.php';
$email = $_SESSION['cadastro_email'] ?? 'seu e-mail institucional';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro Realizado · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-box" style="text-align:center;">
      <div style="width:64px; height:64px; border-radius:50%; background:rgba(46,125,50,0.3); border:2px solid var(--accent-green); display:inline-flex; align-items:center; justify-content:center; color:var(--accent-green); margin-bottom:16px;">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
      </div>

      <h2 style="font-size:18px; font-weight:800; color:var(--text-main); margin-bottom:8px;">Cadastro realizado com sucesso!</h2>
      <p style="font-size:13px; color:var(--text-muted); line-height:1.5; margin-bottom:20px;">
        Sua conta foi criada no sistema do Restaurante Universitário.
      </p>

      <div class="alert alert-green" style="text-align:left;">
        <span>Enviamos um link de ativação para <strong style="color:var(--text-main);"><?= htmlspecialchars($email) ?></strong>.</span>
      </div>

      <a href="login.php" class="btn btn-primary" style="width:100%; text-decoration:none;">
        Ir para o login
      </a>
    </div>
  </div>
</body>
</html>

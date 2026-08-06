<?php
/**
 * Pacote: auth/login.php
 * Tela de Autenticação para Alunos e Administradores
 */

require_once __DIR__ . '/../config/config.php';

if (isset($_SESSION['user_id'])) {
    $user = get_logged_user();
    if ($user && ($user['perfil'] ?? 'aluno') === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../student/index.php");
    }
    exit;
}

$error = '';
$loginInput = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $loginInput = sanitize($_POST['matricula'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($loginInput) || empty($senha)) {
        $error = 'Por favor, preencha a matrícula (ou e-mail) e a senha.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM usuarios WHERE matricula = ? OR email = ?");
        $stmt->execute([$loginInput, $loginInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['user_id'] = $user['id'];
            if (($user['perfil'] ?? 'aluno') === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../student/index.php");
            }
            exit;
        } else {
            $error = 'Matrícula/E-mail ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login · Restaurante Universitário IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-box">
      <div class="auth-header">
        <div class="auth-logo">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 8V21M18 8C18 6 15 6 15 6V21M18 8C18 6 21 6 21 6V21M6 2v6c0 1.1.9 2 2 2h1a2 2 0 0 0 2-2V2M8 10v11M14 2v20"/>
          </svg>
        </div>
        <h1 style="font-size:18px; font-weight:800; color:var(--text-main);">Restaurante Universitário</h1>
        <p style="font-size:12px; color:var(--text-muted); margin-top:2px;">IFMG · Sistema de Gestão</p>
      </div>

      <h2 style="font-size:16px; font-weight:700; color:var(--text-main); margin-bottom:20px;">Acessar minha conta</h2>

      <?php if (!empty($error)): ?>
        <div class="alert alert-red">
          <span><?= htmlspecialchars($error) ?></span>
        </div>
      <?php endif; ?>

      <div class="alert alert-green" style="font-size:11px; margin-bottom:16px; flex-direction:column; gap:4px;">
        <div>🎓 <strong>Conta de Aluno:</strong> Matrícula: <code>202310045</code> | Senha: <code>123456</code></div>
        <div>👑 <strong>Conta de Administrador:</strong> Login: <code>admin</code> | Senha: <code>123456</code></div>
      </div>

      <form method="POST" action="login.php">
        <div class="form-group">
          <label class="form-label">Matrícula ou E-mail Institucional</label>
          <input type="text" name="matricula" placeholder="Ex: 202310045 ou admin@ifmg.edu.br" class="form-control" required value="<?= htmlspecialchars($loginInput) ?>">
        </div>

        <div class="form-group">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <label class="form-label" style="margin-bottom:0;">Senha</label>
            <a href="esqueci_senha.php" style="font-size:12px; color:var(--accent-green);">Esqueci a senha</a>
          </div>
          <input type="password" name="senha" placeholder="••••••••" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:8px;">
          Entrar no Sistema
        </button>
      </form>

      <div style="margin-top:24px; padding-top:16px; border-top:1px solid var(--border-color); text-align:center; font-size:12px; color:var(--text-muted);">
        Ainda não tem cadastro? <a href="cadastro.php" style="color:var(--accent-green); font-weight:700;">Criar conta</a>
      </div>

      <div style="margin-top:20px; text-align:center; font-size:11px; color:var(--text-dark);">
        IFMG © 2026 · Restaurante Universitário
      </div>
    </div>
  </div>
</body>
</html>

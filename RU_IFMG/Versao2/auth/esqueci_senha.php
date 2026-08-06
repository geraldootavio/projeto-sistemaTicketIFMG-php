<?php
/**
 * Pacote: auth/esqueci_senha.php
 * Fluxo de Recuperação de Senha
 */

require_once __DIR__ . '/../config/config.php';

$step = $_GET['step'] ?? '1';
$error = '';
$success = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_code') {
        $matricula = sanitize($_POST['matricula'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        if (empty($matricula) || empty($email)) {
            $error = 'Preencha matrícula e e-mail.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE matricula = ? AND email = ?");
            $stmt->execute([$matricula, $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                $_SESSION['reset_user_id'] = $user['id'];
                header("Location: esqueci_senha.php?step=2");
                exit;
            } else {
                $error = 'Dados não encontrados no sistema.';
            }
        }
    } elseif ($action === 'verify_code') {
        $code = implode('', $_POST['code'] ?? []);
        if (strlen($code) === 6) {
            header("Location: esqueci_senha.php?step=3");
            exit;
        } else {
            $error = 'Digite o código completo de 6 dígitos.';
        }
    } elseif ($action === 'new_password') {
        $senha = $_POST['senha'] ?? '';
        $confirma = $_POST['confirma'] ?? '';
        
        if (strlen($senha) < 6) {
            $error = 'A nova senha deve possuir no mínimo 6 caracteres.';
        } elseif ($senha !== $confirma) {
            $error = 'As senhas não coincidem.';
        } elseif (isset($_SESSION['reset_user_id'])) {
            $db = getDB();
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
            $stmt->execute([$hash, $_SESSION['reset_user_id']]);
            unset($_SESSION['reset_user_id']);
            $success = 'Senha redefinida com sucesso!';
            $step = 'done';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recuperar Senha · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-box">
      <div style="margin-bottom:20px;">
        <a href="login.php" style="font-size:12px; color:var(--text-muted);">← Voltar ao login</a>
      </div>

      <?php if (!empty($error)): ?>
        <div class="alert alert-red"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if ($step === '1'): ?>
        <h2 style="font-size:16px; font-weight:800; color:var(--text-main); margin-bottom:4px;">Recuperar senha</h2>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:20px;">Enviaremos um código de 6 dígitos ao seu e-mail</p>

        <form method="POST" action="esqueci_senha.php?step=1">
          <input type="hidden" name="action" value="send_code">
          <div class="form-group">
            <label class="form-label">Número de Matrícula</label>
            <input type="text" name="matricula" placeholder="Ex: 202310045" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">E-mail Institucional</label>
            <input type="email" name="email" placeholder="nome@aluno.ifmg.edu.br" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;">Enviar código</button>
        </form>

      <?php elseif ($step === '2'): ?>
        <h2 style="font-size:16px; font-weight:800; color:var(--text-main); margin-bottom:4px;">Verificar código</h2>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Digite o código enviado para o seu e-mail</p>

        <div class="alert alert-amber">
          <span>O código expira em <strong>15 minutos</strong>. (Código de teste: 123456)</span>
        </div>

        <form method="POST" action="esqueci_senha.php?step=2">
          <input type="hidden" name="action" value="verify_code">
          <div style="display:flex; gap:8px; justify-content:center; margin:20px 0;">
            <?php for ($i = 0; $i < 6; $i++): ?>
              <input type="text" name="code[]" maxlength="1" style="width:40px; height:48px; text-align:center; font-size:20px; font-weight:800; background:var(--bg-input); border:1px solid var(--border-color); border-radius:12px; color:var(--text-main);" required>
            <?php endfor; ?>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;">Verificar</button>
        </form>

      <?php elseif ($step === '3'): ?>
        <h2 style="font-size:16px; font-weight:800; color:var(--text-main); margin-bottom:4px;">Nova senha</h2>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:20px;">Escolha uma nova senha segura</p>

        <form method="POST" action="esqueci_senha.php?step=3">
          <input type="hidden" name="action" value="new_password">
          <div class="form-group">
            <label class="form-label">Nova senha</label>
            <input type="password" name="senha" placeholder="Mínimo 6 caracteres" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirmar nova senha</label>
            <input type="password" name="confirma" placeholder="Repita a senha" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;">Salvar nova senha</button>
        </form>

      <?php elseif ($step === 'done'): ?>
        <div style="text-align:center;">
          <div style="width:56px; height:56px; border-radius:50%; background:rgba(46,125,50,0.3); border:2px solid var(--accent-green); display:inline-flex; align-items:center; justify-content:center; color:var(--accent-green); margin-bottom:16px;">
            ✓
          </div>
          <h2 style="font-size:18px; font-weight:800; color:var(--text-main); margin-bottom:8px;">Senha redefinida!</h2>
          <p style="font-size:13px; color:var(--text-muted); margin-bottom:20px;">Sua senha foi alterada com sucesso.</p>
          <a href="login.php" class="btn btn-primary" style="width:100%; text-decoration:none;">Ir para o login</a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</body>
</html>

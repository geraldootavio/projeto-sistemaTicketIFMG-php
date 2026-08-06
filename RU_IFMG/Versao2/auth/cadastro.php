<?php
/**
 * Pacote: auth/cadastro.php
 * Formulário de Criação de Conta para Alunos
 */

require_once __DIR__ . '/../config/config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../student/index.php");
    exit;
}

$cursos = [
    'Engenharia de Computação', 'Engenharia Civil', 'Engenharia Elétrica',
    'Administração', 'Ciências Contábeis', 'Agronomia', 'Zootecnia',
    'Tecnologia em Análise e Desenvolvimento de Sistemas', 'Licenciatura em Química',
    'Licenciatura em Matemática'
];

$campi = [
    'Campus Ouro Preto', 'Campus Betim', 'Campus Conselheiro Lafaiete',
    'Campus Congonhas', 'Campus Formiga', 'Campus Governador Valadares',
    'Campus Ibiaí', 'Campus Ibirité', 'Campus Ipatinga', 'Campus Itabirito',
    'Campus João Monlevade', 'Campus Muriaé', 'Campus Piumhi', 'Campus Ribeirão das Neves',
    'Campus Sacramento', 'Campus Santa Luzia', 'Campus São João Evangelista'
];

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nome = sanitize($_POST['nome'] ?? '');
    $matricula = sanitize($_POST['matricula'] ?? '');
    $cpf = sanitize($_POST['cpf'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $curso = sanitize($_POST['curso'] ?? '');
    $campus = sanitize($_POST['campus'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirma = $_POST['confirma'] ?? '';

    if (empty($nome) || empty($matricula) || empty($cpf) || empty($email) || empty($curso) || empty($campus) || empty($senha)) {
        $error = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif ($senha !== $confirma) {
        $error = 'As senhas não coincidem.';
    } elseif (strlen($senha) < 6) {
        $error = 'A senha deve ter no mínimo 6 caracteres.';
    } else {
        $db = getDB();
        $stmtCheck = $db->prepare("SELECT id FROM usuarios WHERE matricula = ?");
        $stmtCheck->execute([$matricula]);
        if ($stmtCheck->fetch()) {
            $error = 'Esta matrícula já está cadastrada no sistema.';
        } else {
            $avatar = strtoupper(substr($nome, 0, 1) . (strpos($nome, ' ') !== false ? substr($nome, strpos($nome, ' ') + 1, 1) : ''));
            $hashSenha = password_hash($senha, PASSWORD_DEFAULT);
            $stmtInsert = $db->prepare("INSERT INTO usuarios (nome, matricula, cpf, email, curso, campus, senha, saldo, avatar, perfil) VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, ?, 'aluno')");
            $stmtInsert->execute([$nome, $matricula, $cpf, $email, $curso, $campus, $hashSenha, $avatar]);
            
            $_SESSION['cadastro_email'] = $email;
            header("Location: cadastro_ok.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Criar Conta · Restaurante Universitário IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="auth-shell">
    <div class="auth-box wide">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;">
        <a href="login.php" style="font-size:12px; color:var(--text-muted);">← Voltar para login</a>
        <span style="font-size:12px; color:var(--accent-green); font-weight:700;">Cadastro de Aluno</span>
      </div>

      <h2 style="font-size:18px; font-weight:800; color:var(--text-main); margin-bottom:4px;">Criar sua conta</h2>
      <p style="font-size:12px; color:var(--text-muted); margin-bottom:20px;">Informe seus dados acadêmicos para acesso ao RU IFMG</p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-red"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="cadastro.php">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group">
            <label class="form-label">Nome Completo</label>
            <input type="text" name="nome" placeholder="Ex: Matheus Carvalho" class="form-control" required value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Número de Matrícula</label>
            <input type="text" name="matricula" placeholder="Ex: 202310045" class="form-control" required value="<?= htmlspecialchars($_POST['matricula'] ?? '') ?>">
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group">
            <label class="form-label">CPF</label>
            <input type="text" name="cpf" placeholder="000.000.000-00" class="form-control" required value="<?= htmlspecialchars($_POST['cpf'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">E-mail Institucional</label>
            <input type="email" name="email" placeholder="nome@aluno.ifmg.edu.br" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group">
            <label class="form-label">Curso</label>
            <select name="curso" class="form-control" required>
              <option value="">Selecione seu curso</option>
              <?php foreach ($cursos as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= (($_POST['curso'] ?? '') === $c) ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Campus</label>
            <select name="campus" class="form-control" required>
              <option value="">Selecione o campus</option>
              <?php foreach ($campi as $ca): ?>
                <option value="<?= htmlspecialchars($ca) ?>" <?= (($_POST['campus'] ?? '') === $ca) ? 'selected' : '' ?>><?= htmlspecialchars($ca) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
          <div class="form-group">
            <label class="form-label">Senha (mínimo 6 dígitos)</label>
            <input type="password" name="senha" placeholder="••••••••" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirmar Senha</label>
            <input type="password" name="confirma" placeholder="••••••••" class="form-control" required>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; margin-top:12px;">
          Criar Conta
        </button>
      </form>

      <div style="margin-top:20px; text-align:center; font-size:12px; color:var(--text-muted);">
        Já possui conta? <a href="login.php" style="color:var(--accent-green); font-weight:600;">Fazer login</a>
      </div>
    </div>
  </div>
</body>
</html>

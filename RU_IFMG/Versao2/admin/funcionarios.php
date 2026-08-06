<?php
/**
 * Pacote: admin/funcionarios.php
 * Gestão de Equipe e Frequência
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'funcionarios';
$db = getDB();

$msgSuccess = '';

if (isset($_GET['status']) && isset($_GET['id'])) {
    $idFunc = (int)$_GET['id'];
    $novoStatus = in_array($_GET['status'], ['atuando', 'faltante', 'folga']) ? $_GET['status'] : 'atuando';

    $stmtUpd = $db->prepare("UPDATE funcionarios SET status = ? WHERE id = ?");
    $stmtUpd->execute([$novoStatus, $idFunc]);
    header("Location: funcionarios.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_add_func'])) {
    $nome = sanitize($_POST['nome'] ?? '');
    $cargo = sanitize($_POST['cargo'] ?? '');
    $status = $_POST['status'] ?? 'atuando';

    if (!empty($nome) && !empty($cargo)) {
        $stmtIns = $db->prepare("INSERT INTO funcionarios (nome, cargo, status, data_registro) VALUES (?, ?, ?, CURDATE())");
        $stmtIns->execute([$nome, $cargo, $status]);
        $msgSuccess = "Funcionário '{$nome}' cadastrado com sucesso!";
    }
}

$stmtFunc = $db->query("SELECT * FROM funcionarios ORDER BY status ASC, nome ASC");
$funcionarios = $stmtFunc->fetchAll();

$stmtCountAtuando = $db->query("SELECT COUNT(*) FROM funcionarios WHERE status = 'atuando'");
$atuandoCount = $stmtCountAtuando->fetchColumn() ?: 0;

$stmtCountFaltas = $db->query("SELECT COUNT(*) FROM funcionarios WHERE status = 'faltante'");
$faltasCount = $stmtCountFaltas->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Equipe & Frequência · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Gestão de Equipe e Frequência</h1>
        <p class="page-sub">Controle de presença dos funcionários da cozinha, higienização e atendimento</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="stat-header"><span class="stat-label">Funcionários Atuando</span></div>
          <div>
            <div class="stat-value"><?= $atuandoCount ?></div>
            <div class="stat-sub">em serviço hoje</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Funcionários Faltantes</span></div>
          <div>
            <div class="stat-value" style="color:var(--accent-red);"><?= $faltasCount ?></div>
            <div class="stat-sub">ausências registradas</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Total da Equipe</span></div>
          <div>
            <div class="stat-value"><?= count($funcionarios) ?></div>
            <div class="stat-sub">colaboradores cadastrados</div>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">👥 Cadastrar Novo Colaborador</h3>
        
        <form method="POST" action="funcionarios.php">
          <input type="hidden" name="action_add_func" value="1">
          <div style="display:grid; grid-template-columns: 2fr 2fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Nome Completo</label>
              <input type="text" name="nome" placeholder="Ex: Roberto de Oliveira" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Cargo / Função</label>
              <input type="text" name="cargo" placeholder="Ex: Cozinheiro Chefe..." class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Status Inicial</label>
              <select name="status" class="form-control">
                <option value="atuando">Atuando</option>
                <option value="faltante">Faltante</option>
                <option value="folga">Folga</option>
              </select>
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:4px;">+ Cadastrar Funcionário</button>
        </form>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color);">
          <h3 style="font-size:14px; font-weight:700;">Quadro de Funcionários</h3>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Nome</th>
                <th style="padding:12px 16px;">Cargo / Função</th>
                <th style="padding:12px 16px;">Status</th>
                <th style="padding:12px 16px; text-align:right;">Mudar Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($funcionarios as $f): 
                $badgeStatus = $f['status'] === 'atuando' ? 'badge-green' : ($f['status'] === 'faltante' ? 'badge-red' : 'badge-amber');
              ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-weight:700; color:var(--text-main);"><?= htmlspecialchars($f['nome']) ?></td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= htmlspecialchars($f['cargo']) ?></td>
                  <td style="padding:14px 16px;"><span class="badge <?= $badgeStatus ?>"><?= ucfirst(htmlspecialchars($f['status'])) ?></span></td>
                  <td style="padding:14px 16px; text-align:right;">
                    <a href="funcionarios.php?status=atuando&id=<?= $f['id'] ?>" style="color:var(--accent-green); font-weight:700; margin-right:8px;">Atuando</a>
                    <a href="funcionarios.php?status=faltante&id=<?= $f['id'] ?>" style="color:var(--accent-red); font-weight:700; margin-right:8px;">Faltante</a>
                    <a href="funcionarios.php?status=folga&id=<?= $f['id'] ?>" style="color:var(--accent-amber); font-weight:700;">Folga</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

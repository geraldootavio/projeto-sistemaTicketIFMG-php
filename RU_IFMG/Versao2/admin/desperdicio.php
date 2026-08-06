<?php
/**
 * Pacote: admin/desperdicio.php
 * Pesagem de Sobras e Desperdício
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'desperdicio';
$db = getDB();

$msgSuccess = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_add_desp'])) {
    $dataReg = $_POST['data_registro'] ?? date('Y-m-d');
    $refeicao = $_POST['refeicao'] ?? 'almoco';
    $sobraLimpa = (float)($_POST['peso_sobra_limpa_kg'] ?? 0);
    $restoPrato = (float)($_POST['peso_resto_prato_kg'] ?? 0);
    $observacao = sanitize($_POST['observacao'] ?? '');

    $stmtIns = $db->prepare("INSERT INTO desperdicio (data_registro, refeicao, peso_sobra_limpa_kg, peso_resto_prato_kg, observacao) VALUES (?, ?, ?, ?, ?)");
    $stmtIns->execute([$dataReg, $refeicao, $sobraLimpa, $restoPrato, $observacao]);
    $msgSuccess = "Registro de desperdício gravado com sucesso!";
}

$stmtDesp = $db->query("SELECT * FROM desperdicio ORDER BY data_registro DESC, id DESC");
$registros = $stmtDesp->fetchAll();

$stmtTotalResto = $db->query("SELECT SUM(peso_resto_prato_kg), SUM(peso_sobra_limpa_kg) FROM desperdicio");
$rowTotais = $stmtTotalResto->fetch(PDO::FETCH_NUM);
$totalRestosPrato = $rowTotais[0] ?: 0.00;
$totalSobrasLimpas = $rowTotais[1] ?: 0.00;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Controle de Desperdício · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Controle de Pesagem de Sobras e Desperdício</h1>
        <p class="page-sub">Monitoramento de sobras de panelas e resíduos nos pratos dos alunos</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="stat-header"><span class="stat-label">Total Restos nos Pratos</span></div>
          <div>
            <div class="stat-value"><?= number_format($totalRestosPrato, 2, ',', '.') ?> kg</div>
            <div class="stat-sub">acumulado nos pratos</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Total Sobras Limpas (Panela)</span></div>
          <div>
            <div class="stat-value"><?= number_format($totalSobrasLimpas, 2, ',', '.') ?> kg</div>
            <div class="stat-sub">não servidas na cozinha</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Total Geral Desperdiçado</span></div>
          <div>
            <div class="stat-value"><?= number_format($totalRestosPrato + $totalSobrasLimpas, 2, ',', '.') ?> kg</div>
            <div class="stat-sub">soma total</div>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">⚖️ Lançar Pesagem Diária</h3>
        
        <form method="POST" action="desperdicio.php">
          <input type="hidden" name="action_add_desp" value="1">
          <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Data da Refeição</label>
              <input type="date" name="data_registro" value="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Refeição</label>
              <select name="refeicao" class="form-control">
                <option value="almoco">Almoço</option>
                <option value="jantar">Jantar</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Sobras Limpas (Panela) - kg</label>
              <input type="number" step="0.01" name="peso_sobra_limpa_kg" placeholder="0.00" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Restos nos Pratos - kg</label>
              <input type="number" step="0.01" name="peso_resto_prato_kg" placeholder="0.00" class="form-control" required>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Observações / Motivo</label>
            <input type="text" name="observacao" placeholder="Ex: Dia de maior movimento..." class="form-control">
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:4px;">Gravar Pesagem</button>
        </form>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color);">
          <h3 style="font-size:14px; font-weight:700;">Histórico de Pesagens</h3>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Data</th>
                <th style="padding:12px 16px;">Refeição</th>
                <th style="padding:12px 16px;">Sobras Panela (kg)</th>
                <th style="padding:12px 16px;">Restos Pratos (kg)</th>
                <th style="padding:12px 16px;">Total kg</th>
                <th style="padding:12px 16px;">Observação</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registros as $r): 
                $soma = $r['peso_sobra_limpa_kg'] + $r['peso_resto_prato_kg'];
              ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-family:monospace;"><?= date('d/m/Y', strtotime($r['data_registro'])) ?></td>
                  <td style="padding:14px 16px; font-weight:700; text-transform:capitalize;"><?= htmlspecialchars($r['refeicao']) ?></td>
                  <td style="padding:14px 16px;"><?= number_format($r['peso_sobra_limpa_kg'], 2, ',', '.') ?> kg</td>
                  <td style="padding:14px 16px; color:var(--accent-amber); font-weight:700;"><?= number_format($r['peso_resto_prato_kg'], 2, ',', '.') ?> kg</td>
                  <td style="padding:14px 16px; font-weight:800; color:var(--accent-red);"><?= number_format($soma, 2, ',', '.') ?> kg</td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= htmlspecialchars($r['observacao'] ?? '-') ?></td>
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

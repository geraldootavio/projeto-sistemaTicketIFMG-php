<?php
/**
 * Pacote: admin/producao.php
 * Gerenciamento de Produção da Cozinha
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'producao';
$db = getDB();

$msgSuccess = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_producao'])) {
    $dataRef = $_POST['data_ref'] ?? date('Y-m-d');
    $refeicao = $_POST['refeicao'] ?? 'almoco';
    $meta = (int)($_POST['meta_refeicoes'] ?? 500);
    $produzido = (int)($_POST['produzido'] ?? 0);
    $servido = (int)($_POST['servido'] ?? 0);

    $stmtCheck = $db->prepare("SELECT id FROM producao WHERE data_ref = ? AND refeicao = ?");
    $stmtCheck->execute([$dataRef, $refeicao]);
    $exist = $stmtCheck->fetch();

    if ($exist) {
        $stmtUpd = $db->prepare("UPDATE producao SET meta_refeicoes = ?, produzido = ?, servido = ? WHERE id = ?");
        $stmtUpd->execute([$meta, $produzido, $servido, $exist['id']]);
    } else {
        $stmtIns = $db->prepare("INSERT INTO producao (data_ref, refeicao, meta_refeicoes, produzido, servido) VALUES (?, ?, ?, ?, ?)");
        $stmtIns->execute([$dataRef, $refeicao, $meta, $produzido, $servido]);
    }
    $msgSuccess = "Dados de produção atualizados com sucesso!";
}

$stmtProd = $db->query("SELECT * FROM producao ORDER BY data_ref DESC, refeicao ASC");
$producaoList = $stmtProd->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Produção de Refeições · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Gerenciamento de Produção de Refeições</h1>
        <p class="page-sub">Planejamento da cozinha, pratos preparados e refeições distribuídas</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">🍳 Atualizar Planejamento e Produção</h3>
        
        <form method="POST" action="producao.php">
          <input type="hidden" name="action_producao" value="1">
          <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Data</label>
              <input type="date" name="data_ref" value="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Refeição</label>
              <select name="refeicao" class="form-control">
                <option value="almoco">Almoço</option>
                <option value="jantar">Jantar</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Meta (Nº Pratos)</label>
              <input type="number" name="meta_refeicoes" placeholder="500" value="500" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nº Preparados</label>
              <input type="number" name="produzido" placeholder="500" value="500" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nº Servidos</label>
              <input type="number" name="servido" placeholder="420" value="420" class="form-control" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:4px;">Salvar Lançamento da Produção</button>
        </form>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color);">
          <h3 style="font-size:14px; font-weight:700;">Histórico de Produção da Cozinha</h3>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Data</th>
                <th style="padding:12px 16px;">Refeição</th>
                <th style="padding:12px 16px;">Meta Planejada</th>
                <th style="padding:12px 16px;">Produzidos</th>
                <th style="padding:12px 16px;">Servidos</th>
                <th style="padding:12px 16px;">Progresso Distribuição</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($producaoList as $p): 
                $pct = $p['produzido'] > 0 ? min(100, round(($p['servido'] / $p['produzido']) * 100)) : 0;
              ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-family:monospace;"><?= date('d/m/Y', strtotime($p['data_ref'])) ?></td>
                  <td style="padding:14px 16px; font-weight:700; text-transform:capitalize;"><?= htmlspecialchars($p['refeicao']) ?></td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= $p['meta_refeicoes'] ?> pratos</td>
                  <td style="padding:14px 16px; font-weight:700;"><?= $p['produzido'] ?> pratos</td>
                  <td style="padding:14px 16px; font-weight:800; color:var(--accent-green);"><?= $p['servido'] ?> pratos</td>
                  <td style="padding:14px 16px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                      <div style="flex:1; height:8px; background:var(--bg-input); border-radius:4px; overflow:hidden; border:1px solid var(--border-color);">
                        <div style="height:100%; width:<?= $pct ?>%; background:var(--accent-green);"></div>
                      </div>
                      <span style="font-size:11px; font-weight:700; color:var(--text-main);"><?= $pct ?>%</span>
                    </div>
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

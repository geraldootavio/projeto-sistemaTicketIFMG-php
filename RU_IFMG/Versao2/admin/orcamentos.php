<?php
/**
 * Pacote: admin/orcamentos.php
 * Orçamentos de Compras e Insumos
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'orcamentos';
$db = getDB();

$msgSuccess = '';

if (isset($_GET['acao']) && isset($_GET['id'])) {
    $idOrc = (int)$_GET['id'];
    $novaAcao = $_GET['acao'] === 'aprovar' ? 'aprovado' : ($_GET['acao'] === 'rejeitar' ? 'rejeitado' : 'pendente');
    
    $stmtUpd = $db->prepare("UPDATE orcamentos SET status = ? WHERE id = ?");
    $stmtUpd->execute([$novaAcao, $idOrc]);
    header("Location: orcamentos.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_new_orc'])) {
    $fornecedor = sanitize($_POST['fornecedor'] ?? '');
    $item = sanitize($_POST['item'] ?? '');
    $quantidade = (float)($_POST['quantidade'] ?? 0);
    $unidade = sanitize($_POST['unidade'] ?? 'kg');
    $valorTotal = (float)($_POST['valor_total'] ?? 0);

    if (!empty($fornecedor) && !empty($item) && $valorTotal > 0) {
        $stmtIns = $db->prepare("INSERT INTO orcamentos (fornecedor, item, quantidade, unidade, valor_total, status) VALUES (?, ?, ?, ?, ?, 'pendente')");
        $stmtIns->execute([$fornecedor, $item, $quantidade, $unidade, $valorTotal]);
        $msgSuccess = "Orçamento solicitado com sucesso!";
    }
}

$stmtOrc = $db->query("SELECT * FROM orcamentos ORDER BY data_solicitacao DESC");
$orcamentos = $stmtOrc->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orçamentos & Compras · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Orçamentos de Compras e Insumos</h1>
        <p class="page-sub">Solicitação e aprovação de cotações para abastecimento do RU</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">📝 Registrar Nova Cotação / Orçamento</h3>
        
        <form method="POST" action="orcamentos.php">
          <input type="hidden" name="action_new_orc" value="1">
          <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Fornecedor / Empresa</label>
              <input type="text" name="fornecedor" placeholder="Ex: Distribuidora Vale do Ouro" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Descrição do Item / Lote</label>
              <input type="text" name="item" placeholder="Ex: Peito de Frango (100kg)" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Quantidade</label>
              <input type="number" step="0.01" name="quantidade" placeholder="100" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Valor Total (R$)</label>
              <input type="number" step="0.01" name="valor_total" placeholder="1850.00" class="form-control" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:4px;">Enviar Solicitação de Orçamento</button>
        </form>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color);">
          <h3 style="font-size:14px; font-weight:700;">Lista de Cotações</h3>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Fornecedor</th>
                <th style="padding:12px 16px;">Item / Insumo</th>
                <th style="padding:12px 16px;">Quantidade</th>
                <th style="padding:12px 16px;">Valor Total</th>
                <th style="padding:12px 16px;">Status</th>
                <th style="padding:12px 16px; text-align:right;">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orcamentos as $o): 
                $badgeStatus = $o['status'] === 'aprovado' ? 'badge-green' : ($o['status'] === 'pendente' ? 'badge-amber' : 'badge-red');
              ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-weight:700; color:var(--text-main);"><?= htmlspecialchars($o['fornecedor']) ?></td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= htmlspecialchars($o['item']) ?></td>
                  <td style="padding:14px 16px;"><?= number_format($o['quantidade'], 2, ',', '.') ?> <?= htmlspecialchars($o['unidade']) ?></td>
                  <td style="padding:14px 16px; font-weight:700; color:var(--accent-green);">R$ <?= number_format($o['valor_total'], 2, ',', '.') ?></td>
                  <td style="padding:14px 16px;"><span class="badge <?= $badgeStatus ?>"><?= ucfirst(htmlspecialchars($o['status'])) ?></span></td>
                  <td style="padding:14px 16px; text-align:right;">
                    <?php if ($o['status'] === 'pendente'): ?>
                      <a href="orcamentos.php?acao=aprovar&id=<?= $o['id'] ?>" style="color:var(--accent-green); font-weight:700; margin-right:12px;">✓ Aprovar</a>
                      <a href="orcamentos.php?acao=rejeitar&id=<?= $o['id'] ?>" style="color:var(--accent-red); font-weight:700;">✗ Rejeitar</a>
                    <?php else: ?>
                      <span style="font-size:11px; color:var(--text-muted);">Processado</span>
                    <?php endif; ?>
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

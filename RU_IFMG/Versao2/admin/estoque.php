<?php
/**
 * Pacote: admin/estoque.php
 * Almoxarifado e Alertas de Validade
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'estoque';
$db = getDB();

$msgSuccess = '';
$msgError = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_add'])) {
    $produto = sanitize($_POST['produto'] ?? '');
    $categoria = sanitize($_POST['categoria'] ?? 'Geral');
    $quantidade = (float)($_POST['quantidade'] ?? 0);
    $unidade = sanitize($_POST['unidade'] ?? 'kg');
    $validade = $_POST['data_validade'] ?? '';
    $alertaDias = (int)($_POST['alerta_dias'] ?? 15);

    if (empty($produto) || empty($validade) || $quantidade <= 0) {
        $msgError = 'Por favor, preencha todos os campos corretamente.';
    } else {
        $stmtAdd = $db->prepare("INSERT INTO estoque (produto, categoria, quantidade, unidade, data_validade, alerta_dias) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtAdd->execute([$produto, $categoria, $quantidade, $unidade, $validade, $alertaDias]);
        $msgSuccess = "Produto '{$produto}' adicionado ao estoque com sucesso!";
    }
}

if (isset($_GET['excluir'])) {
    $idExcluir = (int)$_GET['excluir'];
    $stmtDel = $db->prepare("DELETE FROM estoque WHERE id = ?");
    $stmtDel->execute([$idExcluir]);
    header("Location: estoque.php");
    exit;
}

$stmtEstoque = $db->query("SELECT *, DATEDIFF(data_validade, CURDATE()) as dias_restantes FROM estoque ORDER BY data_validade ASC");
$estoque = $stmtEstoque->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Almoxarifado & Validade · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Controle de Almoxarifado e Validade de Produtos</h1>
        <p class="page-sub">Monitoramento de estoque de insumos e alertas de expiração/vencimento</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>
      <?php if (!empty($msgError)): ?><div class="alert alert-red"><?= $msgError ?></div><?php endif; ?>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">📦 Cadastrar Novo Insumo / Produto</h3>
        
        <form method="POST" action="estoque.php">
          <input type="hidden" name="action_add" value="1">
          <div style="display:grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Nome do Produto</label>
              <input type="text" name="produto" placeholder="Ex: Arroz Tipo 1 (Saco 5kg)" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Categoria</label>
              <select name="categoria" class="form-control">
                <option value="Grãos e Cereais">Grãos e Cereais</option>
                <option value="Carnes e Proteínas">Carnes e Proteínas</option>
                <option value="Hortifruti">Hortifruti</option>
                <option value="Laticínios">Laticínios</option>
                <option value="Óleos e Condimentos">Óleos e Condimentos</option>
                <option value="Geral">Outros</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Quantidade Inicial</label>
              <input type="number" step="0.01" name="quantidade" placeholder="100" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Unidade</label>
              <select name="unidade" class="form-control">
                <option value="kg">kg</option>
                <option value="Litros">Litros</option>
                <option value="unidades">unidades</option>
                <option value="Sacos">Sacos</option>
              </select>
            </div>
          </div>

          <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:12px; margin-top:4px;">
            <div class="form-group">
              <label class="form-label">Data de Validade / Expiração</label>
              <input type="date" name="data_validade" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Alerta Antecipado (Dias)</label>
              <input type="number" name="alerta_dias" value="15" class="form-control" required>
            </div>
            <div style="display:flex; align-items:flex-end; margin-bottom:16px;">
              <button type="submit" class="btn btn-primary" style="width:100%;">+ Adicionar ao Estoque</button>
            </div>
          </div>
        </form>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
          <h3 style="font-size:14px; font-weight:700;">Estoque Local e Prazos de Validade</h3>
          <span class="badge badge-green"><?= count($estoque) ?> Itens</span>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Produto</th>
                <th style="padding:12px 16px;">Categoria</th>
                <th style="padding:12px 16px;">Quantidade</th>
                <th style="padding:12px 16px;">Validade</th>
                <th style="padding:12px 16px;">Status / Alerta</th>
                <th style="padding:12px 16px; text-align:right;">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($estoque as $item): 
                $dias = (int)$item['dias_restantes'];
                if ($dias < 0) {
                    $badgeClass = 'badge-red';
                    $statusTxt = '🚨 VENCIDO (' . abs($dias) . ' dias atrás)';
                } elseif ($dias <= $item['alerta_dias']) {
                    $badgeClass = 'badge-amber';
                    $statusTxt = '⚠️ ALERTA: Vence em ' . $dias . ' dias!';
                } else {
                    $badgeClass = 'badge-green';
                    $statusTxt = '✅ Válido (' . $dias . ' dias restantes)';
                }
              ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-weight:700; color:var(--text-main);"><?= htmlspecialchars($item['produto']) ?></td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= htmlspecialchars($item['categoria']) ?></td>
                  <td style="padding:14px 16px; font-weight:700;"><?= number_format($item['quantidade'], 2, ',', '.') ?> <?= htmlspecialchars($item['unidade']) ?></td>
                  <td style="padding:14px 16px; font-family:monospace;"><?= date('d/m/Y', strtotime($item['data_validade'])) ?></td>
                  <td style="padding:14px 16px;"><span class="badge <?= $badgeClass ?>"><?= $statusTxt ?></span></td>
                  <td style="padding:14px 16px; text-align:right;">
                    <a href="estoque.php?excluir=<?= $item['id'] ?>" onclick="return confirm('Remover item?');" style="color:var(--accent-red); font-size:12px; font-weight:600;">Remover</a>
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

<?php
/**
 * Pacote: student/historico.php
 * Histórico de Movimentações do Aluno
 */

require_once __DIR__ . '/../config/config.php';
check_auth();
$user = get_logged_user();
$activePage = 'historico';

$db = getDB();
$filtro = $_GET['filtro'] ?? 'todos';

$sql = "SELECT * FROM historico WHERE usuario_id = ?";
$params = [$user['id']];

if ($filtro === 'compras') {
    $sql .= " AND tipo = 'compra'";
} elseif ($filtro === 'usos') {
    $sql .= " AND tipo = 'uso'";
}

$sql .= " ORDER BY data_hora DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$movimentacoes = $stmt->fetchAll();

$stmtInvestido = $db->prepare("SELECT SUM(valor) FROM historico WHERE usuario_id = ? AND tipo = 'compra'");
$stmtInvestido->execute([$user['id']]);
$totalGasto = $stmtInvestido->fetchColumn() ?: 0.00;

$stmtUsos = $db->prepare("SELECT COUNT(*) FROM historico WHERE usuario_id = ? AND tipo = 'uso'");
$stmtUsos->execute([$user['id']]);
$totalUsos = $stmtUsos->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Histórico · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Histórico de Movimentações</h1>
        <p class="page-sub">Compras e utilizações de tickets</p>
      </div>

      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="stat-header"><span class="stat-label">Total Investido</span></div>
          <div>
            <div class="stat-value">R$ <?= number_format($totalGasto, 2, ',', '.') ?></div>
            <div class="stat-sub">em créditos adquiridos</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Refeições Realizadas</span></div>
          <div>
            <div class="stat-value"><?= $totalUsos ?></div>
            <div class="stat-sub">refeições no RU</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Tickets Comprados</span></div>
          <div>
            <div class="stat-value"><?= round($totalGasto / 5) ?></div>
            <div class="stat-sub">unidades de R$ 5,00</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Economia Estimada</span></div>
          <div>
            <div class="stat-value">R$ 92,00</div>
            <div class="stat-sub">vs restaurante comercial</div>
          </div>
        </div>
      </div>

      <div style="display:flex; gap:8px; margin-bottom:20px;">
        <a href="historico.php?filtro=todos" class="btn <?= $filtro === 'todos' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:12px; padding:6px 16px; border-radius:20px;">Todos</a>
        <a href="historico.php?filtro=compras" class="btn <?= $filtro === 'compras' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:12px; padding:6px 16px; border-radius:20px;">Compras</a>
        <a href="historico.php?filtro=usos" class="btn <?= $filtro === 'usos' ? 'btn-primary' : 'btn-secondary' ?>" style="font-size:12px; padding:6px 16px; border-radius:20px;">Utilizações</a>
      </div>

      <div class="card" style="padding:0; overflow:hidden;">
        <div class="history-list">
          <?php if (empty($movimentacoes)): ?>
            <div style="padding:30px; text-align:center; color:var(--text-muted); font-size:13px;">
              Nenhuma movimentação registrada.
            </div>
          <?php else: ?>
            <?php foreach ($movimentacoes as $h): ?>
              <div class="history-item">
                <div style="display:flex; align-items:center;">
                  <div class="history-icon <?= $h['tipo'] ?>">
                    <?= $h['tipo'] === 'compra' ? '↓' : '↑' ?>
                  </div>
                  <div>
                    <div style="font-size:14px; font-weight:600; color:var(--text-main);"><?= htmlspecialchars($h['descricao']) ?></div>
                    <div style="font-size:11px; color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($h['data_hora'])) ?> · Método: <?= htmlspecialchars($h['metodo']) ?></div>
                  </div>
                </div>
                <div style="text-align:right;">
                  <div style="font-size:15px; font-weight:700; color: <?= $h['tipo'] === 'compra' ? 'var(--accent-green)' : 'var(--text-muted)' ?>;">
                    <?= $h['tipo'] === 'compra' ? '+' : '' ?>R$ <?= number_format(abs($h['valor']), 2, ',', '.') ?>
                  </div>
                  <span class="badge <?= $h['status'] === 'aprovado' ? 'badge-green' : 'badge-amber' ?>"><?= ucfirst(htmlspecialchars($h['status'])) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

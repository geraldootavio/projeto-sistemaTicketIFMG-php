<?php
/**
 * Pacote: student/lotacao.php
 * Visualização de Lotação em Tempo Real para Alunos
 */

require_once __DIR__ . '/../config/config.php';
check_auth();
$user = get_logged_user();
$activePage = 'lotacao';

$db = getDB();
$stmtLot = $db->query("SELECT * FROM admin_lotacao WHERE id = 1");
$adminLotacao = $stmtLot->fetch();

$ocupacao = $adminLotacao ? (int)$adminLotacao['ocupacao_porcentagem'] : 67;
$statusRu = $adminLotacao['status_ru'] ?? 'aberto';
$mensagemAlerta = $adminLotacao['mensagem_alerta'] ?? 'Movimento normal no restaurante.';

$totalLugares = 60;
$lugaresOcupados = (int)round(($totalLugares * $ocupacao) / 100);
$lugaresLivres = $totalLugares - $lugaresOcupados;

$nivel = $ocupacao <= 35 ? 'baixa' : ($ocupacao <= 70 ? 'moderada' : 'alta');
$badgeColor = $statusRu === 'fechado' ? 'badge-red' : ($nivel === 'baixa' ? 'badge-green' : ($nivel === 'moderada' ? 'badge-amber' : 'badge-red'));
$espera = $statusRu === 'fechado' ? 'Fechado' : ($nivel === 'baixa' ? 'Sem fila' : ($nivel === 'moderada' ? '~5 min' : '~15 min'));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lotação em Tempo Real · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
  <meta http-equiv="refresh" content="15">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content" style="max-width:700px;">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom: 24px;">
        <div>
          <h1 class="page-title">Lotação em Tempo Real</h1>
          <p class="page-sub">Atualizado em <?= date('H:i:s') ?> · Sincronizado ao vivo</p>
        </div>
        <div style="display:flex; align-items:center; gap:6px; background:rgba(76,175,80,0.2); border:1px solid rgba(76,175,80,0.3); border-radius:20px; padding:4px 12px; font-size:12px; color:var(--accent-green); font-weight:700;">
          <span class="pulse-dot" style="margin:0;"></span> Ao vivo
        </div>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
          <div>
            <span style="font-size:11px; text-transform:uppercase; color:var(--text-muted); font-weight:700;">Ocupação Atual</span>
            <div style="font-size:38px; font-weight:800; color:var(--text-main); line-height:1; margin-top:4px;"><?= $ocupacao ?>%</div>
          </div>
          <div style="text-align:right;">
            <span class="badge <?= $badgeColor ?>"><?= strtoupper(htmlspecialchars($statusRu)) ?></span>
            <div style="font-size:11px; color:var(--text-muted); margin-top:8px;">Espera estimada</div>
            <div style="font-size:14px; font-weight:700; color:var(--text-main); margin-top:2px;"><?= $espera ?></div>
          </div>
        </div>

        <div style="height:12px; background:var(--bg-main); border:1px solid var(--border-color); border-radius:10px; overflow:hidden; margin-bottom:8px;">
          <div style="height:100%; width:<?= $ocupacao ?>%; background:var(--accent-green); border-radius:10px; transition:width 1s ease;"></div>
        </div>
        <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--text-muted);">
          <span>0</span>
          <span><strong><?= $lugaresOcupados ?></strong> de <strong><?= $totalLugares ?></strong> lugares ocupados</span>
          <span><?= $totalLugares ?></span>
        </div>

        <div class="alert alert-amber" style="margin-top:16px; margin-bottom:0;">
          <span>📢 <strong>Aviso do RU:</strong> <?= htmlspecialchars($mensagemAlerta) ?></span>
        </div>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:12px;">Mapa de Assentos em Tempo Real</h3>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Representação visual dos 60 lugares do RU</p>

        <div class="seat-grid">
          <?php for ($i = 0; $i < $totalLugares; $i++): ?>
            <div class="seat <?= $i < $lugaresOcupados ? 'occupied' : 'free' ?>"></div>
          <?php endfor; ?>
        </div>

        <div style="display:flex; gap:16px; font-size:12px; color:var(--text-muted); margin-top:12px;">
          <div>🟢 Livre (<?= $lugaresLivres ?>)</div>
          <div>🔴 Ocupado (<?= $lugaresOcupados ?>)</div>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

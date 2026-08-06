<?php
/**
 * Pacote: student/index.php
 * Dashboard Principal do Aluno
 */

require_once __DIR__ . '/../config/config.php';
check_auth();

$user = get_logged_user();
$activePage = 'home';
$db = getDB();

$stmtTickets = $db->prepare("SELECT COUNT(*) FROM tickets WHERE usuario_id = ? AND status = 'ativo'");
$stmtTickets->execute([$user['id']]);
$ticketsAtivos = $stmtTickets->fetchColumn() ?: 0;

$stmtRefeicoes = $db->prepare("SELECT COUNT(*) FROM historico WHERE usuario_id = ? AND tipo = 'uso'");
$stmtRefeicoes->execute([$user['id']]);
$refeicoesNoMes = $stmtRefeicoes->fetchColumn() ?: 0;

$stmtHistorico = $db->prepare("SELECT * FROM historico WHERE usuario_id = ? ORDER BY data_hora DESC LIMIT 3");
$stmtHistorico->execute([$user['id']]);
$recentes = $stmtHistorico->fetchAll();

$hora = (int)date('H');
$saudacao = $hora < 12 ? 'Bom dia' : ($hora < 18 ? 'Boa tarde' : 'Boa noite');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Início · Restaurante Universitário IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title"><?= $saudacao ?>, <?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?>!</h1>
        <p class="page-sub">Quinta-feira, <?= date('d') ?> de julho de <?= date('Y') ?></p>
      </div>

      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="stat-header">
            <span class="stat-label">Saldo</span>
            <div class="stat-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 10h20"/></svg>
            </div>
          </div>
          <div>
            <div class="stat-value">R$ <?= number_format($user['saldo'], 2, ',', '.') ?></div>
            <div class="stat-sub">em créditos</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-label">Tickets Ativos</span>
            <div class="stat-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v2z"/></svg>
            </div>
          </div>
          <div>
            <div class="stat-value"><?= $ticketsAtivos ?></div>
            <div class="stat-sub">prontos para uso</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-label">Refeições no mês</span>
            <div class="stat-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8V21M18 8C18 6 15 6 15 6V21M18 8C18 6 21 6 21 6V21M6 2v6c0 1.1.9 2 2 2h1a2 2 0 0 0 2-2V2M8 10v11M14 2v20"/></svg>
            </div>
          </div>
          <div>
            <div class="stat-value"><?= $refeicoesNoMes ?></div>
            <div class="stat-sub"><?= date('F/Y') ?></div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-label">Lotação RU</span>
            <div class="stat-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
          </div>
          <div>
            <div class="stat-value">67%</div>
            <div class="stat-sub">moderada agora</div>
          </div>
        </div>
      </div>

      <div style="display:grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px;">
        <div class="card">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
              <h3 style="font-size:14px; font-weight:700;">Refeições por semana</h3>
              <p style="font-size:12px; color:var(--text-muted);">Consumo semanal de refeições</p>
            </div>
            <span class="badge badge-green">+14% vs mês anterior</span>
          </div>

          <div style="display:flex; align-items:flex-end; gap:16px; height:140px; padding-top:20px;">
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%;">
              <div style="width:100%; height:50%; background:rgba(76,175,80,0.3); border-radius:8px 8px 0 0;"></div>
              <span style="font-size:11px; color:var(--text-muted); margin-top:8px;">Sem 1 (4)</span>
            </div>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%;">
              <div style="width:100%; height:85%; background:rgba(76,175,80,0.5); border-radius:8px 8px 0 0;"></div>
              <span style="font-size:11px; color:var(--text-muted); margin-top:8px;">Sem 2 (7)</span>
            </div>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%;">
              <div style="width:100%; height:60%; background:rgba(76,175,80,0.35); border-radius:8px 8px 0 0;"></div>
              <span style="font-size:11px; color:var(--text-muted); margin-top:8px;">Sem 3 (5)</span>
            </div>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; height:100%;">
              <div style="width:100%; height:95%; background:var(--accent-green); border-radius:8px 8px 0 0;"></div>
              <span style="font-size:11px; color:var(--text-muted); margin-top:8px;">Sem 4 (8)</span>
            </div>
          </div>
        </div>

        <div class="card">
          <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">Ações rápidas</h3>
          <div style="display:flex; flex-direction:column; gap:10px;">
            <a href="ticket.php" class="btn btn-secondary" style="justify-content:flex-start; font-weight:600;">
              🎟️ Comprar Ticket
            </a>
            <a href="cardapio.php" class="btn btn-secondary" style="justify-content:flex-start; font-weight:600;">
              🍽️ Ver Cardápio do Dia
            </a>
            <a href="lotacao.php" class="btn btn-secondary" style="justify-content:flex-start; font-weight:600;">
              👥 Verificar Lotação
            </a>
            <a href="historico.php" class="btn btn-secondary" style="justify-content:flex-start; font-weight:600;">
              📜 Ver Histórico
            </a>
          </div>
        </div>
      </div>

      <div class="card" style="margin-bottom: 24px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
          <h3 style="font-size:14px; font-weight:700;">Movimentações recentes</h3>
          <a href="historico.php" style="font-size:12px; color:var(--accent-green); font-weight:600;">Ver todas →</a>
        </div>

        <div class="history-list">
          <?php foreach ($recentes as $h): ?>
            <div class="history-item">
              <div style="display:flex; align-items:center;">
                <div class="history-icon <?= $h['tipo'] ?>">
                  <?= $h['tipo'] === 'compra' ? '↓' : '↑' ?>
                </div>
                <div>
                  <div style="font-size:13px; font-weight:600; color:var(--text-main);"><?= htmlspecialchars($h['descricao']) ?></div>
                  <div style="font-size:11px; color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($h['data_hora'])) ?> · <?= htmlspecialchars($h['metodo']) ?></div>
                </div>
              </div>
              <div style="text-align:right;">
                <div style="font-size:14px; font-weight:700; color: <?= $h['tipo'] === 'compra' ? 'var(--accent-green)' : 'var(--text-muted)' ?>;">
                  <?= $h['tipo'] === 'compra' ? '+' : '' ?>R$ <?= number_format(abs($h['valor']), 2, ',', '.') ?>
                </div>
                <span class="badge <?= $h['status'] === 'aprovado' ? 'badge-green' : 'badge-amber' ?>"><?= ucfirst(htmlspecialchars($h['status'])) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="alert alert-amber">
        <div>
          <strong style="display:block; font-weight:700; margin-bottom:2px;">Horários do RU</strong>
          <span>Almoço: <strong>11h às 13h30</strong> | Jantar: <strong>17h30 às 19h30</strong>.</span>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

<?php
/**
 * Pacote: student/saldo.php
 * Carteira Digital do Aluno e Listagem de Tickets Ativos
 */

require_once __DIR__ . '/../config/config.php';
check_auth();
$user = get_logged_user();
$activePage = 'saldo';

$db = getDB();

$stmtTickets = $db->prepare("SELECT * FROM tickets WHERE usuario_id = ? AND status = 'ativo' ORDER BY id DESC");
$stmtTickets->execute([$user['id']]);
$tickets = $stmtTickets->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Meu Saldo · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content" style="max-width:650px;">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Meu Saldo e Carteira Digital</h1>
        <p class="page-sub">Créditos e tickets disponíveis para refeição</p>
      </div>

      <div style="background:linear-gradient(135deg, #1b5e20 0%, #0b1a0e 100%); border:1px solid rgba(76,175,80,0.4); border-radius:20px; padding:24px; position:relative; overflow:hidden; margin-bottom:24px;">
        <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#a5d6a7; font-weight:700; margin-bottom:4px;">Saldo em Créditos</div>
        <div style="font-size:38px; font-weight:800; color:white;">R$ <?= number_format($user['saldo'], 2, ',', '.') ?></div>
        <div style="margin-top:20px; font-size:12px; color:#a5d6a7;">Matrícula: <?= htmlspecialchars($user['matricula']) ?></div>
        <div style="font-size:14px; font-weight:700; color:white; margin-top:2px;"><?= htmlspecialchars($user['nome']) ?></div>
      </div>

      <div style="margin-bottom:24px;">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:12px;">Tickets Ativos (<?= count($tickets) ?>)</h3>
        
        <?php if (empty($tickets)): ?>
          <div class="card" style="text-align:center; color:var(--text-muted); padding:30px;">
            Você não possui tickets ativos. Compre mais tickets para utilizar o Restaurante Universitário.
          </div>
        <?php else: ?>
          <div style="display:flex; flex-direction:column; gap:10px;">
            <?php foreach ($tickets as $t): ?>
              <div class="card" style="display:flex; align-items:center; justify-content:space-between; padding:14px 18px;">
                <div style="display:flex; align-items:center; gap:14px;">
                  <div style="width:40px; height:40px; border-radius:12px; background:rgba(46,125,50,0.3); border:1px solid rgba(76,175,80,0.4); display:flex; align-items:center; justify-content:center; color:var(--accent-green); font-size:18px;">
                    🎟️
                  </div>
                  <div>
                    <div style="font-family:monospace; font-size:12px; color:var(--text-muted);"><?= htmlspecialchars($t['codigo_ticket']) ?></div>
                    <div style="font-size:14px; font-weight:600; color:var(--text-main);"><?= htmlspecialchars($t['tipo']) ?></div>
                  </div>
                </div>
                <div style="text-align:right;">
                  <span class="badge badge-green">Ativo</span>
                  <div style="font-size:10px; color:var(--text-muted); margin-top:4px;">Val. <?= date('d/m/Y', strtotime($t['validade'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <a href="ticket.php" class="btn btn-primary" style="width:100%;">
        🎟️ Recarregar Tickets
      </a>
    </main>
  </div>
</body>
</html>

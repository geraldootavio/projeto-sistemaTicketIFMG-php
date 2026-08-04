<?php
/**
 * Pacote: admin/tickets.php
 * Validação de Tickets e Relatório de Vendas
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'tickets';
$db = getDB();

$msgSuccess = '';
$msgError = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['validar_codigo'])) {
    $codigoTicket = sanitize($_POST['codigo_ticket'] ?? '');
    
    if (empty($codigoTicket)) {
        $msgError = 'Por favor, digite ou escaneie o código do ticket.';
    } else {
        $stmtCheck = $db->prepare("SELECT t.*, u.nome FROM tickets t JOIN usuarios u ON t.usuario_id = u.id WHERE t.codigo_ticket = ?");
        $stmtCheck->execute([$codigoTicket]);
        $ticket = $stmtCheck->fetch();

        if (!$ticket) {
            $msgError = "Ticket com código '{$codigoTicket}' não encontrado.";
        } elseif ($ticket['status'] === 'utilizado') {
            $msgError = "ATENÇÃO: Este ticket já foi UTILIZADO!";
        } elseif ($ticket['status'] === 'expirado') {
            $msgError = "ATENÇÃO: Este ticket está EXPIRADO!";
        } else {
            $stmtBaixa = $db->prepare("UPDATE tickets SET status = 'utilizado' WHERE id = ?");
            $stmtBaixa->execute([$ticket['id']]);

            $stmtHist = $db->prepare("INSERT INTO historico (usuario_id, tipo, descricao, valor, status, metodo) VALUES (?, 'uso', 'Almoço/Jantar utilizado no RU', -5.00, 'utilizado', 'Ticket')");
            $stmtHist->execute([$ticket['usuario_id']]);

            $msgSuccess = "✅ Ticket {$codigoTicket} validado com SUCESSO para " . htmlspecialchars($ticket['nome']) . "!";
        }
    }
}

$stmtAlunos = $db->query("
    SELECT u.id, u.nome, u.matricula, u.curso, u.campus, u.saldo,
           COUNT(t.id) as total_tickets_comprados,
           SUM(CASE WHEN t.status = 'ativo' THEN 1 ELSE 0 END) as tickets_ativos
    FROM usuarios u
    LEFT JOIN tickets t ON u.id = t.usuario_id
    WHERE u.perfil = 'aluno'
    GROUP BY u.id
    ORDER BY u.nome ASC
");
$alunos = $stmtAlunos->fetchAll();

$stmtUtilizacao = $db->query("
    SELECT h.*, u.nome as aluno_nome, u.matricula 
    FROM historico h 
    JOIN usuarios u ON h.usuario_id = u.id 
    ORDER BY h.data_hora DESC 
    LIMIT 15
");
$historicoUtilizacao = $stmtUtilizacao->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vendas & Tickets · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Gestão de Vendas, Tickets e Validação</h1>
        <p class="page-sub">Baixa de ingressos na catraca e relatórios por aluno</p>
      </div>

      <?php if (!empty($msgSuccess)): ?>
        <div class="alert alert-green" style="font-size:14px; font-weight:700;"><?= $msgSuccess ?></div>
      <?php endif; ?>
      <?php if (!empty($msgError)): ?>
        <div class="alert alert-red" style="font-size:14px; font-weight:700;"><?= $msgError ?></div>
      <?php endif; ?>

      <div class="card" style="margin-bottom:24px; background:rgba(46,125,50,0.15); border-color:rgba(76,175,80,0.4);">
        <h3 style="font-size:15px; font-weight:700; margin-bottom:4px;">🔍 Validação de Ticket na Entrada / Catraca</h3>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Digite ou escaneie o código do ticket para dar baixa</p>

        <form method="POST" action="tickets.php" style="display:flex; gap:12px;">
          <input type="hidden" name="validar_codigo" value="1">
          <input type="text" name="codigo_ticket" placeholder="Ex: T-2026-0041" class="form-control" style="max-width:300px; font-family:monospace; font-size:16px; font-weight:700;" required autofocus>
          <button type="submit" class="btn btn-primary">✓ Dar Baixa no Ticket</button>
        </form>
      </div>

      <div class="card" style="margin-bottom:24px; padding:0; overflow:hidden;">
        <div style="padding:16px 20px; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
          <h3 style="font-size:14px; font-weight:700;">Alunos Compradores e Saldo</h3>
          <span class="badge badge-green"><?= count($alunos) ?> Alunos</span>
        </div>

        <div style="overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
            <thead>
              <tr style="background:var(--bg-input); color:var(--text-muted); font-size:11px; text-transform:uppercase;">
                <th style="padding:12px 16px;">Aluno</th>
                <th style="padding:12px 16px;">Matrícula</th>
                <th style="padding:12px 16px;">Curso / Campus</th>
                <th style="padding:12px 16px;">Saldo Atual</th>
                <th style="padding:12px 16px;">Tickets Ativos</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($alunos as $a): ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                  <td style="padding:14px 16px; font-weight:700; color:var(--text-main);"><?= htmlspecialchars($a['nome']) ?></td>
                  <td style="padding:14px 16px; font-family:monospace;"><?= htmlspecialchars($a['matricula']) ?></td>
                  <td style="padding:14px 16px; color:var(--text-muted);"><?= htmlspecialchars($a['curso']) ?> · <?= htmlspecialchars($a['campus']) ?></td>
                  <td style="padding:14px 16px; font-weight:700; color:var(--accent-green);">R$ <?= number_format($a['saldo'], 2, ',', '.') ?></td>
                  <td style="padding:14px 16px;"><span class="badge badge-green"><?= $a['tickets_ativos'] ?> ativos</span></td>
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

<?php
/**
 * Pacote: admin/lotacao.php
 * Controle de Lotação em Tempo Real pelo Administrador
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'lotacao';
$db = getDB();

$msgSuccess = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action_upd_lotacao'])) {
    $ocupacao = (int)($_POST['ocupacao_porcentagem'] ?? 67);
    if ($ocupacao < 0) $ocupacao = 0;
    if ($ocupacao > 100) $ocupacao = 100;
    
    $statusRu = $_POST['status_ru'] ?? 'aberto';
    $msgAlerta = sanitize($_POST['mensagem_alerta'] ?? '');

    $stmtUpd = $db->prepare("UPDATE admin_lotacao SET ocupacao_porcentagem = ?, status_ru = ?, mensagem_alerta = ? WHERE id = 1");
    $stmtUpd->execute([$ocupacao, $statusRu, $msgAlerta]);
    $msgSuccess = "Configurações de lotação atualizadas ao vivo!";
}

$stmtLot = $db->query("SELECT * FROM admin_lotacao WHERE id = 1");
$lotacao = $stmtLot->fetch() ?: ['ocupacao_porcentagem' => 67, 'status_ru' => 'aberto', 'mensagem_alerta' => 'Movimento normal no restaurante.'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Controle de Lotação · Admin RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
  <script>
    function updateSliderValue(val) {
      document.getElementById('displayOcupacao').innerText = val + '%';
      const seatCount = Math.round((val * 60) / 100);
      document.getElementById('displaySeats').innerText = seatCount + ' / 60 lugares ocupados';
    }
  </script>
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content" style="max-width:700px;">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Controle de Lotação em Tempo Real</h1>
        <p class="page-sub">Ajuste a ocupação ao vivo e alertas para os alunos</p>
      </div>

      <?php if (!empty($msgSuccess)): ?><div class="alert alert-green"><?= $msgSuccess ?></div><?php endif; ?>

      <div class="card" style="margin-bottom:24px;">
        <h3 style="font-size:15px; font-weight:700; margin-bottom:16px;">🎛️ Painel de Controle de Ocupação</h3>

        <form method="POST" action="lotacao.php">
          <input type="hidden" name="action_upd_lotacao" value="1">
          
          <div class="form-group" style="margin-bottom:24px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
              <label class="form-label" style="font-size:14px; font-weight:700;">Percentual de Ocupação Atual</label>
              <span id="displayOcupacao" style="font-size:28px; font-weight:800; color:var(--accent-green);"><?= $lotacao['ocupacao_porcentagem'] ?>%</span>
            </div>
            <input type="range" name="ocupacao_porcentagem" min="0" max="100" value="<?= $lotacao['ocupacao_porcentagem'] ?>" oninput="updateSliderValue(this.value)" style="width:100%; height:8px; accent-color:var(--accent-green); cursor:pointer;">
            <div id="displaySeats" style="font-size:12px; color:var(--text-muted); margin-top:6px; text-align:right;">
              <?= (int)round(($lotacao['ocupacao_porcentagem'] * 60) / 100) ?> / 60 lugares ocupados
            </div>
          </div>

          <div class="form-group" style="margin-bottom:16px;">
            <label class="form-label">Status de Funcionamento do RU</label>
            <select name="status_ru" class="form-control">
              <option value="aberto" <?= $lotacao['status_ru'] === 'aberto' ? 'selected' : '' ?>>🟢 Aberto / Entrada Liberada</option>
              <option value="lotado" <?= $lotacao['status_ru'] === 'lotado' ? 'selected' : '' ?>>🟠 Lotado / Entrada Controlada</option>
              <option value="fechado" <?= $lotacao['status_ru'] === 'fechado' ? 'selected' : '' ?>>🔴 Fechado / Fora de Horário</option>
            </select>
          </div>

          <div class="form-group" style="margin-bottom:20px;">
            <label class="form-label">Mensagem de Alerta (Exibida ao aluno)</label>
            <input type="text" name="mensagem_alerta" value="<?= htmlspecialchars($lotacao['mensagem_alerta'] ?? '') ?>" placeholder="Ex: Fila moderada na recepção..." class="form-control" required>
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;">
            💾 Salvar Alterações ao Vivo
          </button>
        </form>
      </div>

      <div class="card">
        <h3 style="font-size:14px; font-weight:700; margin-bottom:12px;">Visualização da Lotação em Tempo Real</h3>
        
        <?php 
          $pct = (int)$lotacao['ocupacao_porcentagem'];
          $occSeats = (int)round((60 * $pct) / 100);
        ?>

        <div class="seat-grid">
          <?php for ($i = 0; $i < 60; $i++): ?>
            <div class="seat <?= $i < $occSeats ? 'occupied' : 'free' ?>"></div>
          <?php endfor; ?>
        </div>

        <div style="display:flex; gap:16px; font-size:12px; color:var(--text-muted); margin-top:12px;">
          <div>🟢 Livre: <?= 60 - $occSeats ?> lugares</div>
          <div>🔴 Ocupado: <?= $occSeats ?> lugares</div>
        </div>
      </div>
    </main>
  </div>
</body>
</html>

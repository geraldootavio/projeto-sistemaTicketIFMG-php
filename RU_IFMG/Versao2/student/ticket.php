<?php
/**
 * Pacote: student/ticket.php
 * Tela de Compra de Tickets Alimentação (Pix / Cartão)
 */

require_once __DIR__ . '/../config/config.php';
check_auth();
$user = get_logged_user();
$activePage = 'ticket';

$db = getDB();
$successMsg = false;
$purchasedQty = 0;
$purchasedTotal = 0;
$paymentMethod = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $qty = (int)($_POST['quantity'] ?? 1);
    $method = sanitize($_POST['method'] ?? 'Pix');
    
    if ($qty >= 1 && $qty <= 20) {
        $priceUnit = 5.00;
        $totalVal = $qty * $priceUnit;
        
        $stmtSaldo = $db->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmtSaldo->execute([$totalVal, $user['id']]);
        
        $validade = date('Y-m-d', strtotime('+30 days'));
        $stmtTicket = $db->prepare("INSERT INTO tickets (usuario_id, codigo_ticket, tipo, status, validade) VALUES (?, ?, 'Almoço/Jantar', 'ativo', ?)");
        
        for ($i = 0; $i < $qty; $i++) {
            $code = 'T-' . date('Y') . '-' . str_pad(rand(100, 9999), 4, '0', STR_PAD_LEFT);
            $stmtTicket->execute([$user['id'], $code, $validade]);
        }
        
        $desc = "Compra de {$qty} ticket" . ($qty > 1 ? 's' : '');
        $stmtHist = $db->prepare("INSERT INTO historico (usuario_id, tipo, descricao, valor, status, metodo) VALUES (?, 'compra', ?, ?, 'aprovado', ?)");
        $stmtHist->execute([$user['id'], $desc, $totalVal, $method]);
        
        $successMsg = true;
        $purchasedQty = $qty;
        $purchasedTotal = $totalVal;
        $paymentMethod = $method;
        
        $user = get_logged_user();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comprar Ticket · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
  <script>
    function updateQty(delta) {
      const input = document.getElementById('qtyInput');
      let val = parseInt(input.value) + delta;
      if (val < 1) val = 1;
      if (val > 20) val = 20;
      setQty(val);
    }
    function setQty(val) {
      document.getElementById('qtyInput').value = val;
      document.getElementById('displayQty').innerText = val;
      const total = (val * 5).toFixed(2).replace('.', ',');
      document.getElementById('displayTotal').innerText = 'R$ ' + total;
      document.getElementById('pixTotal').innerText = 'R$ ' + total;
      document.getElementById('cardTotal').innerText = 'R$ ' + total;
    }
    function selectMethod(method) {
      document.getElementById('inputMethod').value = method;
      if (method === 'Pix') {
        document.getElementById('pixSection').style.display = 'block';
        document.getElementById('cardSection').style.display = 'none';
      } else {
        document.getElementById('pixSection').style.display = 'none';
        document.getElementById('cardSection').style.display = 'block';
      }
    }
  </script>
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/sidebar.php'; ?>

    <main class="main-content" style="max-width:700px;">
      <div style="margin-bottom: 24px;">
        <h1 class="page-title">Comprar Ticket Alimentação</h1>
        <p class="page-sub">Valor unitário: R$ 5,00 por refeição</p>
      </div>

      <?php if ($successMsg): ?>
        <div class="card" style="text-align:center; padding:40px 20px;">
          <div style="width:72px; height:72px; border-radius:50%; background:rgba(46,125,50,0.3); border:2px solid var(--accent-green); display:inline-flex; align-items:center; justify-content:center; color:var(--accent-green); margin-bottom:16px;">
            ✓
          </div>
          <h2 style="font-size:20px; font-weight:800; color:var(--text-main); margin-bottom:4px;">Pagamento Confirmado!</h2>
          <p style="font-size:13px; color:var(--text-muted); margin-bottom:24px;">
            <?= $purchasedQty ?> ticket<?= $purchasedQty > 1 ? 's' : '' ?> adicionado<?= $purchasedQty > 1 ? 's' : '' ?> com sucesso à sua conta.
          </p>

          <div style="background:var(--bg-main); border:1px solid var(--border-color); border-radius:12px; padding:16px; width:280px; margin:0 auto 24px; text-align:left;">
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:8px;">
              <span style="color:var(--text-muted);">Quantidade</span>
              <span style="color:var(--text-main); font-weight:600;"><?= $purchasedQty ?> ticket<?= $purchasedQty > 1 ? 's' : '' ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:8px;">
              <span style="color:var(--text-muted);">Método</span>
              <span style="color:var(--text-main); font-weight:600;"><?= htmlspecialchars($paymentMethod) ?></span>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:14px; font-weight:800; border-top:1px solid var(--border-color); padding-top:8px;">
              <span style="color:var(--text-muted);">Total</span>
              <span style="color:var(--accent-green);">R$ <?= number_format($purchasedTotal, 2, ',', '.') ?></span>
            </div>
          </div>

          <a href="ticket.php" class="btn btn-primary">Nova Compra</a>
          <a href="saldo.php" class="btn btn-secondary" style="margin-left:8px;">Ver Meus Tickets</a>
        </div>

      <?php else: ?>

        <form method="POST" action="ticket.php">
          <input type="hidden" name="quantity" id="qtyInput" value="1">
          <input type="hidden" name="method" id="inputMethod" value="Pix">

          <div class="card" style="margin-bottom:20px;">
            <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">Quantidade de tickets</h3>
            <div style="display:flex; align-items:center; gap:16px;">
              <button type="button" onclick="updateQty(-1)" class="btn btn-secondary" style="width:44px; height:44px; font-size:20px; font-weight:800; padding:0;">−</button>
              <div style="flex:1; text-align:center;">
                <span id="displayQty" style="font-size:36px; font-weight:800; color:var(--text-main);">1</span>
                <div style="font-size:12px; color:var(--text-muted);">ticket</div>
              </div>
              <button type="button" onclick="updateQty(1)" class="btn btn-secondary" style="width:44px; height:44px; font-size:20px; font-weight:800; padding:0;">+</button>
            </div>

            <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:8px; margin-top:20px;">
              <button type="button" onclick="setQty(5)" class="btn btn-secondary" style="padding:8px; font-size:12px;">5</button>
              <button type="button" onclick="setQty(10)" class="btn btn-secondary" style="padding:8px; font-size:12px;">10</button>
              <button type="button" onclick="setQty(15)" class="btn btn-secondary" style="padding:8px; font-size:12px;">15</button>
              <button type="button" onclick="setQty(20)" class="btn btn-secondary" style="padding:8px; font-size:12px;">20</button>
            </div>
          </div>

          <div class="card" style="display:flex; justify-content:space-between; align-items:center; background:rgba(46,125,50,0.25); border-color:rgba(76,175,80,0.4); margin-bottom:20px;">
            <span style="font-size:14px; color:var(--text-main); font-weight:600;">Total a pagar</span>
            <span id="displayTotal" style="font-size:24px; font-weight:800; color:var(--accent-green);">R$ 5,00</span>
          </div>

          <h3 style="font-size:14px; font-weight:700; margin-bottom:12px;">Forma de pagamento</h3>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px;">
            <div onclick="selectMethod('Pix')" class="card" style="cursor:pointer; text-align:center; border-color:var(--border-green); background:rgba(46,125,50,0.15);">
              <div style="font-size:28px; margin-bottom:4px;">❖</div>
              <div style="font-size:14px; font-weight:700;">Pix</div>
              <div style="font-size:11px; color:var(--text-muted);">Aprovação imediata</div>
            </div>

            <div onclick="selectMethod('Cartão')" class="card" style="cursor:pointer; text-align:center;">
              <div style="font-size:28px; margin-bottom:4px;">💳</div>
              <div style="font-size:14px; font-weight:700;">Cartão de Crédito</div>
              <div style="font-size:11px; color:var(--text-muted);">Visa, Mastercard</div>
            </div>
          </div>

          <div id="pixSection" class="card" style="text-align:center; padding:24px;">
            <h3 style="font-size:14px; font-weight:700; margin-bottom:4px;">Pague via Pix</h3>
            <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Escaneie o QR Code ou copie a chave abaixo</p>
            
            <div style="width:160px; height:160px; background:white; border-radius:12px; padding:10px; margin:0 auto 16px; display:flex; align-items:center; justify-content:center;">
              <svg width="140" height="140" viewBox="0 0 100 100" fill="black">
                <rect x="0" y="0" width="30" height="30"/>
                <rect x="5" y="5" width="20" height="20" fill="white"/>
                <rect x="10" y="10" width="10" height="10"/>
                <rect x="70" y="0" width="30" height="30"/>
                <rect x="75" y="5" width="20" height="20" fill="white"/>
                <rect x="80" y="10" width="10" height="10"/>
                <rect x="0" y="70" width="30" height="30"/>
                <rect x="5" y="75" width="20" height="20" fill="white"/>
                <rect x="10" y="80" width="10" height="10"/>
                <rect x="40" y="40" width="20" height="20"/>
              </svg>
            </div>

            <div style="background:var(--bg-main); border:1px solid var(--border-color); border-radius:10px; padding:10px; font-family:monospace; font-size:11px; color:var(--text-muted); margin-bottom:16px;">
              00020126580014br.gov.bcb.pix0136ifmg-ru@banco.gov.br
            </div>

            <div style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">
              Total: <strong id="pixTotal" style="color:var(--accent-green);">R$ 5,00</strong>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">
              Confirmar Pagamento Pix
            </button>
          </div>

          <div id="cardSection" class="card" style="display:none; padding:24px;">
            <h3 style="font-size:14px; font-weight:700; margin-bottom:16px;">Dados do cartão</h3>
            <div class="form-group">
              <label class="form-label">Número do Cartão</label>
              <input type="text" placeholder="0000 0000 0000 0000" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label">Nome impresso no Cartão</label>
              <input type="text" placeholder="NOME COMPLETO" class="form-control">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
              <div class="form-group">
                <label class="form-label">Validade</label>
                <input type="text" placeholder="MM/AA" class="form-control">
              </div>
              <div class="form-group">
                <label class="form-label">CVV</label>
                <input type="password" placeholder="•••" class="form-control">
              </div>
            </div>
            <div style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">
              Total: <strong id="cardTotal" style="color:var(--accent-green);">R$ 5,00</strong>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">
              Pagar com Cartão
            </button>
          </div>
        </form>

      <?php endif; ?>

    </main>
  </div>
</body>
</html>

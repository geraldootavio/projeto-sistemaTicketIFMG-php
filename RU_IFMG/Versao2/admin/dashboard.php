<?php
/**
 * Pacote: admin/dashboard.php
 * Painel Geral do Administrador RU IFMG
 */

require_once __DIR__ . '/../config/config.php';
check_admin_auth();

$user = get_logged_user();
$adminActive = 'dashboard';
$db = getDB();

$stmtVendas = $db->query("SELECT SUM(valor) FROM historico WHERE tipo = 'compra'");
$totalVendas = $stmtVendas->fetchColumn() ?: 0.00;

$stmtServidas = $db->query("SELECT COUNT(*) FROM historico WHERE tipo = 'uso'");
$totalServidas = $stmtServidas->fetchColumn() ?: 0;

$stmtEstoqueVenc = $db->query("SELECT * FROM estoque WHERE DATEDIFF(data_validade, CURDATE()) <= alerta_dias ORDER BY data_validade ASC");
$itensCriticos = $stmtEstoqueVenc->fetchAll();

$stmtDesperdicio = $db->query("SELECT AVG(peso_resto_prato_kg + peso_sobra_limpa_kg) FROM desperdicio");
$mediaDesperdicio = $stmtDesperdicio->fetchColumn() ?: 0.00;

$stmtAtuando = $db->query("SELECT COUNT(*) FROM funcionarios WHERE status = 'atuando'");
$countAtuando = $stmtAtuando->fetchColumn() ?: 0;

$stmtFaltantes = $db->query("SELECT COUNT(*) FROM funcionarios WHERE status = 'faltante'");
$countFaltantes = $stmtFaltantes->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Painel do Administrador · RU IFMG</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-container">
    <?php include __DIR__ . '/../components/admin_sidebar.php'; ?>

    <main class="main-content">
      <div style="margin-bottom: 24px; display:flex; justify-content:space-between; align-items:flex-start;">
        <div>
          <h1 class="page-title">Painel de Gestão e Administração</h1>
          <p class="page-sub">Visão global das operações do Restaurante Universitário IFMG</p>
        </div>
        <span class="badge badge-green" style="font-size:12px; padding:6px 12px;">Modo Administrador Ativo</span>
      </div>

      <?php if (!empty($itensCriticos)): ?>
        <div class="alert alert-red" style="margin-bottom:24px; flex-direction:column; gap:8px;">
          <div style="display:flex; align-items:center; gap:8px; font-weight:700;">
            ⚠️ <strong>ALERTA DE ALMOXARIFADO: Existem <?= count($itensCriticos) ?> produto(s) com validade crítica ou vencida!</strong>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:4px;">
            <?php foreach ($itensCriticos as $i): 
              $dias = (int)(strtotime($i['data_validade']) - strtotime(date('Y-m-d'))) / 86400;
              $txtValidade = $dias < 0 ? 'VENCIDO!' : ($dias == 0 ? 'Vence HOJE!' : "Vence em {$dias} dias");
            ?>
              <span class="badge badge-red" style="font-size:11px;">
                <?= htmlspecialchars($i['produto']) ?>: <?= date('d/m/Y', strtotime($i['data_validade'])) ?> (<?= $txtValidade ?>)
              </span>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="stats-grid">
        <div class="stat-card accent">
          <div class="stat-header"><span class="stat-label">Vendas de Tickets</span></div>
          <div>
            <div class="stat-value">R$ <?= number_format($totalVendas, 2, ',', '.') ?></div>
            <div class="stat-sub">receita acumulada</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Refeições Servidas</span></div>
          <div>
            <div class="stat-value"><?= $totalServidas ?></div>
            <div class="stat-sub">refeições distribuídas</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Desperdício Médio</span></div>
          <div>
            <div class="stat-value"><?= number_format($mediaDesperdicio, 1, ',', '.') ?> kg</div>
            <div class="stat-sub">sobras + pratos/dia</div>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-header"><span class="stat-label">Equipe Atuando Hoje</span></div>
          <div>
            <div class="stat-value"><?= $countAtuando ?> <span style="font-size:14px; color:var(--accent-red);">(<?= $countFaltantes ?> faltas)</span></div>
            <div class="stat-sub">colaboradores em serviço</div>
          </div>
        </div>
      </div>

      <h3 style="font-size:16px; font-weight:700; margin-bottom:16px;">Módulos de Gestão</h3>
      
      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-bottom:24px;">
        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">🎟️</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Gestão de Tickets & Alunos</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Relatórios de compras e validação de ingressos na catraca.</p>
          <a href="tickets.php" class="btn btn-secondary" style="width:100%;">Gerenciar Vendas & Validar →</a>
        </div>

        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">📦</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Almoxarifado & Validade</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Controle de insumos e alertas de produtos expirar/vencer.</p>
          <a href="estoque.php" class="btn btn-secondary" style="width:100%;">Gerenciar Estoque →</a>
        </div>

        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">📝</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Orçamentos & Compras</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Solicitação e aprovação de cotações para fornecedores.</p>
          <a href="orcamentos.php" class="btn btn-secondary" style="width:100%;">Ver Orçamentos →</a>
        </div>

        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">⚖️</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Controle de Desperdício</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Pesagem de sobras limpas e restos nos pratos.</p>
          <a href="desperdicio.php" class="btn btn-secondary" style="width:100%;">Registrar Desperdício →</a>
        </div>

        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">👥</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Equipe & Frequência</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Controle de funcionários atuando, em folga ou faltantes.</p>
          <a href="funcionarios.php" class="btn btn-secondary" style="width:100%;">Gerenciar Equipe →</a>
        </div>

        <div class="card">
          <div style="font-size:24px; margin-bottom:8px;">🪑</div>
          <h4 style="font-size:15px; font-weight:700; margin-bottom:4px;">Controle de Lotação</h4>
          <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px;">Ajuste o percentual de ocupação em tempo real.</p>
          <a href="lotacao.php" class="btn btn-secondary" style="width:100%;">Alterar Lotação →</a>
        </div>
      </div>
    </main>
  </div>
</body>
</html>
